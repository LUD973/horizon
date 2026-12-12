<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\ReferralNotice;
use PHPUnit\Framework\TestCase;

final class ReferralNoticeTest extends TestCase
{
    public function testLetterNamesOnlyTheGuestFirstName(): void
    {
        $l = ReferralNotice::joinedLetter('ROMARIC', 'carine', false);
        self::assertSame('Carine a rejoint la Maison', $l['subject']);
        self::assertStringContainsString('Bonjour Romaric,', $l['text']);
        self::assertStringContainsString('sur votre recommandation', $l['text']);
        $en = ReferralNotice::joinedLetter('Romaric', 'Carine', true, 'Ludovic');
        self::assertSame('Carine has joined the Maison', $en['subject']);
        self::assertSame('Ludovic', substr($en['text'], -7));
    }
}
