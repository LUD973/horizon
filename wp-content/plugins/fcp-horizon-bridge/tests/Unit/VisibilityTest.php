<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\Visibility;
use PHPUnit\Framework\TestCase;

final class VisibilityTest extends TestCase
{
    public function testComparesPositionsWithThePreviousSnapshot(): void
    {
        $now = ['taken_on' => '2027-01-05', 'queries' => [['q' => 'Conciergerie', 'page' => 'A', 'position' => 12.4], ['q' => 'roadshow', 'position' => 30], ['q' => 'nouvelle', 'position' => 8], ['q' => 'absente', 'position' => null]]];
        $old = ['taken_on' => '2026-12-29', 'queries' => [['q' => 'conciergerie ', 'position' => 16.1], ['q' => 'roadshow', 'position' => 25], ['q' => 'absente', 'position' => 40]]];
        $q = Visibility::present($now, $old)['queries'];
        self::assertSame([12, 4], [$q[0]['position'], $q[0]['gain']]);
        self::assertSame(-5, $q[1]['gain']);
        self::assertNull($q[2]['gain']);
        self::assertNull($q[3]['position']);
        self::assertNull($q[3]['gain']);
    }

    public function testFirstSnapshotHasNoComparisonAndSortsCountries(): void
    {
        $s = Visibility::present(['countries' => [['name' => 'B', 'impressions' => 5], ['name' => 'A', 'impressions' => 9], 'illisible'], 'queries' => [['q' => 'x', 'position' => '7.6']]]);
        self::assertSame(['A', 'B'], array_column($s['countries'], 'name'));
        self::assertSame(8, $s['queries'][0]['position']);
        self::assertNull($s['queries'][0]['gain']);
        self::assertSame('', $s['previousOn']);
    }

    public function testCountsEnquiriesOverTwoPeriods(): void
    {
        $now = strtotime('2026-12-29T12:00:00Z');
        $rows = array_map(static fn (string $d): array => ['created_at' => $d], ['2026-12-28T10:00:00Z', '2026-12-01T10:00:00Z', '2026-11-10T10:00:00Z', '2026-10-01T10:00:00Z', '2027-01-02T10:00:00Z', '']);
        self::assertSame(['recent' => 2, 'before' => 1], Visibility::countEnquiries($rows, $now));
    }

    public function testRefusesUnsafeLinksAndIdentifiers(): void
    {
        self::assertSame('', Visibility::proposal(['url' => 'javascript:alert(1)'])['url']);
        self::assertSame('https://exemple.fr/', Visibility::proposal(['url' => 'https://exemple.fr/'])['url']);
        self::assertTrue(Visibility::validId('11111111-aaaa-bbbb-cccc-000000000001'));
        self::assertFalse(Visibility::validId('1&status=eq.done'));
        self::assertNotContains('done', Visibility::DECISIONS);
    }
}
