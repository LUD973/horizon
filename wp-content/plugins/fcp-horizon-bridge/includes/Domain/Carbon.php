<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Information GES des prestations de transport (Code des transports, art. L1431-3 ; décret 2017-639).
 *
 * Émissions = distance × consommation du véhicule × facteur d'émission de l'énergie (combustion + amont).
 * Facteurs : Base Empreinte de l'ADEME. Consommations : valeurs réelles moyennes par gabarit et par énergie,
 * à remplacer plus tard par les consommations mesurées de la flotte.
 *
 * Code PHP pur (sans WordPress) : testé en unitaire.
 */
final class Carbon
{
    /** kg CO2e par litre de gazole routier B7 (Base Empreinte, combustion + amont). */
    public const F_DIESEL = 3.10;
    /** kg CO2e par litre d'essence SP95-E10 (Base Empreinte, combustion + amont). */
    public const F_PETROL = 2.70;
    /** kg CO2e par kWh d'électricité, mix moyen France (Base Empreinte). */
    public const F_ELEC = 0.052;

    public const ENERGIES = [
        'diesel'   => 'Diesel',
        'petrol'   => 'Essence',
        'hybrid'   => 'Hybride',
        'phev'     => 'Hybride rechargeable',
        'electric' => 'Électrique',
    ];

    /** Consommation moyenne réelle : [litres / 100 km, kWh / 100 km]. Le carburant des hybrides est l'essence. */
    private const CONS = [
        'car' => ['diesel' => [6.5, 0.0], 'petrol' => [7.5, 0.0], 'hybrid' => [5.8, 0.0], 'phev' => [4.5, 10.0], 'electric' => [0.0, 18.0]],
        'van' => ['diesel' => [8.5, 0.0], 'petrol' => [10.0, 0.0], 'hybrid' => [8.0, 0.0], 'phev' => [6.0, 12.0], 'electric' => [0.0, 26.0]],
    ];

    /** Gabarit d'après la gamme réservée : van pour Van, Van VIP, Sprinter et groupe ; berline sinon. */
    public static function size(string $range): string
    {
        return in_array($range, ['v', 'w', 'p', 'g'], true) ? 'van' : 'car';
    }

    /** Énergie valide, ou la valeur par défaut (diesel, l'hypothèse la plus prudente). */
    public static function energy(string $e): string
    {
        return isset(self::ENERGIES[$e]) ? $e : 'diesel';
    }

    /** Devine l'énergie d'après la désignation du véhicule (« Mercedes Classe E 300e », « EQV »…). Vide si rien d'explicite. */
    public static function guess(string $vehicle): string
    {
        $v = mb_strtolower($vehicle, 'UTF-8');
        if ($v === '') {
            return '';
        }
        if (preg_match('/rechargeable|plug[- ]?in|phev|e-hybrid|\b[2-5]\d0\s?(e|de)\b/u', $v)) {
            return 'phev';
        }
        if (preg_match('/[ée]lectrique|electric|\bev\b|\beq[abcesv]\b|e-?vito|tesla|taycan|ioniq|\bid\.\s?\d|\bi[457x]\b|\bzo[ée]\b/u', $v)) {
            return 'electric';
        }
        if (preg_match('/hybrid|hybride|\bhev\b/u', $v)) {
            return 'hybrid';
        }
        if (preg_match('/essence|petrol|gasoline/u', $v)) {
            return 'petrol';
        }
        if (preg_match('/diesel|\b\d{3}\s?d\b|cdi|tdi|hdi|bluetec/u', $v)) {
            return 'diesel';
        }
        return '';
    }

    /** kg CO2e par kilomètre parcouru. */
    public static function perKm(string $energy, string $size): float
    {
        $c = self::CONS[$size === 'van' ? 'van' : 'car'][self::energy($energy)];
        $fuel = in_array(self::energy($energy), ['petrol', 'hybrid', 'phev'], true) ? self::F_PETROL : self::F_DIESEL;
        return ($c[0] * $fuel + $c[1] * self::F_ELEC) / 100;
    }

    /** Émissions de la course, en kg CO2e, arrondies au dixième. */
    public static function kg(float $km, string $energy, string $size): float
    {
        return round(max(0.0, $km) * self::perKm($energy, $size), 1);
    }

    /** « 4,2 kg CO₂e » (ou « 4.2 kg CO₂e » en anglais). */
    public static function format(float $kg, bool $en = false): string
    {
        $n = $kg >= 100 ? number_format($kg, 0, $en ? '.' : ',', $en ? ',' : "\u{202F}") : number_format($kg, 1, $en ? '.' : ',', '');
        return $n . "\u{00A0}kg CO₂e";
    }
}
