<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\PartnerHome;
use PHPUnit\Framework\TestCase;

final class PartnerHomeTest extends TestCase
{
    public function testAmountReadsFrenchPrices(): void
    {
        self::assertSame(145.0, PartnerHome::amount('145 €'));
        self::assertSame(1245.5, PartnerHome::amount("1\u{202F}245,50 €"));
        self::assertSame(0.0, PartnerHome::amount('Sur devis'));
    }

    public function testSummaryCountsTheMonthUpcomingAndCommission(): void
    {
        $t = [
            ['date' => '2026-12-17', 'status' => 'closed', 'total' => '100 €'],
            ['date' => '2026-12-19', 'status' => 'accepted', 'total' => '200 €'],
            ['date' => '2026-12-20', 'status' => 'rejected', 'total' => '900 €'],
            ['date' => '2027-01-03', 'status' => 'new', 'total' => '50 €'],
            ['date' => '2026-12-21', 'status' => 'new', 'total' => '', 'kind' => 'project'],
            ['date' => '2026-11-30', 'status' => 'closed', 'total' => '300 €'],
        ];
        $s = PartnerHome::summary($t, 10.0, '2026-12-18');
        self::assertSame(2, $s['month']);
        self::assertSame(2, $s['upcoming']);
        self::assertSame(300.0, $s['base']);
        self::assertSame(30.0, $s['commission']);
        self::assertSame(0.0, PartnerHome::summary($t, 0.0, '2026-12-18')['commission']);
    }
}
