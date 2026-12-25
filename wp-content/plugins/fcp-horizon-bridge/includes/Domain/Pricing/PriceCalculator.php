<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Pricing;

/**
 * Recalcul SERVEUR du prix d'une réservation à prix fixe.
 *
 * Reproduit exactement la grille affichée sur le site (runtime.js + Main-B) :
 * le montant encaissé ne dépend jamais du navigateur. Retourne null quand la
 * prestation est sur devis (groupe, Van VIP, Sprinter VIP, excursion sur mesure,
 * adresse non localisable…) : dans ce cas, aucun paiement en ligne.
 */
final class PriceCalculator
{
    public const TIERS = ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van'];

    private const PRICES = [
        'ville'    => ['c' => 65, 'e' => 85, 's' => 140, 'v' => 90],
        'airport'  => ['c' => 110, 'e' => 135, 's' => 220, 'v' => 150],
        'cdgorly'  => ['c' => 125, 'e' => 170, 's' => 250, 'v' => 175],
        'beauvais' => ['c' => 190, 'e' => 260, 's' => 410, 'v' => 310],
        'disney'   => ['c' => 125, 'e' => 170, 's' => 280, 'v' => 175],
        'gare'     => ['c' => 65, 'e' => 85, 's' => 140, 'v' => 90],
        // Mise à disposition : par défaut au même tarif horaire que « À l'heure » (5 h et 10 h × HOURLY).
        'half'     => ['c' => 375, 'e' => 450, 's' => 700, 'v' => 500],
        'day'      => ['c' => 750, 'e' => 900, 's' => 1400, 'v' => 1000],
    ];
    private const ZONES = [
        'paris'  => ['c' => 65, 'e' => 85, 's' => 140, 'v' => 90],
        'petite' => ['c' => 85, 'e' => 100, 's' => 175, 'v' => 115],
        'grande' => ['c' => 120, 'e' => 140, 's' => 230, 'v' => 160],
    ];
    private const HOURLY = ['c' => 75, 'e' => 90, 's' => 140, 'v' => 100];
    private const RATES = ['c' => 2.50, 'e' => 3.13, 's' => 5.63, 'v' => 3.50];
    private const AP_LL = [
        'cdg' => [49.0097, 2.5479], 'orly' => [48.7262, 2.3652], 'lbg' => [48.9694, 2.4414],
        'bva' => [49.4544, 2.1128], 'disney' => [48.8722, 2.7758],
    ];
    private const TOURS = [
        'classique'  => ['n' => 'Paris Highlights', 'h' => 3, 'P' => ['c' => 350, 'e' => 375, 'v' => 435, 's' => 520], 'G' => ['c' => 690, 'e' => 715, 'v' => 835, 's' => 860]],
        'nuit'       => ['n' => 'Paris by night', 'h' => 3, 'P' => ['c' => 350, 'e' => 375, 'v' => 435, 's' => 520], 'G' => ['c' => 690, 'e' => 715, 'v' => 835, 's' => 860]],
        'profondeur' => ['n' => 'Paris en profondeur', 'h' => 5, 'P' => ['c' => 480, 'e' => 525, 'v' => 575, 's' => 750], 'G' => ['c' => 970, 'e' => 1015, 'v' => 1115, 's' => 1240]],
        'journee'    => ['n' => 'Une journée à Paris', 'h' => 8, 'P' => null, 'G' => null],
        'shopping'   => ['n' => 'Paris shopping', 'h' => 5, 'P' => ['c' => 480, 'e' => 525, 'v' => 575, 's' => 750], 'G' => null],
    ];
    private const EXCS = [
        'versailles' => ['n' => 'Château de Versailles', 'h' => 6, 'P' => ['c' => 690, 'e' => 850, 'v' => 950, 's' => 1290]],
        'giverny'    => ['n' => 'Giverny · jardins de Monet', 'h' => 6, 'P' => ['c' => 750, 'e' => 920, 'v' => 1020, 's' => 1390]],
        'versgiv'    => ['n' => 'Versailles & Giverny', 'h' => 9, 'P' => ['c' => 1050, 'e' => 1290, 'v' => 1380, 's' => 1850]],
    ];
    public const GREETER = 250;
    /** Supplément Greeter par voyageur au-delà du premier. */
    public const GREETER_EXTRA = 50;

