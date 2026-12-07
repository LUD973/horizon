<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\Carbon;
use PHPUnit\Framework\TestCase;

final class CarbonTest extends TestCase
{
    public function testPerKmByEnergy(): void
    {
        // Berline diesel : 6,5 L/100 km × 3,10 kg/L = 0,2015 kg/km
        self::assertEqualsWithDelta(0.2015, Carbon::perKm('diesel', 'car'), 1e-6);
        // Berline électrique : 18 kWh/100 km × 0,052 kg/kWh = 0,00936 kg/km
        self::assertEqualsWithDelta(0.00936, Carbon::perKm('electric', 'car'), 1e-6);
        // Hybride rechargeable : 4,5 L essence + 10 kWh aux 100 km
        self::assertEqualsWithDelta((4.5 * 2.70 + 10 * 0.052) / 100, Carbon::perKm('phev', 'car'), 1e-6);
        // Van diesel : 8,5 L/100 km
        self::assertEqualsWithDelta(0.2635, Carbon::perKm('diesel', 'van'), 1e-6);
        // Énergie inconnue : diesel (hypothèse prudente)
        self::assertSame(Carbon::perKm('diesel', 'car'), Carbon::perKm('?', 'car'));
    }

    public function testKgRoundedToTenth(): void
    {
        self::assertSame(4.2, Carbon::kg(21, 'diesel', 'car'));   // 21 × 0,2015 = 4,23
        self::assertSame(0.2, Carbon::kg(21, 'electric', 'car')); // 21 × 0,00936 = 0,197
        self::assertSame(0.0, Carbon::kg(-5, 'diesel', 'car'));
    }

    public function testSize(): void
    {
        self::assertSame('car', Carbon::size('e'));
        self::assertSame('car', Carbon::size('s'));
        self::assertSame('van', Carbon::size('v'));
        self::assertSame('van', Carbon::size('p'));
        self::assertSame('car', Carbon::size(''));
    }

    public function testGuess(): void
    {
        self::assertSame('phev', Carbon::guess('Mercedes Classe E 300e'));
        self::assertSame('phev', Carbon::guess('Mercedes E 300 de'));
        self::assertSame('electric', Carbon::guess('Mercedes EQV'));
        self::assertSame('electric', Carbon::guess('Tesla Model S'));
        self::assertSame('electric', Carbon::guess('Mercedes Classe V électrique'));
        self::assertSame('hybrid', Carbon::guess('Toyota Camry hybride'));
        self::assertSame('diesel', Carbon::guess('Mercedes Classe V 250 d'));
        self::assertSame('diesel', Carbon::guess('Mercedes Classe V 250d'));
        self::assertSame('', Carbon::guess('Mercedes Classe S'));
        self::assertSame('', Carbon::guess(''));
    }

    public function testFormat(): void
    {
        self::assertSame("4,2\u{00A0}kg CO₂e", Carbon::format(4.2));
        self::assertSame("4.2\u{00A0}kg CO₂e", Carbon::format(4.2, true));
        self::assertSame("0,0\u{00A0}kg CO₂e", Carbon::format(0.0));
        self::assertSame("1\u{202F}250\u{00A0}kg CO₂e", Carbon::format(1250.4));
    }
}
