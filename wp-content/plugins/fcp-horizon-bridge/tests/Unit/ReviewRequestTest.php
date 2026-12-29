<?php
declare(strict_types=1);

namespace FCP\Horizon\Tests\Unit;

use FCP\Horizon\Application\AbandonedBooking;
use FCP\Horizon\Application\ReviewRequest;
use PHPUnit\Framework\TestCase;

final class ReviewRequestTest extends TestCase
{
    private const DONE = '2026-12-29T13:36:18+00:00'; // 14 h 36 à Paris

    /** @param array<string,mixed> $flex @return array<string,mixed> */
    private static function row(string $ref, array $flex, string $date = '2026-12-29', string $status = 'accepted', string $who = 'c1'): array
    {
        return ['public_reference' => $ref, 'status' => $status, 'contact_id' => $who, 'details' => ['service_date' => $date, 'service_time' => '14:00:00', 'flexible_json' => $flex]];
    }

    /** @param array<string,mixed> $more @return array<string,mixed> */
    private static function done(array $more = [], string $at = self::DONE): array
    {
        return $more + ['ride' => ['status' => 'done', 'at' => ['done' => $at]]];
    }

    private static function moment(string $iso): int
    {
        return (int) strtotime($iso);
    }

    public function testDelayAndWindow(): void
    {
        $r = self::row('A', self::done());
        $t = self::moment(self::DONE);
        self::assertSame('', ReviewRequest::due($r, [$r], $t + 1799));
        self::assertSame('review_ask', ReviewRequest::due($r, [$r], $t + 1800));
        self::assertSame('', ReviewRequest::due($r, [$r], $t + 86401));
        self::assertSame('', ReviewRequest::due($r, [$r], $t + 1800, $t + 60)); // terminée avant la mise en service
        $b = self::row('A', ['ride' => ['status' => 'on_board', 'at' => []]]);
        self::assertSame('', ReviewRequest::due($b, [$b], $t + 1800));
        $x = self::row('A', self::done(), '2026-12-29', 'rejected');
        self::assertSame('', ReviewRequest::due($x, [$x], $t + 1800));
    }

    public function testNightWaitsForMorning(): void
    {
        $r = self::row('A', self::done([], '2026-12-29T21:30:00+00:00'));
        self::assertSame('', ReviewRequest::due($r, [$r], self::moment('2026-12-29T22:05:00+00:00')));
        self::assertSame('', ReviewRequest::due($r, [$r], self::moment('2026-12-30T06:59:00+00:00')));
        self::assertSame('review_ask', ReviewRequest::due($r, [$r], self::moment('2026-12-30T07:00:00+00:00')));
    }

    public function testReminderOnce(): void
    {
        $ask = '2026-12-29T14:10:00+00:00';
        $t = self::moment($ask);
        $r = self::row('A', self::done(['notify' => ['review_ask' => $ask]]));
        self::assertSame('', ReviewRequest::due($r, [$r], $t + 172799));
        self::assertSame('review_reminder', ReviewRequest::due($r, [$r], $t + 172800));
        self::assertSame('', ReviewRequest::due($r, [$r], $t + 345601));
        foreach ([['review' => ['n' => 2]], ['review' => ['google' => $ask]]] as $answered) {
            $a = self::row('A', self::done(['notify' => ['review_ask' => $ask]] + $answered));
            self::assertSame('', ReviewRequest::due($a, [$a], $t + 172800));
        }
        $two = self::row('A', self::done(['notify' => ['review_ask' => $ask, 'review_reminder' => $ask]]));
        self::assertSame('', ReviewRequest::due($two, [$two], $t + 172800));
    }

    public function testOneRequestPerClient(): void
    {
        $now = self::moment(self::DONE) + 2400;
        $r = self::row('A', self::done());
        self::assertSame('', ReviewRequest::due($r, [$r, self::row('B', [], '2027-01-02')], $now)); // retour à venir
        self::assertSame('review_ask', ReviewRequest::due($r, [$r, self::row('B', [], '2027-01-08')], $now));
        self::assertSame('review_ask', ReviewRequest::due($r, [$r, self::row('B', [], '2027-01-02', 'rejected')], $now));
        self::assertSame('review_ask', ReviewRequest::due($r, [$r, self::row('B', [], '2027-01-02', 'accepted', 'c2')], $now));
        self::assertSame('', ReviewRequest::due($r, [$r, self::row('B', ['ride' => ['status' => 'on_board']])], $now)); // second véhicule en route
        self::assertSame('', ReviewRequest::due($r, [$r, self::row('B', self::done(['notify' => ['review_ask' => '2026-12-10T10:00:00+00:00']]), '2026-12-10')], $now));
        $p = self::row('A', self::done(['program' => 'dior']));
        self::assertSame('', ReviewRequest::due($p, [$p], $now)); // marque blanche
    }

    public function testMessage(): void
    {
        $m = ReviewRequest::message('FCP-1', 'Scott', true, false, 'https://x.test/avis/?g=1', '<p>★</p>', 'https://x.test/avis/?stop=1');
        self::assertStringContainsString('Leave a Google review', $m['html']);
        self::assertStringContainsString('https://x.test/avis/?g=1', $m['html']);
        self::assertStringContainsString('Dear Scott,', $m['text']);
        self::assertStringNotContainsString('only reminder', $m['html']);
        $f = ReviewRequest::message('FCP-1', '', false, true, 'g', '', 's');
        self::assertStringContainsString('Bonjour Madame, Monsieur,', $f['text']);
        self::assertStringContainsString('Cette relance est la seule.', $f['html']);
    }

    public function testOptOut(): void
    {
        $GLOBALS['__fcp_test_options'] = [];
        self::assertFalse(AbandonedBooking::optedOut('a@b.fr'));
        AbandonedBooking::optOut('A@b.fr ');
        self::assertTrue(AbandonedBooking::optedOut('a@b.fr'));
    }
}