    /** Mise à disposition : durées des forfaits et kilomètres inclus (20 km par heure). */
    public const DISPO_HOURS = ['half' => 5, 'day' => 10];
    public const KM_PER_HOUR = 20;

    /** Kilomètres inclus pour une durée en heures (20 km par heure). */
    public static function includedKm(int $hours): int
    {
        return max(0, $hours) * self::KM_PER_HOUR;
    }

    /** Catalogue des city tours et excursions à prix fixe (Mon espace), mêmes tarifs que le site. @return array<int,array<string,mixed>> */
    public static function catalog(): array
    {
        $out = [];
        foreach (self::TOURS as $k => $t) {
            if ($t['P'] !== null) {
                $out[] = ['k' => $k, 'kind' => 'tour', 'n' => $t['n'], 'h' => $t['h'], 'from' => $t['P']['c'], 'guide' => $t['G'] !== null];
            }
        }
        foreach (self::EXCS as $k => $x) {
            $out[] = ['k' => $k, 'kind' => 'excursion', 'n' => $x['n'], 'h' => $x['h'], 'from' => $x['P']['c'], 'guide' => true, 'guideFee' => $x['h'] <= 6 ? 300 : 450];
        }
        return $out;
    }

    /** City tours et excursions par gamme (P : sans guide, G : avec guide), pour les devis. @return array{tours:array<string,mixed>,excs:array<string,mixed>} */
    public static function tourGrid(): array
    {
        return ['tours' => self::TOURS, 'excs' => self::EXCS];
    }

    public const GRID_OPTION = 'fcp_price_grid';
    /** Libellés de la grille modifiable dans la Console (onglet Finances). */
    public const GRID_ROWS = [
        'prices' => ['ville' => 'Trajet dans Paris', 'airport' => 'Paris ↔ CDG, Orly, Le Bourget', 'cdgorly' => 'CDG ↔ Orly', 'beauvais' => 'Paris ↔ Beauvais', 'disney' => 'Paris ↔ Disneyland', 'gare' => 'Gare (dans Paris)', 'half' => 'Demi-journée (5 h · 100 km inclus)', 'day' => 'Journée (10 h · 200 km inclus)'],
        'zones'  => ['paris' => 'Zone Paris', 'petite' => 'Zone petite couronne', 'grande' => 'Zone grande couronne'],
    ];

    /** @var array<string,mixed>|null */
    private static ?array $grid = null;

    /**
     * Grille en vigueur : celle du code, remplacée case par case par les montants enregistrés dans la Console.
     *
     * @return array{prices:array<string,array<string,float>>,zones:array<string,array<string,float>>,hourly:array<string,float>,rates:array<string,float>,greeter:float}
     */
    public static function grid(): array
    {
        if (self::$grid !== null) {
            return self::$grid;
        }
        $g = ['prices' => self::PRICES, 'zones' => self::ZONES, 'hourly' => self::HOURLY, 'rates' => self::RATES, 'greeter' => self::GREETER];
        $o = function_exists('get_option') ? get_option(self::GRID_OPTION) : null;
        if (is_array($o)) {
            foreach (['prices', 'zones'] as $sec) {
                foreach ($g[$sec] as $row => $vals) {
                    foreach ($vals as $t => $v) {
                        if (isset($o[$sec][$row][$t]) && is_numeric($o[$sec][$row][$t]) && (float) $o[$sec][$row][$t] > 0) {
                            $g[$sec][$row][$t] = (float) $o[$sec][$row][$t];
                        }
                    }
                }
            }
            foreach (['hourly', 'rates'] as $sec) {
                foreach ($g[$sec] as $t => $v) {
                    if (isset($o[$sec][$t]) && is_numeric($o[$sec][$t]) && (float) $o[$sec][$t] > 0) {
                        $g[$sec][$t] = (float) $o[$sec][$t];
                    }
                }
            }
            if (isset($o['greeter']) && is_numeric($o['greeter']) && (float) $o['greeter'] >= 0) {
                $g['greeter'] = (float) $o['greeter'];
            }
        }
        return self::$grid = $g;
    }

