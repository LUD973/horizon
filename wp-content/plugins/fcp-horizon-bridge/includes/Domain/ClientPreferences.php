<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Préférences à bord et dates qui comptent, saisies par le client dans
 * « Mon espace ». Logique pure : normalisation (liste blanche) et résumé
 * lisible transmis à la Maison avec chaque demande.
 */
final class ClientPreferences
{
    /** Préférences proposées : clé => [libellé, [valeur => option]]. */
    public const CHOICES = [
        'temperature' => ['Température', ['19' => '19 °C', '20' => '20 °C', '21' => '21 °C', '22' => '22 °C']],
        'ambiance'    => ['Ambiance', ['silence' => 'Silence', 'conversation' => 'Conversation', 'douce' => 'Musique douce', 'jazz' => 'Jazz']],
        'water'       => ['Eau à bord', ['plate' => 'Plate', 'petillante' => 'Pétillante', 'aucune' => 'Aucune']],
        'language'    => ['Langue du chauffeur', ['fr' => 'Français', 'en' => 'English', 'pt' => 'Português', 'es' => 'Español']],
        'door'        => ['Ouverture de porte', ['toujours' => 'Oui, toujours', 'hotel' => 'Seulement à l’hôtel', 'non' => 'Non merci']],
        'press'       => ['Presse à bord', ['figaro' => 'Le Figaro', 'echos' => 'Les Échos', 'ft' => 'Financial Times', 'aucune' => 'Aucune']],
        // Gamme habituelle : seule proposée à la réservation, les autres restent à un geste (« Voir les autres gammes »).
        'range'       => ['Gamme de véhicule', ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van · Classe V']],
    ];

    /** « Mes envies » : centres d'intérêt qui orientent la Sélection de la Maison. */
    public const ENVIES = [
        'gastronomie' => 'Gastronomie', 'culture' => 'Culture et musées', 'bienetre' => 'Bien-être', 'shopping' => 'Shopping',
        'nuit' => 'Vie nocturne', 'nature' => 'Nature et châteaux', 'famille' => 'En famille', 'sport' => 'Sport',
    ];
    /** Voyages et séjours (avec les agences partenaires). */
    public const VOYAGES = ['weekend' => 'Week-ends en France', 'etranger' => 'Séjours à l’étranger', 'surmesure' => 'Voyages sur mesure', 'croisiere' => 'Croisières'];
    public const MOMENTS = ['soir' => 'Soirée', 'journee' => 'Journée', 'weekend' => 'Week-end'];
    public const BUDGETS = ['1' => '€', '2' => '€€', '3' => '€€€'];

    private const NOTE_MAX = 300;
    private const DATES_MAX = 6;
    private const LABEL_MAX = 40;

    /**
     * @param mixed $raw
     * @return array<string,string>
     */
    public static function normalize(mixed $raw): array
    {
        $raw = is_array($raw) ? $raw : [];
        $out = [];
        foreach (self::CHOICES as $key => [, $choices]) {
            $v = is_scalar($raw[$key] ?? null) ? (string) $raw[$key] : '';
            if (isset($choices[$v])) {
                $out[$key] = $v;
            }
        }
        $note = self::clean($raw['note'] ?? '', self::NOTE_MAX);
        if ($note !== '') {
            $out['note'] = $note;
        }
        // Chauffeur préféré : proposé en premier pour chaque course (identifiant interne, vérifié à l'enregistrement).
        $driver = is_scalar($raw['driver'] ?? null) ? preg_replace('/[^a-z0-9]/', '', strtolower((string) $raw['driver'])) : '';
        if ($driver !== '' && strlen($driver) <= 16) {
            $out['driver'] = $driver;
        }
        $places = self::normalizePlaces($raw['places'] ?? []);
        if ($places !== []) {
            $out['places'] = $places;
        }
        // La Sélection de la Maison : envies, suggestions affichées ou non, position approximative acceptée ou non, voyages déclarés.
        $list = static function (mixed $v, array $allowed): array {
            return array_values(array_unique(array_filter(array_map('strval', is_array($v) ? $v : []), static fn (string $x): bool => isset($allowed[$x]))));
        };
        foreach (['envies' => self::ENVIES, 'voyages' => self::VOYAGES, 'moments' => self::MOMENTS] as $k => $allowed) {
            $l = $list($raw[$k] ?? [], $allowed);
            if ($l !== []) {
                $out[$k] = $l;
            }
        }
        $b = is_scalar($raw['budget'] ?? null) ? (string) $raw['budget'] : '';
        if (isset(self::BUDGETS[$b])) {
            $out['budget'] = $b;
        }
        if (($raw['suggest'] ?? '') === 'off') {
            $out['suggest'] = 'off';
        }
        if (($raw['here'] ?? '') === 'on') {
            $out['here'] = 'on';
        }
        $trips = self::normalizeTrips($raw['trips'] ?? []);
        if ($trips !== []) {
            $out['trips'] = $trips;
        }
        return $out;
    }

    /**
     * « Mes voyages » : destinations que le client indique lui-même, même sans réservation chez la Maison.
     * Les voyages terminés depuis plus de 2 jours sont retirés.
     *
     * @param mixed $raw
     * @return array<int,array{place:string,from:string,to:string}>
     */
    public static function normalizeTrips(mixed $raw): array
    {
        $out = [];
        $limit = gmdate('Y-m-d', time() - 2 * 86400);
        foreach (is_array($raw) ? $raw : [] as $t) {
            if (!is_array($t)) {
                continue;
            }
            $place = self::clean($t['place'] ?? '', 60);
            $from = is_scalar($t['from'] ?? null) ? (string) $t['from'] : '';
            $to = is_scalar($t['to'] ?? null) ? (string) $t['to'] : '';
            if (mb_strlen($place) < 2 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
                continue;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $to < $from) {
                $to = $from;
            }
            if ($to < $limit) {
                continue;
            }
            $out[] = ['place' => $place, 'from' => $from, 'to' => $to];
            if (count($out) >= 6) {
                break;
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($a['from'], $b['from']));
        return $out;
    }

    /**
     * Adresses favorites (Maison, Bureau, hôtel habituel…), proposées en un geste à la réservation.
     *
     * @param mixed $raw
     * @return array<int,array{label:string,address:string}>
     */
    public static function normalizePlaces(mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $p) {
            if (!is_array($p)) {
                continue;
            }
            $label = self::clean($p['label'] ?? '', 30);
            $address = self::clean($p['address'] ?? '', 160);
            if ($label === '' || mb_strlen($address) < 3) {
                continue;
            }
            $out[] = ['label' => $label, 'address' => $address];
            if (count($out) >= 8) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param mixed $raw
     * @return array<int,array{label:string,date:string}>
     */
    public static function normalizeDates(mixed $raw): array
    {
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $d) {
            if (!is_array($d)) {
                continue;
            }
            $label = self::clean($d['label'] ?? '', self::LABEL_MAX);
            $date = is_scalar($d['date'] ?? null) ? (string) $d['date'] : '';
            if ($label === '' || !preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $date)) {
                continue;
            }
            $out[] = ['label' => $label, 'date' => $date];
            if (count($out) >= self::DATES_MAX) {
                break;
            }
        }
        return $out;
    }

    /**
     * Résumé d'une ligne pour la Maison et le chauffeur.
     *
     * @param array<string,string>                      $prefs
     * @param array<int,array{label:string,date:string}> $dates
     */
    /** @return array<int,string> préférences lisibles, une par ligne (fiche mission du chauffeur) */
    public static function lines(array $prefs): array
    {
        $out = [];
        foreach (self::CHOICES as $key => [$title, $choices]) {
            if (isset($prefs[$key], $choices[$prefs[$key]])) {
                $out[] = $title . ' : ' . $choices[$prefs[$key]];
            }
        }
        if (($prefs['note'] ?? '') !== '') {
            $out[] = '« ' . $prefs['note'] . ' »';
        }
        return $out;
    }

    public static function describe(array $prefs, array $dates = []): string
    {
        $parts = [];
        foreach (self::CHOICES as $key => [$title, $choices]) {
            if (isset($prefs[$key], $choices[$prefs[$key]])) {
                $parts[] = $title . ' : ' . $choices[$prefs[$key]];
            }
        }
        if (($prefs['note'] ?? '') !== '') {
            $parts[] = '« ' . $prefs['note'] . ' »';
        }
        $line = $parts === [] ? '' : 'Préférences du client : ' . implode(' · ', $parts) . '.';
        if ($dates !== []) {
            $d = array_map(static fn (array $x): string => $x['label'] . ' (' . substr($x['date'], 3, 2) . '/' . substr($x['date'], 0, 2) . ')', $dates);
            $line .= ($line !== '' ? ' ' : '') . 'Dates qui comptent : ' . implode(', ', $d) . '.';
        }
        return $line;
    }

    private static function clean(mixed $v, int $max): string
    {
        if (!is_scalar($v)) {
            return '';
        }
        $v = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $v)) ?? '');
        return mb_substr($v, 0, $max);
    }
}
