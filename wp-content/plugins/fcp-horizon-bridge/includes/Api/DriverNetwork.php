<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\ArrivalPhoto;
use FCP\Horizon\Application\DriverDocs;
use FCP\Horizon\Application\DriverQuality;
use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverCharter;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Réseau des chauffeurs : un chauffeur recommande un collègue, le collègue découvre les valeurs de la Maison,
 * crée son compte, dépose son dossier et signe la charte d'engagement dans son application ; la Maison valide. Le chauffeur peut aussi faire découvrir la Maison à son entourage,
 * et supprimer son compte.
 *
 *   GET  /driver/invite?d&k          lien nominatif pour un collègue + collègues déjà invités
 *   GET  /driver/sponsor?p=          page d'invitation : nom du parrain + valeurs de la Maison (public)
 *   POST /driver/apply               candidature : identité, véhicule (public, limité)
 *   GET  /driver/share?d&k           lien « Mon espace » à son nom pour son entourage (clients)
 *   POST /driver/delete              suppression du compte chauffeur
 *   POST /console/drivers/approve    la Maison valide un candidat
 */
final class DriverNetwork
{
    private const NS = 'fcp/v1';
    private const CODE = '/^[a-z2-9]{8}$/';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $open = '__return_true';
            register_rest_route(self::NS, '/driver/invite', ['methods' => 'GET', 'callback' => [$this, 'invite'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/sponsor', ['methods' => 'GET', 'callback' => [$this, 'sponsor'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/apply', ['methods' => 'POST', 'callback' => [$this, 'apply'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/share', ['methods' => 'GET', 'callback' => [$this, 'share'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/driver/delete', ['methods' => 'POST', 'callback' => [$this, 'delete'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/console/drivers/approve', ['methods' => 'POST', 'callback' => [$this, 'approve'],
                'permission_callback' => static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::DRIVERS)]);
        });
    }

    private function driver(WP_REST_Request $r, bool $activeOnly = false): ?array
    {
        $c = Chauffeurs::find((string) $r->get_param('d'));
        if ($c === null || !hash_equals(DriverController::signDriver($c), (string) $r->get_param('k'))) {
            return null;
        }
        if (!$c['active'] && ($activeOnly || $c['stage'] !== 'candidate')) {
            return null;
        }
        return $c;
    }

    private static function inviteCode(string $driverId): string
    {
        $key = 'fcp_drref_' . md5($driverId);
        $code = (string) get_option($key, '');
        if (preg_match(self::CODE, $code)) {
            return $code;
        }
        $abc = 'abcdefghjkmnpqrstuvwxyz23456789';
        for ($i = 0; $i < 5; $i++) {
            $code = '';
            for ($j = 0; $j < 8; $j++) {
                $code .= $abc[random_int(0, strlen($abc) - 1)];
            }
            if (get_option('fcp_drrefinv_' . $code, '') === '') {
                break;
            }
        }
        update_option('fcp_drrefinv_' . $code, $driverId, false);
        update_option($key, $code, false);
        return $code;
    }

    private static function sponsorOf(string $code): ?array
    {
        $code = strtolower(trim($code));
        if (!preg_match(self::CODE, $code)) {
            return null;
        }
        $c = Chauffeurs::find((string) get_option('fcp_drrefinv_' . $code, ''));
        return $c !== null && $c['active'] ? $c : null;
    }

    /** « Karim B. » : le prénom et l'initiale, comme dans l'application. */
    private static function short(string $name): string
    {
        $p = preg_split('/\s+/', trim($name)) ?: [];
        return count($p) > 1 ? $p[0] . ' ' . mb_substr((string) end($p), 0, 1) . '.' : trim($name);
    }

    public function invite(WP_REST_Request $r): WP_REST_Response
    {
        $c = $this->driver($r, true);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Seuls les chauffeurs validés peuvent recommander un collègue.'], 403);
        }
        $code = self::inviteCode($c['id']);
        $mine = array_values(array_filter(Chauffeurs::all(), static fn (array $x): bool => $x['sponsor'] === $c['id']));
        return $this->out(['ok' => true, 'url' => home_url('/chauffeur/?p=' . $code), 'name' => $c['name'],
            'invited' => array_map(static fn (array $x): array => ['name' => self::short($x['name']), 'state' => $x['stage'] === 'candidate' ? 'review' : ($x['active'] ? 'team' : 'paused'), 'since' => $x['applied']], $mine)], 200);
    }

    public function sponsor(WP_REST_Request $r): WP_REST_Response
    {
        if (!(new RateLimiter(30))->allow('drvsponsor_' . $this->ip())) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $s = self::sponsorOf((string) $r->get_param('p'));
        if ($s === null) {
            return $this->out(['ok' => false, 'message' => 'Cette invitation n’est plus valable. Demandez un nouveau lien au chauffeur qui vous a invité.'], 404);
        }
        $t = DriverCharter::inLang(DriverCharter::firstContent(), (string) $r->get_param('lang'));
        return $this->out(['ok' => true, 'sponsor' => $s['name'], 'house' => ['title' => $t['welcome']['title'], 'p' => $t['welcome']['p'], 'values_title' => $t['values_title'], 'values' => $t['values']],
            'statuses' => DriverDossier::STATUS], 200);
    }