    /** Grille d'origine (pour « revenir aux tarifs d'origine »). */
    public static function defaultGrid(): array
    {
        return ['prices' => self::PRICES, 'zones' => self::ZONES, 'hourly' => self::HOURLY, 'rates' => self::RATES, 'greeter' => self::GREETER];
    }

    public static function resetCache(): void
    {
        self::$grid = null;
    }

    /** @return mixed */
    private static function g(string $k)
    {
        return self::grid()[$k];
    }

    /** Service Greeter : forfait pour le premier voyageur, supplément pour chacun des suivants. */
    public static function greeterFee(int $travellers): float
    {
        return (float) self::g('greeter') + self::GREETER_EXTRA * max(0, $travellers - 1);
    }

    /** Une réservation avec retour, envoyée par la page à jour, doit porter une date et une heure de retour postérieures à l'aller. */
    public static function returnIsDated(array $p, string $date, string $time): bool
    {
        if (empty($p['ret']) || ($p['mode'] ?? '') !== 'transfer' || !array_key_exists('ret_date', $p)) {
            return true;
        }
        $rd = (string) $p['ret_date'];
        $rt = (string) ($p['ret_time'] ?? '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $rd) === 1 && preg_match('/^\d{2}:\d{2}/', $rt) === 1 && $rd . substr($rt, 0, 5) > $date . substr($time, 0, 5);
    }

    /** @var callable|null fn(array $a, array $b): ?int  distance routière en km */
    private $router;

    public function __construct(?callable $router = null)
    {
        $this->router = $router;
    }

    /**
     * @param array<string,mixed> $p  pricing envoyé par le site
     * @return array{amount:int, label:string, tier:string, km:int, lines:string[]}|null
     */
    public function quote(array $p, string $origin, string $destination): ?array
    {
        $mode = (string) ($p['mode'] ?? '');
        $paxBand = (string) ($p['pax'] ?? '');
        // Nombre exact de voyageurs (0 = inconnu, ancienne page encore en cache) : il prime sur la tranche.
        $paxN = max(0, min(200, (int) ($p['pax_n'] ?? 0)));
        if ($paxN > 0) {
            $paxBand = $paxN > 7 ? '8+' : ($paxN > 3 ? '4-7' : '1-3');
        }
        if ($paxBand === '8+') {
            return null; // groupe : sur devis
        }
        $tier = (string) ($p['tier'] ?? 'e');
        $bagS = max(0, (int) ($p['bag_s'] ?? 0));
        $bagC = max(0, (int) ($p['bag_c'] ?? 0));
        $vanOnly = $paxBand === '4-7' || $bagS > 2 || $bagC > 2;
        if ($vanOnly && in_array($tier, ['c', 'e', 's'], true)) {
            $tier = 'v';
        }
        if (!isset(self::TIERS[$tier])) {
            return null; // Van VIP, Sprinter VIP, groupe : sur devis
        }

        $lines = [];
        $km = 0;
        $label = '';
        $route = $mode;
        $hours = 0;
        $kmIncl = 0;
        $unit = 0.0; // prix unitaire de la grille publique (pour les tarifs négociés)
        $mult = 1;

        switch ($mode) {
            case 'transfer':
                $t = $this->transferGrid($p, $origin, $destination);
                if ($t === null) {
                    return null;
                }
                [$grid, $km, $label] = $t;
                $route = $t[3];
                $amount = $grid[$tier];
                $unit = (float) $amount;
                $ret = !empty($p['ret']);
                if ($ret) {
                    $mult = 2;
                    $amount *= 2;
                    $lines[] = 'Aller et retour';
                }
                // Service Greeter : à l'aller, au retour ou aux deux, au même tarif par passage à l'aéroport.
                if (in_array($t[3], ['airport', 'cdgorly'], true)) {
                    $go = !empty($p['greeter']);
                    $back = $ret && !empty($p['greeter_ret']);
                    if ($go || $back) {
                        $amount += self::greeterFee($paxN) * ((int) $go + (int) $back);
                        $what = array_filter([
                            $paxN > 0 ? $paxN . ' voyageur' . ($paxN > 1 ? 's' : '') : '',
                            $go && $back ? 'aller et retour' : ($back ? 'retour uniquement' : ($ret ? 'aller uniquement' : '')),
                        ]);
                        $lines[] = 'Service Greeter' . ($what !== [] ? ' (' . implode(', ', $what) . ')' : '');
                    }
                }
                break;

            case 'dispo':
                $dur = (string) ($p['dur'] ?? '');
                if ($dur === 'hour') {
                    $h = (int) ($p['mad_h'] ?? 0);
                    if ($h < 1 || $h > 24) {
                        return null;
                    }
                    $amount = self::g('hourly')[$tier] * $h;
                    [$route, $unit, $mult] = ['hourly', (float) self::g('hourly')[$tier], $h];
                    $hours = $h;
                    $label = 'Mise à disposition · ' . $h . ' h';
                } elseif ($dur === 'days') {
                    $d = (int) ($p['mad_d'] ?? 0);
                    if ($d < 1 || $d > 30) {
                        return null;
                    }
                    $amount = self::g('prices')['day'][$tier] * $d;
                    [$route, $unit, $mult] = ['day', (float) self::g('prices')['day'][$tier], $d];
                    $hours = self::DISPO_HOURS['day'] * $d;
                    $label = 'Mise à disposition · ' . $d . ' jours (' . self::DISPO_HOURS['day'] . ' h par jour)';
                } elseif ($dur === 'half' || $dur === 'day') {
                    $amount = self::g('prices')[$dur][$tier];
                    [$route, $unit, $mult] = [$dur, (float) $amount, 1];
                    $hours = self::DISPO_HOURS[$dur];
                    $label = 'Mise à disposition · ' . ($dur === 'half' ? 'demi-journée' : 'journée') . ' (' . $hours . ' h)';
                } else {
                    return null;
                }
                $kmIncl = self::includedKm($hours);
                $lines[] = number_format($kmIncl, 0, ',', ' ') . ' km inclus'
                    . ($dur === 'days' ? ' (' . self::includedKm(self::DISPO_HOURS['day']) . ' km par jour)' : '')
                    . ' · au-delà, ' . number_format((float) self::g('rates')[$tier], 2, ',', ' ') . ' € le km';
                break;

            case 'tour':
                $tour = self::TOURS[(string) ($p['tour'] ?? '')] ?? null;
                if ($tour === null || $tour['P'] === null) {
                    return null; // journée à Paris : sur devis
                }
                $guided = !empty($p['guide']) && $tour['G'] !== null;
                $amount = $guided ? $tour['G'][$tier] : $tour['P'][$tier];
                $label = 'City tour · ' . $tour['n'] . ' · ' . $tour['h'] . ' h' . ($guided ? ' · avec guide-conférencier' : '');
                break;

            case 'excursion':
                $x = self::EXCS[(string) ($p['exc'] ?? '')] ?? null;
                if ($x === null) {
                    return null; // Fontainebleau, Champagne, sur mesure : sur devis
                }
                $guide = !empty($p['guide']);
                $amount = $x['P'][$tier] + ($guide ? ($x['h'] <= 6 ? 300 : 450) : 0);
                $label = 'Excursion · ' . $x['n'] . ' · ' . $x['h'] . ' h · ' . ($guide ? 'avec guide-conférencier' : 'visite libre');
                break;

            default:
                return null;
        }

        return [
            'amount' => (int) $amount,
            'label'  => $label . ' · ' . self::TIERS[$tier],
            'tier'   => $tier,
            'km'     => $km,
            'lines'  => $lines,
            'route'  => $route,
            'unit'   => $unit,
            'mult'   => $mult,
            'hours'  => $hours,
            'km_incl' => $kmIncl,
        ];
    }

    /**
     * @return array{0:array<string,int>,1:int,2:string,3:string}|null  [grille, km, libellé, route]
     */
    private function transferGrid(array $p, string $origin, string $destination): ?array
    {
        $ka = self::kindOf($origin);
        $kb = self::kindOf($destination);
        $ap = ['cdg' => 1, 'orly' => 1, 'lbg' => 1];
        $za = fn () => self::zoneField($origin, $p['origin_pc'] ?? null, $p['origin_ll'] ?? null);
        $zb = fn () => self::zoneField($destination, $p['dest_pc'] ?? null, $p['dest_ll'] ?? null);

        $zone = null;
        if (($ka === 'cdg' && $kb === 'orly') || ($ka === 'orly' && $kb === 'cdg')) {
            $route = 'cdgorly';
        } elseif (isset($ap[$ka]) || isset($ap[$kb])) {
            $route = 'airport';
        } elseif ($ka === 'bva' || $kb === 'bva') {
            $route = 'beauvais';
        } elseif ($ka === 'disney' || $kb === 'disney') {
            $route = 'disney';
        } elseif (($ka === 'gare' || $kb === 'gare') && (($ka === 'gare' ? $zb() : $za()) ?? 'paris') === 'paris') {
            $route = 'gare';
        } else {
            $a = $za() ?? ($ka === 'gare' ? 'paris' : null);
            $b = $zb() ?? ($kb === 'gare' ? 'paris' : null);
            if ($a === null || $b === null) {
                return null;
            }
            $rank = ['paris' => 0, 'petite' => 1, 'grande' => 2, 'hors' => 3];
            $zone = array_search(max($rank[$a], $rank[$b]), $rank, true);
            $route = 'ville';
        }

        $labels = [
            'airport' => 'Transfert aéroport', 'cdgorly' => 'Transfert CDG ↔ Orly', 'beauvais' => 'Transfert aéroport de Beauvais',
            'disney' => 'Transfert Disneyland Paris', 'gare' => 'Transfert gare', 'ville' => 'Transfert',
        ];
        $label = $labels[$route];
        $km = 0;

        if ($route === 'ville') {
            if ($zone === 'paris') {
                return [self::g('zones')['paris'], 0, $label . ' · Paris', $route];
            }
            $base = $zone === 'hors' ? self::g('zones')['grande'] : self::g('zones')[$zone];
            $g = $this->kmGrid($base, $p, $origin, $destination, $km);
            if ($g === null) {
                if ($zone === 'hors') {
                    return null;
                }
                return [self::g('zones')[$zone], 0, $label, $route];
            }
            return [$g, $km, $label . ' · ' . $km . ' km', $route];
        }

        if ($route !== 'cdgorly' && $this->outsideParis($p, $origin, $destination, $ka, $kb)) {
            $g = $this->kmGrid(self::g('prices')[$route], $p, $origin, $destination, $km);
            if ($g === null) {
                return null; // adresse hors Paris non localisée : sur devis
            }
            return [$g, $km, $label . ' · ' . $km . ' km', $route];
        }
        return [self::g('prices')[$route], 0, $label, $route];
    }

    private function outsideParis(array $p, string $origin, string $destination, ?string $ka, ?string $kb): bool
    {
        if ($ka !== null) {
            $other = $destination; $pc = $p['dest_pc'] ?? null; $ll = $p['dest_ll'] ?? null; $kOther = $kb;
        } elseif ($kb !== null) {
            $other = $origin; $pc = $p['origin_pc'] ?? null; $ll = $p['origin_ll'] ?? null; $kOther = $ka;
        } else {
            return false;
        }
        if (trim($other) === '' || $kOther !== null) {
            return false;
        }
        return self::zoneField($other, $pc, $ll) !== 'paris';
    }

    /** @param array<string,int> $base */
    private function kmGrid(array $base, array $p, string $origin, string $destination, int &$km): ?array
    {
        $a = self::llOf($origin, $p['origin_ll'] ?? null);
        $b = self::llOf($destination, $p['dest_ll'] ?? null);
        if ($a === null || $b === null) {
            return null;
        }
        $d = null;
        if ($this->router !== null) {
            try {
                $d = ($this->router)($a, $b);
            } catch (\Throwable $e) {
                $d = null;
            }
        }
        $km = (int) ($d ?? round(self::hav($a, $b) * 1.3));
        $g = [];
        foreach (self::g('rates') as $k => $rate) {
            $g[$k] = (int) max($base[$k], ceil($km * $rate / 5) * 5);
        }
        return $g;
    }

    public static function norm(string $t): string
    {
        $t = mb_strtolower($t, 'UTF-8');
        if (class_exists('\Normalizer')) {
            $t = (string) \Normalizer::normalize($t, \Normalizer::FORM_D);
            $t = (string) preg_replace('/\p{Mn}+/u', '', $t);
        } else {
            $t = strtr($t, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ù' => 'u', 'û' => 'u', 'ç' => 'c']);
        }
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $t));
    }

