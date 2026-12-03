<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Application\Communication\NotificationService;
use FCP\Horizon\Data\AuditLogRepository;
use FCP\Horizon\Data\CommunicationRepository;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Domain\EnquiryInput;
use FCP\Horizon\Domain\WhatsAppMessage;
use FCP\Horizon\Support\Logger;

/**
 * Orchestration de la soumission d'une demande.
 *
 * Ordre impératif (règles S2 nos 2, 3, 4) :
 *   1. Rapprocher / créer le contact.
 *   2. Créer la demande (référence FCP attribuée par le serveur/trigger).
 *   3. Créer les détails.
 *   4. Journaliser (audit_logs) et préparer la communication WhatsApp (« prepared »).
 *   5. Construire le lien wa.me et le RETOURNER.
 *
 * Le lien WhatsApp n'est construit qu'après enregistrement réussi. En cas
 * d'échec, une exception est levée : le contrôleur ne renvoie aucune URL et le
 * navigateur n'ouvre pas WhatsApp.
 */
final class EnquiryService
{
    public function __construct(
        private ContactRepository $contacts,
        private EnquiryRepository $enquiries,
        private CommunicationRepository $communications,
        private AuditLogRepository $audit,
        private string $whatsappNumber,
        private ?NotificationService $notifications = null,
    ) {
    }

    /**
     * @param array{ip?:?string, request_id?:?string, fiche_base?:?string} $context
     * @return array{reference:string, enquiry_id:string, whatsapp_url:string, summary:string}
     */
    public function submit(EnquiryInput $input, array $context = []): array
    {
        $contactId = $this->contacts->matchOrCreate($input->contactRow(), $input->consentMarketing());

        // Réservation pour un tiers : la course est au nom du passager, avec
        // « réservé par » la personne qui a commandé. Les deux la voient dans
        // Mon espace. Isolé : en cas d'échec, la course reste au nom de celui
        // qui réserve (le passager figure de toute façon dans les détails).
        $tripContactId = $contactId;
        $enquiryRow = $input->enquiryRow();
        $passenger = $input->passenger();
        if ($passenger !== null) {
            try {
                $passengerId = $this->contacts->matchOrCreatePassenger($passenger, (string) ($input->toArray()['locale'] ?? 'fr'));
                if ($passengerId !== null && $passengerId !== $contactId) {
                    $tripContactId = $passengerId;
                    $enquiryRow['booked_by_contact_id'] = $contactId;
                }
            } catch (\Throwable $e) {
                Logger::error('Passager non enregistré', ['code' => $e->getCode()]);
            }
        }

        $enquiry = $this->enquiries->create($tripContactId, $enquiryRow, $input->detailsRow());

        $this->audit->record(
            'enquiry.created',
            'enquiries',
            $enquiry['id'],
            ['public_reference' => $enquiry['public_reference'], 'summary' => $input->summary()],
            $context['ip'] ?? null,
            $context['request_id'] ?? null,
        );

        $this->communications->prepare(
            $enquiry['id'],
            'whatsapp',
            'enquiry_receipt',
            $this->whatsappNumber !== '' ? $this->whatsappNumber : null,
        );

        // Mise en file des accusés (e-mail client + alerte équipe) via l'outbox.
        // ISOLÉ : un problème de communication ne doit jamais casser la demande.
        if ($this->notifications !== null) {
            try {
                $this->notifications->enqueueEnquiryAcknowledgements(
                    ['id' => $enquiry['id'], 'public_reference' => $enquiry['public_reference']],
                    $input,
                    (string) ($context['fiche_base'] ?? ''),
                );
            } catch (\Throwable $e) {
                Logger::error('Mise en file des accusés impossible', ['code' => $e->getCode()]);
            }
        }

        $whatsapp = new WhatsAppMessage($enquiry['public_reference'], $input);

        return [
            'reference'    => $enquiry['public_reference'],
            'enquiry_id'   => $enquiry['id'],
            'whatsapp_url' => $whatsapp->url($this->whatsappNumber),
            'summary'      => $input->summary(),
        ];
    }
}
