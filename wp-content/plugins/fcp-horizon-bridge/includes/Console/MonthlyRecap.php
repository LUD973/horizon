<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Application\PushNotifier;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Récapitulatif mensuel d'activité de chaque chauffeur (informatif : ce n'est pas une facture).
 *
 * Préparé le 1er du mois pour le mois écoulé : la Maison reçoit un e-mail, relit dans la Console
 * (onglet « Récapitulatifs ») et envoie en un clic. Le chauffeur le reçoit par e-mail et le retrouve
 * dans « Mes revenus ». Jamais de prix client, de marge ni de coordonnées client.
 *
 * L'auto-facturation hebdomadaire (SelfBilling) est mise de côté : SELFBILLING = false.
 */
final class MonthlyRecap
{
    public const OPTION = 'fcp_recaps';
    public const NOTICE = 'fcp_recaps_notice';
    /** Auto-facturation : mise de côté en attendant la facturation électronique (décision du 7 déc. 2026). */
    public const SELFBILLING = false;

    private const MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    private const TYPES = [
        'airport' => 'Transfert aéroport', 'station' => 'Transfert gare', 'transfer' => 'Transfert', 'city' => 'Trajet en ville', 'ville' => 'Trajet en ville',
        'hourly' => 'Mise à disposition', 'tour' => 'City tour', 'excursion' => 'Excursion', 'event' => 'Événement', 'group' => 'Groupe',
    ];
    private const RANGES = ['c' => 'Confort', 'e' => 'Business', 's' => 'Signature', 'v' => 'Van', 'w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => 'Groupe'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        // Le 1er du mois : la Maison est prévenue que les récapitulatifs du mois écoulé sont prêts à relire.
        add_action('fcp_horizon_recaps', [$this, 'notifyReady']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled('fcp_horizon_recaps')) {
                wp_schedule_event((int) strtotime('tomorrow 08:30:00', time()), 'daily', 'fcp_horizon_recaps');
            }
        });
    }

    /** @return array{0:string,1:string}|null premier et dernier jour d'un mois « 2026-11 » */
    public static function range(string $month): ?array
    {
        if (!preg_match('/^(\d{4})-(\d{2})$/', $month, $m) || (int) $m[2] < 1 || (int) $m[2] > 12) {
            return null;
        }
        $d = new \DateTimeImmutable($month . '-01');
        return [$d->format('Y-m-d'), $d->modify('last day of this month')->format('Y-m-d')];
    }

    public static function previousMonth(): string
    {
        return (new \DateTimeImmutable(wp_date('Y-m-01')))->modify('-1 month')->format('Y-m');
    }

    public static function label(string $month): string
    {
        $r = self::range($month);
        return $r === null ? $month : self::MONTHS[(int) substr($month, 5, 2) - 1] . ' ' . substr($month, 0, 4);
    }

    /**
     * Récapitulatif d'un chauffeur pour un mois.
     *
     * @param array<string,mixed> $driver
     * @param array<int,array<string,mixed>> $items courses présentées (ConsoleController::present, avec finance)
     * @return array<string,mixed>
     */
    public static function build(array $driver, string $month, array $items): array
    {
        $lines = [];
        $missing = 0;
        $fees = ['toll' => 0.0, 'parking' => 0.0, 'wait' => 0];
        foreach ($items as $i) {
            if (($i['dispatch']['driver_id'] ?? '') !== $driver['id'] || in_array($i['status'], ['rejected', 'expired'], true)) {
                continue;
            }
            $done = ($i['ride']['status'] ?? '') === 'done' || in_array($i['status'], ['mission', 'closed'], true);
            if (!$done) {
                continue;
            }
            $cost = $i['finance']['cost'] ?? null;
            if ($cost === null) {
                $missing++;
            }
            $close = is_array($i['ride']['close'] ?? null) ? $i['ride']['close'] : [];
            $toll = (float) ($close['toll'] ?? 0);
            $park = (float) ($close['parking'] ?? 0);
            $wait = (int) ($close['wait'] ?? 0);
            $fees['toll'] += $toll;
            $fees['parking'] += $park;
            $fees['wait'] += $wait;
            $extras = [];
            if (!empty($i['finance']['bonus'])) {
                $extras[] = 'prime ' . self::eur((float) $i['finance']['bonus']);
            }
            if (str_contains((string) ($i['finance']['costSource'] ?? ''), 'supplément')) {
                $extras[] = 'supplément de mise à disposition inclus';
            }
            if (($i['lost']['state'] ?? '') === 'returned' || ($i['lost']['state'] ?? '') === 'paid') {
                $extras[] = 'restitution d’objet incluse';
            }
            $lines[] = [
                'ref'    => (string) $i['ref'],
                'date'   => (string) $i['date'],
                'time'   => (string) $i['time'],
                'route'  => trim(($i['origin'] ?: '—') . ' → ' . ($i['destination'] ?: '—')),
                'type'   => self::TYPES[(string) $i['sub']] ?? 'Mission',
                'range'  => self::RANGES[(string) ($i['range'] ?? '')] ?? '',
                'amount' => $cost !== null ? round((float) $cost, 2) : null,
                'fees'   => array_filter(['toll' => $toll, 'parking' => $park, 'wait' => $wait]),
                'extras' => $extras,
            ];
        }
        usort($lines, static fn ($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
        $sent = self::find((string) $driver['id'], $month);
        return [
            'month'   => $month,
            'label'   => self::label($month),
            'driver'  => ['id' => (string) $driver['id'], 'name' => (string) $driver['name'], 'company' => (string) ($driver['dossier']['company'] ?? ''), 'email' => (string) ($driver['email'] ?? '')],
            'lines'   => $lines,
            'count'   => count($lines),
            'total'   => round(array_sum(array_map(static fn ($l) => (float) ($l['amount'] ?? 0), $lines)), 2),
            'fees'    => ['toll' => round($fees['toll'], 2), 'parking' => round($fees['parking'], 2), 'wait' => $fees['wait']],
            'missing' => $missing,
            'sent'    => $sent !== null ? ['at' => $sent['sent_at'], 'by' => $sent['by'], 'total' => $sent['total'], 'changed' => abs((float) $sent['total'] - round(array_sum(array_map(static fn ($l) => (float) ($l['amount'] ?? 0), $lines)), 2)) > 0.009 || (int) $sent['count'] !== count($lines)] : null,
        ];
    }

    /** @return array<string,mixed>|null */
    public static function find(string $driverId, string $month): ?array
    {
        $all = get_option(self::OPTION, []);
        return is_array($all) && isset($all[$driverId . '|' . $month]) ? $all[$driverId . '|' . $month] : null;
    }

    /**
     * Envoi au chauffeur (e-mail + notification), copie gardée pour son application.
     *
     * @param array<string,mixed> $recap
     */
    public function send(array $recap, string $by): bool
    {
        if ($recap['count'] === 0 || $recap['missing'] > 0) {
            throw new \RuntimeException($recap['count'] === 0 ? 'empty' : 'missing');
        }
        $c = Chauffeurs::find($recap['driver']['id']);
        if ($c === null) {
            throw new \RuntimeException('driver');
        }
        $mailed = false;
        if (is_email($c['email'] ?? '')) {
            [$subject, $html, $text] = self::render($recap);
            $brevo = new BrevoClient($this->config);
            if ($brevo->isConfigured() && $this->config->get('FCP_MAIL_FROM') !== '') {
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige', (string) $c['email'], $subject, $html, $text);
                $mailed = true;
            }
        }
        try {
            (new PushNotifier($this->config))->notify('d:' . $c['id'], [
                'title' => 'Votre récapitulatif de ' . $recap['label'],
                'body'  => $recap['count'] . ' mission' . ($recap['count'] > 1 ? 's' : '') . ' · ' . self::eur((float) $recap['total']),
                'url'   => \FCP\Horizon\Api\DriverController::appLink($c) . '&tab=revenus',
                'tag'   => 'recap-' . $recap['month'],
            ], 7 * DAY_IN_SECONDS);
        } catch (\Throwable $e) {
            Logger::error('Récapitulatif : notification non envoyée', ['error' => $e->getMessage()]);
        }
        $all = get_option(self::OPTION, []);
        $all = is_array($all) ? $all : [];
        $all[$recap['driver']['id'] . '|' . $recap['month']] = [
            'driverId' => $recap['driver']['id'], 'driver' => $recap['driver']['name'], 'month' => $recap['month'], 'label' => $recap['label'],
            'count' => $recap['count'], 'total' => $recap['total'], 'fees' => $recap['fees'], 'lines' => $recap['lines'],
            'sent_at' => gmdate('c'), 'by' => $by, 'mailed' => $mailed,
        ];
        if (count($all) > 1200) {
            $all = array_slice($all, -1200, null, true);
        }
        update_option(self::OPTION, $all, false);
        return $mailed;
    }

    /** Récapitulatifs envoyés à un chauffeur, du plus récent au plus ancien. @return array<int,array<string,mixed>> */
    public static function forDriver(string $driverId, int $limit = 24): array
    {
        $all = get_option(self::OPTION, []);
        $rows = array_values(array_filter(is_array($all) ? $all : [], static fn ($r) => ($r['driverId'] ?? '') === $driverId));
        usort($rows, static fn ($a, $b) => strcmp($b['month'], $a['month']));
        return array_map(static fn ($r) => array_intersect_key($r, array_flip(['month', 'label', 'count', 'total', 'fees', 'lines', 'sent_at'])), array_slice($rows, 0, $limit));
    }

    /** Le 1er du mois : e-mail à la Maison « récapitulatifs prêts à relire » (une fois par mois). */
    public function notifyReady(): void
    {
        if (wp_date('j') !== '1') {
            return;
        }
        $month = self::previousMonth();
        if (get_option(self::NOTICE) === $month) {
            return;
        }
        update_option(self::NOTICE, $month, false);
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if ($brevo->isConfigured() && $to !== '' && $this->config->get('FCP_MAIL_FROM') !== '') {
                $txt = 'Les récapitulatifs de ' . self::label($month) . " sont prêts.\nRelisez-les dans la Console, onglet « Récapitulatifs », puis envoyez-les aux chauffeurs en un clic : "
                    . home_url('/console/') . "\nRien n'est envoyé aux chauffeurs sans votre validation.";
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Récapitulatifs chauffeurs de ' . self::label($month) . ' à relire', '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
            }
        } catch (\Throwable $e) {
            Logger::error('Récapitulatifs : Maison non prévenue', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed> $r @return array{0:string,1:string,2:string} sujet, HTML, texte */
    public static function render(array $r): array
    {
        $e = static fn ($s): string => esc_html((string) $s);
        $subject = 'Votre récapitulatif de ' . $r['label'] . ' · French Class Prestige';
        $rows = '';
        $txt = [];
        foreach ($r['lines'] as $l) {
            $d = wp_date('d/m', strtotime($l['date'] . ' 12:00:00') ?: time());
            $more = [];
            if (!empty($l['fees']['toll'])) {
                $more[] = 'péage ' . self::eur((float) $l['fees']['toll']);
            }
            if (!empty($l['fees']['parking'])) {
                $more[] = 'parking ' . self::eur((float) $l['fees']['parking']);
            }
            if (!empty($l['fees']['wait'])) {
                $more[] = 'attente ' . (int) $l['fees']['wait'] . ' min';
            }
            $more = array_merge($more, $l['extras']);
            $rows .= '<tr><td style="padding:10px 8px;border-bottom:1px solid #e9e2d3;white-space:nowrap;vertical-align:top">' . $e($d) . '<br><span style="color:#7a7364">' . $e($l['time']) . '</span></td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #e9e2d3;vertical-align:top">' . $e($l['type']) . ($l['range'] !== '' ? ' · ' . $e($l['range']) : '') . '<br><span style="color:#7a7364;font-size:13px">' . $e($l['route']) . '</span>'
                . ($more ? '<br><span style="color:#9a7b3f;font-size:12px">' . $e(implode(' · ', $more)) . '</span>' : '') . '</td>'
                . '<td style="padding:10px 8px;border-bottom:1px solid #e9e2d3;text-align:right;white-space:nowrap;vertical-align:top">' . $e(self::eur((float) $l['amount'])) . '</td></tr>';
            $txt[] = $d . ' ' . $l['time'] . ' · ' . $l['type'] . ($l['range'] !== '' ? ' · ' . $l['range'] : '') . ' · ' . $l['route'] . ' · ' . self::eur((float) $l['amount']) . ($more ? ' (' . implode(', ', $more) . ')' : '');
        }
        $f = $r['fees'];
        $feesTxt = array_filter([
            $f['toll'] > 0 ? 'péages ' . self::eur((float) $f['toll']) : '',
            $f['parking'] > 0 ? 'parkings ' . self::eur((float) $f['parking']) : '',
            $f['wait'] > 0 ? 'attente ' . (int) $f['wait'] . ' min' : '',
        ]);
        $name = $r['driver']['company'] !== '' ? $r['driver']['name'] . ' · ' . $r['driver']['company'] : $r['driver']['name'];
        $html = '<div style="background:#F6F1E7;padding:28px 0;font-family:Helvetica,Arial,sans-serif;color:#0B1F3A">'
            . '<div style="max-width:640px;margin:0 auto;background:#fff;border-top:3px solid #C6A15B">'
            . '<div style="background:#0B1F3A;color:#F6F1E7;padding:22px 26px"><div style="font-family:Georgia,serif;font-size:22px">French Class Prestige</div>'
            . '<div style="font-size:11px;letter-spacing:2px;text-transform:uppercase;color:#C9A867;margin-top:6px">Récapitulatif d’activité · ' . $e($r['label']) . '</div></div>'
            . '<div style="padding:24px 26px">'
            . '<p style="margin:0 0 6px">Bonjour ' . $e(strtok($r['driver']['name'], ' ') ?: $r['driver']['name']) . ',</p>'
            . '<p style="margin:0 0 18px;line-height:1.55">Voici le récapitulatif de vos missions pour la Maison en ' . $e($r['label']) . '. Merci pour votre travail.</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px"><tr><td style="padding:12px;background:#F6F1E7">Missions<br><b style="font-size:20px">' . (int) $r['count'] . '</b></td>'
            . '<td style="padding:12px;background:#F6F1E7;text-align:right">Total du mois<br><b style="font-size:20px">' . $e(self::eur((float) $r['total'])) . '</b></td></tr></table>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px;margin-top:18px"><thead><tr>'
            . '<th style="text-align:left;padding:6px 8px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#9a7b3f;border-bottom:1px solid #C6A15B">Date</th>'
            . '<th style="text-align:left;padding:6px 8px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#9a7b3f;border-bottom:1px solid #C6A15B">Mission</th>'
            . '<th style="text-align:right;padding:6px 8px;font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#9a7b3f;border-bottom:1px solid #C6A15B">Montant</th></tr></thead><tbody>' . $rows . '</tbody></table>'
            . ($feesTxt ? '<p style="margin:16px 0 0;font-size:13px;color:#4a4a4a">Frais déclarés dans le mois : ' . $e(implode(' · ', $feesTxt)) . '.</p>' : '')
            . '<p style="margin:22px 0 0;font-size:13px;line-height:1.55;color:#4a4a4a">Un écart, une mission manquante ? Répondez simplement à la Maison sur WhatsApp au +33 6 56 89 86 11 : nous corrigeons ensemble.</p>'
            . '<p style="margin:18px 0 0;font-size:11px;color:#7a7364">Document récapitulatif établi pour ' . $e($name) . '. Ce document n’est pas une facture.</p>'
            . '</div></div></div>';
        $text = "Récapitulatif d'activité · " . $r['label'] . "\n" . $name . "\n\n" . $r['count'] . ' mission(s) · total ' . self::eur((float) $r['total']) . "\n\n" . implode("\n", $txt)
            . ($feesTxt ? "\n\nFrais déclarés : " . implode(' · ', $feesTxt) : '') . "\n\nUn écart ? Écrivez à la Maison sur WhatsApp au +33 6 56 89 86 11.\nCe document n'est pas une facture.";
        return [$subject, $html, $text];
    }

    private static function eur(float $v): string
    {
        return number_format($v, $v == floor($v) ? 0 : 2, ',', ' ') . ' €';
    }
}
