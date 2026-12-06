<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Application\ConciergeSourcing;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Onglet Partenaires de la Console : le suivi de la relation partenaire.
 *
 *  - Partenaires apporteurs (hôtels, agences, conciergeries…) : leur compte, leurs membres, leur activité
 *    (réservations du mois, à venir, dernière réservation).
 *  - Fournisseurs de la conciergerie et transporteurs : demandes reçues, propositions déposées, propositions retenues.
 *  - Journal de suivi : une note par échange (appel, rendez-vous, relance), avec une prochaine action datée.
 *
 * Les notes de suivi restent dans WordPress (option fcp_partner_followups) : aucune donnée client n'y figure.
 */
final class PartnerHub
{
    private const NS = 'fcp/v1';
    public const VIEW = 'fcp_view_partners';
    private const NOTES = 'fcp_partner_followups';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(self::VIEW);
            register_rest_route(self::NS, '/console/partner-hub', ['methods' => 'GET', 'callback' => [$this, 'hub'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/partner-hub/note', ['methods' => 'POST', 'callback' => [$this, 'note'], 'permission_callback' => $view]);
        });
    }

    public function hub(WP_REST_Request $req): WP_REST_Response
    {
        $db = new SupabaseClient($this->config);
        $accounts = [];
        try {
            $orgs = $db->select('organizations', ['kind' => 'eq.partner', 'select' => 'id,name,partner_trade,created_at', 'order' => 'name.asc', 'limit' => '300']);
            $ids = array_map(static fn (array $o): string => (string) $o['id'], $orgs);
            $members = $ids === [] ? [] : $db->select('account_members', [
                'organization_id' => 'in.(' . implode(',', $ids) . ')', 'status' => 'eq.active',
                'select' => 'organization_id,contact_id', 'limit' => '3000',
            ]);
            $trips = $ids === [] ? [] : $db->select('enquiries', [
                'organization_id' => 'in.(' . implode(',', $ids) . ')',
                'select' => 'organization_id,status,created_at,details:enquiry_details(service_date)', 'order' => 'created_at.desc', 'limit' => '5000',
            ]);
        } catch (\Throwable $e) {
            Logger::error('Partenaires illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Partenaires indisponibles pour le moment.'], 503);
        }
        $today = wp_date('Y-m-d');
        $month = wp_date('Y-m');
        foreach ($orgs as $o) {
            $id = (string) $o['id'];
            $mine = array_values(array_filter($trips, static fn (array $t): bool => (string) $t['organization_id'] === $id));
            $live = array_filter($mine, static fn (array $t): bool => !in_array((string) $t['status'], ['rejected', 'cancelled', 'expired', 'lost'], true));
            $date = static fn (array $t): string => (string) (($t['details'][0] ?? $t['details'] ?? [])['service_date'] ?? '');
            $invited = 0;
            $count = 0;
            foreach ($members as $m) {
                if ((string) $m['organization_id'] === $id) {
                    $count++;
                    if (get_option('fcp_inv_' . md5((string) $m['contact_id']), '') !== '') {
                        $invited++;
                    }
                }
            }
            $accounts[] = [
                'id'       => $id,
                'name'     => (string) $o['name'],
                'trade'    => ClientAccounts::TRADES[(string) ($o['partner_trade'] ?? '')] ?? 'Partenaire',
                'since'    => !empty($o['created_at']) ? wp_date('j M Y', (int) strtotime((string) $o['created_at'])) : '',
                'members'  => $count,
                'invited'  => $invited,
                'total'    => count($live),
                'month'    => count(array_filter($live, static fn (array $t): bool => str_starts_with(wp_date('Y-m', (int) strtotime((string) $t['created_at'])), $month))),
                'upcoming' => count(array_filter($live, static fn (array $t): bool => $date($t) >= $today)),
                'last'     => isset($mine[0]['created_at']) ? wp_date('j M Y', (int) strtotime((string) $mine[0]['created_at'])) : '',
                'lastDays' => isset($mine[0]['created_at']) ? (int) floor((time() - (int) strtotime((string) $mine[0]['created_at'])) / DAY_IN_SECONDS) : null,
            ];
        }

