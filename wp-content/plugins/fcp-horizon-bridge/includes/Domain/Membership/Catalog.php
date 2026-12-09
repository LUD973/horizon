<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Vocabulaire du programme et normalisation des conditions d'une formule.
 *
 * Aucun montant ni quota n'est figé ici : ils viennent des versions de formule
 * (membership_plan_versions.terms), administrées dans la Console. Ce fichier
 * ne connaît que la FORME des conditions et les libellés.
 */
final class Catalog
{
    /** Droits inclus : clé => [libellé, unité, libellé court client]. */
    public const KINDS = [
        'transfer_business' => ['Transferts Business inclus', 'transfert', 'Transferts Business'],
        'dispo_hours'       => ['Heures de mise à disposition Business incluses', 'heure', 'Heures de chauffeur'],
        'upgrade'           => ['Surclassements offerts', 'surclassement', 'Surclassements'],
        'welcome_upgrade'   => ['Surclassement de bienvenue', 'surclassement', 'Surclassement de bienvenue'],
        'greeter'           => ['Accueils VIP Greeter inclus', 'accueil', 'Accueil VIP Greeter'],
        'concierge'         => ['Demandes courantes de conciergerie incluses', 'demande', 'Conciergerie'],
    ];

    /** Étiquettes imposées par le cahier des charges, jamais confondues. */
    public const TAG_INCLUDED = 'INCLUS DANS VOTRE ABONNEMENT';
    public const TAG_UPGRADE = 'SURCLASSEMENT OFFERT';
    public const TAG_MEMBER_RATE = 'TARIF MEMBRE';
    public const TAG_EXTRA = 'PRESTATION SUPPLÉMENTAIRE PAYANTE';

    public const SEGMENTS = ['private' => 'Private', 'corporate' => 'Corporate'];
    public const FINISHES = ['silver', 'gold', 'navy', 'black', 'ivory'];

    /** Gammes de véhicule (codes du moteur tarifaire) et libellés client. « s » s'affiche First / Classe S. */
    public const RANGES = ['c' => 'Confort', 'e' => 'Business', 's' => 'First · Classe S', 'v' => 'Van'];

    /** Rôles Corporate (Membership) et ce qu'ils peuvent faire par défaut. */
    public const CORPORATE_ROLES = [
        'company_admin'  => 'Administrateur entreprise',
        'travel_manager' => 'Responsable des déplacements',
        'accounting'     => 'Service comptabilité',
        'authorized'     => 'Collaborateur autorisé',
        'guest'          => 'Invité',
    ];

    public const PARTNER_CATEGORIES = [
        'hotel'             => 'Hôtels et hébergements',
        'restaurant'        => 'Restaurants et gastronomie',
        'car_rental'        => 'Location automobile',
        'experience'        => 'Activités et expériences',
        'wellness'          => 'Bien-être et spas',
        'leisure'           => 'Loisirs',
        'business_services' => 'Services professionnels',
        'events'            => 'Événementiel',
    ];

    /** Réglages du programme par défaut (remplacés par membership_settings.program). */
    public const DEFAULT_SETTINGS = [
        'qr_ttl_seconds'       => 300,
        'min_margin_pct'       => 20.0,
        'grace_days'           => 7,
        'pause_after_days'     => 7,
        'suspend_after_days'   => 30,
        'upgrade_paths'        => ['c' => 'e', 'e' => 's'],
        'upgrade_excluded'     => ['v', 'w', 'p', 'g', 'maybach'],
        'included_routes'      => ['ville', 'gare', 'airport', 'cdgorly'],
        'cancel_release_hours' => 24,
        'commercial_status'    => 'draft',
        'subscription_vat_pct' => 20.0,
    ];

    /**
     * Réglages complets et typés.
     *
     * @param array<string,mixed> $in
     * @return array<string,mixed>
     */
    public static function settings(array $in): array
    {
        $d = self::DEFAULT_SETTINGS;
        $int = static fn ($v, int $min, int $max, int $def): int => is_numeric($v) && (int) $v >= $min && (int) $v <= $max ? (int) $v : $def;
        $paths = [];
        foreach ((is_array($in['upgrade_paths'] ?? null) ? $in['upgrade_paths'] : $d['upgrade_paths']) as $from => $to) {
            if (isset(self::RANGES[$from], self::RANGES[$to]) && $from !== $to && !in_array($from, ['v'], true)) {
                $paths[(string) $from] = (string) $to;
            }
        }
        $routes = array_values(array_filter(
            is_array($in['included_routes'] ?? null) ? $in['included_routes'] : $d['included_routes'],
            static fn ($r): bool => is_string($r) && preg_match('/^[a-z]{2,20}$/', $r) === 1
        ));
        $excluded = array_values(array_filter(
            is_array($in['upgrade_excluded'] ?? null) ? $in['upgrade_excluded'] : $d['upgrade_excluded'],
            'is_string'
        ));
        $margin = is_numeric($in['min_margin_pct'] ?? null) ? (float) $in['min_margin_pct'] : $d['min_margin_pct'];
        return [
            'qr_ttl_seconds'       => $int($in['qr_ttl_seconds'] ?? null, 60, 1800, $d['qr_ttl_seconds']),
            'min_margin_pct'       => max(0.0, min(80.0, $margin)),
            'grace_days'           => $int($in['grace_days'] ?? null, 0, 60, $d['grace_days']),
            'pause_after_days'     => $int($in['pause_after_days'] ?? null, 0, 60, $d['pause_after_days']),
            'suspend_after_days'   => $int($in['suspend_after_days'] ?? null, 1, 180, $d['suspend_after_days']),
            'upgrade_paths'        => $paths,
            'upgrade_excluded'     => $excluded,
            'included_routes'      => $routes,
            'cancel_release_hours' => $int($in['cancel_release_hours'] ?? null, 0, 168, $d['cancel_release_hours']),
            'commercial_status'    => ($in['commercial_status'] ?? '') === 'active' ? 'active' : 'draft',
            'subscription_vat_pct' => is_numeric($in['subscription_vat_pct'] ?? null) ? max(0.0, min(30.0, (float) $in['subscription_vat_pct'])) : $d['subscription_vat_pct'],
        ];
    }

