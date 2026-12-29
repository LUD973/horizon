<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Visibilité de la Maison dans Google : mise en forme des relevés et règles de décision.
 * Aucune dépendance à WordPress ni à la base : tout est testable hors ligne.
 */
final class Visibility
{
    /** Décisions que le gérant peut prendre ; « done » est réservé à l'application du changement. */
    public const DECISIONS = ['approved', 'refused', 'pending'];

    /**
     * Relevé prêt à afficher, comparé au précédent quand il existe.
     *
     * @param array<string,mixed>      $now
     * @param array<string,mixed>|null $before
     * @return array<string,mixed>
     */
    public static function present(array $now, ?array $before = null): array
    {
        $old = [];
        foreach (self::rows($before['queries'] ?? []) as $q) {
            if (is_numeric($q['position'] ?? null)) {
                $old[self::key($q)] = (float) $q['position'];
            }
        }
        $queries = [];
        foreach (self::rows($now['queries'] ?? []) as $q) {
            $pos = is_numeric($q['position'] ?? null) ? (float) $q['position'] : null;
            $prev = $old[self::key($q)] ?? null;
            $queries[] = [
                'q' => (string) ($q['q'] ?? ''),
                'page' => (string) ($q['page'] ?? ''),
                'position' => $pos === null ? null : (int) round($pos),
                // Places gagnées (positif) ou perdues (négatif) ; null sans point de comparaison.
                'gain' => $pos === null || $prev === null ? null : (int) round($prev - $pos),
            ];
        }
        $countries = [];
        foreach (self::rows($now['countries'] ?? []) as $c) {
            $countries[] = ['name' => (string) ($c['name'] ?? ''), 'impressions' => max(0, (int) ($c['impressions'] ?? 0))];
        }
        usort($countries, static fn (array $a, array $b): int => $b['impressions'] <=> $a['impressions']);

        return [
            'takenOn' => (string) ($now['taken_on'] ?? ''),
            'from' => (string) ($now['period_start'] ?? ''),
            'to' => (string) ($now['period_end'] ?? ''),
            'previousOn' => (string) ($before['taken_on'] ?? ''),
            'clicks' => (int) ($now['clicks'] ?? 0),
            'impressions' => (int) ($now['impressions'] ?? 0),
            'countries' => array_slice($countries, 0, 6),
            'queries' => $queries,
        ];
    }

    /**
     * Demandes reçues par le site sur 30 jours, et sur les 30 jours d'avant.
     *
     * @param array<int,array<string,mixed>> $enquiries
     * @return array{recent:int,before:int}
     */
    public static function countEnquiries(array $enquiries, int $now): array
    {
        $out = ['recent' => 0, 'before' => 0];
        foreach ($enquiries as $e) {
            $t = strtotime((string) ($e['created_at'] ?? ''));
            if ($t === false || $t > $now) {
                continue;
            }
            $age = $now - $t;
            if ($age < 30 * 86400) {
                $out['recent']++;
            } elseif ($age < 60 * 86400) {
                $out['before']++;
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $p @return array<string,string> */
    public static function proposal(array $p): array
    {
        $url = (string) ($p['url'] ?? '');
        return [
            'id' => (string) ($p['id'] ?? ''),
            'title' => (string) ($p['title'] ?? ''),
            'why' => (string) ($p['why'] ?? ''),
            'before' => (string) ($p['before_text'] ?? ''),
            'after' => (string) ($p['after_text'] ?? ''),
            'url' => preg_match('#^https://#i', $url) === 1 ? $url : '',
            'status' => (string) ($p['status'] ?? 'pending'),
        ];
    }

    public static function validId(string $id): bool
    {
        return preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', $id) === 1;
    }

    /** @param array<string,mixed> $q */
    private static function key(array $q): string
    {
        return mb_strtolower(trim((string) ($q['q'] ?? '')));
    }

    /** @param mixed $v @return array<int,array<string,mixed>> */
    private static function rows($v): array
    {
        return is_array($v) ? array_values(array_filter($v, 'is_array')) : [];
    }
}
