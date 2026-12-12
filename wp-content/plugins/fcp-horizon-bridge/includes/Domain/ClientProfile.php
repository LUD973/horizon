<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Ce que la Maison sait d'un client et qu'il ne voit jamais : étiquettes, attentions personnelles,
 * note interne, anniversaire, échéance d'un statut fixé à la main, et l'historique de chaque changement.
 *
 * Gardé dans WordPress (option fcp_cprof_<md5(clé)>) : la clé est « c:<contact> » pour un client
 * ou « o:<organisation> » pour une société. Aucune migration de base nécessaire.
 */
final class ClientProfile
{
    /** Attentions que l'équipe coche ou décoche, une à une, sur la fiche. */
    public const OPTIONS = [
        'greeter'    => 'Greeter offert à CDG et Orly',
        'wait_ext'   => 'Attente prolongée (30 min)',
        'pref_driver' => 'Toujours son chauffeur préféré',
        'child_seat' => 'Siège enfant toujours prévu',
        'discretion' => 'Discrétion absolue',
        'deferred'   => 'Règlement en fin de mois',
        'welcome'    => 'Attention à bord (fleurs, champagne…)',
    ];

    /** Statuts d'une société (Corporate). Ceux d'un particulier restent dans contacts.client_tier. */
    public const ORG_TIERS = ['' => 'Aucun', 'access' => 'Access', 'business' => 'Business', 'executive' => 'Executive', 'signature' => 'Signature', 'bespoke' => 'Bespoke'];

    /** Attentions que le client voit dans Mon espace (les autres sont des consignes internes : discrétion, règlement). */
    public const CLIENT_FACING = [
        'greeter'     => ['Greeter offert à Roissy-CDG et Orly', 'Complimentary Greeter at Roissy-CDG and Orly'],
        'wait_ext'    => ['Attente prolongée offerte (30 min)', 'Extended complimentary waiting time (30 min)'],
        'pref_driver' => ['Votre chauffeur attitré, dès qu’il est disponible', 'Your own chauffeur, whenever available'],
        'child_seat'  => ['Siège enfant toujours prévu', 'Child seat always on board'],
        'welcome'     => ['Une attention vous attend à bord', 'A small gift awaits you on board'],
        'deferred'    => ['Règlement en fin de mois', 'Settlement at the end of the month'],
    ];

    public const TAGS_MAX = 12;
    public const TAG_MAX = 30;
    public const NOTE_MAX = 1500;
    public const HISTORY_MAX = 60;

    public static function key(string $kind, string $id): string
    {
        return 'fcp_cprof_' . md5(($kind === 'o' ? 'o:' : 'c:') . $id);
    }

    /** @return array{tags:array<int,string>,options:array<string,bool>,note:string,birthday:string,until:string,tier:string,history:array<int,array{at:string,by:string,txt:string}>} */
    public static function empty(): array
    {
        return ['tags' => [], 'options' => [], 'note' => '', 'birthday' => '', 'until' => '', 'tier' => '', 'seen' => '', 'civ' => '', 'demo' => false, 'history' => []];
    }

