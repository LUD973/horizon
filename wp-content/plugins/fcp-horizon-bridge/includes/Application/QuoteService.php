<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\ClientLang as L;
use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\EnquiryRepository;
use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Quotes;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Le parcours d'un devis : envoi au client, ouverture, demande d'ajustement, acceptation, règlement (carte ou
 * virement) et, une fois réglé, création des réservations confirmées dans le planning.
 *
 * Règle de la Maison : par carte, la réservation est confirmée au paiement ; par virement, à réception des fonds
 * (le gérant clique « Virement reçu »). Le gérant peut aussi confirmer sans attendre (compte réglé en fin de mois).
 */
final class QuoteService
{
    public const PATH = '/proposition';
    public const SETTINGS = 'fcp_quote_settings';
    public const CRON = 'fcp_horizon_quote_balance';

    public function __construct(private Config $config)
    {
    }

    /** Rappels du solde : chaque matin à 9 h (heure de Paris). */
    public function register(): void
    {
        add_action(self::CRON, [$this, 'runReminders']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::CRON)) {
                $at = new \DateTimeImmutable('today 09:00', wp_timezone());
                if ($at->getTimestamp() < time()) {
                    $at = $at->modify('+1 day');
                }
                wp_schedule_event($at->getTimestamp(), 'daily', self::CRON);
            }
        });
    }

    /** Coordonnées bancaires et réglages des devis (onglet Devis › Réglages). @return array<string,mixed> */
    public static function settings(): array
    {
        $s = get_option(self::SETTINGS);
        $s = is_array($s) ? $s : [];
        $groups = [];
        foreach (\FCP\Horizon\Domain\QuoteCatalog::GROUPS as $t) {
            foreach (array_keys(\FCP\Horizon\Domain\QuoteCatalog::GROUP_ROWS) as $r) {
                $v = $s['groups'][$t][$r] ?? null;
                $groups[$t][$r] = is_numeric($v) && (float) $v > 0 ? (float) $v : null;
            }
        }
        return [
            'groups' => $groups,
            'group_margin' => isset($s['group_margin']) ? max(0.0, min(80.0, (float) $s['group_margin'])) : 20.0,
            'holder' => (string) ($s['holder'] ?? 'French Class Prestige'),
            'iban'   => (string) ($s['iban'] ?? ''),
            'bic'    => (string) ($s['bic'] ?? ''),
            'bank'   => (string) ($s['bank'] ?? ''),
            'vat'    => (string) ($s['vat'] ?? 'FR58930486451'),
            'intro'  => (string) ($s['intro'] ?? 'Voici le programme que nous avons préparé pour vous. Chaque moment reste ajustable à vos envies.'),
        ];
    }

    /** @param array<string,mixed> $in @return array<string,mixed> */
    public static function saveSettings(array $in): array
    {
        $t = static fn ($v, int $n): string => trim(mb_substr(sanitize_text_field((string) $v), 0, $n));
        $cur = self::settings();
        $iban = strtoupper(preg_replace('/\s+/', '', $t($in['iban'] ?? $cur['iban'], 40)) ?? '');
        $groups = [];
        foreach (\FCP\Horizon\Domain\QuoteCatalog::GROUPS as $t) {
            foreach (array_keys(\FCP\Horizon\Domain\QuoteCatalog::GROUP_ROWS) as $r) {
                $v = $in['groups'][$t][$r] ?? $cur['groups'][$t][$r] ?? null;
                $v = is_string($v) ? str_replace([',', ' ', '€'], ['.', '', ''], $v) : $v;
                $groups[$t][$r] = is_numeric($v) && (float) $v > 0 ? round((float) $v, 2) : null;
            }
        }
        update_option(self::SETTINGS, [
            'groups' => $groups,
            'group_margin' => max(0.0, min(80.0, (float) str_replace(',', '.', (string) ($in['group_margin'] ?? $cur['group_margin'])))),
            'holder' => $t($in['holder'] ?? $cur['holder'], 120) ?: 'French Class Prestige',
            'iban'   => preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{10,30}$/', $iban) ? trim(chunk_split($iban, 4, ' ')) : '',
            'bic'    => strtoupper(preg_replace('/\s+/', '', $t($in['bic'] ?? $cur['bic'], 11)) ?? ''),
            'bank'   => $t($in['bank'] ?? $cur['bank'], 80),
            'vat'    => strtoupper(preg_replace('/\s+/', '', $t($in['vat'] ?? $cur['vat'], 20)) ?? ''),
            'intro'  => trim(mb_substr(sanitize_textarea_field((string) ($in['intro'] ?? $cur['intro'])), 0, 600)),
        ], false);
        return self::settings();
    }

    public static function link(array $q): string
    {
        return home_url(self::PATH . '/?q=' . rawurlencode((string) $q['key']));
    }

    private static function now(): string
    {
        return gmdate('c');
    }

    private static function today(): string
    {
        return wp_date('Y-m-d');
    }

    /**
     * Envoi au client : la proposition prend sa date d'émission et sa validité, part par e-mail si l'adresse est connue,
     * et le message WhatsApp est prêt (lien wa.me : la Maison l'envoie depuis son téléphone).
     *
     * @param array<string,mixed> $q
     * @return array{quote:array<string,mixed>,url:string,wa:string,text:string,mailed:bool}
     */
    public function send(array $q, string $by, bool $mail): array
    {
        $today = self::today();
        // Règle de la Maison (acompte au-delà de 500 €), sauf choix fait à la main dans l'éditeur.
        $q = Quotes::applyPayRule($q, $today);
        $q['issued'] = ['date' => $today, 'until' => Quotes::validUntil($today, (int) ($q['validity'] ?? Quotes::VALIDITY_DAYS))];
        $q['sent_at'] = self::now();
        unset($q['opened_at'], $q['opens'], $q['adjust'], $q['refused']);
        $q = Quotes::log($q, 'Envoyée au client (version ' . (int) $q['version'] . ')', $by, self::now());
        $url = self::link($q);
        $c = $q['client'];
        $en = Quotes::isEn($q);
        if ($en) {
            // Textes saisis par la Maison, traduits une fois pour toutes à l'envoi.
            $own = [(string) ($q['title'] ?? ''), (string) ($q['intro'] ?? ''), (string) ($q['message'] ?? '')];
            foreach ($q['lines'] ?? [] as $l) {
                array_push($own, (string) ($l['title'] ?? ''), (string) ($l['detail'] ?? ''));
            }
            $q['tr'] = L::translateAll($own);
        }
        [$msg, $hello, $text] = L::run($en, static function () use ($q, $c, $url): array {
            $msg = (string) ($q['message'] ?? '') !== '' ? L::free((string) $q['message']) : L::t('Voici la proposition que nous avons préparée pour vous. Vous pouvez la consulter, l’accepter ou nous demander un ajustement depuis ce lien.');
            $hello = self::hello($c);
            return [$msg, $hello, $hello . "\n\n" . $msg . "\n\n" . $url . "\n\nFrench Class Prestige\n" . L::t('L’art d’accompagner')];
        }, $q['tr'] ?? []);
        $mailed = false;
        if ($mail && ($c['email'] ?? '') !== '') {
            $mailed = L::run($en, fn (): bool => $this->mailClient($c['email'], L::t('Votre proposition') . ' · ' . Quotes::heading($q), $hello, [
                $msg,
                L::t('Montant : %s TTC · valable jusqu’au %s.', Quotes::eur(Quotes::totalsOf($q)['ttc']), Quotes::longDate($q['issued']['until'])),
                ...(($q['pay']['mode'] ?? '') === 'deposit' ? [L::t('Acompte de %s %% à l’acceptation (%s), solde avant le %s.', (int) $q['pay']['pct'], Quotes::eur(Quotes::dueNow($q)), Quotes::longDate(Quotes::balanceDue($q)))] : []),
            ], L::t('Voir ma proposition'), $url), $q['tr'] ?? []);
        }
        Quotes::put($q, gmdate('Y'));
        $phone = preg_replace('/\D/', '', (string) ($c['phone'] ?? '')) ?? '';
        if (str_starts_with($phone, '0') && strlen($phone) === 10) {
            $phone = '33' . substr($phone, 1);
        }
        return ['quote' => $q, 'url' => $url, 'wa' => 'https://wa.me/' . $phone . '?text=' . rawurlencode($text), 'text' => $text, 'mailed' => $mailed];
    }

    /** Le client ouvre sa proposition (pas compté quand c'est l'équipe qui regarde). @param array<string,mixed> $q */
    public function opened(array $q): void
    {
        if (is_user_logged_in() && current_user_can(\FCP\Horizon\Admin\BackOffice::CAP)) {
            return;
        }
        if (empty($q['sent_at'])) {
            return;
        }
        $first = empty($q['opened_at']);
        $q['opened_at'] ??= self::now();
        $q['opens'] = (int) ($q['opens'] ?? 0) + 1;
        if ($first) {
            $q = Quotes::log($q, 'Ouverte par le client', 'client', self::now());
        }
        Quotes::put($q, gmdate('Y'));
    }

    /** @param array<string,mixed> $q */
    public function adjust(array $q, string $text): void
    {
        $q['adjust'] = ['at' => self::now(), 'text' => $text];
        $q = Quotes::log($q, 'Ajustement demandé : ' . $text, 'client', self::now());
        Quotes::put($q, gmdate('Y'));
        $this->toMaison('Ajustement demandé · ' . $q['num'], Quotes::addressee($q['client']) . ' demande un ajustement de la proposition ' . $q['num'] . " :\n\n« " . $text . " »\n\nPréparez une nouvelle version dans la Console › Devis.");
    }

    /**
     * Acceptation par le client : son compte client est créé (ou retrouvé), puis il règle.
     *
     * @param array<string,mixed> $q
     * @param array<string,string> $who first, last, phone, email
     * @return array{ok:bool,message?:string,redirect?:string,transfer?:array<string,string>,amount?:int}
     */
    public function accept(array $q, array $who, string $method): array
    {
        if (!Quotes::acceptable($q, self::today())) {
            return ['ok' => false, 'message' => 'Cette proposition n’est plus ouverte à l’acceptation. Écrivez-nous : nous vous en préparons une nouvelle.'];
        }
        $methods = $q['pay']['methods'] ?? ['card', 'transfer'];
        if (!in_array($method, $methods, true)) {
            return ['ok' => false, 'message' => 'Choisissez votre moyen de règlement.'];
        }
        $phone = (str_starts_with(trim($who['phone']), '+') ? '+' : '') . (preg_replace('/\D/', '', $who['phone']) ?? '');
        if (mb_strlen($who['first']) < 2 || strlen(preg_replace('/\D/', '', $phone) ?? '') < 8 || !is_email($who['email'])) {
            return ['ok' => false, 'message' => 'Indiquez votre nom, votre téléphone et votre e-mail.'];
        }
        $email = strtolower($who['email']);
        try {
            $contacts = new ContactRepository(new SupabaseClient($this->config));
            $cid = $contacts->matchOrCreatePassenger(['first_name' => $who['first'], 'last_name' => $who['last'], 'phone' => $phone, 'email' => $email], (string) ($q['client']['locale'] ?? 'fr'));
        } catch (\Throwable $e) {
            Logger::error('Devis : compte client non créé', ['num' => $q['num'], 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Votre acceptation n’a pas pu être enregistrée. Réessayez dans un instant ou écrivez-nous sur WhatsApp.'];
        }
        $due = Quotes::dueNow($q, self::today());
        $q['contact_id'] = (string) $cid;
        $q['client']['first'] = $who['first'];
        $q['client']['last'] = $who['last'];
        $q['client']['phone'] = $phone;
        $q['client']['email'] = $email;
        $q['accepted'] = ['at' => self::now(), 'method' => $method, 'amount' => $due, 'version' => (int) $q['version']];
        $q = Quotes::log($q, 'Acceptée par le client · ' . ($method === 'card' ? 'règlement par carte' : 'règlement par virement'), 'client', self::now());
        Quotes::put($q, gmdate('Y'));
        $total = Quotes::eur($due);
        $isDeposit = $due < Quotes::totalsOf($q)['ttc'];
        if ($method === 'transfer') {
            $b = self::settings();
            $this->toMaison('Proposition acceptée · virement attendu · ' . $q['num'], Quotes::addressee($q['client']) . ' a accepté la proposition ' . $q['num'] . ' et réglera ' . $total . ' par virement (référence ' . $q['num'] . ").\n\nÀ réception des fonds : Console › Devis › « Virement reçu ». Les réservations sont alors créées dans le planning.");
            L::run(Quotes::isEn($q), fn (): bool => $this->mailClient($email, L::t('Votre proposition est acceptée'), self::hello($q['client']), [
                L::t('Merci pour votre confiance. Votre proposition %s est acceptée.', $q['num']),
                $isDeposit
                    ? L::t('Pour confirmer votre réservation, merci de régler l’acompte de %s par virement :', Quotes::eur($due))
                    : L::t('Pour confirmer votre réservation, merci de régler %s par virement :', Quotes::eur($due)),
                L::t('Titulaire : %s', $b['holder']) . ($b['iban'] !== '' ? ' · IBAN : ' . $b['iban'] : '') . ($b['bic'] !== '' ? ' · BIC : ' . $b['bic'] : '') . ' · ' . L::t('Référence : %s', $q['num']),
                L::t('Votre réservation est confirmée dès réception des fonds ; nous vous écrivons à ce moment-là.'),
                ...($isDeposit ? [L::t('Le solde de %s sera à régler avant le %s ; nous vous enverrons un rappel.', Quotes::eur(Quotes::totalsOf($q)['ttc'] - $due), Quotes::longDate(Quotes::balanceDue($q)))] : []),
            ], L::t('Voir ma proposition'), self::link($q)), $q['tr'] ?? []);
            return ['ok' => true, 'transfer' => ['holder' => $b['holder'], 'iban' => $b['iban'], 'bic' => $b['bic'], 'bank' => $b['bank'], 'ref' => (string) $q['num']], 'amount' => $due];
        }
        try {
            $url = $this->checkout($q, $due, $email);
        } catch (\Throwable $e) {
            Logger::error('Devis : paiement par carte indisponible', ['num' => $q['num'], 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Le paiement par carte est momentanément indisponible. Vous pouvez régler par virement, ou nous écrire sur WhatsApp.'];
        }
        $this->toMaison('Proposition acceptée · ' . $q['num'], Quotes::addressee($q['client']) . ' a accepté la proposition ' . $q['num'] . ' et passe au paiement par carte (' . $total . '). Les réservations seront créées dès le paiement reçu.');
        return ['ok' => true, 'redirect' => $url, 'amount' => $due];
    }

    /** Session Stripe Checkout pour le montant dû (la référence du paiement est le numéro du devis). @param array<string,mixed> $q */
    private function checkout(array $q, int $cents, string $email, string $suffix = ''): string
    {
        $stripe = new StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            throw new \RuntimeException('stripe_off');
        }
        $payments = new PaymentRepository(new SupabaseClient($this->config));
        $label = ($suffix !== '' ? 'Solde de votre séjour · ' : 'Votre proposition · ') . $q['num'];
        $id = $payments->create([
            'enquiry_id'       => null,
            'public_reference' => (string) $q['num'] . $suffix,
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'pending',
            'customer_email'   => $email,
            'description'      => $label,
            'pricing'          => ['quote' => (string) $q['num'], 'version' => (int) $q['version'], 'first_name' => (string) $q['client']['first'], 'balance' => $suffix !== ''],
            'livemode'         => $stripe->isLive(),
        ]);
        $en = ($q['client']['locale'] ?? 'fr') === 'en';
        $n = count($q['lines']);
        $back = self::link($q);
        try {
            $session = $stripe->createCheckoutSession([
                'reference'    => (string) $q['num'] . $suffix,
                'email'        => $email,
                'amount_cents' => $cents,
                'locale'       => $en ? 'en' : 'fr',
                'name'         => \FCP\Horizon\Domain\ServiceLabel::text($label, $en),
                'description'  => L::run($en, static fn (): string => Quotes::heading($q), $q['tr'] ?? []) . ' · ' . $n . ($en ? ' service' : ' prestation') . ($n > 1 ? 's' : ''),
                'success_url'  => $back . ($suffix !== '' ? '&etat=solde' : '&etat=ok'),
                'cancel_url'   => $back . '&etat=annule',
                'ttl'          => 86000,
                'idem'         => $id,
            ]);
        } catch (\RuntimeException $e) {
            $payments->markFailed($id, $e->getMessage());
            throw $e;
        }
        $payments->attachSession($id, $session['id'], $stripe->isLive());
        return (string) $session['url'];
    }

    /** Virement reçu (ou autre règlement hors ligne), enregistré par la Maison. @param array<string,mixed> $q */
    public function transferReceived(array $q, int $cents, string $by): array
    {
        (new PaymentRepository(new SupabaseClient($this->config)))->create([
            'enquiry_id'       => null,
            'public_reference' => (string) $q['num'],
            'provider'         => 'manual',
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'paid',
            'paid_at'          => self::now(),
            'customer_email'   => ($q['client']['email'] ?? '') !== '' ? $q['client']['email'] : null,
            'description'      => 'Virement reçu · ' . $q['num'],
            'pricing'          => ['quote' => (string) $q['num'], 'console' => $by, 'method' => 'transfer'],
            'livemode'         => true,
            'status_note'      => 'Virement',
            'status_set_by'    => $by,
            'status_set_at'    => self::now(),
        ]);
        return $this->paid((string) $q['num'], 'transfer', $cents, $by);
    }

    /**
     * Règlement reçu (webhook Stripe, virement saisi, ou confirmation du gérant sans règlement) : la proposition est
     * réglée et chaque prestation de transport devient une réservation confirmée. Rejouable sans doublon.
     *
     * @return array<string,mixed> devis à jour
     */
    public function paid(string $num, string $via, int $cents, string $by): array
    {
        $q = Quotes::byNumber($num);
        if ($q === null) {
            return [];
        }
        if (!empty($q['paid'])) {
            return $q;
        }
        $q['accepted'] ??= ['at' => self::now(), 'method' => $via, 'amount' => $cents, 'version' => (int) $q['version']];
        $q['paid'] = ['at' => self::now(), 'via' => $via, 'amount' => $cents, 'by' => $by];
        $q = Quotes::log($q, ['card' => 'Réglée par carte', 'transfer' => 'Virement reçu', 'console' => 'Confirmée par la Maison sans attendre le règlement'][$via] ?? 'Réglée', $by, self::now());
        if (Quotes::balanceOpen($q)) {
            $q['balance'] = ['amount' => Quotes::balanceAmount($q), 'due' => Quotes::balanceDue($q), 'sent' => []];
            $q = Quotes::log($q, 'Acompte reçu · solde de ' . Quotes::eur($q['balance']['amount']) . ' attendu avant le ' . Quotes::longDate($q['balance']['due']), 'Console', self::now());
        }
        Quotes::put($q, gmdate('Y'));
        try {
            $q['refs'] = $this->book($q);
            $q = Quotes::log($q, count($q['refs']) . ' réservation' . (count($q['refs']) > 1 ? 's' : '') . ' créée' . (count($q['refs']) > 1 ? 's' : '') . ' : ' . implode(', ', $q['refs']), 'Console', self::now());
        } catch (\Throwable $e) {
            Logger::error('Devis réglé : réservations non créées', ['num' => $num, 'error' => $e->getMessage()]);
            $q = Quotes::log($q, 'Réservations à créer à la main (erreur technique)', 'Console', self::now());
            $this->toMaison('À traiter · ' . $num, 'La proposition ' . $num . ' est réglée mais ses réservations n’ont pas pu être créées automatiquement. Créez-les depuis la Console.');
        }
        Quotes::put($q, gmdate('Y'));
        foreach ($q['refs'] ?? [] as $ref) {
            do_action('fcp_enquiry_status', $ref, 'accepted');
            do_action('fcp_dispatch', $ref);
        }
        $c = $q['client'];
        if (($c['email'] ?? '') !== '' && $via !== 'console') {
            $bal = Quotes::balanceOpen($q);
            L::run(Quotes::isEn($q), fn (): bool => $this->mailClient((string) $c['email'], L::t('Votre séjour est confirmé'), self::hello($c), [
                $bal
                    ? L::t('Merci, votre acompte de %s est bien reçu. Vos prestations sont confirmées.', Quotes::eur($cents))
                    : L::t('Merci, votre règlement de %s est bien reçu. Vos prestations sont confirmées.', Quotes::eur($cents)),
                ...($bal ? [L::t('Le solde de %s est à régler avant le %s, par carte ou par virement, depuis votre proposition. Nous vous enverrons un rappel quelques jours avant.', Quotes::eur(Quotes::balanceAmount($q)), Quotes::longDate(Quotes::balanceDue($q)))] : []),
                L::t('La veille de chaque trajet, vous recevez le prénom et la photo de votre chauffeur ; le jour J, vous suivez son arrivée en direct dans votre espace.'),
            ], L::t('Ouvrir mon espace'), home_url(L::en() ? '/en/my-space/' : '/mon-espace/')), $q['tr'] ?? []);
        }
        $this->toMaison(($via === 'card' ? 'Paiement reçu · ' : 'Confirmée · ') . $num, 'Proposition ' . $num . ' (' . Quotes::addressee($c) . ') : ' . Quotes::eur($cents) . ' · ' . $via . '. Réservations : ' . implode(', ', $q['refs'] ?? []) . '.');
        return $q;
    }

    /* ---------- Solde (après l'acompte) ---------- */

    /**
     * Le client règle son solde depuis sa proposition : par carte (Stripe, ou le lien Revolut saisi par la Maison)
     * ou par virement (coordonnées et référence « … SOLDE »).
     * @param array<string,mixed> $q
     * @return array{ok:bool,message?:string,redirect?:string,transfer?:array<string,string>,amount?:int}
     */
    public function payBalance(array $q, string $method): array
    {
        if (!Quotes::balanceOpen($q)) {
            return ['ok' => false, 'message' => 'Votre séjour est déjà réglé. Merci.'];
        }
        $amount = Quotes::balanceAmount($q);
        if ($method === 'transfer') {
            $b = self::settings();
            if (empty($q['balance']['transfer_at'])) {
                $q['balance']['transfer_at'] = self::now();
                $q = Quotes::log($q, 'Le client annonce un virement pour le solde', 'client', self::now());
                Quotes::put($q, gmdate('Y'));
                $this->toMaison('Solde par virement · ' . $q['num'], Quotes::addressee($q['client']) . ' réglera le solde de ' . Quotes::eur($amount) . ' par virement (référence ' . Quotes::balanceRef($q) . ").\n\nÀ réception : Console › Devis › « Solde reçu ».");
            }
            return ['ok' => true, 'transfer' => ['holder' => $b['holder'], 'iban' => $b['iban'], 'bic' => $b['bic'], 'bank' => $b['bank'], 'ref' => Quotes::balanceRef($q)], 'amount' => $amount];
        }
        $ext = (string) ($q['balance']['link'] ?? '');
        if ($ext !== '') {
            return ['ok' => true, 'redirect' => $ext, 'amount' => $amount];
        }
        $email = (string) ($q['client']['email'] ?? '');
        try {
            $url = $this->checkout($q, $amount, $email, Quotes::BALANCE_SUFFIX);
        } catch (\Throwable $e) {
            Logger::error('Devis : paiement du solde par carte indisponible', ['num' => $q['num'], 'error' => $e->getMessage()]);
            return ['ok' => false, 'message' => 'Le paiement par carte est momentanément indisponible. Vous pouvez régler par virement, ou nous écrire sur WhatsApp.'];
        }
        return ['ok' => true, 'redirect' => $url, 'amount' => $amount];
    }

    /** Solde reçu hors Stripe (virement, Revolut, autre), enregistré par la Maison. @param array<string,mixed> $q @return array<string,mixed> */
    public function balanceReceived(array $q, int $cents, string $via, string $by): array
    {
        (new PaymentRepository(new SupabaseClient($this->config)))->create([
            'enquiry_id'       => null,
            'public_reference' => (string) $q['num'] . Quotes::BALANCE_SUFFIX,
            'provider'         => 'manual',
            'amount_cents'     => $cents,
            'currency'         => 'eur',
            'status'           => 'paid',
            'paid_at'          => self::now(),
            'customer_email'   => ($q['client']['email'] ?? '') !== '' ? $q['client']['email'] : null,
            'description'      => 'Solde reçu · ' . $q['num'],
            'pricing'          => ['quote' => (string) $q['num'], 'console' => $by, 'method' => $via, 'balance' => true],
            'livemode'         => true,
            'status_note'      => $via === 'revolut' ? 'Revolut' : ($via === 'transfer' ? 'Virement' : 'Autre'),
            'status_set_by'    => $by,
            'status_set_at'    => self::now(),
        ]);
        return $this->balancePaid((string) $q['num'], $via, $cents, $by);
    }

    /** Solde réglé (webhook Stripe ou saisie de la Maison). Rejouable sans doublon. @return array<string,mixed> */
    public function balancePaid(string $num, string $via, int $cents, string $by): array
    {
        $q = Quotes::byNumber($num);
        if ($q === null) {
            return [];
        }
        if (!empty($q['balance']['paid'])) {
            return $q;
        }
        $q['balance'] = (is_array($q['balance'] ?? null) ? $q['balance'] : []) + ['amount' => Quotes::balanceAmount($q), 'due' => Quotes::balanceDue($q)];
        $q['balance']['paid'] = ['at' => self::now(), 'via' => $via, 'amount' => $cents, 'by' => $by];
        $q = Quotes::log($q, 'Solde reçu · ' . Quotes::eur($cents) . ' · ' . (['card' => 'carte', 'transfer' => 'virement', 'revolut' => 'Revolut'][$via] ?? 'autre'), $by, self::now());
        Quotes::put($q, gmdate('Y'));
        $c = $q['client'];
        if (($c['email'] ?? '') !== '') {
            L::run(Quotes::isEn($q), fn (): bool => $this->mailClient((string) $c['email'], L::t('Votre séjour est réglé'), self::hello($c), [
                L::t('Merci, le solde de %s est bien reçu. Votre séjour est entièrement réglé.', Quotes::eur($cents)),
                L::t('La veille de chaque trajet, vous recevez le prénom de votre chauffeur ; le jour J, vous suivez son arrivée en direct dans votre espace.'),
            ], L::t('Ouvrir mon espace'), home_url(L::en() ? '/en/my-space/' : '/mon-espace/')), $q['tr'] ?? []);
        }
        $this->toMaison('Solde reçu · ' . $num, 'Proposition ' . $num . ' (' . Quotes::addressee($c) . ') : solde de ' . Quotes::eur($cents) . ' reçu (' . $via . '). Séjour entièrement réglé.');
        return $q;
    }

    /** Message WhatsApp du solde, prêt à envoyer depuis le téléphone de la Maison. @param array<string,mixed> $q @return array{text:string,wa:string} */
    public static function balanceMessage(array $q): array
    {
        $c = $q['client'];
        $text = L::run(Quotes::isEn($q), static fn (): string => self::hello($c) . "\n\n"
            . L::t('Votre séjour approche. Le solde de %s est à régler avant le %s, par carte ou par virement, depuis votre proposition :', Quotes::eur(Quotes::balanceAmount($q)), Quotes::longDate(Quotes::balanceDue($q)))
            . "\n\n" . self::link($q) . "\n\n" . L::t('Au plaisir de vous accueillir.') . "\nFrench Class Prestige\n" . L::t('L’art d’accompagner'));
        return ['text' => $text, 'wa' => 'https://wa.me/' . self::waDigits((string) ($c['phone'] ?? '')) . '?text=' . rawurlencode($text)];
    }

    /** « Bonjour Madame Delmas, » / « Dear Ms Delmas, ». @param array<string,mixed> $c */
    private static function hello(array $c): string
    {
        $who = Quotes::addressee($c);
        return L::en() ? ($who !== '' ? 'Dear ' . $who . ',' : 'Dear guest,') : ($who !== '' ? 'Bonjour ' . $who . ',' : 'Bonjour,');
    }

    private static function waDigits(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone) ?? '';
        return str_starts_with($d, '0') && strlen($d) === 10 ? '33' . substr($d, 1) : $d;
    }

    /**
     * Rappel du solde : e-mail au client (« Votre séjour approche » / « Régler le solde »), ou, le lendemain de
     * l'échéance, alerte à la Maison pour appeler le client. Une étape n'est envoyée qu'une fois.
     * @param array<string,mixed> $q
     * @return array<string,mixed>
     */
    public function remind(array $q, string $step, string $by = 'Console'): array
    {
        $c = $q['client'];
        $amount = Quotes::eur(Quotes::balanceAmount($q));
        $due = Quotes::longDate(Quotes::balanceDue($q));
        if ($step === 'late') {
            $this->toMaison('Solde en attente · appeler ' . Quotes::addressee($c) . ' · ' . $q['num'], 'Le solde de ' . $amount . ' de la proposition ' . $q['num'] . ' était attendu le ' . $due . ".\n\nAppelez le client (" . ($c['phone'] ?? '') . ') : un oubli se règle en un message. La première prestation a lieu le ' . Quotes::longDate(Quotes::firstDate($q)) . ".\n\nSans règlement la veille, la Maison peut annuler et conserver l’acompte (conditions, article 1 bis).");
        } elseif (($c['email'] ?? '') !== '') {
            L::run(Quotes::isEn($q), function () use ($q, $c, $step): bool {
                $amount = Quotes::eur(Quotes::balanceAmount($q));
                $due = Quotes::longDate(Quotes::balanceDue($q));
                return $this->mailClient((string) $c['email'], $step === 'due' ? L::t('Régler le solde de votre séjour') : L::t('Votre séjour approche'), self::hello($c), $step === 'due' ? [
                    L::t('Votre séjour approche. Le solde de %s est à régler aujourd’hui, %s.', $amount, $due),
                    L::t('Vous pouvez le régler en quelques secondes par carte, ou par virement (référence %s), depuis votre proposition.', Quotes::balanceRef($q)),
                ] : [
                    L::t('Votre séjour approche : nous préparons votre arrivée avec soin.'),
                    L::t('Le solde de %s est à régler avant le %s, par carte ou par virement, depuis votre proposition.', $amount, $due),
                ], L::t('Régler le solde'), self::link($q));
            }, $q['tr'] ?? []);
        }
        $q['balance'] = is_array($q['balance'] ?? null) ? $q['balance'] : [];
        $q['balance']['sent'][$step] = self::now();
        $q = Quotes::log($q, ['soon' => 'Rappel du solde envoyé (« Votre séjour approche »)', 'due' => 'Rappel du solde envoyé (échéance)', 'late' => 'Solde en attente : la Maison est invitée à appeler le client', 'manual' => 'Rappel du solde envoyé par la Maison'][$step] ?? 'Rappel du solde', $by, self::now());
        return Quotes::put($q, gmdate('Y'));
    }

    /** Chaque matin : les rappels du jour pour tous les soldes ouverts. */
    public function runReminders(): void
    {
        $today = self::today();
        foreach (Quotes::all() as $q) {
            try {
                $step = Quotes::balanceStep($q, $today);
                if ($step !== null) {
                    $this->remind($q, $step);
                }
            } catch (\Throwable $e) {
                Logger::error('Devis : rappel du solde non envoyé', ['num' => $q['num'] ?? '', 'error' => $e->getMessage()]);
            }
        }
    }

    /**
     * Chaque prestation de transport datée devient une réservation confirmée (prix et coût dans les finances de la
     * course). Les services (Greeter, conciergerie) restent sur la proposition et sont rappelés dans la note.
     *
     * @param array<string,mixed> $q
     * @return string[] références créées
     */
    private function book(array $q): array
    {
        if (!empty($q['refs'])) {
            return $q['refs'];
        }
        $client = new SupabaseClient($this->config);
        $contacts = new ContactRepository($client);
        $c = $q['client'];
        $cid = (string) ($q['contact_id'] ?? '');
        if ($cid === '') {
            $cid = (string) $contacts->matchOrCreatePassenger(['first_name' => (string) $c['first'], 'last_name' => (string) $c['last'], 'phone' => (string) $c['phone'], 'email' => (string) $c['email']], (string) ($c['locale'] ?? 'fr'));
        }
        if ($cid === '') {
            throw new \RuntimeException('contact');
        }
        $services = array_values(array_filter($q['lines'], static fn (array $l): bool => ($l['sub'] ?? '') === 'service'));
        $repo = new EnquiryRepository($client);
        $refs = [];
        $bookable = Quotes::bookable($q);
        $days = array_column($bookable, 'date');
        // Services sans prestation le même jour : rappelés sur la première réservation.
        $loose = array_values(array_filter($services, static fn (array $s): bool => !in_array($s['date'] ?? '', $days, true)));
        $seenDay = [];
        foreach ($bookable as $i => $l) {
            $cars = Quotes::vehicles($l, (float) ($q['disc'] ?? 0));
            $fleetN = count($cars);
            foreach ($cars as $k => $car) {
                $v = $k + 1;
                $sub = $l['sub'] === 'tour' ? 'city_tour' : $l['sub'];
                $with = isset($seenDay[$l['date']]) ? [] : array_values(array_filter($services, static fn (array $s): bool => ($s['date'] ?? '') === $l['date']));
                $seenDay[$l['date']] = true;
                if ($i === 0) {
                    $with = array_merge($with, $loose);
                }
                if ($v > 1) {
                    $with = [];
                }
                $notes = '[Devis ' . $q['num'] . ' · V' . (int) $q['version'] . ($fleetN > 1 ? ' · véhicule ' . $v . ' sur ' . $fleetN . ' (' . (Quotes::RANGES[$car['range']] ?? 'véhicule') . ')' : '') . '] ' . $l['title'] . ($l['detail'] !== '' ? ' · ' . $l['detail'] : '');
                foreach ($with as $s) {
                    $notes .= ' • Inclus à la proposition : ' . $s['title'] . ($s['detail'] !== '' ? ' (' . $s['detail'] . ')' : '');
                }
                if (($q['note'] ?? '') !== '') {
                    $notes .= ' • ' . $q['note'];
                }
                $flex = [
                    'range'   => Quotes::BOOKING_RANGE[$car['range']] ?? '',
                    'quote'   => ['num' => (string) $q['num'], 'version' => (int) $q['version'], 'line' => (string) $l['id'], 'vehicle' => $v, 'of' => $fleetN],
                    'finance' => array_filter(['price' => round($car['price'] / 100, 2), 'cost' => $car['cost'] !== null ? round($car['cost'] / 100, 2) : null, 'by' => 'devis', 'at' => self::now()], static fn ($x): bool => $x !== null),
                    'console' => ['by' => 'devis', 'channel' => (string) $q['origin'], 'at' => self::now(), 'pending' => false],
                ];
                if ((float) $l['hours'] > 0) {
                    $flex['hours'] = (float) $l['hours'];
                }
                $created = $repo->create($cid, [
                    'category'          => 'mobility',
                    'subcategory'       => $sub,
                    'source'            => 'console_quote',
                    'preferred_channel' => 'whatsapp',
                    'locale'            => (string) ($c['locale'] ?? 'fr'),
                    'status'            => 'accepted',
                    'summary'           => trim(($l['from'] !== '' ? $l['from'] : $l['title']) . ($l['to'] !== '' ? ' → ' . $l['to'] : '') . ' · ' . $l['date'] . ($l['time'] !== '' ? ' ' . $l['time'] : '') . ' · ' . (int) $q['pax'] . ' pax'),
                ], [
                    'service_date'   => $l['date'],
                    'service_time'   => $l['time'] !== '' ? $l['time'] : '09:00',
                    'origin'         => $l['from'] !== '' ? $l['from'] : $l['title'],
                    'destination'    => $l['to'] !== '' ? $l['to'] : ($sub === 'hourly' ? 'Mise à disposition' : ''),
                    'passengers'     => $fleetN > 1 ? (int) ceil((int) $q['pax'] / $fleetN) : (int) $q['pax'],
                    'luggage'        => (int) $q['bags'],
                    'duration_hours' => (float) $l['hours'] > 0 ? (float) $l['hours'] : null,
                    'notes'          => mb_substr($notes, 0, 2000),
                    'flexible_json'  => $flex,
                ]);
                $refs[] = (string) $created['public_reference'];
            }
            }
        return $refs;
    }

    /** @param string[] $lines */
    private function mailClient(string $to, string $subject, string $hello, array $lines, string $cta, string $url): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $body = '';
            $text = $hello . "\n\n";
            foreach ($lines as $l) {
                $body .= '<p style="margin:0 0 10px;font-size:16px;line-height:1.6;color:#0B1F3A">' . esc_html($l) . '</p>';
                $text .= $l . "\n";
            }
            $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:32px 16px"><div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5dcc8;padding:34px">'
                . '<p style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 4px">French Class Prestige</p>'
                . '<p style="font-size:10px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 22px">' . esc_html(L::t('L’art d’accompagner')) . '</p>'
                . '<p style="font-size:18px;color:#0B1F3A;margin:0 0 14px">' . esc_html($hello) . '</p>' . $body
                . '<p style="margin:26px 0 8px"><a href="' . esc_url($url) . '" style="display:inline-block;background:#0B1F3A;color:#F6F1E7;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:2px;text-transform:uppercase;padding:14px 26px">' . esc_html($cta) . '</a></p>'
                . '<p style="font-size:13px;color:#7A5C2B;margin:22px 0 0">' . L::t('Avec nos sentiments dévoués,') . '<br>French Class Prestige</p></div></div>';
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $to, $subject . ' — French Class Prestige', $html, $text . "\n" . $url . "\n\nFrench Class Prestige\n" . L::t('L’art d’accompagner'));
            return true;
        } catch (\Throwable $e) {
            Logger::error('Devis : e-mail client non envoyé', ['error' => $e->getMessage()]);
            return false;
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
            Logger::error('Devis : Maison non prévenue', ['error' => $e->getMessage()]);
        }
    }
}
