<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Charte d'engagement du chauffeur French Class Prestige.
 *
 * Le texte officiel de la version 1 (2026.1) est dans includes/Domain/Charter/{fr,en,pt,es}.php ; il est publié une fois
 * dans Supabase (driver_charter_versions) puis n'est plus jamais modifié : toute évolution crée une nouvelle version,
 * depuis la Console. Ce que le chauffeur signe est toujours lu en base (version publiée), avec son empreinte SHA-256.
 *
 * Aucune mention de certification : le programme de certification interne est préparé (feature flag
 * driver_certification_enabled, désactivé) mais n'apparaît nulle part.
 */
final class DriverCharter
{
    public const FIRST_VERSION = '2026.1';
    public const LANGS = ['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español'];

    /** @return array<string,array<string,mixed>> contenu officiel de la version 1, dans les quatre langues */
    public static function firstContent(): array
    {
        $out = [];
        foreach (array_keys(self::LANGS) as $l) {
            $out[$l] = require __DIR__ . '/Charter/' . $l . '.php';
        }
        return $out;
    }

    public static function lang(string $l): string
    {
        $l = strtolower(substr($l, 0, 2));
        return isset(self::LANGS[$l]) ? $l : 'fr';
    }

    /**
     * Texte d'une langue, avec repli sur le français pour toute clé manquante.
     *
     * @param array<string,mixed> $content
     * @return array<string,mixed>
     */
    public static function inLang(array $content, string $lang): array
    {
        $fr = is_array($content['fr'] ?? null) ? $content['fr'] : [];
        $l = is_array($content[self::lang($lang)] ?? null) ? $content[self::lang($lang)] : [];
        // Listes (valeurs, articles, cases) remplacées en bloc : jamais de mélange de deux langues.
        $out = array_replace($fr, $l);
        foreach (['welcome', 'ui'] as $k) {
            $out[$k] = array_replace(is_array($fr[$k] ?? null) ? $fr[$k] : [], is_array($l[$k] ?? null) ? $l[$k] : []);
        }
        return $out;
    }

    /** Texte brut, ligne par ligne, tel que présenté (sert à l'empreinte et au PDF). @return array<int,array{0:string,1:string}> [style, texte] */
    public static function lines(array $t): array
    {
        $o = [['h1', (string) ($t['title'] ?? '')], ['p', (string) ($t['house'] ?? '')]];
        $o[] = ['h2', (string) ($t['values_title'] ?? '')];
        foreach ($t['values'] ?? [] as $v) {
            $o[] = ['li', $v[1] . ' : ' . $v[2]];
        }
        $o[] = ['h2', (string) ($t['preamble_title'] ?? '')];
        foreach ($t['preamble'] ?? [] as $p) {
            $o[] = ['p', (string) $p];
        }
        foreach ($t['articles'] ?? [] as $a) {
            $o[] = ['h2', (string) $a[0]];
            if ((string) $a[1] !== '') {
                $o[] = ['p', (string) $a[1]];
            }
            foreach ($a[2] as $i) {
                $o[] = ['li', (string) $i];
            }
            foreach ($a[3] as $p) {
                $o[] = ['p', (string) $p];
            }
        }
        $o[] = ['h2', (string) ($t['engagement_title'] ?? '')];
        foreach ($t['engagement'] ?? [] as $p) {
            $o[] = ['p', (string) $p];
        }
        if (!empty($t['independence'])) {
            $o[] = ['small', (string) $t['independence']];
        }
        return $o;
    }

    /** Empreinte du texte exactement présenté au chauffeur (langue et version comprises). */
    public static function hash(array $t, string $version, string $lang): string
    {
        $txt = $version . '|' . $lang . "\n" . implode("\n", array_map(static fn (array $l): string => $l[1], self::lines($t))) . "\n" . implode("\n", (array) ($t['checks'] ?? []));
        return hash('sha256', $txt);
    }

