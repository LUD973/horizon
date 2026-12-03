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
    private const VERSION = '1';

    public function register(): void
    {
        add_action('admin_init', [$this, 'ensure']);
        // Les rôles Console arrivent directement sur la Console après connexion.
        add_filter('login_redirect', [$this, 'redirect'], 10, 3);
    }

    public function ensure(): void
    {
        $admin = get_role('administrator');
        if ($admin) {
            foreach ([BackOffice::CAP, self::MANAGE, self::DISPATCH, self::CREATE] as $cap) {
                if (!$admin->has_cap($cap)) {
                    $admin->add_cap($cap);
                }
            }
        }
        if (get_option('fcp_console_roles') === self::VERSION) {
            return;
        }
        remove_role('fcp_dispatcher');
        remove_role('fcp_assistant');
        add_role('fcp_dispatcher', 'Dispatcher FCP', ['read' => true, BackOffice::CAP => true, self::DISPATCH => true, self::CREATE => true]);
        add_role('fcp_assistant', 'Assistante FCP', ['read' => true, BackOffice::CAP => true, self::CREATE => true]);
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
        if (current_user_can(self::DISPATCH)) {
            return 'Dispatcher';
        }
        return 'Assistante';
    }

    /** @return array<string,bool> droits transmis à l'interface (l'API vérifie à nouveau). */
    public static function rights(): array
    {
        return [
            'manage'   => current_user_can(self::MANAGE),
            'dispatch' => current_user_can(self::DISPATCH),
            'create'   => current_user_can(self::CREATE),
        ];
    }

    /** Statuts qu'un rôle non gérant peut appliquer. */
    public static function canSetStatus(string $to): bool
    {
        if (current_user_can(self::MANAGE)) {
            return true;
        }
        if ($to === 'mission' && current_user_can(self::DISPATCH)) {
            return true;
        }
        return in_array($to, ['qualified', 'quote_draft', 'quote_sent'], true);
    }
}
