<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

/**
 * Lecture financière d'une course : prix TTC, rémunération chauffeur HT, marge sur HT.
 * Transport de personnes : TVA 10 %. Seuil d'alerte de marge : 20 %.
 */
final class Finance
{
    public const VAT = 0.10;
    public const ALERT = 20.0;
    private const RULES = 'fcp_payout_rules';

    /** Grille de sous-traitance (montant minimum versé au chauffeur, TTC), par gamme et par trajet. */
    public const SUB_ROUTES = [
        'cdg_paris' => 'CDG ↔ Paris', 'cdg_orly' => 'CDG ↔ Orly', 'cdg_disney' => 'CDG ↔ Disneyland',
        'orly_paris' => 'Orly ↔ Paris', 'orly_disney' => 'Orly ↔ Disneyland',
        'lbg_paris' => 'Le Bourget ↔ Paris', 'lbg_cdg' => 'Le Bourget ↔ CDG', 'bva_paris' => 'Beauvais ↔ Paris',
        'paris_paris' => 'Paris ↔ Paris', 'paris_banl' => 'Paris ↔ petite couronne', 'paris_disney' => 'Paris ↔ Disneyland',
        'hour' => 'Mise à disposition, par heure',
    ];
    /** Tarif plein (véhicule récent). Confort : null = au kilomètre. */
    public const SUB_DEFAULT = [
        'c' => ['cdg_paris' => 70.0, 'cdg_orly' => 80.0, 'cdg_disney' => null, 'orly_paris' => 70.0, 'orly_disney' => null, 'lbg_paris' => 70.0, 'lbg_cdg' => null, 'bva_paris' => 130.0, 'paris_paris' => 40.0, 'paris_banl' => null, 'paris_disney' => 75.0, 'hour' => 40.0],
        'e' => ['cdg_paris' => 90.0, 'cdg_orly' => 110.0, 'cdg_disney' => 105.0, 'orly_paris' => 90.0, 'orly_disney' => 120.0, 'lbg_paris' => 90.0, 'lbg_cdg' => 80.0, 'bva_paris' => 200.0, 'paris_paris' => 60.0, 'paris_banl' => 75.0, 'paris_disney' => 100.0, 'hour' => 60.0],
        'v' => ['cdg_paris' => 100.0, 'cdg_orly' => 120.0, 'cdg_disney' => 110.0, 'orly_paris' => 95.0, 'orly_disney' => 130.0, 'lbg_paris' => 100.0, 'lbg_cdg' => 90.0, 'bva_paris' => 230.0, 'paris_paris' => 70.0, 'paris_banl' => 80.0, 'paris_disney' => 120.0, 'hour' => 70.0],
        's' => ['cdg_paris' => 150.0, 'cdg_orly' => 170.0, 'cdg_disney' => 170.0, 'orly_paris' => 150.0, 'orly_disney' => 170.0, 'lbg_paris' => 140.0, 'lbg_cdg' => 130.0, 'bva_paris' => 320.0, 'paris_paris' => 90.0, 'paris_banl' => 110.0, 'paris_disney' => 170.0, 'hour' => 90.0],
    ];
    /** Prix au kilomètre hors forfait, par gamme. */
    public const SUB_KM = ['c' => 1.60, 'e' => 2.20, 'v' => 2.50, 's' => 3.50];
    /** Gammes décotées selon l'année, année minimale acceptée par gamme, année du tarif plein. */
    public const AGED = ['e', 'v', 's'];
    public const MIN_YEAR = ['c' => 2023, 'e' => 2020, 'v' => 2020, 's' => 2020];
    public const FULL_FROM = 2024;

