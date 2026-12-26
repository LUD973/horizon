<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Objet oublié dans le véhicule.
 *
 *  1. Le client le signale depuis la course, dans Mon espace (objet, adresse de restitution, moment souhaité).
 *  2. Le chauffeur est prévenu aussitôt et répond dans son application : trouvé, ou pas dans son véhicule.
 *  3. Trouvé : le client règle la restitution en ligne (rien à payer si l'objet n'est pas retrouvé).
 *  4. Payé : le chauffeur rapporte l'objet et touche sa part (50 € par défaut), ajoutée à sa rémunération de la course.
 *     Le prix client couvre la part du chauffeur et les frais Stripe, arrondi à l'euro supérieur.
 *
 * Stockage : enquiry_details.flexible_json.lost de la course d'origine.
 * Paiement : référence « REF-OBJ », sans lien avec le paiement de la course (le prix de la course ne change pas).
 */
final class LostItem
{
    public const OPTION = 'fcp_lost';
    public const SUFFIX = '-OBJ';
    public const LABELS = [
        'requested' => 'Signalé, le chauffeur vérifie',
        'found'     => 'Retrouvé, restitution à régler',
        'not_found' => 'Pas retrouvé dans le véhicule',
        'paid'      => 'Restitution réglée, en cours',
        'returned'  => 'Objet rendu',
    ];

    public function __construct(private Config $config)
    {
    }

    /** @return array{pay:float,pct:float,fixed:float,price:int} */
    public static function settings(): array
    {
        $o = get_option(self::OPTION);
        $o = is_array($o) ? $o : [];
        $pay = isset($o['pay']) && (float) $o['pay'] >= 10 ? (float) $o['pay'] : 50.0;
        $pct = isset($o['pct']) && (float) $o['pct'] >= 0 && (float) $o['pct'] < 10 ? (float) $o['pct'] : 1.5;
        $fixed = isset($o['fixed']) && (float) $o['fixed'] >= 0 && (float) $o['fixed'] < 5 ? (float) $o['fixed'] : 0.25;
        // Prix client : la part du chauffeur reste entière une fois les frais Stripe prélevés.
        $price = (int) ceil(($pay + $fixed) / (1 - $pct / 100));
        return ['pay' => round($pay, 2), 'pct' => $pct, 'fixed' => $fixed, 'price' => $price];
    }

    /** @param array<string,mixed> $in */
    public static function saveSettings(array $in): array
    {
        update_option(self::OPTION, [
            'pay'   => max(10, min(500, (float) ($in['pay'] ?? 50))),
            'pct'   => max(0, min(9.9, (float) ($in['pct'] ?? 1.5))),
            'fixed' => max(0, min(4.9, (float) ($in['fixed'] ?? 0.25))),
        ], false);
        return self::settings();
    }

    /** Le client peut signaler un objet : course faite (ou passée) avec un chauffeur, dans les 30 derniers jours. @param array<string,mixed> $flex */
    public static function canReport(array $flex, string $date): bool
    {
        $done = !empty($flex['ride']['at']['done']) || ($date !== '' && $date < wp_date('Y-m-d'));
        return $done && !empty($flex['dispatch']['driver_id']) && $date >= wp_date('Y-m-d', time() - 30 * DAY_IN_SECONDS) && empty($flex['lost']);
    }

    /** Ce que voit chacun. @param array<string,mixed> $flex @return array<string,mixed>|null */
    public static function view(array $flex, string $who): ?array
    {
        $l = is_array($flex['lost'] ?? null) ? $flex['lost'] : null;
        if ($l === null) {
            return null;
        }
        $v = ['state' => (string) $l['state'], 'label' => self::LABELS[(string) $l['state']] ?? '', 'object' => (string) ($l['object'] ?? ''), 'when' => (string) ($l['when'] ?? ''), 'at' => (string) ($l['at'] ?? '')];
        if ($who === 'client') {
            $v['price'] = (int) ($l['price'] ?? self::settings()['price']);
            $v['address'] = (string) ($l['address'] ?? '');
        } elseif ($who === 'driver') {
            $v['pay'] = (float) ($l['pay'] ?? self::settings()['pay']);
            // L'adresse de restitution n'est donnée au chauffeur qu'une fois la restitution réglée.
            $v['address'] = in_array($l['state'], ['paid', 'returned'], true) ? (string) ($l['address'] ?? '') : '';
        } else {
            $v += ['address' => (string) ($l['address'] ?? ''), 'price' => (int) ($l['price'] ?? 0), 'pay' => (float) ($l['pay'] ?? 0)];
        }
        return $v;
    }

    /** Montants à ajouter à la course une fois la restitution réglée. @param array<string,mixed> $flex @return array{0:float,1:float} [prix TTC, part chauffeur] */
    public static function finance(array $flex): array
    {
        $l = $flex['lost'] ?? null;
        if (!is_array($l) || !in_array($l['state'] ?? '', ['paid', 'returned'], true)) {
            return [0.0, 0.0];
        }
        return [(float) ($l['price'] ?? 0), (float) ($l['pay'] ?? 0)];
    }

