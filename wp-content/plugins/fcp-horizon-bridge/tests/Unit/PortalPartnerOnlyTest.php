<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Api\PortalController;
use PHPUnit\Framework\TestCase;

/** Un partenaire est un fournisseur de la Maison : pas d'espace « Personnel » s'il n'est que partenaire. */
final class PortalPartnerOnlyTest extends TestCase
{
    private const PERSO = ['id' => 'perso', 'kind' => 'personal'];

    public function testPartnerOnly(): void
    {
        self::assertTrue(PortalController::partnerOnly([self::PERSO, ['kind' => 'partner']]));
        self::assertTrue(PortalController::partnerOnly([self::PERSO, ['kind' => 'partner'], ['kind' => 'partner']]));
    }

    public function testClientsAndCompanyMembersKeepTheirPersonalSpace(): void
    {
        self::assertFalse(PortalController::partnerOnly([self::PERSO]));
        self::assertFalse(PortalController::partnerOnly([self::PERSO, ['kind' => 'company']]));
        self::assertFalse(PortalController::partnerOnly([self::PERSO, ['kind' => 'partner'], ['kind' => 'company']]));
    }
}
