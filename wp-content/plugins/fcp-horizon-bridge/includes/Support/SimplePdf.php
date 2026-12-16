<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * PDF A4, sans bibliothèque : textes (polices standard Helvetica et Times, accents français) et filets.
 * Suffisant pour un reçu, un bon ou une proposition de quelques pages : rien à installer sur l'hébergement.
 * Une page par défaut ; newPage() en ajoute une (même format).
 */
final class SimplePdf
{
    private string $ops = '';
    /** @var string[] contenu des pages terminées */
    private array $done = [];
    private string $jpeg = '';
    private int $jw = 0;
    private int $jh = 0;

    /** Format de page en points (A4 portrait par défaut ; A4 paysage : 841.89 × 595.28). */
    public function __construct(private float $w = 595.28, private float $h = 841.89)
    {
    }

    /** Termine la page en cours et en commence une nouvelle. */
    public function newPage(): void
    {
        $this->done[] = $this->ops;
        $this->ops = '';
    }

    /** Aplat de couleur. @param float[] $rgb */
    public function rect(float $x, float $y, float $w, float $h, array $rgb): void
    {
        $this->ops .= sprintf("%s rg %.2F %.2F %.2F %.2F re f\n", $this->rgb($rgb), $x, $y, $w, $h);
    }

    /** Une image JPEG (une seule par document, suffisant pour un logo). */
    public function jpeg(string $path, float $x, float $y, float $w, float $h): void
    {
        $info = @getimagesize($path);
        $data = @file_get_contents($path);
        if ($info === false || $data === false || ($info[2] ?? 0) !== IMAGETYPE_JPEG) {
            return;
        }
        $this->jpeg = $data;
        $this->jw = (int) $info[0];
        $this->jh = (int) $info[1];
        $this->ops .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q\n", $w, $h, $x, $y);
    }

    /** Largeur approximative d'un texte (polices standard), pour centrer. */
    public static function width(string $s, float $size, string $font = 'T'): float
    {
        $w = 0.0;
        foreach (preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $ch) {
            $w += $ch === ' ' ? 0.25 : (preg_match('/\p{Lu}/u', $ch) ? ($font === 'T' ? 0.68 : ($font === 'TB' ? 0.74 : 0.7)) : (preg_match('/\p{Ll}/u', $ch) ? ($font === 'TB' ? 0.5 : ($font === 'T' ? 0.46 : 0.52)) : 0.5));
        }
        return $w * $size;
    }

    /** Texte centré horizontalement sur la page. @param float[] $rgb */
    public function center(float $y, string $s, float $size, string $font = 'T', array $rgb = [0, 0, 0], float $spacing = 0): void
    {
        $len = mb_strlen($s);
        $x = ($this->w - self::width($s, $size, $font) - $spacing * max(0, $len - 1)) / 2;
        $this->text(max(10, $x), $y, $s, $size, $font, $rgb, $spacing);
    }

    /** Polices : R Helvetica, B Helvetica gras, T Times. @param float[] $rgb */
    public function text(float $x, float $y, string $s, float $size, string $font = 'R', array $rgb = [0, 0, 0], float $spacing = 0): void
    {
        $f = ['R' => 'F1', 'B' => 'F2', 'T' => 'F3', 'TB' => 'F4'][$font] ?? 'F1';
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
        $pages = array_merge($this->done, [$this->ops]);
        $n = count($pages);
        // 1 catalogue, 2 arbre des pages, 3-6 polices, 7 image éventuelle, puis page et contenu pour chaque page.
        $first = $this->jpeg !== '' ? 8 : 7;
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = ($first + 2 * $i) . ' 0 R';
        }
        $objs = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>',
            $font('Helvetica'),
            $font('Helvetica-Bold'),
            $font('Times-Roman'),
            $font('Times-Bold'),
        ];
        if ($this->jpeg !== '') {
            $objs[] = "<< /Type /XObject /Subtype /Image /Width {$this->jw} /Height {$this->jh} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length " . strlen($this->jpeg) . " >>\nstream\n" . $this->jpeg . "\nendstream";
        }
        foreach ($pages as $i => $ops) {
            $objs[] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Contents %d 0 R /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >>%s >> >>', $this->w, $this->h, $first + 2 * $i + 1, $this->jpeg !== '' ? ' /XObject << /Im1 7 0 R >>' : '');
            $objs[] = "<< /Length " . strlen($ops) . " >>\nstream\n" . $ops . "endstream";
        }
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
        $s = strtr($s, ["\u{202F}" => ' ', "\u{00A0}" => ' ', '’' => "'", '—' => '-', '–' => '-', '→' => '->', '↔' => '<->', '₂' => '2']);
        $w = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $s);
        if ($w === false) {
            $w = (string) mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }
        return strtr($w, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }
}
