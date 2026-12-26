<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\EmailLayout;

/** E-mail de connexion à Mon espace (lien et code à 6 chiffres), en français ou en anglais. Rendu pur, testable. */
final class LoginEmail
{
    /** @return array{0:string,1:string,2:string} [objet, HTML, texte] */
    public static function render(string $first, string $url, string $code, bool $en): array
    {
        $t = $en ? [
            'hello'  => $first !== '' ? 'Hello ' . $first . ',' : 'Hello,',
            'intro'  => 'Here is your link to open your space. It is valid for 20 minutes and can be used only once.',
            'code'   => 'Your sign-in code',
            'hint'   => 'Enter it on the My space page, in the browser where you requested it (Safari on iPhone, to install the app). Or simply use the button:',
            'btn'    => 'Open my space',
            'ignore' => 'You did not ask for this? Simply ignore this message: no one can sign in without this link.',
            'kicker' => 'My space',
            'subject' => ($code !== '' ? 'Your code ' . $code . ' · ' : 'Your sign-in link · ') . 'French Class Prestige',
            'tcode'  => 'Your sign-in code: ' . $code . "\n(to be entered on the My space page)\n\nOr use this link",
            'tlink'  => 'Here is your link',
            'tend'   => ' to open your French Class Prestige space (valid for 20 minutes, single use):',
            'tignore' => 'You did not ask for this? Simply ignore this message.',
        ] : [
            'hello'  => $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,',
            'intro'  => 'Voici votre lien pour ouvrir votre espace. Il est valable 20 minutes et ne sert qu’une fois.',
            'code'   => 'Votre code de connexion',
            'hint'   => 'Saisissez-le sur la page Mon espace, dans le navigateur où vous l’avez demandé (Safari sur iPhone, pour installer l’application). Ou utilisez simplement le bouton :',
            'btn'    => 'Ouvrir mon espace',
            'ignore' => 'Vous n’avez rien demandé ? Ignorez simplement ce message : personne ne peut se connecter sans ce lien.',
            'kicker' => 'Mon espace',
            'subject' => ($code !== '' ? 'Votre code ' . $code . ' · ' : 'Votre lien de connexion · ') . 'French Class Prestige',
            'tcode'  => 'Votre code de connexion : ' . $code . "\n(à saisir sur la page Mon espace)\n\nOu ce lien",
            'tlink'  => 'Voici votre lien',
            'tend'   => ' pour ouvrir votre espace French Class Prestige (valable 20 minutes, un seul usage) :',
            'tignore' => 'Vous n\'avez rien demandé ? Ignorez ce message.',
        ];
        $html = EmailLayout::wrap(
            '<p style="font-size:20px;margin:0 0 18px">' . esc_html($t['hello']) . '</p>'
            . '<p style="font-size:16px;line-height:1.6;margin:0">' . $t['intro'] . '</p>'
            . ($code !== '' ? '<p style="font-size:13px;color:#7A5C2B;letter-spacing:2px;text-transform:uppercase;margin:24px 0 6px">' . $t['code'] . '</p><p style="font-family:Helvetica,Arial,sans-serif;font-size:34px;letter-spacing:10px;color:#0B1F3A;margin:0 0 6px"><b>' . esc_html($code) . '</b></p><p style="font-size:14px;color:#555;line-height:1.6;margin:0">' . $t['hint'] . '</p>' : '')
            . EmailLayout::button($url, $t['btn'])
            . '<p style="font-size:13px;color:#555;line-height:1.6;margin:0">' . $t['ignore'] . '</p>',
            $t['kicker'],
            $en ? 'en' : 'fr'
        );
        $text = $t['hello'] . "\n\n" . ($code !== '' ? $t['tcode'] : $t['tlink']) . $t['tend'] . "\n" . $url . "\n\n" . $t['tignore'];
        return [$t['subject'], $html, $text];
    }
}
