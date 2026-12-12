<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\Destinations;
use PHPUnit\Framework\TestCase;

final class DestinationsTest extends TestCase
{
    public function testDefaultsCoverEveryDestinationOfTheSite(): void
    {
        $ids = array_column(Destinations::defaults(), 'id');
        foreach (['paris', 'versailles', 'loire', 'champagne', 'normandie', 'giverny', 'fontainebleau', 'cote-azur', 'geneve', 'londres', 'rio', 'guyane', 'antilles'] as $id) {
            self::assertContains($id, $ids);
        }
        foreach (Destinations::defaults() as $d) {
            self::assertNotEmpty($d['items'], $d['id']);
        }
    }

    public function testNormalizeCleansAndCaps(): void
    {
        $out = Destinations::normalize([
            ['id' => 'Rio!', 'fam' => 'mars', 'name' => '<b>Rio</b>', 'img' => 'javascript:x', 'items' => [
                ['k' => 'voir', 't' => 'Pain de Sucre'], ['k' => 'bad', 't' => 'x'], ['k' => 'agenda', 't' => ''], ['k' => 'agenda', 't' => 'Carnaval', 'w' => '7 – 9 févr. 2027']]],
            ['id' => 'rio', 'name' => 'Doublon'],
        ]);
        self::assertCount(1, $out);
        self::assertSame('rio', $out[0]['id']);
        self::assertSame('france', $out[0]['fam']);
        self::assertSame('Rio', $out[0]['name']);
        self::assertSame('', $out[0]['img']);
        self::assertCount(2, $out[0]['items']);
        self::assertSame('7 – 9 févr. 2027', $out[0]['items'][1]['w']);
    }

    public function testHiddenDestinationsStayOutOfMonEspace(): void
    {
        $list = Destinations::defaults();
        $list[0]['hidden'] = true;
        Destinations::save($list);
        self::assertNotContains('paris', array_column(Destinations::all(true), 'id'));
        self::assertContains('paris', array_column(Destinations::all(), 'id'));
        Destinations::reset();
        self::assertContains('paris', array_column(Destinations::all(true), 'id'));
    }
}
