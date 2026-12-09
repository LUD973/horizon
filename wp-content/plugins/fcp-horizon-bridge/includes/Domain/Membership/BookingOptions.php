<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Choix proposés au membre avant de confirmer une réservation.
 *
 * Règles du cahier des charges :
 *  - INCLUS : transfert Business (ou heures de mise à disposition Business) → 0 € supplémentaire.
 *  - SURCLASSEMENT OFFERT : un seul niveau (Confort → Business, Business → First / Classe S),
 *    le membre paie le prix public de la gamme réservée ; Van, Maybach et groupes exclus.
 *  - TARIF MEMBRE : remise sur le prix public, après contrôle de rentabilité.
 *  - Remise et surclassement ne se cumulent jamais ; transfert inclus + surclassement, oui.
 *  - Rien n'est consommé sans le choix du membre : ce calcul ne fait que proposer.
 *
 * Toutes les valeurs sont en centimes TTC, recalculées côté serveur à chaque appel.
 */
final class BookingOptions
{
    /**
     * @param array{
     *   service:string, range:string, route:?string, hours:int,
     *   public:array<string,?int>, cost:array<string,?int>,
     *   discount_pct:float, min_margin:float,
     *   balances:array<string,float>, paths:array<string,string>, excluded:array<int,string>,
     *   included_routes:array<int,string>, can_included:bool, can_upgrade:bool, plan_name:string
     * } $c
     * @return array<int,array<string,mixed>>
     */
    public static function build(array $c): array
    {
        $range = $c['range'];
        $pub = $c['public'][$range] ?? null;
        if ($pub === null || $pub <= 0) {
            return []; // sur devis : la Maison applique les avantages à la main
        }
        $bal = $c['balances'];
        $out = [];
        $upTo = self::upgradeTarget($range, $c['paths'], $c['excluded']);
        $upPub = $upTo !== null ? ($c['public'][$upTo] ?? null) : null;
        $upKind = ($bal['upgrade'] ?? 0) >= 1 ? 'upgrade' : (($bal['welcome_upgrade'] ?? 0) >= 1 ? 'welcome_upgrade' : null);
        $canUp = $c['can_upgrade'] && $upTo !== null && $upPub !== null && $upPub > $pub && $upKind !== null;

        // 1. Tarif membre
        $m = MemberPricing::apply($pub, $c['discount_pct'], $c['cost'][$range] ?? null, $c['min_margin']);
        if ($m['pct'] > 0) {
            $out[] = self::opt('member_rate', Catalog::TAG_MEMBER_RATE . ' · −' . Catalog::pct($m['pct']) . ' %', 'Mon tarif membre ' . $c['plan_name'], $range, $pub, $m['price_cents'], [], $bal, ['pct' => $m['pct']]);
        } else {
            $out[] = self::opt('public', Catalog::TAG_EXTRA, 'Tarif habituel', $range, $pub, $pub, [], $bal, []);
        }

        // 2. Inclus
        $incl = null;
        if ($c['can_included'] && $c['service'] === 'transfer' && in_array($range, ['c', 'e'], true)
            && in_array((string) $c['route'], $c['included_routes'], true) && ($bal['transfer_business'] ?? 0) >= 1) {
            $bizPub = $c['public']['e'] ?? $pub;
            $incl = self::opt('included', Catalog::TAG_INCLUDED, 'Utiliser un transfert inclus', 'e', $bizPub, 0, ['transfer_business' => 1], $bal, []);
        } elseif ($c['can_included'] && $c['service'] === 'dispo' && $range === 'e' && $c['hours'] > 0 && ($bal['dispo_hours'] ?? 0) > 0) {
            $h = $c['hours'];
            $use = (float) min($h, floor((float) $bal['dispo_hours']));
            if ($use >= 1) {
                $restPub = (int) round($pub * ($h - $use) / $h);
                $rest = $restPub > 0 ? MemberPricing::apply($restPub, $c['discount_pct'], null, $c['min_margin'])['price_cents'] : 0;
                $label = $use >= $h ? 'Utiliser mes heures incluses' : 'Utiliser ' . (int) $use . ' h incluses, le reste au tarif membre';
                $incl = self::opt('included', Catalog::TAG_INCLUDED, $label, 'e', $pub, $rest, ['dispo_hours' => $use], $bal, ['hours' => $use]);
            }
        }
        if ($incl !== null) {
            $out[] = $incl;
        }

        // 3. Surclassement offert (au prix public de la gamme réservée, sans remise)
        if ($canUp) {
            $out[] = self::opt('upgrade', Catalog::TAG_UPGRADE, Catalog::RANGES[$upTo] . ' au prix ' . Catalog::RANGES[$range], $upTo, (int) $upPub, $pub, [$upKind => 1], $bal, ['from' => $range]);
        }

        // 4. Transfert inclus + surclassement (Business → First / Classe S)
        if ($incl !== null && $c['service'] === 'transfer' && $c['can_upgrade']) {
            $to = self::upgradeTarget('e', $c['paths'], $c['excluded']);
            $toPub = $to !== null ? ($c['public'][$to] ?? null) : null;
            if ($to !== null && $toPub !== null && $upKind !== null) {
                $out[] = self::opt('included_upgrade', Catalog::TAG_INCLUDED . ' + ' . Catalog::TAG_UPGRADE, 'Transfert inclus et ' . Catalog::RANGES[$to], $to, (int) $toPub, 0, ['transfer_business' => 1, $upKind => 1], $bal, ['from' => 'e', 'business_cents' => (int) ($c['public']['e'] ?? 0)]);
            }
        }
        return $out;
    }

    /** Gamme obtenue par un surclassement, ou null (Van, Maybach, groupes : jamais). */
    public static function upgradeTarget(string $range, array $paths, array $excluded): ?string
    {
        if (in_array($range, $excluded, true) || !isset($paths[$range])) {
            return null;
        }
        $to = $paths[$range];
        return in_array($to, $excluded, true) ? null : $to;
    }

    /** Retrouve l'option choisie par le membre parmi celles recalculées. */
    public static function pick(array $options, string $code): ?array
    {
        foreach ($options as $o) {
            if ($o['code'] === $code) {
                return $o;
            }
        }
        return null;
    }

    /**
     * @param array<string,float> $uses
     * @param array<string,float> $bal
     * @param array<string,mixed> $extra
     * @return array<string,mixed>
     */
    private static function opt(string $code, string $tag, string $label, string $vehicle, int $public, int $pay, array $uses, array $bal, array $extra): array
    {
        $after = [];
        foreach ($uses as $k => $q) {
            $after[$k] = max(0.0, (float) ($bal[$k] ?? 0) - $q);
        }
        return [
            'code'          => $code,
            'tag'           => $tag,
            'label'         => $label,
            'vehicle'       => $vehicle,
            'vehicle_label' => Catalog::RANGES[$vehicle] ?? $vehicle,
            'public_cents'  => $public,
            'pay_cents'     => $pay,
            'saving_cents'  => max(0, $public - $pay),
            'uses'          => $uses,
            'balance_after' => $after,
        ] + $extra;
    }
}
