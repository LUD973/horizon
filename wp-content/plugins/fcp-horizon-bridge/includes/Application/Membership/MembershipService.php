<?php
declare(strict_types=1);

namespace FCP\Horizon\Application\Membership;

use DateTimeImmutable;
use FCP\Horizon\Console\Finance;
use FCP\Horizon\Data\MembershipRepository;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Membership\BillingPolicy;
use FCP\Horizon\Domain\Membership\BookingOptions;
use FCP\Horizon\Domain\Membership\CardToken;
use FCP\Horizon\Domain\Membership\Catalog;
use FCP\Horizon\Domain\Membership\CorporatePolicy;
use FCP\Horizon\Domain\Membership\MemberPricing;
use FCP\Horizon\Domain\Membership\Qualification;
use FCP\Horizon\Domain\Membership\Savings;
use FCP\Horizon\Domain\Membership\Schedule;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Domain\Pricing\PriceModifiers;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Cas d'usage du Membership : contexte d'un membre, choix à la réservation, droits,
 * qualification Silver, cartes, privilèges partenaires, mensualités.
 *
 * Tous les montants et droits sont recalculés ici, côté serveur ; le navigateur
 * n'envoie qu'un CHOIX (code d'option), jamais un prix ni un solde.
 */
final class MembershipService
{
    private const FLAG_CACHE = 'fcp_membership_flag';

    private MembershipRepository $repo;
    private ?array $settings = null;

    public function __construct(private Config $config, ?MembershipRepository $repo = null)
    {
        $this->repo = $repo ?? new MembershipRepository(new SupabaseClient($config));
    }

    public function repo(): MembershipRepository
    {
        return $this->repo;
    }

    /* ---------- Activation ---------- */

    /** Programme ouvert aux clients (drapeau membership_enabled, coupé par défaut). */
    public function enabled(): bool
    {
        $c = get_transient(self::FLAG_CACHE);
        if ($c !== false) {
            return $c === '1';
        }
        try {
            $on = $this->repo->flag();
        } catch (\Throwable $e) {
            $on = false;
        }
        set_transient(self::FLAG_CACHE, $on ? '1' : '0', 60);
        return $on;
    }

    public function setEnabled(bool $on): void
    {
        $this->repo->setFlag($on);
        delete_transient(self::FLAG_CACHE);
    }

    /** Contacts de recette : voient le Membership avant l'ouverture (formules en brouillon comprises). */
    public static function previewContacts(): array
    {
        $l = get_option('fcp_membership_preview');
        return is_array($l) ? array_values(array_filter($l, static fn ($v): bool => is_string($v) && preg_match('/^[0-9a-f-]{36}$/', $v) === 1)) : [];
    }

    public function visibleFor(string $contactId): bool
    {
        return $this->enabled() || in_array($contactId, self::previewContacts(), true);
    }

    public function preview(string $contactId): bool
    {
        return !$this->enabled() && in_array($contactId, self::previewContacts(), true);
    }

    /** @return array<string,mixed> */
    public function settings(): array
    {
        if ($this->settings === null) {
            try {
                $this->settings = Catalog::settings($this->repo->settings());
            } catch (\Throwable $e) {
                $this->settings = Catalog::settings([]);
            }
        }
        return $this->settings;
    }

    /* ---------- Contexte d'un membre ---------- */

    /**
     * Adhésion qui s'applique au contact pour ce compte (perso ou entreprise), avec ses conditions.
     *
     * @return array<string,mixed>|null
     */
    public function context(string $contactId, string $account): ?array
    {
        $m = null;
        $relation = 'holder';
        $perm = null;
        if ($account !== '' && $account !== 'perso') {
            $m = $this->repo->liveFor('organization_id', $account);
            if ($m !== null) {
                $member = (new PortalRepository(new SupabaseClient($this->config)))->member($contactId, $account);
                if ($member === null) {
                    return null;
                }
                $perm = $this->repo->permission($account, $contactId) ?? CorporatePolicy::defaults((string) $member['role']);
                $relation = (string) $member['role'];
            }
        } else {
            $m = $this->repo->liveFor('contact_id', $contactId);
            if ($m === null) {
                foreach ($this->repo->asBeneficiary($contactId) as $b) {
                    if ($b['segment'] === 'private') {
                        $m = $b;
                        $relation = (string) $b['beneficiary']['relation'];
                        $perm = ['can_use_included' => (bool) $b['beneficiary']['can_use_entitlements'], 'can_use_upgrades' => (bool) $b['beneficiary']['can_use_upgrades']];
                        break;
                    }
                }
            }
        }
        if ($m === null) {
            return null;
        }
        $terms = Catalog::effective(is_array($m['version']['terms'] ?? null) ? $m['version']['terms'] : [], is_array($m['overrides'] ?? null) ? $m['overrides'] : []);
        return ['m' => $m, 'terms' => $terms, 'relation' => $relation, 'perm' => $perm];
    }

    /** Droits utilisables : seulement pour une adhésion active et à jour (ou en simple retard). */
    public static function rightsUsable(array $m): bool
    {
        return ($m['status'] ?? '') === 'active' && !in_array($m['payment_state'] ?? 'none', ['paused', 'suspended'], true);
    }

    /* ---------- Réservation ---------- */

    /**
     * Prix publics (centimes TTC) et coûts estimés par gamme pour une réservation.
     *
     * @param array<string,mixed> $pricing  champs nettoyés par PortalController::cleanPricing
     * @return array{public:array<string,?int>,cost:array<string,?int>,route:?string,service:string,hours:int}
     */
    public function prices(PriceCalculator $calc, array $pricing, string $origin, string $dest, string $date, string $time): array
    {
        $mod = PriceModifiers::for($date, $time);
        $mode = (string) ($pricing['mode'] ?? 'transfer');
        $hours = 0;
        if ($mode === 'dispo') {
            $dur = (string) ($pricing['dur'] ?? '');
            $hours = $dur === 'hour' ? (int) ($pricing['mad_h'] ?? 0) : (PriceCalculator::DISPO_HOURS[$dur] ?? 0);
        }
        $pub = [];
        $cost = [];
        foreach (array_keys(PriceCalculator::TIERS) as $t) {
            // Prestation seule : sans aller-retour ni Greeter (ajoutés au prix public payant).
            $q = PriceModifiers::apply($calc->quote(['tier' => $t] + $pricing, $origin, $dest), $mod);
            $pub[$t] = $q !== null && $q['tier'] === $t ? (int) $q['amount'] * 100 : null;
            $c = null;
            if ($pub[$t] !== null) {
                $sub = Finance::subCost(['range' => $t, 'hours' => $hours], ['origin' => $origin, 'destination' => $dest]);
                if ($sub === null) {
                    $sub = Finance::ruleCost($pub[$t] / 100, '', $t);
                }
                $c = isset($sub[0]) && $sub[0] !== null ? (int) round((float) $sub[0] * 100) : null;
            }
            $cost[$t] = $c;
        }
        $route = $mode === 'transfer' ? $calc->routeKey($pricing, $origin, $dest) : null;
        return ['public' => $pub, 'cost' => $cost, 'route' => $route, 'service' => $mode, 'hours' => $hours];
    }

    /**
     * Choix proposés au membre (recalculés à chaque appel).
     *
     * @param array<string,mixed> $ctx    résultat de context()
     * @param array<string,mixed> $prices résultat de prices()
     * @return array{options:array<int,array<string,mixed>>,discount_pct:float,discount_label:string,plan:string,blocked:string}
     */
    public function options(array $ctx, array $prices, string $range, string $date, bool $simple = true): array
    {
        $m = $ctx['m'];
        $s = $this->settings();
        $planCode = (string) ($m['plan']['code'] ?? '');
        $rule = MemberPricing::ruleFor($this->repo->discounts(), ['plan' => $planCode, 'service' => $prices['service'], 'range' => $range, 'route' => $prices['route'], 'date' => $date !== '' ? $date : gmdate('Y-m-d')]);
        $pct = $rule !== null ? (float) $rule['pct'] : 0.0;
        // Dérogation Bespoke : le pourcentage du contrat remplace la règle générale.
        if (!empty($ctx['terms']['bespoke']) && $ctx['terms']['discount_pct'] > 0) {
            $pct = (float) $ctx['terms']['discount_pct'];
        }
        $usable = self::rightsUsable($m);
        $perm = $ctx['perm'] ?? null;
        $opts = BookingOptions::build([
            'service'         => $prices['service'],
            'range'           => $range,
            'route'           => $prices['route'],
            'hours'           => $prices['hours'],
            'public'          => $prices['public'],
            'cost'            => $prices['cost'],
            'discount_pct'    => ($m['status'] ?? '') === 'active' ? $pct : 0.0,
            'min_margin'      => (float) $s['min_margin_pct'],
            'balances'        => $usable ? $this->repo->balances((string) $m['id']) : [],
            'paths'           => $s['upgrade_paths'],
            'excluded'        => $s['upgrade_excluded'],
            'included_routes' => $s['included_routes'],
            'can_included'    => $usable && ($perm === null || !empty($perm['can_use_included'])),
            'can_upgrade'     => $usable && ($perm === null || !empty($perm['can_use_upgrades'])),
            'plan_name'       => (string) ($m['plan']['name'] ?? ''),
        ]);
        $blocked = '';
        if (!$simple) {
            // Aller-retour ou Greeter : les droits inclus portent sur un trajet simple ; la Maison les applique à la confirmation.
            $opts = array_values(array_filter($opts, static fn (array $o): bool => in_array($o['code'], ['member_rate', 'public'], true)));
            $blocked = 'Vos droits inclus et surclassements s’appliquent à un trajet simple : pour un aller-retour ou un accueil Greeter, la Maison les applique à la confirmation.';
        }
        if (($m['payment_state'] ?? '') === 'paused') {
            $blocked = 'Vos prestations incluses sont en pause le temps de régulariser votre mensualité.';
        } elseif (($m['status'] ?? '') === 'suspended') {
            $blocked = 'Votre adhésion est suspendue : vos réservations restent au tarif habituel.';
        }
        return [
            'options'        => $opts,
            'discount_pct'   => $pct,
            'discount_label' => Catalog::discountLabel((float) ($ctx['terms']['discount_pct'] ?? 0), (string) ($ctx['terms']['discount_label'] ?? '')),
            'plan'           => (string) ($m['plan']['name'] ?? ''),
            'blocked'        => $blocked,
        ];
    }

    /**
     * Après l'enregistrement de la course : réserve les droits du choix et note l'avantage sur la course.
     * Rien n'est consommé ici : la consommation a lieu à la clôture de la course.
     *
     * @param array<string,mixed> $ctx
     * @param array<string,mixed> $opt  option recalculée côté serveur
     * @return array{ok:bool,message:string}
     */
    public function attach(array $ctx, array $opt, string $reference, string $contactId, string $range): array
    {
        $e = $this->repo->enquiryByRef($reference);
        if ($e === null) {
            return ['ok' => false, 'message' => 'Course introuvable.'];
        }
        $m = $ctx['m'];
        $mid = (string) $m['id'];
        $eid = (string) $e['id'];
        $reserved = [];
        foreach ($opt['uses'] as $kind => $qty) {
            $r = $this->repo->reserve($mid, (string) $kind, (float) $qty, $eid, 'enquiry:' . $eid . ':' . $kind, $contactId, 'client');
            if (empty($r['ok'])) {
                // Droit devenu indisponible entre le choix et la confirmation : on rend ce qui a été pris.
                if ($reserved !== []) {
                    $this->repo->settle($eid, 'release', 'système');
                }
                $this->note($e, ['membership' => ['option' => $opt['code'], 'error' => (string) ($r['code'] ?? 'error'), 'plan' => $m['plan']['code'] ?? '']]);
                return ['ok' => false, 'message' => 'Votre avantage n’a pas pu être réservé. La Maison vous confirme le tarif sous peu.'];
            }
            $reserved[] = $kind;
        }
        $d = $e['details'][0] ?? null;
        $kindUsage = match ($opt['code']) {
            'member_rate' => 'discount',
            'included', 'included_upgrade' => 'included',
            'upgrade' => 'upgrade',
            default => null,
        };
        $base = ['membership_id' => $mid, 'enquiry_id' => $eid, 'beneficiary_contact_id' => $contactId, 'status' => 'pending', 'occurred_on' => (string) ($d['service_date'] ?? gmdate('Y-m-d'))];
        if ($kindUsage === 'discount') {
            $this->repo->recordUsage($base + ['kind' => 'discount', 'public_value_cents' => $opt['public_cents'], 'paid_cents' => $opt['pay_cents'], 'saving_cents' => $opt['saving_cents']]);
        } elseif ($kindUsage === 'upgrade') {
            $this->repo->recordUsage($base + ['kind' => 'upgrade', 'public_value_cents' => $opt['public_cents'], 'paid_cents' => $opt['pay_cents'], 'saving_cents' => $opt['saving_cents']]);
        } elseif ($kindUsage === 'included') {
            // Valeur de la prestation incluse (Business), puis, séparément, celle du surclassement.
            $bizPub = $opt['code'] === 'included_upgrade' ? (int) ($opt['business_cents'] ?? 0) : $opt['public_cents'];
            $this->repo->recordUsage($base + ['kind' => 'included', 'public_value_cents' => $bizPub, 'paid_cents' => $opt['pay_cents'], 'saving_cents' => max(0, $bizPub - $opt['pay_cents'])]);
            if ($opt['code'] === 'included_upgrade') {
                $this->repo->recordUsage($base + ['kind' => 'upgrade', 'public_value_cents' => $opt['public_cents'], 'paid_cents' => 0, 'saving_cents' => max(0, $opt['public_cents'] - $bizPub)]);
            }
        }
        if (isset($opt['from'])) {
            $this->repo->recordUpgrade(['membership_id' => $mid, 'enquiry_id' => $eid, 'from_range' => (string) $opt['from'], 'to_range' => (string) $opt['vehicle'],
                'public_from_cents' => $opt['code'] === 'included_upgrade' ? (int) ($opt['business_cents'] ?? 0) : $opt['pay_cents'], 'public_to_cents' => $opt['public_cents']]);
        }
        $this->note($e, ['membership' => [
            'plan'        => (string) ($m['plan']['code'] ?? ''),
            'number'      => (string) $m['member_number'],
            'option'      => (string) $opt['code'],
            'tag'         => (string) $opt['tag'],
            'uses'        => $opt['uses'],
            'public'      => (int) $opt['public_cents'],
            'pay'         => (int) $opt['pay_cents'],
            'saving'      => (int) $opt['saving_cents'],
            'booked'      => $range,
            'vehicle'     => (string) $opt['vehicle'],
            'upgrade'     => isset($opt['from']) ? 'reserved' : null,
        ], 'range' => (string) $opt['vehicle']]);
        return ['ok' => true, 'message' => ''];
    }

    /** @param array<string,mixed> $add */
    private function note(array $e, array $add): void
    {
        $d = $e['details'][0] ?? null;
        if (!is_array($d) || empty($d['id'])) {
            return;
        }
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $this->repo->patchFlex((string) $d['id'], array_merge($flex, $add));
    }

    /* ---------- Cycle de vie d'une course ---------- */

    /** Statut du dossier changé (hook fcp_enquiry_status). */
    public function onStatus(string $ref, string $status): void
    {
        if (!in_array($status, ['closed', 'rejected', 'expired'], true)) {
            return;
        }
        try {
            $e = $this->repo->enquiryByRef($ref);
            if ($e === null) {
                return;
            }
            $eid = (string) $e['id'];
            $flex = is_array($e['details'][0]['flexible_json'] ?? null) ? $e['details'][0]['flexible_json'] : [];
            $hasMember = is_array($flex['membership'] ?? null);
            if ($status === 'closed') {
                if ($hasMember) {
                    $this->repo->settle($eid, 'consume', 'clôture');
                    $this->repo->usagesForEnquiry($eid, ['status' => 'realized']);
                    $this->repo->upgradeStatus($eid, 'consumed');
                    $this->recordCosts($e, $flex);
                }
                $this->qualify($e, $flex);
            } elseif ($hasMember) {
                $action = $this->lateCancel($e) ? 'forfeit' : 'release';
                $this->repo->settle($eid, $action, 'annulation');
                $this->repo->usagesForEnquiry($eid, ['status' => 'cancelled']);
                $this->repo->upgradeStatus($eid, 'released');
            }
        } catch (\Throwable $ex) {
            Logger::error('Membership : statut de course non traité', ['ref' => $ref, 'status' => $status, 'error' => $ex->getMessage()]);
        }
    }

    /**
     * Coûts réellement engagés pour les avantages de la course (jamais montrés au client) :
     * coût de la course pour un transfert inclus ; surcoût par rapport à la gamme réservée pour un surclassement.
     */
    private function recordCosts(array $e, array $flex): void
    {
        $mm = $flex['membership'];
        $d = $e['details'][0] ?? [];
        $f = Finance::course($flex, (array) ($e['payments'] ?? []), '', $d);
        $total = $f['cost'] !== null ? (int) round($f['cost'] * 100) : null;
        $opt = (string) ($mm['option'] ?? '');
        $base = static function (string $range) use ($d): ?int {
            $sub = Finance::subCost(['range' => $range], $d);
            return $sub !== null ? (int) round($sub[0] * 100) : null;
        };
        if ($opt === 'included') {
            $this->repo->usageCost((string) $e['id'], 'included', $total);
        } elseif ($opt === 'upgrade') {
            $from = $base((string) ($mm['booked'] ?? 'e'));
            $this->repo->usageCost((string) $e['id'], 'upgrade', $total !== null && $from !== null ? max(0, $total - $from) : null);
        } elseif ($opt === 'included_upgrade') {
            $biz = $base('e');
            $this->repo->usageCost((string) $e['id'], 'included', $biz ?? $total);
            $this->repo->usageCost((string) $e['id'], 'upgrade', $total !== null && $biz !== null ? max(0, $total - $biz) : null);
        }
    }

    /** Annulation à moins de N heures du départ (réglage) : le droit est perdu, comme une course due. */
    private function lateCancel(array $e): bool
    {
        $d = $e['details'][0] ?? [];
        $when = strtotime(trim((string) ($d['service_date'] ?? '') . ' ' . (string) ($d['service_time'] ?? '00:00')));
        if ($when === false) {
            return false;
        }
        return $when - time() < (int) $this->settings()['cancel_release_hours'] * 3600;
    }

    /** Surclassement impossible à confirmer : le droit est rendu, la gamme réservée revient. */
    public function upgradeUnavailable(string $ref, string $actor): array
    {
        $e = $this->repo->enquiryByRef($ref);
        $flex = is_array($e['details'][0]['flexible_json'] ?? null) ? $e['details'][0]['flexible_json'] : [];
        $mm = $flex['membership'] ?? null;
        if ($e === null || !is_array($mm) || ($mm['upgrade'] ?? null) !== 'reserved') {
            return ['ok' => false, 'message' => 'Aucun surclassement en attente sur cette course.'];
        }
        $eid = (string) $e['id'];
        $m = $this->repo->byNumber((string) ($mm['number'] ?? ''));
        // On rend tous les droits de la course, puis on reprend le transfert inclus s'il y en avait un.
        $this->repo->settle($eid, 'release', $actor);
        if ($m !== null && isset($mm['uses']['transfer_business'])) {
            $this->repo->reserve((string) $m['id'], 'transfer_business', 1, $eid, 'enquiry:' . $eid . ':transfer_business:after-upgrade', null, $actor);
            unset($mm['uses']['upgrade'], $mm['uses']['welcome_upgrade']);
        } else {
            $mm['uses'] = [];
        }
        $this->repo->upgradeStatus($eid, 'unavailable');
        $this->repo->cancelUsage($eid, 'upgrade');
        $mm['upgrade'] = 'unavailable';
        $mm['vehicle'] = $mm['option'] === 'included_upgrade' ? 'e' : (string) $mm['booked'];
        $this->note($e, ['membership' => $mm, 'range' => $mm['vehicle']]);
        $this->repo->audit('membership_upgrade_unavailable', 'enquiries', $eid, ['by' => $actor]);
        return ['ok' => true];
    }

    /* ---------- Qualification Silver ---------- */

    /** @param array<string,mixed> $flex */
    private function qualify(array $e, array $flex): void
    {
        $contact = (string) ($e['contact_id'] ?? '');
        if ($contact === '' || !empty($e['organization_id'])) {
            return; // seules les courses personnelles comptent pour le Private
        }
        $amount = 0;
        $paid = 0;
        $refunded = 0;
        $pStatus = '';
        foreach ((array) ($e['payments'] ?? []) as $p) {
            $pStatus = (string) $p['status'];
            $amount += (int) $p['amount_cents'];
            if (in_array($p['status'], ['paid', 'partially_refunded', 'refunded'], true)) {
                $paid += (int) $p['amount_cents'];
            }
            $refunded += (int) ($p['refunded_cents'] ?? 0);
        }
        $included = is_array($flex['membership'] ?? null) && in_array($flex['membership']['option'] ?? '', ['included', 'included_upgrade'], true);
        [$counts, $why] = Qualification::counts(['status' => 'closed', 'paid_cents' => $paid, 'refunded_cents' => $refunded, 'amount_cents' => $amount, 'included' => $included, 'payment_status' => $pStatus]);
        $date = (string) ($e['details'][0]['service_date'] ?? gmdate('Y-m-d'));
        $silver = $this->repo->planByCode('private_silver');
        $q = Catalog::terms(is_array($silver['current']['terms'] ?? null) ? $silver['current']['terms'] : [])['qualification'] ?? ['rides' => 6, 'window_months' => 6, 'validity_months' => 12];
        $today = new DateTimeImmutable('today');
        $since = $today->modify('-' . $q['window_months'] . ' months')->format('Y-m-d');
        $before = Qualification::progress($this->repo->qualifying($contact, $since), $today, $q['rides'], $q['window_months'])['done'];
        $this->repo->saveQualifying(['contact_id' => $contact, 'enquiry_id' => (string) $e['id'], 'service_date' => $date, 'amount_cents' => $amount, 'counted' => $counts, 'reason' => $why]);
        if (!$counts) {
            return;
        }
        $after = Qualification::progress($this->repo->qualifying($contact, $since), $today, $q['rides'], $q['window_months']);
        $live = $this->repo->liveFor('contact_id', $contact);
        if ($live !== null) {
            return; // déjà membre : la course compte pour le renouvellement Silver
        }
        $msg = Qualification::notification($before, $after['done'], $q['rides']);
        if ($msg !== null && $this->enabled()) {
            do_action('fcp_membership_notify', $contact, $msg);
        }
        // Attribution automatique : seulement si la formule Silver est ouverte à la vente.
        if ($after['qualified'] && $silver !== null && ($silver['status'] ?? '') === 'active' && $this->enabled() && !empty($silver['current']['id'])) {
            $this->createMembership($silver, ['contact_id' => $contact], 'qualification', 'active', $today, 'système');
        }
    }

    /* ---------- Adhésions ---------- */

    /**
     * Crée une adhésion, sa carte et ses premiers droits.
     *
     * @param array<string,mixed> $plan    formule avec « current »
     * @param array<string,string> $holder ['contact_id' => …] ou ['organization_id' => …]
     */
    public function createMembership(array $plan, array $holder, string $source, string $status, DateTimeImmutable $start, string $actor, array $overrides = []): array
    {
        $v = $plan['current'];
        $terms = Catalog::effective(is_array($v['terms'] ?? null) ? $v['terms'] : [], $overrides);
        $validity = (int) ($terms['qualification']['validity_months'] ?? 12);
        $row = [
            'plan_id'         => (string) $plan['id'],
            'plan_version_id' => (string) $v['id'],
            'segment'         => (string) $plan['segment'],
            'status'          => $status,
            'source'          => $source,
            'payment_state'   => ($v['price_cents'] ?? null) ? ($status === 'active' ? 'ok' : 'none') : 'none',
            'started_at'      => $start->format('c'),
            'valid_until'     => $start->modify('+' . $validity . ' months -1 day')->format('Y-m-d'),
            'renews_at'       => ($v['price_cents'] ?? null) ? $start->modify('+1 month')->format('Y-m-d') : null,
            'member_since'    => (int) $start->format('Y'),
            'overrides'       => $overrides === [] ? new \stdClass() : $overrides,
        ] + $holder;
        $m = $this->repo->create($row);
        $name = '';
        if (isset($holder['contact_id'])) {
            $c = (new PortalRepository(new SupabaseClient($this->config)))->findContact($holder['contact_id']);
            $name = trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? ''));
            $this->repo->addBeneficiary((string) $m['id'], $holder['contact_id'], 'holder');
            $tier = ['private_silver' => 'silver', 'private_gold' => 'gold', 'private_signature' => 'signature'][$plan['code']] ?? null;
            if ($tier !== null && $status === 'active') {
                (new SupabaseClient($this->config))->update('contacts', ['id' => 'eq.' . $holder['contact_id'], 'client_tier' => 'in.(standard,regular,vip,silver,gold,signature,black)'], ['client_tier' => $tier]);
            }
        } else {
            $o = (new SupabaseClient($this->config))->select('organizations', ['id' => 'eq.' . $holder['organization_id'], 'select' => 'name', 'limit' => '1']);
            $name = (string) ($o[0]['name'] ?? '');
        }
        $this->repo->issueCard((string) $m['id'], mb_strtoupper($name), (string) $plan['finish']);
        if ($status === 'active') {
            $this->grantDue($m + ['version' => $v, 'overrides' => $overrides], $start);
            $this->scheduleBilling($m + ['version' => $v]);
        }
        $this->repo->audit('membership_created', 'memberships', (string) $m['id'], ['plan' => $plan['code'], 'source' => $source, 'status' => $status, 'by' => $actor]);
        return $m;
    }

    /** Attributions de la période en cours (idempotentes). */
    public function grantDue(array $m, ?DateTimeImmutable $today = null): int
    {
        $today ??= new DateTimeImmutable('today');
        if (($m['status'] ?? '') !== 'active' || empty($m['started_at'])) {
            return 0;
        }
        $terms = Catalog::effective(is_array($m['version']['terms'] ?? null) ? $m['version']['terms'] : [], is_array($m['overrides'] ?? null) ? $m['overrides'] : []);
        $n = 0;
        $until = !empty($m['valid_until']) ? new DateTimeImmutable((string) $m['valid_until']) : null;
        foreach (Schedule::due((string) $m['id'], $terms, new DateTimeImmutable(substr((string) $m['started_at'], 0, 10)), $today, $until) as $g) {
            $r = $this->repo->grant((string) $m['id'], $g['kind'], $g['qty'], $g['start'], $g['end'], $g['expires'], $g['key'], 'calendrier');
            $n += empty($r['replay']) ? 1 : 0;
        }
        return $n;
    }

    /** Mensualités prévues sur l'année d'engagement (aucun prélèvement réel n'est lancé ici). */
    public function scheduleBilling(array $m): void
    {
        $v = $m['version'] ?? [];
        $price = $v['price_cents'] ?? null;
        if ($price === null || (int) $price <= 0 || empty($m['started_at'])) {
            return;
        }
        $start = new DateTimeImmutable(substr((string) $m['started_at'], 0, 10));
        $months = max(1, (int) ($v['commitment_months'] ?? 12));
        foreach (BillingPolicy::periods($start, $start->modify('+' . ($months - 1) . ' months')) as $p) {
            $this->repo->scheduleBilling(['membership_id' => (string) $m['id'], 'period_start' => $p['start'], 'period_end' => $p['end'],
                'amount_cents' => (int) $price, 'basis' => (string) ($v['price_basis'] ?? 'ttc'), 'status' => 'scheduled', 'provider' => (string) ($m['overrides']['billing_provider'] ?? 'manual')]);
        }
    }

    /** Tâche quotidienne : droits du mois, état des paiements, échéances. */
    public function daily(): array
    {
        $today = new DateTimeImmutable('today');
        $s = $this->settings();
        $stats = ['grants' => 0, 'states' => 0, 'expired' => 0];
        foreach ($this->repo->all(2000) as $m) {
            try {
                if (in_array($m['status'], ['active', 'suspended'], true) && !empty($m['valid_until']) && $m['valid_until'] < $today->format('Y-m-d')) {
                    $this->renewOrExpire($m, $today);
                    $stats['expired']++;
                    continue;
                }
                if ($m['status'] === 'active') {
                    $stats['grants'] += $this->grantDue($m, $today);
                }
                $hasPrice = ($m['version']['price_cents'] ?? null) !== null && (int) $m['version']['price_cents'] > 0;
                $state = BillingPolicy::state($this->repo->billing((string) $m['id'], 60), $today, $s, $hasPrice);
                if ($state !== ($m['payment_state'] ?? 'none')) {
                    $patch = ['payment_state' => $state];
                    if ($state === 'suspended' && $m['status'] === 'active') {
                        $patch['status'] = 'suspended';
                    } elseif ($state === 'ok' && $m['status'] === 'suspended' && ($m['payment_state'] ?? '') === 'suspended') {
                        $patch['status'] = 'active';
                    }
                    $this->repo->update((string) $m['id'], $patch);
                    $this->repo->audit('membership_payment_state', 'memberships', (string) $m['id'], $patch);
                    $stats['states']++;
                }
            } catch (\Throwable $e) {
                Logger::error('Membership : tâche quotidienne', ['id' => $m['id'] ?? '', 'error' => $e->getMessage()]);
            }
        }
        return $stats;
    }

    /** Silver : renouvelé si le nombre de courses requis a été atteint pendant la période ; sinon expiré. */
    private function renewOrExpire(array $m, DateTimeImmutable $today): void
    {
        $code = (string) ($m['plan']['code'] ?? '');
        if ($code === 'private_silver' && !empty($m['contact_id'])) {
            $q = Catalog::terms($m['version']['terms'] ?? [])['qualification'] ?? ['renew_rides' => 6, 'validity_months' => 12];
            $start = (new DateTimeImmutable((string) $m['valid_until']))->modify('-' . $q['validity_months'] . ' months')->format('Y-m-d');
            $done = count(array_filter($this->repo->qualifying((string) $m['contact_id'], $start), static fn ($r): bool => !empty($r['counted'])));
            if ($done >= $q['renew_rides']) {
                $this->repo->update((string) $m['id'], ['valid_until' => (new DateTimeImmutable((string) $m['valid_until']))->modify('+' . $q['validity_months'] . ' months')->format('Y-m-d')]);
                $this->repo->audit('membership_renewed', 'memberships', (string) $m['id'], ['rides' => $done]);
                return;
            }
        }
        if (($m['version']['price_cents'] ?? null) !== null && ($m['payment_state'] ?? '') === 'ok') {
            // Formule payante à jour : reconduction (sauf résiliation demandée).
            $this->repo->update((string) $m['id'], ['valid_until' => (new DateTimeImmutable((string) $m['valid_until']))->modify('+12 months')->format('Y-m-d')]);
            $this->scheduleBilling(['id' => $m['id'], 'version' => $m['version'], 'overrides' => $m['overrides'] ?? [], 'started_at' => (new DateTimeImmutable((string) $m['valid_until']))->modify('+1 day')->format('c')]);
            return;
        }
        $this->repo->update((string) $m['id'], ['status' => 'expired']);
        $this->repo->audit('membership_expired', 'memberships', (string) $m['id'], []);
    }

    /* ---------- Carte et partenaires ---------- */

    public function secret(): string
    {
        return hash_hmac('sha256', 'fcp-membership-card', wp_salt('auth'));
    }

    /** @return array{token:string,url:string,expires:int} */
    public function cardToken(array $m, ?string $redemptionId = null): array
    {
        $card = $this->repo->card((string) $m['id']) ?? $this->repo->issueCard((string) $m['id'], '', (string) ($m['plan']['finish'] ?? 'gold'));
        $ttl = (int) $this->settings()['qr_ttl_seconds'];
        $claims = ['m' => (string) $m['id'], 'k' => (int) $card['key_version']];
        if ($redemptionId !== null) {
            $claims['p'] = $redemptionId;
        }
        $t = CardToken::issue($claims, $this->secret(), $ttl, time());
        return ['token' => $t, 'url' => home_url('/verification-membre/?t=' . rawurlencode($t)), 'expires' => time() + $ttl];
    }

    /** Vérification d'un QR : uniquement statut, prénom et initiale, formule, validité. */
    public function verify(string $token): ?array
    {
        $c = CardToken::verify($token, $this->secret(), time());
        if ($c === null) {
            return null;
        }
        $m = $this->repo->find($c['m']);
        $card = $m !== null ? $this->repo->card((string) $m['id']) : null;
        if ($m === null || $card === null || (int) $card['key_version'] !== (int) $c['k']) {
            return null;
        }
        $holder = !empty($m['organization']['name']) ? (string) $m['organization']['name']
            : trim((string) ($m['contact']['first_name'] ?? '') . ' ' . mb_substr((string) ($m['contact']['last_name'] ?? ''), 0, 1) . '.');
        return [
            'valid'   => $m['status'] === 'active' && (empty($m['valid_until']) || $m['valid_until'] >= gmdate('Y-m-d')),
            'status'  => (string) $m['status'],
            'holder'  => $holder,
            'plan'    => Catalog::SEGMENTS[$m['segment']] . ' ' . (string) ($m['plan']['name'] ?? ''),
            'code'    => (string) ($m['plan']['code'] ?? ''),
            'number'  => (string) $m['member_number'],
            'until'   => (string) ($m['valid_until'] ?? ''),
            'claims'  => $c,
            'id'      => (string) $m['id'],
        ];
    }

    /** Privilèges visibles pour la formule du membre (publiés, accord signé, dans leur période). */
    public function privileges(?array $m): array
    {
        $code = (string) ($m['plan']['code'] ?? '');
        $today = gmdate('Y-m-d');
        $out = [];
        foreach ($this->repo->partners(true) as $p) {
            foreach ((array) ($p['privileges'] ?? []) as $v) {
                if (($v['status'] ?? '') !== 'published' || (!empty($v['valid_to']) && $v['valid_to'] < $today) || (!empty($v['valid_from']) && $v['valid_from'] > $today)) {
                    continue;
                }
                $eligible = $v['eligible_plan_codes'] === [] || in_array($code, (array) $v['eligible_plan_codes'], true);
                $out[] = [
                    'id'          => (string) $v['id'],
                    'title'       => (string) $v['title'],
                    'description' => (string) ($v['description'] ?? ''),
                    'conditions'  => (string) ($v['conditions'] ?? ''),
                    'usage'       => (string) $v['usage'],
                    'valid_to'    => (string) ($v['valid_to'] ?? ''),
                    'availability'=> (string) ($v['availability'] ?? ''),
                    'booking'     => (string) ($v['booking_mode'] ?? ''),
                    'eligible'    => $eligible && $m !== null && $m['status'] === 'active',
                    'plans'       => (array) $v['eligible_plan_codes'],
                    'partner'     => ['name' => (string) $p['name'], 'category' => (string) $p['category'], 'category_label' => Catalog::PARTNER_CATEGORIES[$p['category']] ?? '', 'logo' => (string) ($p['logo_url'] ?? ''),
                        'photos' => array_slice((array) $p['photos'], 0, 3), 'presentation' => (string) ($p['presentation'] ?? ''), 'address' => (string) ($p['address'] ?? ''), 'city' => (string) ($p['city'] ?? ''), 'country' => (string) ($p['country'] ?? ''), 'destination' => (string) ($p['destination'] ?? '')],
                ];
            }
        }
        return $out;
    }

    /** Le membre demande un justificatif pour un privilège. */
    public function issueRedemption(array $m, string $privilegeId, string $contactId): array
    {
        $v = $this->repo->privilege($privilegeId);
        if ($v === null || $v['status'] !== 'published' || ($v['partner']['status'] ?? '') !== 'published' || !empty($v['partner']['is_demo'])) {
            return ['ok' => false, 'message' => 'Ce privilège n’est pas disponible.'];
        }
        if ($m['status'] !== 'active' || ($v['eligible_plan_codes'] !== [] && !in_array((string) $m['plan']['code'], (array) $v['eligible_plan_codes'], true))) {
            return ['ok' => false, 'message' => 'Ce privilège est réservé à d’autres statuts.'];
        }
        $used = array_filter($this->repo->redemptions((string) $m['id'], $privilegeId), static fn ($r): bool => $r['status'] === 'validated');
        $max = $v['usage'] === 'single' ? 1 : (int) ($v['max_uses'] ?? 0);
        if ($max > 0 && count($used) >= $max) {
            return ['ok' => false, 'message' => 'Vous avez déjà profité de ce privilège.'];
        }
        $row = $this->repo->createRedemption(['privilege_id' => $privilegeId, 'membership_id' => (string) $m['id'], 'contact_id' => $contactId, 'token_hash' => 'pending-' . bin2hex(random_bytes(8)),
            'short_code' => CardToken::shortCode(), 'expires_at' => gmdate('c', time() + (int) $this->settings()['qr_ttl_seconds'])]);
        $tok = $this->cardToken($m, (string) $row['id']);
        (new SupabaseClient($this->config))->update('membership_partner_redemptions', ['id' => 'eq.' . $row['id']], ['token_hash' => CardToken::hash($tok['token'])]);
        return ['ok' => true, 'url' => $tok['url'], 'token' => $tok['token'], 'expires' => $tok['expires'], 'code' => (string) $row['short_code'], 'number' => (string) $m['member_number'], 'title' => (string) $v['title'], 'partner' => (string) $v['partner']['name']];
    }

    /* ---------- Économies ---------- */

    public function savings(string $membershipId): array
    {
        $u = $this->repo->usages($membershipId, 500);
        $sum = Savings::summary($u, gmdate('Y-m'));
        $log = [];
        foreach (array_slice(array_values(array_filter($u, static fn ($x): bool => $x['status'] !== 'cancelled')), 0, 12) as $x) {
            $log[] = ['kind' => (string) $x['kind'], 'date' => (string) $x['occurred_on'], 'saving' => (int) $x['saving_cents'], 'status' => (string) $x['status']];
        }
        return $sum + ['log' => $log];
    }
}
