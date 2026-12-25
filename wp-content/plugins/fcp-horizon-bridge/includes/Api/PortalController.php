<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\Checkout;
use FCP\Horizon\Application\PushNotifier;
use FCP\Horizon\Support\WebPush;
use FCP\Horizon\Application\EnquiryServiceFactory;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Domain\Pricing\PriceModifiers;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Domain\ClientPreferences;
use FCP\Horizon\Domain\CompanyProfile;
use FCP\Horizon\Domain\EnquiryValidator;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Espace client « Mon espace » — connexion sans mot de passe.
 *
 * Routes (fcp/v1) :
 *   POST /portal/login    { email }   → envoie un lien de connexion (réponse identique que le compte existe ou non)
 *   POST /portal/verify   { token }   → ouvre la session (cookie HttpOnly signé, 30 jours)
 *   GET  /portal/me                   → identité + comptes (Personnel, Entreprise, Partenaire)
 *   POST /portal/company-profile      → profil d'une entreprise inscrite (besoins de déplacement, budget)
 *   GET  /portal/trips?account=perso|<organization id>
 *   GET  /portal/preferences          → préférences à bord + dates qui comptent
 *   POST /portal/preferences { prefs, dates }
 *   POST /portal/project { kind, destination, date_start, date_end?, travellers, wishes, phone? }
 *   POST /portal/book    { mode, pricing?, … } → réservation ; checkout_url si le tarif est fixe et le paiement actif
 *   POST /portal/quote   { pricing, origin, destination } → tarif exact par gamme (même calcul que l'encaissement)
 *   GET  /portal/manifest             → manifeste de l'application installable (écran d'accueil)
 *   POST /portal/logout
 */
final class PortalController
{
    private const NS = 'fcp/v1';
    private const COOKIE = 'fcp_portal';
    private const SESSION_TTL = 30 * DAY_IN_SECONDS;
    private const TOKEN_TTL = 20 * MINUTE_IN_SECONDS;

    private const STATUS_LABEL = [
        'new'         => 'Demande reçue',
        'qualified'   => 'En préparation',
        'quote_draft' => 'En préparation',
        'quote_sent'  => 'Proposition envoyée',
        'accepted'    => 'Confirmée',
        'mission'     => 'Confirmée · chauffeur attribué',
        'closed'      => 'Terminée',
        'rejected'    => 'Annulée',
        'expired'     => 'Expirée',
    ];

    private const ROLE_LABEL = [
        'admin'              => 'Administrateur',
        'travel_manager'     => 'Travel manager',
        'assistant'          => 'Assistante',
        'executive'          => 'Dirigeant',
        'accounting'         => 'Comptabilité',
        'traveller'          => 'Voyageur',
        'partner_admin'      => 'Direction',
        'partner_operator'   => 'Réservations',
        'partner_accounting' => 'Comptabilité',
    ];

    /** Types de projet proposés dans Mon espace. */
    private const PROJECT_KINDS = [
        'voyage'       => 'Voyage sur mesure',
        'experience'   => 'Expérience privée',
        'conciergerie' => 'Conciergerie',
        'evenement'    => 'Événement',
        'hebergement'  => 'Hébergement',
    ];

    public function __construct(private Config $config)
    {
    }

