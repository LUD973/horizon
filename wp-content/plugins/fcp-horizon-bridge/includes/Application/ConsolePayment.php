<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Encaissement depuis la Console, pour une course réservée par téléphone, WhatsApp ou sur place.
 *
 * 1. Lien de paiement : session Stripe Checkout valable 24 h, envoyée au client par e-mail
 *    et prête à copier dans WhatsApp ou un SMS. Le webhook Stripe marque la course payée.
 * 2. Encaissé autrement : virement, espèces, terminal de paiement… La Console l'enregistre
 *    (provider « manual ») pour que les finances et les récapitulatifs soient justes.
 *
 * La carte n'est jamais saisie par l'équipe : le client la tape lui-même sur la page Stripe.
 */
final class ConsolePayment
{
    public const METHODS = [
        'transfer' => 'Virement',
        'cash'     => 'Espèces',
        'terminal' => 'Terminal de paiement',
        'cheque'   => 'Chèque',
        'other'    => 'Autre',
    ];
    private const TTL = 86000; // un peu moins de 24 h (plafond Stripe)

    public function __construct(private Config $config)
    {
    }

    /**
     * @param array<string,mixed> $row course (ConsoleRepository::byReference)
     * @return array{url:string,mailed:int,wa:string,text:string}
     */
    public function link(array $row, int $cents, string $email, bool $mail, string $by): array
    {
        $stripe = new StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            throw new \RuntimeException('stripe_off');
        }
        $ref = (string) $row['public_reference'];
        $d = $row['details'] ?? [];
        $c = $row['contact'] ?? [];
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        $date = (string) ($d['service_date'] ?? '');
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $origin = (string) ($d['origin'] ?? '');
        $dest = (string) ($d['destination'] ?? '');
        $label = ($en ? 'Your booking · ' : 'Votre réservation · ') . $ref;
        $email = is_email($email) ? strtolower($email) : (is_email((string) ($c['email'] ?? '')) ? strtolower((string) $c['email']) : '');

        $payments = new PaymentRepository(new SupabaseClient($this->config));
        $id = $payments->create([
            'enquiry_id'       => $row['id'] ?? null,
            'public_reference' => $ref,
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'pending',
            'customer_email'   => $email !== '' ? $email : null,
            'description'      => $label,
            'pricing'          => ['console' => $by, 'first_name' => (string) ($c['first_name'] ?? ''), 'service_date' => trim($date . ' ' . $time)],
            'livemode'         => $stripe->isLive(),
        ]);
        $back = home_url($en ? '/en/' : '/');
        try {
            $session = $stripe->createCheckoutSession([
                'reference'    => $ref,
                'email'        => $email,
                'amount_cents' => $cents,
                'locale'       => $en ? 'en' : 'fr',
                'name'         => $label,
                'description'  => trim(($date !== '' ? ($en ? 'On ' : 'Le ') . $date . ($time !== '' ? ($en ? ' at ' : ' à ') . $time : '') . ' · ' : '') . $origin . ($dest !== '' && $dest !== $origin ? ' → ' . $dest : '')),
                'success_url'  => $back . '#paiement?ref=' . rawurlencode($ref) . '&etat=ok',
                'cancel_url'   => $back . '#paiement?ref=' . rawurlencode($ref) . '&etat=annule',
                'ttl'          => self::TTL,
                'idem'         => $id,
            ]);
        } catch (\RuntimeException $e) {
            $payments->markFailed($id, $e->getMessage());
            throw $e;
        }
        $payments->attachSession($id, $session['id'], $stripe->isLive());
        $url = (string) $session['url'];

