<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\AutoDispatch;
use FCP\Horizon\Domain\RideStatus;
use PHPUnit\Framework\TestCase;

/** Position du chauffeur : de « Partir » à la dépose, jamais avant ni après. */
final class RideTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        if (!function_exists('add_action')) {
            eval('function add_action(...$a) { return true; }');
        }
        delete_option('fcp_driver_live');
    }

    public function testFollowedOnlyDuringTheRide(): void
    {
        $now = strtotime('2026-12-26T18:00:00+00:00');
        $r = static fn (string $s, string $at) => ['status' => $s, 'at' => [$s => $at]];
        self::assertFalse(RideStatus::tracks(null, $now));
        self::assertTrue(RideStatus::tracks($r('en_route', '2026-12-26T17:00:00+00:00'), $now));
        self::assertTrue(RideStatus::tracks($r('on_board', '2026-12-26T06:00:00+00:00'), $now), 'mise à disposition d’une journée');
        self::assertFalse(RideStatus::tracks($r('done', '2026-12-26T17:00:00+00:00'), $now));
        self::assertFalse(RideStatus::tracks($r('on_board', '2026-12-25T17:00:00+00:00'), $now), 'course oubliée');
    }

    public function testPositionKeptDuringRideThenErased(): void
    {
        AutoDispatch::setLive('d1', null, 49.0, 2.5, 10);
        self::assertNull(AutoDispatch::live()['d1']['lat'], 'ni en service ni en course');

        AutoDispatch::setRide('d1', 'FCP-2026-000001');
        AutoDispatch::setLive('d1', null, 49.0, 2.5, 10);
        $s = AutoDispatch::live()['d1'];
        self::assertSame(49.0, $s['lat']);
        self::assertFalse($s['on'], 'une course en cours ne met pas « en service »');

        AutoDispatch::endRide('FCP-2026-000001');
        $s = AutoDispatch::live()['d1'];
        self::assertNull($s['lat']);
        self::assertSame('', $s['ride']);
        AutoDispatch::setLive('d1', null, 48.8, 2.3, 10); // envoi en retard, après la dépose
        self::assertNull(AutoDispatch::live()['d1']['lat']);
    }

    public function testDriverOnDutyStaysVisibleAfterRide(): void
    {
        AutoDispatch::setLive('d1', true, 49.0, 2.5, 10);
        AutoDispatch::setRide('d1', 'FCP-2026-000001');
        AutoDispatch::endRide('FCP-2026-000001');
        self::assertSame(49.0, AutoDispatch::live()['d1']['lat']);
    }

    public function testReassignedRideFollowsNewDriverOnly(): void
    {
        AutoDispatch::setRide('d1', 'FCP-2026-000001');
        AutoDispatch::setLive('d1', null, 49.0, 2.5, 10);
        AutoDispatch::setRide('d2', 'FCP-2026-000001');
        self::assertSame('d2', AutoDispatch::driverOnRide('FCP-2026-000001'));
        self::assertNull(AutoDispatch::live()['d1']['lat']);
    }

    public function testBlockedLocationIsReported(): void
    {
        AutoDispatch::setRide('d1', 'FCP-2026-000001');
        AutoDispatch::setLive('d1', null, null, null, null, 'denied');
        self::assertSame('denied', AutoDispatch::live()['d1']['geo']);
        AutoDispatch::setLive('d1', null, 49.0, 2.5, 10);
        self::assertSame('', AutoDispatch::live()['d1']['geo']);
    }
}
