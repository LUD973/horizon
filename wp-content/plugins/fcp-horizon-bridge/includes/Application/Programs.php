<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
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
                'select' => 'service_date,service_time,origin,destination,flight_number,train_number,passengers,flexible_json,enquiry:enquiries(public_reference,status)',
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
                'state'    => $rs !== '' ? $rs : ($drv !== '' && in_array($st, ['accepted', 'mission', 'closed'], true) ? 'assigned' : ($st === 'closed' ? 'done' : 'planned')),
                'label'    => $rs !== '' ? RideStatus::label($rs, $lang) : ($drv !== '' ? ($lang === 'en' ? 'Chauffeur confirmed' : 'Chauffeur confirmé') : ($lang === 'en' ? 'Being arranged' : 'En préparation')),
                'chauffeur'=> $drv !== '' ? ['name' => (string) strtok((string) ($d['name'] ?? ''), ' '), 'vehicle' => (string) ($d['vehicle'] ?? ''), 'plate' => (string) ($d['plate'] ?? ''),
                    'lang' => $c !== null ? (string) ($c['lang'] ?? 'fr') : 'fr'] : null,
                'pos'      => $pos,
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
            'coord' => $p['coord'] ?? '', 'note' => $p['note'] ?? '', 'brand' => $p['brand'] ?? [], 'guests' => $guests],
            'applied' => self::brandOf($p), 'accountBrand' => self::brand((string) $p['org']), 'rides' => $this->rides($p, true)], 200);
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
     *   date ; heure ; invité ; départ ; arrivée ; vol ou train ; passagers ; gamme (c, e, s, v)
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
            $to = ($c[4] ?? '') !== '' ? $c[4] : ($from !== $home ? $home : '');
            $line = ['n' => $n + 1, 'date' => $date, 'time' => $time, 'guest' => $who, 'origin' => $from, 'dest' => $to, 'travel' => $c[5] ?? '',
                'pax' => max(1, min(60, (int) ($c[6] ?? 1) ?: 1)), 'range' => in_array(strtolower($c[7] ?? ''), ['c', 'e', 's', 'v', 'w', 'p'], true) ? strtolower($c[7]) : 'e'];
            $miss = [];
            if ($date === '') { $miss[] = 'date'; }
            if ($time === '') { $miss[] = 'heure'; }
            if (mb_strlen($who) < 2) { $miss[] = 'invité'; }
            if (mb_strlen($from) < 3) { $miss[] = 'départ'; }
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
                'category' => 'mobility', 'subcategory' => 'transfer', 'source' => 'console_partner', 'preferred_channel' => 'whatsapp', 'locale' => $g['lang'] === 'fr' ? 'fr' : 'en',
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
        $rides = $this->rides($p, true, $lang);
        $guests = array_map(static function (array $g) use ($rides, $p): array {
            $mine = array_values(array_filter($rides, static fn (array $r): bool => $r['guest'] === $g['id']));
            return ['id' => $g['id'], 'name' => trim($g['first'] . ' ' . $g['last']), 'rides' => $mine, 'link' => self::guestLink($p, $g)];
        }, $p['guests'] ?? []);
        return ['program' => ['id' => $p['id'], 'name' => $p['name'], 'start' => $p['start'] ?? '', 'end' => $p['end'] ?? ''], 'brand' => self::brandOf($p), 'guests' => $guests, 'today' => wp_date('Y-m-d')];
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
        $rides = array_values(array_filter($this->rides($p, true, $en ? 'en' : 'fr'), static fn (array $r): bool => $r['guest'] === $g['id']));
        foreach ($rides as &$r) {
            unset($r['guest']);
            if ($r['pos'] !== null && $r['state'] === 'on_board') {
                $r['pos'] = null; // à bord : l'invité sait où il est
            }
        }
        unset($r);
        $wa = preg_replace('/\D/', '', (string) $this->config->get('FCP_WHATSAPP_NUMBER')) ?? '';
        return $this->out(['ok' => true, 'today' => wp_date('Y-m-d'), 'name' => $g['first'], 'program' => $p['name'], 'rides' => $rides, 'wa' => $wa], 200);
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
            'api' => rest_url(self::NS . '/guest'), 'p' => $p['id'], 'g' => $g['token'], 'en' => $en,
            'T' => $en
                ? ['hello' => 'Welcome', 'next' => 'Your next journey', 'later' => 'Your programme', 'none' => 'Your journeys will appear here as soon as they are confirmed.', 'chauffeur' => 'Your chauffeur', 'contact' => 'Contact the concierge', 'pos' => 'Position at', 'done' => 'Completed', 'today' => 'Today', 'tomorrow' => 'Tomorrow', 'flight' => 'Flight', 'map' => 'Where is my chauffeur?', 'by' => 'Service operated by French Class Prestige']
                : ['hello' => 'Bienvenue', 'next' => 'Votre prochain trajet', 'later' => 'Votre programme', 'none' => 'Vos trajets apparaîtront ici dès qu’ils seront confirmés.', 'chauffeur' => 'Votre chauffeur', 'contact' => 'Contacter la conciergerie', 'pos' => 'Position à', 'done' => 'Terminé', 'today' => 'Aujourd’hui', 'tomorrow' => 'Demain', 'flight' => 'Vol', 'map' => 'Où est mon chauffeur ?', 'by' => 'Service opéré par French Class Prestige'],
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
            . '.dr{margin-top:12px;padding-top:12px;border-top:1px solid rgba(255,255,255,.2)}#map{height:220px;border-radius:12px;margin-top:12px;display:none}'
            . '.btn{display:block;text-align:center;margin-top:22px;padding:15px;border-radius:12px;background:var(--p);color:#fff;text-decoration:none;font-size:14px;letter-spacing:.06em}'
            . '.by{text-align:center;font-size:11px;color:#999;margin-top:28px;letter-spacing:.06em}.done{opacity:.55}';
        $js = <<<'JS'
