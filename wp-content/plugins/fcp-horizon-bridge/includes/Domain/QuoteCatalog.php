<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Tarifs repris dans l'éditeur de devis : pour chaque prestation de la grille, le prix client TTC et le coût
 * (rémunération du chauffeur ou du transporteur, TTC) de chaque gamme. Le gérant reste libre de les modifier.
 *
 * - Confort, Business, First, Van : grille publique (Finances) et grille de sous-traitance.
 *   Coût inconnu dans la grille de sous-traitance (Confort hors forfait) : règle en pourcentage (70 % par défaut).
 * - Sprinter, Minibus, Autocar : grille « groupes » des réglages des devis ; coût = prix sans la marge réglée
 *   (20 % par défaut), comme pour les propositions des autocaristes.
 *
 * Pur : les grilles sont passées en paramètre (testable sans WordPress).
 */
final class QuoteCatalog
{
    public const STANDARD = ['c', 'e', 's', 'v'];
    public const GROUPS = ['p', 'm', 'a'];
    /** Lignes de la grille groupes (réglages des devis). */
    public const GROUP_ROWS = ['airport' => 'Paris ↔ aéroport', 'ville' => 'Transfert dans Paris', 'hour' => 'Heure de mise à disposition', 'half' => 'Demi-journée (5 h)', 'day' => 'Journée (10 h)'];

