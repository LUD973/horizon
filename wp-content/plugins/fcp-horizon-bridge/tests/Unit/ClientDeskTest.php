<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Console\ClientInsights;
use FCP\Horizon\Domain\ClientProfile;
use PHPUnit\Framework\TestCase;

final class ClientDeskTest extends TestCase
{
    public function testProfileNormalizesTagsOptionsAndDates(): void
    {
        $p = ClientProfile::normalize(['tags' => ['vip', 'VIP', ' À relancer ', '', str_repeat('x', 50)], 'options' => ['greeter' => 1, 'unknown' => 1], 'birthday' => '03-14', 'until' => '2027-12-31', 'tier' => 'executive', 'note' => "<b>Eau</b>  plate"]);
        self::assertSame(['vip', 'À relancer', str_repeat('x', 30)], $p['tags']);
        self::assertSame(['greeter' => true], $p['options']);
        self::assertSame('03-14', $p['birthday']);
        self::assertSame('2027-12-31', $p['until']);
        self::assertSame('executive', $p['tier']);
        self::assertSame('Eau plate', $p['note']);
        self::assertSame('', ClientProfile::normalize(['birthday' => '14-03', 'tier' => 'black'])['birthday']);
    }

    public function testApplyWritesReadableHistory(): void
    {
        $p = ClientProfile::apply(ClientProfile::empty(), ['tags' => ['VIP'], 'options' => ['greeter' => true, 'wait_ext' => false]], 'Ludovic', '2026-12-10');
        $p = ClientProfile::apply($p, ['options' => ['greeter' => false], 'tier' => 'gold'], 'Camille', '2026-12-11');
        $txt = array_column($p['history'], 'txt');
        self::assertSame('Attention « Greeter offert à CDG et Orly » retirée', $txt[0]);
        self::assertContains('Étiquette « VIP » ajoutée', $txt);
        self::assertSame('Camille', $p['history'][0]['by']);
        self::assertSame([], $p['options']);
        // Rien de changé : pas de ligne d'historique.
        self::assertCount(count($p['history']), ClientProfile::apply($p, ['tags' => ['vip']], 'X', '2026-12-12')['history']);
    }

    public function testBirthdayCountdown(): void
    {
        self::assertSame(0, ClientProfile::daysUntil('12-10', '2026-12-10'));
        self::assertSame(4, ClientProfile::daysUntil('12-14', '2026-12-10'));
        self::assertSame(22, ClientProfile::daysUntil('01-01', '2026-12-10'));
        self::assertSame('14 mars', ClientProfile::dayMonth('03-14'));
    }

    public function testInsightsAggregateRevenueRidesAndQuietClients(): void
    {
        $ride = static fn (string $c, string $date, int $cents, string $st = 'closed', string $org = '') => [
            'contact_id' => $c, 'booked_by_contact_id' => null, 'organization_id' => $org ?: null, 'status' => $st,
            'details' => ['service_date' => $date], 'payments' => $cents ? [['status' => 'paid', 'amount_cents' => $cents, 'refunded_cents' => 0, 'livemode' => true]] : [],
        ];
        $rows = [];
        foreach (['2026-06-01', '2026-06-05', '2026-06-09', '2026-06-13', '2026-06-17'] as $d) {
            $rows[] = $ride('a', $d, 13500, 'closed', 'org1');
        }
        $rows[] = $ride('b', '2026-12-08', 22000);
        $rows[] = $ride('b', '2026-12-20', 0, 'accepted'); // à venir : compte, sans être « dernière course »
        $rows[] = $ride('b', '2026-12-01', 9900, 'rejected'); // refusée : ignorée
        $out = ClientInsights::aggregate($rows, '2026-12-10');
        self::assertSame(67500, $out['c']['a']['revenue']);
        self::assertSame(5, $out['c']['a']['rides']);
        self::assertSame(4, $out['c']['a']['every']);
        self::assertTrue($out['c']['a']['quiet']);
        self::assertSame(5, $out['o']['org1']['rides']);
        self::assertSame(2, $out['c']['b']['rides']);
        self::assertSame('2026-12-08', $out['c']['b']['last']);
        self::assertFalse($out['c']['b']['quiet']);
    }

    public function testPreparedGuestAndClientFacingPerks(): void
    {
        $p = ClientProfile::normalize(['options' => ['greeter' => true, 'discretion' => true, 'wait_ext' => true], 'seen' => '']);
        self::assertTrue(ClientProfile::isPreparedGuest($p, 0, false));
        self::assertFalse(ClientProfile::isPreparedGuest($p, 2, false), 'a déjà voyagé avec la Maison');
        self::assertFalse(ClientProfile::isPreparedGuest($p, 0, true), 'déjà recommandé par quelqu’un');
        self::assertFalse(ClientProfile::isPreparedGuest(['seen' => '2026-12-01'] + $p, 0, false), 'compte déjà ouvert');
        // La discrétion est une consigne interne : jamais montrée au client.
        self::assertSame(['Greeter offert à Roissy-CDG et Orly', 'Attente prolongée offerte (30 min)'], ClientProfile::clientPerks($p));
        self::assertSame('Complimentary Greeter at Roissy-CDG and Orly', ClientProfile::clientPerks($p, true)[0]);
    }

    public function testPreferredRangeIsKeptOnlyWhenValid(): void
    {
        self::assertSame('c', \FCP\Horizon\Domain\ClientPreferences::normalize(['range' => 'c'])['range']);
        self::assertArrayNotHasKey('range', \FCP\Horizon\Domain\ClientPreferences::normalize(['range' => 'g']));
    }
}
