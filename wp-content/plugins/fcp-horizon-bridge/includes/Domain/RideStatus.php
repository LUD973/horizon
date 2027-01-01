<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Statut de la course le jour J (suivi du chauffeur), distinct du statut
 * commercial de la demande. Ordre : en route → sur place → à bord → terminée.
 */
final class RideStatus
{
    /** Toutes les courses de la Maison sont « en compte » : le client ne paie jamais le chauffeur. */
    public const ON_ACCOUNT = 'Course en compte : rien à encaisser auprès du client, la Maison vous règle.';

    public const ORDER = ['en_route', 'on_site', 'on_board', 'done'];

    private const LABELS = [
        'fr' => [
            'en_route' => 'Votre chauffeur est en route',
            'on_site'  => 'Votre chauffeur vous attend',
            'on_board' => 'Passager à bord',
            'done'     => 'Course terminée',
        ],
        'en' => [
            'en_route' => 'Your chauffeur is on the way',
            'on_site'  => 'Your chauffeur is waiting for you',
            'on_board' => 'Passenger on board',
            'done'     => 'Trip completed',
        ],
    ];

    /** Libellés courts pour le chauffeur et le back-office. */
    public const SHORT = [
        'en_route' => 'En route',
        'on_site'  => 'Sur place',
        'on_board' => 'Passager à bord',
        'done'     => 'Course terminée',
    ];

    public static function isValid(string $s): bool
    {
        return in_array($s, self::ORDER, true);
    }

    public static function label(string $s, string $lang = 'fr'): string
    {
        $l = self::LABELS[$lang === 'en' ? 'en' : 'fr'];
        return $l[$s] ?? '';
    }

    /**
     * Applique un statut à l'objet « ride » stocké dans flexible_json.
     *
     * @param array<string,mixed>|null $ride
     * @return array{status:string,at:array<string,string>}
     */
    public static function apply(?array $ride, string $status, string $isoNow): array
    {
        $at = is_array($ride['at'] ?? null) ? $ride['at'] : [];
        // Un retour en arrière (erreur de bouton) efface les étapes suivantes.
        $idx = array_search($status, self::ORDER, true);
        foreach (self::ORDER as $i => $s) {
            if ($i > $idx) {
                unset($at[$s]);
            }
        }
        $at[$status] = $isoNow;
        if (is_array($ride)) {
            unset($ride['standby']); // toute étape met fin à l'attente « à disposition »
        }
        // Les autres informations de la course (clôture, etc.) sont conservées.
        return ['status' => $status, 'at' => $at] + (is_array($ride) ? $ride : []);
    }

    /**
     * La position du chauffeur est-elle suivie ? De « Partir » à la dépose, jamais avant ni après.
     * Une course oubliée (aucune étape depuis 18 h) n'est plus suivie.
     *
     * @param array<string,mixed>|null $ride
     */
    public static function tracks(?array $ride, int $now): bool
    {
        $s = (string) ($ride['status'] ?? '');
        if (!in_array($s, ['en_route', 'on_site', 'on_board'], true)) {
            return false;
        }
        $at = strtotime((string) ($ride['at'][$s] ?? ''));
        return $at !== false && $at > $now - 18 * 3600;
    }

    /**
     * Mise à disposition : le passager est déposé, le chauffeur reste à sa disposition.
     * La course n'est pas terminée : le statut reste « à bord » et le chauffeur peut reprendre le passager.
     * @param array<string,mixed> $ride @return array<string,mixed>
     */
    public static function standby(array $ride, string $isoNow): array
    {
        if (($ride['status'] ?? '') !== 'on_board') {
            throw new \InvalidArgumentException('standby');
        }
        return ['standby' => $isoNow] + $ride;
    }

    /** Signature du lien chauffeur (sans stockage) : HMAC de la référence. */
    public static function sign(string $reference, string $secret): string
    {
        return substr(hash_hmac('sha256', 'driver|' . $reference, $secret), 0, 32);
    }
}
