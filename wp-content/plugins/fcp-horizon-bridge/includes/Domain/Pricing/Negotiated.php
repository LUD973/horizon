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
        return ['on' => $on, 'pct' => max(0.0, min(60.0, (float) ($n['pct'] ?? 0))), 'grid' => $grid, 'billing' => ($n['billing'] ?? '') === 'invoice' ? 'invoice' : 'card',
            'commission' => max(0.0, min(40.0, (float) ($n['commission'] ?? 0))), 'note' => (string) ($n['note'] ?? ''), 'until' => $until, 'set' => !empty($n['on'])];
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
            'billing' => ($in['billing'] ?? '') === 'invoice' ? 'invoice' : 'card', 'commission' => max(0.0, min(40.0, (float) str_replace(',', '.', (string) ($in['commission'] ?? 0)))),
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
    public static function apply(?array $quote, string $org): ?array
    {
        if ($quote === null || $org === '') {
            return $quote;
        }
        $n = self::get($org);
        if (!$n['on']) {
            return $quote;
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
        $quote['lines'] = array_merge($quote['lines'] ?? [], ['Tarif négocié']);
        return $quote;
    }
}
