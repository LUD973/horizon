<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\DataRetention;
use PHPUnit\Framework\TestCase;

final class DataRetentionTest extends TestCase
{
    public function testCutoffIsThreeYearsBack(): void
    {
        self::assertSame('2023-12-19', DataRetention::cutoff('2026-12-19'));
    }

    public function testPruneKeepsRecentAndUndatedItems(): void
    {
        $list = [['created' => '2023-12-18'], ['created' => '2023-12-19'], ['created' => '2026-01-05'], ['created' => ''], ['x' => 1]];
        $kept = DataRetention::prune($list, 'created', '2023-12-19');
        self::assertCount(4, $kept);
        self::assertSame('2023-12-19', $kept[0]['created']);
    }

    public function testPruneReadsIsoDates(): void
    {
        $kept = DataRetention::prune([['at' => '2022-05-01T10:00:00+00:00'], ['at' => '2026-12-19T14:08:20+00:00']], 'at', '2023-12-19');
        self::assertSame([['at' => '2026-12-19T14:08:20+00:00']], $kept);
    }
}
