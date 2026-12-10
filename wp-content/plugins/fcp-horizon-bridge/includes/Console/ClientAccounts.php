<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\ClientPreferences;
use FCP\Horizon\Domain\ClientTier;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Onglet Clients de la Console : rechercher un client, créer son compte à sa place
 * (sans qu'il s'inscrive), lui envoyer son invitation à Mon espace.
 *
 * Le client n'a pas de mot de passe : l'invitation l'envoie sur Mon espace, où il saisit son e-mail
 * et reçoit un code. Une adresse déjà connue n'est jamais écrasée : la Console l'indique simplement.
 */
final class ClientAccounts
{
    private const NS = 'fcp/v1';
    public const VIEW = 'fcp_view_clients';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(self::VIEW);
            $create = static fn (): bool => current_user_can(Roles::MANAGE) || (current_user_can(self::VIEW) && current_user_can(Roles::CREATE));
            // Les comptes partenaires se gèrent aussi depuis l'onglet Partenaires.
            $accView = static fn (): bool => $view() || current_user_can(PartnerHub::VIEW);
            $accEdit = static fn (): bool => $create() || (current_user_can(PartnerHub::VIEW) && current_user_can(Roles::CREATE));
            register_rest_route(self::NS, '/console/clients', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/clients', ['methods' => 'POST', 'callback' => [$this, 'create'], 'permission_callback' => $create]);
            register_rest_route(self::NS, '/console/clients/status', ['methods' => 'POST', 'callback' => [$this, 'status'], 'permission_callback' => $create]);
            register_rest_route(self::NS, '/console/clients/invite', ['methods' => 'POST', 'callback' => [$this, 'invite'], 'permission_callback' => $accEdit]);
            register_rest_route(self::NS, '/console/accounts', ['methods' => 'GET', 'callback' => [$this, 'accounts'], 'permission_callback' => $accView]);
            register_rest_route(self::NS, '/console/accounts', ['methods' => 'POST', 'callback' => [$this, 'accountsSave'], 'permission_callback' => $accEdit]);
        });
    }

    public function list(WP_REST_Request $req): WP_REST_Response
    {
        $q = trim(mb_substr(sanitize_text_field((string) $req->get_param('q')), 0, 60));
        $params = [
            'select' => 'id,type,client_tier,first_name,last_name,email,phone,preferred_language,created_at,portal_preferences',
            'order'  => 'created_at.desc',
            'limit'  => '60',
        ];
        if ($q !== '') {
            $like = '*' . str_replace(['*', ',', '(', ')'], '', $q) . '*';
            $digits = preg_replace('/\D/', '', $q) ?? '';
            $or = ['first_name.ilike.' . $like, 'last_name.ilike.' . $like, 'email.ilike.' . $like];
            if (strlen($digits) >= 4) {
                $or[] = 'phone.ilike.*' . substr($digits, -8) . '*';
            }
            $params['or'] = '(' . implode(',', $or) . ')';
        }
        try {
            $rows = (new SupabaseClient($this->config))->select('contacts', $params);
        } catch (\Throwable $e) {
            Logger::error('Clients illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Liste des clients indisponible.'], 503);
        }
        $out = array_map(static fn (array $c): array => [
            'id'      => (string) $c['id'],
            'type'    => ClientTier::type($c['type'] ?? null),
            'tier'    => ClientTier::tier($c['client_tier'] ?? null),
            'first'   => (string) ($c['first_name'] ?? ''),
            'last'    => (string) ($c['last_name'] ?? ''),
            'email'   => (string) ($c['email'] ?? ''),
            'phone'   => (string) ($c['phone'] ?? ''),
            'lang'    => (string) ($c['preferred_language'] ?? 'fr'),
            'referred_by' => (string) get_option('fcp_ref_' . md5((string) $c['id']), ''),
            'since'   => !empty($c['created_at']) ? wp_date('j M Y', (int) strtotime((string) $c['created_at'])) : '',
            'invited' => (string) get_option('fcp_inv_' . md5((string) $c['id']), ''),
            'prefs'   => is_array($c['portal_preferences'] ?? null) && $c['portal_preferences'] !== [],
            // Fiche client de la Console : préférences à bord lisibles, une par ligne.
            'prefsList' => ClientPreferences::lines(ClientPreferences::normalize($c['portal_preferences'] ?? [])),
        ], $rows);
        $tiers = [];
        foreach (ClientTier::TIERS as $k => [$label, , $mgr]) {
            $tiers[] = ['id' => $k, 'label' => $label, 'manager' => $mgr];
        }
        return $this->out(['ok' => true, 'items' => $out, 'tiers' => $tiers, 'manager' => current_user_can(Roles::MANAGE)], 200);
    }

    public function create(WP_REST_Request $req): WP_REST_Response
    {
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $req->get_param($k)), 0, $n));
        $first = $t('first', 60);
        $last = $t('last', 60);
        $email = strtolower(sanitize_email((string) $req->get_param('email')));
        $raw = $t('phone', 24);
        $phone = (str_starts_with($raw, '+') ? '+' : '') . (preg_replace('/\D/', '', $raw) ?? '');
        $lang = (string) $req->get_param('lang') === 'en' ? 'en' : 'fr';
        $type = (string) $req->get_param('type') === 'company' ? 'company' : 'individual';
        $tier = ClientTier::tier($req->get_param('tier'));
        if (!ClientTier::canSet($tier, current_user_can(Roles::MANAGE))) {
            $tier = 'standard';
        }
        if (mb_strlen($first) < 2 || $last === '') {
            return $this->out(['ok' => false, 'message' => 'Indiquez le prénom et le nom du client.'], 422);
        }
        if (!is_email($email)) {
            return $this->out(['ok' => false, 'message' => 'Une adresse e-mail valide est nécessaire : c’est son identifiant pour Mon espace.'], 422);
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 9) {
            return $this->out(['ok' => false, 'message' => 'Indiquez un numéro de téléphone joignable.'], 422);
        }
        try {
            $client = new SupabaseClient($this->config);
            $existing = $client->select('contacts', ['email' => 'ilike.' . addcslashes($email, '\\%_*'), 'select' => 'id,first_name,last_name', 'limit' => '1']);
            $exists = isset($existing[0]['id']);
            $id = $exists ? (string) $existing[0]['id'] : (new ContactRepository($client))->matchOrCreate([
                'type' => $type, 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $phone,
                'preferred_language' => $lang, 'preferred_channel' => 'whatsapp', 'client_tier' => $tier,
            ], false);
        } catch (\Throwable $e) {
            Logger::error('Création client impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le compte n’a pas pu être créé. Réessayez.'], 503);
        }
        $ref = self::cleanReferrer((string) $req->get_param('referred_by'));
        if ($ref !== '') {
            // En attendant la table des recommandations : qui a recommandé la Maison à ce client.
            update_option('fcp_ref_' . md5($id), $ref, false);
        }
        $sent = false;
        if ($req->get_param('invite')) {
            $sent = $this->sendInvite($id, $email, $exists ? (string) ($existing[0]['first_name'] ?? $first) : $first, $lang);
        }
        Logger::info('Compte client créé depuis la Console', ['contact' => $id, 'by' => get_current_user_id(), 'existing' => $exists]);
        return $this->out([
            'ok'      => true,
            'id'      => $id,
            'exists'  => $exists,
            'sent'    => $sent,
            'message' => $exists ? 'Ce client existait déjà (même e-mail) : sa fiche est conservée telle quelle.' : '',
        ], 200);
    }

    /** Particulier ou entreprise, et rang (habitué, VIP ; Silver, Gold, Black réservés au gérant). */
    public function status(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id)) {
            return $this->out(['ok' => false, 'message' => 'Client introuvable.'], 404);
        }
        $patch = [];
        if ($req->has_param('type')) {
            $patch['type'] = ClientTier::type($req->get_param('type'));
        }
        if ($req->has_param('tier')) {
            $tier = (string) $req->get_param('tier');
            if (!ClientTier::canSet($tier, current_user_can(Roles::MANAGE))) {
                return $this->out(['ok' => false, 'message' => 'Les statuts du membership sont attribués par le gérant.'], 403);
            }
            $patch['client_tier'] = $tier;
        }
        if ($patch === []) {
            return $this->out(['ok' => false, 'message' => 'Rien à modifier.'], 422);
        }
        try {
            (new SupabaseClient($this->config))->update('contacts', ['id' => 'eq.' . $id], $patch);
        } catch (\Throwable $e) {
            Logger::error('Statut client non enregistré', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le statut n’a pas pu être enregistré.'], 503);
        }
        Logger::info('Statut client modifié', ['contact' => $id, 'by' => get_current_user_id()] + $patch);
        return $this->out(['ok' => true], 200);
    }

    public function invite(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id)) {
            return $this->out(['ok' => false, 'message' => 'Client introuvable.'], 404);
        }
        $rows = (new SupabaseClient($this->config))->select('contacts', ['id' => 'eq.' . $id, 'select' => 'id,first_name,email,preferred_language', 'limit' => '1']);
        $c = $rows[0] ?? null;
        if ($c === null || !is_email((string) ($c['email'] ?? ''))) {
            return $this->out(['ok' => false, 'message' => 'Ce client n’a pas d’adresse e-mail.'], 422);
        }
        $ok = $this->sendInvite($id, (string) $c['email'], (string) ($c['first_name'] ?? ''), (string) ($c['preferred_language'] ?? 'fr'));
        return $this->out(['ok' => $ok, 'message' => $ok ? '' : 'L’invitation n’est pas partie : vérifiez la configuration des e-mails (Brevo).'], $ok ? 200 : 503);
    }

    /** « M. Lambert », « Mme Durand », « Claire Durand » : texte court, sans balise. */
    private static function cleanReferrer(string $v): string
    {
        $v = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($v)) ?? '');
        return mb_substr($v, 0, 60);
    }

    /**
     * E-mail de bienvenue dans Mon espace : l'expérience commence ici.
     * Sans mot de passe ni lien à durée limitée : le client se connecte quand il veut, avec un code.
     * Si un client a recommandé la Maison, il est nommé et remercié.
     */
    private function sendInvite(string $id, string $email, string $first, string $lang): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $en = $lang === 'en';
            $url = home_url($en ? '/en/my-space/' : '/mon-espace/');
            $first = \FCP\Horizon\Support\PersonName::first($first);
            $ref = self::cleanReferrer((string) get_option('fcp_ref_' . md5($id), ''));
            $signer = trim((string) $this->config->get('FCP_MAIL_SIGNER', ''));
            $wa = preg_replace('/\D/', '', (string) $this->config->get('FCP_WHATSAPP_NUMBER', '')) ?? '';
            $e = static fn (string $t): string => esc_html($t);

            if ($en) {
                $hello = $first !== '' ? 'Dear ' . $first . ',' : 'Dear guest,';
                $paras = [
                    $ref !== '' ? $ref . ' did us the honour of recommending the Maison to you. We are deeply grateful to them, and we thank you in turn for the trust you are placing in us.' : 'It is a pleasure to welcome you to French Class Prestige.',
                    'Your personal space is now open. It will accompany you before, during and after each journey: book in a few moments, follow your chauffeur’s arrival, find your receipts, and share how you like to travel — temperature on board, music, water, quiet or conversation. We pass your preferences on to every chauffeur, so you never have to repeat them.',
                    'Behind this space is a team that knows you by name. For any request, even the most particular, simply write to us: we will answer you personally.',
                ];
                $btn = 'Discover my space';
                $how = 'No password needed: enter this e-mail address and you will receive a 6-digit code. On your phone, you can then add your space to the home screen, like an app.';
                $close = 'We look forward to accompanying you very soon.';
                $sign = $signer !== '' ? $signer : 'The French Class Prestige team';
                $subject = $ref !== '' ? 'Recommended by ' . $ref . ' — welcome to French Class Prestige' : 'Welcome to French Class Prestige' . ($first !== '' ? ', ' . $first : '');
                $ps = $wa !== '' ? 'P.S. Travelling soon? Write to us on WhatsApp and we will take care of everything.' : 'P.S. Travelling soon? Simply reply to this message and we will take care of everything.';
            } else {
                $hello = $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,';
                $paras = [
                    $ref !== '' ? $ref . ' nous a fait l’honneur de nous recommander auprès de vous. Nous l’en remercions chaleureusement, et vous remercions à notre tour de la confiance que vous nous accordez.' : 'C’est un plaisir de vous accueillir parmi les clients de la Maison.',
                    'Votre espace personnel est désormais ouvert. Il vous accompagnera avant, pendant et après chacun de vos déplacements : réserver en quelques instants, suivre l’arrivée de votre chauffeur, retrouver vos reçus, et nous confier vos préférences — la température à bord, la musique, l’eau, le silence ou la conversation. Nous les transmettons à chaque chauffeur, pour que vous n’ayez jamais à les répéter.',
                    'Derrière cet espace, il y a une équipe qui vous connaît par votre nom. Pour toute demande, même la plus particulière, écrivez-nous : nous vous répondrons personnellement.',
                ];
                $btn = 'Découvrir mon espace';
                $how = 'Aucun mot de passe : saisissez simplement cette adresse e-mail, un code à 6 chiffres vous est envoyé. Sur votre téléphone, vous pourrez ensuite ajouter votre espace à l’écran d’accueil, comme une application.';
                $close = 'Au plaisir de vous accompagner très bientôt.';
                $sign = $signer !== '' ? $signer : 'La Maison French Class Prestige';
                $subject = $ref !== '' ? 'De la part de ' . $ref . ' — bienvenue chez French Class Prestige' : 'Bienvenue chez French Class Prestige' . ($first !== '' ? ', ' . $first : '');
                $ps = $wa !== '' ? 'P.-S. Vous voyagez bientôt ? Écrivez-nous sur WhatsApp : nous nous occupons de tout.' : 'P.-S. Vous voyagez bientôt ? Répondez simplement à ce message : nous nous occupons de tout.';
            }

            $inner = '<p style="font-size:20px;margin:0 0 18px">' . $e($hello) . '</p>';
            foreach ($paras as $i => $t) {
                $inner .= '<p style="font-size:16px;line-height:1.65;margin:0 0 14px' . ($i === 0 && $ref !== '' ? ';font-style:italic;color:#7A5C2B' : '') . '">' . $e($t) . '</p>';
            }
            $inner .= \FCP\Horizon\Support\EmailLayout::button($url, $btn)
                . '<p style="font-size:13px;color:#555;line-height:1.6;margin:0 0 22px">' . $e($how) . '</p>'
                . '<p style="font-size:16px;line-height:1.6;margin:0">' . $e($close) . '</p>'
                . '<p style="font-size:16px;line-height:1.6;margin:6px 0 0;font-style:italic">' . $e($sign) . '</p>'
                . '<p style="font-size:13px;color:#555;line-height:1.6;margin:22px 0 0">'
                . ($wa !== '' ? '<a href="' . esc_url('https://wa.me/' . $wa) . '" style="color:#7A5C2B">' . $e($ps) . '</a>' : $e($ps)) . '</p>';
            $html = \FCP\Horizon\Support\EmailLayout::wrap($inner, $en ? 'Welcome' : 'Bienvenue', $en ? 'en' : 'fr');
            $text = $hello . "\n\n" . implode("\n\n", $paras) . "\n\n" . $btn . ' : ' . $url . "\n\n" . $how . "\n\n" . $close . "\n" . $sign . "\n\n" . $ps . ($wa !== '' ? ' https://wa.me/' . $wa : '');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $email, $subject, $html, $text);
            update_option('fcp_inv_' . md5($id), wp_date('j M Y'), false);
            return true;
        } catch (\Throwable $ex) {
            Logger::error('Invitation client non envoyée', ['error' => $ex->getMessage()]);
            return false;
        }
    }

    /** Rôles proposés dans un compte entreprise ou partenaire. */
    public const MEMBER_ROLES = [
        'company' => ['admin' => 'Administrateur', 'travel_manager' => 'Travel manager', 'assistant' => 'Assistante de direction', 'executive' => 'Dirigeant', 'traveller' => 'Collaborateur', 'accounting' => 'Comptabilité'],
        'partner' => ['partner_admin' => 'Direction', 'partner_operator' => 'Réservations', 'partner_accounting' => 'Comptabilité'],
    ];
    public const TRADES = ['hotel' => 'Hôtel', 'agency' => 'Agence de voyages', 'event' => 'Agence événementielle', 'airbnb' => 'Conciergerie Airbnb', 'tour_operator' => 'Tour-opérateur', 'wedding' => 'Wedding planner', 'dmc' => 'DMC', 'other' => 'Autre'];

    /** Comptes entreprise et partenaires : membres, rôles et délégations des assistantes. */
    public function accounts(WP_REST_Request $req): WP_REST_Response
    {
        try {
            $db = new SupabaseClient($this->config);
            try {
                $orgs = $db->select('organizations', ['select' => 'id,name,kind,partner_trade,vat_number,created_at,status,profile', 'order' => 'name.asc', 'limit' => '200']);
            } catch (\Throwable $e) {
                // Base pas encore migrée (008_organizations_company_profile) : la Console reste lisible.
                $orgs = $db->select('organizations', ['select' => 'id,name,kind,partner_trade,vat_number,created_at', 'order' => 'name.asc', 'limit' => '200']);
            }
            // Les entreprises inscrites depuis le site, en attente de validation, passent en tête.
            usort($orgs, static fn (array $a, array $b): int => (($b['status'] ?? '') === 'pending') <=> (($a['status'] ?? '') === 'pending'));
            $members = $orgs === [] ? [] : $db->select('account_members', [
                'select' => 'id,organization_id,role,job_title,status,can_see_prices,can_see_invoices,contact:contacts(id,first_name,last_name,email,phone)',
                'status' => 'neq.removed',
                'limit'  => '2000',
            ]);
            $dels = $members === [] ? [] : $db->select('member_delegations', ['select' => 'assistant_member_id,executive_contact_id', 'limit' => '4000']);
        } catch (\Throwable $e) {
            Logger::error('Comptes entreprise illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Comptes indisponibles.'], 503);
        }
        $byOrg = [];
        foreach ($members as $m) {
            $c = is_array($m['contact'] ?? null) ? $m['contact'] : [];
            $byOrg[(string) $m['organization_id']][] = [
                'id' => (string) $m['id'], 'contact' => (string) ($c['id'] ?? ''), 'first' => (string) ($c['first_name'] ?? ''), 'last' => (string) ($c['last_name'] ?? ''),
                'email' => (string) ($c['email'] ?? ''), 'phone' => (string) ($c['phone'] ?? ''), 'role' => (string) $m['role'], 'job' => (string) ($m['job_title'] ?? ''),
                'status' => (string) $m['status'], 'prices' => (bool) $m['can_see_prices'], 'invoices' => (bool) $m['can_see_invoices'],
                'invited' => (string) get_option('fcp_inv_' . md5((string) ($c['id'] ?? '')), ''),
                'execs' => array_values(array_map(static fn (array $d): string => (string) $d['executive_contact_id'], array_filter($dels, static fn (array $d): bool => (string) $d['assistant_member_id'] === (string) $m['id']))),
            ];
        }
        $items = array_map(static fn (array $o): array => [
            'id' => (string) $o['id'], 'name' => (string) $o['name'], 'kind' => (string) $o['kind'], 'trade' => (string) ($o['partner_trade'] ?? ''), 'vat' => (string) ($o['vat_number'] ?? ''),
            'members' => $byOrg[(string) $o['id']] ?? [],
            'rates' => \FCP\Horizon\Domain\Pricing\Negotiated::get((string) $o['id']),
            'pending' => ($o['status'] ?? 'active') === 'pending',
            'signup' => is_array($o['profile'] ?? null) && !empty($o['profile']['signup_at']) ? wp_date('j M Y', (int) strtotime((string) $o['profile']['signup_at'])) : '',
            'profile' => \FCP\Horizon\Domain\CompanyProfile::lines(is_array($o['profile'] ?? null) ? $o['profile'] : []),
            'profileDone' => \FCP\Horizon\Domain\CompanyProfile::done(is_array($o['profile'] ?? null) ? $o['profile'] : []),
        ], $orgs);
        $g = \FCP\Horizon\Domain\Pricing\PriceCalculator::grid();
        $public = [];
        foreach (array_keys(\FCP\Horizon\Domain\Pricing\Negotiated::ROUTES) as $r) {
            $public[$r] = $r === 'ville' ? ($g['zones']['paris'] ?? []) : ($r === 'hourly' ? ($g['hourly'] ?? []) : ($g['prices'][$r] ?? []));
        }
        return $this->out(['ok' => true, 'items' => $items, 'roles' => self::MEMBER_ROLES, 'trades' => self::TRADES,
            'routes' => \FCP\Horizon\Domain\Pricing\Negotiated::ROUTES, 'public' => $public, 'canRates' => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE),
            'volumeTiers' => \FCP\Horizon\Domain\Pricing\Negotiated::volumeTiers(), 'volumeMax' => \FCP\Horizon\Domain\Pricing\Negotiated::VOLUME_MAX], 200);
    }

    /**
     * POST { action: org | member | edit | delegate, ... }
     *  - org : name, kind (company|partner), trade, vat
     *  - member : org, first, last, email, phone, role, job, lang, invite
     *  - edit : id (membre), role?, job?, status?, prices?, invoices?
     *  - delegate : id (assistante), exec (contact), on (bool)
     */
    public function accountsSave(WP_REST_Request $req): WP_REST_Response
    {
        $t = static fn (string $k, int $n = 120): string => trim(mb_substr(sanitize_text_field((string) $req->get_param($k)), 0, $n));
        $uuid = static fn (string $v): bool => (bool) preg_match('/^[0-9a-f-]{36}$/', $v);
        $db = new SupabaseClient($this->config);
        try {
            switch ($t('action', 20)) {
                case 'org':
                    $name = $t('name');
                    $kind = $t('kind', 10) === 'partner' ? 'partner' : 'company';
                    if (mb_strlen($name) < 2) {
                        return $this->out(['ok' => false, 'message' => 'Indiquez le nom de la société.'], 422);
                    }
                    $same = $db->select('organizations', ['name' => 'ilike.' . addcslashes($name, '\\%_*'), 'kind' => 'eq.' . $kind, 'select' => 'id', 'limit' => '1']);
                    if (isset($same[0]['id'])) {
                        return $this->out(['ok' => true, 'id' => (string) $same[0]['id'], 'exists' => true], 200);
                    }
                    $row = ['name' => $name, 'kind' => $kind, 'vat_number' => $t('vat', 30) ?: null];
                    if ($kind === 'partner') {
                        $row['partner_trade'] = isset(self::TRADES[$t('trade', 20)]) ? $t('trade', 20) : 'other';
                    }
                    $o = $db->insert('organizations', $row);
                    Logger::info('Compte entreprise créé', ['org' => $o['id'] ?? '', 'by' => get_current_user_id()]);
                    return $this->out(['ok' => true, 'id' => (string) ($o['id'] ?? '')], 200);

                case 'member':
                    $org = $t('org', 36);
                    $orgRow = $uuid($org) ? ($db->select('organizations', ['id' => 'eq.' . $org, 'select' => 'id,kind', 'limit' => '1'])[0] ?? null) : null;
                    if ($orgRow === null) {
                        return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                    }
                    $roles = self::MEMBER_ROLES[(string) $orgRow['kind']] ?? self::MEMBER_ROLES['company'];
                    $role = isset($roles[$t('role', 20)]) ? $t('role', 20) : array_key_first($roles);
                    $first = $t('first', 60);
                    $last = $t('last', 60);
                    $email = strtolower(sanitize_email((string) $req->get_param('email')));
                    $raw = $t('phone', 24);
                    $phone = (str_starts_with($raw, '+') ? '+' : '') . (preg_replace('/\D/', '', $raw) ?? '');
                    $lang = $t('lang', 2) === 'en' ? 'en' : 'fr';
                    if (mb_strlen($first) < 2 || $last === '' || !is_email($email)) {
                        return $this->out(['ok' => false, 'message' => 'Prénom, nom et e-mail sont nécessaires : l’e-mail est son identifiant pour Mon espace.'], 422);
                    }
                    $found = $db->select('contacts', ['email' => 'ilike.' . addcslashes($email, '\\%_*'), 'select' => 'id,first_name,last_name', 'limit' => '1']);
                    // L'e-mail est l'identifiant de connexion : une adresse déjà connue désigne déjà une personne.
                    // Si le nom saisi ne correspond pas, on refuse au lieu de rattacher en silence la mauvaise personne.
                    if (isset($found[0]['id'])) {
                        $norm = static fn (string $v): string => strtolower(trim((string) preg_replace('/\s+/', ' ', remove_accents($v))));
                        $known = trim((string) ($found[0]['first_name'] ?? '') . ' ' . (string) ($found[0]['last_name'] ?? ''));
                        if ($known !== '' && $norm($known) !== $norm($first . ' ' . $last)) {
                            return $this->out(['ok' => false, 'code' => 'email_taken', 'message' => 'Cette adresse e-mail est déjà celle de ' . $known . '. Chaque membre a besoin de sa propre adresse, qui lui sert d’identifiant. Pour un essai, ajoutez +nom avant le @ (ex. prenom+romaric@gmail.com) : les e-mails arrivent dans la même boîte.'], 409);
                        }
                    }
                    $cid = isset($found[0]['id']) ? (string) $found[0]['id'] : (new ContactRepository($db))->matchOrCreate([
                        'type' => 'company', 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $phone,
                        'preferred_language' => $lang, 'preferred_channel' => 'whatsapp',
                    ], false);
                    $exists = $db->select('account_members', ['organization_id' => 'eq.' . $org, 'contact_id' => 'eq.' . $cid, 'select' => 'id', 'limit' => '1']);
                    $patch = ['role' => $role, 'job_title' => $t('job', 80) ?: null, 'status' => 'active',
                        'can_see_prices' => in_array($role, ['admin', 'travel_manager', 'assistant', 'accounting', 'partner_admin', 'partner_operator', 'partner_accounting'], true),
                        'can_see_invoices' => in_array($role, ['admin', 'travel_manager', 'accounting', 'partner_admin', 'partner_accounting'], true)];
                    if (isset($exists[0]['id'])) {
                        $db->update('account_members', ['id' => 'eq.' . $exists[0]['id']], $patch);
                    } else {
                        $db->insert('account_members', $patch + ['organization_id' => $org, 'contact_id' => $cid]);
                    }
                    $sent = $req->get_param('invite') ? $this->sendInvite($cid, $email, isset($found[0]['first_name']) ? (string) $found[0]['first_name'] : $first, $lang) : false;
                    return $this->out(['ok' => true, 'sent' => $sent, 'known' => isset($found[0]['id'])], 200);

                case 'edit':
                    $id = $t('id', 36);
                    if (!$uuid($id)) {
                        return $this->out(['ok' => false, 'message' => 'Membre introuvable.'], 404);
                    }
                    $patch = [];
                    $all = array_merge(self::MEMBER_ROLES['company'], self::MEMBER_ROLES['partner']);
                    if ($req->has_param('role') && isset($all[$t('role', 20)])) {
                        $patch['role'] = $t('role', 20);
                    }
                    if ($req->has_param('job')) {
                        $patch['job_title'] = $t('job', 80) ?: null;
                    }
                    if ($req->has_param('status') && in_array($t('status', 10), ['active', 'suspended', 'removed'], true)) {
                        $patch['status'] = $t('status', 10);
                    }
                    foreach (['prices' => 'can_see_prices', 'invoices' => 'can_see_invoices'] as $k => $col) {
                        if ($req->has_param($k)) {
                            $patch[$col] = (bool) $req->get_param($k);
                        }
                    }
                    if ($patch === []) {
                        return $this->out(['ok' => false, 'message' => 'Rien à modifier.'], 422);
                    }
                    $db->update('account_members', ['id' => 'eq.' . $id], $patch);
                    return $this->out(['ok' => true], 200);

                case 'delete':
                    // Fin de la relation : le compte, ses accès et sa marque blanche disparaissent ;
                    // les courses passées restent dans l'historique et la comptabilité (sans rattachement au compte).
                    if (!current_user_can(Roles::MANAGE)) {
                        return $this->out(['ok' => false, 'message' => 'La suppression d’un compte est réservée au gérant.'], 403);
                    }
                    $org = $t('org', 36);
                    if (!$uuid($org)) {
                        return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                    }
                    $db->delete('organizations', ['id' => 'eq.' . $org]);
                    $brands = get_option('fcp_brands');
                    if (is_array($brands) && isset($brands[$org])) {
                        unset($brands[$org]);
                        update_option('fcp_brands', $brands, false);
                    }
                    $progs = get_option('fcp_programs');
                    if (is_array($progs)) {
                        update_option('fcp_programs', array_values(array_filter($progs, static fn ($p) => (string) ($p['org'] ?? '') !== $org)), false);
                    }
                    Logger::info('Compte entreprise supprimé', ['org' => $org, 'by' => get_current_user_id()]);
                    return $this->out(['ok' => true], 200);

                case 'rates':
                    // Tarifs négociés : décision commerciale, réservée au gérant et à la finance.
                    if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::FINANCE)) {
                        return $this->out(['ok' => false, 'message' => 'Les tarifs négociés sont fixés par le gérant.'], 403);
                    }
                    $org = $t('org', 36);
                    if (!$uuid($org)) {
                        return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                    }
                    $in = (array) $req->get_json_params();
                    $rates = \FCP\Horizon\Domain\Pricing\Negotiated::save($org, is_array($in['rates'] ?? null) ? $in['rates'] : []);
                    Logger::info('Tarifs négociés enregistrés', ['org' => $org, 'by' => get_current_user_id()]);
                    return $this->out(['ok' => true, 'rates' => $rates], 200);

                case 'trade':
                    // Métier d'un partenaire existant (hôtel, agence, conciergerie…).
                    if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::CREATE)) {
                        return $this->out(['ok' => false, 'message' => 'Modification réservée au gérant.'], 403);
                    }
                    $org = $t('org', 36);
                    $trade = $t('trade', 20);
                    if (!$uuid($org) || !isset(self::TRADES[$trade])) {
                        return $this->out(['ok' => false, 'message' => 'Type inconnu.'], 422);
                    }
                    $db->update('organizations', ['id' => 'eq.' . $org, 'kind' => 'eq.partner'], ['partner_trade' => $trade]);
                    return $this->out(['ok' => true], 200);

                case 'validate':
                    // Entreprise inscrite depuis le site : le gérant la valide. Le règlement reste « carte »
                    // jusqu'à ce qu'il choisisse lui-même la facture mensuelle.
                    if (!current_user_can(Roles::MANAGE)) {
                        return $this->out(['ok' => false, 'message' => 'La validation d’un compte est réservée au gérant.'], 403);
                    }
                    $org = $t('org', 36);
                    if (!$uuid($org)) {
                        return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                    }
                    $db->update('organizations', ['id' => 'eq.' . $org], ['status' => 'active', 'validated_at' => gmdate('c')]);
                    Logger::info('Compte entreprise validé', ['org' => $org, 'by' => get_current_user_id()]);
                    return $this->out(['ok' => true], 200);

                case 'billing':
                    // Mode de règlement du compte : facture mensuelle (défaut) ou carte à la réservation.
                    if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::FINANCE)) {
                        return $this->out(['ok' => false, 'message' => 'Le mode de règlement est fixé par le gérant.'], 403);
                    }
                    $org = $t('org', 36);
                    if (!$uuid($org)) {
                        return $this->out(['ok' => false, 'message' => 'Compte introuvable.'], 404);
                    }
                    $rates = \FCP\Horizon\Domain\Pricing\Negotiated::saveBilling($org, $t('mode', 10));
                    Logger::info('Règlement du compte modifié', ['org' => $org, 'mode' => $rates['billing'], 'by' => get_current_user_id()]);
                    return $this->out(['ok' => true, 'rates' => $rates], 200);

                case 'volume_tiers':
                    if (!current_user_can(Roles::MANAGE)) {
                        return $this->out(['ok' => false, 'message' => 'Les paliers sont fixés par le gérant.'], 403);
                    }
                    $in = (array) $req->get_json_params();
                    return $this->out(['ok' => true, 'tiers' => \FCP\Horizon\Domain\Pricing\Negotiated::saveVolumeTiers(is_array($in['tiers'] ?? null) ? $in['tiers'] : [])], 200);

                case 'delegate':
                    $id = $t('id', 36);
                    $exec = $t('exec', 36);
                    if (!$uuid($id) || !$uuid($exec)) {
                        return $this->out(['ok' => false, 'message' => 'Délégation incomplète.'], 422);
                    }
                    if ($req->get_param('on')) {
                        try {
                            $db->insert('member_delegations', ['assistant_member_id' => $id, 'executive_contact_id' => $exec]);
                        } catch (\FCP\Horizon\Data\SupabaseException $e) {
                            if ($e->getCode() !== 409) {
                                throw $e;
                            }
                        }
                    } else {
                        $db->delete('member_delegations', ['assistant_member_id' => 'eq.' . $id, 'executive_contact_id' => 'eq.' . $exec]);
                    }
                    return $this->out(['ok' => true], 200);
            }
        } catch (\Throwable $e) {
            Logger::error('Compte entreprise non enregistré', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Enregistrement impossible. Réessayez.'], 503);
        }
        return $this->out(['ok' => false, 'message' => 'Action inconnue.'], 422);
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
