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

    public function testFirstPaidBookingInvitesOnce(): void
    {
        $en = WelcomeEmail::compose('scott', 'en', WelcomeEmail::BOOKED, '', '', '', '33600000000', self::URL);
        self::assertStringStartsWith('Thank you for your booking', $en['paras'][0]);
        self::assertStringContainsString('6-digit code', $en['text']);
        self::assertStringNotContainsString('Travelling soon', $en['text']);
        self::assertStringStartsWith('Merci pour votre réservation', WelcomeEmail::compose('', 'fr', WelcomeEmail::BOOKED, '', '', '', '', self::URL)['paras'][0]);
        $due = [\FCP\Horizon\Application\BookingWelcome::class, 'due'];
        self::assertTrue($due('new', 'a@example.com', false, false, false));
        self::assertFalse($due('new', 'a@example.com', true, false, false));
        self::assertFalse($due('new', 'a@example.com', false, true, false));
        self::assertFalse($due('new', 'a@example.com', false, false, true));
        self::assertFalse($due('rejected', 'a@example.com', false, false, false));
        self::assertFalse($due('new', '', false, false, false));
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

    public function testPartnerReceivesThePartnerLetterNotTheClientOne(): void
    {
        $acct = ['kind' => 'partner', 'name' => 'Agence Amazonie', 'trade' => 'agency', 'role' => 'partner_admin'];
        $c = WelcomeEmail::compose('claire', 'fr', WelcomeEmail::INVITED, '', '', '', '33600000000', self::URL, $acct);
        self::assertSame('Bienvenue parmi les partenaires de French Class Prestige, Claire', $c['subject']);
        self::assertSame('C’est un plaisir de vous accueillir, avec Agence Amazonie, parmi les partenaires de la Maison.', $c['paras'][0]);
        self::assertStringNotContainsString('parmi les clients', $c['text']);
        self::assertStringContainsString('les déplacements de vos clients', $c['paras'][1]);
        self::assertStringContainsString('« Mes offres »', $c['paras'][1]);
        self::assertStringContainsString('Ouvrir mon espace partenaire', $c['text']);
        self::assertStringContainsString('Partenaire', $c['html']);
        // Un hôtel ne voit pas « Mes offres » ; la comptabilité ne réserve pas.
        $hotel = WelcomeEmail::compose('marc', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, ['kind' => 'partner', 'name' => 'Hôtel Lutetia', 'trade' => 'hotel', 'role' => 'partner_operator']);
        self::assertStringNotContainsString('Mes offres', $hotel['text']);
        $acc = WelcomeEmail::compose('marc', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, ['kind' => 'partner', 'name' => 'Hôtel Lutetia', 'role' => 'partner_accounting']);
        self::assertStringContainsString('vos relevés et vos factures', $acc['paras'][1]);
        $en = WelcomeEmail::compose('john', 'en', WelcomeEmail::INVITED, '', '', '', '', self::URL, $acct);
        self::assertSame('It is a pleasure to welcome you, with Agence Amazonie, among the partners of French Class Prestige.', $en['paras'][0]);
        self::assertStringContainsString('“My offers”', $en['paras'][1]);
    }

    public function testCompanyMemberIsWelcomedOnBehalfOfTheCompany(): void
    {
        $c = WelcomeEmail::compose('paul', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, ['kind' => 'company', 'name' => 'Maison Vendôme', 'role' => 'traveller']);
        self::assertSame('C’est un plaisir de vous accueillir parmi les clients de la Maison, pour les déplacements de Maison Vendôme.', $c['paras'][0]);
        self::assertSame('Bienvenue chez French Class Prestige, Paul', $c['subject']);
    }

    public function testCompanyMembersReadALetterWrittenForTheirRole(): void
    {
        $acc = static fn (string $r): array => ['kind' => 'company', 'name' => 'Maison Vendôme', 'role' => $r];
        $admin = WelcomeEmail::compose('claire', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, $acc('admin'));
        self::assertStringStartsWith('Vous administrez le compte Maison Vendôme.', $admin['paras'][1]);
        self::assertStringContainsString('ouvrir l’accès d’un collègue', $admin['paras'][2]);
        $assistant = WelcomeEmail::compose('claire', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, $acc('assistant'));
        self::assertStringContainsString('vous réservez en leur nom', $assistant['paras'][1]);
        $accounting = WelcomeEmail::compose('claire', 'fr', WelcomeEmail::INVITED, '', '', '', '', self::URL, $acc('accounting'));
        self::assertStringContainsString('relevé des trajets réalisés', $accounting['paras'][1]);
        self::assertStringNotContainsString('température à bord', $accounting['text']);
        $traveller = WelcomeEmail::compose('john', 'en', WelcomeEmail::INVITED, '', '', '', '', self::URL, $acc('traveller'));
        self::assertStringContainsString('attached to the Maison Vendôme account', $traveller['paras'][1]);
        self::assertNull(WelcomeEmail::roleParas('unknown', 'X', false));
    }
}
