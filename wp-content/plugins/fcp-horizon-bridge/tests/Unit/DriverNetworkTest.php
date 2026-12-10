<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverCharter;
use PHPUnit\Framework\TestCase;

final class DriverNetworkTest extends TestCase
{
    public function testCharterIsCompleteInFourLanguages(): void
    {
        foreach (array_keys(DriverCharter::LANGS) as $l) {
            $t = DriverCharter::inLang(DriverCharter::firstContent(), $l);
            self::assertCount(10, $t['values'], $l);
            self::assertCount(8, $t['articles'], $l);
            self::assertCount(4, $t['checks'], $l);
            self::assertNotEmpty($t['independence'] ?? $t['engagement'], $l);
            self::assertStringNotContainsString('certif', strtolower(json_encode($t, JSON_UNESCAPED_UNICODE)), $l);
        }
        $fr = DriverCharter::inLang(DriverCharter::firstContent(), 'fr');
        self::assertStringContainsString('Qualité et engagement professionnel', $fr['articles'][7][0]);
        self::assertStringContainsString('suspension conservatoire immédiate des nouvelles attributions', json_encode($fr['articles'][7], JSON_UNESCAPED_UNICODE));
        // Langue inconnue : texte français.
        self::assertSame($fr['title'], DriverCharter::inLang(DriverCharter::firstContent(), 'de')['title']);
    }

    public function testHashChangesWithTextVersionAndLanguage(): void
    {
        $fr = DriverCharter::inLang(DriverCharter::firstContent(), 'fr');
        $h = DriverCharter::hash($fr, '2026.1', 'fr');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $h);
        self::assertSame($h, DriverCharter::hash($fr, '2026.1', 'fr'));
        self::assertNotSame($h, DriverCharter::hash($fr, '2026.2', 'fr'));
        $fr2 = $fr;
        $fr2['articles'][0][2][0] .= '.';
        self::assertNotSame($h, DriverCharter::hash($fr2, '2026.1', 'fr'));
    }

    public function testArticlesRoundTripThroughTheEditor(): void
    {
        $fr = DriverCharter::inLang(DriverCharter::firstContent(), 'fr');
        $txt = DriverCharter::articlesText($fr['articles']);
        self::assertSame(DriverCharter::articlesText(DriverCharter::parseArticles($txt)), $txt);
        self::assertCount(8, DriverCharter::parseArticles($txt));
    }

    public function testSignatureMarkOnTheDriverFile(): void
    {
        self::assertSame(['v' => '2026.1', 'at' => '2026-12-10T10:00:00+00:00'], DriverCharter::mark(['v' => '2026.1', 'at' => '2026-12-10T10:00:00+00:00', 'ip' => 'x']));
        self::assertSame([], DriverCharter::mark(['v' => 'x']));
        update_option('fcp_charter_current', '2026.1');
        self::assertTrue(DriverCharter::upToDate(['charter' => ['v' => '2026.1', 'at' => '2026-12-10']]));
        self::assertFalse(DriverCharter::upToDate(['charter' => ['v' => '2025-01', 'at' => '2025-01-10']]));
        self::assertFalse(DriverCharter::upToDate(['charter' => []]));
    }

    public function testCandidateKeepsSponsorAndStaysInactive(): void
    {
        $c = Chauffeurs::clean(['name' => 'Yanis Martin', 'active' => false, 'stage' => 'candidate', 'sponsor' => 'abc123', 'charter' => ['v' => '2026.1', 'at' => '2026-12-10'], 'applied' => '2026-12-10']);
        self::assertSame('candidate', $c['stage']);
        self::assertFalse($c['active']);
        self::assertSame('abc123', $c['sponsor']);
        self::assertSame('2026-12-10', $c['applied']);
        self::assertSame('', Chauffeurs::clean(['name' => 'X', 'stage' => 'boss'])['stage']);
        // Check-list avant mission : activée par défaut, retirable chauffeur par chauffeur.
        self::assertTrue($c['checklist']);
        self::assertFalse(Chauffeurs::clean(['name' => 'X', 'checklist' => false])['checklist']);
        // Suivi qualité : visible par défaut, masquable chauffeur par chauffeur.
        self::assertTrue($c['quality']);
        self::assertFalse(Chauffeurs::clean(['name' => 'X', 'quality' => false])['quality']);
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