        $amount = number_format($cents / 100, $cents % 100 ? 2 : 0, ',', ' ');
        $mailed = 0;
        if ($mail) {
            try {
                $lines = [
                    $en ? 'Thank you for your booking. To confirm it, here is your secure payment link (valid 24 hours):' : 'Merci pour votre réservation. Pour la confirmer, voici votre lien de paiement sécurisé (valable 24 heures) :',
                    trim(($date !== '' ? $date . ($time !== '' ? ' · ' . $time : '') . ' · ' : '') . $origin . ($dest !== '' && $dest !== $origin ? ' → ' . $dest : '')),
                    ($en ? 'Total: €' : 'Total : ') . $amount . ($en ? ' incl. VAT' : ' € TTC'),
                    $en ? 'Payment is handled by Stripe: the Maison never sees your card details.' : 'Le paiement est sécurisé par Stripe : la Maison n’a jamais accès à vos données de carte.',
                ];
                $row2 = $row;
                if ($email !== '' && strtolower((string) ($c['email'] ?? '')) !== $email) {
                    // Adresse donnée au téléphone : on l'utilise pour cet envoi.
                    $row2['contact'] = array_merge(is_array($c) ? $c : [], ['email' => $email]);
                    $row2['booker'] = [];
                }
                $mailed = (new ClientJourney($this->config))->notice($row2, $en ? 'Payment link · €' . $amount : 'Lien de paiement · ' . $amount . ' €', $lines, $en ? 'Pay securely' : 'Régler en ligne', $url);
            } catch (\Throwable $e) {
                Logger::error('Lien de paiement : e-mail non envoyé', ['error' => $e->getMessage()]);
            }
        }
        $first = (string) ($c['first_name'] ?? '');
        $msg = $en
            ? 'Hello' . ($first !== '' ? ' ' . $first : '') . ', here is the secure link to pay for your booking ' . $ref . ' (€' . $amount . ', valid 24 h): ' . $url . "\nFrench Class Prestige\n" . \FCP\Horizon\Support\Tagline::text(true)
            : 'Bonjour' . ($first !== '' ? ' ' . $first : '') . ', voici le lien sécurisé pour régler votre réservation ' . $ref . ' (' . $amount . ' €, valable 24 h) : ' . $url . "\nFrench Class Prestige\n" . \FCP\Horizon\Support\Tagline::text(false);
        $phone = preg_replace('/\D/', '', (string) ($c['phone'] ?? '')) ?? '';
        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
            $phone = '33' . substr($phone, 1);
        }
        return ['url' => $url, 'mailed' => $mailed, 'wa' => 'https://wa.me/' . $phone . '?text=' . rawurlencode($msg), 'text' => $msg];
    }

    /**
     * Règlement reçu hors ligne : enregistré comme payé, avec le moyen et la personne.
     * @param array<string,mixed> $row
     */
    public function manual(array $row, int $cents, string $method, string $note, string $by): void
    {
        $label = self::METHODS[$method] ?? self::METHODS['other'];
        (new PaymentRepository(new SupabaseClient($this->config)))->create([
            'enquiry_id'       => $row['id'] ?? null,
            'public_reference' => (string) $row['public_reference'],
            'provider'         => 'manual',
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'paid',
            'paid_at'          => gmdate('c'),
            'customer_email'   => is_email((string) ($row['contact']['email'] ?? '')) ? (string) $row['contact']['email'] : null,
            'description'      => 'Encaissé hors ligne · ' . $label,
            'pricing'          => ['console' => $by, 'method' => $method],
            'livemode'         => true,
            'status_note'      => trim($label . ($note !== '' ? ' · ' . $note : '')),
            'status_set_by'    => $by,
            'status_set_at'    => gmdate('c'),
        ]);
    }

    /** Liens envoyés et encaissements de la course, pour la fiche de la Console. @param array<int,array<string,mixed>> $payments @return array<int,array<string,mixed>> */
    public static function view(array $payments): array
    {
        $out = [];
        foreach ($payments as $p) {
            $out[] = [
                'status' => (string) ($p['status'] ?? ''),
                'amount' => (int) ($p['amount_cents'] ?? 0),
                'how'    => ($p['provider'] ?? 'stripe') === 'manual' ? (string) ($p['status_note'] ?? 'Hors ligne') : 'Carte en ligne',
                'live'   => (bool) ($p['livemode'] ?? false),
                'at'     => (string) ($p['paid_at'] ?? $p['created_at'] ?? ''),
            ];
        }
        return $out;
    }
}
