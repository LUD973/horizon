<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Communication;

/**
 * Rendu des e-mails transactionnels (logique pure, testable).
 *
 * i18n : le rendu dépend de la locale ; le français est livré, les autres
 * langues retombent sur le français en attendant. Aucune duplication de la
 * logique métier par langue — seuls les textes varient.
 *
 * ADN : ton sobre et premium ; ne JAMAIS promettre une réservation avant
 * validation effective.
 */
final class EmailTemplateRegistry
{
    public const CLIENT_ACK = 'enquiry_received_client';
    public const INTERNAL_ALERT = 'enquiry_internal_alert';
    public const PAYMENT_CLIENT = 'payment_received_client';
    public const PAYMENT_INTERNAL = 'payment_received_internal';

    public static function isKnown(string $templateKey): bool
    {
        return in_array($templateKey, [self::CLIENT_ACK, self::INTERNAL_ALERT, self::PAYMENT_CLIENT, self::PAYMENT_INTERNAL], true);
    }

    /**
     * @param array<string,scalar> $params
     */
    public function render(string $templateKey, string $locale, array $params): RenderedEmail
    {
        return match ($templateKey) {
            self::CLIENT_ACK      => str_starts_with(strtolower($locale), 'en') ? $this->clientAckEn($params) : $this->clientAck($params),
            self::INTERNAL_ALERT  => $this->internalAlert($params),
            self::PAYMENT_CLIENT  => str_starts_with(strtolower($locale), 'en') ? $this->paymentClientEn($params) : $this->paymentClient($params),
            self::PAYMENT_INTERNAL => $this->paymentInternal($params),
            default               => throw new \InvalidArgumentException('Template inconnu : ' . $templateKey),
        };
    }

    /** @param array<string,scalar> $p */
    private function clientAck(array $p): RenderedEmail
    {
        $ref     = $this->e($p['reference'] ?? '');
        $first   = $this->e(\FCP\Horizon\Support\PersonName::first((string) ($p['first_name'] ?? '')));
        $type    = $this->e($p['service_label'] ?? 'votre demande');
        $date    = $this->e($p['service_date'] ?? '');
        $delay   = $this->e($p['response_delay'] ?? 'sous 2 heures, de 7 h à 21 h');
        $trajet  = $this->e($p['trajet'] ?? '');

        $subject = 'Votre demande ' . $ref . ' — French Class Prestige';

        $wa = \FCP\Horizon\Application\MissionOrder::legal()['phone'];
        $waLink = 'https://wa.me/' . preg_replace('/\D+/', '', $wa);

        $lines = [
            $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,',
            '',
            'Votre demande est entre nos mains. Merci de votre confiance.',
            '',
            'Référence : ' . $ref,
            'Objet : ' . $type,
        ];
        if ($trajet !== '') {
            $lines[] = 'Trajet : ' . $trajet;
        }
        if ($date !== '') {
            $lines[] = 'Date souhaitée : ' . $date;
        }
        $lines[] = '';
        $lines[] = 'Je vous réponds personnellement ' . $delay . '. Une demande reçue en soirée est traitée dès 7 h le lendemain.';
        $lines[] = '';
        $lines[] = 'Pour toute urgence, écrivez-nous sur WhatsApp au ' . $this->e($wa) . ' (' . $waLink . '), en rappelant votre référence.';
        $lines[] = '';
        $lines[] = 'Cette demande n’est pas encore une réservation confirmée : elle le devient dès que la Maison vous confirme votre prise en charge.';
        $lines[] = '';
        $lines[] = 'Au plaisir de vous accompagner,';
        $lines[] = 'Ludovic';
        $lines[] = 'French Class Prestige';
        $lines[] = \FCP\Horizon\Support\Tagline::text(false);

        return $this->fromLines($subject, $lines);
    }

