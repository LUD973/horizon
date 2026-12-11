<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Domain\DriverDossier;

/**
 * Auto-facturation hebdomadaire : French Class Prestige émet, au nom et pour le compte du chauffeur
 * (mandat préalable obligatoire), le relevé des courses réalisées dans la semaine.
 * Historique et numérotation dans les options WordPress (V1).
 */
final class SelfBilling
{
    public const OPTION = 'fcp_selfbills';
    public const SEQ = 'fcp_selfbill_seq';

    /** @return array{0:string,1:string}|null lundi et dimanche d'une semaine ISO « 2026-W49 » */
    public static function range(string $week): ?array
    {
        if (!preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
            return null;
        }
        $d = (new \DateTimeImmutable())->setISODate((int) $m[1], (int) $m[2], 1);
        return [$d->format('Y-m-d'), $d->modify('+6 days')->format('Y-m-d')];
    }

    public static function currentWeek(int $offset = 0): string
    {
        return (new \DateTimeImmutable(wp_date('Y-m-d')))->modify(($offset >= 0 ? '+' : '') . $offset . ' week')->format('o-\WW');
    }

    /**
     * Courses réalisées par le chauffeur dans la semaine.
     *
     * @param array<int,array<string,mixed>> $items courses présentées (ConsoleController::present)
     * @param array<string,mixed> $driver
     * @return array<string,mixed>
     */
    public static function statement(array $driver, string $week, array $items): array
    {
        $lines = [];
        $missing = 0;
        foreach ($items as $i) {
            if (($i['dispatch']['driver_id'] ?? '') !== $driver['id']) {
                continue;
            }
            $done = ($i['ride']['status'] ?? '') === 'done' || in_array($i['status'], ['mission', 'closed'], true);
            if (!$done || in_array($i['status'], ['rejected', 'expired'], true)) {
                continue;
            }
            $cost = $i['finance']['cost'];
            if ($cost === null) {
                $missing++;
            }
            $lines[] = [
                'ref'   => $i['ref'],
                'date'  => $i['date'],
                'time'  => $i['time'],
                'label' => trim(($i['origin'] ?: '—') . ' → ' . ($i['destination'] ?: '—')),
                'sub'   => $i['sub'],
                'amount'=> $cost,
            ];
        }
        usort($lines, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        $dossier = $driver['dossier'] ?? DriverDossier::clean([]);
        // Chauffeur d'une flotte : le relevé est établi au nom de la société du gestionnaire.
        $fleet = \FCP\Horizon\Domain\Fleets::find((string) ($driver['fleet'] ?? ''));
        if ($fleet !== null) {
            $dossier = array_merge($dossier, ['status' => 'flotte', 'company' => $fleet['name'], 'siret' => $fleet['siret'] ?: $dossier['siret'],
                'address' => $fleet['address'] ?: $dossier['address'], 'vat' => $fleet['vat'] ?: $dossier['vat'], 'vat_no' => $fleet['vat_no'] ?: $dossier['vat_no']]);
        }
        $ht = round(array_sum(array_map(static fn ($l) => (float) $l['amount'], $lines)), 2);
        $vat = $dossier['vat'] === 'assujetti' ? round($ht * 0.10, 2) : 0.0;
        $issued = self::find($driver['id'], $week);
        return [
            'week'     => $week,
            'range'    => self::range($week),
            'driver'   => ['id' => $driver['id'], 'name' => $driver['name'], 'company' => $dossier['company'], 'siret' => $dossier['siret'],
                'address' => $dossier['address'], 'vat' => $dossier['vat'], 'vat_no' => $dossier['vat_no'], 'mandate' => $dossier['mandate'], 'status' => $dossier['status']],
            'lines'    => $lines,
            'missing'  => $missing,
            'ht'       => $ht,
            'vat'      => $vat,
            'ttc'      => round($ht + $vat, 2),
            'issued'   => $issued,
            'blockers' => self::blockers($dossier, $lines, $missing),
        ];
    }

    /** @return array<int,string> raisons empêchant l'émission */
    private static function blockers(array $dossier, array $lines, int $missing): array
    {
        $b = [];
        if ($dossier['mandate'] === '') {
            $b[] = 'Mandat d’autofacturation signé (date à renseigner dans le dossier du chauffeur)';
        }
        if ($dossier['siret'] === '') {
            $b[] = 'SIRET du chauffeur';
        }
        if (in_array($dossier['status'], ['societe', 'flotte'], true) && $dossier['company'] === '') {
            $b[] = 'Raison sociale de la société qui facture';
        }
        if ($dossier['address'] === '') {
            $b[] = 'Adresse du chauffeur';
        }
        if ($dossier['vat'] === 'assujetti' && $dossier['vat_no'] === '') {
            $b[] = 'Numéro de TVA du chauffeur';
        }
        if ($lines === []) {
            $b[] = 'Aucune course réalisée cette semaine';
        }
        if ($missing > 0) {
            $b[] = $missing . ' course(s) sans rémunération renseignée';
        }
        return $b;
    }

    /** @return array<string,mixed>|null */
    public static function find(string $driverId, string $week): ?array
    {
        $all = get_option(self::OPTION, []);
        return is_array($all) && isset($all[$driverId . '|' . $week]) ? $all[$driverId . '|' . $week] : null;
    }

    /** @param array<string,mixed> $statement @return array<string,mixed> */
    public static function issue(array $statement, string $by): array
    {
        $key = $statement['driver']['id'] . '|' . $statement['week'];
        $all = get_option(self::OPTION, []);
        $all = is_array($all) ? $all : [];
        if (isset($all[$key])) {
            return $all[$key];
        }
        $year = substr($statement['range'][1], 0, 4);
        $seq = get_option(self::SEQ, []);
        $seq = is_array($seq) ? $seq : [];
        $n = (int) ($seq[$year] ?? 0) + 1;
        $seq[$year] = $n;
        update_option(self::SEQ, $seq, false);
        $rec = [
            'number'    => sprintf('AF-%s-%04d', $year, $n),
            'driver'    => $statement['driver'],
            'week'      => $statement['week'],
            'range'     => $statement['range'],
            'lines'     => $statement['lines'],
            'ht'        => $statement['ht'],
            'vat'       => $statement['vat'],
            'ttc'       => $statement['ttc'],
            'issued_at' => gmdate('c'),
            'by'        => $by,
        ];
        $all[$key] = $rec;
        if (count($all) > 1500) {
            $all = array_slice($all, -1500, null, true);
        }
        update_option(self::OPTION, $all, false);
        return $rec;
    }

    /** @return array<int,array<string,mixed>> derniers relevés émis */
    public static function history(int $limit = 60): array
    {
        $all = get_option(self::OPTION, []);
        $rows = array_values(is_array($all) ? $all : []);
        usort($rows, static fn ($a, $b) => strcmp($b['issued_at'], $a['issued_at']));
        return array_map(static fn ($r) => [
            'number' => $r['number'], 'driver' => $r['driver']['name'], 'driverId' => $r['driver']['id'], 'week' => $r['week'],
            'ttc' => $r['ttc'], 'courses' => count($r['lines']), 'issued_at' => $r['issued_at'],
        ], array_slice($rows, 0, $limit));
    }
}
