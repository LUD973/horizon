<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use DateTimeImmutable;
use FCP\Horizon\Domain\Membership\BillingPolicy;
use FCP\Horizon\Domain\Membership\BookingOptions;
use FCP\Horizon\Domain\Membership\CardToken;
use FCP\Horizon\Domain\Membership\Catalog;
use FCP\Horizon\Domain\Membership\CorporatePolicy;
use FCP\Horizon\Domain\Membership\Dashboard;
use FCP\Horizon\Domain\Membership\MemberPricing;
use FCP\Horizon\Domain\Membership\Qualification;
use FCP\Horizon\Domain\Membership\Savings;
use FCP\Horizon\Domain\Membership\Schedule;
use PHPUnit\Framework\TestCase;

/**
 * Cas chiffrés du cahier des charges Membership (Paris ↔ CDG : Confort 110, Business 135, First 220 € TTC).
 */
final class MembershipTest extends TestCase
{
    private const PUB = ['c' => 11000, 'e' => 13500, 's' => 22000, 'v' => 15000];

    private function ctx(array $over = []): array
    {
        $s = Catalog::settings([]);
        return $over + [
            'service' => 'transfer', 'range' => 'e', 'route' => 'airport', 'hours' => 0,
            'public' => self::PUB, 'cost' => [], 'discount_pct' => 7.0, 'min_margin' => 20.0,
            'balances' => ['transfer_business' => 12, 'upgrade' => 12],
            'paths' => $s['upgrade_paths'], 'excluded' => $s['upgrade_excluded'], 'included_routes' => $s['included_routes'],
            'can_included' => true, 'can_upgrade' => true, 'plan_name' => 'Gold',
        ];
    }

    public function testGoldMemberRate(): void
    {
        $m = MemberPricing::apply(13500, 7.0, null, 20.0);
        self::assertSame(12555, $m['price_cents']);
        self::assertSame(945, $m['saving_cents']);
    }

    public function testSignatureMemberRate(): void
    {
        $m = MemberPricing::apply(13500, 10.0, null, 20.0);
        self::assertSame(12150, $m['price_cents']);
        self::assertSame(1350, $m['saving_cents']);
    }

    public function testDiscountCappedByMargin(): void
    {
        // Coût 90 € : HT minimum 112,50 → TTC 123,75 → remise plafonnée à 8,3 % au lieu de 10 %.
        $m = MemberPricing::apply(13500, 10.0, 9000, 20.0);
        self::assertTrue($m['capped']);
        self::assertSame(8.3, $m['pct']);
        self::assertGreaterThanOrEqual(12375, $m['price_cents']);
        // Coût trop élevé : aucune remise.
        self::assertSame(0.0, MemberPricing::apply(13500, 10.0, 12000, 20.0)['pct']);
    }

    public function testMostSpecificDiscountRuleWins(): void
    {
        $rules = [
            ['status' => 'active', 'plan_code' => 'private_gold', 'pct' => 7],
            ['status' => 'active', 'plan_code' => 'private_gold', 'service' => 'transfer', 'range_code' => 'e', 'destination' => 'airport', 'pct' => 5],
            ['status' => 'draft', 'plan_code' => 'private_gold', 'service' => 'transfer', 'pct' => 9],
            ['status' => 'active', 'plan_code' => 'private_signature', 'pct' => 10],
        ];
        $ctx = ['plan' => 'private_gold', 'service' => 'transfer', 'range' => 'e', 'route' => 'airport', 'date' => '2027-03-18'];
        self::assertSame(5, MemberPricing::ruleFor($rules, $ctx)['pct']);
        self::assertSame(7, MemberPricing::ruleFor($rules, ['route' => 'ville'] + $ctx)['pct']);
        self::assertNull(MemberPricing::ruleFor($rules, ['plan' => 'private_silver'] + $ctx));
    }

