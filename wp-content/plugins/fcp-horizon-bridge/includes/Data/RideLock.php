<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

use FCP\Horizon\Support\Logger;

/**
 * Une course, un seul chauffeur.
 *
 * Le champ flexible_json est relu puis réécrit en entier par plusieurs écrans. Deux garanties, posées par la base
 * elle-même (la ligne n'est modifiée que si les conditions sont encore vraies au moment de l'écriture) :
 *  - take() : prendre, confier ou rendre une course ne réussit que si personne ne l'a prise entre-temps ;
 *  - keep() : toute autre écriture (message, statut, Greeter…) garde l'attribution en cours, même si elle
 *    travaillait sur une copie un peu ancienne.
 */
final class RideLock
{
    public const TABLE = 'enquiry_details';
    private const HOLDER = ['dispatch', 'open'];

    /** Qui tient la course, sous forme de filtres. @param array<string,mixed> $flex @return array<string,string> */
    public static function guard(array $flex): array
    {
        $eq = static fn ($v): string => is_scalar($v) && (string) $v !== '' ? 'eq.' . $v : 'is.null';
        $d = is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : [];
        $o = is_array($flex['open'] ?? null) ? $flex['open'] : [];
        $c = is_array($o['claim'] ?? null) ? $o['claim'] : [];
        return [
            'flexible_json->dispatch->>driver_id' => $eq($d['driver_id'] ?? null),
            'flexible_json->open->>state'         => $eq($o['state'] ?? null),
            'flexible_json->open->claim->>at'     => $eq($c['at'] ?? null),
        ];
    }

    /**
     * Change l'attribution. Faux si elle a changé depuis la lecture : rien n'est alors écrit.
     *
     * @param array<string,mixed> $before contenu lu
     * @param array<string,mixed> $after  contenu à écrire
     */
    public static function take(SupabaseGateway $db, string $id, array $before, array $after): bool
    {
        $row = ['id' => 'eq.' . $id, 'select' => 'id'];
        $patch = ['flexible_json' => $after === [] ? (object) [] : $after];
        try {
            return $db->updateReturning(self::TABLE, $row + self::guard($before), $patch) !== [];
        } catch (SupabaseException $e) {
            if ($e->getCode() !== 400) {
                throw $e;
            }
            // Filtre refusé par la base : on compare nous-mêmes, comme avant, plutôt que de bloquer les réservations.
            Logger::error('Filtre de protection refusé : contrôle par relecture', []);
            $now = $db->select(self::TABLE, ['id' => 'eq.' . $id, 'select' => 'flexible_json', 'limit' => '1']);
            $cur = is_array($now[0]['flexible_json'] ?? null) ? $now[0]['flexible_json'] : [];
            return self::guard($cur) === self::guard($before) && $db->updateReturning(self::TABLE, $row, $patch) !== [];
        }
    }

    /** Écriture ordinaire : l'attribution enregistrée en base l'emporte toujours. @param array<string,string> $filters @param array<string,mixed> $patch */
    public static function keep(SupabaseGateway $db, array $filters, array $patch): bool
    {
        $flex = $patch['flexible_json'];
        for ($i = 0; $i < 5; $i++) {
            if ($db->updateReturning(self::TABLE, $filters + ['select' => 'id'] + self::guard($flex), ['flexible_json' => $flex === [] ? (object) [] : $flex] + $patch) !== []) {
                return true;
            }
            $now = $db->select(self::TABLE, $filters + ['select' => 'flexible_json', 'limit' => '1']);
            if ($now === []) {
                return true; // la course n'existe plus : rien à protéger
            }
            $cur = is_array($now[0]['flexible_json'] ?? null) ? $now[0]['flexible_json'] : [];
            foreach (self::HOLDER as $k) {
                if (array_key_exists($k, $cur)) {
                    $flex[$k] = $cur[$k];
                } else {
                    unset($flex[$k]);
                }
            }
        }
        Logger::error('Écriture de course abandonnée : attribution en cours de changement', []);
        throw new SupabaseException('Course modifiée au même instant. Réessayez.');
    }
}
