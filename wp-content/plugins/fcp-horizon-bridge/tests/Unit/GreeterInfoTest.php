<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\GreeterInfo;
use PHPUnit\Framework\TestCase;

final class GreeterInfoTest extends TestCase
{
    public function testWay(): void
    {
        $n = static fn (string $v): string => 'Passagers : 3 passagers  •  Service Greeter : ' . $v . '  •  Sièges enfants : Aucun';
        self::assertSame('go', GreeterInfo::way($n('Oui · 250 € + 50 € par pers. suppl.')));
        self::assertSame('go', GreeterInfo::way($n('Oui · 350 € · aller uniquement')));
        self::assertSame('both', GreeterInfo::way($n('Oui · 700 € · aller et retour')));
        self::assertSame('back', GreeterInfo::way($n('Oui · 350 € · retour uniquement')));
        self::assertSame('', GreeterInfo::way($n('Non')));
        self::assertSame('Passagers : 3 passagers  •  Sièges enfants : Aucun', GreeterInfo::strip($n('Oui · 350 €')));
        self::assertSame('go', GreeterInfo::way('Bagages : 2. Service Greeter : Oui · 350 €. Note du client : trajet aller et retour.'));
        self::assertSame('Bagages : 2. Sièges enfants : Aucun.', GreeterInfo::strip('Bagages : 2. Service Greeter : Oui · 350 €. Sièges enfants : Aucun.'));
        self::assertSame('Sièges enfants : Aucun', GreeterInfo::strip('Service Greeter : Oui · 250 € + 50 € par pers. suppl.  •  Sièges enfants : Aucun'));
    }

    public function testDriverNoteNeverShowsThePrice(): void
    {
        $t = GreeterInfo::forDriver('Service Greeter : Oui · 350 €', 'Aéroport Paris-Charles de Gaulle (CDG)', 'Maison Proust');
        self::assertStringContainsString('porte de l’avion', $t);
        self::assertStringNotContainsString('€', $t);
        self::assertStringContainsString('à la dépose', GreeterInfo::forDriver('Service Greeter : Oui · 350 €', 'Maison Proust', 'Aéroport Paris-Orly'));
        self::assertSame('', GreeterInfo::forDriver('Service Greeter : Non', 'CDG', 'Paris'));
    }
}
