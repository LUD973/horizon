<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\ClientProfile;
use FCP\Horizon\Domain\FounderLetter;
use PHPUnit\Framework\TestCase;

final class FounderLetterTest extends TestCase
{
    public function testGreetingUsesCivilityAndFullName(): void
    {
        self::assertSame('Chère Madame Carine Sinaï,', FounderLetter::compose('Carine', 'Sinaï', 'mme', false, [])['hello']);
        self::assertSame('Cher Monsieur Romaric Rupert,', FounderLetter::compose('ROMARIC', 'RUPERT', 'm', false, [])['hello']);
        // Civilité inconnue : jamais de genre deviné.
        self::assertSame('Carine Sinaï,', FounderLetter::compose('carine', 'sinaï', '', false, [])['hello']);
        self::assertSame('Dear Mrs Carine Sinaï,', FounderLetter::compose('Carine', 'Sinaï', 'mme', true, [])['hello']);
        self::assertSame('Dear Carine Sinaï,', FounderLetter::compose('Carine', 'Sinaï', 'x', true, [])['hello']);
    }

    public function testOfferSentenceOnlyWhenTheClientHasOne(): void
    {
        $with = FounderLetter::compose('Carine', 'Sinaï', 'mme', false, ['Votre première course aéroport surclassée']);
        self::assertStringContainsString('offre de bienvenue exclusive', $with['paras'][1]);
        $without = FounderLetter::compose('Carine', 'Sinaï', 'mme', false, []);
        self::assertStringNotContainsString('offre', implode(' ', $without['paras']));
        self::assertStringContainsString('Je vous remercie de la confiance', $without['paras'][0]);
        self::assertSame('Ludovic Simonnet', $without['sign']);
    }

    public function testCivilityIsKeptOnTheClientProfile(): void
    {
        $p = ClientProfile::apply(ClientProfile::empty(), ['civ' => 'mme'], 'Console', '2026-12-12');
        self::assertSame('mme', $p['civ']);
        self::assertSame('Civilité : Madame', $p['history'][0]['txt']);
        self::assertSame('', ClientProfile::normalize(['civ' => 'dr'])['civ']);
    }

    public function testDemoAccountFlagIsTracked(): void
    {
        $p = ClientProfile::apply(ClientProfile::empty(), ['demo' => true], 'Ludovic', '2026-12-12');
        self::assertTrue($p['demo']);
        self::assertStringContainsString('Compte de démonstration activé', $p['history'][0]['txt']);
        self::assertFalse(ClientProfile::normalize([])['demo']);
    }

    public function testPartnerReceivesThePartnerLetterWithoutClientOffer(): void
    {
        $l = FounderLetter::compose('ludovic', 'simonnet', '', false, ['Offre client'], ['name' => 'Agence Amazonie', 'trade' => 'agency']);
        self::assertSame('Ludovic Simonnet,', $l['hello']);
        self::assertSame('Je vous remercie de rejoindre les partenaires de French Class Prestige, avec Agence Amazonie. C’est un honneur de compter parmi ceux à qui vous confiez vos clients.', $l['paras'][0]);
        self::assertStringContainsString('Sélection de la Maison', $l['paras'][1]);
        self::assertSame('Bienvenue parmi les partenaires de la Maison.', $l['welcome']);
        self::assertSame([], $l['offers']);
        self::assertSame('Entrer dans mon espace partenaire', $l['button']);
        $hotel = FounderLetter::compose('Marc', 'Durand', 'm', true, [], ['name' => 'Hôtel Lutetia', 'trade' => 'hotel']);
        self::assertSame('Dear Mr Marc Durand,', $hotel['hello']);
        self::assertStringNotContainsString('Selection', implode(' ', $hotel['paras']));
    }
}