    public function registerRoutes(): void
    {
        $open = '__return_true';
        register_rest_route(self::NS, '/portal/login', ['methods' => 'POST', 'callback' => [$this, 'login'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/signup', ['methods' => 'POST', 'callback' => [$this, 'signup'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/verify', ['methods' => 'POST', 'callback' => [$this, 'verify'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/code', ['methods' => 'POST', 'callback' => [$this, 'code'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/me', ['methods' => 'GET', 'callback' => [$this, 'me'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/trips', ['methods' => 'GET', 'callback' => [$this, 'trips'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/team', ['methods' => 'GET', 'callback' => [$this, 'team'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/programs', ['methods' => 'GET', 'callback' => [$this, 'programs'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/preferences', ['methods' => 'GET', 'callback' => [$this, 'preferences'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/preferences', ['methods' => 'POST', 'callback' => [$this, 'savePreferences'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/project', ['methods' => 'POST', 'callback' => [$this, 'project'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/venue-request', ['methods' => 'POST', 'callback' => [$this, 'venueRequest'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/book', ['methods' => 'POST', 'callback' => [$this, 'book'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/chat', ['methods' => 'GET', 'callback' => [$this, 'chat'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/chat', ['methods' => 'POST', 'callback' => [$this, 'chatPost'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/driver-photo', ['methods' => 'GET', 'callback' => [$this, 'driverPhoto'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/arrival', ['methods' => 'GET', 'callback' => [$this, 'arrivalPhoto'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/quote', ['methods' => 'POST', 'callback' => [$this, 'quote'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/push', ['methods' => 'GET,POST', 'callback' => [$this, 'push'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/manifest', ['methods' => 'GET', 'callback' => [$this, 'manifest'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/lang', ['methods' => 'POST', 'callback' => [$this, 'lang'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/offer', ['methods' => 'POST', 'callback' => [$this, 'pickOffer'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/lost', ['methods' => 'POST', 'callback' => [$this, 'lost'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/understand', ['methods' => 'POST', 'callback' => [$this, 'understand'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/extra', ['methods' => 'POST', 'callback' => [$this, 'extra'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/receipt', ['methods' => 'POST', 'callback' => [$this, 'receiptMail'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/logout', ['methods' => 'POST', 'callback' => [$this, 'logout'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/add-company', ['methods' => 'POST', 'callback' => [$this, 'addCompany'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/delete-account', ['methods' => 'POST', 'callback' => [$this, 'deleteAccount'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/recommend', ['methods' => 'GET', 'callback' => [$this, 'recommend'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/referrer', ['methods' => 'GET', 'callback' => [$this, 'referrer'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/invitation', ['methods' => 'GET', 'callback' => [$this, 'invitation'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/letter', ['methods' => 'POST', 'callback' => [$this, 'letterRead'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/cards', ['methods' => 'GET', 'callback' => [$this, 'cards'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/cards', ['methods' => 'POST', 'callback' => [$this, 'cardsAct'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/invite', ['methods' => 'POST', 'callback' => [$this, 'ambassadorInvite'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/contact-info', ['methods' => 'POST', 'callback' => [$this, 'contactInfo'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/portal/company-profile', ['methods' => 'POST', 'callback' => [$this, 'companyProfile'], 'permission_callback' => $open]);
    }

    public function login(WP_REST_Request $request): WP_REST_Response
    {
        $done = new WP_REST_Response(['ok' => true], 200);
        $email = sanitize_email((string) $request->get_param('email'));
        if ($email === '' || !is_email($email)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Indiquez une adresse e-mail valide.'], 422);
        }
        $limiter = new RateLimiter(5);
        if (!$limiter->allow('portal_login_' . $this->clientIp()) || !$limiter->allow('portal_login_' . strtolower($email))) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }

        try {
            $repo = $this->repo();
            $contact = $repo->findContactByEmail($email);
            if ($contact === null) {
                return $done; // Même réponse : on ne révèle pas si un compte existe.
            }
            $this->attachReferral((string) $contact['id'], (string) $request->get_param('de'), (string) $request->get_param('locale') === 'en' ? 'en' : 'fr');
            $this->sendCode($contact, $email);
        } catch (\Throwable $e) {
            Logger::error('Portal login failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Le lien n’a pas pu être envoyé. Réessayez ou écrivez-nous sur WhatsApp.'], 503);
        }
        return $done;
    }

    /** Lien et code à 6 chiffres (le code permet de se connecter dans le navigateur où l'on a commencé, Safari compris). */
    private function sendCode(array $contact, string $email): string
    {
        $token = bin2hex(random_bytes(32));
        $this->repo()->createLoginToken((string) $contact['id'], hash('sha256', $token), self::TOKEN_TTL);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        set_transient(self::codeKey($email), ['h' => hash('sha256', $code), 't' => $token, 'n' => 0], self::TOKEN_TTL);
        $this->sendLoginEmail((string) $contact['email'], (string) ($contact['first_name'] ?? ''), $token, $code);
        return hash('sha256', $token);
    }

    /**
     * Création de compte client depuis Mon espace (sans mot de passe).
     * Adresse déjà connue : même réponse, et un code de connexion part simplement (rien n'est révélé, rien n'est écrasé).
     */
    public function signup(WP_REST_Request $request): WP_REST_Response
    {
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $request->get_param($k)), 0, $n));
        $first = $t('first_name', 60);
        $last = $t('last_name', 60);
        $email = sanitize_email((string) $request->get_param('email'));
        $rawPhone = $t('phone', 24);
        $phone = (str_starts_with($rawPhone, '+') ? '+' : '') . (preg_replace('/\D/', '', $rawPhone) ?? '');
        $locale = (string) $request->get_param('locale') === 'en' ? 'en' : 'fr';
        // Inscription d'une entreprise : la société, la fonction et le département principal.
        $isCompany = (string) $request->get_param('account_type') === 'company';
        $company = $isCompany ? $t('company', 120) : '';
        $job = $isCompany ? $t('job_title', 80) : '';
        $department = $isCompany ? CompanyProfile::department((string) $request->get_param('department')) : '';
        $errors = [];
        if ($isCompany && mb_strlen($company) < 2) {
            $errors['company'] = 'Indiquez le nom de votre société.';
        }
        if ($isCompany && $department === '') {
            $errors['department'] = 'Choisissez le département concerné.';
        }
        if (mb_strlen($first) < 2) {
            $errors['first_name'] = 'Indiquez votre prénom.';
        }
        if (mb_strlen($last) < 1) {
            $errors['last_name'] = 'Indiquez votre nom.';
        }
        if (!is_email($email)) {
            $errors['email'] = 'Indiquez une adresse e-mail valide.';
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 9) {
            $errors['phone'] = 'Indiquez un numéro de téléphone joignable (WhatsApp de préférence).';
        }
        if (!$request->get_param('terms')) {
            $errors['terms'] = 'Acceptez les conditions de réservation pour créer votre compte.';
        }
        if ($errors !== []) {
            return new WP_REST_Response(['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)], 422);
        }
        // Champ piège invisible : les robots le remplissent, pas les personnes.
        if ((string) $request->get_param('website') !== '') {
            return new WP_REST_Response(['ok' => true], 200);
        }
        $limiter = new RateLimiter(4);
        if (!$limiter->allow('portal_signup_' . $this->clientIp()) || !$limiter->allow('portal_login_' . strtolower($email))) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        try {
            $repo = $this->repo();
            $contact = $repo->findContactByEmail($email);
            if ($contact === null) {
                $id = (new \FCP\Horizon\Data\ContactRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->matchOrCreate([
                    'type'               => $isCompany ? 'company' : 'individual',
                    'first_name'         => $first,
                    'last_name'          => $last,
                    'email'              => $email,
                    'phone'              => $phone,
                    'preferred_language' => $locale,
                    'preferred_channel'  => 'whatsapp',
                ], (bool) $request->get_param('news'));
                $contact = $repo->findContact($id) ?? ['id' => $id, 'email' => $email, 'first_name' => $first];
                Logger::info('Compte client créé depuis Mon espace', ['contact' => $id]);
                // Arrivé par le lien d'un client : la Maison retient qui l'a recommandée.
                $deCode = (string) $request->get_param('de');
                $who = \FCP\Horizon\Application\Recommendation::lookup($deCode, $repo, new \FCP\Horizon\Data\SupabaseClient($this->config));
                if ($who !== null) {
                    \FCP\Horizon\Application\Recommendation::record($id, $deCode, $who, $locale === 'en');
                }
                // Invitation nominative préparée par la Maison : utilisée une fois, par ce nouveau compte.
                $inv = \FCP\Horizon\Application\Invitations::usable((string) $request->get_param('inv'));
                if ($inv !== null && $who !== null && $inv['code'] === strtolower($deCode)) {
                    \FCP\Horizon\Application\Invitations::join($inv['id'], $id);
                    \FCP\Horizon\Domain\WelcomeOffers::grant($id, (array) ($inv['offers'] ?? []), \FCP\Horizon\Application\Recommendation::display((string) ($who['person'] ?? ''), (string) ($who['company'] ?? ''), $locale === 'en'), $inv['code']);
                    Logger::info('Invitation nominative utilisée', ['invitation' => $inv['id']]);
                    $this->applyReserved($id, $inv);
                }
                // Civilité choisie à l'inscription : elle prime sur celle de l'invitation.
                $this->saveCiv($id, (string) $request->get_param('civ'), false);
                // Venu de lui-même : la lettre de bienvenue part après sa première connexion (adresse prouvée).
                update_option('fcp_welcome_' . md5($id), ['lang' => $locale, 'company' => $company], false);
            }
            else {
                // Compte déjà préparé par la Maison : la recommandation s'y rattache s'il n'a jamais été ouvert.
                $this->attachReferral((string) $contact['id'], (string) $request->get_param('de'), $locale);
                $this->saveCiv((string) $contact['id'], (string) $request->get_param('civ'), true);
            }
            $hash = $this->sendCode($contact, $email);
            if ($isCompany) {
                // Le compte entreprise n'est créé qu'une fois l'adresse prouvée (lien ou code de CET e-mail).
                set_transient(self::companyKey($hash), ['company' => $company, 'job' => $job, 'department' => $department], self::TOKEN_TTL);
            }
        } catch (\Throwable $e) {
            Logger::error('Portal signup failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Le compte n’a pas pu être créé. Réessayez ou écrivez-nous sur WhatsApp.'], 503);
        }
        return new WP_REST_Response(['ok' => true], 200);
    }

    /** Connexion par le code à 6 chiffres reçu par e-mail (même session que le lien). */
    public function code(WP_REST_Request $request): WP_REST_Response
    {
        $email = sanitize_email((string) $request->get_param('email'));
        $code = preg_replace('/\D/', '', (string) $request->get_param('code')) ?? '';
        if (!is_email($email) || strlen($code) !== 6) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Saisissez les 6 chiffres reçus par e-mail.'], 422);
        }
        if (!(new RateLimiter(10))->allow('portal_code_' . $this->clientIp())) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop d’essais. Réessayez dans une minute.'], 429);
        }
        $key = self::codeKey($email);
        $x = get_transient($key);
        if (!is_array($x) || empty($x['t'])) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Ce code a expiré. Demandez-en un nouveau.'], 410);
        }
        if (!hash_equals((string) $x['h'], hash('sha256', $code))) {
            $x['n'] = (int) ($x['n'] ?? 0) + 1;
            if ($x['n'] >= 5) {
                delete_transient($key);
                return new WP_REST_Response(['ok' => false, 'message' => 'Trop d’essais. Demandez un nouveau code.'], 410);
            }
            set_transient($key, $x, self::TOKEN_TTL);
            return new WP_REST_Response(['ok' => false, 'message' => 'Code incorrect. Vérifiez les 6 chiffres.'], 422);
        }
        delete_transient($key);
        try {
            $contactId = $this->repo()->consumeLoginToken(hash('sha256', (string) $x['t']));
        } catch (\Throwable $e) {
            Logger::error('Portal code failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Connexion momentanément indisponible.'], 503);
        }
        if ($contactId === null) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Ce code a déjà servi. Demandez-en un nouveau.'], 410);
        }
        $this->setSession($contactId);
        $this->finishCompanySignup($contactId, hash('sha256', (string) $x['t']));
        $this->welcomeOnce($contactId);
        return new WP_REST_Response(['ok' => true], 200);
    }

    /**
     * « Recommander la Maison » : lien personnel du client connecté et personnes arrivées grâce à lui
     * (prénom et initiale seulement, jamais leurs dépenses).
     */
    public function recommend(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return new WP_REST_Response(['ok' => false], 401);
        }
        try {
            $me = $this->repo()->findContact($contactId);
            // Au nom de la société quand le client est dans son compte professionnel (administrateur, travel manager, dirigeant…).
            $account = (string) $request->get_param('account');
            $org = '';
            $company = '';
            if (preg_match('/^[0-9a-f-]{36}$/', $account)) {
                $m = $this->repo()->member($contactId, $account);
                if ($m === null || ($m['organization']['kind'] ?? '') !== 'company') {
                    return new WP_REST_Response(['ok' => false], 403);
                }
                $org = $account;
                $company = trim((string) ($m['organization']['name'] ?? ''));
            }
            $code = \FCP\Horizon\Application\Recommendation::codeFor($contactId, $org);
            $guests = [];
            foreach (array_reverse(\FCP\Horizon\Application\Recommendation::guests($code)) as $g) {
                $c = $this->repo()->findContact((string) $g['id']);
                if ($c !== null) {
                    $guests[] = ['name' => \FCP\Horizon\Application\Recommendation::shortName($c), 'since' => (string) $g['at']];
                }
                if (count($guests) >= 30) {
                    break;
                }
            }
            $en = (string) ($me['preferred_language'] ?? '') === 'en';
            // Invitations nominatives préparées par la Maison et confiées à ce client, à transmettre.
            $invites = array_map(static fn (array $i): array => [
                'first' => $i['first'], 'last' => $i['last'], 'status' => $i['status'], 'expires' => $i['expires'],
                'url' => in_array($i['status'], ['prepared', 'sent', 'opened'], true) ? \FCP\Horizon\Application\Invitations::link($i) : '',
            ], array_slice(array_reverse(\FCP\Horizon\Application\Invitations::forCode($code)), 0, 20));
            // Ambassadeur de la Maison : il prépare lui-même ses invitations nominatives, avec ses offres de bienvenue.
            $amb = $org === '' ? \FCP\Horizon\Domain\WelcomeOffers::ambassador($code) : null;
            $ambassador = $amb === null ? null : [
                'offer' => \FCP\Horizon\Domain\WelcomeOffers::sentence($amb['offers'], '', $en),
                'left'  => $amb['cap'] === 0 ? null : max(0, $amb['cap'] - self::invitesThisMonth($code)),
            ];
            return new WP_REST_Response(['ok' => true, 'url' => home_url(($en ? '/en/my-space/' : '/mon-espace/') . '?de=' . $code), 'guests' => $guests, 'invites' => $invites, 'ambassador' => $ambassador,
                'name' => \FCP\Horizon\Application\Recommendation::fullName($me ?? []), 'company' => $company,
                'first' => \FCP\Horizon\Support\PersonName::first((string) ($me['first_name'] ?? ''))], 200);
        } catch (\Throwable $e) {
            Logger::error('Recommandation indisponible', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false], 503);
        }
    }

    private static function invitesThisMonth(string $code): int
    {
        $m = wp_date('Y-m');
        return count(array_filter(\FCP\Horizon\Application\Invitations::forCode($code), static fn (array $i): bool => str_starts_with((string) $i['created'], $m)));
    }

    /**
     * Un Ambassadeur prépare l'invitation nominative d'un proche depuis Mon espace (sans passer par la console),
     * dans la limite du plafond que la Maison lui a fixé. Ses offres de bienvenue y sont attachées d'office.
     */
    public function ambassadorInvite(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return new WP_REST_Response(['ok' => false], 401);
        }
        if (!(new RateLimiter(10))->allow('portal_amb_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $code = \FCP\Horizon\Application\Recommendation::codeFor($contactId);
        $amb = \FCP\Horizon\Domain\WelcomeOffers::ambassador($code);
        if ($amb === null) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Cette fonction est réservée aux Ambassadeurs de la Maison.'], 403);
        }
        if ($amb['cap'] > 0 && self::invitesThisMonth($code) >= $amb['cap']) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Vous avez préparé toutes vos invitations de ce mois. Écrivez à la Maison pour en ajouter.'], 429);
        }
        try {
            $me = $this->repo()->findContact($contactId);
        } catch (\Throwable $e) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Réessayez dans un instant.'], 503);
        }
        $inv = \FCP\Horizon\Application\Invitations::create([
            'civ' => $request->get_param('civ'), 'first' => $request->get_param('first'), 'last' => $request->get_param('last'), 'lang' => $request->get_param('lang'),
            'offers' => $amb['offers'], 'author' => 'Ambassadeur (Mon espace)',
        ], ['code' => $code, 'label' => \FCP\Horizon\Application\Recommendation::fullName($me ?? []), 'contact' => $contactId, 'org' => '']);
        if (is_string($inv)) {
            return new WP_REST_Response(['ok' => false, 'message' => $inv], 422);
        }
        \FCP\Horizon\Application\Invitations::markSent($inv['id']);
        Logger::info('Invitation préparée par un Ambassadeur', ['invitation' => $inv['id']]);
        \FCP\Horizon\Application\ReferralNotice::internal($inv['by'] . ' (Ambassadeur) a invité ' . trim($inv['first'] . ' ' . $inv['last']),
            $inv['by'] . ', Ambassadeur de la Maison, vient d’envoyer une invitation à ' . trim($inv['first'] . ' ' . $inv['last']) . ".\nDès son inscription, vous serez prévenu ; son statut et ses attentions se règlent alors sur sa fiche client.\n" . home_url('/console/'));
        return $this->noStore(new WP_REST_Response(['ok' => true, 'url' => \FCP\Horizon\Application\Invitations::link($inv), 'first' => $inv['first']], 200));
    }

    /**
     * Lien de recommandation ouvert par un proche : l'invitation est nominative. Le nom de la personne qui
     * recommande (et de sa société), rien d'autre (ni e-mail, ni téléphone, ni trajets).
     */
    public function referrer(WP_REST_Request $request): WP_REST_Response
    {
        if (!(new RateLimiter(20))->allow('portal_ref_' . $this->clientIp())) {
            return new WP_REST_Response(['ok' => false], 429);
        }
        try {
            $w = \FCP\Horizon\Application\Recommendation::lookup((string) $request->get_param('de'), $this->repo(), new \FCP\Horizon\Data\SupabaseClient($this->config));
        } catch (\Throwable $e) {
            $w = null;
        }
        if ($w === null || $w['person'] === '') {
            return new WP_REST_Response(['ok' => false], 200);
        }
        $en = (string) $request->get_param('locale') === 'en';
        return new WP_REST_Response(['ok' => true, 'name' => $w['person'], 'company' => $w['company'], 'perk' => self::perkOffer((string) $request->get_param('de'), $w, $en)], 200);
    }

    /**
     * Ce que la Maison avait réservé à l'invité (statut, attentions, date de fin, note interne) s'applique
     * à son compte dès sa création. @param array<string,mixed> $inv
     */
    private function applyReserved(string $contactId, array $inv): void
    {
        try {
            $tier = (string) ($inv['tier'] ?? '');
            if ($tier !== '') {
                (new \FCP\Horizon\Data\SupabaseClient($this->config))->update('contacts', ['id' => 'eq.' . $contactId], ['client_tier' => $tier]);
            }
            $prof = \FCP\Horizon\Console\ClientDesk::read('c', $contactId);
            foreach ((array) ($inv['options'] ?? []) as $o) {
                $prof['options'][(string) $o] = true;
            }
            if ((string) ($inv['until'] ?? '') !== '') {
                $prof['until'] = (string) $inv['until'];
            }
            if (\FCP\Horizon\Domain\FounderLetter::civ($inv['civ'] ?? '') !== '') {
                $prof['civ'] = \FCP\Horizon\Domain\FounderLetter::civ($inv['civ']);
            }
            $lines = array_filter([
                'Invitation préparée par la Maison, de la part de ' . $inv['by'],
                $tier !== '' ? 'Statut à l’arrivée : ' . (\FCP\Horizon\Domain\ClientTier::TIERS[$tier][0] ?? $tier) : '',
                $inv['options'] ? 'Attentions : ' . implode(', ', array_map(static fn ($o) => \FCP\Horizon\Domain\ClientProfile::OPTIONS[$o] ?? $o, (array) $inv['options'])) : '',
                (string) ($inv['note'] ?? '') !== '' ? 'Note : ' . $inv['note'] : '',
            ]);
            $prof = \FCP\Horizon\Domain\ClientProfile::log($prof, implode(' · ', $lines), 'Console', wp_date('Y-m-d'));
            update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $contactId), $prof, false);
        } catch (\Throwable $e) {
            Logger::error('Invitation : préparation non appliquée', ['error' => $e->getMessage()]);
        }
    }

    /** Offres de bienvenue annoncées au proche par le lien de l'apporteur (avant son inscription). @param array<string,mixed> $w */
    private static function perkOffer(string $code, array $w, bool $en, array $extra = []): string
    {
        $link = \FCP\Horizon\Domain\WelcomeOffers::open($code) ? \FCP\Horizon\Domain\WelcomeOffers::link($code) : null;
        $ids = array_values(array_unique(array_merge($extra, $link['offers'] ?? [])));
        return \FCP\Horizon\Domain\WelcomeOffers::sentence($ids, \FCP\Horizon\Application\Recommendation::display((string) ($w['person'] ?? ''), (string) ($w['company'] ?? ''), $en), $en);
    }

    /**
     * Invitation nominative ouverte par le proche : son prénom et son nom (préparés par la Maison), la personne qui
     * le recommande, et le geste du partenaire s'il y en a un. Rien d'autre (ni note interne, ni coordonnées).
     */
    public function invitation(WP_REST_Request $request): WP_REST_Response
    {
        if (!(new RateLimiter(20))->allow('portal_inv_' . $this->clientIp())) {
            return new WP_REST_Response(['ok' => false], 429);
        }
        $inv = \FCP\Horizon\Application\Invitations::usable((string) $request->get_param('inv'));
        if ($inv === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'expired' => true], 200));
        }
        try {
            $w = \FCP\Horizon\Application\Recommendation::lookup($inv['code'], $this->repo(), new \FCP\Horizon\Data\SupabaseClient($this->config));
        } catch (\Throwable $e) {
            $w = null;
        }
        if ($w === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 200));
        }
        \FCP\Horizon\Application\Invitations::markOpened($inv['id']);
        $en = $inv['lang'] === 'en';
        $tier = (string) ($inv['tier'] ?? '');
        $label = $tier !== '' ? (string) (\FCP\Horizon\Domain\ClientTier::TIERS[$tier][0] ?? '') : '';
        $perks = \FCP\Horizon\Domain\ClientProfile::clientPerks(['options' => array_fill_keys((array) ($inv['options'] ?? []), true)], $en);
        return $this->noStore(new WP_REST_Response(['ok' => true, 'civ' => (string) ($inv['civ'] ?? ''), 'first' => $inv['first'], 'last' => $inv['last'], 'lang' => $inv['lang'],
            'name' => $w['person'], 'company' => $w['company'], 'perk' => self::perkOffer($inv['code'], $w, $en, (array) ($inv['offers'] ?? [])),
            'status' => $label !== '' && $en ? str_replace(['Membre ', 'Black', 'Client habitué'], ['', 'Signature', 'Regular guest'], $label) . (str_starts_with($label, 'Membre') ? ' member' : '') : $label,
            'perks' => $perks, 'until' => (string) ($inv['until'] ?? '') !== '' ? \FCP\Horizon\Domain\ClientProfile::frDate((string) $inv['until']) : '',
            'welcome' => (string) ($inv['welcome'] ?? '')], 200));
    }

    /** Première connexion d'un client venu de lui-même : lettre de bienvenue de la Maison, une seule fois. */
    /**
     * Le lien d'invitation d'un client (?de=) arrive sur un compte que la Maison a déjà préparé (statut, attentions,
     * tarif) : la recommandation s'y rattache, la fiche le note, et la lettre de bienvenue nommera la personne qui l'a
     * recommandé à sa première connexion. Sans effet sur un compte déjà ouvert, un client qui a déjà voyagé
     * ou une personne déjà recommandée : la première recommandation reste la bonne.
     */
    private function attachReferral(string $contactId, string $deCode, string $locale): void
    {
        if ($contactId === '' || !preg_match('/^[a-z2-9]{8}$/', strtolower($deCode))) {
            return;
        }
        try {
            $prof = \FCP\Horizon\Console\ClientDesk::read('c', $contactId);
            $already = (string) get_option(\FCP\Horizon\Application\WelcomeEmail::referrerKey($contactId), '') !== '';
            $rides = (int) ((new \FCP\Horizon\Console\ClientInsights($this->config))->all()['c'][$contactId]['rides'] ?? 0);
            if (!\FCP\Horizon\Domain\ClientProfile::isPreparedGuest($prof, $rides, $already)) {
                return;
            }
            $who = \FCP\Horizon\Application\Recommendation::lookup($deCode, $this->repo(), new \FCP\Horizon\Data\SupabaseClient($this->config));
            if ($who === null || ($who['contact'] ?? '') === $contactId) {
                return;
            }
            \FCP\Horizon\Application\Recommendation::record($contactId, $deCode, $who, $locale === 'en');
            $name = \FCP\Horizon\Application\Recommendation::display((string) ($who['person'] ?? ''), (string) ($who['company'] ?? ''));
            $prof = \FCP\Horizon\Domain\ClientProfile::log($prof, 'Recommandé par ' . $name . ' (lien d’invitation, compte préparé)', 'Mon espace', wp_date('Y-m-d'));
            update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $contactId), $prof, false);
            // Lettre de bienvenue à la première connexion, sauf si la Maison l'a déjà envoyée elle-même.
            if ((string) get_option('fcp_inv_' . md5($contactId), '') === '' && get_option('fcp_welcome_' . md5($contactId)) === false) {
                update_option('fcp_welcome_' . md5($contactId), ['lang' => $locale, 'company' => ''], false);
            }
            Logger::info('Recommandation rattachée à un compte préparé', ['contact' => $contactId]);
        } catch (\Throwable $e) {
            Logger::error('Recommandation non rattachée', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Ce que la Maison a préparé pour ce client et qu'il peut voir : statut, attentions offertes, tarif négocié,
     * et la personne qui l'a recommandé. Jamais la note interne, les étiquettes ni les consignes de l'équipe.
     *
     * @return array<string,mixed>|null
     */
    private function preparedFor(string $contactId, bool $en): ?array
    {
        try {
            $prof = \FCP\Horizon\Console\ClientDesk::read('c', $contactId);
            $rows = (new \FCP\Horizon\Data\SupabaseClient($this->config))->select('contacts', ['id' => 'eq.' . $contactId, 'select' => 'client_tier', 'limit' => '1']);
            $tier = \FCP\Horizon\Domain\ClientTier::tier($rows[0]['client_tier'] ?? null);
            $perks = array_merge(\FCP\Horizon\Domain\ClientProfile::clientPerks($prof, $en), \FCP\Horizon\Domain\WelcomeOffers::pending($contactId, $en));
            $neg = \FCP\Horizon\Domain\Pricing\Negotiated::get('c:' . $contactId);
            $pct = $neg['on'] ? (float) $neg['pct'] : 0.0;
            if ($pct > 0) {
                $p = rtrim(rtrim(number_format($pct, 1, ',', ''), '0'), ',');
                $perks[] = $en ? 'Your preferential rate: ' . $p . '% off every trip' : 'Votre tarif préférentiel : −' . $p . ' % sur chaque trajet';
            }
            $label = in_array($tier, ['silver', 'gold', 'black', 'vip'], true) ? \FCP\Horizon\Domain\ClientTier::TIERS[$tier][0] : '';
            if ($label === '' && $perks === []) {
                return null;
            }
            return [
                'status'   => $label !== '' && $en ? str_replace(['Membre ', 'Black'], ['', 'Signature'], $label) . ' member' : $label,
                'perks'    => $perks,
                'until'    => $prof['until'] !== '' ? \FCP\Horizon\Domain\ClientProfile::frDate($prof['until']) : '',
                'referrer' => \FCP\Horizon\Application\WelcomeEmail::cleanReferrer((string) get_option(\FCP\Horizon\Application\WelcomeEmail::referrerKey($contactId), '')),
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Les adresses de la Maison : masquées tant qu'il n'y a pas de partenaires (option fcp_addresses_live),
     * visibles sur un compte de démonstration (fiche client, réglage du gérant) pour les présenter aux partenaires.
     */
    private function addressesOn(string $contactId): bool
    {
        if ((bool) get_option('fcp_addresses_live', false)) {
            return true;
        }
        try {
            return !empty(\FCP\Horizon\Console\ClientDesk::read('c', $contactId)['demo']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /** Civilité du client (fiche Maison). $keep : ne remplace pas une civilité déjà connue. */
    private function saveCiv(string $contactId, string $civ, bool $keep): void
    {
        $civ = \FCP\Horizon\Domain\FounderLetter::civ($civ);
        if ($contactId === '' || $civ === '') {
            return;
        }
        try {
            $prof = \FCP\Horizon\Console\ClientDesk::read('c', $contactId);
            if ($keep && $prof['civ'] !== '') {
                return;
            }
            $prof['civ'] = $civ;
            update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $contactId), $prof, false);
        } catch (\Throwable $e) {
            Logger::error('Civilité non enregistrée', ['error' => $e->getMessage()]);
        }
    }

    /** Lettre du fondateur à l'écran (une seule fois). @param array<string,mixed> $contact */
    /** @param array<int,array<string,mixed>> $accounts comptes de me() (« Personnel » en premier) */
    private function founderLetter(string $contactId, array $contact, array $accounts = []): ?array
    {
        if (!\FCP\Horizon\Domain\FounderLetter::pending($contactId)) {
            return null;
        }
        $en = (string) ($contact['preferred_language'] ?? '') === 'en';
        // Un partenaire reçoit la lettre aux partenaires, sans offre de bienvenue client.
        if (self::partnerOnly($accounts)) {
            $p = array_values(array_filter($accounts, static fn (array $a): bool => ($a['kind'] ?? '') === 'partner'))[0] ?? [];
            $civ = '';
            try {
                $civ = \FCP\Horizon\Console\ClientDesk::read('c', $contactId)['civ'] ?? '';
            } catch (\Throwable $e) {
                $civ = '';
            }
            return \FCP\Horizon\Domain\FounderLetter::compose((string) ($contact['first_name'] ?? ''), (string) ($contact['last_name'] ?? ''), (string) $civ, $en, [],
                ['name' => (string) ($p['name'] ?? ''), 'trade' => (string) ($p['trade'] ?? '')]);
        }
        try {
            $civ = \FCP\Horizon\Console\ClientDesk::read('c', $contactId)['civ'] ?? '';
            $offers = \FCP\Horizon\Domain\WelcomeOffers::pending($contactId, $en);
        } catch (\Throwable $e) {
            $civ = '';
            $offers = [];
        }
        return \FCP\Horizon\Domain\FounderLetter::compose((string) ($contact['first_name'] ?? ''), (string) ($contact['last_name'] ?? ''), (string) $civ, $en, $offers);
    }

    public function letterRead(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        \FCP\Horizon\Domain\FounderLetter::markRead($contactId);
        return $this->noStore(new WP_REST_Response(['ok' => true], 200));
    }

    /* ---------- Mes cartes : portefeuille Stripe du client (usage personnel ou professionnel) ---------- */

    /** @return array<int,array<string,mixed>> */
    private function cardView(string $contactId, bool $fresh = false): array
    {
        $stripe = new StripeClient($this->config);
        $cus = $stripe->isConfigured() ? $stripe->existingCustomer($contactId) : null;
        if ($cus === null) {
            return [];
        }
        $ck = 'fcp_cardsv_' . md5($contactId);
        $raw = $fresh ? false : get_transient($ck);
        if (!is_array($raw)) {
            $raw = $stripe->cards($cus);
            set_transient($ck, $raw, 5 * MINUTE_IN_SECONDS);
        }
        return \FCP\Horizon\Domain\CardWallet::view($contactId, $raw);
    }

    public function cards(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $stripe = new StripeClient($this->config);
        return $this->noStore(new WP_REST_Response(['ok' => true, 'enabled' => $stripe->isConfigured(), 'cards' => $this->cardView($contactId, (bool) $request->get_param('fresh'))], 200));
    }

    public function cardsAct(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(20))->allow('portal_cards_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $stripe = new StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Paiement par carte indisponible pour le moment.'], 503);
        }
        $action = (string) $request->get_param('action');
        $en = (string) $request->get_param('locale') === 'en';
        $W = \FCP\Horizon\Domain\CardWallet::class;
        $ck = 'fcp_cardsv_' . md5($contactId);
        if ($action === 'add') {
            try {
                $c = $this->repo()->findContact($contactId) ?? [];
            } catch (\Throwable $e) {
                $c = [];
            }
            $email = (string) ($c['email'] ?? '');
            if (!is_email($email)) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Ajoutez d’abord une adresse e-mail à votre compte.'], 422);
            }
            $cus = $stripe->customerFor($contactId, $email, trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')));
            $usage = $W::usage((string) $request->get_param('usage'));
            $base = home_url($en ? '/en/my-space/' : '/mon-espace/');
            $sess = $cus !== null ? $stripe->setupSession($cus, $base . '#cartes?etat=ok&s={CHECKOUT_SESSION_ID}', $base . '#cartes?etat=annule', $usage) : null;
            if ($sess === null) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Ajout de carte indisponible pour le moment. Réessayez dans un instant.'], 502);
            }
            set_transient('fcp_cardadd_' . md5($sess['id']), ['c' => $contactId, 'u' => $usage], DAY_IN_SECONDS);
            return $this->noStore(new WP_REST_Response(['ok' => true, 'url' => $sess['url']], 200));
        }
        if ($action === 'confirm') {
            $sid = (string) $request->get_param('session');
            $pend = preg_match('/^cs_[A-Za-z0-9_]+$/', $sid) ? get_transient('fcp_cardadd_' . md5($sid)) : false;
            if (!is_array($pend) || ($pend['c'] ?? '') !== $contactId) {
                return $this->noStore(new WP_REST_Response(['ok' => true, 'cards' => $this->cardView($contactId, true)], 200));
            }
            $cus = $stripe->existingCustomer($contactId);
            $sess = $stripe->call('GET', 'checkout/sessions/' . rawurlencode($sid), ['expand' => ['setup_intent']]);
            $pm = (string) ($sess['setup_intent']['payment_method'] ?? '');
            if ($cus !== null && ($sess['customer'] ?? '') === $cus && ($sess['status'] ?? '') === 'complete' && preg_match('/^pm_[A-Za-z0-9]+$/', $pm)) {
                // Ajoutée par le client lui-même : la carte sera proposée sur ses prochaines pages de paiement.
                $stripe->call('POST', 'payment_methods/' . rawurlencode($pm), ['allow_redisplay' => 'always']);
                $W::setUsage($contactId, $pm, (string) $pend['u']);
                delete_transient('fcp_cardadd_' . md5($sid));
            }
            delete_transient($ck);
            return $this->noStore(new WP_REST_Response(['ok' => true, 'cards' => $this->cardView($contactId, true)], 200));
        }
        // Les autres actions ne touchent qu'une carte de CE client.
        $id = (string) $request->get_param('id');
        $mine = array_values(array_filter($this->cardView($contactId, true), static fn ($c) => $c['id'] === $id));
        if ($mine === []) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Carte introuvable.'], 404);
        }
        if ($action === 'usage') {
            $W::setUsage($contactId, $id, (string) $request->get_param('usage'));
        } elseif ($action === 'default') {
            $W::setDefault($contactId, $id, $mine[0]['usage']);
        } elseif ($action === 'remove') {
            if ($stripe->call('POST', 'payment_methods/' . rawurlencode($id) . '/detach') === null) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Retrait impossible pour le moment. Réessayez dans un instant.'], 502);
            }
            $W::forget($contactId, $id);
            delete_transient($ck);
        } else {
            return new WP_REST_Response(['ok' => false], 400);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'cards' => $this->cardView($contactId, $action === 'remove')], 200));
    }

    /** Première connexion à Mon espace : notée sur la fiche (et ferme la porte aux rattachements tardifs). */
    private function markSeen(string $contactId): void
    {
        $prof = \FCP\Horizon\Console\ClientDesk::read('c', $contactId);
        if ($prof['seen'] !== '') {
            return;
        }
        \FCP\Horizon\Domain\FounderLetter::queue($contactId);
        $prof['seen'] = wp_date('Y-m-d');
        $prof = \FCP\Horizon\Domain\ClientProfile::log($prof, 'Première connexion à Mon espace', 'Mon espace', $prof['seen']);
        $prof['seen'] = wp_date('Y-m-d');
        update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $contactId), $prof, false);
    }

    private function welcomeOnce(string $contactId): void
    {
        $this->markSeen($contactId);
        $key = 'fcp_welcome_' . md5($contactId);
        $w = get_option($key);
        if (!is_array($w)) {
            return;
        }
        delete_option($key);
        try {
            $c = $this->repo()->findContact($contactId);
            if ($c !== null && is_email((string) ($c['email'] ?? ''))) {
                (new \FCP\Horizon\Application\WelcomeEmail($this->config))->send($contactId, (string) $c['email'], (string) ($c['first_name'] ?? ''),
                    ($w['lang'] ?? 'fr') === 'en' ? 'en' : 'fr', \FCP\Horizon\Application\WelcomeEmail::SPONTANEOUS, (string) ($w['company'] ?? ''));
            }
        } catch (\Throwable $e) {
            Logger::error('Bienvenue non envoyée', ['error' => $e->getMessage()]);
        }
    }

    private static function codeKey(string $email): string
    {
        return 'fcp_pcode_' . substr(hash('sha256', strtolower(trim($email))), 0, 40);
    }

    private static function companyKey(string $tokenHash): string
    {
        return 'fcp_csu_' . substr($tokenHash, 0, 40);
    }

    /**
     * Inscription d'une entreprise, une fois l'e-mail prouvé : le compte est créé « en attente de validation »,
     * réglé par carte à la réservation (jamais sur facture avant la validation du gérant), et la personne
     * qui s'inscrit en est l'administratrice. La Maison est prévenue par e-mail.
     */
    private function finishCompanySignup(string $contactId, string $tokenHash): void
    {
        $key = self::companyKey($tokenHash);
        $req = get_transient($key);
        if (!is_array($req) || empty($req['company'])) {
            return;
        }
        delete_transient($key);
        $this->createCompany($contactId, $req);
    }

    /**
     * Compte entreprise « en attente de validation », réglé par carte jusqu'à la décision du gérant ;
     * la personne en est l'administratrice. Son compte personnel reste à part (trajets et factures séparés).
     *
     * @param array{company:string,job:string,department:string} $req
     */
    private function createCompany(string $contactId, array $req): ?string
    {
        try {
            $db = new SupabaseClient($this->config);
            $org = $db->insert('organizations', [
                'name'    => (string) $req['company'],
                'kind'    => 'company',
                'status'  => 'pending',
                'profile' => ['department' => (string) $req['department'], 'signup_at' => gmdate('c')],
            ]);
            $orgId = (string) ($org['id'] ?? '');
            if ($orgId === '') {
                return null;
            }
            \FCP\Horizon\Domain\Pricing\Negotiated::saveBilling($orgId, 'card');
            $db->insert('account_members', [
                'organization_id'  => $orgId,
                'contact_id'       => $contactId,
                'role'             => 'admin',
                'job_title'        => (string) $req['job'] !== '' ? (string) $req['job'] : null,
                'status'           => 'active',
                'can_see_prices'   => true,
                'can_see_invoices' => true,
            ]);
            Logger::info('Entreprise inscrite depuis le site', ['org' => $orgId, 'contact' => $contactId]);
            $this->alertCompanySignup($contactId, $req);
            return $orgId;
        } catch (\Throwable $e) {
            Logger::error('Inscription entreprise non enregistrée', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Un client déjà inscrit à titre personnel ajoute le compte de sa société : POST /portal/add-company.
     * Les deux comptes restent séparés et il passe de l'un à l'autre dans Mon espace.
     */
    public function addCompany(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return new WP_REST_Response(['ok' => false], 401);
        }
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $request->get_param($k)), 0, $n));
        $company = $t('company', 120);
        $job = $t('job_title', 80);
        $department = CompanyProfile::department((string) $request->get_param('department'));
        $errors = [];
        if (mb_strlen($company) < 2) {
            $errors['company'] = 'Indiquez le nom de votre société.';
        }
        if ($department === '') {
            $errors['department'] = 'Choisissez le département concerné.';
        }
        if ($errors !== []) {
            return new WP_REST_Response(['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)], 422);
        }
        if (!(new RateLimiter(3))->allow('portal_addco_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Votre demande est déjà enregistrée. Réessayez dans une minute.'], 429);
        }
        foreach ($this->repo()->memberships($contactId) as $m) {
            if (($m['organization']['kind'] ?? '') === 'company' && mb_strtolower(trim((string) ($m['organization']['name'] ?? ''))) === mb_strtolower($company)) {
                return new WP_REST_Response(['ok' => true, 'account' => (string) $m['organization']['id'], 'existing' => true], 200);
            }
        }
        $orgId = $this->createCompany($contactId, ['company' => $company, 'job' => $job, 'department' => $department]);
        if ($orgId === null) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Le compte de votre société n’a pas pu être créé. Réessayez ou écrivez-nous sur WhatsApp.'], 503);
        }
        return new WP_REST_Response(['ok' => true, 'account' => $orgId], 200);
    }

    /** E-mail à la Maison : une entreprise vient de s'inscrire et attend sa validation. */
    private function alertCompanySignup(string $contactId, array $req): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $c = $this->repo()->findContact($contactId) ?? [];
            $who = trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? ''));
            $txt = 'Nouvelle entreprise inscrite sur le site : ' . (string) $req['company'] . ".\n"
                . 'Inscrite par ' . $who . ((string) $req['job'] !== '' ? ' (' . (string) $req['job'] . ')' : '') . ', ' . (string) ($c['email'] ?? '') . ', ' . (string) ($c['phone'] ?? '') . ".\n"
                . 'Département : ' . (CompanyProfile::DEPARTMENTS[(string) $req['department']] ?? '') . ".\n"
                . "Le compte est en attente de validation, réglé par carte à la réservation.\n"
                . 'Validez-le dans la Console, onglet Clients puis Comptes : ' . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Nouvelle entreprise à valider : ' . (string) $req['company'], '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte inscription entreprise non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Profil de l'entreprise (besoins de déplacement, budget), rempli après l'inscription : POST
     * { account, employees, regular, trips, needs[], provider, budget }. Administrateur ou travel manager.
     */
    public function companyProfile(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(10))->allow('portal_cprofile_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $account = (string) $request->get_param('account');
        try {
            $member = preg_match('/^[0-9a-f-]{36}$/', $account) ? $this->repo()->member($contactId, $account) : null;
            if ($member === null || ($member['organization']['kind'] ?? '') !== 'company' || !in_array((string) $member['role'], ['admin', 'travel_manager'], true)) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Ce profil est complété par l’administrateur du compte.'], 403);
            }
            $profile = is_array($member['organization']['profile'] ?? null) ? $member['organization']['profile'] : [];
            $answers = CompanyProfile::clean([
                'employees' => $request->get_param('employees'), 'regular' => $request->get_param('regular'), 'trips' => $request->get_param('trips'),
                'needs' => $request->get_param('needs'), 'provider' => $request->get_param('provider'), 'budget' => $request->get_param('budget'),
            ]);
            if (!CompanyProfile::done($answers)) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Répondez aux quatre premières questions ; le budget reste facultatif.'], 422);
            }
            foreach (['employees', 'regular', 'trips', 'needs', 'provider', 'budget'] as $k) {
                unset($profile[$k]);
            }
            $profile = array_merge($profile, $answers, ['completed_at' => gmdate('c')]);
            (new SupabaseClient($this->config))->update('organizations', ['id' => 'eq.' . $account], ['profile' => $profile]);
        } catch (\Throwable $e) {
            Logger::error('Profil entreprise non enregistré', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'L’enregistrement n’a pas abouti. Réessayez.'], 503);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true], 200));
    }

    public function verify(WP_REST_Request $request): WP_REST_Response
    {
        $token = (string) $request->get_param('token');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Ce lien n’est pas valide.'], 400);
        }
        try {
            $contactId = $this->repo()->consumeLoginToken(hash('sha256', $token));
        } catch (\Throwable $e) {
            Logger::error('Portal verify failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Connexion momentanément indisponible.'], 503);
        }
        if ($contactId === null) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Ce lien a expiré ou a déjà servi. Demandez-en un nouveau.'], 410);
        }
        $this->setSession($contactId);
        $this->finishCompanySignup($contactId, hash('sha256', $token));
        $this->welcomeOnce($contactId);
        return new WP_REST_Response(['ok' => true], 200);
    }

    public function me(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $repo = $this->repo();
        $contact = $repo->findContact($contactId);
        if ($contact === null) {
            $this->clearSession();
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $accounts = [['id' => 'perso', 'name' => 'Personnel', 'kind' => 'personal', 'role' => 'personal', 'role_label' => '']];
        foreach ($repo->memberships($contactId) as $m) {
            $org = $m['organization'] ?? null;
            if (!is_array($org)) {
                continue;
            }
            $accounts[] = [
                'id'         => (string) $org['id'],
                'name'       => (string) $org['name'],
                'kind'       => (string) $org['kind'],
                'trade'      => (string) ($org['partner_trade'] ?? ''),
                'role'       => (string) $m['role'],
                'role_label' => self::ROLE_LABEL[(string) $m['role']] ?? '',
                'job_title'  => (string) ($m['job_title'] ?? ''),
                'brand'      => \FCP\Horizon\Application\Programs::brand((string) $org['id']),
            ];
            $i = count($accounts) - 1;
            if ((string) $org['kind'] === 'company') {
                $p = is_array($org['profile'] ?? null) ? $org['profile'] : [];
                $accounts[$i]['pending'] = ($org['status'] ?? 'active') === 'pending';
                if (in_array((string) $m['role'], ['admin', 'travel_manager'], true)) {
                    $accounts[$i]['profile'] = CompanyProfile::clean($p);
                    $accounts[$i]['profile_done'] = CompanyProfile::done($accounts[$i]['profile']);
                }
            }
        }
        // Un partenaire (hôtel, agence, conciergerie) est un fournisseur de la Maison, pas un client : pas d'espace
        // « Personnel » s'il n'a que des comptes partenaires et aucun trajet à titre personnel.
        $letterAccounts = $accounts;
        if (self::partnerOnly($accounts) && !$this->hasPersonalTrips($contactId)) {
            array_shift($accounts);
        }
        return $this->noStore(new WP_REST_Response([
            'ok'       => true,
            'features' => ['book' => true, 'chat' => true, 'pay' => $this->payLive(), 'addresses' => $this->addressesOn($contactId)],
            'contact'  => ['first_name' => (string) ($contact['first_name'] ?? ''), 'last_name' => (string) ($contact['last_name'] ?? ''), 'email' => (string) $contact['email'], 'has_phone' => (string) ($contact['phone'] ?? '') !== '', 'phone' => (string) ($contact['phone'] ?? '')],
            'accounts' => $accounts,
            'welcome'  => $this->preparedFor($contactId, (string) ($contact['preferred_language'] ?? '') === 'en'),
            'letter'   => $this->founderLetter($contactId, $contact, $letterAccounts),
            'destinations' => \FCP\Horizon\Domain\Destinations::all(true),
            'catalog'  => \FCP\Horizon\Domain\Pricing\PriceCalculator::catalog(),
            'company_options' => CompanyProfile::options(),
            'lang'     => in_array((string) ($contact['preferred_language'] ?? ''), ['fr', 'en'], true) ? (string) $contact['preferred_language'] : '',
            'live'     => \FCP\Horizon\Support\Live::client('c', $contactId),
        ], 200));
    }

    /** Langue du client (Mon espace, e-mails, notifications) : POST { lang: fr | en }. */
    public function lang(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $l = (string) $request->get_param('lang') === 'en' ? 'en' : 'fr';
        try {
            (new \FCP\Horizon\Data\SupabaseClient($this->config))->update('contacts', ['id' => 'eq.' . $contactId], ['preferred_language' => $l]);
        } catch (\Throwable $e) {
            Logger::error('Langue non enregistrée', ['error' => $e->getMessage()]);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'lang' => $l], 200));
    }

    /** Projet sur mesure : le client choisit l'une des propositions de la Maison. POST { ref, account, i } */
    public function pickOffer(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $ref = (string) $request->get_param('ref');
        $account = (string) $request->get_param('account');
        if ($account !== 'perso' && !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            $account = 'perso';
        }
        $res = $this->repo()->trips($contactId, $account);
        $mine = false;
        foreach ($res['rows'] ?? [] as $r) {
            $mine = $mine || (string) $r['public_reference'] === $ref;
        }
        if (!$mine) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Projet introuvable.'], 403));
        }
        try {
            $row = (new \FCP\Horizon\Console\ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->byReference($ref);
            if ($row === null) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Projet introuvable.'], 404));
            }
            $cs = new \FCP\Horizon\Application\ConciergeSourcing($this->config);
            if ((string) $request->get_param('action') !== 'pay') {
                $cs->pick($row, (int) $request->get_param('i'));
            }
            // Paiement intégral en ligne de la proposition choisie, dès le choix.
            $contact = $this->repo()->findContact($contactId);
            if ((new StripeClient($this->config))->isConfigured() && $contact !== null && is_email((string) ($contact['email'] ?? ''))) {
                try {
                    return $this->noStore(new WP_REST_Response(['ok' => true, 'checkout_url' => $cs->checkout($row, (string) $contact['email'])], 200));
                } catch (\Throwable $e) {
                    Logger::error('Paiement du projet impossible', ['ref' => $ref, 'error' => $e->getMessage()]);
                    return $this->noStore(new WP_REST_Response(['ok' => true, 'pay_error' => true], 200));
                }
            }
        } catch (\InvalidArgumentException $e) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $e->getMessage()], 409));
        } catch (\Throwable $e) {
            Logger::error('Choix de proposition impossible', ['ref' => $ref, 'error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Votre choix n’a pas pu être enregistré. Réessayez, ou écrivez à la Maison.'], 503));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true], 200));
    }

    /** Demande dictée ou écrite : POST { text, lang } → la demande rangée (rien n'est réservé, aucun prix fixé par l'IA). */
    public function understand(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $lang = (string) $request->get_param('lang') === 'en' ? 'en' : 'fr';
        if (!(new RateLimiter(8))->allow('understand_' . $contactId)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $lang === 'en' ? 'Too many requests. Try again in a minute.' : 'Trop de demandes. Réessayez dans une minute.'], 429));
        }
        if (!\FCP\Horizon\Application\VoiceRequest::available()) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'fallback' => true], 503));
        }
        [$r, $err] = \FCP\Horizon\Application\VoiceRequest::understand((string) $request->get_param('text'), $lang);
        if ($r === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $err, 'fallback' => true], 422));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'request' => $r], 200));
    }

    /** Supplément de mise à disposition validé par la Maison : POST { ref, account } → page de paiement Stripe. */
    public function extra(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(10))->allow('extra_' . $contactId)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429));
        }
        $ref = (string) $request->get_param('ref');
        $account = (string) $request->get_param('account');
        if ($account !== 'perso' && !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            $account = 'perso';
        }
        $mine = false;
        foreach ($this->repo()->trips($contactId, $account)['rows'] ?? [] as $r) {
            $mine = $mine || (string) $r['public_reference'] === $ref;
        }
        $contact = $this->repo()->findContact($contactId);
        if (!$mine || $contact === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Course introuvable.'], 403));
        }
        if (!(new StripeClient($this->config))->isConfigured()) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Le paiement en ligne n’est pas encore ouvert : la Maison vous envoie un lien de paiement.'], 409));
        }
        try {
            $row = (new \FCP\Horizon\Console\ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->byReference($ref);
            if ($row === null) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Course introuvable.'], 404));
            }
            $url = (new \FCP\Horizon\Application\DispoExtra($this->config))->checkout($row, (string) $contact['email']);
        } catch (\Throwable $e) {
            Logger::error('Supplément : paiement impossible', ['ref' => $ref, 'error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $e->getMessage() === 'state' ? 'Ce supplément est déjà réglé.' : 'Le paiement n’a pas pu s’ouvrir. Réessayez, ou écrivez à la Maison sur WhatsApp.'], 409));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'checkout_url' => $url], 200));
    }

    /**
     * Objet oublié : POST { ref, account, action: report | pay, object, address, when }.
     * report → le chauffeur est prévenu ; pay → page de paiement Stripe (une fois l'objet retrouvé).
     */
    public function lost(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(10))->allow('lost_' . $contactId)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429));
        }
        $ref = (string) $request->get_param('ref');
        $account = (string) $request->get_param('account');
        if ($account !== 'perso' && !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            $account = 'perso';
        }
        $res = $this->repo()->trips($contactId, $account);
        $mine = false;
        foreach ($res['rows'] ?? [] as $r) {
            $mine = $mine || (string) $r['public_reference'] === $ref;
        }
        $contact = $this->repo()->findContact($contactId);
        if (!$mine || $contact === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Course introuvable.'], 403));
        }
        $lost = new \FCP\Horizon\Application\LostItem($this->config);
        try {
            $row = (new \FCP\Horizon\Console\ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->byReference($ref);
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            if ($row === null) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Course introuvable.'], 404));
            }
            if ((string) $request->get_param('action') === 'pay') {
                if (!(new StripeClient($this->config))->isConfigured()) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Le paiement en ligne n’est pas encore ouvert : la Maison vous contacte pour la restitution.'], 409));
                }
                $url = $lost->checkout($row, (string) $contact['email']);
                return $this->noStore(new WP_REST_Response(['ok' => true, 'checkout_url' => $url], 200));
            }
            if (!\FCP\Horizon\Application\LostItem::canReport($flex, (string) ($row['details']['service_date'] ?? ''))) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Un objet est déjà signalé pour cette course, ou elle date de plus de 30 jours : écrivez à la Maison.'], 409));
            }
            $object = trim(mb_substr(sanitize_textarea_field((string) $request->get_param('object')), 0, 300));
            $address = trim(mb_substr(sanitize_text_field((string) $request->get_param('address')), 0, 200));
            $when = trim(mb_substr(sanitize_text_field((string) $request->get_param('when')), 0, 120));
            if (mb_strlen($object) < 3 || mb_strlen($address) < 5) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Décrivez l’objet et indiquez l’adresse où vous le rapporter.'], 422));
            }
            $lost->report($row, $object, $address, $when);
        } catch (\Throwable $e) {
            Logger::error('Objet oublié : demande impossible', ['ref' => $ref, 'error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'La demande n’a pas abouti. Réessayez, ou écrivez à la Maison sur WhatsApp.'], 503));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true], 200));
    }

    /** Facturation : le client reçoit par e-mail le justificatif d'une course terminée (note de frais). */
    public function receiptMail(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(10))->allow('rcpt_' . $contactId)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429));
        }
        $ref = (string) $request->get_param('ref');
        $account = (string) $request->get_param('account');
        if ($account !== 'perso' && !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            $account = 'perso';
        }
        $res = $this->repo()->trips($contactId, $account);
        $mine = false;
        foreach ($res['rows'] ?? [] as $r) {
            if ((string) $r['public_reference'] === $ref) {
                $mine = true;
            }
        }
        $contact = $this->repo()->findContact($contactId);
        if (!$mine || $res === null || !$res['can_see_prices'] || $contact === null || !is_email((string) ($contact['email'] ?? ''))) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Ce justificatif n’est pas disponible.'], 403));
        }
        try {
            $row = (new \FCP\Horizon\Console\ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->byReference($ref);
            if ($row === null || !\FCP\Horizon\Application\Receipt::ready(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [])) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Le justificatif sera prêt à la fin du trajet.'], 409));
            }
            (new \FCP\Horizon\Application\ClientJourney($this->config))->receiptTo($row, (string) $contact['email'], (string) ($contact['first_name'] ?? ''));
        } catch (\Throwable $e) {
            Logger::error('Justificatif non envoyé', ['ref' => $ref, 'error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'L’envoi n’a pas abouti. Réessayez dans un instant.'], 503));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'email' => (string) $contact['email']], 200));
    }

    public function trips(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $account = (string) $request->get_param('account');
        if ($account !== 'perso' && !preg_match('/^[0-9a-f-]{36}$/', $account)) {
            $account = 'perso';
        }
        $res = $this->repo()->trips($contactId, $account);
        if ($res === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Accès refusé.'], 403));
        }
        $today = wp_date('Y-m-d');
        $out = [];
        foreach ($res['rows'] as $r) {
            $d = $r['details'][0] ?? ($r['details'] ?? []);
            $d = is_array($d) ? $d : [];
            $date = (string) ($d['service_date'] ?? '');
            $notes = (string) ($d['notes'] ?? '');
            $total = '';
            if ($res['can_see_prices'] && preg_match('/Total indicatif\s*:\s*([^•\n]+)/u', $notes, $mm)) {
                $total = trim($mm[1]);
            }
            $traveller = trim((string) ($r['contact']['first_name'] ?? '') . ' ' . (string) ($r['contact']['last_name'] ?? ''));
            $rideRaw = is_array($d['flexible_json']['ride'] ?? null) ? $d['flexible_json']['ride'] : null;
            $ride = null;
            if ($rideRaw !== null && RideStatus::isValid((string) ($rideRaw['status'] ?? ''))) {
                $rs = (string) $rideRaw['status'];
                $ride = [
                    'status' => $rs,
                    'label'  => RideStatus::label($rs, (string) $request->get_param('lang') === 'en' ? 'en' : 'fr'),
                    'time'   => !empty($rideRaw['at'][$rs]) ? wp_date('H:i', (int) strtotime((string) $rideRaw['at'][$rs])) : '',
                    'steps'  => array_values(array_filter(RideStatus::ORDER, static fn ($s) => !empty($rideRaw['at'][$s]))),
                ];
            }
            $out[] = [
                'reference'   => (string) $r['public_reference'],
                'status'      => (string) $r['status'],
                'statusLabel' => self::STATUS_LABEL[(string) $r['status']] ?? (string) $r['status'],
                'date'        => $date,
                'time'        => substr((string) ($d['service_time'] ?? ''), 0, 5),
                'origin'      => (string) ($d['origin'] ?? ''),
                'destination' => (string) ($d['destination'] ?? ''),
                'passengers'  => (int) ($d['passengers'] ?? 0),
                'flight'      => (string) ($d['flight_number'] ?? ''),
                'train'       => (string) ($d['train_number'] ?? ''),
                'traveller'   => (string) $r['contact_id'] === $contactId ? '' : $traveller,
                'travellerId' => (string) $r['contact_id'],
                'bookedByMe'  => (string) ($r['booked_by_contact_id'] ?? '') === $contactId,
                'ride'        => $ride,
                'arrival'     => $ride !== null && $date === $today && in_array($ride['status'], ['on_site', 'on_board'], true) && \FCP\Horizon\Application\ArrivalPhoto::present($d['flexible_json'] ?? []) !== null,
                'chauffeur'   => self::chauffeur($d['flexible_json']['dispatch'] ?? null),
                'chatUnread'  => \FCP\Horizon\Api\DriverController::lastFrom(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : []) === 'driver',
                'total'       => $total,
                'proposals'   => \FCP\Horizon\Application\ConciergeSourcing::eligible(['category' => $r['category'], 'details' => $d]) ? \FCP\Horizon\Application\ConciergeSourcing::clientView(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], is_array($r['payments'] ?? null) ? $r['payments'] : []) : null,
                'review'      => \FCP\Horizon\Application\Review::of(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : []),
                'reviewUrl'   => \FCP\Horizon\Application\Receipt::ready(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : []) ? \FCP\Horizon\Application\Review::link((string) $r['public_reference']) : '',
                'lost'        => \FCP\Horizon\Application\LostItem::view(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], 'client'),
                'extra'       => \FCP\Horizon\Application\DispoExtra::view(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], 'client'),
                'co2'         => \FCP\Horizon\Application\CarbonService::view(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], (string) $request->get_param('lang') === 'en'),
                'canLost'     => (string) $r['category'] !== 'private' && \FCP\Horizon\Application\LostItem::canReport(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], $date),
                'receipt'     => $res['can_see_prices'] && \FCP\Horizon\Application\Receipt::ready(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : []) ? \FCP\Horizon\Application\Receipt::link((string) $r['public_reference']) : '',
                'upcoming'    => $date === '' || $date >= $today,
                'kind'        => (string) $r['category'] === 'private' ? 'project' : 'trip',
                'subcategory' => (string) ($r['subcategory'] ?? ''),
                'wishes'      => (string) $r['category'] === 'private' ? mb_substr(preg_replace('/^\[[^\]]*\]\s*/u', '', $notes) ?? '', 0, 400) : '',
            ];
        }
        // Compte partenaire : résumé de l'accueil (confiés ce mois, à venir, commission estimée au taux du compte).
        $partner = null;
        if ($account !== 'perso') {
            try {
                $mem = $this->repo()->member($contactId, $account);
                if (($mem['organization']['kind'] ?? '') === 'partner') {
                    $partner = \FCP\Horizon\Domain\PartnerHome::summary($out, (float) \FCP\Horizon\Domain\Pricing\Negotiated::get($account)['commission'], $today);
                    if (!$res['can_see_prices']) {
                        $partner['base'] = 0.0;
                        $partner['commission'] = 0.0;
                    }
                }
            } catch (\Throwable $e) {
                $partner = null;
            }
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'role' => $res['role'], 'trips' => $out, 'partner' => $partner, 'lostPrice' => \FCP\Horizon\Application\LostItem::settings()['price']], 200));
    }

    public function preferences(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $c = $this->repo()->findContact($contactId);
        if ($c === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        return $this->noStore(new WP_REST_Response([
            'ok'      => true,
            'prefs'   => (object) ClientPreferences::normalize($c['portal_preferences'] ?? []),
            'dates'   => ClientPreferences::normalizeDates($c['important_dates'] ?? []),
            'choices' => ClientPreferences::CHOICES,
            'envies'  => ['envies' => ClientPreferences::ENVIES, 'voyages' => ClientPreferences::VOYAGES, 'moments' => ClientPreferences::MOMENTS, 'budget' => ClientPreferences::BUDGETS],
        ], 200));
    }

    public function savePreferences(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(20))->allow('portal_prefs_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $prefs = ClientPreferences::normalize($request->get_param('prefs'));
        $dates = ClientPreferences::normalizeDates($request->get_param('dates'));
        // Le chauffeur préféré doit être l'un de ceux qui ont déjà conduit ce client.
        if (isset($prefs['driver']) && !in_array($prefs['driver'], $this->pastDrivers($contactId), true)) {
            unset($prefs['driver']);
        }
        try {
            $this->repo()->savePreferences($contactId, $prefs, $dates);
        } catch (\Throwable $e) {
            Logger::error('Portal preferences failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'L’enregistrement n’a pas abouti. Réessayez.'], 503);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'prefs' => (object) $prefs, 'dates' => $dates], 200));
    }

    public function project(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(5))->allow('portal_project_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $kind = (string) $request->get_param('kind');
        if (!isset(self::PROJECT_KINDS[$kind])) {
            $kind = 'voyage';
        }
        $c = $this->repo()->findContact($contactId);
        if ($c === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $start = (string) $request->get_param('date_start');
        $end = (string) $request->get_param('date_end');
        $fmt = static function (string $d): string {
            $x = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
            return $x ? $x->format('d/m/Y') : '';
        };
        $wishes = (string) $request->get_param('wishes');
        $lines = [];
        if ($end !== '' && $fmt($end) !== '') {
            $lines[] = 'Du ' . $fmt($start) . ' au ' . $fmt($end) . '.';
        }
        if (trim($wishes) !== '') {
            $lines[] = 'Envies : ' . $wishes;
        }
        $lines[] = '(Demande envoyée depuis Mon espace.)';
        $params = [
            'profile'            => 'individual',
            'first_name'         => (string) ($c['first_name'] ?? ''),
            'last_name'          => (string) ($c['last_name'] ?? ''),
            'email'              => (string) $c['email'],
            'phone'              => (string) ($c['phone'] ?? '') !== '' ? (string) $c['phone'] : (string) $request->get_param('phone'),
            'preferred_channel'  => 'whatsapp',
            'locale'             => (string) $request->get_param('locale') === 'en' ? 'en' : 'fr',
            'category'           => 'private',
            'subcategory'        => $kind,
            'service_date'       => $start,
            'origin'             => self::PROJECT_KINDS[$kind],
            'destination'        => (string) $request->get_param('destination'),
            'passengers'         => (int) $request->get_param('travellers'),
            'message'            => implode(' ', $lines),
            'consent_processing' => $request->get_param('consent'),
        ];
        $pl = ClientPreferences::describe(
            ClientPreferences::normalize($c['portal_preferences'] ?? []),
            ClientPreferences::normalizeDates($c['important_dates'] ?? [])
        );
        if ($pl !== '') {
            $params['message'] = '[' . $pl . '] ' . $params['message'];
        }
        $result = (new EnquiryValidator())->validate($params);
        if (!$result->isValid()) {
            $errors = $result->errors();
            $map = ['service_date' => 'date_start', 'passengers' => 'travellers', 'consent_processing' => 'consent'];
            $out = [];
            foreach ($errors as $k => $v) {
                $out[$map[$k] ?? $k] = $k === 'passengers' ? 'Indiquez le nombre de personnes (1 à 60).' : $v;
            }
            return new WP_REST_Response(['ok' => false, 'errors' => $out], 422);
        }
        try {
            $outcome = EnquiryServiceFactory::make($this->config)->submit($result->input(), [
                'ip'         => $this->clientIp(),
                'request_id' => wp_generate_uuid4(),
                'fiche_base' => admin_url('admin.php?page=fcp-horizon-enquiry&ref='),
            ]);
        } catch (\Throwable $e) {
            Logger::error('Portal project failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Votre projet n’a pas pu être enregistré. Réessayez, ou écrivez-nous sur WhatsApp.'], 503);
        }
        try {
            wp_schedule_single_event(time(), 'fcp_horizon_process_outbox_now');
            if (function_exists('spawn_cron')) {
                spawn_cron();
            }
        } catch (\Throwable $e) {
            Logger::error('Déclenchement outbox impossible', []);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'reference' => $outcome['reference']], 200));
    }

    /**
     * Réservation d'une table chez une adresse partenaire, depuis sa fiche dans Mon espace.
     * La demande arrive à la Maison (Conciergerie de la Console, comme un projet) et, en copie, au partenaire.
     * Le partenaire ne reçoit ni le téléphone ni l'e-mail du client : la Maison reste l'interlocuteur.
     */
    public function venueRequest(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Reconnectez-vous pour réserver.'], 401));
        }
        if (!(new RateLimiter(5))->allow('portal_venue_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $venueId = (string) $request->get_param('venue');
        $v = \FCP\Horizon\Domain\PartnerVenues::get($venueId);
        $c = $this->repo()->findContact($contactId);
        if ($v === null || $c === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Adresse introuvable.'], 404));
        }
        [$errors, $r] = \FCP\Horizon\Domain\PartnerVenues::check($v, (array) $request->get_json_params(), wp_date('Y-m-d'));
        $phone = (string) ($c['phone'] ?? '') !== '' ? (string) $c['phone'] : (string) $request->get_param('phone');
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 8) {
            $errors['phone'] = 'Indiquez votre numéro : la Maison vous confirme la table par WhatsApp.';
        }
        if ($errors !== []) {
            return new WP_REST_Response(['ok' => false, 'errors' => $errors], 422);
        }
        $lines = \FCP\Horizon\Domain\PartnerVenues::lines($v, $r, false);
        $guests = $r['adults'] + count($r['children']);
        $params = [
            'profile' => 'individual', 'first_name' => (string) ($c['first_name'] ?? ''), 'last_name' => (string) ($c['last_name'] ?? ''),
            'email' => (string) $c['email'], 'phone' => $phone, 'preferred_channel' => 'whatsapp',
            'locale' => (string) $request->get_param('locale') === 'en' ? 'en' : 'fr',
            'category' => 'private', 'subcategory' => 'experience', 'source' => 'espace',
            'service_date' => $r['date'], 'service_time' => $r['time'],
            'origin' => $r['chauffeur'] ? $r['pickup'] : 'Réservation de table',
            'destination' => $v['name'] . ', ' . $v['place'],
            'passengers' => max(1, min(60, $guests)),
            'message' => 'Réservation de table · ' . $v['name'] . ($v['example'] ? ' (adresse d’exemple)' : '') . '. ' . implode('. ', $lines) . '. (Demande envoyée depuis Mon espace.)',
            'consent_processing' => true, // demande envoyée par le client connecté, après la mention affichée sous le bouton
        ];
        $result = (new EnquiryValidator())->validate($params);
        if (!$result->isValid()) {
            return new WP_REST_Response(['ok' => false, 'errors' => $result->errors()], 422);
        }
        try {
            $outcome = EnquiryServiceFactory::make($this->config)->submit($result->input(), [
                'ip' => $this->clientIp(), 'request_id' => wp_generate_uuid4(), 'fiche_base' => admin_url('admin.php?page=fcp-horizon-enquiry&ref='),
            ]);
        } catch (\Throwable $e) {
            Logger::error('Réservation de table impossible', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Votre demande n’a pas pu être envoyée. Réessayez, ou écrivez-nous sur WhatsApp.'], 503);
        }
        $this->notifyVenue($v, $r, (string) ($c['first_name'] ?? ''), (string) ($c['last_name'] ?? ''), (string) $outcome['reference']);
        try {
            wp_schedule_single_event(time(), 'fcp_horizon_process_outbox_now');
            if (function_exists('spawn_cron')) {
                spawn_cron();
            }
        } catch (\Throwable $e) {
            Logger::error('Déclenchement outbox impossible', []);
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'reference' => $outcome['reference'], 'summary' => $lines, 'partnerCopy' => true], 200));
    }

    /** Copie de la demande au partenaire (adresse d'exemple : à la Maison, marquée « copie partenaire »). */
    private function notifyVenue(array $v, array $r, string $first, string $last, string $ref): void
    {
        try {
            $brevo = new BrevoClient($this->config);
            $internal = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $to = $v['email'] !== '' ? (string) $v['email'] : $internal;
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $guest = trim(\FCP\Horizon\Support\PersonName::first($first) . ' ' . mb_substr($last, 0, 1) . ($last !== '' ? '.' : ''));
            $lines = \FCP\Horizon\Domain\PartnerVenues::lines($v, $r, true);
            $html = \FCP\Horizon\Support\EmailLayout::wrap(
                ($v['email'] === '' ? '<p style="font-size:12px;color:#7A5C2B;margin:0 0 14px">Copie partenaire · adresse d’exemple : voici ce que recevra l’établissement.</p>' : '')
                . '<p style="font-size:20px;margin:0 0 6px">Nouvelle demande de table</p><p style="margin:0 0 16px;color:#555">' . esc_html($v['name']) . ' · référence ' . esc_html($ref) . '</p>'
                . '<p style="margin:0 0 6px"><b>Client de la Maison :</b> ' . esc_html($guest) . '</p>'
                . '<ul style="margin:0 0 16px;padding-left:18px;line-height:1.6">' . implode('', array_map(static fn ($l) => '<li>' . esc_html($l) . '</li>', $lines)) . '</ul>'
                . '<p style="margin:0 0 6px">Merci de confirmer la disponibilité à la Maison. French Class Prestige reste l’interlocuteur du client et vous confirme son arrivée.</p>',
                'Partenaires', 'fr'
            );
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', $to,
                ($v['email'] === '' ? '[Copie partenaire · exemple] ' : '') . 'Demande de table · ' . $v['name'] . ' · ' . $r['date'] . ' ' . $r['time'] . ' · ' . ($r['adults'] + count($r['children'])) . ' pers.',
                $html, implode("\n", $lines));
        } catch (\Throwable $e) {
            Logger::error('Copie partenaire non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /** Programmes en marque blanche du compte (coordinateur) : liste, ou tableau de bord d'un programme avec ?id=. */
    public function programs(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $account = (string) $request->get_param('account');
        if (!preg_match('/^[0-9a-f-]{36}$/', $account)) {
            return $this->noStore(new WP_REST_Response(['ok' => true, 'items' => []], 200));
        }
        $m = $this->repo()->member($contactId, $account);
        if ($m === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 403));
        }
        $id = (string) $request->get_param('id');
        if ($id === '') {
            return $this->noStore(new WP_REST_Response(['ok' => true, 'items' => \FCP\Horizon\Application\Programs::forMember($m)], 200));
        }
        $d = (new \FCP\Horizon\Application\Programs($this->config))->dashboard($m, $id, (string) $request->get_param('lang') === 'en' ? 'en' : 'fr');
        return $this->noStore(new WP_REST_Response($d === null ? ['ok' => false, 'message' => 'Programme introuvable.'] : ['ok' => true] + $d, $d === null ? 404 : 200));
    }

    /** Collaborateurs d'un compte entreprise ou partenaire, pour réserver et organiser leur planning. GET ?account= */
    public function team(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $account = (string) $request->get_param('account');
        if (!preg_match('/^[0-9a-f-]{36}$/', $account)) {
            return $this->noStore(new WP_REST_Response(['ok' => true, 'members' => []], 200));
        }
        try {
            $repo = $this->repo();
            $m = $repo->member($contactId, $account);
            if ($m === null) {
                return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Compte introuvable.'], 403));
            }
            $team = $repo->team($contactId, $m);
        } catch (\Throwable $e) {
            Logger::error('Équipe illisible', ['error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Équipe indisponible pour le moment.'], 503));
        }
        foreach ($team as &$t) {
            $t['roleLabel'] = self::ROLE_LABEL[$t['role']] ?? '';
        }
        unset($t);
        return $this->noStore(new WP_REST_Response(['ok' => true, 'members' => $team, 'organiser' => count($team) > 1], 200));
    }

    /**
     * Réservation d'un trajet depuis Mon espace : le client est déjà connu,
     * ses préférences sont jointes, la Maison confirme avec un tarif sur mesure.
     */
    public function book(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(5))->allow('portal_book_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $c = $this->repo()->findContact($contactId);
        if ($c === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $p = static fn (string $k): string => trim((string) $request->get_param($k));
        // Compte entreprise ou partenaire : la course est rattachée au compte ; une assistante ou un travel manager
        // réserve pour un collaborateur de son équipe (jamais pour un contact hors de son périmètre).
        $org = '';
        $traveller = null;
        $account = $p('account');
        if (preg_match('/^[0-9a-f-]{36}$/', $account)) {
            try {
                $member = $this->repo()->member($contactId, $account);
                if ($member === null || in_array((string) $member['role'], ['accounting', 'partner_accounting'], true)) {
                    return new WP_REST_Response(['ok' => false, 'message' => 'Ce compte ne vous permet pas de réserver.'], 403);
                }
                $org = $account;
                $tid = $p('traveller');
                if ($tid !== '' && $tid !== $contactId) {
                    foreach ($this->repo()->team($contactId, $member) as $t) {
                        if ($t['id'] === $tid) {
                            $traveller = $t;
                        }
                    }
                    if ($traveller === null) {
                        return new WP_REST_Response(['ok' => false, 'message' => 'Ce collaborateur ne fait pas partie de votre équipe.'], 403);
                    }
                }
            } catch (\Throwable $e) {
                Logger::error('Compte de réservation illisible', ['error' => $e->getMessage()]);
                return new WP_REST_Response(['ok' => false, 'message' => 'Votre compte entreprise est momentanément indisponible. Réessayez.'], 503);
            }
        }
        $mode = in_array($p('mode'), ['hourly', 'tour'], true) ? $p('mode') : 'transfer';
        $hours = max(0, min(24, (int) $p('hours')));
        $pricing = $request->get_param('pricing');
        $dated = !is_array($pricing) || PriceCalculator::returnIsDated($pricing, $p('date'), $p('time'));
        $pricing = is_array($pricing) ? self::cleanPricing($pricing) : null;
        $errors = [];
        if (!$dated) {
            $errors['ret'] = 'Indiquez la date et l’heure de votre retour.';
        }
        if (!preg_match('/^\d{2}:\d{2}$/', $p('time'))) {
            $errors['time'] = 'Indiquez l’heure de prise en charge.';
        }
        if ($mode === 'hourly' && $hours > 0 && $hours < 3) {
            $errors['hours'] = 'Une mise à disposition dure au moins 3 heures.';
        }
        $other = $traveller === null && (bool) $request->get_param('for_other');
        if ($other && (mb_strlen($p('pax_name')) < 2 || strlen(preg_replace('/\D/', '', $p('pax_phone')) ?? '') < 8)) {
            $errors['pax'] = 'Indiquez le nom et le téléphone du passager.';
        }
        $phone = (string) ($c['phone'] ?? '') !== '' ? (string) $c['phone'] : $p('phone');
        $lines = [];
        if ($mode === 'hourly' && $hours > 0) {
            $lines[] = 'Mise à disposition : ' . $hours . ' h.';
        }
        $summary = $request->get_param('summary');
        if (is_array($summary)) {
            foreach (array_slice($summary, 0, 24) as $l) {
                $l = trim(sanitize_text_field((string) $l));
                if ($l !== '') {
                    $lines[] = mb_substr($l, 0, 220) . '.';
                }
            }
        }
        if ($p('note') !== '') {
            $lines[] = 'Note du client : ' . mb_substr($p('note'), 0, 600);
        }
        if ($traveller !== null) {
            $lines[] = 'Voyageur : ' . trim($traveller['first'] . ' ' . $traveller['last']) . ($traveller['job'] !== '' ? ' (' . $traveller['job'] . ')' : '') . ', réservé par ' . trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')) . '.';
        }
        $lines[] = '(Réservation depuis Mon espace.)';
        $pl = ClientPreferences::describe(
            ClientPreferences::normalize($c['portal_preferences'] ?? []),
            ClientPreferences::normalizeDates($c['important_dates'] ?? [])
        );
        $params = [
            'profile'            => 'individual',
            'first_name'         => (string) ($c['first_name'] ?? ''),
            'last_name'          => mb_strlen((string) ($c['last_name'] ?? '')) >= 2 ? (string) $c['last_name'] : (string) ($c['first_name'] ?? ''),
            'email'              => (string) ($c['email'] ?? ''),
            'phone'              => $phone,
            'preferred_channel'  => 'whatsapp',
            'locale'             => $p('locale') === 'en' ? 'en' : 'fr',
            'category'           => 'mobility',
            'subcategory'        => $mode === 'tour' ? (($pricing['mode'] ?? '') === 'excursion' ? 'excursion' : 'city_tour') : $mode,
            'source'             => 'espace',
            'service_date'       => $p('date'),
            'service_time'       => $p('time'),
            'origin'             => mb_substr($p('origin'), 0, 160),
            'destination'        => $mode !== 'transfer' && $p('destination') === '' ? 'Mise à disposition' : mb_substr($p('destination'), 0, 160),
            'passengers'         => (int) $p('passengers'),
            'luggage'            => $p('luggage') === '' ? 0 : (int) $p('luggage'),
            'flight_number'      => mb_substr(strtoupper(preg_replace('/\s+/', '', $p('flight')) ?? ''), 0, 12),
            'train_number'       => mb_substr($p('train'), 0, 20),
            'range'              => in_array($p('range'), ['c', 'e', 's', 'v', 'w', 'p'], true) ? $p('range') : 'e',
            'message'            => mb_substr(($pl !== '' ? '[' . $pl . '] ' : '') . implode(' ', $lines), 0, 1900),
            'consent_processing' => true,
            'pax_name'           => $other ? $p('pax_name') : '',
            'pax_phone'          => $other ? $p('pax_phone') : '',
            'pax_email'          => $other ? sanitize_email($p('pax_email')) : '',
            'pricing'            => $mode === 'hourly' && is_array($pricing) ? $pricing : null,
        ];
        // Offre de bienvenue : le client réserve (et paie) la gamme de départ, la Maison envoie la gamme d'arrivée.
        $upgrade = null;
        if ($org === '' && $mode === 'transfer') {
            $upgrade = \FCP\Horizon\Domain\WelcomeOffers::match($contactId, $params['range'], \FCP\Horizon\Console\Finance::route(\FCP\Horizon\Console\Finance::place($params['origin']), \FCP\Horizon\Console\Finance::place($params['destination'])));
            if ($upgrade !== null) {
                $T = \FCP\Horizon\Domain\WelcomeOffers::TIERS;
                $params['range'] = (string) $upgrade['to'];
                $params['message'] = mb_substr('[Offre de bienvenue · surclassement ' . $T[$upgrade['from']][0] . ' → ' . $T[$upgrade['to']][0] . ($upgrade['by'] !== '' ? ', avec les compliments de ' . $upgrade['by'] : '') . '] ' . $params['message'], 0, 1900);
            }
        }
        $result = (new EnquiryValidator())->validate($params);
        $mod = PriceModifiers::for($params['service_date'], $params['service_time'], null, $params['locale'] === 'en');
        if ($mod['refused']) {
            $errors['time'] = PriceModifiers::leadMessage($params['locale'] === 'en');
        }
        if (!$result->isValid() || $errors !== []) {
            $map = ['service_date' => 'date', 'origin' => 'origin', 'destination' => 'destination', 'passengers' => 'passengers', 'phone' => 'phone', 'email' => 'email'];
            foreach ($result->isValid() ? [] : $result->errors() as $k => $v) {
                $errors[$map[$k] ?? $k] = $v;
            }
            if (isset($errors['first_name']) || isset($errors['last_name'])) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Votre nom est incomplet dans votre compte : écrivez-nous sur WhatsApp, la Maison le complète et enregistre votre trajet.'], 422);
            }
            if (isset($errors['email'])) {
                return new WP_REST_Response(['ok' => false, 'message' => 'Votre compte n’a pas d’adresse e-mail : écrivez-nous sur WhatsApp pour réserver, ou demandez à la Maison de l’ajouter.'], 422);
            }
            return new WP_REST_Response(['ok' => false, 'errors' => $errors], 422);
        }
        // Paiement direct : tarif recalculé côté serveur, jamais celui du navigateur.
        $quote = null;
        $stripe = new StripeClient($this->config);
        // Compte société ou partenaire réglé sur facture mensuelle (par défaut, tarif public ou négocié) : pas de paiement en ligne, la course part confirmée au tarif du compte.
        $neg = $org !== '' ? \FCP\Horizon\Domain\Pricing\Negotiated::get($org) : null;
        $invoice = ($neg !== null && $neg['billing'] === 'invoice') || ($org === '' && self::deferred($contactId));
        if ($pricing !== null && !$invoice && $this->payOn($request, $stripe)) {
            $quote = PriceModifiers::apply(\FCP\Horizon\Domain\Pricing\Negotiated::apply($this->calc()->quote($pricing, $params['origin'], $params['destination']), $org !== '' ? $org : 'c:' . $contactId, $org !== '' ? $this->volume($org) : -1), $mod);
            $expected = (int) ($request->get_param('expected_total') ?? 0);
            if ($quote !== null && $expected > 0 && $expected !== $quote['amount']) {
                $fmt = number_format($quote['amount'], 0, ',', "\u{202F}") . "\u{00A0}€";
                return new WP_REST_Response(['ok' => false, 'code' => 'price_changed', 'amount' => $quote['amount'], 'message' => 'Le tarif exact de cette prestation est de ' . $fmt . ' TTC. Vérifiez l’adresse puis validez de nouveau.'], 409);
            }
        }
        try {
            $outcome = EnquiryServiceFactory::make($this->config)->submit($result->input(), [
                'ip'         => $this->clientIp(),
                'request_id' => wp_generate_uuid4(),
                'fiche_base' => admin_url('admin.php?page=fcp-horizon-enquiry&ref='),
            ]);
        } catch (\Throwable $e) {
            Logger::error('Portal booking failed', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'Votre réservation n’a pas pu être enregistrée. Réessayez, ou écrivez-nous sur WhatsApp.'], 503);
        }
        if ($upgrade !== null) {
            \FCP\Horizon\Domain\WelcomeOffers::consume($contactId, $upgrade, (string) $outcome['reference']);
        }
        if ($org !== '') {
            try {
                $this->repo()->attach((string) $outcome['enquiry_id'], $org, $traveller !== null ? $traveller['id'] : $contactId, $contactId);
            } catch (\Throwable $e) {
                // La course existe et la Maison la voit : seul le rattachement au compte est à refaire.
                Logger::error('Course non rattachée au compte entreprise', ['ref' => $outcome['reference'], 'error' => $e->getMessage()]);
            }
        }
        try {
            wp_schedule_single_event(time(), 'fcp_horizon_process_outbox_now');
            if (function_exists('spawn_cron')) {
                spawn_cron();
            }
        } catch (\Throwable $e) {
            Logger::error('Déclenchement outbox impossible', []);
        }
        $out = ['ok' => true, 'reference' => $outcome['reference']];
        if ($quote !== null) {
            try {
                $out['checkout_url'] = Checkout::start($this->config, $stripe, $quote, $outcome, $params + [
                    'pricing'    => $pricing,
                    'return_url' => home_url($params['locale'] === 'en' ? '/en/my-space/' : '/mon-espace/'),
                ], $contactId);
                $out['amount'] = $quote['amount'];
            } catch (\Throwable $e) {
                Logger::error('Paiement Mon espace impossible', ['error' => $e->getMessage()]);
                $out['payment_error'] = true;
            }
        }
        return $this->noStore(new WP_REST_Response($out, 200));
    }

    /**
     * Tarif exact, par gamme, pour l'écran de réservation (même calcul que l'encaissement).
     */
    public function quote(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        if (!(new RateLimiter(90))->allow('portal_quote_' . $contactId)) {
            return new WP_REST_Response(['ok' => false], 429);
        }
        $pricing = $request->get_param('pricing');
        if (!is_array($pricing)) {
            return new WP_REST_Response(['ok' => false], 422);
        }
        $pricing = self::cleanPricing($pricing);
        $origin = mb_substr(trim((string) $request->get_param('origin')), 0, 160);
        $dest = mb_substr(trim((string) $request->get_param('destination')), 0, 160);
        $calc = $this->calc();
        $tiers = [];
        $totals = [];
        $public = [];
        $label = '';
        // Tarifs négociés : seulement pour un membre du compte demandé.
        $org = '';
        $account = (string) $request->get_param('account');
        if (preg_match('/^[0-9a-f-]{36}$/', $account) && $this->repo()->member($contactId, $account) !== null) {
            $org = $account;
        }
        // Particulier : tarif négocié fixé sur sa fiche client (clé « c:<contact> »), sans facture mensuelle.
        $pkey = $org !== '' ? $org : 'c:' . $contactId;
        $neg = \FCP\Horizon\Domain\Pricing\Negotiated::get($pkey);
        $vol = $org !== '' && $neg['on'] && $neg['volume'] ? $this->volume($org) : -1;
        $mod = PriceModifiers::for((string) $request->get_param('date'), (string) $request->get_param('time'));
        // Offre de bienvenue (surclassement) : compte personnel, transfert à forfait sur un trajet éligible.
        $perkLine = '';
        $upTier = '';
        if ($org === '' && ($pricing['mode'] ?? '') === 'transfer') {
            $route = \FCP\Horizon\Console\Finance::route(\FCP\Horizon\Console\Finance::place($origin), \FCP\Horizon\Console\Finance::place($dest));
            $en = (string) $request->get_param('locale') === 'en';
            foreach (array_keys(\FCP\Horizon\Domain\WelcomeOffers::TIERS) as $ft) {
                $m = \FCP\Horizon\Domain\WelcomeOffers::match($contactId, $ft, $route);
                if ($m !== null) {
                    $T = \FCP\Horizon\Domain\WelcomeOffers::TIERS;
                    $upTier = $ft;
                    $perkLine = $en ? 'Welcome offer: book in ' . $T[$ft][1] . ', the Maison sends you a ' . $T[$m['to']][1] . ($m['by'] !== '' ? ', with the compliments of ' . $m['by'] : '') . '.'
                        : 'Offre de bienvenue : réservez en ' . $T[$ft][0] . ', la Maison vous envoie ' . \FCP\Horizon\Domain\WelcomeOffers::UN[$m['to']] . ($m['by'] !== '' ? ', avec les compliments de ' . $m['by'] : '') . '.';
                    break;
                }
            }
        }
        foreach (array_keys(PriceCalculator::TIERS) as $t) {
            // Prix de la gamme seule (comme sur la page d'accueil) et total avec retour et Greeter, ajustements compris.
            $raw = $calc->quote(['tier' => $t] + $pricing, $origin, $dest);
            $base = PriceModifiers::apply(\FCP\Horizon\Domain\Pricing\Negotiated::apply($calc->quote(['tier' => $t, 'ret' => false, 'greeter' => false] + $pricing, $origin, $dest), $pkey, $vol), $mod);
            $full = PriceModifiers::apply(\FCP\Horizon\Domain\Pricing\Negotiated::apply($raw, $pkey, $vol), $mod);
            $pub = PriceModifiers::apply($raw, $mod);
            $tiers[$t] = $base !== null && $base['tier'] === $t ? $base['amount'] : null;
            $totals[$t] = $full !== null && $full['tier'] === $t ? $full['amount'] : null;
            $public[$t] = $pub !== null && $pub['tier'] === $t && $full !== null && !empty($full['negotiated']) ? $pub['amount'] : null;
            if ($base !== null && $label === '') {
                $label = (string) preg_replace('/ · [^·]+$/u', '', $base['label']);
            }
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'tiers' => $tiers, 'totals' => $totals, 'public' => $public, 'negotiated' => $neg['on'], 'volume' => $vol >= 0 ? \FCP\Horizon\Domain\Pricing\Negotiated::volumePct($vol) : null, 'invoice' => ($org !== '' && $neg['billing'] === 'invoice') || ($org === '' && self::deferred($contactId)), 'card' => (function () use ($contactId, $org) { $c = \FCP\Horizon\Domain\CardWallet::preferred($this->cardView($contactId), $org !== '' ? 'pro' : 'perso'); return $c !== null ? ['brand' => $c['brand'], 'last4' => $c['last4'], 'usage' => $c['usage']] : null; })(), 'label' => $label, 'perk' => $perkLine, 'upgrade' => $upTier, 'surcharge' => $mod['lines'], 'tooLate' => $mod['refused'] ? PriceModifiers::leadMessage() : ''], 200));
    }

    /** Courses du compte pour le palier de volume (-1 si le palier ne s'applique pas). */
    private function volume(string $org): int
    {
        if ($org === '') {
            return -1;
        }
        $n = \FCP\Horizon\Domain\Pricing\Negotiated::get($org);
        if (!$n['on'] || !$n['volume']) {
            return -1;
        }
        $db = new \FCP\Horizon\Data\SupabaseClient($this->config);
        try {
            return \FCP\Horizon\Domain\Pricing\Negotiated::monthlyCount($org, static function (string $from, ?string $to) use ($db, $org): int {
                $q = ['organization_id' => 'eq.' . $org, 'status' => 'not.in.(rejected,expired)', 'select' => 'id', 'limit' => '1000', 'and' => '(created_at.gte.' . $from . ($to !== null ? ',created_at.lt.' . $to : '') . ')'];
                return count($db->select('enquiries', $q));
            });
        } catch (\Throwable $e) {
            return 0;
        }
    }

        /** Manifeste : Mon espace s'installe sur l'écran d'accueil comme une application. */
    public function manifest(WP_REST_Request $request): WP_REST_Response
    {
        // Compte en marque blanche (?b=<compte>) : l'application installée porte le nom, la couleur et l'icône du client.
        $org = (string) $request->get_param('b');
        $b = preg_match('/^[0-9a-f-]{36}$/', $org) ? \FCP\Horizon\Application\Programs::brand($org) : null;
        if ($b !== null && $b['on'] && $b['name'] !== '') {
            $icons = [];
            foreach (['192', '512'] as $s) {
                if (!empty($b['icon'][$s])) {
                    $icons[] = ['src' => $b['icon'][$s], 'sizes' => $s . 'x' . $s, 'type' => 'image/png', 'purpose' => 'any'];
                }
            }
            if (!empty($b['icon']['512'])) {
                $icons[] = ['src' => $b['icon']['512'], 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'];
            }
            $r = new WP_REST_Response([
                'name' => $b['name'], 'short_name' => mb_substr($b['name'], 0, 12), 'description' => $b['name'],
                'id' => home_url('/mon-espace/?b=' . $org), 'start_url' => home_url('/mon-espace/'), 'scope' => home_url('/mon-espace/'),
                'display' => 'standalone', 'orientation' => 'portrait', 'lang' => 'fr', 'background_color' => $b['primary'], 'theme_color' => $b['primary'],
                'icons' => $icons !== [] ? $icons : [['src' => FCP_HORIZON_URL . 'assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any']],
            ], 200);
            $r->header('Content-Type', 'application/manifest+json');
            $r->header('X-Robots-Tag', 'noindex');
            return $r;
        }
        $r = new WP_REST_Response([
            'name'             => 'French Class Prestige',
            'short_name'       => 'FCP',
            'description'      => 'Vos trajets, votre chauffeur et la Maison, en un geste.',
            'id'               => home_url('/mon-espace/'),
            'start_url'        => home_url('/mon-espace/'),
            'scope'            => home_url('/mon-espace/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'lang'             => 'fr',
            'background_color' => '#0B1F3A',
            'theme_color'      => '#0B1F3A',
            // Icônes servies par le site lui-même (192 et 512 px) : exigées par Chrome, Edge, Samsung et Firefox pour proposer l'installation.
            'icons'            => [
                ['src' => FCP_HORIZON_URL . 'assets/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => FCP_HORIZON_URL . 'assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => FCP_HORIZON_URL . 'assets/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200);
        $r->header('Content-Type', 'application/manifest+json');
        $r->header('X-Robots-Tag', 'noindex');
        return $r;
    }

    private function calc(): PriceCalculator
    {
        $rest = new RestController($this->config);
        return new PriceCalculator([$rest, 'roadKm']);
    }

    /** Paiement réel ouvert aux clients : clés Stripe de production en place. */
    private function payLive(): bool
    {
        $stripe = new StripeClient($this->config);
        return $stripe->isConfigured() && $stripe->isLive();
    }

    /** Paiement pour cette réservation : production, ou essai explicite (?paytest=1) avec des clés de test. */
    /** Particulier réglé en fin de mois (attention « Règlement en fin de mois » de sa fiche) : pas de paiement en ligne. */
    private static function deferred(string $contactId): bool
    {
        return $contactId !== '' && !empty(\FCP\Horizon\Console\ClientDesk::read('c', $contactId)['options']['deferred']);
    }

    private function payOn(WP_REST_Request $request, StripeClient $stripe): bool
    {
        if (!$stripe->isConfigured()) {
            return false;
        }
        return $stripe->isLive() || (bool) $request->get_param('paytest');
    }

    /**
     * @param array<string,mixed> $p
     * @return array<string,mixed> champs de tarification acceptés, typés
     */
    private static function cleanPricing(array $p): array
    {
        $ll = static function ($v): ?array {
            if (!is_array($v) || count($v) !== 2 || !is_numeric($v[0] ?? null) || !is_numeric($v[1] ?? null)) {
                return null;
            }
            $a = (float) $v[0];
            $b = (float) $v[1];
            return ($a >= -90 && $a <= 90 && $b >= -180 && $b <= 180) ? [$a, $b] : null;
        };
        $pc = static fn ($v): ?string => is_string($v) && preg_match('/^\d{5}$/', $v) ? $v : null;
        return [
            'mode'      => in_array($p['mode'] ?? '', ['transfer', 'dispo', 'tour', 'excursion'], true) ? (string) $p['mode'] : 'transfer',
            'tour'      => sanitize_key((string) ($p['tour'] ?? '')),
            'exc'       => sanitize_key((string) ($p['exc'] ?? '')),
            'guide'     => !empty($p['guide']),
            'tier'      => in_array($p['tier'] ?? '', ['c', 'e', 's', 'v'], true) ? (string) $p['tier'] : 'g',
            'pax'       => in_array($p['pax'] ?? '', ['1-3', '4-7', '8+'], true) ? (string) $p['pax'] : '1-3',
            'pax_n'     => max(0, min(200, (int) ($p['pax_n'] ?? 0))),
            'bag_s'     => max(0, min(20, (int) ($p['bag_s'] ?? 0))),
            'bag_c'     => max(0, min(20, (int) ($p['bag_c'] ?? 0))),
            'ret'       => !empty($p['ret']),
            'greeter'   => !empty($p['greeter']),
            'greeter_ret' => !empty($p['greeter_ret']),
            'dur'       => in_array($p['dur'] ?? '', ['hour', 'half', 'day', 'days'], true) ? (string) $p['dur'] : '',
            'mad_h'     => max(3, min(12, (int) ($p['mad_h'] ?? 3))),
            'mad_d'     => max(2, min(21, (int) ($p['mad_d'] ?? 2))),
            'origin_ll' => $ll($p['origin_ll'] ?? null),
            'dest_ll'   => $ll($p['dest_ll'] ?? null),
            'origin_pc' => $pc($p['origin_pc'] ?? null),
            'dest_pc'   => $pc($p['dest_pc'] ?? null),
        ];
    }

    /* ---------- Messagerie avec le chauffeur ---------- */

    /** @return array{0:?array,1:?WP_REST_Response} course si elle appartient au client connecté */
    private function chatCourse(WP_REST_Request $request): array
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return [null, $this->noStore(new WP_REST_Response(['ok' => false], 401))];
        }
        $ref = (string) $request->get_param('ref');
        try {
            $course = \FCP\Horizon\Domain\PublicReference::isValid($ref)
                ? (new \FCP\Horizon\Application\RideChat(new \FCP\Horizon\Data\SupabaseClient($this->config)))->course($ref)
                : null;
        } catch (\Throwable $e) {
            return [null, $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503))];
        }
        if ($course === null || !in_array($contactId, [(string) ($course['contact_id'] ?? ''), (string) ($course['booked_by_contact_id'] ?? '')], true)) {
            return [null, $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Accès refusé.'], 403))];
        }
        return [$course, null];
    }

    /** Photo de profil (validée) du chauffeur de la course. */
    public function driverPhoto(WP_REST_Request $request): WP_REST_Response
    {
        [$course, $err] = $this->chatCourse($request);
        if ($err !== null) {
            return $err;
        }
        $c = \FCP\Horizon\Domain\Chauffeurs::find((string) ($course['details']['flexible_json']['dispatch']['driver_id'] ?? ''));
        \FCP\Horizon\Application\ArrivalPhoto::serve((string) ($c['photo'] ?? ''), 'drivers');
    }

    /** Photo du véhicule à l'arrivée du chauffeur, pour le client de la course (aide à le retrouver). */
    public function arrivalPhoto(WP_REST_Request $request): WP_REST_Response
    {
        [$course, $err] = $this->chatCourse($request);
        if ($err !== null) {
            return $err;
        }
        \FCP\Horizon\Application\ArrivalPhoto::serve((string) ($course['details']['flexible_json']['arrival']['file'] ?? ''));
    }

    public function chat(WP_REST_Request $request): WP_REST_Response
    {
        [$course, $err] = $this->chatCourse($request);
        if ($err !== null) {
            return $err;
        }
        $lang = \FCP\Horizon\Application\Translator::lang((string) $request->get_param('lang'), \FCP\Horizon\Application\RideChat::clientLang($course));
        return $this->noStore(new WP_REST_Response([
            'ok'   => true,
            'open' => \FCP\Horizon\Application\RideChat::isOpen($course),
            'msgs' => \FCP\Horizon\Application\RideChat::view($course, 'client', $lang), 'trError' => \FCP\Horizon\Application\Translator::lastError(),
        ], 200));
    }

    public function chatPost(WP_REST_Request $request): WP_REST_Response
    {
        [$course, $err] = $this->chatCourse($request);
        if ($err !== null) {
            return $err;
        }
        if (!\FCP\Horizon\Application\RideChat::isOpen($course)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'La messagerie ouvre dès qu’un chauffeur est affecté à votre course.'], 409));
        }
        if (!(new \FCP\Horizon\Support\RateLimiter(20))->allow('chat_c_' . $course['public_reference'])) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Trop de messages. Patientez une minute.'], 429));
        }
        $lang = \FCP\Horizon\Application\Translator::lang((string) $request->get_param('lang'), \FCP\Horizon\Application\RideChat::clientLang($course));
        try {
            $course = (new \FCP\Horizon\Application\RideChat(new \FCP\Horizon\Data\SupabaseClient($this->config)))
                ->post((string) $course['public_reference'], 'client', (string) $request->get_param('text'), $lang);
        } catch (\InvalidArgumentException $e) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Message vide.'], 422));
        } catch (\Throwable $e) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Le message n’a pas pu être envoyé.'], 503));
        }
        return $this->noStore(new WP_REST_Response(['ok' => true, 'open' => true, 'msgs' => \FCP\Horizon\Application\RideChat::view($course, 'client', $lang), 'trError' => \FCP\Horizon\Application\Translator::lastError()], 200));
    }

    public function logout(WP_REST_Request $request): WP_REST_Response
    {
        $this->clearSession();
        return new WP_REST_Response(['ok' => true], 200);
    }

    /* ---------- Session ---------- */

    private function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, wp_salt('auth') . '|fcp_portal');
    }

    private function setSession(string $contactId): void
    {
        $exp = time() + self::SESSION_TTL;
        $payload = $contactId . '.' . $exp;
        $value = $payload . '.' . $this->sign($payload);
        setcookie(self::COOKIE, $value, [
            'expires'  => $exp,
            'path'     => '/',
            'secure'   => is_ssl(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    /** Le client supprime son compte depuis Mon espace (confirmation : il tape SUPPRIMER). */
    public function deleteAccount(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false], 401));
        }
        $word = mb_strtoupper(trim((string) $request->get_param('confirm')));
        if ($word !== 'SUPPRIMER' && $word !== 'DELETE') {
            return new WP_REST_Response(['ok' => false, 'message' => 'Tapez SUPPRIMER pour confirmer.'], 422);
        }
        if (!(new RateLimiter(3))->allow('portal_delete_' . $contactId)) {
            return new WP_REST_Response(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        try {
            $r = (new \FCP\Horizon\Application\AccountEraser($this->config))->erase($contactId, 'client');
        } catch (\Throwable $e) {
            Logger::error('Suppression de compte impossible', ['error' => $e->getMessage()]);
            return new WP_REST_Response(['ok' => false, 'message' => 'La suppression n’a pas pu aboutir. Réessayez ou écrivez à la Maison.'], 503);
        }
        if (!$r['ok']) {
            return new WP_REST_Response($r, 409);
        }
        $this->clearSession();
        return $this->noStore(new WP_REST_Response(['ok' => true], 200));
    }

    private function clearSession(): void
    {
        setcookie(self::COOKIE, '', ['expires' => time() - 3600, 'path' => '/', 'secure' => is_ssl(), 'httponly' => true, 'samesite' => 'Lax']);
    }

    /**
     * Notifications sur ce téléphone : GET → clé publique et état ; POST { action: on | off | test, sub }.
     * Rien n'est activé sans le geste de la personne (autorisation du téléphone, puis interrupteur).
     */
    public function push(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->out(['ok' => false, 'message' => 'Session expirée.'], 401);
        }
        $key = 'c:' . $contactId;
        if ($request->get_method() === 'GET') {
            return $this->out(['ok' => true, 'key' => WebPush::publicKey(), 'devices' => PushNotifier::devices($key)], 200);
        }
        if (!(new RateLimiter(20))->allow('push_' . $key)) {
            return $this->out(['ok' => false, 'message' => 'Trop de requêtes. Réessayez dans une minute.'], 429);
        }
        $sub = $request->get_param('sub');
        $sub = is_array($sub) ? $sub : [];
        $action = (string) $request->get_param('action');
        if ($action === 'off') {
            PushNotifier::unsubscribe((string) ($sub['endpoint'] ?? ''));
            return $this->out(['ok' => true, 'on' => false], 200);
        }
        if (!PushNotifier::subscribe($key, $sub)) {
            return $this->out(['ok' => false, 'message' => 'Ce téléphone n’a pas pu être enregistré.'], 400);
        }
        $sent = 1;
        if ($action === 'test') {
            $sent = (new PushNotifier($this->config))->notify($key, ['title' => 'French Class Prestige', 'body' => 'Les notifications sont activées : vous serez prévenu à chaque étape de votre trajet.', 'url' => home_url('/mon-espace/'), 'tag' => 'fcp-test'], 600, (string) $sub['endpoint']);
        }
        return $this->out(['ok' => $sent > 0, 'on' => true, 'message' => $sent > 0 ? '' : 'La notification d’essai n’a pas pu partir. Réessayez.'], 200);
    }

    /** Contact connecté à Mon espace (session signée), pour les autres contrôleurs (offres des agences). */
    public function currentContact(): ?string
    {
        return $this->sessionContact();
    }

    private function sessionContact(): ?string
    {
        $raw = isset($_COOKIE[self::COOKIE]) ? (string) wp_unslash($_COOKIE[self::COOKIE]) : '';
        $parts = explode('.', $raw);
        if (count($parts) !== 3) {
            return null;
        }
        [$id, $exp, $sig] = $parts;
        if (!preg_match('/^[0-9a-f-]{36}$/', $id) || !ctype_digit($exp) || (int) $exp < time()) {
            return null;
        }
        return hash_equals($this->sign($id . '.' . $exp), $sig) ? $id : null;
    }

    /**
     * Mes coordonnées : changer de téléphone ou d'adresse e-mail (l'e-mail sert à se connecter).
     *   { action: phone, phone }            enregistré tout de suite ; l'adresse actuelle est prévenue
     *   { action: email-start, email }      code à 6 chiffres envoyé à la NOUVELLE adresse (preuve qu'elle est à lui)
     *   { action: email-confirm, code }     l'adresse est remplacée ; l'ancienne reçoit un avis de sécurité
     */
    public function contactInfo(WP_REST_Request $request): WP_REST_Response
    {
        $contactId = $this->sessionContact();
        if ($contactId === null) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Reconnectez-vous pour modifier vos coordonnées.'], 401));
        }
        if (!(new RateLimiter(8))->allow('portal_ci_' . $contactId)) {
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans une minute.'], 429));
        }
        $en = false;
        try {
            $repo = $this->repo();
            $c = $repo->findContact($contactId);
            if ($c === null) {
                return $this->noStore(new WP_REST_Response(['ok' => false], 401));
            }
            $en = (string) ($c['preferred_language'] ?? '') === 'en';
            $db = new \FCP\Horizon\Data\SupabaseClient($this->config);
            $action = (string) $request->get_param('action');
            $key = 'fcp_ci_' . md5($contactId);

            if ($action === 'phone') {
                $raw = trim((string) $request->get_param('phone'));
                $phone = (str_starts_with($raw, '+') ? '+' : '') . (preg_replace('/\D/', '', $raw) ?? '');
                $digits = strlen(preg_replace('/\D/', '', $phone) ?? '');
                if ($digits < 9 || $digits > 15) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'Enter a valid phone number, with the country code if outside France.' : 'Indiquez un numéro valide, avec l’indicatif s’il n’est pas français.'], 422));
                }
                $db->update('contacts', ['id' => 'eq.' . $contactId], ['phone' => $phone]);
                $this->contactLog($contactId, 'Téléphone modifié par le client');
                $this->securityNotice((string) $c['email'], (string) ($c['first_name'] ?? ''), $en,
                    $en ? 'Your phone number has been updated' : 'Votre numéro de téléphone a été modifié',
                    $en ? 'The phone number on your French Class Prestige account was changed to ' . self::maskPhone($phone) . '.' : 'Le numéro de téléphone de votre compte French Class Prestige a été remplacé par ' . self::maskPhone($phone) . '.');
                return $this->noStore(new WP_REST_Response(['ok' => true, 'phone' => $phone], 200));
            }

            if ($action === 'email-start') {
                $email = strtolower(sanitize_email((string) $request->get_param('email')));
                if ($email === '' || !is_email($email)) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'Enter a valid e-mail address.' : 'Indiquez une adresse e-mail valide.'], 422));
                }
                if (strcasecmp($email, (string) $c['email']) === 0) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'This is already your address.' : 'C’est déjà votre adresse actuelle.'], 422));
                }
                $other = $repo->findContactByEmail($email);
                if ($other !== null && $other['id'] !== $contactId) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'This address is already used by another account. Write to us on WhatsApp and we will merge them.' : 'Cette adresse est déjà utilisée par un autre compte. Écrivez-nous sur WhatsApp : nous les réunirons.'], 409));
                }
                $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                set_transient($key, ['email' => $email, 'h' => hash('sha256', $code), 'n' => 0], self::TOKEN_TTL);
                $this->sendChangeCode($email, (string) ($c['first_name'] ?? ''), $code, $en);
                return $this->noStore(new WP_REST_Response(['ok' => true, 'sent' => $email], 200));
            }

            if ($action === 'email-confirm') {
                $p = get_transient($key);
                $code = preg_replace('/\D/', '', (string) $request->get_param('code')) ?? '';
                if (!is_array($p)) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'The code has expired. Ask for a new one.' : 'Le code a expiré. Demandez-en un nouveau.'], 410));
                }
                if (strlen($code) !== 6 || !hash_equals((string) $p['h'], hash('sha256', $code))) {
                    $p['n'] = (int) $p['n'] + 1;
                    if ($p['n'] >= 5) {
                        delete_transient($key);
                        return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'Too many attempts. Ask for a new code.' : 'Trop d’essais. Demandez un nouveau code.'], 429));
                    }
                    set_transient($key, $p, self::TOKEN_TTL);
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'Incorrect code.' : 'Code incorrect.'], 422));
                }
                delete_transient($key);
                $other = $repo->findContactByEmail((string) $p['email']);
                if ($other !== null && $other['id'] !== $contactId) {
                    return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'This address is already used by another account.' : 'Cette adresse est déjà utilisée par un autre compte.'], 409));
                }
                $old = (string) $c['email'];
                $db->update('contacts', ['id' => 'eq.' . $contactId], ['email' => (string) $p['email']]);
                $this->contactLog($contactId, 'Adresse e-mail modifiée par le client (ancienne : ' . $old . ')');
                // L'ancienne adresse est prévenue : si ce n'est pas lui, il nous écrit.
                $this->securityNotice($old, (string) ($c['first_name'] ?? ''), $en,
                    $en ? 'Your sign-in address has been changed' : 'Votre adresse de connexion a été modifiée',
                    $en ? 'From now on, you sign in to your French Class Prestige space with ' . self::maskEmail((string) $p['email']) . '. This address will no longer receive our messages.' : 'Désormais, vous vous connectez à votre espace French Class Prestige avec ' . self::maskEmail((string) $p['email']) . '. Cette adresse-ci ne recevra plus nos messages.');
                return $this->noStore(new WP_REST_Response(['ok' => true, 'email' => (string) $p['email']], 200));
            }
        } catch (\Throwable $e) {
            Logger::error('Coordonnées non modifiées', ['error' => $e->getMessage()]);
            return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => $en ? 'The change could not be saved. Please try again.' : 'La modification n’a pas pu être enregistrée. Réessayez.'], 503));
        }
        return $this->noStore(new WP_REST_Response(['ok' => false, 'message' => 'Action inconnue.'], 422));
    }

    private function contactLog(string $contactId, string $txt): void
    {
        try {
            $prof = \FCP\Horizon\Domain\ClientProfile::log(\FCP\Horizon\Console\ClientDesk::read('c', $contactId), $txt, 'Client', wp_date('Y-m-d'));
            update_option(\FCP\Horizon\Domain\ClientProfile::key('c', $contactId), $prof, false);
        } catch (\Throwable $e) {
            Logger::error('Historique client non mis à jour', ['error' => $e->getMessage()]);
        }
    }

    public static function maskEmail(string $e): string
    {
        [$u, $d] = array_pad(explode('@', $e, 2), 2, '');
        return mb_substr($u, 0, 2) . str_repeat('•', max(2, min(6, mb_strlen($u) - 2))) . '@' . $d;
    }

    public static function maskPhone(string $p): string
    {
        return strlen($p) > 4 ? str_repeat('•', max(0, strlen($p) - 4)) . substr($p, -4) : $p;
    }

    private function sendChangeCode(string $to, string $first, string $code, bool $en): void
    {
        $brevo = new BrevoClient($this->config);
        if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
            throw new \RuntimeException('mail_not_configured');
        }
        $first = \FCP\Horizon\Support\PersonName::first($first);
        $hello = $first !== '' ? ($en ? 'Hello ' : 'Bonjour ') . esc_html($first) . ',' : ($en ? 'Hello,' : 'Bonjour,');
        $html = \FCP\Horizon\Support\EmailLayout::wrap(
            '<p style="font-size:20px;margin:0 0 18px">' . $hello . '</p>'
            . '<p style="font-size:16px;line-height:1.6;margin:0">' . ($en ? 'To confirm this new address for your French Class Prestige space, enter this code (valid 20 minutes):' : 'Pour confirmer cette nouvelle adresse pour votre espace French Class Prestige, saisissez ce code (valable 20 minutes) :') . '</p>'
            . '<p style="font-family:Helvetica,Arial,sans-serif;font-size:34px;letter-spacing:10px;color:#0B1F3A;margin:20px 0"><b>' . esc_html($code) . '</b></p>'
            . '<p style="font-size:13px;color:#555;line-height:1.6;margin:0">' . ($en ? 'You did not ask for this? Simply ignore this message: nothing will change.' : 'Vous n’avez rien demandé ? Ignorez ce message : rien ne sera modifié.') . '</p>',
            $en ? 'My space' : 'Mon espace', $en ? 'en' : 'fr'
        );
        $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $to,
            ($en ? 'Your code ' : 'Votre code ') . $code . ' · French Class Prestige', $html,
            ($en ? 'Code to confirm your new address: ' : 'Code pour confirmer votre nouvelle adresse : ') . $code);
    }

    private function securityNotice(string $to, string $first, bool $en, string $subject, string $txt): void
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '' || $to === '') {
                return;
            }
            $first = \FCP\Horizon\Support\PersonName::first($first);
            $hello = $first !== '' ? ($en ? 'Hello ' : 'Bonjour ') . esc_html($first) . ',' : ($en ? 'Hello,' : 'Bonjour,');
            $wa = 'https://wa.me/33656898611';
            $html = \FCP\Horizon\Support\EmailLayout::wrap(
                '<p style="font-size:20px;margin:0 0 18px">' . $hello . '</p><p style="font-size:16px;line-height:1.6;margin:0 0 14px">' . esc_html($txt) . '</p>'
                . '<p style="font-size:14px;color:#555;line-height:1.6;margin:0">' . ($en ? 'If you did not make this change, write to us right away on <a href="' . $wa . '" style="color:#7A5C2B">WhatsApp</a>.' : 'Si ce n’est pas vous, écrivez-nous tout de suite sur <a href="' . $wa . '" style="color:#7A5C2B">WhatsApp</a>.') . '</p>',
                $en ? 'My space' : 'Mon espace', $en ? 'en' : 'fr'
            );
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $to, $subject . ' · French Class Prestige', $html,
                $txt . "\n\n" . ($en ? 'If you did not make this change, write to us on WhatsApp: ' : 'Si ce n’est pas vous, écrivez-nous sur WhatsApp : ') . $wa);
        } catch (\Throwable $e) {
            Logger::error('Avis de sécurité non envoyé', ['error' => $e->getMessage()]);
        }
    }

    /* ---------- E-mail ---------- */

    private function sendLoginEmail(string $to, string $firstName, string $token, string $code = ''): void
    {
        $brevo = new BrevoClient($this->config);
        if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
            throw new \RuntimeException('mail_not_configured');
        }
        $url = home_url('/mon-espace/?t=' . $token);
        $firstName = \FCP\Horizon\Support\PersonName::first($firstName);
        $hello = $firstName !== '' ? 'Bonjour ' . esc_html($firstName) . ',' : 'Bonjour,';
        $html = \FCP\Horizon\Support\EmailLayout::wrap(
            '<p style="font-size:20px;margin:0 0 18px">' . $hello . '</p>'
            . '<p style="font-size:16px;line-height:1.6;margin:0">Voici votre lien pour ouvrir votre espace. Il est valable 20 minutes et ne sert qu’une fois.</p>'
            . ($code !== '' ? '<p style="font-size:13px;color:#7A5C2B;letter-spacing:2px;text-transform:uppercase;margin:24px 0 6px">Votre code de connexion</p><p style="font-family:Helvetica,Arial,sans-serif;font-size:34px;letter-spacing:10px;color:#0B1F3A;margin:0 0 6px"><b>' . esc_html($code) . '</b></p><p style="font-size:14px;color:#555;line-height:1.6;margin:0">Saisissez-le sur la page Mon espace, dans le navigateur où vous l’avez demandé (Safari sur iPhone, pour installer l’application). Ou utilisez simplement le bouton :</p>' : '')
            . \FCP\Horizon\Support\EmailLayout::button($url, 'Ouvrir mon espace')
            . '<p style="font-size:13px;color:#555;line-height:1.6;margin:0">Vous n’avez rien demandé ? Ignorez simplement ce message : personne ne peut se connecter sans ce lien.</p>',
            'Mon espace'
        );
        $text = ($firstName !== '' ? 'Bonjour ' . $firstName . ",\n\n" : "Bonjour,\n\n")
            . ($code !== '' ? 'Votre code de connexion : ' . $code . "\n(à saisir sur la page Mon espace)\n\nOu ce lien" : 'Voici votre lien') . " pour ouvrir votre espace French Class Prestige (valable 20 minutes, un seul usage) :\n" . $url
            . "\n\nVous n'avez rien demandé ? Ignorez ce message.";
        $brevo->sendEmail(
            $this->config->get('FCP_MAIL_FROM'),
            $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'),
            $to,
            ($code !== '' ? 'Votre code ' . $code . ' · ' : 'Votre lien de connexion · ') . 'French Class Prestige',
            $html,
            $text
        );
    }

    /* ---------- Utilitaires ---------- */

    /**
     * Uniquement membre de comptes partenaires (aucun compte entreprise).
     * @param array<int,array<string,mixed>> $accounts liste de me(), « Personnel » en premier
     */
    public static function partnerOnly(array $accounts): bool
    {
        $kinds = array_map(static fn (array $a): string => (string) ($a['kind'] ?? ''), array_slice($accounts, 1));
        return $kinds !== [] && !array_diff($kinds, ['partner']);
    }

    /** A-t-il déjà réservé pour lui-même (hors compte entreprise ou partenaire) ? En cas de doute : oui. */
    private function hasPersonalTrips(string $contactId): bool
    {
        try {
            $rows = (new SupabaseClient($this->config))->select('enquiries', ['contact_id' => 'eq.' . $contactId, 'organization_id' => 'is.null', 'select' => 'id', 'limit' => '1']);
            return $rows !== [];
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function repo(): PortalRepository
    {
        return new PortalRepository(new SupabaseClient($this->config));
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $code): WP_REST_Response
    {
        return $this->noStore(new WP_REST_Response($data, $code));
    }

    private function noStore(WP_REST_Response $r): WP_REST_Response
    {
        $r->header('Cache-Control', 'no-store, private');
        return $r;
    }

    private function clientIp(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    /**
     * Chauffeur affecté, tel que le client peut le voir : prénom, véhicule, immatriculation
     * (jamais son téléphone personnel).
     *
     * @param mixed $dispatch
     * @return array{name:string,vehicle:string,plate:string}|null
     */
    /** @return array<int,string> chauffeurs qui ont déjà conduit ce client (ou un passager pour lequel il a réservé) */
    private function pastDrivers(string $contactId): array
    {
        $ids = [];
        try {
            $res = $this->repo()->trips($contactId, 'perso');
            foreach (($res['rows'] ?? []) as $t) {
                $d = $t['details'] ?? [];
                $d = isset($d[0]) && is_array($d[0]) ? $d[0] : (is_array($d) ? $d : []);
                $id = (string) ($d['flexible_json']['dispatch']['driver_id'] ?? '');
                if ($id !== '') {
                    $ids[] = $id;
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Chauffeurs passés illisibles', ['error' => $e->getMessage()]);
        }
        return array_values(array_unique($ids));
    }

    private static function chauffeur($dispatch): ?array
    {
        if (!is_array($dispatch) || empty($dispatch['name'])) {
            return null;
        }
        $c = \FCP\Horizon\Domain\Chauffeurs::find((string) ($dispatch['driver_id'] ?? ''));
        return [
            'id'      => (string) ($dispatch['driver_id'] ?? ''),
            'photo'   => $c !== null && $c['photo'] !== '',
            'name'    => (string) strtok((string) $dispatch['name'], ' '),
            'vehicle' => (string) ($dispatch['vehicle'] ?? ''),
            'plate'   => (string) ($dispatch['plate'] ?? ''),
        ];
    }
}