    public static function kindOf(string $t): ?string
    {
        $n = self::norm($t);
        if ($n === '') {
            return null;
        }
        if (preg_match('/\bcdg\b|charles de gaulle|\broissy\b/', $n)) {
            return 'cdg';
        }
        if (preg_match('/aeroport.*orly|orly.*(aeroport|terminal)|\bory\b|^orly$/', $n)) {
            return 'orly';
        }
        if (preg_match('/aeroport.*bourget|bourget.*(aeroport|aviation)|\blbg\b/', $n)) {
            return 'lbg';
        }
        if (str_contains($n, 'beauvais')) {
            return 'bva';
        }
        if (preg_match('/disney|chessy|marne la vallee/', $n)) {
            return 'disney';
        }
        if (preg_match('/^gare\b/', $n)) {
            return 'gare';
        }
        return null;
    }

    public static function zoneOf(string $t): ?string
    {
        if (preg_match('/\b(\d{5})\b/', $t, $m)) {
            $d = substr($m[1], 0, 2);
            if ($d === '75') return 'paris';
            if (in_array($d, ['92', '93', '94'], true)) return 'petite';
            if (in_array($d, ['77', '78', '91', '95'], true)) return 'grande';
            return 'hors';
        }
        $n = self::norm($t);
        if (preg_match('/\bparis\b/', $n)) return 'paris';
        if (str_contains($n, 'versailles')) return 'grande';
        return null;
    }

