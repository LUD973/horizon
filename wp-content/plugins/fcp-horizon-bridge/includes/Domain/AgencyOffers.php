<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Offres des agences de voyages partenaires, mises en avant par la Maison (spécification « Offres des agences
 * partenaires V1 », 17 décembre 2026).
 *
 * Une offre : un voyage vendu par une agence immatriculée (séjour, week-end, croisière, expérience), avec un tarif
 * public et UN tarif membre (Silver, Gold, Signature), un avantage par niveau dont le financeur (agence ou Maison)
 * se décide offre par offre, un ou deux thèmes pour les Inspirations.
 *
 * Règles :
 *  - le gérant relit chaque offre (publier, demander une modification, refuser) ; rien n'est publié sans lui ;
 *  - un interrupteur général (fcp_agency_offers_on, ÉTEINT par défaut) et un interrupteur par offre décident de
 *    ce que voient les clients ; désactiver ne supprime rien et ne touche pas aux demandes déjà reçues ;
 *  - la commission, les financeurs et les notes internes ne sortent jamais vers le client ;
 *  - chaque changement est inscrit au journal de l'offre.
 *
 * Stockage : option WordPress fcp_agency_offers (comme les destinations) — volume du pilote : quelques offres.
 * Cette classe ne fait que du PHP pur, sauf all()/put()/switchOn()/setSwitch() qui lisent et écrivent l'option.
 */
final class AgencyOffers
{
    public const OPTION = 'fcp_agency_offers';
    public const SWITCH = 'fcp_agency_offers_on';

    public const LEVELS = ['silver' => 'Silver', 'gold' => 'Gold', 'signature' => 'Signature'];
    public const THEMES = [
        'amoureux'  => 'En amoureux',
        'famille'   => 'En famille',
        'nature'    => 'Nature',
        'culture'   => 'Culture',
        'bien_etre' => 'Bien-être',
        'weekend'   => 'Week-ends en France',
    ];
    public const FUNDERS = ['agence' => 'Agence', 'maison' => 'La Maison', 'a_convenir' => 'À convenir'];
    public const STATUSES = [
        'draft'     => 'Brouillon',
        'review'    => 'En relecture',
        'changes'   => 'Modification demandée',
        'published' => 'Publiée',
        'refused'   => 'Refusée',
        'withdrawn' => 'Retirée',
    ];
    /** Trajets que le client peut ajouter à sa demande. */
    public const TRIPS = [
        'depart'  => 'Chauffeur de chez vous à l’aéroport',
        'retour'  => 'Accueil à votre retour',
        'surplace' => 'Transfert sur place',
    ];

    public const MAX_THEMES = 2;
    public const MIN_PHOTOS = 3;
    public const MAX_PHOTOS = 8;
    /** Formats acceptés pour les photos envoyées par l'agence (consigne affichée dans le formulaire). */
    public const PHOTO_MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public const PHOTO_MAX_MB = 10;
    public const PHOTO_MIN_PX = 1200;
    public const PHOTO_RULES = 'Photos : JPG, PNG ou WebP · 10 Mo au plus chacune · 1 600 px de large conseillés (1 200 px au minimum), au format paysage · 3 à 8 photos, des voyageurs avant les lieux. Photos d’iPhone (HEIC) : Réglages › Appareil photo › Formats › « Le plus compatible », ou envoyez-les en JPG.';
    public const VIDEO_RULES = 'Vidéo (facultative) : un lien YouTube ou Vimeo, public ou non répertorié, 2 minutes au plus.';
    private const MAX_LOG = 60;

    /* ---------- Stockage (WordPress) ---------- */

    /** @return array<string,array<string,mixed>> par identifiant */
    public static function all(): array
    {
        $l = get_option(self::OPTION);
        return is_array($l) ? $l : [];
    }

    /** @param array<string,mixed> $o */
    public static function put(array $o): void
    {
        $all = self::all();
        $all[(string) $o['id']] = $o;
        update_option(self::OPTION, $all, false);
    }

    public static function switchOn(): bool
    {
        return (bool) get_option(self::SWITCH, false);
    }

    public static function setSwitch(bool $on): void
    {
        update_option(self::SWITCH, $on ? 1 : 0, false);
    }

    /* ---------- Saisie (agence ou gérant) ---------- */