    public function testExpiredRuleIgnored(): void
    {
        $rules = [['status' => 'active', 'plan_code' => 'private_gold', 'pct' => 7, 'valid_to' => '2027-01-31']];
        self::assertNull(MemberPricing::ruleFor($rules, ['plan' => 'private_gold', 'service' => 'transfer', 'range' => 'e', 'route' => null, 'date' => '2027-03-18']));
    }

    public function testBusinessBookingOffersFourChoices(): void
    {
        $o = BookingOptions::build($this->ctx());
        self::assertSame(['member_rate', 'included', 'upgrade', 'included_upgrade'], array_column($o, 'code'));
        $by = array_column($o, null, 'code');
        self::assertSame(12555, $by['member_rate']['pay_cents']);
        self::assertSame(0, $by['included']['pay_cents']);
        self::assertSame(['transfer_business' => 11.0], $by['included']['balance_after']);
        // Cas 2 : Business payant vers First : 135 payés, 85 économisés.
        self::assertSame('s', $by['upgrade']['vehicle']);
        self::assertSame(13500, $by['upgrade']['pay_cents']);
        self::assertSame(8500, $by['upgrade']['saving_cents']);
        // Cas 3 : transfert inclus + surclassement : 0 €, un de chaque déduit.
        self::assertSame(0, $by['included_upgrade']['pay_cents']);
        self::assertSame(['transfer_business' => 1, 'upgrade' => 1], $by['included_upgrade']['uses']);
    }

    public function testConfortUpgradeCase1(): void
    {
        $o = array_column(BookingOptions::build($this->ctx(['range' => 'c'])), null, 'code');
        self::assertSame('e', $o['upgrade']['vehicle']);
        self::assertSame(11000, $o['upgrade']['pay_cents']);
        self::assertSame(2500, $o['upgrade']['saving_cents']);
    }

    public function testNoDiscountAndUpgradeTogether(): void
    {
        foreach (BookingOptions::build($this->ctx()) as $o) {
            if (isset($o['uses']['upgrade'])) {
                self::assertArrayNotHasKey('pct', $o);
                self::assertNotSame('member_rate', $o['code']);
            }
        }
    }

    public function testVanAndFirstNeverUpgraded(): void
    {
        self::assertNull(BookingOptions::upgradeTarget('v', ['c' => 'e', 'e' => 's'], ['v']));
        self::assertNull(BookingOptions::upgradeTarget('s', ['c' => 'e', 'e' => 's'], ['v']));
        $codes = array_column(BookingOptions::build($this->ctx(['range' => 'v'])), 'code');
        self::assertNotContains('upgrade', $codes);
        self::assertNotContains('included', $codes);
    }

    public function testIncludedOnlyOnEligibleRoutes(): void
    {
        $codes = array_column(BookingOptions::build($this->ctx(['route' => 'beauvais'])), 'code');
        self::assertNotContains('included', $codes);
        self::assertContains('upgrade', $codes);
    }

    public function testNoBalanceNoOption(): void
    {
        $codes = array_column(BookingOptions::build($this->ctx(['balances' => ['transfer_business' => 0, 'upgrade' => 0]])), 'code');
        self::assertSame(['member_rate'], $codes);
    }

    public function testWelcomeUpgradeForSilver(): void
    {
        $o = BookingOptions::build($this->ctx(['discount_pct' => 0.0, 'balances' => ['welcome_upgrade' => 1], 'plan_name' => 'Silver']));
        self::assertSame(['public', 'upgrade'], array_column($o, 'code'));
        self::assertSame(['welcome_upgrade' => 1], $o[1]['uses']);
    }

    public function testCorporatePermissionsBlockRights(): void
    {
        $codes = array_column(BookingOptions::build($this->ctx(['can_included' => false, 'can_upgrade' => false])), 'code');
        self::assertSame(['member_rate'], $codes);
    }

    public function testDispoHoursPartiallyIncluded(): void
    {
        $o = array_column(BookingOptions::build($this->ctx(['service' => 'dispo', 'hours' => 4, 'route' => null, 'public' => ['e' => 36000], 'discount_pct' => 10.0, 'balances' => ['dispo_hours' => 3]])), null, 'code');
        self::assertSame(3.0, $o['included']['hours']);
        self::assertSame(8100, $o['included']['pay_cents']); // 1 h restante : 90 € − 10 %
    }

