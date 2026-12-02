<?php
declare(strict_types=1);

namespace FCP\Horizon\PublicSite;

/**
 * Version anglaise du site, sans extension multilingue.
 *
 * Les pages anglaises sont des pages WordPress enfants de la page « en » (/en/…).
 * Cette classe :
 *   - déclare la langue de la page (<html lang>, og:locale de Yoast) ;
 *   - relie chaque page française à sa version anglaise (balises hreflang),
 *     pour Google et les moteurs de réponse IA.
 * La correspondance FR ↔ EN se fait par chemin d'URL (filtre « fcp_horizon_hreflang_pairs »).
 */
final class Languages
{
    /** @var array<string,string> chemin FR => chemin EN */
    private const PAIRS = [
        '/'                               => '/en/',
        '/chauffeur-aeroport-cdg/'        => '/en/paris-cdg-airport-chauffeur/',
        '/chauffeur-aeroport-orly/'       => '/en/paris-orly-airport-chauffeur/',
        '/chauffeur-aeroport-le-bourget/' => '/en/paris-le-bourget-airport-chauffeur/',
        '/chauffeur-aeroport-beauvais/'   => '/en/paris-beauvais-airport-chauffeur/',
        '/experiences/'                   => '/en/private-experiences/',
    ];

    public function register(): void
    {
        add_filter('language_attributes', [$this, 'htmlLang'], 20);
        add_filter('wpseo_locale', [$this, 'ogLocale'], 20);
        add_action('wp_head', [$this, 'printAlternates'], 2);
    }

    private function currentPath(): string
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = '/' . trim($path, '/') . '/';
        return $path === '//' ? '/' : $path;
    }

    private function isEnglish(): bool
    {
        $p = $this->currentPath();
        return $p === '/en/' || str_starts_with($p, '/en/');
    }

    /** @return array<string,string> */
    private function pairs(): array
    {
        $pairs = apply_filters('fcp_horizon_hreflang_pairs', self::PAIRS);
        return is_array($pairs) ? $pairs : self::PAIRS;
    }

    public function htmlLang(string $output): string
    {
        if (!$this->isEnglish()) {
            return $output;
        }
        $out = preg_replace('/lang="[^"]*"/', 'lang="en-GB"', $output);
        return is_string($out) ? $out : $output;
    }

    public function ogLocale(string $locale): string
    {
        return $this->isEnglish() ? 'en_GB' : $locale;
    }

    public function printAlternates(): void
    {
        if (is_admin() || !is_singular()) {
            return;
        }
        $p = $this->currentPath();
        $pairs = $this->pairs();
        $fr = null;
        $en = null;
        if (isset($pairs[$p])) {
            $fr = $p;
            $en = $pairs[$p];
        } else {
            $found = array_search($p, $pairs, true);
            if ($found !== false) {
                $fr = (string) $found;
                $en = $p;
            }
        }
        if ($fr === null || $en === null) {
            return;
        }
        // N'annonce la version anglaise que si la page existe et est publiée.
        $enPage = get_page_by_path(trim($en, '/'));
        if (!$enPage instanceof \WP_Post || $enPage->post_status !== 'publish') {
            return;
        }
        $home = untrailingslashit(home_url());
        printf("<link rel=\"alternate\" hreflang=\"fr\" href=\"%s\" />\n", esc_url($home . $fr));
        printf("<link rel=\"alternate\" hreflang=\"en\" href=\"%s\" />\n", esc_url($home . $en));
        printf("<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n", esc_url($home . $fr));
    }
}
