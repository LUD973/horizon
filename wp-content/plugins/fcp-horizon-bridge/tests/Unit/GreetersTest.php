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

    public function testGreeterAndDriverExchangeContactsOnceBothAccepted(): void
    {
        $g = Greeters::fromPhone('06 12 34 56 78');
        $m = ['state' => 'accepted', 'greeter' => $g['id'], 'name' => $g['name'], 'agent' => '', 'agent_phone' => ''];
        self::assertSame('Greeter : 06 12 34 56 78.', Greeters::contactForDriver(['greeter' => ['go' => $m]]));
        self::assertSame('Greeter : 06 12 34 56 78.', Greeters::contactForDriver(['greeter_link' => $m])); // retour, course à part
        self::assertSame('', Greeters::contactForDriver(['greeter_link' => ['state' => 'sent'] + $m]));
        $d = ['name' => 'Karim', 'phone' => '0611111111', 'vehicle' => 'Classe S', 'plate' => 'AA'];
        self::assertSame('', Greeters::driverForGreeter(['dispatch' => $d]));
        self::assertSame('Karim · 0611111111 · Classe S · AA', Greeters::driverForGreeter(['dispatch' => $d + ['accepted_at' => 'x']]));
    }

    public function testPhoneAloneIsEnough(): void
    {
        $g = Greeters::fromPhone('06 12 34 56 78');
        self::assertSame('Greeter 06 12 34 56 78', $g['name']);
        self::assertSame(150.0, $g['rate']);
        self::assertSame($g['id'], Greeters::fromPhone('+33612345678')['id']);
        self::assertCount(1, Greeters::all());
        self::assertTrue($this->refused(fn () => Greeters::fromPhone('06 12')));
        Greeters::propose($g['id'], ['name' => 'Nadia Test', 'phone' => '0612345678']); // sans e-mail
        Greeters::review($g['id'], true);
        self::assertSame('Nadia Test', Greeters::find($g['id'])['name']);
        self::assertSame('Greeter : Lina · 0600000000.', Greeters::contactForDriver(['greeter' => ['go' => ['state' => 'accepted', 'name' => $g['name'], 'agent' => 'Lina', 'agent_phone' => '0600000000']]]));
    }

    public function testPaymentsAndMargin(): void
    {
        $m = Greeters::answer(Greeters::mission(['airport' => 'cdg', 'date' => '2026-12-26', 'time' => '16:45', 'rate' => '180'], $this->one(), ''), true, 'N', '0600000000');
        $f = ['greeter' => ['go' => $m]];
        self::assertSame(180.0, Greeters::cost($f));
        self::assertSame(0.0, Greeters::cost(['greeter' => ['go' => ['state' => 'sent'] + $m]]));
        $fin = \FCP\Horizon\Console\Finance::course($f + ['finance' => ['price' => 690, 'cost' => 140]], [], '');
        self::assertSame([140.0, 370.0, 180.0], [$fin['cost'], $fin['marginTtc'], $fin['greeter']]);
        $row = static fn (array $x): array => [['ref' => 'R', 'greeter' => ['go' => $x]]];
        self::assertSame(180.0, Greeters::ledger($row($m), '2026-12-27 10:00')['dueTotal']);
        self::assertSame(180.0, Greeters::ledger($row($m), '2026-12-26 10:00')['nextTotal']);
        $p = Greeters::pay($m, true, 'paypal', '170,50', 'L');
        self::assertSame(170.5, Greeters::cost(['greeter' => ['go' => $p]]));
        self::assertCount(1, Greeters::ledger($row($p), '2026-12-27 10:00')['paid']);
        self::assertTrue($this->refused(fn () => Greeters::pay($p, true, 'paypal', '', 'L')));
        self::assertSame($m, Greeters::pay($p, false, '', '', 'L'));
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