    /**
     * Règle de sous-traitance : la rémunération du chauffeur se calcule seule à partir du prix de la course.
     * pct % du prix HT (ou TTC), par défaut ; un pourcentage propre à un chauffeur ou à une gamme peut la remplacer.
     * Ordre : montant saisi sur la course > chauffeur > gamme > défaut.
     *
     * @return array{on:bool,base:string,pct:float,round:int,drivers:array<string,float>,ranges:array<string,float>}
     */
    public static function rules(): array
    {
        $r = get_option(self::RULES);
        $r = is_array($r) ? $r : [];
        return [
            'on'      => (bool) ($r['on'] ?? true), // actif dès l'installation : le chauffeur voit toujours sa part
            'base'    => ($r['base'] ?? 'ttc') === 'ht' ? 'ht' : 'ttc',
            'pct'     => isset($r['pct']) ? (float) $r['pct'] : 70.0,
            'round'   => in_array((int) ($r['round'] ?? 1), [0, 1, 5], true) ? (int) ($r['round'] ?? 1) : 1,
            'drivers' => array_map('floatval', is_array($r['drivers'] ?? null) ? $r['drivers'] : []),
            'ranges'  => array_map('floatval', is_array($r['ranges'] ?? null) ? $r['ranges'] : []),
            'sub'     => self::sub(is_array($r['sub'] ?? null) ? $r['sub'] : []),
        ];
    }

    /** @param array<string,mixed> $in @return array<string,mixed> */
    private static function sub(array $in): array
    {
        $num = static fn ($x, float $max): ?float => is_numeric($x) && (float) $x > 0 && (float) $x < $max ? round((float) $x, 2) : null;
        $grid = self::SUB_DEFAULT;
        $v2 = (int) ($in['v'] ?? 0) === 2; // les montants d'une ancienne grille ne sont pas repris
        foreach ($grid as $t => $row) {
            foreach ($row as $k => $v) {
                if ($v2 && is_array($in['grid'][$t] ?? null) && array_key_exists($k, $in['grid'][$t])) {
                    $grid[$t][$k] = $num($in['grid'][$t][$k], 5000);
                }
            }
        }
        $km = self::SUB_KM;
        foreach ($km as $t => $v) {
            if ($v2 && ($x = $num($in['km'][$t] ?? null, 50)) !== null) {
                $km[$t] = $x;
            }
        }
        $minh = (int) ($in['minh'] ?? 3);
        $age = $v2 && is_numeric($in['age'] ?? null) && (float) $in['age'] >= 0 && (float) $in['age'] < 200 ? round((float) $in['age'], 2) : 10.0;
        $gare = $v2 && is_numeric($in['gare'] ?? null) && (float) $in['gare'] >= 0 && (float) $in['gare'] < 200 ? round((float) $in['gare'], 2) : 5.0;
        $cmin = $v2 && is_numeric($in['cmin'] ?? null) && (float) $in['cmin'] >= 0 && (float) $in['cmin'] < 500 ? round((float) $in['cmin'], 2) : 40.0;
        return ['v' => 2, 'on' => (bool) ($in['on'] ?? true), 'minh' => $minh >= 1 && $minh <= 12 ? $minh : 3, 'grid' => $grid, 'km' => $km,
            'age' => $age, 'gare' => $gare, 'cmin' => $cmin, 'routes' => self::SUB_ROUTES, 'minYear' => self::MIN_YEAR, 'fullFrom' => self::FULL_FROM, 'aged' => self::AGED];
    }

    /** Lieu d'une adresse pour la grille : cdg, orly, lbg, bva, disney, paris (dont gares), banl (petite couronne) ou null. */
    public static function place(string $x): ?string
    {
        $P = \FCP\Horizon\Domain\Pricing\PriceCalculator::class;
        $k = $P::kindOf($x);
        if ($k === 'gare') {
            return 'paris';
        }
        if ($k !== null) {
            return $k;
        }
        $z = $P::zoneField($x, null, null);
        return $z === 'paris' ? 'paris' : ($z === 'petite' ? 'banl' : null);
    }

