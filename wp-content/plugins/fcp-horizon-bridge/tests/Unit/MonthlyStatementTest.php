<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\MonthlyStatement;
use PHPUnit\Framework\TestCase;

final class MonthlyStatementTest extends TestCase
{
    private const ORG = '11111111-aaaa-bbbb-cccc-000000000001';
    private const CARD = '11111111-aaaa-bbbb-cccc-000000000002';
    private const DEF = '22222222-aaaa-bbbb-cccc-000000000001';
    private const OTHER = '22222222-aaaa-bbbb-cccc-000000000002';

    private static function ride(string $ref, string $date, string $status, string $org, string $cid, ?float $price, int $paidCents = 0, array $close = []): array
    {
        return ['ref' => $ref, 'date' => $date, 'time' => '09:00', 'status' => $status, 'org' => $org, 'cid' => $cid, 'client' => 'Passager ' . $ref,
            'origin' => 'CDG', 'destination' => 'Paris 8e', 'finance' => ['price' => $price, 'ht' => $price !== null ? round($price / 1.1, 2) : null],
            'paid' => $paidCents ? ['amount' => $paidCents] : null, 'ride' => $close ? ['status' => 'done', 'close' => $close] : null];
    }

    public function testOnlyDeferredAccountsAndDoneRidesOfTheMonth(): void
    {
        $items = [
            self::ride('A1', '2026-11-03', 'closed', self::ORG, self::OTHER, 110.0, 0, ['toll' => 4.5, 'parking' => 0, 'wait' => 20]),
            self::ride('A2', '2026-11-20', 'mission', self::ORG, self::OTHER, null),
            self::ride('A3', '2026-12-01', 'closed', self::ORG, self::OTHER, 99.0),            // mois suivant
            self::ride('A4', '2026-11-05', 'rejected', self::ORG, self::OTHER, 50.0),          // refusée
            self::ride('B1', '2026-11-10', 'closed', self::CARD, self::OTHER, 80.0),           // société réglée par carte
            self::ride('C1', '2026-11-12', 'closed', '', self::DEF, 66.0, 2000),                // particulier fin de mois, acompte 20 €
            self::ride('D1', '2026-11-12', 'closed', '', self::OTHER, 70.0),                   // particulier normal
        ];
        $out = MonthlyStatement::build($items, '2026-11', [self::ORG => true, self::CARD => false], [self::ORG => 'Société Exemple'], [self::DEF => true]);
        self::assertCount(2, $out);
        $byKey = array_column($out, null, 'key');
        $o = $byKey['o:' . self::ORG];
        self::assertSame('Société Exemple', $o['name']);
        self::assertSame(2, $o['totals']['count']);
        self::assertSame(1, $o['totals']['missing']);
        self::assertSame(110.0, $o['totals']['price']);
        self::assertSame(4.5, $o['totals']['fees']);
        $c = $byKey['c:' . self::DEF];
        self::assertSame(46.0, $c['totals']['due']);
        self::assertSame(20.0, $c['totals']['paid']);
    }

    public function testMonthHelpers(): void
    {
        self::assertSame(['2026-02-01', '2026-02-28'], MonthlyStatement::month('2026-02'));
        self::assertNull(MonthlyStatement::month('2026-13'));
        self::assertSame('2026-11', MonthlyStatement::previousMonth('2026-12-13'));
        self::assertSame('2025-12', MonthlyStatement::previousMonth('2026-01-05'));
    }

    public function testInvoiceTracking(): void
    {
        MonthlyStatement::mark('2026-11', 'o:' . self::ORG, 'FA-2026-0042', 'ludovic');
        self::assertSame('FA-2026-0042', MonthlyStatement::tracking('2026-11')['o:' . self::ORG]['invoice']);
        MonthlyStatement::mark('2026-11', 'o:' . self::ORG, '', 'ludovic');
        self::assertArrayNotHasKey('o:' . self::ORG, MonthlyStatement::tracking('2026-11'));
    }
}
