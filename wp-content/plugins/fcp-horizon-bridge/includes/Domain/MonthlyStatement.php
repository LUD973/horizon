<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Relevé mensuel des comptes réglés en fin de mois (sociétés sur facture mensuelle, particuliers « Règlement en fin
 * de mois ») : la liste des courses réalisées du mois, prête à reprendre dans le logiciel de facturation de la Maison.
 * Le relevé n'est pas une facture : il ne porte ni numéro légal ni mentions ; il prépare la facture.
 */
final class MonthlyStatement
{
    public const OPTION = 'fcp_statements';
    private const SKIP = ['rejected', 'expired', 'cancelled', 'canceled', 'new', 'qualified', 'quote_sent'];

    /** « 2026-11 » ou null. */
    public static function month(string $m): ?array
    {
        if (!preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $m, $x)) {
            return null;
        }
        $from = $m . '-01';
        return [$from, gmdate('Y-m-t', (int) strtotime($from . ' 12:00:00 UTC'))];
    }

    public static function previousMonth(string $today): string
    {
        return gmdate('Y-m', (int) strtotime(substr($today, 0, 7) . '-01 12:00:00 UTC -1 month'));
    }

    /**
     * @param array<int,array<string,mixed>> $items courses présentées par la Console, avec « org » (organisation)
     * @param array<string,bool>   $orgInvoice organisation → réglée sur facture mensuelle
     * @param array<string,string> $orgNames
     * @param array<string,bool>   $deferred   contact (particulier) → règlement en fin de mois
     * @return array<int,array<string,mixed>> un relevé par compte, trié par montant décroissant
     */
    public static function build(array $items, string $month, array $orgInvoice, array $orgNames, array $deferred): array
    {
        $range = self::month($month);
        if ($range === null) {
            return [];
        }
        $acc = [];
        foreach ($items as $i) {
            $date = (string) ($i['date'] ?? '');
            if ($date < $range[0] || $date > $range[1]) {
                continue;
            }
            $status = (string) ($i['status'] ?? '');
            $done = ($i['ride']['status'] ?? '') === 'done' || in_array($status, ['mission', 'closed'], true);
            if (!$done || in_array($status, self::SKIP, true)) {
                continue;
            }
            $org = (string) ($i['org'] ?? '');
            $cid = (string) ($i['cid'] ?? '');
            if ($org !== '') {
                if (empty($orgInvoice[$org])) {
                    continue;
                }
                $key = 'o:' . $org;
                $name = $orgNames[$org] ?? 'Société';
                $kind = 'o';
            } elseif ($cid !== '' && !empty($deferred[$cid])) {
                $key = 'c:' . $cid;
                $name = (string) ($i['client'] ?? '') ?: 'Client';
                $kind = 'c';
            } else {
                continue;
            }
            $f = is_array($i['finance'] ?? null) ? $i['finance'] : [];
            $price = isset($f['price']) && is_numeric($f['price']) ? round((float) $f['price'], 2) : null;
            $ht = isset($f['ht']) && is_numeric($f['ht']) ? round((float) $f['ht'], 2) : ($price !== null ? round($price / 1.10, 2) : null);
            $paid = is_array($i['paid'] ?? null) ? round(((int) ($i['paid']['amount'] ?? 0)) / 100, 2) : 0.0;
            if (!empty($f['offered'])) {
                $price = 0.0;
                $ht = 0.0;
            }
            $close = is_array($i['ride']['close'] ?? null) ? $i['ride']['close'] : [];
            $acc[$key] ??= ['key' => $key, 'kind' => $kind, 'id' => substr($key, 2), 'name' => $name, 'lines' => []];
            $acc[$key]['lines'][] = [
                'ref'     => (string) ($i['ref'] ?? ''),
                'date'    => $date,
                'time'    => (string) ($i['time'] ?? ''),
                'passenger' => (string) ($i['client'] ?? ''),
                'booker'  => (string) ($i['booker'] ?? ''),
                'route'   => trim(((string) ($i['origin'] ?? '') ?: '—') . ' → ' . ((string) ($i['destination'] ?? '') ?: '—')),
                'service' => (string) ($i['sub'] ?? ''),
                'range'   => (string) ($i['range'] ?? ''),
                'price'   => $price,
                'ht'      => $ht,
                'paid'    => $paid,
                'due'     => $price !== null ? max(0.0, round($price - $paid, 2)) : null,
                'offered' => !empty($f['offered']),
                'toll'    => round((float) ($close['toll'] ?? 0), 2),
                'parking' => round((float) ($close['parking'] ?? 0), 2),
                'wait'    => (int) ($close['wait'] ?? 0),
            ];
        }
        $out = [];
        foreach ($acc as $a) {
            usort($a['lines'], static fn ($x, $y) => strcmp($x['date'] . $x['time'], $y['date'] . $y['time']));
            $sum = static fn (string $k): float => round(array_sum(array_map(static fn ($l) => (float) ($l[$k] ?? 0), $a['lines'])), 2);
            $missing = count(array_filter($a['lines'], static fn ($l) => $l['price'] === null));
            $a['totals'] = ['count' => count($a['lines']), 'price' => $sum('price'), 'ht' => $sum('ht'), 'paid' => $sum('paid'), 'due' => $sum('due'),
                'fees' => round($sum('toll') + $sum('parking'), 2), 'missing' => $missing];
            $a['totals']['vat'] = round($a['totals']['price'] - $a['totals']['ht'], 2);
            $out[] = $a;
        }
        usort($out, static fn ($x, $y) => $y['totals']['due'] <=> $x['totals']['due']);
        return $out;
    }

    /** @return array<string,array<string,mixed>> compte → suivi de facturation de ce mois */
    public static function tracking(string $month): array
    {
        $all = get_option(self::OPTION, []);
        return is_array($all[$month] ?? null) ? $all[$month] : [];
    }

    public static function mark(string $month, string $key, string $invoice, string $by): void
    {
        $all = get_option(self::OPTION, []);
        $all = is_array($all) ? $all : [];
        $invoice = trim(mb_substr(wp_strip_all_tags($invoice), 0, 40));
        if ($invoice === '') {
            unset($all[$month][$key]);
        } else {
            $all[$month][$key] = ['invoice' => $invoice, 'at' => wp_date('Y-m-d'), 'by' => mb_substr($by, 0, 60)];
        }
        // Douze derniers mois conservés : le relevé se recalcule, seul le suivi est gardé.
        krsort($all);
        update_option(self::OPTION, array_slice($all, 0, 24, true), false);
    }
}