    /** Trajet de la grille pour deux lieux, ou null. */
    public static function route(?string $a, ?string $b): ?string
    {
        if ($a === null || $b === null) {
            return null;
        }
        $pair = [$a, $b];
        sort($pair);
        $map = ['cdg|paris' => 'cdg_paris', 'cdg|orly' => 'cdg_orly', 'cdg|disney' => 'cdg_disney', 'orly|paris' => 'orly_paris', 'disney|orly' => 'orly_disney',
            'lbg|paris' => 'lbg_paris', 'cdg|lbg' => 'lbg_cdg', 'bva|paris' => 'bva_paris', 'paris|paris' => 'paris_paris', 'banl|paris' => 'paris_banl', 'disney|paris' => 'paris_disney'];
        return $map[implode('|', $pair)] ?? null;
    }

    /**
     * Année du véhicule et ce qu'elle implique pour une gamme.
     *
     * @return array{year:int,full:bool,old:bool,note:string}
     */
    public static function vehicleAge(string $driverId, string $tier): array
    {
        if ($driverId === '') {
            return ['year' => 0, 'full' => true, 'old' => false, 'note' => 'avant affectation : tarif plein'];
        }
        $c = \FCP\Horizon\Domain\Chauffeurs::find($driverId);
        $y = (int) ($c['year'] ?? 0);
        $min = self::MIN_YEAR[$tier] ?? 2020;
        if ($y <= 0) {
            return ['year' => 0, 'full' => false, 'old' => false, 'note' => 'année du véhicule à renseigner'];
        }
        return ['year' => $y, 'full' => $y >= self::FULL_FROM, 'old' => $y < $min, 'note' => $y < $min ? 'véhicule de ' . $y . ' : non accepté en ' . (\FCP\Horizon\Domain\Pricing\PriceCalculator::TIERS[$tier] ?? $tier) : ''];
    }

    /**
     * Part du chauffeur lue dans la grille de sous-traitance : forfait selon le trajet, mise à disposition
     * à l'heure, sinon prix au kilomètre (distance mesurée de la course). Business, Van et First :
     * décote pour un véhicule plus ancien que l'année du tarif plein ; accueil en gare en supplément.
     *
     * @param array<string,mixed> $flex
     * @param array<string,mixed> $details  enquiry_details (origin, destination)
     * @return array{0:float,1:string}|null
     */
    public static function subCost(array $flex, array $details): ?array
    {
        $S = self::rules()['sub'];
        $t = is_string($flex['range'] ?? null) ? $flex['range'] : '';
        if (!$S['on'] || !isset($S['grid'][$t])) {
            return null;
        }
        $g = $S['grid'][$t];
        $age = self::vehicleAge((string) ($flex['dispatch']['driver_id'] ?? ''), $t);
        $cut = in_array($t, self::AGED, true) && !$age['full'] ? (float) $S['age'] : 0.0;
        $tag = $cut > 0 ? ' · tarif ' . (self::FULL_FROM - 4) . '–' . (self::FULL_FROM - 1) : '';
        $note = $age['note'] !== '' ? ' · ' . $age['note'] : '';
        $hours = (float) ($flex['hours'] ?? 0);
        if ($hours > 0 && $g['hour'] !== null) {
            $h = max($hours, (float) $S['minh']);
            $rate = max(0.0, $g['hour'] - $cut);
            return [round($rate * $h, 2), 'grille sous-traitance · ' . self::fmt($h) . ' h × ' . self::fmt($rate) . ' €' . $tag . $note];
        }
        $o = (string) ($details['origin'] ?? '');
        $d = (string) ($details['destination'] ?? '');
        if ($o === '' || $d === '') {
            return null;
        }
        $route = self::route(self::place($o), self::place($d));
        $gare = in_array($t, self::AGED, true) && \FCP\Horizon\Domain\Pricing\PriceCalculator::kindOf($o) === 'gare' ? (float) $S['gare'] : 0.0;
        $plus = $gare > 0 ? ' + accueil en gare ' . self::fmt($gare) . ' €' : '';
        if ($route !== null && $g[$route] !== null) {
            return [round(max(0.0, $g[$route] - $cut) + $gare, 2), 'grille sous-traitance · ' . self::SUB_ROUTES[$route] . $tag . $plus . $note];
        }
        // Hors forfait : au kilomètre, sur la distance de la course.
        $km = (int) ($flex['co2']['km'] ?? 0);
        if ($km <= 0) {
            return null; // distance inconnue : la règle en pourcentage s'applique
        }
        $v = $km * (float) $S['km'][$t];
        $min = $t === 'c' ? (float) $S['cmin'] : 0.0;
        $v = max($v, $min);
        return [round($v + $gare, 0), 'grille sous-traitance · ' . $km . ' km × ' . number_format((float) $S['km'][$t], 2, ',', '') . ' €' . ($min > 0 && $v === $min ? ' (minimum ' . self::fmt($min) . ' €)' : '') . $plus . $note];
    }

