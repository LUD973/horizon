<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\Communication\NotificationService;
use FCP\Horizon\Application\EnquiryService;
use FCP\Horizon\Data\AuditLogRepository;
use FCP\Horizon\Data\CommunicationRepository;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\MessageRepository;
use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Domain\Pricing\PriceModifiers;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Data\SupabaseException;
use FCP\Horizon\Data\Providers\AeroDataBox\AeroDataBoxClient;
use FCP\Horizon\Domain\Flight\FlightLeg;
use FCP\Horizon\Domain\Flight\FlightNumber;
use FCP\Horizon\Domain\Flight\FlightVerifier;
use FCP\Horizon\Domain\EnquiryValidator;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Domain\ReceiptPresenter;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * API REST versionnée « fcp/v1 ».
 *
 * Routes :
 *   GET  /health
 *   GET  /form-token                              (jeton frais, robuste au cache)
 *   POST /enquiries                               (Idempotency-Key supporté)
 *   GET  /enquiries/{reference}/receipt           (données non sensibles)
 *   POST /enquiries/{reference}/whatsapp-opened
 *   GET  /flight-check?flight=AF1234&date=YYYY-MM-DD&airport=CDG&dir=arr|dep
 *   POST /stripe/webhook                          (signature Stripe vérifiée)
 */
final class RestController
{
    private const NAMESPACE = 'fcp/v1';
    private const NONCE_ACTION = 'fcp_enquiry';
    private const HONEYPOT_FIELD = 'company_website';
    private const IDEMPOTENCY_TTL = 600; // secondes

    public function __construct(private Config $config)
    {
    }

