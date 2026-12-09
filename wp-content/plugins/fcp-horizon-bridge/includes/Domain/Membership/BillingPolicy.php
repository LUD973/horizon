<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

use DateTimeImmutable;

/**
 * Suivi des mensualités et conséquences d'un retard de paiement.
 *
 *   à jour → retard (droits actifs, relances) → pause des droits inclus → suspension.
 * Une course déjà confirmée n'est jamais remise en cause par un retard.
 */
final class BillingPolicy
{
    public const STATES = [
        'none'      => 'Sans mensualité',
        'ok'        => 'À jour',
        'late'      => 'Paiement en retard',
        'paused'    => 'Droits inclus en pause',
        'suspended' => 'Abonnement suspendu',
    ];

    public const BILLING_STATUS = [
        'scheduled' => 'Prévue',
        'paid'      => 'Payée',
        'failed'    => 'Échouée',
        'refunded'  => 'Remboursée',
        'offered'   => 'Offerte',
        'cancelled' => 'Annulée',
    ];

    /**
     * État de paiement à partir des mensualités.
     *
     * @param array<int,array{status:string,period_start:string}> $rows
     * @param array{pause_after_days:int,suspend_after_days:int} $s
     */
    public static function state(array $rows, DateTimeImmutable $today, array $s, bool $hasPrice): string
    {
        if (!$hasPrice) {
            return 'none';
        }
        $oldestUnpaid = null;
        foreach ($rows as $r) {
            if (in_array($r['status'], ['failed', 'scheduled'], true) && $r['period_start'] <= $today->format('Y-m-d')) {
                if ($oldestUnpaid === null || $r['period_start'] < $oldestUnpaid) {
                    $oldestUnpaid = $r['period_start'];
                }
            }
        }
        if ($oldestUnpaid === null) {
            return 'ok';
        }
        $days = (int) (new DateTimeImmutable($oldestUnpaid))->diff($today)->format('%a');
        if ($days >= $s['suspend_after_days']) {
            return 'suspended';
        }
        if ($days >= $s['pause_after_days']) {
            return 'paused';
        }
        return $days > 0 ? 'late' : 'ok';
    }

    /**
     * Mensualités à prévoir : de la date de début jusqu'à $until, une par mois.
     *
     * @return array<int,array{start:string,end:string}>
     */
    public static function periods(DateTimeImmutable $start, DateTimeImmutable $until): array
    {
        $out = [];
        for ($i = 0; $i < 120; $i++) {
            $s = $start->modify('+' . $i . ' months');
            if ($s > $until) {
                break;
            }
            $out[] = ['start' => $s->format('Y-m-d'), 'end' => $s->modify('+1 month -1 day')->format('Y-m-d')];
        }
        return $out;
    }

    /**
     * Montant restant dû en cas de résiliation avant la fin de l'engagement (proposition :
     * les mensualités restantes de l'année d'engagement, sauf décision du gérant).
     */
    public static function remainingCommitment(int $monthlyCents, int $commitmentMonths, int $monthsPaid): int
    {
        return max(0, $commitmentMonths - $monthsPaid) * max(0, $monthlyCents);
    }
}