    /**
     * Conditions d'une version de formule, nettoyées (saisie du back-office ou base).
     *
     * @param array<string,mixed> $t
     * @return array<string,mixed>
     */
    public static function terms(array $t): array
    {
        $ent = [];
        foreach (is_array($t['entitlements'] ?? null) ? $t['entitlements'] : [] as $kind => $e) {
            if (!isset(self::KINDS[$kind]) || !is_array($e) || !is_numeric($e['qty'] ?? null)) {
                continue;
            }
            $qty = round((float) $e['qty'], 2);
            if ($qty <= 0 || $qty > 10000) {
                continue;
            }
            $ent[$kind] = [
                'qty'   => $qty,
                'per'   => ($e['per'] ?? 'year') === 'month' ? 'month' : 'year',
                'carry' => array_key_exists('carry', $e) ? (bool) $e['carry'] : true,
            ];
        }
        $pct = is_numeric($t['discount_pct'] ?? null) ? round((float) $t['discount_pct'], 2) : 0.0;
        $q = is_array($t['qualification'] ?? null) ? $t['qualification'] : null;
        $ben = array_values(array_intersect(['spouse', 'child', 'companion'], is_array($t['beneficiaries'] ?? null) ? $t['beneficiaries'] : []));
        $perks = [];
        foreach (is_array($t['perks'] ?? null) ? $t['perks'] : [] as $p) {
            $p = trim((string) $p);
            if ($p !== '') {
                $perks[] = mb_substr($p, 0, 140);
            }
        }
        return [
            'discount_pct'      => max(0.0, min(50.0, $pct)),
            'discount_label'    => mb_substr(trim((string) ($t['discount_label'] ?? '')), 0, 80),
            'entitlements'      => $ent,
            'welcome_upgrade'   => max(0, min(5, (int) ($t['welcome_upgrade'] ?? 0))),
            'carry_over_months' => max(0, min(12, (int) ($t['carry_over_months'] ?? 3))),
            'beneficiaries'     => $ben,
            'users'             => isset($t['users']) && is_numeric($t['users']) && (int) $t['users'] > 0 ? (int) $t['users'] : null,
            'bespoke'           => !empty($t['bespoke']),
            'qualification'     => $q === null ? null : [
                'rides'           => max(1, min(50, (int) ($q['rides'] ?? 6))),
                'window_months'   => max(1, min(24, (int) ($q['window_months'] ?? 6))),
                'validity_months' => max(1, min(36, (int) ($q['validity_months'] ?? 12))),
                'renew_rides'     => max(1, min(50, (int) ($q['renew_rides'] ?? ($q['rides'] ?? 6)))),
            ],
            'perks'             => $perks,
        ];
    }

    /**
     * Conditions effectives d'une adhésion : celles de sa version, complétées par les
     * dérogations propres (Bespoke, accord commercial).
     *
     * @param array<string,mixed> $terms
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    public static function effective(array $terms, array $overrides): array
    {
        $t = self::terms($terms);
        $o = is_array($overrides['terms'] ?? null) ? self::terms($overrides['terms'] + ['discount_pct' => null]) : null;
        if ($o === null) {
            return $t;
        }
        if (isset($overrides['terms']['discount_pct']) && is_numeric($overrides['terms']['discount_pct'])) {
            $t['discount_pct'] = $o['discount_pct'];
            $t['discount_label'] = $o['discount_label'] !== '' ? $o['discount_label'] : $t['discount_label'];
        }
        foreach ($o['entitlements'] as $k => $e) {
            $t['entitlements'][$k] = $e;
        }
        if ($o['users'] !== null) {
            $t['users'] = $o['users'];
        }
        return $t;
    }

    /** « Jusqu'à 7 % » à partir du pourcentage (affichage client, jamais calculé côté navigateur). */
    public static function discountLabel(float $pct, string $label = ''): string
    {
        if ($label !== '') {
            return $label;
        }
        return $pct > 0 ? 'Jusqu’à ' . self::pct($pct) . ' %' : '';
    }

    public static function pct(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, ',', ''), '0'), ',');
    }

    /** 12 550 → « 125,50 € » */
    public static function eur(int $cents): string
    {
        $neg = $cents < 0;
        return ($neg ? '−' : '') . number_format(abs($cents) / 100, 2, ',', "\u{202F}") . "\u{00A0}€";
    }
}
