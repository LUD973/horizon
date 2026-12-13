<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Offres de bienvenue de la Maison : des SURCLASSEMENTS, jamais un prix ni un code.
 * « Offre de bienvenue · Avec les compliments de Romaric Rupert : votre première course aéroport surclassée,
 *   du Confort à la Business. »
 *
 *  - Catalogue (gérant) : gamme réservée → gamme envoyée, nombre de courses, trajets (aéroports CDG/Orly ↔ Paris,
 *    ou tous), validité en jours.
 *  - Apporteurs : un lien de recommandation (client, Ambassadeur, partenaire, entreprise, campagne) porte des offres ;
 *    plafond mensuel facultatif (0 = illimité) ; qui finance (Maison ou partenaire).
 *  - Invitation nominative : ses offres s'ajoutent à celles de l'apporteur.
 *  - Portefeuille de l'invité : nouveaux clients seulement ; le client réserve et paie la gamme de départ,
 *    la Maison envoie la gamme d'arrivée (la course est enregistrée dans cette gamme : dispatch et chauffeur suivent).
 *  - Journal : chaque surclassement utilisé, sa course, son apporteur.
 */
final class WelcomeOffers
{
    public const OFFERS = 'fcp_welcome_offers';
    public const LINKS = 'fcp_offer_links';
    public const LOG = 'fcp_welcome_log';
    public const TIERS = ['c' => ['Confort', 'Comfort'], 'e' => ['Business', 'Business'], 'v' => ['Van', 'Van'], 's' => ['First', 'First']];
    public const SCOPES = ['airport' => 'Aéroports CDG et Orly ↔ Paris', 'all' => 'Tous les trajets à forfait'];
    public const PAYERS = ['maison' => 'La Maison', 'partner' => 'Le partenaire, sur sa commission', 'half' => 'Moitié-moitié'];
    private const RANK = ['c' => 1, 'e' => 2, 'v' => 3, 's' => 4];
    /** Articles : « du Confort / de la Business / du Van / de la First », « au Van / à la Business », « un Van / une Business ». */
    public const DE = ['c' => 'du Confort', 'e' => 'de la Business', 'v' => 'du Van', 's' => 'de la First'];
    public const A = ['c' => 'au Confort', 'e' => 'à la Business', 'v' => 'au Van', 's' => 'à la First'];
    public const UN = ['c' => 'un véhicule Confort', 'e' => 'une Business', 'v' => 'un Van', 's' => 'une First'];
    private const NUM_FR = [1 => 'première', 2 => 'deux premières', 3 => 'trois premières', 4 => 'quatre premières', 5 => 'cinq premières'];
    private const NUM_EN = [1 => 'first', 2 => 'first two', 3 => 'first three', 4 => 'first four', 5 => 'first five'];

