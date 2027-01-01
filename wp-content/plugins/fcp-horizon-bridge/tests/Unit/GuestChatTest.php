<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Programs;
use PHPUnit\Framework\TestCase;

/** L'invité d'un événement n'écrit qu'au chauffeur de SA course, une fois celle-ci acceptée. */
final class GuestChatTest extends TestCase
{
    private function course(array $flex = [], string $date = ''): array
    {
        return ['status' => 'accepted', 'details' => ['service_date' => $date !== '' ? $date : date('Y-m-d', time() + 86400),
            'flexible_json' => $flex + ['dispatch' => ['driver_id' => 'd1', 'accepted_at' => '2027-03-01T10:00:00Z']]]];
    }

    public function testOpenOnceTheChauffeurHasAccepted(): void
    {
        self::assertTrue(Programs::chatOpen($this->course()));
        self::assertFalse(Programs::chatOpen($this->course(['dispatch' => ['driver_id' => 'd1']])));
        self::assertFalse(Programs::chatOpen($this->course(['dispatch' => []])));
    }

    public function testClosedAfterTheEvent(): void
    {
        self::assertFalse(Programs::chatOpen($this->course([], '2020-01-01')));
    }

    public function testInvalidReferenceIsRefusedWithoutReadingAnything(): void
    {
        $db = $this->createMock(\FCP\Horizon\Data\SupabaseGateway::class);
        $db->expects(self::never())->method('select');
        self::assertNull(Programs::guestCourse($db, ['id' => 'pg1'], ['id' => 'g1'], "x' or 1=1"));
    }

    public function testAnotherGuestsRideIsRefused(): void
    {
        $row = ['id' => 'e1', 'public_reference' => 'FCP-2027-000012', 'status' => 'accepted', 'enquiry_details' => [['id' => 'x', 'flexible_json' => ['program' => 'pg1', 'guest' => 'g1']]], 'details' => [['id' => 'x', 'flexible_json' => ['program' => 'pg1', 'guest' => 'g1']]]];
        $db = $this->createMock(\FCP\Horizon\Data\SupabaseGateway::class);
        $db->method('select')->willReturn([$row]);
        $ref = 'FCP-2027-000012';
        self::assertNotNull(Programs::guestCourse($db, ['id' => 'pg1'], ['id' => 'g1'], $ref));
        self::assertNull(Programs::guestCourse($db, ['id' => 'pg1'], ['id' => 'g2'], $ref));
        self::assertNull(Programs::guestCourse($db, ['id' => 'pg2'], ['id' => 'g1'], $ref));
    }

    public function testSeveralCoordinatorsOrTheMaison(): void
    {
        $l = Programs::leads(['leads' => [['name' => 'Claire', 'phone' => '+33611111111'], ['name' => 'Paul', 'phone' => '']]], '+33 6 22');
        self::assertCount(2, $l);
        self::assertSame('33622', $l[1]['wa']);
        self::assertSame('', Programs::leads([], '+33 6 22')[0]['name']);
    }

    public function testDroppedOffButStillAtDisposal(): void
    {
        $ride = \FCP\Horizon\Domain\RideStatus::standby(\FCP\Horizon\Domain\RideStatus::apply(null, 'on_board', 'a'), 'b');
        self::assertSame('on_board', $ride['status']);
        self::assertArrayNotHasKey('standby', \FCP\Horizon\Domain\RideStatus::apply($ride, 'done', 'c'));
    }

    public function testChauffeurIsBusyDuringTheWholeBooking(): void
    {
        self::assertTrue(\FCP\Horizon\Application\AutoDispatch::overlaps(1230, 1080, 6.0));
        self::assertFalse(\FCP\Horizon\Application\AutoDispatch::overlaps(1230, 1080, 0.0));
    }

    public function testMapIsOffUnlessChosen(): void
    {
        self::assertFalse(Programs::mapFor([], 'guest'));
        self::assertTrue(Programs::mapFor(['map' => ['guest' => true, 'agency' => false]], 'guest'));
        self::assertFalse(Programs::mapFor(['map' => ['guest' => true, 'agency' => false]], 'agency'));
    }
}
