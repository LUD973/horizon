<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Mise en page des e-mails de la Maison.
 *
 * - document() : enveloppe un fragment HTML dans un document complet qui demande aux messageries
 *   de garder les couleurs claires (Apple Mail et iOS assombrissaient l'ivoire et ternissaient l'or).
 * - wrap() : gabarit complet avec l'emblème de la Maison sur bandeau bleu nuit, corps ivoire.
 */
final class EmailLayout
{
    public const NAVY = '#0B1F3A';   // fond de l'emblème (assets/img/crest.jpg)
    public const GOLD = '#C6A15B';
    public const GOLD_TEXT = '#7A5C2B';
    public const IVORY = '#F6F1E7';

    public static function document(string $fragment, string $lang = 'fr'): string
    {
        if (stripos($fragment, '<html') !== false) {
            return $fragment;
        }
        return '<!doctype html><html lang="' . ($lang === 'en' ? 'en' : 'fr') . '"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="color-scheme" content="light only"><meta name="supported-color-schemes" content="light only">'
            . '<style>:root{color-scheme:light only;supported-color-schemes:light only}</style></head>'
            . '<body style="margin:0;padding:0;background:' . self::IVORY . '">' . $fragment . '</body></html>';
    }

    /**
     * @param string $inner  contenu du corps (paragraphes déjà échappés)
     * @param string $kicker petite ligne sous l'emblème (« Mon espace », « Console »…)
     */
    public static function wrap(string $inner, string $kicker = '', string $lang = 'fr'): string
    {
        $crest = defined('FCP_HORIZON_URL') ? FCP_HORIZON_URL . 'assets/img/crest.jpg' : '';
        $head = '<tr><td align="center" bgcolor="' . self::NAVY . '" style="background:' . self::NAVY . ';padding:28px 24px 22px">'
            . ($crest !== '' ? '<img src="' . esc_url($crest) . '" width="64" height="64" alt="French Class Prestige" style="display:block;border:0;width:64px;height:64px;margin:0 auto 12px">' : '')
            . '<p style="margin:0;font-family:Georgia,serif;font-size:13px;letter-spacing:4px;text-transform:uppercase;color:' . self::GOLD . '">French Class Prestige</p>'
            . ($kicker !== '' ? '<p style="margin:6px 0 0;font-family:Helvetica,Arial,sans-serif;font-size:11px;letter-spacing:3px;text-transform:uppercase;color:#E9DFC8">' . esc_html($kicker) . '</p>' : '')
            . '</td></tr>';
        $body = '<tr><td bgcolor="#ffffff" style="background:#ffffff;padding:32px;font-family:Georgia,serif;color:' . self::NAVY . '">' . $inner . '</td></tr>';
        $foot = '<tr><td align="center" style="padding:18px 24px 0;font-family:Georgia,serif;font-style:italic;font-size:13px;color:' . self::GOLD_TEXT . '">'
            . ($lang === 'en' ? 'The art of accompanying.' : 'L’art d’accompagner.') . '</td></tr>';
        return self::document('<div style="background:' . self::IVORY . ';padding:32px 16px"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px;margin:0 auto;border:1px solid #e5dcc8;border-collapse:collapse">'
            . $head . $body . '</table><table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px;margin:0 auto">' . $foot . '</table></div>', $lang);
    }

    /**
     * Carton « Invitation personnelle — de la part de … » (même esprit que dans Mon espace).
     * Tables et couleurs en ligne : rendu identique dans Gmail, Outlook et Apple Mail.
     */
    public static function inviteCard(string $person, string $company = '', string $lang = 'fr'): string
    {
        $en = $lang === 'en';
        $e = static fn (string $t): string => esc_html($t);
        $sans = 'font-family:Helvetica,Arial,sans-serif;';
        $crest = defined('FCP_HORIZON_URL') ? FCP_HORIZON_URL . 'assets/img/crest.jpg' : '';
        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;margin:0 0 28px">'
            . '<tr><td bgcolor="' . self::NAVY . '" style="background:' . self::NAVY . ';padding:8px">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse;border:1px solid ' . self::GOLD . '">'
            . '<tr><td align="center" style="padding:24px 18px 22px">'
            . '<p style="margin:0;' . $sans . 'font-size:10px;letter-spacing:3px;text-transform:uppercase;color:' . self::GOLD . '">' . ($en ? 'Personal invitation' : 'Invitation personnelle') . '</p>'
            . '<p style="margin:14px 0 0;font-family:Georgia,serif;font-style:italic;font-size:14px;color:#E9DFC8">' . ($en ? 'on behalf of' : 'de la part de') . '</p>'
            . '<p style="margin:6px 0 0;font-family:Georgia,serif;font-size:26px;line-height:1.25;color:#ffffff">' . $e($person) . '</p>'
            . ($company !== '' ? '<p style="margin:6px 0 0;' . $sans . 'font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#E9DFC8">' . $e($company) . '</p>' : '')
            . '<p style="margin:16px auto 0;width:40px;border-top:1px solid ' . self::GOLD . ';font-size:0;line-height:0">&nbsp;</p>'
            . ($crest !== '' ? '<img src="' . esc_url($crest) . '" width="80" height="80" alt="French Class Prestige" style="display:block;border:0;width:80px;height:80px;margin:6px auto 0">' : '')
            . '<p style="margin:' . ($crest !== '' ? '4' : '12') . 'px 0 0;font-family:Georgia,serif;font-size:10px;letter-spacing:3px;text-transform:uppercase;color:' . self::GOLD . '">French Class Prestige</p>'
            . '</td></tr></table></td></tr></table>';
    }

    /** Bouton doré (lien). */
    public static function button(string $url, string $label): string
    {
        return '<p style="margin:28px 0"><a href="' . esc_url($url) . '" style="display:inline-block;background:' . self::GOLD . ';color:' . self::NAVY . ';text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:13px;letter-spacing:2px;text-transform:uppercase;padding:14px 26px">' . esc_html($label) . '</a></p>';
    }
}
