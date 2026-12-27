<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\MissionOrder;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\Fleets;
use PHPUnit\Framework\TestCase;

final class MissionRegisterTest extends TestCase
{
    protected function setUp(): void
    {
        $GLOBALS['__fcp_test_options'] = [];
    }

    public function testNumbers(): void
    {
        self::assertSame('EVTC075250071', DriverDossier::evtc(' evtc 075 250 071 '));
        self::assertSame('EVTC075250071', DriverDossier::evtc('075250071'));
        self::assertSame('', DriverDossier::evtc('à venir'));
        self::assertSame('EVTC075250071', MissionOrder::legal()['evtc']);
        update_option('fcp_legal', ['evtc' => '']);
        self::assertSame('EVTC075250071', MissionOrder::legal()['evtc']);
    }

    public function testDriverRegister(): void
    {
        $d = static fn (array $x): array => ['fleet' => '', 'dossier' => DriverDossier::clean($x)];
        self::assertSame('KB Prestige · EVTC012345678', MissionOrder::driverRegister($d(['company' => 'KB Prestige', 'evtc' => '012345678']))[1]);
        self::assertStringContainsString('à compléter', MissionOrder::driverRegister($d([]))[1]);
        self::assertStringContainsString('EVTC075250071', MissionOrder::driverRegister($d(['status' => 'salarie']))[1]);
        update_option(Fleets::OPTION, [['id' => 'f1', 'name' => 'Flotte Test', 'evtc' => 'EVTC099999999', 'key' => str_repeat('a', 16)]]);
        self::assertSame('Flotte Test · EVTC099999999', MissionOrder::driverRegister(['fleet' => 'f1'] + $d(['evtc' => '012345678']))[1]);
    }

    public function testWhenToArrive(): void
    {
        self::assertStringContainsString('30 minutes après', MissionOrder::arriveAt('Aéroport Paris-Charles de Gaulle (CDG)')[0]);
        self::assertStringContainsString('15 minutes après', MissionOrder::arriveAt('Aéroport Paris-Orly')[1]);
        self::assertSame(['Présentez-vous 10 minutes en avance.'], MissionOrder::arriveAt('Aéroport Paris-Le Bourget'));
        self::assertSame(['Soyez sur place dès l’atterrissage et convenez du point de rencontre avec le Greeter.'], MissionOrder::arriveAt('Aéroport Paris-Orly', true));
        self::assertSame(['Présentez-vous 10 minutes en avance.'], MissionOrder::arriveAt('26 Rue de Picardie, 75003 Paris'));
    }

    public function testReturnGoesToTheHotelOrTheMaison(): void
    {
        self::assertStringContainsString('concierge de l’hôtel (Hôtel Test)', MissionOrder::returnAdvice('Hôtel Test', '+33 6'));
        self::assertStringContainsString('French Class Prestige, au +33 6', MissionOrder::returnAdvice('', '+33 6'));
    }
}