    /** Catalogue de départ : les trois offres de la stratégie (touriste, famille, dirigeant). */
    public static function defaults(): array
    {
        return [
            ['id' => 'o1', 'name' => 'Touriste · particulier', 'from' => 'c', 'to' => 'e', 'rides' => 1, 'scope' => 'airport', 'days' => 60, 'active' => true],
            ['id' => 'o2', 'name' => 'Famille', 'from' => 'e', 'to' => 'v', 'rides' => 1, 'scope' => 'airport', 'days' => 60, 'active' => true],
            ['id' => 'o3', 'name' => 'Dirigeant · entreprise', 'from' => 'c', 'to' => 'e', 'rides' => 3, 'scope' => 'airport', 'days' => 90, 'active' => true],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function catalog(): array
    {
        $raw = get_option(self::OFFERS, null);
        $list = is_array($raw) ? $raw : self::defaults();
        $out = [];
        foreach ($list as $o) {
            if (is_array($o) && ($c = self::clean($o)) !== null) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $o @return array<string,mixed>|null */
    public static function clean(array $o): ?array
    {
        $from = (string) ($o['from'] ?? '');
        $to = (string) ($o['to'] ?? '');
        if (!isset(self::RANK[$from], self::RANK[$to]) || self::RANK[$to] <= self::RANK[$from]) {
            return null; // un surclassement monte toujours d'une gamme au moins
        }
        $id = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($o['id'] ?? ''))) ?: 'o' . substr(md5(serialize($o) . microtime()), 0, 6);
        return [
            'id'     => substr($id, 0, 12),
            'name'   => trim(mb_substr(wp_strip_all_tags((string) ($o['name'] ?? '')), 0, 60)),
            'from'   => $from,
            'to'     => $to,
            'rides'  => max(1, min(20, (int) ($o['rides'] ?? 1))),
            'scope'  => isset(self::SCOPES[(string) ($o['scope'] ?? '')]) ? (string) $o['scope'] : 'airport',
            'days'   => max(7, min(365, (int) ($o['days'] ?? 60))),
            'active' => !isset($o['active']) || (bool) $o['active'],
        ];
    }

    /** @param array<int,mixed> $list @return array<int,array<string,mixed>> */
    public static function saveCatalog(array $list): array
    {
        $out = [];
        $seen = [];
        foreach ($list as $o) {
            $c = is_array($o) ? self::clean($o) : null;
            if ($c !== null && !isset($seen[$c['id']])) {
                $seen[$c['id']] = true;
                $out[] = $c;
            }
        }
        update_option(self::OFFERS, array_slice($out, 0, 30), false);
        return $out;
    }

    /** @return array<string,mixed>|null */
    public static function offer(string $id): ?array
    {
        foreach (self::catalog() as $o) {
            if ($o['id'] === $id) {
                return $o;
            }
        }
        return null;
    }

    /** « votre première course aéroport surclassée, du Confort à la Business » @param array<string,mixed> $o */
    public static function text(array $o, bool $en = false, bool $next = false): string
    {
        $n = (int) $o['rides'];
        $air = $o['scope'] === 'airport';
        $f = self::TIERS[$o['from']][$en ? 1 : 0];
        $t = self::TIERS[$o['to']][$en ? 1 : 0];
        if ($en) {
            $q = $next ? ($n > 1 ? 'next ' . $n : 'next') : (self::NUM_EN[$n] ?? 'first ' . $n);
            return 'your ' . $q . ' ' . ($air ? 'airport ' : '') . ($n > 1 ? 'journeys' : 'journey') . ' upgraded from ' . $f . ' to ' . $t;
        }
        $q = $next ? ($n > 1 ? $n . ' prochaines' : 'prochaine') : (self::NUM_FR[$n] ?? $n . ' premières');
        return ($n > 1 ? 'vos ' : 'votre ') . $q . ' ' . ($n > 1 ? 'courses' : 'course') . ($air ? ' aéroport' : '') . ' ' . ($n > 1 ? 'surclassées' : 'surclassée') . ', ' . self::DE[$o['from']] . ' ' . self::A[$o['to']];
    }

    /** Phrase complète vue par l'invité. @param array<int,string> $ids */
    public static function sentence(array $ids, string $by, bool $en = false): string
    {
        $parts = [];
        foreach ($ids as $id) {
            $o = self::offer((string) $id);
            if ($o !== null && $o['active']) {
                $parts[] = self::text($o, $en);
            }
        }
        if ($parts === []) {
            return '';
        }
        $list = implode($en ? '; ' : ' ; ', $parts);
        return ($en ? 'Welcome offer · ' : 'Offre de bienvenue · ') . ($by !== '' ? ($en ? 'With the compliments of ' : 'Avec les compliments de ') . $by . ($en ? ': ' : ' : ') : '') . $list . '.';
    }

    /* ---------- Apporteurs (liens de recommandation porteurs d'offres) ---------- */

    /** @return array<string,array<string,mixed>> code → réglage */
    public static function links(): array
    {
        $raw = get_option(self::LINKS, []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $code => $l) {
            if (is_array($l) && preg_match('/^[a-z2-9]{8}$/', (string) $code)) {
                $out[(string) $code] = self::cleanLink($l);
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $l @return array<string,mixed> */
    private static function cleanLink(array $l): array
    {
        $ids = array_values(array_filter(array_map('strval', is_array($l['offers'] ?? null) ? $l['offers'] : []), static fn ($x) => preg_match('/^[a-z0-9]{1,12}$/', $x)));
        return [
            'kind'    => ($l['kind'] ?? '') === 'ambassador' ? 'ambassador' : 'apporteur',
            'label'   => trim(mb_substr((string) ($l['label'] ?? ''), 0, 120)),
            'by'      => (string) ($l['by'] ?? ''),
            'contact' => (string) ($l['contact'] ?? ''),
            'org'     => (string) ($l['org'] ?? ''),
            'offers'  => $ids,
            'cap'     => max(0, min(1000, (int) ($l['cap'] ?? 0))),
            'payer'   => isset(self::PAYERS[(string) ($l['payer'] ?? '')]) ? (string) $l['payer'] : 'maison',
            'since'   => (string) ($l['since'] ?? wp_date('Y-m-d')),
            'active'  => !isset($l['active']) || (bool) $l['active'],
        ];
    }

    /** @param array<string,mixed> $l */
    public static function saveLink(string $code, array $l): array
    {
        $all = get_option(self::LINKS, []);
        $all = is_array($all) ? $all : [];
        $old = is_array($all[$code] ?? null) ? $all[$code] : [];
        $all[$code] = self::cleanLink($l + ['since' => $old['since'] ?? wp_date('Y-m-d')]);
        update_option(self::LINKS, $all, false);
        return $all[$code];
    }

    public static function removeLink(string $code): void
    {
        $all = get_option(self::LINKS, []);
        if (is_array($all) && isset($all[$code])) {
            unset($all[$code]);
            update_option(self::LINKS, $all, false);
        }
    }

    /** @return array<string,mixed>|null */
    public static function link(string $code): ?array
    {
        $l = self::links()[strtolower($code)] ?? null;
        return $l !== null && $l['active'] ? $l : null;
    }

    /** Ambassadeur actif : son lien personnel. @return array<string,mixed>|null */
    public static function ambassador(string $code): ?array
    {
        $l = self::link($code);
        return $l !== null && $l['kind'] === 'ambassador' ? $l : null;
    }

    /** Nouveaux invités accueillis ce mois-ci par un lien (plafond). */
    public static function monthCount(string $code): int
    {
        $month = wp_date('Y-m');
        $l = get_option('fcp_offer_n_' . strtolower($code), []);
        return count(array_filter(is_array($l) ? $l : [], static fn ($d): bool => str_starts_with((string) $d, $month)));
    }

    public static function count(string $code): void
    {
        $k = 'fcp_offer_n_' . strtolower($code);
        $l = get_option($k, []);
        $l = is_array($l) ? $l : [];
        $l[] = wp_date('Y-m-d');
        update_option($k, array_slice($l, -2000), false);
    }

    /** Le lien peut encore accueillir un invité ce mois-ci. */
    public static function open(string $code): bool
    {
        $l = self::link($code);
        return $l !== null && ($l['cap'] === 0 || self::monthCount($code) < $l['cap']);
    }

    /* ---------- Portefeuille de l'invité ---------- */

    /**
     * Portefeuille de l'invité. Jusqu'en 0.66.30 il partageait son nom d'option avec le drapeau de la lettre de
     * bienvenue (« fcp_welcome_ ») : l'inscription l'écrasait. Il a désormais son propre nom.
     */
    public static function key(string $contactId): string
    {
        return 'fcp_wallet_' . md5($contactId);
    }

    private static function legacyKey(string $contactId): string
    {
        return 'fcp_welcome_' . md5($contactId);
    }

    /**
     * Offres réservées à un nouveau client. Rien pour un client déjà servi ; une offre déjà reçue n'est pas doublée.
     *
     * @param array<int,string> $ids
     */
    public static function grant(string $guestId, array $ids, string $by, string $code, int $rides = 0): int
    {
        if ($guestId === '' || $rides > 0 || $ids === []) {
            return 0;
        }
        $w = self::wallet($guestId);
        $have = array_column($w['items'], 'offer');
        $n = 0;
        foreach (array_unique($ids) as $id) {
            $o = self::offer((string) $id);
            if ($o === null || !$o['active'] || in_array($o['id'], $have, true)) {
                continue;
            }
            $w['items'][] = ['offer' => $o['id'], 'from' => $o['from'], 'to' => $o['to'], 'scope' => $o['scope'], 'rides' => $o['rides'], 'left' => $o['rides'],
                'expires' => wp_date('Y-m-d', time() + $o['days'] * DAY_IN_SECONDS), 'by' => mb_substr($by, 0, 120), 'code' => strtolower($code)];
            $n++;
        }
        if ($n > 0) {
            update_option(self::key($guestId), $w, false);
        }
        return $n;
    }

    /** Offre accordée à la main par le gérant, depuis la fiche client (même client déjà servi). */
    public static function grantManual(string $contactId, string $offerId, string $by): bool
    {
        $o = self::offer($offerId);
        if ($contactId === '' || $o === null) {
            return false;
        }
        $w = self::wallet($contactId);
        $w['items'][] = ['offer' => $o['id'], 'from' => $o['from'], 'to' => $o['to'], 'scope' => $o['scope'], 'rides' => $o['rides'], 'left' => $o['rides'],
            'expires' => wp_date('Y-m-d', time() + $o['days'] * DAY_IN_SECONDS), 'by' => mb_substr($by, 0, 120), 'code' => 'console'];
        update_option(self::key($contactId), $w, false);
        return true;
    }

    public static function revoke(string $contactId, int $index): bool
    {
        $w = self::wallet($contactId);
        if (!isset($w['items'][$index])) {
            return false;
        }
        array_splice($w['items'], $index, 1);
        update_option(self::key($contactId), $w, false);
        return true;
    }

    /**
     * Réparation, une seule fois : les invités inscrits par un lien d'apporteur ou une invitation nominative dont le
     * portefeuille a été écrasé reçoivent à nouveau leurs offres (sans doublon, rien pour un portefeuille non vide).
     *
     * @param callable(string):int $rides nombre de courses déjà faites par ce contact
     * @return array<int,string> contacts réparés
     */
    public static function repairLost(callable $rides): array
    {
        $want = [];
        foreach (self::links() as $code => $l) {
            if (($l['offers'] ?? []) === []) {
                continue;
            }
            foreach (\FCP\Horizon\Application\Recommendation::guests((string) $code) as $g) {
                $id = (string) ($g['id'] ?? '');
                if ($id !== '') {
                    $want[$id][(string) $code] = array_merge($want[$id][(string) $code] ?? [], (array) $l['offers']);
                }
            }
        }
        foreach (\FCP\Horizon\Application\Invitations::all() as $inv) {
            $id = (string) ($inv['contact'] ?? '');
            if ($id !== '' && (array) ($inv['offers'] ?? []) !== []) {
                $want[$id][(string) $inv['code']] = array_merge($want[$id][(string) $inv['code']] ?? [], (array) $inv['offers']);
            }
        }
        $fixed = [];
        foreach ($want as $id => $byCode) {
            if (self::wallet($id)['items'] !== [] || $rides($id) > 0) {
                continue;
            }
            $by = (string) get_option(\FCP\Horizon\Application\WelcomeEmail::referrerKey($id), '');
            $n = 0;
            foreach ($byCode as $code => $ids) {
                $n += self::grant($id, array_values(array_unique($ids)), $by, (string) $code);
            }
            if ($n > 0) {
                $fixed[] = $id;
            }
        }
        return $fixed;
    }

    /** @return array{items:array<int,array<string,mixed>>} */
    public static function wallet(string $contactId): array
    {
        $w = get_option(self::key($contactId), []);
        if (!is_array($w['items'] ?? null)) {
            // Portefeuille resté sous l'ancien nom (jamais écrasé) : il est déplacé, le drapeau de bienvenue reste libre.
            $old = get_option(self::legacyKey($contactId), []);
            if (is_array($old['items'] ?? null)) {
                update_option(self::key($contactId), ['items' => array_values($old['items'])], false);
                delete_option(self::legacyKey($contactId));
                $w = $old;
            }
        }
        return ['items' => is_array($w['items'] ?? null) ? array_values($w['items']) : []];
    }

    /**
     * Surclassement disponible pour cette gamme et ce trajet.
     *
     * @return array<string,mixed>|null élément du portefeuille (avec son index « i »)
     */
    public static function match(string $contactId, string $tier, ?string $route, ?string $today = null): ?array
    {
        $today ??= wp_date('Y-m-d');
        $airport = in_array($route, ['cdg_paris', 'orly_paris'], true);
        foreach (self::wallet($contactId)['items'] as $i => $it) {
            if ($it['from'] !== $tier || (int) $it['left'] <= 0 || (string) $it['expires'] < $today) {
                continue;
            }
            if ($it['scope'] === 'airport' ? !$airport : $route === null) {
                continue;
            }
            return $it + ['i' => $i];
        }
        return null;
    }

    /** Un surclassement est utilisé par une course (journal : course, apporteur, qui finance). */
    public static function consume(string $contactId, array $it, string $ref): void
    {
        $w = self::wallet($contactId);
        $i = (int) ($it['i'] ?? -1);
        if (!isset($w['items'][$i])) {
            return;
        }
        $w['items'][$i]['left'] = max(0, (int) $w['items'][$i]['left'] - 1);
        update_option(self::key($contactId), $w, false);
        $link = self::links()[(string) ($it['code'] ?? '')] ?? null;
        $log = get_option(self::LOG, []);
        $log = is_array($log) ? $log : [];
        $log[] = ['date' => wp_date('Y-m-d'), 'ref' => $ref, 'from' => $it['from'], 'to' => $it['to'], 'by' => (string) $it['by'], 'code' => (string) ($it['code'] ?? ''),
            'payer' => $link['payer'] ?? 'maison', 'guest' => substr(md5($contactId), 0, 10)];
        update_option(self::LOG, array_slice($log, -3000), false);
    }

    /** @return array<int,array<string,mixed>> */
    public static function log(): array
    {
        $l = get_option(self::LOG, []);
        return is_array($l) ? array_reverse($l) : [];
    }

    /** Offres encore à utiliser, pour Mon espace. @return array<int,string> */
    public static function pending(string $contactId, bool $en = false): array
    {
        $today = wp_date('Y-m-d');
        $out = [];
        foreach (self::wallet($contactId)['items'] as $it) {
            if ((int) $it['left'] > 0 && (string) $it['expires'] >= $today) {
                $o = ['from' => $it['from'], 'to' => $it['to'], 'rides' => (int) $it['left'], 'scope' => $it['scope']];
                $out[] = ucfirst(self::text($o, $en, (int) $it['left'] < (int) $it['rides'])) . ($it['by'] !== '' ? ($en ? ', with the compliments of ' : ', avec les compliments de ') . $it['by'] : '') . ' · ' . ($en ? 'until ' : 'jusqu’au ') . ClientProfile::frDate((string) $it['expires']);
            }
        }
        return $out;
    }
}
