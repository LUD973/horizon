<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Api\PortalController;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\TravelBook;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Carnet de voyage digital (bridge 0.66.53).
 *
 * Routes (fcp/v1) :
 *   Espace partenaire (agence ou conciergerie connectée, rôle Direction ou Réservations)
 *     GET  /portal/travel-books?account=<org>      → ses carnets, ses voyageurs (dossiers regroupés)
 *     POST /portal/travel-books { account, action: create|save|delete, id?, refs[], book }
 *   Console (gérant)
 *     GET  /console/travel-books                   → tous les carnets
 *     POST /console/travel-books { action: create|save|delete|token, id?, refs[], brand, org?, book }
 *   Voyageur (public, par lien secret, sans compte)
 *     /carnet/<jeton>/                             → la page du carnet, trajets relus à chaque ouverture
 *
 * Stockage : option WordPress fcp_travel_books (id → carnet), non chargée automatiquement.
 */
final class TravelBookDesk
{
    private const NS = 'fcp/v1';
    private const OPT = 'fcp_travel_books';
    private const PARTNER_ROLES = ['partner_admin', 'partner_operator'];
    private const TRIP_SELECT = 'public_reference,status,category,subcategory,details:enquiry_details(service_date,service_time,origin,destination,flight_number,train_number,flexible_json)';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            $open = '__return_true';
            register_rest_route(self::NS, '/portal/travel-books', ['methods' => 'GET', 'callback' => [$this, 'partnerList'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/portal/travel-books', ['methods' => 'POST', 'callback' => [$this, 'partnerAction'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/console/travel-books', ['methods' => 'GET', 'callback' => [$this, 'consoleList'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/console/travel-books', ['methods' => 'POST', 'callback' => [$this, 'consoleAction'], 'permission_callback' => $mgr]);
        });
        add_action('template_redirect', [$this, 'page'], 0);
    }

    /* ---------- Espace partenaire ---------- */

    public function partnerList(WP_REST_Request $r): WP_REST_Response
    {
        $m = $this->partnerMember((string) $r->get_param('account'));
        if ($m === null) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        $books = [];
        foreach (self::all() as $b) {
            if ($b['org'] === $m['org']) {
                $books[] = TravelBook::listView($b, self::url($b));
            }
        }
        usort($books, static fn (array $a, array $b): int => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
        return $this->out(['ok' => true, 'books' => $books, 'travellers' => TravelBook::travellers($this->accountTrips($m), wp_date('Y-m-d')), 'kinds' => self::kinds(), 'brandName' => $m['agency']]);
    }

    public function partnerAction(WP_REST_Request $r): WP_REST_Response
    {
        $m = $this->partnerMember((string) $r->get_param('account'));
        if ($m === null) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        if (!(new RateLimiter(40))->allow('travel_book_' . $m['contact'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’enregistrements. Réessayez dans une minute.'], 429);
        }
        $action = (string) $r->get_param('action');
        $id = (string) $r->get_param('id');
        $all = self::all();
        $b = $id !== '' ? ($all[$id] ?? null) : null;
        if ($id !== '' && ($b === null || $b['org'] !== $m['org'])) {
            return $this->out(['ok' => false, 'message' => 'Carnet introuvable.'], 404);
        }
        // L'agence ne peut joindre que les dossiers de son propre compte.
        $mine = array_column($this->accountTrips($m), 'reference');
        $refs = array_values(array_filter(TravelBook::refs((array) ($r->get_param('refs') ?? [])), static fn (string $x): bool => in_array($x, $mine, true)));
        $by = $m['agency'] . ' (agence)';
        if ($action === 'delete' && $b !== null) {
            unset($all[$id]);
            self::save($all);
            return $this->partnerList($r);
        }
        $in = is_array($r->get_param('book')) ? $r->get_param('book') : [];
        [$e, $f] = TravelBook::clean($in);
        if ($e !== []) {
            return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
        }
        $now = gmdate('c');
        $brand = $m['trade'] === 'airbnb' ? 'conciergerie' : 'agence';
        if ($action === 'create' || $b === null) {
            $b = TravelBook::create(wp_generate_uuid4(), bin2hex(random_bytes(16)), $m['org'], $brand, $m['agency'], $f, $refs, $by, $now);
        } else {
            $b = array_merge($b, $f, ['refs' => $r->has_param('refs') ? $refs : $b['refs'], 'brandName' => $m['agency'], 'updated_at' => $now, 'by' => $by]);
        }
        $all[$b['id']] = $b;
        self::save($all);
        Logger::info('Carnet de voyage enregistré', ['id' => $b['id'], 'by' => $by, 'refs' => count($b['refs'])]);
        $res = $this->partnerList($r);
        $data = (array) $res->get_data();
        $data['saved'] = $b['id'];
        $res->set_data($data);
        return $res;
    }

    /* ---------- Console ---------- */

    public function consoleList(): WP_REST_Response
    {
        $books = [];
        foreach (self::all() as $b) {
            $books[] = TravelBook::listView($b, self::url($b));
        }
        usort($books, static fn (array $a, array $b): int => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
        return $this->out(['ok' => true, 'books' => $books, 'kinds' => self::kinds()]);
    }

    public function consoleAction(WP_REST_Request $r): WP_REST_Response
    {
        $u = wp_get_current_user();
        $by = (string) ($u->display_name ?: $u->user_login ?: 'Console');
        $action = (string) $r->get_param('action');
        $id = (string) $r->get_param('id');
        $all = self::all();
        $b = $id !== '' ? ($all[$id] ?? null) : null;
        if ($id !== '' && $b === null) {
            return $this->out(['ok' => false, 'message' => 'Carnet introuvable.'], 404);
        }
        if ($action === 'delete' && $b !== null) {
            unset($all[$id]);
            self::save($all);
            return $this->consoleList();
        }
        if ($action === 'token' && $b !== null) {
            // Nouveau lien : l'ancien cesse de fonctionner (lien transmis par erreur, voyage terminé).
            $all[$id]['token'] = bin2hex(random_bytes(16));
            $all[$id]['updated_at'] = gmdate('c');
            self::save($all);
            return $this->consoleList();
        }
        [$e, $f] = TravelBook::clean(is_array($r->get_param('book')) ? $r->get_param('book') : []);
        if ($e !== []) {
            return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
        }
        $refs = TravelBook::refs(array_map('strval', (array) ($r->get_param('refs') ?? [])));
        $now = gmdate('c');
        if ($b === null) {
            $b = TravelBook::create(wp_generate_uuid4(), bin2hex(random_bytes(16)), '', 'maison', 'French Class Prestige', $f, $refs, $by, $now);
        } else {
            $b = array_merge($b, $f, ['refs' => $r->has_param('refs') ? $refs : $b['refs'], 'updated_at' => $now, 'by' => $by]);
        }
        $all[$b['id']] = $b;
        self::save($all);
        $res = $this->consoleList();
        $data = (array) $res->get_data();
        $data['saved'] = $b['id'];
        $res->set_data($data);
        return $res;
    }

    /* ---------- Page du voyageur ---------- */

    public function page(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (!preg_match('#^' . preg_quote($home, '#') . '/carnet/([a-f0-9]{32})/?$#', $path, $mm)) {
            return;
        }
        $book = null;
        foreach (self::all() as $b) {
            if (hash_equals((string) $b['token'], $mm[1])) {
                $book = $b;
                break;
            }
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Content-Type: text/html; charset=utf-8');
        if ($book === null) {
            status_header(404);
            echo '<!DOCTYPE html><html lang="fr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Carnet introuvable</title>'
                . '<body style="font:16px/1.6 Inter,system-ui,sans-serif;background:#F6F1E7;color:#0B1F3A;padding:48px 24px;text-align:center"><h1 style="font-family:Georgia,serif;font-weight:500">Ce carnet n’est plus disponible</h1><p>Le lien a peut-être été renouvelé. Demandez le nouveau lien à votre conseiller.</p></body></html>';
            exit;
        }
        $trips = $this->tripsByRef($book['refs']);
        if ($trips !== null) {
            $this->remember($book['id'], $trips);
        } else {
            $trips = array_values($book['snapshot'] ?? []); // Base momentanément illisible : dernier état connu.
        }
        $view = TravelBook::publicView($book, $trips, wp_date('Y-m-d'), (string) $this->config->get('FCP_WHATSAPP_NUMBER', ''));
        $file = dirname(FCP_HORIZON_FILE) . '/assets/carnet/book.html';
        $html = is_readable($file) ? (string) file_get_contents($file) : '';
        $base = plugins_url('assets/demo/carnet/', FCP_HORIZON_FILE);
        $json = (string) wp_json_encode($view, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
        $html = str_replace(['<head>', '/*FCP_CARNET*/null'], ['<head><base href="' . esc_url($base) . '">', $json], $html);
        status_header(200);
        echo $html; // gabarit du plugin ; données échappées par wp_json_encode
        exit;
    }

    /* ---------- Lectures ---------- */

    /** @return list<array<string,mixed>>|null  null si la base ne répond pas */
    private function tripsByRef(array $refs): ?array
    {
        if ($refs === []) {
            return [];
        }
        try {
            $rows = (new SupabaseClient($this->config))->select('enquiries', ['public_reference' => 'in.(' . implode(',', $refs) . ')', 'select' => self::TRIP_SELECT, 'limit' => '60']);
        } catch (\Throwable $e) {
            Logger::error('Carnet : dossiers illisibles', ['error' => $e->getMessage()]);
            return null;
        }
        $out = [];
        foreach ($rows as $row) {
            $t = TravelBook::tripOf($row);
            if ($t !== null) {
                $out[] = $t;
            }
        }
        return $out;
    }

    /** Dernier état des trajets, au plus une fois par heure, pour le cas où la base ne répondrait pas. */
    private function remember(string $id, array $trips): void
    {
        $all = self::all();
        if (!isset($all[$id])) {
            return;
        }
        $snap = [];
        foreach ($trips as $t) {
            $t['driver'] = $t['driver'] === null ? null : ['phone' => ''] + $t['driver'];
            $snap[$t['ref']] = $t;
        }
        $last = (string) ($all[$id]['opened_at'] ?? '');
        if ($last !== '' && strtotime($last) > time() - 3600 && ($all[$id]['snapshot'] ?? []) == $snap) {
            return;
        }
        $all[$id]['snapshot'] = $snap;
        $all[$id]['opened_at'] = gmdate('c');
        self::save($all);
    }

    /** @param array<string,string> $m @return list<array<string,mixed>> */
    private function accountTrips(array $m): array
    {
        try {
            $res = (new PortalRepository(new SupabaseClient($this->config)))->trips($m['contact'], $m['org']);
        } catch (\Throwable $e) {
            return [];
        }
        $out = [];
        foreach ($res['rows'] ?? [] as $row) {
            $d = $row['details'][0] ?? ($row['details'] ?? []);
            $out[] = [
                'reference' => (string) $row['public_reference'],
                'status'    => (string) $row['status'],
                'kind'      => (string) $row['category'] === 'private' ? 'project' : 'trip',
                'date'      => (string) ($d['service_date'] ?? ''),
                'traveller' => trim((string) ($row['contact']['first_name'] ?? '') . ' ' . (string) ($row['contact']['last_name'] ?? '')),
            ];
        }
        return $out;
    }

    private function partnerMember(string $account): ?array
    {
        $contact = (new PortalController($this->config))->currentContact();
        if ($contact === null || !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            return null;
        }
        try {
            $m = (new PortalRepository(new SupabaseClient($this->config)))->member($contact, $account);
        } catch (\Throwable $e) {
            return null;
        }
        $org = is_array($m['organization'] ?? null) ? $m['organization'] : [];
        if ($m === null || ($org['kind'] ?? '') !== 'partner' || !in_array((string) $m['role'], self::PARTNER_ROLES, true)) {
            return null;
        }
        return ['contact' => $contact, 'org' => (string) $org['id'], 'agency' => (string) $org['name'], 'trade' => (string) ($org['partner_trade'] ?? '')];
    }

    /* ---------- Stockage ---------- */

    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        $v = get_option(self::OPT, []);
        return is_array($v) ? $v : [];
    }

    /** @param array<string,array<string,mixed>> $all */
    private static function save(array $all): void
    {
        update_option(self::OPT, $all, false);
    }

    /** @param array<string,mixed> $b */
    public static function url(array $b): string
    {
        return home_url('/carnet/' . $b['token'] . '/');
    }

    /** @return array<string,string> */
    private static function kinds(): array
    {
        return array_intersect_key(TravelBook::KINDS, array_flip(TravelBook::MANUAL_KINDS));
    }

    private function out(array $d, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
