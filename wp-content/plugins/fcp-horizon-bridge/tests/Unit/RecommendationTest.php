<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Application\WelcomeEmail;
use PHPUnit\Framework\TestCase;

final class RecommendationTest extends TestCase
{
    private const A = '6f1c2a54-1b9e-4c43-9d55-0d2f6c2b8a11';
    private const B = '7a2d3b65-2caf-4d54-8e66-1e3f7d3c9b22';
    private const ORG = '8b3e4c76-3db0-4e65-9f77-2f4a8e4dac33';

    public function testPersonalAndCompanyLinksAreDistinct(): void
    {
        $perso = Recommendation::codeFor(self::A);
        $pro = Recommendation::codeFor(self::A, self::ORG);
        self::assertMatchesRegularExpression('/^[a-z2-9]{8}$/', $perso);
        self::assertNotSame($perso, $pro);
        self::assertSame($perso, Recommendation::codeFor(self::A));
        self::assertSame(['c' => self::A, 'o' => self::ORG, 'd' => ''], Recommendation::resolveFull(strtoupper($pro)));
        self::assertSame(self::A, Recommendation::resolve($perso));
        self::assertNull(Recommendation::resolve('nope'));
    }

    public function testGuestRecordsTheNominativeReferrer(): void
    {
        $code = Recommendation::codeFor(self::A, self::ORG);
        $who = ['person' => 'Claire Durand', 'company' => 'Maison Vendôme', 'contact' => self::A, 'org' => self::ORG];
        Recommendation::record(self::B, $code, $who);
        Recommendation::record(self::B, $code, $who);
        self::assertSame('Claire Durand, de Maison Vendôme', get_option(WelcomeEmail::referrerKey(self::B)));
        self::assertCount(1, Recommendation::guests($code));
        Recommendation::record(self::A, $code, $who);   // on ne se recommande pas soi-même
        self::assertCount(1, Recommendation::guests($code));
    }

    public function testNamesAndWelcomeSentence(): void
    {
        self::assertSame('Ludovic S.', Recommendation::shortName(['first_name' => 'ludovic', 'last_name' => 'SIMONNET']));
        self::assertSame('Ludovic Simonnet', Recommendation::fullName(['first_name' => 'ludovic', 'last_name' => 'simonnet']));
        self::assertSame('Claire Durand of Maison Vendôme', Recommendation::display('Claire Durand', 'Maison Vendôme', true));
        $c = WelcomeEmail::compose('paul', 'fr', WelcomeEmail::SPONTANEOUS, 'Claire Durand, de Maison Vendôme', '', '', '', 'https://x/');
        self::assertStringStartsWith('Claire Durand, de Maison Vendôme, nous a fait l’honneur', $c['paras'][0]);
    }
}
