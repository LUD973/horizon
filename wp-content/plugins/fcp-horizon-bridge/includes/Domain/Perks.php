<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Geste d'un partenaire privilégié (hôtel, agence, conciergerie) envers les proches qu'il recommande :
 * « Avec les compliments de <partenaire> : votre première course en Business au prix du Confort ».
 *
 * Ce n'est ni un code ni une réduction de la Maison : le geste est celui du partenaire, réglé par la Maison
 * partenaire par partenaire. Garde-fous :
 *  - une seule fois, pour la première course d'un NOUVEAU client, sur son compte personnel ;
 *  - Business seulement, au prix du Confort pour le même trajet (jamais en dessous) ;
 *  - un nombre maximum de nouveaux invités par mois et par partenaire ; validité 60 jours ;
 *  - qui finance le geste (le partenaire sur sa commission, la Maison, ou moitié-moitié) est noté
 *    pour chaque course, dans le journal des gestes.
 */
final class Perks
{
    public const CONFIG = 'fcp_partner_perks';
    public const LOG = 'fcp_perk_log';
    public const TTL_DAYS = 60;
    public const PAYERS = ['partner' => 'Le partenaire, sur sa commission', 'maison' => 'La Maison', 'half' => 'Moitié-moitié'];

    /** @return array{on:bool,payer:string,cap:int} */
    public static function config(string $org): array
    {
        $all = get_option(self::CONFIG, []);
        $c = is_array($all) && is_array($all[$org] ?? null) ? $all[$org] : [];
        return [
            'on'    => (bool) ($c['on'] ?? false),
            'payer' => isset(self::PAYERS[(string) ($c['payer'] ?? '')]) ? (string) $c['payer'] : 'partner',
            'cap'   => max(1, min(100, (int) ($c['cap'] ?? 10))),
        ];
    }

    /** @return array<string,array{on:bool,payer:string,cap:int}> */
    public static function configs(): array
    {
        $all = get_option(self::CONFIG, []);
        $out = [];
        foreach (is_array($all) ? array_keys($all) : [] as $org) {
            $out[(string) $org] = self::config((string) $org);
        }
        return $out;
    }

    /** @param array<string,mixed> $in */
    public static function saveConfig(string $org, array $in): array
    {
        if (!preg_match('/^[0-9a-f-]{36}$/', $org)) {
            return self::config('');
        }
        $all = get_option(self::CONFIG, []);
        $all = is_array($all) ? $all : [];
        $all[$org] = ['on' => (bool) ($in['on'] ?? false), 'payer' => (string) ($in['payer'] ?? 'partner'), 'cap' => (int) ($in['cap'] ?? 10)];
        update_option(self::CONFIG, $all, false);
        return self::config($org);
    }

    public static function key(string $contactId): string
    {
        return 'fcp_perk_' . md5($contactId);
    }

    /** Texte vu par le proche. */
    public static function text(string $name, bool $en = false): string
    {
        return $en ? 'With the compliments of ' . $name . ': your first journey in Business at the Comfort rate.'
            : 'Avec les compliments de ' . $name . ' : votre première course en Business au prix du Confort.';
    }

    /** Geste offert ce mois-ci par un partenaire. */
    public static function grantedThisMonth(string $org): int
    {
        $month = wp_date('Y-m');
        $l = get_option('fcp_perk_granted_' . md5($org), []);
        return count(array_filter(is_array($l) ? $l : [], static fn ($d): bool => str_starts_with((string) $d, $month)));
    }

    /**
     * Un nouveau client arrive par le lien d'un partenaire privilégié : le geste lui est réservé
     * (dans la limite du plafond mensuel du partenaire). Un client déjà servi n'y a pas droit.
     */
    public static function grant(string $guestId, string $org, string $orgName, int $rides = 0): bool
    {
        $c = self::config($org);
        if (!$c['on'] || $guestId === '' || $rides > 0 || get_option(self::key($guestId), '') !== '' || self::grantedThisMonth($org) >= $c['cap']) {
            return false;
        }
        update_option(self::key($guestId), [
            'org' => $org, 'name' => mb_substr($orgName, 0, 120), 'granted' => wp_date('Y-m-d'),
            'expires' => wp_date('Y-m-d', time() + self::TTL_DAYS * DAY_IN_SECONDS), 'used' => '',
        ], false);
        $k = 'fcp_perk_granted_' . md5($org);
        $l = get_option($k, []);
        $l = is_array($l) ? $l : [];
        $l[] = wp_date('Y-m-d');
        update_option($k, array_slice($l, -500), false);
        return true;
    }

    /** Geste encore disponible pour ce client. @return array<string,mixed>|null */
    public static function active(string $contactId, ?string $today = null): ?array
    {
        $p = get_option(self::key($contactId), '');
        $today ??= wp_date('Y-m-d');
        if (!is_array($p) || ($p['used'] ?? '') !== '' || (string) ($p['expires'] ?? '') < $today) {
            return null;
        }
        return self::config((string) ($p['org'] ?? ''))['on'] ? $p : null;
    }

    /**
     * Prix Business ramené au prix Confort du même trajet (jamais plus haut que le prix Business).
     *
     * @param array<string,mixed>|null $business
     * @param array<string,mixed>|null $confort
     * @return array<string,mixed>|null le devis Business ajusté, ou null si le geste ne s'applique pas
     */
    public static function apply(?array $business, ?array $confort): ?array
    {
        if ($business === null || $confort === null || ($business['tier'] ?? '') !== 'e' || ($confort['tier'] ?? '') !== 'c') {
            return null; // trajet imposé en Van (bagages, passagers) ou sans prix Confort : pas de geste
        }
        $from = (int) $business['amount'];
        $to = (int) $confort['amount'];
        if ($to <= 0 || $to >= $from) {
            return null;
        }
        $business['amount'] = $to;
        $business['perk'] = ['from' => $from, 'cost' => $from - $to];
        return $business;
    }

    /** Geste utilisé : il ne servira plus, et le journal garde son coût et qui le finance. */
    public static function use(string $contactId, string $ref, int $cost): void
    {
        $p = self::active($contactId);
        if ($p === null) {
            return;
        }
        $p['used'] = $ref;
        update_option(self::key($contactId), $p, false);
        $c = self::config((string) $p['org']);
        $log = get_option(self::LOG, []);
        $log = is_array($log) ? $log : [];
        $log[] = ['date' => wp_date('Y-m-d'), 'ref' => $ref, 'org' => (string) $p['org'], 'name' => (string) $p['name'], 'cost' => $cost, 'payer' => $c['payer']];
        update_option(self::LOG, array_slice($log, -2000), false);
    }

    /** @return array<int,array<string,mixed>> */
    public static function log(): array
    {
        $l = get_option(self::LOG, []);
        return is_array($l) ? array_reverse($l) : [];
    }
}
