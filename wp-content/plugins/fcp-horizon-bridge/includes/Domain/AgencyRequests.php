<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Demandes de voyage sur les offres des agences : de la demande du voyageur à la commission de la Maison.
 *
 * Étapes (spécification « Offres des agences partenaires V1 ») :
 *   sent      Transmise à l'agence dès la demande, sans les coordonnées du voyageur ; réponse attendue sous 24 h.
 *   proposed  L'agence a envoyé sa proposition (message, prix total, validité) ; la Maison la présente au voyageur.
 *   accepted  Le voyageur accepte : la Maison le note, l'agence reçoit alors ses coordonnées et lui fait signer son contrat.
 *   booked    L'agence confirme la réservation et le montant du voyage : la commission de la Maison est due.
 *   paid      La Maison a reçu sa commission.
 *   declined  L'agence ne peut pas donner suite (motif).
 *   lost      Le voyageur ne donne pas suite.
 *
 * L'agence vend, encaisse et facture le voyage (DEC-2026-031) : la Maison n'encaisse jamais le voyage.
 * Pur et testable ; le stockage (option fcp_agency_offer_requests) est fait par AgencyOfferDesk.
 */
final class AgencyRequests
{
    public const STATUSES = [
        'sent'     => 'Transmise à l’agence',
        'proposed' => 'Proposition de l’agence',
        'accepted' => 'Acceptée par le voyageur',
        'booked'   => 'Voyage réservé',
        'paid'     => 'Commission reçue',
        'declined' => 'Sans suite (agence)',
        'lost'     => 'Sans suite (voyageur)',
    ];
    /** Libellés vus par l'agence. */
    public const AGENCY_LABELS = [
        'sent'     => 'À traiter',
        'proposed' => 'Proposition envoyée',
        'accepted' => 'Acceptée · contactez le voyageur',
        'booked'   => 'Voyage réservé',
        'paid'     => 'Voyage réservé',
        'declined' => 'Sans suite',
        'lost'     => 'Le voyageur n’a pas donné suite',
    ];
    public const REPLY_HOURS = 24;
    private const MAX_LOG = 40;

    /**
     * @param array<string,mixed> $offer @param array<string,mixed> $req sortie de AgencyOffers::checkRequest
     * @return array<string,mixed>
     */
    public static function create(string $id, array $offer, array $req, string $name, string $email, string $phone, string $now): array
    {
        $r = [
            'id' => $id, 'offer' => (string) $offer['id'], 'org' => (string) $offer['org'], 'title' => (string) $offer['title'],
            'agency' => (string) $offer['agency'], 'place' => AgencyOffers::placeOf($offer), 'nights' => (int) ($offer['nights'] ?? 0),
            'at' => $now, 'due' => gmdate('c', (int) strtotime($now) + self::REPLY_HOURS * 3600),
            'request' => $req, 'name' => $name, 'email' => $email, 'phone' => $phone,
            'status' => 'sent', 'proposal' => null, 'reason' => '', 'booked' => null,
            'commission' => ['pct' => self::pct((string) ($offer['commission'] ?? '')), 'amount' => 0.0, 'state' => ''],
            'log' => [],
        ];
        return self::log($r, 'Voyageur', $now, 'Demande reçue et transmise à ' . $r['agency']);
    }

