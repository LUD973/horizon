<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

use FCP\Horizon\Support\ClientLang as L;

/**
 * Devis de la Maison (côté client : « Votre proposition »), établis dans la Console pour un client venu par
 * téléphone, WhatsApp, e-mail ou recommandation.
 *
 * Un devis : un client, des prestations datées (prix TTC saisi, coût optionnel pour la marge), une validité,
 * un mode de règlement (intégral ou acompte). Il s'envoie par un lien secret (/proposition/?q=CLÉ) ; le client
 * l'accepte et règle par carte (Stripe) ou par virement. Le règlement reçu, chaque prestation de transport
 * devient une réservation confirmée dans le planning.
 *
 * V1 sans migration : option « fcp_quotes ». Montants en centimes. Logique pure ici, testable sans WordPress.
 */
final class Quotes
{
    public const OPTION = 'fcp_quotes';
    public const SEQ = 'fcp_quote_seq';
    public const PREFIX = 'FCP-P-';
    public const VALIDITY_DAYS = 7;
    public const MARGIN_ALERT = 20;
    /** Acompte (DEC-2026-034) : 30 % au-delà de 500 € TTC, si la première prestation est à 7 jours ou plus. */
    public const DEPOSIT_FROM = 50000;
    public const DEPOSIT_PCT = 30;
    public const FULL_WITHIN_DAYS = 7;
    /** Solde exigible 3 jours avant la première prestation (7 jours pour séjours, groupes, plusieurs jours). */
    public const BALANCE_DAYS = 3;
    public const BALANCE_DAYS_LONG = 7;
    /** Référence du paiement du solde (Stripe) : numéro du devis + « -S ». */
    public const BALANCE_SUFFIX = '-S';
    /** Gammes de groupe : le solde est demandé 7 jours avant. */
    private const GROUP_RANGES = ['p', 'm', 'a', 'g'];
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** Prestations : libellé et taux de TVA par défaut (transport de personnes 10 %, services 20 %). */
    public const SUBS = [
        'transfer'  => ['Transfert', 10],
        'hourly'    => ['Mise à disposition', 10],
        'tour'      => ['City tour', 10],
        'excursion' => ['Excursion', 10],
        'event'     => ['Événement', 10],
        'service'   => ['Service', 20],
    ];
    public const ORIGINS = ['whatsapp' => 'WhatsApp', 'phone' => 'Téléphone', 'email' => 'E-mail', 'reco' => 'Recommandation', 'site' => 'Site', 'other' => 'Autre'];
    public const RANGES = ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van', 'p' => 'Sprinter', 'm' => 'Minibus', 'a' => 'Autocar', 'g' => 'Groupe'];
    /** Gamme enregistrée sur la réservation (la Console connaît c, e, s, v, p, g ; minibus et autocar → Groupe). */
    public const BOOKING_RANGE = ['c' => 'c', 'e' => 'e', 's' => 's', 'v' => 'v', 'p' => 'p', 'm' => 'g', 'a' => 'g', 'g' => 'g'];
    public const STATUS = [
        'draft'    => 'Brouillon',
        'sent'     => 'Envoyé',
        'opened'   => 'Envoyé · ouvert',
        'adjust'   => 'Ajustement demandé',
        'accepted' => 'Accepté · en attente de règlement',
        'paid'     => 'Accepté · réglé',
        'deposit'  => 'Acompte reçu · solde attendu',
        'late'     => 'Solde en attente',
        'refused'  => 'Refusé',
        'expired'  => 'Expiré',
    ];

    /** Numéro lisible : FCP-P-2026-0042. */
    public static function number(int $year, int $seq): string
    {
        return sprintf('%s%d-%04d', self::PREFIX, $year, max(1, $seq));
    }

    public static function isNumber(string $s): bool
    {
        return (bool) preg_match('/^FCP-P-\d{4}-\d{4,}$/', $s);
    }

    public static function newKey(int $len = 24): string
    {
        $k = '';
        for ($i = 0; $i < $len; $i++) {
            $k .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }
        return $k;
    }

    /** Texte propre et borné (pur : utilisable sans WordPress). */
    private static function clean($v, int $max, bool $multiline = false): string
    {
        $s = strip_tags((string) $v);
        $s = $multiline ? (preg_replace("/[ \t]+/u", ' ', str_replace("\r", '', $s)) ?? '') : (preg_replace('/\s+/u', ' ', $s) ?? '');
        return trim(mb_substr(trim($s), 0, $max));
    }

