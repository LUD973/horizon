<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\Quotes;
use PHPUnit\Framework\TestCase;

final class QuotesTest extends TestCase
{
    /** @return array<string,mixed> */
    private function sample(): array
    {
        return Quotes::normalize([
            'client' => ['civ' => 'Mme', 'first' => 'Claire', 'last' => 'Delmas', 'phone' => '+33 6 12 34 56 18', 'email' => 'CLAIRE@EXAMPLE.COM'],
            'origin' => 'whatsapp',
            'lines'  => [
                ['date' => '2027-03-12', 'sub' => 'transfer', 'title' => 'Accueil à Roissy-CDG', 'range' => 'e', 'price' => '140', 'cost' => '100'],
                ['date' => '2027-03-12', 'sub' => 'service', 'title' => 'Greeter', 'price' => '300'],
                ['date' => '2027-03-13', 'sub' => 'hourly', 'title' => 'Mise à disposition', 'range' => 'v', 'hours' => '10', 'price' => '950,00', 'cost' => '700'],
                ['date' => '2027-03-14', 'sub' => 'excursion', 'title' => 'Versailles', 'price' => '690'],
                ['date' => '2027-03-15', 'sub' => 'transfer', 'title' => 'Retour', 'price' => '140 €'],
            ],
        ]);
    }

    public function testNumberFormat(): void
    {
        self::assertSame('FCP-P-2026-0042', Quotes::number(2026, 42));
        self::assertTrue(Quotes::isNumber('FCP-P-2026-0042'));
        self::assertFalse(Quotes::isNumber('FCP-2026-000042'));
    }

    public function testCentsParsing(): void
    {
        self::assertSame(125050, Quotes::cents('1 250,50'));
        self::assertSame(14000, Quotes::cents('140 €'));
        self::assertNull(Quotes::cents(''));
        self::assertNull(Quotes::cents('abc'));
        self::assertNull(Quotes::cents('-5'));
    }

    public function testNormalizeCleansClientAndLines(): void
    {
        $q = $this->sample();
        self::assertSame('claire@example.com', $q['client']['email']);
        self::assertSame('+33612345618', $q['client']['phone']);
        self::assertCount(5, $q['lines']);
        self::assertSame(20, $q['lines'][1]['vat']);
        self::assertSame(10, $q['lines'][0]['vat']);
        self::assertSame(10.0, $q['lines'][2]['hours']);
        self::assertSame(0.0, $q['lines'][0]['hours']);
        self::assertNull($q['lines'][3]['cost']);
    }

    public function testNormalizeNeverTakesTrackingFromBrowser(): void
    {
        $q = Quotes::normalize(['paid' => ['at' => 'x'], 'sent_at' => 'x', 'lines' => []], ['id' => 'abcdefghjkmn', 'sent_at' => '2026-12-16T10:00:00Z']);
        self::assertArrayNotHasKey('paid', $q);
        self::assertSame('2026-12-16T10:00:00Z', $q['sent_at']);
        self::assertSame('abcdefghjkmn', $q['id']);
    }

    public function testTotalsSplitVatByRate(): void
    {
        $t = Quotes::totals($this->sample()['lines']);
        self::assertSame(222000, $t['ttc']);
        // 1 920 € à 10 % → 1 745,45 € HT ; 300 € à 20 % → 250 € HT.
        self::assertSame(174545 + 25000, $t['ht']);
        self::assertSame($t['ttc'] - $t['ht'], $t['vat']);
        self::assertSame(25000, $t['rates'][20]['ht']);
        // Marge sur les lignes dont le coût est connu : (140 + 950 − 100 − 700) ÷ 1 090.
        self::assertSame(2, $t['costed']);
        self::assertSame(26.6, $t['margin']);
    }

    public function testDueNowFullOrDeposit(): void
    {
        $q = $this->sample();
        self::assertSame(222000, Quotes::dueNow($q));
        $q['pay'] = ['mode' => 'deposit', 'pct' => 30];
        self::assertSame(66600, Quotes::dueNow($q));
    }

