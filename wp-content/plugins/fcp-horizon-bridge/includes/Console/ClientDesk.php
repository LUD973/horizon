<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\Providers\AeroDataBox\AeroDataBoxClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\ClientPreferences;
use FCP\Horizon\Domain\ClientProfile;
use FCP\Horizon\Domain\ClientTier;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\Flight\FlightNumber;
use FCP\Horizon\Domain\Pricing\Negotiated;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console : fiche client enrichie (statut, étiquettes, attentions, tarif négocié, note interne, historique),
 * recherche unique en haut de la Console, et page « Aujourd'hui » (ce qui demande l'attention, alertes).
 *
 *   GET  /console/clients/profile?kind=c|o&id=   fiche
 *   POST /console/clients/profile                 { kind, id, tags?, options?, note?, birthday?, until?, tier? }
 *   POST /console/clients/rates                   { id, on, pct, until }   tarif négocié d'un particulier
 *   GET  /console/clients/views · POST            vues enregistrées de la liste (par membre de l'équipe)
 *   GET  /console/search?q=                       clients, sociétés, réservations, chauffeurs
 *   GET  /console/digest                          à traiter aujourd'hui + alertes
 */
final class ClientDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(ClientAccounts::VIEW);
            $edit = static fn (): bool => current_user_can(Roles::MANAGE) || (current_user_can(ClientAccounts::VIEW) && current_user_can(Roles::CREATE));
            $money = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
            $console = static function (): bool {
                if (current_user_can(Roles::MANAGE)) {
                    return true;
                }
                foreach (Roles::TABS as $cap) {
                    if (current_user_can($cap)) {
                        return true;
                    }
                }
                return false;
            };
            register_rest_route(self::NS, '/console/clients/profile', ['methods' => 'GET', 'callback' => [$this, 'profile'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/clients/profile', ['methods' => 'POST', 'callback' => [$this, 'save'], 'permission_callback' => $edit]);
            register_rest_route(self::NS, '/console/clients/wallet', ['methods' => 'POST', 'callback' => [$this, 'wallet'], 'permission_callback' => static fn (): bool => current_user_can(Roles::MANAGE)]);
            register_rest_route(self::NS, '/console/clients/rates', ['methods' => 'POST', 'callback' => [$this, 'rates'], 'permission_callback' => $money]);
            register_rest_route(self::NS, '/console/clients/views', ['methods' => 'GET', 'callback' => [$this, 'views'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/clients/views', ['methods' => 'POST', 'callback' => [$this, 'viewsSave'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/clients/delete', ['methods' => 'POST', 'callback' => [$this, 'erase'], 'permission_callback' => static fn (): bool => current_user_can(Roles::MANAGE)]);
            register_rest_route(self::NS, '/console/search', ['methods' => 'GET', 'callback' => [$this, 'search'], 'permission_callback' => $console]);
            register_rest_route(self::NS, '/console/digest', ['methods' => 'GET', 'callback' => [$this, 'digest'], 'permission_callback' => $console]);
        });
    }

    private static function money(): bool
    {
        return current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
    }

    private static function uuid(string $v): bool
    {
        return (bool) preg_match('/^[0-9a-f-]{36}$/', $v);
    }

    /** @return array<string,mixed> profil normalisé, lu dans WordPress */
    public static function read(string $kind, string $id): array
    {
        return ClientProfile::normalize(get_option(ClientProfile::key($kind, $id), []));
    }

    /**
     * Toutes les fiches en une seule requête (liste Clients, alertes) au lieu d'une lecture par client.
     * @return array<string,array<string,mixed>> option_name => profil normalisé
     */
    public static function readAll(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        global $wpdb;
        $cache = [];
        if (!isset($wpdb) || !is_object($wpdb)) {
            return $cache;
        }
        $rows = $wpdb->get_results($wpdb->prepare("SELECT option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like('fcp_cprof_') . '%'), ARRAY_A);
        foreach (is_array($rows) ? $rows : [] as $r) {
            $cache[(string) $r['option_name']] = ClientProfile::normalize(maybe_unserialize($r['option_value']));
        }
        return $cache;
    }

    /** Lecture depuis le lot chargé par readAll(). */
    public static function cached(string $kind, string $id): array
    {
        return self::readAll()[ClientProfile::key($kind, $id)] ?? ClientProfile::empty();
    }

    private function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->exists() ? (string) ($u->display_name ?: $u->user_login) : 'Maison';
    }

    // ---------- Fiche ----------

    public function profile(WP_REST_Request $req): WP_REST_Response
    {
        $kind = (string) $req->get_param('kind') === 'o' ? 'o' : 'c';
        $id = (string) $req->get_param('id');
        if (!self::uuid($id)) {
            return $this->out(['ok' => false, 'message' => 'Fiche introuvable.'], 404);
        }
        $p = self::read($kind, $id);
        $stats = (new ClientInsights($this->config))->all()[$kind][$id] ?? ['revenue' => 0, 'rides' => 0, 'last' => '', 'avg' => 0, 'gap' => -1, 'every' => 0, 'quiet' => false];
        if (!self::money()) {
            unset($stats['revenue'], $stats['avg']);
        }
        $dates = [];
        $orgs = [];
        $referrals = 0;
        if ($kind === 'c') {
            try {
                $db = new SupabaseClient($this->config);
                $c = $db->select('contacts', ['id' => 'eq.' . $id, 'select' => 'important_dates', 'limit' => '1']);
                $dates = ClientPreferences::normalizeDates($c[0]['important_dates'] ?? []);
                $m = $db->select('account_members', ['contact_id' => 'eq.' . $id, 'status' => 'neq.removed', 'select' => 'role,organization:organizations(id,name,kind)', 'limit' => '20']);
                foreach ($m as $row) {
                    if (is_array($row['organization'] ?? null)) {
                        $orgs[] = ['id' => (string) $row['organization']['id'], 'name' => (string) $row['organization']['name'], 'kind' => (string) $row['organization']['kind'], 'role' => (string) ($row['role'] ?? '')];
                    }
                }
            } catch (\Throwable $e) {
                Logger::error('Fiche client incomplète', ['error' => $e->getMessage()]);
            }
            // Lecture seule : on ne crée pas de lien d'invitation pour un client qui n'en a pas encore.
            $code = (string) get_option('fcp_rcode_' . md5($id . '|'), '') ?: (string) get_option('fcp_rcode_' . md5($id), '');
            $referrals = $code !== '' ? count(\FCP\Horizon\Application\Recommendation::guests($code)) : 0;
        }
        return $this->out([
            'ok'       => true,
            'profile'  => $p + ['optionLines' => ClientProfile::optionLines($p)],
            'stats'    => $stats,
            'dates'    => $dates,
            'orgs'     => $orgs,
            'referrals' => $referrals,
            'options'  => ClientProfile::OPTIONS,
            'orgTiers' => ClientProfile::ORG_TIERS,
            'rates'    => self::money() && $kind === 'c' ? Negotiated::get('c:' . $id) : null,
            'money'    => self::money(),
            'manager'  => current_user_can(Roles::MANAGE),
            'wallet'   => $kind === 'c' ? self::walletView($id) : [],
            'offerCatalog' => $kind === 'c' && current_user_can(Roles::MANAGE)
                ? array_map(static fn (array $o): array => ['id' => $o['id'], 'name' => $o['name'], 'text' => \FCP\Horizon\Domain\WelcomeOffers::text($o)], array_values(array_filter(\FCP\Horizon\Domain\WelcomeOffers::catalog(), static fn (array $o): bool => $o['active'])))
                : [],
        ], 200);
    }

    /** Offres de bienvenue du client, lisibles par l'équipe. @return array<int,array<string,mixed>> */
    private static function walletView(string $id): array
    {
        $out = [];
        foreach (\FCP\Horizon\Domain\WelcomeOffers::wallet($id)['items'] as $i => $it) {
            $o = ['rides' => (int) $it['rides'], 'scope' => (string) $it['scope'], 'from' => (string) $it['from'], 'to' => (string) $it['to']];
            $out[] = ['i' => $i, 'text' => \FCP\Horizon\Domain\WelcomeOffers::text($o), 'left' => (int) $it['left'], 'rides' => (int) $it['rides'],
                'expires' => (string) $it['expires'], 'by' => (string) ($it['by'] ?? ''), 'expired' => (string) $it['expires'] < wp_date('Y-m-d')];
        }
        return $out;
    }

    /** Le gérant accorde ou retire une offre de bienvenue depuis la fiche. */
    public function wallet(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!self::uuid($id)) {
            return $this->out(['ok' => false, 'message' => 'Fiche introuvable.'], 404);
        }
        $action = (string) $req->get_param('action');
        $prof = self::read('c', $id);
        if ($action === 'grant') {
            $o = \FCP\Horizon\Domain\WelcomeOffers::offer((string) $req->get_param('offer'));
            if ($o === null || !\FCP\Horizon\Domain\WelcomeOffers::grantManual($id, $o['id'], 'La Maison')) {
                return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 422);
            }
            $prof = ClientProfile::log($prof, 'Offre accordée : ' . \FCP\Horizon\Domain\WelcomeOffers::text($o), $this->actor(), wp_date('Y-m-d'));
        } elseif ($action === 'revoke') {
            if (!\FCP\Horizon\Domain\WelcomeOffers::revoke($id, (int) $req->get_param('i'))) {
                return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 422);
            }
            $prof = ClientProfile::log($prof, 'Offre de bienvenue retirée', $this->actor(), wp_date('Y-m-d'));
        } else {
            return $this->out(['ok' => false], 400);
        }
        update_option(ClientProfile::key('c', $id), $prof, false);
        return $this->out(['ok' => true, 'wallet' => self::walletView($id)], 200);
    }

    public function save(WP_REST_Request $req): WP_REST_Response
    {
        $kind = (string) $req->get_param('kind') === 'o' ? 'o' : 'c';
        $id = (string) $req->get_param('id');
        if (!self::uuid($id)) {
            return $this->out(['ok' => false, 'message' => 'Fiche introuvable.'], 404);
        }
        $in = (array) $req->get_json_params();
        $in = array_intersect_key($in, array_flip(['tags', 'options', 'note', 'birthday', 'until', 'tier', 'civ', 'demo']));
        if ($kind === 'c') {
            unset($in['tier']); // le statut d'un particulier reste dans sa fiche (contacts.client_tier)
        } elseif (array_key_exists('tier', $in) && !current_user_can(Roles::MANAGE)) {
            return $this->out(['ok' => false, 'message' => 'Le statut d’une société est attribué par le gérant.'], 403);
        }
        if (array_key_exists('demo', $in) && ($kind !== 'c' || !current_user_can(Roles::MANAGE))) {
            unset($in['demo']); // compte de démonstration : réservé au gérant
        }
        if (array_key_exists('until', $in) && !current_user_can(Roles::MANAGE)) {
            return $this->out(['ok' => false, 'message' => 'L’échéance d’un statut est fixée par le gérant.'], 403);
        }
        $p = ClientProfile::apply(self::read($kind, $id), $in, $this->actor(), wp_date('Y-m-d'));
        update_option(ClientProfile::key($kind, $id), $p, false);
        Logger::info('Fiche client modifiée', ['kind' => $kind, 'id' => $id, 'by' => get_current_user_id()]);
        return $this->out(['ok' => true, 'profile' => $p + ['optionLines' => ClientProfile::optionLines($p)]], 200);
    }

    /** Tarif négocié d'un particulier : remise en pourcentage sur le tarif public, avec échéance. */
    public function rates(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!self::uuid($id)) {
            return $this->out(['ok' => false, 'message' => 'Fiche introuvable.'], 404);
        }
        $pct = max(0.0, min(30.0, (float) str_replace(',', '.', (string) $req->get_param('pct'))));
        $on = (bool) $req->get_param('on') && $pct > 0;
        $until = (string) $req->get_param('until');
        $r = Negotiated::save('c:' . $id, ['on' => $on, 'pct' => $pct, 'until' => $until, 'billing' => 'card']);
        $p = ClientProfile::log(self::read('c', $id), $on ? 'Tarif négocié : −' . rtrim(rtrim(number_format($pct, 1, ',', ''), '0'), ',') . ' %' . ($r['until'] !== '' ? ' jusqu’au ' . ClientProfile::frDate($r['until']) : '') : 'Tarif négocié retiré', $this->actor(), wp_date('Y-m-d'));
        update_option(ClientProfile::key('c', $id), $p, false);
        return $this->out(['ok' => true, 'rates' => $r, 'profile' => $p + ['optionLines' => ClientProfile::optionLines($p)]], 200);
    }

    /** Suppression d'un compte client par le gérant (le client l'a demandé par téléphone, e-mail…). */
    public function erase(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (mb_strtoupper(trim((string) $req->get_param('confirm'))) !== 'SUPPRIMER') {
            return $this->out(['ok' => false, 'message' => 'Tapez SUPPRIMER pour confirmer.'], 422);
        }
        try {
            $r = (new \FCP\Horizon\Application\AccountEraser($this->config))->erase($id, 'console:' . get_current_user_id());
        } catch (\Throwable $e) {
            Logger::error('Suppression de compte (Console) impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'La suppression n’a pas pu aboutir. Réessayez.'], 503);
        }
        ClientInsights::forget();
        return $this->out($r, $r['ok'] ? 200 : 409);
    }

    // ---------- Vues enregistrées de la liste ----------

    public function views(WP_REST_Request $req): WP_REST_Response
    {
        $v = get_user_meta(get_current_user_id(), 'fcp_cl_views', true);
        return $this->out(['ok' => true, 'views' => is_array($v) ? array_values($v) : []], 200);
    }

    public function viewsSave(WP_REST_Request $req): WP_REST_Response
    {
        $in = (array) $req->get_json_params();
        $out = [];
        foreach (is_array($in['views'] ?? null) ? $in['views'] : [] as $v) {
            if (!is_array($v)) {
                continue;
            }
            $name = trim(mb_substr(sanitize_text_field((string) ($v['name'] ?? '')), 0, 40));
            if ($name === '') {
                continue;
            }
            $f = [];
            foreach (['type', 'tier', 'tag', 'last', 'sort'] as $k) {
                $f[$k] = mb_substr(sanitize_text_field((string) ($v['f'][$k] ?? '')), 0, 40);
            }
            $out[] = ['name' => $name, 'f' => $f];
            if (count($out) >= 12) {
                break;
            }
        }
        update_user_meta(get_current_user_id(), 'fcp_cl_views', $out);
        return $this->out(['ok' => true, 'views' => $out], 200);
    }

    // ---------- Recherche unique ----------

    public function search(WP_REST_Request $req): WP_REST_Response
    {
        $q = trim(mb_substr(sanitize_text_field((string) $req->get_param('q')), 0, 60));
        if (mb_strlen($q) < 2) {
            return $this->out(['ok' => true, 'groups' => []], 200);
        }
        $like = '*' . str_replace(['*', ',', '(', ')', '.'], ' ', $q) . '*';
        $groups = [];
        $db = new SupabaseClient($this->config);
        $clients = current_user_can(Roles::MANAGE) || current_user_can(ClientAccounts::VIEW);
        $list = current_user_can(Roles::MANAGE) || current_user_can('fcp_view_list') || current_user_can('fcp_view_today');
        try {
            if ($clients) {
                $or = ['first_name.ilike.' . $like, 'last_name.ilike.' . $like, 'email.ilike.' . $like];
                $digits = preg_replace('/\D/', '', $q) ?? '';
                if (strlen($digits) >= 4) {
                    $or[] = 'phone.ilike.*' . substr($digits, -8) . '*';
                }
                $parts = preg_split('/\s+/', $q) ?: [];
                if (count($parts) >= 2) {
                    // « Sophie Laurent » : prénom et nom ensemble.
                    $or[] = 'and(first_name.ilike.*' . str_replace(['*', ',', '(', ')', '.'], '', $parts[0]) . '*,last_name.ilike.*' . str_replace(['*', ',', '(', ')', '.'], '', end($parts)) . '*)';
                }
                $rows = \FCP\Horizon\Application\AccountEraser::withoutErased($db->select('contacts', ['select' => 'id,first_name,last_name,email,type,client_tier', 'or' => '(' . implode(',', $or) . ')', 'limit' => '6']));
                $groups['clients'] = array_map(static fn (array $c): array => [
                    'id' => (string) $c['id'], 'label' => trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')) ?: (string) ($c['email'] ?? ''),
                    'sub' => ClientTier::label($c['type'] ?? null, $c['client_tier'] ?? null) . ((string) ($c['email'] ?? '') !== '' ? ' · ' . (string) $c['email'] : ''),
                ], $rows);
                $orgs = $db->select('organizations', ['select' => 'id,name,kind', 'name' => 'ilike.' . $like, 'limit' => '5']);
                $groups['orgs'] = array_map(static function (array $o): array {
                    $tier = self::cached('o', (string) $o['id'])['tier'];
                    return ['id' => (string) $o['id'], 'label' => (string) $o['name'], 'sub' => ($o['kind'] === 'partner' ? 'Partenaire' : 'Société') . ($tier !== '' ? ' · ' . ClientProfile::ORG_TIERS[$tier] : ''), 'kind' => (string) $o['kind']];
                }, $orgs);
            }
            if ($list) {
                $ref = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $q) ?? '');
                $rows = [];
                if (strlen($ref) >= 3) {
                    $rows = $db->select('enquiries', ['select' => 'public_reference,status,contact:contacts!enquiries_contact_id_fkey(first_name,last_name),details:enquiry_details!inner(service_date,service_time,origin,destination)', 'public_reference' => 'ilike.*' . $ref . '*', 'order' => 'created_at.desc', 'limit' => '5']);
                }
                if (count($rows) < 5) {
                    // Une adresse : « Vendôme », « Plaza Athénée »…
                    $more = $db->select('enquiries', ['select' => 'public_reference,status,contact:contacts!enquiries_contact_id_fkey(first_name,last_name),details:enquiry_details!inner(service_date,service_time,origin,destination)', 'details.or' => '(origin.ilike.' . $like . ',destination.ilike.' . $like . ')', 'order' => 'created_at.desc', 'limit' => (string) (5 - count($rows))]);
                    $rows = array_merge($rows, $more);
                }
                $groups['bookings'] = array_map(static function (array $r): array {
                    $d = $r['details'] ?? [];
                    $d = is_array($d) && array_is_list($d) ? ($d[0] ?? []) : $d;
                    $c = is_array($r['contact'] ?? null) ? $r['contact'] : [];
                    return ['ref' => (string) $r['public_reference'], 'label' => (string) $r['public_reference'] . ' · ' . trim((string) ($d['origin'] ?? '') . ' → ' . (string) ($d['destination'] ?? ''), ' →'),
                        'sub' => trim(trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')) . ' · ' . ClientProfile::frDate((string) ($d['service_date'] ?? '')) . ' ' . substr((string) ($d['service_time'] ?? ''), 0, 5), ' ·')];
                }, array_slice($rows, 0, 5));
            }
        } catch (\Throwable $e) {
            Logger::error('Recherche Console', ['error' => $e->getMessage()]);
        }
        if (current_user_can(Roles::MANAGE) || current_user_can('fcp_view_drivers') || current_user_can(Roles::DISPATCH)) {
            $n = mb_strtolower(remove_accents($q));
            $groups['drivers'] = array_values(array_map(static fn (array $d): array => ['id' => (string) $d['id'], 'label' => (string) $d['name'], 'sub' => trim((string) ($d['vehicle'] ?? '') . ' · ' . (string) ($d['plate'] ?? ''), ' ·')],
                array_slice(array_filter(Chauffeurs::all(), static fn (array $d): bool => str_contains(mb_strtolower(remove_accents((string) $d['name'])), $n) || str_contains(str_replace(['-', ' '], '', mb_strtolower((string) ($d['plate'] ?? ''))), str_replace(['-', ' '], '', $n)) || str_contains(preg_replace('/\D/', '', (string) ($d['phone'] ?? '')) ?? '', preg_replace('/\D/', '', $q) ?: '§')), 0, 5)));
        }
        return $this->out(['ok' => true, 'groups' => array_filter($groups)], 200);
    }

    // ---------- Aujourd'hui : à traiter et alertes ----------

    public function digest(WP_REST_Request $req): WP_REST_Response
    {
        $today = wp_date('Y-m-d');
        $alerts = [];
        $todo = ['today' => 0, 'done' => 0, 'live' => 0, 'nodriver' => 0, 'nextNoDriver' => '', 'unpaid' => 0, 'unpaidCents' => 0, 'new' => 0, 'oldestNew' => 0];
        $repo = new ConsoleRepository(new SupabaseClient($this->config));
        try {
            $rows = $repo->between($today, gmdate('Y-m-d', (int) strtotime($today . ' +1 day')));
            $now = (string) wp_date('H:i');
            foreach ($rows as $r) {
                $st = (string) ($r['status'] ?? '');
                if (in_array($st, ['rejected', 'expired'], true)) {
                    continue;
                }
                $d = $r['details'] ?? [];
                $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
                $date = (string) ($d['service_date'] ?? '');
                $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
                $ride = (string) ($flex['ride']['status'] ?? '');
                $paid = 0;
                foreach ($r['payments'] ?? [] as $p) {
                    if (($p['status'] ?? '') === 'paid') {
                        $paid += (int) ($p['amount_cents'] ?? 0);
                    }
                }
                if ($date === $today) {
                    $todo['today']++;
                    if ($ride === 'done' || $st === 'closed') {
                        $todo['done']++;
                    } elseif ($ride !== '') {
                        $todo['live']++;
                    }
                }
                $upcoming = $date > $today || $time >= $now;
                if ($upcoming && in_array($st, ['accepted', 'quote_sent', 'qualified', 'new'], true) && empty($flex['dispatch']) && $ride === '') {
                    $todo['nodriver']++;
                    $at = $date . ' ' . $time;
                    if ($todo['nextNoDriver'] === '' || $at < $todo['nextNoDriver']) {
                        $todo['nextNoDriver'] = $at;
                    }
                }
                // Montant indicatif de la course (« Total indicatif : 1 280 € » dans la demande).
                $due = preg_match('/Total indicatif\s*:\s*([\d\s\x{202F}\x{00A0}.,]+)/u', (string) ($d['notes'] ?? ''), $tm) ? (int) round((float) str_replace([',', ' ', "\u{202F}", "\u{00A0}"], ['.', '', '', ''], trim($tm[1])) * 100) : 0;
                if ($upcoming && $paid === 0 && in_array($st, ['quote_sent', 'accepted'], true) && empty($r['organization_id'])) {
                    $todo['unpaid']++;
                    $todo['unpaidCents'] += max(0, $due);
                }
                // Vol en retard : arrivée annoncée après la prise en charge réservée.
                $fn = (string) ($d['flight_number'] ?? '');
                if ($fn !== '' && $upcoming && $date === $today && count($alerts) < 20) {
                    $alert = $this->flightAlert($fn, $date, $time, (string) $r['public_reference'], trim((string) ($r['contact']['first_name'] ?? '') . ' ' . (string) ($r['contact']['last_name'] ?? '')));
                    if ($alert !== null) {
                        $alerts[] = $alert;
                    }
                }
            }
            $recent = $repo->recent(120);
            foreach ($recent as $r) {
                if ((string) ($r['status'] ?? '') === 'new') {
                    $todo['new']++;
                    $age = (int) round((time() - (int) strtotime((string) ($r['created_at'] ?? 'now'))) / 60);
                    $todo['oldestNew'] = max($todo['oldestNew'], $age);
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Aujourd’hui : lecture impossible', ['error' => $e->getMessage()]);
        }
        if (!self::money()) {
            $todo['unpaidCents'] = null;
        }

        // Documents des chauffeurs : expirés (bloquant) ou bientôt expirés.
        foreach (Chauffeurs::all() as $c) {
            $chk = DriverDossier::check(is_array($c['dossier'] ?? null) ? $c['dossier'] : []);
            foreach ($chk['expired'] as $doc) {
                $alerts[] = ['level' => 'red', 'kind' => 'driver', 'id' => (string) $c['id'], 'title' => $doc . ' de ' . $c['name'] . ' expiré', 'sub' => 'Chauffeur · affectations bloquées', 'action' => 'Ouvrir sa fiche'];
            }
            foreach ($chk['soon'] as $s) {
                $days = (int) round((strtotime($s['date']) - strtotime($today)) / 86400);
                $alerts[] = ['level' => 'gold', 'kind' => 'driver', 'id' => (string) $c['id'], 'title' => $s['doc'] . ' de ' . $c['name'] . ' expire ' . ($days <= 0 ? 'aujourd’hui' : 'dans ' . $days . ' jour' . ($days > 1 ? 's' : '')), 'sub' => 'Chauffeur · document à renouveler', 'action' => 'Demander le document'];
            }
        }

        // Clients : bons clients silencieux, anniversaires et dates importantes de la semaine.
        if (current_user_can(Roles::MANAGE) || current_user_can(ClientAccounts::VIEW)) {
            try {
                $ins = (new ClientInsights($this->config))->all();
                $db = new SupabaseClient($this->config);
                $quietC = array_slice(array_keys(array_filter($ins['c'], static fn ($s) => $s['quiet'])), 0, 6);
                $quietO = array_slice(array_keys(array_filter($ins['o'], static fn ($s) => $s['quiet'])), 0, 6);
                $names = [];
                if ($quietC !== []) {
                    foreach (\FCP\Horizon\Application\AccountEraser::withoutErased($db->select('contacts', ['id' => 'in.(' . implode(',', $quietC) . ')', 'select' => 'id,first_name,last_name,client_tier'])) as $c) {
                        $names['c'][(string) $c['id']] = [trim((string) $c['first_name'] . ' ' . (string) $c['last_name']), ClientTier::TIERS[ClientTier::tier($c['client_tier'] ?? null)][0]];
                    }
                }
                if ($quietO !== []) {
                    foreach ($db->select('organizations', ['id' => 'in.(' . implode(',', $quietO) . ')', 'select' => 'id,name']) as $o) {
                        $names['o'][(string) $o['id']] = [(string) $o['name'], 'Société'];
                    }
                }
                foreach (['c' => $quietC, 'o' => $quietO] as $g => $ids) {
                    foreach ($ids as $id) {
                        if (!isset($names[$g][$id])) {
                            continue;
                        }
                        $s = $ins[$g][$id];
                        $weeks = (int) round($s['gap'] / 7);
                        $alerts[] = ['level' => 'navy', 'kind' => $g === 'o' ? 'org' : 'client', 'id' => $id, 'title' => $names[$g][$id][0] . ' n’a pas réservé depuis ' . ($weeks >= 2 ? $weeks . ' semaines' : $s['gap'] . ' jours'),
                            'sub' => $names[$g][$id][1] . ' · d’habitude une course tous les ' . $s['every'] . ' jours', 'action' => 'Prendre des nouvelles'];
                    }
                }
                $rows = \FCP\Horizon\Application\AccountEraser::withoutErased($db->select('contacts', ['select' => 'id,first_name,last_name,important_dates,client_tier', 'important_dates' => 'not.is.null', 'limit' => '1000']));
                foreach ($rows as $c) {
                    $name = trim((string) $c['first_name'] . ' ' . (string) $c['last_name']);
                    $list = ClientPreferences::normalizeDates($c['important_dates'] ?? []);
                    $bd = self::cached('c', (string) $c['id'])['birthday'];
                    if ($bd !== '') {
                        $list[] = ['label' => 'Anniversaire', 'date' => $bd];
                    }
                    foreach ($list as $dt) {
                        $n = ClientProfile::daysUntil($dt['date'], $today);
                        if ($n !== null && $n <= 7) {
                            $alerts[] = ['level' => 'gold', 'kind' => 'client', 'id' => (string) $c['id'], 'title' => $dt['label'] . ' de ' . $name . ($n === 0 ? ' aujourd’hui' : ($n === 1 ? ' demain' : ' dans ' . $n . ' jours')),
                                'sub' => ClientTier::label('individual', $c['client_tier'] ?? null) . ' · ' . ClientProfile::dayMonth($dt['date']), 'action' => 'Préparer une attention'];
                        }
                    }
                }
            } catch (\Throwable $e) {
                Logger::error('Alertes clients indisponibles', ['error' => $e->getMessage()]);
            }
        }
        if (current_user_can(Roles::MANAGE) || current_user_can(ClientAccounts::VIEW)) {
            $alerts = array_merge($alerts, \FCP\Horizon\Application\AbandonedBooking::alerts(self::money()));
        }
        $rank = ['red' => 0, 'gold' => 1, 'navy' => 2];
        usort($alerts, static fn ($a, $b) => ($rank[$a['level']] ?? 3) <=> ($rank[$b['level']] ?? 3));
        return $this->out(['ok' => true, 'todo' => $todo, 'alerts' => array_slice($alerts, 0, 30), 'flights' => (new AeroDataBoxClient($this->config))->configured()], 200);
    }

    /** @return array<string,string>|null */
    private function flightAlert(string $fn, string $date, string $time, string $ref, string $client): ?array
    {
        $f = FlightNumber::parse($fn);
        $api = new AeroDataBoxClient($this->config);
        if ($f === null || $time === '' || !$api->configured()) {
            return null;
        }
        $legs = $api->lookup($f, $date) ?? [];
        foreach ($legs as $leg) {
            $arr = (string) $leg->arrLocal;
            if (!preg_match('/(\d{4}-\d{2}-\d{2})[ T](\d{2}):(\d{2})/', $arr, $m)) {
                continue;
            }
            $land = strtotime($m[1] . ' ' . $m[2] . ':' . $m[3]);
            $pick = strtotime($date . ' ' . $time);
            $late = (int) round(($land - $pick) / 60);
            if (stripos((string) $leg->status, 'cancel') !== false) {
                return ['level' => 'red', 'kind' => 'booking', 'id' => $ref, 'title' => 'Vol ' . $f->compact() . ' annulé', 'sub' => 'Course de ' . $client . ' · ' . $time, 'action' => 'Ouvrir la course'];
            }
            if ($late >= 20) {
                return ['level' => 'red', 'kind' => 'booking', 'id' => $ref, 'title' => 'Vol ' . $f->compact() . ' en retard : arrivée annoncée ' . $m[2] . ':' . $m[3], 'sub' => 'Course de ' . $client . ' · prise en charge prévue ' . $time . ' (+' . $late . ' min)', 'action' => 'Décaler la prise en charge'];
            }
        }
        return null;
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
