<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Règles de l'entreprise pour un collaborateur : gammes, plafond, droits inclus,
 * surclassements, validation préalable. L'administrateur les règle ; le serveur les applique.
 */
final class CorporatePolicy
{
    /** Valeurs par défaut selon le rôle de compte existant (account_members.role). */
    public static function defaults(string $accountRole): array
    {
        $role = match ($accountRole) {
            'admin' => 'company_admin',
            'travel_manager', 'assistant' => 'travel_manager',
            'accounting' => 'accounting',
            default => 'authorized',
        };
        $full = in_array($role, ['company_admin', 'travel_manager'], true);
        return [
            'membership_role'   => $role,
            'can_book'          => $role !== 'accounting',
            'can_use_included'  => $full,
            'can_use_upgrades'  => $full,
            'needs_approval'    => false,
            'allowed_ranges'    => $full ? ['c', 'e', 's', 'v'] : ['c', 'e'],
            'monthly_cap_cents' => null,
            'cost_center'       => null,
        ];
    }

    /**
     * @param array<string,mixed> $p           autorisations du collaborateur
     * @param int                 $spentCents  dépenses du collaborateur ce mois
     * @return array{allowed:bool,approval:bool,reason:string}
     */
    public static function check(array $p, string $range, int $amountCents, int $spentCents, bool $usesIncluded, bool $usesUpgrade): array
    {
        if (empty($p['can_book'])) {
            return ['allowed' => false, 'approval' => false, 'reason' => 'Votre entreprise ne vous permet pas de réserver.'];
        }
        if (!in_array($range, (array) ($p['allowed_ranges'] ?? []), true)) {
            return ['allowed' => false, 'approval' => false, 'reason' => 'Cette gamme n’est pas autorisée par votre entreprise.'];
        }
        if ($usesIncluded && empty($p['can_use_included'])) {
            return ['allowed' => false, 'approval' => false, 'reason' => 'Les prestations incluses sont réservées aux personnes désignées par votre entreprise.'];
        }
        if ($usesUpgrade && empty($p['can_use_upgrades'])) {
            return ['allowed' => false, 'approval' => false, 'reason' => 'Les surclassements sont réservés aux personnes désignées par votre entreprise.'];
        }
        $cap = $p['monthly_cap_cents'] ?? null;
        $over = $cap !== null && $spentCents + $amountCents > (int) $cap;
        $approval = !empty($p['needs_approval']) || $over;
        return ['allowed' => true, 'approval' => $approval, 'reason' => $over ? 'Plafond mensuel dépassé : la réservation attend la validation de votre entreprise.' : ($approval ? 'La réservation attend la validation de votre entreprise.' : '')];
    }
}