    public function testStatusLifecycle(): void
    {
        $q = $this->sample();
        self::assertSame('draft', Quotes::status($q, '2026-12-16'));
        $q['sent_at'] = '2026-12-16T08:00:00Z';
        $q['issued'] = ['date' => '2026-12-16', 'until' => Quotes::validUntil('2026-12-16', 7)];
        self::assertSame('2026-12-23', $q['issued']['until']);
        self::assertSame('sent', Quotes::status($q, '2026-12-16'));
        self::assertTrue(Quotes::acceptable($q, '2026-12-16'));
        $q['opened_at'] = '2026-12-16T09:00:00Z';
        self::assertSame('opened', Quotes::status($q, '2026-12-17'));
        self::assertSame('expired', Quotes::status($q, '2026-12-24'));
        self::assertFalse(Quotes::acceptable($q, '2026-12-24'));
        $q['accepted'] = ['at' => '2026-12-17T09:00:00Z', 'method' => 'card'];
        self::assertSame('accepted', Quotes::status($q, '2026-12-24'));
        // Paiement par carte abandonné : le client peut réessayer tant que la proposition est valable.
        self::assertTrue(Quotes::acceptable($q, '2026-12-20'));
        self::assertFalse(Quotes::acceptable($q, '2026-12-24'));
        $q['paid'] = ['at' => '2026-12-18T09:00:00Z'];
        self::assertSame('paid', Quotes::status($q, '2026-12-24'));
    }

    public function testFollowUpAfterTwoDays(): void
    {
        $q = $this->sample();
        $q['sent_at'] = '2026-12-14T08:00:00Z';
        $q['issued'] = ['until' => '2026-12-21'];
        self::assertNull(Quotes::followUp($q, '2026-12-15T08:00:00Z'));
        self::assertSame('Pas encore ouvert : relancer', Quotes::followUp($q, '2026-12-16T09:00:00Z'));
    }

    public function testNewVersionKeepsHistoryAndResetsSending(): void
    {
        $q = $this->sample();
        $q['sent_at'] = '2026-12-14T08:00:00Z';
        $q['adjust'] = ['at' => '2026-12-15T08:00:00Z', 'text' => 'Plutôt un Van'];
        $v2 = Quotes::newVersion($q, '2026-12-16T08:00:00Z');
        self::assertSame(2, $v2['version']);
        self::assertArrayNotHasKey('sent_at', $v2);
        self::assertArrayNotHasKey('adjust', $v2);
        self::assertSame(222000, $v2['history'][0]['total']);
        self::assertSame('draft', Quotes::status($v2, '2026-12-16'));
    }

    public function testVehicleCountMultipliesPriceAndCost(): void
    {
        $q = Quotes::normalize(['lines' => [
            ['date' => '2027-05-20', 'sub' => 'transfer', 'title' => 'Transfert du groupe', 'range' => 'v', 'qty' => '3', 'price' => '180', 'cost' => '130'],
            ['date' => '2027-05-20', 'sub' => 'service', 'title' => 'Accueil', 'qty' => '4', 'price' => '100'],
        ]]);
        self::assertSame(3, $q['lines'][0]['qty']);
        self::assertSame(1, $q['lines'][1]['qty']);
        self::assertSame(54000, Quotes::lineTotal($q['lines'][0]));
        $t = Quotes::totals($q['lines']);
        self::assertSame(64000, $t['ttc']);
        self::assertSame(27.8, $t['margin']);
        self::assertSame('3 × Van', Quotes::fleet($q['lines'][0]));
        self::assertSame('', Quotes::fleet($q['lines'][1]));
    }