    /** « 10 % du voyage » → 10.0 ; pas de pourcentage lisible → null (montant saisi à la main). */
    public static function pct(string $commission): ?float
    {
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*%/u', $commission, $m)) {
            return max(0.0, min(40.0, (float) str_replace(',', '.', $m[1])));
        }
        return null;
    }

    /** « 4 980 € », « 4980,50 » → 4980.5 ; illisible → 0. */
    public static function euros(mixed $v): float
    {
        $s = str_replace([' ', "\u{202F}", "\u{00A0}", '€'], '', (string) $v);
        $s = str_replace(',', '.', $s);
        return is_numeric($s) ? max(0.0, round((float) $s, 2)) : 0.0;
    }

    /**
     * Action de l'agence : propose | decline | booked.
     * @param array<string,mixed> $r @param array<string,mixed> $in
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function agency(array $r, string $op, array $in, string $by, string $now): array
    {
        $txt = static fn (string $k, int $n): string => trim(mb_substr(strip_tags(str_replace("\r", '', (string) ($in[$k] ?? ''))), 0, $n));
        switch ($op) {
            case 'propose':
                if (!in_array($r['status'], ['sent', 'proposed'], true)) {
                    return [['status' => 'Cette demande n’attend plus de proposition.'], $r];
                }
                $e = [];
                $msg = $txt('message', 1500);
                $price = self::euros($in['price'] ?? '');
                $until = (string) ($in['until'] ?? '');
                if (mb_strlen($msg) < 20) {
                    $e['message'] = 'Décrivez votre proposition (programme, dates possibles, ce qui est inclus).';
                }
                if ($price <= 0) {
                    $e['price'] = 'Indiquez le prix total pour ces voyageurs.';
                }
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || $until < substr($now, 0, 10)) {
                    $e['until'] = 'Indiquez jusqu’à quand la proposition est valable.';
                }
                if ($e !== []) {
                    return [$e, $r];
                }
                $again = $r['status'] === 'proposed';
                $r['proposal'] = ['message' => $msg, 'price' => $price, 'until' => $until, 'at' => $now];
                $r['status'] = 'proposed';
                return [[], self::log($r, $by, $now, ($again ? 'Proposition modifiée' : 'Proposition envoyée') . ' : ' . self::fmt($price))];
            case 'decline':
                if (!in_array($r['status'], ['sent', 'proposed'], true)) {
                    return [['status' => 'Cette demande ne peut plus être close par l’agence.'], $r];
                }
                $reason = $txt('reason', 400);
                if ($reason === '') {
                    return [['reason' => 'Indiquez le motif (complet, dates impossibles…).'], $r];
                }
                $r['status'] = 'declined';
                $r['reason'] = $reason;
                return [[], self::log($r, $by, $now, 'Sans suite : ' . $reason)];
            case 'booked':
                if ($r['status'] !== 'accepted') {
                    return [['status' => 'Le voyageur doit d’abord avoir accepté la proposition.'], $r];
                }
                $amount = self::euros($in['amount'] ?? '');
                if ($amount <= 0) {
                    return [['amount' => 'Indiquez le montant total du voyage réservé.'], $r];
                }
                $r['status'] = 'booked';
                $r['booked'] = ['amount' => $amount, 'at' => $now];
                $pct = $r['commission']['pct'] ?? null;
                $r['commission']['amount'] = $pct !== null ? round($amount * (float) $pct / 100, 2) : 0.0;
                $r['commission']['state'] = 'due';
                return [[], self::log($r, $by, $now, 'Voyage réservé : ' . self::fmt($amount) . ($pct !== null ? ' · commission ' . self::fmt($r['commission']['amount']) : ''))];
        }
        return [['op' => 'Action inconnue.'], $r];
    }

    /**
     * Action de la Maison : accept | lost | paid | commission (montant saisi à la main).
     * @param array<string,mixed> $r @param array<string,mixed> $in
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function house(array $r, string $op, array $in, string $by, string $now): array
    {
        switch ($op) {
            case 'accept':
                if ($r['status'] !== 'proposed') {
                    return [['status' => 'Il n’y a pas de proposition à accepter.'], $r];
                }
                $r['status'] = 'accepted';
                return [[], self::log($r, $by, $now, 'Le voyageur accepte : coordonnées transmises à ' . $r['agency'])];
            case 'lost':
                if (!in_array($r['status'], ['sent', 'proposed', 'accepted'], true)) {
                    return [['status' => 'Cette demande est déjà close.'], $r];
                }
                $r['status'] = 'lost';
                $r['reason'] = trim(mb_substr(strip_tags((string) ($in['reason'] ?? '')), 0, 400));
                return [[], self::log($r, $by, $now, 'Le voyageur ne donne pas suite' . ($r['reason'] !== '' ? ' : ' . $r['reason'] : ''))];
            case 'commission':
                if ($r['status'] !== 'booked') {
                    return [['status' => 'La commission se règle une fois le voyage réservé.'], $r];
                }
                $r['commission']['amount'] = self::euros($in['amount'] ?? '');
                return [[], self::log($r, $by, $now, 'Commission fixée à ' . self::fmt($r['commission']['amount']))];
            case 'paid':
                if ($r['status'] !== 'booked') {
                    return [['status' => 'Le voyage doit être réservé.'], $r];
                }
                $r['status'] = 'paid';
                $r['commission']['state'] = 'received';
                return [[], self::log($r, $by, $now, 'Commission reçue : ' . self::fmt((float) $r['commission']['amount']))];
        }
        return [['op' => 'Action inconnue.'], $r];
    }

    /**
     * Ce que voit l'agence : jamais les coordonnées avant l'accord du voyageur ; jamais les notes de la Maison.
     * @param array<string,mixed> $r @return array<string,mixed>
     */
    public static function agencyView(array $r, string $now): array
    {
        $open = in_array($r['status'], ['accepted', 'booked', 'paid'], true);
        return [
            'id' => $r['id'], 'title' => $r['title'], 'place' => $r['place'], 'nights' => $r['nights'], 'at' => $r['at'], 'due' => $r['due'],
            'late' => $r['status'] === 'sent' && $now > (string) $r['due'],
            'status' => $r['status'], 'label' => self::AGENCY_LABELS[$r['status']] ?? $r['status'],
            'lines' => self::lines($r['request']),
            'proposal' => $r['proposal'], 'reason' => $r['status'] === 'declined' ? $r['reason'] : '', 'booked' => $r['booked'],
            'commission' => in_array($r['status'], ['booked', 'paid'], true) ? $r['commission'] : null,
            'client' => $open ? ['name' => $r['name'], 'email' => $r['email'], 'phone' => $r['phone']] : null,
        ];
    }

    /** Lignes lisibles de la demande (sans coordonnées). @param array<string,mixed> $q @return array<int,string> */
    public static function lines(array $q): array
    {
        $months = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin',
            '07' => 'juillet', '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
        [$y, $m] = explode('-', (string) ($q['month'] ?? '')) + ['', ''];
        $who = (int) ($q['adults'] ?? 0) . ' adulte' . ((int) ($q['adults'] ?? 0) > 1 ? 's' : '');
        $kids = (int) ($q['children'] ?? 0);
        if ($kids > 0) {
            $who .= ', ' . $kids . ' enfant' . ($kids > 1 ? 's' : '') . ' (' . implode(', ', array_map(static fn ($a): string => (int) $a . ' ans', (array) ($q['ages'] ?? []))) . ')';
        }
        $b = (int) ($q['babies'] ?? 0);
        if ($b > 0) {
            $who .= ', ' . $b . ' bébé' . ($b > 1 ? 's' : '');
        }
        $l = ['Départ souhaité : ' . ($months[$m] ?? $m) . ' ' . $y, 'Voyageurs : ' . $who];
        if ((string) ($q['message'] ?? '') !== '') {
            $l[] = 'Précisions : ' . $q['message'];
        }
        return $l;
    }

    public static function fmt(float $n): string
    {
        $s = number_format($n, fmod($n, 1.0) === 0.0 ? 0 : 2, ',', "\u{202F}");
        return $s . ' €';
    }

    /** @param array<string,mixed> $r @return array<string,mixed> */
    private static function log(array $r, string $by, string $now, string $what): array
    {
        $log = is_array($r['log'] ?? null) ? $r['log'] : [];
        $log[] = ['at' => $now, 'by' => $by, 'what' => $what];
        $r['log'] = array_slice($log, -self::MAX_LOG);
        return $r;
    }
}