    /** @param array<string,mixed> $in */
    public static function saveRules(array $in): array
    {
        $pct = static fn ($v): ?float => is_numeric($v) && (float) $v > 0 && (float) $v <= 100 ? round((float) $v, 1) : null;
        $clean = static function ($list) use ($pct): array {
            $out = [];
            foreach (is_array($list) ? $list : [] as $k => $v) {
                $k = sanitize_key((string) $k);
                if ($k !== '' && ($p = $pct($v)) !== null) {
                    $out[$k] = $p;
                }
            }
            return $out;
        };
        $r = [
            'on'      => !empty($in['on']),
            'base'    => ($in['base'] ?? 'ttc') === 'ht' ? 'ht' : 'ttc',
            'pct'     => $pct($in['pct'] ?? null) ?? 70.0,
            'round'   => in_array((int) ($in['round'] ?? 1), [0, 1, 5], true) ? (int) $in['round'] : 1,
            'drivers' => $clean($in['drivers'] ?? []),
            'ranges'  => $clean($in['ranges'] ?? []),
            'sub'     => self::sub(is_array($in['sub'] ?? null) ? $in['sub'] : []),
        ];
        update_option(self::RULES, $r, false);
        return self::rules();
    }

    /**
     * Rémunération calculée par la règle (null si la règle est coupée ou le prix inconnu).
     *
     * @return array{0:?float,1:string} [montant HT, explication]
     */
    public static function ruleCost(?float $price, string $driverId, string $range): array
    {
        $R = self::rules();
        if (!$R['on'] || $price === null || $price <= 0) {
            return [null, ''];
        }
        $pct = $R['pct'];
        $why = 'règle ' . self::fmt($pct) . ' %';
        if ($driverId !== '' && isset($R['drivers'][sanitize_key($driverId)])) {
            $pct = $R['drivers'][sanitize_key($driverId)];
            $why = 'règle chauffeur ' . self::fmt($pct) . ' %';
        } elseif ($range !== '' && isset($R['ranges'][$range])) {
            $pct = $R['ranges'][$range];
            $why = 'règle gamme ' . self::fmt($pct) . ' %';
        }
        $base = $R['base'] === 'ttc' ? $price : $price / (1 + self::VAT);
        $v = $base * $pct / 100;
        $v = $R['round'] === 5 ? floor($v / 5) * 5 : ($R['round'] === 1 ? floor($v) : round($v, 2));
        return [round($v, 2), $why . ' du ' . strtoupper($R['base'])];
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    }

