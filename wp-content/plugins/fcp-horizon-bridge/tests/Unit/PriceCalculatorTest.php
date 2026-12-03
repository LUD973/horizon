<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\Pricing\PriceCalculator;
use PHPUnit\Framework\TestCase;

final class PriceCalculatorTest extends TestCase
{
    private function q(array $p, string $o, string $d, ?int $km = 60): ?array
    {
        return (new PriceCalculator(static fn () => $km))->quote($p, $o, $d);
    }

    public function testAirportForfaitParis(): void
    {
        self::assertSame(135, $this->q(['mode' => 'transfer', 'tier' => 'e'], 'Aéroport CDG', '239 rue Saint-Honoré 75001 Paris')['amount']);
    }

    public function testReturnAndGreeter(): void
    {
        self::assertSame(520, $this->q(['mode' => 'transfer', 'tier' => 'e', 'ret' => 1, 'greeter' => 1], 'CDG', '75004 Paris')['amount']);
    }

    public function testOutsideParisPerKm(): void
    {
        self::assertSame(340, $this->q(['mode' => 'transfer', 'tier' => 's', 'origin_ll' => [48.62, 2.42]], 'Lisses', 'Aéroport CDG')['amount']);
    }

    public function testVanForcedForFourToSeven(): void
    {
        self::assertSame('v', $this->q(['mode' => 'transfer', 'tier' => 'c', 'pax' => '4-7'], '75008 Paris', 'CDG')['tier']);
    }

    public function testOnQuoteReturnsNull(): void
    {
        self::assertNull($this->q(['mode' => 'transfer', 'tier' => 'w'], 'CDG', '75001 Paris'));
        self::assertNull($this->q(['mode' => 'transfer', 'tier' => 'e', 'pax' => '8+'], 'CDG', '75001 Paris'));
        self::assertNull($this->q(['mode' => 'excursion', 'tier' => 'e', 'exc' => 'champagne'], '75001 Paris', ''));
    }

    public function testExcursionWithGuide(): void
    {
        self::assertSame(1150, $this->q(['mode' => 'excursion', 'tier' => 'e', 'exc' => 'versailles', 'guide' => 1], '75001 Paris', '')['amount']);
    }

    public function testTourAndHourly(): void
    {
        self::assertSame(750, $this->q(['mode' => 'tour', 'tier' => 's', 'tour' => 'shopping'], '75001 Paris', '')['amount']);
        self::assertSame(750, $this->q(['mode' => 'tour', 'tier' => 's', 'tour' => 'shopping', 'guide' => 1], '75001 Paris', '')['amount']);
        self::assertSame(375, $this->q(['mode' => 'tour', 'tier' => 'e', 'tour' => 'classique'], '75001 Paris', '')['amount']);
        self::assertSame(1015, $this->q(['mode' => 'tour', 'tier' => 'e', 'tour' => 'profondeur', 'guide' => 1], '75001 Paris', '')['amount']);
        self::assertNull($this->q(['mode' => 'tour', 'tier' => 'e', 'tour' => 'journee'], '75001 Paris', ''));
        self::assertSame(835, $this->q(['mode' => 'tour', 'tier' => 'e', 'tour' => 'nuit', 'guide' => 1, 'pax' => '4-7'], '75001 Paris', '')['amount']);
        self::assertSame(270, $this->q(['mode' => 'dispo', 'tier' => 'e', 'dur' => 'hour', 'mad_h' => 3], '75001 Paris', '')['amount']);
    }
}
