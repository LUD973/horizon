<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Pièces du dossier chauffeur envoyées depuis l'application (photo ou PDF),
 * rangées dans un dossier privé interdit d'accès direct et servies uniquement par l'API
 * (le chauffeur concerné, le gérant). Rappels automatiques avant échéance.
 * Classeur (migration 011) : plus aucune pièce n'est effacée ; une pièce remplacée est archivée,
 * une pièce refusée reste consultable un an. Sans la migration, l'ancien comportement s'applique.
 */
final class DriverDocs
{
    private const MAX_BYTES = 8 * 1024 * 1024;

    public static function dir(): string
    {
        $base = dirname(ArrivalPhoto::dir('drivers')); // crée fcp-private et sa protection
        $dir = $base . '/docs';
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        if (!is_file($dir . '/index.php')) {
            @file_put_contents($dir . '/index.php', "<?php\n// Silence.\n");
        }
        return $dir;
    }

    /**
     * @param string $dataUrl photo JPEG ou PDF en data URL
     * @return string nom du fichier enregistré
     */
    public static function store(string $driverId, string $doc, string $dataUrl): string
    {
        if (!preg_match('#^data:(image/jpe?g|application/pdf);base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            throw new \InvalidArgumentException('format');
        }
        $bin = base64_decode(preg_replace('/\s+/', '', $m[2]) ?? '', true);
        if ($bin === false || strlen($bin) < 1000 || strlen($bin) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('size');
        }
        $pdf = $m[1] === 'application/pdf';
        if ($pdf ? !str_starts_with($bin, '%PDF') : (($i = @getimagesizefromstring($bin)) === false || ($i[2] ?? 0) !== IMAGETYPE_JPEG)) {
            throw new \InvalidArgumentException('format');
        }
        $name = 'DOC-' . preg_replace('/[^A-Za-z0-9]/', '', $driverId) . '-' . preg_replace('/[^a-z]/', '', $doc) . '-' . bin2hex(random_bytes(8)) . ($pdf ? '.pdf' : '.jpg');
        if (@file_put_contents(self::dir() . '/' . $name, $bin) === false) {
            throw new \RuntimeException('write');
        }
        return $name;
    }

    public static function serve(string $file): never
    {
        $path = self::dir() . '/' . basename($file);
        if (!preg_match('/^[A-Za-z0-9-]+\.(jpg|pdf)$/', basename($file), $m) || !is_file($path)) {
            status_header(404);
            exit;
        }
        nocache_headers();
        header('Content-Type: ' . ($m[1] === 'pdf' ? 'application/pdf' : 'image/jpeg'));
        header('Content-Disposition: inline; filename="' . basename($file) . '"');
        header('Content-Length: ' . (string) filesize($path));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($path);
        exit;
    }

    public static function delete(string $file): void
    {
        if ($file !== '' && preg_match('/^[A-Za-z0-9-]+\.(jpg|pdf)$/', basename($file))) {
            @unlink(self::dir() . '/' . basename($file));
        }
    }

    private static function vault(): ?Vault
    {
        try {
            $v = new Vault(Config::fromEnvironment());
            return $v->ready() ? $v : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Inscription au classeur ; silencieuse en cas d'erreur (la pièce reste dans le dossier chauffeur). */
    private static function file(callable $fn): void
    {
        $v = self::vault();
        if ($v === null) {
            return;
        }
        try {
            $fn($v);
        } catch (\Throwable $e) {
            Logger::error('Classeur : pièce chauffeur non inscrite', ['error' => $e->getMessage()]);
        }
    }

    /** Ligne du classeur pour ce fichier, créée au besoin (pièces déposées avant le classeur). */
    private static function vaultRow(Vault $v, string $driverId, string $doc, string $file, string $status, string $expires): array
    {
        $rel = 'docs/' . basename($file);
        $row = $v->byFile('driver', $driverId, $rel);
        if ($row !== null) {
            return $row;
        }
        $p = self::dir() . '/' . basename($file);
        $c = Chauffeurs::find($driverId);
        return $v->register('driver', $driverId, (string) ($c['name'] ?? ''), \FCP\Horizon\Domain\VaultCatalog::exists('driver', $doc) ? $doc : 'other', $rel,
            str_ends_with($file, '.pdf') ? 'application/pdf' : 'image/jpeg', is_file($p) ? (int) filesize($p) : 0, is_file($p) ? (string) hash_file('sha256', $p) : str_repeat('0', 64),
            ['status' => $status, 'valid_until' => $expires, 'source' => 'driver_app', 'by' => (string) ($c['name'] ?? 'chauffeur'), 'title' => DriverDossier::DOCS[$doc][0] ?? '']);
    }

    /** Envoi du chauffeur : la pièce attend la validation de la Maison. */
    public static function submit(string $driverId, string $doc, string $file, string $expires): ?array
    {
        $keep = self::vault() !== null;
        return Chauffeurs::updateDoc($driverId, $doc, static function (array $x) use ($file, $expires, $driverId, $doc, $keep): array {
            if (($x['pending'] ?? '') !== '' && $x['pending'] !== $file) {
                $old = (string) $x['pending'];
                if ($keep) {
                    // Pièce remplacée par le chauffeur avant validation : archivée, pas effacée.
                    self::file(static function (Vault $v) use ($driverId, $doc, $old): void {
                        $r = self::vaultRow($v, $driverId, $doc, $old, 'pending', '');
                        $v->setStatus((string) $r['id'], 'archived', 'chauffeur', '');
                    });
                } else {
                    self::delete($old);
                }
            }
            self::file(static fn (Vault $v) => self::vaultRow($v, $driverId, $doc, $file, 'pending', $expires));
            $x['pending'] = $file;
            $x['pending_expires'] = $expires;
            $x['sent_at'] = wp_date('Y-m-d');
            return $x;
        });
    }

    /** Validation (ou refus) par la Maison. */
    public static function review(string $driverId, string $doc, bool $approve, string $expires, string $by = 'Maison', string $reason = ''): ?array
    {
        $keep = self::vault() !== null;
        return Chauffeurs::updateDoc($driverId, $doc, static function (array $x) use ($approve, $expires, $driverId, $doc, $keep, $by, $reason): array {
            $p = (string) ($x['pending'] ?? '');
            if ($p !== '') {
                $vu = $expires !== '' ? $expires : (string) ($x['pending_expires'] ?? '');
                $prev = (string) ($x['file'] ?? '');
                self::file(static function (Vault $v) use ($driverId, $doc, $p, $prev, $approve, $vu, $by, $reason): void {
                    if ($approve && $prev !== '' && $prev !== $p) {
                        self::vaultRow($v, $driverId, $doc, $prev, 'current', ''); // l'ancienne pièce, inscrite si besoin, sera archivée
                    }
                    $r = self::vaultRow($v, $driverId, $doc, $p, 'pending', $vu);
                    $v->setStatus((string) $r['id'], $approve ? 'current' : 'refused', $by, $reason, $vu);
                });
            }
            if ($approve && $p !== '') {
                if (($x['file'] ?? '') !== '' && $x['file'] !== $p && !$keep) {
                    self::delete((string) $x['file']);
                }
                $x['file'] = $p;
                $x['ok'] = true;
                $new = $expires !== '' ? $expires : (string) ($x['pending_expires'] ?? '');
                if ($new !== ($x['expires'] ?? '')) {
                    $x['alerted'] = [];
                }
                $x['expires'] = $new;
            } elseif (!$approve && $p !== '' && !$keep) {
                self::delete($p);
            }
            $x['pending'] = '';
            $x['pending_expires'] = '';
            return $x;
        });
    }

    /* ---------- Rappels avant échéance (tâche quotidienne) ---------- */

    /**
     * Pièces à rappeler aujourd'hui : J-30, J-7 et le jour de l'expiration (un seul rappel par palier).
     * @return array<int,array{driver:array<string,mixed>,doc:string,label:string,expires:string,days:int,tier:int}>
     */
    public static function due(?string $today = null): array
    {
        $today ??= wp_date('Y-m-d');
        $out = [];
        foreach (Chauffeurs::all() as $c) {
            if (empty($c['active'])) {
                continue;
            }
            foreach (DriverDossier::DOCS as $k => [$label, $withDate]) {
                $x = $c['dossier']['docs'][$k] ?? null;
                if (!$withDate || !is_array($x) || empty($x['ok']) || ($x['expires'] ?? '') === '') {
                    continue;
                }
                if (($x['pending'] ?? '') !== '') {
                    continue; // nouvelle pièce déjà envoyée, en attente de validation
                }
                $days = (int) floor((strtotime($x['expires'] . ' 12:00:00') - strtotime($today . ' 12:00:00')) / DAY_IN_SECONDS);
                // Palier atteint le plus urgent (J-30, J-7, jour J) : un seul rappel par palier.
                $tiers = DriverDossier::ALERT_DAYS;
                sort($tiers);
                foreach ($tiers as $t) {
                    if ($days <= $t) {
                        if (!in_array($x['expires'] . ':' . $t, $x['alerted'] ?? [], true)) {
                            $out[] = ['driver' => $c, 'doc' => $k, 'label' => $label, 'expires' => $x['expires'], 'days' => $days, 'tier' => $t];
                        }
                        break;
                    }
                }
            }
        }
        return $out;
    }

    /** Envoie le récapitulatif à la Maison et note les rappels comme faits. */
    public static function runAlerts(Config $config): int
    {
        $due = self::due();
        if ($due === []) {
            return 0;
        }
        $rows = '';
        $text = '';
        foreach ($due as $d) {
            $c = $d['driver'];
            $when = $d['days'] < 0 ? 'expirée depuis le ' . wp_date('j F Y', strtotime($d['expires'])) : ($d['days'] === 0 ? 'expire aujourd’hui' : 'expire le ' . wp_date('j F Y', strtotime($d['expires'])) . ' (dans ' . $d['days'] . ' jours)');
            $msg = 'Bonjour ' . strtok((string) $c['name'], ' ') . ', votre pièce « ' . $d['label'] . ' » ' . $when . '. Envoyez la nouvelle depuis votre application FCP Chauffeur, onglet Documents. Merci, la Maison.';
            $wa = 'https://wa.me/' . Chauffeurs::waDigits((string) $c['phone']) . '?text=' . rawurlencode($msg);
            $rows .= '<tr><td style="padding:8px;border-bottom:1px solid #eee">' . esc_html($c['name']) . '</td><td style="padding:8px;border-bottom:1px solid #eee">' . esc_html($d['label']) . '</td><td style="padding:8px;border-bottom:1px solid #eee">' . esc_html($when) . '</td>'
                . '<td style="padding:8px;border-bottom:1px solid #eee">' . ($c['phone'] !== '' ? '<a href="' . esc_url($wa) . '">Prévenir sur WhatsApp</a>' : '') . '</td></tr>';
            $text .= '- ' . $c['name'] . ' : ' . $d['label'] . ' ' . $when . ($c['phone'] !== '' ? ' — ' . $wa : '') . "\n";
        }
        $to = $config->get('FCP_MAIL_INTERNAL') !== '' ? $config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
        $brevo = new BrevoClient($config);
        if (!$brevo->isConfigured() || $config->get('FCP_MAIL_FROM') === '' || $to === '') {
            Logger::error('Rappels documents : e-mail non configuré', []);
            return 0;
        }
        try {
            $brevo->sendEmail(
                $config->get('FCP_MAIL_FROM'),
                $config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'),
                $to,
                'Documents chauffeurs à renouveler · ' . count($due),
                '<div style="font-family:Helvetica,Arial,sans-serif;color:#0B1F3A"><p>Ces pièces arrivent à échéance. Les chauffeurs voient l’alerte dans leur application ; un geste suffit pour les prévenir sur WhatsApp.</p>'
                    . '<table style="border-collapse:collapse;font-size:14px">' . $rows . '</table><p style="font-size:12px;color:#666">Une pièce expirée bloque l’affectation du chauffeur.</p></div>',
                "Documents chauffeurs à renouveler :\n" . $text
            );
        } catch (\Throwable $e) {
            Logger::error('Rappels documents : envoi impossible', ['error' => $e->getMessage()]);
            return 0;
        }
        foreach ($due as $d) {
            $keys = [];
            foreach (DriverDossier::ALERT_DAYS as $t) {
                if ($t >= $d['tier']) {
                    $keys[] = $d['expires'] . ':' . $t; // les paliers moins urgents sont considérés comme faits
                }
            }
            Chauffeurs::updateDoc((string) $d['driver']['id'], $d['doc'], static function (array $x) use ($keys): array {
                $x['alerted'] = array_merge($x['alerted'] ?? [], $keys);
                return $x;
            });
        }
        return count($due);
    }
}
