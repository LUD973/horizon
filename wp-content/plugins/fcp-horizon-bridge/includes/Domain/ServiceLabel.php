<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Libellés de prestation montrés à un client anglophone (page de paiement, e-mail « paiement reçu »).
 * La base et la Console gardent le libellé français : seule la présentation change (logique pure, testable).
 */
final class ServiceLabel
{
    /** Expressions exactes ; strtr applique toujours la plus longue d'abord. */
    private const EN = [
        'Transfert aéroport de Beauvais' => 'Beauvais airport transfer',
        'Transfert aéroport'             => 'Airport transfer',
        'Transfert CDG ↔ Orly'           => 'CDG ↔ Orly transfer',
        'Transfert Disneyland Paris'     => 'Disneyland Paris transfer',
        'Transfert gare'                 => 'Train station transfer',
        'Transfert'                      => 'Transfer',
        'Transport sur devis'            => 'Bespoke transport',
        'Projet sur mesure'              => 'Bespoke project',
        'Voyage sur mesure'              => 'Bespoke travel',
        'Expérience privée'              => 'Private experience',
        'Conciergerie'                   => 'Concierge service',
        'Événement'                      => 'Event',
        'Hébergement'                    => 'Accommodation',
        'Mise à disposition'             => 'Chauffeur by the hour',
        'demi-journée'                   => 'half day',
        'journée'                        => 'full day',
        ' h par jour'                    => ' h per day',
        'Paris en profondeur'            => 'Paris in depth',
        'Une journée à Paris'            => 'A day in Paris',
        'Château de Versailles'          => 'Palace of Versailles',
        'jardins de Monet'               => 'Monet’s gardens',
        'avec guide-conférencier'        => 'with a licensed guide',
        'visite libre'                   => 'self-guided visit',
        'Confort'                        => 'Comfort',
        'Aller et retour'                => 'Return journey',
        'aller et retour'                => 'both ways',
        'retour uniquement'              => 'return only',
        'aller uniquement'               => 'outbound only',
        'Service Greeter'                => 'Greeter service',
        ' km inclus'                     => ' km included',
        ' km par jour'                   => ' km per day',
        'au-delà, '                      => 'then ',
        ' voyageurs'                     => ' travellers',
        ' voyageur'                      => ' traveller',
        'Réservation de dernière minute' => 'Last-minute booking',
        'haute période'                  => 'peak period',
        'Tarif négocié'                  => 'Negotiated rate',
        'Votre réservation'              => 'Your booking',
        'Votre proposition'              => 'Your proposal',
        'Solde de votre séjour'          => 'Balance of your stay',
        'Groupe'                         => 'Group',
        'Réf. '                          => 'Ref. ',
    ];

    public static function text(string $label, bool $en): string
    {
        if (!$en) {
            return $label;
        }
        $t = strtr($label, self::EN);
        $t = (string) preg_replace('/(\d+) jours\b/u', '$1 days', $t);
        return (string) preg_replace_callback('/(\d+),(\d{2}) € le km/u', static fn (array $m): string => '€' . $m[1] . '.' . $m[2] . ' per km', $t);
    }

    /** « 2026-12-26 17:15 » → « 26 December 2026 at 17:15 ». Toute autre forme est rendue telle quelle. */
    public static function dateEn(string $when): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:\s+(\d{2}:\d{2}))?/', trim($when), $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return $when;
        }
        return gmdate('j F Y', (int) gmmktime(12, 0, 0, (int) $m[2], (int) $m[3], (int) $m[1])) . (($m[4] ?? '') !== '' ? ' at ' . $m[4] : '');
    }

    /** « en-GB », « EN »… */
    public static function isEn(?string $locale): bool
    {
        return str_starts_with(strtolower((string) $locale), 'en');
    }
}
