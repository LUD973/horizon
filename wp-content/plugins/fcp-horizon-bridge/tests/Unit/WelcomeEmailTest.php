<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\WelcomeEmail;
use PHPUnit\Framework\TestCase;

final class WelcomeEmailTest extends TestCase
{
    private const URL = 'https://www.frenchclassprestige.com/mon-espace/';

    public function testRecommendedClientNamesAndThanksTheReferrer(): void
    {
        $c = WelcomeEmail::compose('ludovic', 'fr', WelcomeEmail::INVITED, 'M. Lambert', '', '', '', self::URL);
        self::assertSame('De la part de M. Lambert — bienvenue chez French Class Prestige', $c['subject']);
        self::assertStringStartsWith('M. Lambert nous a fait l’honneur de nous recommander auprès de vous.', $c['paras'][0]);
        self::assertStringContainsString('Bonjour Ludovic,', $c['text']);
        self::assertStringContainsString('color-scheme', $c['html']);
    }

    public function testSpontaneousClientIsThankedForChoosingTheMaison(): void
    {
        $c = WelcomeEmail::compose('ludovic', 'fr', WelcomeEmail::SPONTANEOUS, '', '', '', '33600000000', self::URL);
        self::assertSame('Bienvenue chez French Class Prestige, Ludovic', $c['subject']);
        self::assertStringStartsWith('Vous avez choisi de nous rejoindre', $c['paras'][0]);
        self::assertStringContainsString('https://wa.me/33600000000', $c['text']);
    }

    public function testSpontaneousCompanyMentionsTheCompanyAndValidation(): void
    {
        $c = WelcomeEmail::compose('claire', 'fr', WelcomeEmail::SPONTANEOUS, '', 'Maison Vendôme', 'Ludovic, fondateur', '', self::URL);
        self::assertStringContainsString('pour les déplacements de Maison Vendôme', $c['paras'][0]);
        self::assertStringContainsString('en cours de validation', end($c['paras']));
        self::assertStringContainsString('Ludovic, fondateur', $c['text']);
    }

    public function testInvitedWithoutReferrerAndEnglish(): void
    {
        self::assertStringStartsWith('C’est un plaisir de vous accueillir', WelcomeEmail::compose('', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL)['paras'][0]);
        $en = WelcomeEmail::compose('JOHN', 'en', WelcomeEmail::SPONTANEOUS, 'Mr Lambert', '', '', '', self::URL);
        self::assertSame('Recommended by Mr Lambert — welcome to French Class Prestige', $en['subject']);
        self::assertStringContainsString('Dear John,', $en['text']);
    }

    public function testReferredLetterOpensWithANominativeInvitationCard(): void
    {
        self::assertSame(['Claire Durand', 'Maison Vendôme'], WelcomeEmail::splitReferrer('Claire Durand, de Maison Vendôme'));
        self::assertSame(['Ludovic Simonnet', ''], WelcomeEmail::splitReferrer('Ludovic Simonnet'));
        $c = WelcomeEmail::compose('sophie', 'fr', WelcomeEmail::INVITED, 'Claire Durand, de Maison Vendôme', '', '', '', self::URL);
        self::assertStringContainsString('Invitation personnelle', $c['html']);
        self::assertStringContainsString('>Claire Durand<', $c['html']);
        self::assertStringContainsString('>Maison Vendôme<', $c['html']);
        self::assertLessThan(strpos($c['html'], 'Bonjour Sophie'), strpos($c['html'], 'Invitation personnelle'));
        $none = WelcomeEmail::compose('sophie', 'fr', WelcomeEmail::SPONTANEOUS, '', '', '', '', self::URL);
        self::assertStringNotContainsString('Invitation personnelle', $none['html']);
    }
}