(function(){var C=window.FCPG,T=C.T,box=document.getElementById('app'),map=null,mk=null;
function esc(s){return String(s==null?'':s).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function day(d,today){if(d===today)return T.today;var t=new Date(today+'T12:00:00');t.setDate(t.getDate()+1);var tm=t.toISOString().slice(0,10);if(d===tm)return T.tomorrow;var x=new Date(d+'T12:00:00');return x.toLocaleDateString(C.en?'en-GB':'fr-FR',{weekday:'long',day:'numeric',month:'long'})}
function card(r,today,hero){var dn=r.state==='done';return '<div class="card'+(hero?' hero':'')+(dn?' done':'')+'"><div class="m">'+esc(day(r.date,today))+'</div><div class="t">'+esc(r.time)+'</div><div class="r">'+esc(r.origin)+(r.dest?' → '+esc(r.dest):'')+'</div>'+(r.flight?'<div class="m">'+T.flight+' '+esc(r.flight)+'</div>':'')+'<span class="st">'+esc(dn?T.done:r.label)+'</span>'+(r.chauffeur&&!dn?'<div class="dr"><div class="m">'+T.chauffeur+'</div><div class="r">'+esc(r.chauffeur.name)+'</div><div class="m">'+esc([r.chauffeur.vehicle,r.chauffeur.plate].filter(Boolean).join(' · '))+'</div></div>':'')+(hero&&r.pos?'<div class="m" style="margin-top:10px">'+T.pos+' '+esc(r.pos.at)+'</div><div id="map"></div>':'')+'</div>'}
function draw(j){var up=j.rides.filter(function(r){return r.state!=='done'}),past=j.rides.filter(function(r){return r.state==='done'});var h='<h1>'+T.hello+(j.name?', '+esc(j.name):'')+'.</h1>';
if(!j.rides.length)h+='<p class="m">'+T.none+'</p>';if(up.length){h+='<div class="k">'+T.next+'</div>'+card(up[0],j.today,true)}if(up.length>1||past.length){h+='<div class="k">'+T.later+'</div>'+up.slice(1).map(function(r){return card(r,j.today)}).join('')+past.map(function(r){return card(r,j.today)}).join('')}
if(j.wa)h+='<a class="btn" href="https://wa.me/'+esc(j.wa)+'?text='+encodeURIComponent(j.program)+'">'+T.contact+'</a>';h+='<div class="by">'+T.by+'</div>';box.innerHTML=h;
var p=up[0]&&up[0].pos;if(p&&window.L){var el=document.getElementById('map');el.style.display='block';map=L.map(el,{zoomControl:false,attributionControl:false}).setView([p.lat,p.lng],14);L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18}).addTo(map);L.circleMarker([p.lat,p.lng],{radius:9,color:'#fff',weight:3,fillColor:getComputedStyle(document.documentElement).getPropertyValue('--a'),fillOpacity:1}).addTo(map)}}
function load(){fetch(C.api+'?p='+encodeURIComponent(C.p)+'&g='+encodeURIComponent(C.g),{cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(j&&j.ok)draw(j)}).catch(function(){})}
load();setInterval(function(){if(!document.hidden)load()},20000);document.addEventListener('visibilitychange',function(){if(!document.hidden)load()})})();
JS;
        return '<!doctype html><html lang="' . ($en ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex,nofollow">'
            . '<meta name="theme-color" content="' . $pr . '"><title>' . $title . '</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"><style>' . $css . '</style></head><body>'
            . '<div class="top">' . $logo . '<div class="ev">' . esc_html($p['name']) . '</div></div><main id="app"><p class="m">…</p></main>'
            . '<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><script>window.FCPG=' . $cfg . ';</script><script>' . $js . '</script></body></html>';
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