    /**
     * @param array<string,mixed> $flex   enquiry_details.flexible_json
     * @param array<int,array<string,mixed>> $payments
     * @return array{price:?float,cost:?float,ht:?float,margin:?float,pct:?float,source:string,costSource:string}
     */
    public static function course(array $flex, array $payments, string $notes, array $details = []): array
    {
        $f = is_array($flex['finance'] ?? null) ? $flex['finance'] : [];
        $price = null;
        $source = '';
        if (isset($f['price']) && is_numeric($f['price'])) {
            $price = (float) $f['price'];
            $source = 'saisi';
        } else {
            foreach ($payments as $p) {
                if (($p['status'] ?? '') === 'paid') {
                    $price = ($price ?? 0) + ((int) $p['amount_cents']) / 100;
                    $source = 'payé';
                }
            }
            if ($price === null && preg_match('/Total indicatif\s*:\s*([0-9][0-9  .]*(?:,[0-9]{1,2})?)/u', $notes, $m)) {
                $price = (float) str_replace([' ', ' ', '.', ','], ['', '', '', '.'], $m[1]);
                $source = 'indicatif';
            }
        }
        $cost = isset($f['cost']) && is_numeric($f['cost']) ? (float) $f['cost'] : null;
        $costSource = $cost !== null ? 'saisi' : '';
        $drv = sanitize_key((string) ($flex['dispatch']['driver_id'] ?? ''));
        $R = self::rules();
        // Grille de sous-traitance, sauf pour un chauffeur qui a son propre pourcentage.
        if ($cost === null && $R['on'] && ($drv === '' || !isset($R['drivers'][$drv])) && ($sc = self::subCost($flex, $details)) !== null) {
            [$cost, $costSource] = $sc;
        }
        if ($cost === null) {
            [$cost, $costSource] = self::ruleCost($price, (string) ($flex['dispatch']['driver_id'] ?? ''), is_string($flex['range'] ?? null) ? $flex['range'] : '');
        }
        // Objet oublié rendu : le prix réglé par le client et la part du chauffeur s'ajoutent à la course.
        [$lostPrice, $lostPay] = \FCP\Horizon\Application\LostItem::finance($flex);
        if ($lostPrice > 0 && $price !== null) {
            $price = round($price + $lostPrice, 2);
            $source .= ' + objet oublié';
        }
        if ($lostPay > 0 && $cost !== null) {
            $cost = round($cost + $lostPay, 2);
            $costSource = trim($costSource . ' + objet oublié ' . rtrim(rtrim(number_format($lostPay, 2, ',', ''), '0'), ',') . ' €');
        }
        // Supplément de mise à disposition réglé : le prix et la part du chauffeur s'ajoutent à la course.
        [$xPrice, $xPay] = \FCP\Horizon\Application\DispoExtra::finance($flex);
        if ($xPrice > 0 && $price !== null) {
            $price = round($price + $xPrice, 2);
            $source .= ' + supplément';
        }
        if ($xPay > 0 && $cost !== null) {
            $cost = round($cost + $xPay, 2);
            $costSource = trim($costSource . ' + supplément ' . rtrim(rtrim(number_format($xPay, 2, ',', ''), '0'), ',') . ' €');
        }
        // Prime de la Maison sur une course difficile à pourvoir : s'ajoute à la part du chauffeur.
        $bonus = isset($f['bonus']) && is_numeric($f['bonus']) && (float) $f['bonus'] > 0 ? round((float) $f['bonus'], 2) : 0.0;
        if ($bonus > 0 && $cost !== null) {
            $cost = round($cost + $bonus, 2);
            $costSource = trim($costSource . ' + prime ' . rtrim(rtrim(number_format($bonus, 2, ',', ''), '0'), ',') . ' €');
        }
        $ht = $price !== null ? round($price / (1 + self::VAT), 2) : null;
        // Greeters confirmés : à la charge de la Maison, sans changer la part du chauffeur.
        $greeter = \FCP\Horizon\Domain\Greeters::cost($flex);
        $margin = ($ht !== null && $cost !== null) ? round($ht - $cost - $greeter, 2) : null;
        $pct = ($margin !== null && $ht > 0) ? round($margin / $ht * 100, 1) : null;
        // Ce qui reste à la Maison sur le prix payé par le client (TVA comprise), et ce qu'elle garde après la TVA à reverser.
        $marginTtc = ($price !== null && $cost !== null) ? round($price - $cost - $greeter, 2) : null;
        return ['greeter' => $greeter, 'offered' => !empty($f['offered']), 'price' => $price, 'cost' => $cost, 'ht' => $ht, 'margin' => $margin, 'pct' => $pct, 'marginTtc' => $marginTtc, 'bonus' => $bonus, 'vat' => $price !== null ? round($price - (float) $ht, 2) : null, 'source' => $source, 'costSource' => $costSource];
    }

