<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Admin\BackOffice;

/**
 * Rôles de la Console.
 *  - Gérant (administrateur) : tout, dont confirmer, refuser, clôturer, paiements, chauffeurs.
 *  - Dispatcher : crée des courses, affecte les chauffeurs, suit les statuts du jour J.
 *  - Assistante : crée des courses et prépare les demandes (qualifier, préparer le tarif).
 * Les courses créées par un dispatcher ou une assistante attendent la validation du gérant.
 */
final class Roles
{
    public const MANAGE   = 'fcp_manage';     // gérant
    public const DISPATCH = 'fcp_dispatch';   // affecter, statuts jour J
    public const CREATE   = 'fcp_create';     // créer une course
    public const VALIDATE = 'fcp_validate';   // confirmer, refuser, clôturer sans validation du gérant
    public const DRIVERS  = 'fcp_drivers';    // fiches chauffeurs, documents, photos
    public const FINANCE  = 'fcp_finance';    // montants, finances, paiements, récapitulatifs chauffeurs
    private const VERSION = '4';

    /**
     * Ce que le gérant peut accorder à chaque membre, case par case.
     * Onglets « voir » + actions. Équipe et Atelier restent réservés au gérant.
     */
    public const PERMS = [
        'fcp_view_today'    => ['Voir', 'Aujourd’hui'],
        'fcp_view_planning' => ['Voir', 'Planning'],
        'fcp_view_map'      => ['Voir', 'Carte'],
        'fcp_view_list'     => ['Voir', 'Réservations'],
        'fcp_view_drivers'  => ['Voir', 'Chauffeurs'],
        'fcp_view_clients'  => ['Voir', 'Clients'],
        'fcp_view_concierge' => ['Voir', 'Conciergerie (projets sur mesure des clients)'],
        'fcp_view_partners' => ['Voir', 'Partenaires (comptes, fournisseurs, suivi de la relation)'],
        self::CREATE        => ['Agir', 'Créer des courses et des comptes clients'],
        self::DISPATCH      => ['Agir', 'Affecter les chauffeurs et suivre le jour J'],
        self::VALIDATE      => ['Agir', 'Confirmer et refuser les courses sans votre validation'],
        self::DRIVERS       => ['Agir', 'Gérer les chauffeurs et leurs documents'],
        self::FINANCE       => ['Agir', 'Voir les montants, finances, paiements et récapitulatifs chauffeurs'],
    ];

    /** Onglets de la Console et la case qui les ouvre. */
    public const TABS = [
        'today' => 'fcp_view_today', 'week' => 'fcp_view_planning', 'map' => 'fcp_view_map', 'list' => 'fcp_view_list', 'drivers' => 'fcp_view_drivers', 'clients' => 'fcp_view_clients', 'concierge' => 'fcp_view_concierge', 'partners' => 'fcp_view_partners', 'classeur' => self::DRIVERS,
        'finance' => self::FINANCE, 'selfbill' => self::FINANCE, 'pay' => self::FINANCE, 'releves' => self::FINANCE, 'devis' => self::FINANCE,
    ];

    /** Rôles proposés au départ (le gérant peut les modifier et en créer d'autres). */
    public const DEFAULT_PROFILES = [
        ['id' => 'assistante', 'name' => 'Assistante', 'perms' => ['fcp_view_today', 'fcp_view_planning', 'fcp_view_list', 'fcp_view_drivers', 'fcp_view_clients', 'fcp_view_concierge', 'fcp_view_partners', self::CREATE]],
        ['id' => 'dispatcher', 'name' => 'Dispatcher', 'perms' => ['fcp_view_today', 'fcp_view_planning', 'fcp_view_map', 'fcp_view_list', 'fcp_view_drivers', 'fcp_view_clients', self::CREATE, self::DISPATCH]],
    ];

    public function register(): void
    {
        add_action('init', [$this, 'ensure']);
        // Les rôles Console arrivent directement sur la Console après connexion.
        add_filter('login_redirect', [$this, 'redirect'], 10, 3);
    }