    public function testCombinedRangesOnOneLine(): void
    {
        $q = Quotes::normalize(['lines' => [
            ['date' => '2027-05-20', 'sub' => 'transfer', 'title' => 'Transfert de la délégation', 'fleet' => [
                ['range' => 'v', 'qty' => 2, 'price' => '180', 'cost' => '130'],
                ['range' => 'e', 'qty' => 1, 'price' => '140', 'cost' => '100'],
                ['range' => 'p', 'qty' => 1, 'price' => '450', 'cost' => '330'],
            ]],
        ]]);
        $l = $q['lines'][0];
        self::assertSame(4, $l['qty']);
        self::assertSame(95000, $l['price']);
        self::assertSame(69000, $l['cost']);
        self::assertSame(95000, Quotes::totals($q['lines'])['ttc']);
        self::assertSame('2 × Van + 1 × Business + 1 × Sprinter', Quotes::fleet($l));
        self::assertSame("Van 180\u{00A0}€ · Business 140\u{00A0}€ · Sprinter 450\u{00A0}€ par véhicule", Quotes::fleetPrices($l));
        $v = Quotes::vehicles($l);
        self::assertCount(4, $v);
        self::assertSame(['v', 'v', 'e', 'p'], array_column($v, 'range'));
        self::assertSame(18000, $v[1]['price']);
        // Un coût manquant : la marge de la ligne n'est pas calculée (pas de marge trompeuse).
        $q2 = Quotes::normalize(['lines' => [['date' => '2027-05-20', 'sub' => 'transfer', 'fleet' => [['range' => 'v', 'qty' => 2, 'price' => '180', 'cost' => '130'], ['range' => 'e', 'price' => '140']]]]]);
        self::assertNull($q2['lines'][0]['cost']);
        self::assertNull(Quotes::totals($q2['lines'])['margin']);
    }

    public function testDiscountsByLineAndOverall(): void
    {
        $q = Quotes::normalize(['disc' => '5', 'lines' => [
            ['date' => '2027-05-20', 'sub' => 'transfer', 'title' => 'Aller', 'fleet' => [['range' => 'v', 'qty' => 2, 'price' => '200', 'cost' => '140']], 'disc' => '10'],
            ['date' => '2027-05-21', 'sub' => 'transfer', 'title' => 'Retour', 'fleet' => [['range' => 'v', 'qty' => 2, 'price' => '200', 'cost' => '140']]],
        ]]);
        self::assertSame(10.0, $q['lines'][0]['disc']);
        self::assertSame(5.0, $q['disc']);
        self::assertSame(36000, Quotes::lineNet($q['lines'][0]));
        $t = Quotes::totalsOf($q);
        self::assertSame(80000, $t['gross']);
        // (360 + 400) × 0,95 = 722 €
        self::assertSame(72200, $t['ttc']);
        self::assertSame(7800, $t['discount']);
        // Marge recalculée sur le prix remisé : (722 − 560) ÷ 722.
        self::assertSame(22.4, $t['margin']);
        self::assertSame(72200, Quotes::dueNow($q));
        $v = Quotes::vehicles($q['lines'][0], 5.0);
        self::assertSame(17100, $v[0]['price']);
        self::assertSame(90.0, Quotes::pct('150'));
        self::assertSame(12.5, Quotes::pct('12,5 %'));
    }

    public function testCatalogFillsPricesAndCostsPerRange(): void
    {
        $grid = ['prices' => ['airport' => ['c' => 110, 'e' => 135, 's' => 220, 'v' => 150], 'half' => ['c' => 375, 'e' => 450, 's' => 700, 'v' => 500], 'day' => ['c' => 750, 'e' => 900, 's' => 1400, 'v' => 1000]],
            'zones' => [], 'hourly' => ['c' => 75, 'e' => 90, 's' => 140, 'v' => 100], 'rates' => [], 'greeter' => 250];
        $sub = ['c' => ['cdg_paris' => 70.0, 'hour' => 40.0], 'e' => ['cdg_paris' => 90.0, 'hour' => 60.0], 'v' => ['cdg_paris' => 100.0, 'hour' => 70.0], 's' => ['cdg_paris' => 150.0, 'hour' => 90.0]];
        $groups = ['p' => ['airport' => 360.0, 'hour' => 110.0], 'm' => [], 'a' => ['airport' => 900.0]];
        $cat = \FCP\Horizon\Domain\QuoteCatalog::build($grid, $sub, ['tours' => [], 'excs' => []], $groups, 70.0, 20.0);
        $by = array_column($cat, null, 'k');
        self::assertSame(135.0, $by['airport']['prices']['e']);
        self::assertSame(90.0, $by['airport']['costs']['e']);
        self::assertSame(360.0, $by['airport']['prices']['p']);
        self::assertSame(300.0, $by['airport']['costs']['p']);
        self::assertSame(750.0, $by['airport']['costs']['a']);
        self::assertNull($by['airport']['prices']['m']);
        self::assertTrue($by['hour']['perHour']);
        self::assertSame(600.0, $by['day']['costs']['e']);
        self::assertSame(250.0, $by['greeter']['prices']['']);
    }