    public function apply(WP_REST_Request $r): WP_REST_Response
    {
        $ip = $this->ip();
        if (!(new RateLimiter(3))->allow('drvapply_' . $ip)) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        if ((string) $r->get_param('website') !== '') {
            return $this->out(['ok' => true], 200); // champ piège : les robots le remplissent, pas les personnes
        }
        $s = self::sponsorOf((string) $r->get_param('p'));
        if ($s === null) {
            return $this->out(['ok' => false, 'message' => 'Cette invitation n’est plus valable.'], 404);
        }
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $r->get_param($k)), 0, $n));
        $first = $t('first_name', 40);
        $last = $t('last_name', 40);
        $email = sanitize_email((string) $r->get_param('email'));
        $phone = $t('phone', 24);
        $status = (string) $r->get_param('status');
        $errors = [];
        if (mb_strlen($first) < 2) {
            $errors['first_name'] = 'Indiquez votre prénom.';
        }
        if (mb_strlen($last) < 1) {
            $errors['last_name'] = 'Indiquez votre nom.';
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 9) {
            $errors['phone'] = 'Indiquez votre numéro de téléphone (WhatsApp de préférence).';
        }
        if (!is_email($email)) {
            $errors['email'] = 'Indiquez une adresse e-mail valide.';
        }
        if (!isset(DriverDossier::STATUS[$status])) {
            $errors['status'] = 'Choisissez votre statut.';
        }
        if ($errors !== []) {
            return $this->out(['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)], 422);
        }
        foreach (Chauffeurs::all() as $x) {
            if (($email !== '' && $x['email'] === strtolower($email)) || (Chauffeurs::waDigits($x['phone']) !== '' && Chauffeurs::waDigits($x['phone']) === Chauffeurs::waDigits($phone))) {
                return $this->out(['ok' => false, 'message' => 'Un compte chauffeur existe déjà avec ces coordonnées. Écrivez à la Maison pour retrouver votre lien.'], 409);
            }
        }
        if (count(array_filter(Chauffeurs::all(), static fn (array $x): bool => $x['stage'] === 'candidate')) >= 60) {
            return $this->out(['ok' => false, 'message' => 'Les candidatures sont momentanément closes. Réessayez dans quelques jours.'], 503);
        }
        $new = Chauffeurs::add([
            'name' => $first . ' ' . $last, 'phone' => $phone, 'email' => $email, 'source' => 'partner',
            'vehicle' => $t('vehicle', 60), 'plate' => $t('plate', 16), 'lang' => DriverCharter::lang((string) $r->get_param('lang')),
            'active' => false, 'stage' => 'candidate', 'sponsor' => $s['id'], 'applied' => wp_date('Y-m-d'),
            'dossier' => ['status' => $status, 'company' => $t('company', 80)],
        ]);
        if ($new === null) {
            return $this->out(['ok' => false, 'message' => 'La candidature n’a pas pu être enregistrée. Réessayez.'], 500);
        }
        Logger::info('Candidature chauffeur (recommandée)', ['driver' => $new['id'], 'sponsor' => $s['id']]);
        $this->alertMaison('Nouvelle candidature chauffeur : ' . $new['name'],
            $new['name'] . ' (' . $phone . ', ' . $email . ') a créé son compte chauffeur le ' . wp_date('d/m/Y à H:i') . ".\n"
            . 'Recommandé par ' . $s['name'] . ".\nVéhicule : " . ($new['vehicle'] ?: '—') . ' · ' . ($new['plate'] ?: '—') . ".\n"
            . "Il dépose maintenant son dossier et signe la charte d’engagement depuis son application. Validez-le dans la Console, onglet Chauffeurs : " . home_url('/console/'));
        return $this->out(['ok' => true, 'url' => DriverController::appLink($new) . '&welcome=1'], 200);
    }

    public function share(WP_REST_Request $r): WP_REST_Response
    {
        $c = $this->driver($r, true);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        $code = Recommendation::codeForDriver($c['id']);
        return $this->out(['ok' => true, 'url' => home_url('/mon-espace/?de=' . $code), 'name' => $c['name'], 'guests' => count(Recommendation::guests($code))], 200);
    }

    /**
     * Suppression du compte chauffeur : fiche, photos et documents effacés. Les courses passées restent
     * dans la comptabilité de la Maison (obligation légale), sans ses coordonnées.
     */
    public function delete(WP_REST_Request $r): WP_REST_Response
    {
        $c = $this->driver($r);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        if (mb_strtoupper(trim((string) $r->get_param('confirm'))) !== 'SUPPRIMER' && mb_strtoupper(trim((string) $r->get_param('confirm'))) !== 'DELETE') {
            return $this->out(['ok' => false, 'message' => 'Tapez SUPPRIMER pour confirmer.'], 422);
        }
        try {
            $today = wp_date('Y-m-d');
            $rows = (new ConsoleRepository(new SupabaseClient($this->config)))->between($today, wp_date('Y-m-d', time() + 365 * DAY_IN_SECONDS));
            foreach ($rows as $row) {
                $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
                if (($flex['dispatch']['driver_id'] ?? '') === $c['id'] && !in_array((string) $row['status'], ['rejected', 'expired', 'closed'], true) && ($flex['ride']['status'] ?? '') !== 'done') {
                    return $this->out(['ok' => false, 'message' => 'Des missions vous sont encore confiées. Demandez au dispatch de les réattribuer, puis supprimez votre compte.'], 409);
                }
            }
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Vérification impossible pour l’instant. Réessayez dans un instant.'], 503);
        }
        $files = [];
        foreach (['photo', 'photo_pending'] as $f) {
            if (($c[$f] ?? '') !== '') {
                $files[] = ArrivalPhoto::dir('drivers') . '/' . basename((string) $c[$f]);
            }
        }
        // Classeur : un candidat qui n'a jamais roulé pour la Maison repart sans rien laisser ;
        // un chauffeur qui a effectué des missions voit ses pièces réglementaires conservées le temps légal, puis détruites.
        $vault = new \FCP\Horizon\Application\Vault($this->config);
        $retain = false;
        if ($vault->ready()) {
            try {
                if ($c['stage'] === 'candidate') {
                    foreach ($vault->documents('driver', $c['id']) as $vd) {
                        $vault->destroy((string) $vd['id'], 'chauffeur (suppression de son compte)', true);
                    }
                } else {
                    $vault->endRelation('driver', $c['id'], wp_date('Y-m-d'), 'chauffeur (suppression de son compte)');
                    $retain = true;
                }
            } catch (\Throwable $e) {
                Logger::error('Classeur : fin de relation non inscrite', ['driver' => $c['id'], 'error' => $e->getMessage()]);
                $retain = true; // dans le doute, on garde les pièces
            }
        }
        foreach ($c['dossier']['docs'] ?? [] as $d) {
            foreach (['file', 'pending'] as $f) {
                if (($d[$f] ?? '') !== '' && !$retain) {
                    $files[] = DriverDocs::dir() . '/' . basename((string) $d[$f]);
                }
            }
        }
        Chauffeurs::remove($c['id']);
        foreach ($files as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        foreach (['fcp_drref_' . md5($c['id']), 'fcp_rcode_d_' . md5($c['id'])] as $k) {
            $code = (string) get_option($k, '');
            if ($code !== '') {
                delete_option('fcp_drrefinv_' . $code);
                delete_option('fcp_rcodeinv_' . $code);
            }
            delete_option($k);
        }
        Logger::info('Compte chauffeur supprimé à sa demande', ['driver' => $c['id']]);
        $this->alertMaison('Compte chauffeur supprimé : ' . $c['name'], $c['name'] . ' a supprimé son compte chauffeur depuis son application le ' . wp_date('d/m/Y à H:i') . '. Sa fiche et sa photo ont été effacées.' . ($retain ? ' Ses pièces réglementaires restent au classeur pour la durée légale.' : ' Ses documents ont été effacés.'));
        return $this->out(['ok' => true], 200);
    }

    public function approve(WP_REST_Request $r): WP_REST_Response
    {
        $id = (string) $r->get_param('id');
        $c = Chauffeurs::find($id);
        if ($c === null || $c['stage'] !== 'candidate') {
            return $this->out(['ok' => false, 'message' => 'Candidat introuvable.'], 404);
        }
        $q = new DriverQuality($this->config);
        try {
            $signed = $q->ready() ? $q->signedCurrent($id) : true; // module pas encore installé : la validation reste possible
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Vérification de la charte impossible pour l’instant. Réessayez.'], 503);
        }
        if (!$signed) {
            return $this->out(['ok' => false, 'message' => 'La charte d’engagement en vigueur n’a pas encore été signée par ce candidat.'], 409);
        }
        if (DriverDossier::check($c['dossier'])['state'] === 'blocked' && !$r->get_param('force')) {
            return $this->out(['ok' => false, 'message' => 'Dossier incomplet : des pièces obligatoires manquent ou sont expirées.', 'incomplete' => true], 409);
        }
        $c = Chauffeurs::patch($id, static fn (array $x): array => ['active' => true, 'stage' => ''] + $x);
        Logger::info('Chauffeur validé', ['driver' => $id, 'by' => get_current_user_id()]);
        return $this->out(['ok' => true, 'driver' => $c], 200);
    }

    private function alertMaison(string $subject, string $txt): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte Maison non envoyée', ['error' => $e->getMessage()]);
        }
    }

    private function ip(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
