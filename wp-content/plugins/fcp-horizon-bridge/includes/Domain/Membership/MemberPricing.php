<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Remise membre, calculée UNIQUEMENT côté serveur.
 *
 *  1. Choix du pourcentage : la règle la plus précise qui correspond (formule, prestation,
 *     gamme, destination), active et dans sa période. Sans règle : aucune remise
 *     (« aucune remise automatique sur une prestation non éligible »).
 *  2. Contrôle de rentabilité : le prix membre HT doit couvrir le coût de la course
 *     avec la marge minimale réglée par la Maison. Sinon la remise est réduite
 *     (« jusqu'à X % ») — jamais le coût ni la marge ne sortent de ce calcul.
 */
final class MemberPricing
{
    /** TVA du transport de personnes. */
    public const VAT = 0.10;

    /**
     * @param array<int,array<string,mixed>> $rules  lignes membership_discounts
     * @param array{plan:string,service:string,range:string,route:?string,date:string} $ctx
     */
    public static function ruleFor(array $rules, array $ctx): ?array
    {
        $best = null;
        $bestScore = -1;
        foreach ($rules as $r) {
            if (($r['status'] ?? '') !== 'active') {
                continue;
            }
            if (!empty($r['valid_from']) && $ctx['date'] < (string) $r['valid_from']) {
                continue;
            }
            if (!empty($r['valid_to']) && $ctx['date'] > (string) $r['valid_to']) {
                continue;
            }
            $score = 0;
            foreach ([['plan_code', 'plan', 8], ['service', 'service', 4], ['range_code', 'range', 2], ['destination', 'route', 1]] as [$col, $key, $w]) {
                $v = $r[$col] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                if ((string) $v !== (string) ($ctx[$key] ?? '')) {
                    continue 2;
                }
                $score += $w;
            }
            if ($score > $bestScore) {
                $best = $r;
                $bestScore = $score;
            }
        }
        return $best;
    }

    /**
     * Prix membre.
     *
     * @param int        $publicCents prix public TTC
     * @param float      $pct         pourcentage visé
     * @param int|null   $costCents   coût de la course (sous-traitance, TTC versé) ; null si inconnu
     * @param float      $minMargin   marge minimale sur le HT, en %
     * @return array{pct:float,price_cents:int,saving_cents:int,capped:bool}
     */
    public static function apply(int $publicCents, float $pct, ?int $costCents, float $minMargin): array
    {
        $pct = max(0.0, min(50.0, $pct));
        if ($publicCents <= 0 || $pct <= 0) {
            return ['pct' => 0.0, 'price_cents' => max(0, $publicCents), 'saving_cents' => 0, 'capped' => false];
        }
        $capped = false;
        if ($costCents !== null && $costCents > 0) {
            // Plus petit prix TTC acceptable : HT ≥ coût / (1 − marge).
            $floorHt = $costCents / max(0.01, 1 - $minMargin / 100);
            $floorTtc = (int) ceil($floorHt * (1 + self::VAT));
            $maxPct = $floorTtc >= $publicCents ? 0.0 : floor((1 - $floorTtc / $publicCents) * 1000) / 10;
            if ($maxPct < $pct) {
                $pct = max(0.0, $maxPct);
                $capped = true;
            }
        }
        $price = (int) round($publicCents * (1 - $pct / 100));
        return ['pct' => $pct, 'price_cents' => $price, 'saving_cents' => $publicCents - $price, 'capped' => $capped];
    }
}