    public function testBookableKeepsTransportOnly(): void
    {
        $b = Quotes::bookable($this->sample());
        self::assertCount(4, $b);
        self::assertNotContains('service', array_column($b, 'sub'));
    }

    public function testMissingBeforeSending(): void
    {
        self::assertSame([], Quotes::missing($this->sample()));
        $m = Quotes::missing(Quotes::normalize(['lines' => [['sub' => 'transfer', 'title' => 'Transfert']]]));
        self::assertContains('le nom du client', $m);
        self::assertContains('un téléphone ou un e-mail', $m);
        self::assertContains('le prix de la ligne 1', $m);
        self::assertContains('la date de la ligne 1', $m);
    }

    public function testHeadingAndAddressee(): void
    {
        $q = $this->sample();
        self::assertSame('Du 12 mars au 15 mars 2027', Quotes::heading($q));
        $q['title'] = 'Séjour à Paris';
        self::assertSame('Séjour à Paris', Quotes::heading($q));
        self::assertSame('Madame Delmas', Quotes::addressee($q['client']));
        self::assertSame('Vendredi 12 mars', Quotes::dayLabel('2027-03-12'));
    }

    public function testStorageAssignsNumberAndKey(): void
    {
        $GLOBALS['__fcp_test_options'] = [];
        $q = Quotes::put($this->sample(), '2026');
        self::assertSame('FCP-P-2026-0001', $q['num']);
        self::assertMatchesRegularExpression('/^[a-z2-9]{24}$/', $q['key']);
        self::assertSame($q['id'], Quotes::byKey($q['key'])['id']);
        self::assertNull(Quotes::byKey('nope'));
        $q2 = Quotes::put(Quotes::duplicate($q), '2026');
        self::assertSame('FCP-P-2026-0002', $q2['num']);
        self::assertNotSame($q['key'], $q2['key']);
        Quotes::remove($q2['id']);
        self::assertNull(Quotes::find($q2['id']));
        self::assertSame($q['id'], Quotes::byNumber('FCP-P-2026-0001')['id']);
    }

    /** Un transfert simple, à une date donnée, au prix donné (euros). @return array<string,mixed> */
    private function one(string $date, string $price, string $range = 'e'): array
    {
        return Quotes::normalize(['client' => ['first' => 'Ana', 'last' => 'Lima', 'phone' => '0612345678', 'email' => 'ana@example.com'],
            'lines' => [['date' => $date, 'sub' => 'transfer', 'title' => 'Transfert', 'range' => $range, 'price' => $price]]]);
    }

    public function testDepositRuleAbove500AndSevenDaysAhead(): void
    {
        self::assertSame('deposit', Quotes::suggestedMode($this->one('2027-01-20', '600'), '2027-01-10'));
        self::assertSame('full', Quotes::suggestedMode($this->one('2027-01-20', '500'), '2027-01-10'), '500 € : paiement intégral');
        self::assertSame('full', Quotes::suggestedMode($this->one('2027-01-16', '900'), '2027-01-10'), 'moins de 7 jours : intégral');
        self::assertSame('deposit', Quotes::suggestedMode($this->one('2027-01-17', '900'), '2027-01-10'), '7 jours pile : acompte');
    }

    public function testApplyPayRuleRespectsManualChoice(): void
    {
        // DEC-2026-037 : plus d'acompte automatique, le choix du gérant est respecté.
        self::assertSame('full', Quotes::applyPayRule($this->one('2027-01-20', '1000'), '2027-01-10')['pay']['mode']);
        $q = Quotes::applyPayRule($this->dep('2027-01-20', '1000'), '2027-01-10');
        self::assertSame('deposit', $q['pay']['mode']);
        self::assertSame(30, $q['pay']['pct']);
        self::assertSame(30000, Quotes::dueNow($q));
    }

