<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Admin\BackOffice;
use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Application\RideChat;
use FCP\Horizon\Application\Translator;
use FCP\Horizon\Data\AuditLogRepository;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\RideRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\EnquiryStatus;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Domain\RideStatus;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * API du back-office général (Console). Réservée aux comptes ayant la capacité Horizon
 * (cookie WordPress + nonce wp_rest).
 */
final class ConsoleController
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function registerRoutes(): void
    {
        $r = function (string $path, string $method, string $cb, string $cap): void {
            register_rest_route(self::NS, '/console/' . $path, [
                'methods'             => $method,
                'callback'            => [$this, $cb],
                'permission_callback' => static fn (): bool => current_user_can($cap),
            ]);
        };
        $r('board', 'GET', 'board', BackOffice::CAP);
        $r('enquiries', 'GET', 'enquiries', BackOffice::CAP);
        $r('create', 'POST', 'create', Roles::CREATE);
        $r('assign', 'POST', 'assign', Roles::DISPATCH);
        $r('ride', 'POST', 'ride', Roles::DISPATCH);
        $r('status', 'POST', 'status', BackOffice::CAP);
        $r('validate', 'POST', 'validateCourse', Roles::MANAGE);
        $r('drivers', 'GET', 'drivers', BackOffice::CAP);
        $r('drivers', 'POST', 'saveDrivers', Roles::MANAGE);
        $r('payments', 'GET', 'payments', Roles::MANAGE);
        $r('chat', 'GET', 'chat', BackOffice::CAP);
        $r('chat', 'POST', 'chatPost', BackOffice::CAP);
    }

    /**
     * Nouvelle course saisie par l'équipe (appel, WhatsApp, e-mail, sur place).
     * Créée par le gérant : confirmée directement si un tarif est convenu.
     * Créée par un dispatcher ou une assistante : « à valider » par le gérant.
     */
    public function create(WP_REST_Request $req): WP_REST_Response
    {
        $p = (array) $req->get_json_params();
        $s = static fn (string $k, int $max = 160): string => trim(mb_substr(sanitize_text_field((string) ($p[$k] ?? '')), 0, $max));
        $errors = [];
        $first = $s('first_name', 80);
        $last = $s('last_name', 80);
        $norm = static fn (string $v): string => (str_starts_with(trim($v), '+') ? '+' : '') . (preg_replace('/\D/', '', $v) ?? '');
        $phone = $norm($s('phone', 30));
        $email = strtolower($s('email', 160));
        $date = $s('date', 10);
        $time = $s('time', 5);
        $origin = $s('origin');
        $dest = $s('destination');
        if (mb_strlen($first) < 2) { $errors[] = 'Prénom du client'; }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 8) { $errors[] = 'Téléphone du client'; }
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) { $errors[] = 'E-mail du client (format)'; }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < wp_date('Y-m-d', time() - 7 * DAY_IN_SECONDS)) { $errors[] = 'Date'; }
        if (!preg_match('/^\d{2}:\d{2}$/', $time)) { $errors[] = 'Heure'; }
        if (mb_strlen($origin) < 2) { $errors[] = 'Prise en charge'; }
        $sub = in_array($p['sub'] ?? '', ['transfer', 'hourly', 'city_tour', 'excursion', 'event'], true) ? (string) $p['sub'] : 'transfer';
        if ($sub === 'transfer' && mb_strlen($dest) < 2) { $errors[] = 'Destination'; }
        if ($sub === 'hourly' && (float) str_replace(',', '.', (string) ($p['hours'] ?? 0)) < 3) { $errors[] = 'Durée (3 heures minimum)'; }
        if ($errors !== []) {
            return $this->out(['ok' => false, 'message' => 'À compléter : ' . implode(', ', $errors) . '.'], 422);
        }
        $pax = max(1, min(60, (int) ($p['pax'] ?? 1)));
        $bags = max(0, min(99, (int) ($p['bags'] ?? 0)));
        $hours = max(0, min(24, (float) str_replace(',', '.', (string) ($p['hours'] ?? 0))));
        $price = (float) str_replace([',', ' ', '€'], ['.', '', ''], (string) ($p['price'] ?? ''));
        $range = in_array($p['range'] ?? '', ['c', 'e', 's', 'v', 'w', 'p', 'g'], true) ? (string) $p['range'] : '';
        $channel = in_array($p['channel'] ?? '', ['phone', 'whatsapp', 'email', 'onsite', 'partner'], true) ? (string) $p['channel'] : 'phone';
        $note = trim(mb_substr(sanitize_textarea_field((string) ($p['note'] ?? '')), 0, 1000));
        $manager = current_user_can(Roles::MANAGE);
        $status = $manager ? ($price > 0 ? 'accepted' : 'qualified') : 'qualified';

        $notes = '[Console · ' . $this->actor() . '] ' . $note;
        if ($price > 0) {
            $notes .= ' • Total indicatif : ' . number_format($price, 2, ',', ' ') . ' € TTC';
        }
        $paxName = $s('pax_name', 120);
        $paxPhone = $norm($s('pax_phone', 30));

        try {
            $client = new SupabaseClient($this->config);
            $contacts = new ContactRepository($client);
            $locale = ($p['locale'] ?? '') === 'en' ? 'en' : 'fr';
            $bookerId = $contacts->matchOrCreatePassenger(['first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'email' => $email], $locale);
            $tripId = $bookerId;
            $enquiryRow = [
                'category'          => 'mobility',
                'subcategory'       => $sub,
                'source'            => 'console_' . $channel,
                'preferred_channel' => $channel === 'email' ? 'email' : ($channel === 'phone' ? 'phone' : 'whatsapp'),
                'locale'            => $locale,
                'status'            => $status,
                'summary'           => trim($origin . ($dest !== '' ? ' → ' . $dest : '') . ' · ' . $date . ' ' . $time . ' · ' . $pax . ' pax'),
            ];
            $passenger = null;
            if ($paxName !== '' && strlen(preg_replace('/\D/', '', $paxPhone) ?? '') >= 8) {
                $parts = preg_split('/\s+/u', $paxName) ?: [$paxName];
                $passenger = ['name' => $paxName, 'first_name' => (string) array_shift($parts), 'last_name' => implode(' ', $parts), 'phone' => $paxPhone, 'email' => ''];
                $pid = $contacts->matchOrCreatePassenger($passenger, $locale);
                if ($pid !== null && $pid !== $bookerId) {
                    $tripId = $pid;
                    $enquiryRow['booked_by_contact_id'] = $bookerId;
                }
            }
            if ($tripId === null) {
                throw new \RuntimeException('contact');
            }
            $flex = [
                'range'     => $range,
                'passenger' => $passenger,
                'console'   => ['by' => $this->actor(), 'role' => Roles::label(), 'channel' => $channel, 'at' => gmdate('c'), 'pending' => !$manager],
            ];
            if ($hours > 0) {
                $flex['hours'] = $hours;
            }
            $detailsRow = [
                'service_date'   => $date,
                'service_time'   => $time,
                'origin'         => $origin,
                'destination'    => $dest !== '' ? $dest : ($sub === 'hourly' ? 'Mise à disposition' : ''),
                'passengers'     => $pax,
                'luggage'        => $bags,
                'flight_number'  => $s('flight', 20),
                'train_number'   => $s('train', 20),
                'duration_hours' => $hours > 0 ? $hours : null,
                'notes'          => $notes,
                'flexible_json'  => $flex,
            ];
            $created = (new EnquiryRepository($client))->create($tripId, $enquiryRow, $detailsRow);
            $ref = $created['public_reference'];
            $this->audit('enquiry.created', $created['id'], ['ref' => $ref, 'source' => 'console_' . $channel, 'pending' => !$manager]);

            $driver = (string) ($p['driver'] ?? '');
            if ($driver !== '' && current_user_can(Roles::DISPATCH) && ($c = Chauffeurs::find($driver)) !== null) {
                $this->repo()->setDispatch($ref, [
                    'driver_id' => $c['id'], 'name' => $c['name'], 'phone' => $c['phone'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'],
                    'assigned_at' => gmdate('c'), 'assigned_by' => $this->actor(),
                ]);
            }
            $row = $this->repo()->byReference($ref);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    /** Le gérant valide une course saisie par l'équipe : confirmée. */
    public function validateCourse(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        try {
            $repo = $this->repo();
            $row = PublicReference::isValid($ref) ? $repo->byReference($ref) : null;
            if ($row === null) {
                return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
            }
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            if (isset($flex['console']) && is_array($flex['console'])) {
                $flex['console']['pending'] = false;
                $flex['console']['validated_by'] = $this->actor();
                $flex['console']['validated_at'] = gmdate('c');
                (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
            }
            if (!in_array((string) $row['status'], ['accepted', 'mission', 'closed'], true)) {
                $repo->setStatus((string) $row['id'], 'accepted');
            }
            $this->audit('enquiry.validated', (string) $row['id'], ['ref' => $ref]);
            $row = $repo->byReference($ref);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }

    public function board(WP_REST_Request $req): WP_REST_Response
    {
        $date = (string) $req->get_param('date');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = wp_date('Y-m-d');
        }
        $days = max(1, min(14, (int) ($req->get_param('days') ?: 1)));
        $to = gmdate('Y-m-d', (int) strtotime($date . ' +' . ($days - 1) . ' day'));
        try {
            $rows = $this->repo()->between($date, $to);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        $items = array_map([$this, 'present'], $rows);
        $items = array_values(array_filter($items, static fn ($i) => !in_array($i['status'], ['rejected', 'expired'], true)));
        usort($items, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        return $this->out(['ok' => true, 'date' => $date, 'to' => $to, 'items' => $items, 'drivers' => self::publicDrivers(Chauffeurs::all())]);
    }

    public function enquiries(WP_REST_Request $req): WP_REST_Response
    {
        try {
            $rows = $this->repo()->recent(250);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'items' => array_map([$this, 'present'], $rows), 'drivers' => self::publicDrivers(Chauffeurs::all())]);
    }

    public function assign(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $id = (string) $req->get_param('driver');
        if (!PublicReference::isValid($ref)) {
            return $this->out(['ok' => false, 'message' => 'Référence invalide.'], 400);
        }
        $dispatch = null;
        if ($id !== '') {
            $c = Chauffeurs::find($id);
            if ($c === null) {
                return $this->out(['ok' => false, 'message' => 'Chauffeur introuvable.'], 404);
            }
            $dispatch = [
                'driver_id'   => $c['id'],
                'name'        => $c['name'],
                'phone'       => $c['phone'],
                'vehicle'     => $c['vehicle'],
                'plate'       => $c['plate'],
                'assigned_at' => gmdate('c'),
                'assigned_by' => $this->actor(),
            ];
        }
        try {
            $repo = $this->repo();
            $repo->setDispatch($ref, $dispatch);
            $row = $repo->byReference($ref);
            $this->audit('dispatch.' . ($dispatch ? 'assigned' : 'unassigned'), (string) ($row['id'] ?? ''), ['ref' => $ref, 'driver' => $dispatch['name'] ?? null]);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    public function ride(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $status = (string) $req->get_param('status');
        if (!PublicReference::isValid($ref) || !RideStatus::isValid($status)) {
            return $this->out(['ok' => false, 'message' => 'Paramètres invalides.'], 400);
        }
        try {
            (new RideRepository(new SupabaseClient($this->config)))->setStatus($ref, $status);
            $row = $this->repo()->byReference($ref);
            $this->audit('ride.' . $status, (string) ($row['id'] ?? ''), ['ref' => $ref, 'by' => 'console']);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    public function status(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $to = (string) $req->get_param('status');
        try {
            $repo = $this->repo();
            $row = PublicReference::isValid($ref) ? $repo->byReference($ref) : null;
            if ($row === null) {
                return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
            }
            if (!Roles::canSetStatus($to)) {
                return $this->out(['ok' => false, 'message' => 'Ce changement est réservé au gérant.'], 403);
            }
            if (!EnquiryStatus::canTransition((string) $row['status'], $to)) {
                return $this->out(['ok' => false, 'message' => 'Changement de statut non autorisé.'], 422);
            }
            $repo->setStatus((string) $row['id'], $to);
            $this->audit('enquiry.status', (string) $row['id'], ['from' => $row['status'], 'to' => $to, 'by' => 'console']);
            $row = $repo->byReference($ref);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    public function drivers(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'drivers' => self::publicDrivers(Chauffeurs::all())]);
    }

    /**
     * La clé de l'application ne quitte jamais le serveur ; le gérant reçoit le lien prêt à envoyer.
     *
     * @param array<int,array<string,mixed>> $list
     * @return array<int,array<string,mixed>>
     */
    private static function publicDrivers(array $list): array
    {
        $manage = current_user_can(Roles::MANAGE);
        return array_map(static function (array $c) use ($manage): array {
            $out = $c;
            unset($out['key']);
            if ($manage) {
                $out['appLink'] = DriverController::appLink($c);
            }
            return $out;
        }, $list);
    }

    public function saveDrivers(WP_REST_Request $req): WP_REST_Response
    {
        $list = $req->get_param('drivers');
        if (!is_array($list)) {
            return $this->out(['ok' => false, 'message' => 'Liste invalide.'], 400);
        }
        return $this->out(['ok' => true, 'drivers' => self::publicDrivers(Chauffeurs::saveAll($list))]);
    }

    public function payments(): WP_REST_Response
    {
        try {
            $rows = $this->repo()->payments(150);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'items' => $rows]);
    }

    /** La Maison lit la conversation chauffeur ↔ client (en français) et peut intervenir. */
    public function chat(WP_REST_Request $req): WP_REST_Response
    {
        try {
            $course = (new RideChat(new SupabaseClient($this->config)))->course((string) $req->get_param('ref'));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        if ($course === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        return $this->out(['ok' => true, 'open' => RideChat::isOpen($course), 'translate' => Translator::available(), 'msgs' => RideChat::view($course, 'maison', 'fr')]);
    }

    public function chatPost(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        try {
            $course = (new RideChat(new SupabaseClient($this->config)))->post($ref, 'maison', (string) $req->get_param('text'), 'fr');
            $this->audit('chat.maison', (string) ($course['id'] ?? ''), ['ref' => $ref]);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Message vide.'], 422);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'open' => RideChat::isOpen($course), 'msgs' => RideChat::view($course, 'maison', 'fr')]);
    }

    /** @param array<string,mixed> $r @return array<string,mixed> */
    public function present(array $r): array
    {
        $d = $r['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $c = $r['contact'] ?? [];
        $b = $r['booker'] ?? [];
        $notes = (string) ($d['notes'] ?? '');
        $total = preg_match('/Total indicatif\s*:\s*([^•\n]+)/u', $notes, $m) ? trim($m[1]) : '';
        $paid = null;
        foreach ($r['payments'] ?? [] as $p) {
            if (($p['status'] ?? '') === 'paid') {
                $paid = ['amount' => (int) $p['amount_cents'], 'live' => (bool) ($p['livemode'] ?? false)];
            }
        }
        $ride = is_array($flex['ride'] ?? null) ? $flex['ride'] : null;
        $ref = (string) $r['public_reference'];
        $booker = '';
        if (!empty($r['booked_by_contact_id']) && $r['booked_by_contact_id'] !== $r['contact_id']) {
            $booker = trim((string) ($b['first_name'] ?? '') . ' ' . (string) ($b['last_name'] ?? ''));
        }
        return [
            'ref'         => $ref,
            'status'      => (string) $r['status'],
            'next'        => EnquiryStatus::nextStatuses((string) $r['status']),
            'category'    => (string) ($r['category'] ?? ''),
            'sub'         => (string) ($r['subcategory'] ?? ''),
            'created'     => (string) ($r['created_at'] ?? ''),
            'locale'      => (string) ($r['locale'] ?? 'fr'),
            'date'        => (string) ($d['service_date'] ?? ''),
            'time'        => substr((string) ($d['service_time'] ?? ''), 0, 5),
            'origin'      => (string) ($d['origin'] ?? ''),
            'destination' => (string) ($d['destination'] ?? ''),
            'pax'         => (int) ($d['passengers'] ?? 0),
            'bags'        => (int) ($d['luggage'] ?? 0),
            'flight'      => (string) ($d['flight_number'] ?? ''),
            'train'       => (string) ($d['train_number'] ?? ''),
            'range'       => is_string($flex['range'] ?? null) ? $flex['range'] : '',
            'client'      => trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? '')),
            'phone'       => (string) ($c['phone'] ?? ''),
            'email'       => (string) ($c['email'] ?? ''),
            'booker'      => $booker,
            'total'       => $total,
            'paid'        => $paid,
            'ride'        => $ride ? ['status' => (string) ($ride['status'] ?? ''), 'at' => (array) ($ride['at'] ?? [])] : null,
            'dispatch'    => is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : null,
            'pending'     => !empty($flex['console']['pending']),
            'chatCount'   => is_array($flex['chat']['msgs'] ?? null) ? count($flex['chat']['msgs']) : 0,
            'by'          => (string) ($flex['console']['by'] ?? ''),
            'source'      => (string) ($r['source'] ?? ''),
            'hours'       => (float) ($flex['hours'] ?? 0),
            'note'        => trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u'], '', $notes) ?? ''),
            'driverLink'  => DriverController::link($ref),
            'detailUrl'   => admin_url('admin.php?page=fcp-horizon-enquiry&ref=' . rawurlencode($ref)),
        ];
    }

    private function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->user_login ? (string) $u->user_login : 'inconnu';
    }

    /** @param array<string,mixed> $values */
    private function audit(string $action, string $id, array $values): void
    {
        if ($id === '') {
            return;
        }
        try {
            (new AuditLogRepository(new SupabaseClient($this->config)))->record($action, 'enquiries', $id, $values + ['actor' => $this->actor()]);
        } catch (\Throwable $e) {
            // Journalisation non bloquante.
        }
    }

    private function fail(\Throwable $e): WP_REST_Response
    {
        Logger::error('Console', ['error' => $e->getMessage()]);
        return $this->out(['ok' => false, 'message' => 'Lecture ou écriture impossible pour le moment.'], 502);
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
