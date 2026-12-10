<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Support\PersonName;
use PHPUnit\Framework\TestCase;

final class PersonNameTest extends TestCase
{
    public function testCapitalisesLowerOrUpperCase(): void
    {
        self::assertSame('Ludovic', PersonName::first('ludovic'));
        self::assertSame('Ludovic', PersonName::first('LUDOVIC'));
        self::assertSame('Jean-Pierre', PersonName::first('jean-pierre'));
        self::assertSame('Anne Sophie', PersonName::first('  anne   sophie '));
        self::assertSame('Élodie', PersonName::first('élodie'));
    }

    public function testKeepsMixedCase(): void
    {
        self::assertSame('McAllister', PersonName::first('McAllister'));
        self::assertSame('', PersonName::first('  '));
    }
}