        // Fournisseurs : activité lue dans les demandes envoyées depuis la Conciergerie.
        $stats = [];
        try {
            $rows = $db->select('enquiry_details', ['flexible_json->sourcing' => 'not.is.null', 'select' => 'flexible_json', 'limit' => '2000']);
        } catch (\Throwable $e) {
            $rows = [];
        }
        foreach ($rows as $r) {
            $s = is_array($r['flexible_json']['sourcing'] ?? null) ? $r['flexible_json']['sourcing'] : [];
            $seen = [];
            foreach ((array) ($s['sent'] ?? []) as $x) {
                $p = (string) ($x['partner'] ?? '');
                if ($p !== '' && !isset($seen[$p])) {
                    $seen[$p] = true;
                    $stats[$p]['sent'] = ($stats[$p]['sent'] ?? 0) + 1;
                    $stats[$p]['lastAt'] = max((string) ($stats[$p]['lastAt'] ?? ''), (string) ($x['at'] ?? ''));
                }
            }
            $quotes = (array) ($s['quotes'] ?? []);
            foreach ($quotes as $q) {
                $p = (string) ($q['partner'] ?? '');
                if ($p !== '') {
                    $stats[$p]['quotes'] = ($stats[$p]['quotes'] ?? 0) + 1;
                }
            }
            $pick = isset($s['pick']) ? ($s['offers'][(int) $s['pick']] ?? null) : null;
            if (is_array($pick)) {
                $qi = (int) ($pick['i'] ?? -1);
                $p = (string) ($pick['partner'] ?? ($quotes[$qi]['partner'] ?? ''));
                if ($p !== '') {
                    $stats[$p]['won'] = ($stats[$p]['won'] ?? 0) + 1;
                }
            }
        }
        $suppliers = array_map(static function (array $p) use ($stats): array {
            $st = $stats[$p['id']] ?? [];
            return [
                'id' => (string) $p['id'], 'name' => (string) $p['name'], 'kind' => (string) ($p['kind'] ?? ''), 'city' => (string) ($p['city'] ?? ''),
                'email' => (string) ($p['email'] ?? ''), 'phone' => (string) ($p['phone'] ?? ''),
                'sent' => (int) ($st['sent'] ?? 0), 'quotes' => (int) ($st['quotes'] ?? 0), 'won' => (int) ($st['won'] ?? 0),
                'last' => !empty($st['lastAt']) ? wp_date('j M Y', (int) strtotime((string) $st['lastAt'])) : '',
            ];
        }, ConciergeSourcing::partners());

        return $this->out(['ok' => true, 'accounts' => $accounts, 'suppliers' => $suppliers, 'notes' => self::notes(), 'today' => $today], 200);
    }

    /** POST { target: acc:<id> | sup:<id>, note, next? } ou { done: <id> } ou { delete: <id> } */
    public function note(WP_REST_Request $req): WP_REST_Response
    {
        $list = self::notes();
        $done = (string) $req->get_param('done');
        $del = (string) $req->get_param('delete');
        if ($done !== '' || $del !== '') {
            foreach ($list as $i => $n) {
                if ($n['id'] === $done) {
                    $list[$i]['done'] = true;
                }
                if ($n['id'] === $del && (current_user_can(Roles::MANAGE) || (int) $n['uid'] === get_current_user_id())) {
                    unset($list[$i]);
                }
            }
            update_option(self::NOTES, array_values($list), false);
            return $this->out(['ok' => true, 'notes' => self::notes()], 200);
        }
        $target = (string) $req->get_param('target');
        $text = trim(mb_substr(sanitize_textarea_field((string) $req->get_param('note')), 0, 1200));
        $next = (string) $req->get_param('next');
        if (!preg_match('/^(acc|sup):[A-Za-z0-9_-]{1,40}$/', $target) || $text === '') {
            return $this->out(['ok' => false, 'message' => 'Écrivez la note de suivi.'], 422);
        }
        $u = wp_get_current_user();
        $list[] = [
            'id' => wp_generate_uuid4(), 'target' => $target, 'note' => $text, 'at' => gmdate('c'),
            'uid' => get_current_user_id(), 'by' => $u->display_name ?: $u->user_login,
            'next' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $next) ? $next : '', 'done' => false,
        ];
        update_option(self::NOTES, array_slice($list, -2000), false);
        return $this->out(['ok' => true, 'notes' => self::notes()], 200);
    }

    /** @return array<int,array<string,mixed>> */
    private static function notes(): array
    {
        $l = get_option(self::NOTES);
        $l = is_array($l) ? array_values($l) : [];
        return array_map(static fn (array $n): array => $n + ['when' => wp_date('j M Y · H\hi', (int) strtotime((string) $n['at']))], $l);
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
