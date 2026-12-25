<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Retour réservé par la Maison depuis la fiche de l'aller : une vraie course au planning, avec son chauffeur.
 * Liens : flexible_json.return_ref (sur l'aller) et flexible_json.return_of (sur le retour).
 */
final class ReturnRide
{
    /** Le retour a été commandé et tarifé avec l'aller. */
    public static function included(string $notes): bool
    {
        return preg_match('/(?:^|[•.\]]|\s)Retour\s*:\s*Oui/u', $notes) === 1;
    }

    /** Un Greeter est prévu au retour et n'a pas encore été confié : il suit la course de retour. @param array<string,mixed> $flex */
    public static function movesGreeter(string $notes, array $flex): bool
    {
        return in_array(GreeterInfo::way($notes), ['back', 'both'], true) && empty($flex['greeter']['back']);
    }

    /** Pour la Console. @param array<string,mixed> $flex @return array{included:bool,ref:string,of:string} */
    public static function present(array $flex, string $notes): array
    {
        return ['included' => self::included($notes), 'ref' => (string) ($flex['return_ref'] ?? ''), 'of' => (string) ($flex['return_of'] ?? '')];
    }
}
