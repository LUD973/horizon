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
            'locale'               => ($o['locale'] ?? 'fr') === 'en' ? 'en' : 'fr',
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

        // Carte enregistrable : seulement pour un client authentifié (Mon espace). Case facultative, jamais précochée,
        // affichée par Stripe ; la carte reste chez Stripe, le site ne voit jamais ses numéros.
        $saved = false;
        $who = (string) ($o['saved_for'] ?? '');
        if ($who !== '' && is_email((string) $o['email'])) {
            $cus = $this->customerFor($who, (string) $o['email'], (string) ($o['customer_name'] ?? ''));
            if ($cus !== null) {
                unset($body['customer_email']);
                $body['customer'] = $cus;
                $body['saved_payment_method_options'] = ['payment_method_save' => 'enabled', 'payment_method_remove' => 'enabled'];
                $saved = true;
            }
        }

        $res = wp_remote_post(self::API . 'checkout/sessions', [
            'timeout' => 20,
            'headers' => [
                'Authorization'   => 'Bearer ' . $this->config->get('STRIPE_SECRET_KEY'),
                'Content-Type'    => 'application/x-www-form-urlencoded',
                'Idempotency-Key' => 'fcp-' . md5((string) $o['reference'] . '|' . (int) $o['amount_cents'] . (isset($o['idem']) ? '|' . $o['idem'] : '') . ($saved ? '|saved' : '')),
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
     * Client Stripe du contact (créé une fois, par mode test ou réel). Null si Stripe ne répond pas : le paiement
     * se fait alors comme avant, sans carte enregistrable.
     */
    public function customerFor(string $contactId, string $email, string $name): ?string
    {
        $key = 'fcp_stripe_cus_' . ($this->isLive() ? 'l' : 't') . '_' . md5($contactId);
        $id = (string) get_option($key, '');
        if (preg_match('/^cus_[A-Za-z0-9]+$/', $id)) {
            return $id;
        }
        $res = wp_remote_post(self::API . 'customers', [
            'timeout' => 15,
            'headers' => [
                'Authorization'   => 'Bearer ' . $this->config->get('STRIPE_SECRET_KEY'),
                'Content-Type'    => 'application/x-www-form-urlencoded',
                'Idempotency-Key' => 'fcp-cus-' . md5($key),
                'Stripe-Version'  => '2024-06-20',
            ],
            'body' => http_build_query(array_filter(['email' => $email, 'name' => mb_substr($name, 0, 120), 'metadata' => ['contact_id' => $contactId]]), '', '&'),
        ]);
        if (is_wp_error($res)) {
            return null;
        }
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        $id = is_array($json) ? (string) ($json['id'] ?? '') : '';
        if ((int) wp_remote_retrieve_response_code($res) >= 400 || !preg_match('/^cus_[A-Za-z0-9]+$/', $id)) {
            Logger::error('Stripe : client non créé', ['code' => (int) wp_remote_retrieve_response_code($res)]);
            return null;
        }
        update_option($key, $id, false);
        return $id;
    }

    /** Client Stripe déjà créé pour ce contact (sans en créer). */
    public function existingCustomer(string $contactId): ?string
    {
        $id = (string) get_option('fcp_stripe_cus_' . ($this->isLive() ? 'l' : 't') . '_' . md5($contactId), '');
        return preg_match('/^cus_[A-Za-z0-9]+$/', $id) ? $id : null;
    }

    /**
     * Appel Stripe générique (GET ou POST), réponse décodée ou null.
     *
     * @param array<string,mixed> $params
     * @return array<string,mixed>|null
     */
    public function call(string $method, string $path, array $params = [], string $idem = ''): ?array
    {
        $headers = ['Authorization' => 'Bearer ' . $this->config->get('STRIPE_SECRET_KEY'), 'Stripe-Version' => '2024-06-20'];
        $args = ['timeout' => 15, 'headers' => $headers];
        if ($method === 'GET') {
            $url = self::API . $path . ($params ? '?' . http_build_query($params, '', '&') : '');
            $res = function_exists('wp_remote_get') ? wp_remote_get($url, $args) : null;
        } else {
            $args['headers']['Content-Type'] = 'application/x-www-form-urlencoded';
            if ($idem !== '') {
                $args['headers']['Idempotency-Key'] = $idem;
            }
            $args['body'] = http_build_query($params, '', '&');
            $res = wp_remote_post(self::API . $path, $args);
        }
        if ($res === null || is_wp_error($res)) {
            return null;
        }
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        if ((int) wp_remote_retrieve_response_code($res) >= 400 || !is_array($json)) {
            Logger::error('Stripe : appel refusé', ['path' => preg_replace('/[A-Za-z0-9_]{20,}/', '…', $path), 'code' => (int) wp_remote_retrieve_response_code($res)]);
            return null;
        }
        return $json;
    }

    /** @return array<int,array<string,mixed>> cartes enregistrées du client */
    public function cards(string $customer): array
    {
        $r = $this->call('GET', 'customers/' . rawurlencode($customer) . '/payment_methods', ['type' => 'card', 'limit' => 20]);
        return is_array($r['data'] ?? null) ? $r['data'] : [];
    }

    /** Page Stripe pour ajouter une carte sans paiement (Checkout en mode « setup »). @return array{id:string,url:string}|null */
    public function setupSession(string $customer, string $successUrl, string $cancelUrl, string $usage, bool $en = false): ?array
    {
        $r = $this->call('POST', 'checkout/sessions', [
            'mode' => 'setup', 'currency' => 'eur', 'locale' => $en ? 'en' : 'fr', 'customer' => $customer, 'payment_method_types' => ['card'],
            'success_url' => $successUrl, 'cancel_url' => $cancelUrl, 'metadata' => ['usage' => $usage, 'purpose' => 'wallet'],
        ]);
        return isset($r['id'], $r['url']) ? ['id' => (string) $r['id'], 'url' => (string) $r['url']] : null;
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
