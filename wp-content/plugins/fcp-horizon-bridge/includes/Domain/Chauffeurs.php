<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Annuaire des chauffeurs (V1) : stocké dans l'option WordPress « fcp_chauffeurs ».
 * Aucune table Supabase pour l'instant : quand la plateforme complète arrivera,
 * cette liste migrera vers une vraie table sans changer l'interface.
 */
final class Chauffeurs
{
    public const OPTION = 'fcp_chauffeurs';

    /** @return array<int,array{id:string,name:string,phone:string,vehicle:string,plate:string,active:bool}> */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $c) {
            $c = self::clean(is_array($c) ? $c : []);
            if ($c !== null) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /** @return array{id:string,name:string,phone:string,vehicle:string,plate:string,active:bool}|null */
    public static function find(string $id): ?array
    {
        foreach (self::all() as $c) {
            if ($c['id'] === $id) {
                return $c;
            }
        }
        return null;
    }

    /** @param array<int,mixed> $list @return array<int,array<string,mixed>> */
    public static function saveAll(array $list): array
    {
        $out = [];
        foreach ($list as $c) {
            $c = self::clean(is_array($c) ? $c : []);
            if ($c !== null) {
                $out[] = $c;
            }
        }
        update_option(self::OPTION, array_slice($out, 0, 200), false);
        return $out;
    }

    /** @param array<string,mixed> $c */
    public static function clean(array $c): ?array
    {
        $name = trim(mb_substr(wp_strip_all_tags((string) ($c['name'] ?? '')), 0, 80));
        if ($name === '') {
            return null;
        }
        $id = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($c['id'] ?? ''))) ?: substr(md5($name . microtime()), 0, 10);
        return [
            'id'      => substr($id, 0, 16),
            'name'    => $name,
            'phone'   => trim(mb_substr(preg_replace('/[^0-9+ ]/', '', (string) ($c['phone'] ?? '')) ?? '', 0, 24)),
            'vehicle' => trim(mb_substr(wp_strip_all_tags((string) ($c['vehicle'] ?? '')), 0, 60)),
            'plate'   => strtoupper(trim(mb_substr(preg_replace('/[^A-Za-z0-9\- ]/', '', (string) ($c['plate'] ?? '')) ?? '', 0, 16))),
            'active'  => !isset($c['active']) || (bool) $c['active'],
        ];
    }

    /** Numéro au format wa.me (chiffres, 0X français → 33X). */
    public static function waDigits(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone) ?? '';
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 10 && $d[0] === '0') {
            $d = '33' . substr($d, 1);
        }
        return $d;
    }
}
