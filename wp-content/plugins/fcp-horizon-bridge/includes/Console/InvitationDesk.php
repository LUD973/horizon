<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Application\Invitations;
use FCP\Horizon\Application\Recommendation;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\WelcomeOffers;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Clients › Invitations : invitations nominatives préparées par la Maison (prénom et nom du proche,
 * personne qui le recommande), et gestes des partenaires privilégiés (Business au prix du Confort).
 */
final class InvitationDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $can = static fn (): bool => current_user_can(Roles::MANAGE) || (current_user_can(ClientAccounts::VIEW) && current_user_can(Roles::CREATE));
            $mgr = static fn (): bool => current_user_can(Roles::MANAGE);
            register_rest_route(self::NS, '/console/invitations', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/invitations', ['methods' => 'POST', 'callback' => [$this, 'act'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/welcome-offers', ['methods' => 'POST', 'callback' => [$this, 'saveOffers'], 'permission_callback' => $mgr]);
            register_rest_route(self::NS, '/console/offer-links', ['methods' => 'POST', 'callback' => [$this, 'saveLink'], 'permission_callback' => $mgr]);
        });
    }

    public function list(): WP_REST_Response
    {
        $db = new SupabaseClient($this->config);
        $repo = new PortalRepository($db);
        $phones = [];
        $items = [];
        foreach (array_reverse(Invitations::all()) as $i) {
            $by = $i['by_contact'];
            if ($by !== '' && !isset($phones[$by])) {
                try {
                    $c = $repo->findContact($by);
                    $phones[$by] = ['phone' => (string) ($c['phone'] ?? ''), 'email' => (string) ($c['email'] ?? ''), 'first' => (string) ($c['first_name'] ?? '')];
                } catch (\Throwable $e) {
                    $phones[$by] = ['phone' => '', 'email' => '', 'first' => ''];
                }
            }
            $items[] = $i + ['link' => Invitations::link($i), 'by_phone' => $phones[$by]['phone'] ?? '', 'by_email' => $phones[$by]['email'] ?? '', 'by_first' => $phones[$by]['first'] ?? ''];
            if (count($items) >= 300) {
                break;
            }
        }
        $partners = [];
        $companies = [];
        try {
            foreach ($db->select('organizations', ['kind' => 'eq.company', 'select' => 'id,name', 'order' => 'name.asc', 'limit' => '500']) as $o) {
                $companies[] = ['id' => (string) $o['id'], 'name' => (string) $o['name']];
            }
            foreach ($db->select('organizations', ['kind' => 'eq.partner', 'select' => 'id,name', 'order' => 'name.asc', 'limit' => '300']) as $o) {
                $partners[] = ['id' => (string) $o['id'], 'name' => (string) $o['name']];
            }
        } catch (\Throwable $e) {
            Logger::error('Partenaires illisibles (invitations)', ['error' => $e->getMessage()]);
        }
        return $this->out(['ok' => true, 'invites' => $items, 'partners' => $partners, 'companies' => $companies, 'payers' => WelcomeOffers::PAYERS,
            'offers' => array_map(static fn (array $o): array => $o + ['text' => WelcomeOffers::text($o)], WelcomeOffers::catalog()), 'scopes' => WelcomeOffers::SCOPES, 'tierNames' => array_map(static fn ($t) => $t[0], WelcomeOffers::TIERS),
            'links' => $this->linkStats(), 'log' => array_slice(WelcomeOffers::log(), 0, 60),
            'manager' => current_user_can(Roles::MANAGE), 'ttl' => Invitations::TTL_DAYS,
            'tiers' => array_map(static fn (string $k, array $t): array => ['id' => $k, 'label' => $t[0], 'manager' => $t[2]], array_keys(\FCP\Horizon\Domain\ClientTier::TIERS), \FCP\Horizon\Domain\ClientTier::TIERS),
            'attentions' => \FCP\Horizon\Domain\ClientProfile::OPTIONS], 200);
    }

    public function act(WP_REST_Request $r): WP_REST_Response
    {
        $a = (string) $r->get_param('action');
        $id = (string) $r->get_param('id');
        if ($a === 'create') {
            $who = $this->referrer((string) $r->get_param('by'));
            if ($who === null) {
                return $this->out(['ok' => false, 'message' => 'Choisissez la personne ou le partenaire qui recommande.'], 422);
            }
            $u = wp_get_current_user();
            $tier = (string) $r->get_param('tier');
            // Un statut de membership (Silver, Gold, Signature) se décide par le gérant.
            if (isset(\FCP\Horizon\Domain\ClientTier::TIERS[$tier]) && \FCP\Horizon\Domain\ClientTier::TIERS[$tier][2] && !current_user_can(Roles::MANAGE)) {
                $tier = '';
            }
            $inv = Invitations::create([
                'civ' => $r->get_param('civ'), 'first' => $r->get_param('first'), 'last' => $r->get_param('last'), 'lang' => $r->get_param('lang'), 'note' => $r->get_param('note'),
                'tier' => $tier, 'options' => $r->get_param('options'), 'until' => $r->get_param('until'), 'welcome' => $r->get_param('welcome'), 'offers' => $r->get_param('offers'),
                'author' => $u->display_name ?? '',
            ], $who);
            if (is_string($inv)) {
                return $this->out(['ok' => false, 'message' => $inv], 422);
            }
            Logger::info('Invitation nominative préparée', ['invitation' => $inv['id']]);
            return $this->list();
        }
        $done = match ($a) {
            'sent' => Invitations::markSent($id),
            'renew' => Invitations::renew($id),
            'cancel' => Invitations::cancel($id),
            default => null,
        };
        return $done === null ? $this->out(['ok' => false, 'message' => 'Invitation introuvable.'], 404) : $this->list();
    }

    /**
     * « c:<contact> » (un particulier) ou « o:<organisation> » : un partenaire ou une entreprise cliente,
     * au nom de la société, par son premier membre actif.
     *
     * @return array{code:string,label:string,contact:string,org:string}|null
     */
    private function referrer(string $by): ?array
    {
        $db = new SupabaseClient($this->config);
        $repo = new PortalRepository($db);
        try {
            if (preg_match('/^c:([0-9a-f-]{36})$/', $by, $m)) {
                $c = $repo->findContact($m[1]);
                if ($c === null) {
                    return null;
                }
                return ['code' => Recommendation::codeFor($m[1]), 'label' => Recommendation::fullName($c), 'contact' => $m[1], 'org' => ''];
            }
            if (preg_match('/^o:([0-9a-f-]{36})$/', $by, $m)) {
                $o = $db->select('organizations', ['id' => 'eq.' . $m[1], 'kind' => 'in.(partner,company)', 'select' => 'id,name', 'limit' => '1']);
                $mem = $db->select('account_members', ['organization_id' => 'eq.' . $m[1], 'status' => 'eq.active', 'select' => 'contact_id', 'order' => 'created_at.asc', 'limit' => '1']);
                if ($o === [] || $mem === []) {
                    return null;
                }
                $cid = (string) $mem[0]['contact_id'];
                $c = $repo->findContact($cid);
                return ['code' => Recommendation::codeFor($cid, $m[1]), 'label' => Recommendation::display(Recommendation::fullName($c ?? []), (string) $o[0]['name']), 'contact' => $cid, 'org' => $m[1]];
            }
        } catch (\Throwable $e) {
            Logger::error('Invitation : personne qui recommande introuvable', ['error' => $e->getMessage()]);
        }
        return null;
    }

    public function saveOffers(WP_REST_Request $r): WP_REST_Response
    {
        $list = $r->get_param('offers');
        if (!is_array($list)) {
            return $this->out(['ok' => false, 'message' => 'Liste invalide.'], 422);
        }
        WelcomeOffers::saveCatalog($list);
        return $this->list();
    }

    /** Ambassadeur ou apporteur : offres attachées à son lien, plafond mensuel (0 = illimité), qui finance. */
    public function saveLink(WP_REST_Request $r): WP_REST_Response
    {
        $code = strtolower((string) $r->get_param('code'));
        if ((string) $r->get_param('action') === 'remove' && preg_match('/^[a-z2-9]{8}$/', $code)) {
            WelcomeOffers::removeLink($code);
            return $this->list();
        }
        if (!preg_match('/^[a-z2-9]{8}$/', $code)) {
            $who = $this->referrer((string) $r->get_param('by'));
            if ($who === null) {
                return $this->out(['ok' => false, 'message' => 'Choisissez la personne, le partenaire ou l’entreprise.'], 422);
            }
            $code = $who['code'];
            $base = ['label' => $who['label'], 'by' => (string) $r->get_param('by'), 'contact' => $who['contact'], 'org' => $who['org']];
        } else {
            $old = WelcomeOffers::links()[$code] ?? null;
            if ($old === null) {
                return $this->out(['ok' => false, 'message' => 'Apporteur introuvable.'], 404);
            }
            $base = ['label' => $old['label'], 'by' => $old['by'], 'contact' => $old['contact'], 'org' => $old['org']];
        }
        $kind = (string) $r->get_param('kind') === 'ambassador' && $base['org'] === '' ? 'ambassador' : 'apporteur';
        WelcomeOffers::saveLink($code, $base + ['kind' => $kind, 'offers' => $r->get_param('offers'), 'cap' => (int) $r->get_param('cap'),
            'payer' => (string) $r->get_param('payer'), 'active' => $r->get_param('active') === null ? true : (bool) $r->get_param('active')]);
        Logger::info($kind === 'ambassador' ? 'Ambassadeur de la Maison enregistré' : 'Apporteur enregistré', ['code' => $code]);
        return $this->list();
    }

    /**
     * Suivi par apporteur : invités arrivés par son lien, deuxième course (au moins 2 courses sur 12 mois),
     * chiffre d'affaires réglé de ses invités sur 12 mois, surclassements offerts.
     *
     * @return array<int,array<string,mixed>>
     */
    private function linkStats(): array
    {
        $ins = [];
        try {
            $ins = (new ClientInsights($this->config))->all()['c'] ?? [];
        } catch (\Throwable $e) {
            Logger::error('Suivi apporteurs : chiffres indisponibles', ['error' => $e->getMessage()]);
        }
        $log = WelcomeOffers::log();
        $money = current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
        $out = [];
        foreach (WelcomeOffers::links() as $code => $l) {
            $guests = Recommendation::guests($code);
            $joined = count($guests);
            $second = 0;
            $rev = 0;
            foreach ($guests as $g) {
                $st = $ins[(string) $g['id']] ?? null;
                if ($st !== null && (int) $st['rides'] >= 2) {
                    $second++;
                }
                $rev += (int) ($st['revenue'] ?? 0);
            }
            $out[] = $l + ['code' => $code, 'joined' => $joined, 'second' => $second, 'revenue' => $money ? $rev : null,
                'upgrades' => count(array_filter($log, static fn (array $x): bool => $x['code'] === $code)), 'month' => WelcomeOffers::monthCount($code),
                'invites' => count(Invitations::forCode($code))];
        }
        usort($out, static fn ($a, $b) => [$b['kind'] === 'ambassador', $b['joined']] <=> [$a['kind'] === 'ambassador', $a['joined']]);
        return $out;
    }

    private function out(array $data, int $code): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $code);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
