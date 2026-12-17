<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Api\PortalController;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\AgencyOffers;
use FCP\Horizon\Domain\AgencyRequests;
use FCP\Horizon\Domain\Destinations;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Offres des agences partenaires (bridge 0.66.45).
 *
 * Routes (fcp/v1) :
 *   Console (gérant)
 *     GET  /console/agency-offers                         → offres, interrupteur général, agences, référentiels, demandes
 *     POST /console/agency-offers { action: save|review|toggle|switch, … }
 *   Espace partenaire (agence connectée à Mon espace, rôle Direction ou Réservations)
 *     GET  /portal/agency-offers?account=<org>
 *     POST /portal/agency-offers { account, action: save|submit, id?, offer }
 *   Site et application (public)
 *     GET  /offers?destination=&theme=                     → offres visibles seulement (rien si l'interrupteur est éteint)
 *     POST /offers/request { offer, month, adults, children, babies, ages[], trips[], message, name, email, phone }
 *
 * L'interrupteur général est ÉTEINT à l'installation : la partie client attend l'avis de l'avocat
 * (affichage d'un voyage à prix par une Maison non immatriculée). Agences et Console fonctionnent déjà.
 */
final class AgencyOfferDesk
{
    private const NS = 'fcp/v1';
    private const REQUESTS = 'fcp_agency_offer_requests';
    private const PARTNER_ROLES = ['partner_admin', 'partner_operator'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            $open = '__return_true';
            register_rest_route(self::NS, '/console/agency-offers', ['methods' => 'GET', 'callback' => [$this, 'consoleList'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/console/agency-offers', ['methods' => 'POST', 'callback' => [$this, 'consoleAction'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/portal/agency-offers', ['methods' => 'GET', 'callback' => [$this, 'partnerList'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/portal/agency-offers', ['methods' => 'POST', 'callback' => [$this, 'partnerAction'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/portal/agency-offers/photo', ['methods' => 'POST', 'callback' => [$this, 'partnerPhoto'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/offers', ['methods' => 'GET', 'callback' => [$this, 'publicList'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/offers/request', ['methods' => 'POST', 'callback' => [$this, 'publicRequest'], 'permission_callback' => $open]);
        });
    }

    /* ---------- Console ---------- */

    public function consoleList(): WP_REST_Response
    {
        $on = AgencyOffers::switchOn();
        $today = wp_date('Y-m-d');
        $offers = [];
        foreach (AgencyOffers::all() as $o) {
            $offers[] = $o + [
                'state'   => AgencyOffers::stateLabel($o, $on, $today),
                'visible' => AgencyOffers::isVisible($o, $on, $today),
            ];
        }
        usort($offers, static fn (array $a, array $b): int => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
        $agencies = [];
        try {
            $rows = (new SupabaseClient($this->config))->select('organizations', ['kind' => 'eq.partner', 'select' => 'id,name,partner_trade', 'order' => 'name.asc', 'limit' => '300']);
            foreach ($rows as $r) {
                $agencies[] = ['id' => (string) $r['id'], 'name' => (string) $r['name'], 'trade' => (string) ($r['partner_trade'] ?? '')];
            }
        } catch (\Throwable $e) {
            Logger::error('Agences illisibles', ['error' => $e->getMessage()]);
        }
        return $this->out([
            'ok' => true, 'switch' => $on, 'offers' => $offers, 'agencies' => $agencies, 'requests' => self::requests(),
            'levels' => AgencyOffers::LEVELS, 'themes' => AgencyOffers::THEMES, 'funders' => AgencyOffers::FUNDERS,
            'destinations' => Destinations::FAMILIES, 'statuses' => AgencyOffers::STATUSES, 'trips' => AgencyOffers::TRIPS, 'reqStatuses' => AgencyRequests::STATUSES,
        ]);
    }

    public function consoleAction(WP_REST_Request $r): WP_REST_Response
    {
        $by = $this->staffName();
        $now = gmdate('c');
        $action = (string) $r->get_param('action');
        if ($action === 'switch') {
            AgencyOffers::setSwitch((bool) $r->get_param('on'));
            Logger::info('Offres partenaires : interrupteur général', ['on' => (bool) $r->get_param('on'), 'by' => $by]);
            return $this->consoleList();
        }
        if ($action === 'req') {
            $rq = self::reqGet((string) $r->get_param('rid'));
            if ($rq === null) {
                return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
            }
            $op = (string) $r->get_param('op');
            [$e, $rq] = AgencyRequests::house($rq, $op, (array) $r->get_params(), $by, $now);
            if ($e !== []) {
                return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
            }
            self::reqPut($rq);
            if ($op === 'accept') {
                $this->tellAgencyTeam($rq['org'], 'Proposition acceptée : ' . $rq['title'], "Le voyageur accepte votre proposition pour « " . $rq['title'] . " ».\n\n"
                    . 'Ses coordonnées : ' . $rq['name'] . ' · ' . ($rq['email'] !== '' ? $rq['email'] : '—') . ' · ' . ($rq['phone'] !== '' ? $rq['phone'] : '—')
                    . "\n\nContactez-le pour le contrat et le règlement du voyage, puis confirmez la réservation dans votre espace partenaire : " . home_url('/mon-espace/'));
            } elseif ($op === 'lost') {
                $this->tellAgencyTeam($rq['org'], 'Sans suite : ' . $rq['title'], "Le voyageur ne donne pas suite à votre proposition pour « " . $rq['title'] . " ». Merci pour votre réactivité.");
            }
            return $this->consoleList();
        }
        $all = AgencyOffers::all();
        $id = (string) $r->get_param('id');
        $o = $id !== '' ? ($all[$id] ?? null) : null;
        if ($id !== '' && $o === null) {
            return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 404);
        }
        switch ($action) {
            case 'save':
                $in = is_array($r->get_param('offer')) ? $r->get_param('offer') : [];
                [$e, $fields] = AgencyOffers::clean($in, false);
                if ($e !== []) {
                    return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
                }
                if ($o === null) {
                    $org = (string) ($in['org'] ?? '');
                    $agency = $this->agencyName($org);
                    if ($agency === '') {
                        return $this->out(['ok' => false, 'message' => 'Choisissez l’agence partenaire.'], 422);
                    }
                    $o = AgencyOffers::create(wp_generate_uuid4(), $org, $agency, $fields, $by, $now);
                    // Saisie par la Maison pour l'agence (pilote) : directement en relecture.
                    $o['status'] = 'review';
                } else {
                    $o = AgencyOffers::update($o, $fields, $by, $now, true);
                }
                AgencyOffers::put($o);
                return $this->consoleList();
            case 'review':
                if ($o === null) {
                    return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 404);
                }
                [$e, $o2] = AgencyOffers::review($o, (string) $r->get_param('decision'), (array) $r->get_params(), $by, $now);
                if ($e !== []) {
                    return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
                }
                AgencyOffers::put($o2);
                $this->tellAgency($o2);
                return $this->consoleList();
            case 'toggle':
                if ($o === null) {
                    return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 404);
                }
                $o2 = AgencyOffers::toggle($o, (bool) $r->get_param('on'), $by, $now);
                AgencyOffers::put($o2);
                return $this->consoleList();
        }
        return $this->out(['ok' => false, 'message' => 'Action inconnue.'], 400);
    }

    /* ---------- Espace partenaire ---------- */

    public function partnerList(WP_REST_Request $r): WP_REST_Response
    {
        $m = $this->partnerMember((string) $r->get_param('account'));
        if ($m === null) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        $on = AgencyOffers::switchOn();
        $today = wp_date('Y-m-d');
        $mine = [];
        foreach (AgencyOffers::all() as $o) {
            if ($o['org'] !== $m['org']) {
                continue;
            }
            // L'agence voit sa commission (convenue avec elle) mais ni les notes internes ni le journal complet.
            unset($o['note'], $o['log']);
            // Tant que l'affichage général est éteint, l'agence voit simplement « Publiée » (réglage interne à la Maison).
            $state = AgencyOffers::stateLabel($o, $on, $today);
            $mine[] = $o + ['state' => $state === 'Masquée (général)' ? 'Publiée' : $state];
        }
        $now = gmdate('c');
        $reqs = [];
        foreach (self::requests() as $rq) {
            if ($rq['org'] === $m['org']) {
                $reqs[] = AgencyRequests::agencyView($rq, $now);
            }
        }
        return $this->out(['ok' => true, 'offers' => $mine, 'requests' => $reqs, 'levels' => AgencyOffers::LEVELS, 'themes' => AgencyOffers::THEMES,
            'funders' => ['agence' => 'Votre agence', 'a_convenir' => 'À convenir avec la Maison'], 'destinations' => Destinations::FAMILIES,
            'minPhotos' => AgencyOffers::MIN_PHOTOS, 'maxPhotos' => AgencyOffers::MAX_PHOTOS, 'maxThemes' => AgencyOffers::MAX_THEMES,
            'photoRules' => AgencyOffers::PHOTO_RULES, 'videoRules' => AgencyOffers::VIDEO_RULES, 'photoMaxMb' => AgencyOffers::PHOTO_MAX_MB]);
    }

    public function partnerAction(WP_REST_Request $r): WP_REST_Response
    {
        $m = $this->partnerMember((string) $r->get_param('account'));
        if ($m === null) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        if (!(new RateLimiter(30))->allow('agency_offer_' . $m['contact'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’enregistrements. Réessayez dans une minute.'], 429);
        }
        $now = gmdate('c');
        $by = $m['agency'] . ' (agence)';
        if ((string) $r->get_param('action') === 'req') {
            $rq = self::reqGet((string) $r->get_param('rid'));
            if ($rq === null || $rq['org'] !== $m['org']) {
                return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
            }
            $op = (string) $r->get_param('op');
            [$e, $rq] = AgencyRequests::agency($rq, $op, (array) $r->get_params(), $by, $now);
            if ($e !== []) {
                return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
            }
            self::reqPut($rq);
            $what = ['propose' => 'propose : ' . AgencyRequests::fmt((float) ($rq['proposal']['price'] ?? 0)) . ', valable jusqu’au ' . (string) ($rq['proposal']['until'] ?? '') . ".\n\n" . (string) ($rq['proposal']['message'] ?? '') . "\n\nPrésentez-la au voyageur (" . $rq['name'] . ' · ' . $rq['email'] . ' · ' . $rq['phone'] . "), puis notez sa réponse dans la Console.",
                'decline' => 'ne peut pas donner suite : ' . $rq['reason'] . "\nPrévenez le voyageur (" . $rq['name'] . ' · ' . $rq['email'] . ' · ' . $rq['phone'] . ').',
                'booked' => 'confirme la réservation : ' . AgencyRequests::fmt((float) ($rq['booked']['amount'] ?? 0)) . '. Commission due : ' . AgencyRequests::fmt((float) $rq['commission']['amount']) . '.'][$op] ?? '';
            $this->tellHouse($m['agency'] . ' · ' . $rq['title'], $m['agency'] . ' ' . $what . "\nConsole : " . home_url('/console/'));
            return $this->partnerList($r);
        }
        $all = AgencyOffers::all();
        $id = (string) $r->get_param('id');
        $o = $id !== '' ? ($all[$id] ?? null) : null;
        if ($o !== null && $o['org'] !== $m['org']) {
            $o = null;
        }
        if ($id !== '' && $o === null) {
            return $this->out(['ok' => false, 'message' => 'Offre introuvable.'], 404);
        }
        $in = is_array($r->get_param('offer')) ? $r->get_param('offer') : [];
        // Une agence ne choisit pas « La Maison » comme financeur : c'est à convenir, la Maison décide à la relecture.
        if (is_array($in['advantages'] ?? null)) {
            foreach ($in['advantages'] as $k => $a) {
                if (is_array($a) && ($a['funder'] ?? '') === 'maison') {
                    $in['advantages'][$k]['funder'] = 'a_convenir';
                }
            }
        }
        // La page destination de la Maison est choisie par le gérant : l'agence ne la modifie pas.
        $in['destination'] = $o !== null ? (string) ($o['destination'] ?? '') : '';
        [$e, $fields] = AgencyOffers::clean($in, false);
        if ($e !== []) {
            return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
        }
        if ($o !== null && $o['status'] === 'review') {
            return $this->out(['ok' => false, 'message' => 'La Maison relit cette offre : attendez sa réponse pour la modifier.'], 409);
        }
        $o = $o === null
            ? AgencyOffers::create(wp_generate_uuid4(), $m['org'], $m['agency'], $fields, $by, $now)
            : AgencyOffers::update($o, $fields, $by, $now, false);
        if ((string) $r->get_param('action') === 'submit') {
            [$e, $o] = AgencyOffers::submit($o, $by, $now);
            if ($e !== []) {
                AgencyOffers::put($o);
                return $this->out(['ok' => false, 'errors' => $e, 'message' => 'Il manque des éléments avant de soumettre l’offre.', 'id' => $o['id']], 422);
            }
            AgencyOffers::put($o);
            $this->tellHouse('Nouvelle offre à relire : ' . $o['title'], $m['agency'] . " vous soumet une offre : " . $o['title'] . ".\nRelisez-la dans la Console, onglet Partenaires, Offres des agences : " . home_url('/console/'));
        } else {
            AgencyOffers::put($o);
        }
        return $this->partnerList($r);
    }

    /**
     * Photo d'une offre envoyée par l'agence (JPG, PNG ou WebP, 10 Mo, 1 200 px au moins). Réduite à 2 400 px et
     * réenregistrée (métadonnées de l'appareil, dont la position, retirées par le réencodage). Rangée dans la
     * médiathèque. En-tête X-FCP-Upload obligatoire : un formulaire d'un autre site ne peut pas l'envoyer.
     */
    public function partnerPhoto(WP_REST_Request $r): WP_REST_Response
    {
        if ($r->get_header('x_fcp_upload') !== '1') {
            return $this->out(['ok' => false, 'message' => 'Envoi refusé.'], 400);
        }
        $m = $this->partnerMember((string) $r->get_param('account'));
        if ($m === null) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        if (!(new RateLimiter(40))->allow('agency_photo_' . $m['contact'])) {
            return $this->out(['ok' => false, 'message' => 'Trop de photos d’un coup. Réessayez dans une minute.'], 429);
        }
        $f = $r->get_file_params()['photo'] ?? null;
        if (!is_array($f) || (int) ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $big = is_array($f) && in_array((int) ($f['error'] ?? 0), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            return $this->out(['ok' => false, 'message' => $big ? 'Photo trop lourde : ' . AgencyOffers::PHOTO_MAX_MB . ' Mo au plus.' : 'La photo n’a pas pu être reçue.'], 422);
        }
        if ((int) $f['size'] > AgencyOffers::PHOTO_MAX_MB * 1048576) {
            return $this->out(['ok' => false, 'message' => 'Photo trop lourde : ' . AgencyOffers::PHOTO_MAX_MB . ' Mo au plus.'], 422);
        }
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $f['tmp_name']);
        if (!isset(AgencyOffers::PHOTO_MIMES[$mime])) {
            return $this->out(['ok' => false, 'message' => in_array($mime, ['image/heic', 'image/heif'], true)
                ? 'Format HEIC (iPhone) non accepté : envoyez la photo en JPG.' : 'Format non accepté : JPG, PNG ou WebP.'], 422);
        }
        $size = @getimagesize((string) $f['tmp_name']);
        if (!is_array($size) || max((int) $size[0], (int) $size[1]) < AgencyOffers::PHOTO_MIN_PX) {
            return $this->out(['ok' => false, 'message' => 'Photo trop petite : ' . AgencyOffers::PHOTO_MIN_PX . ' px au moins sur le grand côté (1 600 px conseillés).'], 422);
        }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $ext = AgencyOffers::PHOTO_MIMES[$mime];
        $f['name'] = 'offre-' . sanitize_title($m['agency']) . '-' . wp_generate_password(8, false) . '.' . $ext;
        $up = wp_handle_upload($f, ['test_form' => false, 'mimes' => [$ext === 'jpg' ? 'jpg|jpeg' : $ext => $mime]]);
        if (!is_array($up) || isset($up['error'])) {
            Logger::error('Photo d’offre refusée', ['error' => is_array($up) ? (string) ($up['error'] ?? '') : '']);
            return $this->out(['ok' => false, 'message' => 'La photo n’a pas pu être enregistrée.'], 500);
        }
        $ed = wp_get_image_editor($up['file']);
        if (!is_wp_error($ed)) {
            $dim = $ed->get_size();
            if (max((int) $dim['width'], (int) $dim['height']) > 2400) {
                $ed->resize(2400, 2400, false);
            }
            $ed->set_quality(85);
            $ed->save($up['file']);
        }
        $att = wp_insert_attachment(['post_mime_type' => $mime, 'post_title' => 'Offre · ' . $m['agency'], 'post_status' => 'inherit'], $up['file']);
        if (is_int($att) && $att > 0) {
            update_post_meta($att, '_fcp_agency_offer_org', $m['org']);
        }
        return $this->out(['ok' => true, 'url' => set_url_scheme((string) $up['url'], 'https')], 200);
    }

    /* ---------- Public : site et application ---------- */

    public function publicList(WP_REST_Request $r): WP_REST_Response
    {
        $dest = (string) $r->get_param('destination');
        $theme = (string) $r->get_param('theme');
        $list = AgencyOffers::visible(AgencyOffers::all(), AgencyOffers::switchOn(), wp_date('Y-m-d'),
            isset(Destinations::FAMILIES[$dest]) ? $dest : '', isset(AgencyOffers::THEMES[$theme]) ? $theme : '');
        $res = new WP_REST_Response(['ok' => true, 'offers' => $list, 'levels' => AgencyOffers::LEVELS, 'themes' => AgencyOffers::THEMES, 'trips' => AgencyOffers::TRIPS], 200);
        $res->header('Cache-Control', 'public, max-age=120');
        return $res;
    }

    public function publicRequest(WP_REST_Request $r): WP_REST_Response
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!(new RateLimiter(6))->allow('agency_offer_req_' . md5($ip))) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $all = AgencyOffers::all();
        $o = $all[(string) $r->get_param('offer')] ?? null;
        if ($o === null || !AgencyOffers::isVisible($o, AgencyOffers::switchOn(), wp_date('Y-m-d'))) {
            return $this->out(['ok' => false, 'message' => 'Ce voyage n’est plus proposé.'], 404);
        }
        [$e, $req] = AgencyOffers::checkRequest((array) $r->get_params(), wp_date('Y-m'));
        $name = trim(mb_substr(sanitize_text_field((string) $r->get_param('name')), 0, 80));
        $email = sanitize_email((string) $r->get_param('email'));
        $phone = trim(mb_substr(preg_replace('/[^0-9+ ]/', '', (string) $r->get_param('phone')) ?? '', 0, 24));
        if ($name === '') {
            $e['name'] = 'Indiquez votre nom.';
        }
        if (!is_email($email) && $phone === '') {
            $e['email'] = 'Laissez un e-mail ou un téléphone pour que la Maison vous réponde.';
        }
        if ($e !== []) {
            return $this->out(['ok' => false, 'errors' => $e, 'message' => reset($e)], 422);
        }
        $o['requests'] = (int) ($o['requests'] ?? 0) + 1;
        AgencyOffers::put($o);
        // Transmise aussitôt à l'agence, sans les coordonnées du voyageur (réponse attendue sous 24 h).
        $rq = AgencyRequests::create(wp_generate_uuid4(), $o, $req, $name, is_email($email) ? $email : '', $phone, gmdate('c'));
        self::reqPut($rq);
        $lines = AgencyOffers::requestLines($o, $req, false);
        $this->tellHouse('Demande de voyage : ' . $o['title'], "Nouvelle demande via la Sélection de la Maison, transmise à " . $o['agency'] . " (sans les coordonnées du voyageur).\n\n" . implode("\n", $lines)
            . "\n\nVoyageur : " . $name . ' · ' . ($email !== '' ? $email : '—') . ' · ' . ($phone !== '' ? $phone : '—')
            . "\nSuivi : Console › Partenaires › Offres des agences : " . home_url('/console/'));
        $this->tellAgencyTeam($o['org'], 'Nouvelle demande de voyage : ' . $o['title'], "Un voyageur de la Maison s'intéresse à votre offre « " . $o['title'] . " ».\n\n"
            . implode("\n", AgencyRequests::lines($req))
            . "\n\nEnvoyez votre proposition sous 24 h depuis votre espace partenaire, rubrique Mes offres : " . home_url('/mon-espace/')
            . "\nLes coordonnées du voyageur vous sont transmises dès qu'il accepte votre proposition.");
        return $this->out(['ok' => true, 'message' => 'Merci, votre demande est entre nos mains. La Maison revient vers vous personnellement.'], 200);
    }

    /* ---------- Utilitaires ---------- */

    /** Demandes, de la plus récente à la plus ancienne (celles d'avant le suivi, sans étape, sont ignorées). @return array<int,array<string,mixed>> */
    private static function requests(): array
    {
        $l = get_option(self::REQUESTS);
        $l = is_array($l) ? array_values(array_filter($l, static fn ($r): bool => is_array($r) && isset($r['status'], $r['id']))) : [];
        usort($l, static fn (array $a, array $b): int => strcmp((string) $b['at'], (string) $a['at']));
        return $l;
    }

    /** @param array<string,mixed> $r */
    private static function reqPut(array $r): void
    {
        $l = get_option(self::REQUESTS);
        $l = is_array($l) ? $l : [];
        $by = [];
        foreach ($l as $x) {
            if (is_array($x) && isset($x['id'], $x['status'])) {
                $by[(string) $x['id']] = $x;
            }
        }
        $by[(string) $r['id']] = $r;
        update_option(self::REQUESTS, array_slice(array_values($by), -500), false);
    }

    /** @return array<string,mixed>|null */
    private static function reqGet(string $id): ?array
    {
        foreach (self::requests() as $r) {
            if ($r['id'] === $id) {
                return $r;
            }
        }
        return null;
    }

    /** E-mail aux membres Direction et Réservations d'une agence. */
    private function tellAgencyTeam(string $org, string $subject, string $txt): void
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '' || !preg_match('/^[0-9a-f-]{36}$/', $org)) {
                return;
            }
            $db = new SupabaseClient($this->config);
            $members = $db->select('account_members', ['organization_id' => 'eq.' . $org, 'status' => 'eq.active', 'role' => 'in.(partner_admin,partner_operator)', 'select' => 'contact:contacts(email)', 'limit' => '10']);
            foreach ($members as $mm) {
                $to = (string) ($mm['contact']['email'] ?? '');
                if (is_email($to)) {
                    $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Agence non prévenue', ['error' => $e->getMessage()]);
        }
    }

    /** Membre actif d'une agence partenaire (Direction ou Réservations). @return array{contact:string,org:string,agency:string}|null */
    private function partnerMember(string $account): ?array
    {
        $contact = (new PortalController($this->config))->currentContact();
        if ($contact === null || $account === '') {
            return null;
        }
        try {
            $m = (new PortalRepository(new SupabaseClient($this->config)))->member($contact, $account);
        } catch (\Throwable $e) {
            return null;
        }
        if ($m === null) {
            return null;
        }
        $org = is_array($m['organization'] ?? null) ? $m['organization'] : [];
        if (($org['kind'] ?? '') !== 'partner' || !in_array((string) $m['role'], self::PARTNER_ROLES, true)) {
            return null;
        }
        return ['contact' => $contact, 'org' => (string) $org['id'], 'agency' => (string) $org['name']];
    }

    private function agencyName(string $org): string
    {
        if (!preg_match('/^[0-9a-f-]{36}$/', $org)) {
            return '';
        }
        try {
            $rows = (new SupabaseClient($this->config))->select('organizations', ['id' => 'eq.' . $org, 'kind' => 'eq.partner', 'select' => 'name', 'limit' => '1']);
        } catch (\Throwable $e) {
            return '';
        }
        return (string) ($rows[0]['name'] ?? '');
    }

    private function staffName(): string
    {
        $u = wp_get_current_user();
        return (string) ($u->display_name ?: $u->user_login ?: 'Console');
    }

    /** L'agence est prévenue d'une décision (e-mail à ses membres Direction). @param array<string,mixed> $o */
    private function tellAgency(array $o): void
    {
        $what = ['published' => 'est publiée dans la Sélection de la Maison', 'changes' => 'demande une modification',
            'refused' => 'n’a pas été retenue', 'withdrawn' => 'a été retirée de la Sélection'][$o['status']] ?? '';
        if ($what === '') {
            return;
        }
        try {
            $db = new SupabaseClient($this->config);
            $members = $db->select('account_members', ['organization_id' => 'eq.' . $o['org'], 'status' => 'eq.active', 'role' => 'eq.partner_admin', 'select' => 'contact:contacts(email)', 'limit' => '10']);
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $txt = 'Votre offre « ' . $o['title'] . ' » ' . $what . '.'
                . ((string) ($o['message'] ?? '') !== '' ? "\n\nMessage de la Maison : " . $o['message'] : '')
                . "\n\nRetrouvez-la dans votre espace partenaire : " . home_url('/mon-espace/');
            foreach ($members as $mm) {
                $to = (string) ($mm['contact']['email'] ?? '');
                if (is_email($to)) {
                    $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', $to, 'Votre offre ' . $o['title'], '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Agence non prévenue', ['error' => $e->getMessage()]);
        }
    }

    private function tellHouse(string $subject, string $txt): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Maison non prévenue', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed> $d */
    private function out(array $d, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