    /** @param mixed $ll */
    public static function zoneOfLL($ll): ?string
    {
        $ll = self::ll($ll);
        if ($ll === null) {
            return null;
        }
        if ($ll[0] > 48.8156 && $ll[0] < 48.9022 && $ll[1] > 2.2241 && $ll[1] < 2.4699) {
            return 'paris';
        }
        $d = self::hav([48.8566, 2.3522], $ll);
        return $d <= 15 ? 'petite' : ($d <= 45 ? 'grande' : 'hors');
    }

    /** @param mixed $pc @param mixed $ll */
    public static function zoneField(string $text, $pc, $ll): ?string
    {
        return self::zoneOf($text) ?? self::zoneOf(is_string($pc) ? $pc : '') ?? self::zoneOfLL($ll);
    }

    /** @param mixed $ll @return array{0:float,1:float}|null */
    public static function llOf(string $text, $ll): ?array
    {
        $v = self::ll($ll);
        if ($v !== null) {
            return $v;
        }
        $k = self::kindOf($text);
        return $k !== null && isset(self::AP_LL[$k]) ? self::AP_LL[$k] : null;
    }

    /** @param mixed $ll @return array{0:float,1:float}|null */
    private static function ll($ll): ?array
    {
        if (!is_array($ll) || count($ll) !== 2 || !is_numeric($ll[0] ?? null) || !is_numeric($ll[1] ?? null)) {
            return null;
        }
        $lat = (float) $ll[0];
        $lng = (float) $ll[1];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return null;
        }
        return [$lat, $lng];
    }

    /** @param float[] $a @param float[] $b */
    public static function hav(array $a, array $b): float
    {
        $r = M_PI / 180;
        $dl = ($b[0] - $a[0]) * $r;
        $dn = ($b[1] - $a[1]) * $r;
        $x = sin($dl / 2) ** 2 + cos($a[0] * $r) * cos($b[0] * $r) * sin($dn / 2) ** 2;
        return 6371 * 2 * atan2(sqrt($x), sqrt(1 - $x));
    }
}
