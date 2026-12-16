<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\VehicleRange;
use PHPUnit\Framework\TestCase;

final class VehicleRangeTest extends TestCase
{
    public function testSameRangeFirst(): void
    {
        foreach (['c', 'e', 's', 'v'] as $t) {
            self::assertSame('exact', VehicleRange::fit($t, $t));
        }
    }

    public function testOneRangeUpOnly(): void
    {
        self::assertSame('up', VehicleRange::fit('e', 'c'));  // Confort → Business
        self::assertSame('up', VehicleRange::fit('v', 'e'));  // Business → Van
        self::assertSame('', VehicleRange::fit('v', 'c'));    // pas deux gammes au-dessus
        self::assertSame('', VehicleRange::fit('s', 'e'));    // jamais Business → First
        self::assertSame('', VehicleRange::fit('s', 'c'));
        self::assertSame('', VehicleRange::fit('s', 'v'));    // Van : pas de secours
        self::assertSame('', VehicleRange::fit('v', 's'));    // First : pas de secours
    }

    public function testNeverDown(): void
    {
        self::assertSame('', VehicleRange::fit('c', 'e'));
        self::assertSame('', VehicleRange::fit('e', 's'));
        self::assertSame('', VehicleRange::fit('e', 'v'));
        self::assertSame('', VehicleRange::fit('', 'c'));     // gamme inconnue : pas sollicité
    }

    public function testRideWithoutGridRangeIsNotFiltered(): void
    {
        self::assertSame('exact', VehicleRange::fit('c', ''));
        self::assertSame('exact', VehicleRange::fit('', 'g'));
    }

    public function testGuessFromModel(): void
    {
        self::assertSame('c', VehicleRange::guess('Tesla Model 3'));
        self::assertSame('c', VehicleRange::guess('Mercedes Classe C 220d'));
        self::assertSame('e', VehicleRange::guess('Mercedes Classe E'));
        self::assertSame('e', VehicleRange::guess('Mercedes E 300 de'));
        self::assertSame('s', VehicleRange::guess('Mercedes Classe S 350'));
        self::assertSame('v', VehicleRange::guess('Mercedes Classe V'));
        self::assertSame('v', VehicleRange::guess('Mercedes V 250'));
        self::assertSame('', VehicleRange::guess('Peugeot 508'));
    }

    public function testChosenRangeWinsOverModel(): void
    {
        self::assertSame('e', VehicleRange::of(['vehicle' => 'Tesla Model 3', 'tier' => 'e']));
        self::assertSame('c', VehicleRange::of(['vehicle' => 'Tesla Model 3', 'tier' => '']));
    }
}
