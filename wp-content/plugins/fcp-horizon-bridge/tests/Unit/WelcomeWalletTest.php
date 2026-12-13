<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Domain\WelcomeOffers;
use PHPUnit\Framework\TestCase;

final class WelcomeWalletTest extends TestCase
{
    public function testSignupWelcomeFlagNoLongerErasesTheWallet(): void
    {
        $id = '11111111-2222-3333-4444-555555555555';
        self::assertSame(1, WelcomeOffers::grant($id, ['o3'], 'Romaric Rupert', 'abcdefgh'));
        // Ce que fait l'inscription juste après : le drapeau de la lettre de bienvenue.
        update_option('fcp_welcome_' . md5($id), ['lang' => 'fr', 'company' => ''], false);
        $w = WelcomeOffers::wallet($id);
        self::assertCount(1, $w['items']);
        self::assertSame(3, $w['items'][0]['left']);
        // Première connexion : la lettre part et son drapeau est effacé ; les offres restent.
        delete_option('fcp_welcome_' . md5($id));
        self::assertCount(1, WelcomeOffers::wallet($id)['items']);
    }

    public function testLegacyWalletIsMovedAndManualGrantAndRevoke(): void
    {
        $id = '99999999-2222-3333-4444-555555555555';
        update_option('fcp_welcome_' . md5($id), ['items' => [['offer' => 'o1', 'from' => 'c', 'to' => 'e', 'scope' => 'airport', 'rides' => 1, 'left' => 1, 'expires' => '2099-01-01', 'by' => 'X', 'code' => 'abcdefgh']]], false);
        self::assertCount(1, WelcomeOffers::wallet($id)['items']);
        self::assertFalse(get_option('fcp_welcome_' . md5($id)));
        self::assertTrue(WelcomeOffers::grantManual($id, 'o3', 'La Maison'));
        self::assertCount(2, WelcomeOffers::wallet($id)['items']);
        self::assertTrue(WelcomeOffers::revoke($id, 0));
        self::assertSame('o3', WelcomeOffers::wallet($id)['items'][0]['offer']);
    }
}
