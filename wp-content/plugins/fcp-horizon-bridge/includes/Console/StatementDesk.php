<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\ClientProfile;
use FCP\Horizon\Domain\MonthlyStatement;
use FCP\Horizon\Domain\Pricing\Negotiated;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Console › Relevés : chaque mois, les courses des comptes réglés en fin de mois, prêtes à facturer dans le logiciel
 * de la Maison (export CSV, impression), et le suivi « facturé » avec le numéro de facture.
 */
final class StatementDesk
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $can = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::FINANCE);
            register_rest_route(self::NS, '/console/statements', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/statements', ['methods' => 'POST', 'callback' => [$this, 'mark'], 'permission_callback' => $can]);
        });
    }

    public function list(WP_REST_Request $r): WP_REST_Response
    {
        $month = (string) $r->get_param('month');
        if (MonthlyStatement::month($month) === null) {
            $month = MonthlyStatement::previousMonth(wp_date('Y-m-d'));
        }
        [$from, $to] = MonthlyStatement::month($month);
        try {
            $db = new SupabaseClient($this->config);
            $rows = (new ConsoleRepository($db))->between($from, $to);
            $cc = new ConsoleController($this->config);
            $items = array_map(static fn (array $row): array => $cc->present($row) + ['org' => (string) ($row['organization_id'] ?? '')], $rows);
            $orgIds = array_values(array_unique(array_filter(array_column($items, 'org'))));
            $names = [];
            $invoice = [];
            if ($orgIds !== []) {
                foreach ($db->select('organizations', ['id' => 'in.(' . implode(',', $orgIds) . ')', 'select' => 'id,name']) as $o) {
                    $names[(string) $o['id']] = (string) ($o['name'] ?? '');
                }
                foreach ($orgIds as $id) {
                    $invoice[$id] = Negotiated::get($id)['billing'] === 'invoice';
                }
            }
            $deferred = [];
            foreach (array_values(array_unique(array_filter(array_column($items, 'cid')))) as $cid) {
                $p = ClientDesk::read('c', $cid);
                if (!empty($p['options']['deferred'])) {
                    $deferred[$cid] = true;
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Relevés mensuels illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Relevés indisponibles pour le moment.'], 502);
        }
        $list = MonthlyStatement::build($items, $month, $invoice, $names, $deferred);
        $track = MonthlyStatement::tracking($month);
        foreach ($list as &$a) {
            $a['invoiced'] = $track[$a['key']] ?? null;
        }
        unset($a);
        $months = [];
        for ($k = 0; $k < 12; $k++) {
            $months[] = gmdate('Y-m', (int) strtotime(wp_date('Y-m') . '-01 12:00:00 UTC -' . $k . ' month'));
        }
        return $this->out(['ok' => true, 'month' => $month, 'months' => $months, 'list' => $list]);
    }

    public function mark(WP_REST_Request $r): WP_REST_Response
    {
        $month = (string) $r->get_param('month');
        $key = (string) $r->get_param('key');
        if (MonthlyStatement::month($month) === null || !preg_match('/^[co]:[0-9a-f-]{36}$/', $key)) {
            return $this->out(['ok' => false, 'message' => 'Relevé introuvable.'], 400);
        }
        $u = wp_get_current_user();
        MonthlyStatement::mark($month, $key, (string) $r->get_param('invoice'), $u && $u->user_login ? (string) $u->user_login : '');
        return $this->out(['ok' => true, 'invoiced' => MonthlyStatement::tracking($month)[$key] ?? null]);
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status = 200): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
