<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\AbandonedBooking;
use PHPUnit\Framework\TestCase;

final class AbandonedBookingTest extends TestCase
{
    public function testOnlyPlainBookingsAreReminded(): void
    {
        self::assertTrue(AbandonedBooking::isPlainBooking('FCP-2026-000031'));
        self::assertFalse(AbandonedBooking::isPlainBooking('FCP-2026-000031-OBJ'));
        self::assertFalse(AbandonedBooking::isPlainBooking('FCP-2026-000031-SUP'));
        self::assertFalse(AbandonedBooking::isPlainBooking(''));
    }

    public function testServiceTimeIsParisTime(): void
    {
        self::assertSame(gmmktime(8, 30, 0, 12, 24, 2026), AbandonedBooking::serviceTs('2026-12-24 09:30'));
        self::assertNull(AbandonedBooking::serviceTs('demain'));
    }

    public function testNoReminderForAnImminentPickup(): void
    {
        $now = gmmktime(10, 0, 0, 12, 24, 2026);
        self::assertFalse(AbandonedBooking::canRemind($now + 2 * 3600, $now));
        self::assertTrue(AbandonedBooking::canRemind($now + 4 * 3600, $now));
        self::assertTrue(AbandonedBooking::canRemind(null, $now));
    }

    public function testHumanDate(): void
    {
        $ts = AbandonedBooking::serviceTs('2027-01-01 09:30');
        self::assertSame('1er janvier à 09:30', AbandonedBooking::humanDate($ts, 'fr'));
        self::assertSame('1 January at 09:30', AbandonedBooking::humanDate($ts, 'en'));
    }
}