    /**
     * Synthèse d'une période à partir des courses présentées par la Console.
     *
     * @param array<int,array<string,mixed>> $items
     * @return array<string,mixed>
     */
    public static function summary(array $items): array
    {
        $tot = ['courses' => 0, 'ttc' => 0.0, 'ht' => 0.0, 'cost' => 0.0, 'margin' => 0.0, 'priced' => 0, 'costed' => 0];
        $by = ['range' => [], 'driver' => [], 'sub' => []];
        $alerts = [];
        foreach ($items as $i) {
            if (in_array($i['status'], ['rejected', 'expired'], true)) {
                continue;
            }
            $fi = $i['finance'];
            $tot['courses']++;
            if ($fi['price'] !== null) {
                $tot['priced']++;
                $tot['ttc'] += $fi['price'];
                $tot['ht'] += (float) $fi['ht'];
            }
            if ($fi['cost'] !== null) {
                $tot['costed']++;
            }
            if ($fi['margin'] !== null) {
                $tot['cost'] += $fi['cost'];
                $tot['margin'] += $fi['margin'];
            }
            $keys = [
                'range'  => $i['range'] !== '' ? $i['range'] : '—',
                'driver' => $i['dispatch']['name'] ?? 'Non affecté',
                'sub'    => $i['sub'] !== '' ? $i['sub'] : '—',
            ];
            foreach ($keys as $dim => $k) {
                $by[$dim][$k] ??= ['key' => $k, 'courses' => 0, 'ht' => 0.0, 'cost' => 0.0, 'margin' => 0.0, 'measured' => 0];
                $by[$dim][$k]['courses']++;
                if ($fi['margin'] !== null) {
                    $by[$dim][$k]['ht'] += $fi['ht'];
                    $by[$dim][$k]['cost'] += $fi['cost'];
                    $by[$dim][$k]['margin'] += $fi['margin'];
                    $by[$dim][$k]['measured']++;
                }
            }
            if ($fi['pct'] !== null && $fi['pct'] < self::ALERT) {
                $alerts[] = ['ref' => $i['ref'], 'date' => $i['date'], 'client' => $i['client'], 'pct' => $fi['pct'], 'margin' => $fi['margin'], 'why' => 'marge'];
            } elseif ($fi['price'] === null || $fi['cost'] === null) {
                if (!empty($i['dispatch']) || in_array($i['status'], ['accepted', 'mission', 'closed'], true)) {
                    $alerts[] = ['ref' => $i['ref'], 'date' => $i['date'], 'client' => $i['client'], 'pct' => null, 'margin' => null,
                        'why' => $fi['price'] === null ? 'prix' : 'rémunération'];
                }
            }
        }
        foreach ($by as &$rows) {
            foreach ($rows as &$r) {
                $r['pct'] = $r['ht'] > 0 ? round($r['margin'] / $r['ht'] * 100, 1) : null;
                foreach (['ht', 'cost', 'margin'] as $k) {
                    $r[$k] = round($r[$k], 2);
                }
            }
            unset($r);
            $rows = array_values($rows);
            usort($rows, static fn ($a, $b) => $b['ht'] <=> $a['ht']);
        }
        unset($rows);
        foreach (['ttc', 'ht', 'cost', 'margin'] as $k) {
            $tot[$k] = round($tot[$k], 2);
        }
        $measuredHt = array_sum(array_map(static fn ($r) => $r['ht'], $by['sub']));
        $tot['pct'] = $measuredHt > 0 ? round($tot['margin'] / $measuredHt * 100, 1) : null;
        usort($alerts, static fn ($a, $b) => strcmp($a['date'], $b['date']));
        return ['totals' => $tot, 'by' => $by, 'alerts' => $alerts, 'threshold' => self::ALERT];
    }
}
