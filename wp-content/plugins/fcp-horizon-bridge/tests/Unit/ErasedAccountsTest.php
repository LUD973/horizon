<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\AccountEraser;
use PHPUnit\Framework\TestCase;

final class ErasedAccountsTest extends TestCase
{
    public function testErasedAccountsAreLeftOutOfLists(): void
    {
        $gone = 'aaaaaaaa-1111-2222-3333-444444444444';
        update_option('fcp_erased_' . md5($gone), ['at' => 'x', 'by' => 'y'], false);
        $rows = [
            ['id' => $gone, 'first_name' => 'Compte', 'last_name' => 'supprimé', 'email' => null],
            ['id' => 'bbbbbbbb-1111-2222-3333-444444444444', 'first_name' => 'Compte', 'last_name' => 'supprimé', 'email' => null, 'phone' => null],
            ['id' => 'cccccccc-1111-2222-3333-444444444444', 'first_name' => 'Karine', 'last_name' => 'Exemple', 'email' => 'k@example.com'],
        ];
        $out = AccountEraser::withoutErased($rows);
        self::assertCount(1, $out);
        self::assertSame('Karine', $out[0]['first_name']);
    }
}
