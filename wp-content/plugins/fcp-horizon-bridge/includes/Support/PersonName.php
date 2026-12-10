<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Prénom tel qu'il s'affiche dans un message de la Maison.
 *
 * Un prénom saisi tout en minuscules ou tout en capitales (« ludovic », « LUDOVIC ») prend une
 * majuscule à chaque partie (« Ludovic », « Jean-Pierre », « Anne Sophie »). Une graphie déjà
 * mixte (« McAllister », « de Villiers ») est respectée telle quelle.
 */
final class PersonName
{
    public static function first(string $name): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '') {
            return '';
        }
        if ($name !== mb_strtolower($name) && $name !== mb_strtoupper($name)) {
            return $name;
        }
        $out = preg_replace_callback(
            "/(^|[\\s\\-’'])(\\p{L})/u",
            static fn (array $m): string => $m[1] . mb_strtoupper($m[2]),
            mb_strtolower($name)
        );
        return $out ?? $name;
    }
}