    public function testOnQuoteReturnsNoOption(): void
    {
        self::assertSame([], BookingOptions::build($this->ctx(['public' => ['e' => null]])));
    }

    public function testSilverQualificationCounting(): void
    {
        $paid = ['status' => 'closed', 'paid_cents' => 13500, 'refunded_cents' => 0, 'amount_cents' => 13500, 'included' => false, 'payment_status' => 'paid'];
        self::assertTrue(Qualification::counts($paid)[0]);
        self::assertFalse(Qualification::counts(['status' => 'rejected'] + $paid)[0]);
        self::assertFalse(Qualification::counts(['refunded_cents' => 500] + $paid)[0]);
        self::assertFalse(Qualification::counts(['included' => true] + $paid)[0]);
        self::assertFalse(Qualification::counts(['paid_cents' => 10000] + $paid)[0]);
        self::assertFalse(Qualification::counts(['payment_status' => 'offered'] + $paid)[0]);
    }

    public function testSilverRollingWindow(): void
    {
        $rides = [];
        foreach (['2026-05-01', '2026-07-10', '2026-08-02', '2026-09-15', '2026-11-20'] as $d) {
            $rides[] = ['service_date' => $d, 'counted' => true];
        }
        $rides[] = ['service_date' => '2026-12-01', 'counted' => false];
        $p = Qualification::progress($rides, new DateTimeImmutable('2026-12-09'));
        self::assertSame(4, $p['done']);          // la course de mai est sortie de la fenêtre
        self::assertSame(2, $p['remaining']);
        self::assertFalse($p['qualified']);
        self::assertSame('2027-01-10', $p['next_drop']);
        self::assertSame('Plus que 2 courses pour accéder gratuitement à vos privilèges Silver.', Qualification::message(4, 6));
    }

    public function testSilverNotifications(): void
    {
        self::assertNotNull(Qualification::notification(2, 3));
        self::assertNull(Qualification::notification(3, 4));
        self::assertNotNull(Qualification::notification(4, 5));
        self::assertStringContainsString('membre Silver', (string) Qualification::notification(5, 6));
    }

    public function testScheduleYearlyAndMonthlyGrants(): void
    {
        $terms = Catalog::terms(['carry_over_months' => 3, 'entitlements' => [
            'transfer_business' => ['qty' => 48, 'per' => 'year'],
            'dispo_hours' => ['qty' => 6, 'per' => 'month', 'carry' => true],
            'concierge' => ['qty' => 30, 'per' => 'month', 'carry' => false],
        ]]);
        $g = array_column(Schedule::due('m1', $terms, new DateTimeImmutable('2027-03-14'), new DateTimeImmutable('2027-05-20')), null, 'kind');
        self::assertSame(48.0, $g['transfer_business']['qty']);
        self::assertSame('2027-03-14', $g['transfer_business']['start']);
        self::assertSame('2028-03-13', $g['transfer_business']['expires']);
        self::assertSame('2027-05-14', $g['dispo_hours']['start']);
        self::assertSame('2027-09-13', $g['dispo_hours']['expires']);   // cumul limité à 3 mois de report
        self::assertSame('2027-06-13', $g['concierge']['expires']);     // non cumulable
        self::assertSame('grant:m1:dispo_hours:2027-05-14', $g['dispo_hours']['key']);
    }

    public function testCardTokenSignedAndShortLived(): void
    {
        $t = CardToken::issue(['m' => '6f1c2a54-1b9e-4c43-9d55-0d2f6c2b8a11', 'k' => 1], 'secret', 300, 1000);
        self::assertSame('6f1c2a54-1b9e-4c43-9d55-0d2f6c2b8a11', CardToken::verify($t, 'secret', 1200)['m']);
        self::assertNull(CardToken::verify($t, 'secret', 1301));
        self::assertNull(CardToken::verify($t, 'autre', 1200));
        self::assertNull(CardToken::verify(substr($t, 0, -2) . 'xx', 'secret', 1200));
        self::assertStringNotContainsString('Ludovic', base64_decode(strtr(explode('.', $t)[0], '-_', '+/')));
    }

