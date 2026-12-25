<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\ReturnRide;
use PHPUnit\Framework\TestCase;

final class ReturnRideTest extends TestCase
{
    public function testIncluded(): void
    {
        self::assertTrue(ReturnRide::included('Bagages : 0 en soute · 2 en cabine • Retour : Oui · même gamme • Panneau nominatif : Oui'));
        self::assertFalse(ReturnRide::included('Bagages : 2 • Retour : Non • Panneau nominatif : Oui'));
        self::assertFalse(ReturnRide::included('Vol retour : AF 1314'));
        self::assertFalse(ReturnRide::movesGreeter('Service Greeter : Oui · 350 € · aller uniquement', []));
        self::assertTrue(ReturnRide::movesGreeter('Service Greeter : Oui · 700 € · aller et retour', []));
        self::assertFalse(ReturnRide::movesGreeter('Service Greeter : Oui · 700 € · aller et retour', ['greeter' => ['back' => ['state' => 'sent']]]));
    }
}