    /* ---------- Étapes ---------- */

    /** @param array<string,mixed> $row */
    public function report(array $row, string $object, string $address, string $when): void
    {
        $s = self::settings();
        $this->save($row, ['state' => 'requested', 'object' => $object, 'address' => $address, 'when' => $when, 'at' => gmdate('c'), 'price' => $s['price'], 'pay' => $s['pay']]);
        $ref = (string) $row['public_reference'];
        $this->toDriver($row, 'Objet oublié · ' . $ref, 'Un client a oublié : ' . $object . '. Regardez dans votre véhicule et répondez dans l’application.');
        $this->toMaison('Objet oublié signalé · ' . $ref, 'Le client signale un objet oublié : ' . $object . "\nRestitution souhaitée : " . $address . ($when !== '' ? ' (' . $when . ')' : '') . "\nLe chauffeur est prévenu. Suivi dans la Console : " . home_url('/console/'));
    }

    /** Réponse du chauffeur (ou de la Maison). @param array<string,mixed> $row */
    public function answer(array $row, bool $found): void
    {
        $this->save($row, ['state' => $found ? 'found' : 'not_found', ($found ? 'found_at' : 'not_found_at') => gmdate('c')]);
        $ref = (string) $row['public_reference'];
        $l = $this->current($row);
        if ($found) {
            $price = (int) ($l['price'] ?? self::settings()['price']);
            $this->toClient($row, 'found', (string) ($l['object'] ?? ''), $price);
            $this->toMaison('Objet retrouvé · ' . $ref, 'Le chauffeur a retrouvé l’objet. Le client est invité à régler la restitution (' . $price . ' €).');
        } else {
            $this->toClient($row, 'not_found', (string) ($l['object'] ?? ''));
            $this->toMaison('Objet non retrouvé · ' . $ref, 'Le chauffeur n’a pas retrouvé l’objet dans son véhicule. Le client est prévenu.');
        }
    }

