<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

/**
 * Pages de démonstration publiques, aux données entièrement fictives (aucune donnée client, aucun envoi).
 *
 *   /carnet-exemple/?vue=maison|agence|conciergerie   le carnet de voyage digital, à la marque de la Maison ou d'un partenaire
 *
 * Servies par le plugin hors du thème (comme /flotte/), non indexées. Ouvertes depuis l'espace partenaire de Mon espace.
 */
final class DemoPages
{
    public function register(): void
    {
        add_action('template_redirect', [$this, 'page'], 0);
    }

    public function page(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . '/carnet-exemple') {
            return;
        }
        $file = dirname(FCP_HORIZON_FILE) . '/assets/demo/carnet/index.html';
        $html = is_readable($file) ? (string) file_get_contents($file) : '';
        if ($html === '') {
            return;
        }
        $base = plugins_url('assets/demo/carnet/', FCP_HORIZON_FILE);
        $html = preg_replace('/<head>/', '<head><base href="' . esc_url($base) . '">', $html, 1) ?? $html;
        status_header(200); // adresse hors WordPress : sans cela, la réponse partirait en « 404 »
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        echo $html; // fichier du plugin, statique et fictif
        exit;
    }
}
