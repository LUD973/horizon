<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Domain\VehicleRange;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Domain\Pricing\PriceModifiers;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Chauffeurs en service et dispatch automatique.
 *
 * - Le chauffeur se met « en service » dans son application ; sa position (application ouverte) apparaît sur la Carte.
 * - Toute course confirmée des 24 h à venir, sans chauffeur, est proposée automatiquement aux chauffeurs en service,
 *   un par un, le plus proche d'abord : 2 minutes pour accepter, sinon le suivant.
 * - Au bout de 5 tentatives sans chauffeur, la course passe en alerte et la Maison est prévenue par e-mail.
 * - Dès qu'un chauffeur accepte, la course est à lui : plus personne ne peut l'accepter.
 * - Gamme (16 décembre 2026) : la course va d'abord aux véhicules de la gamme réservée ; en secours seulement,
 *   à la gamme juste au-dessus (Confort → Business, Business → Van) ; jamais une gamme en dessous.
 *   Le chauffeur préféré du client suit la même règle. Un véhicule trop ancien pour la gamme n'est pas sollicité.
 * - La Maison peut aussi lancer (ou arrêter) la recherche elle-même, sur n'importe quelle course.
 *
 * État dans enquiry_details.flexible_json.auto : state (offering|failed|done|stopped), attempt, tried[], offer{driver,until}, log[].
 */
