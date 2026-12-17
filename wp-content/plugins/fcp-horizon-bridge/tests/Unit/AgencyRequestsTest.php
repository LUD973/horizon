<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\AgencyRequests;
use PHPUnit\Framework\TestCase;

final class AgencyRequestsTest extends TestCase
{
    private const NOW = '2026-12-18T09:00:00+00:00';

    /** @return array<string,mixed> */
    private static function req(): array
    {
        $offer = ['id' => 'o1', 'org' => 'org-1', 'title' => 'Entre fleuve et forêt', 'agency' => 'Agence Amazonie', 'place' => 'Guyane', 'nights' => 7, 'commission' => '10 % du voyage'];
        $q = ['month' => '2027-10', 'adults' => 2, 'children' => 1, 'babies' => 0, 'ages' => [6], 'trips' => ['depart'], 'message' => ''];
        return AgencyRequests::create('r1', $offer, $q, 'Mme Duval', 'duval@exemple.fr', '+33600000000', self::NOW);
    }

    public function testTransmittedAtOnceWithoutContactDetails(): void
    {
        $r = self::req();
        self::assertSame('sent', $r['status']);
        self::assertSame('2026-12-19T09:00:00+00:00', $r['due']);
        self::assertSame(10.0, $r['commission']['pct']);
        $v = AgencyRequests::agencyView($r, self::NOW);
        self::assertNull($v['client']);
        self::assertSame('À traiter', $v['label']);
        self::assertContains('Voyageurs : 2 adultes, 1 enfant (6 ans)', $v['lines']);
        self::assertStringNotContainsString('duval', json_encode($v) ?: '');
        self::assertTrue(AgencyRequests::agencyView($r, '2026-12-19T10:00:00+00:00')['late']);
    }

    public function testFullJourneyUpToTheCommission(): void
    {
        $r = self::req();
        [$e] = AgencyRequests::agency($r, 'propose', ['message' => 'court', 'price' => '', 'until' => ''], 'Agence', self::NOW);
        self::assertArrayHasKey('message', $e);
        self::assertArrayHasKey('price', $e);
        self::assertArrayHasKey('until', $e);
        [$e, $r] = AgencyRequests::agency($r, 'propose', ['message' => 'Sept nuits au lodge, vols inclus, départ le 12 octobre.', 'price' => '9 960 €', 'until' => '2027-01-15'], 'Agence', self::NOW);
        self::assertSame([], $e);
        self::assertSame('proposed', $r['status']);
        self::assertSame(9960.0, $r['proposal']['price']);
        // La réservation n'est possible qu'après l'accord du voyageur.
        [$e] = AgencyRequests::agency($r, 'booked', ['amount' => '9960'], 'Agence', self::NOW);
        self::assertArrayHasKey('status', $e);
        [$e, $r] = AgencyRequests::house($r, 'accept', [], 'Ludovic', self::NOW);
        self::assertSame([], $e);
        self::assertSame(['name' => 'Mme Duval', 'email' => 'duval@exemple.fr', 'phone' => '+33600000000'], AgencyRequests::agencyView($r, self::NOW)['client']);
        [$e, $r] = AgencyRequests::agency($r, 'booked', ['amount' => '9 960'], 'Agence', self::NOW);
        self::assertSame([], $e);
        self::assertSame(996.0, $r['commission']['amount']);
        self::assertSame('due', $r['commission']['state']);
        [$e, $r] = AgencyRequests::house($r, 'paid', [], 'Ludovic', self::NOW);
        self::assertSame('paid', $r['status']);
        self::assertSame('received', $r['commission']['state']);
    }

    public function testDeclineNeedsAReasonAndClosesTheRequest(): void
    {
        [$e] = AgencyRequests::agency(self::req(), 'decline', [], 'Agence', self::NOW);
        self::assertArrayHasKey('reason', $e);
        [$e, $r] = AgencyRequests::agency(self::req(), 'decline', ['reason' => 'Complet en octobre'], 'Agence', self::NOW);
        self::assertSame('declined', $r['status']);
        [$e] = AgencyRequests::agency($r, 'propose', ['message' => str_repeat('x', 30), 'price' => '100', 'until' => '2027-01-01'], 'Agence', self::NOW);
        self::assertArrayHasKey('status', $e);
    }

    public function testCommissionWithoutPercentageIsSetByHand(): void
    {
        self::assertNull(AgencyRequests::pct('forfait à convenir'));
        self::assertSame(12.5, AgencyRequests::pct('12,5 %'));
        self::assertSame("9\u{202F}960 €", AgencyRequests::fmt(9960.0));
    }
}
