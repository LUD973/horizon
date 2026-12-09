<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Admin\BackOffice;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Accès de l'équipe (dispatcher, assistante) à la Console, HORS de WordPress.
 *
 *  - La Console est servie sur /console/ : une page de la Maison, sans menu ni barre WordPress.
 *  - Connexion sans mot de passe : l'e-mail reçoit un lien valable 20 minutes, à usage unique.
 *  - Le gérant ajoute et retire les membres depuis la Console (onglet Équipe).
 *  - L'administration WordPress et la connexion par mot de passe sont fermées à l'équipe.
 *
 * Routes (fcp/v1) :
 *   POST /console-auth/login  { email }        → envoie le lien (réponse identique si l'adresse est inconnue)
 *   GET  /console-auth/manifest                → application installable
 *   GET  /console/team                         → membres (gérant)
 *   POST /console/team { name, email, role }   → ajoute un membre et lui envoie son accès (gérant)
 *   POST /console/team/remove { id }           → retire un membre et coupe ses sessions (gérant)
 */
final class TeamAccess
{
    private const NS = 'fcp/v1';
    private const TEAM_ROLES = ['fcp_dispatcher' => 'Dispatcher', 'fcp_assistant' => 'Assistante', 'fcp_team' => 'Équipe'];
    private const PROFILES = 'fcp_team_profiles';
    private const TOKEN_TTL = 20 * MINUTE_IN_SECONDS;

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('template_redirect', [$this, 'serve'], 0);
        add_action('admin_init', [$this, 'blockAdmin'], 0);
        add_filter('show_admin_bar', [$this, 'adminBar']);
        add_filter('authenticate', [$this, 'noPassword'], 40, 1);
        add_filter('login_redirect', [$this, 'loginRedirect'], 20, 3);
        add_action('rest_api_init', [$this, 'routes']);
    }

    public static function url(): string
    {
        return home_url('/console/');
    }

    /** Membre de l'équipe (pas le gérant). */
    public static function isTeam($user): bool
    {
        return $user instanceof \WP_User && $user->ID > 0 && array_intersect(array_keys(self::TEAM_ROLES), (array) $user->roles) !== []
            && !user_can($user, Roles::MANAGE);
    }

    /* ---------- WordPress fermé à l'équipe ---------- */

    public function blockAdmin(): void
    {
        if (wp_doing_ajax() || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        if (self::isTeam(wp_get_current_user())) {
            wp_safe_redirect(self::url());
            exit;
        }
    }

    /** @param bool $show */
    public function adminBar($show): bool
    {
        return self::isTeam(wp_get_current_user()) ? false : (bool) $show;
    }

    /**
     * Pas de connexion par mot de passe pour l'équipe : uniquement par lien, sur /console/.
     * @param mixed $user
     * @return mixed
     */
    public function noPassword($user)
    {
        if (self::isTeam($user)) {
            return new \WP_Error('fcp_console_link', 'Votre accès se fait par lien de connexion, sur ' . esc_html(self::url()) . '.');
        }
        return $user;
    }

    /** @param mixed $user */
    public function loginRedirect(string $to, string $requested, $user): string
    {
        return self::isTeam($user) ? self::url() : $to;
    }

    /* ---------- La page /console/ ---------- */

    private static function isConsolePath(): bool
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        return rtrim($path, '/') === $home . '/console';
    }

    public function serve(): void
    {
        if (!self::isConsolePath()) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');

        // 1. Lien de connexion reçu par e-mail.
        $t = isset($_GET['t']) ? (string) wp_unslash($_GET['t']) : '';
        if ($t !== '') {
            $uid = preg_match('/^[a-f0-9]{64}$/', $t) ? (int) get_transient('fcp_ct_' . hash('sha256', $t)) : 0;
            if ($uid > 0) {
                delete_transient('fcp_ct_' . hash('sha256', $t));
            }
            $u = $uid > 0 ? get_user_by('id', $uid) : false;
            if ($u && user_can($u, BackOffice::CAP)) {
                wp_set_current_user($u->ID);
                wp_set_auth_cookie($u->ID, true, is_ssl());
                update_user_meta($u->ID, 'fcp_console_last_login', time());
                wp_safe_redirect(self::url());
                exit;
            }
            $this->page('', 'Ce lien n’est plus valable. Demandez-en un nouveau ci-dessous.');
            exit;
        }

        // 2. Déconnexion.
        if (isset($_GET['sortir']) && is_user_logged_in()) {
            if (wp_verify_nonce((string) ($_GET['_n'] ?? ''), 'fcp_console_out')) {
                wp_logout();
            }
            wp_safe_redirect(self::url());
            exit;
        }

        // 3. Console (connecté) ou écran de connexion.
        $this->page(current_user_can(BackOffice::CAP) ? 'console' : '', '');
        exit;
    }

    private function page(string $view, string $msg): void
    {
        status_header(200);
        $v = FCP_HORIZON_VERSION;
        $css = esc_url(FCP_HORIZON_URL . 'assets/css/console.css?ver=' . $v);
        $js = esc_url(FCP_HORIZON_URL . 'assets/js/console.js?ver=' . $v);
        $mjs = esc_url(FCP_HORIZON_URL . 'assets/js/membership-console.js?ver=' . $v);
        $icon = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/img/icon.png';
        $logo = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png';
        $out = '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">'
            . '<meta name="robots" content="noindex, nofollow"><meta name="theme-color" content="#0B1F3A">'
            . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes">'
            . '<meta name="apple-mobile-web-app-title" content="FCP Console"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">'
            . '<title>Console · French Class Prestige</title>'
            . '<link rel="manifest" href="' . esc_url(rest_url(self::NS . '/console-auth/manifest')) . '">'
            . '<link rel="apple-touch-icon" href="' . esc_url($icon) . '"><link rel="icon" href="' . esc_url($icon) . '">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Jost:wght@300;400;500;600&display=swap">';

        if ($view === 'console') {
            $u = wp_get_current_user();
            $cfg = [
                'api'    => esc_url_raw(rest_url('fcp/v1/console/')),
                'nonce'  => wp_create_nonce('wp_rest'),
                'today'  => wp_date('Y-m-d'),
                'user'   => (string) $u->display_name,
                'role'   => Roles::label(),
                'can'    => Roles::rights(),
                'front'  => true,
                'live'   => \FCP\Horizon\Support\Live::client('console', 'all'),
                'logout' => add_query_arg(['sortir' => 1, '_n' => wp_create_nonce('fcp_console_out')], self::url()),
            ];
            $out .= '<link rel="stylesheet" href="' . $css . '">'
                . '<style>html,body{margin:0;background:#F6F1E7}body .fcpc{margin:0;min-height:100vh}body .fcpc-top{top:0}</style></head>'
                . '<body class="fcpc-front fcpc-full"><div id="fcp-console" class="fcpc"><div class="fcpc-loading">Chargement de la Console…</div></div>'
                . '<script>window.FCP_CONSOLE=' . wp_json_encode($cfg) . ';</script><script src="' . $mjs . '"></script><script src="' . $js . '"></script></body></html>';
            echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- construit et échappé ci-dessus
            return;
        }

        $api = esc_url_raw(rest_url(self::NS . '/console-auth/login'));
        $out .= '<style>'
            . 'html,body{margin:0;min-height:100%;background:#0B1F3A;color:#F6F1E7;font-family:Jost,system-ui,sans-serif;font-weight:300}'
            . '.w{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px 22px;box-sizing:border-box}'
            . '.c{width:100%;max-width:400px;display:flex;flex-direction:column;gap:18px}'
            . '.c img{width:170px;height:auto}.k{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:#C9A867}'
            . 'h1{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:40px;line-height:1.05;margin:0}'
            . 'p{margin:0;font-size:14px;line-height:1.6;color:rgba(246,241,231,.78)}'
            . 'label{display:flex;flex-direction:column;gap:8px;font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#C9A867}'
            . 'input{height:50px;border:0;border-bottom:1px solid rgba(246,241,231,.4);background:transparent;color:#F6F1E7;font:inherit;font-size:17px;letter-spacing:0;text-transform:none;outline:none}'
            . 'button{height:52px;border:0;border-radius:2px;background:#C6A15B;color:#0B1F3A;font:inherit;font-size:12px;font-weight:500;letter-spacing:.18em;text-transform:uppercase;cursor:pointer}'
            . 'button[disabled]{opacity:.6}.m{font-size:14px;color:#E2C58A}.e{color:#F0B4A8}'
            . '</style></head><body><div class="w"><form class="c" id="f" novalidate>'
            . '<img src="' . esc_url($logo) . '" alt="French Class Prestige">'
            . '<span class="k">Console de la Maison</span><h1>Accès de l’équipe</h1>'
            . '<p>Saisissez votre adresse e-mail : vous recevez un lien de connexion, valable 20 minutes. Aucun mot de passe.</p>'
            . ($msg !== '' ? '<p class="m e">' . esc_html($msg) . '</p>' : '')
            . '<label>Adresse e-mail<input type="email" name="email" autocomplete="email" inputmode="email" required placeholder="vous@frenchclassprestige.com"></label>'
            . '<button type="submit">Recevoir mon lien</button><p class="m" id="m" role="status"></p></form></div>'
            . '<script>(function(){var f=document.getElementById("f"),m=document.getElementById("m"),b=f.querySelector("button");'
            . 'f.addEventListener("submit",function(e){e.preventDefault();var v=f.email.value.trim();if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(v)){m.className="m e";m.textContent="Indiquez une adresse e-mail valide.";return;}'
            . 'b.disabled=true;m.className="m";m.textContent="Envoi…";'
            . 'fetch(' . wp_json_encode($api) . ',{method:"POST",headers:{"Content-Type":"application/json"},credentials:"same-origin",body:JSON.stringify({email:v})})'
            . '.then(function(r){return r.json().then(function(j){return{s:r.status,j:j};});})'
            . '.then(function(o){b.disabled=false;if(o.j&&o.j.ok){m.className="m";m.textContent="Si cette adresse fait partie de l’équipe, votre lien vient de partir. Regardez votre boîte de réception.";}else{m.className="m e";m.textContent=(o.j&&o.j.message)||"L’envoi n’a pas abouti. Réessayez.";}})'
            . '.catch(function(){b.disabled=false;m.className="m e";m.textContent="Connexion interrompue. Réessayez.";});});})();</script></body></html>';
        echo $out; // phpcs:ignore WordPress.Security.EscapeOutput -- construit et échappé ci-dessus
    }

    /* ---------- API ---------- */

    public function routes(): void
    {
        $open = '__return_true';
        $manage = static fn (): bool => current_user_can(Roles::MANAGE);
        register_rest_route(self::NS, '/console-auth/login', ['methods' => 'POST', 'callback' => [$this, 'login'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/console-auth/manifest', ['methods' => 'GET', 'callback' => [$this, 'manifest'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/console/team', ['methods' => 'GET', 'callback' => [$this, 'team'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/team', ['methods' => 'POST', 'callback' => [$this, 'add'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/team/remove', ['methods' => 'POST', 'callback' => [$this, 'remove'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/team/perms', ['methods' => 'POST', 'callback' => [$this, 'perms'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/team/profiles', ['methods' => 'POST', 'callback' => [$this, 'saveProfiles'], 'permission_callback' => $manage]);
        register_rest_route(self::NS, '/console/team/link', ['methods' => 'POST', 'callback' => [$this, 'resend'], 'permission_callback' => $manage]);
    }

    public function login(WP_REST_Request $request): WP_REST_Response
    {
        $done = self::noStore(new WP_REST_Response(['ok' => true], 200));
        $email = sanitize_email((string) $request->get_param('email'));
        if ($email === '' || !is_email($email)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Indiquez une adresse e-mail valide.'], 422);
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $limiter = new RateLimiter(5);
        if (!$limiter->allow('console_login_' . $ip) || !$limiter->allow('console_login_' . strtolower($email))) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $u = get_user_by('email', $email);
        if (!$u || !user_can($u, BackOffice::CAP)) {
            return $done; // même réponse : on ne révèle pas qui fait partie de l'équipe
        }
        try {
            $this->sendLink($u, false);
        } catch (\Throwable $e) {
            Logger::error('Console login link failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Le lien n’a pas pu être envoyé. Réessayez dans un instant.'], 503);
        }
        return $done;
    }

    public function manifest(): WP_REST_Response
    {
        $icon = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/img/icon.png';
        $r = new WP_REST_Response([
            'name'             => 'Console · French Class Prestige',
            'short_name'       => 'FCP Console',
            'id'               => self::url(),
            'start_url'        => self::url(),
            'scope'            => self::url(),
            'display'          => 'standalone',
            'lang'             => 'fr',
            'background_color' => '#0B1F3A',
            'theme_color'      => '#0B1F3A',
            'icons'            => [['src' => $icon, 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any']],
        ], 200);
        $r->header('Content-Type', 'application/manifest+json');
        $r->header('X-Robots-Tag', 'noindex');
        return $r;
    }

    public function team(): WP_REST_Response
    {
        $users = get_users(['role__in' => array_keys(self::TEAM_ROLES), 'orderby' => 'display_name']);
        $list = array_map(static function (\WP_User $u): array {
            $role = array_values(array_intersect(array_keys(self::TEAM_ROLES), (array) $u->roles))[0] ?? '';
            $last = (int) get_user_meta($u->ID, 'fcp_console_last_login', true);
            $profile = (string) get_user_meta($u->ID, 'fcp_profile', true);
            $pname = (string) get_user_meta($u->ID, 'fcp_profile_name', true);
            return [
                'id'      => $u->ID,
                'name'    => (string) $u->display_name,
                'email'   => (string) $u->user_email,
                'role'    => $role,
                'profile' => $profile !== '' ? $profile : ($role === 'fcp_dispatcher' ? 'dispatcher' : ($role === 'fcp_assistant' ? 'assistante' : 'custom')),
                'label'   => $pname !== '' ? $pname : (self::TEAM_ROLES[$role] ?? ''),
                'perms'   => array_values(array_filter(array_keys(Roles::PERMS), static fn ($c) => user_can($u, $c))),
                'last'    => $last > 0 ? wp_date('j M Y à H\hi', $last) : '',
            ];
        }, $users);
        $catalog = [];
        foreach (Roles::PERMS as $cap => [$group, $label]) {
            $catalog[] = ['cap' => $cap, 'group' => $group, 'label' => $label];
        }
        return self::noStore(new WP_REST_Response(['ok' => true, 'team' => $list, 'url' => self::url(), 'profiles' => self::profiles(), 'catalog' => $catalog], 200));
    }

    public function add(WP_REST_Request $request): WP_REST_Response
    {
        $name = trim(sanitize_text_field((string) $request->get_param('name')));
        $email = sanitize_email((string) $request->get_param('email'));
        $profile = self::profile((string) $request->get_param('profile'));
        $role = 'fcp_team';
        if (mb_strlen($name) < 2 || !is_email($email) || $profile === null) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Indiquez le nom, une adresse e-mail valide et le rôle.'], 422);
        }
        $u = get_user_by('email', $email);
        if ($u && (user_can($u, Roles::MANAGE) || array_intersect(['administrator', 'editor', 'author'], (array) $u->roles) !== [])) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Cette adresse correspond déjà à un compte d’administration du site.'], 409);
        }
        if ($u) {
            $u->set_role($role);
            wp_update_user(['ID' => $u->ID, 'display_name' => $name]);
        } else {
            $login = sanitize_user(strtolower(strtok($email, '@')) . '-fcp', true);
            $base = $login;
            $i = 2;
            while (username_exists($login)) {
                $login = $base . $i++;
            }
            $parts = preg_split('/\s+/', $name) ?: [$name];
            $id = wp_insert_user([
                'user_login'   => $login,
                'user_email'   => $email,
                'user_pass'    => wp_generate_password(40, true, true),
                'display_name' => $name,
                'first_name'   => (string) array_shift($parts),
                'last_name'    => implode(' ', $parts),
                'role'         => $role,
            ]);
            if (is_wp_error($id)) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Le compte n’a pas pu être créé : ' . $id->get_error_message()], 422);
            }
            $u = get_user_by('id', $id);
        }
        self::apply($u, $profile['perms'], $profile['id'], $profile['name']);
        $sent = true;
        try {
            $this->sendLink($u, true);
        } catch (\Throwable $e) {
            Logger::error('Console invite failed', ['error' => $e->getMessage()]);
            $sent = false;
        }
        return $this->withTeam(['ok' => true, 'sent' => $sent]);
    }

    public function resend(WP_REST_Request $request): WP_REST_Response
    {
        $u = get_user_by('id', (int) $request->get_param('id'));
        if (!$u || !self::isTeam($u)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Membre introuvable.'], 404);
        }
        try {
            $this->sendLink($u, true);
        } catch (\Throwable $e) {
            return new WP_REST_Response(['ok' => false, 'message' => 'L’e-mail n’a pas pu être envoyé.'], 503);
        }
        return self::noStore(new WP_REST_Response(['ok' => true], 200));
    }

    public function remove(WP_REST_Request $request): WP_REST_Response
    {
        $u = get_user_by('id', (int) $request->get_param('id'));
        if (!$u || !self::isTeam($u)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Membre introuvable.'], 404);
        }
        foreach (array_keys(self::TEAM_ROLES) as $r) {
            $u->remove_role($r);
        }
        foreach (array_keys(Roles::PERMS) as $cap) {
            $u->remove_cap($cap);
        }
        delete_user_meta($u->ID, 'fcp_profile');
        delete_user_meta($u->ID, 'fcp_profile_name');
        \WP_Session_Tokens::get_instance($u->ID)->destroy_all();
        return $this->withTeam(['ok' => true]);
    }

    /** Droits d'un membre, case par case : { id, perms[] } (le membre devient « personnalisé ») ou { id, profile }. */
    public function perms(WP_REST_Request $request): WP_REST_Response
    {
        $u = get_user_by('id', (int) $request->get_param('id'));
        if (!$u || !self::isTeam($u)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Membre introuvable.'], 404);
        }
        $pid = (string) $request->get_param('profile');
        if ($pid !== '' && $pid !== 'custom') {
            $p = self::profile($pid);
            if ($p === null) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Rôle introuvable.'], 404);
            }
            self::apply($u, $p['perms'], $p['id'], $p['name']);
        } else {
            $perms = $request->get_param('perms');
            self::apply($u, is_array($perms) ? array_map('strval', $perms) : [], 'custom', 'Personnalisé');
        }
        return $this->withTeam(['ok' => true]);
    }

    /** Rôles du gérant : [{ id?, name, perms[] }]. Les membres qui suivent un rôle reçoivent ses nouveaux droits. */
    public function saveProfiles(WP_REST_Request $request): WP_REST_Response
    {
        $in = $request->get_param('profiles');
        if (!is_array($in) || count($in) > 20) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Liste de rôles invalide.'], 422);
        }
        $out = [];
        $ids = [];
        foreach ($in as $p) {
            $name = trim(mb_substr(sanitize_text_field((string) ($p['name'] ?? '')), 0, 40));
            if (mb_strlen($name) < 2) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Chaque rôle a besoin d’un nom.'], 422);
            }
            $id = sanitize_key((string) ($p['id'] ?? ''));
            if ($id === '' || $id === 'custom' || isset($ids[$id])) {
                $id = sanitize_key(remove_accents($name)) ?: 'role';
                $base = $id;
                $i = 2;
                while (isset($ids[$id]) || $id === 'custom') {
                    $id = $base . '-' . $i++;
                }
            }
            $ids[$id] = true;
            $perms = array_values(array_intersect(array_keys(Roles::PERMS), array_map('strval', is_array($p['perms'] ?? null) ? $p['perms'] : [])));
            $out[] = ['id' => $id, 'name' => $name, 'perms' => $perms];
        }
        $removed = array_diff(array_column(self::profiles(), 'id'), array_keys($ids));
        update_option(self::PROFILES, $out, false);
        foreach (get_users(['role__in' => array_keys(self::TEAM_ROLES)]) as $u) {
            $pid = (string) get_user_meta($u->ID, 'fcp_profile', true);
            foreach ($out as $p) {
                if ($p['id'] === $pid) {
                    self::apply($u, $p['perms'], $p['id'], $p['name']);
                }
            }
            if (in_array($pid, $removed, true)) { // rôle supprimé : la personne garde ses droits, en « personnalisé »
                update_user_meta($u->ID, 'fcp_profile', 'custom');
                update_user_meta($u->ID, 'fcp_profile_name', 'Personnalisé');
            }
        }
        return $this->withTeam(['ok' => true]);
    }

    /** @return array<int,array{id:string,name:string,perms:array<int,string>}> */
    public static function profiles(): array
    {
        $p = get_option(self::PROFILES);
        return is_array($p) && $p !== [] ? $p : Roles::DEFAULT_PROFILES;
    }

    /** @return array{id:string,name:string,perms:array<int,string>}|null */
    private static function profile(string $id): ?array
    {
        foreach (self::profiles() as $p) {
            if ($p['id'] === $id) {
                return $p;
            }
        }
        return null;
    }

    /** @param array<int,string> $perms */
    private static function apply(\WP_User $u, array $perms, string $profileId, string $profileName): void
    {
        foreach (['fcp_dispatcher', 'fcp_assistant'] as $old) {
            $u->remove_role($old);
        }
        if (!in_array('fcp_team', (array) $u->roles, true)) {
            $u->add_role('fcp_team');
        }
        foreach (array_keys(Roles::PERMS) as $cap) {
            if (in_array($cap, $perms, true)) {
                $u->add_cap($cap, true);
            } else {
                $u->remove_cap($cap);
            }
        }
        update_user_meta($u->ID, 'fcp_profile', $profileId);
        update_user_meta($u->ID, 'fcp_profile_name', $profileName);
    }

    /** @param array<string,mixed> $extra */
    private function withTeam(array $extra): WP_REST_Response
    {
        $t = $this->team()->get_data();
        return self::noStore(new WP_REST_Response($extra + (is_array($t) ? $t : []), 200));
    }

    /* ---------- E-mail ---------- */

    private function sendLink(\WP_User $u, bool $invite): void
    {
        $brevo = new BrevoClient($this->config);
        if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
            throw new \RuntimeException('mail_not_configured');
        }
        $token = bin2hex(random_bytes(32));
        set_transient('fcp_ct_' . hash('sha256', $token), $u->ID, $invite ? 7 * DAY_IN_SECONDS : self::TOKEN_TTL);
        $url = add_query_arg('t', $token, self::url());
        $first = (string) ($u->first_name !== '' ? $u->first_name : $u->display_name);
        $hello = $first !== '' ? 'Bonjour ' . esc_html($first) . ',' : 'Bonjour,';
        $lead = $invite
            ? 'Vous avez désormais accès à la Console de la Maison. Ce premier lien est valable 7 jours. Ensuite, rendez-vous sur <b>' . esc_html(self::url()) . '</b> et saisissez votre e-mail : un nouveau lien vous est envoyé à chaque connexion.'
            : 'Voici votre lien pour ouvrir la Console. Il est valable 20 minutes et ne sert qu’une fois.';
        $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:32px 16px"><div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5dcc8;padding:32px">'
            . '<p style="font-size:13px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 16px">French Class Prestige · Console</p>'
            . '<p style="font-size:18px;color:#0B1F3A">' . $hello . '</p>'
            . '<p style="font-size:16px;color:#0B1F3A;line-height:1.6">' . $lead . '</p>'
            . '<p style="margin:28px 0"><a href="' . esc_url($url) . '" style="display:inline-block;background:#C6A15B;color:#0B1F3A;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:13px;letter-spacing:2px;text-transform:uppercase;padding:14px 26px">Ouvrir la Console</a></p>'
            . '<p style="font-size:13px;color:#555;line-height:1.6">Sur votre téléphone, vous pouvez l’ajouter à l’écran d’accueil pour l’ouvrir comme une application. Ce lien est personnel : ne le transférez pas.</p>'
            . '</div></div>';
        $text = ($first !== '' ? 'Bonjour ' . $first . ",\n\n" : "Bonjour,\n\n")
            . ($invite ? "Vous avez désormais accès à la Console de la Maison (lien valable 7 jours) :\n" : "Votre lien pour ouvrir la Console (valable 20 minutes, un seul usage) :\n")
            . $url . "\n\nEnsuite, connectez-vous sur " . self::url() . ' avec votre e-mail.';
        $brevo->sendEmail(
            $this->config->get('FCP_MAIL_FROM'),
            $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'),
            (string) $u->user_email,
            $invite ? 'Votre accès à la Console · French Class Prestige' : 'Votre lien de connexion · Console French Class Prestige',
            $html,
            $text
        );
    }

    private static function noStore(WP_REST_Response $r): WP_REST_Response
    {
        $r->header('Cache-Control', 'no-store, private');
        return $r;
    }
}
