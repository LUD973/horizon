<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Api\PortalController;
use PHPUnit\Framework\TestCase;

final class ContactInfoTest extends TestCase
{
    public function testMasksForSecurityNotices(): void
    {
        self::assertSame('lu•••••@exemple.fr', PortalController::maskEmail('ludovic@exemple.fr'));
        self::assertSame('ab••@x.fr', PortalController::maskEmail('ab@x.fr'));
        self::assertSame('••••••••5678', PortalController::maskPhone('+33612345678'));
    }
}
