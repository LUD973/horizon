<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\DriverQuality;
use FCP\Horizon\Domain\DriverCharter;
use FCP\Horizon\Support\PdfDoc;
use PHPUnit\Framework\TestCase;

final class DriverQualityTest extends TestCase
{
    public function testDefaultWeightsTotal100(): void
    {
        self::assertSame(100, array_sum(DriverQuality::DEFAULT_WEIGHTS));
        self::assertSame(DriverQuality::DEFAULT_WEIGHTS, DriverQuality::weights([]));
        self::assertSame(30, DriverQuality::weights(['ponctualite' => 30])['ponctualite']);
        self::assertSame(0, DriverQuality::weights(['ponctualite' => -5])['ponctualite']);
    }

    public function testTotalIsWeightedOutOf100(): void
    {
        $w = DriverQuality::DEFAULT_WEIGHTS;
        self::assertSame(100.0, DriverQuality::total(array_fill_keys(array_keys($w), 5), $w));
        self::assertSame(60.0, DriverQuality::total(array_fill_keys(array_keys($w), 3), $w));
        $r = array_fill_keys(array_keys($w), 5);
        $r['securite'] = 1; // 20 points * 1/5 = 4
        self::assertSame(84.0, DriverQuality::total($r, $w));
    }

    public function testNewDriverIsUnderEvaluationNeverHundred(): void
    {
        $s = DriverQuality::score([], 3, '2026-12-10');
        self::assertSame('evaluating', $s['state']);
        self::assertNull($s['total']);
        $two = [['total' => 90, 'created_at' => '2026-12-01'], ['total' => 80, 'created_at' => '2026-11-01']];
        self::assertSame('evaluating', DriverQuality::score($two, 3, '2026-12-10')['state']);
        $three = array_merge($two, [['total' => 70, 'created_at' => '2026-10-01']]);
        $s = DriverQuality::score($three, 3, '2026-12-10');
        self::assertSame('scored', $s['state']);
        self::assertSame(80.0, $s['total']);
        // Évaluations de plus d'un an : ignorées.
        $old = array_merge($two, [['total' => 10, 'created_at' => '2025-01-01']]);
        self::assertSame('evaluating', DriverQuality::score($old, 3, '2026-12-10')['state']);
    }

    public function testComplianceDecisionNeverExcludesAutomatically(): void
    {
        self::assertTrue(DriverQuality::decision(false, '', false, false)['ok'], 'non signé, sans blocage : missions maintenues');
        self::assertTrue(DriverQuality::decision(false, '', true, true)['ok']);
        $b = DriverQuality::decision(false, '', false, true);
        self::assertFalse($b['ok']);
        self::assertStringContainsString('Charte', $b['reason']);
        $s = DriverQuality::decision(true, 'Incident en examen', true, false);
        self::assertFalse($s['ok']);
        self::assertStringContainsString('Incident en examen', $s['reason']);
        self::assertStringNotContainsString('certif', strtolower(json_encode([DriverQuality::SEVERITY, DriverQuality::INCIDENT_STATUS, DriverQuality::CRITERIA], JSON_UNESCAPED_UNICODE)));
    }

    public function testTrainingsAreCleaned(): void
    {
        $t = DriverQuality::trainings([['code' => 'Accueil VIP!', 'title' => '<b>Accueil</b>', 'url' => 'javascript:x'], ['code' => '', 'title' => 'x'], 'junk']);
        self::assertSame([['code' => 'accueilvip', 'title' => 'Accueil', 'url' => '']], $t);
    }

    public function testSignedCharterPdfIsAValidDocument(): void
    {
        $t = DriverCharter::inLang(DriverCharter::firstContent(), 'fr');
        $doc = new PdfDoc('French Class Prestige · test');
        foreach (DriverCharter::lines($t) as [$style, $txt]) {
            $doc->text($txt, $style === 'h1' ? 20 : 10.5, $style !== 'p' && $style !== 'li');
        }
        $img = imagecreatetruecolor(300, 100);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        imageline($img, 10, 80, 290, 20, imagecolorallocate($img, 10, 30, 60));
        ob_start();
        imagejpeg($img, null, 85);
        $doc->jpeg((string) ob_get_clean(), 200);
        $pdf = $doc->output();
        self::assertStringStartsWith('%PDF-1.4', $pdf);
        self::assertSame('%%EOF', substr($pdf, -5));
        self::assertStringContainsString('/DCTDecode', $pdf);
        self::assertMatchesRegularExpression('/\/Count [2-9]/', $pdf, 'la charte tient sur plusieurs pages');
        self::assertStringContainsString(PdfDoc::enc('Qualité'), $pdf);
        @mkdir('/home/claude/out', 0777, true);
        file_put_contents('/home/claude/out/charte-test.pdf', $pdf);
    }
}