    /**
     * Nettoie la saisie d'une offre. Renvoie [erreurs, champs].
     * $submit = true : contrôles complets avant relecture (tous les champs, tarifs cohérents, photos, thèmes).
     *
     * @param array<string,mixed> $in
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function clean(array $in, bool $submit): array
    {
        $e = [];
        $txt = static fn (string $k, int $max): string => trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($in[$k] ?? ''))) ?? '', 0, $max));
        $long = static fn (string $k, int $max): string => trim(mb_substr(strip_tags(str_replace("\r", '', (string) ($in[$k] ?? ''))), 0, $max));
        $euros = static function ($v): int {
            $s = str_replace([' ', "\u{202F}", "\u{00A0}", '€'], '', (string) $v);
            $s = str_replace(',', '.', $s);
            return is_numeric($s) ? (int) round((float) $s) : 0;
        };

        $d = [
            'title'        => $txt('title', 90),
            // Destination libre (l'agence vend partout) ; la page destination de la Maison est un rattachement facultatif.
            'place'        => $txt('place', 80),
            'destination'  => (string) ($in['destination'] ?? ''),
            'video'        => '',
            'period'       => $txt('period', 60),
            'nights'       => max(0, min(60, (int) ($in['nights'] ?? 0))),
            'included'     => $long('included', 900),
            'conditions'   => $long('conditions', 900),
            'price_public' => $euros($in['price_public'] ?? 0),
            'price_member' => $euros($in['price_member'] ?? 0),
            'ends'         => (string) ($in['ends'] ?? ''),
            'themes'       => [],
            'photos'       => [],
            'advantages'   => [],
        ];
        if (!isset(Destinations::FAMILIES[$d['destination']])) {
            $d['destination'] = '';
        }
        $video = trim((string) ($in['video'] ?? ''));
        if ($video !== '') {
            if (self::videoOk($video)) {
                $d['video'] = mb_substr($video, 0, 200);
            } else {
                $e['video'] = 'Indiquez un lien YouTube ou Vimeo (https://…).';
            }
        }
        if ($d['ends'] !== '' && \DateTimeImmutable::createFromFormat('!Y-m-d', $d['ends']) === false) {
            $e['ends'] = 'Date de fin illisible.';
            $d['ends'] = '';
        }
        foreach ((array) ($in['themes'] ?? []) as $t) {
            $t = (string) $t;
            if (isset(self::THEMES[$t]) && !in_array($t, $d['themes'], true)) {
                $d['themes'][] = $t;
            }
        }
        if (count($d['themes']) > self::MAX_THEMES) {
            $e['themes'] = 'Deux thèmes au maximum.';
            $d['themes'] = array_slice($d['themes'], 0, self::MAX_THEMES);
        }
        foreach ((array) ($in['photos'] ?? []) as $p) {
            $p = trim((string) $p);
            if (preg_match('#^https://[^\s"<>]+$#i', $p) && count($d['photos']) < self::MAX_PHOTOS) {
                $d['photos'][] = $p;
            }
        }
        $adv = is_array($in['advantages'] ?? null) ? $in['advantages'] : [];
        foreach (self::LEVELS as $lvl => $label) {
            $a = is_array($adv[$lvl] ?? null) ? $adv[$lvl] : [];
            $funder = (string) ($a['funder'] ?? 'agence');
            $d['advantages'][$lvl] = [
                'text'   => trim(mb_substr(preg_replace('/\s+/u', ' ', strip_tags((string) ($a['text'] ?? ''))) ?? '', 0, 120)),
                'funder' => isset(self::FUNDERS[$funder]) ? $funder : 'agence',
            ];
        }

        if ($d['price_public'] > 0 && $d['price_member'] > 0 && $d['price_member'] >= $d['price_public']) {
            $e['price_member'] = 'Le tarif membre doit être inférieur au tarif public.';
        }
        if ($submit) {
            if ($d['title'] === '') {
                $e['title'] = 'Donnez un titre au voyage.';
            }
            if ($d['place'] === '') {
                $e['place'] = 'Indiquez la destination (pays, région ou ville).';
            }
            if ($d['period'] === '') {
                $e['period'] = 'Indiquez la période (ex. août à décembre).';
            }
            if ($d['nights'] < 1) {
                $e['nights'] = 'Indiquez le nombre de nuits.';
            }
            if ($d['included'] === '') {
                $e['included'] = 'Décrivez ce qui est inclus.';
            }
            if ($d['price_public'] < 1) {
                $e['price_public'] = 'Indiquez le tarif public par personne.';
            }
            if ($d['price_member'] < 1) {
                $e['price_member'] = $e['price_member'] ?? 'Indiquez le tarif membre par personne.';
            }
            foreach (self::LEVELS as $lvl => $label) {
                if ($d['advantages'][$lvl]['text'] === '') {
                    $e['adv_' . $lvl] = 'Proposez un avantage ' . $label . '.';
                }
            }
            if ($d['themes'] === []) {
                $e['themes'] = 'Choisissez un ou deux thèmes.';
            }
            if (count($d['photos']) < self::MIN_PHOTOS) {
                $e['photos'] = 'Ajoutez au moins ' . self::MIN_PHOTOS . ' photos.';
            }
            if ($d['ends'] === '') {
                $e['ends'] = 'Indiquez jusqu’à quand l’offre est valable.';
            }
        }
        return [$e, $d];
    }

    /**
     * Nouvelle offre (brouillon) pour une agence.
     * @param array<string,mixed> $fields sortie de clean()
     * @return array<string,mixed>
     */
    public static function create(string $id, string $orgId, string $agency, array $fields, string $by, string $now): array
    {
        $o = $fields + [
            'id' => $id, 'org' => $orgId, 'agency' => $agency, 'status' => 'draft', 'enabled' => true,
            'commission' => '', 'note' => '', 'message' => '', 'requests' => 0, 'views' => 0,
            'created_at' => $now, 'updated_at' => $now, 'log' => [],
        ];
        return self::log($o, $by, $now, 'Offre créée');
    }

