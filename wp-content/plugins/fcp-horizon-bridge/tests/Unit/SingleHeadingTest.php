<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\PublicSite\SingleHeading;
use PHPUnit\Framework\TestCase;

final class SingleHeadingTest extends TestCase
{
    public function testRemovesThemeHeadingWhenContentHasItsOwn(): void
    {
        foreach (['main_title', 'entry-title main_title'] as $class) {
            $html = '<article><h1 class="' . $class . '">Corporate</h1><h1 id="h1" class="serif">La mobilité</h1></article>';
            self::assertSame('<article><h1 id="h1" class="serif">La mobilité</h1></article>', SingleHeading::strip($html));
        }
    }

    public function testKeepsThemeHeadingWhenItIsTheOnlyOne(): void
    {
        $html = '<article><h1 class="main_title">Private chauffeur</h1><p>Texte</p></article>';
        self::assertSame($html, SingleHeading::strip($html));
    }

    public function testLeavesOtherPagesUntouched(): void
    {
        $html = '<h1>Un seul interlocuteur.</h1><header>Menu</header>';
        self::assertSame($html, SingleHeading::strip($html));
    }
}
