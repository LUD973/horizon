<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\DispoExtra;
use PHPUnit\Framework\TestCase;

final class DispoExtraTest extends TestCase
{
    public function testPackagesFromPricing(): void
    {
        self::assertSame(['dur' => 'half', 'days' => 1, 'hours' => 5, 'km' => 100], DispoExtra::fromPricing(['dur' => 'half']));
        self::assertSame(['dur' => 'day', 'days' => 1, 'hours' => 10, 'km' => 200], DispoExtra::fromPricing(['dur' => 'day']));
        self::assertSame(['dur' => 'days', 'days' => 3, 'hours' => 10, 'km' => 600], DispoExtra::fromPricing(['dur' => 'days', 'mad_d' => 3]));
        self::assertSame(['dur' => 'hour', 'days' => 1, 'hours' => 4, 'km' => 80], DispoExtra::fromPricing(['dur' => 'hour', 'mad_h' => 4]));
        self::assertNull(DispoExtra::fromPricing(['dur' => '']));
    }

    public function testPackagesFromText(): void
    {
        self::assertSame(5, DispoExtra::fromText('Durée : Demi-journée · 5 h · 100 km inclus  •  Passagers : 2')['hours']);
        self::assertSame(10, DispoExtra::fromText('Durée : Journée · 10 h · 200 km inclus')['hours']);
        self::assertSame(['dur' => 'days', 'days' => 3, 'hours' => 10, 'km' => 600], DispoExtra::fromText('Durée : Plusieurs jours · 3 jours · 10 h et 200 km par jour'));
        self::assertSame(['dur' => 'hour', 'days' => 1, 'hours' => 4, 'km' => 80], DispoExtra::fromText('Durée : 4 h · 80 km inclus.'));
        self::assertSame(80, DispoExtra::fromText('Durée : À l’heure · 4 h · 80 km inclus')['km']);
        self::assertSame(4, DispoExtra::fromText('Durée : Demi-journée · 4 h')['hours']);
        self::assertNull(DispoExtra::fromText('Transfert vers CDG'));
    }

    public function testKilometresBeyondPackage(): void
    {
        $pkg = DispoExtra::fromPricing(['dur' => 'half']);
        // 108 km pour 100 inclus : dans la tolérance de 10 km.
        self::assertSame(0, DispoExtra::compute($pkg, 'e', 1000, 1108, 300)['amount']);
        // 140 km : 40 km × 3,13 € = 125,20 € → 126 €.
        $c = DispoExtra::compute($pkg, 'e', 1000, 1140, 300);
        self::assertSame(40, $c['km_extra']);
        self::assertSame(126, $c['km_amount']);
        self::assertSame(126, $c['amount']);
    }

    public function testHoursBeyondPackage(): void
    {
        $pkg = DispoExtra::fromPricing(['dur' => 'half']);
        self::assertSame(0, DispoExtra::compute($pkg, 's', 0, 50, 5 * 60 + 15)['h_extra']); // tolérance de 15 min
        $c = DispoExtra::compute($pkg, 's', 0, 50, 5 * 60 + 16);
        self::assertSame(1, $c['h_extra']);
        self::assertSame(140, $c['h_amount']);
        self::assertSame(2, DispoExtra::compute($pkg, 's', 0, 50, 6 * 60 + 20)['h_extra']); // toute heure commencée est due
        // Plusieurs jours : les heures se vérifient au cas par cas par la Maison, seuls les kilomètres sont calculés.
        self::assertSame(0, DispoExtra::compute(DispoExtra::fromPricing(['dur' => 'days', 'mad_d' => 2]), 'e', 0, 300, 2000)['h_extra']);
    }

    public function testLines(): void
    {
        $c = DispoExtra::compute(DispoExtra::fromPricing(['dur' => 'day']), 'c', 10000, 10260, 11 * 60 + 30);
        self::assertSame(['260 km parcourus pour 200 km inclus : 60 km × 2,50 € = 150 €', '2 heures au-delà du forfait de 10 h × 75 € = 150 €'], DispoExtra::lines($c));
        self::assertSame(300, $c['amount']);
    }
}
