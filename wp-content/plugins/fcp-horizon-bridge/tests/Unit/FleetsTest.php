<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Api\FleetController;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\Fleets;
use PHPUnit\Framework\TestCase;

final class FleetsTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__fcp_test_options']['fcp_fleets'] = [];
        $GLOBALS['__fcp_test_options']['fcp_chauffeurs'] = [];
    }

    public function testSaveKeepsKeyAndLinkChecks(): void
    {
        $s = Fleets::saveAll([['name' => 'Alpha Transports', 'siret' => '123 456 789 00012', 'vat' => 'assujetti', 'phone' => '06 12 34 56 78']]);
        self::assertCount(1, $s);
        $f = $s[0];
        self::assertSame('12345678900012', $f['siret']);
        $again = Fleets::saveAll([['id' => $f['id'], 'name' => 'Alpha Transports SAS']]);
        self::assertSame($f['key'], $again[0]['key'], 'la clé du lien est conservée');
        self::assertNotNull(Fleets::fromLink($f['id'], Fleets::sign($again[0])));
        self::assertNull(Fleets::fromLink($f['id'], 'mauvaise-signature'));
        $renew = Fleets::saveAll([['id' => $f['id'], 'name' => 'Alpha Transports SAS', 'new_link' => true]]);
        self::assertNotSame($f['key'], $renew[0]['key'], 'nouveau lien : l’ancien cesse de fonctionner');
        $off = Fleets::saveAll([['id' => $f['id'], 'name' => 'Alpha Transports SAS', 'active' => false]]);
        self::assertNull(Fleets::fromLink($f['id'], Fleets::sign($off[0])), 'flotte désactivée : plus d’accès');
    }

    public function testDriversByFleet(): void
    {
        Chauffeurs::add(['name' => 'Karim B', 'fleet' => 'falpha', 'year' => 2022]);
        Chauffeurs::add(['name' => 'Sami D']);
        self::assertCount(1, Fleets::drivers('falpha'));
        self::assertSame(2022, Fleets::drivers('falpha')[0]['year']);
        // Le tableau de la Console n'envoie pas toujours la flotte : elle est conservée.
        $all = Chauffeurs::all();
        $list = array_map(static fn ($c) => ['id' => $c['id'], 'name' => $c['name']], $all);
        Chauffeurs::saveAll($list);
        self::assertCount(1, Fleets::drivers('falpha'));
    }

    public function testPlaceHidesClientAddress(): void
    {
        self::assertSame('Aéroport CDG', FleetController::place('Aéroport Charles de Gaulle (CDG), Terminal 2E'));
        self::assertSame('75008 Paris', FleetController::place('12 avenue Montaigne, 75008 Paris'));
        self::assertSame('Adresse client', FleetController::place('12 avenue Montaigne'));
        self::assertStringNotContainsString('Montaigne', FleetController::place('12 avenue Montaigne, 75008 Paris'));
    }
}
