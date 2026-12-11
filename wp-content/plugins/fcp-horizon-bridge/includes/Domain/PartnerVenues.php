<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Adresses partenaires réservables depuis Mon espace (tables, hôtels…).
 * Le serveur garde la vérité : nom, e-mail du partenaire, services et créneaux ; le navigateur n'envoie que l'identifiant.
 * Une adresse d'exemple n'a pas d'e-mail partenaire : la « copie partenaire » part à la Maison, marquée comme telle,
 * pour montrer exactement ce que recevra un vrai partenaire.
 */
final class PartnerVenues
{
    public const VENUES = [
        'table' => [
            'name' => 'Le Belvédère', 'example' => true, 'email' => '', 'place' => 'Quai Branly, Paris 7e',
            'closed' => [0], // dimanche
            'services' => ['dejeuner' => ['Déjeuner', '12:00', '13:30'], 'diner' => ['Dîner', '19:30', '22:00']],
            'max_guests' => 10,
            'formulas' => ['table' => 'Table seule', 'vue' => 'Dîner avec vue', 'mariage' => 'Soirée de demande en mariage', 'affaires' => 'Déjeuner d’affaires'],
        ],
    ];

    public const OCCASIONS = ['' => 'Aucune en particulier', 'anniversaire' => 'Anniversaire', 'mariage' => 'Demande en mariage', 'affaires' => 'Repas d’affaires', 'fete' => 'Autre célébration'];

    public static function get(string $id): ?array
    {
        return self::VENUES[$id] ?? null;
    }

    /** @return array<int,string> créneaux d'un service, toutes les 15 minutes */
    public static function slots(array $v, string $service): array
    {
        $s = $v['services'][$service] ?? null;
        if ($s === null) {
            return [];
        }
        $out = [];
        for ($t = strtotime('2000-01-01 ' . $s[1]); $t <= strtotime('2000-01-01 ' . $s[2]); $t += 900) {
            $out[] = date('H:i', $t);
        }
        return $out;
    }

    /**
     * Contrôle de la demande. Renvoie [erreurs par champ, demande nettoyée].
     * @return array{0:array<string,string>,1:array<string,mixed>}
     */
    public static function check(array $v, array $in, string $today): array
    {
        $e = [];
        $date = (string) ($in['date'] ?? '');
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($d === false) {
            $e['date'] = 'Choisissez une date.';
        } elseif ($date < $today) {
            $e['date'] = 'Choisissez une date à venir.';
        } elseif (in_array((int) $d->format('w'), $v['closed'], true)) {
            $e['date'] = $v['name'] . ' est fermé ce jour-là.';
        }
        $service = (string) ($in['service'] ?? '');
        $time = (string) ($in['time'] ?? '');
        if (!isset($v['services'][$service])) {
            $e['service'] = 'Déjeuner ou dîner ?';
        } elseif (!in_array($time, self::slots($v, $service), true)) {
            $e['time'] = 'Choisissez une heure.';
        }
        $adults = max(0, (int) ($in['adults'] ?? 0));
        $ages = array_values(array_map('intval', array_filter((array) ($in['children'] ?? []), static fn ($a) => is_numeric($a))));
        $ages = array_map(static fn (int $a): int => max(0, min(17, $a)), array_slice($ages, 0, 8));
        if ($adults < 1) {
            $e['adults'] = 'Au moins un adulte.';
        } elseif ($adults + count($ages) > (int) $v['max_guests']) {
            $e['adults'] = 'Au-delà de ' . $v['max_guests'] . ' personnes, la Maison organise un salon privé : écrivez-nous.';
        }
        $formula = (string) ($in['formula'] ?? 'table');
        if (!isset($v['formulas'][$formula])) {
            $formula = 'table';
        }
        $occasion = (string) ($in['occasion'] ?? '');
        if (!isset(self::OCCASIONS[$occasion])) {
            $occasion = '';
        }
        $ride = !empty($in['chauffeur']);
        $pickup = trim(mb_substr(strip_tags((string) ($in['pickup'] ?? '')), 0, 160));
        if ($ride && mb_strlen($pickup) < 4) {
            $e['pickup'] = 'Indiquez l’adresse où votre chauffeur vous prend.';
        }
        $clean = [
            'date' => $date, 'service' => $service, 'time' => $time, 'adults' => $adults, 'children' => $ages,
            'highchair' => !empty($in['highchair']) && $ages !== [] && min($ages) < 4,
            'formula' => $formula, 'occasion' => $occasion,
            'allergies' => trim(mb_substr(strip_tags((string) ($in['allergies'] ?? '')), 0, 300)),
            'notes' => trim(mb_substr(strip_tags((string) ($in['notes'] ?? '')), 0, 500)),
            'window' => !empty($in['window']),
            'chauffeur' => $ride, 'pickup' => $pickup, 'back' => $ride && !empty($in['back']),
        ];
        return [$e, $clean];
    }

    /** @return array<int,string> lignes lisibles de la demande (Maison et partenaire) */
    public static function lines(array $v, array $r, bool $forPartner): array
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $r['date']);
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $months = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $when = $d ? ucfirst($days[(int) $d->format('w')]) . ' ' . (int) $d->format('j') . ' ' . $months[(int) $d->format('n') - 1] . ' ' . $d->format('Y') : $r['date'];
        $kids = count($r['children']);
        $out = [
            'Date : ' . $when . ' · ' . ($v['services'][$r['service']][0] ?? '') . ' à ' . str_replace(':', ' h ', $r['time']),
            'Convives : ' . $r['adults'] . ' adulte' . ($r['adults'] > 1 ? 's' : '') . ($kids ? ', ' . $kids . ' enfant' . ($kids > 1 ? 's' : '') . ' (' . implode(', ', array_map(static fn ($a) => $a < 1 ? 'moins d’un an' : $a . ' an' . ($a > 1 ? 's' : ''), $r['children'])) . ')' : ''),
            'Formule : ' . $v['formulas'][$r['formula']],
        ];
        if ($r['highchair']) {
            $out[] = 'Chaise haute souhaitée';
        }
        if ($r['occasion'] !== '') {
            $out[] = 'Occasion : ' . self::OCCASIONS[$r['occasion']];
        }
        if ($r['window']) {
            $out[] = 'Placement : près des fenêtres si possible';
        }
        if ($r['allergies'] !== '') {
            $out[] = 'Allergies et régimes : ' . $r['allergies'];
        }
        if ($r['notes'] !== '') {
            $out[] = 'Précisions : ' . $r['notes'];
        }
        if ($r['chauffeur']) {
            $out[] = $forPartner ? 'Arrivée et départ avec un chauffeur French Class Prestige' : 'Chauffeur : prise en charge ' . $r['pickup'] . ($r['back'] ? ', retour compris' : ', aller simple');
        }
        return $out;
    }
}