    /** @param array<string,mixed> $row */
    public function checkout(array $row, string $email): string
    {
        $l = $this->current($row);
        if (($l['state'] ?? '') !== 'found') {
            throw new \RuntimeException('not_found_state');
        }
        $stripe = new StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            throw new \RuntimeException('stripe_off');
        }
        $ref = (string) $row['public_reference'];
        $cents = (int) ($l['price'] ?? self::settings()['price']) * 100;
        $payments = new PaymentRepository(new SupabaseClient($this->config));
        $id = $payments->create([
            'enquiry_id' => null, 'public_reference' => $ref . self::SUFFIX, 'amount_cents' => $cents, 'currency' => 'eur', 'status' => 'pending',
            'customer_email' => $email, 'description' => 'Restitution d’un objet oublié · ' . $ref, 'pricing' => ['lost' => $ref], 'livemode' => $stripe->isLive(),
        ]);
        $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr'));
        $back = home_url($en ? '/en/my-space/' : '/mon-espace/');
        $session = $stripe->createCheckoutSession([
            'reference' => $ref . self::SUFFIX, 'email' => $email, 'amount_cents' => $cents,
            'locale' => $en ? 'en' : 'fr',
            'name' => $en ? 'Return of a lost item' : 'Restitution d’un objet oublié',
            'description' => mb_substr((string) ($l['object'] ?? ''), 0, 200) . ($en ? ' · Journey ' : ' · Course ') . $ref,
            'success_url' => $back . '#objet?ref=' . rawurlencode($ref) . '&etat=ok', 'cancel_url' => $back . '#objet?ref=' . rawurlencode($ref) . '&etat=annule',
        ]);
        $payments->attachSession($id, $session['id'], $stripe->isLive());
        return (string) $session['url'];
    }

    /** Paiement reçu (webhook Stripe). */
    public function paid(string $paymentRef): void
    {
        $ref = substr($paymentRef, 0, -strlen(self::SUFFIX));
        $row = $this->repo()->byReference($ref);
        if ($row === null) {
            return;
        }
        $this->save($row, ['state' => 'paid', 'paid_at' => gmdate('c')]);
        $l = $this->current($row);
        $this->toDriver($row, 'Restitution réglée · ' . $ref, 'Le client a réglé : ' . number_format((float) ($l['pay'] ?? 50), 0, ',', ' ') . ' € pour vous. Adresse de restitution dans l’application.');
        $this->toClient($row, 'paid', (string) ($l['object'] ?? ''));
        $this->toMaison('Restitution réglée · ' . $ref, 'Le client a réglé la restitution. Le chauffeur rapporte l’objet à : ' . ($l['address'] ?? ''));
    }

    /** @param array<string,mixed> $row */
    public function returned(array $row): void
    {
        $this->save($row, ['state' => 'returned', 'returned_at' => gmdate('c')]);
        $this->toClient($row, 'returned');
    }

    /* ---------- Outils ---------- */

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function current(array $row): array
    {
        $fresh = $this->repo()->byReference((string) $row['public_reference']) ?? $row;
        $l = $fresh['details']['flexible_json']['lost'] ?? [];
        return is_array($l) ? $l : [];
    }

    /** @param array<string,mixed> $row @param array<string,mixed> $patch */
    private function save(array $row, array $patch): void
    {
        $fresh = $this->repo()->byReference((string) $row['public_reference']) ?? $row;
        $flex = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
        $flex['lost'] = array_merge(is_array($flex['lost'] ?? null) ? $flex['lost'] : [], $patch);
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $flex]);
        \FCP\Horizon\Support\Live::course($fresh);
    }

    /** @param array<string,mixed> $row */
    private function toDriver(array $row, string $title, string $body): void
    {
        try {
            $c = Chauffeurs::find((string) ($row['details']['flexible_json']['dispatch']['driver_id'] ?? ''));
            if ($c !== null) {
                (new PushNotifier($this->config))->notify('d:' . $c['id'], ['title' => $title, 'body' => $body, 'url' => DriverController::appLink($c) . '&m=' . rawurlencode((string) $row['public_reference']), 'tag' => 'lost-' . $row['public_reference'], 'ref' => (string) $row['public_reference']], DAY_IN_SECONDS);
            }
        } catch (\Throwable $e) {
            Logger::error('Objet oublié : chauffeur non prévenu', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Texte de chaque étape pour le client, dans sa langue (logique pure, testable).
     * L'objet reste écrit avec les mots du client.
     * @return array{0:string,1:string,2:string} [titre, message, bouton]
     */
    public static function clientText(string $step, bool $en, string $object = '', int $price = 0): array
    {
        $open = $en ? 'Open my space' : 'Ouvrir mon espace';
        if ($step === 'found') {
            return $en
                ? ['Your item has been found', 'Your chauffeur has found: ' . ($object !== '' ? $object : 'your item') . '. Settle the return (€' . $price . ' incl. VAT) in your space and he will bring it back to you.', 'Pay for the return']
                : ['Votre objet a été retrouvé', 'Votre chauffeur a retrouvé : ' . ($object !== '' ? $object : 'votre objet') . '. Réglez la restitution (' . $price . ' € TTC) dans votre espace : il vous le rapporte.', 'Régler la restitution'];
        }
        if ($step === 'not_found') {
            return $en
                ? ['Item not found', 'Your chauffeur has checked his vehicle and could not find: ' . ($object !== '' ? $object : 'your item') . '. You have not been charged. The Maison remains at your service on WhatsApp.', $open]
                : ['Objet non retrouvé', 'Votre chauffeur a vérifié son véhicule : ' . ($object !== '' ? $object : 'l’objet') . ' n’y est pas. Rien ne vous est facturé. La Maison reste à votre écoute sur WhatsApp.', $open];
        }
        if ($step === 'paid') {
            return $en
                ? ['Return confirmed', 'Thank you. Your chauffeur will bring your item back (' . ($object !== '' ? $object : 'your item') . ') to the address you gave. The Maison will confirm the time.', $open]
                : ['Restitution confirmée', 'Merci. Votre chauffeur vous rapporte ' . ($object !== '' ? $object : 'votre objet') . ' à l’adresse indiquée. La Maison vous confirme le moment.', $open];
        }
        return $en
            ? ['Item returned', 'Your item has been returned to you. Thank you for your trust.', $open]
            : ['Objet rendu', 'Votre objet vous a été rendu. Merci de votre confiance.', $open];
    }

    /** @param array<string,mixed> $row */
    private function toClient(array $row, string $step, string $object = '', int $price = 0): void
    {
        try {
            $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr'));
            [$title, $body, $cta] = self::clientText($step, $en, $object, $price);
            $push = new PushNotifier($this->config);
            foreach (array_unique(array_filter([(string) ($row['contact_id'] ?? ''), (string) ($row['booked_by_contact_id'] ?? '')])) as $k) {
                $push->notify('c:' . $k, ['title' => $title, 'body' => $body, 'url' => home_url($en ? '/en/my-space/' : '/mon-espace/'), 'tag' => 'lost-' . $row['public_reference'], 'ref' => (string) $row['public_reference']], DAY_IN_SECONDS);
            }
            (new ClientJourney($this->config))->notice($row, $title, [$body], $cta);
        } catch (\Throwable $e) {
            Logger::error('Objet oublié : client non prévenu', ['error' => $e->getMessage()]);
        }
    }

    private function toMaison(string $subject, string $txt): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if ($brevo->isConfigured() && $to !== '' && $this->config->get('FCP_MAIL_FROM') !== '') {
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
            }
        } catch (\Throwable $e) {
            Logger::error('Objet oublié : Maison non prévenue', ['error' => $e->getMessage()]);
        }
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }
}
