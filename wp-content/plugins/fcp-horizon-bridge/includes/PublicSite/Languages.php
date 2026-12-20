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
        '/chauffeur-mise-a-disposition-paris/' => '/en/paris-chauffeur-by-the-hour/',
        '/experiences/'                   => '/en/private-experiences/',
        // Salons professionnels
        '/corporate/evenements/'                => '/en/corporate/events/',
        '/corporate/salons/'                    => '/en/paris-trade-shows/',
        '/corporate/salons/vivatech/'           => '/en/paris-trade-shows/vivatech/',
        '/corporate/salons/paris-air-show/'     => '/en/paris-trade-shows/paris-air-show/',
        '/corporate/salons/maison-objet/'       => '/en/paris-trade-shows/maison-objet/',
        '/corporate/salons/paris-fashion-week/' => '/en/paris-trade-shows/paris-fashion-week/',
        '/corporate/salons/art-basel-paris/'    => '/en/paris-trade-shows/art-basel-paris/',
        '/corporate/salons/milipol/'            => '/en/paris-trade-shows/milipol/',
        '/corporate/salons/premiere-vision/'    => '/en/paris-trade-shows/premiere-vision/',
        '/corporate/salons/retromobile/'        => '/en/paris-trade-shows/retromobile/',
        '/corporate/salons/salon-agriculture/'   => '/en/paris-trade-shows/salon-agriculture/',
        '/corporate/salons/jec-world/'           => '/en/paris-trade-shows/jec-world/',
        '/corporate/salons/eurosatory/'          => '/en/paris-trade-shows/eurosatory/',
        '/corporate/salons/euronaval/'           => '/en/paris-trade-shows/euronaval/',
        // Excursions depuis Paris
        '/excursions-depuis-paris/versailles/'                       => '/en/versailles-tour-from-paris/',
        '/excursions-depuis-paris/giverny/'                          => '/en/giverny-tour-from-paris/',
        '/excursions-depuis-paris/champagne/'                        => '/en/champagne-tour-from-paris/',
        '/excursions-depuis-paris/chateaux-de-la-loire/'             => '/en/loire-valley-tour-from-paris/',
        '/excursions-depuis-paris/normandie-plages-du-debarquement/' => '/en/normandy-d-day-tour-from-paris/',
        '/excursions-depuis-paris/mont-saint-michel/'                => '/en/mont-saint-michel-tour-from-paris/',
        // Pages d’accueil des rubriques
        '/city-tour-paris/'         => '/en/paris-city-tours/',
        '/excursions-depuis-paris/' => '/en/day-trips-from-paris/',
        // City tours
        '/city-tour-paris/paris-highlights/'    => '/en/paris-highlights-tour/',
        '/city-tour-paris/paris-by-night/'      => '/en/paris-by-night-tour/',
        '/city-tour-paris/paris-en-profondeur/' => '/en/paris-in-depth-tour/',
        '/city-tour-paris/journee-a-paris/'     => '/en/paris-full-day-tour/',
        '/city-tour-paris/paris-shopping/'      => '/en/paris-shopping-tour/',
        // Rubriques principales et destinations
        '/corporate/'              => '/en/corporate/',
        '/private/'                => '/en/private/',
        '/partenaires/'            => '/en/partners/',
        '/la-maison/'              => '/en/la-maison/',
        '/conciergerie/'           => '/en/concierge/',
        '/destinations/'           => '/en/destinations/',
        '/destinations/bresil/'    => '/en/destinations/brazil/',
        '/destinations/guyane/'    => '/en/destinations/french-guiana/',
        '/destinations/antilles/'  => '/en/destinations/french-west-indies/',
        '/destinations/europe/'    => '/en/destinations/europe/',
        '/questions-frequentes/'   => '/en/faq/',
        '/contact/'                => '/en/contact/',
        '/mon-espace/'             => '/en/my-space/',
        // Pages légales (la version française prévaut)
        '/mentions-legales/'             => '/en/legal-notice/',
        '/conditions-de-reservation/'    => '/en/booking-terms/',
        '/politique-de-confidentialite/' => '/en/privacy-policy/',
    ];

    public function register(): void
    {
        add_filter('language_attributes', [$this, 'htmlLang'], 20);
        add_filter('wpseo_locale', [$this, 'ogLocale'], 20);
        add_action('wp_head', [$this, 'printAlternates'], 2);
        // Bandeau cookies (Cookie Notice) en anglais sur les pages /en/ : traduit côté serveur, script en filet de sécurité.
        add_filter('cn_cookie_notice_output', [$this, 'cookieNoticeEn'], 20);
        add_action('wp_footer', [$this, 'cookieNoticeEnScript'], 99);
        // Divi impose « maximum-scale=1, user-scalable=0 », qui empêche de zoomer
        // sur mobile (accessibilité, pénalité Lighthouse). On remplace sa balise
        // par une balise viewport standard, seulement si celle de Divi a bien été retirée.
        add_action('wp_head', [$this, 'fixViewport'], 0);
    }

    public function fixViewport(): void
    {
        if (is_admin()) {
            return;
        }
        $removed = false;
        foreach (['et_add_viewport_meta', 'et_divi_add_viewport_meta'] as $fn) {
            $prio = has_action('wp_head', $fn);
            if ($prio !== false) {
                remove_action('wp_head', $fn, (int) $prio);
                $removed = true;
            }
        }
        if ($removed) {
            echo '<meta name="viewport" content="width=device-width, initial-scale=1" />' . "\n";
        }
    }

    private function currentPath(): string
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $path = '/' . trim($path, '/') . '/';
        return $path === '//' ? '/' : $path;
    }

    /** Libellés du bandeau cookies : français => anglais. */
    public const COOKIE_EN = [
        'La Maison utilise des cookies pour mesurer l\'audience et améliorer votre visite. Vous pouvez les accepter ou les refuser, et modifier votre choix à tout moment.'
            => 'The Maison uses cookies to measure audience and improve your visit. You can accept or decline them, and change your choice at any time.',
        'Accepter' => 'Accept',
        'Refuser' => 'Decline',
        'Politique de confidentialité' => 'Privacy policy',
    ];

    /** Traduit le HTML du bandeau (filtre de Cookie Notice). */
    public function cookieNoticeEn($output)
    {
        if (!is_string($output) || !$this->isEnglish()) {
            return $output;
        }
        return self::translateCookieHtml($output);
    }

    public static function translateCookieHtml(string $html): string
    {
        foreach (self::COOKIE_EN as $fr => $en) {
            $html = str_replace(['>' . $fr . '<', '>' . esc_html($fr) . '<', '"' . $fr . '"', '"' . esc_attr($fr) . '"'], ['>' . $en . '<', '>' . $en . '<', '"' . $en . '"', '"' . $en . '"'], $html);
        }
        return str_replace('/politique-de-confidentialite/', '/en/privacy-policy/', $html);
    }

    /** Filet : si le bandeau a été produit sans passer par le filtre (version du module, cache), on le traduit dans le navigateur. */
    public function cookieNoticeEnScript(): void
    {
        if (!$this->isEnglish()) {
            return;
        }
        $map = wp_json_encode(self::COOKIE_EN, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        echo '<script>(function(){var T=' . $map . ';function go(){var n=document.getElementById("cookie-notice");if(!n)return false;'
            . 'var w=document.createTreeWalker(n,NodeFilter.SHOW_TEXT),x;while((x=w.nextNode())){var t=x.nodeValue.trim();if(T[t])x.nodeValue=x.nodeValue.replace(t,T[t]);}'
            . '[].forEach.call(n.querySelectorAll("[aria-label]"),function(e){var t=e.getAttribute("aria-label");if(T[t])e.setAttribute("aria-label",T[t]);});'
            . '[].forEach.call(n.querySelectorAll("a[href*=\"politique-de-confidentialite\"]"),function(e){e.setAttribute("href","/en/privacy-policy/");});return true;}'
            . 'if(!go()){var k=0,i=setInterval(function(){if(go()||++k>40)clearInterval(i);},150);}})();</script>';
    }

    private function isEnglish(): bool
    {
        $p = $this->currentPath();
        return $p === '/en/' || str_starts_with($p, '/en/');
    }

    /** @return array<string,string> */
    private function pairs(): array
    {
        // Paires ajoutées sans redéployer l'extension : option « fcp_hreflang_pairs »
        // (tableau chemin FR => chemin EN), fusionnée avec la liste ci-dessus.
        $extra = get_option('fcp_hreflang_pairs', []);
        $base = is_array($extra) ? array_merge(self::PAIRS, array_filter($extra, 'is_string')) : self::PAIRS;
        $pairs = apply_filters('fcp_horizon_hreflang_pairs', $base);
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
