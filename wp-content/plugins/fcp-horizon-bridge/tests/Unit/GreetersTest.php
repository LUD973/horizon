<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\GreeterDesk;
use FCP\Horizon\Domain\Greeters;
use PHPUnit\Framework\TestCase;

final class GreetersTest extends TestCase
{
    protected function setUp(): void
    {
        delete_option(Greeters::OPTION);
    }

    /** @return array<string,mixed> */
    private function one(array $in = []): array
    {
        return Greeters::save($in + ['name' => 'Accueil Plus', 'phone' => '06 11 22 33 44', 'email' => 'a@example.com', 'airports' => ['cdg', 'xxx'], 'pay' => 'a@example.com']);
    }

    private function refused(callable $f): bool
    {
        try {
            $f();
            return false;
        } catch (\InvalidArgumentException $e) {
            return true;
        }
    }

    public function testDirectory(): void
    {
        $g = $this->one();
        self::assertSame(150.0, $g['rate']);
        self::assertSame(['cdg'], $g['airports']);
        self::assertSame(120.5, $this->one(['id' => $g['id'], 'rate' => '120,50 €'])['rate']);
        self::assertCount(1, Greeters::all());
        self::assertTrue($this->refused(fn () => $this->one(['pay' => 'FR76 3000 6000 0112 3456 7890 189'])));
        self::assertTrue($this->refused(fn () => Greeters::save(['name' => 'Sans contact'])));
    }

    public function testGreeterChangesNeedApproval(): void
    {
        $g = $this->one();
        $new = ['name' => 'Accueil Plus', 'phone' => '0611223344', 'email' => 'a@example.com', 'pay' => 'pirate@example.com'];
        Greeters::propose($g['id'], $new);
        self::assertSame('a@example.com', Greeters::find($g['id'])['pay']);
        Greeters::review($g['id'], false);
        self::assertSame('a@example.com', Greeters::find($g['id'])['pay']);
        Greeters::propose($g['id'], $new);
        Greeters::review($g['id'], true);
        self::assertSame('pirate@example.com', Greeters::find($g['id'])['pay']);
        self::assertSame(150.0, Greeters::find($g['id'])['rate']);
        self::assertNull(Greeters::find($g['id'])['pending']);
    }

    public function testMissionHidesTheClientUntilAccepted(): void
    {
        $in = ['airport' => 'cdg', 'date' => '2026-12-26', 'time' => '16:45', 'pax' => 2, 'lead' => 'Client Test', 'names' => "A\nB", 'info' => 'Poussette', 'rate' => ''];
        $m = Greeters::mission($in, $this->one(), 'Ludovic');
        self::assertSame(150.0, $m['rate']);
        self::assertSame("A\nB", $m['names']);
        self::assertSame('', Greeters::publicView($m)['lead']);
        self::assertSame('', Greeters::publicView($m)['info']);
        self::assertSame('', Greeters::contactForDriver(['greeter' => ['go' => $m]]));
        $ok = Greeters::answer($m, true, 'Nadia', '0600000000');
        self::assertSame('Client Test', Greeters::publicView($ok)['lead']);
        self::assertSame('Greeter : Nadia (Accueil Plus) · 0600000000.', Greeters::contactForDriver(['greeter' => ['go' => $ok]]));
        $no = Greeters::answer($m, false, '', '');
        self::assertSame('declined', $no['state']);
        self::assertTrue($this->refused(fn () => Greeters::answer($no, true, 'X', '0600000000')));
        self::assertTrue($this->refused(fn () => Greeters::mission(['date' => ''] + $in, $this->one(), '')));
    }

    public function testDeskFollowsTheBooking(): void
    {
        $d = ['origin' => 'Aéroport Paris-Charles de Gaulle (CDG)', 'destination' => 'Paris', 'service_date' => '2027-01-10', 'service_time' => '17:15:00', 'passengers' => 3,
            'notes' => 'Retour : Oui · même gamme · 13/01/2027 · 10:00  •  Service Greeter : Oui · 700 € · aller et retour  •  Vol retour : AF 1314 (Air France)'];
        $k = Greeters::desk([], $d, 'Client Test');
        self::assertSame(2, $k['todo']);
        self::assertSame('arr', $k['legs']['go']['def']['meet']);
        self::assertSame(['dep', '2027-01-13', '10:00', 'AF1314'], [$k['legs']['back']['def']['meet'], $k['legs']['back']['def']['date'], $k['legs']['back']['def']['time'], $k['legs']['back']['def']['flight']]);
        self::assertSame(0, Greeters::desk([], ['notes' => 'Service Greeter : Non'] + $d, '')['todo']);
    }
}
