<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\RestController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Carbon;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * CO₂ de chaque course (information GES, Code des transports art. L1431-3).
 *
 *  - Estimation dès la confirmation, puis à l'affectation du chauffeur (son véhicule est alors connu).
 *  - Valeur définitive à la fin de la course : kilomètres relevés au compteur quand il y en a (mise à disposition),
 *    sinon distance routière du trajet.
 *  - Enregistrée dans la course (flexible_json.co2) : reçu, Mon espace, e-mails, relevé des entreprises.
 *
 * Ne bloque jamais une action : toute erreur est journalisée et ignorée.
 */
final class CarbonService
{
    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        // Avant les e-mails au client (priorité 10) : la confirmation et le reçu portent déjà le CO₂.
        add_action('fcp_enquiry_status', function (string $ref, string $to): void {
            if (in_array($to, ['accepted', 'mission'], true)) {
                $this->refresh($ref, false);
            }
        }, 5, 2);
        add_action('fcp_dispatch', function (string $ref): void {
            $this->refresh($ref, false);
        }, 5, 1);
        add_action('fcp_ride_status', function (string $ref, string $status): void {
            if ($status === 'done') {
                $this->refresh($ref, true);
            }
        }, 1, 2);
    }

    /** Calcule et enregistre le CO₂ d'une course. Une valeur définitive n'est jamais remplacée par une estimation. */
    public function refresh(string $ref, bool $final): ?array
    {
        try {
            $repo = new ConsoleRepository(new SupabaseClient($this->config));
            $row = $repo->byReference($ref);
            if ($row === null || empty($row['details']['id'])) {
                return null;
            }
            return $this->ensure($row, $final);
        } catch (\Throwable $e) {
            Logger::error('CO₂ non calculé', ['ref' => $ref, 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * CO₂ de la course : celui enregistré, sinon calculé puis enregistré.
     * @param array<string,mixed> $row ligne de ConsoleRepository (details normalisés)
     * @return array<string,mixed>|null
     */
    public function ensure(array $row, bool $final = false): ?array
    {
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $old = is_array($flex['co2'] ?? null) ? $flex['co2'] : null;
        if ($old !== null && !empty($old['final'])) {
            return $old;
        }
        if ($old !== null && !$final && ($old['driver'] ?? '') === (string) ($flex['dispatch']['driver_id'] ?? '')) {
            return $old;
        }
        $new = $this->compute($row, $final || Receipt::ready($flex));
        if ($new === null) {
            return $old;
        }
        try {
            $flex['co2'] = $new;
            (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
        } catch (\Throwable $e) {
            Logger::error('CO₂ non enregistré', ['ref' => (string) ($row['public_reference'] ?? ''), 'error' => $e->getMessage()]);
        }
        return $new;
    }

    /**
     * @param array<string,mixed> $row
     * @return array{kg:float,km:int,energy:string,size:string,final:bool,measured:bool,driver:string,at:string}|null
     */
    public function compute(array $row, bool $final): ?array
    {
        if ((string) ($row['category'] ?? 'mobility') === 'private') {
            return null; // projet sur mesure (voyage, séjour) : pas une course
        }
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        [$km, $measured] = $this->distance($d, $flex);
        if ($km === null || $km <= 0) {
            return null;
        }
        $driverId = (string) ($flex['dispatch']['driver_id'] ?? '');
        $vehicle = (string) ($flex['dispatch']['vehicle'] ?? '');
        $energy = '';
        if ($driverId !== '') {
            $c = Chauffeurs::find($driverId);
            if ($c !== null) {
                $energy = (string) ($c['energy'] ?? '');
                $vehicle = $vehicle !== '' ? $vehicle : (string) $c['vehicle'];
            }
        }
        if ($energy === '') {
            $energy = Carbon::guess($vehicle);
        }
        $energy = Carbon::energy($energy);
        $size = Carbon::size((string) ($flex['range'] ?? ''));
        return [
            'kg'       => Carbon::kg((float) $km, $energy, $size),
            'km'       => (int) $km,
            'energy'   => $energy,
            'size'     => $size,
            'final'    => $final,
            'measured' => $measured,
            'driver'   => $driverId,
            'at'       => gmdate('c'),
        ];
    }

    /**
     * Distance de la course en km : compteur (mise à disposition terminée), sinon trajet routier,
     * sinon kilomètres inclus du forfait de mise à disposition.
     * @param array<string,mixed> $d @param array<string,mixed> $flex
     * @return array{0:?int,1:bool}
     */
    private function distance(array $d, array $flex): array
    {
        $driven = (int) ($flex['extra']['km_driven'] ?? 0);
        if ($driven > 0) {
            return [$driven, true];
        }
        $hours = (float) ($flex['hours'] ?? 0);
        $origin = trim((string) ($d['origin'] ?? ''));
        $dest = trim((string) ($d['destination'] ?? ''));
        if ($hours <= 0 && $origin !== '' && $dest !== '' && PriceCalculator::norm($origin) !== PriceCalculator::norm($dest)) {
            $old = is_array($flex['co2'] ?? null) ? $flex['co2'] : null;
            if ($old !== null && empty($old['measured']) && (int) ($old['km'] ?? 0) > 0) {
                return [(int) $old['km'], false]; // trajet déjà mesuré : pas de nouvel appel
            }
            $a = $this->locate($origin);
            $b = $this->locate($dest);
            if ($a !== null && $b !== null) {
                $km = (new RestController($this->config))->roadKm($a, $b);
                $km = $km ?? (int) round(PriceCalculator::hav($a, $b) * 1.3);
                return [max(1, $km), false];
            }
            return [null, false];
        }
        if ($hours > 0) {
            return [PriceCalculator::includedKm((int) ceil($hours)), false];
        }
        return [null, false];
    }

    /** @return array{0:float,1:float}|null coordonnées d'une adresse (aéroports connus, sinon Géoplateforme IGN, gardées 30 jours) */
    private function locate(string $text): ?array
    {
        $ll = PriceCalculator::llOf($text, null);
        if ($ll === null && preg_match('/\b(orly|bourget)\b/i', PriceCalculator::norm($text))) {
            $ll = PriceCalculator::llOf('aéroport ' . $text, null); // « Orly 4 », « Le Bourget » : l'aéroport
        }
        if ($ll !== null) {
            return $ll;
        }
        $q = (string) preg_replace('/^(test|essai)\s*[—-]\s*/iu', '', $text);
        $key = 'fcp_geo_' . md5(PriceCalculator::norm($q));
        $c = get_transient($key);
        if (is_array($c)) {
            return $c === [] ? null : $c;
        }
        $res = wp_remote_get('https://data.geopf.fr/geocodage/search?limit=1&q=' . rawurlencode($q), ['timeout' => 5]);
        if (is_wp_error($res) || (int) wp_remote_retrieve_response_code($res) !== 200) {
            return null; // indisponible : on réessaiera
        }
        $j = json_decode((string) wp_remote_retrieve_body($res), true);
        $p = $j['features'][0]['geometry']['coordinates'] ?? null;
        $ll = is_array($p) && count($p) === 2 ? [(float) $p[1], (float) $p[0]] : null;
        set_transient($key, $ll ?? [], 30 * DAY_IN_SECONDS);
        return $ll;
    }

    /**
     * Ce que voit le client. @param array<string,mixed> $flex
     * @return array{kg:float,label:string,final:bool,km:int}|null
     */
    public static function view(array $flex, bool $en = false): ?array
    {
        $c = is_array($flex['co2'] ?? null) ? $flex['co2'] : null;
        if ($c === null || !isset($c['kg'])) {
            return null;
        }
        return ['kg' => (float) $c['kg'], 'label' => Carbon::format((float) $c['kg'], $en), 'final' => !empty($c['final']), 'km' => (int) ($c['km'] ?? 0)];
    }

    /** Une ligne pour les e-mails et le reçu : « Émissions de CO₂ estimées : 4,2 kg CO₂e (21 km) ». @param array<string,mixed>|null $c */
    public static function line(?array $c, bool $en = false): string
    {
        if ($c === null || !isset($c['kg'])) {
            return '';
        }
        $km = (int) ($c['km'] ?? 0);
        $final = !empty($c['final']);
        return ($en ? ($final ? 'CO₂ emissions: ' : 'Estimated CO₂ emissions: ') : ($final ? 'Émissions de CO₂ : ' : 'Émissions de CO₂ estimées : '))
            . Carbon::format((float) $c['kg'], $en) . ($km > 0 ? ' (' . $km . ' km)' : '');
    }

    /** Mention de méthode, en pied de reçu. */
    public static function method(bool $en = false): string
    {
        return $en
            ? 'Greenhouse gas information (French Transport Code, art. L1431-3): distance travelled × vehicle consumption × ADEME emission factors.'
            : 'Information GES (Code des transports, art. L1431-3) : distance parcourue × consommation du véhicule × facteurs d’émission ADEME.';
    }
}
