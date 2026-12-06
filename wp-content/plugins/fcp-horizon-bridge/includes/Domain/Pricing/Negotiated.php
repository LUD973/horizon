<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Pricing;

/**
 * Tarifs négociés d'un compte (hôtel, agence, société).
 *
 *  - Remise globale en % sur la grille publique (toutes prestations, city tours et excursions compris).
 *  - Prix fixes par trajet et par gamme (aéroports, gares, Disneyland, mise à disposition…) : ils priment sur la remise.
 *  - Règlement : par carte à la réservation, ou sur facture mensuelle (la course est confirmée sans paiement en ligne).
 *  - Commission éventuelle reversée au partenaire (suivi en finances).
 *
 * Gardé dans WordPress (option fcp_negotiated, par compte). Le calcul part toujours du devis public, côté serveur.
 */
final class Negotiated
{
    public const OPTION = 'fcp_negotiated';
    /** Trajets et prestations qui peuvent avoir un prix fixe. */
    public const ROUTES = [
        'airport' => 'Paris ↔ CDG, Orly, Le Bourget', 'cdgorly' => 'CDG ↔ Orly', 'beauvais' => 'Paris ↔ Beauvais', 'disney' => 'Paris ↔ Disneyland',
        'gare' => 'Gare (dans Paris)', 'ville' => 'Trajet dans Paris', 'half' => 'Mise à disposition · demi-journée', 'day' => 'Mise à disposition · journée', 'hourly' => 'Mise à disposition · par heure',
    ];
    public const TIERS = ['c', 'e', 's', 'v'];
    /** Paliers de volume (communs à tous les comptes) : nombre de courses dans le mois → remise. Modifiables par le gérant. */
    public const VOLUME_OPTION = 'fcp_volume_tiers';
    public const VOLUME_DEFAULT = [[1, 5.0], [10, 8.0], [25, 10.0], [50, 12.0]];
    public const VOLUME_MAX = 15.0;

    /** @return array<int,array{0:int,1:float}> paliers triés par nombre de courses */
    public static function volumeTiers(): array
    {
        $o = function_exists('get_option') ? get_option(self::VOLUME_OPTION) : null;
        $rows = is_array($o) && $o !== [] ? $o : self::VOLUME_DEFAULT;
        $out = [];
        foreach ($rows as $r) {
            $n = max(1, (int) ($r[0] ?? 0));
            $p = max(0.0, min(self::VOLUME_MAX, (float) ($r[1] ?? 0)));
            if ($p > 0) {
                $out[$n] = [$n, $p];
            }
        }
        ksort($out);
        return array_values($out);
    }

    /** @param array<int,array<int,mixed>> $rows */
    public static function saveVolumeTiers(array $rows): array
    {
        $clean = [];
        foreach (array_slice($rows, 0, 8) as $r) {
            $n = (int) ($r[0] ?? 0);
            $p = (float) str_replace(',', '.', (string) ($r[1] ?? ''));
            if ($n >= 1 && $p > 0) {
                $clean[] = [$n, min(self::VOLUME_MAX, $p)];
            }
        }
        update_option(self::VOLUME_OPTION, $clean, false);
        return self::volumeTiers();
    }

    /** Remise du palier atteint pour un nombre de courses. @return array{pct:float,count:int,next:?array{0:int,1:float}} */
    public static function volumePct(int $count): array
    {
        $pct = 0.0;
        $next = null;
        foreach (self::volumeTiers() as [$n, $p]) {
            if ($count >= $n) {
                $pct = $p;
            } elseif ($next === null) {
                $next = [$n, $p];
            }
        }
        return ['pct' => $pct, 'count' => $count, 'next' => $next];
    }

    /**
     * Courses du compte retenues pour le palier : le mois en cours ou le mois précédent, le plus favorable des deux
     * (un client fidèle garde son palier en début de mois). Gardé 10 minutes en cache.
     */
    public static function monthlyCount(string $org, callable $count): int
    {
        $key = 'fcp_vol_' . md5($org);
        $c = function_exists('get_transient') ? get_transient($key) : false;
        if ($c !== false) {
            return (int) $c;
        }
        $first = wp_date('Y-m-01');
        $prev = gmdate('Y-m-01', (int) strtotime($first . ' -1 month'));
        $n = max((int) $count($first, null), (int) $count($prev, $first));
        if (function_exists('set_transient')) {
            set_transient($key, $n, 10 * MINUTE_IN_SECONDS);
        }
        return $n;
    }

