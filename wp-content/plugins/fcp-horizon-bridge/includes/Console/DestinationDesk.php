<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Domain\Destinations;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Destinations : le gérant tient le contenu des destinations de Mon espace
 * (ajouter, retirer, remplacer « À voir », « À vivre », « Agenda » ; masquer une destination).
 */
final class DestinationDesk
{
    private const NS = 'fcp/v1';

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            register_rest_route(self::NS, '/console/destinations', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/console/destinations', ['methods' => 'POST', 'callback' => [$this, 'save'], 'permission_callback' => $mgr]);
        });
    }

    public function list(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'list' => Destinations::all(), 'kinds' => Destinations::KINDS, 'families' => Destinations::FAMILIES,
            'custom' => get_option(Destinations::OPTION) !== false]);
    }

    public function save(WP_REST_Request $r): WP_REST_Response
    {
        if ((string) $r->get_param('action') === 'reset') {
            Destinations::reset();
            return $this->list();
        }
        $in = $r->get_param('list');
        if (!is_array($in)) {
            return $this->out(['ok' => false, 'message' => 'Contenu illisible.'], 400);
        }
        Destinations::save($in);
        return $this->list();
    }

    /** @param array<string,mixed> $d */
    private function out(array $d, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
