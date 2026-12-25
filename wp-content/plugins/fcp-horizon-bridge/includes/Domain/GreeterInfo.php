<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Service Greeter d'une course, lu dans le récapitulatif de la réservation, pour prévenir le chauffeur.
 * Jamais le montant payé par le client.
 */
final class GreeterInfo
{
    /** Valeur de la ligne : s'arrête au séparateur « • » (site) ou au point (Mon espace). */
    private const VALUE = '(?:Oui(?: · 250 € \+ 50 € par pers\. suppl\.|[^•.\n]*)|Non)';

    /** '' (aucun), 'go' (à l'aller), 'back' (au retour), 'both'. */
    public static function way(string $notes): string
    {
        if (!preg_match('/Service Greeter\s*:\s*(' . self::VALUE . ')/u', $notes, $m) || $m[1] === 'Non') {
            return '';
        }
        if (str_contains($m[1], 'aller et retour')) {
            return 'both';
        }
        return str_contains($m[1], 'retour uniquement') ? 'back' : 'go';
    }

    /** Consigne pour le chauffeur de l'aller ('' si rien à signaler). */
    public static function forDriver(string $notes, string $origin, string $destination): string
    {
        $way = self::way($notes);
        if ($way === '') {
            return '';
        }
        if ($way === 'back') {
            return 'Service Greeter prévu au retour uniquement, pas sur ce trajet.';
        }
        $air = '/a[ée]roport|airport|\bcdg\b|orly/iu';
        $end = $way === 'both' ? ' Greeter prévu aussi au retour.' : '';
        if (!preg_match($air, $origin) && preg_match($air, $destination)) {
            return 'Service Greeter : un agent spécialisé attend le client à l’aéroport, à la dépose.' . $end;
        }
        return 'Service Greeter : un agent spécialisé accueille le client à la porte de l’avion et vous le remet.' . $end;
    }

    /** Récapitulatif sans la ligne Greeter (elle contient le prix client). */
    public static function strip(string $notes): string
    {
        $s = (string) preg_replace('/Service Greeter\s*:\s*' . self::VALUE . '\s*[•.]?\s*/u', '', $notes);
        return trim($s, " \t\n\r•");
    }
}