    /**
     * Contenu soumis depuis la Console (nouvelle version) : même structure que la version 1, textes nettoyés.
     *
     * @param mixed $raw
     * @return array<string,array<string,mixed>>
     */
    public static function cleanContent(mixed $raw): array
    {
        $base = self::firstContent();
        $raw = is_array($raw) ? $raw : [];
        $s = static fn ($v, int $n = 2000): string => trim(mb_substr(strip_tags(is_scalar($v) ? (string) $v : ''), 0, $n));
        $list = static fn ($v): array => array_values(array_filter(array_map(static fn ($x) => $s($x), is_array($v) ? $v : []), static fn ($x) => $x !== ''));
        $out = [];
        foreach (array_keys(self::LANGS) as $l) {
            $src = is_array($raw[$l] ?? null) ? $raw[$l] : [];
            $t = $base[$l];
            foreach (['title', 'house', 'values_title', 'preamble_title', 'engagement_title', 'independence'] as $k) {
                if (isset($src[$k]) && $s($src[$k]) !== '') {
                    $t[$k] = $s($src[$k]);
                }
            }
            foreach (['preamble', 'engagement', 'checks'] as $k) {
                if (isset($src[$k]) && $list($src[$k]) !== []) {
                    $t[$k] = $list($src[$k]);
                }
            }
            if (count($t['checks']) !== 4) {
                $t['checks'] = $base[$l]['checks'];
            }
            if (isset($src['articles']) && is_array($src['articles']) && $src['articles'] !== []) {
                $t['articles'] = [];
                foreach (array_slice($src['articles'], 0, 20) as $a) {
                    if (!is_array($a) || $s($a[0] ?? '', 200) === '') {
                        continue;
                    }
                    $t['articles'][] = [$s($a[0], 200), $s($a[1] ?? '', 300), $list($a[2] ?? []), $list($a[3] ?? [])];
                }
            }
            $out[$l] = $t;
        }
        return $out;
    }

    /**
     * Texte libre d'une langue (éditeur de la Console) : « ## Titre d'article », « > introduction », « - point », paragraphe.
     * @return array<int,array{0:string,1:string,2:array<int,string>,3:array<int,string>}>
     */
    public static function parseArticles(string $txt): array
    {
        $out = [];
        $cur = null;
        foreach (preg_split('/\R/u', $txt) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (str_starts_with($line, '## ')) {
                if ($cur !== null) {
                    $out[] = $cur;
                }
                $cur = [trim(substr($line, 3)), '', [], []];
            } elseif ($cur === null) {
                continue;
            } elseif (str_starts_with($line, '> ')) {
                $cur[1] = trim(substr($line, 2));
            } elseif (str_starts_with($line, '- ')) {
                $cur[2][] = trim(substr($line, 2));
            } else {
                $cur[3][] = $line;
            }
        }
        if ($cur !== null) {
            $out[] = $cur;
        }
        return $out;
    }

    /** Inverse de parseArticles : pour pré-remplir l'éditeur. */
    public static function articlesText(array $articles): string
    {
        $o = [];
        foreach ($articles as $a) {
            $o[] = '## ' . $a[0];
            if ((string) $a[1] !== '') {
                $o[] = '> ' . $a[1];
            }
            foreach ($a[2] as $i) {
                $o[] = '- ' . $i;
            }
            foreach ($a[3] as $p) {
                $o[] = $p;
            }
            $o[] = '';
        }
        return trim(implode("\n", $o));
    }

    /** Repère de signature gardé sur la fiche chauffeur (la preuve complète est en base) : ['v' => version, 'at' => date]. */
    public static function mark(mixed $raw): array
    {
        if (!is_array($raw) || !preg_match('/^\d{4}[.-]\d{1,3}$/', (string) ($raw['v'] ?? '')) || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string) ($raw['at'] ?? ''))) {
            return [];
        }
        return ['v' => (string) $raw['v'], 'at' => substr((string) $raw['at'], 0, 25)];
    }

    /** Version en vigueur, retenue localement à chaque lecture de la base (option fcp_charter_current). */
    public static function current(): string
    {
        return (string) get_option('fcp_charter_current', self::FIRST_VERSION);
    }

    /** La fiche porte-t-elle la signature de la version en vigueur ? */
    public static function upToDate(array $c): bool
    {
        return ($c['charter']['v'] ?? '') !== '' && $c['charter']['v'] === self::current();
    }
}
