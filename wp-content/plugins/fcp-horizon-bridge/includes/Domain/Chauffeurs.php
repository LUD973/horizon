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

    /** @return array<int,array{id:string,name:string,phone:string,vehicle:string,energy:string,plate:string,lang:string,active:bool,key:string,dossier:array<string,mixed>}> */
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

    /** @return array{id:string,name:string,phone:string,vehicle:string,energy:string,plate:string,lang:string,active:bool,key:string,dossier:array<string,mixed>}|null */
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
        $olds = [];
        foreach (self::all() as $old) {
            $keys[$old['id']] = $old['key'];
            $olds[$old['id']] = $old;
        }
        $out = [];
        foreach ($list as $c) {
            $c = is_array($c) ? $c : [];
            $id = (string) ($c['id'] ?? '');
            // Le tableau des chauffeurs n'envoie que les champs de base : le dossier existant est conservé.
            if ($id !== '' && isset($olds[$id]) && !isset($c['dossier'])) {
                $c['dossier'] = $olds[$id]['dossier'];
            }
            if ($id !== '' && isset($olds[$id]) && !isset($c['source'])) {
                $c['source'] = $olds[$id]['source'];
            }
            // Parrain, charte et étape (candidat) ne viennent jamais du tableau : on garde ceux enregistrés.
            if ($id !== '' && isset($olds[$id])) {
                foreach (['sponsor', 'charter', 'stage', 'applied'] as $f) {
                    $c[$f] = $olds[$id][$f];
                }
                foreach (['checklist', 'quality', 'fleet', 'year', 'tier'] as $f) {
                    if (!isset($c[$f])) {
                        $c[$f] = $olds[$id][$f];
                    }
                }
                // Activer un candidat depuis le tableau le fait entrer dans l'équipe.
                if (!empty($c['active']) && $olds[$id]['stage'] === 'candidate') {
                    $c['stage'] = '';
                }
            }
            // Les photos de profil ne passent jamais par le tableau : on garde celles enregistrées.
            $c['photo'] = $id !== '' && isset($olds[$id]) ? $olds[$id]['photo'] : '';
            $c['photo_pending'] = $id !== '' && isset($olds[$id]) ? $olds[$id]['photo_pending'] : '';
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

    /** Ajoute un chauffeur (partenaire confirmé par la Maison). @param array<string,mixed> $c @return array<string,mixed>|null */
    public static function add(array $c): ?array
    {
        $c['id'] = '';
        $c['key'] = '';
        $new = self::clean($c);
        if ($new === null) {
            return null;
        }
        $all = self::all();
        $all[] = $new;
        update_option(self::OPTION, array_slice($all, 0, 200), false);
        return $new;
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
            'email'   => is_email(trim((string) ($c['email'] ?? ''))) ? strtolower(trim((string) $c['email'])) : '',
            'source'  => in_array($c['source'] ?? '', ['team', 'partner'], true) ? (string) $c['source'] : 'team',
            'vehicle' => trim(mb_substr(wp_strip_all_tags((string) ($c['vehicle'] ?? '')), 0, 60)),
            'energy'  => isset(\FCP\Horizon\Domain\Carbon::ENERGIES[(string) ($c['energy'] ?? '')]) ? (string) $c['energy'] : '',
            // Gamme du véhicule (Confort, Business, First, Van) : décide quelles courses lui sont proposées.
            // Vide : devinée d'après le modèle (VehicleRange::of).
            'tier'    => isset(VehicleRange::LABELS[(string) ($c['tier'] ?? '')]) ? (string) $c['tier'] : '',
            // Année de première immatriculation (carte grise) : fixe la part du chauffeur et les gammes acceptées.
            // Gestionnaire de flotte auquel le chauffeur est rattaché (Fleets), vide pour un chauffeur indépendant.
            'fleet'   => preg_replace('/[^a-z0-9]/', '', strtolower((string) ($c['fleet'] ?? ''))) ?? '',
            'year'    => is_numeric($c['year'] ?? null) && (int) $c['year'] >= 1990 && (int) $c['year'] <= (int) gmdate('Y') + 1 ? (int) $c['year'] : 0,
            'plate'   => strtoupper(trim(mb_substr(preg_replace('/[^A-Za-z0-9\- ]/', '', (string) ($c['plate'] ?? '')) ?? '', 0, 16))),
            'lang'    => \FCP\Horizon\Application\Translator::lang((string) ($c['lang'] ?? 'fr')),
            'active'  => !isset($c['active']) || (bool) $c['active'],
            'key'     => preg_match('/^[a-f0-9]{16}$/', (string) ($c['key'] ?? '')) ? (string) $c['key'] : bin2hex(random_bytes(8)),
            'dossier' => DriverDossier::clean($c['dossier'] ?? []),
            'photo'   => preg_match('/^[A-Za-z0-9-]+\.jpg$/', (string) ($c['photo'] ?? '')) ? (string) $c['photo'] : '',
            'photo_pending' => preg_match('/^[A-Za-z0-9-]+\.jpg$/', (string) ($c['photo_pending'] ?? '')) ? (string) $c['photo_pending'] : '',
            // Candidat arrivé par l'invitation d'un collègue : inactif tant que la Maison n'a pas validé son dossier.
            'stage'   => ($c['stage'] ?? '') === 'candidate' ? 'candidate' : '',
            'sponsor' => preg_replace('/[^a-z0-9]/', '', strtolower((string) ($c['sponsor'] ?? ''))) ?? '',
            'charter' => DriverCharter::mark($c['charter'] ?? null),
            // Check-list avant mission : activée par défaut ; la Maison peut la retirer chauffeur par chauffeur.
            'checklist' => !isset($c['checklist']) || (bool) $c['checklist'],
            // Suivi qualité visible dans l'application du chauffeur ; masquable au cas par cas (la Maison continue d'évaluer).
            'quality' => !isset($c['quality']) || (bool) $c['quality'],
            'applied' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($c['applied'] ?? '')) ? (string) $c['applied'] : '',
        ];
    }

    /** Met à jour le dossier d'un chauffeur. @param array<string,mixed> $dossier */
    public static function saveDossier(string $id, array $dossier): ?array
    {
        $list = self::all();
        $found = null;
        foreach ($list as &$c) {
            if ($c['id'] === $id) {
                // Les fichiers et rappels ne viennent jamais du formulaire : on garde ceux enregistrés.
                $old = $c['dossier']['docs'] ?? [];
                $in = is_array($dossier['docs'] ?? null) ? $dossier['docs'] : [];
                foreach ($old as $k => $o) {
                    $n = is_array($in[$k] ?? null) ? $in[$k] : [];
                    foreach (['file', 'pending', 'pending_expires', 'sent_at'] as $f) {
                        $n[$f] = $o[$f] ?? '';
                    }
                    $n['alerted'] = ($n['expires'] ?? '') === ($o['expires'] ?? '') ? ($o['alerted'] ?? []) : [];
                    $in[$k] = $n;
                }
                $dossier['docs'] = $in;
                $dossier += ['evtc' => $c['dossier']['evtc'] ?? '']; // page de Console plus ancienne : numéro conservé
                $c['dossier'] = DriverDossier::clean($dossier);
                $found = $c;
            }
        }
        unset($c);
        if ($found === null) {
            return null;
        }
        update_option(self::OPTION, $list, false);
        return $found;
    }

    /**
     * Photo de profil : « pending » (proposée par le chauffeur, en attente de validation par la Maison)
     * ou « photo » (validée, montrée aux clients). Les anciens fichiers sont supprimés.
     */
    public static function setPhoto(string $id, string $field, string $file): ?array
    {
        $list = self::all();
        $found = null;
        foreach ($list as &$c) {
            if ($c['id'] === $id) {
                $old = $c[$field] ?? '';
                if ($old !== '' && $old !== $file) {
                    \FCP\Horizon\Application\ArrivalPhoto::delete($old, 'drivers');
                }
                $c[$field] = $file;
                $found = $c;
            }
        }
        unset($c);
        if ($found === null) {
            return null;
        }
        update_option(self::OPTION, $list, false);
        return $found;
    }

    /** Langue choisie par le chauffeur dans son application (interface et messagerie traduite). */
    public static function setLang(string $id, string $lang): ?array
    {
        $list = self::all();
        $found = null;
        foreach ($list as &$c) {
            if ($c['id'] === $id) {
                $c['lang'] = \FCP\Horizon\Application\Translator::lang($lang);
                $found = $c;
            }
        }
        unset($c);
        if ($found !== null) {
            update_option(self::OPTION, $list, false);
        }
        return $found;
    }

    /** Valide la photo proposée : elle remplace la photo actuelle. */
    public static function approvePhoto(string $id): ?array
    {
        $c = self::find($id);
        if ($c === null || $c['photo_pending'] === '') {
            return null;
        }
        $p = $c['photo_pending'];
        self::setPhoto($id, 'photo', $p);
        $list = self::all();
        foreach ($list as &$x) {
            if ($x['id'] === $id) {
                $x['photo_pending'] = '';
            }
        }
        unset($x);
        update_option(self::OPTION, $list, false);
        return self::find($id);
    }

    /**
     * Met à jour une pièce du dossier (envoi du chauffeur, validation de la Maison, rappels).
     * @param callable(array<string,mixed>):array<string,mixed> $fn reçoit et rend l'entrée de la pièce
     */
    public static function updateDoc(string $id, string $doc, callable $fn): ?array
    {
        if (!isset(DriverDossier::DOCS[$doc])) {
            return null;
        }
        $list = self::all();
        $found = null;
        foreach ($list as &$c) {
            if ($c['id'] === $id) {
                $dz = $c['dossier'] ?? DriverDossier::clean([]);
                $dz['docs'][$doc] = $fn($dz['docs'][$doc] ?? ['ok' => false, 'expires' => '']);
                $c['dossier'] = DriverDossier::clean($dz);
                $found = $c;
            }
        }
        unset($c);
        if ($found === null) {
            return null;
        }
        update_option(self::OPTION, $list, false);
        return $found;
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

    /** Modifie un chauffeur précis (charte, validation, etc.) sans passer par le tableau. */
    public static function patch(string $id, callable $fn): ?array
    {
        $raw = get_option(self::OPTION, []);
        $found = null;
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $c) {
            $c = self::clean(is_array($c) ? $c : []);
            if ($c === null) {
                continue;
            }
            if ($c['id'] === $id) {
                $c = self::clean($fn($c) + ['id' => $id, 'key' => $c['key']]);
                $found = $c;
            }
            if ($c !== null) {
                $out[] = $c;
            }
        }
        if ($found !== null) {
            update_option(self::OPTION, $out, false);
        }
        return $found;
    }

    /** Retire un chauffeur de la liste (suppression de compte). */
    public static function remove(string $id): ?array
    {
        $gone = null;
        $out = [];
        foreach (self::all() as $c) {
            if ($c['id'] === $id) {
                $gone = $c;
                continue;
            }
            $out[] = $c;
        }
        if ($gone !== null) {
            update_option(self::OPTION, $out, false);
        }
        return $gone;
    }
}
