<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Profil d'une entreprise inscrite sur le site : ses besoins de déplacement et son budget.
 * Recueilli à l'inscription (département principal) puis sur l'écran « Profil de votre entreprise »
 * de Mon espace ; stocké dans organizations.profile (jsonb) et lu dans la Console.
 * Toutes les réponses sont des choix fermés : rien de libre n'est enregistré, hors « Autre ».
 */
final class CompanyProfile
{
    public const DEPARTMENTS = [
        'direction'      => 'Direction générale',
        'administration' => 'Administration',
        'sales'          => 'Commercial',
        'marketing'      => 'Marketing',
        'communication'  => 'Communication',
        'hr'             => 'Ressources humaines',
        'purchasing'     => 'Achats',
        'other'          => 'Autre',
    ];

    public const EMPLOYEES = ['1-10' => '1 à 10', '11-50' => '11 à 50', '51-250' => '51 à 250', '250+' => 'Plus de 250'];

    /** Collaborateurs qui prennent régulièrement un taxi ou un VTC. */
    public const REGULAR = ['1-5' => '1 à 5', '6-20' => '6 à 20', '20+' => 'Plus de 20'];

    public const TRIPS = ['<5' => 'Moins de 5', '5-20' => '5 à 20', '20-50' => '20 à 50', '50+' => 'Plus de 50'];

    public const NEEDS = [
        'airports' => 'Aéroports et gares',
        'city'     => 'Rendez-vous dans Paris',
        'hourly'   => 'Mise à disposition',
        'roadshow' => 'Roadshows',
        'seminar'  => 'Séminaires',
        'events'   => 'Événements',
    ];

    public const PROVIDERS = [
        'taxi'      => 'Taxi',
        'vtc_app'   => 'Application de VTC',
        'chauffeur' => 'Chauffeur privé ou société de chauffeurs privés',
        'employee'  => 'Chauffeur salarié',
        'agency'    => 'Agence qui sous-traite',
        'none'      => 'Rien de régulier',
    ];

    public const BUDGETS = ['<500' => 'Moins de 500 €', '500-1500' => '500 à 1 500 €', '1500-5000' => '1 500 à 5 000 €', '5000+' => 'Plus de 5 000 €'];

    public static function department(mixed $v): string
    {
        return is_string($v) && isset(self::DEPARTMENTS[$v]) ? $v : '';
    }

    /**
     * Garde uniquement les réponses connues. Le budget reste facultatif.
     * @param array<string,mixed> $in
     * @return array<string,mixed>
     */
    public static function clean(array $in): array
    {
        $one = static fn (string $k, array $list): string => is_string($in[$k] ?? null) && isset($list[$in[$k]]) ? (string) $in[$k] : '';
        $many = static function (string $k, array $list) use ($in): array {
            $v = is_array($in[$k] ?? null) ? $in[$k] : [];
            return array_values(array_unique(array_filter(array_map('strval', $v), static fn (string $x): bool => isset($list[$x]))));
        };
        return array_filter([
            'employees' => $one('employees', self::EMPLOYEES),
            'regular'   => $one('regular', self::REGULAR),
            'trips'     => $one('trips', self::TRIPS),
            'needs'     => $many('needs', self::NEEDS),
            'provider'  => $one('provider', self::PROVIDERS),
            'budget'    => $one('budget', self::BUDGETS),
        ], static fn ($v): bool => $v !== '' && $v !== []);
    }

    /** Profil rempli : les quatre réponses qui dimensionnent le compte (le budget reste facultatif). */
    public static function done(array $p): bool
    {
        return !empty($p['employees']) && !empty($p['regular']) && !empty($p['trips']) && !empty($p['needs']);
    }

    /**
     * Lignes lisibles pour la Console : [libellé, réponse].
     * @return array<int,array{0:string,1:string}>
     */
    public static function lines(array $p): array
    {
        $out = [];
        $add = static function (string $label, string $v) use (&$out): void {
            if ($v !== '') {
                $out[] = [$label, $v];
            }
        };
        $add('Département', self::DEPARTMENTS[(string) ($p['department'] ?? '')] ?? '');
        $add('Collaborateurs', self::EMPLOYEES[(string) ($p['employees'] ?? '')] ?? '');
        $add('Utilisateurs réguliers de taxi ou VTC', self::REGULAR[(string) ($p['regular'] ?? '')] ?? '');
        $add('Trajets par mois', self::TRIPS[(string) ($p['trips'] ?? '')] ?? '');
        $add('Besoins', implode(', ', array_map(static fn (string $k): string => self::NEEDS[$k] ?? $k, is_array($p['needs'] ?? null) ? $p['needs'] : [])));
        $add('Prestataire actuel', self::PROVIDERS[(string) ($p['provider'] ?? '')] ?? '');
        $add('Budget mensuel', self::BUDGETS[(string) ($p['budget'] ?? '')] ?? '');
        $add('Demande reçue', ($p['source'] ?? '') === 'corporate_form' ? 'Formulaire « Ouvrir un compte entreprise » de la page Corporate' : '');
        $add('Facturation souhaitée', ['monthly' => 'Une facture par mois', 'ride' => 'À chaque trajet'][(string) ($p['billing_wish'] ?? '')] ?? '');
        $add('Besoin exprimé', trim((string) ($p['request'] ?? '')));
        return $out;
    }

    /** Listes de choix envoyées à Mon espace pour construire l'écran. @return array<string,array<string,string>> */
    public static function options(): array
    {
        return ['employees' => self::EMPLOYEES, 'regular' => self::REGULAR, 'trips' => self::TRIPS, 'needs' => self::NEEDS, 'provider' => self::PROVIDERS, 'budget' => self::BUDGETS];
    }
}
