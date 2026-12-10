<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverCharter;
use PHPUnit\Framework\TestCase;

final class DriverNetworkTest extends TestCase
{
    public function testCharterIsComplete(): void
    {
        foreach ([false, true] as $en) {
            $c = DriverCharter::text($en);
            self::assertSame(DriverCharter::VERSION, $c['version']);
            self::assertCount(5, $c['sections'][0]['items']);
            self::assertCount(7, $c['sections'][1]['items']);
        }
        self::assertStringContainsString('10 minutes avant', implode(' ', DriverCharter::text()['sections'][0]['items']));
    }

    public function testAcceptanceIsDatedWithoutClearIp(): void
    {
        $a = DriverCharter::acceptance('203.0.113.9');
        self::assertSame(DriverCharter::VERSION, $a['v']);
        self::assertStringNotContainsString('203.0.113.9', json_encode($a));
        self::assertSame($a, DriverCharter::clean($a));
        self::assertSame([], DriverCharter::clean(['v' => 'x']));
        self::assertTrue(DriverCharter::upToDate(['charter' => $a]));
        self::assertFalse(DriverCharter::upToDate(['charter' => ['v' => '2025-01'] + $a]));
    }

    public function testCandidateKeepsSponsorAndStaysInactive(): void
    {
        $c = Chauffeurs::clean(['name' => 'Yanis Martin', 'active' => false, 'stage' => 'candidate', 'sponsor' => 'abc123', 'charter' => DriverCharter::acceptance('1.1.1.1'), 'applied' => '2026-12-10']);
        self::assertSame('candidate', $c['stage']);
        self::assertFalse($c['active']);
        self::assertSame('abc123', $c['sponsor']);
        self::assertSame('2026-12-10', $c['applied']);
        self::assertSame('', Chauffeurs::clean(['name' => 'X', 'stage' => 'boss'])['stage']);
    }

    public function testDriverShareLinkResolvesToTheDriver(): void
    {
        update_option(Chauffeurs::OPTION, [['id' => 'karim1', 'name' => 'Karim Benali', 'active' => true, 'key' => '0123456789abcdef']]);
        $code = Recommendation::codeForDriver('karim1');
        self::assertMatchesRegularExpression('/^[a-z2-9]{8}$/', $code);
        self::assertSame($code, Recommendation::codeForDriver('karim1'));
        $who = Recommendation::lookup($code);
        self::assertSame('Karim Benali', $who['person']);
        self::assertSame('karim1', $who['driver']);
        // Un chauffeur qui quitte l'équipe : son lien ne nomme plus personne.
        update_option(Chauffeurs::OPTION, [['id' => 'karim1', 'name' => 'Karim Benali', 'active' => false, 'key' => '0123456789abcdef']]);
        self::assertNull(Recommendation::lookup($code));
    }
}