    /** Remise en pourcentage (0 à 90, au dixième). */
    public static function pct($v): float
    {
        $f = (float) str_replace([',', '%', ' '], ['.', '', ''], (string) $v);
        return max(0.0, min(90.0, round($f, 1)));
    }

    /** Euros saisis (« 1 250,50 », « 140 € ») → centimes ; null si vide ou illisible. */
    public static function cents($v): ?int
    {
        if (is_int($v)) {
            return $v >= 0 ? $v : null;
        }
        $s = str_replace(["\u{202F}", "\u{00A0}", ' ', '€'], '', trim((string) $v));
        $s = str_replace(',', '.', $s);
        if ($s === '' || !is_numeric($s) || (float) $s < 0 || (float) $s > 1000000) {
            return null;
        }
        return (int) round((float) $s * 100);
    }

    /**
     * Données saisies dans la Console → devis propre. Les champs de suivi (statut, envoi, règlement) ne viennent
     * jamais du navigateur : ils sont repris du devis existant.
     *
     * @param array<string,mixed> $in
     * @param array<string,mixed> $cur devis existant (vide pour un nouveau)
     * @return array<string,mixed>
     */
    public static function normalize(array $in, array $cur = []): array
    {
        $c = is_array($in['client'] ?? null) ? $in['client'] : [];
        $phone = self::clean($c['phone'] ?? '', 30);
        $phone = (str_starts_with($phone, '+') ? '+' : '') . (preg_replace('/\D/', '', $phone) ?? '');
        $email = strtolower(self::clean($c['email'] ?? '', 160));
        $client = [
            'civ'     => in_array($c['civ'] ?? '', ['Mme', 'M.', ''], true) ? (string) ($c['civ'] ?? '') : '',
            'first'   => self::clean($c['first'] ?? '', 60),
            'last'    => self::clean($c['last'] ?? '', 60),
            'phone'   => strlen(preg_replace('/\D/', '', $phone) ?? '') >= 8 ? $phone : '',
            'email'   => filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : '',
            'company' => self::clean($c['company'] ?? '', 120),
            'kind'    => ($c['kind'] ?? '') === 'corporate' ? 'corporate' : 'private',
            'locale'  => ($c['locale'] ?? '') === 'en' ? 'en' : 'fr',
        ];
        $lines = [];
        foreach (array_slice(is_array($in['lines'] ?? null) ? $in['lines'] : [], 0, 40) as $l) {
            if (!is_array($l)) {
                continue;
            }
            $sub = isset(self::SUBS[$l['sub'] ?? '']) ? (string) $l['sub'] : 'transfer';
            $title = self::clean($l['title'] ?? '', 140);
            $price = self::cents($l['price'] ?? '');
            if ($title === '' && $price === null && !is_array($l['fleet'] ?? null)) {
                continue;
            }
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($l['date'] ?? '')) ? (string) $l['date'] : '';
            $vat = (int) ($l['vat'] ?? self::SUBS[$sub][1]);
            // Véhicules : une ou plusieurs gammes, chacune avec son nombre, son prix et son coût par véhicule.
            $fleet = [];
            if ($sub !== 'service') {
                $rows = is_array($l['fleet'] ?? null) ? $l['fleet'] : [['range' => $l['range'] ?? '', 'qty' => $l['qty'] ?? 1, 'price' => $l['price'] ?? '', 'cost' => $l['cost'] ?? '']];
                foreach (array_slice($rows, 0, 12) as $f) {
                    if (!is_array($f)) {
                        continue;
                    }
                    $fp = self::cents($f['price'] ?? '');
                    $fr = isset(self::RANGES[$f['range'] ?? '']) ? (string) $f['range'] : '';
                    if ($fp === null && $fr === '') {
                        continue;
                    }
                    $fleet[] = ['range' => $fr, 'qty' => max(1, min(50, (int) ($f['qty'] ?? 1))), 'price' => $fp ?? 0, 'cost' => self::cents($f['cost'] ?? '')];
                }
                if ($fleet === [] && $title === '') {
                    continue;
                }
                if ($fleet === []) {
                    $fleet[] = ['range' => '', 'qty' => 1, 'price' => 0, 'cost' => null];
                }
                $price = 0;
                $cost = 0;
                $known = true;
                foreach ($fleet as $f) {
                    $price += $f['qty'] * $f['price'];
                    $known = $known && $f['cost'] !== null;
                    $cost += $f['qty'] * (int) $f['cost'];
                }
                $lineCost = $known ? $cost : null;
            } else {
                $lineCost = self::cents($l['cost'] ?? '');
            }
            $lines[] = [
                'id'     => preg_match('/^[a-z0-9]{6,12}$/', (string) ($l['id'] ?? '')) ? (string) $l['id'] : substr(self::newKey(8), 0, 8),
                'date'   => $date,
                'time'   => preg_match('/^\d{2}:\d{2}$/', (string) ($l['time'] ?? '')) ? (string) $l['time'] : '',
                'sub'    => $sub,
                'title'  => $title !== '' ? $title : self::SUBS[$sub][0],
                'detail' => self::clean($l['detail'] ?? '', 200),
                'range'  => $fleet !== [] ? $fleet[0]['range'] : '',
                'from'   => self::clean($l['from'] ?? '', 160),
                'to'     => self::clean($l['to'] ?? '', 160),
                'hours'  => $sub === 'hourly' ? max(0.0, min(24.0, (float) str_replace(',', '.', (string) ($l['hours'] ?? 0)))) : 0.0,
                // Transport : prix et coût de la ligne = somme des véhicules (détail dans « fleet »).
                'fleet'  => $fleet,
                'qty'    => $fleet !== [] ? array_sum(array_column($fleet, 'qty')) : 1,
                'price'  => $price ?? 0,
                'cost'   => $lineCost,
                'disc'   => self::pct($l['disc'] ?? 0),
                'preset' => preg_match('/^[a-z0-9_]{2,24}$/i', (string) ($l['preset'] ?? '')) ? (string) $l['preset'] : '',
                'vat'    => in_array($vat, [0, 5, 10, 20], true) ? $vat : self::SUBS[$sub][1],
            ];
        }
        $pay = is_array($in['pay'] ?? null) ? $in['pay'] : [];
        $q = [
            'id'       => (string) ($cur['id'] ?? ''),
            'key'      => (string) ($cur['key'] ?? ''),
            'num'      => (string) ($cur['num'] ?? ''),
            'version'  => max(1, (int) ($cur['version'] ?? 1)),
            'client'   => $client,
            'origin'   => isset(self::ORIGINS[$in['origin'] ?? '']) ? (string) $in['origin'] : 'whatsapp',
            'title'    => self::clean($in['title'] ?? '', 120),
            'intro'    => self::clean($in['intro'] ?? '', 600, true),
            'pax'      => max(1, min(200, (int) ($in['pax'] ?? 1))),
            'disc'     => self::pct($in['disc'] ?? 0),
            'bags'     => max(0, min(200, (int) ($in['bags'] ?? 0))),
            'lines'    => $lines,
            'validity' => max(1, min(90, (int) ($in['validity'] ?? self::VALIDITY_DAYS))),
            'pay'      => [
                'mode'    => ($pay['mode'] ?? '') === 'deposit' ? 'deposit' : 'full',
                'pct'     => max(10, min(90, (int) ($pay['pct'] ?? 30))),
                'methods' => array_values(array_intersect(['card', 'transfer'], is_array($pay['methods'] ?? null) ? $pay['methods'] : ['card', 'transfer'])) ?: ['card'],
                // DEC-2026-037 : l'acompte est au choix du gérant, devis par devis ; plus de règle automatique.
                'auto'    => false,
            ],
            'message'  => self::clean($in['message'] ?? '', 800, true),
            'note'     => self::clean($in['note'] ?? '', 1000, true),
        ];
        // Suivi : jamais depuis le navigateur.
        foreach (['created_at', 'created_by', 'issued', 'sent_at', 'opened_at', 'opens', 'adjust', 'accepted', 'paid', 'refused', 'refs', 'history', 'events', 'contact_id', 'balance'] as $k) {
            if (array_key_exists($k, $cur)) {
                $q[$k] = $cur[$k];
            }
        }
        return $q;
    }

    /**
     * Totaux : TTC, HT et TVA par taux, coût et marge (sur les lignes dont le coût est connu).
     *
     * @param array<int,array<string,mixed>> $lines
     * @return array{ttc:int,ht:int,vat:int,rates:array<int,array{ht:int,vat:int}>,cost:?int,margin:?float,costed:int}
     */
    public static function totals(array $lines, float $disc = 0.0): array
    {
        $gross = 0;
        $ttc = 0;
        $ht = 0;
        $rates = [];
        $cost = 0;
        $costedPrice = 0;
        $costed = 0;
        foreach ($lines as $l) {
            $gross += self::lineTotal($l);
            $p = self::lineNet($l, $disc);
            $n = isset($l['fleet']) ? 1 : max(1, (int) ($l['qty'] ?? 1));
            $r = (int) ($l['vat'] ?? 10);
            $h = (int) round($p * 100 / (100 + $r));
            $ttc += $p;
            $ht += $h;
            $rates[$r] ??= ['ht' => 0, 'vat' => 0];
            $rates[$r]['ht'] += $h;
            $rates[$r]['vat'] += $p - $h;
            if (isset($l['cost']) && $l['cost'] !== null) {
                $cost += (int) $l['cost'] * $n;
                $costedPrice += $p;
                $costed++;
            }
        }
        ksort($rates);
        return [
            'gross'  => $gross,
            'discount' => $gross - $ttc,
            'ttc'    => $ttc,
            'ht'     => $ht,
            'vat'    => $ttc - $ht,
            'rates'  => $rates,
            'cost'   => $costed > 0 ? $cost : null,
            // Marge sur le prix TTC des lignes chiffrées : (prix − coût) ÷ prix, comme le tableau de bord financier.
            'margin' => $costed > 0 && $costedPrice > 0 ? round(($costedPrice - $cost) * 100 / $costedPrice, 1) : null,
            'costed' => $costed,
        ];
    }

    /** Totaux d'un devis, remise d'ensemble comprise. @param array<string,mixed> $q @return array<string,mixed> */
    public static function totalsOf(array $q): array
    {
        return self::totals($q['lines'] ?? [], (float) ($q['disc'] ?? 0));
    }

    /** Prix TTC d'une ligne après sa remise et la remise d'ensemble. @param array<string,mixed> $l */
    public static function lineNet(array $l, float $disc = 0.0): int
    {
        return (int) round(self::lineTotal($l) * (1 - (float) ($l['disc'] ?? 0) / 100) * (1 - $disc / 100));
    }

    /**
     * Montant à régler à l'acceptation (intégral, ou acompte arrondi à l'euro). Avec la date du jour : plus
     * d'acompte si la première prestation est à moins de 7 jours (le client règle tout).
     * @param array<string,mixed> $q
     */
    public static function dueNow(array $q, ?string $today = null): int
    {
        $t = self::totalsOf($q)['ttc'];
        if (($q['pay']['mode'] ?? 'full') !== 'deposit') {
            return $t;
        }
        if ($today !== null && !self::depositTimely($q, $today)) {
            return $t;
        }
        $pct = max(10, min(90, (int) ($q['pay']['pct'] ?? 30)));
        return (int) (round($t * $pct / 100 / 100) * 100);
    }

    /** Date limite d'acceptation (Y-m-d) à partir de la date d'émission. */
    public static function validUntil(string $issued, int $days): string
    {
        $ts = strtotime($issued . ' 12:00:00 UTC');
        return gmdate('Y-m-d', ($ts !== false ? $ts : time()) + max(1, $days) * 86400);
    }

    /** @param array<string,mixed> $q */
    public static function status(array $q, string $today): string
    {
        if (!empty($q['paid'])) {
            if (self::balanceOpen($q)) {
                return $today > self::balanceDue($q) ? 'late' : 'deposit';
            }
            return 'paid';
        }
        if (!empty($q['accepted'])) {
            return 'accepted';
        }
        if (!empty($q['refused'])) {
            return 'refused';
        }
        if (empty($q['sent_at'])) {
            return 'draft';
        }
        if ((string) ($q['issued']['until'] ?? '9999-12-31') < $today) {
            return 'expired';
        }
        if (!empty($q['adjust'])) {
            return 'adjust';
        }
        return !empty($q['opened_at']) ? 'opened' : 'sent';
    }

    /** Première date de prestation (Y-m-d), ou chaîne vide. @param array<string,mixed> $q */
    public static function firstDate(array $q): string
    {
        $dates = array_values(array_filter(array_column($q['lines'] ?? [], 'date')));
        sort($dates);
        return (string) ($dates[0] ?? '');
    }

    /** Séjour, groupe ou plusieurs jours : le solde est demandé 7 jours avant. @param array<string,mixed> $q */
    public static function longStay(array $q): bool
    {
        if (count(array_unique(array_filter(array_column($q['lines'] ?? [], 'date')))) > 1) {
            return true;
        }
        foreach ($q['lines'] ?? [] as $l) {
            foreach (self::fleetOf($l) as $f) {
                if (in_array((string) $f['range'], self::GROUP_RANGES, true)) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function addDays(string $iso, int $days): string
    {
        $ts = strtotime($iso . ' 12:00:00 UTC');
        return $ts === false ? '' : gmdate('Y-m-d', $ts + $days * 86400);
    }

    /** Date limite du solde (Y-m-d) : J-3, ou J-7 pour un séjour ou un groupe. @param array<string,mixed> $q */
    public static function balanceDue(array $q): string
    {
        $first = self::firstDate($q);
        return $first === '' ? '' : self::addDays($first, -(self::longStay($q) ? self::BALANCE_DAYS_LONG : self::BALANCE_DAYS));
    }

    /** La première prestation est-elle assez loin pour un acompte (7 jours ou plus) ? @param array<string,mixed> $q */
    public static function depositTimely(array $q, string $today): bool
    {
        $first = self::firstDate($q);
        return $first !== '' && $first >= self::addDays($today, self::FULL_WITHIN_DAYS);
    }

    /** Repère indicatif (DEC-2026-034, assoupli par DEC-2026-037) : acompte de 30 % au-delà de 500 € TTC et à 7 jours ou plus. N'est plus appliqué automatiquement. @param array<string,mixed> $q */
    public static function suggestedMode(array $q, string $today): string
    {
        return self::totalsOf($q)['ttc'] > self::DEPOSIT_FROM && self::depositTimely($q, $today) ? 'deposit' : 'full';
    }

    /** Complète le règlement à l'envoi sans imposer d'acompte (DEC-2026-037 : choix du gérant). @param array<string,mixed> $q @return array<string,mixed> */
    public static function applyPayRule(array $q, string $today): array
    {
        $pay = is_array($q['pay'] ?? null) ? $q['pay'] : [];
        // DEC-2026-037 : le mode choisi dans la proposition est respecté tel quel (intégral par défaut).
        $pay['mode'] = ($pay['mode'] ?? 'full') === 'deposit' ? 'deposit' : 'full';
        $pay['auto'] = false;
        $q['pay'] = $pay + ['pct' => self::DEPOSIT_PCT, 'methods' => ['card', 'transfer']];
        return $q;
    }

    /** Solde restant après l'acompte réglé (0 si réglé en une fois ou confirmé par la Maison). @param array<string,mixed> $q */
    public static function balanceAmount(array $q): int
    {
        $paid = $q['paid'] ?? null;
        if (!is_array($paid) || !in_array($paid['via'] ?? '', ['card', 'transfer'], true)) {
            return 0;
        }
        return max(0, self::totalsOf($q)['ttc'] - (int) ($paid['amount'] ?? 0));
    }

    /** Un solde reste-t-il à régler ? (moins de 1 € d'écart : considéré comme réglé) @param array<string,mixed> $q */
    public static function balanceOpen(array $q): bool
    {
        return empty($q['balance']['paid']) && self::balanceAmount($q) >= 100 && self::balanceDue($q) !== '';
    }

    /**
     * Rappel du solde à envoyer aujourd'hui (un seul par étape, jamais en double) :
     *  « soon » deux jours avant l'échéance (J-5, ou J-9 pour un séjour), « due » le jour de l'échéance (J-3 ou J-7),
     *  « late » le lendemain de l'échéance : la Maison est prévenue et appelle le client.
     * Rien une fois la prestation passée.
     * @param array<string,mixed> $q
     */
    public static function balanceStep(array $q, string $today): ?string
    {
        if (empty($q['paid']) || !self::balanceOpen($q)) {
            return null;
        }
        $due = self::balanceDue($q);
        if (self::firstDate($q) < $today) {
            return null;
        }
        $sent = is_array($q['balance']['sent'] ?? null) ? $q['balance']['sent'] : [];
        if ($today > $due) {
            return isset($sent['late']) ? null : 'late';
        }
        if ($today === $due) {
            return isset($sent['due']) ? null : 'due';
        }
        if ($today >= self::addDays($due, -2)) {
            return isset($sent['soon']) || isset($sent['due']) ? null : 'soon';
        }
        return null;
    }

    /** Référence du virement du solde, lisible par le client. @param array<string,mixed> $q */
    public static function balanceRef(array $q): string
    {
        return (string) $q['num'] . ' SOLDE';
    }

    public static function isBalanceRef(string $ref): bool
    {
        return str_ends_with($ref, self::BALANCE_SUFFIX) && self::isNumber(substr($ref, 0, -strlen(self::BALANCE_SUFFIX)));
    }

    /**
     * Le client peut-il encore accepter ce devis ? Aussi après une acceptation dont le paiement par carte n'a pas abouti
     * (il revient, réessaie ou choisit le virement), tant que la proposition est valable.
     * @param array<string,mixed> $q
     */
    public static function acceptable(array $q, string $today): bool
    {
        $st = self::status($q, $today);
        if ($st === 'accepted' && (string) ($q['issued']['until'] ?? '') < $today) {
            return false;
        }
        return in_array($st, ['sent', 'opened', 'adjust', 'accepted'], true) && self::totalsOf($q)['ttc'] > 0;
    }

    /** À relancer : envoyé depuis plus de 2 jours, sans réponse. @param array<string,mixed> $q */
    public static function followUp(array $q, string $now): ?string
    {
        $st = self::status($q, substr($now, 0, 10));
        if (!in_array($st, ['sent', 'opened'], true)) {
            return null;
        }
        $sent = strtotime((string) $q['sent_at']);
        $n = strtotime($now);
        if ($sent === false || $n === false) {
            return null;
        }
        if ($n - $sent < 2 * 86400) {
            return null;
        }
        return $st === 'sent' ? 'Pas encore ouvert : relancer' : 'Ouvert sans réponse : relancer';
    }

    /**
     * Nouvelle version (après un ajustement) : l'ancienne est gardée dans l'historique, le devis repasse en brouillon.
     * @param array<string,mixed> $q
     * @return array<string,mixed>
     */
    public static function newVersion(array $q, string $now): array
    {
        $hist = is_array($q['history'] ?? null) ? $q['history'] : [];
        $hist[] = [
            'version' => (int) ($q['version'] ?? 1),
            'at'      => $now,
            'total'   => self::totalsOf($q)['ttc'],
            'lines'   => $q['lines'] ?? [],
            'sent_at' => $q['sent_at'] ?? null,
            'adjust'  => $q['adjust'] ?? null,
        ];
        $q['history'] = array_slice($hist, -10);
        $q['version'] = (int) ($q['version'] ?? 1) + 1;
        foreach (['sent_at', 'opened_at', 'opens', 'adjust', 'issued', 'refused'] as $k) {
            unset($q[$k]);
        }
        return $q;
    }

    /** Copie d'un devis pour un autre client ou un autre séjour. @param array<string,mixed> $q @return array<string,mixed> */
    public static function duplicate(array $q): array
    {
        $keep = array_intersect_key($q, array_flip(['client', 'origin', 'title', 'intro', 'pax', 'bags', 'disc', 'lines', 'validity', 'pay', 'message', 'note']));
        return $keep + ['version' => 1];
    }

    /** Total TTC d'une ligne (avec « fleet » : déjà la somme des véhicules ; ancien format : prix × nombre). @param array<string,mixed> $l */
    public static function lineTotal(array $l): int
    {
        return isset($l['fleet']) ? (int) ($l['price'] ?? 0) : (int) ($l['price'] ?? 0) * max(1, (int) ($l['qty'] ?? 1));
    }

    /** Véhicules d'une ligne de transport (ancien format : une gamme × nombre). @param array<string,mixed> $l @return array<int,array{range:string,qty:int,price:int,cost:?int}> */
    public static function fleetOf(array $l): array
    {
        if (($l['sub'] ?? '') === 'service') {
            return [];
        }
        if (isset($l['fleet']) && is_array($l['fleet']) && $l['fleet'] !== []) {
            return $l['fleet'];
        }
        return [['range' => (string) ($l['range'] ?? ''), 'qty' => max(1, (int) ($l['qty'] ?? 1)), 'price' => (int) ($l['price'] ?? 0), 'cost' => isset($l['cost']) ? (int) $l['cost'] : null]];
    }

    /** « Business », « 3 × Van », « 2 × Van + 1 × Business » : ce que le client lit dans la colonne Gamme. @param array<string,mixed> $l */
    public static function fleet(array $l): string
    {
        $parts = [];
        $fl = self::fleetOf($l);
        foreach ($fl as $f) {
            $r = L::t(self::RANGES[$f['range']] ?? '');
            $parts[] = $f['qty'] > 1 || count($fl) > 1 ? $f['qty'] . ' × ' . ($r !== '' ? $r : L::t($f['qty'] > 1 ? 'véhicules' : 'véhicule')) : $r;
        }
        return implode(' + ', array_filter($parts));
    }

    /** Détail des prix par véhicule (« 180 € par véhicule » ; « Van 180 € · Business 140 € par véhicule »). @param array<string,mixed> $l */
    public static function fleetPrices(array $l): string
    {
        $fl = self::fleetOf($l);
        $n = array_sum(array_column($fl, 'qty'));
        if ($n <= 1) {
            return '';
        }
        if (count($fl) === 1) {
            return self::eur((int) $fl[0]['price'], false) . ' ' . L::t('par véhicule');
        }
        return implode(' · ', array_map(static fn (array $f): string => L::t(self::RANGES[$f['range']] ?? 'Véhicule') . ' ' . self::eur((int) $f['price'], false), $fl)) . ' ' . L::t('par véhicule');
    }

    /**
     * Un véhicule par réservation : la ligne de transport dépliée, prix remisés (remise de la ligne et d'ensemble).
     * @param array<string,mixed> $l
     * @return array<int,array{range:string,price:int,cost:?int}>
     */
    public static function vehicles(array $l, float $disc = 0.0): array
    {
        $out = [];
        $k = (1 - (float) ($l['disc'] ?? 0) / 100) * (1 - $disc / 100);
        foreach (self::fleetOf($l) as $f) {
            for ($i = 0; $i < max(1, (int) $f['qty']); $i++) {
                $out[] = ['range' => (string) $f['range'], 'price' => (int) round((int) $f['price'] * $k), 'cost' => $f['cost'] !== null ? (int) $f['cost'] : null];
            }
        }
        return $out;
    }

    /** Prestations qui deviennent des réservations (le transport ; les services restent sur le devis). @param array<string,mixed> $q @return array<int,array<string,mixed>> */
    public static function bookable(array $q): array
    {
        return array_values(array_filter($q['lines'] ?? [], static fn (array $l): bool => ($l['sub'] ?? '') !== 'service' && ($l['date'] ?? '') !== ''));
    }

    /** Ce qui manque avant l'envoi. @param array<string,mixed> $q @return string[] */
    public static function missing(array $q): array
    {
        $m = [];
        if (mb_strlen((string) ($q['client']['first'] ?? '') . (string) ($q['client']['last'] ?? '')) < 2) {
            $m[] = 'le nom du client';
        }
        if (($q['client']['phone'] ?? '') === '' && ($q['client']['email'] ?? '') === '') {
            $m[] = 'un téléphone ou un e-mail';
        }
        if (($q['lines'] ?? []) === []) {
            $m[] = 'au moins une prestation';
        }
        foreach ($q['lines'] ?? [] as $i => $l) {
            if ((int) ($l['price'] ?? 0) <= 0) {
                $m[] = 'le prix de la ligne ' . ($i + 1);
            }
            if (($l['sub'] ?? '') !== 'service' && ($l['date'] ?? '') === '') {
                $m[] = 'la date de la ligne ' . ($i + 1);
            }
        }
        return $m;
    }

    /** Titre affiché au client (« Séjour à Paris, du 12 au 15 mars ») : saisi, ou déduit des dates. @param array<string,mixed> $q */
    public static function heading(array $q): string
    {
        if (($q['title'] ?? '') !== '') {
            return L::free((string) $q['title']);
        }
        $dates = array_values(array_unique(array_filter(array_column($q['lines'] ?? [], 'date'))));
        sort($dates);
        if ($dates === []) {
            return L::t('Votre proposition');
        }
        return count($dates) === 1 ? L::t('Votre prestation du %s', self::longDate($dates[0])) : L::t('Du %s au %s', self::longDate($dates[0], false), self::longDate(end($dates)));
    }

    /** Client anglophone : sa proposition, ses e-mails et sa page de paiement sont en anglais. @param array<string,mixed>|null $q */
    public static function isEn(?array $q): bool
    {
        return ($q['client']['locale'] ?? '') === 'en';
    }

    public static function longDate(string $iso, bool $year = true): string
    {
        $ts = strtotime($iso . ' 12:00:00 UTC');
        if ($ts === false) {
            return $iso;
        }
        if (L::en()) {
            return gmdate($year ? 'j F Y' : 'j F', $ts);
        }
        $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $d = (int) gmdate('j', $ts);
        return ($d === 1 ? '1er' : (string) $d) . ' ' . $m[(int) gmdate('n', $ts) - 1] . ($year ? ' ' . gmdate('Y', $ts) : '');
    }

    public static function dayLabel(string $iso): string
    {
        $ts = strtotime($iso . ' 12:00:00 UTC');
        if ($ts === false) {
            return '';
        }
        if (L::en()) {
            return gmdate('l j F', $ts);
        }
        $days = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        return $days[(int) gmdate('w', $ts)] . ' ' . self::longDate($iso, false);
    }

    public static function eur(int $cents, bool $decimals = true): string
    {
        if (L::en()) {
            return '€' . number_format($cents / 100, $decimals || $cents % 100 ? 2 : 0);
        }
        return number_format($cents / 100, $decimals || $cents % 100 ? 2 : 0, ',', "\u{202F}") . "\u{00A0}€";
    }

    /** Nom adressé au client : « Madame Delmas », sinon le prénom. @param array<string,mixed> $c */
    public static function addressee(array $c): string
    {
        $civ = (L::en() ? ['Mme' => 'Ms', 'M.' => 'Mr'] : ['Mme' => 'Madame', 'M.' => 'Monsieur'])[(string) ($c['civ'] ?? '')] ?? '';
        if ($civ !== '' && ($c['last'] ?? '') !== '') {
            return $civ . ' ' . $c['last'];
        }
        return trim((string) ($c['first'] ?? '') . ' ' . (string) ($c['last'] ?? ''));
    }

    /* ---------- Stockage (option WordPress) ---------- */

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        return array_values(array_filter(is_array($raw) ? $raw : [], static fn ($q): bool => is_array($q) && preg_match('/^[a-z2-9]{12}$/', (string) ($q['id'] ?? '')) === 1));
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $q) {
            if ($q['id'] === $id) {
                return $q;
            }
        }
        return null;
    }

    /** @return array<string,mixed>|null */
    public static function byKey(string $key): ?array
    {
        if (!preg_match('/^[a-z2-9]{24}$/', $key)) {
            return null;
        }
        foreach (self::all() as $q) {
            if (hash_equals((string) ($q['key'] ?? ''), $key)) {
                return $q;
            }
        }
        return null;
    }

    /** @return array<string,mixed>|null */
    public static function byNumber(string $num): ?array
    {
        foreach (self::all() as $q) {
            if (($q['num'] ?? '') === $num) {
                return $q;
            }
        }
        return null;
    }

    /**
     * Enregistre un devis (création : identifiant, clé secrète et numéro attribués ici).
     * @param array<string,mixed> $q
     * @return array<string,mixed>
     */
    public static function put(array $q, string $year): array
    {
        $list = self::all();
        if (($q['id'] ?? '') === '') {
            do {
                $q['id'] = substr(self::newKey(12), 0, 12);
            } while (self::find($q['id']) !== null);
            $q['key'] = self::newKey(24);
            $seq = (int) get_option(self::SEQ, 0) + 1;
            update_option(self::SEQ, $seq, false);
            $q['num'] = self::number((int) $year, $seq);
            $list[] = $q;
        } else {
            $found = false;
            foreach ($list as $i => $cur) {
                if ($cur['id'] === $q['id']) {
                    $list[$i] = $q;
                    $found = true;
                }
            }
            if (!$found) {
                $list[] = $q;
            }
        }
        update_option(self::OPTION, array_slice($list, -2000), false);
        return $q;
    }

    public static function remove(string $id): void
    {
        update_option(self::OPTION, array_values(array_filter(self::all(), static fn (array $q): bool => $q['id'] !== $id)), false);
    }

    /** Journal du devis (envoi, ouverture, ajustement, acceptation, règlement). @param array<string,mixed> $q @return array<string,mixed> */
    public static function log(array $q, string $what, string $by, string $now): array
    {
        $ev = is_array($q['events'] ?? null) ? $q['events'] : [];
        $ev[] = ['at' => $now, 'what' => $what, 'by' => $by];
        $q['events'] = array_slice($ev, -60);
        return $q;
    }
}
