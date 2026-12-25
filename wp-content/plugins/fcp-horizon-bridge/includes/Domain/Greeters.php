<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Greeters : sociétés et indépendants qui accueillent les clients à l'aéroport pour la Maison.
 *
 * Annuaire : option fcp_greeters. Missions : enquiry_details.flexible_json.greeter.{go|back}.
 * Règles : aucun IBAN enregistré ; le nom du client n'est visible qu'après acceptation ; jamais le prix payé
 * par le client ; ce que le Greeter saisit lui-même est à valider par la Maison (surtout le moyen de paiement).
 */
final class Greeters
{
    public const OPTION = 'fcp_greeters';
    public const RATE = 150.0;
    public const KINDS = ['company' => 'Société', 'solo' => 'Indépendant'];
    public const AIRPORTS = ['cdg' => 'Paris-Charles de Gaulle', 'orly' => 'Paris-Orly'];
    public const LEGS = ['go' => 'Aller', 'back' => 'Retour'];

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $l = get_option(self::OPTION);
        return is_array($l) ? array_values(array_filter($l, static fn ($g) => is_array($g) && !empty($g['id']))) : [];
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $g) {
            if ($g['id'] === $id) {
                return $g;
            }
        }
        return null;
    }

    public static function txt($v, int $n): string
    {
        return trim(mb_substr((string) preg_replace('/[ \t]+/u', ' ', strip_tags(is_scalar($v) ? (string) $v : '')), 0, $n));
    }

    public static function phone($v): string
    {
        return trim(mb_substr((string) preg_replace('/[^0-9+ ]/', '', is_scalar($v) ? (string) $v : ''), 0, 24));
    }

    /** Un numéro joignable sur WhatsApp suffit pour enregistrer un Greeter. */
    public static function hasPhone(string $phone): bool
    {
        return strlen((string) preg_replace('/\D/', '', $phone)) >= 8;
    }

    /** Nom provisoire d'un Greeter connu par son seul numéro. */
    public static function isUnnamed(string $name): bool
    {
        return preg_match('/^Greeter [0-9+]/', $name) === 1;
    }

    /** Fiche existante pour ce numéro, sinon fiche créée avec le seul numéro. @return array<string,mixed> */
    public static function fromPhone(string $raw): array
    {
        $phone = self::phone($raw);
        if (!self::hasPhone($phone)) {
            throw new \InvalidArgumentException('Indiquez un numéro WhatsApp valide.');
        }
        $end = substr((string) preg_replace('/\D/', '', $phone), -9);
        foreach (self::all() as $g) {
            if (substr((string) preg_replace('/\D/', '', (string) $g['phone']), -9) === $end) {
                return $g;
            }
        }
        return self::save(['phone' => $phone]);
    }

    public static function rate($v, float $default = self::RATE): float
    {
        $s = str_replace([' ', "\u{00A0}", "\u{202F}", '€', ','], ['', '', '', '', '.'], is_scalar($v) ? (string) $v : '');
        return is_numeric($s) && (float) $s >= 0 && (float) $s <= 5000 ? round((float) $s, 2) : $default;
    }

    public static function looksLikeIban(string $v): bool
    {
        return preg_match('/\b[A-Z]{2}\d{2}(?:\s?[A-Z0-9]{2,4}){3,8}\b/i', $v) === 1;
    }

    /**
     * Coordonnées communes à la fiche (Maison) et au formulaire (Greeter).
     *
     * @param array<string,mixed> $in
     * @return array<string,mixed>
     */
    public static function profile(array $in): array
    {
        $pay = self::txt($in['pay'] ?? '', 160);
        if (self::looksLikeIban($pay)) {
            throw new \InvalidArgumentException('N’indiquez pas d’IBAN ici : seulement une adresse PayPal ou un lien de paiement. Le RIB se transmet directement à la Maison.');
        }
        $email = self::txt($in['email'] ?? '', 120);
        return [
            'name'     => self::txt($in['name'] ?? '', 120),
            'kind'     => isset(self::KINDS[$in['kind'] ?? '']) ? (string) $in['kind'] : 'company',
            'contact'  => self::txt($in['contact'] ?? '', 80),
            'phone'    => self::phone($in['phone'] ?? ''),
            'email'    => $email !== '' && is_email($email) ? $email : '',
            'airports' => array_values(array_intersect(array_keys(self::AIRPORTS), is_array($in['airports'] ?? null) ? $in['airports'] : [])),
            'langs'    => self::txt($in['langs'] ?? '', 80),
            'pay'      => $pay,
        ];
    }

    /** Fiche enregistrée par la Maison. @param array<string,mixed> $in @return array<string,mixed> */
    public static function save(array $in): array
    {
        $list = self::all();
        $id = preg_match('/^g[a-f0-9]{10}$/', (string) ($in['id'] ?? '')) ? (string) $in['id'] : '';
        $old = $id !== '' ? self::find($id) : null;
        if ($id !== '' && $old === null) {
            throw new \InvalidArgumentException('Ce Greeter n’existe plus.');
        }
        $p = self::profile($in);
        if (!self::hasPhone($p['phone']) && $p['email'] === '') {
            throw new \InvalidArgumentException('Indiquez au moins un numéro WhatsApp ou un e-mail valide.');
        }
        if ($p['name'] === '') {
            $p['name'] = $p['contact'] !== '' ? $p['contact'] : (self::hasPhone($p['phone']) ? 'Greeter ' . $p['phone'] : $p['email']);
        }
        $g = $p + [
            'id'      => $id !== '' ? $id : 'g' . substr(bin2hex(random_bytes(8)), 0, 10),
            'rate'    => self::rate($in['rate'] ?? ''),
            'rib'     => !empty($in['rib']),
            'notes'   => self::txt($in['notes'] ?? '', 500),
            'active'  => !array_key_exists('active', $in) || !empty($in['active']),
            'pending' => $old['pending'] ?? null,
        ];
        self::put($g, $list);
        return $g;
    }

    public static function delete(string $id): void
    {
        update_option(self::OPTION, array_values(array_filter(self::all(), static fn ($g) => $g['id'] !== $id)), false);
    }

    /** Informations saisies par le Greeter : en attente de validation. @param array<string,mixed> $in */
    public static function propose(string $id, array $in): void
    {
        $g = self::find($id);
        if ($g === null) {
            throw new \InvalidArgumentException('Lien invalide.');
        }
        $p = self::profile($in);
        if (mb_strlen($p['name']) < 2 || !self::hasPhone($p['phone'])) {
            throw new \InvalidArgumentException('Indiquez votre nom et votre téléphone.');
        }
        $g['pending'] = $p + ['at' => time()];
        self::put($g, self::all());
    }

    public static function review(string $id, bool $accept): void
    {
        $g = self::find($id);
        if ($g === null || !is_array($g['pending'] ?? null)) {
            throw new \InvalidArgumentException('Rien à valider.');
        }
        if ($accept) {
            $p = $g['pending'];
            unset($p['at']);
            $g = array_merge($g, $p);
        }
        $g['pending'] = null;
        self::put($g, self::all());
    }

    /** @param array<string,mixed> $g @param array<int,array<string,mixed>> $list */
    private static function put(array $g, array $list): void
    {
        $done = false;
        foreach ($list as $i => $x) {
            if ($x['id'] === $g['id']) {
                $list[$i] = $g;
                $done = true;
            }
        }
        if (!$done) {
            $list[] = $g;
        }
        update_option(self::OPTION, array_values($list), false);
    }

    /* ---------- Missions ---------- */

    public static function airportOf(string $place): string
    {
        $k = Pricing\PriceCalculator::kindOf($place);
        return isset(self::AIRPORTS[$k ?? '']) ? (string) $k : '';
    }

    /** Valeurs proposées à la Maison avant l'envoi. @param array<string,mixed> $d détails de la course @return array<string,mixed> */
    public static function defaults(array $d, string $lead, string $leg): array
    {
        $notes = (string) ($d['notes'] ?? '');
        $from = self::airportOf((string) ($d['origin'] ?? ''));
        $to = self::airportOf((string) ($d['destination'] ?? ''));
        $arrival = $from !== '';
        $out = [
            'airport' => $from !== '' ? $from : $to, 'meet' => $arrival ? 'arr' : 'dep',
            'date' => (string) ($d['service_date'] ?? ''), 'time' => substr((string) ($d['service_time'] ?? ''), 0, 5), 'flight' => (string) ($d['flight_number'] ?? ''),
            'pax' => max(1, (int) ($d['passengers'] ?? 1)), 'bags' => max(0, (int) ($d['luggage'] ?? 0)), 'lead' => $lead, 'names' => '', 'info' => '', 'rate' => self::RATE,
        ];
        if ($leg === 'back') {
            $out['meet'] = $arrival ? 'dep' : 'arr';
            $out['date'] = $out['time'] = $out['flight'] = '';
            if (preg_match('/Retour : Oui[^•\n]*?(\d{2})\/(\d{2})\/(\d{4})(?: · (\d{2}:\d{2}))?/u', $notes, $m)) {
                $out['date'] = $m[3] . '-' . $m[2] . '-' . $m[1];
                $out['time'] = $m[4] ?? '';
            } elseif (preg_match('/Retour : (?:Oui · )?(\d{4}-\d{2}-\d{2})(?: · (\d{2}:\d{2}))?/u', $notes, $m)) {
                $out['date'] = $m[1];
                $out['time'] = $m[2] ?? '';
            }
            if (preg_match('/Vol retour : ([A-Z0-9]{2} ?\d{1,4})/u', $notes, $m)) {
                $out['flight'] = str_replace(' ', '', $m[1]);
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $in @param array<string,mixed> $g @return array<string,mixed> */
    public static function mission(array $in, array $g, string $who): array
    {
        $date = (string) ($in['date'] ?? '');
        $time = (string) ($in['time'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time) || !isset(self::AIRPORTS[$in['airport'] ?? ''])) {
            throw new \InvalidArgumentException('Indiquez l’aéroport, la date et l’heure de l’accueil.');
        }
        return [
            'id' => bin2hex(random_bytes(6)), 'greeter' => $g['id'], 'name' => $g['name'], 'rate' => self::rate($in['rate'] ?? '', (float) $g['rate']),
            'state' => 'sent', 'sent_at' => time(), 'by' => $who, 'answered_at' => null, 'agent' => '', 'agent_phone' => '',
            'airport' => (string) $in['airport'], 'meet' => ($in['meet'] ?? '') === 'dep' ? 'dep' : 'arr', 'date' => $date, 'time' => $time,
            'flight' => strtoupper(self::txt($in['flight'] ?? '', 12)), 'pax' => max(1, min(60, (int) ($in['pax'] ?? 1))), 'bags' => max(0, min(99, (int) ($in['bags'] ?? 0))),
            'lead' => self::txt($in['lead'] ?? '', 100), 'names' => self::txt($in['names'] ?? '', 600), 'info' => self::txt($in['info'] ?? '', 800),
        ];
    }

    /** Réponse du Greeter (ou de la Maison, quand il a confirmé par téléphone). @param array<string,mixed> $m @return array<string,mixed> */
    public static function answer(array $m, bool $yes, string $agent, string $phone): array
    {
        if (($m['state'] ?? '') === 'accepted' && $yes) {
            $m['agent'] = $agent !== '' ? $agent : $m['agent'];
            $m['agent_phone'] = $phone !== '' ? $phone : $m['agent_phone'];
            return $m;
        }
        if (($m['state'] ?? '') !== 'sent') {
            throw new \InvalidArgumentException('Cette mission n’est plus disponible.');
        }
        return ['state' => $yes ? 'accepted' : 'declined', 'answered_at' => time(), 'agent' => $yes ? $agent : '', 'agent_phone' => $yes ? $phone : ''] + $m;
    }

    /** Vue du Greeter : nom du client et consignes seulement après acceptation, jamais le prix du client. @param array<string,mixed> $m @return array<string,mixed> */
    public static function publicView(array $m): array
    {
        $ok = ($m['state'] ?? '') === 'accepted';
        $v = array_intersect_key($m, array_flip(['state', 'rate', 'date', 'time', 'flight', 'meet', 'pax', 'bags', 'agent', 'agent_phone']));
        $v['airport'] = self::AIRPORTS[$m['airport'] ?? ''] ?? '';
        $v['lead'] = $ok ? (string) ($m['lead'] ?? '') : '';
        $v['names'] = $ok ? (string) ($m['names'] ?? '') : '';
        $v['info'] = $ok ? (string) ($m['info'] ?? '') : '';
        return $v;
    }

    /** Sens où un Greeter est prévu : demandé par le client ou déjà confié. @param array<string,mixed> $flex @return array<int,string> */
    public static function needed(array $flex, string $notes): array
    {
        $way = GreeterInfo::way($notes);
        $m = is_array($flex['greeter'] ?? null) ? $flex['greeter'] : [];
        return array_values(array_filter(['go', 'back'], static fn (string $l): bool => !empty($m[$l]) || (($way === 'both' || $way === $l) && !($l === 'back' && !empty($flex['return_ref'])))));
    }

    /** Pour la Console. @param array<string,mixed> $flex @param array<string,mixed> $d @return array<string,mixed> */
    public static function desk(array $flex, array $d, string $lead): array
    {
        $notes = (string) ($d['notes'] ?? '');
        $need = self::needed($flex, $notes);
        $legs = [];
        foreach (['go', 'back'] as $l) {
            $m = is_array($flex['greeter'][$l] ?? null) ? $flex['greeter'][$l] : null;
            $legs[$l] = ['need' => in_array($l, $need, true), 'm' => $m, 'def' => self::defaults($d, $lead, $l)];
        }
        $air = self::airportOf((string) ($d['origin'] ?? '')) !== '' || self::airportOf((string) ($d['destination'] ?? '')) !== '';
        $todo = count(array_filter($legs, static fn ($x) => $x['need'] && ($x['m']['state'] ?? '') !== 'accepted'));
        return ['air' => $air, 'legs' => $legs, 'todo' => $todo, 'meets' => self::meets($flex)];
    }

    public const PAID_BY = ['paypal' => 'PayPal', 'transfer' => 'Virement', 'cash' => 'Espèces', 'other' => 'Autre'];

    /** Coût des Greeters confirmés sur une course. @param array<string,mixed> $flex */
    public static function cost(array $flex): float
    {
        $n = 0.0;
        foreach (['go', 'back'] as $l) {
            $m = $flex['greeter'][$l] ?? null;
            if (is_array($m) && ($m['state'] ?? '') === 'accepted') {
                $n += self::amount($m);
            }
        }
        return round($n, 2);
    }

    /** Montant réglé, sinon tarif convenu. @param array<string,mixed> $m */
    public static function amount(array $m): float
    {
        return (float) ($m['paid']['amount'] ?? $m['rate'] ?? 0);
    }

    /** @param array<string,mixed> $m @return array<string,mixed> */
    public static function pay(array $m, bool $paid, string $how, $amount, string $who): array
    {
        if (($m['state'] ?? '') !== 'accepted') {
            throw new \InvalidArgumentException('Seule une mission confirmée peut être réglée.');
        }
        if (!$paid) {
            unset($m['paid']);
            return $m;
        }
        if (!empty($m['paid'])) {
            throw new \InvalidArgumentException('Cette mission est déjà marquée réglée.');
        }
        $m['paid'] = ['at' => time(), 'how' => isset(self::PAID_BY[$how]) ? $how : 'other', 'amount' => self::rate($amount, (float) $m['rate']), 'by' => $who];
        return $m;
    }

    /**
     * Règlements : missions confirmées, réparties entre à régler (passées), à venir et réglées.
     *
     * @param array<int,array{ref:string,greeter:mixed}> $rows
     * @return array<string,mixed>
     */
    public static function ledger(array $rows, string $now): array
    {
        $out = ['due' => [], 'next' => [], 'paid' => [], 'dueTotal' => 0.0, 'nextTotal' => 0.0, 'paidMonth' => 0.0];
        foreach ($rows as $r) {
            foreach (self::LEGS as $l => $label) {
                $m = is_array($r['greeter'] ?? null) ? ($r['greeter'][$l] ?? null) : null;
                if (!is_array($m) || ($m['state'] ?? '') !== 'accepted') {
                    continue;
                }
                $k = !empty($m['paid']) ? 'paid' : ($m['date'] . ' ' . $m['time'] <= $now ? 'due' : 'next');
                $a = self::amount($m);
                $out[$k][] = ['ref' => $r['ref'], 'leg' => $l, 'greeter' => $m['greeter'], 'name' => $m['name'], 'date' => $m['date'], 'time' => $m['time'], 'amount' => $a, 'how' => self::PAID_BY[$m['paid']['how'] ?? ''] ?? '', 'paidAt' => !empty($m['paid']) ? wp_date('Y-m-d', (int) $m['paid']['at']) : ''];
                if ($k === 'paid') {
                    $out['paidMonth'] += wp_date('Y-m', (int) $m['paid']['at']) === substr($now, 0, 7) ? $a : 0;
                } else {
                    $out[$k . 'Total'] += $a;
                }
            }
        }
        $by = static fn (string $f, int $s) => static fn (array $x, array $y): int => $s * strcmp($x[$f] . $x['time'], $y[$f] . $y['time']);
        usort($out['due'], $by('date', 1));
        usort($out['next'], $by('date', 1));
        usort($out['paid'], $by('paidAt', -1));
        $out['paid'] = array_slice($out['paid'], 0, 60);
        return $out;
    }

    /** Greeter confirmé que le chauffeur de cette course rencontre : à l'aller, ou au retour quand celui-ci est une course à part. @param array<string,mixed> $flex @return array{who:string,phone:string}|null */
    public static function meets(array $flex): ?array
    {
        $m = is_array($flex['greeter']['go'] ?? null) ? $flex['greeter']['go'] : ($flex['greeter_link'] ?? null);
        if (!is_array($m) || ($m['state'] ?? '') !== 'accepted') {
            return null;
        }
        $org = self::isUnnamed((string) ($m['name'] ?? '')) ? '' : (string) ($m['name'] ?? '');
        $agent = (string) ($m['agent'] ?? '');
        $phone = (string) ($m['agent_phone'] ?? '');
        if ($phone === '') {
            $phone = (string) (self::find((string) ($m['greeter'] ?? ''))['phone'] ?? '');
        }
        return ['who' => $agent !== '' ? $agent . ($org !== '' && $org !== $agent ? ' (' . $org . ')' : '') : $org, 'phone' => $phone];
    }

    /** Pour le chauffeur, une fois la course acceptée : qui lui remet le client. @param array<string,mixed> $flex */
    public static function contactForDriver(array $flex): string
    {
        $c = self::meets($flex);
        $t = $c === null ? '' : implode(' · ', array_filter([$c['who'], $c['phone']], static fn (string $x): bool => $x !== ''));
        return $t !== '' ? 'Greeter : ' . $t . '.' : '';
    }

    /** Pour le Greeter confirmé : le chauffeur, seulement s'il a accepté la course. @param array<string,mixed> $flex */
    public static function driverForGreeter(array $flex): string
    {
        $c = $flex['dispatch'] ?? null;
        if (!is_array($c) || empty($c['accepted_at'])) {
            return '';
        }
        return implode(' · ', array_filter(array_map(static fn ($k): string => trim((string) ($c[$k] ?? '')), ['name', 'phone', 'vehicle', 'plate'])));
    }
}
