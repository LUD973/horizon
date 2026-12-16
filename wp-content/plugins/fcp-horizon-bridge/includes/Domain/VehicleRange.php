<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Gamme du véhicule d'un chauffeur et règle d'affectation par gamme (décision du 16 décembre 2026).
 *
 * - Une course part d'abord aux chauffeurs de la gamme réservée.
 * - Si personne n'est disponible dans cette gamme, elle peut être confiée à la gamme immédiatement
 *   au-dessus, en secours : Confort → Business, Business → Van. Jamais plus d'une gamme au-dessus.
 * - Jamais une gamme en dessous. First et Van n'ont pas de gamme de secours.
 *
 * Gammes : c (Confort), e (Business), s (First), v (Van).
 */
final class VehicleRange
{
    public const LABELS = ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van'];

    /** Gamme de secours, une seule marche au-dessus. */
    public const UPGRADE = ['c' => 'e', 'e' => 'v'];

    /** Gamme d'un chauffeur : celle choisie dans la Console, sinon devinée d'après le modèle ('' si inconnue). */
    public static function of(array $driver): string
    {
        $t = (string) ($driver['tier'] ?? '');
        return isset(self::LABELS[$t]) ? $t : self::guess((string) ($driver['vehicle'] ?? ''));
    }

    /** Gamme devinée d'après le modèle saisi (« Mercedes Classe E », « Tesla Model 3 »…). */
    public static function guess(string $model): string
    {
        $m = ' ' . mb_strtolower($model) . ' ';
        $has = static function (array $words) use ($m): bool {
            foreach ($words as $w) {
                if (preg_match('/' . $w . '/u', $m)) {
                    return true;
                }
            }
            return false;
        };
        if ($has(['classe\s*v\b', '\bv[\s-]*class', '\bvito\b', '\bviano\b', '\bvan\b', '\bv\s?\d{3}\b', 'multivan', 'caravelle', 'spacetourer', 'traveller'])) {
            return 'v';
        }
        if ($has(['classe\s*s\b', '\bs[\s-]*class', '\bs\s?\d{3}\b', 'maybach', 'série\s*7', 'serie\s*7', '7[\s-]*series', '\ba8\b', '\beqs\b'])) {
            return 's';
        }
        if ($has(['classe\s*e\b', '\be[\s-]*class', '\be\s?\d{3}\b', 'série\s*5', 'serie\s*5', '5[\s-]*series', '\ba6\b', '\beqe\b', '\bi5\b'])) {
            return 'e';
        }
        if ($has(['classe\s*c\b', '\bc[\s-]*class', '\bc\s?\d{3}\b', 'tesla', 'model\s*[3ys]', 'série\s*3', 'serie\s*3', '3[\s-]*series', '\ba4\b', '\beqa\b', '\beqb\b'])) {
            return 'c';
        }
        return '';
    }

    /**
     * Ce véhicule peut-il assurer une course de cette gamme ?
     *
     * @return string 'exact', 'up' (une gamme au-dessus, en secours) ou '' (non)
     */
    public static function fit(string $driverTier, string $rideTier): string
    {
        if (!isset(self::LABELS[$rideTier])) {
            return 'exact'; // course sans gamme de la grille (groupes, sur mesure) : pas de filtre
        }
        if ($driverTier === $rideTier) {
            return 'exact';
        }
        return (self::UPGRADE[$rideTier] ?? '') === $driverTier && $driverTier !== '' ? 'up' : '';
    }

    public static function label(string $tier): string
    {
        return self::LABELS[$tier] ?? '';
    }
}
