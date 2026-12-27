<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Gestionnaires de flotte : une société qui met plusieurs chauffeurs et véhicules au service de la Maison.
 * Stockés dans l'option « fcp_fleets » (V1, comme l'annuaire des chauffeurs). Un chauffeur est rattaché
 * à une flotte par son champ « fleet ». Le gestionnaire a son espace par lien personnel : il voit ses
 * chauffeurs et leurs courses, dépose les pièces de sa société et propose de nouveaux chauffeurs,
 * que la Maison valide. Il ne choisit jamais qui conduit un client : la Maison affecte chauffeur par chauffeur.
 */
final class Fleets
{
    public const OPTION = 'fcp_fleets';
    public const VAT = ['assujetti' => 'Assujettie à la TVA', 'franchise' => 'Franchise en base (pas de TVA)'];
    /** Pièces de la société, rangées dans le Classeur (partenaire « fleet-<id> »). [catégorie, obligatoire] */
    public const DOCS = [['kbis', true], ['vtc_registry', true], ['fleet_insurance', true], ['insurance', true], ['urssaf', true], ['contract', false]];

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $f) {
            if (is_array($f) && ($c = self::clean($f)) !== null) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        if ($id === '') {
            return null;
        }
        foreach (self::all() as $f) {
            if ($f['id'] === $id) {
                return $f;
            }
        }
        return null;
    }

    /**
     * Enregistre la liste envoyée par la Console. La clé du lien n'est jamais envoyée : on garde l'existante,
     * sauf demande de nouveau lien.
     *
     * @param array<int,mixed> $list
     * @return array<int,array<string,mixed>>
     */
    public static function saveAll(array $list): array
    {
        $olds = [];
        foreach (self::all() as $o) {
            $olds[$o['id']] = $o;
        }
        $out = [];
        foreach ($list as $f) {
            $f = is_array($f) ? $f : [];
            $id = (string) ($f['id'] ?? '');
            $old = $olds[$id] ?? null;
            $f['key'] = $old !== null && empty($f['new_link']) ? $old['key'] : '';
            $f['created'] = $old['created'] ?? '';
            if (($c = self::clean($f)) !== null) {
                $out[] = $c;
            }
        }
        update_option(self::OPTION, array_slice($out, 0, 100), false);
        return $out;
    }

    /** @param array<string,mixed> $f @return array<string,mixed>|null */
    public static function clean(array $f): ?array
    {
        $t = static fn (string $k, int $n): string => trim(mb_substr(wp_strip_all_tags((string) ($f[$k] ?? '')), 0, $n));
        $name = $t('name', 100);
        if ($name === '') {
            return null;
        }
        $id = preg_replace('/[^a-z0-9]/', '', strtolower((string) ($f['id'] ?? ''))) ?: 'f' . substr(md5($name . microtime()), 0, 9);
        $email = trim((string) ($f['email'] ?? ''));
        return [
            'id'      => substr($id, 0, 16),
            'name'    => $name,
            'siret'   => substr(preg_replace('/\D/', '', (string) ($f['siret'] ?? '')) ?? '', 0, 14),
            'evtc'    => DriverDossier::evtc($f['evtc'] ?? ''),
            'address' => $t('address', 200),
            'vat'     => isset(self::VAT[(string) ($f['vat'] ?? '')]) ? (string) $f['vat'] : '',
            'vat_no'  => strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', (string) ($f['vat_no'] ?? '')) ?? '', 0, 16)),
            'contact' => $t('contact', 80),
            'phone'   => trim(mb_substr(preg_replace('/[^0-9+ ]/', '', (string) ($f['phone'] ?? '')) ?? '', 0, 24)),
            'email'   => is_email($email) ? strtolower($email) : '',
            'active'  => !isset($f['active']) || (bool) $f['active'],
            'key'     => preg_match('/^[a-f0-9]{16}$/', (string) ($f['key'] ?? '')) ? (string) $f['key'] : bin2hex(random_bytes(8)),
            'created' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($f['created'] ?? '')) ? (string) $f['created'] : wp_date('Y-m-d'),
        ];
    }

    public static function secret(): string
    {
        return wp_salt('auth') . '|fcp-fleet';
    }

    /** @param array<string,mixed> $f */
    public static function sign(array $f): string
    {
        return substr(hash_hmac('sha256', 'fleet|' . $f['id'] . '|' . $f['key'], self::secret()), 0, 32);
    }

    /** Lien personnel de l'espace gestionnaire. @param array<string,mixed> $f */
    public static function link(array $f): string
    {
        return home_url('/flotte/?f=' . rawurlencode((string) $f['id']) . '&k=' . self::sign($f));
    }

    /** Flotte active dont le lien est valide. @return array<string,mixed>|null */
    public static function fromLink(string $id, string $k): ?array
    {
        $f = self::find($id);
        return $f !== null && $f['active'] && $k !== '' && hash_equals(self::sign($f), $k) ? $f : null;
    }

    /** Identifiant du gestionnaire dans le Classeur. */
    public static function vaultId(string $id): string
    {
        return 'fleet-' . $id;
    }

    /** @return array<int,array<string,mixed>> chauffeurs rattachés à la flotte (candidats compris) */
    public static function drivers(string $id): array
    {
        return array_values(array_filter(Chauffeurs::all(), static fn (array $c): bool => ($c['fleet'] ?? '') === $id));
    }
}
