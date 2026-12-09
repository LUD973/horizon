<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain\Membership;

/**
 * QR code de la carte : jeton signé (HMAC-SHA256) et de courte durée.
 *
 * Le jeton ne contient aucune donnée personnelle : identifiant d'adhésion, version de clé
 * de la carte (révocation de tous les QR émis), expiration, objet (statut ou privilège) et un aléa.
 * La page de vérification relit le statut en base : un jeton valide n'ouvre que le minimum.
 */
final class CardToken
{
    /**
     * @param array{m:string,k:int,p?:string} $claims  m = adhésion, k = version de clé, p = rachat de privilège
     */
    public static function issue(array $claims, string $secret, int $ttl, int $now): string
    {
        $payload = ['m' => $claims['m'], 'k' => (int) $claims['k'], 'e' => $now + max(30, $ttl), 'n' => bin2hex(random_bytes(6))];
        if (!empty($claims['p'])) {
            $payload['p'] = (string) $claims['p'];
        }
        $body = self::b64(json_encode($payload, JSON_UNESCAPED_SLASHES) ?: '{}');
        return $body . '.' . self::b64(hash_hmac('sha256', $body, $secret, true));
    }

    /** @return array{m:string,k:int,e:int,n:string,p?:string}|null */
    public static function verify(string $token, string $secret, int $now): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2 || strlen($token) > 600) {
            return null;
        }
        $expected = self::b64(hash_hmac('sha256', $parts[0], $secret, true));
        if (!hash_equals($expected, $parts[1])) {
            return null;
        }
        $data = json_decode(self::unb64($parts[0]), true);
        if (!is_array($data) || !isset($data['m'], $data['k'], $data['e']) || !is_string($data['m']) || (int) $data['e'] < $now) {
            return null;
        }
        if (!preg_match('/^[0-9a-f-]{36}$/', $data['m'])) {
            return null;
        }
        return $data;
    }

    /** Empreinte stockée pour un rachat (jamais le jeton lui-même). */
    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Code court à 4 chiffres, lu par le partenaire avec le numéro de membre. */
    public static function shortCode(): string
    {
        return str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    private static function unb64(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
    }
}
