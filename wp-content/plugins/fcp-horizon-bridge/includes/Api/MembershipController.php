<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use DateTimeImmutable;
use FCP\Horizon\Application\Membership\MembershipService;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Membership\BillingPolicy;
use FCP\Horizon\Domain\Membership\CardToken;
use FCP\Horizon\Domain\Membership\Catalog;
use FCP\Horizon\Domain\Membership\CorporatePolicy;
use FCP\Horizon\Domain\Membership\Dashboard;
use FCP\Horizon\Domain\Membership\Qualification;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Horizon Membership — routes (fcp/v1).
 *
 * Mon espace (session client) :
 *   GET  /portal/membership?account=           carte, statut, droits, économies, progression Silver
 *   POST /portal/membership/options            choix à la réservation (recalculés serveur)
 *   POST /portal/membership/card               QR de la carte (jeton signé, courte durée)
 *   GET  /portal/membership/privileges         « Vos privilèges partenaires »
 *   POST /portal/membership/privilege          justificatif pour un privilège
 *   GET  /portal/membership/plans              comparateur des formules
 *   POST /portal/membership/subscribe          demande d'adhésion (sans paiement en ligne)
 *   GET  /portal/membership/company?account=   « Mon entreprise — Membership »
 *   POST /portal/membership/permission         autorisations d'un collaborateur (administrateur)
 * Partenaires :
 *   GET  /verification-membre/?t=…             page de vérification (statut minimal)
 *   POST /membership/redeem                    validation d'un privilège (espace partenaire)
 *   POST /membership/partner-lookup            numéro de membre + code à 4 chiffres
 * Console (gérant) : /console/membership/*
 */
