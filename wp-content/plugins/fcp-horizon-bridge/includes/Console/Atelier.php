<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * L'Atelier — réservé au gérant.
 *
 * Le gérant décrit en une phrase une tâche ou un changement (Console, site, applications).
 * L'IA en fait une fiche claire : ce qui change, pour qui, les étapes, comment vérifier, les points à trancher.
 * Chaque demande est suivie jusqu'au bout : Nouvelle → En cours → À valider (aperçu) → Terminée, avec l'historique.
 *
 * Règles validées : rien ne part en ligne sans le gérant ; paiements et données clients hors de portée
 * (une demande qui y touche est signalée et passe obligatoirement par une revue).
 */
final class Atelier
{
    private const NS = 'fcp/v1';
    private const OPTION = 'fcp_atelier';
    private const KEY_OPTION = 'fcp_anthropic_key';
    private const MAX = 300;

    public const KINDS = [
        'task'    => 'Tâche pour l’équipe',
        'console' => 'Console (back-office)',
        'site'    => 'Site internet',
        'client'  => 'Application client',
        'driver'  => 'Application chauffeur',
    ];
    public const STATUSES = [
        'new'      => 'Nouvelle',
        'progress' => 'En cours',
        'review'   => 'À valider',
        'done'     => 'Terminée',
        'dropped'  => 'Abandonnée',
    ];

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
    }

    public function routes(): void
    {
        $manage = static fn (): bool => current_user_can(Roles::MANAGE);
        register_rest_route(self::NS, '/console/atelier', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/atelier', ['methods' => 'POST', 'callback' => [$this, 'create'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/atelier/update', ['methods' => 'POST', 'callback' => [$this, 'update'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/atelier/draft', ['methods' => 'POST', 'callback' => [$this, 'redraft'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/atelier/key', ['methods' => 'POST', 'callback' => [$this, 'saveKey'], 'permission_callback' => $manage]);
    }

    public function list(): WP_REST_Response
    {
        return $this->out(['ok' => true]);
    }

    public function create(WP_REST_Request $req): WP_REST_Response
    {
        $text = trim(mb_substr(sanitize_textarea_field((string) $req->get_param('text')), 0, 2000));
        $kind = (string) $req->get_param('kind');
        if (mb_strlen($text) < 8) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Décrivez votre demande en une phrase au moins.'], 422);
        }
        if (!isset(self::KINDS[$kind])) {
            $kind = 'console';
        }
        $item = [
            'id'       => wp_generate_uuid4(),
            'at'       => gmdate('c'),
            'kind'     => $kind,
            'text'     => $text,
            'title'    => mb_strimwidth($text, 0, 80, '…'),
            'status'   => 'new',
            'assignee' => (int) $req->get_param('assignee'),
            'due'      => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('due')) ? (string) $req->get_param('due') : '',
            'ai'       => null,
            'history'  => [['at' => gmdate('c'), 'by' => $this->actor(), 'status' => 'new', 'note' => 'Demande créée']],
        ];
        $note = '';
        if ($this->key() !== '') {
            [$ai, $err] = $this->draft($item);
            if ($ai !== null) {
                $item['ai'] = $ai;
                $item['title'] = $ai['title'] ?: $item['title'];
            } else {
                $note = $err;
            }
        }
        $all = self::items();
        array_unshift($all, $item);
        self::save($all);
        return $this->out(['ok' => true, 'id' => $item['id'], 'note' => $note]);
    }

    public function update(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        $all = self::items();
        foreach ($all as &$it) {
            if ($it['id'] !== $id) {
                continue;
            }
            $status = (string) $req->get_param('status');
            $note = trim(mb_substr(sanitize_textarea_field((string) $req->get_param('note')), 0, 1000));
            if ($status !== '' && isset(self::STATUSES[$status]) && $status !== $it['status']) {
                if ($status === 'done' && !empty($it['ai']['sensitive']) && $it['status'] !== 'review') {
                    return new WP_REST_Response(['ok' => false, 'message' => 'Cette demande touche aux paiements ou aux données clients : passez-la d’abord par « À valider ».'], 409);
                }
                $it['status'] = $status;
                $it['history'][] = ['at' => gmdate('c'), 'by' => $this->actor(), 'status' => $status, 'note' => $note];
            } elseif ($note !== '') {
                $it['history'][] = ['at' => gmdate('c'), 'by' => $this->actor(), 'status' => '', 'note' => $note];
            }
            if ($req->has_param('assignee')) {
                $it['assignee'] = (int) $req->get_param('assignee');
            }
            if ($req->has_param('due')) {
                $d = (string) $req->get_param('due');
                $it['due'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : '';
            }
            if ($req->get_param('delete') && in_array($it['status'], ['done', 'dropped', 'new'], true)) {
                $it['deleted'] = true;
            }
            unset($it);
            self::save(array_values(array_filter($all, static fn ($x) => empty($x['deleted']))));
            return $this->out(['ok' => true]);
        }
        return new WP_REST_Response(['ok' => false, 'message' => 'Demande introuvable.'], 404);
    }

    public function redraft(WP_REST_Request $req): WP_REST_Response
    {
        if ($this->key() === '') {
            return new WP_REST_Response(['ok' => false, 'message' => 'Ajoutez d’abord la clé de l’IA (en bas de l’Atelier).'], 409);
        }
        $id = (string) $req->get_param('id');
        $extra = trim(mb_substr(sanitize_textarea_field((string) $req->get_param('note')), 0, 1000));
        $all = self::items();
        foreach ($all as &$it) {
            if ($it['id'] !== $id) {
                continue;
            }
            if ($extra !== '') {
                $it['text'] .= "\n\nPrécision du gérant : " . $extra;
            }
            [$ai, $err] = $this->draft($it);
            if ($ai === null) {
                return new WP_REST_Response(['ok' => false, 'message' => $err], 502);
            }
            $it['ai'] = $ai;
            $it['title'] = $ai['title'] ?: $it['title'];
            $it['history'][] = ['at' => gmdate('c'), 'by' => $this->actor(), 'status' => '', 'note' => $extra !== '' ? 'Fiche revue : ' . $extra : 'Fiche revue par l’IA'];
            unset($it);
            self::save($all);
            return $this->out(['ok' => true]);
        }
        return new WP_REST_Response(['ok' => false, 'message' => 'Demande introuvable.'], 404);
    }

    public function saveKey(WP_REST_Request $req): WP_REST_Response
    {
        $k = trim((string) $req->get_param('key'));
        if ($k === '') {
            delete_option(self::KEY_OPTION);
            return $this->out(['ok' => true]);
        }
        if (!preg_match('/^sk-ant-[A-Za-z0-9_\-]{20,200}$/', $k)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Cette clé ne ressemble pas à une clé Anthropic (elle commence par sk-ant-).'], 422);
        }
        update_option(self::KEY_OPTION, $k, false);
        return $this->out(['ok' => true]);
    }

    /* ---------- IA ---------- */

    private function key(): string
    {
        $k = defined('ANTHROPIC_API_KEY') ? (string) constant('ANTHROPIC_API_KEY') : (string) getenv('ANTHROPIC_API_KEY');
        return $k !== '' ? $k : (string) get_option(self::KEY_OPTION, '');
    }

    /**
     * @param array<string,mixed> $item
     * @return array{0:array<string,mixed>|null,1:string}
     */
    private function draft(array $item): array
    {
        $system = 'Tu es l’Atelier de French Class Prestige, Maison française de mobilité premium (chauffeurs privés, conciergerie, événements), à Paris. '
            . 'Le gérant décrit en une phrase une tâche ou un changement. Tu en fais une fiche claire, en français, sans jargon technique, pour qu’il décide et que l’équipe ou le développeur l’exécute. '
            . 'Outils existants : site WordPress, Console (Aujourd’hui, Planning, Carte, Réservations, Chauffeurs, Finances, Récapitulatifs, Paiements, Équipe), application client « Mon espace », application chauffeur, paiement Stripe, e-mails Brevo, base Supabase. '
            . 'Ton de la marque : élégant, sobre, jamais « VTC ». Règles : rien ne part en ligne sans le gérant ; les paiements et les données clients sont hors de portée de l’Atelier : si la demande y touche, mets sensitive à true et explique pourquoi dans questions. '
            . 'Réponds UNIQUEMENT avec un objet JSON : {"title": "titre court (60 caractères max)", "summary": "2 phrases : ce qui change et pour qui", "why": "le bénéfice pour la Maison", '
            . '"steps": ["étapes concrètes, 3 à 7"], "check": ["comment vérifier que c’est réussi, 2 à 4"], "areas": ["parties touchées"], "effort": "petit | moyen | important", '
            . '"sensitive": false, "questions": ["points que le gérant doit trancher, 0 à 3"]}';
        $user = 'Type : ' . (self::KINDS[$item['kind']] ?? $item['kind']) . "\nDemande du gérant : " . $item['text'];
        $res = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 45,
            'headers' => [
                'x-api-key'         => $this->key(),
                'anthropic-version' => '2023-06-01',
                'content-type'      => 'application/json',
            ],
            'body' => (string) wp_json_encode([
                'model'      => defined('FCP_ANTHROPIC_MODEL') ? (string) constant('FCP_ANTHROPIC_MODEL') : 'claude-sonnet-5-5',
                'max_tokens' => 1500,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ]),
        ]);
        if (is_wp_error($res)) {
            Logger::error('Atelier : IA injoignable', ['error' => $res->get_error_message()]);
            return [null, 'L’IA n’a pas répondu. La demande est enregistrée ; réessayez « Rédiger la fiche » dans un instant.'];
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $j = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($code !== 200 || !is_array($j)) {
            Logger::error('Atelier : IA en erreur', ['code' => $code]);
            return [null, $code === 401 ? 'La clé de l’IA est refusée. Vérifiez-la en bas de l’Atelier.' : 'L’IA est momentanément indisponible. La demande est enregistrée.'];
        }
        $txt = '';
        foreach ($j['content'] ?? [] as $b) {
            if (($b['type'] ?? '') === 'text') {
                $txt .= (string) $b['text'];
            }
        }
        if (preg_match('/\{.*\}/s', $txt, $m)) {
            $txt = $m[0];
        }
        $f = json_decode($txt, true);
        if (!is_array($f)) {
            return [null, 'La fiche n’a pas pu être lue. Réessayez « Rédiger la fiche ».'];
        }
        $str = static fn ($v, int $n) => trim(mb_substr(sanitize_text_field((string) $v), 0, $n));
        $arr = static fn ($v, int $max) => array_values(array_filter(array_map(static fn ($x) => trim(mb_substr(sanitize_text_field((string) $x), 0, 300)), array_slice(is_array($v) ? $v : [], 0, $max))));
        return [[
            'title'     => $str($f['title'] ?? '', 80),
            'summary'   => $str($f['summary'] ?? '', 600),
            'why'       => $str($f['why'] ?? '', 400),
            'steps'     => $arr($f['steps'] ?? [], 8),
            'check'     => $arr($f['check'] ?? [], 5),
            'areas'     => $arr($f['areas'] ?? [], 6),
            'effort'    => in_array($f['effort'] ?? '', ['petit', 'moyen', 'important'], true) ? $f['effort'] : '',
            'sensitive' => !empty($f['sensitive']),
            'questions' => $arr($f['questions'] ?? [], 4),
        ], ''];
    }

    /* ---------- Stockage ---------- */

    /** @return array<int,array<string,mixed>> */
    public static function items(): array
    {
        $v = get_option(self::OPTION, []);
        return is_array($v) ? $v : [];
    }

    /** @param array<int,array<string,mixed>> $all */
    private static function save(array $all): void
    {
        update_option(self::OPTION, array_slice($all, 0, self::MAX), false);
    }

    private function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->ID ? (string) $u->display_name : 'Gérant';
    }

    /** @param array<string,mixed> $extra */
    private function out(array $extra): WP_REST_Response
    {
        $team = [];
        foreach (get_users(['role__in' => ['fcp_team', 'fcp_dispatcher', 'fcp_assistant'], 'orderby' => 'display_name']) as $u) {
            $team[] = ['id' => $u->ID, 'name' => (string) $u->display_name];
        }
        $r = new WP_REST_Response($extra + [
            'items'    => self::items(),
            'kinds'    => self::KINDS,
            'statuses' => self::STATUSES,
            'team'     => $team,
            'ai'       => $this->key() !== '',
        ], 200);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
