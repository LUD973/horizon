<?php
declare(strict_types=1);

namespace FCP\Horizon\PublicSite;

/**
 * Page 404 aux couleurs de la Maison (audit P1).
 *
 * Remplace la 404 Divi par défaut (page blanche, sans navigation) par une page sobre :
 * le visiteur retrouve aussitôt les aéroports, la réservation, la page Contact et WhatsApp.
 * Le statut HTTP reste 404 (rien n'est indexé). Langue : anglais sous /en/, français ailleurs.
 */
final class NotFoundPage
{
    private const CSS = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@bde9f3401c5a58f051956189acf60ed04b16dd9e/site/home-v3/fcp-ev.css';

    public function register(): void
    {
        add_action('template_redirect', [$this, 'render'], 99);
    }

    public function render(): void
    {
        if (!is_404() || is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || wp_doing_ajax()) {
            return;
        }
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $en = (bool) preg_match('#^/en(/|$)#', $path);
        status_header(404);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo self::html($en); // gabarit statique, aucune donnée du visiteur reprise
        exit;
    }

    /** Menu commun à toutes les pages fixes (même ordre que l'accueil). */
    private static function nav(bool $en, string $s): string
    {
        $items = $en ? [
            ['/en/corporate/', 'Corporate'], ['/en/private/', 'Private'], ['/en/partners/', 'Partner Hub'],
            ['/en/destinations/', 'Destinations'], ['/en/private-experiences/', 'Experiences'], ['/en/la-maison/', 'The Maison'],
            ['/en/my-space/', 'My account'],
        ] : [
            ['/corporate/', 'Corporate'], ['/private/', 'Private'], ['/partenaires/', 'Partner Hub'],
            ['/destinations/', 'Destinations'], ['/experiences/', 'Expériences'], ['/la-maison/', 'La Maison'],
            ['/mon-espace/', 'Mon espace'],
        ];
        $out = '<nav>';
        foreach ($items as [$u, $l]) {
            $out .= '<a href="' . $s . $u . '">' . $l . '</a>';
        }
        $out .= $en
            ? '<a lang="fr" hreflang="fr" href="' . $s . '/">Français</a>'
            : '<a lang="en" hreflang="en" href="' . $s . '/en/">English</a>';
        return $out . '</nav>';
    }

    public static function html(bool $en): string
    {
        $s = 'https://www.frenchclassprestige.com';
        $t = $en ? [
            'lang' => 'en', 'home' => $s . '/en/', 'title' => 'Page not found · French Class Prestige',
            'eb' => 'Error 404', 'h1' => 'This page has taken another road.',
            'lead' => 'The address may have changed, or the page no longer exists. Here is where to go next.',
            'book' => 'Book a chauffeur', 'wa' => 'Message us on WhatsApp', 'waText' => 'Hello%20French%20Class%20Prestige%2C',
            'h2' => 'Our most visited pages',
            'links' => [
                ['/en/paris-cdg-airport-chauffeur/', 'Paris CDG airport'], ['/en/paris-orly-airport-chauffeur/', 'Paris Orly airport'],
                ['/en/corporate/', 'Corporate'], ['/en/private/', 'Private'], ['/en/partners/', 'Partner Hub'], ['/en/contact/', 'Contact'],
            ],
            'home_l' => 'Back to home',
        ] : [
            'lang' => 'fr', 'home' => $s . '/', 'title' => 'Page introuvable · French Class Prestige',
            'eb' => 'Erreur 404', 'h1' => 'Cette page a pris un autre chemin.',
            'lead' => 'L’adresse a peut-être changé, ou la page n’existe plus. Voici où poursuivre.',
            'book' => 'Réserver un chauffeur', 'wa' => 'Écrire sur WhatsApp', 'waText' => 'Bonjour%20French%20Class%20Prestige%2C',
            'h2' => 'Les pages les plus consultées',
            'links' => [
                ['/chauffeur-aeroport-cdg/', 'Aéroport Roissy-CDG'], ['/chauffeur-aeroport-orly/', 'Aéroport d’Orly'],
                ['/corporate/', 'Corporate'], ['/private/', 'Private'], ['/partenaires/', 'Partner Hub'], ['/contact/', 'Contact'],
            ],
            'home_l' => 'Retour à l’accueil',
        ];
        $links = '';
        foreach ($t['links'] as [$u, $l]) {
            $links .= '<div><h3><a href="' . $s . $u . '" style="text-decoration:none">' . $l . ' →</a></h3></div>';
        }
        $book = $t['home'] . '#reserver';
        $wa = 'https://wa.me/33656898611?text=' . $t['waText'];
        return '<!DOCTYPE html><html lang="' . $t['lang'] . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex"><title>' . $t['title'] . '</title>'
            . '<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400&display=swap" rel="stylesheet">'
            . '<link rel="stylesheet" href="' . self::CSS . '"><style>body{margin:0;background:#0B1F3A}.fcp-ev .hero{min-height:62vh}.fcp-ev .hero:before{background:linear-gradient(180deg,rgba(6,18,42,.78) 0%,rgba(6,18,42,.45) 22%,rgba(6,18,42,.62) 50%,rgba(6,18,42,.9) 100%)}header.h nav{white-space:nowrap}@media(max-width:1180px) and (min-width:861px){header.h nav{gap:12px!important;font-size:10.5px!important;letter-spacing:.08em!important}}@media(max-width:860px){.fcp-ev .grid.nf{display:grid;grid-template-columns:1fr;margin:24px 0 0;padding:0;gap:1px;background:rgba(11,31,58,.12)}.fcp-ev .grid.nf>div{flex:none;border:0;padding:18px 20px}.fcp-ev .grid.nf h3{font-size:21px;margin:0}}</style></head><body>'
            . '<div class="fcp-ev" lang="' . $t['lang'] . '"><header class="h"><a href="' . $t['home'] . '"><img src="' . $s . '/wp-content/uploads/2026/11/fcp-logo-header.png" alt="French Class Prestige" style="height:46px;width:auto;display:block"></a>'
            . self::nav($en, $s)
            . '<a class="b o hc" style="padding:11px 18px;font-size:11px" href="' . $book . '">' . ($en ? 'Book' : 'Réserver') . '</a></header>'
            . '<section class="hero" style="background-image:url(' . $s . '/wp-content/uploads/2026/12/fcp-hotel-entree.jpg)"><div class="in"><span class="eb">' . $t['eb'] . '</span><h1>' . $t['h1'] . '</h1><p class="lead">' . $t['lead'] . '</p>'
            . '<div class="btns"><a class="b p" href="' . $book . '">' . $t['book'] . '</a><a class="b o" href="' . $wa . '">' . $t['wa'] . '</a></div></div></section>'
            . '<div class="ivory"><section class="sec"><h2>' . $t['h2'] . '</h2><div class="grid nf">' . $links . '</div><p style="margin-top:28px"><a href="' . $t['home'] . '">' . $t['home_l'] . '</a></p></section></div>'
            . '<footer>French Class Prestige · 60 rue François 1er, 75008 Paris · <a href="tel:+33656898611">+33 6 56 89 86 11</a> · <a href="mailto:contact@frenchclassprestige.com">contact@frenchclassprestige.com</a></footer></div></body></html>';
    }
}
