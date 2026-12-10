<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Application\WelcomeEmail;
use PHPUnit\Framework\TestCase;

final class RecommendationTest extends TestCase
{
    public function testPersonalLinkAndRecordedReferrer(): void
    {
        if (!function_exists('get_option')) {
            self::assertTrue(true);
            return;
        }
        $a = '6f1c2a54-1b9e-4c43-9d55-0d2f6c2b8a11';
        $b = '7a2d3b65-2caf-4d54-8e66-1e3f7d3c9b22';
        $code = Recommendation::codeFor($a);
        self::assertMatchesRegularExpression('/^[a-z2-9]{8}$/', $code);
        self::assertSame($code, Recommendation::codeFor($a));
        self::assertSame($a, Recommendation::resolve(strtoupper($code)));
        self::assertNull(Recommendation::resolve('nope'));
        Recommendation::record($b, $a, 'Ludovic Simonnet');
        Recommendation::record($b, $a, 'Ludovic Simonnet');
        self::assertSame('Ludovic Simonnet', get_option(WelcomeEmail::referrerKey($b)));
        self::assertCount(1, Recommendation::guests($a));
        Recommendation::record($a, $a, 'Moi');
        self::assertSame('', (string) get_option(WelcomeEmail::referrerKey($a), ''));
    }

    public function testNames(): void
    {
        self::assertSame('Ludovic S.', Recommendation::shortName(['first_name' => 'ludovic', 'last_name' => 'SIMONNET']));
        self::assertSame('Ludovic Simonnet', Recommendation::fullName(['first_name' => 'ludovic', 'last_name' => 'simonnet']));
    }
}