    /** Proposition dont le gérant a choisi un acompte de 30 %. @return array<string,mixed> */
    private function dep(string $date, string $price): array
    {
        $q = $this->one($date, $price);
        $q['pay']['mode'] = 'deposit';
        $q['pay']['pct'] = 30;
        return $q;
    }

    public function testDueNowFallsBackToFullWhenTooLate(): void
    {
        $q = Quotes::applyPayRule($this->dep('2027-01-20', '1000'), '2027-01-10');
        self::assertSame(30000, Quotes::dueNow($q, '2027-01-12'));
        self::assertSame(100000, Quotes::dueNow($q, '2027-01-15'), 'accepté à 5 jours : tout est dû');
    }

    public function testBalanceDueShortAndLong(): void
    {
        self::assertSame('2027-01-17', Quotes::balanceDue($this->one('2027-01-20', '1000')));
        self::assertSame('2027-01-13', Quotes::balanceDue($this->one('2027-01-20', '1000', 'm')), 'groupe : J-7');
        self::assertTrue(Quotes::longStay($this->sample()), 'plusieurs jours : séjour');
        self::assertSame('2027-03-05', Quotes::balanceDue($this->sample()));
    }

    public function testBalanceAfterDepositAndStatuses(): void
    {
        $q = Quotes::applyPayRule($this->dep('2027-01-20', '1000'), '2027-01-10');
        $q['sent_at'] = '2027-01-10T10:00:00Z';
        $q['accepted'] = ['at' => 'x', 'method' => 'card', 'amount' => 30000];
        $q['paid'] = ['at' => 'x', 'via' => 'card', 'amount' => 30000];
        self::assertSame(70000, Quotes::balanceAmount($q));
        self::assertTrue(Quotes::balanceOpen($q));
        self::assertSame('deposit', Quotes::status($q, '2027-01-17'));
        self::assertSame('late', Quotes::status($q, '2027-01-18'));
        $q['balance']['paid'] = ['at' => 'y', 'via' => 'transfer', 'amount' => 70000];
        self::assertSame('paid', Quotes::status($q, '2027-01-18'));
        // Réglé en une fois, ou confirmé par la Maison : aucun solde suivi.
        $full = $this->one('2027-01-20', '1000');
        $full['paid'] = ['via' => 'card', 'amount' => 100000];
        self::assertFalse(Quotes::balanceOpen($full));
        $trust = $this->one('2027-01-20', '1000');
        $trust['paid'] = ['via' => 'console', 'amount' => 0];
        self::assertFalse(Quotes::balanceOpen($trust));
    }

    public function testBalanceReminderSteps(): void
    {
        $q = Quotes::applyPayRule($this->dep('2027-01-20', '1000'), '2027-01-01');
        $q['paid'] = ['via' => 'card', 'amount' => 30000];
        self::assertNull(Quotes::balanceStep($q, '2027-01-14'));
        self::assertSame('soon', Quotes::balanceStep($q, '2027-01-15'), 'J-5');
        $q['balance']['sent']['soon'] = 'x';
        self::assertNull(Quotes::balanceStep($q, '2027-01-16'));
        self::assertSame('due', Quotes::balanceStep($q, '2027-01-17'), 'J-3');
        $q['balance']['sent']['due'] = 'x';
        self::assertSame('late', Quotes::balanceStep($q, '2027-01-18'), 'J-2 : alerte Maison');
        $q['balance']['sent']['late'] = 'x';
        self::assertNull(Quotes::balanceStep($q, '2027-01-19'));
        self::assertNull(Quotes::balanceStep($q, '2027-01-21'), 'prestation passée');
        $q['balance']['paid'] = ['via' => 'card', 'amount' => 70000];
        unset($q['balance']['sent']);
        self::assertNull(Quotes::balanceStep($q, '2027-01-17'));
    }

    public function testBalanceReference(): void
    {
        self::assertTrue(Quotes::isBalanceRef('FCP-P-2026-0042-S'));
        self::assertFalse(Quotes::isBalanceRef('FCP-P-2026-0042'));
        self::assertFalse(Quotes::isBalanceRef('FCP-2026-000042-S'));
        self::assertFalse(Quotes::isNumber('FCP-P-2026-0042-S'));
    }
}
