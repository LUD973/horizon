<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * PDF d'une page A4, sans bibliothèque : textes (polices standard Helvetica et Times, accents français) et filets.
 * Suffisant pour un reçu ou un bon : rien à installer sur l'hébergement.
 */
final class SimplePdf
{
    private string $ops = '';

    /** Polices : R Helvetica, B Helvetica gras, T Times. @param float[] $rgb */
    public function text(float $x, float $y, string $s, float $size, string $font = 'R', array $rgb = [0, 0, 0], float $spacing = 0): void
    {
        $f = ['R' => 'F1', 'B' => 'F2', 'T' => 'F3'][$font] ?? 'F1';
        $this->ops .= sprintf("BT %s rg /%s %.2F Tf %.2F Tc %.2F %.2F Td (%s) Tj ET\n", $this->rgb($rgb), $f, $size, $spacing, $x, $y, $this->enc($s));
    }

    /** @param float[] $rgb */
    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [0, 0, 0], float $w = 1): void
    {
        $this->ops .= sprintf("%s RG %.2F w %.2F %.2F m %.2F %.2F l S\n", $this->rgb($rgb), $w, $x1, $y1, $x2, $y2);
    }

    public function output(): string
    {
        $font = static fn (string $name): string => "<< /Type /Font /Subtype /Type1 /BaseFont /$name /Encoding /WinAnsiEncoding >>";
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> >> >>',
            "<< /Length " . strlen($this->ops) . " >>\nstream\n" . $this->ops . "endstream",
            $font('Helvetica'),
            $font('Helvetica-Bold'),
            $font('Times-Roman'),
        ];
        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $off = [];
        foreach ($objs as $i => $o) {
            $off[] = strlen($out);
            $out .= ($i + 1) . " 0 obj\n" . $o . "\nendobj\n";
        }
        $x = strlen($out);
        $out .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($off as $o) {
            $out .= sprintf("%010d 00000 n \n", $o);
        }
        return $out . "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n$x\n%%EOF\n";
    }

    /** @param float[] $c */
    private function rgb(array $c): string
    {
        return sprintf('%.3F %.3F %.3F', $c[0], $c[1], $c[2]);
    }

    private function enc(string $s): string
    {
        $s = strtr($s, ["\u{202F}" => ' ', "\u{00A0}" => ' ', '’' => "'", '—' => '-', '–' => '-', '→' => '->', '↔' => '<->']);
        $w = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        if ($w === false) {
            $w = (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }
        return strtr($w, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
}
