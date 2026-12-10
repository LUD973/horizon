<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Petit générateur PDF autonome (A4, Helvetica, images JPEG) : charte signée téléchargeable, sans bibliothèque externe.
 * Texte en WinAnsi (accents français, portugais et espagnols, guillemets, apostrophes typographiques).
 */
final class PdfDoc
{
    private const W = 595.28;
    private const H = 841.89;
    private const M = 56.0;

    /** @var array<int,string> contenu de chaque page */
    private array $pages = [];
    private string $cur = '';
    private float $y = 0;
    /** @var array<int,array{data:string,w:int,h:int}> */
    private array $images = [];
    private string $footer = '';

    /** Largeurs Helvetica (1/1000 em) pour 32..126 ; 556 par défaut. */
    private const WIDTHS = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    public function __construct(string $footer = '')
    {
        $this->footer = $footer;
        $this->newPage();
    }

    public static function enc(string $s): string
    {
        $s = str_replace(["\u{202F}", "\u{00A0}", '≥', '≤', '→'], [' ', ' ', '>=', '<=', '->'], $s);
        $out = function_exists('mb_convert_encoding') ? (string) @mb_convert_encoding($s, 'Windows-1252', 'UTF-8') : (string) iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        return $out;
    }

    private static function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $s);
    }

    public static function width(string $winansi, float $size, bool $bold = false): float
    {
        $w = 0;
        $n = strlen($winansi);
        for ($i = 0; $i < $n; $i++) {
            $c = ord($winansi[$i]);
            $w += ($c >= 32 && $c <= 126) ? self::WIDTHS[$c - 32] : 556;
        }
        return $w * $size / 1000 * ($bold ? 1.06 : 1);
    }

    private function newPage(): void
    {
        if ($this->cur !== '') {
            $this->pages[] = $this->cur;
        }
        $this->cur = '';
        $this->y = self::H - self::M;
    }

    private function need(float $h): void
    {
        if ($this->y - $h < self::M + 24) {
            $this->newPage();
        }
    }

    /** Paragraphe avec retour à la ligne automatique. */
    public function text(string $utf8, float $size = 10.5, bool $bold = false, float $indent = 0, array $rgb = [0.04, 0.12, 0.23], float $after = 6, string $bullet = ''): void
    {
        $maxW = self::W - 2 * self::M - $indent;
        $words = preg_split('/\s+/u', trim($utf8)) ?: [];
        $lines = [];
        $line = '';
        foreach ($words as $w) {
            $try = $line === '' ? $w : $line . ' ' . $w;
            if ($line !== '' && self::width(self::enc($try), $size, $bold) > $maxW) {
                $lines[] = $line;
                $line = $w;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }
        $lh = $size * 1.38;
        foreach ($lines as $i => $l) {
            $this->need($lh);
            $this->y -= $lh;
            $font = $bold ? 'F2' : 'F1';
            if ($i === 0 && $bullet !== '') {
                $this->cur .= sprintf("BT /F1 %.1F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n", $size, 0.78, 0.63, 0.36, self::M + $indent - 12, $this->y, self::esc(self::enc($bullet)));
            }
            $this->cur .= sprintf("BT /%s %.1F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n", $font, $size, $rgb[0], $rgb[1], $rgb[2], self::M + $indent, $this->y, self::esc(self::enc($l)));
        }
        $this->y -= $after;
    }

    public function rule(array $rgb = [0.78, 0.63, 0.36]): void
    {
        $this->need(10);
        $this->y -= 4;
        $this->cur .= sprintf("%.3F %.3F %.3F RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", $rgb[0], $rgb[1], $rgb[2], self::M, $this->y, self::W - self::M, $this->y);
        $this->y -= 8;
    }

    public function space(float $h): void
    {
        $this->y -= $h;
    }

    /** Image JPEG (signature) à la largeur demandée. */
    public function jpeg(string $bin, float $width): void
    {
        $info = @getimagesizefromstring($bin);
        if (!$info || ($info[2] ?? 0) !== IMAGETYPE_JPEG) {
            return;
        }
        $h = $width * $info[1] / max(1, $info[0]);
        $this->need($h + 6);
        $this->images[] = ['data' => $bin, 'w' => (int) $info[0], 'h' => (int) $info[1]];
        $n = count($this->images);
        $this->y -= $h;
        $this->cur .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im%d Do Q\n", $width, $h, self::M, $this->y, $n);
        $this->y -= 6;
    }

    public function output(): string
    {
        $this->newPage();
        $pages = $this->pages;
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $next = 5;
        $imgRefs = '';
        foreach ($this->images as $i => $im) {
            $objs[$next] = "<< /Type /XObject /Subtype /Image /Width {$im['w']} /Height {$im['h']} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($im['data']) . " >>\nstream\n" . $im['data'] . "\nendstream";
            $imgRefs .= '/Im' . ($i + 1) . ' ' . $next . ' 0 R ';
            $next++;
        }
        $kids = [];
        $total = count($pages);
        foreach ($pages as $i => $content) {
            if ($this->footer !== '') {
                $content .= sprintf("BT /F1 7.5 Tf 0.45 0.45 0.45 rg %.2F %.2F Td (%s) Tj ET\n", self::M, 28.0, self::esc(self::enc($this->footer . '  ·  ' . ($i + 1) . '/' . $total)));
            }
            $cid = $next++;
            $pid = $next++;
            $objs[$cid] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
            $objs[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . '] /Contents ' . $cid . ' 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R >>' . ($imgRefs !== '' ? ' /XObject << ' . $imgRefs . '>>' : '') . ' >> >>';
            $kids[] = $pid . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objs);
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $n => $o) {
            $offsets[$n] = strlen($out);
            $out .= $n . " 0 obj\n" . $o . "\nendobj\n";
        }
        $xref = strlen($out);
        $max = max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $out .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
        }
        $out .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $out;
    }
}
