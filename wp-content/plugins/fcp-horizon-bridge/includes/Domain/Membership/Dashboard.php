<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Pilotage financier interne : deux tableaux indépendants (Private, Corporate) et une synthèse.
 *
 * Principes du cahier des charges :
 *  - la valeur publique d'une prestation incluse n'est JAMAIS un chiffre d'affaires ;
 *  - aucun coût forfaitaire n'est imputé (pas de 35 € par Silver) : seuls les coûts réellement engagés
 *    (cost_cents renseigné à la clôture de la course) entrent dans les marges ;
 *  - mensualités comptées quand elles sont payées.
 */
final class Dashboard
{
    /**
     * @param array<int,array<string,mixed>> $members   adhésions (avec plan.code, version.price_basis)
     * @param array<int,array<string,mixed>> $billing
     * @param array<int,array<string,mixed>> $usages
     * @param array<int,array<string,mixed>> $entitlements
     * @param array<int,array<string,mixed>> $permissions corporate_permissions
     * @return array<string,mixed>
     */
    public static function build(array $members, array $billing, array $usages, array $entitlements = [], array $permissions = [], float $vatPct = 20.0): array
    {
        $byId = [];
        foreach ($members as $m) {
            $byId[(string) $m['id']] = $m;
        }
        $seg = static fn (string $id): string => (string) ($byId[$id]['segment'] ?? '');
        $z = static fn (): array => [
            'members' => 0, 'by_plan' => [], 'subscriptions_ttc' => 0, 'subscriptions_ht' => 0, 'paid_rides' => 0,
            'included_value' => 0, 'included_cost' => 0, 'upgrade_value' => 0, 'upgrade_cost' => 0, 'discounts' => 0,
            'margin' => 0, 'granted' => 0.0, 'consumed' => 0.0, 'consumption_pct' => null, 'renewals' => 0, 'cancellations' => 0,
            'pending' => 0, 'late' => 0, 'costs_missing' => 0,
        ];
        $out = ['private' => $z(), 'corporate' => $z()];
        $holders = ['private' => [], 'corporate' => []];
        foreach ($members as $m) {
            $s = (string) $m['segment'];
            if (!isset($out[$s])) {
                continue;
            }
            $code = (string) ($m['plan']['code'] ?? '');
            if (in_array($m['status'], ['active', 'suspended'], true)) {
                $out[$s]['members']++;
                $out[$s]['by_plan'][$code] = ($out[$s]['by_plan'][$code] ?? 0) + 1;
            }
            if ($m['status'] === 'pending') {
                $out[$s]['pending']++;
            }
            if ($m['status'] === 'cancelled') {
                $out[$s]['cancellations']++;
            }
            if (in_array($m['payment_state'] ?? '', ['late', 'paused', 'suspended'], true)) {
                $out[$s]['late']++;
            }
            $holders[$s][(string) ($m['contact_id'] ?? $m['organization_id'] ?? '')][] = $code;
        }
        // Conversions (titulaires passés par la formule de départ puis montés en gamme).
        $conv = static function (array $h, string $from, string $to): ?float {
            $a = 0;
            $b = 0;
            foreach ($h as $codes) {
                if (in_array($from, $codes, true)) {
                    $a++;
                    if (in_array($to, $codes, true)) {
                        $b++;
                    }
                }
            }
            return $a > 0 ? round($b / $a * 100, 1) : null;
        };
        $out['private']['conversion_silver_gold'] = $conv($holders['private'], 'private_silver', 'private_gold');
        $out['private']['conversion_gold_signature'] = $conv($holders['private'], 'private_gold', 'private_signature');

        $vat = 1 + max(0.0, $vatPct) / 100;
        $perCompany = [];
        foreach ($billing as $b) {
            $s = $seg((string) $b['membership_id']);
            if (!isset($out[$s]) || $b['status'] !== 'paid') {
                continue;
            }
            $ht = $b['basis'] === 'ht' ? (int) $b['amount_cents'] : (int) round($b['amount_cents'] / $vat);
            $out[$s]['subscriptions_ht'] += $ht;
            $out[$s]['subscriptions_ttc'] += $b['basis'] === 'ht' ? (int) round($b['amount_cents'] * $vat) : (int) $b['amount_cents'];
            if ($s === 'corporate') {
                $perCompany[(string) $b['membership_id']]['revenue'] = ($perCompany[(string) $b['membership_id']]['revenue'] ?? 0) + $ht;
            }
        }
        $users = [];
        foreach ($usages as $u) {
            $s = $seg((string) $u['membership_id']);
            if (!isset($out[$s]) || $u['status'] !== 'realized') {
                continue;
            }
            $cost = $u['cost_cents'] !== null ? (int) $u['cost_cents'] : null;
            switch ($u['kind']) {
                case 'discount':
                    $out[$s]['discounts'] += (int) $u['saving_cents'];
                    $out[$s]['paid_rides'] += (int) $u['paid_cents'];
                    break;
                case 'included':
                    $out[$s]['included_value'] += (int) $u['public_value_cents'];
                    $out[$s]['included_cost'] += (int) $cost;
                    $out[$s]['costs_missing'] += $cost === null ? 1 : 0;
                    break;
                case 'upgrade':
                    $out[$s]['upgrade_value'] += (int) $u['saving_cents'];
                    $out[$s]['upgrade_cost'] += (int) $cost;
                    $out[$s]['paid_rides'] += (int) $u['paid_cents'];
                    $out[$s]['costs_missing'] += $cost === null ? 1 : 0;
                    break;
            }
            if ($s === 'corporate') {
                $mid = (string) $u['membership_id'];
                $perCompany[$mid]['cost'] = ($perCompany[$mid]['cost'] ?? 0) + (int) $cost;
                $perCompany[$mid]['extra'] = ($perCompany[$mid]['extra'] ?? 0) + (int) $u['paid_cents'];
                $who = (string) ($u['beneficiary_contact_id'] ?? '');
                $users[$who] = ($users[$who] ?? 0) + 1;
            }
        }
        foreach ($entitlements as $e) {
            $s = $seg((string) $e['membership_id']);
            if (isset($out[$s])) {
                $out[$s]['granted'] += (float) $e['granted'];
                $out[$s]['consumed'] += (float) $e['consumed'];
            }
        }
        foreach (['private', 'corporate'] as $s) {
            // Marge des abonnements : mensualités HT encaissées − coûts réels des droits consommés.
            $out[$s]['margin'] = $out[$s]['subscriptions_ht'] - $out[$s]['included_cost'] - $out[$s]['upgrade_cost'];
            $out[$s]['consumption_pct'] = $out[$s]['granted'] > 0 ? round($out[$s]['consumed'] / $out[$s]['granted'] * 100, 1) : null;
        }
        $companies = [];
        foreach ($perCompany as $mid => $p) {
            $companies[] = ['membership_id' => $mid, 'name' => (string) ($byId[$mid]['organization']['name'] ?? ''), 'plan' => (string) ($byId[$mid]['plan']['name'] ?? ''),
                'revenue_ht' => (int) ($p['revenue'] ?? 0), 'extra' => (int) ($p['extra'] ?? 0), 'cost' => (int) ($p['cost'] ?? 0), 'margin' => (int) ($p['revenue'] ?? 0) - (int) ($p['cost'] ?? 0)];
        }
        usort($companies, static fn ($a, $b) => $a['margin'] <=> $b['margin']);
        $centers = [];
        $center = [];
        foreach ($permissions as $p) {
            $center[(string) $p['contact_id']] = (string) ($p['cost_center'] ?? '');
        }
        foreach ($users as $who => $n) {
            $k = $center[$who] ?? '';
            $centers[$k !== '' ? $k : 'Sans centre de coûts'] = ($centers[$k !== '' ? $k : 'Sans centre de coûts'] ?? 0) + $n;
        }
        $out['corporate']['companies'] = $companies;
        $out['corporate']['by_user'] = $users;
        $out['corporate']['by_cost_center'] = $centers;
        $out['corporate']['bespoke'] = $out['corporate']['by_plan']['corporate_bespoke'] ?? 0;
        $out['global'] = [
            'members'           => $out['private']['members'] + $out['corporate']['members'],
            'subscriptions_ht'  => $out['private']['subscriptions_ht'] + $out['corporate']['subscriptions_ht'],
            'costs'             => $out['private']['included_cost'] + $out['private']['upgrade_cost'] + $out['corporate']['included_cost'] + $out['corporate']['upgrade_cost'],
            'discounts'         => $out['private']['discounts'] + $out['corporate']['discounts'],
            'margin'            => $out['private']['margin'] + $out['corporate']['margin'],
            'vat_pct_used'      => $vatPct,
        ];
        return $out;
    }
}
