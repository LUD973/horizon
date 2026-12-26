<?php
declare(strict_types=1);

namespace {
    if (!function_exists('wp_remote_post')) {
        function wp_remote_post(string $url, array $args = []) { $GLOBALS['fcp_stripe_calls'][] = [$url, $args];
            return str_ends_with($url, 'customers') ? ['code' => 200, 'body' => '{"id":"cus_TEST123"}'] : ['code' => 200, 'body' => '{"id":"cs_test_1","url":"https://checkout.stripe.com/c/x"}']; }
    }
    if (!function_exists('wp_remote_retrieve_response_code')) { function wp_remote_retrieve_response_code($r) { return $r['code']; } }
    if (!function_exists('wp_remote_retrieve_body')) { function wp_remote_retrieve_body($r) { return $r['body']; } }
    if (!function_exists('is_wp_error')) { function is_wp_error($x) { return false; } }
}

namespace FCP\Horizon\Tests\Unit {

use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Support\Config;
use PHPUnit\Framework\TestCase;

final class StripeSavedCardTest extends TestCase
{
    private static function client(): StripeClient
    {
        $r = new \ReflectionClass(Config::class);
        $c = $r->newInstanceWithoutConstructor();
        $p = $r->getProperty('values');
        $p->setAccessible(true);
        $p->setValue($c, ['STRIPE_SECRET_KEY' => 'sk_test_x']);
        return new StripeClient($c);
    }

    private static function order(string $savedFor): array
    {
        return ['reference' => 'FCP-2026-000200', 'email' => 'client@example.com', 'amount_cents' => 11000, 'name' => 'Transfert', 'description' => 'CDG → Paris',
            'success_url' => 'https://www.frenchclassprestige.com/mon-espace/', 'cancel_url' => 'https://www.frenchclassprestige.com/mon-espace/', 'saved_for' => $savedFor, 'customer_name' => 'Client Exemple'];
    }

    public function testSignedInClientCanSaveCardAnonymousCannot(): void
    {
        $GLOBALS['fcp_stripe_calls'] = [];
        self::client()->createCheckoutSession(self::order('33333333-aaaa-bbbb-cccc-000000000001'));
        $calls = $GLOBALS['fcp_stripe_calls'];
        self::assertTrue(str_ends_with($calls[0][0], 'customers'));
        parse_str($calls[1][1]['body'], $b);
        self::assertSame('cus_TEST123', $b['customer']);
        self::assertArrayNotHasKey('customer_email', $b);
        self::assertSame('enabled', $b['saved_payment_method_options']['payment_method_save']);

        $GLOBALS['fcp_stripe_calls'] = [];
        self::client()->createCheckoutSession(self::order(''));
        $calls = $GLOBALS['fcp_stripe_calls'];
        self::assertCount(1, $calls);
        parse_str($calls[0][1]['body'], $b);
        self::assertSame('client@example.com', $b['customer_email']);
        self::assertArrayNotHasKey('saved_payment_method_options', $b);

        // Deuxième paiement du même client : le client Stripe est réutilisé, pas recréé.
        $GLOBALS['fcp_stripe_calls'] = [];
        self::client()->createCheckoutSession(self::order('33333333-aaaa-bbbb-cccc-000000000001'));
        self::assertCount(1, $GLOBALS['fcp_stripe_calls']);
    }

    public function testPaymentPageLanguage(): void
    {
        foreach (['en' => 'en', 'fr' => 'fr', '' => 'fr'] as $given => $expected) {
            $GLOBALS['fcp_stripe_calls'] = [];
            self::client()->createCheckoutSession(self::order('') + ($given !== '' ? ['locale' => $given] : []));
            parse_str($GLOBALS['fcp_stripe_calls'][0][1]['body'], $b);
            self::assertSame($expected, $b['locale']);
        }
    }
}
}
