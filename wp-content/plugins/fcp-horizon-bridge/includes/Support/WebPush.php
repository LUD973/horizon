<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Notifications push du navigateur (Web Push, RFC 8030 / 8291 / 8292), sans dépendance externe.
 *
 * - Clés VAPID (P-256) générées une fois et gardées dans l'option `fcp_vapid`.
 * - Chiffrement du message en aes128gcm (le service Apple / Google ne lit jamais le contenu).
 * - Fonctionne avec Chrome et Firefox (Android, ordinateur) et Safari sur iPhone (application installée, iOS 16.4+).
 */
final class WebPush
{
    private const OPTION = 'fcp_vapid';
    private const SPKI_P256 = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function unb64u(string $s): string
    {
        $s = strtr($s, '-_', '+/');
        return (string) base64_decode($s . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }

    /** @return array{pem:string,pub:string} clé privée PEM et clé publique brute (65 octets) en base64url */
    public static function keys(): array
    {
        $k = get_option(self::OPTION);
        if (is_array($k) && !empty($k['pem']) && !empty($k['pub'])) {
            return $k;
        }
        [$pem, $raw] = self::newKey();
        $k = ['pem' => $pem, 'pub' => self::b64u($raw)];
        update_option(self::OPTION, $k, false);
        return $k;
    }

    public static function publicKey(): string
    {
        return self::keys()['pub'];
    }

    /** @return array{0:string,1:string} [PEM privée, clé publique brute 04||X||Y] */
    private static function newKey(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if ($key === false) {
            throw new \RuntimeException('openssl_ec_unavailable');
        }
        openssl_pkey_export($key, $pem);
        $d = openssl_pkey_get_details($key);
        $raw = "\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT);
        return [(string) $pem, $raw];
    }

    private static function pemFromRaw(string $raw): string
    {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::SPKI_P256) . $raw), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    /**
     * Chiffre le message pour un abonnement (RFC 8291, aes128gcm).
     *
     * @return string corps binaire à envoyer
     */
    public static function encrypt(string $payload, string $p256dh, string $auth): string
    {
        $uaPub = self::unb64u($p256dh);
        $authSecret = self::unb64u($auth);
        if (strlen($uaPub) !== 65 || strlen($authSecret) < 16) {
            throw new \InvalidArgumentException('bad_subscription_keys');
        }
        [$asPem, $asPub] = self::newKey();
        $secret = openssl_pkey_derive(openssl_pkey_get_public(self::pemFromRaw($uaPub)), openssl_pkey_get_private($asPem), 32);
        if ($secret === false) {
            throw new \RuntimeException('ecdh_failed');
        }
        $ikm = hash_hkdf('sha256', $secret, 32, "WebPush: info\0" . $uaPub . $asPub, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);
        $tag = '';
        $cipher = openssl_encrypt($payload . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
        if ($cipher === false) {
            throw new \RuntimeException('encrypt_failed');
        }
        return $salt . pack('N', 4096) . chr(65) . $asPub . $cipher . $tag;
    }

    /** En-tête d'autorisation VAPID (RFC 8292) pour l'adresse du service de notification. */
    public static function vapidHeader(string $endpoint, string $subject): string
    {
        $k = self::keys();
        $p = wp_parse_url($endpoint);
        $aud = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (isset($p['port']) ? ':' . $p['port'] : '');
        $data = self::b64u((string) wp_json_encode(['typ' => 'JWT', 'alg' => 'ES256'])) . '.'
            . self::b64u((string) wp_json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $subject]));
        $der = '';
        if (!openssl_sign($data, $der, $k['pem'], OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('vapid_sign_failed');
        }
        return 'vapid t=' . $data . '.' . self::b64u(self::derToRaw($der)) . ', k=' . $k['pub'];
    }

    /** Signature ECDSA : DER (SEQUENCE de deux INTEGER) vers r||s de 64 octets. */
    public static function derToRaw(string $der): string
    {
        $o = 2;
        if ((ord($der[1]) & 0x80) !== 0) {
            $o += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$o + 1]);
            $int = substr($der, $o + 2, $len);
            $out .= str_pad(ltrim($int, "\0"), 32, "\0", STR_PAD_LEFT);
            $o += 2 + $len;
        }
        return $out;
    }

    /**
     * Envoie une notification.
     *
     * @param array{endpoint:string,keys:array{p256dh:string,auth:string}} $sub
     * @param array<string,mixed> $message title, body, url, tag, ring
     * @return int code HTTP (201 = remis ; 404/410 = abonnement expiré, à supprimer ; 0 = erreur réseau)
     */
    public static function send(array $sub, array $message, string $subject, int $ttl = 3600, string $urgency = 'high'): int
    {
        $endpoint = (string) ($sub['endpoint'] ?? '');
        if (!preg_match('#^https://#', $endpoint)) {
            return 404;
        }
        $body = self::encrypt((string) wp_json_encode($message), (string) ($sub['keys']['p256dh'] ?? ''), (string) ($sub['keys']['auth'] ?? ''));
        $res = wp_remote_post($endpoint, [
            'timeout' => 6,
            'headers' => [
                'Authorization'    => self::vapidHeader($endpoint, $subject),
                'Content-Encoding' => 'aes128gcm',
                'Content-Type'     => 'application/octet-stream',
                'TTL'              => (string) $ttl,
                'Urgency'          => $urgency,
            ],
            'body' => $body,
        ]);
        if (is_wp_error($res)) {
            Logger::error('Notification push non remise', ['error' => $res->get_error_message()]);
            return 0;
        }
        return (int) wp_remote_retrieve_response_code($res);
    }
}
