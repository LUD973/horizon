<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

/**
 * Preuve d'arrivée du chauffeur : photo du véhicule sur place, position GPS et heure.
 * Les photos sont stockées hors médiathèque, dans un dossier privé interdit d'accès direct,
 * et servies uniquement par l'API (Maison, chauffeur de la course, client de la course).
 * Métadonnées : enquiry_details.flexible_json.arrival.
 */
final class ArrivalPhoto
{
    private const MAX_BYTES = 4 * 1024 * 1024;

    /** @param string $sub « arrivals » (photos d'arrivée) ou « drivers » (photos de profil des chauffeurs) */
    public static function dir(string $sub = 'arrivals'): string
    {
        $up = wp_upload_dir(null, false);
        $dir = rtrim((string) $up['basedir'], '/') . '/fcp-private/' . ($sub === 'drivers' ? 'drivers' : 'arrivals');
        if (!is_dir($dir)) {
            wp_mkdir_p($dir);
        }
        $base = dirname($dir);
        if (!is_file($base . '/.htaccess')) {
            @file_put_contents($base . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n");
        }
        foreach ([$base, $dir] as $d) {
            if (!is_file($d . '/index.php')) {
                @file_put_contents($d . '/index.php', "<?php\n// Silence.\n");
            }
        }
        return $dir;
    }

    /**
     * @param string $dataUrl image JPEG en data URL (data:image/jpeg;base64,…)
     * @return string nom du fichier enregistré
     */
    public static function store(string $ref, string $dataUrl, string $sub = 'arrivals'): string
    {
        if (!preg_match('#^data:image/jpe?g;base64,([A-Za-z0-9+/=\s]+)$#', $dataUrl, $m)) {
            throw new \InvalidArgumentException('format');
        }
        $bin = base64_decode(preg_replace('/\s+/', '', $m[1]) ?? '', true);
        if ($bin === false || strlen($bin) < 2000 || strlen($bin) > self::MAX_BYTES) {
            throw new \InvalidArgumentException('size');
        }
        $info = @getimagesizefromstring($bin);
        if (!is_array($info) || ($info[2] ?? 0) !== IMAGETYPE_JPEG) {
            throw new \InvalidArgumentException('format');
        }
        $name = preg_replace('/[^A-Z0-9-]/', '', strtoupper($ref)) . '-' . bin2hex(random_bytes(8)) . '.jpg';
        if (@file_put_contents(self::dir($sub) . '/' . $name, $bin) === false) {
            throw new \RuntimeException('write');
        }
        return $name;
    }

    /** Envoie l'image au navigateur et termine la requête. */
    public static function serve(string $file, string $sub = 'arrivals'): never
    {
        $path = self::dir($sub) . '/' . basename($file);
        if ($file === '' || !preg_match('/^[A-Za-z0-9-]+\.jpg$/', basename($file)) || !is_file($path)) {
            status_header(404);
            exit;
        }
        nocache_headers();
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . (string) filesize($path));
        header('Cache-Control: private, max-age=600');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public static function delete(string $file, string $sub = 'arrivals'): void
    {
        if ($file !== '' && preg_match('/^[A-Za-z0-9-]+\.jpg$/', basename($file))) {
            @unlink(self::dir($sub) . '/' . basename($file));
        }
    }

    /**
     * Métadonnées nettoyées.
     *
     * @return array<string,mixed>
     */
    public static function meta(string $file, mixed $lat, mixed $lng, mixed $acc, string $deviceAt): array
    {
        $f = static fn ($v, float $min, float $max): ?float => is_numeric($v) && (float) $v >= $min && (float) $v <= $max ? round((float) $v, 6) : null;
        $la = $f($lat, -90, 90);
        $lo = $f($lng, -180, 180);
        return [
            'file'      => $file,
            'lat'       => $la !== null && $lo !== null ? $la : null,
            'lng'       => $la !== null && $lo !== null ? $lo : null,
            'acc'       => $f($acc, 0, 100000) !== null ? (int) round((float) $acc) : null,
            'device_at' => preg_match('/^\d{4}-\d\d-\d\dT[\d:.]+(Z|[+-]\d\d:?\d\d)?$/', $deviceAt) ? $deviceAt : '',
            'at'        => gmdate('c'),
        ];
    }

    /**
     * Ce que l'on montre d'une arrivée (sans le nom du fichier).
     *
     * @param array<string,mixed> $flex
     * @return array<string,mixed>|null
     */
    public static function present(array $flex): ?array
    {
        $a = $flex['arrival'] ?? null;
        if (!is_array($a) || empty($a['file'])) {
            return null;
        }
        return [
            'time' => wp_date('H:i', (int) strtotime((string) $a['at'])),
            'at'   => (string) $a['at'],
            'lat'  => $a['lat'] ?? null,
            'lng'  => $a['lng'] ?? null,
            'acc'  => $a['acc'] ?? null,
            'gps'  => isset($a['lat']) && $a['lat'] !== null,
        ];
    }
}
