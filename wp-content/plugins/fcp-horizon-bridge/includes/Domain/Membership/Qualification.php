<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

use DateTimeImmutable;

/**
 * Accès au statut Silver : N courses payantes, réalisées et intégralement réglées
 * sur une période glissante (6 et 6 mois, réglables dans la formule Silver).
 *
 * Ne comptent pas : courses annulées, remboursées (même en partie), non réglées,
 * offertes, ou réglées par un droit inclus dans un abonnement.
 */
final class Qualification
{
    /** Paliers de notification (3e, 5e, 6e course). */
    public const NOTIFY_AT = [3, 5, 6];

    /**
     * La course compte-t-elle ? Renvoie [bool, raison].
     *
     * @param array{status:string, paid_cents:int, refunded_cents:int, amount_cents:int, included:bool, payment_status:string} $r
     * @return array{0:bool,1:string}
     */
    public static function counts(array $r): array
    {
        if ($r['status'] !== 'closed') {
            return [false, 'Course non réalisée'];
        }
        if ($r['included']) {
            return [false, 'Course incluse dans un abonnement'];
        }
        if ($r['refunded_cents'] > 0 || in_array($r['payment_status'], ['refunded', 'partially_refunded'], true)) {
            return [false, 'Course remboursée'];
        }
        if (in_array($r['payment_status'], ['offered', 'cancelled'], true) || $r['amount_cents'] <= 0) {
            return [false, 'Course non payante'];
        }
        if ($r['payment_status'] !== 'paid' || $r['paid_cents'] < $r['amount_cents']) {
            return [false, 'Course non intégralement réglée'];
        }
        return [true, ''];
    }

    /**
     * Progression vers Silver.
     *
     * @param array<int,array{service_date:string,counted:bool}> $rides
     * @return array{done:int,needed:int,remaining:int,qualified:bool,next_drop:?string,window_start:string}
     */
    public static function progress(array $rides, DateTimeImmutable $today, int $needed = 6, int $windowMonths = 6): array
    {
        $start = $today->modify('-' . $windowMonths . ' months')->format('Y-m-d');
        $dates = [];
        foreach ($rides as $r) {
            if ($r['counted'] && $r['service_date'] > $start && $r['service_date'] <= $today->format('Y-m-d')) {
                $dates[] = $r['service_date'];
            }
        }
        sort($dates);
        $done = count($dates);
        $next = $dates !== [] && $done < $needed
            ? (new DateTimeImmutable($dates[0]))->modify('+' . $windowMonths . ' months')->format('Y-m-d')
            : null;
        return [
            'done'         => min($done, $needed),
            'needed'       => $needed,
            'remaining'    => max(0, $needed - $done),
            'qualified'    => $done >= $needed,
            'next_drop'    => $next,
            'window_start' => $start,
        ];
    }

    /** Message de progression affiché au client. */
    public static function message(int $done, int $needed): string
    {
        $left = max(0, $needed - $done);
        if ($left === 0) {
            return 'Bienvenue parmi les membres Silver de la Maison.';
        }
        return 'Plus que ' . $left . ' course' . ($left > 1 ? 's' : '') . ' pour accéder gratuitement à vos privilèges Silver.';
    }

    /** Notification due quand on passe à $done (3e, 5e, 6e course), sinon null. */
    public static function notification(int $before, int $after, int $needed = 6): ?string
    {
        foreach (self::NOTIFY_AT as $n) {
            $n = $n === 6 ? $needed : $n;
            if ($before < $n && $after >= $n) {
                if ($n >= $needed) {
                    return 'Vous êtes désormais membre Silver de French Class Prestige. Votre carte vous attend dans Mon espace.';
                }
                return 'Plus que ' . ($needed - $n) . ' course' . ($needed - $n > 1 ? 's' : '') . ' pour devenir membre Silver de la Maison.';
            }
        }
        return null;
    }
}
