<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/** Signature de marque, sous le nom de la Maison, dans la langue du client (mêmes mots que sur le site). */
final class Tagline
{
    public static function text(bool $en): string
    {
        return $en ? 'The art of looking after you' : 'L’art d’accompagner';
    }
}
