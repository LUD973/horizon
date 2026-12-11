<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\PartnerVenues;
use PHPUnit\Framework\TestCase;

final class PartnerVenuesTest extends TestCase
{
    public function testSlotsEveryQuarterHour(): void
    {
        $v = PartnerVenues::get('table');
        self::assertSame(['12:00', '12:15', '12:30', '12:45', '13:00', '13:15', '13:30'], PartnerVenues::slots($v, 'dejeuner'));
        self::assertSame('22:00', PartnerVenues::slots($v, 'diner')[10]);
        self::assertSame([], PartnerVenues::slots($v, 'brunch'));
    }

    public function testRequestIsChecked(): void
    {
        $v = PartnerVenues::get('table');
        [$e] = PartnerVenues::check($v, ['date' => '2026-12-13', 'service' => 'diner', 'time' => '20:00', 'adults' => 2], '2026-12-11');
        self::assertArrayHasKey('date', $e, 'dimanche : fermé');
        [$e] = PartnerVenues::check($v, ['date' => '2026-12-12', 'service' => 'diner', 'time' => '18:00', 'adults' => 2], '2026-12-11');
        self::assertArrayHasKey('time', $e);
        [$e] = PartnerVenues::check($v, ['date' => '2026-12-12', 'service' => 'diner', 'time' => '20:00', 'adults' => 8, 'children' => [4, 6, 9]], '2026-12-11');
        self::assertArrayHasKey('adults', $e, 'au-delà de 10');
        [$e] = PartnerVenues::check($v, ['date' => '2026-12-12', 'service' => 'diner', 'time' => '20:00', 'adults' => 2, 'chauffeur' => true, 'pickup' => ''], '2026-12-11');
        self::assertArrayHasKey('pickup', $e);
        [$e, $r] = PartnerVenues::check($v, ['date' => '2026-12-12', 'service' => 'diner', 'time' => '20:00', 'adults' => 2, 'children' => [2], 'highchair' => true,
            'formula' => 'vue', 'occasion' => 'anniversaire', 'allergies' => 'Noix', 'window' => true, 'chauffeur' => true, 'pickup' => '10 avenue Montaigne', 'back' => true], '2026-12-11');
        self::assertSame([], $e);
        self::assertTrue($r['highchair']);
        $txt = implode(' | ', PartnerVenues::lines($v, $r, false));
        self::assertStringContainsString('Samedi 12 décembre 2026 · Dîner à 20 h 00', $txt);
        self::assertStringContainsString('2 adultes, 1 enfant (2 ans)', $txt);
        self::assertStringContainsString('10 avenue Montaigne, retour compris', $txt);
        // Le partenaire ne reçoit pas l'adresse du client.
        self::assertStringNotContainsString('Montaigne', implode(' ', PartnerVenues::lines($v, $r, true)));
    }
}