    /**
     * Met à jour le contenu. Une offre publiée qui change repasse en relecture (le client ne voit jamais un
     * contenu que le gérant n'a pas lu), sauf si c'est le gérant lui-même qui modifie.
     * @param array<string,mixed> $o @param array<string,mixed> $fields
     * @return array<string,mixed>
     */
    public static function update(array $o, array $fields, string $by, string $now, bool $byManager): array
    {
        $o = array_merge($o, $fields, ['updated_at' => $now]);
        if (!$byManager && in_array($o['status'], ['published', 'refused', 'withdrawn'], true)) {
            $o['status'] = 'draft';
        }
        return self::log($o, $by, $now, 'Contenu modifié');
    }

    /** @param array<string,mixed> $o @return array{0:array<string,string>,1:array<string,mixed>} */
    public static function submit(array $o, string $by, string $now): array
    {
        [$e] = self::clean($o, true);
        if ($e !== []) {
            return [$e, $o];
        }
        if (!in_array($o['status'], ['draft', 'changes'], true)) {
            return [['status' => 'Cette offre est déjà ' . mb_strtolower(self::STATUSES[$o['status']] ?? $o['status']) . '.'], $o];
        }
        $o['status'] = 'review';
        $o['message'] = '';
        return [[], self::log($o, $by, $now, 'Soumise à la Maison')];
    }

    /**
     * Décision du gérant : publish | changes | refuse | withdraw.
     * Publier exige un contenu complet, une commission convenue et un financeur décidé pour chaque avantage.
     * @param array<string,mixed> $o @param array<string,mixed> $in
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function review(array $o, string $decision, array $in, string $by, string $now): array
    {
        $msg = trim(mb_substr(strip_tags((string) ($in['message'] ?? '')), 0, 600));
        if (isset($in['commission'])) {
            $o['commission'] = trim(mb_substr(strip_tags((string) $in['commission']), 0, 40));
        }
        if (isset($in['note'])) {
            $o['note'] = trim(mb_substr(strip_tags((string) $in['note']), 0, 600));
        }
        if (isset($in['ends']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $in['ends'])) {
            $o['ends'] = (string) $in['ends'];
        }
        if (is_array($in['funders'] ?? null)) {
            foreach (self::LEVELS as $lvl => $label) {
                $f = (string) ($in['funders'][$lvl] ?? '');
                if (isset(self::FUNDERS[$f])) {
                    $o['advantages'][$lvl]['funder'] = $f;
                }
            }
        }
        switch ($decision) {
            case 'publish':
                [$e] = self::clean($o, true);
                if (trim((string) $o['commission']) === '') {
                    $e['commission'] = 'Indiquez la commission convenue avec l’agence.';
                }
                foreach (self::LEVELS as $lvl => $label) {
                    if (($o['advantages'][$lvl]['funder'] ?? '') === 'a_convenir') {
                        $e['funder_' . $lvl] = 'Décidez qui offre l’avantage ' . $label . '.';
                    }
                }
                if ($e !== []) {
                    return [$e, $o];
                }
                $o['status'] = 'published';
                $o['message'] = '';
                $o['published_at'] = $now;
                return [[], self::log($o, $by, $now, 'Publiée (commission : ' . $o['commission'] . ')')];
            case 'changes':
                if ($msg === '') {
                    return [['message' => 'Écrivez à l’agence ce qu’il faut modifier.'], $o];
                }
                $o['status'] = 'changes';
                $o['message'] = $msg;
                return [[], self::log($o, $by, $now, 'Modification demandée : ' . $msg)];
            case 'refuse':
                $o['status'] = 'refused';
                $o['message'] = $msg;
                return [[], self::log($o, $by, $now, 'Refusée' . ($msg !== '' ? ' : ' . $msg : ''))];
            case 'withdraw':
                $o['status'] = 'withdrawn';
                return [[], self::log($o, $by, $now, 'Retirée de la Sélection')];
        }
        return [['decision' => 'Décision inconnue.'], $o];
    }

    /** Interrupteur d'une offre (En ligne / Désactivée). @param array<string,mixed> $o @return array<string,mixed> */
    public static function toggle(array $o, bool $on, string $by, string $now): array
    {
        $o['enabled'] = $on;
        return self::log($o, $by, $now, $on ? 'Activée' : 'Désactivée');
    }

