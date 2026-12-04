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

    /**
     * @param array<string,mixed> $flex   enquiry_details.flexible_json
     * @param array<int,array<string,mixed>> $payments
     * @return array{price:?float,cost:?float,ht:?float,margin:?float,pct:?float,source:string}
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
        $ht = $price !== null ? round($price / (1 + self::VAT), 2) : null;
        $margin = ($ht !== null && $cost !== null) ? round($ht - $cost, 2) : null;
        $pct = ($margin !== null && $ht > 0) ? round($margin / $ht * 100, 1) : null;
        return ['price' => $price, 'cost' => $cost, 'ht' => $ht, 'margin' => $margin, 'pct' => $pct, 'source' => $source];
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
