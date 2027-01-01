<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Data\SupabaseGateway;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Programmes en marque blanche : un événement (Fashion Week, séminaire, mariage) ou un service permanent
 * (les clients d'un hôtel, les dirigeants d'une société), rattaché à un compte entreprise ou partenaire.
 *
 *  - Marque blanche du compte : nom affiché, logo, couleurs. Un programme peut la reprendre ou avoir la sienne.
 *  - Invités : chacun reçoit un lien personnel vers son application, aux couleurs du client (page /invite).
 *  - Plan de mission : collé depuis un tableur, il devient des courses que la Maison valide et affecte comme les autres.
 *  - Coordinateur (assistante, travel manager, direction d'hôtel) : dans Mon espace, la carte des véhicules
 *    du programme et le statut de chaque invité, en direct.
 *
 * Les programmes et les marques sont gardés dans WordPress ; les courses restent dans Horizon (Supabase),
 * marquées dans flexible_json : program, guest.
 */
final class Programs
{
    private const NS = 'fcp/v1';
    private const OPT = 'fcp_programs';
    private const BRANDS = 'fcp_brands';
    public const PATH = '/invite';
    private const ACTIVE = ['en_route', 'on_site', 'on_board'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
        add_action('init', [$this, 'serve'], 1);
    }

    public function routes(): void
    {
        $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can('fcp_view_clients') || current_user_can('fcp_view_partners');
        $edit = static fn (): bool => current_user_can(Roles::MANAGE) || (current_user_can(Roles::CREATE) && (current_user_can('fcp_view_clients') || current_user_can('fcp_view_partners')));
        $open = '__return_true';
        register_rest_route(self::NS, '/console/programs', ['methods' => 'GET', 'callback' => [$this, 'consoleList'], 'permission_callback' => $view]);
        register_rest_route(self::NS, '/console/programs', ['methods' => 'POST', 'callback' => [$this, 'consoleSave'], 'permission_callback' => $edit]);
        register_rest_route(self::NS, '/console/program', ['methods' => 'GET', 'callback' => [$this, 'consoleOne'], 'permission_callback' => $view]);
        register_rest_route(self::NS, '/guest', ['methods' => 'GET', 'callback' => [$this, 'guestData'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/guest/push', ['methods' => 'GET,POST', 'callback' => [$this, 'guestPush'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/guest/manifest', ['methods' => 'GET', 'callback' => [$this, 'guestManifest'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/guest/chat', ['methods' => 'GET', 'callback' => [$this, 'guestChat'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/guest/chat', ['methods' => 'POST', 'callback' => [$this, 'guestChatPost'], 'permission_callback' => $open]);
    }

    /* ---------- Données ---------- */

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $l = get_option(self::OPT);
        return is_array($l) ? array_values($l) : [];
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $p) {
            if ($p['id'] === $id) {
                return $p;
            }
        }
        return null;
    }

    /** @param array<string,mixed> $p */
    private static function put(array $p): void
    {
        $list = array_values(array_filter(self::all(), static fn (array $x): bool => $x['id'] !== $p['id']));
        $list[] = $p;
        update_option(self::OPT, $list, false);
    }

    /** Marque blanche d'un compte, et son adresse (l'hôtel, le siège) proposée d'office au départ des courses. @return array{name:string,logo:string,primary:string,accent:string,on:bool,address:string} */
    public static function brand(string $org): array
    {
        $all = get_option(self::BRANDS);
        $b = is_array($all) && isset($all[$org]) && is_array($all[$org]) ? $all[$org] : [];
        return ['name' => (string) ($b['name'] ?? ''), 'logo' => (string) ($b['logo'] ?? ''), 'primary' => self::hex($b['primary'] ?? '', '#0B1F3A'),
            'accent' => self::hex($b['accent'] ?? '', '#C6A15B'), 'on' => !empty($b['on']), 'address' => (string) ($b['address'] ?? ''),
            'icon' => is_array($b['icon'] ?? null) ? $b['icon'] : [], 'scale' => max(50, min(200, (int) ($b['scale'] ?? 100))), 'clean' => !empty($b['clean'])];
    }

    /** Marque appliquée à un programme : la sienne si elle est renseignée, sinon celle du compte, sinon la Maison. @param array<string,mixed> $p */
    public static function brandOf(array $p): array
    {
        $acc = self::brand((string) $p['org']);
        $own = is_array($p['brand'] ?? null) ? $p['brand'] : [];
        $name = (string) ($own['name'] ?? '') ?: ($acc['on'] ? $acc['name'] : '');
        return [
            'name'    => $name !== '' ? $name : 'French Class Prestige',
            'logo'    => (string) ($own['logo'] ?? '') ?: ($acc['on'] ? $acc['logo'] : ''),
            'primary' => self::hex($own['primary'] ?? '', $acc['on'] ? $acc['primary'] : '#0B1F3A'),
            'accent'  => self::hex($own['accent'] ?? '', $acc['on'] ? $acc['accent'] : '#C6A15B'),
            'scale'   => $acc['scale'],
            'white'   => $name !== '',
        ];
    }

    /**
     * Marque d'une course : celle de son programme, sinon celle du compte (si la marque blanche est active).
     * null = la course reste à la marque de la Maison.
     * @param array<string,mixed> $row @return array{name:string,logo:string,primary:string,accent:string}|null
     */
    public static function brandForRow(array $row): ?array
    {
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        if (!empty($flex['program']) && ($p = self::find((string) $flex['program'])) !== null) {
            $b = self::brandOf($p);
            return $b['white'] ? ['name' => $b['name'], 'logo' => $b['logo'], 'primary' => $b['primary'], 'accent' => $b['accent'], 'scale' => $b['scale']] : null;
        }
        $org = (string) ($row['organization_id'] ?? '');
        if ($org === '') {
            return null;
        }
        $b = self::brand($org);
        return $b['on'] ? ['name' => $b['name'], 'logo' => $b['logo'], 'primary' => $b['primary'], 'accent' => $b['accent'], 'scale' => $b['scale']] : null;
    }

    /** Icônes 180, 192 et 512 px (logo centré sur la couleur principale). @return array<string,string> */
    private static function makeIcons(string $org, string $logo, string $primary): array
    {
        $path = self::logoPath($logo);
        if ($path === '' || !function_exists('imagecreatefromstring')) {
            return [];
        }
        $src = @imagecreatefromstring((string) file_get_contents($path));
        if ($src === false) {
            return [];
        }
        $n = hexdec(ltrim($primary, '#'));
        $out = [];
        $up = wp_upload_dir();
        $dir = trailingslashit((string) $up['basedir']) . 'fcp-brand';
        wp_mkdir_p($dir);
        foreach ([180, 192, 512] as $size) {
            $im = imagecreatetruecolor($size, $size);
            imagefill($im, 0, 0, imagecolorallocate($im, ($n >> 16) & 255, ($n >> 8) & 255, $n & 255));
            imagealphablending($im, true);
            $sw = imagesx($src);
            $sh = imagesy($src);
            $box = (int) round($size * 0.62); // marge : l'icône reste lisible même découpée en cercle
            $k = min($box / max(1, $sw), $box / max(1, $sh));
            $w = (int) round($sw * $k);
            $h = (int) round($sh * $k);
            imagecopyresampled($im, $src, (int) (($size - $w) / 2), (int) (($size - $h) / 2), 0, 0, $w, $h, $sw, $sh);
            $file = 'icon-' . substr(md5($org), 0, 10) . '-' . $size . '-' . time() . '.png';
            imagepng($im, $dir . '/' . $file);
            $out[(string) $size] = trailingslashit((string) $up['baseurl']) . 'fcp-brand/' . $file;
        }
        return $out;
    }

    /** Fichier local d'un logo envoyé dans les médias (pour la pancarte PDF). */
    public static function logoPath(string $url): string
    {
        $up = wp_upload_dir();
        if ($url === '' || !str_starts_with($url, (string) $up['baseurl'])) {
            return '';
        }
        $path = (string) $up['basedir'] . substr($url, strlen((string) $up['baseurl']));
        return is_file($path) ? $path : '';
    }

    private static function hex(mixed $v, string $fallback): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $v) ? strtoupper((string) $v) : $fallback;
    }

    /**
     * Coordinateurs de la Maison sur l'événement, un ou plusieurs : prénom, rôle facultatif, WhatsApp.
     * Sans numéro : celui de la Maison. Aucun coordinateur : la Maison elle-même.
     * @param array<string,mixed> $p @return array<int,array{name:string,role:string,wa:string}>
     */
    public static function leads(array $p, string $house): array
    {
        $house = preg_replace('/\D/', '', $house) ?? '';
        $out = [];
        foreach ((array) ($p['leads'] ?? []) as $l) {
            if (is_array($l) && (string) ($l['name'] ?? '') !== '') {
                $own = preg_replace('/\D/', '', (string) ($l['phone'] ?? '')) ?? '';
                $out[] = ['name' => (string) $l['name'], 'role' => (string) ($l['role'] ?? ''), 'wa' => $own !== '' ? $own : $house];
            }
        }
        return $out !== [] ? $out : [['name' => '', 'role' => '', 'wa' => $house]];
    }

    /** Carte avec la position du chauffeur, au choix pour chaque événement. Éteinte par défaut. @param array<string,mixed> $p @param 'guest'|'agency' $who */
    public static function mapFor(array $p, string $who): bool
    {
        return !empty($p['map'][$who]);
    }

    /** Chauffeurs gardés en réserve ce jour-là sur un événement : le dispatch automatique ne leur propose rien d'autre. @return array<int,string> */
    public static function reservedOn(string $date): array
    {
        $ids = [];
        foreach (self::all() as $p) {
            $start = (string) ($p['start'] ?? '');
            $end = (string) ($p['end'] ?? '') ?: $start;
            if (empty($p['archived']) && $start !== '' && $date >= $start && $date <= $end) {
                $ids = array_merge($ids, array_map('strval', (array) ($p['backups'] ?? [])));
            }
        }
        return array_values(array_unique($ids));
    }

    /** Programme et invité d'une course. @param array<string,mixed> $row @return array{0:array<string,mixed>,1:array<string,mixed>}|null */
    public static function guestOfRow(array $row): ?array
    {
        $f = $row['details']['flexible_json'] ?? [];
        $p = is_array($f) && !empty($f['program']) ? self::find((string) $f['program']) : null;
        foreach ($p['guests'] ?? [] as $g) {
            if ($g['id'] === (string) ($f['guest'] ?? '')) {
                return [$p, $g];
            }
        }
        return null;
    }

    /** Icône du compte (notifications, écran d'accueil), vide si la marque blanche n'en a pas. @param array<string,mixed> $p */
    public static function iconOf(array $p, string $size = '192'): string
    {
        $b = self::brand((string) $p['org']);
        return $b['on'] ? (string) ($b['icon'][$size] ?? '') : '';
    }

    public static function guestLink(array $p, array $g): string
    {
        return add_query_arg(['p' => $p['id'], 'g' => $g['token']], home_url(self::PATH . '/'));
    }

    /** Programmes d'un compte, du plus récent au plus ancien. @return array<int,array<string,mixed>> */
    public static function ofOrg(string $org): array
    {
        $l = array_values(array_filter(self::all(), static fn (array $p): bool => (string) $p['org'] === $org && empty($p['archived'])));
        usort($l, static fn (array $a, array $b): int => strcmp((string) ($b['start'] ?? ''), (string) ($a['start'] ?? '')));
        return $l;
    }

    /** Courses d'un programme, avec statut, chauffeur et position en direct. @return array<int,array<string,mixed>> */
    public function rides(array $p, bool $withPositions, string $lang = 'fr'): array
    {
        try {
            $rows = (new SupabaseClient($this->config))->select('enquiry_details', [
                'flexible_json->>program' => 'eq.' . $p['id'],
                'select' => 'service_date,service_time,origin,destination,flight_number,train_number,passengers,duration_hours,flexible_json,enquiry:enquiries(public_reference,status)',
                'order'  => 'service_date.asc,service_time.asc',
                'limit'  => '1000',
            ]);
        } catch (\Throwable $e) {
            Logger::error('Courses du programme illisibles', ['error' => $e->getMessage()]);
            return [];
        }
        $live = $withPositions ? AutoDispatch::live() : [];
        $today = wp_date('Y-m-d');
        $out = [];
        foreach ($rows as $r) {
            $e = is_array($r['enquiry'] ?? null) ? $r['enquiry'] : [];
            $st = (string) ($e['status'] ?? '');
            if (in_array($st, ['rejected', 'expired'], true)) {
                continue;
            }
            $f = is_array($r['flexible_json'] ?? null) ? $r['flexible_json'] : [];
            $ride = is_array($f['ride'] ?? null) ? $f['ride'] : [];
            $rs = RideStatus::isValid((string) ($ride['status'] ?? '')) ? (string) $ride['status'] : '';
            $wait = $rs === 'on_board' && !empty($ride['standby']); // mise à disposition : déposé, le chauffeur reste disponible
            $d = is_array($f['dispatch'] ?? null) ? $f['dispatch'] : [];
            $drv = (string) ($d['driver_id'] ?? '');
            $pos = null;
            $date = (string) ($r['service_date'] ?? '');
            if ($withPositions && $drv !== '' && $date === $today && in_array($rs, self::ACTIVE, true)) {
                $s = $live[$drv] ?? null;
                if (is_array($s) && !empty($s['on']) && $s['lat'] !== null && (int) ($s['pos_at'] ?? 0) > time() - 15 * MINUTE_IN_SECONDS) {
                    $pos = ['lat' => (float) $s['lat'], 'lng' => (float) $s['lng'], 'at' => wp_date('H:i', (int) $s['pos_at'])];
                }
            }
            $c = $drv !== '' ? Chauffeurs::find($drv) : null;
            $out[] = [
                'ref'      => (string) ($e['public_reference'] ?? ''),
                'guest'    => (string) ($f['guest'] ?? ''),
                'date'     => $date,
                'time'     => substr((string) ($r['service_time'] ?? ''), 0, 5),
                'origin'   => (string) ($r['origin'] ?? ''),
                'dest'     => (string) ($r['destination'] ?? ''),
                'flight'   => (string) ($r['flight_number'] ?? ''),
                'pax'      => (int) ($r['passengers'] ?? 0),
                'hours'    => (float) ($r['duration_hours'] ?? 0),
                'state'    => $wait ? 'standby' : ($rs !== '' ? $rs : ($drv !== '' && in_array($st, ['accepted', 'mission', 'closed'], true) ? 'assigned' : ($st === 'closed' ? 'done' : 'planned'))),
                'label'    => $wait ? ($lang === 'en' ? 'Your chauffeur is at your disposal' : 'Votre chauffeur est à votre disposition') : ($rs !== '' ? RideStatus::label($rs, $lang) : ($drv !== '' ? ($lang === 'en' ? 'Chauffeur confirmed' : 'Chauffeur confirmé') : ($lang === 'en' ? 'Being arranged' : 'En préparation'))),
                'chauffeur'=> $drv !== '' ? ['name' => (string) strtok((string) ($d['name'] ?? ''), ' '), 'vehicle' => (string) ($d['vehicle'] ?? ''), 'plate' => (string) ($d['plate'] ?? ''),
                    'lang' => $c !== null ? (string) ($c['lang'] ?? 'fr') : 'fr'] : null,
                'pos'      => $pos,
                'driver'   => $drv, // Console seulement : retiré pour l'invité et l'agence
                // Messagerie de l'invité : ouverte ou non, et nombre de messages reçus (pour signaler les nouveaux).
                'chat'     => self::chatOpen(['status' => $st, 'details' => $r])
                    ? ['open' => true, 'n' => count(array_filter((array) ($f['chat']['msgs'] ?? []), static fn ($m): bool => is_array($m) && ($m['from'] ?? '') !== 'client'))] : null,
            ];
        }
        return $out;
    }

    /* ---------- Console ---------- */

    public function consoleList(WP_REST_Request $req): WP_REST_Response
    {
        $org = (string) $req->get_param('org');
        if (!preg_match('/^[0-9a-f-]{36}$/', $org)) {
            return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
        }
        $items = array_map(static fn (array $p): array => [
            'id' => $p['id'], 'name' => $p['name'], 'start' => $p['start'] ?? '', 'end' => $p['end'] ?? '', 'guests' => count($p['guests'] ?? []), 'coord' => $p['coord'] ?? '',
        ], self::ofOrg($org));
        return $this->out(['ok' => true, 'brand' => self::brand($org), 'items' => $items], 200);
    }

    public function consoleOne(WP_REST_Request $req): WP_REST_Response
    {
        $p = self::find((string) $req->get_param('id'));
        if ($p === null) {
            return $this->out(['ok' => false, 'message' => 'Programme introuvable.'], 404);
        }
        $guests = array_map(static fn (array $g): array => $g + ['link' => self::guestLink($p, $g)], $p['guests'] ?? []);
        return $this->out(['ok' => true, 'program' => ['id' => $p['id'], 'org' => $p['org'], 'name' => $p['name'], 'start' => $p['start'] ?? '', 'end' => $p['end'] ?? '',
            'coord' => $p['coord'] ?? '', 'leads' => $p['leads'] ?? [], 'backups' => $p['backups'] ?? [], 'map' => ['guest' => self::mapFor($p, 'guest'), 'agency' => self::mapFor($p, 'agency')], 'note' => $p['note'] ?? '', 'brand' => $p['brand'] ?? [], 'guests' => $guests],
            'applied' => self::brandOf($p), 'accountBrand' => self::brand((string) $p['org']), 'rides' => $this->rides($p, true),
            'drivers' => array_values(array_map(static fn (array $c): array => ['id' => $c['id'], 'name' => $c['name'], 'vehicle' => $c['vehicle'] ?? '', 'phone' => $c['phone'] ?? ''], array_filter(Chauffeurs::all(), static fn (array $c): bool => !empty($c['active']) || in_array($c['id'], $p['backups'] ?? [], true))))], 200);
    }

    /**
     * POST { action, ... }
     *  - brand : org, name, primary, accent, on, logo (URL) | logo_data (image en base64)
     *  - create : org, name, start, end, coord (contact du coordinateur)
     *  - update : id, name, start, end, coord, note, brand{name,primary,accent,logo}
     *  - guests : id, text (une ligne par invité : Prénom Nom ; téléphone ; e-mail ; langue)
     *  - guest_remove : id, guest
     *  - plan : id, text (une ligne par course), dry (aperçu sans créer)
     *  - archive : id
     */
    public function consoleSave(WP_REST_Request $req): WP_REST_Response
    {
        $t = static fn (string $k, int $n = 120): string => trim(mb_substr(sanitize_text_field((string) $req->get_param($k)), 0, $n));
        $action = $t('action', 20);
        try {
            if ($action === 'brand') {
                $org = $t('org', 36);
                if (!preg_match('/^[0-9a-f-]{36}$/', $org)) {
                    return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                }
                $b = self::brand($org);
                $logo = $req->get_param('logo_data') ? $this->storeLogo($org, (string) $req->get_param('logo_data')) : ($req->has_param('logo') ? esc_url_raw($t('logo', 400)) : $b['logo']);
                if (!$req->get_param('logo_data') && $logo !== '' && !$b['clean'] && ($path = self::logoPath($logo)) !== '' && ($c = self::cleanLogo((string) file_get_contents($path))) !== null) {
                    // Logo envoyé avant le recadrage automatique : on le recadre une fois.
                    $up = wp_upload_bits('fcp-brand-' . substr(md5($org), 0, 8) . '-' . time() . '.png', null, $c);
                    if (empty($up['error'])) {
                        $logo = (string) $up['url'];
                    }
                }
                $all = get_option(self::BRANDS);
                $all = is_array($all) ? $all : [];
                $primary = self::hex($t('primary', 7), '#0B1F3A');
                $all[$org] = ['name' => $t('name', 80), 'logo' => $logo, 'primary' => $primary, 'accent' => self::hex($t('accent', 7), '#C6A15B'), 'on' => (bool) $req->get_param('on'),
                    'address' => $req->has_param('address') ? $t('address', 200) : $b['address'],
                    // Icône de l'application installée sur le téléphone : le logo du client sur sa couleur.
                    'icon' => ($logo !== $b['logo'] || $primary !== $b['primary'] || $b['icon'] === []) ? self::makeIcons($org, $logo, $primary) : $b['icon'],
                    'scale' => max(50, min(200, (int) ($req->get_param('scale') ?: $b['scale']))), 'clean' => true];
                update_option(self::BRANDS, $all, false);
                return $this->out(['ok' => true, 'brand' => self::brand($org)], 200);
            }
            if ($action === 'create') {
                $org = $t('org', 36);
                $name = $t('name', 100);
                if (!preg_match('/^[0-9a-f-]{36}$/', $org) || mb_strlen($name) < 2) {
                    return $this->out(['ok' => false, 'message' => 'Donnez un nom au programme.'], 422);
                }
                $p = ['id' => 'pg' . strtolower(wp_generate_password(10, false)), 'org' => $org, 'name' => $name, 'start' => self::day($t('start', 10)), 'end' => self::day($t('end', 10)),
                    'coord' => preg_match('/^[0-9a-f-]{36}$/', $t('coord', 36)) ? $t('coord', 36) : '', 'guests' => [], 'brand' => [], 'note' => '', 'created' => gmdate('c'), 'by' => wp_get_current_user()->display_name];
                self::put($p);
                return $this->out(['ok' => true, 'id' => $p['id']], 200);
            }
            $p = self::find($t('id', 20));
            if ($p === null) {
                return $this->out(['ok' => false, 'message' => 'Programme introuvable.'], 404);
            }
            switch ($action) {
                case 'update':
                    foreach (['name' => 100, 'note' => 600] as $k => $n) {
                        if ($req->has_param($k)) {
                            $p[$k] = $t($k, $n);
                        }
                    }
                    foreach (['start', 'end'] as $k) {
                        if ($req->has_param($k)) {
                            $p[$k] = self::day($t($k, 10));
                        }
                    }
                    if ($req->has_param('coord')) {
                        $p['coord'] = preg_match('/^[0-9a-f-]{36}$/', $t('coord', 36)) ? $t('coord', 36) : '';
                    }
                    if (is_array($req->get_param('map'))) {
                        $p['map'] = ['guest' => !empty($req->get_param('map')['guest']), 'agency' => !empty($req->get_param('map')['agency'])];
                    }
                    if (is_array($req->get_param('backups'))) {
                        $p['backups'] = array_values(array_unique(array_filter(array_map('strval', array_slice($req->get_param('backups'), 0, 20)), static fn (string $id): bool => Chauffeurs::find($id) !== null)));
                    }
                    if (is_array($req->get_param('leads'))) {
                        $p['leads'] = [];
                        foreach (array_slice($req->get_param('leads'), 0, 8) as $l) {
                            $c = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) (is_array($l) ? ($l[$k] ?? '') : '')), 0, $n));
                            $raw = $c('phone', 30);
                            $tel = (preg_match('/^(\+|00)/', $raw) ? '+' : '') . preg_replace('/^00/', '', preg_replace('/\D/', '', $raw) ?? '');
                            if ($c('name', 60) === '' && $tel === '') {
                                continue; // ligne laissée vide
                            }
                            if ($c('name', 60) === '') {
                                return $this->out(['ok' => false, 'message' => 'Donnez un prénom à chaque coordinateur.'], 422);
                            }
                            if ($tel !== '' && (!str_starts_with($tel, '+') || strlen($tel) < 9)) {
                                return $this->out(['ok' => false, 'message' => 'Numéro de ' . $c('name', 60) . ' : écrivez-le avec l’indicatif, par exemple +33 6 12 34 56 78.'], 422);
                            }
                            $p['leads'][] = ['name' => $c('name', 60), 'role' => $c('role', 40), 'phone' => $tel];
                        }
                    }
                    $b = $req->get_param('brand');
                    if (is_array($b)) {
                        $logo = !empty($b['logo_data']) ? $this->storeLogo((string) $p['org'], (string) $b['logo_data']) : esc_url_raw((string) ($b['logo'] ?? ($p['brand']['logo'] ?? '')));
                        $p['brand'] = ['name' => trim(mb_substr(sanitize_text_field((string) ($b['name'] ?? '')), 0, 80)), 'logo' => $logo,
                            'primary' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($b['primary'] ?? '')) ? (string) $b['primary'] : '', 'accent' => preg_match('/^#[0-9A-Fa-f]{6}$/', (string) ($b['accent'] ?? '')) ? (string) $b['accent'] : ''];
                    }
                    break;
                case 'guests':
                    $added = 0;
                    foreach (self::lines((string) $req->get_param('text')) as $cols) {
                        $g = self::guestFrom($cols);
                        if ($g === null) {
                            continue;
                        }
                        $p['guests'][] = $g;
                        $added++;
                    }
                    self::put($p);
                    return $this->out(['ok' => true, 'added' => $added], 200);
                case 'guest_remove':
                    $p['guests'] = array_values(array_filter($p['guests'] ?? [], static fn (array $g): bool => $g['id'] !== (string) $req->get_param('guest')));
                    break;
                case 'archive':
                    $p['archived'] = true;
                    break;
                case 'plan':
                    return $this->plan($p, (string) $req->get_param('text'), (bool) $req->get_param('dry'));
                default:
                    return $this->out(['ok' => false, 'message' => 'Action inconnue.'], 422);
            }
            self::put($p);
            return $this->out(['ok' => true], 200);
        } catch (\Throwable $e) {
            Logger::error('Programme non enregistré', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Enregistrement impossible. Réessayez.'], 503);
        }
    }

    private static function day(string $v): string
    {
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $v, $m)) {
            $v = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
    }

    /** Lignes collées depuis un tableur (tabulations, points-virgules ou virgules). @return array<int,array<int,string>> */
    private static function lines(string $text): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', mb_substr($text, 0, 60000)) ?: [] as $l) {
            $l = trim($l);
            if ($l === '') {
                continue;
            }
            $sep = str_contains($l, "\t") ? "\t" : (str_contains($l, ';') ? ';' : ',');
            $out[] = array_map(static fn ($c) => trim(sanitize_text_field((string) $c)), explode($sep, $l));
        }
        return array_slice($out, 0, 400);
    }

    /** @param array<int,string> $c Prénom Nom ; téléphone ; e-mail ; langue @return array<string,string>|null */
    private static function guestFrom(array $c): ?array
    {
        $name = $c[0] ?? '';
        if (mb_strlen($name) < 2 || preg_match('/^(nom|name|invit)/i', $name)) {
            return null;
        }
        $raw = $c[1] ?? '';
        $phone = (str_starts_with($raw, '+') ? '+' : '') . (preg_replace('/\D/', '', $raw) ?? '');
        $email = sanitize_email($c[2] ?? '');
        $parts = preg_split('/\s+/u', $name) ?: [$name];
        return ['id' => 'g' . strtolower(wp_generate_password(8, false)), 'token' => wp_generate_password(20, false), 'first' => (string) array_shift($parts), 'last' => implode(' ', $parts),
            'phone' => strlen(preg_replace('/\D/', '', $phone) ?? '') >= 8 ? $phone : '', 'email' => is_email($email) ? $email : '', 'lang' => Translator::lang($c[3] ?? '', 'fr')];
    }

    /**
     * Plan de mission : une ligne par course.
     *   date ; heure ; invité ; départ ; arrivée ; vol ou train ; passagers ; gamme (c, e, s, v) ; durée en heures (mise à disposition)
     * Un invité inconnu est ajouté au programme. Les courses sont créées « à confirmer » : la Maison fixe le tarif et affecte.
     */
    private function plan(array $p, string $text, bool $dry): WP_REST_Response
    {
        $rows = [];
        $errors = [];
        $home = self::brand((string) $p['org'])['address']; // l'hôtel ou le siège : départ ou arrivée laissé vide
        foreach (self::lines($text) as $n => $c) {
            $date = self::day($c[0] ?? '');
            $time = preg_match('/^(\d{1,2})[:h](\d{2})$/', str_replace(' ', '', $c[1] ?? ''), $m) ? sprintf('%02d:%02d', $m[1], $m[2]) : '';
            if ($date === '' && $n === 0) {
                continue; // ligne d'en-tête
            }
            $who = $c[2] ?? '';
            $from = ($c[3] ?? '') !== '' ? $c[3] : $home;
            $dur = trim($c[8] ?? '');
            $hours = (float) str_replace(',', '.', preg_replace('/\s*h.*$/i', '', $dur) ?? '');
            $to = ($c[4] ?? '') !== '' ? $c[4] : ($dur !== '' ? 'Mise à disposition' : ($from !== $home ? $home : ''));
            $line = ['n' => $n + 1, 'date' => $date, 'time' => $time, 'guest' => $who, 'origin' => $from, 'dest' => $to, 'travel' => $c[5] ?? '',
                'pax' => max(1, min(60, (int) ($c[6] ?? 1) ?: 1)), 'range' => in_array(strtolower($c[7] ?? ''), ['c', 'e', 's', 'v', 'w', 'p'], true) ? strtolower($c[7]) : 'e', 'hours' => $hours];
            $miss = [];
            if ($date === '') { $miss[] = 'date'; }
            if ($time === '') { $miss[] = 'heure'; }
            if (mb_strlen($who) < 2) { $miss[] = 'invité'; }
            if (mb_strlen($from) < 3) { $miss[] = 'départ'; }
            if ($dur !== '' && ($hours < 3 || $hours > 24)) { $miss[] = 'durée (de 3 à 24 heures)'; }
            if ($miss !== []) {
                $errors[] = 'Ligne ' . ($n + 1) . ' : ' . implode(', ', $miss) . ' à compléter';
                continue;
            }
            $rows[] = $line;
        }
        if ($dry || $errors !== []) {
            return $this->out(['ok' => $errors === [], 'preview' => $rows, 'errors' => $errors, 'message' => $errors !== [] ? 'Corrigez les lignes indiquées : rien n’a été créé.' : ''], $errors === [] ? 200 : 422);
        }
        $db = new SupabaseClient($this->config);
        $contacts = new ContactRepository($db);
        $coord = (string) ($p['coord'] ?? '');
        $made = [];
        foreach ($rows as $r) {
            $g = null;
            foreach ($p['guests'] as $x) {
                if (mb_strtolower(trim($x['first'] . ' ' . $x['last'])) === mb_strtolower($r['guest'])) {
                    $g = $x;
                }
            }
            if ($g === null) {
                $g = self::guestFrom([$r['guest']]);
                $p['guests'][] = $g;
            }
            $tripId = null;
            if ($g['email'] !== '' || $g['phone'] !== '') {
                try {
                    $tripId = $contacts->matchOrCreatePassenger(['first_name' => $g['first'], 'last_name' => $g['last'] !== '' ? $g['last'] : $g['first'], 'phone' => $g['phone'], 'email' => $g['email']], $g['lang']);
                } catch (\Throwable $e) {
                    $tripId = null;
                }
            }
            $owner = $tripId ?? ($coord !== '' ? $coord : null);
            if ($owner === null) {
                return $this->out(['ok' => false, 'message' => 'Choisissez le coordinateur du programme (ou donnez un téléphone à chaque invité) : la course doit être au nom de quelqu’un.', 'made' => $made], 422);
            }
            $isTrain = preg_match('/^\d{3,5}$/', $r['travel']) || stripos($r['travel'], 'tgv') !== false;
            $enquiry = [
                'category' => 'mobility', 'subcategory' => $r['hours'] > 0 ? 'hourly' : 'transfer', 'source' => 'console_partner', 'preferred_channel' => 'whatsapp', 'locale' => $g['lang'] === 'fr' ? 'fr' : 'en',
                'status' => 'qualified', 'organization_id' => $p['org'],
                'summary' => trim($r['origin'] . ($r['dest'] !== '' ? ' → ' . $r['dest'] : '') . ' · ' . $r['date'] . ' ' . $r['time'] . ' · ' . $p['name']),
            ];
            if ($tripId !== null && $coord !== '' && $coord !== $tripId) {
                $enquiry['booked_by_contact_id'] = $coord;
            }
            $guestName = trim($g['first'] . ' ' . $g['last']);
            $details = [
                'service_date' => $r['date'], 'service_time' => $r['time'], 'origin' => $r['origin'], 'destination' => $r['dest'],
                'passengers' => $r['pax'], 'luggage' => 0,
                'flight_number' => !$isTrain ? strtoupper(preg_replace('/\s+/', '', $r['travel']) ?? '') : '', 'train_number' => $isTrain ? $r['travel'] : '',
                'notes' => '[Programme · ' . $p['name'] . '] Invité : ' . $guestName . '. Plan de mission importé par ' . wp_get_current_user()->display_name . '.',
                'flexible_json' => ['range' => $r['range'], 'program' => $p['id'], 'guest' => $g['id'],
                    'passenger' => ['name' => $guestName, 'first_name' => $g['first'], 'last_name' => $g['last'], 'phone' => $g['phone'], 'email' => $g['email']],
                    'console' => ['by' => wp_get_current_user()->display_name, 'role' => Roles::label(), 'channel' => 'partner', 'at' => gmdate('c'), 'pending' => true]],
            ];
            if ($r['hours'] > 0) {
                $details['duration_hours'] = $r['hours'];
                $details['flexible_json']['hours'] = $r['hours'];
            }
            $created = (new EnquiryRepository($db))->create($owner, $enquiry, $details);
            $made[] = (string) $created['public_reference'];
        }
        self::put($p);
        \FCP\Horizon\Support\Live::console();
        return $this->out(['ok' => true, 'made' => $made], 200);
    }

    /** Logo du client : PNG, JPEG ou WebP (pas de SVG), 1,5 Mo au plus, gardé dans les médias du site. */
    private function storeLogo(string $org, string $data): string
    {
        if (!preg_match('#^data:image/(png|jpeg|webp);base64,([A-Za-z0-9+/=]+)$#', $data, $m)) {
            throw new \InvalidArgumentException('logo');
        }
        $bin = base64_decode($m[2], true);
        if ($bin === false || strlen($bin) > 6_000_000 || @getimagesizefromstring($bin) === false) {
            throw new \InvalidArgumentException('logo');
        }
        $ext = $m[1] === 'jpeg' ? 'jpg' : $m[1];
        $clean = self::cleanLogo($bin);
        if ($clean !== null) {
            [$bin, $ext] = [$clean, 'png'];
        }
        $up = wp_upload_bits('fcp-brand-' . substr(md5($org), 0, 8) . '-' . time() . '.' . $ext, null, $bin);
        if (!empty($up['error'])) {
            throw new \RuntimeException((string) $up['error']);
        }
        return (string) $up['url'];
    }

    /**
     * Logo pris en capture d'écran : on retire le fond uni qui l'entoure (fond détecté sur les bords,
     * effacé de proche en proche depuis le cadre pour ne pas toucher l'intérieur des lettres), puis on recadre
     * au plus près. Le logo occupe ainsi toute la place prévue, sur la pancarte comme dans l'application.
     * Retourne un PNG transparent, ou null si l'image n'a pas de fond uni (elle est alors gardée telle quelle).
     */
    public static function cleanLogo(string $bin): ?string
    {
        if (!function_exists('imagecreatefromstring')) {
            return null;
        }
        $src = @imagecreatefromstring($bin);
        if ($src === false) {
            return null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1.0, 1200 / max($w, $h));
        $W = max(1, (int) round($w * $k));
        $H = max(1, (int) round($h * $k));
        $im = imagecreatetruecolor($W, $H);
        imagealphablending($im, false);
        imagesavealpha($im, true);
        imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
        imagecopyresampled($im, $src, 0, 0, 0, 0, $W, $H, $w, $h);
        $px = static function (int $x, int $y) use ($im): array {
            $c = imagecolorat($im, $x, $y);
            return [($c >> 16) & 255, ($c >> 8) & 255, $c & 255, ($c >> 24) & 127];
        };
        // Couleur du fond : la plus fréquente sur le pourtour.
        $votes = [];
        $edge = [];
        for ($x = 0; $x < $W; $x += max(1, (int) ($W / 60))) {
            $edge[] = [$x, 0];
            $edge[] = [$x, $H - 1];
        }
        for ($y = 0; $y < $H; $y += max(1, (int) ($H / 60))) {
            $edge[] = [0, $y];
            $edge[] = [$W - 1, $y];
        }
        foreach ($edge as [$x, $y]) {
            $c = $px($x, $y);
            $key = $c[3] > 100 ? 'T' : (intdiv($c[0], 16) . '-' . intdiv($c[1], 16) . '-' . intdiv($c[2], 16));
            $votes[$key] = ($votes[$key] ?? 0) + 1;
        }
        arsort($votes);
        $bgKey = (string) array_key_first($votes);
        if ($votes[$bgKey] < count($edge) * 0.5) {
            return null; // pas de fond uni : on ne touche à rien
        }
        $bg = null;
        if ($bgKey !== 'T') {
            $sum = [0, 0, 0];
            $n = 0;
            foreach ($edge as [$x, $y]) {
                $c = $px($x, $y);
                if ($c[3] <= 100 && intdiv($c[0], 16) . '-' . intdiv($c[1], 16) . '-' . intdiv($c[2], 16) === $bgKey) {
                    $sum[0] += $c[0];
                    $sum[1] += $c[1];
                    $sum[2] += $c[2];
                    $n++;
                }
            }
            $bg = [$sum[0] / max(1, $n), $sum[1] / max(1, $n), $sum[2] / max(1, $n)];
        }
        $isBg = static function (array $c) use ($bg): bool {
            if ($c[3] > 100) {
                return true;
            }
            if ($bg === null) {
                return false;
            }
            return abs($c[0] - $bg[0]) + abs($c[1] - $bg[1]) + abs($c[2] - $bg[2]) < 42;
        };
        // Effacement du fond depuis les bords (remplissage de proche en proche).
        $seen = [];
        $stack = [];
        for ($x = 0; $x < $W; $x++) {
            $stack[] = $x;
            $stack[] = ($H - 1) * $W + $x;
        }
        for ($y = 0; $y < $H; $y++) {
            $stack[] = $y * $W;
            $stack[] = $y * $W + $W - 1;
        }
        $clear = imagecolorallocatealpha($im, 0, 0, 0, 127);
        while ($stack !== []) {
            $i = array_pop($stack);
            if (isset($seen[$i])) {
                continue;
            }
            $seen[$i] = true;
            $x = $i % $W;
            $y = intdiv($i, $W);
            if (!$isBg($px($x, $y))) {
                continue;
            }
            imagesetpixel($im, $x, $y, $clear);
            if ($x > 0) { $stack[] = $i - 1; }
            if ($x < $W - 1) { $stack[] = $i + 1; }
            if ($y > 0) { $stack[] = $i - $W; }
            if ($y < $H - 1) { $stack[] = $i + $W; }
        }
        // Recadrage au plus près du logo, avec une petite marge.
        $minX = $W;
        $minY = $H;
        $maxX = -1;
        $maxY = -1;
        for ($y = 0; $y < $H; $y++) {
            for ($x = 0; $x < $W; $x++) {
                if ((imagecolorat($im, $x, $y) >> 24 & 127) < 110) {
                    if ($x < $minX) { $minX = $x; }
                    if ($x > $maxX) { $maxX = $x; }
                    if ($y < $minY) { $minY = $y; }
                    if ($y > $maxY) { $maxY = $y; }
                }
            }
        }
        if ($maxX < 0) {
            return null;
        }
        $pad = (int) round(max($maxX - $minX, $maxY - $minY) * 0.03);
        $minX = max(0, $minX - $pad);
        $minY = max(0, $minY - $pad);
        $cw = min($W, $maxX + $pad + 1) - $minX;
        $ch = min($H, $maxY + $pad + 1) - $minY;
        $out = imagecreatetruecolor($cw, $ch);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopy($out, $im, 0, 0, $minX, $minY, $cw, $ch);
        ob_start();
        imagepng($out);
        return (string) ob_get_clean();
    }

    /* ---------- Mon espace : le coordinateur ---------- */

    /** Programmes visibles par ce membre (rôles qui organisent pour l'équipe). @param array<string,mixed> $member */
    public static function forMember(array $member): array
    {
        $role = (string) $member['role'];
        if (!in_array($role, array_merge(PortalRepository::ORGANISERS, ['assistant']), true)) {
            return [];
        }
        $org = (string) ($member['organization']['id'] ?? '');
        return array_map(static fn (array $p): array => ['id' => $p['id'], 'name' => $p['name'], 'start' => $p['start'] ?? '', 'end' => $p['end'] ?? '', 'guests' => count($p['guests'] ?? []), 'brand' => self::brandOf($p)], self::ofOrg($org));
    }

    /** Tableau de bord d'un programme pour le coordinateur. @param array<string,mixed> $member */
    public function dashboard(array $member, string $id, string $lang): ?array
    {
        $p = self::find($id);
        if ($p === null || (string) $p['org'] !== (string) ($member['organization']['id'] ?? '') || self::forMember($member) === []) {
            return null;
        }
        $map = self::mapFor($p, 'agency');
        $rides = $this->rides($p, $map, $lang);
        $guests = array_map(static function (array $g) use ($rides, $p): array {
            $mine = array_values(array_filter($rides, static fn (array $r): bool => $r['guest'] === $g['id']));
            foreach ($mine as &$m) {
                unset($m['chat'], $m['driver']); // la conversation reste entre l'invité, son chauffeur et la Maison
            }
            unset($m);
            return ['id' => $g['id'], 'name' => trim($g['first'] . ' ' . $g['last']), 'rides' => $mine, 'link' => self::guestLink($p, $g)];
        }, $p['guests'] ?? []);
        return ['program' => ['id' => $p['id'], 'name' => $p['name'], 'start' => $p['start'] ?? '', 'end' => $p['end'] ?? ''], 'map' => $map, 'leads' => self::leads($p, (string) $this->config->get('FCP_WHATSAPP_NUMBER')), 'brand' => self::brandOf($p), 'guests' => $guests, 'today' => wp_date('Y-m-d')];
    }

    /* ---------- L'application de l'invité ---------- */

    /** @return array{0:array<string,mixed>,1:array<string,mixed>}|null */
    private static function guestOf(string $pid, string $token): ?array
    {
        $p = self::find($pid);
        if ($p === null || strlen($token) < 16 || !empty($p['archived'])) {
            return null;
        }
        foreach ($p['guests'] ?? [] as $g) {
            if (hash_equals((string) $g['token'], $token)) {
                // Le lien se ferme deux jours après la fin d'un événement daté.
                if (($p['end'] ?? '') !== '' && wp_date('Y-m-d') > gmdate('Y-m-d', (int) strtotime($p['end'] . ' +2 days'))) {
                    return null;
                }
                return [$p, $g];
            }
        }
        return null;
    }

    public function guestData(WP_REST_Request $req): WP_REST_Response
    {
        $pg = self::guestOf((string) $req->get_param('p'), (string) $req->get_param('g'));
        if ($pg === null) {
            return $this->out(['ok' => false], 404);
        }
        [$p, $g] = $pg;
        $en = $g['lang'] !== 'fr';
        $rides = array_values(array_filter($this->rides($p, self::mapFor($p, 'guest'), $en ? 'en' : 'fr'), static fn (array $r): bool => $r['guest'] === $g['id']));
        foreach ($rides as &$r) {
            unset($r['guest'], $r['driver']);
            if (in_array($r['state'], ['on_board', 'done'], true)) {
                $r['pos'] = null; // à bord : l'invité sait où il est
            }
        }
        unset($r);
        return $this->out(['ok' => true, 'today' => wp_date('Y-m-d'), 'name' => $g['first'], 'program' => $p['name'], 'rides' => $rides, 'leads' => self::leads($p, (string) $this->config->get('FCP_WHATSAPP_NUMBER'))], 200);
    }

    /* ---------- Notifications de l'invité ---------- */

    /** GET : clé publique. POST { sub, action: on|off }. L'invité choisit ; rien n'est activé d'office. */
    public function guestPush(WP_REST_Request $req): WP_REST_Response
    {
        $pg = self::guestOf((string) $req->get_param('p'), (string) $req->get_param('g'));
        if ($pg === null) {
            return $this->out(['ok' => false], 404);
        }
        [$p, $g] = $pg;
        if ($req->get_method() === 'GET') {
            return $this->out(['ok' => true, 'key' => \FCP\Horizon\Support\WebPush::publicKey()], 200);
        }
        if (!(new RateLimiter(10))->allow('push_g_' . $g['token'])) {
            return $this->out(['ok' => false], 429);
        }
        $sub = is_array($req->get_param('sub')) ? $req->get_param('sub') : [];
        if ((string) $req->get_param('action') === 'off') {
            PushNotifier::unsubscribe((string) ($sub['endpoint'] ?? ''));
            return $this->out(['ok' => true, 'on' => false], 200);
        }
        $key = 'g:' . $g['token'];
        if (!PushNotifier::subscribe($key, $sub)) {
            return $this->out(['ok' => false], 400);
        }
        if ((string) $req->get_param('action') === 'test') {
            $en = $g['lang'] !== 'fr';
            (new PushNotifier($this->config))->notify($key, ['title' => self::brandOf($p)['name'], 'body' => $en ? 'Notifications are on. We will let you know at each stage.' : 'Notifications activées. Vous serez prévenu à chaque étape.',
                'url' => self::guestLink($p, $g), 'icon' => self::iconOf($p), 'tag' => 'guest-test'], 300, (string) $sub['endpoint']);
        }
        return $this->out(['ok' => true, 'on' => true], 200);
    }

    /** Page de l'invité ajoutée à l'écran d'accueil (nécessaire aux notifications sur iPhone), au nom et à l'icône de l'agence. */
    public function guestManifest(WP_REST_Request $req): WP_REST_Response
    {
        $pg = self::guestOf((string) $req->get_param('p'), (string) $req->get_param('g'));
        if ($pg === null) {
            return $this->out(['ok' => false], 404);
        }
        [$p, $g] = $pg;
        $b = self::brandOf($p);
        $icons = [];
        foreach (['192', '512'] as $s) {
            $icons[] = ['src' => self::iconOf($p, $s) ?: FCP_HORIZON_URL . 'assets/img/icon-' . $s . '.png', 'sizes' => $s . 'x' . $s, 'type' => 'image/png', 'purpose' => 'any'];
        }
        $r = $this->out(['name' => $p['name'], 'short_name' => mb_substr($b['name'], 0, 14), 'id' => self::guestLink($p, $g), 'start_url' => self::guestLink($p, $g), 'scope' => home_url(self::PATH . '/'),
            'display' => 'standalone', 'background_color' => $b['primary'], 'theme_color' => $b['primary'], 'icons' => $icons], 200);
        $r->header('Content-Type', 'application/manifest+json');
        return $r;
    }

    /* ---------- Messagerie de l'invité avec son chauffeur attitré ---------- */

    /** Ouverte quand le chauffeur affecté a accepté la course, jusqu'au lendemain. @param array<string,mixed> $course */
    public static function chatOpen(array $course): bool
    {
        return RideChat::isOpen($course) && !\FCP\Horizon\Api\DriverController::awaitingAcceptance($course);
    }

    /**
     * La course demandée, seulement si elle est bien celle de cet invité dans ce programme.
     * @param array<string,mixed> $p @param array<string,mixed> $g @return array<string,mixed>|null
     */
    public static function guestCourse(SupabaseGateway $db, array $p, array $g, string $ref): ?array
    {
        $course = PublicReference::isValid($ref) ? (new RideChat($db))->course($ref) : null;
        $f = $course['details']['flexible_json'] ?? null;
        if (!is_array($f) || (string) ($f['program'] ?? '') !== (string) $p['id'] || (string) ($f['guest'] ?? '') !== (string) $g['id']) {
            return null;
        }
        return $course;
    }

    public function guestChat(WP_REST_Request $req): WP_REST_Response
    {
        return $this->guestTalk($req, false);
    }

    public function guestChatPost(WP_REST_Request $req): WP_REST_Response
    {
        return $this->guestTalk($req, true);
    }

    private function guestTalk(WP_REST_Request $req, bool $send): WP_REST_Response
    {
        $pg = self::guestOf((string) $req->get_param('p'), (string) $req->get_param('g'));
        if ($pg === null) {
            return $this->out(['ok' => false], 404);
        }
        [$p, $g] = $pg;
        $en = $g['lang'] !== 'fr';
        $ref = (string) $req->get_param('r');
        if (!(new RateLimiter($send ? 20 : 60))->allow('chat_g' . ($send ? 'w_' : 'r_') . $g['token'])) {
            return $this->out(['ok' => false, 'message' => $en ? 'Too many messages. Please wait a minute.' : 'Trop de messages. Patientez une minute.'], 429);
        }
        try {
            $db = new SupabaseClient($this->config);
            $course = self::guestCourse($db, $p, $g, $ref);
            if ($course === null) {
                return $this->out(['ok' => false], 404);
            }
            $open = self::chatOpen($course);
            if ($send) {
                if (!$open) {
                    return $this->out(['ok' => false, 'message' => $en ? 'This conversation is closed.' : 'Cette conversation est fermée.'], 409);
                }
                $course = (new RideChat($db))->post($ref, 'client', (string) $req->get_param('text'), (string) $g['lang']);
                (new PushNotifier($this->config))->guestMessage($course, (string) $g['first']);
            }
            $msgs = array_map(static fn (array $m): array => $m + ['time' => wp_date('H:i', (int) strtotime($m['at']))], $open ? RideChat::view($course, 'client', (string) $g['lang']) : []);
            return $this->out(['ok' => true, 'open' => $open, 'msgs' => $msgs], 200);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $en ? 'Empty message.' : 'Message vide.'], 422);
        } catch (\Throwable $e) {
            Logger::error('Messagerie invité indisponible', ['ref' => $ref, 'error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => $en ? 'Your message could not be sent. Please try again.' : 'Le message n’a pas pu être envoyé. Réessayez.'], 503);
        }
    }

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . self::PATH) {
            return;
        }
        $pid = sanitize_text_field((string) ($_GET['p'] ?? ''));
        $tok = sanitize_text_field((string) ($_GET['g'] ?? ''));
        $pg = self::guestOf($pid, $tok);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        status_header($pg === null ? 404 : 200);
        if ($pg === null) {
            echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lien expiré</title><body style="font-family:Georgia,serif;background:#0B1F3A;color:#F6F1E7;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;text-align:center;padding:24px"><div><p style="font-size:22px">Ce lien n’est plus actif.</p><p style="opacity:.75">This link is no longer active.</p></div></body>';
            exit;
        }
        [$p, $g] = $pg;
        echo self::page($p, $g);
        exit;
    }

    /** @param array<string,mixed> $p @param array<string,mixed> $g */
    private static function page(array $p, array $g): string
    {
        $b = self::brandOf($p);
        $en = $g['lang'] !== 'fr';
        $cfg = wp_json_encode([
            'api' => rest_url(self::NS . '/guest'), 'sw' => home_url('/?fcp_sw=1'), 'p' => $p['id'], 'g' => $g['token'], 'en' => $en,
            'T' => $en
                ? ['hello' => 'Welcome', 'next' => 'Your next journey', 'later' => 'Your programme', 'none' => 'Your journeys will appear here as soon as they are confirmed.', 'chauffeur' => 'Your chauffeur', 'contact' => 'Contact the concierge', 'lead' => 'your coordinator', 'pos' => 'Position at', 'mad' => 'Chauffeur at your disposal', 'nt' => 'Notify me at each stage', 'nb' => 'Your chauffeur on the way, on site, at your disposal.', 'non' => 'Notifications are on.', 'nno' => 'Notifications are blocked. Allow them in your phone settings, then try again.', 'nerr' => 'Could not turn notifications on. Please try again.', 'ios' => 'To be notified at each stage: tap Share, then “Add to Home Screen”. Open the page from its new icon and turn notifications on.', 'done' => 'Completed', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'flight' => 'Flight', 'by' => 'Service operated by French Class Prestige', 'write' => 'Message', 'yours' => 'Your chauffeur', 'new' => 'New message', 'maison' => 'Concierge', 'orig' => 'Original', 'err' => 'No connection. Please try again.', 'closed' => 'This conversation is closed.', 'quick' => ['I’ll be out in 10 minutes', 'Where are you?', 'I’m running a little late']]
                : ['hello' => 'Bienvenue', 'next' => 'Votre prochain trajet', 'later' => 'Votre programme', 'none' => 'Vos trajets apparaîtront ici dès qu’ils seront confirmés.', 'chauffeur' => 'Votre chauffeur', 'contact' => 'Contacter la conciergerie', 'lead' => 'votre contact sur place', 'pos' => 'Position à', 'mad' => 'Chauffeur à votre disposition', 'nt' => 'Me prévenir à chaque étape', 'nb' => 'Votre chauffeur en route, sur place, à votre disposition.', 'non' => 'Notifications activées.', 'nno' => 'Les notifications sont bloquées. Autorisez-les dans les réglages du téléphone, puis réessayez.', 'nerr' => 'Activation impossible. Réessayez.', 'ios' => 'Pour être prévenu à chaque étape : touchez Partager, puis « Sur l’écran d’accueil ». Ouvrez la page depuis sa nouvelle icône et activez les notifications.', 'done' => 'Terminé', 'today' => 'Aujourd’hui', 'tomorrow' => 'Demain', 'flight' => 'Vol', 'by' => 'Service opéré par French Class Prestige', 'write' => 'Écrire à', 'yours' => 'Votre chauffeur', 'new' => 'Nouveau message', 'maison' => 'Conciergerie', 'orig' => 'Original', 'err' => 'Pas de connexion. Réessayez.', 'closed' => 'Cette conversation est fermée.', 'quick' => ['Je sors dans 10 minutes', 'Où êtes-vous ?', 'J’aurai un peu de retard']],
        ]);
        $title = esc_html($b['name'] . ' · ' . $p['name']);
        $logo = $b['logo'] !== '' ? '<img src="' . esc_url($b['logo']) . '" alt="' . esc_attr($b['name']) . '" class="lg" style="max-height:' . round(56 * $b['scale'] / 100) . 'px;max-width:' . round(220 * $b['scale'] / 100) . 'px">' : '<span class="wm">' . esc_html($b['name']) . '</span>';
        $pr = esc_attr($b['primary']);
        $ac = esc_attr($b['accent']);
        $css = ':root{--p:' . $pr . ';--a:' . $ac . '}*{box-sizing:border-box}body{margin:0;background:var(--p);color:#fff;font-family:-apple-system,BlinkMacSystemFont,"Helvetica Neue",Arial,sans-serif;-webkit-font-smoothing:antialiased}'
            . '.top{padding:28px 22px 18px;text-align:center}.lg{max-height:56px;max-width:220px;object-fit:contain}.wm{font-family:Georgia,serif;font-size:26px;letter-spacing:.04em}'
            . '.ev{margin-top:10px;font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:var(--a)}main{background:#fff;color:#111;border-radius:22px 22px 0 0;min-height:70vh;padding:24px 18px 40px;max-width:560px;margin:0 auto}'
            . 'h1{font-family:Georgia,serif;font-weight:400;font-size:28px;margin:0 0 18px}.k{font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#777;margin:22px 0 10px}'
            . '.card{border:1px solid #e6e6e6;border-radius:14px;padding:16px;margin-bottom:10px}.hero{border:0;background:var(--p);color:#fff}.hero .m{color:rgba(255,255,255,.75)}'
            . '.t{font-family:Georgia,serif;font-size:26px}.r{font-size:16px;margin:6px 0}.m{font-size:13px;color:#666}.st{display:inline-block;margin-top:10px;padding:5px 12px;border-radius:20px;background:var(--a);color:#111;font-size:12px;font-weight:600}'
            . '.dr{margin-top:12px;padding-top:12px;border-top:1px solid rgba(255,255,255,.2)}#map{height:220px;border-radius:12px;margin-top:12px}#pn{border:1px solid #e6e6e6;border-radius:12px;padding:14px;margin-top:14px;font-size:14px;line-height:1.45}#pn button{display:block;width:100%;min-height:48px;border:1px solid var(--p);background:#fff;color:#111;border-radius:12px;font-size:15px;margin-bottom:8px}'
            . '.btn{display:block;text-align:center;margin-top:22px;padding:15px;border-radius:12px;background:var(--p);color:#fff;text-decoration:none;font-size:14px;letter-spacing:.06em}'
            . '.by{text-align:center;font-size:11px;color:#999;margin-top:28px;letter-spacing:.06em}.done{opacity:.55}'
            . 'button{font:inherit;cursor:pointer}.btn.w{width:100%;border:0;font-size:16px;letter-spacing:0;min-height:52px}.btn.l{background:none;color:#333;text-decoration:underline;margin-top:6px}.nw{display:inline-block;margin-left:10px;padding:2px 10px;border-radius:20px;background:var(--a);color:#111;font-size:12px}'
            . '#ct{position:fixed;inset:0;background:#fff;color:#111;display:none;flex-direction:column;z-index:2000}#ct.on{display:flex}#ct header{background:var(--p);color:#fff;padding:calc(12px + env(safe-area-inset-top)) 14px 12px;display:flex;align-items:center;gap:10px}#ct header button{background:none;border:0;color:#fff;font-size:30px;line-height:1;min-width:44px;min-height:44px}#ct header b{font-family:Georgia,serif;font-weight:400;font-size:22px;display:block}#ct header small{opacity:.8;font-size:13px}'
            . '#th{flex:1;overflow-y:auto;padding:16px 14px;display:flex;flex-direction:column;gap:9px;background:#f7f6f4}#th div{max-width:84%;padding:10px 13px;border-radius:14px;font-size:16px;line-height:1.4;background:#fff;border:1px solid #e6e6e6;align-self:flex-start;overflow-wrap:anywhere}#th .me{background:var(--p);color:#fff;border-color:var(--p);align-self:flex-end}#th small{display:block;font-size:12px;opacity:.7;margin-top:3px}'
            . '#qk{display:flex;gap:8px;overflow-x:auto;padding:10px 14px 0}#qk button{flex:none;border:1px solid var(--p);background:#fff;color:#111;border-radius:22px;padding:8px 14px;min-height:44px;font-size:15px}#fm{display:flex;gap:8px;padding:10px 14px}#fm input{flex:1;min-width:0;font-size:16px;padding:12px;border:1px solid #bbb;border-radius:12px}#fm button{border:0;background:var(--p);color:#fff;border-radius:12px;padding:0 16px;font-size:15px}'
            . '#er{color:#9b2c2c;font-size:14px;padding:0 14px}#ht{font-size:12px;color:#666;padding:0 14px calc(12px + env(safe-area-inset-bottom));margin:0}button:disabled{opacity:.5}';
        $js = <<<'JS'
(function(){var C=window.FCPG,T=C.T,box=document.getElementById('app');
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function day(d,today){if(d===today)return T.today;var t=new Date(today+'T12:00:00');t.setDate(t.getDate()+1);var tm=t.toISOString().slice(0,10);if(d===tm)return T.tomorrow;var x=new Date(d+'T12:00:00');return x.toLocaleDateString(C.en?'en-GB':'fr-FR',{weekday:'long',day:'numeric',month:'long'})}
function end(r){var m=(+r.time.slice(0,2)*60+ +r.time.slice(3,5)+r.hours*60)%1440;return ('0'+Math.floor(m/60)).slice(-2)+':'+('0'+Math.round(m%60)).slice(-2)}
function card(r,today,hero){var dn=r.state==='done';return '<div class="card'+(hero?' hero':'')+(dn?' done':'')+'"><div class="m">'+esc(day(r.date,today))+'</div><div class="t">'+esc(r.time)+(r.hours?' – '+end(r):'')+'</div>'+(r.hours?'<div class="m">'+T.mad+'</div>':'')+'<div class="r">'+esc(r.origin)+(r.dest&&r.dest!=='Mise à disposition'?' → '+esc(r.dest):'')+'</div>'+(r.flight?'<div class="m">'+T.flight+' '+esc(r.flight)+'</div>':'')+'<span class="st">'+esc(dn?T.done:r.label)+'</span>'+(r.chauffeur&&!dn?'<div class="dr"><div class="m">'+T.chauffeur+'</div><div class="r">'+esc(r.chauffeur.name)+'</div><div class="m">'+esc([r.chauffeur.vehicle,r.chauffeur.plate].filter(Boolean).join(' · '))+'</div></div>':'')+(hero&&r.pos?'<div class="m" style="margin-top:10px">'+T.pos+' '+esc(r.pos.at)+'</div><div id="map"></div>':'')+'</div>'}
function draw(j){var up=j.rides.filter(function(r){return r.state!=='done'}),past=j.rides.filter(function(r){return r.state==='done'});var h='<h1>'+T.hello+(j.name?', '+esc(j.name):'')+'.</h1>';
if(!j.rides.length)h+='<p class="m">'+T.none+'</p>';if(up.length){h+='<div class="k">'+T.next+'</div>'+card(up[0],j.today,true)}if(up.length>1||past.length){h+='<div class="k">'+T.later+'</div>'+up.slice(1).map(function(r){return card(r,j.today)}).join('')+past.map(function(r){return card(r,j.today)}).join('')}
var q=up.concat(past.slice().reverse()).filter(function(r){return r.chat&&r.chat.open})[0]||null;CH.ride=q;if(q)h+='<button type="button" class="btn w" id="wr">'+T.write+' '+esc(who(q))+(q.chat.n>seen(q.ref)?'<span class="nw">'+T['new']+'</span>':'')+'</button>';
h+=pnHtml();(j.leads||[]).forEach(function(l){if(l.wa)h+='<a class="btn'+(q?' l':'')+'" href="https://wa.me/'+esc(l.wa)+'?text='+encodeURIComponent(j.program)+'">'+(l.name?esc(l.name)+', '+esc(l.role||T.lead):T.contact)+'</a>'});h+='<div class="by">'+T.by+'</div>';box.innerHTML=h;var nb=document.getElementById('pnb');if(nb)nb.onclick=pnOn;var ps=up[0]&&up[0].pos;if(ps&&window.L){var mp=L.map('map',{zoomControl:false,attributionControl:false}).setView([ps.lat,ps.lng],14);L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18}).addTo(mp);L.circleMarker([ps.lat,ps.lng],{radius:9,color:'#fff',weight:3,fillColor:getComputedStyle(document.documentElement).getPropertyValue('--a').trim(),fillOpacity:1}).addTo(mp)}if(q)document.getElementById('wr').onclick=openChat;
}
/* Notifications, au choix de l'invité */
var PN={ok:'serviceWorker' in navigator&&'PushManager' in window&&'Notification' in window,on:false,msg:'',reg:null,ios:/iphone|ipad|ipod/i.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1)};
function pnHtml(){if(PN.on)return '<div id="pn">'+T.non+'</div>';if(PN.ok&&PN.reg)return '<div id="pn"><button type="button" id="pnb">'+T.nt+'</button>'+esc(PN.msg||T.nb)+'</div>';return PN.ios&&!navigator.standalone?'<div id="pn">'+T.ios+'</div>':''}
function u64(s){s=s.replace(/-/g,'+').replace(/_/g,'/');while(s.length%4)s+='=';var b=atob(s),u=new Uint8Array(b.length);for(var i=0;i<b.length;i++)u[i]=b.charCodeAt(i);return u}
function pnApi(b){var q='/push?p='+encodeURIComponent(C.p)+'&g='+encodeURIComponent(C.g);return fetch(C.api+q,b?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(b)}:{cache:'no-store'}).then(function(r){return r.json()})}
function pnOn(){PN.msg='…';Notification.requestPermission().then(function(x){if(x!=='granted')throw new Error('no');return pnApi()}).then(function(k){return PN.reg.pushManager.getSubscription().then(function(s){return s||PN.reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:u64(k.key)})})}).then(function(s){return pnApi({action:'test',sub:s.toJSON()})}).then(function(j){PN.on=!!j.on;PN.msg=j.on?'':T.nerr}).catch(function(e){PN.msg=e&&e.message==='no'?T.nno:T.nerr}).then(load)}
if(PN.ok)navigator.serviceWorker.register(C.sw,{scope:'/'}).then(function(r){PN.reg=r;return r.pushManager.getSubscription()}).then(function(s){if(s&&Notification.permission==='granted'){PN.on=true;pnApi({action:'on',sub:s.toJSON()})}load()}).catch(function(){PN.ok=false});
/* Messagerie avec le chauffeur attitré */
var CH={ride:null,ref:'',on:false,busy:false,sig:''},$=function(i){return document.getElementById(i)};
function who(r){return r.chauffeur&&r.chauffeur.name||T.yours}
function seen(ref){try{return +localStorage.getItem('fcpg_'+ref)||0}catch(e){return 0}}
function saw(ref,n){try{localStorage.setItem('fcpg_'+ref,n)}catch(e){}}
function openChat(){var r=CH.ride;if(!r)return;CH.ref=r.ref;CH.on=true;CH.sig='';$('cn').textContent=who(r);$('cv').textContent=[r.chauffeur&&r.chauffeur.vehicle,r.chauffeur&&r.chauffeur.plate].filter(Boolean).join(' · ');$('th').innerHTML='';$('er').textContent='';$('ct').classList.add('on');chat()}
function closeChat(){CH.on=false;$('ct').classList.remove('on');load()}
function show(j){if(!j||!j.ok){$('er').textContent=j&&j.message||T.err;return false}$('er').textContent=j.open?'':T.closed;$('tx').disabled=!j.open;
var s=JSON.stringify(j.msgs);if(s!==CH.sig){CH.sig=s;$('th').innerHTML=j.msgs.map(function(m){return '<div class="'+(m.mine?'me':'')+'">'+esc(m.text)+(m.orig?'<small>'+T.orig+' : '+esc(m.orig)+'</small>':'')+'<small>'+(m.from==='maison'?T.maison+' · ':'')+esc(m.time)+'</small></div>'}).join('');$('th').scrollTop=1e6}
saw(CH.ref,j.msgs.filter(function(m){return !m.mine}).length);return true}
function chat(){var ref=CH.ref;fetch(C.api+'/chat?p='+encodeURIComponent(C.p)+'&g='+encodeURIComponent(C.g)+'&r='+encodeURIComponent(ref),{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(CH.on&&!CH.busy&&ref===CH.ref)show(j)}).catch(function(){if(CH.on)$('er').textContent=T.err})}
function send(t,keep){t=t.trim();if(!t||CH.busy)return;CH.busy=true;lock(true);fetch(C.api+'/chat',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({p:C.p,g:C.g,r:CH.ref,text:t})}).then(function(r){return r.json()}).then(function(j){if(show(j)&&!keep)$('tx').value=''}).catch(function(){$('er').textContent=T.err}).then(function(){CH.busy=false;lock(false)})}
function lock(b){[].forEach.call($('ct').querySelectorAll('#qk button,#fm button'),function(x){x.disabled=b})}
$('qk').innerHTML=T.quick.map(function(q){return '<button type="button">'+esc(q)+'</button>'}).join('');$('qk').onclick=function(e){if(e.target.tagName==='BUTTON')send(e.target.textContent,true)};
$('fm').onsubmit=function(e){e.preventDefault();send($('tx').value)};$('bk').onclick=closeChat;
setInterval(function(){if(CH.on&&!CH.busy&&!document.hidden)chat()},5000);
function load(){fetch(C.api+'?p='+encodeURIComponent(C.p)+'&g='+encodeURIComponent(C.g),{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(j&&j.ok)draw(j)}).catch(function(){})}
load();setInterval(function(){if(!document.hidden)load()},20000);document.addEventListener('visibilitychange',function(){if(!document.hidden)load()})})();
JS;
        return '<!doctype html><html lang="' . ($en ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">'
            . '<meta name="theme-color" content="' . $pr . '"><title>' . $title . '</title><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="' . esc_attr($b['name']) . '">'
            . '<link rel="manifest" href="' . esc_url(add_query_arg(['p' => $p['id'], 'g' => $g['token']], rest_url(self::NS . '/guest/manifest'))) . '"><link rel="apple-touch-icon" href="' . esc_url(self::iconOf($p, '180') ?: FCP_HORIZON_URL . 'assets/img/icon-192.png') . '"><style>' . $css . '</style></head><body>'
            . '<div class="top">' . $logo . '<div class="ev">' . esc_html($p['name']) . '</div></div><main id="app"><p class="m">…</p></main>'
            . '<section id="ct" role="dialog" aria-modal="true" aria-labelledby="cn"><header><button type="button" id="bk" aria-label="' . ($en ? 'Back' : 'Retour') . '">‹</button><div><b id="cn"></b><small id="cv"></small></div></header><div id="th" aria-live="polite"></div><div id="qk"></div>'
            . '<form id="fm"><input id="tx" maxlength="1000" autocomplete="off" aria-label="' . ($en ? 'Your message' : 'Votre message') . '" placeholder="' . ($en ? 'Your message…' : 'Votre message…') . '"><button type="submit">' . ($en ? 'Send' : 'Envoyer') . '</button></form><div id="er" role="alert"></div><p id="ht">' . ($en ? 'Each of you writes in your own language. No phone numbers are shared.' : 'Chacun écrit dans sa langue. Aucun numéro n’est partagé.') . '</p></section>'
            . (self::mapFor($p, 'guest') ? '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>' : '') . '<script>window.FCPG=' . $cfg . ';</script><script>' . $js . '</script></body></html>';
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
