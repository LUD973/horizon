<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\PersonName;

/**
 * « Recommander la Maison » : lien personnel de chaque client et « recommandé par » de chaque invité.
 *
 * Version 1, sans migration : options WordPress (non chargées automatiquement).
 *  - fcp_rcode_<md5(contact)> → code du lien ; fcp_rcodeinv_<code> → contact qui recommande ;
 *  - fcp_ref_<md5(invité)>    → nom affiché dans la lettre de bienvenue (WelcomeEmail::referrerKey) ;
 *  - fcp_refby_<md5(invité)>  → contact qui a recommandé ; fcp_refs_<md5(contact)> → ses invités.
 * Jamais de vocabulaire « parrainage », « code promo » ni « réduction » (spécification « Partager et recommander »).
 * À reprendre dans une table dédiée avec les attentions de remerciement.
 */
final class Recommendation
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function codeFor(string $contactId): string
    {
        $key = 'fcp_rcode_' . md5($contactId);
        $code = (string) get_option($key, '');
        if (preg_match('/^[a-z2-9]{8}$/', $code)) {
            return $code;
        }
        for ($i = 0; $i < 5; $i++) {
            $code = '';
            for ($j = 0; $j < 8; $j++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            if (get_option('fcp_rcodeinv_' . $code, '') === '') {
                break;
            }
        }
        update_option('fcp_rcodeinv_' . $code, $contactId, false);
        update_option($key, $code, false);
        return $code;
    }

    public static function resolve(string $code): ?string
    {
        $code = strtolower(trim($code));
        if (!preg_match('/^[a-z2-9]{8}$/', $code)) {
            return null;
        }
        $id = (string) get_option('fcp_rcodeinv_' . $code, '');
        return preg_match('/^[0-9a-f-]{36}$/', $id) ? $id : null;
    }

    /** « Ludovic Simonnet » pour la lettre de bienvenue. */
    public static function fullName(array $c): string
    {
        return trim(PersonName::first((string) ($c['first_name'] ?? '')) . ' ' . PersonName::first((string) ($c['last_name'] ?? '')));
    }

    /** « Ludovic S. » : ce que voit une personne qui ouvre le lien, avant d'avoir un compte. */
    public static function shortName(array $c): string
    {
        $last = PersonName::first((string) ($c['last_name'] ?? ''));
        return trim(PersonName::first((string) ($c['first_name'] ?? '')) . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : ''));
    }

    /** Nouveau client arrivé par le lien d'un autre : la Maison retient qui l'a recommandée. */
    public static function record(string $guestId, string $referrerId, string $referrerName): void
    {
        if ($guestId === $referrerId || $referrerName === '') {
            return;
        }
        update_option(WelcomeEmail::referrerKey($guestId), mb_substr($referrerName, 0, 60), false);
        update_option('fcp_refby_' . md5($guestId), $referrerId, false);
        $k = 'fcp_refs_' . md5($referrerId);
        $list = get_option($k, []);
        $list = is_array($list) ? $list : [];
        if (!in_array($guestId, array_column($list, 'id'), true)) {
            $list[] = ['id' => $guestId, 'at' => gmdate('Y-m-d')];
            update_option($k, array_slice($list, -200), false);
        }
    }

    /** @return array<int,array{id:string,at:string}> */
    public static function guests(string $referrerId): array
    {
        $l = get_option('fcp_refs_' . md5($referrerId), []);
        return is_array($l) ? $l : [];
    }
}
