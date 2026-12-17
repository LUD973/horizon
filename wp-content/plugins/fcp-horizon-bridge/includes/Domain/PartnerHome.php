<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Accueil de l'espace partenaire (hôtel, agence, conciergerie) : ce que le partenaire a confié à la Maison ce mois-ci,
 * ce qui est à venir, et sa commission estimée (taux réglé par compte dans la Console, tarifs négociés).
 * Pur et testable : travaille sur les trajets déjà mis en forme pour Mon espace.
 */
final class PartnerHome
{
    private const OFF = ['rejected', 'expired'];

    /** « 1 245,50 € » → 1245.5 ; texte sans montant → 0. */
    public static function amount(string $total): float
    {
        $s = str_replace(["\u{202F}", "\u{00A0}", ' ', '€'], '', $total);
        if (!preg_match('/\d+(?:[.,]\d+)?/', $s, $m)) {
            return 0.0;
        }
        return (float) str_replace(',', '.', $m[0]);
    }

    /**
     * @param array<int,array<string,mixed>> $trips trajets du compte (date Y-m-d, status, total, upcoming, kind)
     * @return array{month:int,upcoming:int,base:float,commission:float,pct:float}
     */
    public static function summary(array $trips, float $pct, string $today): array
    {
        $ym = substr($today, 0, 7);
        $month = 0;
        $upcoming = 0;
        $base = 0.0;
        foreach ($trips as $t) {
            if (($t['kind'] ?? 'trip') === 'project' || in_array((string) ($t['status'] ?? ''), self::OFF, true)) {
                continue;
            }
            $d = (string) ($t['date'] ?? '');
            if ($d !== '' && $d >= $today) {
                $upcoming++;
            }
            if (substr($d, 0, 7) === $ym) {
                $month++;
                $base += self::amount((string) ($t['total'] ?? ''));
            }
        }
        $pct = max(0.0, min(40.0, $pct));
        return ['month' => $month, 'upcoming' => $upcoming, 'base' => round($base, 2), 'commission' => round($base * $pct / 100), 'pct' => $pct];
    }
}
