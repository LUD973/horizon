<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Chiffres d'un client ou d'une société sur douze mois glissants : montant réglé, nombre de courses,
 * dernière course et rythme habituel. Sert au classement de la liste Clients, à la fiche et aux alertes
 * « bon client qui ne réserve plus ». Calculé côté serveur, gardé 10 minutes.
 */
final class ClientInsights
{
    private const CACHE = 'fcp_client_insights';
    private const DONE = ['accepted', 'mission', 'closed'];

    public function __construct(private Config $config)
    {
    }

    /** @return array{c:array<string,array<string,mixed>>,o:array<string,array<string,mixed>>} */
    public function all(bool $fresh = false): array
    {
        $cached = $fresh ? false : get_transient(self::CACHE);
        if (is_array($cached) && isset($cached['c'], $cached['o'])) {
            return $cached;
        }
        $today = wp_date('Y-m-d');
        $from = gmdate('Y-m-d', (int) strtotime($today . ' -365 days'));
        try {
            $rows = (new SupabaseClient($this->config))->select('enquiries', [
                'select' => 'contact_id,booked_by_contact_id,organization_id,status,details:enquiry_details!inner(service_date),payments(status,amount_cents,refunded_cents,livemode)',
                'details.service_date' => 'gte.' . $from,
                'limit' => '5000',
            ]);
        } catch (\Throwable $e) {
            Logger::error('Chiffres clients illisibles', ['error' => $e->getMessage()]);
            return ['c' => [], 'o' => []];
        }
        $out = self::aggregate($rows, $today);
        set_transient(self::CACHE, $out, 10 * MINUTE_IN_SECONDS);
        return $out;
    }

    public static function forget(): void
    {
        delete_transient(self::CACHE);
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array{c:array<string,array<string,mixed>>,o:array<string,array<string,mixed>>}
     */
    public static function aggregate(array $rows, string $today): array
    {
        $acc = ['c' => [], 'o' => []];
        foreach ($rows as $r) {
            if (!in_array((string) ($r['status'] ?? ''), self::DONE, true)) {
                continue;
            }
            $d = $r['details'] ?? [];
            $d = is_array($d) && array_is_list($d) ? ($d[0] ?? []) : $d;
            $date = (string) ($d['service_date'] ?? '');
            $cents = 0;
            foreach (is_array($r['payments'] ?? null) ? $r['payments'] : [] as $p) {
                if (($p['status'] ?? '') === 'paid' && !empty($p['livemode'])) {
                    $cents += (int) ($p['amount_cents'] ?? 0) - (int) ($p['refunded_cents'] ?? 0);
                }
            }
            $keys = [];
            if (!empty($r['contact_id'])) {
                $keys[] = ['c', (string) $r['contact_id']];
            }
            if (!empty($r['booked_by_contact_id']) && $r['booked_by_contact_id'] !== $r['contact_id']) {
                // Une assistante qui réserve pour son dirigeant : la course compte aussi pour elle (sans montant).
                $keys[] = ['c', (string) $r['booked_by_contact_id'], true];
            }
            if (!empty($r['organization_id'])) {
                $keys[] = ['o', (string) $r['organization_id']];
            }
            foreach ($keys as $k) {
                $s = &$acc[$k[0]][$k[1]];
                $s ??= ['revenue' => 0, 'rides' => 0, 'last' => '', 'dates' => []];
                $s['rides']++;
                if (empty($k[2])) {
                    $s['revenue'] += $cents;
                }
                if ($date !== '' && $date <= $today) {
                    $s['dates'][] = $date;
                    if ($date > $s['last']) {
                        $s['last'] = $date;
                    }
                }
                unset($s);
            }
        }
        foreach (['c', 'o'] as $g) {
            foreach ($acc[$g] as $id => $s) {
                $acc[$g][$id] = self::finish($s, $today);
            }
        }
        return $acc;
    }

    /**
     * @param array<string,mixed> $s
     * @return array{revenue:int,rides:int,last:string,avg:int,gap:int,every:int,quiet:bool}
     */
    private static function finish(array $s, string $today): array
    {
        $dates = array_values(array_unique($s['dates']));
        sort($dates);
        $every = 0;
        if (count($dates) >= 3) {
            $span = (strtotime(end($dates)) - strtotime($dates[0])) / 86400;
            $every = (int) max(1, round($span / (count($dates) - 1)));
        }
        $gap = $s['last'] !== '' ? (int) round((strtotime($today) - strtotime($s['last'])) / 86400) : -1;
        // « Ne réserve plus » : un client régulier (au moins 5 courses) silencieux depuis 3 fois son rythme habituel, et au moins 30 jours.
        $quiet = $s['rides'] >= 5 && $every > 0 && $gap >= max(30, 3 * $every);
        return [
            'revenue' => (int) $s['revenue'],
            'rides'   => (int) $s['rides'],
            'last'    => (string) $s['last'],
            'avg'     => $s['rides'] > 0 ? (int) round($s['revenue'] / $s['rides']) : 0,
            'gap'     => $gap,
            'every'   => $every,
            'quiet'   => $quiet,
        ];
    }
}
