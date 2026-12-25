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

    public function testGreeterCountsEveryTraveller(): void
    {
        $p = ['mode' => 'transfer', 'tier' => 's', 'ret' => 1, 'greeter' => 1, 'pax' => '1-3'];
        foreach ([0 => 690, 1 => 690, 2 => 740, 3 => 790] as $n => $total) {
            self::assertSame($total, $this->q($p + ['pax_n' => $n], 'CDG', '75003 Paris')['amount']);
        }
        self::assertContains('Service Greeter (3 voyageurs, aller uniquement)', $this->q($p + ['pax_n' => 3], 'CDG', '75003 Paris')['lines']);
        $van = $this->q(['pax_n' => 5] + $p, 'CDG', '75003 Paris');
        self::assertSame('v', $van['tier']);
        self::assertSame(750, $van['amount']); // 2 × 150 + 250 + 4 × 50
        self::assertNull($this->q(['pax_n' => 9] + $p, 'CDG', '75003 Paris'));
    }

    public function testGreeterOnReturn(): void
    {
        $p = ['mode' => 'transfer', 'tier' => 's', 'ret' => 1, 'pax_n' => 3];
        self::assertSame(1140, $this->q($p + ['greeter' => 1, 'greeter_ret' => 1], 'CDG', '75003 Paris')['amount']);
        self::assertSame(790, $this->q($p + ['greeter_ret' => 1], 'CDG', '75003 Paris')['amount']);
        self::assertContains('Service Greeter (3 voyageurs, retour uniquement)', $this->q($p + ['greeter_ret' => 1], 'CDG', '75003 Paris')['lines']);
        self::assertSame(220, $this->q(['ret' => 0, 'greeter_ret' => 1] + $p, 'CDG', '75003 Paris')['amount']); // sans retour, l'option est ignorée
    }

    public function testReturnMustBeDated(): void
    {
        $p = ['mode' => 'transfer', 'ret' => true];
        self::assertTrue(PriceCalculator::returnIsDated($p, '2026-12-26', '17:15')); // page encore en cache
        self::assertFalse(PriceCalculator::returnIsDated($p + ['ret_date' => '', 'ret_time' => ''], '2026-12-26', '17:15'));
        self::assertFalse(PriceCalculator::returnIsDated($p + ['ret_date' => '2026-12-26', 'ret_time' => '10:00'], '2026-12-26', '17:15'));
        self::assertTrue(PriceCalculator::returnIsDated($p + ['ret_date' => '2026-12-29', 'ret_time' => '10:00'], '2026-12-26', '17:15'));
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

    public function testDisposalDurationsAndIncludedKm(): void
    {
        $half = $this->q(['mode' => 'dispo', 'tier' => 'e', 'dur' => 'half'], '75001 Paris', '');
        self::assertSame(450, $half['amount']);
        self::assertSame(5, $half['hours']);
        self::assertSame(100, $half['km_incl']);
        self::assertStringContainsString('demi-journée (5 h)', $half['label']);
        self::assertSame('100 km inclus · au-delà, 3,13 € le km', $half['lines'][0]);

        $day = $this->q(['mode' => 'dispo', 'tier' => 's', 'dur' => 'day'], '75001 Paris', '');
        self::assertSame(1400, $day['amount']);
        self::assertSame(10, $day['hours']);
        self::assertSame(200, $day['km_incl']);
        self::assertStringContainsString('journée (10 h)', $day['label']);

        $days = $this->q(['mode' => 'dispo', 'tier' => 'c', 'dur' => 'days', 'mad_d' => 3], '75001 Paris', '');
        self::assertSame(2250, $days['amount']);
        self::assertSame(30, $days['hours']);
        self::assertSame(600, $days['km_incl']);
        self::assertStringContainsString('3 jours (10 h par jour)', $days['label']);
        self::assertSame('600 km inclus (200 km par jour) · au-delà, 2,50 € le km', $days['lines'][0]);

        $hour = $this->q(['mode' => 'dispo', 'tier' => 'v', 'dur' => 'hour', 'mad_h' => 4], '75001 Paris', '');
        self::assertSame(400, $hour['amount']);
        self::assertSame(80, $hour['km_incl']);
    }
}
