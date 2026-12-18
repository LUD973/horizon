<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Carnet de voyage digital (bridge 0.66.53).
 *
 * Un carnet regroupe les dossiers d'un voyageur (transferts, mises à disposition, accueils) et ce que l'agence
 * ou la Maison y ajoute : hôtels, réservations, expériences, vols, temps libres. Les trajets ne sont pas recopiés :
 * ils sont relus à chaque ouverture, si bien que l'heure, le chauffeur et son véhicule sont toujours ceux du jour.
 *
 * Le voyageur l'ouvre par un lien secret (/carnet/<jeton>/), sans compte. Le carnet porte la marque de l'agence
 * (« Orchestré par French Class Prestige ») ou celle de la Maison.
 *
 * Fonctions pures : aucune lecture ni écriture ici (testables sans WordPress).
 */
final class TravelBook
{
    public const KINDS = [
        'vol'     => 'Vol',
        'accueil' => 'Accueil',
        'voiture' => 'Votre chauffeur',
        'table'   => 'Réservation',
        'visite'  => 'Expérience',
        'hotel'   => 'Hôtel',
        'libre'   => 'Temps libre',
    ];
    /** Étapes que l'agence ou la Maison saisit (les trajets avec chauffeur viennent des dossiers). */
    public const MANUAL_KINDS = ['vol', 'table', 'visite', 'hotel', 'libre', 'accueil'];
    public const BRANDS = ['maison', 'agence', 'conciergerie'];
    public const MAX_DAYS = 45;
    public const MAX_STEPS = 150;
    public const MAX_HOTELS = 12;
    private const LIVE_STATUSES = ['new', 'qualified', 'quote_draft', 'quote_sent', 'accepted', 'mission', 'closed'];
    private const CONFIRMED = ['accepted', 'mission', 'closed'];