    /**
     * @param mixed $raw
     * @return array{tags:array<int,string>,options:array<string,bool>,note:string,birthday:string,until:string,tier:string,history:array<int,array{at:string,by:string,txt:string}>}
     */
    public static function normalize(mixed $raw): array
    {
        $p = self::empty();
        if (!is_array($raw)) {
            return $p;
        }
        $p['tags'] = self::tags($raw['tags'] ?? []);
        foreach (self::OPTIONS as $k => $_) {
            if (!empty($raw['options'][$k])) {
                $p['options'][$k] = true;
            }
        }
        $p['note'] = self::text($raw['note'] ?? '', self::NOTE_MAX);
        $b = is_string($raw['birthday'] ?? null) ? $raw['birthday'] : '';
        $p['birthday'] = preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $b) ? $b : '';
        $u = is_string($raw['until'] ?? null) ? $raw['until'] : '';
        $p['until'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $u) ? $u : '';
        $t = is_string($raw['tier'] ?? null) ? $raw['tier'] : '';
        $p['tier'] = isset(self::ORG_TIERS[$t]) ? $t : '';
        $seen = is_string($raw['seen'] ?? null) ? $raw['seen'] : '';
        $p['seen'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $seen) ? $seen : '';
        $p['civ'] = FounderLetter::civ($raw['civ'] ?? '');
        $p['demo'] = !empty($raw['demo']);
        foreach (is_array($raw['history'] ?? null) ? $raw['history'] : [] as $h) {
            if (is_array($h) && is_string($h['txt'] ?? null) && $h['txt'] !== '') {
                $p['history'][] = ['at' => (string) ($h['at'] ?? ''), 'by' => self::text($h['by'] ?? '', 60), 'txt' => self::text($h['txt'], 200)];
            }
        }
        $p['history'] = array_slice($p['history'], 0, self::HISTORY_MAX);
        return $p;
    }

    /** @return array<int,string> */
    public static function tags(mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $t) {
            $t = self::text($t, self::TAG_MAX);
            if ($t === '') {
                continue;
            }
            foreach ($out as $o) {
                if (mb_strtolower($o) === mb_strtolower($t)) {
                    continue 2;
                }
            }
            $out[] = $t;
            if (count($out) >= self::TAGS_MAX) {
                break;
            }
        }
        return $out;
    }

    /**
     * Applique une modification et écrit dans l'historique ce qui a changé, en clair.
     *
     * @param array<string,mixed> $before profil normalisé
     * @param array<string,mixed> $in     champs envoyés (seuls ceux présents sont modifiés)
     * @return array<string,mixed>
     */
    public static function apply(array $before, array $in, string $by, string $at): array
    {
        $p = self::normalize($before);
        $lines = [];
        if (array_key_exists('tags', $in)) {
            $new = self::tags($in['tags']);
            $low = static fn (array $l): array => array_map('mb_strtolower', $l);
            foreach ($new as $t) {
                if (!in_array(mb_strtolower($t), $low($p['tags']), true)) {
                    $lines[] = 'Étiquette « ' . $t . ' » ajoutée';
                }
            }
            foreach ($p['tags'] as $t) {
                if (!in_array(mb_strtolower($t), $low($new), true)) {
                    $lines[] = 'Étiquette « ' . $t . ' » retirée';
                }
            }
            if ($low($new) !== $low($p['tags'])) {
                $p['tags'] = $new;
            }
        }
        if (is_array($in['options'] ?? null)) {
            foreach ($in['options'] as $k => $on) {
                if (!isset(self::OPTIONS[$k])) {
                    continue;
                }
                $was = !empty($p['options'][$k]);
                if ((bool) $on && !$was) {
                    $p['options'][$k] = true;
                    $lines[] = 'Attention « ' . self::OPTIONS[$k] . ' » activée';
                } elseif (!$on && $was) {
                    unset($p['options'][$k]);
                    $lines[] = 'Attention « ' . self::OPTIONS[$k] . ' » retirée';
                }
            }
        }
        if (array_key_exists('note', $in)) {
            $n = self::text($in['note'], self::NOTE_MAX);
            if ($n !== $p['note']) {
                $lines[] = 'Note interne mise à jour';
                $p['note'] = $n;
            }
        }
        if (array_key_exists('birthday', $in)) {
            $b = self::normalize(['birthday' => $in['birthday']])['birthday'];
            if ($b !== $p['birthday']) {
                $lines[] = $b !== '' ? 'Anniversaire : ' . self::dayMonth($b) : 'Anniversaire retiré';
                $p['birthday'] = $b;
            }
        }
        if (array_key_exists('demo', $in) && (bool) $in['demo'] !== $p['demo']) {
            $p['demo'] = (bool) $in['demo'];
            $lines[] = $p['demo'] ? 'Compte de démonstration activé (adresses de la Maison visibles)' : 'Compte de démonstration retiré';
        }
        if (array_key_exists('civ', $in)) {
            $c = FounderLetter::civ($in['civ']);
            if ($c !== $p['civ']) {
                $lines[] = $c !== '' ? 'Civilité : ' . FounderLetter::CIVS[$c][0] : 'Civilité retirée';
                $p['civ'] = $c;
            }
        }
        if (array_key_exists('until', $in)) {
            $u = self::normalize(['until' => $in['until']])['until'];
            if ($u !== $p['until']) {
                $lines[] = $u !== '' ? 'Statut garanti jusqu’au ' . self::frDate($u) : 'Échéance du statut retirée';
                $p['until'] = $u;
            }
        }
        if (array_key_exists('tier', $in)) {
            $t = self::normalize(['tier' => $in['tier']])['tier'];
            if ($t !== $p['tier']) {
                $lines[] = 'Statut ' . self::ORG_TIERS[$p['tier']] . ' → ' . self::ORG_TIERS[$t];
                $p['tier'] = $t;
            }
        }
        foreach (array_reverse($lines) as $l) {
            array_unshift($p['history'], ['at' => $at, 'by' => $by, 'txt' => $l]);
        }
        $p['history'] = array_slice($p['history'], 0, self::HISTORY_MAX);
        return $p;
    }

    /** Ligne d'historique ajoutée à la main (statut d'un particulier, modifié ailleurs). */
    public static function log(array $p, string $txt, string $by, string $at): array
    {
        $p = self::normalize($p);
        array_unshift($p['history'], ['at' => $at, 'by' => $by, 'txt' => self::text($txt, 200)]);
        $p['history'] = array_slice($p['history'], 0, self::HISTORY_MAX);
        return $p;
    }

    /** @return array<int,string> libellés des attentions actives (fiche, réservation, chauffeur) */
    public static function optionLines(array $p): array
    {
        $out = [];
        foreach (self::OPTIONS as $k => $label) {
            if (!empty($p['options'][$k])) {
                $out[] = $label;
            }
        }
        return $out;
    }

    /** @return array<int,string> attentions visibles du client, dans sa langue */
    public static function clientPerks(array $p, bool $en = false): array
    {
        $out = [];
        foreach (self::CLIENT_FACING as $k => $l) {
            if (!empty($p['options'][$k])) {
                $out[] = $l[$en ? 1 : 0];
            }
        }
        return $out;
    }

    /**
     * Compte préparé par la Maison et jamais ouvert : une recommandation peut encore s'y rattacher.
     * Un client qui s'est déjà connecté ou a déjà voyagé avec la Maison n'est pas « apporté » par un autre.
     */
    public static function isPreparedGuest(array $p, int $rides, bool $alreadyReferred): bool
    {
        return !$alreadyReferred && ($p['seen'] ?? '') === '' && $rides === 0;
    }

    /** Jours avant le prochain anniversaire (0 = aujourd'hui), ou null. */
    public static function daysUntil(string $mmdd, string $today): ?int
    {
        if (!preg_match('/^(\d{2})-(\d{2})$/', $mmdd, $m) || !preg_match('/^(\d{4})-\d{2}-\d{2}$/', $today, $y)) {
            return null;
        }
        $t = (int) strtotime($today . ' 12:00:00 UTC');
        foreach ([(int) $y[1], (int) $y[1] + 1] as $year) {
            if (!checkdate((int) $m[1], (int) $m[2], $year)) {
                continue;
            }
            $d = (int) strtotime(sprintf('%04d-%s-%s 12:00:00 UTC', $year, $m[1], $m[2]));
            if ($d >= $t) {
                return (int) round(($d - $t) / 86400);
            }
        }
        return null;
    }

    public static function dayMonth(string $mmdd): string
    {
        static $m = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        if (!preg_match('/^(\d{2})-(\d{2})$/', $mmdd, $x)) {
            return '';
        }
        return ltrim($x[2], '0') . ' ' . $m[(int) $x[1] - 1];
    }

    public static function frDate(string $iso): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $x) ? $x[3] . '/' . $x[2] . '/' . $x[1] : $iso;
    }

    private static function text(mixed $v, int $max): string
    {
        $v = is_scalar($v) ? (string) $v : '';
        $v = trim((string) preg_replace('/\s+/u', ' ', strip_tags($v)));
        return mb_substr($v, 0, $max);
    }
}
