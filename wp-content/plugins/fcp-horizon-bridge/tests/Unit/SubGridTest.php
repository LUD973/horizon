<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Console\Finance;
use PHPUnit\Framework\TestCase;

final class SubGridTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__fcp_test_options']['fcp_payout_rules'] = [];
        $GLOBALS['__fcp_test_options']['fcp_chauffeurs'] = [
            ['id' => 'neuf', 'name' => 'Chauffeur Neuf', 'year' => 2024, 'key' => str_repeat('a', 16)],
            ['id' => 'vieux', 'name' => 'Chauffeur Vingt', 'year' => 2021, 'key' => str_repeat('b', 16)],
            ['id' => 'trop', 'name' => 'Chauffeur Ancien', 'year' => 2018, 'key' => str_repeat('c', 16)],
            ['id' => 'sans', 'name' => 'Chauffeur Sans', 'key' => str_repeat('d', 16)],
        ];
    }

    private function cost(string $range, string $drv, string $o, string $d, array $extra = []): ?array
    {
        $flex = ['range' => $range, 'dispatch' => ['driver_id' => $drv]] + $extra;
        return Finance::subCost($flex, ['origin' => $o, 'destination' => $d]);
    }

    public function testRecentBusinessAirport(): void
    {
        $r = $this->cost('e', 'neuf', 'Aéroport Charles de Gaulle (CDG)', '12 avenue Montaigne, 75008 Paris');
        $this->assertSame(90.0, $r[0]);
    }

    public function testOlderVehicleLosesTen(): void
    {
        $this->assertSame(80.0, $this->cost('e', 'vieux', 'Aéroport Charles de Gaulle (CDG)', '12 avenue Montaigne, 75008 Paris')[0]);
        $this->assertSame(160.0, $this->cost('s', 'vieux', 'Aéroport d\'Orly', 'Aéroport Charles de Gaulle (CDG)')[0]);
    }

    public function testMissingYearUsesLowerTariff(): void
    {
        $r = $this->cost('v', 'sans', '10 rue de Rivoli, 75001 Paris', '5 avenue Foch, 75116 Paris');
        $this->assertSame(60.0, $r[0]);
        $this->assertStringContainsString('à renseigner', $r[1]);
    }

    public function testTooOldIsFlagged(): void
    {
        $this->assertStringContainsString('non accepté', $this->cost('e', 'trop', 'Paris 75008', 'Paris 75001')[1]);
    }

    public function testHourlyDiscountPerHour(): void
    {
        $this->assertSame(200.0, $this->cost('e', 'vieux', 'Paris 75008', 'Paris 75008', ['hours' => 4])[0]);
        $this->assertSame(180.0, $this->cost('e', 'neuf', 'Paris 75008', 'Paris 75008', ['hours' => 2])[0]); // 3 h minimum
    }

    public function testConfortNoDiscountAndKm(): void
    {
        $this->assertSame(80.0, $this->cost('c', 'vieux', 'Aéroport d\'Orly', 'Aéroport Charles de Gaulle (CDG)')[0]);
        $this->assertSame(75.0, $this->cost('c', 'neuf', 'Paris 75008', 'Disneyland Paris, Chessy')[0]);
        // Petite couronne en Confort : au km, minimum 40 €
        $this->assertSame(40.0, $this->cost('c', 'neuf', 'Paris 75008', 'Boulogne 92100', ['co2' => ['km' => 12]])[0]);
        $this->assertSame(48.0, $this->cost('c', 'neuf', 'Paris 75008', 'Boulogne 92100', ['co2' => ['km' => 30]])[0]);
    }

    public function testBanlieueAndBeyond(): void
    {
        $this->assertSame(75.0, $this->cost('e', 'neuf', 'Paris 75008', 'Boulogne-Billancourt 92100')[0]);
        $this->assertSame(110.0, $this->cost('e', 'neuf', 'Paris 75008', 'Versailles 78000', ['co2' => ['km' => 50]])[0]);
        $this->assertNull($this->cost('e', 'neuf', 'Paris 75008', 'Versailles 78000'));
    }

    public function testGareSupplement(): void
    {
        $this->assertSame(65.0, $this->cost('e', 'neuf', 'Gare de Lyon', 'Paris 75008')[0]);
        $this->assertSame(40.0, $this->cost('c', 'neuf', 'Gare de Lyon', 'Paris 75008')[0]);
    }

    public function testEditedGridKeepsEmptyAsKm(): void
    {
        $GLOBALS['__fcp_test_options']['fcp_payout_rules'] = ['sub' => ['v' => 2, 'grid' => ['e' => ['cdg_paris' => 95, 'lbg_cdg' => null]]]];
        $this->assertSame(95.0, $this->cost('e', 'neuf', 'Aéroport Charles de Gaulle (CDG)', 'Paris 75008')[0]);
        $this->assertNull($this->cost('e', 'neuf', 'Aéroport du Bourget', 'Aéroport Charles de Gaulle (CDG)'));
    }
}