    /**
     * Nettoie la saisie (agence ou Console). Renvoie [erreurs, champs].
     *
     * @param array<string,mixed> $in
     * @return array{0: array<string,string>, 1: array<string,mixed>}
     */
    public static function clean(array $in): array
    {
        $e = [];
        $t = static fn ($v, int $n): string => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v) ?? ''), 0, $n);
        $long = static fn ($v, int $n): string => mb_substr(trim(str_replace("\r", '', (string) $v)), 0, $n);
        $f = [
            'title'      => $t($in['title'] ?? '', 90),
            'travellers' => $t($in['travellers'] ?? '', 90),
            'cities'     => [],
            'advisor'    => ['name' => $t($in['advisor']['name'] ?? '', 60), 'phone' => self::phone((string) ($in['advisor']['phone'] ?? ''))],
            'welcome'    => $long($in['welcome'] ?? '', 400),
            'hotels'     => [],
            'steps'      => [],
            'days'       => [],
        ];
        if ($f['title'] === '') {
            $e['title'] = 'Donnez un titre au voyage, par exemple « Votre voyage de noces en France ».';
        }
        if ($f['travellers'] === '') {
            $e['travellers'] = 'Indiquez pour qui est le carnet, par exemple « Clara et Thomas Whitfield ».';
        }
        foreach (is_array($in['cities'] ?? null) ? $in['cities'] : explode(',', (string) ($in['cities'] ?? '')) as $c) {
            $c = $t($c, 40);
            if ($c !== '' && count($f['cities']) < 8) {
                $f['cities'][] = $c;
            }
        }
        foreach (is_array($in['hotels'] ?? null) ? array_slice($in['hotels'], 0, self::MAX_HOTELS) : [] as $i => $h) {
            if (!is_array($h)) {
                continue;
            }
            $name = $t($h['name'] ?? '', 80);
            if ($name === '') {
                continue;
            }
            $from = self::date((string) ($h['from'] ?? ''));
            $nights = max(1, min(30, (int) ($h['nights'] ?? 1)));
            if ($from === '') {
                $e['hotel' . $i] = 'Indiquez la date d’arrivée à « ' . $name . ' ».';
            }
            $f['hotels'][] = ['name' => $name, 'detail' => $t($h['detail'] ?? '', 90), 'from' => $from, 'nights' => $nights];
        }
        foreach (is_array($in['steps'] ?? null) ? array_slice($in['steps'], 0, self::MAX_STEPS) : [] as $i => $s) {
            if (!is_array($s)) {
                continue;
            }
            $title = $t($s['title'] ?? '', 90);
            if ($title === '') {
                continue;
            }
            $kind = (string) ($s['kind'] ?? 'visite');
            $date = self::date((string) ($s['date'] ?? ''));
            if ($date === '') {
                $e['step' . $i] = 'Indiquez la date de « ' . $title . ' ».';
            }
            $f['steps'][] = [
                'id'     => preg_match('/^[a-z0-9]{6,16}$/', (string) ($s['id'] ?? '')) ? (string) $s['id'] : substr(md5($title . $date . $i . microtime()), 0, 10),
                'date'   => $date,
                'time'   => self::time((string) ($s['time'] ?? '')),
                'kind'   => in_array($kind, self::MANUAL_KINDS, true) ? $kind : 'visite',
                'title'  => $title,
                'place'  => $t($s['place'] ?? '', 140),
                'note'   => $long($s['note'] ?? '', 400),
                'policy' => $long($s['policy'] ?? '', 300),
                'inc'    => !empty($s['inc']),
                'contact' => ['name' => $t($s['contact']['name'] ?? '', 50), 'role' => $t($s['contact']['role'] ?? '', 50), 'phone' => self::phone((string) ($s['contact']['phone'] ?? ''))],
            ];
        }
        foreach (is_array($in['days'] ?? null) ? $in['days'] : [] as $date => $d) {
            $date = self::date((string) $date);
            if ($date === '' || !is_array($d)) {
                continue;
            }
            $dt = ['title' => $t($d['title'] ?? '', 70), 'intro' => $long($d['intro'] ?? '', 240)];
            if ($dt['title'] !== '' || $dt['intro'] !== '') {
                $f['days'][$date] = $dt;
            }
        }
        if ($f['advisor']['phone'] === '' && trim((string) ($in['advisor']['phone'] ?? '')) !== '') {
            $e['advisor'] = 'Le numéro du conseiller n’est pas valide (format international, par exemple +33 6 12 34 56 78).';
        }
        return [$e, $f];
    }

    /**
     * Nouveau carnet.
     *
     * @param array<string,mixed> $fields  sortie de clean()
     * @param list<string> $refs           références des dossiers du voyageur
     * @return array<string,mixed>
     */
    public static function create(string $id, string $token, string $org, string $brand, string $brandName, array $fields, array $refs, string $by, string $now): array
    {
        return [
            'id'         => $id,
            'token'      => $token,
            'org'        => $org,
            'brand'      => in_array($brand, self::BRANDS, true) ? $brand : 'maison',
            'brandName'  => $brandName,
            'refs'       => self::refs($refs),
            'snapshot'   => [],
            'created_at' => $now,
            'updated_at' => $now,
            'by'         => $by,
            'opened_at'  => '',
        ] + $fields;
    }

    /** @param list<mixed> $refs @return list<string> */
    public static function refs(array $refs): array
    {
        $out = [];
        foreach ($refs as $r) {
            $r = strtoupper(trim((string) $r));
            if (preg_match('/^[A-Z0-9-]{4,40}$/', $r) && !in_array($r, $out, true) && count($out) < 60) {
                $out[] = $r;
            }
        }
        return $out;
    }

    /**
     * Ligne de dossier (enquiries + enquiry_details) → trajet du carnet. Null si annulé, expiré ou hors carnet.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>|null
     */
    public static function tripOf(array $row): ?array
    {
        if (!in_array((string) ($row['status'] ?? ''), self::LIVE_STATUSES, true) || (string) ($row['category'] ?? '') === 'private') {
            return null;
        }
        $d = $row['details'][0] ?? ($row['details'] ?? []);
        $d = is_array($d) ? $d : [];
        $date = self::date((string) ($d['service_date'] ?? ''));
        if ($date === '') {
            return null;
        }
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $disp = is_array($flex['dispatch'] ?? null) && !empty($flex['dispatch']['name']) ? $flex['dispatch'] : null;
        $sub = strtolower((string) ($row['subcategory'] ?? ''));
        return [
            'ref'         => (string) ($row['public_reference'] ?? ''),
            'date'        => $date,
            'time'        => self::time(substr((string) ($d['service_time'] ?? ''), 0, 5)),
            'origin'      => (string) ($d['origin'] ?? ''),
            'destination' => (string) ($d['destination'] ?? ''),
            'flight'      => (string) ($d['flight_number'] ?? ''),
            'train'       => (string) ($d['train_number'] ?? ''),
            'greeter'     => str_contains($sub, 'greet') || str_contains($sub, 'accueil'),
            'dispo'       => str_contains($sub, 'dispo') || str_contains($sub, 'hour'),
            'confirmed'   => in_array((string) $row['status'], self::CONFIRMED, true),
            'driver'      => $disp === null ? null : [
                'name'    => (string) strtok((string) $disp['name'], ' '),
                'vehicle' => (string) ($disp['vehicle'] ?? ''),
                'plate'   => (string) ($disp['plate'] ?? ''),
                'phone'   => self::phone((string) ($disp['phone'] ?? '')),
            ],
        ];
    }

    /**
     * Ce que voit le voyageur. $trips : trajets relus à l'ouverture (tripOf), indexés ou non.
     * Le téléphone du chauffeur n'apparaît que la veille et le jour du trajet.
     *
     * @param array<string,mixed> $book
     * @param list<array<string,mixed>> $trips
     * @return array<string,mixed>
     */
    public static function publicView(array $book, array $trips, string $today, string $houseWa = ''): array
    {
        $tomorrow = date('Y-m-d', (int) strtotime($today . ' +1 day'));
        $ev = [];
        foreach ($trips as $tr) {
            if (!in_array($tr['ref'], $book['refs'] ?? [], true)) {
                continue;
            }
            $drv = $tr['driver'];
            if ($drv !== null && $tr['date'] > $tomorrow) {
                $drv['phone'] = '';
            }
            $via = $tr['flight'] !== '' ? ' · vol ' . $tr['flight'] : ($tr['train'] !== '' ? ' · train ' . $tr['train'] : '');
            $title = $tr['greeter'] ? 'Accueil personnalisé' : ($tr['dispo'] ? 'Votre chauffeur est à disposition' : ($tr['destination'] !== '' ? 'Transfert vers ' . trim(explode(',', $tr['destination'])[0]) : 'Votre chauffeur'));
            $ev[] = [
                'date' => $tr['date'], 'time' => $tr['time'], 'kind' => $tr['greeter'] ? 'accueil' : 'voiture', 'title' => $title,
                'place' => trim(self::short($tr['origin']) . $via, ' ·'), 'note' => $tr['dispo'] && $tr['destination'] !== '' ? 'Vers ' . $tr['destination'] : '',
                'policy' => '', 'inc' => true, 'confirmed' => $tr['confirmed'],
                'who' => $drv === null ? null : ['name' => $drv['name'], 'role' => 'Votre chauffeur', 'detail' => trim($drv['vehicle'] . ($drv['plate'] !== '' ? ' · ' . $drv['plate'] : '')), 'phone' => $drv['phone']],
            ];
        }
        foreach ($book['steps'] ?? [] as $s) {
            if ($s['date'] === '') {
                continue;
            }
            $c = $s['contact'] ?? ['name' => '', 'role' => '', 'phone' => ''];
            $ev[] = [
                'date' => $s['date'], 'time' => $s['time'], 'kind' => $s['kind'], 'title' => $s['title'], 'place' => $s['place'], 'note' => $s['note'],
                'policy' => $s['policy'], 'inc' => (bool) $s['inc'], 'confirmed' => $s['kind'] === 'table',
                'who' => $c['name'] !== '' ? ['name' => $c['name'], 'role' => $c['role'], 'detail' => '', 'phone' => $c['phone']] : null,
            ];
        }
        $dates = array_merge(array_column($ev, 'date'), array_column($book['hotels'] ?? [], 'from'));
        foreach ($book['hotels'] ?? [] as $h) {
            if ($h['from'] !== '') {
                $dates[] = date('Y-m-d', (int) strtotime($h['from'] . ' +' . $h['nights'] . ' day'));
            }
        }
        $dates = array_values(array_filter($dates));
        sort($dates);
        $start = $dates[0] ?? $today;
        $end = $dates !== [] ? end($dates) : $today;
        $span = min(self::MAX_DAYS, (int) round((strtotime($end) - strtotime($start)) / 86400) + 1);
        usort($ev, static fn (array $a, array $b): int => strcmp($a['date'] . ($a['time'] ?: '99:99'), $b['date'] . ($b['time'] ?: '99:99')));
        $days = [];
        for ($i = 0; $i < $span; $i++) {
            $date = date('Y-m-d', (int) strtotime($start . ' +' . $i . ' day'));
            $stay = null;
            foreach ($book['hotels'] ?? [] as $h) {
                $out = date('Y-m-d', (int) strtotime($h['from'] . ' +' . $h['nights'] . ' day'));
                if ($h['from'] !== '' && $date >= $h['from'] && $date < $out) {
                    $stay = ['name' => $h['name'], 'detail' => $h['detail']];
                }
            }
            $todays = array_values(array_filter($ev, static fn (array $x): bool => $x['date'] === $date));
            $meta = $book['days'][$date] ?? ['title' => '', 'intro' => ''];
            $days[] = [
                'date'  => $date,
                'title' => $meta['title'] !== '' ? $meta['title'] : ($i === 0 ? 'Bienvenue' : ($i === $span - 1 && $span > 1 ? 'Au revoir' : ($todays === [] ? 'Une journée pour vous' : 'Jour ' . ($i + 1)))),
                'intro' => $meta['intro'],
                'city'  => self::cityOf($todays, $stay),
                'stay'  => $stay,
                'ev'    => array_map(static fn (array $x): array => array_diff_key($x, ['date' => 1]), $todays),
            ];
        }
        $hotels = array_values(array_filter($book['hotels'] ?? [], static fn (array $h): bool => $h['from'] !== ''));
        usort($hotels, static fn (array $a, array $b): int => strcmp($a['from'], $b['from']));
        return [
            'brand'      => $book['brand'],
            'brandName'  => $book['brand'] === 'maison' ? 'French Class Prestige' : (string) $book['brandName'],
            'advisor'    => $book['advisor'] ?? ['name' => '', 'phone' => ''],
            'houseWa'    => preg_replace('/\D/', '', $houseWa) ?? '',
            'travellers' => (string) $book['travellers'],
            'title'      => (string) $book['title'],
            'welcome'    => (string) ($book['welcome'] ?? ''),
            'cities'     => $book['cities'] !== [] ? $book['cities'] : array_values(array_unique(array_filter(array_column($days, 'city')))),
            'start'      => $start,
            'end'        => $end,
            'today'      => $today,
            'days'       => $days,
            'hotels'     => array_map(static fn (array $h): array => ['name' => $h['name'], 'detail' => $h['detail'], 'nights' => $h['nights']], $hotels),
            'updated'    => (string) $book['updated_at'],
        ];
    }

    /**
     * Les dossiers d'un compte, regroupés par voyageur, pour « Créer un carnet ».
     *
     * @param list<array<string,mixed>> $trips  trajets de l'espace (PortalController::trips)
     * @return list<array{traveller:string, refs:list<string>, from:string, to:string, count:int}>
     */
    public static function travellers(array $trips, string $today): array
    {
        $g = [];
        foreach ($trips as $t) {
            if (($t['kind'] ?? 'trip') !== 'trip' || in_array((string) ($t['status'] ?? ''), ['rejected', 'expired'], true) || (string) ($t['date'] ?? '') === '' || $t['date'] < date('Y-m-d', (int) strtotime($today . ' -30 day'))) {
                continue;
            }
            $who = trim((string) ($t['traveller'] ?? '')) ?: 'Vos dossiers';
            $g[$who] ??= ['traveller' => $who, 'refs' => [], 'from' => $t['date'], 'to' => $t['date'], 'count' => 0];
            $g[$who]['refs'][] = (string) $t['reference'];
            $g[$who]['from'] = min($g[$who]['from'], $t['date']);
            $g[$who]['to'] = max($g[$who]['to'], $t['date']);
            $g[$who]['count']++;
        }
        $out = array_values($g);
        usort($out, static fn (array $a, array $b): int => strcmp($a['from'], $b['from']));
        return $out;
    }

    /** Ce que l'agence ou la Console voit dans la liste. @param array<string,mixed> $book @return array<string,mixed> */
    public static function listView(array $book, string $url): array
    {
        return array_intersect_key($book, array_flip(['id', 'title', 'travellers', 'cities', 'advisor', 'welcome', 'hotels', 'steps', 'days', 'refs', 'brand', 'brandName', 'org', 'updated_at', 'created_at', 'opened_at'])) + ['url' => $url];
    }

    public static function phone(string $p): string
    {
        $p = preg_replace('/[^\d+]/', '', trim($p)) ?? '';
        if (str_starts_with($p, '00')) {
            $p = '+' . substr($p, 2);
        } elseif (preg_match('/^0[1-9]\d{8}$/', $p)) {
            $p = '+33' . substr($p, 1);
        }
        return preg_match('/^\+[1-9]\d{6,14}$/', $p) ? $p : '';
    }

    public static function date(string $d): string
    {
        $d = trim($d);
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return '';
        }
        return $d;
    }

    public static function time(string $t): string
    {
        $t = str_replace(['h', 'H', '.'], ':', trim($t));
        if (!preg_match('/^(\d{1,2}):?(\d{2})?$/', $t, $m) || (int) $m[1] > 23 || (int) ($m[2] ?? 0) > 59) {
            return '';
        }
        return sprintf('%02d:%02d', (int) $m[1], (int) ($m[2] ?? 0));
    }

    /** « Hôtel Plaza Athénée, 25 avenue Montaigne, 75008 Paris, France » → « Hôtel Plaza Athénée, 25 avenue Montaigne ». */
    private static function short(string $place): string
    {
        $parts = array_map('trim', explode(',', $place));
        return implode(', ', array_slice($parts, 0, 2));
    }

    /** @param list<array<string,mixed>> $ev @param array<string,string>|null $stay */
    private static function cityOf(array $ev, ?array $stay): string
    {
        $hay = $stay !== null ? $stay['detail'] . ' ' . $stay['name'] : '';
        foreach ($ev as $x) {
            $hay .= ' ' . $x['place'];
        }
        if (preg_match('/\b(\d{5})\s+([A-ZÉÈ][\p{L}\'’ -]{2,30})/u', $hay, $m)) {
            return trim(preg_replace('/\s+(Cedex|CEDEX).*$/', '', $m[2]) ?? $m[2]);
        }
        if ($stay !== null && $stay['detail'] !== '') {
            return trim(preg_replace('/\s+\d{1,2}(e|er|ème)$/u', '', trim(explode('·', $stay['detail'])[0])) ?? '');
        }
        return '';
    }
}
