<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\ClientLang as L;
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
        if (isset($_GET['pdf']) && $row !== null && self::ready(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [])) {
            $pdf = $this->pdf($row);
            status_header(200);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . (\FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr')) ? 'Receipt-' : 'Recu-') . preg_replace('/[^A-Za-z0-9-]/', '', (string) $row['public_reference']) . '.pdf"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
        status_header(200);
        echo $this->page($row);
        exit;
    }

    /** @param array<string,mixed>|null $row */
    private function page(?array $row): string
    {
        return L::run(\FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr')), fn (): string => $this->render($row));
    }

    /** @param array<string,mixed>|null $row */
    private function render(?array $row): string
    {
        $css = 'body{margin:0;background:#F6F1E7;color:#0B1F3A;font:16px/1.55 Jost,system-ui,sans-serif}main{max-width:640px;margin:0 auto;padding:32px 20px 56px}'
            . '.sheet{background:#fff;border:1px solid #e5dcc8;padding:36px 32px}.k{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#7A5C2B}'
            . 'h1{font:500 36px/1.1 "Cormorant Garamond",Georgia,serif;margin:10px 0 4px}.sub{color:#5b6475;font-size:14px;margin:0 0 24px}'
            . '.r{display:flex;justify-content:space-between;gap:16px;padding:10px 0;border-bottom:1px solid #eee5d3;font-size:15px}.r span:first-child{color:#7A5C2B}.r span:last-child{text-align:right}'
            . '.tot{display:flex;justify-content:space-between;align-items:baseline;margin-top:18px;padding-top:14px;border-top:2px solid #0B1F3A}.tot b{font:500 30px "Cormorant Garamond",Georgia,serif}'
            . '.legal{font-size:12px;color:#5b6475;margin-top:28px;line-height:1.6}.acts{margin-top:22px;display:flex;gap:10px;flex-wrap:wrap}'
            . '.btn{display:inline-block;padding:13px 22px;background:#0B1F3A;color:#F6F1E7;text-decoration:none;border:0;font:500 12px Jost,sans-serif;letter-spacing:.16em;text-transform:uppercase;cursor:pointer}.btn.g{background:transparent;color:#0B1F3A;border:1px solid #0B1F3A}'
            . '@media print{body{background:#fff}main{padding:0}.sheet{border:0}.acts{display:none}}';
        $head = '<!doctype html><html lang="' . (L::en() ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>' . L::t('Reçu · French Class Prestige') . '</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>' . $css . '</style></head><body><main><div class="sheet"><span class="k">French Class Prestige</span>';
        $foot = '</div></main></body></html>';
        $espace = esc_url(home_url(L::en() ? '/en/my-space/' : '/mon-espace/'));
        if ($row === null) {
            return $head . '<h1>' . L::t('Reçu indisponible') . '</h1><p class="sub">' . L::t('Ce lien n’est pas valide. Retrouvez vos reçus dans votre espace.') . '</p><div class="acts"><a class="btn" href="' . $espace . '">' . L::t('Mon espace') . '</a></div>' . $foot;
        }
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $ref = (string) $row['public_reference'];
        if (!self::ready($flex)) {
            return $head . '<h1>' . L::t('Reçu bientôt disponible') . '</h1><p class="sub">' . L::t('Le reçu de la course ') . esc_html($ref) . L::t(' sera prêt dès la fin du trajet.') . '</p><div class="acts"><a class="btn" href="' . $espace . '">' . L::t('Mon espace') . '</a></div>' . $foot;
        }
        ['fin' => $fin, 'rows' => $rows, 'paid' => $paid, 'legal' => $L, 'co2' => $co2] = $this->facts($row);
        $eur = static fn (float $v): string => L::en() ? '€' . number_format($v, 2) : number_format($v, 2, ',', "\u{202F}") . "\u{00A0}€";
        $h = $head . '<h1>' . L::t('Reçu de course') . '</h1><p class="sub">' . L::t('Merci d’avoir voyagé avec la Maison.') . '</p>';
        foreach ($rows as $r) {
            $h .= '<div class="r"><span>' . esc_html($r[0]) . '</span><span>' . esc_html($r[1]) . '</span></div>';
        }
        if ($fin['price'] !== null) {
            $h .= '<div class="r"><span>' . L::t('Montant hors taxes') . '</span><span>' . $eur((float) $fin['ht']) . '</span></div>'
                . '<div class="r"><span>' . L::t('TVA 10 % (transport de personnes)') . '</span><span>' . $eur((float) $fin['vat']) . '</span></div>'
                . '<div class="tot"><span class="k">' . L::t('Total TTC') . '</span><b>' . $eur((float) $fin['price']) . '</b></div>'
                . '<p class="sub" style="margin:10px 0 0">' . esc_html(self::paidText($paid)) . '</p>';
        } else {
            $h .= '<p class="sub" style="margin-top:18px">' . L::t('Le montant de cette course vous est communiqué par la Maison.') . '</p>';
        }
        $pdfUrl = esc_url(add_query_arg('pdf', '1', self::link($ref)));
        $h .= '<div class="acts"><a class="btn" href="' . $pdfUrl . '" download>' . L::t('Télécharger le reçu (PDF)') . '</a><button class="btn g" onclick="try{window.print()}catch(e){}">' . L::t('Imprimer') . '</button><a class="btn g" href="' . esc_url(Review::link($ref)) . '">' . L::t('Noter ce trajet') . '</a></div>'
            . '<p class="legal">' . esc_html($L['company']) . ' · ' . esc_html($L['address']) . ' · SIRET ' . esc_html($L['siret'])
            . ($L['evtc'] !== '' ? ' · ' . L::t('Registre VTC ') . esc_html($L['evtc']) : '') . '<br>' . L::t('Une facture à votre nom ou à celui de votre société vous est adressée sur simple demande : ')
            . esc_html($L['phone']) . '.<br>' . esc_html(\FCP\Horizon\Support\Mediation::short(L::en() ? 'en' : 'fr')) . '.' . ($co2 !== null ? '<br>' . esc_html(CarbonService::method(L::en())) : '') . '</p>';
        return $h . $foot;
    }

    /** Les éléments du reçu, communs à la page et au PDF. @param array<string,mixed> $row @return array<string,mixed> */
    private function facts(array $row): array
    {
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $ref = (string) $row['public_reference'];
        $fin = Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($d['notes'] ?? ''), $d);
        // CO₂ de la course : enregistré en fin de course ; calculé ici pour les courses plus anciennes.
        $co2 = is_array($flex['co2'] ?? null) && !empty($flex['co2']['final']) ? $flex['co2'] : (new CarbonService($this->config))->ensure($row, true);
        $L = MissionOrder::legal();
        $date = (string) ($d['service_date'] ?? '');
        $when = $date !== '' ? L::date((int) strtotime($date . ' 12:00:00'), 'l j F Y', 'l j F Y') : '';
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $done = (string) ($flex['ride']['at']['done'] ?? '');
        $range = ['c' => L::t('Confort'), 'e' => 'Business', 's' => 'First', 'v' => 'Van', 'w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => L::t('Groupe')][$flex['range'] ?? ''] ?? '';
        $c = $row['contact'] ?? [];
        $client = trim((string) ($c['first_name'] ?? '') . ' ' . (string) ($c['last_name'] ?? ''));
        $org = trim((string) ($flex['organization'] ?? ''));
        $driver = mb_convert_case(trim((string) strtok((string) ($flex['dispatch']['name'] ?? ''), ' ')), MB_CASE_TITLE, 'UTF-8');
        $paid = null;
        foreach (is_array($row['payments'] ?? null) ? $row['payments'] : [] as $p) {
            if (in_array($p['status'] ?? '', ['paid', 'refunded', 'partially_refunded', 'offered'], true)) {
                $paid = $p;
            }
        }
        // Retour compris dans le prix de l'aller : pas de « total 0 € » sur le reçu du client.
        $of = (string) ($flex['return_of'] ?? '');
        $within = $of !== '' && $fin['price'] !== null && (float) $fin['price'] === 0.0;
        if ($within) {
            $fin['price'] = null;
        }
        $rows = array_filter([
            [L::t('Référence'), $ref],
            $within ? [L::t('Règlement'), L::t('Compris dans la réservation ') . $of] : null,
            ['Client', $client . ($org !== '' ? ' · ' . $org : '')],
            ['Date', $time !== '' && $when !== '' ? L::t('%s à %s', $when, L::en() ? $time : str_replace(':', ' h ', $time)) : $when],
            [L::t('Départ'), (string) ($d['origin'] ?? '')],
            [L::t('Arrivée'), (string) ($d['destination'] ?? '')],
            !empty($flex['hours']) ? [L::t('Mise à disposition'), rtrim(rtrim(number_format((float) $flex['hours'], 1, L::en() ? '.' : ',', ''), '0'), ',.') . ' h'] : null,
            [L::t('Gamme'), $range],
            ['Chauffeur', $driver],
            [L::t('Fin de course'), $done !== '' ? L::date((int) strtotime($done), 'j F Y à H \h i', 'j F Y \a\t H:i') : ''],
            [L::t('Émissions de CO₂'), self::co2Text($co2)],
        ], static fn ($r) => is_array($r) && $r[1] !== '');
        return ['fin' => $fin, 'rows' => array_values($rows), 'paid' => $paid, 'legal' => $L, 'co2' => $co2];
    }

    /** « 4,2 kg CO₂e · 21 km parcourus ». @param array<string,mixed>|null $c */
    private static function co2Text(?array $c): string
    {
        if ($c === null || !isset($c['kg'])) {
            return '';
        }
        $km = (int) ($c['km'] ?? 0);
        return \FCP\Horizon\Domain\Carbon::format((float) $c['kg'], L::en()) . ($km > 0 ? ' · ' . $km . L::t(' km parcourus') : '');
    }

    /** Texte du règlement. @param array<string,mixed>|null $paid */
    private static function paidText(?array $paid): string
    {
        if ($paid !== null && ($paid['status'] ?? '') === 'offered') {
            return L::t('Offert par la Maison.');
        }
        if ($paid !== null && ($paid['status'] ?? '') !== 'paid') {
            $part = !empty($paid['refunded_cents']) ? ' (' . (L::en() ? '€' . number_format((int) $paid['refunded_cents'] / 100, 2) : number_format((int) $paid['refunded_cents'] / 100, 2, ',', ' ') . ' €') . ')' : '';
            return ($paid['status'] === 'refunded' ? L::t('Réglé par carte, puis remboursé') : L::t('Réglé par carte, puis remboursé en partie') . $part) . '.';
        }
        return $paid !== null ? (!empty($paid['paid_at']) ? L::t('Réglé par carte le %s.', L::date((int) strtotime((string) $paid['paid_at']), 'j F Y', 'j F Y')) : L::t('Réglé par carte.')) : L::t('Règlement selon les conditions convenues avec la Maison.');
    }

    /** Reçu en PDF (téléchargement direct : fonctionne dans tous les navigateurs, y compris celui de WhatsApp). @param array<string,mixed> $row */
    private function pdf(array $row): string
    {
        return L::run(\FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr')), fn (): string => $this->renderPdf($row));
    }

    /** @param array<string,mixed> $row */
    private function renderPdf(array $row): string
    {
        ['fin' => $fin, 'rows' => $rows, 'paid' => $paid, 'legal' => $L, 'co2' => $co2] = $this->facts($row);
        $eur = static fn (float $v): string => L::en() ? '€' . number_format($v, 2) : number_format($v, 2, ',', ' ') . ' €';
        $p = new \FCP\Horizon\Support\SimplePdf();
        $navy = [0.043, 0.122, 0.227];
        $gold = [0.478, 0.361, 0.169];
        $grey = [0.36, 0.39, 0.46];
        $y = 780;
        $p->text(60, $y, 'FRENCH CLASS PRESTIGE', 9, 'B', $gold, 2.2);
        $y -= 40;
        $p->text(60, $y, L::t('Reçu de course'), 26, 'T', $navy);
        $y -= 20;
        $p->text(60, $y, L::t('Merci d’avoir voyagé avec la Maison.'), 10.5, 'R', $grey);
        $y -= 30;
        foreach ($rows as [$k, $v]) {
            $lines = explode("\n", wordwrap((string) $v, 58, "\n", true));
            $p->text(60, $y, (string) $k, 10.5, 'R', $gold);
            foreach ($lines as $i => $l) {
                $p->text(200, $y - $i * 14, $l, 10.5, 'R', $navy);
            }
            $y -= 14 * count($lines) + 10;
            $p->line(60, $y + 4, 535, $y + 4, [0.9, 0.86, 0.78], 0.6);
            $y -= 8;
        }
        if ($fin['price'] !== null) {
            $p->text(60, $y, L::t('Montant hors taxes'), 10.5, 'R', $gold);
            $p->text(260, $y, $eur((float) $fin['ht']), 10.5, 'R', $navy);
            $y -= 22;
            $p->text(60, $y, L::t('TVA 10 % (transport de personnes)'), 10.5, 'R', $gold);
            $p->text(260, $y, $eur((float) $fin['vat']), 10.5, 'R', $navy);
            $y -= 16;
            $p->line(60, $y, 535, $y, $navy, 1.6);
            $y -= 30;
            $p->text(60, $y + 4, L::t('TOTAL TTC'), 9, 'B', $gold, 2.2);
            $p->text(200, $y, $eur((float) $fin['price']), 24, 'T', $navy);
            $y -= 22;
            $p->text(60, $y, self::paidText($paid), 10.5, 'R', $grey);
        } else {
            $p->text(60, $y, L::t('Le montant de cette course vous est communiqué par la Maison.'), 10.5, 'R', $grey);
        }
        $legal = $L['company'] . ' · ' . $L['address'] . ' · SIRET ' . $L['siret'] . ($L['evtc'] !== '' ? ' · ' . L::t('Registre VTC ') . $L['evtc'] : '');
        $p->text(60, 90, $legal, 8.5, 'R', $grey);
        $p->text(60, 104, \FCP\Horizon\Support\Mediation::short(L::en() ? 'en' : 'fr') . '.', 8.5, 'R', $grey);
        $p->text(60, 76, L::t('Une facture à votre nom ou à celui de votre société vous est adressée sur simple demande : ') . $L['phone'] . '.', 8.5, 'R', $grey);
        if ($co2 !== null) {
            foreach (explode("\n", wordwrap(CarbonService::method(L::en()), 112, "\n", true)) as $i => $l) {
                $p->text(60, 62 - $i * 12, $l, 8.5, 'R', $grey);
            }
        }
        return $p->output();
    }
}
