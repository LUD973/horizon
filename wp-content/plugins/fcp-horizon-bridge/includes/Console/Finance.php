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
        ];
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
    public static function course(array $flex, array $payments, string $notes): array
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
                    $price = ((int) $p['amount_cents']) / 100;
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
        if ($cost === null) {
            [$cost, $costSource] = self::ruleCost($price, (string) ($flex['dispatch']['driver_id'] ?? ''), is_string($flex['range'] ?? null) ? $flex['range'] : '');
        }
        // Prime de la Maison sur une course difficile à pourvoir : s'ajoute à la part du chauffeur.
        $bonus = isset($f['bonus']) && is_numeric($f['bonus']) && (float) $f['bonus'] > 0 ? round((float) $f['bonus'], 2) : 0.0;
        if ($bonus > 0 && $cost !== null) {
            $cost = round($cost + $bonus, 2);
            $costSource = trim($costSource . ' + prime ' . rtrim(rtrim(number_format($bonus, 2, ',', ''), '0'), ',') . ' €');
        }
        $ht = $price !== null ? round($price / (1 + self::VAT), 2) : null;
        $margin = ($ht !== null && $cost !== null) ? round($ht - $cost, 2) : null;
        $pct = ($margin !== null && $ht > 0) ? round($margin / $ht * 100, 1) : null;
        // Ce qui reste à la Maison sur le prix payé par le client (TVA comprise), et ce qu'elle garde après la TVA à reverser.
        $marginTtc = ($price !== null && $cost !== null) ? round($price - $cost, 2) : null;
        return ['price' => $price, 'cost' => $cost, 'ht' => $ht, 'margin' => $margin, 'pct' => $pct, 'marginTtc' => $marginTtc, 'bonus' => $bonus, 'vat' => $price !== null ? round($price - (float) $ht, 2) : null, 'source' => $source, 'costSource' => $costSource];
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