    /* ---------- Lecture ---------- */

    /** Le client voit-il cette offre ? @param array<string,mixed> $o */
    public static function isVisible(array $o, bool $switchOn, string $today): bool
    {
        return $switchOn
            && ($o['status'] ?? '') === 'published'
            && !empty($o['enabled'])
            && (($o['ends'] ?? '') === '' || (string) $o['ends'] >= $today);
    }

    /** Libellé d'état vu dans la Console. @param array<string,mixed> $o */
    public static function stateLabel(array $o, bool $switchOn, string $today): string
    {
        if (($o['status'] ?? '') !== 'published') {
            return self::STATUSES[$o['status'] ?? 'draft'] ?? 'Brouillon';
        }
        if (empty($o['enabled'])) {
            return 'Désactivée';
        }
        if (($o['ends'] ?? '') !== '' && (string) $o['ends'] < $today) {
            return 'Expirée';
        }
        return $switchOn ? 'En ligne' : 'Masquée (général)';
    }

    /**
     * Ce que reçoit le site ou l'application : jamais la commission, les financeurs, les notes ni le journal.
     * @param array<string,mixed> $o @return array<string,mixed>
     */
    public static function publicCard(array $o): array
    {
        $adv = [];
        foreach (self::LEVELS as $lvl => $label) {
            $adv[$lvl] = (string) ($o['advantages'][$lvl]['text'] ?? '');
        }
        return [
            'id'           => (string) $o['id'],
            'title'        => (string) $o['title'],
            'destination'  => (string) $o['destination'],
            'place'        => (string) (($o['place'] ?? '') !== '' ? $o['place'] : (Destinations::FAMILIES[$o['destination']] ?? '')),
            'video'        => (string) ($o['video'] ?? ''),
            'period'       => (string) $o['period'],
            'nights'       => (int) $o['nights'],
            'included'     => (string) $o['included'],
            'conditions'   => (string) $o['conditions'],
            'price_public' => (int) $o['price_public'],
            'price_member' => (int) $o['price_member'],
            'advantages'   => $adv,
            'themes'       => array_values((array) $o['themes']),
            'photos'       => array_values((array) $o['photos']),
            'agency'       => (string) $o['agency'],
            'mention'      => 'Voyage proposé avec ' . $o['agency'] . ', agence immatriculée Atout France',
        ];
    }

    /**
     * Offres visibles, filtrées par destination et/ou thème.
     * @param array<string,array<string,mixed>> $all @return array<int,array<string,mixed>>
     */
    public static function visible(array $all, bool $switchOn, string $today, string $destination = '', string $theme = ''): array
    {
        $out = [];
        foreach ($all as $o) {
            if (!self::isVisible($o, $switchOn, $today)) {
                continue;
            }
            if ($destination !== '' && $o['destination'] !== $destination) {
                continue;
            }
            if ($theme !== '' && !in_array($theme, (array) $o['themes'], true)) {
                continue;
            }
            $out[] = self::publicCard($o);
        }
        usort($out, static fn (array $a, array $b): int => strcmp($a['title'], $b['title']));
        return $out;
    }

    /* ---------- Demande d'un client ---------- */

