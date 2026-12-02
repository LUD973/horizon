<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\ClientPreferences;
use PHPUnit\Framework\TestCase;

final class ClientPreferencesTest extends TestCase
{
    public function testKeepsOnlyAllowedChoices(): void
    {
        $p = ClientPreferences::normalize(['temperature' => '20', 'ambiance' => 'rock', 'hack' => 'x', 'note' => " <b>Porte</b>  ouverte "]);
        self::assertSame(['temperature' => '20', 'note' => 'Porte ouverte'], $p);
    }

    public function testDatesAreValidatedAndCapped(): void
    {
        $raw = [['label' => 'Anniversaire', 'date' => '03-14'], ['label' => '', 'date' => '01-01'], ['label' => 'X', 'date' => '13-01']];
        for ($i = 0; $i < 10; $i++) {
            $raw[] = ['label' => 'D' . $i, 'date' => '05-0' . ($i % 9 + 1)];
        }
        $d = ClientPreferences::normalizeDates($raw);
        self::assertCount(6, $d);
        self::assertSame(['label' => 'Anniversaire', 'date' => '03-14'], $d[0]);
    }

    public function testDescribe(): void
    {
        $s = ClientPreferences::describe(['ambiance' => 'silence', 'water' => 'plate'], [['label' => 'Anniversaire', 'date' => '03-14']]);
        self::assertSame('Préférences du client : Ambiance : Silence · Eau à bord : Plate. Dates qui comptent : Anniversaire (14/03).', $s);
        self::assertSame('', ClientPreferences::describe([]));
    }
}