    public function testBillingStates(): void
    {
        $s = ['pause_after_days' => 7, 'suspend_after_days' => 30];
        $today = new DateTimeImmutable('2027-04-20');
        self::assertSame('ok', BillingPolicy::state([['status' => 'paid', 'period_start' => '2027-04-14']], $today, $s, true));
        self::assertSame('late', BillingPolicy::state([['status' => 'failed', 'period_start' => '2027-04-16']], $today, $s, true));
        self::assertSame('paused', BillingPolicy::state([['status' => 'failed', 'period_start' => '2027-04-10']], $today, $s, true));
        self::assertSame('suspended', BillingPolicy::state([['status' => 'failed', 'period_start' => '2027-03-14']], $today, $s, true));
        self::assertSame('none', BillingPolicy::state([], $today, $s, false));
        self::assertCount(12, BillingPolicy::periods(new DateTimeImmutable('2027-03-14'), new DateTimeImmutable('2028-03-13')));
    }

    public function testSavingsSeparateDiscountsFromIncludedValue(): void
    {
        $u = [
            ['kind' => 'discount', 'status' => 'realized', 'saving_cents' => 945, 'public_value_cents' => 13500, 'occurred_on' => '2027-03-02'],
            ['kind' => 'included', 'status' => 'realized', 'saving_cents' => 13500, 'public_value_cents' => 13500, 'occurred_on' => '2027-03-18'],
            ['kind' => 'upgrade', 'status' => 'realized', 'saving_cents' => 8500, 'public_value_cents' => 22000, 'occurred_on' => '2027-02-18'],
            ['kind' => 'partner', 'status' => 'realized', 'saving_cents' => 0, 'public_value_cents' => 0, 'occurred_on' => '2027-03-09'],
            ['kind' => 'discount', 'status' => 'cancelled', 'saving_cents' => 999, 'public_value_cents' => 0, 'occurred_on' => '2027-03-03'],
        ];
        $s = Savings::summary($u, '2027-03');
        self::assertSame(945, $s['month']['discount']);
        self::assertSame(13500, $s['month']['included']);
        self::assertSame(0, $s['month']['upgrade']);
        self::assertSame(1, $s['month']['partner']);
        self::assertSame(8500, $s['since']['upgrade']);
        self::assertSame(945 + 13500 + 8500, $s['since']['total']);
    }

    public function testCorporatePolicy(): void
    {
        $p = CorporatePolicy::defaults('traveller');
        self::assertFalse(CorporatePolicy::check($p, 's', 22000, 0, false, false)['allowed']);
        self::assertFalse(CorporatePolicy::check($p, 'e', 0, 0, true, false)['allowed']);
        $p['monthly_cap_cents'] = 60000;
        $r = CorporatePolicy::check($p, 'e', 13500, 50000, false, false);
        self::assertTrue($r['allowed']);
        self::assertTrue($r['approval']);
        self::assertTrue(CorporatePolicy::check(CorporatePolicy::defaults('admin'), 's', 22000, 0, true, true)['allowed']);
    }

    public function testTermsNormalizationRejectsBadInput(): void
    {
        $t = Catalog::terms(['discount_pct' => 90, 'entitlements' => ['transfer_business' => ['qty' => -3], 'hack' => ['qty' => 5], 'upgrade' => ['qty' => '12']]]);
        self::assertSame(50.0, $t['discount_pct']);
        self::assertSame(['upgrade'], array_keys($t['entitlements']));
        $s = Catalog::settings(['upgrade_paths' => ['v' => 's', 'c' => 'e'], 'min_margin_pct' => 500]);
        self::assertSame(['c' => 'e'], $s['upgrade_paths']);
        self::assertSame(80.0, $s['min_margin_pct']);
    }

