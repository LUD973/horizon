<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Support\SimplePdf;
use PHPUnit\Framework\TestCase;

final class SimplePdfTest extends TestCase
{
    public function testSinglePageByDefault(): void
    {
        $p = new SimplePdf();
        $p->text(60, 780, 'Reçu de course', 20, 'T');
        $out = $p->output();
        self::assertStringContainsString('/Count 1', $out);
        self::assertStringContainsString('%%EOF', $out);
    }

    public function testNewPageAddsAPageWithItsOwnContent(): void
    {
        $p = new SimplePdf();
        $p->text(60, 780, 'Page une', 12);
        $p->newPage();
        $p->text(60, 780, 'Page deux', 12);
        $out = $p->output();
        self::assertStringContainsString('/Count 2', $out);
        self::assertStringContainsString('/Kids [7 0 R 9 0 R]', $out);
        self::assertStringContainsString('(Page une)', $out);
        self::assertStringContainsString('(Page deux)', $out);
    }
}