    /** @return array{on:bool,pct:float,grid:array<string,array<string,int>>,billing:string,commission:float,note:string,until:string} */
    public static function get(string $org): array
    {
        $all = function_exists('get_option') ? get_option(self::OPTION) : [];
        $n = is_array($all) && isset($all[$org]) && is_array($all[$org]) ? $all[$org] : [];
        $until = (string) ($n['until'] ?? '');
        $grid = [];
        foreach ((array) ($n['grid'] ?? []) as $r => $row) {
            if (isset(self::ROUTES[$r]) && is_array($row)) {
                foreach (self::TIERS as $t) {
                    if (isset($row[$t]) && (int) $row[$t] > 0) {
                        $grid[$r][$t] = (int) $row[$t];
                    }
                }
            }
        }
        $on = !empty($n['on']) && ($until === '' || $until >= (function_exists('wp_date') ? wp_date('Y-m-d') : gmdate('Y-m-d')));
        return ['on' => $on, 'pct' => max(0.0, min(60.0, (float) ($n['pct'] ?? 0))), 'grid' => $grid, 'billing' => self::billingOf($n), 'volume' => !empty($n['volume']),
            'commission' => max(0.0, min(40.0, (float) ($n['commission'] ?? 0))), 'note' => (string) ($n['note'] ?? ''), 'until' => $until, 'set' => !empty($n['on'])];
    }

    /**
     * Règlement d'un compte société ou partenaire, indépendant des tarifs négociés.
     * Par défaut : facture mensuelle au tarif public (un collaborateur n'avance jamais les frais).
     * @param array<string,mixed> $n
     */
    private static function billingOf(array $n): string
    {
        return ($n['billing'] ?? 'invoice') === 'card' ? 'card' : 'invoice';
    }

    /** Change uniquement le mode de règlement du compte, sans toucher aux tarifs. */
    public static function saveBilling(string $org, string $mode): array
    {
        $all = get_option(self::OPTION);
        $all = is_array($all) ? $all : [];
        $row = is_array($all[$org] ?? null) ? $all[$org] : [];
        $row['billing'] = $mode === 'card' ? 'card' : 'invoice';
        $all[$org] = $row;
        update_option(self::OPTION, $all, false);
        return self::get($org);
    }

    /** @param array<string,mixed> $in */
    public static function save(string $org, array $in): array
    {
        $all = get_option(self::OPTION);
        $all = is_array($all) ? $all : [];
        $grid = [];
        foreach ((array) ($in['grid'] ?? []) as $r => $row) {
            if (!isset(self::ROUTES[$r]) || !is_array($row)) {
                continue;
            }
            foreach (self::TIERS as $t) {
                $v = (int) round((float) str_replace([',', ' ', '€'], ['.', '', ''], (string) ($row[$t] ?? '')));
                if ($v > 0 && $v < 100000) {
                    $grid[$r][$t] = $v;
                }
            }
        }
        $all[$org] = [
            'on' => !empty($in['on']), 'pct' => max(0.0, min(60.0, (float) str_replace(',', '.', (string) ($in['pct'] ?? 0)))), 'grid' => $grid,
            'billing' => isset($in['billing']) ? (($in['billing'] === 'card') ? 'card' : 'invoice') : self::billingOf(is_array($all[$org] ?? null) ? $all[$org] : []), 'volume' => !empty($in['volume']), 'commission' => max(0.0, min(40.0, (float) str_replace(',', '.', (string) ($in['commission'] ?? 0)))),
            'note' => trim(mb_substr(sanitize_text_field((string) ($in['note'] ?? '')), 0, 300)), 'until' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($in['until'] ?? '')) ? (string) $in['until'] : '',
        ];
        update_option(self::OPTION, $all, false);
        return self::get($org);
    }

    /**
     * Applique le tarif négocié à un devis public. Le devis garde le prix public (public_amount) pour l'affichage.
     * @param array<string,mixed>|null $quote
     * @return array<string,mixed>|null
     */
    public static function apply(?array $quote, string $org, int $volumeCount = -1): ?array
    {
        if ($quote === null || $org === '') {
            return $quote;
        }
        $n = self::get($org);
        if (!$n['on']) {
            return $quote;
        }
        // Palier de volume : la remise la plus favorable entre celle de l'accord et celle du palier atteint.
        $tierLine = '';
        if ($n['volume'] && $volumeCount >= 0) {
            $v = self::volumePct($volumeCount);
            if ($v['pct'] > $n['pct']) {
                $n['pct'] = $v['pct'];
                $tierLine = 'Palier ' . rtrim(rtrim(number_format($v['pct'], 1, ',', ''), '0'), ',') . ' %';
            }
        }
        $tier = (string) ($quote['tier'] ?? '');
        $route = (string) ($quote['route'] ?? '');
        $unit = (float) ($quote['unit'] ?? 0);
        $mult = (int) ($quote['mult'] ?? 1);
        $amount = (float) $quote['amount'];
        $fixed = $n['grid'][$route][$tier] ?? null;
        if ($fixed !== null && $unit > 0) {
            $new = $amount - $unit * $mult + $fixed * $mult; // les options (Greeter…) restent au tarif public
        } elseif ($n['pct'] > 0) {
            $new = $amount * (1 - $n['pct'] / 100);
        } else {
            return $quote;
        }
        $new = (int) round($new);
        if ($new >= (int) $quote['amount']) {
            return $quote;
        }
        $quote['public_amount'] = (int) $quote['amount'];
        $quote['amount'] = $new;
        $quote['negotiated'] = true;
        $quote['lines'] = array_merge($quote['lines'] ?? [], [$tierLine !== '' && $fixed === null ? 'Tarif négocié · ' . $tierLine : 'Tarif négocié']);
        return $quote;
    }
}
