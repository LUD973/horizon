<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;

/**
 * Paiement en ligne (Stripe Checkout) d'une demande déjà enregistrée.
 *
 * Partagé par le site (formulaires publics) et par Mon espace : le montant vient
 * toujours du PriceCalculator côté serveur, jamais du navigateur.
 */
final class Checkout
{
    /**
     * @param array{amount:int,label:string,tier:string,km:int,lines:string[]} $quote
     * @param array<string,mixed> $outcome  résultat d'EnquiryService::submit
     * @param array<string,mixed> $params   paramètres de la demande
     * @param string $savedFor contact authentifié (Mon espace) : carte enregistrable chez Stripe, jamais pour une demande anonyme
     * @return string URL de la page de paiement Stripe
     */
    public static function start(Config $config, StripeClient $stripe, array $quote, array $outcome, array $params, string $savedFor = ''): string
    {
        $reference = (string) $outcome['reference'];
        $cents = $quote['amount'] * 100;
        $label = $quote['label'] . ($quote['lines'] !== [] ? ' · ' . implode(' · ', $quote['lines']) : '');
        $email = sanitize_email((string) ($params['email'] ?? ''));
        $date = (string) ($params['service_date'] ?? '');
        $time = (string) ($params['service_time'] ?? '');
        $origin = sanitize_text_field((string) ($params['origin'] ?? ''));
        $dest = sanitize_text_field((string) ($params['destination'] ?? ''));

        $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($params['locale'] ?? 'fr'));
        $payments = new PaymentRepository(new SupabaseClient($config));
        $paymentId = $payments->create([
            'enquiry_id'       => $outcome['enquiry_id'] ?? null,
            'public_reference' => $reference,
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'pending',
            'customer_email'   => $email,
            'description'      => $label,
            'pricing'          => [
                'input'        => $params['pricing'] ?? [],
                'km'           => $quote['km'],
                'first_name'   => sanitize_text_field((string) ($params['first_name'] ?? '')),
                'service_date' => trim($date . ' ' . $time),
            ],
            'livemode'         => $stripe->isLive(),
        ]);

        $base = self::returnBase((string) ($params['return_url'] ?? ''));
        try {
            $session = $stripe->createCheckoutSession([
                'reference'    => $reference,
                'email'        => $email,
                'amount_cents' => $cents,
                'locale'       => $en ? 'en' : 'fr',
                'name'         => \FCP\Horizon\Domain\ServiceLabel::text($label, $en),
                'description'  => trim(($date !== '' ? ($en ? \FCP\Horizon\Domain\ServiceLabel::dateEn(trim($date . ' ' . $time)) : 'Le ' . $date . ($time !== '' ? ' à ' . $time : '')) . ' · ' : '') . $origin . ($dest !== '' && $dest !== $origin ? ' → ' . $dest : '') . ($en ? ' · Ref. ' : ' · Réf. ') . $reference),
                'success_url'  => $base . '#paiement?ref=' . rawurlencode($reference) . '&etat=ok',
                'cancel_url'   => $base . '#paiement?ref=' . rawurlencode($reference) . '&etat=annule',
                // Client connecté à Mon espace : il peut garder sa carte chez Stripe pour ses prochaines réservations.
                'saved_for'    => $savedFor,
                'customer_name' => trim(sanitize_text_field((string) ($params['first_name'] ?? '')) . ' ' . sanitize_text_field((string) ($params['last_name'] ?? ''))),
            ]);
        } catch (\RuntimeException $e) {
            $payments->markFailed($paymentId, $e->getMessage());
            throw $e;
        }
        $payments->attachSession($paymentId, $session['id'], $stripe->isLive());
        return $session['url'];
    }

    /** URL de retour : uniquement une page de ce site (jamais une URL fournie librement). */
    public static function returnBase(string $url): string
    {
        $home = home_url('/');
        $url = strtok($url, '#') ?: '';
        $h = static fn (string $u): string => preg_replace('/^www\./', '', strtolower((string) wp_parse_url($u, PHP_URL_HOST)));
        if ($url === '' || $h($url) !== $h($home) || !in_array(wp_parse_url($url, PHP_URL_SCHEME), ['https', 'http'], true)) {
            return $home;
        }
        return esc_url_raw($url);
    }
}
