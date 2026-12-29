<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Data\SupabaseException;
use FCP\Horizon\Domain\Visibility;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Visibilité (gérant) : relevés Google et propositions à valider (migration 013).
 * La décision est seulement enregistrée : cet écran ne modifie jamais le site.
 * Tant que la migration 013 n'est pas appliquée, l'écran le dit et le reste fonctionne comme avant.
 */
final class VisibilityDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            register_rest_route(self::NS, '/console/visibilite', ['methods' => 'GET', 'callback' => [$this, 'overview'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/console/visibilite/decision', ['methods' => 'POST', 'callback' => [$this, 'decide'], 'permission_callback' => $mgr]);
        });
    }

    public function overview(): WP_REST_Response
    {
        try {
            $db = new SupabaseClient($this->config);
            try {
                $snaps = $db->select('seo_snapshots', ['select' => '*', 'order' => 'taken_on.desc', 'limit' => '2']);
            } catch (SupabaseException $e) {
                if ($e->getCode() === 404) {
                    return $this->out(['ok' => true, 'ready' => false]);
                }
                throw $e;
            }
            $open = $db->select('seo_proposals', ['select' => '*', 'status' => 'neq.done', 'order' => 'created_at.asc', 'limit' => '50']);
            $done = $db->select('seo_proposals', ['select' => '*', 'status' => 'eq.done', 'order' => 'done_at.desc.nullslast', 'limit' => '5']);
            $enq = $db->select('enquiries', ['select' => 'created_at', 'source' => 'eq.website', 'created_at' => 'gte.' . gmdate('Y-m-d\TH:i:s\Z', time() - 60 * 86400), 'limit' => '1000']);
            return $this->out([
                'ok' => true,
                'ready' => true,
                'proposals' => array_map([Visibility::class, 'proposal'], $open),
                'done' => array_map([Visibility::class, 'proposal'], $done),
                'enquiries' => Visibility::countEnquiries($enq, time()),
                'snapshot' => isset($snaps[0]) ? Visibility::present($snaps[0], $snaps[1] ?? null) : null,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Visibilité illisible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Visibilité momentanément indisponible.'], 503);
        }
    }

    public function decide(WP_REST_Request $r): WP_REST_Response
    {
        $id = (string) $r->get_param('id');
        $to = (string) $r->get_param('decision');
        if (!Visibility::validId($id) || !in_array($to, Visibility::DECISIONS, true)) {
            return $this->out(['ok' => false, 'message' => 'Décision illisible.'], 400);
        }
        $u = wp_get_current_user();
        try {
            // Une proposition déjà appliquée n'est jamais rouverte d'ici : le filtre l'écarte dans la même requête.
            $rows = (new SupabaseClient($this->config))->updateReturning('seo_proposals', ['id' => 'eq.' . $id, 'status' => 'neq.done'], [
                'status' => $to,
                'decided_at' => $to === 'pending' ? null : gmdate('c'),
                'decided_by' => $to === 'pending' ? null : (string) $u->display_name,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Décision de visibilité non enregistrée', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Votre décision n’a pas été enregistrée. Réessayez.'], 503);
        }
        if (!isset($rows[0])) {
            return $this->out(['ok' => false, 'message' => 'Ce changement est déjà appliqué ou n’existe plus.'], 409);
        }
        return $this->out(['ok' => true, 'proposal' => Visibility::proposal($rows[0])]);
    }

    /** @param array<string,mixed> $d */
    private function out(array $d, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