    public function testIncludedScopeIsParisAirportForfait(): void
    {
        $calc = new \FCP\Horizon\Domain\Pricing\PriceCalculator(static fn () => 60);
        self::assertSame('airport', $calc->routeKey(['mode' => 'transfer'], 'Aéroport CDG', '239 rue Saint-Honoré 75001 Paris'));
        self::assertSame('airport_km', $calc->routeKey(['mode' => 'transfer', 'origin_ll' => [48.62, 2.42]], 'Lisses', 'Aéroport CDG'));
        $codes = array_column(BookingOptions::build($this->ctx(['route' => 'airport_km'])), 'code');
        self::assertNotContains('included', $codes);
    }

    public function testDashboardNeverCountsIncludedValueAsRevenue(): void
    {
        $members = [
            ['id' => 'm1', 'segment' => 'private', 'status' => 'active', 'payment_state' => 'ok', 'contact_id' => 'c1', 'plan' => ['code' => 'private_silver']],
            ['id' => 'm2', 'segment' => 'private', 'status' => 'active', 'payment_state' => 'ok', 'contact_id' => 'c1', 'plan' => ['code' => 'private_gold']],
            ['id' => 'm3', 'segment' => 'corporate', 'status' => 'active', 'payment_state' => 'late', 'organization_id' => 'o1', 'plan' => ['code' => 'corporate_signature'], 'organization' => ['name' => 'Maison Test']],
        ];
        $billing = [
            ['membership_id' => 'm2', 'status' => 'paid', 'amount_cents' => 52900, 'basis' => 'ttc'],
            ['membership_id' => 'm3', 'status' => 'paid', 'amount_cents' => 269000, 'basis' => 'ht'],
            ['membership_id' => 'm3', 'status' => 'failed', 'amount_cents' => 269000, 'basis' => 'ht'],
        ];
        $usages = [
            ['membership_id' => 'm2', 'kind' => 'included', 'status' => 'realized', 'public_value_cents' => 13500, 'paid_cents' => 0, 'saving_cents' => 13500, 'cost_cents' => 9000, 'beneficiary_contact_id' => 'c1'],
            ['membership_id' => 'm3', 'kind' => 'upgrade', 'status' => 'realized', 'public_value_cents' => 22000, 'paid_cents' => 13500, 'saving_cents' => 8500, 'cost_cents' => 6000, 'beneficiary_contact_id' => 'c9'],
            ['membership_id' => 'm3', 'kind' => 'included', 'status' => 'realized', 'public_value_cents' => 13500, 'paid_cents' => 0, 'saving_cents' => 13500, 'cost_cents' => null, 'beneficiary_contact_id' => 'c9'],
        ];
        $d = Dashboard::build($members, $billing, $usages, [], [['contact_id' => 'c9', 'cost_center' => 'Direction']], 20.0);
        self::assertSame(2, $d['private']['members']);
        self::assertSame(1, $d['private']['by_plan']['private_silver']);
        self::assertSame(100.0, $d['private']['conversion_silver_gold']);
        self::assertSame(44083, $d['private']['subscriptions_ht']);          // 529 € TTC / 1,2 — aucune valeur d'inclus ajoutée
        self::assertSame(44083 - 9000, $d['private']['margin']);
        self::assertSame(13500, $d['private']['included_value']);
        self::assertSame(269000, $d['corporate']['subscriptions_ht']);       // l'échéance échouée n'est pas comptée
        self::assertSame(1, $d['corporate']['costs_missing']);
        self::assertSame(['Direction' => 2], $d['corporate']['by_cost_center']);
        self::assertSame(1, $d['corporate']['late']);
    }

    public function testBespokeOverrides(): void
    {
        $t = Catalog::effective(['discount_pct' => 0, 'entitlements' => []], ['terms' => ['discount_pct' => 12, 'users' => 80, 'entitlements' => ['transfer_business' => ['qty' => 200, 'per' => 'year']]]]);
        self::assertSame(12.0, $t['discount_pct']);
        self::assertSame(80, $t['users']);
        self::assertSame(200.0, $t['entitlements']['transfer_business']['qty']);
    }
}
