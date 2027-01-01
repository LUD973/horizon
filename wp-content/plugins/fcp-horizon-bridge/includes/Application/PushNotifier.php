<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\WebPush;

/**
 * Notifications sur le téléphone (applications installées Chauffeur et Mon espace).
 *
 * Chauffeur : « Nouvelle course » qui sonne et vibre dès qu'une course lui est confiée ; « Course retirée » s'il est remplacé.
 * Client    : chaque étape de son trajet — confirmée, chauffeur attribué, en route, sur place, à bord, arrivé.
 *
 * Abonnements gardés dans l'option `fcp_push_subs` : 'd:<chauffeur>' et 'c:<contact>' → liste d'appareils.
 * Une notification ne bloque jamais l'action de l'équipe ou du chauffeur : toute erreur est journalisée et ignorée.
 */
final class PushNotifier
{
    private const OPTION = 'fcp_push_subs';
    private const MAX_DEVICES = 6;
    private const DAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
    private const MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'serveWorker'], 0);
        add_action('fcp_dispatch', function (string $ref): void {
            $this->driverAssigned($ref);
        }, 20, 1);
        add_action('fcp_unassign', function (string $ref, string $driverId): void {
            $this->driverRemoved($ref, $driverId);
        }, 10, 2);
        add_action('fcp_ride_status', function (string $ref, string $status): void {
            $this->rideStep($ref, $status);
        }, 20, 2);
    }

    /* ---------- Abonnements ---------- */

    /** @param array<string,mixed> $sub objet PushSubscription du navigateur */
    public static function subscribe(string $key, array $sub): bool
    {
        $endpoint = (string) ($sub['endpoint'] ?? '');
        $p = (string) ($sub['keys']['p256dh'] ?? '');
        $a = (string) ($sub['keys']['auth'] ?? '');
        if (!preg_match('#^https://[^\s]{10,800}$#', $endpoint) || strlen(WebPush::unb64u($p)) !== 65 || strlen(WebPush::unb64u($a)) < 16) {
            return false;
        }
        $all = self::all();
        foreach ($all as $k => $list) { // un appareil n'appartient qu'à une personne
            $all[$k] = array_values(array_filter($list, static fn ($s) => $s['endpoint'] !== $endpoint));
        }
        $list = $all[$key] ?? [];
        $list[] = ['endpoint' => $endpoint, 'keys' => ['p256dh' => $p, 'auth' => $a], 'at' => time()];
        $all[$key] = array_slice($list, -self::MAX_DEVICES);
        self::save($all);
        return true;
    }

    public static function unsubscribe(string $endpoint): void
    {
        $all = self::all();
        foreach ($all as $k => $list) {
            $all[$k] = array_values(array_filter($list, static fn ($s) => $s['endpoint'] !== $endpoint));
        }
        self::save($all);
    }

    public static function devices(string $key): int
    {
        return count(self::all()[$key] ?? []);
    }

    /** @return array<string,array<int,array<string,mixed>>> */
    private static function all(): array
    {
        $v = get_option(self::OPTION, []);
        return is_array($v) ? $v : [];
    }

    /** @param array<string,array<int,array<string,mixed>>> $all */
    private static function save(array $all): void
    {
        update_option(self::OPTION, array_filter($all), false);
    }

    /**
     * Envoie à tous les appareils d'une personne ; retire ceux qui ont expiré.
     *
     * @param array<string,mixed> $msg title, body, url, tag, ring
     * @return int nombre d'appareils atteints
     */
    public function notify(string $key, array $msg, int $ttl = 3600, string $endpoint = ''): int
    {
        $subs = self::all()[$key] ?? [];
        $ok = 0;
        $dead = [];
        $subject = 'mailto:' . ($this->config->get('FCP_MAIL_FROM') !== '' ? $this->config->get('FCP_MAIL_FROM') : (string) get_option('admin_email'));
        foreach ($subs as $s) {
            if ($endpoint !== '' && $s['endpoint'] !== $endpoint) {
                continue;
            }
            try {
                $code = WebPush::send($s, $msg, $subject, $ttl);
            } catch (\Throwable $e) {
                Logger::error('Notification push impossible', ['error' => $e->getMessage()]);
                continue;
            }
            if ($code >= 200 && $code < 300) {
                $ok++;
            } elseif (in_array($code, [403, 404, 410], true)) {
                $dead[] = $s['endpoint'];
            } else {
                Logger::error('Notification push refusée', ['code' => $code]);
            }
        }
        foreach ($dead as $e) {
            self::unsubscribe($e);
        }
        return $ok;
    }

    /* ---------- Chauffeur ---------- */

    public function driverAssigned(string $ref): void
    {
        try {
            $row = $this->row($ref);
            $disp = $row ? $this->dispatch($row) : null;
            if ($row === null || $disp === null || !in_array((string) $row['status'], ['accepted', 'mission'], true)) {
                return;
            }
            $d = $row['details'] ?? [];
            if ((string) ($d['service_date'] ?? '') < wp_date('Y-m-d')) {
                return;
            }
            $id = (string) ($disp['driver_id'] ?? '');
            $once = 'fcp_pdrv_' . md5($ref . '|' . $id . '|' . ($d['service_date'] ?? '') . ($d['service_time'] ?? ''));
            $c = Chauffeurs::find($id);
            if ($c === null || get_transient($once)) {
                return;
            }
            set_transient($once, 1, 30 * DAY_IN_SECONDS);
            $en = ($c['lang'] ?? 'fr') !== 'fr'; // chauffeur non francophone : notification en anglais
            $this->notify('d:' . $id, [
                'title' => ($en ? 'New job · ' : 'Nouvelle course · ') . $this->when($d, $en),
                'body'  => $this->route($d) . $this->extra($row) . $this->pay($row, $en),
                'url'   => DriverController::appLink($c) . '&m=' . rawurlencode($ref),
                'tag'   => 'ride-' . $ref,
                'ring'  => true,
                'ref'   => $ref,
            ], DAY_IN_SECONDS);
        } catch (\Throwable $e) {
            Logger::error('Notification chauffeur non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }

    public function driverRemoved(string $ref, string $driverId): void
    {
        try {
            $c = Chauffeurs::find($driverId);
            $row = $this->row($ref);
            if ($c === null || $row === null) {
                return;
            }
            $d = $row['details'] ?? [];
            if ((string) ($d['service_date'] ?? '') < wp_date('Y-m-d')) {
                return;
            }
            delete_transient('fcp_pdrv_' . md5($ref . '|' . $driverId . '|' . ($d['service_date'] ?? '') . ($d['service_time'] ?? '')));
            $en = ($c['lang'] ?? 'fr') !== 'fr';
            $this->notify('d:' . $driverId, [
                'title' => ($en ? 'Job withdrawn · ' : 'Course retirée · ') . $this->when($d, $en),
                'body'  => $this->route($d) . ($en ? ' · The Maison has assigned it to another chauffeur.' : ' · La Maison l’a confiée à un autre chauffeur.'),
                'url'   => DriverController::appLink($c),
                'tag'   => 'ride-' . $ref,
                'ref'   => $ref,
            ], DAY_IN_SECONDS);
        } catch (\Throwable $e) {
            Logger::error('Notification chauffeur non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }

    /** Un invité écrit à son chauffeur : le téléphone le signale, sans afficher le texte sur l'écran verrouillé. @param array<string,mixed> $course */
    public function guestMessage(array $course, string $first): void
    {
        $ref = (string) ($course['public_reference'] ?? '');
        try {
            $id = (string) (($course['details']['flexible_json'] ?? [])['dispatch']['driver_id'] ?? '');
            $c = $id !== '' ? Chauffeurs::find($id) : null;
            if ($c === null) {
                return;
            }
            $en = ($c['lang'] ?? 'fr') !== 'fr';
            $this->notify('d:' . $id, [
                'title' => ($en ? 'Message from ' : 'Message de ') . ($first !== '' ? $first : ($en ? 'your passenger' : 'votre passager')),
                'body'  => $en ? 'Tap to read and reply. Never while driving.' : 'Touchez pour lire et répondre. Jamais en conduisant.',
                'url'   => DriverController::appLink($c) . '&m=' . rawurlencode($ref),
                'tag'   => 'chat-' . $ref,
                'ref'   => $ref,
            ], 1800);
        } catch (\Throwable $e) {
            Logger::error('Notification chauffeur non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }

    /* ---------- Invité d'un événement ---------- */

    /**
     * Ce que l'invité reçoit à chaque étape. null : rien à dire (confirmation interne, montée à bord).
     * @param array<string,mixed> $row @param array<string,mixed>|null $disp @return array{0:string,1:string}|null
     */
    public static function guestText(array $row, string $step, ?array $disp, bool $en): ?array
    {
        $d = $row['details'] ?? [];
        $who = (string) strtok((string) ($disp['name'] ?? ''), ' ');
        $who = $who !== '' ? $who : ($en ? 'Your chauffeur' : 'Votre chauffeur');
        $car = implode(' · ', array_filter([trim((string) ($disp['vehicle'] ?? '')), trim((string) ($disp['plate'] ?? ''))]));
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $at = implode(' · ', array_filter([$time, (string) ($d['origin'] ?? '')]));
        return match ($step) {
            'driver'   => [$en ? 'Your chauffeur: ' . $who : 'Votre chauffeur : ' . $who, implode(' · ', array_filter([$car, $at]))],
            'en_route' => [$who . ($en ? ' is on the way' : ' est en route'), ($en ? 'Pick-up: ' : 'Prise en charge : ') . $at],
            'on_site'  => [$who . ($en ? ' has arrived' : ' est sur place'), $car !== '' ? $car : $at],
            'standby'  => [$who . ($en ? ' is at your disposal' : ' est à votre disposition'), $en ? 'Message your chauffeur when you wish to leave.' : 'Écrivez-lui quand vous souhaitez repartir.'],
            'done'     => [$en ? 'Journey completed' : 'Trajet terminé', $en ? 'Thank you, and see you soon.' : 'Merci, et à bientôt.'],
            default    => null,
        };
    }

    /** @param array<string,mixed> $row @param array<string,mixed>|null $disp */
    private function guestStep(array $row, string $step, ?array $disp): void
    {
        $pg = Programs::guestOfRow($row);
        if ($pg === null) {
            return;
        }
        [$p, $g] = $pg;
        $m = self::guestText($row, $step, $disp, $g['lang'] !== 'fr');
        $ride = $row['details']['flexible_json']['ride'] ?? [];
        $mark = $step === 'driver' ? (string) ($disp['driver_id'] ?? '') : (string) ($step === 'standby' ? ($ride['standby'] ?? '') : ($ride['at'][$step] ?? ''));
        $once = 'fcp_pgst_' . md5($row['public_reference'] . '|' . $step . '|' . $mark);
        if ($m === null || get_transient($once)) {
            return;
        }
        set_transient($once, 1, 7 * DAY_IN_SECONDS);
        $this->notify('g:' . $g['token'], ['title' => $m[0], 'body' => $m[1], 'url' => Programs::guestLink($p, $g), 'icon' => Programs::iconOf($p), 'tag' => 'trip-' . $row['public_reference']], $step === 'driver' ? DAY_IN_SECONDS : 1800);
    }

    /** Le chauffeur ou la Maison a répondu : l'invité d'un événement est prévenu. @param array<string,mixed> $course */
    public function guestReply(array $course): void
    {
        try {
            $pg = Programs::guestOfRow($course);
            if ($pg === null) {
                return;
            }
            [$p, $g] = $pg;
            $en = $g['lang'] !== 'fr';
            $this->notify('g:' . $g['token'], ['title' => $en ? 'New message' : 'Nouveau message', 'body' => $en ? 'Tap to read and reply.' : 'Touchez pour lire et répondre.',
                'url' => Programs::guestLink($p, $g), 'icon' => Programs::iconOf($p), 'tag' => 'chat-' . $course['public_reference']], 1800);
        } catch (\Throwable $e) {
            Logger::error('Notification invité non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /* ---------- Client ---------- */

    public function rideStep(string $ref, string $status): void
    {
        if (!in_array($status, ['en_route', 'on_site', 'on_board', 'standby', 'done'], true)) {
            return;
        }
        try {
            $row = $this->row($ref);
            if ($row !== null) {
                $this->client($row, $status, $this->dispatch($row));
            }
        } catch (\Throwable $e) {
            Logger::error('Notification client non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @param array<string,mixed>      $row  ligne normalisée (ConsoleRepository)
     * @param array<string,mixed>|null $disp chauffeur affecté
     */
    public function client(array $row, string $step, ?array $disp): void
    {
        $ref = (string) $row['public_reference'];
        if (!empty($row['details']['flexible_json']['program'])) {
            $this->guestStep($row, $step, $disp); // invité d'un événement : sur son lien, au nom de l'agence
            return;
        }
        $once = 'fcp_pcli_' . md5($ref . '|' . $step . '|' . ($step === 'driver' ? ($disp['driver_id'] ?? '') : ''));
        if (get_transient($once)) {
            return;
        }
        $keys = array_unique(array_filter([(string) ($row['contact_id'] ?? ''), (string) ($row['booked_by_contact_id'] ?? '')]));
        if ($keys === []) {
            return;
        }
        $msg = $this->clientMessage($row, $step, $disp);
        if ($msg === null) {
            return;
        }
        set_transient($once, 1, 7 * DAY_IN_SECONDS);
        foreach ($keys as $k) {
            $this->notify('c:' . $k, $msg, $step === 'confirmed' || $step === 'driver' ? DAY_IN_SECONDS : 1800);
        }
    }

    /**
     * @param array<string,mixed>      $row
     * @param array<string,mixed>|null $disp
     * @return array<string,mixed>|null
     */
    private function clientMessage(array $row, string $step, ?array $disp): ?array
    {
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        $d = $row['details'] ?? [];
        $name = $disp ? (string) strtok((string) ($disp['name'] ?? ''), ' ') : '';
        $car = $disp ? trim((string) ($disp['vehicle'] ?? '')) : '';
        $plate = $disp ? trim((string) ($disp['plate'] ?? '')) : '';
        $who = $name !== '' ? $name : ($en ? 'Your chauffeur' : 'Votre chauffeur');
        $carTxt = trim($car . ($plate !== '' ? ' · ' . $plate : ''));
        $dest = $this->short((string) ($d['destination'] ?? ''));
        $airport = (bool) preg_match('/a[ée]roport|airport|\bcdg\b|orly|bourget|beauvais/i', (string) ($d['origin'] ?? ''));
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $m = match ($step) {
            'confirmed' => [$en ? 'Booking confirmed' : 'Réservation confirmée', ($en ? 'Your journey on ' : 'Votre trajet du ') . $this->when($d, $en) . ($en ? ' is confirmed. ' : ' est confirmé. ') . $this->route($d)],
            'driver'    => [$en ? 'Your chauffeur: ' . $who : 'Votre chauffeur : ' . $who, ($carTxt !== '' ? $carTxt . ' · ' : '') . $this->when($d, $en)],
            'en_route'  => [$en ? 'Your chauffeur is on the way' : 'Votre chauffeur est en route', $who . ($en ? ' is heading to your pick-up' : ' se dirige vers votre lieu de prise en charge') . ($time !== '' ? ($en ? ' for ' : ' pour ') . $time : '') . ($en ? '. Follow him live in your space.' : '. Suivez-le en direct dans votre espace.')],
            'on_site'   => [$en ? 'Your chauffeur is waiting for you' : 'Votre chauffeur vous attend', $who . ($en ? ' has arrived' : ' est arrivé') . ($carTxt !== '' ? ' · ' . $carTxt : '') . '. ' . ($airport ? ($en ? 'He is in the arrivals hall with a sign bearing your name.' : 'Il vous attend dans le hall des arrivées, avec un panneau à votre nom.') : ($en ? 'Take your time.' : 'Prenez votre temps.'))],
            'on_board'  => [$en ? 'Enjoy your journey' : 'Bon voyage', ($en ? 'You are on board with ' : 'Vous êtes à bord avec ') . $who . ($dest !== '' ? ($en ? '. Destination: ' : '. Destination : ') . $dest : '') . '.'],
            'done'      => [$en ? 'You have arrived' : 'Vous êtes arrivé', $en ? 'Thank you for travelling with the Maison. Tap to view your receipt.' : 'Merci d’avoir voyagé avec la Maison. Touchez pour voir votre reçu.'],
            default     => null,
        };
        if ($m === null) {
            return null;
        }
        return [
            'title' => $m[0],
            'body'  => $m[1],
            'url'   => $step === 'done' ? Receipt::link((string) $row['public_reference']) : home_url($en ? '/en/my-space/' : '/mon-espace/'),
            'tag'   => 'trip-' . $row['public_reference'],
            'ref'   => (string) $row['public_reference'],
        ];
    }

    /* ---------- Service worker (même origine que le site) ---------- */

    public function serveWorker(): void
    {
        if (!isset($_GET['fcp_sw'])) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        header('X-Robots-Tag: noindex');
        echo self::workerJs();
        exit;
    }

    public static function workerJs(): string
    {
        $icon = 'https://cdn.jsdelivr.net/gh/LUD973/horizon@2164e96eb3c48a5aa2e23a33d10b68cfbe18cfa3/site/home-v3/img/icon.png';
        return <<<JS
/* French Class Prestige — notifications douces : un son et une vibration brève, jamais de répétition (aucune mise en cache des pages). */
var ICON = '{$icon}';
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });
self.addEventListener('push', function (e) {
  var d = {};
  try { d = e.data ? e.data.json() : {}; } catch (x) { d = { body: e.data ? e.data.text() : '' }; }
  var opt = {
    body: d.body || '', icon: d.icon || ICON, badge: d.icon || ICON, tag: d.tag || undefined, renotify: !!d.tag,
    requireInteraction: !!d.ring, silent: false, timestamp: Date.now(),
    vibrate: d.ring ? [350, 200, 350, 200, 350] : [160],
    data: { url: d.url || '/', ref: d.ref || '', ring: !!d.ring }
  };
  e.waitUntil(self.registration.showNotification(d.title || 'French Class Prestige', opt).then(function () {
    return self.clients.matchAll({ type: 'window', includeUncontrolled: true });
  }).then(function (cs) { cs.forEach(function (c) { c.postMessage({ fcpPush: d }); }); }));
});
// Pages des deux applications : toujours le réseau ; hors connexion, un message clair plutôt qu'une page d'erreur.
// (Ce gestionnaire rend aussi l'application installable dans tous les navigateurs Chromium : Chrome, Edge, Samsung, Opera.)
self.addEventListener('fetch', function (e) {
  if (e.request.mode !== 'navigate') return;
  var p = new URL(e.request.url).pathname;
  if (!/^\/(chauffeur|mon-espace|en\/my-space)(\/|$)/.test(p)) return;
  e.respondWith(fetch(e.request).catch(function () {
    return new Response('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="margin:0;background:#0B1F3A;color:#F6F1E7;font:17px/1.5 Georgia,serif;display:flex;align-items:center;justify-content:center;min-height:100vh;text-align:center;padding:24px"><div><p style="letter-spacing:.25em;font-size:12px;color:#C6A15B">FRENCH CLASS PRESTIGE</p><p>Pas de connexion pour le moment.<br>L’application se rouvrira dès que le réseau reviendra.</p><p><a href="" style="color:#C6A15B">Réessayer</a></p></div>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
  }));
});
self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var url = (e.notification.data && e.notification.data.url) || '/';
  var base = function (u) { return new URL(u, self.location.origin).pathname; };
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (cs) {
    for (var i = 0; i < cs.length; i++) {
      if (base(cs[i].url) === base(url) && 'focus' in cs[i]) { cs[i].postMessage({ fcpOpen: e.notification.data }); return cs[i].focus(); }
    }
    return self.clients.openWindow(url);
  }));
});
JS;
    }

    /* ---------- Outils ---------- */

    /** @return array<string,mixed>|null */
    private function row(string $ref): ?array
    {
        return (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
    }

    /** @return array<string,mixed>|null */
    private function dispatch(array $row): ?array
    {
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        return is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : null;
    }

    /** @param array<string,mixed> $d */
    private function when(array $d, bool $en = false): string
    {
        $date = (string) ($d['service_date'] ?? '');
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        if ($date === '') {
            return $time;
        }
        $ts = (int) strtotime($date . ' 12:00:00');
        $day = $date === wp_date('Y-m-d') ? ($en ? 'today' : 'aujourd’hui')
            : ($date === wp_date('Y-m-d', time() + DAY_IN_SECONDS) ? ($en ? 'tomorrow' : 'demain')
            : ($en ? gmdate('D j M', $ts) : self::DAYS[(int) gmdate('w', $ts)] . ' ' . gmdate('j', $ts) . ' ' . self::MONTHS[(int) gmdate('n', $ts) - 1]));
        return $day . ($time !== '' ? ($en ? ' at ' : ' à ') . $time : '');
    }

    /** @param array<string,mixed> $d */
    private function route(array $d): string
    {
        $a = $this->short((string) ($d['origin'] ?? ''));
        $b = $this->short((string) ($d['destination'] ?? ''));
        return $a . ($b !== '' && $b !== $a ? ' → ' . $b : '');
    }

    private function short(string $place): string
    {
        $p = trim((string) preg_split('/,| — /', $place)[0]);
        return mb_strlen($p) > 38 ? mb_substr($p, 0, 37) . '…' : $p;
    }

    /** @param array<string,mixed> $row */
    private function pay(array $row, bool $en = false): string
    {
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $fin = \FCP\Horizon\Console\Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($row['details']['notes'] ?? ''), is_array($row['details'] ?? null) ? $row['details'] : []);
        $c = $fin['cost'];
        return $c !== null ? ($en ? ' · For you: ' : ' · Pour vous : ') . number_format((float) $c, (float) $c == floor((float) $c) ? 0 : 2, ',', ' ') . ' €' . ($fin['bonus'] > 0 ? ($en ? ' (bonus included)' : ' (prime incluse)') : '') : '';
    }

    /** @param array<string,mixed> $row */
    private function extra(array $row): string
    {
        $d = $row['details'] ?? [];
        $bits = [];
        // Ni vol, ni train, ni nom : rien du client avant l'acceptation de la course.
        if (!empty($d['passengers'])) {
            $bits[] = (int) $d['passengers'] . ' pass.';
        }
        return $bits ? ' · ' . implode(' · ', $bits) : '';
    }
}
