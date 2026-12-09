<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * Économies du membre, en séparant ce qui est vraiment économisé (remises)
 * de la VALEUR des prestations incluses et des surclassements.
 */
final class Savings
{
    /**
     * @param array<int,array{kind:string,status:string,saving_cents:int,public_value_cents:int,occurred_on:string}> $usages
     * @return array{month:array<string,int>,since:array<string,int>}
     */
    public static function summary(array $usages, string $month): array
    {
        $z = ['discount' => 0, 'included' => 0, 'upgrade' => 0, 'partner' => 0, 'discount_count' => 0, 'included_count' => 0, 'upgrade_count' => 0, 'total' => 0];
        $out = ['month' => $z, 'since' => $z];
        foreach ($usages as $u) {
            if ($u['status'] !== 'realized') {
                continue;
            }
            $k = $u['kind'];
            if (!in_array($k, ['discount', 'included', 'upgrade', 'partner'], true)) {
                continue;
            }
            foreach (str_starts_with((string) $u['occurred_on'], $month) ? ['month', 'since'] : ['since'] as $p) {
                if ($k === 'partner') {
                    $out[$p]['partner']++;
                    continue;
                }
                $v = (int) $u['saving_cents'];
                $out[$p][$k] += $v;
                $out[$p][$k . '_count']++;
                $out[$p]['total'] += $v;
            }
        }
        return $out;
    }
}