    public function registerRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/health', [
            'methods'             => 'GET',
            'callback'            => [$this, 'health'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/form-token', [
            'methods'             => 'GET',
            'callback'            => [$this, 'formToken'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/enquiries', [
            'methods'             => 'POST',
            'callback'            => [$this, 'createEnquiry'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/enquiries/(?P<reference>FCP-\d{4}-\d{6})/receipt', [
            'methods'             => 'GET',
            'callback'            => [$this, 'receipt'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/flight-check', [
            'methods'             => 'GET',
            'callback'            => [$this, 'flightCheck'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/stripe/webhook', [
            'methods'             => 'POST',
            'callback'            => [$this, 'stripeWebhook'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(self::NAMESPACE, '/enquiries/(?P<reference>FCP-\d{4}-\d{6})/whatsapp-opened', [
            'methods'             => 'POST',
            'callback'            => [$this, 'markWhatsappOpened'],
            'permission_callback' => '__return_true',
        ]);
    }

    public function health(WP_REST_Request $request): WP_REST_Response
    {
        $supabase = new SupabaseClient($this->config);
        $data = [
            'status'  => 'ok',
            'service' => 'fcp-horizon-bridge',
            'version' => FCP_HORIZON_VERSION,
            'env'     => $this->config->get('FCP_ENV', 'local'),
            'checks'  => [
                'supabase_configured' => $this->config->supabaseConfigured(),
                'supabase_reachable'  => $supabase->healthCheck(),
            ],
        ];
        return new WP_REST_Response($data, $data['checks']['supabase_reachable'] ? 200 : 503);
    }

    /**
     * Renvoie un jeton frais, généré dans le MÊME contexte REST que la
     * soumission. Résout la fragilité des nonces mis en cache dans le HTML et
     * l'incohérence entre page rendue connecté / requête traitée anonyme.
     */
    public function formToken(WP_REST_Request $request): WP_REST_Response
    {
        $response = new WP_REST_Response(['token' => wp_create_nonce(self::NONCE_ACTION)], 200);
        // Ne jamais mettre ce jeton en cache.
        $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        $this->applyCorsHeader($response, $request);
        return $response;
    }

    /**
     * Crée une demande. Enregistre AVANT de fournir le lien WhatsApp.
     */
    public function createEnquiry(WP_REST_Request $request)
    {
        // 1. CORS restrictif.
        if (($cors = $this->guardOrigin($request)) instanceof WP_Error) {
            return $cors;
        }

        $params = $request->get_json_params();
        if (!is_array($params)) {
            $params = $request->get_body_params();
        }

        // 2. Honeypot anti-spam (champ caché qui doit rester vide).
        if (trim((string) ($params[self::HONEYPOT_FIELD] ?? '')) !== '') {
            Logger::info('Honeypot déclenché sur /enquiries');
            return new WP_Error('fcp_spam', 'Requête rejetée.', ['status' => 400]);
        }

        // 3. Nonce.
        if (!wp_verify_nonce((string) ($params['_fcp_nonce'] ?? ''), self::NONCE_ACTION)) {
            return new WP_Error('fcp_bad_nonce', 'Jeton de sécurité invalide, veuillez recharger la page.', ['status' => 403]);
        }

        // 4. Limitation de débit.
        $ip = $this->clientIp();
        $limiter = new RateLimiter($this->config->rateLimitPerMinute());
        if (!$limiter->allow($ip)) {
            return new WP_Error('fcp_rate_limited', 'Trop de demandes, veuillez patienter une minute.', ['status' => 429]);
        }

        // 4b. Contrôle du vol : il doit arriver (ou partir) de l'aéroport exact du trajet.
        $flightCheck = $this->checkFlightParams($params);
        if ($flightCheck !== null && in_array($flightCheck['status'], [FlightVerifier::MISMATCH, FlightVerifier::NOT_FOUND], true)) {
            return new WP_REST_Response([
                'success' => false,
                'errors'  => ['flight_number' => $flightCheck['message']],
            ], 422);
        }
        if ($flightCheck !== null && $flightCheck['status'] === FlightVerifier::UNAVAILABLE) {
            $params['message'] = trim('[Vol à vérifier par la Maison] ' . (string) ($params['message'] ?? ''));
        } elseif ($flightCheck !== null && $flightCheck['leg'] instanceof FlightLeg) {
            $leg = $flightCheck['leg'];
            $params['message'] = trim('[Vol vérifié : ' . $leg->depIata . ' → ' . $leg->arrIata
                . ($leg->arrLocal !== '' ? ', arrivée ' . FlightLeg::hour($leg->arrLocal) : '') . '] ' . (string) ($params['message'] ?? ''));
        }

        // 4c. Préférences enregistrées par le client dans Mon espace : jointes à la demande.
        $params['message'] = $this->withClientPreferences($params);

        // 5. Validation + normalisation serveur.
        $result = (new EnquiryValidator())->validate($params);
        if (!$result->isValid()) {
            return new WP_REST_Response([
                'success' => false,
                'errors'  => $result->errors(),
            ], 422);
        }

        // 5a. La Maison travaille sur réservation : délai minimum avant la prise en charge (réglé dans la Console).
        $en = str_starts_with(strtolower((string) ($params['locale'] ?? 'fr')), 'en');
        $mod = PriceModifiers::for((string) ($params['service_date'] ?? ''), (string) ($params['service_time'] ?? ''), null, $en);
        if ($mod['refused'] && ($params['category'] ?? 'mobility') === 'mobility') {
            return new WP_REST_Response([
                'success' => false,
                'code'    => 'too_late',
                'errors'  => ['service_time' => PriceModifiers::leadMessage($en)],
                'message' => PriceModifiers::leadMessage($en),
            ], 422);
        }

        // 5a bis. Retour payé d'avance : sa date et son heure sont indispensables.
        if (is_array($params['pricing'] ?? null) && !PriceCalculator::returnIsDated($params['pricing'], (string) ($params['service_date'] ?? ''), (string) ($params['service_time'] ?? ''))) {
            return new WP_REST_Response([
                'success' => false,
                'errors'  => ['return' => $en ? 'Enter the date and time of your return.' : 'Indiquez la date et l’heure de votre retour.'],
            ], 422);
        }

        // 5b. Idempotency-Key : si la même clé a déjà abouti, on renvoie la
        // réponse précédente sans recréer de demande (retries réseau).
        $idempotencyStore = $this->idempotencyStoreKey($request);
        if ($idempotencyStore !== null) {
            $cached = get_transient($idempotencyStore);
            if (is_array($cached)) {
                $replay = new WP_REST_Response($cached, 200);
                $this->applyCorsHeader($replay, $request);
                return $replay;
            }
        }

        // 5c. Paiement en ligne : prix recalculé côté serveur (jamais celui du navigateur).
        $quote = null;
        $stripe = new StripeClient($this->config);
        $pricing = $params['pricing'] ?? null;
        if (is_array($pricing) && $stripe->isConfigured()) {
            $quote = PriceModifiers::apply((new PriceCalculator([$this, 'roadKm']))->quote(
                $pricing,
                (string) ($params['origin'] ?? ''),
                (string) ($params['destination'] ?? '')
            ), $mod);
            $expected = (int) ($pricing['expected_total'] ?? 0);
            // Haute période ou dernière minute : la page affiche le prix de la grille. Le client est prévenu une fois
            // du tarif majoré ; s'il valide de nouveau, il est encaissé à ce tarif (affiché aussi par Stripe).
            $warnKey = 'fcp_sur_' . md5($ip . '|' . ($params['service_date'] ?? '') . ($params['service_time'] ?? '') . '|' . ($params['origin'] ?? '') . '|' . ($params['destination'] ?? '') . '|' . ($quote['amount'] ?? 0));
            if ($quote !== null && isset($quote['base_amount']) && $expected === (int) $quote['base_amount']) {
                if (get_transient($warnKey)) {
                    $expected = $quote['amount'];
                } else {
                    set_transient($warnKey, 1, 20 * MINUTE_IN_SECONDS);
                    $fmt = number_format($quote['amount'], 0, ',', "\u{202F}") . "\u{00A0}€";
                    return new WP_REST_Response([
                        'success' => false,
                        'code'    => 'price_changed',
                        'amount'  => $quote['amount'],
                        'message' => ($en ? 'For this date the fare is ' . $fmt . ' incl. VAT (' : 'À cette date, le tarif est de ' . $fmt . ' TTC (') . implode(', ', $quote['surcharge']) . ($en ? '). Press Book again to confirm at this fare.' : '). Cliquez de nouveau sur Réserver pour confirmer à ce tarif.'),
                    ], 409);
                }
            }
            // Écart restant (grille modifiée dans la Console, page encore affichée avec l'ancien prix) :
            // le client est prévenu du tarif exact une fois ; s'il valide de nouveau, il est encaissé à ce tarif.
            $gapKey = 'fcp_gap_' . md5($ip . '|' . ($params['service_date'] ?? '') . '|' . ($params['origin'] ?? '') . '|' . ($params['destination'] ?? '') . '|' . $expected . '|' . ($quote['amount'] ?? 0));
            if ($quote !== null && $expected > 0 && $expected !== $quote['amount'] && get_transient($gapKey)) {
                $expected = $quote['amount'];
            }
            if ($quote !== null && $expected > 0 && $expected !== $quote['amount']) {
                set_transient($gapKey, 1, 20 * MINUTE_IN_SECONDS);
                Logger::info('Écart de prix navigateur/serveur', ['client' => $expected, 'server' => $quote['amount']]);
                $fmt = number_format($quote['amount'], 0, ',', "\u{202F}") . "\u{00A0}€";
                return new WP_REST_Response([
                    'success' => false,
                    'code'    => 'price_changed',
                    'amount'  => $quote['amount'],
                    'message' => ($en ? 'The exact fare for this journey is ' . $fmt . ' incl. VAT. Press Book again to confirm at this fare.' : 'Le tarif exact de cette prestation est de ' . $fmt . ' TTC. Cliquez de nouveau sur Réserver pour confirmer à ce tarif.'),
                ], 409);
            }
        }

        // 6. Enregistrement (contact → enquiry → details → audit → communication).
        try {
            $service = $this->makeEnquiryService();
            $outcome = $service->submit($result->input(), [
                'ip'         => $ip,
                'request_id' => wp_generate_uuid4(),
                'fiche_base' => admin_url('admin.php?page=fcp-horizon-enquiry&ref='),
            ]);
        } catch (SupabaseException $e) {
            Logger::error('Échec enregistrement demande', ['code' => $e->getCode()]);
            // Règle 4 : aucun lien WhatsApp n'est renvoyé en cas d'échec.
            return new WP_Error('fcp_persist_failed', 'La demande n’a pas pu être enregistrée. Merci de réessayer.', ['status' => 502]);
        }

        // 7. Succès : la demande est enregistrée, on peut fournir le lien wa.me.
        $payload = [
            'success'      => true,
            'reference'    => $outcome['reference'],
            'summary'      => $outcome['summary'],
            'whatsapp_url' => $outcome['whatsapp_url'],
            'message'      => 'Votre demande est enregistrée. Notre Maison revient vers vous rapidement.',
        ];
        // 7b. Paiement : session Stripe Checkout. Un échec ne perd jamais la demande.
        if ($quote !== null) {
            try {
                $payload['checkout_url'] = $this->startCheckout($stripe, $quote, $outcome, $params);
            } catch (\Throwable $e) {
                Logger::error('Création du paiement impossible', ['error' => $e->getMessage()]);
                $payload['payment_error'] = true;
            }
        }

        if ($idempotencyStore !== null) {
            set_transient($idempotencyStore, $payload, self::IDEMPOTENCY_TTL);
        }

        // Déclenche le traitement asynchrone de l'outbox (hors requête client).
        $this->triggerOutbox();

        $response = new WP_REST_Response($payload, 201);
        $this->applyCorsHeader($response, $request);
        return $response;
    }

    /**
     * Marque la communication WhatsApp comme « opened » (jamais « sent »).
     */
    public function markWhatsappOpened(WP_REST_Request $request)
    {
        if (($cors = $this->guardOrigin($request)) instanceof WP_Error) {
            return $cors;
        }

        $reference = (string) $request['reference'];
        if (!PublicReference::isValid($reference)) {
            return new WP_Error('fcp_bad_reference', 'Référence invalide.', ['status' => 400]);
        }

        $params = $request->get_json_params() ?: [];
        if (!wp_verify_nonce((string) ($params['_fcp_nonce'] ?? ''), self::NONCE_ACTION)) {
            return new WP_Error('fcp_bad_nonce', 'Jeton de sécurité invalide.', ['status' => 403]);
        }

        // Limitation de débit AVANT toute opération coûteuse (lecture Supabase).
        $ip = $this->clientIp();
        $limiter = new RateLimiter($this->config->rateLimitPerMinute());
        if (!$limiter->allow('wa_' . $ip)) {
            return new WP_Error('fcp_rate_limited', 'Trop de requêtes, veuillez patienter.', ['status' => 429]);
        }

        try {
            $client = new SupabaseClient($this->config);
            $enquiries = new EnquiryRepository($client);
            $communications = new CommunicationRepository($client);

            $enquiryId = $enquiries->findIdByReference($reference);
            // Réponse générique : on ne révèle jamais l'existence (ou non) d'une
            // référence (les références sont séquentielles). Aucune donnée
            // personnelle n'est renvoyée. On flippe uniquement la communication
            // WhatsApp « prepared » → « opened » de CETTE demande (jamais « sent »).
            if ($enquiryId !== null) {
                $communications->markWhatsappOpenedForEnquiry($enquiryId);
                (new AuditLogRepository($client))->record(
                    'whatsapp.opened',
                    'communications',
                    $enquiryId,
                    null,
                    $ip,
                );
            }
        } catch (SupabaseException $e) {
            Logger::error('Échec marquage whatsapp opened', ['code' => $e->getCode()]);
            return new WP_Error('fcp_update_failed', 'Mise à jour impossible.', ['status' => 502]);
        }

        $response = new WP_REST_Response(['success' => true], 200);
        $this->applyCorsHeader($response, $request);
        return $response;
    }

    /**
     * Reçu public d'une demande — données NON sensibles uniquement.
     * Réponse générique (aucun oracle d'existence) + rate limiting.
     */
    public function receipt(WP_REST_Request $request)
    {
        if (($cors = $this->guardOrigin($request)) instanceof WP_Error) {
            return $cors;
        }

        $reference = (string) $request['reference'];
        if (!PublicReference::isValid($reference)) {
            return new WP_Error('fcp_bad_reference', 'Référence invalide.', ['status' => 400]);
        }

        $limiter = new RateLimiter($this->config->rateLimitPerMinute());
        if (!$limiter->allow('receipt_' . $this->clientIp())) {
            return new WP_Error('fcp_rate_limited', 'Trop de requêtes, veuillez patienter.', ['status' => 429]);
        }

        try {
            $repo = new EnquiryRepository(new SupabaseClient($this->config));
            $row = $repo->findReceiptByReference($reference);
        } catch (SupabaseException $e) {
            Logger::error('Échec lecture reçu', ['code' => $e->getCode()]);
            return new WP_Error('fcp_read_failed', 'Lecture impossible.', ['status' => 502]);
        }

        if ($row === null) {
            return new WP_Error('fcp_not_found', 'Reçu introuvable.', ['status' => 404]);
        }

        $response = new WP_REST_Response(['success' => true, 'receipt' => ReceiptPresenter::present($row)], 200);
        $this->applyCorsHeader($response, $request);
        return $response;
    }

    /**
     * Vérifie qu'un vol correspond à l'aéroport attendu (lecture seule, sans donnée personnelle).
     */
    public function flightCheck(WP_REST_Request $request)
    {
        if (($cors = $this->guardOrigin($request)) instanceof WP_Error) {
            return $cors;
        }
        $limiter = new RateLimiter(max(20, $this->config->rateLimitPerMinute() * 4));
        if (!$limiter->allow('flight_' . $this->clientIp())) {
            return new WP_Error('fcp_rate_limited', 'Trop de requêtes, veuillez patienter.', ['status' => 429]);
        }
        $out = $this->checkFlightParams([
            'flight_number'  => (string) $request->get_param('flight'),
            'service_date'   => (string) $request->get_param('date'),
            'flight_airport' => (string) $request->get_param('airport'),
            'flight_dir'     => (string) $request->get_param('dir'),
        ]);
        if ($out === null) {
            return new WP_Error('fcp_bad_flight', 'Numéro de vol, date ou aéroport invalide.', ['status' => 400]);
        }
        $leg = $out['leg'];
        $payload = [
            'status'  => $out['status'],
            'message' => $out['message'],
            'flight'  => $out['flight'],
            'leg'     => $leg instanceof FlightLeg ? [
                'from' => $leg->depIata, 'from_name' => $leg->depName,
                'to' => $leg->arrIata, 'to_name' => $leg->arrName,
                'dep_time' => FlightLeg::hour($leg->depLocal), 'arr_time' => FlightLeg::hour($leg->arrLocal),
                'airline' => $leg->airlineName, 'state' => $leg->status,
            ] : null,
        ];
        $response = new WP_REST_Response($payload, 200);
        $response->header('Cache-Control', 'no-store');
        $this->applyCorsHeader($response, $request);
        return $response;
    }

    /**
     * @param array<string,mixed> $params
     * @return array{status:string,message:string,leg:?FlightLeg,flight:string}|null null = rien à contrôler.
     */
    private function checkFlightParams(array $params): ?array
    {
        $flight = FlightNumber::parse((string) ($params['flight_number'] ?? ''));
        $airport = strtoupper(trim((string) ($params['flight_airport'] ?? '')));
        $date = trim((string) ($params['service_date'] ?? ''));
        $dir = (string) ($params['flight_dir'] ?? 'arr') === 'dep' ? 'dep' : 'arr';
        if ($flight === null || !preg_match('/^[A-Z]{3}$/', $airport) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        $legs = (new AeroDataBoxClient($this->config))->lookup($flight, $date);
        $res = (new FlightVerifier())->verify($legs, $airport, $dir, $flight);
        $res['flight'] = $flight->display();
        return $res;
    }

    // --- Fabrique de dépendances (câblage couche Data ↔ Application) ---

    /** Clé de stockage idempotent, ou null si aucune Idempotency-Key fournie. */
    private function idempotencyStoreKey(WP_REST_Request $request): ?string
    {
        $key = $request->get_header('idempotency_key'); // « Idempotency-Key » normalisé par WP
        if (!is_string($key) || trim($key) === '') {
            return null;
        }
        return 'fcp_idem_' . md5(trim($key));
    }

    /** @param array<string,mixed> $params */
    private function withClientPreferences(array $params): string
    {
        $message = (string) ($params['message'] ?? '');
        $email = sanitize_email((string) ($params['email'] ?? ''));
        if ($email === '' || !is_email($email)) {
            return $message;
        }
        try {
            $line = (new \FCP\Horizon\Data\PortalRepository(new SupabaseClient($this->config)))->preferencesLineByEmail($email);
        } catch (\Throwable $e) {
            return $message;
        }
        return $line === '' ? $message : trim('[' . $line . '] ' . $message);
    }

    private function makeEnquiryService(): EnquiryService
    {
        return \FCP\Horizon\Application\EnquiryServiceFactory::make($this->config);
    }

    // --- Paiement en ligne (Stripe Checkout) ---

    /**
     * @param array{amount:int,label:string,tier:string,km:int,lines:string[]} $quote
     * @param array<string,mixed> $outcome
     * @param array<string,mixed> $params
     */
    private function startCheckout(StripeClient $stripe, array $quote, array $outcome, array $params): string
    {
        return \FCP\Horizon\Application\Checkout::start($this->config, $stripe, $quote, $outcome, $params);
    }

    /**
     * Distance routière (OSRM), en km. null si indisponible.
     *
     * @param float[] $a @param float[] $b
     */
    public function roadKm(array $a, array $b): ?int
    {
        $key = 'fcp_km_' . md5(implode(',', $a) . ';' . implode(',', $b));
        $cached = get_transient($key);
        if ($cached !== false) {
            return (int) $cached;
        }
        $url = sprintf('https://router.project-osrm.org/route/v1/driving/%F,%F;%F,%F?overview=false', $a[1], $a[0], $b[1], $b[0]);
        $res = wp_remote_get($url, ['timeout' => 6]);
        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return null;
        }
        $j = json_decode((string) wp_remote_retrieve_body($res), true);
        $d = $j['routes'][0]['distance'] ?? null;
        if (!is_numeric($d)) {
            return null;
        }
        $km = (int) round(((float) $d) / 1000);
        set_transient($key, $km, DAY_IN_SECONDS);
        return $km;
    }

    /**
     * Webhook Stripe : paiement réussi ou session expirée.
     */
    public function stripeWebhook(WP_REST_Request $request): WP_REST_Response
    {
        $stripe = new StripeClient($this->config);
        $event = $stripe->verifyWebhook((string) $request->get_body(), (string) $request->get_header('stripe_signature'));
        if ($event === null) {
            return new WP_REST_Response(['received' => false], 400);
        }
        $type = (string) ($event['type'] ?? '');
        $obj = $event['data']['object'] ?? [];
        $sessionId = (string) ($obj['id'] ?? '');
        if ($sessionId === '') {
            return new WP_REST_Response(['received' => true], 200);
        }

        try {
            $client = new SupabaseClient($this->config);
            $payments = new PaymentRepository($client);

            if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)
                && ($obj['payment_status'] ?? '') === 'paid') {
                $row = $payments->transition($sessionId, 'paid', [
                    'paid_at'             => gmdate('c'),
                    'provider_payment_id' => is_string($obj['payment_intent'] ?? null) ? $obj['payment_intent'] : null,
                    'livemode'            => !empty($event['livemode']),
                ]);
                if ($row !== null && str_ends_with((string) ($row['public_reference'] ?? ''), \FCP\Horizon\Application\LostItem::SUFFIX)) {
                    (new \FCP\Horizon\Application\LostItem($this->config))->paid((string) $row['public_reference']);
                } elseif ($row !== null && str_ends_with((string) ($row['public_reference'] ?? ''), \FCP\Horizon\Application\DispoExtra::SUFFIX)) {
                    (new \FCP\Horizon\Application\DispoExtra($this->config))->paid((string) $row['public_reference']);
                } elseif ($row !== null && \FCP\Horizon\Domain\Quotes::isBalanceRef((string) ($row['public_reference'] ?? ''))) {
                    // Solde d'une proposition réglé par carte.
                    (new \FCP\Horizon\Application\QuoteService($this->config))->balancePaid(substr((string) $row['public_reference'], 0, -strlen(\FCP\Horizon\Domain\Quotes::BALANCE_SUFFIX)), 'card', (int) ($row['amount_cents'] ?? 0), 'Stripe');
                } elseif ($row !== null && \FCP\Horizon\Domain\Quotes::isNumber((string) ($row['public_reference'] ?? ''))) {
                    // Proposition (devis) réglée par carte : réservations créées et confirmées.
                    (new \FCP\Horizon\Application\QuoteService($this->config))->paid((string) $row['public_reference'], 'card', (int) ($row['amount_cents'] ?? 0), 'Stripe');
                } elseif ($row !== null) {
                    $pricing = is_array($row['pricing'] ?? null) ? $row['pricing'] : [];
                    (new NotificationService(new MessageRepository($client), $this->config->get('FCP_MAIL_INTERNAL')))
                        ->enqueuePaymentConfirmation(
                            $row,
                            (string) ($pricing['first_name'] ?? ''),
                            (string) ($pricing['service_date'] ?? ''),
                            admin_url('admin.php?page=fcp-horizon-enquiry&ref='),
                            $this->localeOf($client, (string) ($row['public_reference'] ?? ''))
                        );
                    $this->triggerOutbox();
                    if (!empty($event['livemode'])) {
                        \FCP\Horizon\Application\BookingWelcome::schedule((string) ($row['public_reference'] ?? ''));
                    }
                }
            } elseif ($type === 'charge.refunded' && is_string($obj['payment_intent'] ?? null)) {
                // Remboursement fait depuis Stripe : la Console, les finances et le reçu le reflètent.
                $full = (int) ($obj['amount_refunded'] ?? 0) >= (int) ($obj['amount'] ?? 1);
                $client->update('payments', ['provider_payment_id' => 'eq.' . $obj['payment_intent'], 'status' => 'in.(paid,partially_refunded)'], [
                    'status' => $full ? 'refunded' : 'partially_refunded', 'refunded_cents' => (int) ($obj['amount_refunded'] ?? 0), 'updated_at' => gmdate('c'),
                    'status_note' => 'Remboursement fait depuis Stripe', 'status_set_by' => 'Stripe', 'status_set_at' => gmdate('c'),
                ]);
            } elseif (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
                $payments->transition($sessionId, $type === 'checkout.session.expired' ? 'expired' : 'failed');
            }
        } catch (SupabaseException $e) {
            Logger::error('Webhook Stripe : enregistrement impossible', ['code' => $e->getCode()]);
            return new WP_REST_Response(['received' => false], 500); // Stripe réessaiera
        }

        return new WP_REST_Response(['received' => true], 200);
    }

    /** Langue de la réservation réglée ; en cas de doute, le français (le paiement n'est jamais bloqué). */
    private function localeOf(SupabaseClient $client, string $ref): string
    {
        try {
            $rows = $client->select('enquiries', ['public_reference' => 'eq.' . $ref, 'select' => 'locale', 'limit' => '1']);
            return (string) ($rows[0]['locale'] ?? 'fr');
        } catch (\Throwable $e) {
            return 'fr';
        }
    }

    /** Réveille le traitement de l'outbox sans bloquer la réponse client. */
    private function triggerOutbox(): void
    {
        try {
            wp_schedule_single_event(time(), 'fcp_horizon_process_outbox_now');
            if (function_exists('spawn_cron')) {
                spawn_cron();
            }
        } catch (\Throwable $e) {
            Logger::error('Déclenchement outbox impossible', []);
        }
    }

    // --- Sécurité : CORS ---

    private function guardOrigin(WP_REST_Request $request): ?WP_Error
    {
        $allowed = $this->config->allowedOrigins();
        if ($allowed === []) {
            return null; // Aucune restriction configurée (dev) : même-origine par défaut.
        }
        $origin = $request->get_header('origin');
        if ($origin !== null && $origin !== '' && !in_array($origin, $allowed, true)) {
            return new WP_Error('fcp_cors', 'Origine non autorisée.', ['status' => 403]);
        }
        return null;
    }

    private function applyCorsHeader(WP_REST_Response $response, WP_REST_Request $request): void
    {
        $allowed = $this->config->allowedOrigins();
        $origin = (string) $request->get_header('origin');
        if ($origin !== '' && in_array($origin, $allowed, true)) {
            $response->header('Access-Control-Allow-Origin', $origin);
            $response->header('Vary', 'Origin');
        }
    }

    private function clientIp(): string
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}
