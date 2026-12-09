<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Admin\BackOffice;

/**
 * Back-office général « Console » : dispatch du jour, planning, réservations,
 * chauffeurs, paiements. Application légère servie par le plugin.
 */
final class ConsolePage
{
    public const SLUG = 'fcp-console';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function menu(): void
    {
        add_menu_page('Console FCP', 'Console FCP', BackOffice::CAP, self::SLUG, [$this, 'render'], 'dashicons-location-alt', 3);
    }

    public function assets(string $hook): void
    {
        if ($hook !== 'toplevel_page_' . self::SLUG) {
            return;
        }
        wp_enqueue_style('fcp-console-fonts', 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Jost:wght@400;500;600&display=swap', [], null);
        wp_enqueue_style('fcp-console', FCP_HORIZON_URL . 'assets/css/console.css', [], FCP_HORIZON_VERSION);
        wp_enqueue_script('fcp-membership-console', FCP_HORIZON_URL . 'assets/js/membership-console.js', [], FCP_HORIZON_VERSION, true);
        wp_enqueue_script('fcp-console', FCP_HORIZON_URL . 'assets/js/console.js', ['fcp-membership-console'], FCP_HORIZON_VERSION, true);
        $u = wp_get_current_user();
        wp_localize_script('fcp-console', 'FCP_CONSOLE', [
            'api'   => esc_url_raw(rest_url('fcp/v1/console/')),
            'nonce' => wp_create_nonce('wp_rest'),
            'today' => wp_date('Y-m-d'),
            'user'  => $u ? (string) $u->display_name : '',
            'role'  => Roles::label(),
            'can'   => Roles::rights(),
            'live'  => \FCP\Horizon\Support\Live::client('console', 'all'),
        ]);
    }

    public function render(): void
    {
        if (!current_user_can(BackOffice::CAP)) {
            wp_die('Accès refusé.');
        }
        echo '<div id="fcp-console" class="fcpc"><div class="fcpc-loading">Chargement de la Console…</div></div>';
    }
}
