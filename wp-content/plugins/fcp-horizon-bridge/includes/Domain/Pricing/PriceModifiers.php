<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Pricing;

/**
 * Ajustements de la grille, réglés par le gérant dans la Console (onglet Finances) :
 *
 *  - Délai de réservation : une course se réserve au moins `lead` minutes à l'avance (60 par défaut).
 *    La Maison travaille sur réservation : pas d'« immédiat ».
 *  - Dernière minute (option) : si le gérant l'active, une course réservée sous ce délai reste possible,
 *    majorée de `lm_pct` % ; sinon elle est refusée avec une invitation à écrire à la Maison.
 *  - Hautes périodes (Fashion Week, salons, fêtes…) : du … au …, majoration de `pct` % (20 % par défaut).
 *
 * Les majorations s'additionnent sur le prix de la grille, arrondi à l'euro.
 */
final class PriceModifiers
{
    private const OPTION = 'fcp_price_rules';

    /** @return array{lead:int,lm_on:bool,lm_pct:float,periods:array<int,array{name:string,from:string,to:string,pct:float}>} */
    public static function rules(): array
    {
        $r = function_exists('get_option') ? get_option(self::OPTION) : [];
        $r = is_array($r) ? $r : [];
        return [
            'lead'    => max(0, min(1440, (int) ($r['lead'] ?? 60))),
            'lm_on'   => (bool) ($r['lm_on'] ?? false),
            'lm_pct'  => isset($r['lm_pct']) ? (float) $r['lm_pct'] : 30.0,
            'periods' => array_values(array_filter(is_array($r['periods'] ?? null) ? $r['periods'] : [], 'is_array')),
        ];
    }

    /** @param array<string,mixed> $in */
    public static function save(array $in): array
    {
        $pct = static fn ($v, float $def): float => is_numeric($v) && (float) $v >= 0 && (float) $v <= 300 ? round((float) $v, 1) : $def;
        $periods = [];
        foreach (array_slice(is_array($in['periods'] ?? null) ? $in['periods'] : [], 0, 60) as $p) {
            $from = (string) ($p['from'] ?? '');
            $to = (string) ($p['to'] ?? '');
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
                continue;
            }
            if ($to < $from) {
                [$from, $to] = [$to, $from];
            }
            $name = trim(mb_substr(sanitize_text_field((string) ($p['name'] ?? '')), 0, 60));
            $periods[] = ['name' => $name !== '' ? $name : 'Haute période', 'from' => $from, 'to' => $to, 'pct' => $pct($p['pct'] ?? 20, 20.0)];
        }
        usort($periods, static fn ($a, $b) => strcmp($a['from'], $b['from']));
        update_option(self::OPTION, [
            'lead'    => max(0, min(1440, (int) ($in['lead'] ?? 60))),
            'lm_on'   => !empty($in['lm_on']),
            'lm_pct'  => $pct($in['lm_pct'] ?? 30, 30.0),
            'periods' => $periods,
        ], false);
        return self::rules();
    }

    /** Minutes entre maintenant (heure de Paris) et la prise en charge ; null si date ou heure inconnue. */
    public static function minutesUntil(string $date, string $time, ?int $now = null): ?int
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}/', $time)) {
            return null;
        }
        $tz = function_exists('wp_timezone') ? wp_timezone() : new \DateTimeZone('Europe/Paris');
        try {
            $at = new \DateTimeImmutable($date . ' ' . substr($time, 0, 5), $tz);
        } catch (\Throwable $e) {
            return null;
        }
        return (int) floor(($at->getTimestamp() - ($now ?? time())) / 60);
    }

    /**
     * Ajustements qui s'appliquent à une prise en charge.
     *
     * @return array{pct:float,lines:array<int,string>,late:bool,refused:bool,minutes:?int}
     */
    public static function for(string $date, string $time, ?int $now = null, bool $en = false): array
    {
        $R = self::rules();
        $pct = 0.0;
        $lines = [];
        $mins = self::minutesUntil($date, $time, $now);
        $late = $mins !== null && $mins < $R['lead'];
        $refused = $late && !$R['lm_on'];
        if ($late && $R['lm_on'] && $R['lm_pct'] > 0) {
            $pct += $R['lm_pct'];
            $lines[] = ($en ? 'Last-minute booking +' : 'Réservation de dernière minute +') . self::fmt($R['lm_pct']) . ' %';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            foreach ($R['periods'] as $p) {
                if ($date >= $p['from'] && $date <= $p['to'] && $p['pct'] > 0) {
                    $pct += $p['pct'];
                    $lines[] = $p['name'] . ($en ? ' · peak period +' : ' · haute période +') . self::fmt($p['pct']) . ' %';
                    break; // une seule période à la fois
                }
            }
        }
        return ['pct' => $pct, 'lines' => $lines, 'late' => $late, 'refused' => $refused, 'minutes' => $mins];
    }

    /**
     * @param array{amount:int,label:string,tier:string,km:int,lines:array<int,string>}|null $quote
     * @param array{pct:float,lines:array<int,string>} $mod
     * @return array<string,mixed>|null
     */
    public static function apply(?array $quote, array $mod): ?array
    {
        if ($quote === null || $mod['pct'] <= 0) {
            return $quote;
        }
        $quote['base_amount'] = $quote['amount'];
        $quote['amount'] = (int) round($quote['amount'] * (1 + $mod['pct'] / 100));
        $quote['lines'] = array_merge($quote['lines'] ?? [], $mod['lines']);
        $quote['surcharge'] = $mod['lines'];
        return $quote;
    }

    /** Message affiché quand une course est demandée trop tard (option dernière minute coupée). */
    public static function leadMessage(bool $en = false): string
    {
        $lead = self::rules()['lead'];
        $h = $lead >= 60 && $lead % 60 === 0 ? ($lead / 60) . ($en ? ' hour' . ($lead > 60 ? 's' : '') : ' heure' . ($lead > 60 ? 's' : '')) : $lead . ' min';
        return $en
            ? 'Our chauffeurs are booked at least ' . $h . ' in advance. For an earlier departure, please write to the Maison on WhatsApp: we will see what we can do.'
            : 'Nos chauffeurs se réservent au moins ' . $h . ' à l’avance. Pour un départ plus proche, écrivez à la Maison sur WhatsApp : nous verrons ce qui est possible.';
    }

    private static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
    }
}
