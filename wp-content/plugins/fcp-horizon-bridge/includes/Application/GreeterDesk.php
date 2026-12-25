<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Greeters;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Greeters : annuaire et missions (Console), page personnelle du Greeter (/mission-greeter/), par lien signé.
 */
final class GreeterDesk
{
    private const NS = 'fcp/v1';
    private const PATH = '/mission-greeter';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
        add_action('init', [$this, 'serve'], 1);
        foreach (['fcp_dispatch', 'fcp_mission_accepted'] as $hook) {
            add_action($hook, function (string $ref): void {
                $this->introduce($ref);
            }, 30, 1);
        }
    }

    public function routes(): void
    {
        $open = '__return_true';
        $team = static fn (): bool => current_user_can(Roles::DISPATCH) || current_user_can(Roles::MANAGE);
        $boss = static fn (): bool => current_user_can(Roles::MANAGE);
        register_rest_route(self::NS, '/greeter', ['methods' => 'GET', 'callback' => [$this, 'show'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/greeter/answer', ['methods' => 'POST', 'callback' => [$this, 'answer'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/greeter/profile', ['methods' => 'POST', 'callback' => [$this, 'profile'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/console/greeters', [
            ['methods' => 'GET', 'callback' => [$this, 'index'], 'permission_callback' => $team],
            ['methods' => 'POST', 'callback' => [$this, 'store'], 'permission_callback' => $boss],
        ]);
        $money = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
        register_rest_route(self::NS, '/console/greeter-pay', [
            ['methods' => 'GET', 'callback' => [$this, 'ledger'], 'permission_callback' => $money],
            ['methods' => 'POST', 'callback' => [$this, 'settle'], 'permission_callback' => $money],
        ]);
        register_rest_route(self::NS, '/console/greeter', ['methods' => 'POST', 'callback' => [$this, 'act'], 'permission_callback' => $team]);
    }

    /* ---------- Liens ---------- */

    private static function sig(string $data): string
    {
        return substr(hash_hmac('sha256', 'greeter|' . $data, DriverController::secret()), 0, 24);
    }

    public static function missionLink(string $ref, string $leg, string $id): string
    {
        return home_url(self::PATH . '/?r=' . rawurlencode($ref) . '&l=' . $leg . '&m=' . $id . '&s=' . self::sig($ref . '|' . $leg . '|' . $id));
    }

    public static function profileLink(string $gid): string
    {
        return home_url(self::PATH . '/?g=' . rawurlencode($gid) . '&s=' . self::sig('profile|' . $gid));
    }

    /* ---------- Console ---------- */

    public function index(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'greeters' => array_map(static fn (array $g): array => $g + ['link' => self::profileLink($g['id'])], Greeters::all()), 'rate' => Greeters::RATE], 200);
    }

    public function store(WP_REST_Request $req): WP_REST_Response
    {
        $in = (array) $req->get_json_params();
        try {
            $id = (string) ($in['id'] ?? '');
            match ((string) ($in['do'] ?? 'save')) {
                'delete' => Greeters::delete($id),
                'accept' => Greeters::review($id, true),
                'refuse' => Greeters::review($id, false),
                default  => Greeters::save($in),
            };
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        return $this->index();
    }

    /** Confier, annuler ou marquer confirmée une mission. */
    public function act(WP_REST_Request $req): WP_REST_Response
    {
        $in = (array) $req->get_json_params();
        $ref = (string) ($in['ref'] ?? '');
        $leg = (string) ($in['leg'] ?? '');
        $do = (string) ($in['do'] ?? '');
        $row = PublicReference::isValid($ref) && isset(Greeters::LEGS[$leg]) ? $this->repo()->byReference($ref) : null;
        if ($row === null || empty($row['details']['id'])) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $flex = self::flex($row);
        $cur = is_array($flex['greeter'][$leg] ?? null) ? $flex['greeter'][$leg] : null;
        $extra = [];
        try {
            if ($do === 'send') {
                if ($cur !== null && $cur['state'] === 'accepted') {
                    throw new \InvalidArgumentException('Un Greeter a déjà accepté. Annulez d’abord sa mission.');
                }
                // Contrôle des champs avant de créer une fiche : une saisie incomplète ne laisse rien derrière elle.
                Greeters::mission($in, ['id' => '', 'name' => '', 'rate' => Greeters::RATE], '');
                $g = ($in['greeter'] ?? '') === 'new' ? Greeters::fromPhone((string) ($in['phone'] ?? '')) : Greeters::find((string) ($in['greeter'] ?? ''));
                if ($g === null) {
                    throw new \InvalidArgumentException('Choisissez un Greeter ou saisissez son numéro.');
                }
                $u = wp_get_current_user();
                $m = Greeters::mission($in, $g, (string) ($u->display_name ?? ''));
                $flex['greeter'][$leg] = $m;
                $this->log($flex, Greeters::LEGS[$leg] . ' : proposée à ' . $g['name'] . ' (' . $m['rate'] . ' €)');
                $this->write($row, $flex);
                $extra = $this->message($g, $m, $ref, $leg);
            } elseif ($do === 'again' && $cur !== null && in_array($cur['state'], ['sent', 'accepted'], true)) {
                $extra = $this->message(Greeters::find($cur['greeter']) ?? ['name' => $cur['name'], 'phone' => '', 'email' => '', 'contact' => ''], $cur, $ref, $leg, false);
            } elseif ($do === 'confirm' && $cur !== null) {
                $flex['greeter'][$leg] = Greeters::answer($cur, true, Greeters::txt($in['agent'] ?? '', 80), Greeters::phone($in['agent_phone'] ?? ''));
                $this->log($flex, Greeters::LEGS[$leg] . ' : confirmée par la Maison pour ' . $cur['name']);
                $this->write($row, $flex);
                $this->introduceLeg($ref, $flex, $leg);
            } elseif ($do === 'cancel' && $cur !== null) {
                if (!empty($cur['paid'])) {
                    throw new \InvalidArgumentException('Cette mission est déjà réglée : annulez d’abord le règlement.');
                }
                $this->log($flex, Greeters::LEGS[$leg] . ' : mission retirée à ' . $cur['name']);
                unset($flex['greeter'][$leg]);
                $this->write($row, $flex);
            } else {
                throw new \InvalidArgumentException('Action impossible.');
            }
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        return $this->out(['ok' => true, 'desk' => Greeters::desk($flex, $row['details'], self::lead($row)), 'finance' => self::finance($row, $flex)] + $extra, 200);
    }

    /** Règlements dus, à venir et effectués. */
    public function ledger(): WP_REST_Response
    {
        try {
            $rows = (new SupabaseClient($this->config))->select('enquiry_details', [
                'flexible_json->greeter' => 'not.is.null',
                'select' => 'flexible_json,enquiry:enquiries(public_reference,status)',
                'order'  => 'service_date.desc',
                'limit'  => '1000',
            ]);
        } catch (\Throwable $e) {
            Logger::error('Règlements Greeters illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Règlements momentanément indisponibles.'], 502);
        }
        $list = array_map(static fn (array $r): array => ['ref' => (string) ($r['enquiry']['public_reference'] ?? ''), 'greeter' => $r['flexible_json']['greeter'] ?? null], $rows);
        return $this->out(['ok' => true] + Greeters::ledger($list, wp_date('Y-m-d H:i')), 200);
    }

    /** Marquer une mission réglée, ou annuler ce règlement. Aucun argent n'est envoyé d'ici. */
    public function settle(WP_REST_Request $req): WP_REST_Response
    {
        $in = (array) $req->get_json_params();
        $ref = (string) ($in['ref'] ?? '');
        $leg = (string) ($in['leg'] ?? '');
        $row = PublicReference::isValid($ref) && isset(Greeters::LEGS[$leg]) ? $this->repo()->byReference($ref) : null;
        $flex = $row !== null ? self::flex($row) : [];
        $m = $flex['greeter'][$leg] ?? null;
        if (!is_array($m) || empty($row['details']['id'])) {
            return $this->out(['ok' => false, 'message' => 'Mission introuvable.'], 404);
        }
        try {
            $paid = !empty($in['paid']);
            $u = wp_get_current_user();
            $flex['greeter'][$leg] = Greeters::pay($m, $paid, (string) ($in['how'] ?? ''), $in['amount'] ?? '', (string) ($u->display_name ?? ''));
            $this->log($flex, Greeters::LEGS[$leg] . ' : ' . ($paid ? 'réglée à ' . $m['name'] . ' · ' . self::eur(Greeters::amount($flex['greeter'][$leg])) : 'règlement annulé'));
            $this->write($row, $flex);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        return $this->out(['ok' => true, 'desk' => Greeters::desk($flex, $row['details'], self::lead($row)), 'finance' => self::finance($row, $flex)], 200);
    }

    /** @param array<string,mixed> $g @param array<string,mixed> $m @return array<string,mixed> */
    private function message(array $g, array $m, string $ref, string $leg, bool $mail = true): array
    {
        $link = self::missionLink($ref, $leg, $m['id']);
        $when = ucfirst(wp_date('l j F', (int) strtotime($m['date'] . ' 12:00:00'))) . ' à ' . str_replace(':', ' h ', $m['time']);
        $first = trim((string) ($g['contact'] ?? '')) !== '' ? (string) strtok((string) $g['contact'], ' ') : (string) $g['name'];
        $text = 'Bonjour' . (Greeters::isUnnamed($first) ? '' : ' ' . $first) . ",\n\nFrench Class Prestige vous propose une mission Greeter :\n"
            . $when . "\n" . Greeters::AIRPORTS[$m['airport']] . ' · ' . ($m['meet'] === 'dep' ? 'départ' : 'arrivée') . ($m['flight'] !== '' ? ' · vol ' . $m['flight'] : '') . "\n"
            . $m['pax'] . ' passager' . ($m['pax'] > 1 ? 's' : '') . ' · ' . $m['bags'] . ' bagage' . ($m['bags'] > 1 ? 's' : '') . "\n"
            . 'Rémunération : ' . self::eur((float) $m['rate']) . "\n\nAcceptez ou refusez ici (le nom du client s’affiche après votre accord) :\n" . $link;
        $mailed = false;
        if ($mail && ($g['email'] ?? '') !== '') {
            $mailed = $this->mail((string) $g['email'], 'Mission Greeter · ' . $when, $text);
        }
        $d = preg_replace('/\D/', '', (string) ($g['phone'] ?? '')) ?? '';
        $d = str_starts_with($d, '00') ? substr($d, 2) : (strlen($d) === 10 && $d[0] === '0' ? '33' . substr($d, 1) : $d);
        return ['link' => $link, 'text' => $text, 'mailed' => $mailed, 'wa' => 'https://wa.me/' . $d . '?text=' . rawurlencode($text)];
    }

    /* ---------- Page du Greeter ---------- */

    /** @return array{0:array<string,mixed>,1:array<string,mixed>,2:string}|null [course, mission, sens] */
    private function missionFor(WP_REST_Request $req): ?array
    {
        [$ref, $leg, $id] = [(string) $req->get_param('r'), (string) $req->get_param('l'), (string) $req->get_param('m')];
        if (!PublicReference::isValid($ref) || !isset(Greeters::LEGS[$leg]) || !hash_equals(self::sig($ref . '|' . $leg . '|' . $id), (string) $req->get_param('s'))) {
            return null;
        }
        $row = $this->repo()->byReference($ref);
        $m = $row !== null ? (self::flex($row)['greeter'][$leg] ?? null) : null;
        // Mission retirée, confiée à un autre, course annulée ou passée depuis plus de deux jours : le lien ne montre plus rien.
        if (!is_array($m) || !hash_equals((string) $m['id'], $id) || in_array((string) ($row['status'] ?? ''), ['rejected', 'expired'], true) || $m['date'] < wp_date('Y-m-d', time() - 2 * DAY_IN_SECONDS)) {
            return null;
        }
        return [$row, $m, $leg];
    }

    /** @param array<string,mixed> $row @param array<string,mixed> $m @return array<string,mixed> */
    private function view(array $row, array $m, string $leg): array
    {
        $v = Greeters::publicView($m) + ['driver' => '', 'maison' => DriverController::MAISON_PHONE];
        if ($v['state'] === 'accepted') {
            $flex = self::flex($row);
            if ($leg === 'back') { // le chauffeur du retour est celui de la course de retour
                $back = !empty($flex['return_ref']) ? $this->repo()->byReference((string) $flex['return_ref']) : null;
                $flex = $back !== null ? self::flex($back) : [];
            }
            $v['driver'] = Greeters::driverForGreeter($flex);
            $v['driver_phone'] = $v['driver'] !== '' ? (string) ($flex['dispatch']['phone'] ?? '') : '';
        }
        $v['when'] = ucfirst(wp_date('l j F', (int) strtotime($m['date'] . ' 12:00:00'))) . ' · ' . str_replace(':', ' h ', (string) $m['time']);
        $v['pay'] = self::eur((float) $m['rate']);
        return $v;
    }

    public function show(WP_REST_Request $req): WP_REST_Response
    {
        if (!(new RateLimiter(60))->allow('greeter_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')))) {
            return $this->out(['ok' => false, 'message' => 'Trop de requêtes. Réessayez dans une minute.'], 429);
        }
        if ((string) $req->get_param('g') !== '') {
            $g = $this->greeterFor($req);
            if ($g === null) {
                return $this->out(['ok' => false, 'message' => 'Ce lien n’est plus valable. Contactez la Maison.'], 404);
            }
            $p = is_array($g['pending'] ?? null) ? $g['pending'] : $g;
            // Le moyen de paiement enregistré n'est jamais renvoyé : seulement s'il est renseigné.
            if (Greeters::isUnnamed((string) $p['name'])) {
                $p['name'] = ''; // nom provisoire : à lui de se présenter
            }
            return $this->out(['ok' => true, 'profile' => array_intersect_key($p, array_flip(['name', 'kind', 'contact', 'phone', 'email', 'airports', 'langs'])) + ['hasPay' => ($p['pay'] ?? '') !== ''], 'pending' => is_array($g['pending'] ?? null)], 200);
        }
        $x = $this->missionFor($req);
        if ($x === null) {
            return $this->out(['ok' => false, 'message' => 'Cette mission n’est plus disponible. Merci, et à très vite pour la prochaine.'], 404);
        }
        return $this->out(['ok' => true, 'mission' => $this->view(...$x)], 200);
    }

    public function answer(WP_REST_Request $req): WP_REST_Response
    {
        if (!(new RateLimiter(10))->allow('greeter_a_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')))) {
            return $this->out(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans une minute.'], 429);
        }
        $x = $this->missionFor($req);
        if ($x === null) {
            return $this->out(['ok' => false, 'message' => 'Cette mission n’est plus disponible.'], 404);
        }
        [$row, $m, $leg] = $x;
        $yes = (bool) $req->get_param('yes');
        $agent = Greeters::txt($req->get_param('agent'), 80);
        $phone = Greeters::phone($req->get_param('agent_phone'));
        if ($yes && (mb_strlen($agent) < 2 || strlen((string) preg_replace('/\D/', '', $phone)) < 8)) {
            return $this->out(['ok' => false, 'message' => 'Indiquez le nom et le téléphone de l’agent présent.'], 422);
        }
        try {
            $new = Greeters::answer($m, $yes, $agent, $phone);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 409);
        }
        $flex = self::flex($row);
        $flex['greeter'][$leg] = $new;
        $this->log($flex, Greeters::LEGS[$leg] . ' : ' . ($yes ? 'acceptée par ' . $m['name'] . ' · agent ' . $agent . ' (' . $phone . ')' : 'refusée par ' . $m['name']));
        $this->write($row, $flex);
        $ref = (string) $row['public_reference'];
        $this->introduceLeg($ref, $flex, $leg);
        $this->alert(($yes ? 'Greeter confirmé' : 'Greeter à remplacer') . ' · ' . $ref, $m['name'] . ($yes ? ' a accepté la mission ' : ' a refusé la mission ') . $ref . ' (' . mb_strtolower(Greeters::LEGS[$leg]) . ', ' . $m['date'] . ' ' . $m['time'] . ').' . ($yes ? "\nAgent présent : " . $agent . ' · ' . $phone : "\nConfiez-la à un autre Greeter dans la Console."));
        return $this->out(['ok' => true, 'mission' => $this->view($row, $new, $leg)], 200);
    }

    /** @return array<string,mixed>|null */
    private function greeterFor(WP_REST_Request $req): ?array
    {
        $gid = (string) $req->get_param('g');
        return hash_equals(self::sig('profile|' . $gid), (string) $req->get_param('s')) ? Greeters::find($gid) : null;
    }

    public function profile(WP_REST_Request $req): WP_REST_Response
    {
        if (!(new RateLimiter(6))->allow('greeter_p_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')))) {
            return $this->out(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans une minute.'], 429);
        }
        $g = $this->greeterFor($req);
        if ($g === null) {
            return $this->out(['ok' => false, 'message' => 'Ce lien n’est plus valable. Contactez la Maison.'], 404);
        }
        $in = (array) $req->get_json_params();
        if (trim((string) ($in['pay'] ?? '')) === '') {
            $in['pay'] = (string) (($g['pending']['pay'] ?? '') ?: ($g['pay'] ?? '')); // laissé vide : inchangé
        }
        try {
            Greeters::propose($g['id'], $in);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $this->alert('Greeter à valider · ' . $g['name'], $g['name'] . " a transmis ses informations.\nVérifiez-les dans la Console, onglet Partenaires › Greeters. Si le moyen de paiement a changé, confirmez-le par téléphone avant de payer.");
        return $this->out(['ok' => true, 'message' => 'Merci. La Maison vérifie vos informations et vous adressera vos prochaines missions.'], 200);
    }

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . self::PATH) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        status_header(200);
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Content-Type: text/html; charset=utf-8');
        echo self::page(esc_url_raw(rest_url(self::NS . '/')));
        exit;
    }

    public static function page(string $api): string
    {
        return str_replace('__API__', (string) json_encode($api), (string) file_get_contents(dirname(__DIR__, 2) . '/assets/greeter.html'));
    }

    /* ---------- Outils ---------- */

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function flex(array $row): array
    {
        return is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
    }

    /** Personne accueillie : le passager s'il est distinct, sinon la personne qui a réservé. @param array<string,mixed> $row */
    public static function lead(array $row): string
    {
        $p = self::flex($row)['passenger'] ?? null;
        $c = is_array($row['contact'] ?? null) ? $row['contact'] : [];
        return is_array($p) && !empty($p['name']) ? (string) $p['name'] : trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? ''));
    }

    /** Marge à jour, réservée au gérant et à qui voit les finances. @param array<string,mixed> $row @param array<string,mixed> $flex @return array<string,mixed>|null */
    private static function finance(array $row, array $flex): ?array
    {
        return current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE)
            ? \FCP\Horizon\Console\Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($row['details']['notes'] ?? ''), $row['details']) : null;
    }

    /** @param array<string,mixed> $flex */
    private function log(array &$flex, string $txt): void
    {
        $l = is_array($flex['greeter']['log'] ?? null) ? $flex['greeter']['log'] : [];
        $l[] = ['at' => time(), 'txt' => $txt];
        $flex['greeter']['log'] = array_slice($l, -20);
    }

    /** @param array<string,mixed> $row @param array<string,mixed> $flex */
    private function write(array $row, array $flex): void
    {
        $db = new SupabaseClient($this->config);
        $db->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
        // Retour réservé comme une course à part : son chauffeur doit connaître le Greeter confié depuis l'aller.
        $back = !empty($flex['return_ref']) ? $this->repo()->byReference((string) $flex['return_ref']) : null;
        if ($back !== null && !empty($back['details']['id'])) {
            $bf = self::flex($back);
            if (($bf['greeter_link'] ?? null) !== ($flex['greeter']['back'] ?? null)) {
                $bf['greeter_link'] = $flex['greeter']['back'] ?? null;
                $db->update('enquiry_details', ['id' => 'eq.' . $back['details']['id']], ['flexible_json' => $bf]);
            }
        }
    }

    /** @param array<string,mixed> $flex */
    private function introduceLeg(string $ref, array $flex, string $leg): void
    {
        $r = $leg === 'go' ? $ref : (string) ($flex['return_ref'] ?? '');
        if ($r !== '') {
            $this->introduce($r);
        }
    }

    /** Chauffeur et Greeter tous deux confirmés : chacun reçoit les coordonnées de l'autre, une fois par binôme. */
    public function introduce(string $ref): void
    {
        try {
            $row = $this->repo()->byReference($ref);
            if ($row === null || in_array((string) $row['status'], ['rejected', 'expired', 'closed'], true) || (string) ($row['details']['service_date'] ?? '') < wp_date('Y-m-d')) {
                return;
            }
            $flex = self::flex($row);
            $g = Greeters::meets($flex);
            $driver = Greeters::driverForGreeter($flex);
            $once = 'fcp_meet_' . md5($ref . '|' . $driver . '|' . implode('|', $g ?? []));
            if ($g === null || $driver === '' || get_transient($once)) {
                return;
            }
            set_transient($once, 1, 60 * DAY_IN_SECONDS);
            $when = wp_date('j F', (int) strtotime($row['details']['service_date'] . ' 12:00:00')) . ' à ' . str_replace(':', ' h ', substr((string) $row['details']['service_time'], 0, 5));
            $who = implode(' · ', array_filter([$g['who'], $g['phone']]));
            $c = \FCP\Horizon\Domain\Chauffeurs::find((string) ($flex['dispatch']['driver_id'] ?? ''));
            if ($c !== null) {
                (new PushNotifier($this->config))->notify('d:' . $c['id'], ['title' => 'Greeter confirmé · ' . $when, 'body' => $who, 'url' => DriverController::appLink($c) . '&m=' . rawurlencode($ref), 'tag' => 'greeter-' . $ref, 'ref' => $ref], DAY_IN_SECONDS);
                if (is_email($c['email'] ?? '')) {
                    $this->mail((string) $c['email'], 'Votre Greeter · ' . $when, 'Bonjour ' . strtok((string) $c['name'], ' ') . ",\n\nCourse " . $ref . ', ' . $when . ".\nGreeter : " . $who . "\n\nContactez-le directement pour convenir du point de rencontre. Il a également vos coordonnées.\n\nFrench Class Prestige");
                }
            }
            $m = is_array($flex['greeter']['go'] ?? null) ? $flex['greeter']['go'] : $flex['greeter_link'];
            $email = (string) (Greeters::find((string) $m['greeter'])['email'] ?? '');
            if ($email !== '') {
                $this->mail($email, 'Votre chauffeur · ' . $when, "Bonjour,\n\nMission du " . $when . ($m['flight'] !== '' ? ', vol ' . $m['flight'] : '') . ".\nChauffeur : " . $driver . "\n\nContactez-le directement pour convenir du point de rencontre. Il a également vos coordonnées.\n\nFrench Class Prestige");
            }
        } catch (\Throwable $e) {
            Logger::error('Mise en relation Greeter et chauffeur non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }

    private static function eur(float $n): string
    {
        return number_format($n, $n == floor($n) ? 0 : 2, ',', ' ') . ' €';
    }

    private function alert(string $subject, string $text): void
    {
        $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
        $this->mail($to, $subject, $text . "\n" . home_url('/console/'));
    }

    private function mail(string $to, string $subject, string $text): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $html = '<p style="font:15px/1.6 Helvetica,Arial,sans-serif;color:#0B1F3A">' . nl2br(make_clickable(esc_html($text))) . '</p>';
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', $to, $subject, $html, $text);
            return true;
        } catch (\Throwable $e) {
            Logger::error('E-mail Greeter non envoyé', ['error' => $e->getMessage()]);
            return false;
        }
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
