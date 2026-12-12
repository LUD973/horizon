<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Balises tierces : la Maison n'affiche pas de publicité.
 *
 * Site Kit insère le code AdSense sur toutes les pages (630 Ko), alors que le compte n'est pas validé :
 * aucune annonce, mais un emplacement vide qui décale la mise en page (Corporate, téléphone).
 * Site Kit prévoit un filtre pour qu'une extension bloque ce code : on s'en sert.
 * Pour le réautoriser un jour : option WordPress fcp_adsense_allowed = 1.
 */
final class ThirdPartyTags
{
    public static function register(): void
    {
        if ((bool) get_option('fcp_adsense_allowed', false)) {
            return;
        }
        add_filter('googlesitekit_adsense_tag_blocked', '__return_true');
        add_filter('googlesitekit_adsense_tag_amp_blocked', '__return_true');
    }
}