    public function ensure(): void
    {
        $admin = get_role('administrator');
        if ($admin) {
            foreach (array_merge([BackOffice::CAP, self::MANAGE], array_keys(self::PERMS)) as $cap) {
                if (!$admin->has_cap($cap)) {
                    $admin->add_cap($cap);
                }
            }
        }
        // Une fois : l'Assistante (profil enregistré par le gérant) reçoit le suivi des partenaires.
        if (get_option('fcp_profiles_partners') !== '1') {
            $saved = get_option('fcp_team_profiles');
            if (is_array($saved)) {
                foreach ($saved as &$p) {
                    if (($p['id'] ?? '') === 'assistante' && !in_array('fcp_view_partners', (array) ($p['perms'] ?? []), true)) {
                        $p['perms'][] = 'fcp_view_partners';
                        foreach (get_users(['meta_key' => 'fcp_profile', 'meta_value' => 'assistante', 'fields' => 'all']) as $u) {
                            $u->add_cap('fcp_view_partners', true);
                        }
                    }
                }
                unset($p);
                update_option('fcp_team_profiles', $saved, false);
            }
            update_option('fcp_profiles_partners', '1', false);
        }
        if (get_option('fcp_console_roles') === self::VERSION) {
            return;
        }
        remove_role('fcp_dispatcher');
        remove_role('fcp_assistant');
        remove_role('fcp_team');
        $views = array_fill_keys(['fcp_view_today', 'fcp_view_planning', 'fcp_view_map', 'fcp_view_list', 'fcp_view_drivers', 'fcp_view_clients', 'fcp_view_concierge'], true);
        add_role('fcp_dispatcher', 'Dispatcher FCP', ['read' => true, BackOffice::CAP => true, self::DISPATCH => true, self::CREATE => true] + $views);
        add_role('fcp_assistant', 'Assistante FCP', ['read' => true, BackOffice::CAP => true, self::CREATE => true] + $views);
        // Membres dont le gérant choisit les droits case par case (droits posés sur la personne).
        add_role('fcp_team', 'Équipe FCP', ['read' => true, BackOffice::CAP => true]);
        update_option('fcp_console_roles', self::VERSION, false);
    }

    /** @param mixed $user */
    public function redirect(string $to, string $requested, $user): string
    {
        if ($user instanceof \WP_User && !user_can($user, self::MANAGE) && user_can($user, BackOffice::CAP)) {
            return admin_url('admin.php?page=' . ConsolePage::SLUG);
        }
        return $to;
    }

    /** Rôle affiché dans la Console. */
    public static function label(): string
    {
        if (current_user_can(self::MANAGE)) {
            return 'Gérant';
        }
        $name = (string) get_user_meta(get_current_user_id(), 'fcp_profile_name', true);
        if ($name !== '') {
            return $name;
        }
        if (current_user_can(self::DISPATCH)) {
            return 'Dispatcher';
        }
        return 'Assistante';
    }

    /** @return array<string,bool> droits transmis à l'interface (l'API vérifie à nouveau). */
    public static function rights(): array
    {
        $tabs = [];
        foreach (self::TABS as $tab => $cap) {
            if (current_user_can($cap)) {
                $tabs[] = $tab;
            }
        }
        return [
            'manage'   => current_user_can(self::MANAGE),
            'dispatch' => current_user_can(self::DISPATCH),
            'create'   => current_user_can(self::CREATE),
            'validate' => current_user_can(self::VALIDATE),
            'drivers'  => current_user_can(self::DRIVERS),
            'finance'  => current_user_can(self::FINANCE),
            'tabs'     => $tabs,
        ];
    }

    /** Statuts qu'un rôle non gérant peut appliquer. */
    public static function canSetStatus(string $to): bool
    {
        if (current_user_can(self::MANAGE) || current_user_can(self::VALIDATE)) {
            return true;
        }
        if ($to === 'mission' && current_user_can(self::DISPATCH)) {
            return true;
        }
        return in_array($to, ['qualified', 'quote_draft', 'quote_sent'], true);
    }
}
