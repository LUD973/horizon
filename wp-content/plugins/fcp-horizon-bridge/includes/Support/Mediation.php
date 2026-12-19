<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Médiateur de la consommation dont relève la Maison (art. L.612-1, L.616-1 et R.616-1 du Code de la consommation).
 * Nom, adresse postale et site du médiateur, à faire figurer sur le site, les conditions et les bons de commande
 * (propositions, devis), et par bonne pratique sur les reçus et confirmations de paiement. DEC-2026-036.
 */
final class Mediation
{
    public const NAME    = 'CM2C (Centre de la Médiation de la Consommation de Conciliateurs de Justice)';
    public const ADDRESS = '49 rue de Ponthieu, 75008 Paris';
    public const SITE    = 'www.cm2c.net';
    public const URL     = 'https://www.cm2c.net';

    /** Phrase complète, pour un consommateur. */
    public static function text(string $lang = 'fr'): string
    {
        if ($lang === 'en') {
            return 'Consumer mediation: after a written complaint to the Maison, a consumer may refer a dispute free of charge to '
                . self::NAME . ', ' . self::ADDRESS . ', France · ' . self::SITE . '.';
        }
        return 'Médiation de la consommation : après une réclamation écrite adressée à la Maison, le client consommateur peut saisir gratuitement '
            . self::NAME . ', ' . self::ADDRESS . ' · ' . self::SITE . '.';
    }

    /** Ligne courte, pour un pied de page. */
    public static function short(string $lang = 'fr'): string
    {
        return ($lang === 'en' ? 'Consumer mediator: ' : 'Médiateur de la consommation : ')
            . 'CM2C, ' . self::ADDRESS . ' · ' . self::SITE;
    }
}
