<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\CardWallet;
use PHPUnit\Framework\TestCase;

final class CardWalletTest extends TestCase
{
    private static function pm(string $id, string $brand, string $last4, int $m, int $y): array
    {
        return ['id' => $id, 'card' => ['brand' => $brand, 'last4' => $last4, 'exp_month' => $m, 'exp_year' => $y]];
    }

    public function testUsagesDefaultsAndPreferredCard(): void
    {
        $who = '44444444-aaaa-bbbb-cccc-000000000001';
        $cards = [self::pm('pm_a', 'visa', '4242', 8, 2028), self::pm('pm_b', 'amex', '1005', 3, 2027), self::pm('pm_c', 'mastercard', '4444', 1, 2025), self::pm('pm_d', 'visa', '1111', 9, 2029)];
        $v = CardWallet::view($who, $cards, '2026-12');
        // Sans réglage : tout est personnel, la première carte valide est la préférée, la carte expirée est signalée.
        self::assertSame('perso', $v[1]['usage']);
        self::assertTrue($v[0]['default']);
        self::assertTrue($v[2]['expired']);
        self::assertNull(CardWallet::preferred($v, 'pro'));

        CardWallet::setUsage($who, 'pm_b', 'pro');
        CardWallet::setUsage($who, 'pm_d', 'pro');
        CardWallet::setDefault($who, 'pm_d', 'pro');
        $v = CardWallet::view($who, $cards, '2026-12');
        self::assertSame('1111', CardWallet::preferred($v, 'pro')['last4']);
        self::assertSame('4242', CardWallet::preferred($v, 'perso')['last4']);

        CardWallet::forget($who, 'pm_d');
        $v = CardWallet::view($who, array_slice($cards, 0, 3), '2026-12');
        self::assertSame('1005', CardWallet::preferred($v, 'pro')['last4']);
    }
}
