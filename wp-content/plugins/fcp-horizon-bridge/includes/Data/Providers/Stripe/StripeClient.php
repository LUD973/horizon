<?php
declare(strict_types=1);

namespace FCP\Horizon\Data\Providers\Stripe;

use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Client Stripe minimal (Checkout + vérification des webhooks), sans SDK.
 * Les clés restent côté serveur (wp-config : STRIPE_SECRET_KEY, STRIPE_WEBHOOK_SECRET).
 */
final class StripeClient
{
    private const API = 'https://api.stripe.com/v1/';
    private const TOLERANCE = 300; // secondes

    public function __construct(private Config $config)
    {
    }

    public function isConfigured(): bool
    {
        return $this->config->get('STRIPE_SECRET_KEY') !== '';
    }

    public function isLive(): bool
    {
        return str_starts_with($this->config->get('STRIPE_SECRET_KEY'), 'sk_live_')
            || str_starts_with($this->config->get('STRIPE_SECRET_KEY'), 'rk_live_');
    }

    /**
     * @param array<string,mixed> $o
     * @return array{id:string,url:string}
     */
    public function createCheckoutSession(array $o): array
    {
        $body = [
            'mode'                 => 'payment',
            'locale'               => 'fr',
            'customer_email'       => (string) $o['email'],
            'client_reference_id'  => (string) $o['reference'],
            'success_url'          => (string) $o['success_url'],
            'cancel_url'           => (string) $o['cancel_url'],
            'expires_at'           => time() + max(1800, min(86000, (int) ($o['ttl'] ?? 3600))),
            'payment_method_types' => ['card'],
            'line_items'           => [[
                'quantity'   => 1,
                'price_data' => [
                    'currency'     => 'eur',
                    'unit_amount'  => (int) $o['amount_cents'],
                    'product_data' => [
                        'name'        => mb_substr((string) $o['name'], 0, 250),
                        'description' => mb_substr((string) $o['description'], 0, 500),
                    ],
                ],
            ]],
            'metadata'             => ['reference' => (string) $o['reference']],
            'payment_intent_data'  => [
                'description'          => 'French Class Prestige · ' . $o['reference'],
                'metadata'             => ['reference' => (string) $o['reference']],
            ],
        ];

        $res = wp_remote_post(self::API . 'checkout/sessions', [
            'timeout' => 20,
            'headers' => [
                'Authorization'   => 'Bearer ' . $this->config->get('STRIPE_SECRET_KEY'),
                'Content-Type'    => 'application/x-www-form-urlencoded',
                'Idempotency-Key' => 'fcp-' . md5((string) $o['reference'] . '|' . (int) $o['amount_cents'] . (isset($o['idem']) ? '|' . $o['idem'] : '')),
                'Stripe-Version'  => '2024-06-20',
            ],
            'body' => http_build_query($body, '', '&'),
        ]);

        if (is_wp_error($res)) {
            Logger::error('Stripe transport error', ['error' => $res->get_error_message()]);
            throw new \RuntimeException('stripe_transport');
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        if ($code >= 400 || !is_array($json) || empty($json['url'])) {
            $msg = is_array($json) ? (string) ($json['error']['message'] ?? '') : '';
            Logger::error('Stripe checkout error', ['code' => $code, 'detail' => mb_substr($msg, 0, 240)]);
            throw new \RuntimeException('stripe_http_' . $code . ($msg !== '' ? ' ' . mb_substr(sanitize_text_field($msg), 0, 240) : ''));
        }
        return ['id' => (string) $json['id'], 'url' => (string) $json['url']];
    }

    /**
     * Vérifie la signature d'un webhook et retourne l'événement décodé.
     *
     * @return array<string,mixed>|null
     */
    public function verifyWebhook(string $payload, string $header): ?array
    {
        $secret = $this->config->get('STRIPE_WEBHOOK_SECRET');
        if ($secret === '' || $header === '') {
            return null;
        }
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $t = (int) $v;
            } elseif ($k === 'v1') {
                $sigs[] = $v;
            }
        }
        if ($t === null || $sigs === [] || abs(time() - $t) > self::TOLERANCE) {
            return null;
        }
        $expected = hash_hmac('sha256', $t . '.' . $payload, $secret);
        foreach ($sigs as $s) {
            if (hash_equals($expected, $s)) {
                $event = json_decode($payload, true);
                return is_array($event) ? $event : null;
            }
        }
        return null;
    }
}
