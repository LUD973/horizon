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
use FCP\Horizon\Domain\DriverDossier;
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
        $r('lost', 'POST', 'lostStep', Roles::DISPATCH);
        $r('extra', 'POST', 'extraStep', Roles::DISPATCH);
        $r('extra-photo', 'GET', 'extraPhoto', BackOffice::CAP);
        $r('concierge/partners', 'GET', 'csPartners', 'fcp_view_concierge');
        $r('concierge/partners', 'POST', 'csSavePartner', 'fcp_view_concierge');
        $r('concierge/send', 'POST', 'csSend', 'fcp_view_concierge');
        $r('concierge/offer', 'POST', 'csOffer', 'fcp_view_concierge');
        $r('concierge/mode', 'POST', 'csMode', 'fcp_view_concierge');
        $r('lost-settings', 'GET', 'lostSettings', Roles::FINANCE);
        $r('lost-settings', 'POST', 'saveLostSettings', Roles::MANAGE);
        $r('enquiries', 'GET', 'enquiries', BackOffice::CAP);
        $r('create', 'POST', 'create', Roles::CREATE);
        $r('assign', 'POST', 'assign', Roles::DISPATCH);
        $r('ride', 'POST', 'ride', Roles::DISPATCH);
        $r('status', 'POST', 'status', BackOffice::CAP);
        $r('validate', 'POST', 'validateCourse', Roles::VALIDATE);
        $r('drivers', 'GET', 'drivers', BackOffice::CAP);
        $r('arrival', 'GET', 'arrivalPhoto', BackOffice::CAP);
        $r('driver-photo', 'GET', 'driverPhoto', BackOffice::CAP);
        $r('driver-photo', 'POST', 'driverPhotoSave', Roles::DRIVERS);
        $r('driver-doc', 'GET', 'driverDoc', Roles::DRIVERS);
        $r('driver-doc', 'POST', 'driverDocReview', Roles::DRIVERS);
        $r('drivers', 'POST', 'saveDrivers', Roles::DRIVERS);
        $r('payments', 'GET', 'payments', Roles::FINANCE);
        $r('payments/status', 'POST', 'paymentStatus', Roles::FINANCE);
        $r('collect', 'POST', 'collect', Roles::FINANCE);
        $r('finance', 'GET', 'finance', Roles::FINANCE);
        $r('finance/course', 'POST', 'courseFinance', Roles::FINANCE);
        $r('autodispatch', 'POST', 'autoDispatch', Roles::DISPATCH);
        $r('mission-order', 'POST', 'missionOrder', Roles::DISPATCH);
        $r('legal', 'GET', 'legal', Roles::MANAGE);
        $r('legal', 'POST', 'saveLegal', Roles::MANAGE);
        $r('grid', 'GET', 'grid', Roles::FINANCE);
        $r('grid', 'POST', 'saveGrid', Roles::MANAGE);
        $r('pricing', 'GET', 'pricingRules', Roles::FINANCE);
        $r('pricing', 'POST', 'savePricingRules', Roles::FINANCE);
        $r('payout', 'GET', 'payoutRules', Roles::FINANCE);
        $r('payout', 'POST', 'savePayoutRules', Roles::FINANCE);
        $r('dossier', 'POST', 'saveDossier', Roles::DRIVERS);
        if (MonthlyRecap::SELFBILLING) {
            $r('selfbill', 'GET', 'selfbill', Roles::FINANCE);
            $r('selfbill', 'POST', 'issueSelfbill', Roles::FINANCE);
            $r('selfbills', 'GET', 'selfbills', Roles::FINANCE);
        }
        $r('recaps', 'GET', 'recaps', Roles::FINANCE);
        $r('recap', 'POST', 'sendRecap', Roles::MANAGE);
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
        // Depuis la fiche d'une course : même client (et même passager), sans ressaisie.
        $from = null;
        $isReturn = !empty($p['return']);
        if (($p['from'] ?? '') !== '') {
            try {
                $from = PublicReference::isValid((string) $p['from']) ? $this->repo()->byReference((string) $p['from']) : null;
            } catch (\Throwable $e) {
                return $this->fail($e);
            }
            if ($from === null || empty($from['contact_id'])) {
                return $this->out(['ok' => false, 'message' => 'Course d’origine introuvable.'], 404);
            }
        }
        $fromFlex = is_array($from['details']['flexible_json'] ?? null) ? $from['details']['flexible_json'] : [];
        $fromNotes = (string) ($from['details']['notes'] ?? '');
        $isReturn = $isReturn && $from !== null;
        if ($isReturn && !empty($fromFlex['return_ref'])) {
            return $this->out(['ok' => false, 'message' => 'Le retour est déjà réservé : ' . $fromFlex['return_ref'] . '.'], 409);
        }
        if ($isReturn && $date . ' ' . $time <= (string) ($from['details']['service_date'] ?? '') . ' ' . substr((string) ($from['details']['service_time'] ?? ''), 0, 5)) {
            $errors[] = 'Date et heure du retour (après l’aller)';
        }
        // Retour déjà compris dans le prix de l'aller : rien de plus à encaisser.
        $included = $isReturn && \FCP\Horizon\Domain\ReturnRide::included($fromNotes);
        if ($from === null && mb_strlen($first) < 2) { $errors[] = 'Prénom du client'; }
        if ($from === null && strlen(preg_replace('/\D/', '', $phone) ?? '') < 8) { $errors[] = 'Téléphone du client'; }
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
        // La durée ne compte que pour une mise à disposition (le champ caché du formulaire vaut 3 par défaut).
        $hours = $sub === 'hourly' ? max(0, min(24, (float) str_replace(',', '.', (string) ($p['hours'] ?? 0)))) : 0.0;
        $price = (float) str_replace([',', ' ', '€'], ['.', '', ''], (string) ($p['price'] ?? ''));
        $range = in_array($p['range'] ?? '', ['c', 'e', 's', 'v', 'w', 'p', 'g'], true) ? (string) $p['range'] : '';
        $channel = in_array($p['channel'] ?? '', ['phone', 'whatsapp', 'email', 'onsite', 'partner'], true) ? (string) $p['channel'] : 'phone';
        $note = trim(mb_substr(sanitize_textarea_field((string) ($p['note'] ?? '')), 0, 1000));
        $manager = current_user_can(Roles::MANAGE) || current_user_can(Roles::VALIDATE);
        $price = $included ? 0.0 : $price;
        $status = $manager && ($price > 0 || $included) ? 'accepted' : 'qualified';

        $notes = '[Console · ' . $this->actor() . '] ' . $note;
        if ($price > 0) {
            $notes .= ' • Total indicatif : ' . number_format($price, 2, ',', ' ') . ' € TTC';
        }
        if ($isReturn) {
            $notes .= ' • Retour de la course ' . $from['public_reference'] . ($included ? ', compris dans son prix' : '');
            if (\FCP\Horizon\Domain\ReturnRide::movesGreeter($fromNotes, $fromFlex)) {
                $notes .= ' • Service Greeter : Oui';
            }
        }
        $paxName = $s('pax_name', 120);
        $paxPhone = $norm($s('pax_phone', 30));

        try {
            $client = new SupabaseClient($this->config);
            $contacts = new ContactRepository($client);
            $locale = ($p['locale'] ?? '') === 'en' ? 'en' : 'fr';
            $bookerId = $from !== null ? (string) $from['contact_id'] : $contacts->matchOrCreatePassenger(['first_name' => $first, 'last_name' => $last, 'phone' => $phone, 'email' => $email], $locale);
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
            if ($from !== null) {
                $passenger = is_array($fromFlex['passenger'] ?? null) ? $fromFlex['passenger'] : null;
                if (!empty($from['booked_by_contact_id'])) {
                    $enquiryRow['booked_by_contact_id'] = $from['booked_by_contact_id'];
                }
                if (!empty($from['organization_id'])) {
                    $enquiryRow['organization_id'] = $from['organization_id'];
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
            if ($isReturn) {
                $flex['return_of'] = (string) $from['public_reference'];
                if (!empty($fromFlex['greeter']['back'])) {
                    $flex['greeter_link'] = $fromFlex['greeter']['back']; // le chauffeur du retour connaîtra le Greeter déjà confié
                }
            }
            if ($included) {
                $flex['finance'] = ['price' => 0, 'by' => $this->actor(), 'at' => gmdate('c')];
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
            if ($isReturn) {
                $fresh = $this->repo()->byReference((string) $from['public_reference']) ?? $from;
                $ff = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
                $ff['return_ref'] = $ref;
                $client->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $ff]);
            }

            $driver = (string) ($p['driver'] ?? '');
            if ($driver !== '' && current_user_can(Roles::DISPATCH) && ($c = Chauffeurs::find($driver)) !== null && DriverDossier::check($c['dossier'])['state'] !== 'blocked') {
                $this->repo()->setDispatch($ref, [
                    'driver_id' => $c['id'], 'name' => $c['name'], 'phone' => $c['phone'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'],
                    'assigned_at' => gmdate('c'), 'assigned_by' => $this->actor(),
                ]);
            }
            if ($status === 'accepted') {
                do_action('fcp_enquiry_status', $ref, 'accepted');
                do_action('fcp_dispatch', $ref);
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
            do_action('fcp_enquiry_status', $ref, 'accepted');
            do_action('fcp_dispatch', $ref);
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
        // Calendrier (semaine, mois, année) : période libre jusqu'à 400 jours.
        $rangeTo = (string) $req->get_param('to');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rangeTo) && $rangeTo >= $date && strtotime($rangeTo) - strtotime($date) <= 400 * DAY_IN_SECONDS) {
            $to = $rangeTo;
        }
        try {
            $rows = $this->repo()->between($date, $to);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        $items = array_map([$this, 'present'], $rows);
        $items = array_values(array_filter($items, static fn ($i) => !in_array($i['status'], ['rejected', 'expired'], true)));
        usort($items, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        (new \FCP\Horizon\Application\AutoDispatch($this->config))->tick(); // la Console ouverte fait aussi avancer le dispatch (au plus toutes les 25 s)
        return $this->out(['ok' => true, 'date' => $date, 'to' => $to, 'items' => $items, 'drivers' => self::publicDrivers(Chauffeurs::all()), 'live' => \FCP\Horizon\Application\AutoDispatch::liveForConsole()]);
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
            $check = DriverDossier::check($c['dossier']);
            if ($check['state'] === 'blocked' && !($req->get_param('force') && current_user_can(Roles::MANAGE))) {
                return $this->out(['ok' => false, 'blocked' => true, 'message' => 'Affectation bloquée : ' . implode(', ', $check['expired']) . ' expiré(s) pour ' . $c['name'] . '.'], 409);
            }
            $why = \FCP\Horizon\Application\DriverQuality::blockReason($this->config, $c['id']);
            if ($why !== '' && !($req->get_param('force') && current_user_can(Roles::MANAGE))) {
                return $this->out(['ok' => false, 'blocked' => true, 'message' => $c['name'] . ' : ' . $why], 409);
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
            $before = $repo->byReference($ref);
            $prev = (string) ($before['details']['flexible_json']['dispatch']['driver_id'] ?? '');
            $repo->setDispatch($ref, $dispatch);
            $row = $repo->byReference($ref);
            $this->audit('dispatch.' . ($dispatch ? 'assigned' : 'unassigned'), (string) ($row['id'] ?? ''), ['ref' => $ref, 'driver' => $dispatch['name'] ?? null]);
            if ($prev !== '' && $prev !== ($dispatch['driver_id'] ?? '')) {
                do_action('fcp_unassign', $ref, $prev);
            }
            if ($dispatch !== null) {
                do_action('fcp_dispatch', $ref);
            }
        } catch (\Throwable $e) {
            if ($e->getMessage() === 'ride_changed') {
                return $this->out(['ok' => false, 'message' => 'Un chauffeur vient de prendre cette course. Actualisez, puis choisissez.'], 409);
            }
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
            do_action('fcp_ride_status', $ref, $status);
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
            if (!EnquiryStatus::canTransition((string) $row['status'], $to, self::isPaid($row))) {
                return $this->out(['ok' => false, 'message' => 'Changement de statut non autorisé.'], 422);
            }
            $repo->setStatus((string) $row['id'], $to);
            $this->audit('enquiry.status', (string) $row['id'], ['from' => $row['status'], 'to' => $to, 'by' => 'console']);
            do_action('fcp_enquiry_status', $ref, $to);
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
        $manage = current_user_can(Roles::MANAGE) || current_user_can(Roles::DRIVERS);
        $names = array_column($list, 'name', 'id');
        return array_map(static function (array $c) use ($manage, $names): array {
            $out = $c;
            $out['sponsorName'] = $c['sponsor'] !== '' ? (string) ($names[$c['sponsor']] ?? 'un ancien chauffeur') : '';
            $out['charterAt'] = ($c['charter']['at'] ?? '') !== '' ? wp_date('d/m/Y', (int) strtotime((string) $c['charter']['at'])) : '';
            $out['charterCurrent'] = \FCP\Horizon\Domain\DriverCharter::upToDate($c);
            unset($out['key'], $out['photo'], $out['photo_pending']);
            $out['hasPhoto'] = $c['photo'] !== '';
            $out['tier'] = (string) ($c['tier'] ?? '');
            $out['tierEff'] = \FCP\Horizon\Domain\VehicleRange::of($c); // gamme retenue par le dispatch (choisie ou devinée)
            $out['photoPending'] = $c['photo_pending'] !== '';
            $check = DriverDossier::check($c['dossier']);
            $out['check'] = $manage ? $check : ['state' => $check['state'], 'expired' => $check['expired'], 'soon' => [], 'missing' => []];
            if ($manage) {
                $out['appLink'] = DriverController::appLink($c);
            } else {
                unset($out['dossier']);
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

    /**
     * Encaisser une course depuis la Console : lien de paiement Stripe (e-mail, WhatsApp, SMS)
     * ou règlement reçu hors ligne (virement, espèces, terminal…).
     */
    public function collect(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $step = (string) $req->get_param('step');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null || !in_array($step, ['link', 'manual'], true)) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $cents = (int) round((float) str_replace([',', ' ', ' ', '€'], ['.', '', '', ''], (string) $req->get_param('amount')) * 100);
        if ($cents < 100 || $cents > 5000000) {
            return $this->out(['ok' => false, 'message' => 'Indiquez le montant TTC à encaisser (en euros).'], 422);
        }
        $pay = new \FCP\Horizon\Application\ConsolePayment($this->config);
        $by = $this->actor();
        try {
            if ($step === 'link') {
                $email = strtolower(trim(sanitize_text_field((string) $req->get_param('email'))));
                if ($email !== '' && !is_email($email)) {
                    return $this->out(['ok' => false, 'message' => 'Adresse e-mail invalide.'], 422);
                }
                $r = $pay->link($row, $cents, $email, (bool) $req->get_param('mail'), $by);
                $this->audit('payment.link', (string) $row['id'], ['ref' => $ref, 'amount_cents' => $cents, 'mailed' => $r['mailed']]);
                return $this->out(['ok' => true] + $r);
            }
            $method = (string) $req->get_param('method');
            if (!isset(\FCP\Horizon\Application\ConsolePayment::METHODS[$method])) {
                return $this->out(['ok' => false, 'message' => 'Choisissez le moyen de paiement.'], 422);
            }
            $note = trim(mb_substr(sanitize_text_field((string) $req->get_param('note')), 0, 200));
            $pay->manual($row, $cents, $method, $note, $by);
            $this->audit('payment.manual', (string) $row['id'], ['ref' => $ref, 'amount_cents' => $cents, 'method' => $method, 'note' => $note]);
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'stripe_off') {
                return $this->out(['ok' => false, 'message' => 'Le paiement en ligne n’est pas configuré (clé Stripe manquante).'], 409);
            }
            return $this->fail($e);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        $fresh = $this->repo()->byReference($ref);
        return $this->out(['ok' => true, 'item' => $fresh ? $this->present($fresh) : null]);
    }

    /**
     * Statut d'un paiement posé à la main : remboursé (total ou partiel), offert (geste commercial), annulé, ou payé.
     * N'envoie aucun argent : un remboursement d'argent se fait dans Stripe (il remonte ensuite tout seul).
     */
    public function paymentStatus(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        $st = (string) $req->get_param('status');
        $note = trim(mb_substr(sanitize_text_field((string) $req->get_param('note')), 0, 300));
        if (!preg_match('/^[0-9a-f-]{36}$/', $id) || !in_array($st, ['paid', 'pending', 'refunded', 'partially_refunded', 'offered', 'cancelled'], true)) {
            return $this->out(['ok' => false, 'message' => 'Statut inconnu.'], 422);
        }
        if (in_array($st, ['refunded', 'partially_refunded', 'offered', 'cancelled'], true) && mb_strlen($note) < 3) {
            return $this->out(['ok' => false, 'message' => 'Indiquez le motif : il figure dans l’historique et la comptabilité.'], 422);
        }
        $patch = ['status' => $st, 'status_note' => $note !== '' ? $note : null, 'status_set_by' => $this->actor(), 'status_set_at' => gmdate('c'), 'updated_at' => gmdate('c')];
        try {
            $client = new SupabaseClient($this->config);
            $row = $client->select('payments', ['id' => 'eq.' . $id, 'select' => 'amount_cents,public_reference,enquiry_id', 'limit' => '1'])[0] ?? null;
            if ($row === null) {
                return $this->out(['ok' => false, 'message' => 'Paiement introuvable.'], 404);
            }
            if ($st === 'partially_refunded') {
                $cents = (int) round((float) str_replace([',', ' ', '€'], ['.', '', ''], (string) $req->get_param('amount')) * 100);
                if ($cents <= 0 || $cents >= (int) $row['amount_cents']) {
                    return $this->out(['ok' => false, 'message' => 'Montant remboursé : entre 0 et le montant payé (sinon, choisissez « Remboursé »).'], 422);
                }
                $patch['refunded_cents'] = $cents;
            } elseif ($st === 'refunded') {
                $patch['refunded_cents'] = (int) $row['amount_cents'];
            } elseif (in_array($st, ['paid', 'pending'], true)) {
                $patch['refunded_cents'] = null;
            }
            $client->update('payments', ['id' => 'eq.' . $id], $patch);
            $this->audit('payment.status', (string) ($row['enquiry_id'] ?? ''), ['ref' => (string) $row['public_reference'], 'payment' => $id, 'status' => $st, 'note' => $note]);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true]);
    }

    /* ---------- Finances ---------- */

    public function finance(WP_REST_Request $req): WP_REST_Response
    {
        $from = (string) $req->get_param('from');
        $to = (string) $req->get_param('to');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $from > $to) {
            $from = wp_date('Y-m-01');
            $to = wp_date('Y-m-t');
        }
        try {
            $items = array_map([$this, 'present'], $this->repo()->between($from, $to));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        usort($items, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        return $this->out(['ok' => true, 'from' => $from, 'to' => $to, 'summary' => Finance::summary($items), 'items' => $items]);
    }

    /** Prix TTC convenu et rémunération HT du chauffeur pour une course. */
    public function courseFinance(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $num = static function ($v): ?float {
            $v = trim(str_replace([' ', '€', ','], ['', '', '.'], (string) $v));
            return $v === '' || !is_numeric($v) || (float) $v < 0 || (float) $v > 100000 ? null : round((float) $v, 2);
        };
        try {
            $repo = $this->repo();
            $row = PublicReference::isValid($ref) ? $repo->byReference($ref) : null;
            if ($row === null) {
                return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
            }
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            $fin = is_array($flex['finance'] ?? null) ? $flex['finance'] : [];
            foreach (['price', 'cost', 'bonus'] as $k) {
                if ($req->has_param($k)) {
                    $v = $num($req->get_param($k));
                    if ($v === null) {
                        unset($fin[$k]);
                    } else {
                        $fin[$k] = $v;
                    }
                }
            }
            if ($req->has_param('offered')) {
                // Course offerte au client (geste commercial) : il ne paie rien, la Maison règle le chauffeur.
                if ($req->get_param('offered') && $req->get_param('offered') !== 'false') {
                    $fin['offered'] = true;
                    $fin['price'] = 0.0;
                } else {
                    unset($fin['offered']);
                }
            }
            $fin['by'] = $this->actor();
            $fin['at'] = gmdate('c');
            $flex['finance'] = $fin;
            (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
            $this->audit('finance.course', (string) $row['id'], ['ref' => $ref, 'price' => $fin['price'] ?? null, 'cost' => $fin['cost'] ?? null, 'bonus' => $fin['bonus'] ?? null]);
            // Une prime ajoutée sur une course encore sans chauffeur relance la recherche aussitôt.
            if ($req->has_param('bonus') && !empty($fin['bonus']) && empty($flex['dispatch']) && $req->get_param('relaunch')) {
                (new \FCP\Horizon\Application\AutoDispatch($this->config))->control($ref, true);
            }
            $row = $repo->byReference($ref);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'item' => $row ? $this->present($row) : null]);
    }

    /** Lancer ou arrêter la recherche automatique d'un chauffeur en service. */
    public function autoDispatch(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        if (!PublicReference::isValid($ref)) {
            return $this->out(['ok' => false, 'message' => 'Référence invalide.'], 400);
        }
        try {
            $row = (new \FCP\Horizon\Application\AutoDispatch($this->config))->control($ref, (bool) $req->get_param('start'));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => $row !== null, 'item' => $row ? $this->present($row) : null]);
    }

    /** Renvoyer le bon de mission au chauffeur affecté. */
    public function missionOrder(WP_REST_Request $req): WP_REST_Response
    {
        $ok = (new \FCP\Horizon\Application\MissionOrder($this->config))->send((string) $req->get_param('ref'), true);
        return $this->out(['ok' => $ok, 'message' => $ok ? '' : 'Bon non envoyé : vérifiez l’e-mail du chauffeur (onglet Chauffeurs).']);
    }

    /* ---------- Conciergerie : partenaires et briefs anonymes ---------- */

    public function csPartners(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'partners' => \FCP\Horizon\Application\ConciergeSourcing::partners(), 'kinds' => \FCP\Horizon\Application\ConciergeSourcing::KINDS]);
    }

    public function csSavePartner(WP_REST_Request $req): WP_REST_Response
    {
        try {
            $list = \FCP\Horizon\Application\ConciergeSourcing::savePartner((array) $req->get_json_params());
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        return $this->out(['ok' => true, 'partners' => $list, 'kinds' => \FCP\Horizon\Application\ConciergeSourcing::KINDS]);
    }

    public function csSend(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null || !\FCP\Horizon\Application\ConciergeSourcing::eligible($row)) {
            return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
        }
        $ids = array_map('sanitize_key', (array) $req->get_param('ids'));
        if ($ids === []) {
            return $this->out(['ok' => false, 'message' => 'Choisissez au moins un partenaire.'], 422);
        }
        try {
            $res = (new \FCP\Horizon\Application\ConciergeSourcing($this->config))->send($row, $ids, (string) $req->get_param('brief'), (string) $req->get_param('channel') === 'whatsapp' ? 'whatsapp' : 'email');
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $this->audit('concierge.sent', (string) $row['id'], ['ref' => $ref, 'partners' => $ids]);
        return $this->out(['ok' => true] + $res);
    }

    /** Qui vend : la Maison (marge, Stripe) ou l'agence partenaire (commission). Aussi : commission perçue. */
    public function csMode(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
        }
        $cs = new \FCP\Horizon\Application\ConciergeSourcing($this->config);
        if ($req->get_param('commission')) {
            $cs->commissionReceived($row);
            $this->audit('concierge.commission', (string) $row['id'], ['ref' => $ref]);
        } else {
            $cs->setMode($row, (string) $req->get_param('mode'));
        }
        return $this->out(['ok' => true]);
    }

    /** Propositions envoyées au client, au nom de la Maison (prix client fixés par la Maison). */
    public function csOffer(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null || !\FCP\Horizon\Application\ConciergeSourcing::eligible($row)) {
            return $this->out(['ok' => false, 'message' => 'Demande introuvable.'], 404);
        }
        try {
            $n = (new \FCP\Horizon\Application\ConciergeSourcing($this->config))->offer($row, (array) $req->get_param('offers'));
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $this->audit('concierge.offered', (string) $row['id'], ['ref' => $ref, 'count' => $n]);
        return $this->out(['ok' => true, 'count' => $n]);
    }

    /** Objet oublié, suivi par la Maison : trouvé, pas trouvé, rendu. */
    public function lostStep(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $step = (string) $req->get_param('step');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        $state = (string) ($row['details']['flexible_json']['lost']['state'] ?? '');
        $allowed = ['found' => ['requested'], 'not_found' => ['requested', 'found'], 'returned' => ['paid']];
        if ($row === null || !isset($allowed[$step]) || !in_array($state, $allowed[$step], true)) {
            return $this->out(['ok' => false, 'message' => 'Cette étape n’est plus possible.'], 409);
        }
        $lost = new \FCP\Horizon\Application\LostItem($this->config);
        if ($step === 'returned') {
            $lost->returned($row);
        } else {
            $lost->answer($row, $step === 'found');
        }
        $this->audit('lost.' . $step, (string) $row['id'], ['ref' => $ref]);
        return $this->out(['ok' => true]);
    }

    /** Supplément de mise à disposition : relevé du compteur (Maison), envoi au client ou rien à facturer (gérant). */
    public function extraStep(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $step = (string) $req->get_param('step');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null || !in_array($step, ['record', 'send', 'waive'], true)) {
            return $this->out(['ok' => false, 'message' => 'Action impossible.'], 409);
        }
        if ($step !== 'record' && !current_user_can(Roles::MANAGE)) {
            return $this->out(['ok' => false, 'message' => 'Seul le gérant valide un supplément.'], 403);
        }
        $x = new \FCP\Horizon\Application\DispoExtra($this->config);
        $who = wp_get_current_user()->display_name ?: 'Maison';
        try {
            if ($step === 'record') {
                $n = static fn ($v): int => (int) preg_replace('/\D/', '', (string) $v);
                if (\FCP\Horizon\Application\DispoExtra::package($row) === null) {
                    return $this->out(['ok' => false, 'message' => 'Forfait de mise à disposition introuvable pour cette course.'], 409);
                }
                $x->record($row, $n($req->get_param('km_start')), $n($req->get_param('km_end')), '', $who);
            } elseif ($step === 'send') {
                $amount = (int) round((float) str_replace(',', '.', (string) $req->get_param('amount')));
                $pay = (float) str_replace(',', '.', (string) $req->get_param('pay'));
                if ($amount < 1 || $amount > 20000) {
                    return $this->out(['ok' => false, 'message' => 'Montant invalide.'], 422);
                }
                $x->send($row, $amount, $pay, $who);
            } else {
                $x->waive($row, $who);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Compteur invalide : l’arrivée doit être supérieure au départ.'], 422);
        } catch (\RuntimeException $e) {
            return $this->out(['ok' => false, 'message' => 'Cette étape n’est plus possible (supplément déjà envoyé ou réglé).'], 409);
        }
        $this->audit('extra.' . $step, (string) $row['id'], ['ref' => $ref]);
        return $this->out(['ok' => true]);
    }

    /** Supplément vu dans la Console : les montants restent réservés au gérant (et à qui il ouvre les finances). @param array<string,mixed> $flex */
    private static function extraFor(array $flex): ?array
    {
        $v = \FCP\Horizon\Application\DispoExtra::view($flex, 'console');
        if ($v !== null && !current_user_can(Roles::MANAGE) && !current_user_can(Roles::FINANCE)) {
            unset($v['amount'], $v['pay'], $v['calc'], $v['km_amount'], $v['h_amount'], $v['km_rate'], $v['h_rate']);
            $v['lines'] = [];
        }
        return $v;
    }

    public function extraPhoto(WP_REST_Request $req): void
    {
        $ref = (string) $req->get_param('ref');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        \FCP\Horizon\Application\ArrivalPhoto::serve((string) ($row['details']['flexible_json']['extra']['photo'] ?? ''));
    }

    public function lostSettings(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'lost' => \FCP\Horizon\Application\LostItem::settings()]);
    }

    public function saveLostSettings(WP_REST_Request $req): WP_REST_Response
    {
        return $this->out(['ok' => true, 'lost' => \FCP\Horizon\Application\LostItem::saveSettings((array) $req->get_json_params())]);
    }

    public function legal(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'legal' => \FCP\Horizon\Application\MissionOrder::legal()]);
    }

    public function saveLegal(WP_REST_Request $req): WP_REST_Response
    {
        return $this->out(['ok' => true, 'legal' => \FCP\Horizon\Application\MissionOrder::saveLegal((array) $req->get_json_params())]);
    }

    /** Grille des prix clients (TTC) : trajets, zones, mise à disposition, prix au km, Greeter. */
    public function grid(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'grid' => \FCP\Horizon\Domain\Pricing\PriceCalculator::grid(), 'default' => \FCP\Horizon\Domain\Pricing\PriceCalculator::defaultGrid(), 'rows' => \FCP\Horizon\Domain\Pricing\PriceCalculator::GRID_ROWS, 'changed' => is_array(get_option(\FCP\Horizon\Domain\Pricing\PriceCalculator::GRID_OPTION))]);
    }

    public function saveGrid(WP_REST_Request $req): WP_REST_Response
    {
        $PC = \FCP\Horizon\Domain\Pricing\PriceCalculator::class;
        $in = (array) $req->get_json_params();
        if (!empty($in['reset'])) {
            delete_option($PC::GRID_OPTION);
        } else {
            $def = $PC::defaultGrid();
            $num = static fn ($v, float $max): ?float => is_numeric($v) && (float) $v > 0 && (float) $v <= $max ? round((float) $v, 2) : null;
            $out = [];
            foreach (['prices', 'zones'] as $sec) {
                foreach ($def[$sec] as $row => $vals) {
                    foreach ($vals as $t => $v) {
                        $n = $num($in[$sec][$row][$t] ?? null, 20000);
                        if ($n !== null && $n != $v) {
                            $out[$sec][$row][$t] = $n;
                        }
                    }
                }
            }
            foreach (['hourly' => 2000, 'rates' => 100] as $sec => $max) {
                foreach ($def[$sec] as $t => $v) {
                    $n = $num($in[$sec][$t] ?? null, $max);
                    if ($n !== null && $n != $v) {
                        $out[$sec][$t] = $n;
                    }
                }
            }
            if (isset($in['greeter']) && is_numeric($in['greeter']) && (float) $in['greeter'] >= 0 && (float) $in['greeter'] != $def['greeter']) {
                $out['greeter'] = round((float) $in['greeter'], 2);
            }
            if ($out === []) {
                delete_option($PC::GRID_OPTION);
            } else {
                update_option($PC::GRID_OPTION, $out, false);
            }
        }
        $PC::resetCache();
        if (function_exists('wp_cache_clear_cache')) {
            wp_cache_clear_cache(); // les pages du site affichent la nouvelle grille tout de suite
        }
        $this->audit('finance.grid', '', ['reset' => !empty($in['reset'])]);
        return $this->grid();
    }

    /** Délai de réservation, dernière minute et hautes périodes. */
    public function pricingRules(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'rules' => \FCP\Horizon\Domain\Pricing\PriceModifiers::rules()]);
    }

    public function savePricingRules(WP_REST_Request $req): WP_REST_Response
    {
        $rules = \FCP\Horizon\Domain\Pricing\PriceModifiers::save((array) $req->get_json_params());
        return $this->out(['ok' => true, 'rules' => $rules]);
    }

    /** Règle de sous-traitance (rémunération chauffeur calculée à partir du prix). */
    public function payoutRules(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'rules' => Finance::rules(), 'drivers' => array_map(static fn ($c) => ['id' => $c['id'], 'name' => $c['name']], Chauffeurs::all())]);
    }

    public function savePayoutRules(WP_REST_Request $req): WP_REST_Response
    {
        $rules = Finance::saveRules((array) $req->get_json_params());
        $this->audit('finance.rules', '', ['on' => $rules['on'], 'pct' => $rules['pct'], 'base' => $rules['base']]);
        return $this->out(['ok' => true, 'rules' => $rules, 'drivers' => array_map(static fn ($c) => ['id' => $c['id'], 'name' => $c['name']], Chauffeurs::all())]);
    }

    /* ---------- Dossier chauffeur ---------- */

    public function saveDossier(WP_REST_Request $req): WP_REST_Response
    {
        $d = $req->get_param('dossier');
        $c = Chauffeurs::saveDossier((string) $req->get_param('id'), is_array($d) ? $d : []);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Chauffeur introuvable.'], 404);
        }
        return $this->out(['ok' => true, 'driver' => self::publicDrivers([$c])[0]]);
    }

    /* ---------- Récapitulatif mensuel des chauffeurs ---------- */

    /** @return array{0:?array<int,array<string,mixed>>,1:?WP_REST_Response} récapitulatifs du mois, un par chauffeur ayant travaillé */
    private function recapsFor(string $month): array
    {
        $range = MonthlyRecap::range($month);
        if ($range === null) {
            return [null, $this->out(['ok' => false, 'message' => 'Mois invalide.'], 400)];
        }
        try {
            $items = array_map([$this, 'present'], $this->repo()->between($range[0], $range[1]));
        } catch (\Throwable $e) {
            return [null, $this->fail($e)];
        }
        $out = [];
        foreach (Chauffeurs::all() as $c) {
            $rc = MonthlyRecap::build($c, $month, $items);
            if ($rc['count'] > 0 || $rc['sent'] !== null) {
                $rc['hasEmail'] = is_email($c['email'] ?? '') !== false;
                $out[] = $rc;
            }
        }
        usort($out, static fn ($a, $b) => strcmp($a['driver']['name'], $b['driver']['name']));
        return [$out, null];
    }

    public function recaps(WP_REST_Request $req): WP_REST_Response
    {
        $month = (string) ($req->get_param('month') ?: MonthlyRecap::previousMonth());
        [$list, $err] = $this->recapsFor($month);
        return $err ?? $this->out(['ok' => true, 'month' => $month, 'label' => MonthlyRecap::label($month), 'items' => $list]);
    }

    /** Envoi d'un récapitulatif (driver) ou de tous ceux qui sont prêts et pas encore envoyés (driver = « all »). */
    public function sendRecap(WP_REST_Request $req): WP_REST_Response
    {
        $month = (string) $req->get_param('month');
        $driver = (string) $req->get_param('driver');
        [$list, $err] = $this->recapsFor($month);
        if ($err !== null) {
            return $err;
        }
        $x = new MonthlyRecap($this->config);
        $sent = 0;
        $skipped = [];
        foreach ($list as $rc) {
            if ($driver !== 'all' && $rc['driver']['id'] !== $driver) {
                continue;
            }
            if ($driver === 'all' && $rc['sent'] !== null) {
                continue; // déjà envoyé : un renvoi se fait chauffeur par chauffeur
            }
            if ($rc['missing'] > 0 || $rc['count'] === 0) {
                $skipped[] = $rc['driver']['name'] . ($rc['missing'] > 0 ? ' (' . $rc['missing'] . ' mission(s) sans montant)' : ' (aucune mission)');
                continue;
            }
            try {
                $x->send($rc, $this->actor());
                $sent++;
            } catch (\Throwable $e) {
                $skipped[] = $rc['driver']['name'];
            }
        }
        $this->audit('recap.sent', '', ['month' => $month, 'driver' => $driver, 'sent' => $sent]);
        [$list] = $this->recapsFor($month);
        if ($sent === 0) {
            return $this->out(['ok' => false, 'message' => $skipped ? 'Rien n’est parti. À compléter : ' . implode(' ; ', $skipped) . '.' : 'Tous les récapitulatifs de ce mois sont déjà envoyés.', 'items' => $list], 422);
        }
        return $this->out(['ok' => true, 'sent' => $sent, 'skipped' => $skipped, 'items' => $list]);
    }

    /* ---------- Auto-facturation (mise de côté : MonthlyRecap::SELFBILLING) ---------- */

    /** @return array{0:?array,1:?string,2:?WP_REST_Response} */
    private function statementFor(WP_REST_Request $req): array
    {
        $c = Chauffeurs::find((string) $req->get_param('driver'));
        $week = (string) $req->get_param('week');
        $range = SelfBilling::range($week);
        if ($c === null || $range === null) {
            return [null, null, $this->out(['ok' => false, 'message' => 'Chauffeur ou semaine invalide.'], 400)];
        }
        try {
            $items = array_map([$this, 'present'], $this->repo()->between($range[0], $range[1]));
        } catch (\Throwable $e) {
            return [null, null, $this->fail($e)];
        }
        return [SelfBilling::statement($c, $week, $items), $week, null];
    }

    public function selfbill(WP_REST_Request $req): WP_REST_Response
    {
        [$st, , $err] = $this->statementFor($req);
        return $err ?? $this->out(['ok' => true, 'statement' => $st, 'issuer' => self::issuer()]);
    }

    public function issueSelfbill(WP_REST_Request $req): WP_REST_Response
    {
        [$st, , $err] = $this->statementFor($req);
        if ($err !== null) {
            return $err;
        }
        if ($st['issued'] === null && $st['blockers'] !== []) {
            return $this->out(['ok' => false, 'message' => 'À compléter avant émission : ' . implode(' ; ', $st['blockers']) . '.'], 422);
        }
        $rec = SelfBilling::issue($st, $this->actor());
        $this->audit('selfbill.issued', '', ['number' => $rec['number']]);
        $st['issued'] = $rec;
        return $this->out(['ok' => true, 'statement' => $st, 'issuer' => self::issuer()]);
    }

    public function selfbills(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'items' => SelfBilling::history(), 'week' => SelfBilling::currentWeek(-1)]);
    }

    /** @return array<string,string> mentions de l'émetteur */
    private static function issuer(): array
    {
        return [
            'name'    => 'French Class Prestige',
            'form'    => 'EURL',
            'address' => '60 rue François 1er, 75008 Paris',
            'siret'   => '930 486 451 00014',
        ];
    }

    /** La Maison lit la conversation chauffeur ↔ client (en français) et peut intervenir. */
    public function driverPhoto(WP_REST_Request $req): WP_REST_Response
    {
        $c = Chauffeurs::find((string) $req->get_param('id'));
        $f = $c === null ? '' : ((string) $req->get_param('which') === 'pending' ? $c['photo_pending'] : $c['photo']);
        \FCP\Horizon\Application\ArrivalPhoto::serve($f, 'drivers');
    }

    /** Pièce envoyée par un chauffeur (en attente) ou pièce validée. */
    public function driverDoc(WP_REST_Request $req): WP_REST_Response
    {
        $c = Chauffeurs::find((string) $req->get_param('id'));
        $x = $c['dossier']['docs'][(string) $req->get_param('doc')] ?? [];
        \FCP\Horizon\Application\DriverDocs::serve((string) ((string) $req->get_param('which') === 'pending' ? ($x['pending'] ?? '') : ($x['file'] ?? '')));
    }

    /** Valider (avec la date d'échéance lue sur la pièce) ou refuser une pièce envoyée par le chauffeur. */
    public function driverDocReview(WP_REST_Request $req): WP_REST_Response
    {
        $expires = (string) $req->get_param('expires');
        $expires = preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires) ? $expires : '';
        $c = \FCP\Horizon\Application\DriverDocs::review((string) $req->get_param('id'), (string) $req->get_param('doc'), (string) $req->get_param('action') === 'approve', $expires,
            (string) (wp_get_current_user()->display_name ?: 'Maison'), (string) $req->get_param('reason'));
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Chauffeur ou pièce introuvable.'], 404);
        }
        return $this->out(['ok' => true, 'driver' => self::publicDrivers([$c])[0]]);
    }

    /** Valider ou refuser la photo proposée, ou déposer directement une photo (validée d'office). */
    public function driverPhotoSave(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        $c = Chauffeurs::find($id);
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Chauffeur introuvable.'], 404);
        }
        $action = (string) $req->get_param('action');
        try {
            if ($action === 'approve') {
                $c = Chauffeurs::approvePhoto($id);
            } elseif ($action === 'reject') {
                $c = Chauffeurs::setPhoto($id, 'photo_pending', '');
            } elseif ($action === 'remove') {
                $c = Chauffeurs::setPhoto($id, 'photo', '');
            } elseif ($action === 'upload') {
                $file = \FCP\Horizon\Application\ArrivalPhoto::store('DRV-' . $id, (string) $req->get_param('photo'), 'drivers');
                $c = Chauffeurs::setPhoto($id, 'photo', $file);
            } else {
                return $this->out(['ok' => false, 'message' => 'Action inconnue.'], 400);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Photo illisible (JPEG attendu).'], 422);
        }
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Aucune photo en attente.'], 409);
        }
        $this->audit('driver.photo.' . $action, '', ['driver' => $id]);
        return $this->out(['ok' => true, 'drivers' => self::publicDrivers(Chauffeurs::all())]);
    }

    public function arrivalPhoto(WP_REST_Request $req): WP_REST_Response
    {
        $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference((string) $req->get_param('ref'));
        \FCP\Horizon\Application\ArrivalPhoto::serve((string) ($row['details']['flexible_json']['arrival']['file'] ?? ''));
    }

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
        return $this->out(['ok' => true, 'open' => RideChat::isOpen($course), 'translate' => Translator::available(), 'msgs' => RideChat::view($course, 'maison', 'fr'), 'trError' => \FCP\Horizon\Application\Translator::lastError()]);
    }

    public function chatPost(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        try {
            $course = (new RideChat(new SupabaseClient($this->config)))->post($ref, 'maison', (string) $req->get_param('text'), 'fr');
            (new \FCP\Horizon\Application\PushNotifier($this->config))->guestReply($course);
            $this->audit('chat.maison', (string) ($course['id'] ?? ''), ['ref' => $ref]);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => 'Message vide.'], 422);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
        return $this->out(['ok' => true, 'open' => RideChat::isOpen($course), 'msgs' => RideChat::view($course, 'maison', 'fr'), 'trError' => \FCP\Horizon\Application\Translator::lastError()]);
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
                // Plusieurs règlements possibles (acompte au téléphone, solde en ligne) : on les additionne.
                $paid = ['amount' => ($paid['amount'] ?? 0) + (int) $p['amount_cents'], 'live' => ($paid['live'] ?? false) || (bool) ($p['livemode'] ?? false)];
            }
        }
        $ride = is_array($flex['ride'] ?? null) ? $flex['ride'] : null;
        $ref = (string) $r['public_reference'];
        if (!current_user_can(Roles::MANAGE) && !current_user_can(Roles::FINANCE)) {
            // Les montants restent réservés au gérant (et à qui il les ouvre).
            $total = '';
            $paid = null;
        }
        $booker = '';
        if (!empty($r['booked_by_contact_id']) && $r['booked_by_contact_id'] !== $r['contact_id']) {
            $booker = trim((string) ($b['first_name'] ?? '') . ' ' . (string) ($b['last_name'] ?? ''));
        }
        return [
            'ref'         => $ref,
            'status'      => (string) $r['status'],
            'next'        => EnquiryStatus::nextStatuses((string) $r['status'], self::isPaid($r)),
            'category'    => (string) ($r['category'] ?? ''),
            'sub'         => (string) ($r['subcategory'] ?? ''),
            // Projet sur mesure (conciergerie) : les envies du client, sans les préférences de bord.
            'wishes'      => (string) ($r['category'] ?? '') === 'private' ? trim(preg_replace('/^\[[^\]]*\]\s*/u', '', $notes) ?? '') : '',
            'lost'        => \FCP\Horizon\Application\LostItem::view($flex, 'console'),
            'review'      => \FCP\Horizon\Application\Review::of($flex),
            'reviewAsk'   => \FCP\Horizon\Application\ReviewRequest::view($flex),
            'sourcing'    => \FCP\Horizon\Application\ConciergeSourcing::eligible($r) ? \FCP\Horizon\Application\ConciergeSourcing::view($flex) + ['how' => \FCP\Horizon\Application\ConciergeSourcing::mode($r), 'label' => \FCP\Horizon\Application\ConciergeSourcing::label($r), 'vehicle' => \FCP\Horizon\Application\ConciergeSourcing::vehicle($r), 'draft' => \FCP\Horizon\Application\ConciergeSourcing::defaultBrief($r), 'suggest' => \FCP\Horizon\Application\ConciergeSourcing::suggestedKinds((string) ($r['subcategory'] ?? ''), \FCP\Horizon\Application\ConciergeSourcing::vehicle($r))] : null,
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
            'cid'         => (string) ($r['contact_id'] ?? ''),
            'bid'         => (string) ($r['booked_by_contact_id'] ?? ''),
            'total'       => $total,
            'paid'        => $paid,
            'ride'        => $ride ? ['status' => (string) ($ride['status'] ?? ''), 'at' => (array) ($ride['at'] ?? []), 'close' => is_array($ride['close'] ?? null) ? $ride['close'] : null] : null,
            'arrival'     => \FCP\Horizon\Application\ArrivalPhoto::present($flex),
            'extra'       => self::extraFor($flex),
            'dispo'       => \FCP\Horizon\Application\DispoExtra::package($r),
            'dispatch'    => is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : null,
            'pending'     => !empty($flex['console']['pending']),
            'finance'     => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE) ? Finance::course($flex, $r['payments'] ?? [], $notes, $d) : null,
            'payments'    => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE) ? \FCP\Horizon\Application\ConsolePayment::view($r['payments'] ?? []) : [],
            'auto'        => \FCP\Horizon\Application\AutoDispatch::present($flex),
            'prefDriver'  => \FCP\Horizon\Application\AutoDispatch::preferredOf($r),
            'clientType'  => \FCP\Horizon\Domain\ClientTier::type($r['contact']['type'] ?? null),
            'tier'        => \FCP\Horizon\Domain\ClientTier::tier($r['contact']['client_tier'] ?? null),
            'clientKind'  => \FCP\Horizon\Domain\ClientTier::label($r['contact']['type'] ?? null, $r['contact']['client_tier'] ?? null),
            'open'        => \FCP\Horizon\Application\PartnerOffer::present($flex),
            'chatCount'   => is_array($flex['chat']['msgs'] ?? null) ? count($flex['chat']['msgs']) : 0,
            'by'          => (string) ($flex['console']['by'] ?? ''),
            'source'      => (string) ($r['source'] ?? ''),
            'program'     => !empty($flex['program']) ? (string) ((\FCP\Horizon\Application\Programs::find((string) $flex['program'])['name'] ?? '')) : '',
            'hours'       => (float) ($flex['hours'] ?? 0),
            'co2'         => \FCP\Horizon\Application\CarbonService::view($flex),
            'note'        => trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u'], '', $notes) ?? ''),
            'greeter'     => \FCP\Horizon\Domain\GreeterInfo::way($notes),
            'ret'         => \FCP\Horizon\Domain\ReturnRide::present($flex, $notes),
            'greeters'    => (string) ($r['category'] ?? '') === 'private' ? null : \FCP\Horizon\Domain\Greeters::desk($flex, $d, \FCP\Horizon\Application\GreeterDesk::lead($r)),
            'driverLink'  => DriverController::link($ref),
            'detailUrl'   => admin_url('admin.php?page=fcp-horizon-enquiry&ref=' . rawurlencode($ref)),
        ];
    }

    /** Au moins un règlement encaissé sur cette réservation (hors remboursement). @param array<string,mixed> $r */
    private static function isPaid(array $r): bool
    {
        foreach ($r['payments'] ?? [] as $p) {
            if (($p['status'] ?? '') === 'paid' && (int) ($p['amount_cents'] ?? 0) > 0) {
                return true;
            }
        }
        return false;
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