    /** Accusé de réception en anglais (pages /en/). @param array<string,scalar> $p */
    private function clientAckEn(array $p): RenderedEmail
    {
        $labels = ['Mobilité' => 'Private chauffeur', 'Événements' => 'Events', 'Expériences' => 'Experiences', 'Demande sur mesure' => 'Bespoke request'];
        $ref    = $this->e($p['reference'] ?? '');
        $first  = $this->e(\FCP\Horizon\Support\PersonName::first((string) ($p['first_name'] ?? '')));
        $label  = (string) ($p['service_label'] ?? '');
        $type   = $this->e($labels[$label] ?? ($label !== '' ? $label : 'your request'));
        $date   = $this->e($p['service_date'] ?? '');
        $trajet = $this->e($p['trajet'] ?? '');

        $wa = \FCP\Horizon\Application\MissionOrder::legal()['phone'];
        $waLink = 'https://wa.me/' . preg_replace('/\D+/', '', $wa);

        $lines = [
            $first !== '' ? 'Dear ' . $first . ',' : 'Dear guest,',
            '',
            'Your request is in our hands. Thank you for your trust.',
            '',
            'Reference: ' . $ref,
            'Request: ' . $type,
        ];
        if ($trajet !== '') {
            $lines[] = 'Journey: ' . $trajet;
        }
        if ($date !== '') {
            $lines[] = 'Requested date: ' . $date;
        }
        $lines[] = '';
        $lines[] = 'I will reply to you personally within 2 hours, between 7 am and 9 pm (Paris time). Requests received in the evening are handled from 7 am the next morning.';
        $lines[] = '';
        $lines[] = 'For anything urgent, message us on WhatsApp at ' . $this->e($wa) . ' (' . $waLink . '), quoting your reference.';
        $lines[] = '';
        $lines[] = 'This request is not yet a confirmed booking: it becomes one as soon as the Maison confirms your pick-up.';
        $lines[] = '';
        $lines[] = 'We look forward to welcoming you,';
        $lines[] = 'Ludovic';
        $lines[] = 'French Class Prestige';
        $lines[] = \FCP\Horizon\Support\Tagline::text(true);

        return $this->fromLines('Your request ' . $ref . ' — French Class Prestige', $lines);
    }

    /** @param array<string,scalar> $p */
    private function internalAlert(array $p): RenderedEmail
    {
        $ref     = $this->e($p['reference'] ?? '');
        $type    = $this->e($p['service_label'] ?? '');
        $summary = $this->e($p['summary'] ?? '');
        $channel = $this->e($p['preferred_channel'] ?? '');
        $fiche   = $this->e($p['fiche_url'] ?? '');

        $subject = '[Horizon] Nouvelle demande ' . $ref;

        $lines = [
            'Nouvelle demande reçue.',
            '',
            'Référence : ' . $ref,
            'Type : ' . ($type !== '' ? $type : '—'),
            'Résumé : ' . ($summary !== '' ? $summary : '—'),
            'Canal préféré du client : ' . ($channel !== '' ? $channel : '—'),
        ];
        if ($fiche !== '') {
            $lines[] = '';
            $lines[] = 'Fiche Horizon : ' . $fiche;
        }

        return $this->fromLines($subject, $lines);
    }

    /** @param array<string,scalar> $p */
    private function paymentClient(array $p): RenderedEmail
    {
        $ref    = $this->e($p['reference'] ?? '');
        $first  = $this->e(\FCP\Horizon\Support\PersonName::first((string) ($p['first_name'] ?? '')));
        $label  = $this->e($p['label'] ?? '');
        $amount = $this->e($p['amount'] ?? '');
        $date   = $this->e($p['service_date'] ?? '');

        $subject = 'Paiement reçu · ' . $ref . ' — French Class Prestige';
        $lines = [
            $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,',
            '',
            'Nous avons bien reçu votre règlement. Merci de votre confiance.',
            '',
            'Référence : ' . $ref,
        ];
        if ($label !== '') {
            $lines[] = 'Prestation : ' . $label;
        }
        if ($date !== '') {
            $lines[] = 'Date : ' . $date;
        }
        $lines[] = 'Montant réglé : ' . $amount . ' TTC';
        $lines[] = '';
        $lines[] = 'Un membre de la Maison vous confirme les détails de votre prise en charge, sous 2 heures, de 7 h à 21 h. Si nous ne pouvions pas assurer votre prestation, vous seriez remboursé intégralement.';
        $lines[] = '';
        $lines[] = 'Votre reçu de paiement vous est adressé séparément par notre prestataire de paiement sécurisé.';
        $lines[] = '';
        $lines[] = 'Nous restons à votre entière disposition.';
        $lines[] = 'French Class Prestige';
        $lines[] = \FCP\Horizon\Support\Tagline::text(false);
        $lines[] = '';
        $lines[] = $this->e(\FCP\Horizon\Support\Mediation::text());
        return $this->fromLines($subject, $lines);
    }

