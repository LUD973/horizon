<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Statuts d'une demande et transitions autorisées (logique pure, testable).
 *
 * Reflète la contrainte CHECK de la table enquiries et le workflow :
 * new → qualified → quote_draft → quote_sent → accepted/rejected/expired
 *     → mission → closed.
 *
 * Le back-office ne peut appliquer qu'une transition AUTORISÉE (écriture
 * contrôlée). Aucune génération/écriture côté navigateur.
 */
final class EnquiryStatus
{
    /** @var array<string,string> libellés FR */
    private const LABELS = [
        'new'         => 'Nouvelle',
        'qualified'   => 'Qualifiée',
        'quote_draft' => 'Devis (brouillon)',
        'quote_sent'  => 'Devis envoyé',
        'accepted'    => 'Acceptée',
        'rejected'    => 'Refusée',
        'expired'     => 'Expirée',
        'mission'     => 'Mission',
        'closed'      => 'Clôturée',
    ];

    /** @var array<string,string[]> transitions autorisées */
    private const TRANSITIONS = [
        'new'         => ['qualified', 'rejected', 'closed'],
        'qualified'   => ['quote_draft', 'rejected', 'closed'],
        'quote_draft' => ['quote_sent', 'rejected', 'closed'],
        'quote_sent'  => ['accepted', 'rejected', 'expired'],
        'accepted'    => ['mission', 'closed'],
        'mission'     => ['closed'],
        'rejected'    => [],
        'expired'     => ['qualified'],
        'closed'      => [],
    ];

    /** Réservation déjà réglée : la phase de tarif n'a plus d'objet, on confirme d'un seul geste. */
    private const PAID_FROM = ['new', 'qualified', 'quote_draft', 'quote_sent'];
    private const PAID_NEXT = ['accepted', 'rejected', 'closed'];

    public static function isValid(string $status): bool
    {
        return isset(self::LABELS[$status]);
    }

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    /** @return array<string,string> */
    public static function all(): array
    {
        return self::LABELS;
    }

    public static function canTransition(string $from, string $to, bool $paid = false): bool
    {
        if (!self::isValid($from) || !self::isValid($to) || $from === $to) {
            return false;
        }
        return in_array($to, self::nextStatuses($from, $paid), true)
            || in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    /** @return string[] statuts vers lesquels on peut passer depuis $from */
    public static function nextStatuses(string $from, bool $paid = false): array
    {
        if ($paid && in_array($from, self::PAID_FROM, true)) {
            return self::PAID_NEXT;
        }
        return self::TRANSITIONS[$from] ?? [];
    }
}