    /**
     * @param array<string,mixed> $grid    PriceCalculator::grid()
     * @param array<string,mixed> $sub     Finance::rules()['sub']['grid'] (gamme → trajet → montant|null)
     * @param array<string,mixed> $tours   PriceCalculator::tourGrid()
     * @param array<string,array<string,float|null>> $groups gamme groupe → ligne → prix TTC|null
     * @return array<int,array<string,mixed>>
     */
    public static function build(array $grid, array $sub, array $tours, array $groups, float $pct = 70.0, float $groupMargin = 20.0): array
    {
        $out = [];
        $cost = static function (string $t, ?float $price, $subVal) use ($pct): ?float {
            if ($price === null) {
                return null;
            }
            if ($subVal !== null && is_numeric($subVal)) {
                return round((float) $subVal, 2);
            }
            return round($price * $pct / 100);
        };
        $groupCost = static fn (?float $price): ?float => $price === null ? null : round($price / (1 + $groupMargin / 100));
        $row = static function (string $k, string $label, string $sub, string $title, float $hours, array $prices, array $costs, bool $perHour = false): array {
            return ['k' => $k, 'label' => $label, 'sub' => $sub, 'title' => $title, 'hours' => $hours, 'perHour' => $perHour, 'prices' => $prices, 'costs' => $costs];
        };
        $std = static function (callable $priceOf, callable $subOf, string $groupRow = '') use ($cost, $groupCost, $groups): array {
            $p = [];
            $c = [];
            foreach (self::STANDARD as $t) {
                $v = $priceOf($t);
                $p[$t] = $v !== null ? (float) $v : null;
                $c[$t] = $cost($t, $p[$t], $subOf($t));
            }
            foreach (self::GROUPS as $t) {
                $v = $groupRow !== '' ? ($groups[$t][$groupRow] ?? null) : null;
                $p[$t] = $v !== null && (float) $v > 0 ? (float) $v : null;
                $c[$t] = $groupCost($p[$t]);
            }
            return [$p, $c];
        };
        $sg = static fn (string $t, string $route) => $sub[$t][$route] ?? null;

        $transfers = [
            ['airport', 'Paris ↔ CDG, Orly ou Le Bourget', 'Transfert aéroport', 'prices', 'airport', 'cdg_paris', 'airport'],
            ['cdgorly', 'CDG ↔ Orly', 'Transfert entre Roissy-CDG et Orly', 'prices', 'cdgorly', 'cdg_orly', ''],
            ['beauvais', 'Paris ↔ Beauvais', 'Transfert aéroport de Beauvais', 'prices', 'beauvais', 'bva_paris', ''],
            ['disney', 'Paris ↔ Disneyland', 'Transfert vers Disneyland Paris', 'prices', 'disney', 'paris_disney', ''],
            ['ville', 'Trajet dans Paris', 'Transfert dans Paris', 'prices', 'ville', 'paris_paris', 'ville'],
            ['gare', 'Gare (dans Paris)', 'Accueil en gare et transfert', 'prices', 'gare', 'paris_paris', 'ville'],
            ['petite', 'Paris ↔ petite couronne', 'Transfert', 'zones', 'petite', 'paris_banl', ''],
            ['grande', 'Paris ↔ grande couronne', 'Transfert', 'zones', 'grande', '', ''],
        ];
        foreach ($transfers as [$k, $label, $title, $sec, $key, $route, $gr]) {
            [$p, $c] = $std(static fn (string $t) => $grid[$sec][$key][$t] ?? null, static fn (string $t) => $route !== '' ? $sg($t, $route) : null, $gr);
            $out[] = $row($k, $label, 'transfer', $title, 0, $p, $c);
        }
        // Mise à disposition : à l'heure (prix par heure), demi-journée, journée.
        [$p, $c] = $std(static fn (string $t) => $grid['hourly'][$t] ?? null, static fn (string $t) => $sg($t, 'hour'), 'hour');
        $out[] = $row('hour', 'Mise à disposition, à l’heure', 'hourly', 'Mise à disposition', 3, $p, $c, true);
        foreach (['half' => [5, 'Demi-journée (5 h)', 'Mise à disposition, demi-journée de 5 heures'], 'day' => [10, 'Journée (10 h)', 'Mise à disposition, journée de 10 heures']] as $k => [$h, $label, $title]) {
            [$p, $c] = $std(static fn (string $t) => $grid['prices'][$k][$t] ?? null, static fn (string $t) => ($v = $sg($t, 'hour')) !== null ? (float) $v * $h : null, $k);
            $out[] = $row($k, $label, 'hourly', $title, (float) $h, $p, $c);
        }
        // City tours et excursions (coût : heures × tarif horaire de sous-traitance).
        foreach ($tours['tours'] ?? [] as $k => $t) {
            foreach (['P' => '', 'G' => ' avec guide-conférencier'] as $v => $suffix) {
                if (!is_array($t[$v] ?? null)) {
                    continue;
                }
                $h = (float) $t['h'];
                // Avec guide : le supplément (écart avec la formule sans guide) est reversé au guide-conférencier.
                $guide = static fn (string $r): float => $v === 'G' && isset($t['G'][$r], $t['P'][$r]) ? (float) $t['G'][$r] - (float) $t['P'][$r] : 0.0;
                [$p, $c] = $std(static fn (string $r) => $t[$v][$r] ?? null, static fn (string $r) => ($x = $sg($r, 'hour')) !== null ? (float) $x * $h + $guide($r) : null);
                $out[] = $row('tour_' . $k . $v, $t['n'] . $suffix . ' · ' . (int) $h . ' h', 'tour', $t['n'] . $suffix, $h, $p, $c);
            }
        }
        foreach ($tours['excs'] ?? [] as $k => $x) {
            $h = (float) $x['h'];
            $fee = $h <= 6 ? 300.0 : 450.0;
            foreach (['' => 0.0, ' avec guide-conférencier' => $fee] as $suffix => $add) {
                [$p, $c] = $std(static fn (string $r) => isset($x['P'][$r]) ? (float) $x['P'][$r] + $add : null, static fn (string $r) => ($y = $sg($r, 'hour')) !== null ? (float) $y * $h + $add : null);
                $out[] = $row('exc_' . $k . ($add > 0 ? 'G' : 'P'), $x['n'] . $suffix . ' · ' . (int) $h . ' h', 'excursion', $x['n'] . ($add > 0 ? $suffix : ', visite libre'), $h, $p, $c);
            }
        }
        $greeter = (float) ($grid['greeter'] ?? 250);
        $out[] = $row('greeter', 'Greeter (accueil sous douane)', 'service', 'Greeter en zone sous douane', 0, ['' => $greeter], ['' => null]);
        return $out;
    }
}