    /**
     * Demande d'un voyage : mois de départ, voyageurs (adultes 12 ans et plus, enfants 2 à 11 ans, bébés),
     * âge de chaque enfant (sièges auto et rehausseurs), trajets avec la Maison.
     * @param array<string,mixed> $in @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function checkRequest(array $in, string $thisMonth): array
    {
        $e = [];
        $month = (string) ($in['month'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $e['month'] = 'Choisissez le mois de départ.';
        } elseif ($month < $thisMonth) {
            $e['month'] = 'Choisissez un mois à venir.';
        }
        $adults = (int) ($in['adults'] ?? 0);
        $children = (int) ($in['children'] ?? 0);
        $babies = (int) ($in['babies'] ?? 0);
        if ($adults < 1 || $adults > 20) {
            $e['adults'] = 'Au moins un adulte, vingt au plus.';
        }
        if ($children < 0 || $children > 10) {
            $e['children'] = 'Dix enfants au plus.';
        }
        if ($babies < 0 || $babies > 6) {
            $e['babies'] = 'Six bébés au plus.';
        }
        $ages = array_map('intval', array_values((array) ($in['ages'] ?? [])));
        if (!isset($e['children'])) {
            if (count($ages) !== $children) {
                $e['ages'] = 'Indiquez l’âge de chaque enfant.';
            } else {
                foreach ($ages as $a) {
                    if ($a < 2 || $a > 11) {
                        $e['ages'] = 'Un enfant a entre 2 et 11 ans.';
                        break;
                    }
                }
            }
        }
        $trips = [];
        foreach ((array) ($in['trips'] ?? []) as $t) {
            $t = (string) $t;
            if (isset(self::TRIPS[$t]) && !in_array($t, $trips, true)) {
                $trips[] = $t;
            }
        }
        return [$e, [
            'month' => $month, 'adults' => $adults, 'children' => $children, 'babies' => $babies,
            'ages' => $ages, 'trips' => $trips,
            'message' => trim(mb_substr(strip_tags((string) ($in['message'] ?? '')), 0, 800)),
        ]];
    }

    /**
     * Lignes lisibles d'une demande. $forAgency = true : sans aucune coordonnée (la demande reste anonyme
     * tant que le voyageur n'a pas accepté la proposition).
     * @param array<string,mixed> $o @param array<string,mixed> $r @return array<int,string>
     */
    public static function requestLines(array $o, array $r, bool $forAgency): array
    {
        $months = ['01' => 'janvier', '02' => 'février', '03' => 'mars', '04' => 'avril', '05' => 'mai', '06' => 'juin',
            '07' => 'juillet', '08' => 'août', '09' => 'septembre', '10' => 'octobre', '11' => 'novembre', '12' => 'décembre'];
        [$y, $m] = explode('-', (string) $r['month']) + ['', ''];
        $who = $r['adults'] . ' adulte' . ($r['adults'] > 1 ? 's' : '');
        if ($r['children'] > 0) {
            $who .= ', ' . $r['children'] . ' enfant' . ($r['children'] > 1 ? 's' : '') . ' (' . implode(', ', array_map(static fn (int $a): string => $a . ' ans', $r['ages'])) . ')';
        }
        if ($r['babies'] > 0) {
            $who .= ', ' . $r['babies'] . ' bébé' . ($r['babies'] > 1 ? 's' : '');
        }
        $lines = [
            'Voyage : ' . $o['title'] . ' (' . self::placeOf($o) . ', ' . (int) $o['nights'] . ' nuits)',
            'Départ souhaité : ' . ($months[$m] ?? $m) . ' ' . $y,
            'Voyageurs : ' . $who,
        ];
        if (!$forAgency) {
            $lines[] = 'Trajets avec la Maison : ' . ($r['trips'] === [] ? 'aucun' : implode(', ', array_map(static fn (string $t): string => self::TRIPS[$t], $r['trips'])));
        }
        if ($r['message'] !== '') {
            $lines[] = 'Précisions : ' . $r['message'];
        }
        return $lines;
    }

    /** Destination lisible : texte libre de l'agence, sinon la famille de destinations. @param array<string,mixed> $o */
    public static function placeOf(array $o): string
    {
        $p = trim((string) ($o['place'] ?? ''));
        return $p !== '' ? $p : (Destinations::FAMILIES[(string) ($o['destination'] ?? '')] ?? '');
    }

    /** Lien vidéo accepté : YouTube ou Vimeo, en https. */
    public static function videoOk(string $url): bool
    {
        return (bool) preg_match('#^https://(www\.|m\.)?(youtube\.com/(watch\?v=|shorts/|embed/)|youtu\.be/|vimeo\.com/|player\.vimeo\.com/video/)[A-Za-z0-9_\-/?=&.]+$#', $url);
    }

    /** @param array<string,mixed> $o @return array<string,mixed> */
    private static function log(array $o, string $by, string $now, string $what): array
    {
        $log = is_array($o['log'] ?? null) ? $o['log'] : [];
        $log[] = ['at' => $now, 'by' => $by, 'what' => $what];
        $o['log'] = array_slice($log, -self::MAX_LOG);
        return $o;
    }
}
