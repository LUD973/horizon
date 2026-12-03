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

    /** @return array<int,array{id:string,name:string,phone:string,vehicle:string,plate:string,lang:string,active:bool,key:string}> */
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

    /** @return array{id:string,name:string,phone:string,vehicle:string,plate:string,lang:string,active:bool,key:string}|null */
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
        $keys = [];
        foreach (self::all() as $old) {
            $keys[$old['id']] = $old['key'];
        }
        $out = [];
        foreach ($list as $c) {
            $c = is_array($c) ? $c : [];
            $id = (string) ($c['id'] ?? '');
            // La clé de l'application n'est jamais envoyée par l'interface : on garde l'existante,
            // sauf demande explicite de nouveau lien (l'ancien lien cesse alors de fonctionner).
            $c['key'] = ($id !== '' && isset($keys[$id]) && empty($c['new_link'])) ? $keys[$id] : '';
            $c = self::clean($c);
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
            'lang'    => \FCP\Horizon\Application\Translator::lang((string) ($c['lang'] ?? 'fr')),
            'active'  => !isset($c['active']) || (bool) $c['active'],
            'key'     => preg_match('/^[a-f0-9]{16}$/', (string) ($c['key'] ?? '')) ? (string) $c['key'] : bin2hex(random_bytes(8)),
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