final class MembershipController
{
    private const NS = 'fcp/v1';
    public const VERIFY_PATH = '/verification-membre';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
        add_action('init', [$this, 'serveVerify'], 1);
        add_action('fcp_enquiry_status', [$this, 'onStatus'], 20, 2);
        add_action('fcp_membership_daily', [$this, 'daily']);
        add_action('fcp_membership_notify', [$this, 'notify'], 10, 2);
        if (!wp_next_scheduled('fcp_membership_daily')) {
            wp_schedule_event(strtotime('tomorrow 04:20'), 'daily', 'fcp_membership_daily');
        }
    }

    public function routes(): void
    {
        $open = '__return_true';
        $manage = static fn (): bool => current_user_can(Roles::MANAGE);
        $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
        $r = function (string $path, string $method, string $cb, $perm) {
            register_rest_route(self::NS, $path, ['methods' => $method, 'callback' => [$this, $cb], 'permission_callback' => $perm]);
        };
        $r('/portal/membership', 'GET', 'overview', $open);
        $r('/portal/membership/options', 'POST', 'options', $open);
        $r('/portal/membership/card', 'POST', 'card', $open);
        $r('/portal/membership/privileges', 'GET', 'privileges', $open);
        $r('/portal/membership/privilege', 'POST', 'privilege', $open);
        $r('/portal/membership/plans', 'GET', 'plans', $open);
        $r('/portal/membership/subscribe', 'POST', 'subscribe', $open);
        $r('/portal/membership/company', 'GET', 'company', $open);
        $r('/portal/membership/permission', 'POST', 'permission', $open);
        $r('/membership/redeem', 'POST', 'redeem', $open);
        $r('/membership/partner-lookup', 'POST', 'partnerLookup', $open);
        $r('/console/membership', 'GET', 'consoleAll', $view);
        $r('/console/membership/settings', 'POST', 'consoleSettings', $manage);
        $r('/console/membership/version', 'POST', 'consoleVersion', $manage);
        $r('/console/membership/plan', 'POST', 'consolePlan', $manage);
        $r('/console/membership/discount', 'POST', 'consoleDiscount', $manage);
        $r('/console/membership/member', 'POST', 'consoleMember', $manage);
        $r('/console/membership/member-detail', 'GET', 'consoleMemberDetail', $view);
        $r('/console/membership/adjust', 'POST', 'consoleAdjust', $manage);
        $r('/console/membership/beneficiary', 'POST', 'consoleBeneficiary', $manage);
        $r('/console/membership/partner', 'POST', 'consolePartner', $manage);
        $r('/console/membership/privilege', 'POST', 'consolePrivilege', $manage);
        $r('/console/membership/billing', 'POST', 'consoleBilling', $manage);
        $r('/console/membership/upgrade-unavailable', 'POST', 'consoleUpgradeUnavailable', static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::DISPATCH));
        $r('/console/membership/export', 'GET', 'consoleExport', $view);
    }

    private function svc(): MembershipService
    {
        return new MembershipService($this->config);
    }

    private function out(array $d, int $code = 200): WP_REST_Response
    {
        $r = new WP_REST_Response($d, $code);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }

    /** Contact connecté et autorisé à voir le Membership, sinon une réponse d'erreur. */
    private function who(MembershipService $s): string|WP_REST_Response
    {
        $c = PortalController::currentContact($this->config);
        if ($c === null) {
            return $this->out(['ok' => false], 401);
        }
        if (!$s->visibleFor($c)) {
            return $this->out(['ok' => true, 'enabled' => false]);
        }
        return $c;
    }

    private static function account(WP_REST_Request $r): string
    {
        $a = (string) $r->get_param('account');
        return preg_match('/^[0-9a-f-]{36}$/', $a) ? $a : 'perso';
    }

    /* ======================= Mon espace ======================= */

    public function overview(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        try {
            $account = self::account($req);
            $ctx = $s->context($c, $account);
            $out = ['ok' => true, 'enabled' => true, 'preview' => $s->preview($c), 'account' => $account];
            if ($ctx === null) {
                $out['member'] = null;
                if ($account === 'perso') {
                    $silver = $s->repo()->planByCode('private_silver');
                    $q = Catalog::terms(is_array($silver['current']['terms'] ?? null) ? $silver['current']['terms'] : [])['qualification'] ?? ['rides' => 6, 'window_months' => 6];
                    $today = new DateTimeImmutable('today');
                    $p = Qualification::progress($s->repo()->qualifying($c, $today->modify('-' . $q['window_months'] . ' months')->format('Y-m-d')), $today, $q['rides'], $q['window_months']);
                    $out['progress'] = $p + ['message' => Qualification::message($p['done'], $p['needed']), 'window_months' => $q['window_months']];
                }
                return $this->out($out);
            }
            $m = $ctx['m'];
            $terms = $ctx['terms'];
            $card = $s->repo()->card((string) $m['id']);
            $rows = [];
            foreach ($s->repo()->balanceRows((string) $m['id']) as $b) {
                $k = (string) $b['kind'];
                if (!isset(Catalog::KINDS[$k])) {
                    continue;
                }
                $rows[] = ['kind' => $k, 'label' => Catalog::KINDS[$k][2], 'available' => (float) $b['available'], 'granted' => (float) $b['granted'],
                    'per' => $terms['entitlements'][$k]['per'] ?? ($k === 'welcome_upgrade' ? 'once' : 'year'), 'expires' => (string) ($b['next_expiry'] ?? ''),
                    'tag' => in_array($k, ['upgrade', 'welcome_upgrade'], true) ? Catalog::TAG_UPGRADE : Catalog::TAG_INCLUDED];
            }
            $bill = [];
            $next = null;
            if (in_array($ctx['relation'], ['holder', 'admin', 'travel_manager', 'accounting'], true)) {
                foreach ($s->repo()->billing((string) $m['id'], 24) as $b) {
                    $bill[] = ['period' => (string) $b['period_start'], 'amount' => (int) $b['amount_cents'], 'basis' => (string) $b['basis'], 'status' => (string) $b['status'], 'label' => BillingPolicy::BILLING_STATUS[$b['status']] ?? ''];
                    if ($b['status'] === 'scheduled' && ($next === null || $b['period_start'] < $next['period'])) {
                        $next = end($bill);
                    }
                }
            }
            $ben = [];
            foreach ($s->repo()->beneficiaries((string) $m['id']) as $b) {
                if ($b['relation'] !== 'holder') {
                    $ben[] = ['name' => trim((string) ($b['contact']['first_name'] ?? '') . ' ' . (string) ($b['contact']['last_name'] ?? '')), 'relation' => (string) $b['relation']];
                }
            }
            $v = $m['version'] ?? [];
            $out['member'] = [
                'segment'        => (string) $m['segment'],
                'plan'           => (string) $m['plan']['name'],
                'code'           => (string) $m['plan']['code'],
                'finish'         => (string) $m['plan']['finish'],
                'status'         => (string) $m['status'],
                'status_label'   => ['pending' => 'Adhésion en préparation', 'active' => 'Membre actif', 'suspended' => 'Adhésion suspendue'][$m['status']] ?? '',
                'payment_state'  => (string) $m['payment_state'],
                'payment_label'  => BillingPolicy::STATES[$m['payment_state']] ?? '',
                'number'         => (string) $m['member_number'],
                'holder'         => (string) ($card['holder_label'] ?? ''),
                'since'          => (int) ($m['member_since'] ?? 0),
                'started'        => substr((string) ($m['started_at'] ?? ''), 0, 10),
                'valid_until'    => (string) ($m['valid_until'] ?? ''),
                'renews'         => (string) ($m['renews_at'] ?? ''),
                'relation'       => (string) $ctx['relation'],
                'discount_pct'   => (float) $terms['discount_pct'],
                'discount_label' => Catalog::discountLabel((float) $terms['discount_pct'], (string) $terms['discount_label']),
                'price'          => isset($v['price_cents']) ? (int) $v['price_cents'] : null,
                'basis'          => (string) ($v['price_basis'] ?? 'ttc'),
                'rights'         => $rows,
                'perks'          => $terms['perks'],
                'users'          => $terms['users'],
                'beneficiaries'  => $ben,
                'billing'        => $bill,
                'next_billing'   => $next,
                'savings'        => $s->savings((string) $m['id']),
                'referent'       => (string) ($m['referent'] ?? ''),
                'usable'         => MembershipService::rightsUsable($m),
            ];
            return $this->out($out);
        } catch (\Throwable $e) {
            Logger::error('Membership overview', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Votre Membership est momentanément indisponible.'], 503);
        }
    }

    public function options(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        if (!(new RateLimiter(60))->allow('mb_opt_' . $c)) {
            return $this->out(['ok' => false], 429);
        }
        $ctx = $s->context($c, self::account($req));
        if ($ctx === null) {
            return $this->out(['ok' => true, 'member' => false, 'options' => []]);
        }
        $pricing = $req->get_param('pricing');
        if (!is_array($pricing)) {
            return $this->out(['ok' => false], 422);
        }
        $res = $this->compute($s, $ctx, $pricing, (string) $req->get_param('origin'), (string) $req->get_param('destination'), (string) $req->get_param('date'), (string) $req->get_param('time'));
        return $this->out(['ok' => true, 'member' => true] + $res);
    }

    /**
     * Calcul partagé par l'écran de choix et par l'enregistrement de la réservation.
     *
     * @param array<string,mixed> $pricing
     * @return array<string,mixed>
     */
    public function compute(MembershipService $s, array $ctx, array $pricing, string $origin, string $dest, string $date, string $time): array
    {
        $calc = new PriceCalculator([new RestController($this->config), 'roadKm']);
        $p = PortalController::cleanPricingPublic($pricing);
        $range = (string) ($p['tier'] ?? 'e');
        $simple = empty($p['ret']) && empty($p['greeter']);
        $prices = $s->prices($calc, ['ret' => false, 'greeter' => false] + $p, mb_substr($origin, 0, 160), mb_substr($dest, 0, 160), $date, $time);
        $res = $s->options($ctx, $prices, $range, $date, $simple);
        if (!$simple) {
            // Prix public complet (aller-retour, Greeter) pour le tarif membre.
            $full = $s->prices($calc, $p, mb_substr($origin, 0, 160), mb_substr($dest, 0, 160), $date, $time);
            $res = $s->options($ctx, $full, $range, $date, false);
        }
        // Compte entreprise avec tarifs négociés : la remise Membership ne s'y ajoute pas (pas de cumul).
        $org = (string) ($ctx['m']['organization_id'] ?? '');
        $neg = $org !== '' ? \FCP\Horizon\Domain\Pricing\Negotiated::get($org) : null;
        if ($neg !== null && !empty($neg['on'])) {
            $res['options'] = array_values(array_filter($res['options'], static fn (array $o): bool => $o['code'] !== 'member_rate'));
            $res['negotiated'] = true;
        }
        $res['range'] = $range;
        return $res;
    }

    public function card(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        if (!(new RateLimiter(20))->allow('mb_card_' . $c)) {
            return $this->out(['ok' => false], 429);
        }
        $ctx = $s->context($c, self::account($req));
        if ($ctx === null || $ctx['m']['status'] !== 'active') {
            return $this->out(['ok' => false, 'message' => 'Aucune carte active.'], 404);
        }
        return $this->out(['ok' => true] + $s->cardToken($ctx['m']));
    }

    public function privileges(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        $ctx = $s->context($c, self::account($req));
        $used = [];
        if ($ctx !== null) {
            foreach ($s->repo()->redemptions((string) $ctx['m']['id']) as $r) {
                if ($r['status'] === 'validated') {
                    $used[] = ['title' => (string) ($r['privilege']['title'] ?? ''), 'partner' => (string) ($r['privilege']['partner']['name'] ?? ''), 'date' => substr((string) $r['validated_at'], 0, 10)];
                }
            }
        }
        return $this->out(['ok' => true, 'items' => $s->privileges($ctx['m'] ?? null), 'used' => $used, 'categories' => Catalog::PARTNER_CATEGORIES]);
    }

    public function privilege(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        if (!(new RateLimiter(10))->allow('mb_priv_' . $c)) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $ctx = $s->context($c, self::account($req));
        $id = (string) $req->get_param('id');
        if ($ctx === null || !preg_match('/^[0-9a-f-]{36}$/', $id)) {
            return $this->out(['ok' => false, 'message' => 'Ce privilège est réservé aux membres.'], 403);
        }
        $r = $s->issueRedemption($ctx['m'], $id, $c);
        return $this->out($r, $r['ok'] ? 200 : 409);
    }

    public function plans(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        $preview = $s->preview($c);
        $out = [];
        foreach ($s->repo()->plans() as $p) {
            if (($p['status'] !== 'active' && !$preview) || $p['status'] === 'retired' || !is_array($p['current'] ?? null)) {
                continue;
            }
            $t = Catalog::terms(is_array($p['current']['terms']) ? $p['current']['terms'] : []);
            $rights = [];
            foreach ($t['entitlements'] as $k => $e) {
                $rights[] = ['kind' => $k, 'label' => Catalog::KINDS[$k][0], 'qty' => $e['qty'], 'per' => $e['per']];
            }
            $out[] = ['code' => $p['code'], 'segment' => $p['segment'], 'name' => $p['name'], 'finish' => $p['finish'], 'draft' => $p['status'] !== 'active',
                'price' => $p['current']['price_cents'], 'basis' => $p['current']['price_basis'], 'commitment' => (int) $p['current']['commitment_months'],
                'discount_pct' => $t['discount_pct'], 'discount_label' => Catalog::discountLabel($t['discount_pct'], $t['discount_label']),
                'rights' => $rights, 'perks' => $t['perks'], 'users' => $t['users'], 'welcome_upgrade' => $t['welcome_upgrade'], 'qualification' => $t['qualification']];
        }
        return $this->out(['ok' => true, 'plans' => $out, 'preview' => $preview, 'note' => 'Conditions présentées à titre indicatif, sous réserve de validation par la Maison.']);
    }

    /** Demande d'adhésion : la Maison prend contact ; aucun paiement n'est encaissé en ligne à ce stade. */
    public function subscribe(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        if (!(new RateLimiter(3))->allow('mb_sub_' . $c)) {
            return $this->out(['ok' => false, 'message' => 'Votre demande est déjà enregistrée.'], 429);
        }
        $plan = $s->repo()->planByCode(sanitize_key((string) $req->get_param('plan')));
        $account = self::account($req);
        if ($plan === null || $plan['status'] !== 'active' || empty($plan['current']['id']) || $plan['code'] === 'private_silver') {
            return $this->out(['ok' => false, 'message' => 'Cette formule n’est pas encore ouverte à l’adhésion.'], 409);
        }
        if ($plan['segment'] === 'corporate') {
            $m = $account !== 'perso' ? (new PortalRepository(new SupabaseClient($this->config)))->member($c, $account) : null;
            if ($m === null || $m['role'] !== 'admin') {
                return $this->out(['ok' => false, 'message' => 'Seul l’administrateur du compte entreprise peut souscrire.'], 403);
            }
            $holder = ['organization_id' => $account];
            $live = $s->repo()->liveFor('organization_id', $account);
        } else {
            $holder = ['contact_id' => $c];
            $live = $s->repo()->liveFor('contact_id', $c);
        }
        if ($live !== null && $live['plan']['code'] !== 'private_silver') {
            return $this->out(['ok' => false, 'message' => 'Vous avez déjà une adhésion : votre référent vous accompagne pour en changer.'], 409);
        }
        try {
            if ($live !== null) {
                // Silver → formule payante : l'adhésion Silver reste active jusqu'à l'activation par la Maison.
                $s->repo()->audit('membership_upgrade_request', 'memberships', (string) $live['id'], ['to' => $plan['code']]);
            } else {
                $s->createMembership($plan, $holder, 'subscription', 'pending', new DateTimeImmutable('today'), 'client');
            }
            do_action('fcp_membership_request', $c, (string) $plan['code'], $account);
            return $this->out(['ok' => true, 'message' => 'Merci. Votre référent vous contacte pour finaliser votre adhésion ' . $plan['name'] . '.']);
        } catch (\Throwable $e) {
            Logger::error('Membership subscribe', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Votre demande n’a pas pu être enregistrée. Écrivez-nous sur WhatsApp.'], 503);
        }
    }

    /** « Mon entreprise — Membership » : visible par l'administrateur, le travel manager et la comptabilité. */
    public function company(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        $account = self::account($req);
        $portal = new PortalRepository(new SupabaseClient($this->config));
        $member = $account !== 'perso' ? $portal->member($c, $account) : null;
        if ($member === null || !in_array($member['role'], ['admin', 'travel_manager', 'accounting'], true)) {
            return $this->out(['ok' => false, 'message' => 'Réservé à l’administration du compte.'], 403);
        }
        $m = $s->repo()->liveFor('organization_id', $account);
        if ($m === null) {
            return $this->out(['ok' => true, 'member' => null]);
        }
        $perms = [];
        foreach ($s->repo()->permissions($account) as $p) {
            $perms[(string) $p['contact_id']] = $p;
        }
        $team = [];
        foreach ($portal->team($c, $member + ['role' => $member['role'] === 'accounting' ? 'admin' : $member['role']]) as $t) {
            $p = $perms[$t['id']] ?? CorporatePolicy::defaults($t['role']);
            $team[] = ['id' => $t['id'], 'name' => trim($t['first'] . ' ' . $t['last']), 'job' => $t['job'], 'role' => Catalog::CORPORATE_ROLES[$p['membership_role']] ?? '',
                'membership_role' => $p['membership_role'], 'can_book' => (bool) $p['can_book'], 'can_use_included' => (bool) $p['can_use_included'], 'can_use_upgrades' => (bool) $p['can_use_upgrades'],
                'needs_approval' => (bool) $p['needs_approval'], 'allowed_ranges' => array_values((array) $p['allowed_ranges']), 'cap' => $p['monthly_cap_cents'], 'cost_center' => (string) ($p['cost_center'] ?? '')];
        }
        $terms = Catalog::effective(is_array($m['version']['terms'] ?? null) ? $m['version']['terms'] : [], is_array($m['overrides'] ?? null) ? $m['overrides'] : []);
        $usage = $s->repo()->usages((string) $m['id'], 500);
        $byPerson = [];
        foreach ($usage as $u) {
            if ($u['status'] === 'realized' && str_starts_with((string) $u['occurred_on'], gmdate('Y-m'))) {
                $k = (string) ($u['beneficiary_contact_id'] ?? '');
                $byPerson[$k] = ($byPerson[$k] ?? 0) + 1;
            }
        }
        return $this->out(['ok' => true, 'member' => [
            'plan' => (string) $m['plan']['name'], 'code' => (string) $m['plan']['code'], 'number' => (string) $m['member_number'], 'since' => (int) $m['member_since'],
            'status' => (string) $m['status'], 'users_max' => $terms['users'], 'users' => count($team), 'active_month' => count($byPerson),
            'discount_label' => Catalog::discountLabel($terms['discount_pct'], $terms['discount_label']),
            'rights' => array_map(static fn ($b) => ['kind' => $b['kind'], 'label' => Catalog::KINDS[$b['kind']][2] ?? $b['kind'], 'available' => (float) $b['available'], 'granted' => (float) $b['granted']], $s->repo()->balanceRows((string) $m['id'])),
            'team' => $team, 'roles' => Catalog::CORPORATE_ROLES, 'can_edit' => $member['role'] === 'admin',
            'billing' => $member['role'] !== 'traveller' ? array_map(static fn ($b) => ['period' => $b['period_start'], 'amount' => (int) $b['amount_cents'], 'status' => BillingPolicy::BILLING_STATUS[$b['status']] ?? ''], $s->repo()->billing((string) $m['id'], 12)) : [],
            'savings' => $s->savings((string) $m['id']),
        ]]);
    }

    /** Autorisations d'un collaborateur, réglées par l'administrateur de l'entreprise. */
    public function permission(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $c = $this->who($s);
        if ($c instanceof WP_REST_Response) {
            return $c;
        }
        $account = self::account($req);
        $portal = new PortalRepository(new SupabaseClient($this->config));
        $me = $account !== 'perso' ? $portal->member($c, $account) : null;
        if ($me === null || $me['role'] !== 'admin') {
            return $this->out(['ok' => false, 'message' => 'Réservé à l’administrateur du compte.'], 403);
        }
        $who = (string) $req->get_param('contact_id');
        $ids = array_column($portal->team($c, $me), 'id');
        if (!in_array($who, $ids, true)) {
            return $this->out(['ok' => false, 'message' => 'Cette personne ne fait pas partie du compte.'], 403);
        }
        $ranges = array_values(array_intersect(['c', 'e', 's', 'v'], (array) $req->get_param('allowed_ranges')));
        $role = (string) $req->get_param('membership_role');
        $cap = $req->get_param('cap');
        $row = [
            'membership_role'   => isset(Catalog::CORPORATE_ROLES[$role]) ? $role : 'authorized',
            'can_book'          => (bool) $req->get_param('can_book'),
            'can_use_included'  => (bool) $req->get_param('can_use_included'),
            'can_use_upgrades'  => (bool) $req->get_param('can_use_upgrades'),
            'needs_approval'    => (bool) $req->get_param('needs_approval'),
            'allowed_ranges'    => $ranges === [] ? ['e'] : $ranges,
            'monthly_cap_cents' => is_numeric($cap) && (int) $cap > 0 ? (int) $cap * 100 : null,
            'cost_center'       => mb_substr(sanitize_text_field((string) $req->get_param('cost_center')), 0, 60) ?: null,
        ];
        $s->repo()->savePermission($account, $who, $row);
        $s->repo()->audit('corporate_permission', 'corporate_permissions', $who, $row + ['by' => $c, 'org' => $account]);
        return $this->out(['ok' => true]);
    }

    /* ======================= Partenaires ======================= */

    /** Organisation partenaire de la session Mon espace, si elle correspond au privilège. */
    private function partnerOrg(): ?array
    {
        $c = PortalController::currentContact($this->config);
        if ($c === null) {
            return null;
        }
        $orgs = [];
        foreach ((new PortalRepository(new SupabaseClient($this->config)))->memberships($c) as $m) {
            if (($m['organization']['kind'] ?? '') === 'partner' && in_array($m['role'], ['partner_admin', 'partner_operator'], true)) {
                $orgs[] = (string) $m['organization']['id'];
            }
        }
        return ['contact' => $c, 'orgs' => $orgs];
    }

    public function redeem(WP_REST_Request $req): WP_REST_Response
    {
        $p = $this->partnerOrg();
        if ($p === null || $p['orgs'] === []) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire pour valider.'], 401);
        }
        if (!(new RateLimiter(30))->allow('mb_redeem_' . $p['contact'])) {
            return $this->out(['ok' => false], 429);
        }
        $s = $this->svc();
        $hash = CardToken::hash((string) $req->get_param('t'));
        $r = $s->repo()->redemptionByHash($hash);
        if ($r === null || !in_array((string) ($r['privilege']['partner']['organization_id'] ?? ''), $p['orgs'], true)) {
            return $this->out(['ok' => false, 'message' => 'Ce justificatif ne concerne pas votre établissement.'], 403);
        }
        $res = $s->repo()->redeem($hash, 'partenaire:' . $p['contact']);
        $msg = ['already_used' => 'Ce privilège a déjà été utilisé.', 'expired' => 'Ce justificatif a expiré : le membre peut en générer un nouveau.'][$res['code'] ?? ''] ?? '';
        return $this->out(['ok' => !empty($res['ok']), 'message' => $res['ok'] ?? false ? 'Privilège validé. Merci.' : ($msg ?: 'Validation impossible.')]);
    }

    public function partnerLookup(WP_REST_Request $req): WP_REST_Response
    {
        $p = $this->partnerOrg();
        if ($p === null || $p['orgs'] === []) {
            return $this->out(['ok' => false, 'message' => 'Connectez-vous à votre espace partenaire.'], 401);
        }
        if (!(new RateLimiter(10))->allow('mb_lookup_' . $p['contact'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’essais. Réessayez dans une minute.'], 429);
        }
        $s = $this->svc();
        $num = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', (string) $req->get_param('number')) ?? '');
        $code = preg_replace('/\D/', '', (string) $req->get_param('code')) ?? '';
        $m = preg_match('/^[PC]-\d{6}$/', $num) && strlen($code) === 4 ? $s->repo()->byNumber($num) : null;
        $r = $m !== null ? $s->repo()->redemptionByCode((string) $m['id'], $code) : null;
        if ($r === null) {
            return $this->out(['ok' => false, 'message' => 'Aucun justificatif en cours pour ce numéro et ce code.'], 404);
        }
        $full = $s->repo()->redemptionByHash((string) $r['token_hash']);
        if (!in_array((string) ($full['privilege']['partner']['organization_id'] ?? ''), $p['orgs'], true)) {
            return $this->out(['ok' => false, 'message' => 'Ce justificatif ne concerne pas votre établissement.'], 403);
        }
        $res = $s->repo()->redeem((string) $r['token_hash'], 'partenaire:' . $p['contact']);
        return $this->out(['ok' => !empty($res['ok']), 'message' => !empty($res['ok']) ? 'Privilège « ' . ($full['privilege']['title'] ?? '') . ' » validé.' : 'Validation impossible (justificatif expiré ou déjà utilisé).']);
    }

    /** Page publique de vérification : rien d'autre que le statut, le titulaire abrégé et la validité. */
    public function serveVerify(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        if (rtrim($path, '/') !== self::VERIFY_PATH) {
            return;
        }
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        $tok = isset($_GET['t']) ? (string) wp_unslash($_GET['t']) : '';
        $s = $this->svc();
        $v = $tok !== '' ? $s->verify($tok) : null;
        $priv = null;
        if ($v !== null && !empty($v['claims']['p'])) {
            $r = $s->repo()->redemptionByHash(CardToken::hash($tok));
            $priv = $r !== null ? ['title' => (string) ($r['privilege']['title'] ?? ''), 'conditions' => (string) ($r['privilege']['conditions'] ?? ''), 'partner' => (string) ($r['privilege']['partner']['name'] ?? ''), 'status' => (string) $r['status']] : null;
        }
        echo VerifyPage::render($v, $priv, $tok, rest_url('fcp/v1/membership/redeem'), home_url('/mon-espace/'));
        exit;
    }

    /* ======================= Hooks ======================= */

    public function onStatus(string $ref, string $status): void
    {
        $this->svc()->onStatus($ref, $status);
    }

    /** Message de progression ou de bienvenue sur le téléphone du client (s'il a activé les notifications). */
    public function notify(string $contactId, string $message): void
    {
        try {
            (new \FCP\Horizon\Application\PushNotifier($this->config))->notify('c:' . $contactId, ['title' => 'French Class Prestige', 'body' => $message, 'url' => home_url('/mon-espace/#membership'), 'tag' => 'fcp-membership'], 86400);
        } catch (\Throwable $e) {
            Logger::error('Membership : notification', ['error' => $e->getMessage()]);
        }
    }

    public function daily(): void
    {
        $st = $this->svc()->daily();
        Logger::info('Membership : tâche quotidienne', $st);
    }

    /* ======================= Console ======================= */

    private static function actor(): string
    {
        $u = wp_get_current_user();
        return $u && $u->ID ? (string) $u->display_name . ' (#' . $u->ID . ')' : 'console';
    }

    public function consoleAll(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        try {
            $plans = [];
            foreach ($s->repo()->plans() as $p) {
                $p['versions'] = $s->repo()->versions((string) $p['id']);
                $plans[] = $p;
            }
            $members = $s->repo()->all(1000);
            $billing = $s->repo()->billing(null, 3000);
            $usages = $s->repo()->usages(null, 5000);
            $finance = current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
            return $this->out([
                'ok'         => true,
                'enabled'    => $s->enabled(),
                'preview'    => MembershipService::previewContacts(),
                'settings'   => $s->settings(),
                'plans'      => $plans,
                'discounts'  => $s->repo()->discounts(),
                'members'    => array_map([self::class, 'memberRow'], $members),
                'partners'   => $s->repo()->partners(false),
                'billing'    => $finance ? $billing : [],
                'upgrades'   => $s->repo()->pendingUpgrades(),
                'dashboard'  => $finance ? Dashboard::build($members, $billing, $usages, $s->repo()->allEntitlements(), $s->repo()->allPermissions(), (float) $s->settings()['subscription_vat_pct']) : null,
                'kinds'      => array_map(static fn ($k) => $k[0], Catalog::KINDS),
                'categories' => Catalog::PARTNER_CATEGORIES,
                'roles'      => Catalog::CORPORATE_ROLES,
            ]);
        } catch (\Throwable $e) {
            Logger::error('Console membership', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Base Membership indisponible. La migration 009 est-elle appliquée ?'], 503);
        }
    }

    private static function memberRow(array $m): array
    {
        return [
            'id' => $m['id'], 'number' => $m['member_number'], 'segment' => $m['segment'], 'plan' => $m['plan']['name'] ?? '', 'code' => $m['plan']['code'] ?? '',
            'version' => $m['version']['version'] ?? null, 'status' => $m['status'], 'payment_state' => $m['payment_state'], 'source' => $m['source'],
            'holder' => !empty($m['organization']['name']) ? $m['organization']['name'] : trim(($m['contact']['first_name'] ?? '') . ' ' . ($m['contact']['last_name'] ?? '')),
            'email' => $m['contact']['email'] ?? '', 'since' => $m['member_since'], 'valid_until' => $m['valid_until'], 'started' => substr((string) ($m['started_at'] ?? ''), 0, 10),
            'price' => $m['version']['price_cents'] ?? null, 'basis' => $m['version']['price_basis'] ?? 'ttc', 'referent' => $m['referent'] ?? '', 'overrides' => $m['overrides'] ?? new \stdClass(),
        ];
    }

    public function consoleSettings(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $in = (array) $req->get_param('settings');
        $clean = Catalog::settings($in + $s->settings());
        $s->repo()->saveSettings($clean, self::actor());
        $s->repo()->audit('membership_settings', 'membership_settings', '00000000-0000-0000-0000-000000000000', $clean + ['by' => self::actor()]);
        $prev = $req->get_param('preview');
        if (is_array($prev)) {
            update_option('fcp_membership_preview', array_values(array_filter($prev, static fn ($v): bool => is_string($v) && preg_match('/^[0-9a-f-]{36}$/', $v) === 1)), false);
        }
        $flag = $req->get_param('enabled');
        if ($flag !== null) {
            $s->setEnabled((bool) $flag);
            $s->repo()->audit($flag ? 'membership_opened' : 'membership_closed', 'feature_flags', '00000000-0000-0000-0000-000000000000', ['by' => self::actor()]);
        }
        return $this->out(['ok' => true, 'settings' => $clean]);
    }

    /** Versions : brouillon (créer / modifier), approuver, activer. Une version approuvée ne change plus. */
    public function consoleVersion(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $act = (string) $req->get_param('action');
        $planId = (string) $req->get_param('plan_id');
        $id = (string) $req->get_param('id');
        try {
            if ($act === 'draft') {
                $row = self::versionRow($req);
                if ($id !== '') {
                    $v = $s->repo()->version($id);
                    if ($v === null || $v['status'] !== 'draft') {
                        return $this->out(['ok' => false, 'message' => 'Seule une version en brouillon se modifie. Créez une nouvelle version.'], 409);
                    }
                    $s->repo()->updateVersion($id, $row);
                } else {
                    $v = $s->repo()->createVersion($planId, $row + ['created_by' => self::actor()]);
                    $id = (string) $v['id'];
                }
            } elseif ($act === 'approve') {
                $s->repo()->updateVersion($id, ['status' => 'approved', 'approved_by' => self::actor(), 'approved_at' => gmdate('c')]);
            } elseif ($act === 'activate') {
                $v = $s->repo()->version($id);
                if ($v === null || !in_array($v['status'], ['approved', 'active'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Approuvez la version avant de l’activer.'], 409);
                }
                foreach ($s->repo()->versions((string) $v['plan_id']) as $o) {
                    if ($o['status'] === 'active' && $o['id'] !== $id) {
                        $s->repo()->updateVersion((string) $o['id'], ['status' => 'archived']);
                    }
                }
                $s->repo()->updateVersion($id, ['status' => 'active']);
                $s->repo()->updatePlan((string) $v['plan_id'], ['current_version_id' => $id]);
            } else {
                return $this->out(['ok' => false], 400);
            }
            $s->repo()->audit('membership_version_' . $act, 'membership_plan_versions', $id, ['by' => self::actor()]);
            return $this->out(['ok' => true, 'id' => $id]);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => str_contains($e->getMessage(), '400') ? 'Version figée : créez une nouvelle version.' : 'Enregistrement impossible.'], 409);
        }
    }

    private static function versionRow(WP_REST_Request $req): array
    {
        $price = $req->get_param('price');
        $terms = $req->get_param('terms');
        return [
            'price_cents'       => is_numeric($price) && (float) $price >= 0 ? (int) round((float) $price * 100) : null,
            'price_basis'       => $req->get_param('basis') === 'ht' ? 'ht' : 'ttc',
            'joining_fee_cents' => max(0, (int) round((float) $req->get_param('joining_fee') * 100)),
            'commitment_months' => max(0, min(60, (int) $req->get_param('commitment'))),
            'terms'             => Catalog::terms(is_array($terms) ? $terms : []),
            'note'              => mb_substr(sanitize_textarea_field((string) $req->get_param('note')), 0, 500),
        ];
    }

    /** Formule : ouverture commerciale (active), retrait, nom. */
    public function consolePlan(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $status = (string) $req->get_param('status');
        if (!in_array($status, ['draft', 'active', 'retired'], true)) {
            return $this->out(['ok' => false], 400);
        }
        if ($status === 'active') {
            foreach ($s->repo()->plans() as $p) {
                if ($p['id'] === $id && !in_array($p['current']['status'] ?? '', ['approved', 'active'], true)) {
                    return $this->out(['ok' => false, 'message' => 'Approuvez et activez une version de cette formule avant de l’ouvrir.'], 409);
                }
            }
        }
        $s->repo()->updatePlan($id, ['status' => $status]);
        $s->repo()->audit('membership_plan_' . $status, 'membership_plans', $id, ['by' => self::actor()]);
        return $this->out(['ok' => true]);
    }

    public function consoleDiscount(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $opt = static fn (string $k, array $allowed) => in_array($req->get_param($k), $allowed, true) ? (string) $req->get_param($k) : null;
        $row = [
            'plan_code'   => preg_match('/^[a-z0-9_]{2,40}$/', (string) $req->get_param('plan_code')) ? (string) $req->get_param('plan_code') : null,
            'service'     => $opt('service', ['transfer', 'dispo', 'tour', 'excursion']),
            'range_code'  => $opt('range_code', ['c', 'e', 's', 'v']),
            'destination' => preg_match('/^[a-z_]{2,20}$/', (string) $req->get_param('destination')) ? (string) $req->get_param('destination') : null,
            'pct'         => max(0, min(50, round((float) $req->get_param('pct'), 2))),
            'status'      => $opt('status', ['draft', 'active', 'disabled']) ?? 'draft',
            'valid_from'  => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('valid_from')) ? (string) $req->get_param('valid_from') : null,
            'valid_to'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('valid_to')) ? (string) $req->get_param('valid_to') : null,
            'note'        => mb_substr(sanitize_text_field((string) $req->get_param('note')), 0, 200),
        ];
        $s->repo()->saveDiscount(preg_match('/^[0-9a-f-]{36}$/', $id) ? $id : null, $row);
        $s->repo()->audit('membership_discount', 'membership_discounts', preg_match('/^[0-9a-f-]{36}$/', $id) ? $id : '00000000-0000-0000-0000-000000000000', $row + ['by' => self::actor()]);
        return $this->out(['ok' => true]);
    }

    /** Créer une adhésion ou changer son statut (activer, suspendre, résilier, référent). */
    public function consoleMember(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $act = (string) $req->get_param('action');
        try {
            if ($act === 'create') {
                $plan = $s->repo()->planByCode(sanitize_key((string) $req->get_param('plan')));
                if ($plan === null || empty($plan['current']['id'])) {
                    return $this->out(['ok' => false, 'message' => 'Formule inconnue.'], 404);
                }
                if ($plan['segment'] === 'private') {
                    $c = (new PortalRepository(new SupabaseClient($this->config)))->findContactByEmail(sanitize_email((string) $req->get_param('email')));
                    if ($c === null) {
                        return $this->out(['ok' => false, 'message' => 'Aucun client avec cette adresse e-mail.'], 404);
                    }
                    $holder = ['contact_id' => (string) $c['id']];
                } else {
                    $org = (string) $req->get_param('organization_id');
                    if (!preg_match('/^[0-9a-f-]{36}$/', $org)) {
                        return $this->out(['ok' => false, 'message' => 'Choisissez le compte entreprise.'], 422);
                    }
                    $holder = ['organization_id' => $org];
                }
                $start = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('start')) ? new DateTimeImmutable((string) $req->get_param('start')) : new DateTimeImmutable('today');
                $ov = $req->get_param('overrides');
                $m = $s->createMembership($plan, $holder, $plan['code'] === 'corporate_bespoke' ? 'bespoke' : 'manual', $req->get_param('status') === 'active' ? 'active' : 'pending', $start, self::actor(), is_array($ov) ? ['terms' => Catalog::terms($ov)] + (array) $ov : []);
                return $this->out(['ok' => true, 'id' => $m['id'], 'number' => $m['member_number']]);
            }
            $id = (string) $req->get_param('id');
            $m = $s->repo()->find($id);
            if ($m === null) {
                return $this->out(['ok' => false, 'message' => 'Adhésion introuvable.'], 404);
            }
            $patch = match ($act) {
                'activate' => ['status' => 'active', 'payment_state' => ($m['version']['price_cents'] ?? null) ? 'ok' : 'none'],
                'suspend'  => ['status' => 'suspended'],
                'resume'   => ['status' => 'active'],
                'cancel'   => ['status' => 'cancelled', 'cancelled_at' => gmdate('c')],
                'referent' => ['referent' => mb_substr(sanitize_text_field((string) $req->get_param('referent')), 0, 80)],
                'billing_provider' => ['overrides' => array_merge((array) ($m['overrides'] ?? []), ['billing_provider' => in_array($req->get_param('provider'), ['stripe', 'sepa', 'invoice', 'manual'], true) ? (string) $req->get_param('provider') : 'manual'])],
                default    => null,
            };
            if ($patch === null) {
                return $this->out(['ok' => false], 400);
            }
            if ($act === 'activate' && empty($m['started_at'])) {
                $patch['started_at'] = gmdate('c');
            }
            $s->repo()->update($id, $patch);
            if ($act === 'activate') {
                $m = $s->repo()->find($id);
                $s->grantDue($m);
                $s->scheduleBilling($m);
            }
            $s->repo()->audit('membership_' . $act, 'memberships', $id, $patch + ['by' => self::actor()]);
            return $this->out(['ok' => true]);
        } catch (\Throwable $e) {
            Logger::error('Console membership member', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Opération impossible (une adhésion est peut-être déjà ouverte pour ce titulaire).'], 409);
        }
    }

    public function consoleMemberDetail(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $m = preg_match('/^[0-9a-f-]{36}$/', $id) ? $s->repo()->find($id) : null;
        if ($m === null) {
            return $this->out(['ok' => false], 404);
        }
        return $this->out(['ok' => true, 'member' => self::memberRow($m), 'entitlements' => $s->repo()->entitlements($id), 'transactions' => $s->repo()->transactions($id, 80),
            'beneficiaries' => $s->repo()->beneficiaries($id), 'billing' => $s->repo()->billing($id, 36), 'savings' => $s->savings($id), 'card' => $s->repo()->card($id)]);
    }

    public function consoleAdjust(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $note = mb_substr(sanitize_text_field((string) $req->get_param('note')), 0, 200);
        if ($note === '') {
            return $this->out(['ok' => false, 'message' => 'Indiquez la raison de l’ajustement.'], 422);
        }
        $r = $s->repo()->adjust((string) $req->get_param('entitlement_id'), (float) $req->get_param('delta'), 'adjust:' . wp_generate_uuid4(), self::actor(), $note);
        return $this->out(['ok' => !empty($r['ok']), 'message' => ($r['code'] ?? '') === 'below_used' ? 'Impossible : des droits sont déjà utilisés ou réservés.' : '']);
    }

    public function consoleBeneficiary(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('membership_id');
        $m = $s->repo()->find($id);
        if ($m === null || $m['segment'] !== 'private') {
            return $this->out(['ok' => false], 404);
        }
        $c = (new PortalRepository(new SupabaseClient($this->config)))->findContactByEmail(sanitize_email((string) $req->get_param('email')));
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Aucun client avec cette adresse e-mail.'], 404);
        }
        $rel = (string) $req->get_param('relation');
        $allowed = Catalog::effective($m['version']['terms'] ?? [], (array) ($m['overrides'] ?? []))['beneficiaries'];
        if ($req->get_param('action') === 'remove') {
            $s->repo()->removeBeneficiary($id, (string) $c['id']);
        } elseif (!in_array($rel, $allowed, true)) {
            return $this->out(['ok' => false, 'message' => 'Cette formule ne prévoit pas ce bénéficiaire.'], 409);
        } else {
            $s->repo()->addBeneficiary($id, (string) $c['id'], $rel);
        }
        $s->repo()->audit('membership_beneficiary', 'membership_beneficiaries', $id, ['contact' => $c['id'], 'relation' => $rel, 'action' => (string) $req->get_param('action'), 'by' => self::actor()]);
        return $this->out(['ok' => true]);
    }

    public function consolePartner(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $cat = (string) $req->get_param('category');
        $photos = array_values(array_filter(array_map('esc_url_raw', array_slice((array) $req->get_param('photos'), 0, 8))));
        $row = [
            'name'                => mb_substr(sanitize_text_field((string) $req->get_param('name')), 0, 120),
            'category'            => isset(Catalog::PARTNER_CATEGORIES[$cat]) ? $cat : 'hotel',
            'logo_url'            => esc_url_raw((string) $req->get_param('logo_url')) ?: null,
            'photos'              => $photos,
            'presentation'        => mb_substr(sanitize_textarea_field((string) $req->get_param('presentation')), 0, 1200),
            'address'             => mb_substr(sanitize_text_field((string) $req->get_param('address')), 0, 200),
            'city'                => mb_substr(sanitize_text_field((string) $req->get_param('city')), 0, 80),
            'country'             => mb_substr(sanitize_text_field((string) $req->get_param('country')), 0, 80),
            'destination'         => mb_substr(sanitize_text_field((string) $req->get_param('destination')), 0, 80),
            'organization_id'     => preg_match('/^[0-9a-f-]{36}$/', (string) $req->get_param('organization_id')) ? (string) $req->get_param('organization_id') : null,
            'agreement_signed_at' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('agreement_signed_at')) ? (string) $req->get_param('agreement_signed_at') : null,
            'is_demo'             => (bool) $req->get_param('is_demo'),
            'status'              => in_array($req->get_param('status'), ['draft', 'pending', 'published', 'archived'], true) ? (string) $req->get_param('status') : 'draft',
        ];
        if ($row['name'] === '') {
            return $this->out(['ok' => false, 'message' => 'Indiquez le nom de l’établissement.'], 422);
        }
        try {
            $r = $s->repo()->savePartner(preg_match('/^[0-9a-f-]{36}$/', $id) ? $id : null, $row);
            $s->repo()->audit('membership_partner', 'membership_partners', (string) $r['id'], ['status' => $row['status'], 'by' => self::actor()]);
            return $this->out(['ok' => true, 'id' => $r['id']]);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Publication refusée : indiquez la date de signature de l’accord (un partenaire de démonstration ne se publie jamais).'], 409);
        }
    }

    public function consolePrivilege(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $plans = array_values(array_filter((array) $req->get_param('eligible_plan_codes'), static fn ($v): bool => is_string($v) && preg_match('/^[a-z0-9_]{2,40}$/', $v) === 1));
        $status = in_array($req->get_param('status'), ['draft', 'pending', 'published', 'archived'], true) ? (string) $req->get_param('status') : 'draft';
        $row = [
            'partner_id'          => (string) $req->get_param('partner_id'),
            'title'               => mb_substr(sanitize_text_field((string) $req->get_param('title')), 0, 140),
            'description'         => mb_substr(sanitize_textarea_field((string) $req->get_param('description')), 0, 800),
            'conditions'          => mb_substr(sanitize_textarea_field((string) $req->get_param('conditions')), 0, 800),
            'eligible_plan_codes' => $plans,
            'usage'               => $req->get_param('usage') === 'single' ? 'single' : 'multiple',
            'max_uses'            => (int) $req->get_param('max_uses') > 0 ? (int) $req->get_param('max_uses') : null,
            'valid_from'          => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('valid_from')) ? (string) $req->get_param('valid_from') : null,
            'valid_to'            => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->get_param('valid_to')) ? (string) $req->get_param('valid_to') : null,
            'availability'        => mb_substr(sanitize_text_field((string) $req->get_param('availability')), 0, 200),
            'booking_mode'        => mb_substr(sanitize_text_field((string) $req->get_param('booking_mode')), 0, 200),
            'status'              => $status,
        ] + ($status === 'published' ? ['approved_by' => self::actor(), 'approved_at' => gmdate('c')] : []);
        if ($row['title'] === '' || !preg_match('/^[0-9a-f-]{36}$/', $row['partner_id'])) {
            return $this->out(['ok' => false, 'message' => 'Indiquez le partenaire et l’intitulé du privilège.'], 422);
        }
        try {
            $r = $s->repo()->savePrivilege(preg_match('/^[0-9a-f-]{36}$/', $id) ? $id : null, $row);
            $s->repo()->audit('membership_privilege', 'membership_partner_privileges', (string) $r['id'], ['status' => $status, 'by' => self::actor()]);
            return $this->out(['ok' => true, 'id' => $r['id']]);
        } catch (\Throwable $e) {
            return $this->out(['ok' => false, 'message' => 'Publication refusée : le partenaire doit être publié, avec un accord signé.'], 409);
        }
    }

    /** Mensualités : marquer payée, échouée, offerte, remboursée (suivi manuel tant que le prélèvement automatique n'est pas activé). */
    public function consoleBilling(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $id = (string) $req->get_param('id');
        $st = (string) $req->get_param('status');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id) || !isset(BillingPolicy::BILLING_STATUS[$st])) {
            return $this->out(['ok' => false], 400);
        }
        $patch = ['status' => $st, 'note' => mb_substr(sanitize_text_field((string) $req->get_param('note')), 0, 200), 'set_by' => self::actor()];
        if ($st === 'paid') {
            $patch['paid_at'] = gmdate('c');
        } elseif ($st === 'failed') {
            $patch['failed_at'] = gmdate('c');
        }
        $s->repo()->updateBilling($id, $patch);
        $s->repo()->audit('membership_billing_' . $st, 'membership_billing', $id, $patch);
        return $this->out(['ok' => true]);
    }

    public function consoleUpgradeUnavailable(WP_REST_Request $req): WP_REST_Response
    {
        $r = $this->svc()->upgradeUnavailable((string) $req->get_param('ref'), self::actor());
        return $this->out($r, !empty($r['ok']) ? 200 : 409);
    }

    /** Export CSV : mensualités ou avantages (pour l'expert-comptable). */
    public function consoleExport(WP_REST_Request $req): WP_REST_Response
    {
        $s = $this->svc();
        $kind = $req->get_param('kind') === 'usages' ? 'usages' : 'billing';
        $members = [];
        foreach ($s->repo()->all(3000) as $m) {
            $members[$m['id']] = self::memberRow($m);
        }
        $rows = $kind === 'billing' ? $s->repo()->billing(null, 10000) : $s->repo()->usages(null, 20000);
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF");
        if ($kind === 'billing') {
            fputcsv($fh, ['Numéro', 'Titulaire', 'Formule', 'Période', 'Montant', 'Base', 'Statut', 'Moyen', 'Payée le'], ';');
            foreach ($rows as $r) {
                $m = $members[$r['membership_id']] ?? [];
                fputcsv($fh, [$m['number'] ?? '', $m['holder'] ?? '', $m['plan'] ?? '', $r['period_start'], number_format($r['amount_cents'] / 100, 2, ',', ''), strtoupper((string) $r['basis']), BillingPolicy::BILLING_STATUS[$r['status']] ?? $r['status'], $r['provider'], substr((string) ($r['paid_at'] ?? ''), 0, 10)], ';');
            }
        } else {
            fputcsv($fh, ['Numéro', 'Titulaire', 'Formule', 'Date', 'Avantage', 'Valeur publique', 'Payé', 'Économie', 'Coût engagé', 'Statut'], ';');
            foreach ($rows as $r) {
                $m = $members[$r['membership_id']] ?? [];
                fputcsv($fh, [$m['number'] ?? '', $m['holder'] ?? '', $m['plan'] ?? '', $r['occurred_on'], $r['kind'], number_format($r['public_value_cents'] / 100, 2, ',', ''), number_format($r['paid_cents'] / 100, 2, ',', ''), number_format($r['saving_cents'] / 100, 2, ',', ''), $r['cost_cents'] !== null ? number_format($r['cost_cents'] / 100, 2, ',', '') : '', $r['status']], ';');
            }
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return $this->out(['ok' => true, 'filename' => 'membership-' . $kind . '-' . gmdate('Y-m-d') . '.csv', 'csv' => $csv]);
    }
}
