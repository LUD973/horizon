<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Application\Vault;
use FCP\Horizon\Console\ConsoleController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\Fleets;
use FCP\Horizon\Domain\VaultCatalog;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Espace gestionnaire de flotte (/flotte/?f=&k=) et sa gestion dans la Console.
 *
 *   GET  /fleet?f&k                 la flotte, ses chauffeurs, ses pièces
 *   GET  /fleet/courses?f&k&month   courses confiées à ses chauffeurs et leur rémunération, par mois
 *   POST /fleet/driver              proposer un chauffeur (candidat, validé par la Maison)
 *   POST /fleet/document            déposer une pièce de la société (en attente de validation)
 *   GET  /console/fleets            liste pour la Console ; POST : enregistrement
 */
final class FleetController
{
    private const NS = 'fcp/v1';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('template_redirect', [$this, 'page'], 0);
        add_action('rest_api_init', function (): void {
            $open = '__return_true';
            register_rest_route(self::NS, '/fleet', ['methods' => 'GET', 'callback' => [$this, 'show'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/fleet/courses', ['methods' => 'GET', 'callback' => [$this, 'courses'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/fleet/driver', ['methods' => 'POST', 'callback' => [$this, 'addDriver'], 'permission_callback' => $open]);
            register_rest_route(self::NS, '/fleet/document', ['methods' => 'POST', 'callback' => [$this, 'document'], 'permission_callback' => $open]);
            $can = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(Roles::DRIVERS);
            register_rest_route(self::NS, '/console/fleets', ['methods' => 'GET', 'callback' => [$this, 'consoleList'], 'permission_callback' => $can]);
            register_rest_route(self::NS, '/console/fleets', ['methods' => 'POST', 'callback' => [$this, 'consoleSave'], 'permission_callback' => $can]);
        });
    }

    /* ---------- Page /flotte/ ---------- */

    public function page(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . '/flotte') {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        status_header(200); // adresse hors WordPress : sans cela, la réponse partirait en « 404 »
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        $cfg = ['api' => esc_url_raw(rest_url(self::NS . '/')), 'logo' => 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png', 'wa' => ''];
        $wa = preg_replace('/\D/', '', (string) $this->config->get('FCP_WHATSAPP_NUMBER')) ?: '';
        if ($wa !== '') {
            $cfg['wa'] = $wa;
        }
        $js = plugins_url('assets/js/fleet.js', FCP_HORIZON_FILE) . '?v=' . FCP_HORIZON_VERSION;
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
            . '<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0B1F3A"><title>Espace flotte · French Class Prestige</title>'
            . '<link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">'
            . '</head><body style="margin:0;background:#F6F1E7"><div id="fcp-fleet"></div>'
            . '<script>window.FCP_FLEET=' . wp_json_encode($cfg) . ';</script><script src="' . esc_url($js) . '" defer></script></body></html>';
        exit;
    }

    /* ---------- Espace gestionnaire ---------- */

    /** @return array<string,mixed>|null */
    private function fleet(WP_REST_Request $r): ?array
    {
        return Fleets::fromLink((string) $r->get_param('f'), (string) $r->get_param('k'));
    }

    public function show(WP_REST_Request $r): WP_REST_Response
    {
        $f = $this->fleet($r);
        if ($f === null) {
            return $this->out(['ok' => false, 'message' => 'Ce lien n’est plus valable. Demandez un nouveau lien à la Maison.'], 403);
        }
        $drivers = array_map(static function (array $c): array {
            $chk = DriverDossier::check($c['dossier']);
            return [
                'id' => $c['id'], 'name' => $c['name'], 'phone' => $c['phone'], 'vehicle' => $c['vehicle'], 'plate' => $c['plate'], 'year' => $c['year'] ?? 0,
                'state' => $c['stage'] === 'candidate' ? 'candidate' : ($c['active'] ? 'active' : 'inactive'),
                'dossier' => $chk['state'], 'missing' => count($chk['missing'] ?? []), 'expired' => count($chk['expired'] ?? []),
                'charter' => \FCP\Horizon\Domain\DriverCharter::upToDate($c),
                'app' => DriverController::appLink($c),
            ];
        }, Fleets::drivers($f['id']));
        return $this->out(['ok' => true, 'fleet' => $this->publicFleet($f), 'drivers' => $drivers, 'docs' => $this->docs($f),
            'minYear' => \FCP\Horizon\Console\Finance::MIN_YEAR], 200);
    }

    /** @param array<string,mixed> $f @return array<string,mixed> */
    private function publicFleet(array $f): array
    {
        return ['id' => $f['id'], 'name' => $f['name'], 'contact' => $f['contact'], 'siret' => $f['siret'], 'address' => $f['address'], 'vat' => $f['vat']];
    }

    /** Pièces de la société : la plus récente de chaque catégorie. @param array<string,mixed> $f @return array<int,array<string,mixed>> */
    private function docs(array $f): array
    {
        $rows = [];
        try {
            $rows = (new Vault($this->config))->documents('partner', Fleets::vaultId($f['id']));
        } catch (\Throwable $e) {
            Logger::error('Fleet docs read failed', ['error' => $e->getMessage()]);
        }
        $today = wp_date('Y-m-d');
        $out = [];
        foreach (Fleets::DOCS as [$cat, $req]) {
            $cur = null;
            foreach ($rows as $d) {
                if ($d['category'] === $cat && in_array($d['status'], ['current', 'pending', 'refused'], true)) {
                    $cur = $d;
                    break; // la plus récente d'abord
                }
            }
            $until = (string) ($cur['valid_until'] ?? '');
            $state = $cur === null ? 'missing' : ($cur['status'] === 'current' && $until !== '' && $until < $today ? 'expired' : (string) $cur['status']);
            $out[] = ['cat' => $cat, 'label' => VaultCatalog::label('partner', $cat), 'required' => $req, 'dated' => VaultCatalog::CATEGORIES['partner'][$cat][1],
                'state' => $state, 'until' => $until, 'note' => ($cur['status'] ?? '') === 'refused' ? (string) ($cur['note'] ?? '') : ''];
        }
        return $out;
    }

    public function courses(WP_REST_Request $r): WP_REST_Response
    {
        $f = $this->fleet($r);
        if ($f === null) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 403);
        }
        $month = (string) $r->get_param('month');
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = wp_date('Y-m');
        }
        $from = $month . '-01';
        $to = wp_date('Y-m-t', (int) strtotime($from . ' 12:00:00'));
        $ids = array_column(Fleets::drivers($f['id']), 'name', 'id');
        try {
            $console = new ConsoleController($this->config);
            $rows = (new ConsoleRepository(new \FCP\Horizon\Data\SupabaseClient($this->config)))->between($from, $to);
            $items = [];
            foreach ($rows as $row) {
                $i = $console->present($row);
                $drv = (string) ($i['dispatch']['driver_id'] ?? '');
                if ($drv === '' || !isset($ids[$drv]) || in_array($i['status'], ['rejected', 'expired'], true)) {
                    continue;
                }
                $done = ($i['ride']['status'] ?? '') === 'done' || in_array($i['status'], ['mission', 'closed'], true);
                $items[] = [
                    'ref' => $i['ref'], 'date' => $i['date'], 'time' => $i['time'], 'driver' => $ids[$drv], 'driver_id' => $drv,
                    'route' => self::place((string) $i['origin']) . ' → ' . self::place((string) $i['destination']),
                    'range' => (string) ($i['range'] ?? ''), 'done' => $done, 'amount' => self::cost($row),
                ];
            }
        } catch (\Throwable $e) {
            Logger::error('Fleet courses failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Lecture impossible pour le moment.'], 503);
        }
        usort($items, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        return $this->out(['ok' => true, 'month' => $month, 'items' => $items], 200);
    }

    /** Part du chauffeur, calculée comme dans la Console (le prix client n'est jamais transmis). @param array<string,mixed> $row */
    private static function cost(array $row): ?float
    {
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        return \FCP\Horizon\Console\Finance::course($flex, $row['payments'] ?? [], (string) ($d['notes'] ?? ''), $d)['cost'];
    }

    /**
     * Lieu sans l'adresse du client : aéroport, gare, ou code postal et ville. Le gestionnaire voit le trajet,
     * pas le domicile des clients de la Maison.
     */
    public static function place(string $a): string
    {
        $k = \FCP\Horizon\Domain\Pricing\PriceCalculator::kindOf($a);
        $names = ['cdg' => 'Aéroport CDG', 'orly' => 'Aéroport d’Orly', 'lbg' => 'Le Bourget', 'bva' => 'Beauvais', 'disney' => 'Disneyland'];
        if ($k !== null && isset($names[$k])) {
            return $names[$k];
        }
        if ($k === 'gare') {
            return mb_substr(trim(explode(',', $a)[0]), 0, 40);
        }
        if (preg_match('/\b(\d{5})\s+([A-Za-zÀ-ÿ\' \-]{2,40})/u', $a, $m)) {
            return $m[1] . ' ' . trim($m[2]);
        }
        if (preg_match('/\b(\d{5})\b/', $a, $m)) {
            return $m[1];
        }
        return trim($a) === '' ? '—' : 'Adresse client';
    }

    public function addDriver(WP_REST_Request $r): WP_REST_Response
    {
        $f = $this->fleet($r);
        if ($f === null) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 403);
        }
        if (!(new RateLimiter(5))->allow('fleetdrv_' . $f['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $r->get_param($k)), 0, $n));
        $first = $t('first_name', 40);
        $last = $t('last_name', 40);
        $phone = $t('phone', 24);
        $email = sanitize_email((string) $r->get_param('email'));
        $year = (int) $r->get_param('year');
        $errors = [];
        if (mb_strlen($first) < 2) {
            $errors['first_name'] = 'Indiquez le prénom.';
        }
        if ($last === '') {
            $errors['last_name'] = 'Indiquez le nom.';
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 9) {
            $errors['phone'] = 'Indiquez son numéro (WhatsApp de préférence).';
        }
        if ($email !== '' && !is_email($email)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if ($t('vehicle', 60) === '') {
            $errors['vehicle'] = 'Indiquez le modèle du véhicule.';
        }
        if ($year < 2000 || $year > (int) wp_date('Y') + 1) {
            $errors['year'] = 'Indiquez l’année de première immatriculation (carte grise).';
        } elseif ($year < min(\FCP\Horizon\Console\Finance::MIN_YEAR)) {
            $errors['year'] = 'La Maison accepte les véhicules de ' . min(\FCP\Horizon\Console\Finance::MIN_YEAR) . ' et plus récents.';
        }
        if ($errors !== []) {
            return $this->out(['ok' => false, 'errors' => $errors, 'message' => (string) reset($errors)], 422);
        }
        foreach (Chauffeurs::all() as $x) {
            if (Chauffeurs::waDigits($x['phone']) !== '' && Chauffeurs::waDigits($x['phone']) === Chauffeurs::waDigits($phone)) {
                return $this->out(['ok' => false, 'message' => 'Ce chauffeur est déjà connu de la Maison. Écrivez-nous pour le rattacher à votre flotte.'], 409);
            }
        }
        if (count(Fleets::drivers($f['id'])) >= 60) {
            return $this->out(['ok' => false, 'message' => 'Nombre maximal de chauffeurs atteint. Écrivez à la Maison.'], 409);
        }
        $new = Chauffeurs::add([
            'name' => $first . ' ' . $last, 'phone' => $phone, 'email' => $email, 'source' => 'partner', 'fleet' => $f['id'],
            'vehicle' => $t('vehicle', 60), 'plate' => $t('plate', 16), 'year' => $year,
            'active' => false, 'stage' => 'candidate', 'applied' => wp_date('Y-m-d'),
            'dossier' => ['status' => 'flotte', 'company' => $f['name'], 'siret' => $f['siret']],
        ]);
        if ($new === null) {
            return $this->out(['ok' => false, 'message' => 'Enregistrement impossible. Réessayez.'], 500);
        }
        Logger::info('Chauffeur proposé par une flotte', ['driver' => $new['id'], 'fleet' => $f['id']]);
        $this->alert('Nouveau chauffeur proposé par ' . $f['name'] . ' : ' . $new['name'],
            $f['name'] . ' propose ' . $new['name'] . ' (' . $phone . ').' . "\nVéhicule : " . $new['vehicle'] . ' ' . $year . ' · ' . ($new['plate'] ?: '—')
            . ".\nLe chauffeur dépose ses pièces et signe la charte depuis son application. Validez-le dans la Console, onglet Chauffeurs : " . home_url('/console/'));
        return $this->out(['ok' => true, 'app' => DriverController::appLink($new), 'name' => $new['name']], 200);
    }

    public function document(WP_REST_Request $r): WP_REST_Response
    {
        $f = $this->fleet($r);
        if ($f === null) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 403);
        }
        if (!(new RateLimiter(10))->allow('fleetdoc_' . $f['id'])) {
            return $this->out(['ok' => false, 'message' => 'Trop d’envois. Réessayez dans une minute.'], 429);
        }
        $cat = (string) $r->get_param('cat');
        $allowed = array_column(array_filter(Fleets::DOCS, static fn ($d) => $d[0] !== 'contract'), 0);
        if (!in_array($cat, $allowed, true)) {
            return $this->out(['ok' => false, 'message' => 'Pièce inconnue.'], 422);
        }
        $until = (string) $r->get_param('until');
        if (VaultCatalog::CATEGORIES['partner'][$cat][1]) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) || $until < wp_date('Y-m-d')) {
                return $this->out(['ok' => false, 'message' => 'Indiquez la date de fin de validité de la pièce.'], 422);
            }
        } else {
            $until = '';
        }
        try {
            $file = Vault::decode((string) $r->get_param('file'));
            (new Vault($this->config))->deposit('partner', Fleets::vaultId($f['id']), $f['name'], $cat, $file['bin'], $file['mime'], $file['ext'],
                ['status' => 'pending', 'valid_until' => $until, 'source' => 'driver_app', 'by' => 'Espace flotte · ' . ($f['contact'] ?: $f['name'])]);
        } catch (\InvalidArgumentException $e) {
            return $this->out(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Logger::error('Fleet document failed', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Envoi impossible pour le moment.'], 503);
        }
        $this->alert('Pièce déposée par ' . $f['name'], $f['name'] . ' a déposé : ' . VaultCatalog::label('partner', $cat) . ".\nÀ valider dans la Console, onglet Classeur : " . home_url('/console/'));
        return $this->out(['ok' => true, 'docs' => $this->docs($f)], 200);
    }

    /* ---------- Console ---------- */

    public function consoleList(): WP_REST_Response
    {
        return $this->out(['ok' => true, 'fleets' => self::forConsole(Fleets::all())], 200);
    }

    public function consoleSave(WP_REST_Request $r): WP_REST_Response
    {
        $list = $r->get_param('fleets');
        if (!is_array($list)) {
            return $this->out(['ok' => false, 'message' => 'Liste invalide.'], 422);
        }
        $saved = Fleets::saveAll($list);
        // Les chauffeurs d'une flotte retirée redeviennent indépendants dans l'annuaire.
        $ids = array_column($saved, 'id');
        $drivers = Chauffeurs::all();
        $changed = false;
        foreach ($drivers as &$c) {
            if (($c['fleet'] ?? '') !== '' && !in_array($c['fleet'], $ids, true)) {
                $c['fleet'] = '';
                $changed = true;
            }
        }
        unset($c);
        if ($changed) {
            update_option(Chauffeurs::OPTION, $drivers, false);
        }
        return $this->out(['ok' => true, 'fleets' => self::forConsole($saved)], 200);
    }

    /** @param array<int,array<string,mixed>> $list @return array<int,array<string,mixed>> */
    public static function forConsole(array $list): array
    {
        return array_map(static function (array $f): array {
            $out = $f;
            unset($out['key']);
            $out['link'] = Fleets::link($f);
            $out['drivers'] = count(Fleets::drivers($f['id']));
            return $out;
        }, $list);
    }

    private function alert(string $subject, string $txt): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte flotte non envoyée', ['error' => $e->getMessage()]);
        }
    }

    private function out(array $data, int $code): WP_REST_Response
    {
        $res = new WP_REST_Response($data, $code);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }
}
