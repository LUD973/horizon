<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Admin\BackOffice;
use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Data\AuditLogRepository;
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
        $can = static fn (): bool => current_user_can(BackOffice::CAP);
        $r = fn (string $path, string $method, string $cb) => register_rest_route(self::NS, '/console/' . $path, [
            'methods' => $method, 'callback' => [$this, $cb], 'permission_callback' => $can,
        ]);
        $r('board', 'GET', 'board');
        $r('enquiries', 'GET', 'enquiries');
        $r('assign', 'POST', 'assign');
        $r('ride', 'POST', 'ride');
        $r('status', 'POST', 'status');
        $r('drivers', 'GET', 'drivers');
        $r('drivers', 'POST', 'saveDrivers');
        $r('payments', 'GET', 'payments');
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
        return $this->out(['ok' => true, 'date' => $date, 'to' => $to, 'items' => $items, 'drivers' => Chauffeurs::all()]);
    }

    public function enquiries(WP_REST_Request $req): WP_REST_Response
    {
        try {
            $rows = $this->repo()->recent(250);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'items' => array_map([$this, 'present'], $rows), 'drivers' => Chauffeurs::all()]);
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
        return $this->out(['ok' => true, 'drivers' => Chauffeurs::all()]);
    }

    public function saveDrivers(WP_REST_Request $req): WP_REST_Response
    {
        $list = $req->get_param('drivers');
        if (!is_array($list)) {
            return $this->out(['ok' => false, 'message' => 'Liste invalide.'], 400);
        }
        return $this->out(['ok' => true, 'drivers' => Chauffeurs::saveAll($list)]);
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
