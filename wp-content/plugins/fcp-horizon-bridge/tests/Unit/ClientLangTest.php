<?php
declare(strict_types=1);

namespace {
    if (!function_exists('home_url')) { function home_url($p = '/') { return 'https://example.test' . $p; } }
    if (!function_exists('wp_timezone')) { function wp_timezone() { return new \DateTimeZone('Europe/Paris'); } }
    if (!function_exists('add_query_arg')) { function add_query_arg($k, $v, $u) { return $u . (str_contains($u, '?') ? '&' : '?') . $k . '=' . $v; } }
    if (!function_exists('esc_url_raw')) { function esc_url_raw($u) { return (string) $u; } }
    if (!function_exists('rest_url')) { function rest_url($p = '') { return 'https://example.test/wp-json/' . $p; } }
    if (!function_exists('wp_json_encode')) { function wp_json_encode($d) { return json_encode($d); } }
}

namespace FCP\Horizon\Tests\Unit {

use FCP\Horizon\Application\QuotePage;
use FCP\Horizon\Application\QuoteService;
use FCP\Horizon\Domain\Quotes;
use FCP\Horizon\Support\ClientLang;
use PHPUnit\Framework\TestCase;

/** Garde-fou : aucun texte client n'existe en français sans sa version anglaise. */
final class ClientLangTest extends TestCase
{
    private const FRENCH = '/[éèêàçùœÀÉ]|\b(votre|vos|vous|nous|le|les|des|du|et|avec|pour|sur|jour|séjour|voyageurs?)\b/iu';

    public function testEveryPhraseHasItsEnglishVersion(): void
    {
        $map = ClientLang::map();
        $root = dirname(__DIR__, 2) . '/includes';
        $n = 0;
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() !== 'php') {
                continue;
            }
            preg_match_all("/\\bL::t\\('((?:[^'\\\\]|\\\\.)*)'/u", (string) file_get_contents($f->getPathname()), $m);
            foreach ($m[1] as $k) {
                $k = str_replace("\\'", "'", $k);
                self::assertArrayHasKey($k, $map, $f->getFilename() . ' : phrase sans version anglaise');
                self::assertSame(preg_match_all('/%s/', $k), preg_match_all('/%s/', $map[$k]), $k);
                $n++;
            }
        }
        self::assertGreaterThan(150, $n);
    }

    /** @return array<string,mixed> */
    private static function quote(string $locale, array $more = []): array
    {
        $day = date('Y-m-d', time() + 40 * 86400);
        return array_merge([
            'id' => 'abcdefghjkmn', 'key' => 'k', 'num' => 'FCP-P-2026-0099', 'version' => 1, 'title' => '', 'intro' => '', 'message' => '', 'pax' => 2, 'bags' => 3, 'validity' => 7, 'disc' => 5,
            'client' => ['civ' => 'Mme', 'first' => 'Jane', 'last' => 'Doe', 'phone' => '+447700900000', 'email' => 'jane@example.com', 'company' => '', 'kind' => 'private', 'locale' => $locale],
            'lines' => [['sub' => 'transfer', 'title' => 'Transfert aéroport', 'detail' => '', 'date' => $day, 'time' => '10:00', 'disc' => 10, 'price' => 22000, 'fleet' => [['range' => 'c', 'qty' => 2, 'price' => 11000, 'cost' => null]], 'vat' => 10]],
            'pay' => ['mode' => 'deposit', 'pct' => 30, 'methods' => ['card', 'transfer']],
            'issued' => ['date' => date('Y-m-d'), 'until' => date('Y-m-d', time() + 7 * 86400)], 'sent_at' => gmdate('c'),
        ], $more);
    }

    public function testProposalPageAndPdfFollowTheClientLanguage(): void
    {
        $states = [
            'open' => [], 'expired' => ['issued' => ['date' => '2026-01-01', 'until' => '2026-01-08']],
            'transfer' => ['accepted' => ['at' => gmdate('c'), 'method' => 'transfer', 'amount' => 5000]],
            'paid' => ['paid' => ['at' => gmdate('c'), 'amount' => 999999, 'via' => 'card']],
            'deposit' => ['paid' => ['at' => gmdate('c'), 'amount' => 5000, 'via' => 'card', 'deposit' => true]],
        ];
        foreach ($states as $name => $more) {
            $html = QuotePage::page(self::quote('en', $more));
            $txt = strip_tags((string) preg_replace('#<(style|script)\b.*?</\1>#s', ' ', $html));
            self::assertDoesNotMatchRegularExpression(self::FRENCH, str_replace('49 rue de Ponthieu, 75008 Paris', '', (string) preg_replace('/CM2C \([^)]*\)/', '', str_replace('“acompte”', '', $txt))), $name);
            self::assertStringContainsString('<html lang="en">', $html);
            self::assertMatchesRegularExpression('/votre|séjour/iu', strip_tags(QuotePage::page(self::quote('fr', $more))));
            self::assertFalse(ClientLang::en(), 'La langue est rétablie après le rendu');
        }
        self::assertStringStartsWith('%PDF', QuotePage::pdf(self::quote('en')));
    }

    public function testHouseTextsUseTheTranslationMadeWhenSending(): void
    {
        $q = self::quote('en', ['title' => 'Séjour à Paris', 'tr' => ['Séjour à Paris' => 'A stay in Paris']]);
        self::assertStringContainsString('A stay in Paris', QuotePage::page($q));
        self::assertStringContainsString('Séjour à Paris', QuotePage::page(array_merge($q, ['client' => ['locale' => 'fr'] + $q['client']])));
    }

    public function testBalanceMessage(): void
    {
        $t = QuoteService::balanceMessage(self::quote('en', ['paid' => ['at' => gmdate('c'), 'amount' => 5000, 'via' => 'card']]))['text'];
        self::assertStringStartsWith('Dear Ms Doe,', $t);
        self::assertStringEndsWith("French Class Prestige\nThe art of looking after you", $t);
        self::assertStringStartsWith('Bonjour Madame Doe,', QuoteService::balanceMessage(self::quote('fr'))['text']);
    }
}
}
