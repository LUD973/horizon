<?php
declare(strict_types=1);

namespace FCP\Horizon\PublicSite;

/**
 * Un seul titre principal (H1) par page.
 *
 * Divi écrit le titre WordPress en H1 avant le contenu ; il est masqué à l'écran, mais les moteurs
 * de recherche le lisent en plus du titre visible. On retire celui de Divi, uniquement quand
 * le contenu de la page a déjà le sien (/en/, dont le titre vient du script, garde donc celui de Divi).
 */
final class SingleHeading
{
    private const THEME_H1 = '#<h1 class="(?:entry-title )?main_title">.*?</h1>#s';

    public function register(): void
    {
        add_action('template_redirect', [$this, 'start'], 100);
    }

    public function start(): void
    {
        if (is_page() && !is_admin() && !is_feed() && !is_preview()) {
            ob_start([self::class, 'strip']);
        }
    }

    /** Retire le H1 du thème si la page en contient un autre ; sinon rend la page telle quelle. */
    public static function strip(string $html): string
    {
        if (preg_match_all('#<h1[\s>]#', $html) < 2) {
            return $html;
        }
        return preg_replace(self::THEME_H1, '', $html, 1) ?? $html;
    }
}