    /** Paiement reçu, en anglais. @param array<string,scalar> $p */
    private function paymentClientEn(array $p): RenderedEmail
    {
        $ref    = $this->e($p['reference'] ?? '');
        $first  = $this->e(\FCP\Horizon\Support\PersonName::first((string) ($p['first_name'] ?? '')));
        $label  = $this->e(\FCP\Horizon\Domain\ServiceLabel::text((string) ($p['label'] ?? ''), true));
        // « 1 280 € » → « €1,280 »
        $digits = (string) preg_replace('/\D/', '', (string) ($p['amount'] ?? ''));
        $amount = $digits !== '' ? '€' . number_format((int) $digits) : '';
        $date   = $this->e(\FCP\Horizon\Domain\ServiceLabel::dateEn((string) ($p['service_date'] ?? '')));

        $lines = [
            $first !== '' ? 'Dear ' . $first . ',' : 'Dear guest,',
            '',
            'We have received your payment. Thank you for your trust.',
            '',
            'Reference: ' . $ref,
        ];
        if ($label !== '') {
            $lines[] = 'Service: ' . $label;
        }
        if ($date !== '') {
            $lines[] = 'Date: ' . $date;
        }
        $lines[] = 'Amount paid: ' . $amount . ' incl. VAT';
        $lines[] = '';
        $lines[] = 'A member of the Maison will confirm the details of your pick-up within 2 hours, between 7 am and 9 pm (Paris time). Should we be unable to provide your service, you would be refunded in full.';
        $lines[] = '';
        $lines[] = 'Your payment receipt is sent to you separately by our secure payment provider.';
        $lines[] = '';
        $lines[] = 'We remain entirely at your service.';
        $lines[] = 'French Class Prestige';
        $lines[] = \FCP\Horizon\Support\Tagline::text(true);
        $lines[] = '';
        $lines[] = $this->e(\FCP\Horizon\Support\Mediation::text('en'));
        return $this->fromLines('Payment received · ' . $ref . ' — French Class Prestige', $lines);
    }

    /** @param array<string,scalar> $p */
    private function paymentInternal(array $p): RenderedEmail
    {
        $ref    = $this->e($p['reference'] ?? '');
        $label  = $this->e($p['label'] ?? '');
        $amount = $this->e($p['amount'] ?? '');
        $mode   = $this->e($p['mode'] ?? '');
        $fiche  = $this->e($p['fiche_url'] ?? '');

        $subject = '[Horizon] Paiement reçu ' . $ref . ' · ' . $amount . ($mode === 'test' ? ' (TEST)' : '');
        $lines = [
            'Paiement en ligne reçu' . ($mode === 'test' ? ' en mode TEST (aucun argent réel).' : '.'),
            '',
            'Référence : ' . $ref,
            'Prestation : ' . ($label !== '' ? $label : '—'),
            'Montant : ' . $amount . ' TTC',
            '',
            'À faire : confirmer la prise en charge au client et affecter un chauffeur.',
        ];
        if ($fiche !== '') {
            $lines[] = '';
            $lines[] = 'Fiche Horizon : ' . $fiche;
        }
        return $this->fromLines($subject, $lines);
    }

    /** @param string[] $lines */
    private function fromLines(string $subject, array $lines): RenderedEmail
    {
        $text = implode("\n", $lines);
        $html = '<div style="font-family:Georgia,serif;color:#17202A;line-height:1.6">'
            . implode('', array_map(
                static fn (string $l): string => $l === '' ? '<br>' : '<p style="margin:0 0 .6em">' . $l . '</p>',
                $lines
            ))
            . '</div>';
        return new RenderedEmail($subject, $html, $text);
    }

    private function e(mixed $value): string
    {
        return htmlspecialchars((string) (is_scalar($value) ? $value : ''), ENT_QUOTES, 'UTF-8');
    }
}
