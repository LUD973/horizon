<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Finance;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Reçu de course, à la marque de la Maison : page autonome /recu/?r=REF&s=SIGNATURE (lien signé, sans connexion),
 * ouverte depuis Mon espace, l'e-mail de fin de course ou la notification. Imprimable et enregistrable en PDF.
 * Disponible une fois la course terminée. Jamais la rémunération du chauffeur ni son nom complet.
 */
final class Receipt
{
    private const PATH = '/recu';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'serve'], 1);
    }

    public static function sign(string $ref): string
    {
        return substr(hash_hmac('sha256', 'receipt|' . $ref, DriverController::secret()), 0, 20);
    }

    public static function link(string $ref): string
    {
        return home_url(self::PATH . '/?r=' . rawurlencode($ref) . '&s=' . self::sign($ref));
    }

    /** La course est terminée (le chauffeur l'a clôturée) : le reçu peut être montré. */
    public static function ready(array $flex): bool
    {
        return !empty($flex['ride']['at']['done']) || (string) ($flex['ride']['status'] ?? '') === 'done';
    }

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . self::PATH) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        $ref = isset($_GET['r']) ? sanitize_text_field(wp_unslash((string) $_GET['r'])) : '';
        $sig = isset($_GET['s']) ? sanitize_text_field(wp_unslash((string) $_GET['s'])) : '';
        $row = null;
        if ($ref !== '' && hash_equals(self::sign($ref), $sig)) {
            try {
                $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
            } catch (\Throwable $e) {
                Logger::error('Reçu illisible', ['ref' => $ref, 'error' => $e->getMessage()]);
            }
        }
        status_header(200);
        echo $this->page($row);
        exit;
    }

    /** @param array<string,mixed>|null $row */
    private function page(?array $row): string
    {
        $css = 'body{margin:0;background:#F6F1E7;color:#0B1F3A;font:16px/1.55 Jost,system-ui,sans-serif}main{max-width:640px;margin:0 auto;padding:32px 20px 56px}'
            . '.sheet{background:#fff;border:1px solid #e5dcc8;padding:36px 32px}.k{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#7A5C2B}'
            . 'h1{font:500 36px/1.1 "Cormorant Garamond",Georgia,serif;margin:10px 0 4px}.sub{color:#5b6475;font-size:14px;margin:0 0 24px}'
            . '.r{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid #eee5d3;font-size:15px}.r span:first-child{color:#7A5C2B}.r span:last-child{text-align:right}'
            . '.tot{display:flex;justify-content:space-between;align-items:baseline;margin-top:18px;padding-top:14px;border-top:2px solid #0B1F3A}.tot b{font:500 30px "Cormorant Garamond",Georgia,serif}'
            . '.legal{font-size:12px;color:#5b6475;margin-top:28px;line-height:1.6}.acts{margin-top:22px;display:flex;gap:10px;flex-wrap:wrap}'
            . '.btn{display:inline-block;padding:13px 22px;background:#0B1F3A;color:#F6F1E7;text-decoration:none;border:0;font:500 12px Jost,sans-serif;letter-spacing:.16em;text-transform:uppercase;cursor:pointer}.btn.g{background:transparent;color:#0B1F3A;border:1px solid #0B1F3A}'
            . '@media print{body{background:#fff}main{padding:0}.sheet{border:0}.acts{display:none}}';
        $head = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Reçu · French Class Prestige</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>' . $css . '</style></head><body><main><div class="sheet"><span class="k">French Class Prestige</span>';
        $foot = '</div></main></body></html>';
        $espace = esc_url(home_url('/mon-espace/'));
        if ($row === null) {
            return $head . '<h1>Reçu indisponible</h1><p class="sub">Ce lien n’est pas valide. Retrouvez vos reçus dans votre espace.</p><div class="acts"><a class="btn" href="' . $espace . '">Mon espace</a></div>' . $foot;
        }
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $ref = (string) $row['public_reference'];
        if (!self::ready($flex)) {
            return $head . '<h1>Reçu bientôt disponible</h1><p class="sub">Le reçu de la course ' . esc_html($ref) . ' sera prêt dès la fin du trajet.</p><div class="acts"><a class="btn" href="' . $espace . '">Mon espace</a></div>' . $foot;
        }
        $fin = Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($d['notes'] ?? ''), $d);
        $L = MissionOrder::legal();
        $eur = static fn (float $v): string => number_format($v, 2, ',', "\u{202F}") . "\u{00A0}€";
        $date = (string) ($d['service_date'] ?? '');
        $when = $date !== '' ? wp_date('l j F Y', (int) strtotime($date . ' 12:00:00')) : '';
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $done = (string) ($flex['ride']['at']['done'] ?? '');
        $range = ['c' => 'Confort', 'e' => 'Business', 's' => 'Signature', 'v' => 'Van', 'w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => 'Groupe'][$flex['range'] ?? ''] ?? '';
        $c = $row['contact'] ?? [];
        $client = trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? ''));
        $org = trim((string) ($flex['organization'] ?? ''));
        $driver = trim((string) strtok((string) ($flex['dispatch']['name'] ?? ''), ' '));
        $paid = null;
        foreach (is_array($row['payments'] ?? null) ? $row['payments'] : [] as $p) {
            if (($p['status'] ?? '') === 'paid') {
                $paid = $p;
            }
        }
        $rows = array_filter([
            ['Référence', $ref],
            ['Client', $client . ($org !== '' ? ' · ' . $org : '')],
            ['Date', trim($when . ($time !== '' ? ' à ' . str_replace(':', ' h ', $time) : ''))],
            ['Départ', (string) ($d['origin'] ?? '')],
            ['Arrivée', (string) ($d['destination'] ?? '')],
            !empty($flex['hours']) ? ['Mise à disposition', rtrim(rtrim(number_format((float) $flex['hours'], 1, ',', ''), '0'), ',') . ' h'] : null,
            ['Gamme', $range],
            ['Chauffeur', $driver],
            ['Fin de course', $done !== '' ? wp_date('j F Y à H \h i', (int) strtotime($done)) : ''],
        ], static fn ($r) => is_array($r) && $r[1] !== '');
        $h = $head . '<h1>Reçu de course</h1><p class="sub">Merci d’avoir voyagé avec la Maison.</p>';
        foreach ($rows as $r) {
            $h .= '<div class="r"><span>' . esc_html($r[0]) . '</span><span>' . esc_html($r[1]) . '</span></div>';
        }
        if ($fin['price'] !== null) {
            $h .= '<div class="r"><span>Montant hors taxes</span><span>' . $eur((float) $fin['ht']) . '</span></div>'
                . '<div class="r"><span>TVA 10 % (transport de personnes)</span><span>' . $eur((float) $fin['vat']) . '</span></div>'
                . '<div class="tot"><span class="k">Total TTC</span><b>' . $eur((float) $fin['price']) . '</b></div>'
                . '<p class="sub" style="margin:10px 0 0">' . ($paid !== null ? 'Réglé par carte' . (!empty($paid['paid_at']) ? ' le ' . esc_html(wp_date('j F Y', (int) strtotime((string) $paid['paid_at']))) : '') . '.' : 'Règlement selon les conditions convenues avec la Maison.') . '</p>';
        } else {
            $h .= '<p class="sub" style="margin-top:18px">Le montant de cette course vous est communiqué par la Maison.</p>';
        }
        $h .= '<div class="acts"><button class="btn" onclick="window.print()">Imprimer ou enregistrer en PDF</button><a class="btn g" href="' . $espace . '">Mon espace</a></div>'
            . '<p class="legal">' . esc_html($L['company']) . ' · ' . esc_html($L['address']) . ' · SIRET ' . esc_html($L['siret'])
            . ($L['evtc'] !== '' ? ' · Registre VTC ' . esc_html($L['evtc']) : '') . '<br>Une facture à votre nom ou à celui de votre société vous est adressée sur simple demande : '
            . esc_html($L['phone']) . '.</p>';
        return $h . $foot;
    }
}
