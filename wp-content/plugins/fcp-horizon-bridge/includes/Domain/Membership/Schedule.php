<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

use DateTimeImmutable;

/**
 * Calendrier d'attribution des droits d'une adhésion.
 *
 *  - Droit annuel : attribué au début de chaque année d'adhésion, valable jusqu'à la fin de cette année.
 *  - Droit mensuel : attribué chaque mois d'adhésion ; s'il est cumulable, il reste utilisable
 *    pendant le nombre de mois de report prévu (3 par défaut), sinon jusqu'à la fin du mois.
 *  - Clé d'idempotence par adhésion, droit et période : relancer la tâche ne double jamais un droit.
 */
final class Schedule
{
    /**
     * Attributions dues à la date $today (période en cours uniquement).
     *
     * @param array<string,mixed> $terms  conditions effectives (Catalog::terms)
     * @return array<int,array{kind:string,qty:float,start:string,end:string,expires:string,key:string}>
     */
    public static function due(string $membershipId, array $terms, DateTimeImmutable $started, DateTimeImmutable $today, ?DateTimeImmutable $validUntil = null): array
    {
        if ($today < $started || ($validUntil !== null && $today > $validUntil)) {
            return [];
        }
        $out = [];
        $carry = (int) ($terms['carry_over_months'] ?? 3);
        $years = self::monthsBetween($started, $today) / 12;
        $yStart = $started->modify('+' . (int) floor($years) . ' years');
        $yEnd = $yStart->modify('+1 year -1 day');
        $mStart = $started->modify('+' . self::monthsBetween($started, $today) . ' months');
        $mEnd = $mStart->modify('+1 month -1 day');
        foreach ($terms['entitlements'] ?? [] as $kind => $e) {
            if ($e['per'] === 'year') {
                [$s, $en, $x] = [$yStart, $yEnd, $yEnd];
            } else {
                $x = $e['carry'] ? $mStart->modify('+' . ($carry + 1) . ' months -1 day') : $mEnd;
                [$s, $en] = [$mStart, $mEnd];
            }
            if ($validUntil !== null && $x > $validUntil) {
                $x = $validUntil;
            }
            if ($en > $x) {
                $en = $x;
            }
            $out[] = [
                'kind'    => (string) $kind,
                'qty'     => (float) $e['qty'],
                'start'   => $s->format('Y-m-d'),
                'end'     => $en->format('Y-m-d'),
                'expires' => $x->format('Y-m-d'),
                'key'     => 'grant:' . $membershipId . ':' . $kind . ':' . $s->format('Y-m-d'),
            ];
        }
        if (($terms['welcome_upgrade'] ?? 0) > 0) {
            $out[] = [
                'kind'    => 'welcome_upgrade',
                'qty'     => (float) $terms['welcome_upgrade'],
                'start'   => $started->format('Y-m-d'),
                'end'     => $started->format('Y-m-d'),
                'expires' => ($validUntil ?? $started->modify('+1 year -1 day'))->format('Y-m-d'),
                'key'     => 'grant:' . $membershipId . ':welcome_upgrade',
            ];
        }
        return $out;
    }

    /** Nombre de mois entiers écoulés depuis $from (jour du mois respecté). */
    public static function monthsBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        $m = ((int) $to->format('Y') - (int) $from->format('Y')) * 12 + ((int) $to->format('n') - (int) $from->format('n'));
        if ((int) $to->format('j') < (int) $from->format('j')) {
            $m--;
        }
        return max(0, $m);
    }
}
