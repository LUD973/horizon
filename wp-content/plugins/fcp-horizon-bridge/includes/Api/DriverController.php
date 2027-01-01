<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\ArrivalPhoto;
use FCP\Horizon\Application\AutoDispatch;
use FCP\Horizon\Application\PushNotifier;
use FCP\Horizon\Application\RideChat;
use FCP\Horizon\Support\WebPush;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\AuditLogRepository;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\ClientPreferences;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Console\SelfBilling;
use FCP\Horizon\Data\RideRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Lien chauffeur : une page par course, ouverte par un lien signé (aucun compte).
 *   GET  /driver?r=REF&s=SIG          → détails de la course et statut
 *   POST /driver/status {r,s,status}  → en route / sur place / à bord / terminée
 */
final class DriverController
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public static function secret(): string
    {
        return wp_salt('auth') . '|fcp-driver';
    }

    public static function link(string $reference): string
    {
        return home_url('/chauffeur/?r=' . rawurlencode($reference) . '&s=' . RideStatus::sign($reference, self::secret()));
    }

    /** Lien personnel de l'application chauffeur (toutes ses courses). */
    public static function appLink(array $driver): string
    {
        return home_url('/chauffeur/?d=' . rawurlencode($driver['id']) . '&k=' . self::signDriver($driver));
    }

    /** @param array{id:string,key:string} $driver */
    public static function signDriver(array $driver): string
    {
        return substr(hash_hmac('sha256', 'driver-app|' . $driver['id'] . '|' . $driver['key'], self::secret()), 0, 32);
    }

    /** @return array<string,mixed>|null chauffeur actif dont le lien est valide */
    private function driverFromRequest(WP_REST_Request $request): ?array
    {
        $c = Chauffeurs::find((string) $request->get_param('d'));
        // Un candidat (inactif) garde l'accès à son application pour déposer son dossier ; il ne reçoit aucune course.
        if ($c === null || (!$c['active'] && $c['stage'] !== 'candidate') || !hash_equals(self::signDriver($c), (string) $request->get_param('k'))) {
            return null;
        }
        return $c;
    }

    public function registerRoutes(): void
    {
        $open = '__return_true';
        register_rest_route(self::NS, '/driver/chat', ['methods' => 'GET', 'callback' => [$this, 'chat'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/chat', ['methods' => 'POST', 'callback' => [$this, 'chatPost'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/photo', ['methods' => 'POST', 'callback' => [$this, 'photoUpload'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/photo', ['methods' => 'GET', 'callback' => [$this, 'photoShow'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/document', ['methods' => 'POST', 'callback' => [$this, 'docUpload'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/document', ['methods' => 'GET', 'callback' => [$this, 'docShow'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/arrival', ['methods' => 'POST', 'callback' => [$this, 'arrival'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/arrival/photo', ['methods' => 'GET', 'callback' => [$this, 'arrivalPhoto'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/close', ['methods' => 'POST', 'callback' => [$this, 'close'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/app', ['methods' => 'GET', 'callback' => [$this, 'app'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/lang', ['methods' => 'POST', 'callback' => [$this, 'lang'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/live', ['methods' => 'POST', 'callback' => [$this, 'live'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/confirm', ['methods' => 'POST', 'callback' => [$this, 'confirm'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/sign', ['methods' => 'GET', 'callback' => [$this, 'sign'], 'permission_callback' => '__return_true']);
        register_rest_route(self::NS, '/driver/lost', ['methods' => 'POST', 'callback' => [$this, 'lost'], 'permission_callback' => '__return_true']);
        register_rest_route(self::NS, '/driver/offer', ['methods' => 'POST', 'callback' => [$this, 'offer'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/push', ['methods' => 'GET,POST', 'callback' => [$this, 'push'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/manifest', ['methods' => 'GET', 'callback' => [$this, 'manifest'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver', ['methods' => 'GET', 'callback' => [$this, 'show'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/status', ['methods' => 'POST', 'callback' => [$this, 'update'], 'permission_callback' => $open]);
    }

    /**
     * Notifications sur ce téléphone : GET → clé publique et état ; POST { action: on | off | test, sub }.
     * Rien n'est activé sans le geste de la personne (autorisation du téléphone, puis interrupteur).
     */
    public function push(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide ou désactivé.'], 403);
        }
        $key = 'd:' . $c['id'];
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
            $sent = (new PushNotifier($this->config))->notify($key, ['title' => 'Nouvelle course · essai', 'body' => 'Voici le signal que vous recevrez pour chaque nouvelle course.', 'url' => self::appLink($c), 'tag' => 'fcp-test', 'ring' => true], 600, (string) $sub['endpoint']);
        }
        return $this->out(['ok' => $sent > 0, 'on' => true, 'message' => $sent > 0 ? '' : 'La notification d’essai n’a pas pu partir. Réessayez.'], 200);
    }

    /**
     * En service / hors service, et position (application ouverte).
     * Avec le lien d'une seule course ({ r, s }), seule la position de cette course en cours est acceptée.
     */
    public function live(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        $single = $ref !== '';
        if ($single) {
            if (!$this->authorized($ref, (string) $request->get_param('s'))) {
                return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
            }
            $id = AutoDispatch::driverOnRide($ref);
            if ($id === '') {
                return $this->out(['ok' => true, 'track' => ''], 200); // course pas commencée ou terminée : rien n'est gardé
            }
            $c = ['id' => $id];
        } else {
            $c = $this->driverFromRequest($request);
        }
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide ou désactivé.'], 403);
        }
        if (!(new RateLimiter(30))->allow('driverlive_' . $c['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop de requêtes.'], 429);
        }
        $on = !$single && $request->has_param('on') ? (bool) $request->get_param('on') : null;
        $lat = is_numeric($request->get_param('lat')) ? (float) $request->get_param('lat') : null;
        $lng = is_numeric($request->get_param('lng')) ? (float) $request->get_param('lng') : null;
        $acc = is_numeric($request->get_param('acc')) ? (int) $request->get_param('acc') : null;
        $geo = is_string($request->get_param('geo')) ? (string) $request->get_param('geo') : null;
        $s = AutoDispatch::setLive($c['id'], $on, $lat, $lng, $acc, $geo);
        if ($on === true) {
            (new AutoDispatch($this->config))->tick(true);
        }
        return $this->out(['ok' => true, 'live' => ['on' => (bool) $s['on'], 'since' => (int) $s['since']], 'track' => (string) ($s['ride'] ?? '')], 200);
    }

    /**
     * Mission affectée par la Maison : le chauffeur l'accepte ou la refuse ({ ref, accept }).
     * Refus : la course redevient sans chauffeur, la recherche automatique reprend et la Maison est prévenue.
     */
    public function confirm(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide ou désactivé.'], 403);
        }
        $ref = (string) $request->get_param('ref');
        if (!PublicReference::isValid($ref)) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $accept = (bool) $request->get_param('accept');
        try {
            $client = new SupabaseClient($this->config);
            $row = (new ConsoleRepository($client))->byReference($ref);
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            if ($row === null || ($flex['dispatch']['driver_id'] ?? '') !== $c['id']) {
                return $this->out(['ok' => false, 'message' => 'Cette course ne vous est plus confiée.'], 409);
            }
            $before = $flex;
            if ($accept) {
                $flex['dispatch']['accepted_at'] = gmdate('c');
            } else {
                $flex['dispatch'] = null;
                unset($flex['auto']); // la recherche automatique repart de zéro
                $flex['declined'][] = ['driver' => $c['id'], 'name' => $c['name'], 'at' => gmdate('c')];
            }
            if (!\FCP\Horizon\Data\RideLock::take($client, (string) $row['details']['id'], $before, $flex)) {
                return $this->out(['ok' => false, 'message' => 'Cette course ne vous est plus confiée.'], 409);
            }
            (new AuditLogRepository($client))->record($accept ? 'ride.accepted' : 'ride.declined', 'enquiries', (string) $row['id'], ['ref' => $ref, 'driver' => $c['id']]);
        } catch (\Throwable $e) {
            Logger::error('Réponse du chauffeur impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible. Réessayez.'], 503);
        }
        if ($accept) {
            do_action('fcp_mission_accepted', $ref);
        }
        if (!$accept) {
            $this->alertDeclined($row, $c);
            (new AutoDispatch($this->config))->tick(true);
        }
        return $this->out(['ok' => true, 'message' => $accept ? 'Mission acceptée. Merci, la Maison compte sur vous.' : 'C’est noté : la Maison confie la course à un autre chauffeur.'], 200);
    }

    private function alertDeclined(array $row, array $c): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new \FCP\Horizon\Data\Providers\Brevo\BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $m = self::mission($row);
            $txt = $c['name'] . ' a refusé la course ' . $m['reference'] . ' (' . $m['date'] . ' ' . $m['time'] . ', ' . $m['origin'] . ($m['destination'] ? ' → ' . $m['destination'] : '') . ").\nLa course est de nouveau sans chauffeur. Console : " . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Course refusée par ' . $c['name'] . ' · ' . $m['reference'], '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte refus non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /** Réponse à une course proposée : { ref, accept: true|false }. */
    public function offer(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide ou désactivé.'], 403);
        }
        $ref = (string) $request->get_param('ref');
        if (!PublicReference::isValid($ref)) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        try {
            $r = (new AutoDispatch($this->config))->answer($ref, $c['id'], (bool) $request->get_param('accept'));
        } catch (\Throwable $e) {
            Logger::error('Réponse à la proposition impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible. Réessayez.'], 503);
        }
        return $this->out($r, $r['ok'] ? 200 : 409);
    }

    private function authorized(string $ref, string $sig): bool
    {
        return PublicReference::isValid($ref) && hash_equals(RideStatus::sign($ref, self::secret()), $sig);
    }

    public function show(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        try {
            $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
        } catch (\Throwable $e) {
            Logger::error('Driver show failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        return $this->out(['ok' => true, 'maison' => self::MAISON_PHONE] + self::mission($row) + ['labels' => RideStatus::SHORT], 200);
    }

    public const MAISON_PHONE = '+33656898611';

    /**
     * Fiche mission vue par le chauffeur : jamais le numéro du client ni le prix de la course.
     *
     * @param array<string,mixed> $r ligne normalisée (ConsoleRepository)
     * @return array<string,mixed>
     */
    public static function mission(array $r): array
    {
        $d = $r['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $ct = is_array($r['contact'] ?? null) ? $r['contact'] : [];
        $pax = is_array($flex['passenger'] ?? null) ? $flex['passenger'] : null;
        $ref = (string) $r['public_reference'];
        $notes = (string) ($d['notes'] ?? '');
        $prefs = ClientPreferences::lines(ClientPreferences::normalize($ct['portal_preferences'] ?? []));
        $m = [
            'lost'        => \FCP\Horizon\Application\LostItem::view($flex, 'driver'),
            'dispo'       => \FCP\Horizon\Application\DispoExtra::package($r),
            'extra'       => \FCP\Horizon\Application\DispoExtra::view($flex, 'driver'),
            'reference'   => $ref,
            'sig'         => RideStatus::sign($ref, self::secret()),
            'signUrl'     => self::signLink($ref),
            'brand'       => \FCP\Horizon\Application\Programs::brandForRow($r),
            'date'        => (string) ($d['service_date'] ?? ''),
            'time'        => substr((string) ($d['service_time'] ?? ''), 0, 5),
            'origin'      => (string) ($d['origin'] ?? ''),
            'destination' => (string) ($d['destination'] ?? ''),
            'passengers'  => (int) ($d['passengers'] ?? 0),
            'luggage'     => (int) ($d['luggage'] ?? 0),
            'flight'      => (string) ($d['flight_number'] ?? ''),
            'train'       => (string) ($d['train_number'] ?? ''),
            'sub'         => (string) ($r['subcategory'] ?? ''),
            'range'       => is_string($flex['range'] ?? null) ? $flex['range'] : '',
            'hours'       => (float) ($flex['hours'] ?? 0),
            'event'       => !empty($flex['program']),
            'note'        => trim(\FCP\Horizon\Domain\RideStatus::ON_ACCOUNT . ' ' . \FCP\Horizon\Domain\GreeterInfo::forDriver($notes, (string) ($d['origin'] ?? ''), (string) ($d['destination'] ?? '')) . ' ' . (!empty($flex['dispatch']['accepted_at']) ? \FCP\Horizon\Domain\Greeters::contactForDriver($flex) : '') . ' ' . (str_starts_with($notes, '[Console') ? trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u'], '', $notes) ?? '') : '')),
            'name'        => $pax !== null ? (string) $pax['name'] : trim((string) ($ct['first_name'] ?? '') . ' ' . (string) ($ct['last_name'] ?? '')),
            'prefs'       => $prefs,
            'status'      => (string) $r['status'],
            'cancelled'   => in_array((string) $r['status'], ['rejected', 'expired'], true) || ((string) $r['status'] === 'closed' && empty($flex['ride']['at']['done'])),
            'ride'        => is_array($flex['ride'] ?? null) ? $flex['ride'] : ['status' => '', 'at' => []],
            'unread'      => self::lastFrom($flex) === 'client',
            'arrival'     => ArrivalPhoto::present($flex),
            // Check-list avant départ : la Maison peut la retirer pour certains chauffeurs (suivi et photo d'arrivée restent dus).
            'checklist'   => self::checklistFor((string) ($flex['dispatch']['driver_id'] ?? '')),
            // Mission confiée par la Maison : le chauffeur l'accepte (ou la refuse) dans son application.
            'accepted'    => !empty($flex['dispatch']['accepted_at']) || empty($flex['dispatch']) || (string) ($d['service_date'] ?? '') < wp_date('Y-m-d') || !empty($flex['ride']['status']),
            // Statut du client (particulier ou entreprise, habitué, VIP, membre) et la consigne qui va avec.
            'clientKind'  => \FCP\Horizon\Domain\ClientTier::label($ct['type'] ?? null, $ct['client_tier'] ?? null),
            'tier'        => \FCP\Horizon\Domain\ClientTier::tier($ct['client_tier'] ?? null),
            'tierHint'    => \FCP\Horizon\Domain\ClientTier::hint($ct['client_tier'] ?? null),
            // Ce qui revient au chauffeur (jamais le prix payé par le client).
            'pay'         => \FCP\Horizon\Console\Finance::course($flex, is_array($r['payments'] ?? null) ? $r['payments'] : [], $notes, $d)['cost'],
            'bonus'       => \FCP\Horizon\Console\Finance::course($flex, is_array($r['payments'] ?? null) ? $r['payments'] : [], $notes, $d)['bonus'],
        ];
        return $m['accepted'] ? $m : self::masked($m);
    }

    /**
     * Règle de la Maison : tant que le chauffeur n'a pas accepté la course, aucune donnée du client ne lui est transmise.
     * Il voit la date, l'heure, le départ, l'arrivée, la gamme, le nombre de passagers et de bagages, la consigne de la Maison et sa rémunération.
     *
     * @param array<string,mixed> $m
     * @return array<string,mixed>
     */
    /** Course confiée mais pas encore acceptée par le chauffeur. @param array<string,mixed> $row */
    public static function awaitingAcceptance(array $row): bool
    {
        $f = $row['details']['flexible_json'] ?? [];
        return !empty($f['dispatch']) && empty($f['dispatch']['accepted_at']) && empty($f['ride']['status']);
    }

    private static function checklistFor(string $driverId): bool
    {
        $c = $driverId !== '' ? Chauffeurs::find($driverId) : null;
        return $c === null || $c['checklist'];
    }

    public static function masked(array $m): array
    {
        foreach (['signUrl' => '', 'name' => '', 'flight' => '', 'train' => '', 'clientKind' => '', 'tier' => '', 'tierHint' => '', 'unread' => false, 'arrival' => null] as $k => $v) {
            if (array_key_exists($k, $m)) {
                $m[$k] = $v;
            }
        }
        $m['prefs'] = [];
        $m['masked'] = true;
        return $m;
    }

    /** Application chauffeur : ses courses d'hier à J+30, avec la signature de chaque course. */
    public function app(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide ou désactivé. Contactez la Maison.'], 403);
        }
        if (!(new RateLimiter(60))->allow('driverapp_' . $c['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop de requêtes. Réessayez dans une minute.'], 429);
        }
        try {
            $rows = (new ConsoleRepository(new SupabaseClient($this->config)))->between(
                wp_date('Y-m-d', time() - 31 * DAY_IN_SECONDS), // objets oubliés : les courses passées restent visibles tant que ce n'est pas réglé
                wp_date('Y-m-d', time() + 30 * DAY_IN_SECONDS)
            );
        } catch (\Throwable $e) {
            Logger::error('Driver app failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
        $items = [];
        foreach ($rows as $r) {
            $flex = is_array($r['details']['flexible_json'] ?? null) ? $r['details']['flexible_json'] : [];
            if (($flex['dispatch']['driver_id'] ?? '') !== $c['id'] || in_array((string) $r['status'], ['rejected', 'expired'], true)) {
                continue;
            }
            $old = (string) ($r['details']['service_date'] ?? '') < wp_date('Y-m-d', time() - DAY_IN_SECONDS);
            if ($old && !in_array($flex['lost']['state'] ?? '', ['requested', 'paid'], true)) {
                continue;
            }
            $items[] = self::mission($r);
        }
        usort($items, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        $ad = new AutoDispatch($this->config);
        $ad->tick(); // l'application ouverte fait avancer le dispatch automatique (au plus toutes les 25 s)
        $track = '';
        foreach ($rows as $r) { // course en cours : la position est suivie jusqu'à la dépose
            $flex = is_array($r['details']['flexible_json'] ?? null) ? $r['details']['flexible_json'] : [];
            if (($flex['dispatch']['driver_id'] ?? '') === $c['id'] && !in_array((string) $r['status'], ['rejected', 'expired'], true)
                && RideStatus::tracks(is_array($flex['ride'] ?? null) ? $flex['ride'] : null, time())) {
                $track = (string) $r['public_reference'];
            }
        }
        AutoDispatch::setRide($c['id'], $track);
        $live = AutoDispatch::live()[$c['id']] ?? null;
        return $this->out([
            'ok'     => true,
            'live'   => ['on' => !empty($live['on']), 'since' => (int) ($live['since'] ?? 0)],
            'track'  => $track,
            'offers' => $ad->offersFor($c['id']), // y compris hors service : le chauffeur préféré d'un client
            'driver' => self::profile($c),
            'maison' => self::MAISON_PHONE,
            'rt'     => \FCP\Horizon\Support\Live::client('d', (string) $c['id']),
            'statements' => \FCP\Horizon\Console\MonthlyRecap::SELFBILLING ? array_values(array_filter(SelfBilling::history(200), static fn ($x) => $x['driverId'] === $c['id'])) : [],
            'recaps' => \FCP\Horizon\Console\MonthlyRecap::forDriver((string) $c['id']),
            'today'  => wp_date('Y-m-d'),
            'items'  => $items,
        ], 200);
    }

    /** Manifeste de l'application installable (écran d'accueil du téléphone). */
    public function manifest(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        $start = $c !== null ? self::appLink($c) : home_url('/chauffeur/');
        $r = new WP_REST_Response([
            'name'             => 'FCP Chauffeur',
            'short_name'       => 'FCP Chauffeur',
            'id'               => home_url('/chauffeur/'),
            'start_url'        => $start,
            'scope'            => home_url('/chauffeur/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'lang'             => 'fr',
            'background_color' => '#0B1F3A',
            'theme_color'      => '#0B1F3A',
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

    /** @param array<string,mixed> $c chauffeur @return array<string,mixed> ce que le chauffeur voit de son dossier */
    private static function profile(array $c): array
    {
        $dz = $c['dossier'] ?? DriverDossier::clean([]);
        $check = DriverDossier::check($dz);
        $docs = [];
        $today = wp_date('Y-m-d');
        foreach (DriverDossier::DOCS as $k => [$label, $withDate]) {
            $x = $dz['docs'][$k] ?? ['ok' => false, 'expires' => ''];
            $state = !$x['ok'] ? 'todo' : ($withDate && $x['expires'] !== '' && $x['expires'] < $today ? 'expired' : 'ok');
            if ($state === 'ok' && $withDate && $x['expires'] !== '' && $x['expires'] <= gmdate('Y-m-d', (int) strtotime($today . ' +30 days'))) {
                $state = 'soon';
            }
            $docs[] = ['key' => $k, 'label' => $label, 'state' => $state, 'expires' => $x['expires'], 'withDate' => $withDate,
                'pending' => ($x['pending'] ?? '') !== '', 'pendingExpires' => $x['pending_expires'] ?? '', 'hasFile' => ($x['file'] ?? '') !== ''];
        }
        return [
            'name' => $c['name'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'], 'lang' => $c['lang'] ?? 'fr',
            'status' => DriverDossier::STATUS[$dz['status']] ?? '', 'company' => $dz['company'], 'mandate' => $dz['mandate'] !== '',
            'docs' => $docs, 'dossier' => $check['state'],
            'photo' => ($c['photo'] ?? '') !== '' ? 'ok' : '', 'photoPending' => ($c['photo_pending'] ?? '') !== '',
            'stage' => $c['stage'] ?? '', 'candidate' => ($c['stage'] ?? '') === 'candidate',
            'charter' => ($c['charter']['at'] ?? '') !== '' ? ['v' => $c['charter']['v'], 'at' => substr((string) $c['charter']['at'], 0, 10), 'current' => \FCP\Horizon\Domain\DriverCharter::upToDate($c)] : null,
            'team' => ($c['source'] ?? 'team') === 'partner' ? 'partner' : 'team',
            'checklist' => $c['checklist'] ?? true,
        ];
    }

    /** Pièce du dossier envoyée par le chauffeur (photo ou PDF) : en attente de validation par la Maison. */
    public function docUpload(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        if (!(new RateLimiter(10))->allow('drvdoc_' . $c['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’envois. Réessayez dans une minute.'], 429);
        }
        $doc = (string) $request->get_param('doc');
        if (!isset(DriverDossier::DOCS[$doc])) {
            return $this->out(['ok' => false, 'message' => 'Pièce inconnue.'], 422);
        }
        $expires = (string) $request->get_param('expires');
        if (DriverDossier::DOCS[$doc][1]) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires) || $expires < wp_date('Y-m-d')) {
                return $this->out(['ok' => false, 'message' => 'Indiquez la date d’échéance de la nouvelle pièce.'], 422);
            }
        } else {
            $expires = '';
        }
        try {
            $file = \FCP\Horizon\Application\DriverDocs::store($c['id'], $doc, (string) $request->get_param('file'));
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Fichier illisible ou trop lourd (8 Mo au plus). Envoyez une photo nette ou un PDF.'], 422);
        } catch (\Throwable $e) {
            Logger::error('Driver document failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Envoi impossible pour le moment.'], 503);
        }
        $c = \FCP\Horizon\Application\DriverDocs::submit($c['id'], $doc, $file, $expires) ?? $c;
        return $this->out(['ok' => true, 'driver' => self::profile($c)], 200);
    }

    public function docShow(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        $x = $c === null ? null : ($c['dossier']['docs'][(string) $request->get_param('doc')] ?? null);
        if (!is_array($x)) {
            return $this->out(['ok' => false], 403);
        }
        \FCP\Horizon\Application\DriverDocs::serve((string) (($x['pending'] ?? '') !== '' ? $x['pending'] : ($x['file'] ?? '')));
    }

    /** Photo de profil proposée par le chauffeur : visible des clients une fois validée par la Maison. */
    public function photoUpload(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        if (!(new RateLimiter(6))->allow('drvphoto_' . $c['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’envois. Réessayez dans une minute.'], 429);
        }
        try {
            $file = ArrivalPhoto::store('DRV-' . $c['id'], (string) $request->get_param('photo'), 'drivers');
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Photo illisible. Reprenez la photo.'], 422);
        } catch (\Throwable $e) {
            Logger::error('Driver photo failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Envoi impossible pour le moment.'], 503);
        }
        $c = Chauffeurs::setPhoto($c['id'], 'photo_pending', $file) ?? $c;
        return $this->out(['ok' => true, 'driver' => self::profile($c)], 200);
    }

    public function photoShow(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false], 403);
        }
        $pending = (string) $request->get_param('which') === 'pending';
        ArrivalPhoto::serve((string) ($pending ? $c['photo_pending'] : $c['photo']), 'drivers');
    }

    /** Arrivée sur place : photo du véhicule, position et heure, puis passage à l'étape « Sur place ». */
    public function arrival(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        if (!(new RateLimiter(10))->allow('arrival_' . $ref)) {
            return $this->out(['ok' => false, 'message' => 'Trop d’envois. Réessayez dans une minute.'], 429);
        }
        try {
            $client = new SupabaseClient($this->config);
            $row = (new ConsoleRepository($client))->byReference($ref);
            if ($row === null || empty($row['details']['id'])) {
                return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
            }
            $file = ArrivalPhoto::store($ref, (string) $request->get_param('photo'));
            $meta = ArrivalPhoto::meta($file, $request->get_param('lat'), $request->get_param('lng'), $request->get_param('acc'), (string) $request->get_param('taken_at'));
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            $flex['arrival'] = $meta;
            $flex['ride'] = RideStatus::apply(is_array($flex['ride'] ?? null) ? $flex['ride'] : null, 'on_site', $meta['at']);
            $client->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
            (new AuditLogRepository($client))->record('ride.arrival', 'enquiries', (string) $row['id'], ['ref' => $ref, 'lat' => $meta['lat'], 'lng' => $meta['lng'], 'acc' => $meta['acc']]);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Photo illisible. Reprenez la photo.'], 422);
        } catch (\Throwable $e) {
            Logger::error('Driver arrival failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Envoi impossible pour le moment. Réessayez.'], 503);
        }
        do_action('fcp_ride_status', $ref, 'on_site');
        return $this->out(['ok' => true, 'ride' => $flex['ride'], 'arrival' => ArrivalPhoto::present($flex)], 200);
    }

    public function arrivalPhoto(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false], 403);
        }
        $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
        ArrivalPhoto::serve((string) ($row['details']['flexible_json']['arrival']['file'] ?? ''));
    }

    /** Clôture de mission : objet oublié, frais déclarés, note pour la Maison. */
    public function close(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        $num = static fn ($v): float => max(0, min(5000, (float) str_replace(',', '.', (string) $v)));
        $fees = (array) $request->get_param('fees');
        $close = [
            'lost'    => (bool) $request->get_param('lost'),
            'wait'    => (int) max(0, min(600, (int) ($fees['wait'] ?? 0))),
            'toll'    => $num($fees['toll'] ?? 0),
            'parking' => $num($fees['parking'] ?? 0),
            'note'    => trim(mb_substr(wp_strip_all_tags((string) $request->get_param('note')), 0, 800)),
            'at'      => gmdate('c'),
        ];
        // Mise à disposition : relevé du compteur, au départ et à l'arrivée (kilomètres entiers).
        $km = static fn ($v): ?int => is_numeric(str_replace([' ', ' '], '', (string) $v)) ? (int) str_replace([' ', ' '], '', (string) $v) : null;
        $kmStart = $km($request->get_param('km_start'));
        $kmEnd = $km($request->get_param('km_end'));
        $odo = (string) $request->get_param('odo_photo');
        $extra = null;
        try {
            $client = new SupabaseClient($this->config);
            $row = (new ConsoleRepository($client))->byReference($ref);
            if ($row === null || empty($row['details']['id'])) {
                return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
            }
            $pkg = \FCP\Horizon\Application\DispoExtra::package($row);
            if ($pkg !== null) {
                if ($kmStart === null || $kmEnd === null || $kmStart < 0 || $kmEnd < $kmStart || $kmEnd - $kmStart > 5000) {
                    return $this->out(['ok' => false, 'message' => 'Indiquez le compteur au départ et à l’arrivée (en km). L’arrivée doit être supérieure au départ.'], 422);
                }
                if ($odo === '') {
                    return $this->out(['ok' => false, 'message' => 'Photographiez le compteur à l’arrivée.'], 422);
                }
            }
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            $flex['ride'] = (is_array($flex['ride'] ?? null) ? $flex['ride'] : ['status' => '', 'at' => []]) + [];
            if ($pkg !== null) {
                $close['km_start'] = $kmStart;
                $close['km_end'] = $kmEnd;
            }
            $flex['ride']['close'] = $close;
            $client->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
            (new AuditLogRepository($client))->record('ride.closed', 'enquiries', (string) $row['id'], ['ref' => $ref] + $close);
            if ($pkg !== null) {
                $file = '';
                try {
                    $file = ArrivalPhoto::store($ref . '-KM', $odo);
                } catch (\Throwable $e) {
                    Logger::error('Photo du compteur refusée', ['ref' => $ref, 'error' => $e->getMessage()]);
                }
                $row['details']['flexible_json'] = $flex;
                $extra = (new \FCP\Horizon\Application\DispoExtra($this->config))->record($row, $kmStart, $kmEnd, $file, 'chauffeur');
            }
        } catch (\Throwable $e) {
            Logger::error('Driver close failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Envoi impossible pour le moment.'], 503);
        }
        return $this->out(['ok' => true, 'close' => $close, 'extra' => $extra !== null ? ['state' => $extra['state'], 'km_driven' => $extra['km_driven']] : null], 200);
    }

    /** @param array<string,mixed> $flex */
    public static function lastFrom(array $flex): string
    {
        $m = is_array($flex['chat']['msgs'] ?? null) ? $flex['chat']['msgs'] : [];
        $last = $m === [] ? null : $m[count($m) - 1];
        return is_array($last) ? (string) ($last['from'] ?? '') : '';
    }

    /** Messagerie de la course, côté chauffeur (dans sa langue). */
    public function chat(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        try {
            $course = (new RideChat(new SupabaseClient($this->config)))->course($ref);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
        if ($course === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        if (self::awaitingAcceptance($course)) {
            return $this->out(['ok' => true, 'open' => false, 'msgs' => []], 200);
        }
        $lang = RideChat::driverLang($course);
        return $this->out(['ok' => true, 'open' => RideChat::isOpen($course), 'msgs' => RideChat::view($course, 'driver', $lang), 'trError' => \FCP\Horizon\Application\Translator::lastError()], 200);
    }

    public function chatPost(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        if (!(new RateLimiter(20))->allow('chat_d_' . $ref)) {
            return $this->out(['ok' => false, 'message' => 'Trop de messages. Patientez une minute.'], 429);
        }
        try {
            $chat = new RideChat(new SupabaseClient($this->config));
            $course = $chat->course($ref);
            if ($course === null || !RideChat::isOpen($course)) {
                return $this->out(['ok' => false, 'message' => 'La messagerie de cette course est fermée.'], 409);
            }
            if (self::awaitingAcceptance($course)) {
                return $this->out(['ok' => false, 'message' => 'Acceptez d’abord la course pour échanger avec le client.'], 403);
            }
            $lang = RideChat::driverLang($course);
            $course = $chat->post($ref, 'driver', (string) $request->get_param('text'), $lang);
            (new \FCP\Horizon\Application\PushNotifier($this->config))->guestReply($course);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Message vide.'], 422);
        } catch (\Throwable $e) {
            Logger::error('Driver chat failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le message n’a pas pu être envoyé.'], 503);
        }
        return $this->out(['ok' => true, 'open' => true, 'msgs' => RideChat::view($course, 'driver', $lang), 'trError' => \FCP\Horizon\Application\Translator::lastError()], 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        $status = (string) $request->get_param('status');
        if (!$this->authorized($ref, (string) $request->get_param('s')) || !(RideStatus::isValid($status) || $status === 'standby')) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        if (!(new RateLimiter(30))->allow('driver_' . $ref)) {
            return $this->out(['ok' => false, 'message' => 'Trop de changements. Réessayez dans une minute.'], 429);
        }
        try {
            $client = new SupabaseClient($this->config);
            if ($status === 'standby') {
                $now = (new RideRepository($client))->findByReference($ref);
                if (empty($now['details']['flexible_json']['program']) || empty($now['details']['flexible_json']['hours']) || ($now['details']['flexible_json']['ride']['status'] ?? '') !== 'on_board') {
                    return $this->out(['ok' => false, 'message' => 'Cette étape n’existe que pendant une mise à disposition.'], 409);
                }
            }
            $ride = (new RideRepository($client))->setStatus($ref, $status);
            try {
                $row = (new RideRepository($client))->findByReference($ref);
                (new AuditLogRepository($client))->record('ride.' . $status, 'enquiries', (string) ($row['id'] ?? ''), ['public_reference' => $ref, 'by' => 'chauffeur'], null, null);
            } catch (\Throwable $e) {
                // Journal non bloquant.
            }
        } catch (\Throwable $e) {
            Logger::error('Driver update failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le statut n’a pas pu être enregistré. Réessayez.'], 503);
        }
        do_action('fcp_ride_status', $ref, $status);
        return $this->out(['ok' => true, 'ride' => $ride], 200);
    }

    /**
     * Pancarte d'accueil nominative en PDF (A4 paysage) : blason de la Maison, nom du client.
     * GET { r, s, name? } — uniquement pour une course acceptée (le nom du client n'est jamais montré avant).
     */
    public function sign(WP_REST_Request $request)
    {
        $ref = (string) $request->get_param('r');
        if (!$this->authorized($ref, (string) $request->get_param('s'))) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 403);
        }
        try {
            $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $m = self::mission($row);
        if (!empty($m['masked'])) {
            return $this->out(['ok' => false, 'message' => 'Acceptez d’abord la course.'], 403);
        }
        $name = trim(mb_substr(sanitize_text_field((string) ($request->get_param('name') ?? '')), 0, 60));
        if ($name === '') {
            $name = (string) $m['name'];
        }
        $pdf = self::signPdf($name, \FCP\Horizon\Application\Programs::brandForRow($row));
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="Pancarte-' . preg_replace('/[^A-Za-z0-9-]/', '', $ref) . '.pdf"');
        header('Cache-Control: no-store');
        echo $pdf;
        exit;
    }

    /** Langue du chauffeur (application et messagerie) : POST { lang }. */
    public function lang(WP_REST_Request $request): WP_REST_Response
    {
        $c = $this->driverFromRequest($request);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Lien chauffeur invalide.'], 403);
        }
        Chauffeurs::setLang($c['id'], (string) $request->get_param('lang'));
        return $this->out(['ok' => true], 200);
    }

    /** Lien de la pancarte pour une tablette (AirDrop, partage Wi-Fi ou Bluetooth) : page plein écran, signature propre à la pancarte. */
    public static function signLink(string $ref, string $name = ''): string
    {
        return home_url('/pancarte/?r=' . rawurlencode($ref) . '&k=' . substr(hash_hmac('sha256', 'pancarte|' . $ref, self::secret()), 0, 16) . ($name !== '' ? '&n=' . rawurlencode($name) : ''));
    }

    /** Page /pancarte/ : la pancarte seule, en plein écran, pour la tablette du chauffeur. */
    public static function servePancarte(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (rtrim($path, '/') !== rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/') . '/pancarte') {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        $ref = sanitize_text_field(wp_unslash((string) ($_GET['r'] ?? '')));
        $ok = $ref !== '' && hash_equals(substr(hash_hmac('sha256', 'pancarte|' . $ref, self::secret()), 0, 16), sanitize_text_field(wp_unslash((string) ($_GET['k'] ?? ''))));
        $name = '';
        $brand = null;
        if ($ok) {
            $name = trim(mb_substr(sanitize_text_field(wp_unslash((string) ($_GET['n'] ?? ''))), 0, 60));
            try {
                $row = (new ConsoleRepository(new SupabaseClient(\FCP\Horizon\Support\Config::fromEnvironment())))->byReference($ref);
                $m = $row !== null ? self::mission($row) : null;
                if ($name === '') {
                    $name = $m !== null && empty($m['masked']) ? mb_strtoupper((string) $m['name']) : '';
                }
                $brand = $row !== null ? \FCP\Horizon\Application\Programs::brandForRow($row) : null;
            } catch (\Throwable $e) {
                $brand = null;
            }
        }
        if ($ok && $brand !== null && $name !== '') {
            status_header(200);
            echo self::brandedSignPage($name, $brand);
            exit;
        }
        $lines = array_slice(array_values(array_filter(array_map('trim', preg_split('#\s*/\s*#u', $name) ?: []))), 0, 2);
        $longest = max(4, ...array_map('mb_strlen', $lines ?: ['']));
        $fs = min(count($lines) > 1 ? 9.5 : 12, 125 / $longest);
        $tpl = esc_url(FCP_HORIZON_URL . 'assets/img/sign-template.jpg');
        status_header(200);
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex">'
            . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="theme-color" content="#01071A"><title>Pancarte · French Class Prestige</title>'
            . '<style>html,body{margin:0;height:100%;background:#01071A;overflow:hidden}body{display:flex;align-items:center;justify-content:center}'
            . '.s{position:relative;width:min(100vw,calc(100vh*1.4165));aspect-ratio:1493/1054;background:url(' . $tpl . ') center/100% 100% no-repeat;container-type:inline-size}'
            . '.n{position:absolute;left:7%;right:7%;top:42%;bottom:30%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FAD554;font:700 ' . $fs . 'cqw/1.05 Georgia,"Times New Roman",serif;text-align:center}.n span{white-space:nowrap}'
            . '.h{position:fixed;bottom:10px;left:0;right:0;text-align:center;font:13px system-ui;color:rgba(246,241,231,.6);transition:opacity .6s}</style></head><body>'
            . ($ok && $lines !== [] ? '<div class="s"><div class="n">' . implode('', array_map(static fn ($l) => '<span>' . esc_html($l) . '</span>', $lines)) . '</div></div><div class="h" id="h">Touchez l’écran pour le plein écran</div>'
                : '<p style="color:#F6F1E7;font:18px Georgia">Pancarte indisponible : demandez un nouveau lien au chauffeur.</p>')
            . '<script>document.addEventListener("click",function(){var e=document.documentElement;try{(e.requestFullscreen||e.webkitRequestFullscreen).call(e)}catch(x){}document.getElementById("h")&&(document.getElementById("h").style.opacity=0)});'
            . 'try{navigator.wakeLock&&navigator.wakeLock.request("screen")}catch(x){}</script></body></html>';
        exit;
    }

    /**
     * Pancarte de la Maison (modèle habituel : cadre or, blason FCP orné, fond nuit), nom du client en lettres d'or.
     * Le nom peut tenir sur deux lignes : « M. LUAN / Mme CAROLINA » (barre oblique = retour à la ligne).
     */
    /**
     * Pancarte en marque blanche : fond blanc, logo du client, nom dans sa couleur, filet d'accent.
     * @param array{name:string,logo:string,primary:string,accent:string} $b
     */
    public static function brandedSignPage(string $name, array $b): string
    {
        $lines = array_slice(array_values(array_filter(array_map('trim', preg_split('#\s*/\s*#u', $name) ?: []))), 0, 2);
        $longest = max(4, ...array_map('mb_strlen', $lines ?: ['']));
        $fs = min(count($lines) > 1 ? 9 : 11, 118 / $longest);
        $sc = max(50, min(200, (int) ($b['scale'] ?? 100))) / 100;
        $top = $b['logo'] !== '' ? '<img src="' . esc_url($b['logo']) . '" alt="" style="max-height:' . round(16 * $sc, 1) . 'cqw;max-width:' . round(min(80, 50 * $sc), 1) . 'cqw">' : '<span class="w">' . esc_html($b['name']) . '</span>';
        return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><meta name="robots" content="noindex">'
            . '<meta name="apple-mobile-web-app-capable" content="yes"><meta name="theme-color" content="#ffffff"><title>' . esc_html($b['name']) . '</title>'
            . '<style>html,body{margin:0;height:100%;background:#fff;overflow:hidden}body{display:flex;align-items:center;justify-content:center}'
            . '.s{width:min(100vw,calc(100vh*1.4165));aspect-ratio:1.4142;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4cqw;container-type:inline-size;border-top:1.4cqw solid ' . esc_attr($b['primary']) . ';box-sizing:border-box}'
            . '.s img{max-height:16cqw;max-width:50cqw;object-fit:contain}.w{font:400 6cqw Georgia,serif;color:' . esc_attr($b['primary']) . ';letter-spacing:.04em}'
            . '.r{width:22cqw;height:.5cqw;background:' . esc_attr($b['accent']) . '}.n{display:flex;flex-direction:column;align-items:center;color:' . esc_attr($b['primary']) . ';font:700 ' . $fs . 'cqw/1.08 Georgia,"Times New Roman",serif;text-align:center}.n span{white-space:nowrap}'
            . '.h{position:fixed;bottom:10px;left:0;right:0;text-align:center;font:13px system-ui;color:#888;transition:opacity .6s}</style></head><body>'
            . '<div class="s">' . $top . '<div class="r"></div><div class="n">' . implode('', array_map(static fn ($l) => '<span>' . esc_html($l) . '</span>', $lines)) . '</div></div><div class="h" id="h">Touchez l’écran pour le plein écran</div>'
            . '<script>document.addEventListener("click",function(){var e=document.documentElement;try{(e.requestFullscreen||e.webkitRequestFullscreen).call(e)}catch(x){}document.getElementById("h")&&(document.getElementById("h").style.opacity=0)});'
            . 'try{navigator.wakeLock&&navigator.wakeLock.request("screen")}catch(x){}</script></body></html>';
    }

    /** @param array{name:string,logo:string,primary:string,accent:string}|null $brand */
    public static function signPdf(string $name, ?array $brand = null): string
    {
        $W = 841.89;
        $H = 595.28;
        $p = new \FCP\Horizon\Support\SimplePdf($W, $H);
        if ($brand !== null) {
            return self::brandedSignPdf($p, $W, $H, $name, $brand);
        }
        $p->jpeg(FCP_HORIZON_DIR . 'assets/img/sign-template.jpg', 0, 0, $W, $H);
        $gold = [0.98, 0.835, 0.33];
        $lines = array_values(array_filter(array_map('trim', preg_split('#\s*/\s*|\n#u', $name) ?: []), static fn ($l) => $l !== ''));
        $lines = array_slice($lines !== [] ? $lines : [$name], 0, 2);
        // Zone libre du modèle : entre le blason et l'ornement du bas (≈ 180 à 345 pt), largeur utile ≈ 700 pt.
        $size = 80.0;
        foreach ($lines as $l) {
            $size = min($size, 700 / max(1, \FCP\Horizon\Support\SimplePdf::width(mb_strtoupper($l) === $l ? $l : $l, 1, 'TB')));
        }
        if (count($lines) === 2) {
            $size = min($size, 78);
            $p->center(285, $lines[0], $size, 'TB', $gold);
            $p->center(285 - $size * 1.05, $lines[1], $size, 'TB', $gold);
        } else {
            $p->center(240, $lines[0], $size, 'TB', $gold);
        }
        return $p->output();
    }

    /** @param array{name:string,logo:string,primary:string,accent:string} $b */
    private static function brandedSignPdf(\FCP\Horizon\Support\SimplePdf $p, float $W, float $H, string $name, array $b): string
    {
        $rgb = static function (string $hex): array {
            $n = hexdec(ltrim($hex, '#'));
            return [(($n >> 16) & 255) / 255, (($n >> 8) & 255) / 255, ($n & 255) / 255];
        };
        $pri = $rgb($b['primary']);
        $acc = $rgb($b['accent']);
        $p->rect(0, $H - 16, $W, 16, $pri);
        // Logo : JPEG tel quel ; PNG ou WebP converti en JPEG sur fond blanc (le PDF n'embarque que du JPEG).
        $logo = \FCP\Horizon\Application\Programs::logoPath($b['logo']);
        $jpg = '';
        if ($logo !== '') {
            $info = @getimagesize($logo);
            if (($info[2] ?? 0) === IMAGETYPE_JPEG) {
                $jpg = $logo;
            } elseif (function_exists('imagecreatefromstring') && ($src = @imagecreatefromstring((string) file_get_contents($logo))) !== false) {
                $w = imagesx($src);
                $h = imagesy($src);
                $dst = imagecreatetruecolor($w, $h);
                imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
                imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
                $jpg = wp_tempnam('fcp-logo') ?: '';
                if ($jpg !== '') {
                    imagejpeg($dst, $jpg, 92);
                }
            }
        }
        if ($jpg !== '' && ($i = @getimagesize($jpg)) !== false) {
            $sc = max(50, min(200, (int) ($b['scale'] ?? 100))) / 100;
            $lh = 90.0 * $sc;
            $lw = $lh * $i[0] / max(1, $i[1]);
            if ($lw > 360 * $sc) {
                $lw = min(600, 360 * $sc);
                $lh = $lw * $i[1] / max(1, $i[0]);
            }
            $p->jpeg($jpg, ($W - $lw) / 2, $H - 60 - $lh, $lw, $lh);
            $ruleY = min($H - 185, $H - 60 - $lh - 22);
        } else {
            $p->center($H - 130, $b['name'], 34, 'T', $pri, 1.5);
        }
        $ruleY ??= $H - 185;
        $p->line($W / 2 - 90, $ruleY, $W / 2 + 90, $ruleY, $acc, 3);
        $lines = array_slice(array_values(array_filter(array_map('trim', preg_split('#\s*/\s*|\n#u', $name) ?: []), static fn ($l) => $l !== '')) ?: [$name], 0, 2);
        $size = 76.0;
        foreach ($lines as $l) {
            $size = min($size, 720 / max(1, \FCP\Horizon\Support\SimplePdf::width($l, 1, 'TB')));
        }
        $first = min(count($lines) === 2 ? 255.0 : 205.0, $ruleY - 40 - $size * 0.75);
        $p->center($first, $lines[0], $size, 'TB', $pri);
        if (count($lines) === 2) {
            $p->center($first - $size * 1.08, $lines[1], $size, 'TB', $pri);
        }
        return $p->output();
    }

    /** Objet oublié : POST { r, s, step: found | not_found | returned }. */
    public function lost(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        $step = (string) $request->get_param('step');
        if (!$this->authorized($ref, (string) $request->get_param('s')) || !in_array($step, ['found', 'not_found', 'returned'], true)) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        try {
            $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
            $state = (string) ($row['details']['flexible_json']['lost']['state'] ?? '');
            $ok = $row !== null && (($step !== 'returned' && $state === 'requested') || ($step === 'returned' && $state === 'paid'));
            if (!$ok) {
                return $this->out(['ok' => false, 'message' => 'Cette demande a déjà été traitée.'], 409);
            }
            $lost = new \FCP\Horizon\Application\LostItem($this->config);
            if ($step === 'returned') {
                $lost->returned($row);
            } else {
                $lost->answer($row, $step === 'found');
            }
        } catch (\Throwable $e) {
            Logger::error('Objet oublié : réponse du chauffeur impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible. Réessayez.'], 503);
        }
        return $this->out(['ok' => true], 200);
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $code): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $code);
        $r->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $r->header('X-Robots-Tag', 'noindex');
        return $r;
    }
}