final class AutoDispatch
{
    public const MAX_ATTEMPTS = 5;
    public const OFFER_SECONDS = 120;
    public const WINDOW_MINUTES = 1440;
    private const LIVE = 'fcp_driver_live';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_filter('cron_schedules', static function (array $s): array {
            $s['fcp_minute'] = ['interval' => 60, 'display' => 'Chaque minute (FCP)'];
            return $s;
        });
        add_action('init', static function (): void {
            if (!wp_next_scheduled('fcp_horizon_autodispatch')) {
                wp_schedule_event(time() + 60, 'fcp_minute', 'fcp_horizon_autodispatch');
            }
        });
        add_action('fcp_horizon_autodispatch', function (): void {
            $this->tick(true);
        });
        add_action('fcp_enquiry_status', function (string $ref, string $to): void {
            if ($to === 'accepted') {
                $this->tick(true);
            }
        }, 30, 2);
        // Position de la course : suivie dès « Partir », arrêtée à la dépose (application, Console ou WordPress).
        add_action('fcp_ride_status', function (string $ref, string $status): void {
            if ($status === 'done') {
                self::endRide($ref);
                return;
            }
            try {
                $row = $this->repo()->byReference($ref);
                $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
                $driver = (string) ($flex['dispatch']['driver_id'] ?? '');
                if ($driver !== '' && RideStatus::tracks(is_array($flex['ride'] ?? null) ? $flex['ride'] : null, time())) {
                    self::setRide($driver, $ref);
                }
            } catch (\Throwable $e) {
                Logger::error('Suivi de position non démarré', ['ref' => $ref, 'error' => $e->getMessage()]);
            }
        }, 10, 2);
    }

    /* ---------- Chauffeurs en service ---------- */

    /** @return array<string,array{on:bool,lat:?float,lng:?float,acc:?int,at:int,since:int}> */
    public static function live(): array
    {
        $v = get_option(self::LIVE, []);
        $v = is_array($v) ? $v : [];
        foreach ($v as $id => $s) { // hors service automatique après 12 h sans signe de vie
            if ((!empty($s['on']) || !empty($s['ride'])) && (int) ($s['at'] ?? 0) < time() - 12 * 3600) {
                $v[$id]['on'] = false;
                $v[$id]['ride'] = '';
                $v[$id]['lat'] = $v[$id]['lng'] = null;
            }
        }
        return $v;
    }

    /** Course suivie en ce moment pour ce chauffeur ('' = aucune). Distinct de « en service » : n'ouvre pas aux nouvelles courses. */
    public static function setRide(string $driverId, string $ref): void
    {
        $all = self::live();
        if ((string) ($all[$driverId]['ride'] ?? '') === $ref) {
            return;
        }
        if ($ref !== '') { // course réattribuée : l'ancien chauffeur n'est plus suivi
            foreach ($all as $id => $s) {
                if (($s['ride'] ?? '') === $ref) {
                    $all[$id] = self::stopped($s);
                }
            }
        }
        $cur = $all[$driverId] ?? ['on' => false, 'lat' => null, 'lng' => null, 'acc' => null, 'at' => 0, 'since' => 0];
        if ($ref === '') {
            $cur = self::stopped($cur);
        } else {
            $cur['ride'] = $ref;
            $cur['at'] = time();
        }
        $all[$driverId] = $cur;
        update_option(self::LIVE, $all, false);
        \FCP\Horizon\Support\Live::console();
    }

    /** Fin de course : le suivi s'arrête et la position est effacée (sauf chauffeur en service). */
    public static function endRide(string $ref): void
    {
        $driver = self::driverOnRide($ref);
        if ($driver !== '') {
            self::setRide($driver, '');
        }
    }

    public static function driverOnRide(string $ref): string
    {
        foreach (self::live() as $id => $s) {
            if ($ref !== '' && ($s['ride'] ?? '') === $ref) {
                return (string) $id;
            }
        }
        return '';
    }

    /** @param array<string,mixed> $s @return array<string,mixed> */
    private static function stopped(array $s): array
    {
        $s['ride'] = '';
        if (empty($s['on'])) {
            $s['lat'] = $s['lng'] = null;
            $s['geo'] = '';
        }
        return $s;
    }

    /**
     * @param string|null $geo état de la localisation du téléphone : '' (reçue), 'denied' (bloquée), 'weak' (signal absent)
     * @return array{on:bool,lat:?float,lng:?float,acc:?int,at:int,since:int}
     */
    public static function setLive(string $driverId, ?bool $on, ?float $lat, ?float $lng, ?int $acc, ?string $geo = null): array
    {
        $all = self::live();
        $cur = $all[$driverId] ?? ['on' => false, 'lat' => null, 'lng' => null, 'acc' => null, 'at' => 0, 'since' => 0];
        if ($on !== null && $on !== (bool) $cur['on']) {
            \FCP\Horizon\Support\Live::console(); // en service / hors service : la carte se met à jour aussitôt
            $cur['on'] = $on;
            $cur['since'] = time();
        }
        if ($lat !== null && $lng !== null && $lat > -90 && $lat < 90 && $lng > -180 && $lng < 180) {
            $cur['lat'] = round($lat, 5);
            $cur['lng'] = round($lng, 5);
            $cur['acc'] = $acc;
            $cur['pos_at'] = time();
            $cur['geo'] = '';
        } elseif ($geo !== null && in_array($geo, ['denied', 'weak'], true)) {
            if ($geo !== ($cur['geo'] ?? '')) {
                \FCP\Horizon\Support\Live::console();
            }
            $cur['geo'] = $geo;
        }
        $cur['at'] = time();
        if (!$cur['on'] && empty($cur['ride'])) {
            $cur['lat'] = $cur['lng'] = null; // ni en service ni en course : la position n'est pas gardée
            $cur['geo'] = '';
        }
        $all[$driverId] = $cur;
        update_option(self::LIVE, $all, false);
        return $cur;
    }

    /** Pour la Console : chauffeurs en service ou en course, avec leur position. @return array<int,array<string,mixed>> */
    public static function liveForConsole(): array
    {
        $out = [];
        $live = self::live();
        foreach (Chauffeurs::all() as $c) {
            $s = $live[$c['id']] ?? null;
            if ($s === null || (empty($s['on']) && empty($s['ride']))) {
                continue;
            }
            $out[] = [
                'on' => !empty($s['on']), 'ride' => (string) ($s['ride'] ?? ''), 'geo' => (string) ($s['geo'] ?? ''),
                'id' => $c['id'], 'name' => $c['name'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'],
                'lat' => $s['lat'], 'lng' => $s['lng'], 'since' => (int) $s['since'], 'seen' => (int) $s['at'], 'pos' => (int) ($s['pos_at'] ?? 0),
            ];
        }
        return $out;
    }

    /* ---------- Moteur ---------- */

    /** @param bool $force sans attendre (chauffeur qui décline, recherche lancée par la Maison, passage en service) */
    public function tick(bool $force = false): void
    {
        if (get_transient('fcp_ad_lock') || (!$force && get_transient('fcp_ad_recent'))) {
            return;
        }
        set_transient('fcp_ad_lock', 1, 20);
        set_transient('fcp_ad_recent', 1, 25);
        try {
            $repo = $this->repo();
            $rows = $repo->between(wp_date('Y-m-d', time() - DAY_IN_SECONDS), wp_date('Y-m-d', time() + 2 * DAY_IN_SECONDS));
            foreach ($rows as $row) {
                $this->step($row);
            }
        } catch (\Throwable $e) {
            Logger::error('Dispatch automatique interrompu', ['error' => $e->getMessage()]);
        } finally {
            delete_transient('fcp_ad_lock');
        }
    }

    /** @param array<string,mixed> $row */
    private function step(array $row): void
    {
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $auto = is_array($flex['auto'] ?? null) ? $flex['auto'] : null;
        if (!empty($flex['dispatch']) || !in_array((string) $row['status'], ['accepted', 'mission'], true) || !empty($flex['console']['pending'])
            || (($flex['open']['state'] ?? '') === 'claimed')) {
            if ($auto !== null && ($auto['state'] ?? '') === 'offering') {
                $auto['state'] = 'done';
                $auto['offer'] = null;
                $this->save($row, $auto);
            }
            return;
        }
        $mins = PriceModifiers::minutesUntil((string) ($d['service_date'] ?? ''), (string) ($d['service_time'] ?? ''));
        if ($mins === null || $mins < -30) {
            return; // course passée
        }
        $manual = $auto !== null && !empty($auto['manual']);
        $pref = self::preferredOf($row);
        if ($auto === null) {
            if ($mins > self::WINDOW_MINUTES) {
                // Au-delà de 24 h : seul le chauffeur préféré du client est sollicité tout de suite (jusqu'à 7 jours avant).
                if ($pref === null || $mins > 7 * 1440) {
                    return; // sinon la Maison affecte elle-même
                }
                $auto = ['state' => 'offering', 'attempt' => 0, 'tried' => [], 'offer' => null, 'log' => [], 'manual' => false, 'prefOnly' => true, 'started' => time()];
                $auto['log'][] = ['at' => time(), 'txt' => 'Proposée d’abord au chauffeur préféré du client'];
            } else {
                $auto = ['state' => 'offering', 'attempt' => 0, 'tried' => [], 'offer' => null, 'log' => [], 'manual' => false, 'started' => time()];
                $auto['log'][] = ['at' => time(), 'txt' => 'Recherche automatique lancée'];
            }
        }
        if (($auto['state'] ?? '') === 'pref_wait') {
            if ($mins > self::WINDOW_MINUTES) {
                return; // le chauffeur préféré n'a pas pris la course : la recherche générale commencera à J-1
            }
            $auto['state'] = 'offering';
            $auto['prefOnly'] = false;
            $auto['log'][] = ['at' => time(), 'txt' => 'Recherche automatique lancée'];
        }
        if (($auto['state'] ?? '') !== 'offering') {
            return;
        }
        $offer = is_array($auto['offer'] ?? null) ? $auto['offer'] : null;
        if ($offer !== null && (int) $offer['until'] > time()) {
            if (!empty($offer['driver'])) {
                return; // proposition en cours
            }
            $probe = $auto;
            if ($this->candidate($row, $flex, $probe) === null) {
                return; // toujours personne en service : on attend la fin de la tentative
            }
            $auto['attempt'] = max(0, (int) $auto['attempt'] - 1); // un chauffeur vient de se mettre en service : la tentative d'attente ne compte pas
        }
        if ($offer !== null && !empty($offer['driver'])) {
            $auto['log'][] = ['at' => time(), 'txt' => 'Pas de réponse de ' . $this->name((string) $offer['driver'])];
        }
        $auto['offer'] = null;
        if (!empty($auto['prefOnly']) && in_array($pref['id'] ?? '', $auto['tried'] ?? [], true) && $mins > self::WINDOW_MINUTES) {
            $auto['state'] = 'pref_wait';
            $auto['log'][] = ['at' => time(), 'txt' => 'Le chauffeur préféré n’a pas pris la course : recherche générale 24 h avant'];
            $this->save($row, $auto);
            return;
        }
        if ((int) $auto['attempt'] >= self::MAX_ATTEMPTS) {
            $auto['state'] = 'failed';
            $auto['log'][] = ['at' => time(), 'txt' => 'Aucun chauffeur après ' . self::MAX_ATTEMPTS . ' tentatives : la Maison est prévenue'];
            $this->save($row, $auto);
            $this->alertMaison($row);
            return;
        }
        $auto['attempt'] = (int) $auto['attempt'] + 1;
        $next = $this->candidate($row, $flex, $auto);
        if ($next === null) {
            $auto['offer'] = ['driver' => '', 'until' => time() + self::OFFER_SECONDS];
            $auto['log'][] = ['at' => time(), 'txt' => 'Tentative ' . $auto['attempt'] . ' : aucun chauffeur en service disponible'];
            $this->save($row, $auto);
            return;
        }
        $isPref = !empty($next['pref']);
        // Le chauffeur préféré n'est pas forcément en service : il a plus de temps pour répondre.
        $wait = $isPref ? ($mins > self::WINDOW_MINUTES ? 1800 : 300) : self::OFFER_SECONDS;
        $auto['offer'] = ['driver' => $next['id'], 'until' => time() + $wait, 'pref' => $isPref];
        \FCP\Horizon\Support\Live::driver((string) $next['id']); // la proposition s'affiche aussitôt dans son application
        $auto['tried'] = array_values(array_unique(array_merge($auto['tried'] ?? [], [$next['id']])));
        $auto['log'][] = ['at' => time(), 'txt' => 'Tentative ' . $auto['attempt'] . ' : proposée à ' . $next['name'] . ($isPref ? ' (chauffeur préféré du client)' : '')
            . (!empty($next['up']) ? ' (surclassement en ' . VehicleRange::label((string) $next['up']) . ', personne de disponible dans la gamme réservée)' : '')
            . ($next['km'] !== null ? ' (' . $next['km'] . ' km)' : '')];
        if (!empty($next['up'])) {
            $auto['upgrade'] = (string) $next['up'];
        }
        if ($manual && $mins < 0) {
            $auto['log'][] = ['at' => time(), 'txt' => 'Attention : l’heure de prise en charge est déjà passée'];
        }
        $this->save($row, $auto);
        $c = Chauffeurs::find($next['id']);
        if ($c !== null) {
            (new PushNotifier($this->config))->notify('d:' . $c['id'], [
                'title' => $isPref ? 'Un client vous demande · course proposée' : 'Course proposée · répondez sous 2 min',
                'body'  => $this->summary($row),
                'url'   => DriverController::appLink($c) . '&offre=' . rawurlencode((string) $row['public_reference']),
                'tag'   => 'offer-' . $row['public_reference'],
                'ring'  => true,
                'ref'   => (string) $row['public_reference'],
            ], $wait);
        }
    }

    /** @return array{id:string,name:string}|null chauffeur préféré du passager (Mon espace), s'il est actif */
    public static function preferredOf(array $row): ?array
    {
        $id = (string) ($row['contact']['portal_preferences']['driver'] ?? '');
        $c = $id !== '' ? Chauffeurs::find($id) : null;
        return $c !== null && $c['active'] && DriverDossier::check($c['dossier'])['state'] !== 'blocked'
            && DriverQuality::blockReason(Config::fromEnvironment(), $c['id']) === '' ? ['id' => $c['id'], 'name' => $c['name']] : null;
    }

    /**
     * Chauffeur suivant : en service, actif, dossier en règle, libre à cette heure ; le plus proche d'abord,
     * en priorité ceux qui n'ont pas encore été sollicités pour cette course.
     *
     * @return array{id:string,name:string,km:?int}|null
     */
    private function candidate(array $row, array $flex, array &$auto): ?array
    {
        $live = self::live();
        $d = $row['details'] ?? [];
        $pick = $this->pickupLl($row, $flex, $auto);
        $busy = $this->busyDrivers((string) ($d['service_date'] ?? ''), (string) ($d['service_time'] ?? ''), (string) $row['public_reference']);
        $declined = is_array($auto['declined'] ?? null) ? $auto['declined'] : [];
        foreach (is_array($flex['declined'] ?? null) ? $flex['declined'] : [] as $dx) { // a refusé cette course après affectation
            $declined[] = (string) ($dx['driver'] ?? '');
        }
        $rideTier = is_string($flex['range'] ?? null) ? $flex['range'] : '';
        $pref = self::preferredOf($row);
        $prefFit = $pref !== null ? self::fitFor(Chauffeurs::find($pref['id']), $rideTier) : '';
        if ($pref !== null && $prefFit !== '' && !in_array($pref['id'], $auto['tried'] ?? [], true) && !in_array($pref['id'], $declined, true) && !in_array($pref['id'], $busy, true)) {
            return ['id' => $pref['id'], 'name' => $pref['name'], 'km' => null, 'pref' => true, 'up' => $prefFit === 'up' ? VehicleRange::of(Chauffeurs::find($pref['id']) ?? []) : ''];
        }
        if (!empty($auto['prefOnly'])) {
            return null; // au-delà de 24 h : personne d'autre pour l'instant
        }
        $list = [];
        $compliance = (new DriverQuality($this->config))->complianceMap(); // suspendu ou charte non signée après échéance : pas de nouvelle mission
        foreach (Chauffeurs::all() as $c) {
            $s = $live[$c['id']] ?? null;
            if ($s === null || empty($s['on']) || !$c['active'] || in_array($c['id'], $busy, true) || in_array($c['id'], $declined, true)
                || DriverDossier::check($c['dossier'])['state'] === 'blocked' || (isset($compliance[$c['id']]) && !$compliance[$c['id']]['ok'])) {
                continue;
            }
            $fit = self::fitFor($c, $rideTier);
            if ($fit === '') {
                continue; // gamme inférieure, autre gamme, ou véhicule trop ancien pour cette gamme
            }
            $km = ($pick !== null && $s['lat'] !== null) ? (int) round(PriceCalculator::hav($pick, [(float) $s['lat'], (float) $s['lng']])) : null;
            $list[] = ['id' => $c['id'], 'name' => $c['name'], 'km' => $km, 'tried' => in_array($c['id'], $auto['tried'] ?? [], true),
                'up' => $fit === 'up' ? VehicleRange::of($c) : ''];
        }
        if ($list === []) {
            return null;
        }
        // La gamme réservée d'abord ; la gamme au-dessus seulement si aucun chauffeur de la gamme n'est disponible.
        if (array_filter($list, static fn ($x) => $x['up'] === '') !== []) {
            $list = array_values(array_filter($list, static fn ($x) => $x['up'] === ''));
        }
        usort($list, static fn ($a, $b) => [$a['tried'], $a['km'] ?? 9999] <=> [$b['tried'], $b['km'] ?? 9999]);
        return $list[0];
    }

    /**
     * Le véhicule de ce chauffeur convient-il à la gamme réservée ? 'exact', 'up' (secours, une gamme au-dessus) ou ''.
     * Gamme inconnue (modèle non reconnu, gamme non choisie dans la Console) : pas sollicité pour une course de la grille.
     *
     * @param array<string,mixed>|null $c
     */
    public static function fitFor(?array $c, string $rideTier): string
    {
        if ($c === null) {
            return '';
        }
        $fit = VehicleRange::fit(VehicleRange::of($c), $rideTier);
        if ($fit === '' || !isset(VehicleRange::LABELS[$rideTier])) {
            return $fit;
        }
        // Année minimale de la gamme assurée (Confort : 2023 ; autres : 2020). Année inconnue : pas de blocage.
        $driverTier = $fit === 'up' ? VehicleRange::of($c) : $rideTier;
        $y = (int) ($c['year'] ?? 0);
        $min = \FCP\Horizon\Console\Finance::MIN_YEAR[$driverTier] ?? 2020;
        return $y > 0 && $y < $min ? '' : $fit;
    }

    /** Une course à $start occupe-t-elle encore (ou déjà) le chauffeur à $t ? 90 min de marge, et toute la durée d'une mise à disposition. */
    public static function overlaps(int $t, int $start, float $hours): bool
    {
        return $t > $start - 90 && $t < $start + 90 + (int) round($hours * 60);
    }

    /** @return array<int,string> chauffeurs déjà pris autour de cette course, ou gardés en réserve sur un événement ce jour-là */
    private function busyDrivers(string $date, string $time, string $ref): array
    {
        $t = PriceModifiers::minutesUntil($date, $time);
        if ($t === null) {
            return [];
        }
        $out = Programs::reservedOn($date);
        foreach ($this->repo()->between(wp_date('Y-m-d', time() - DAY_IN_SECONDS), wp_date('Y-m-d', time() + 2 * DAY_IN_SECONDS)) as $r) {
            $f = $r['details']['flexible_json'] ?? [];
            $id = (string) ($f['dispatch']['driver_id'] ?? '');
            if ($id === '' || (string) $r['public_reference'] === $ref || in_array((string) $r['status'], ['rejected', 'expired', 'closed'], true)) {
                continue;
            }
            $o = PriceModifiers::minutesUntil((string) ($r['details']['service_date'] ?? ''), (string) ($r['details']['service_time'] ?? ''));
            if ($o !== null && self::overlaps((int) $t, (int) $o, (float) ($f['hours'] ?? 0))) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /** @return array{0:float,1:float}|null position du lieu de prise en charge (géocodée une fois, gardée dans auto.ll) */
    private function pickupLl(array $row, array $flex, array &$auto): ?array
    {
        if (is_array($auto['ll'] ?? null)) {
            return $auto['ll'];
        }
        if (array_key_exists('ll', $auto)) {
            return null;
        }
        $origin = (string) ($row['details']['origin'] ?? '');
        $ll = PriceCalculator::llOf($origin, null);
        if ($ll === null && mb_strlen($origin) >= 3) {
            $res = wp_remote_get('https://data.geopf.fr/geocodage/search?limit=1&q=' . rawurlencode($origin), ['timeout' => 5]);
            $j = is_wp_error($res) ? null : json_decode((string) wp_remote_retrieve_body($res), true);
            $c = $j['features'][0]['geometry']['coordinates'] ?? null;
            if (is_array($c) && count($c) === 2) {
                $ll = [(float) $c[1], (float) $c[0]];
            }
        }
        $auto['ll'] = $ll;
        return $ll;
    }

    /* ---------- Réponse du chauffeur ---------- */

    /**
     * @return array{ok:bool,message:string}
     */
    public function answer(string $ref, string $driverId, bool $accept): array
    {
        $repo = $this->repo();
        $row = $repo->byReference($ref);
        if ($row === null) {
            return ['ok' => false, 'message' => 'Course introuvable.'];
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $auto = is_array($flex['auto'] ?? null) ? $flex['auto'] : null;
        $offer = $auto['offer'] ?? null;
        $before = $flex;
        // Déjà confiée, ou réservée par un partenaire WhatsApp en attente de confirmation.
        if (!empty($flex['dispatch']) || ($accept && ($flex['open']['state'] ?? '') === 'claimed')) {
            return ['ok' => false, 'message' => 'Cette course a déjà été confiée à un autre chauffeur.'];
        }
        if ($auto === null || ($auto['state'] ?? '') !== 'offering' || !is_array($offer) || ($offer['driver'] ?? '') !== $driverId || (int) $offer['until'] < time() - 15) {
            return ['ok' => false, 'message' => 'Le délai pour répondre est passé : la course a été proposée à un autre chauffeur.'];
        }
        $c = Chauffeurs::find($driverId);
        if ($c === null) {
            return ['ok' => false, 'message' => 'Chauffeur introuvable.'];
        }
        $auto['offer'] = null;
        if (!$accept) {
            $auto['declined'] = array_values(array_unique(array_merge($auto['declined'] ?? [], [$driverId])));
            $auto['log'][] = ['at' => time(), 'txt' => $c['name'] . ' a décliné'];
            $this->save($row, $auto);
            $this->tick(true);
            return ['ok' => true, 'message' => 'C’est noté. La course est proposée à un autre chauffeur.'];
        }
        $auto['state'] = 'done';
        $auto['log'][] = ['at' => time(), 'txt' => 'Acceptée par ' . $c['name']];
        $d = $row['details'];
        $flex['auto'] = $auto;
        $flex['dispatch'] = [
            'driver_id' => $c['id'], 'name' => $c['name'], 'phone' => $c['phone'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'],
            'assigned_at' => gmdate('c'), 'assigned_by' => 'Dispatch automatique', 'accepted_at' => gmdate('c'),
        ];
        $rideTier = is_string($flex['range'] ?? null) ? $flex['range'] : '';
        if (self::fitFor($c, $rideTier) === 'up') {
            // Surclassement de secours : le client reçoit mieux, au prix de sa gamme ; noté pour la Console.
            $flex['dispatch']['upgrade'] = ['from' => $rideTier, 'to' => VehicleRange::of($c)];
            $auto['log'][] = ['at' => time(), 'txt' => 'Surclassement ' . VehicleRange::label($rideTier) . ' → ' . VehicleRange::label(VehicleRange::of($c)) . ' (au prix de la gamme réservée)'];
            $flex['auto'] = $auto;
        }
        if (is_array($flex['open'] ?? null)) {
            $flex['open']['state'] = 'closed'; // le lien partagé sur WhatsApp affiche aussitôt « déjà prise »
        }
        if (!\FCP\Horizon\Data\RideLock::take(new SupabaseClient($this->config), (string) $d['id'], $before, $flex)) {
            return ['ok' => false, 'message' => 'Cette course a déjà été confiée à un autre chauffeur.'];
        }
        // Le chauffeur vient d'accepter : pas de seconde sonnerie « nouvelle course ».
        set_transient('fcp_pdrv_' . md5($ref . '|' . $c['id'] . '|' . ($d['service_date'] ?? '') . ($d['service_time'] ?? '')), 1, 30 * DAY_IN_SECONDS);
        do_action('fcp_dispatch', $ref);
        return ['ok' => true, 'message' => 'La course est à vous. Elle apparaît dans vos missions.'];
    }

    /** Propositions en attente pour ce chauffeur (affichées dans son application). @return array<int,array<string,mixed>> */
    public function offersFor(string $driverId): array
    {
        $out = [];
        foreach ($this->repo()->between(wp_date('Y-m-d', time() - DAY_IN_SECONDS), wp_date('Y-m-d', time() + 2 * DAY_IN_SECONDS)) as $row) {
            $f = $row['details']['flexible_json'] ?? [];
            $o = $f['auto']['offer'] ?? null;
            if (empty($f['dispatch']) && ($f['auto']['state'] ?? '') === 'offering' && is_array($o) && ($o['driver'] ?? '') === $driverId && (int) $o['until'] > time()) {
                $m = DriverController::mission($row);
                // Avant d'accepter : le trajet et la rémunération, rien de personnel sur le passager.
                $out[] = [
                    'reference' => $m['reference'], 'date' => $m['date'], 'time' => $m['time'], 'origin' => $m['origin'], 'destination' => $m['destination'],
                    'passengers' => $m['passengers'], 'luggage' => $m['luggage'], 'range' => $m['range'], 'sub' => $m['sub'], 'hours' => $m['hours'],
                    'note' => $m['note'], 'pay' => $m['pay'], 'bonus' => $m['bonus'], 'left' => max(0, (int) $o['until'] - time()), 'preferred' => !empty($o['pref']),
                ];
            }
        }
        return $out;
    }

    /** Lancer ou arrêter la recherche depuis la Console (n'importe quelle course, même au-delà de 24 h). */
    public function control(string $ref, bool $start): ?array
    {
        $row = $this->repo()->byReference($ref);
        if ($row === null) {
            return null;
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $auto = is_array($flex['auto'] ?? null) ? $flex['auto'] : ['log' => []];
        $log = is_array($auto['log'] ?? null) ? $auto['log'] : [];
        if ($start) {
            $log[] = ['at' => time(), 'txt' => 'Recherche lancée par la Maison'];
            $auto = ['state' => 'offering', 'attempt' => 0, 'tried' => [], 'declined' => [], 'offer' => null, 'log' => $log, 'manual' => true, 'started' => time()];
        } else {
            $log[] = ['at' => time(), 'txt' => 'Recherche arrêtée par la Maison'];
            $auto['state'] = 'stopped';
            $auto['offer'] = null;
            $auto['log'] = $log;
        }
        $this->save($row, $auto);
        if ($start) {
            $this->tick(true);
        }
        return $this->repo()->byReference($ref);
    }

    /** Résumé pour la Console. @return array<string,mixed>|null */
    public static function present(array $flex): ?array
    {
        $a = $flex['auto'] ?? null;
        if (!is_array($a)) {
            return null;
        }
        $o = $a['offer'] ?? null;
        return [
            'state'   => (string) ($a['state'] ?? ''),
            'attempt' => (int) ($a['attempt'] ?? 0),
            'max'     => self::MAX_ATTEMPTS,
            'offer'   => is_array($o) && !empty($o['driver']) && (int) $o['until'] > time() ? ['driver' => (string) $o['driver'], 'left' => (int) $o['until'] - time(), 'pref' => !empty($o['pref'])] : null,
            'log'     => array_slice(array_map(static fn ($l) => ['at' => wp_date('H:i', (int) $l['at']), 'txt' => (string) $l['txt']], is_array($a['log'] ?? null) ? $a['log'] : []), -8),
        ];
    }

    /* ---------- Outils ---------- */

    private function save(array $row, array $auto): void
    {
        $fresh = $this->repo()->byReference((string) $row['public_reference']);
        if ($fresh === null || empty($fresh['details']['id'])) {
            return;
        }
        $flex = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
        $auto['log'] = array_slice($auto['log'] ?? [], -30);
        $flex['auto'] = $auto;
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $flex]);
    }

    private function summary(array $row): string
    {
        $m = DriverController::mission($row);
        $place = static fn ($p) => trim((string) preg_split('/,| — /', (string) $p)[0]);
        $when = $m['date'] === wp_date('Y-m-d') ? 'Aujourd’hui' : ($m['date'] === wp_date('Y-m-d', time() + DAY_IN_SECONDS) ? 'Demain' : $m['date']);
        return $when . ' ' . $m['time'] . ' · ' . $place($m['origin']) . ($m['destination'] ? ' → ' . $place($m['destination']) : '')
            . ($m['pay'] !== null ? ' · Pour vous : ' . number_format((float) $m['pay'], 0, ',', ' ') . ' €' . ($m['bonus'] > 0 ? ' (prime incluse)' : '') : '');
    }

    private function name(string $id): string
    {
        $c = Chauffeurs::find($id);
        return $c ? $c['name'] : 'un chauffeur';
    }

    private function alertMaison(array $row): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $ref = (string) $row['public_reference'];
            $txt = 'Aucun chauffeur en service n’a accepté la course ' . $ref . ' après ' . self::MAX_ATTEMPTS . ' tentatives.' . "\n" . $this->summary($row)
                . "\nOuvrez la Console pour l’affecter vous-même ou relancer la recherche : " . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Course sans chauffeur · ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte course sans chauffeur non envoyée', ['error' => $e->getMessage()]);
        }
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }
}
