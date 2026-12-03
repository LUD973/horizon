<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Data\AuditLogRepository;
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

    public function registerRoutes(): void
    {
        $open = '__return_true';
        register_rest_route(self::NS, '/driver', ['methods' => 'GET', 'callback' => [$this, 'show'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/driver/status', ['methods' => 'POST', 'callback' => [$this, 'update'], 'permission_callback' => $open]);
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
            $row = (new RideRepository(new SupabaseClient($this->config)))->findByReference($ref);
        } catch (\Throwable $e) {
            Logger::error('Driver show failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Service momentanément indisponible.'], 503);
        }
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $d = $row['details'];
        $c = is_array($row['contact'] ?? null) ? $row['contact'] : [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $pax = is_array($flex['passenger'] ?? null) ? $flex['passenger'] : null;
        $ride = is_array($flex['ride'] ?? null) ? $flex['ride'] : ['status' => '', 'at' => []];
        return $this->out([
            'ok'          => true,
            'reference'   => $ref,
            'date'        => (string) ($d['service_date'] ?? ''),
            'time'        => substr((string) ($d['service_time'] ?? ''), 0, 5),
            'origin'      => (string) ($d['origin'] ?? ''),
            'destination' => (string) ($d['destination'] ?? ''),
            'passengers'  => (int) ($d['passengers'] ?? 0),
            'luggage'     => (int) ($d['luggage'] ?? 0),
            'flight'      => (string) ($d['flight_number'] ?? ''),
            'train'       => (string) ($d['train_number'] ?? ''),
            'name'        => $pax !== null ? (string) $pax['name'] : trim(((string) ($c['first_name'] ?? '')) . ' ' . ((string) ($c['last_name'] ?? ''))),
            'phone'       => $pax !== null ? (string) $pax['phone'] : (string) ($c['phone'] ?? ''),
            'ride'        => $ride,
            'labels'      => RideStatus::SHORT,
        ], 200);
    }

    public function update(WP_REST_Request $request): WP_REST_Response
    {
        $ref = (string) $request->get_param('r');
        $status = (string) $request->get_param('status');
        if (!$this->authorized($ref, (string) $request->get_param('s')) || !RideStatus::isValid($status)) {
            return $this->out(['ok' => false, 'message' => 'Action refusée.'], 403);
        }
        if (!(new RateLimiter(30))->allow('driver_' . $ref)) {
            return $this->out(['ok' => false, 'message' => 'Trop de changements. Réessayez dans une minute.'], 429);
        }
        try {
            $client = new SupabaseClient($this->config);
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
        return $this->out(['ok' => true, 'ride' => $ride], 200);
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
