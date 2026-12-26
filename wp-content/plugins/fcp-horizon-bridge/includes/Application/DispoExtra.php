<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Finance;
use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\Pricing\PriceCalculator;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Supplément de mise à disposition : kilomètres et heures au-delà du forfait.
 *
 *  1. À la clôture, le chauffeur relève le compteur (départ et arrivée) et photographie le compteur final.
 *  2. Le supplément est calculé : kilomètres au-delà des kilomètres inclus (20 km par heure), au tarif de la gamme,
 *     au-delà d'une tolérance de 10 km ; heures commencées au-delà du forfait, après 15 minutes de tolérance.
 *  3. Rien ne part sans la Maison : le supplément attend sa validation dans la Console (montant et part du chauffeur modifiables).
 *  4. Envoyé : le client reçoit le détail et le règle en ligne (Stripe, référence « REF-SUP »).
 *  5. Réglé : le prix et la part du chauffeur s'ajoutent à la course dans les finances.
 *
 * Stockage : enquiry_details.flexible_json.extra (et flexible_json.dispo pour le forfait réservé).
 */
final class DispoExtra
{
    public const SUFFIX = '-SUP';
    public const KM_TOLERANCE = 10;
    public const MIN_TOLERANCE = 15;
    public const LABELS = [
        'proposed' => 'Supplément à valider par la Maison',
        'none'     => 'Dans le forfait',
        'sent'     => 'Supplément à régler',
        'paid'     => 'Supplément réglé',
        'waived'   => 'Offert par la Maison',
    ];

    public function __construct(private Config $config)
    {
    }

    /* ---------- Forfait réservé ---------- */

    /**
     * Forfait d'après les données de tarification envoyées à la réservation.
     *
     * @param array<string,mixed> $p
     * @return array{dur:string,days:int,hours:int,km:int}|null
     */
    public static function fromPricing(array $p): ?array
    {
        $dur = (string) ($p['dur'] ?? '');
        if ($dur === 'hour') {
            $h = (int) ($p['mad_h'] ?? 0);
            return $h >= 1 && $h <= 24 ? self::pkg('hour', 1, $h) : null;
        }
        if ($dur === 'half' || $dur === 'day') {
            return self::pkg($dur, 1, PriceCalculator::DISPO_HOURS[$dur]);
        }
        if ($dur === 'days') {
            $d = (int) ($p['mad_d'] ?? 0);
            return $d >= 1 && $d <= 30 ? self::pkg('days', $d, PriceCalculator::DISPO_HOURS['day']) : null;
        }
        return null;
    }

    /**
     * Forfait retrouvé dans le texte de la demande (réservations sans données de tarification, ou plus anciennes).
     *
     * @return array{dur:string,days:int,hours:int,km:int}|null
     */
    public static function fromText(string $t): ?array
    {
        if (preg_match('/(\d+)\s*jours?\b[^.•]*?(\d+)\s*h\b/u', $t, $m)) {
            return self::pkg('days', max(1, min(30, (int) $m[1])), max(1, min(24, (int) $m[2])));
        }
        if (preg_match('/Demi-journée\s*·\s*(\d+)\s*h/u', $t, $m)) {
            return self::pkg('half', 1, (int) $m[1]);
        }
        if (preg_match('/(?<!Demi-)Journée\s*·\s*(\d+)\s*h/u', $t, $m)) {
            return self::pkg('day', 1, (int) $m[1]);
        }
        if (preg_match('/(?:Durée|Mise à disposition)\s*:\s*(?:À l’heure\s*·\s*)?(\d+)\s*h\b/u', $t, $m)) {
            return self::pkg('hour', 1, max(1, min(24, (int) $m[1])));
        }
        return null;
    }

    /** @return array{dur:string,days:int,hours:int,km:int} */
    private static function pkg(string $dur, int $days, int $hoursPerDay): array
    {
        return ['dur' => $dur, 'days' => $days, 'hours' => $hoursPerDay, 'km' => PriceCalculator::includedKm($hoursPerDay) * $days];
    }

    /**
     * Forfait d'une course, ou null si ce n'est pas une mise à disposition.
     *
     * @param array<string,mixed> $row ligne normalisée (ConsoleRepository)
     * @return array{dur:string,days:int,hours:int,km:int}|null
     */
    public static function package(array $row): ?array
    {
        $d = is_array($row['details'] ?? null) ? $row['details'] : [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        if (is_array($flex['dispo'] ?? null) && (int) ($flex['dispo']['hours'] ?? 0) > 0) {
            $x = $flex['dispo'];
            return self::pkg((string) ($x['dur'] ?? 'hour'), max(1, (int) ($x['days'] ?? 1)), (int) $x['hours']);
        }
        if ((string) ($row['subcategory'] ?? '') !== 'hourly') {
            return null;
        }
        $txt = (string) ($d['notes'] ?? '');
        $fromText = self::fromText($txt);
        if ($fromText !== null) {
            return $fromText;
        }
        $h = (int) round((float) ($flex['hours'] ?? 0));
        return $h > 0 ? self::pkg('hour', 1, $h) : null;
    }

    /* ---------- Calcul ---------- */

    /**
     * @param array{dur:string,days:int,hours:int,km:int} $pkg
     * @param int|null $minutes durée réelle de la prestation (prise en charge prévue → dépose finale), si connue
     * @return array<string,mixed>
     */
    public static function compute(array $pkg, string $tier, int $kmStart, int $kmEnd, ?int $minutes): array
    {
        $g = PriceCalculator::grid();
        $tier = isset($g['rates'][$tier]) ? $tier : 'e';
        $driven = max(0, $kmEnd - $kmStart);
        $over = $driven - $pkg['km'];
        $kmExtra = $over > self::KM_TOLERANCE ? $over : 0;
        $kmRate = (float) $g['rates'][$tier];
        $kmAmount = (int) ceil($kmExtra * $kmRate);

        $hExtra = 0;
        $overMin = 0;
        if ($minutes !== null && $pkg['days'] === 1) {
            $overMin = $minutes - $pkg['hours'] * 60;
            if ($overMin > self::MIN_TOLERANCE) {
                $hExtra = (int) ceil($overMin / 60); // toute heure commencée est due
            }
        }
        $hRate = (float) $g['hourly'][$tier];
        $hAmount = (int) round($hExtra * $hRate);

        return [
            'tier' => $tier, 'km_start' => $kmStart, 'km_end' => $kmEnd, 'km_driven' => $driven, 'km_incl' => $pkg['km'],
            'km_extra' => $kmExtra, 'km_rate' => $kmRate, 'km_amount' => $kmAmount,
            'h_incl' => $pkg['hours'] * $pkg['days'], 'minutes' => $minutes, 'over_min' => max(0, $overMin),
            'h_extra' => $hExtra, 'h_rate' => $hRate, 'h_amount' => $hAmount,
            'amount' => $kmAmount + $hAmount,
        ];
    }

    /** Durée réelle : de l'heure de prise en charge prévue à la dépose enregistrée par le chauffeur. @param array<string,mixed> $row */
    public static function minutes(array $row): ?int
    {
        $d = is_array($row['details'] ?? null) ? $row['details'] : [];
        $done = (string) ($d['flexible_json']['ride']['at']['done'] ?? '');
        $date = (string) ($d['service_date'] ?? '');
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        if ($done === '' || $date === '' || !preg_match('/^\d\d:\d\d$/', $time)) {
            return null;
        }
        try {
            $start = new \DateTimeImmutable($date . ' ' . $time, wp_timezone());
            $end = new \DateTimeImmutable($done);
        } catch (\Throwable $e) {
            return null;
        }
        $m = (int) floor(($end->getTimestamp() - $start->getTimestamp()) / 60);
        return $m > 0 && $m < 24 * 60 ? $m : null;
    }

    /** Lignes de détail, lisibles par le client et la Maison. @param array<string,mixed> $e @return string[] */
    public static function lines(array $e, bool $en = false): array
    {
        $n = static fn ($v): string => number_format((float) $v, 0, ',', ' ');
        $r = static fn ($v): string => number_format((float) $v, 2, ',', ' ');
        $out = [];
        if ((int) ($e['km_extra'] ?? 0) > 0) {
            $out[] = $en
                ? $n($e['km_driven']) . ' km driven for ' . $n($e['km_incl']) . ' km included: ' . $n($e['km_extra']) . ' km × €' . number_format((float) $e['km_rate'], 2) . ' = €' . $n($e['km_amount'])
                : $n($e['km_driven']) . ' km parcourus pour ' . $n($e['km_incl']) . ' km inclus : ' . $n($e['km_extra']) . ' km × ' . $r($e['km_rate']) . ' € = ' . $n($e['km_amount']) . ' €';
        }
        if ((int) ($e['h_extra'] ?? 0) > 0) {
            $out[] = $en
                ? $e['h_extra'] . ' extra hour' . ((int) $e['h_extra'] > 1 ? 's' : '') . ' beyond the ' . $e['h_incl'] . ' h package × €' . $n($e['h_rate']) . ' = €' . $n($e['h_amount'])
                : $e['h_extra'] . ' heure' . ((int) $e['h_extra'] > 1 ? 's' : '') . ' au-delà du forfait de ' . $e['h_incl'] . ' h × ' . $n($e['h_rate']) . ' € = ' . $n($e['h_amount']) . ' €';
        }
        return $out;
    }

    /** Ce que voit chacun. @param array<string,mixed> $flex @return array<string,mixed>|null */
    public static function view(array $flex, string $who): ?array
    {
        $e = is_array($flex['extra'] ?? null) ? $flex['extra'] : null;
        if ($e === null) {
            return null;
        }
        $state = (string) ($e['state'] ?? '');
        if ($who === 'client' && !in_array($state, ['sent', 'paid'], true)) {
            return null; // le client ne voit rien tant que la Maison n'a pas validé
        }
        $v = ['state' => $state, 'label' => self::LABELS[$state] ?? '', 'amount' => (int) ($e['amount'] ?? 0), 'lines' => self::lines($e)];
        if ($who === 'driver') {
            return ['state' => $state, 'label' => self::LABELS[$state] ?? '', 'pay' => (float) ($e['pay'] ?? 0), 'km_driven' => (int) ($e['km_driven'] ?? 0)];
        }
        if ($who === 'console') {
            $v += array_intersect_key($e, array_flip(['tier', 'km_start', 'km_end', 'km_driven', 'km_incl', 'km_extra', 'km_rate', 'km_amount', 'h_incl', 'minutes', 'over_min', 'h_extra', 'h_rate', 'h_amount', 'calc', 'pay', 'photo', 'at', 'sent_at', 'paid_at', 'by']));
            $v['photo'] = !empty($e['photo']);
        }
        return $v;
    }

    /** Montants à ajouter à la course une fois le supplément réglé. @param array<string,mixed> $flex @return array{0:float,1:float} [prix TTC, part chauffeur] */
    public static function finance(array $flex): array
    {
        $e = $flex['extra'] ?? null;
        if (!is_array($e) || ($e['state'] ?? '') !== 'paid') {
            return [0.0, 0.0];
        }
        return [(float) ($e['amount'] ?? 0), (float) ($e['pay'] ?? 0)];
    }

    /* ---------- Étapes ---------- */

    /**
     * Relevé du compteur (chauffeur à la clôture, ou Maison depuis la Console) : calcul et proposition.
     *
     * @param array<string,mixed> $row
     * @return array<string,mixed>|null le supplément enregistré, ou null si la course n'est pas une mise à disposition
     */
    public function record(array $row, int $kmStart, int $kmEnd, string $photo, string $by): ?array
    {
        $pkg = self::package($row);
        if ($pkg === null) {
            return null;
        }
        if ($kmEnd < $kmStart || $kmEnd - $kmStart > 5000) {
            throw new \InvalidArgumentException('km');
        }
        $flex = $row['details']['flexible_json'] ?? [];
        $tier = is_string($flex['range'] ?? null) ? $flex['range'] : 'e';
        $c = self::compute($pkg, $tier, $kmStart, $kmEnd, self::minutes($row));
        $calc = $c['amount'];
        $state = $calc > 0 ? 'proposed' : 'none';
        $old = is_array($flex['extra'] ?? null) ? $flex['extra'] : [];
        if (in_array($old['state'] ?? '', ['sent', 'paid'], true)) {
            throw new \RuntimeException('already_sent');
        }
        $patch = $c + ['state' => $state, 'calc' => $calc, 'pay' => $this->defaultPay($row, $calc), 'at' => gmdate('c'), 'by' => $by];
        if ($photo !== '') {
            $patch['photo'] = $photo;
        } elseif (!empty($old['photo'])) {
            $patch['photo'] = $old['photo'];
        }
        $this->save($row, $patch, true);
        if ($state === 'proposed') {
            $ref = (string) $row['public_reference'];
            $this->toMaison('Supplément à valider · ' . $ref, "Mise à disposition " . $ref . " : dépassement du forfait.\n" . implode("\n", self::lines($patch)) . "\nTotal proposé : " . $calc . " € TTC.\nRien n'est envoyé au client sans votre validation : " . home_url('/console/'));
        }
        return $patch;
    }

    /** Part du chauffeur par défaut : même proportion que sur la course. @param array<string,mixed> $row */
    private function defaultPay(array $row, int $amount): float
    {
        $ratio = 0.7;
        try {
            $d = $row['details'] ?? [];
            $f = Finance::course(is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [], is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($d['notes'] ?? ''), $d);
            if (($f['price'] ?? 0) > 0 && ($f['cost'] ?? 0) > 0) {
                $ratio = max(0.3, min(0.9, (float) $f['cost'] / (float) $f['price']));
            }
        } catch (\Throwable $e) {
        }
        return (float) floor($amount * $ratio);
    }

    /** Validation de la Maison : envoi au client. @param array<string,mixed> $row */
    public function send(array $row, int $amount, float $pay, string $by): void
    {
        $e = $this->current($row);
        if (!in_array($e['state'] ?? '', ['proposed', 'none'], true) || $amount < 1) {
            throw new \RuntimeException('state');
        }
        $this->save($row, ['state' => 'sent', 'amount' => $amount, 'pay' => max(0, min($amount, round($pay, 2))), 'sent_at' => gmdate('c'), 'sent_by' => $by]);
        $e = $this->current($row);
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        $lines = self::lines($e, $en);
        if ($amount !== (int) ($e['calc'] ?? $amount)) {
            $lines[] = $en ? 'Amount adjusted by the Maison: €' . $amount : 'Montant retenu par la Maison : ' . $amount . ' €';
        }
        $intro = $en
            ? 'Your chauffeur service went beyond the package booked. Here is the detail, settled online in a few seconds:'
            : 'Votre mise à disposition a dépassé le forfait réservé. Voici le détail, à régler en ligne en quelques secondes :';
        $this->toClient($row, $en ? 'Supplément · €' . $amount : 'Supplément · ' . $amount . ' €', array_merge([$intro], $lines, [$en ? 'Total: €' . $amount . ' incl. VAT' : 'Total : ' . $amount . ' € TTC']), $en ? 'Settle the supplement' : 'Régler le supplément');
    }

    /** La Maison choisit de ne rien facturer. @param array<string,mixed> $row */
    public function waive(array $row, string $by): void
    {
        $e = $this->current($row);
        if (!in_array($e['state'] ?? '', ['proposed', 'none', 'sent'], true)) {
            throw new \RuntimeException('state');
        }
        $this->save($row, ['state' => 'waived', 'waived_at' => gmdate('c'), 'waived_by' => $by]);
    }

    /** @param array<string,mixed> $row */
    public function checkout(array $row, string $email): string
    {
        $e = $this->current($row);
        if (($e['state'] ?? '') !== 'sent') {
            throw new \RuntimeException('state');
        }
        $stripe = new StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            throw new \RuntimeException('stripe_off');
        }
        $ref = (string) $row['public_reference'];
        $cents = (int) ($e['amount'] ?? 0) * 100;
        $payments = new PaymentRepository(new SupabaseClient($this->config));
        $id = $payments->create([
            'enquiry_id' => null, 'public_reference' => $ref . self::SUFFIX, 'amount_cents' => $cents, 'currency' => 'eur', 'status' => 'pending',
            'customer_email' => $email, 'description' => 'Supplément de mise à disposition · ' . $ref, 'pricing' => ['extra' => $ref], 'livemode' => $stripe->isLive(),
        ]);
        $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr'));
        $back = home_url($en ? '/en/my-space/' : '/mon-espace/');
        $session = $stripe->createCheckoutSession([
            'reference' => $ref . self::SUFFIX, 'email' => $email, 'amount_cents' => $cents,
            'locale' => $en ? 'en' : 'fr',
            'name' => $en ? 'Chauffeur by the hour · supplement' : 'Supplément de mise à disposition',
            'description' => mb_substr(implode(' · ', self::lines($e, $en)), 0, 450) . ($en ? ' · Journey ' : ' · Course ') . $ref,
            'success_url' => $back . '#supplement?ref=' . rawurlencode($ref) . '&etat=ok', 'cancel_url' => $back . '#supplement?ref=' . rawurlencode($ref) . '&etat=annule',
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
        $e = $this->current($row);
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        $this->toClient($row, $en ? 'Supplement settled' : 'Supplément réglé', [$en ? 'Thank you, your payment has been received.' : 'Merci, votre règlement est bien reçu.'], $en ? 'Open my space' : 'Ouvrir mon espace');
        $this->toMaison('Supplément réglé · ' . $ref, 'Le client a réglé le supplément de ' . (int) ($e['amount'] ?? 0) . ' € TTC.');
        if ((float) ($e['pay'] ?? 0) > 0) {
            $this->toDriver($row, 'Supplément réglé · ' . $ref, 'Le client a réglé le dépassement : ' . number_format((float) $e['pay'], 0, ',', ' ') . ' € de plus pour vous sur cette course.');
        }
    }

    /* ---------- Outils ---------- */

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function current(array $row): array
    {
        $fresh = $this->repo()->byReference((string) $row['public_reference']) ?? $row;
        $e = $fresh['details']['flexible_json']['extra'] ?? [];
        return is_array($e) ? $e : [];
    }

    /** @param array<string,mixed> $row @param array<string,mixed> $patch */
    private function save(array $row, array $patch, bool $replace = false): void
    {
        $fresh = $this->repo()->byReference((string) $row['public_reference']) ?? $row;
        $flex = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
        $flex['extra'] = $replace ? $patch : array_merge(is_array($flex['extra'] ?? null) ? $flex['extra'] : [], $patch);
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $flex]);
        \FCP\Horizon\Support\Live::course($fresh);
    }

    /** @param array<string,mixed> $row */
    private function toDriver(array $row, string $title, string $body): void
    {
        try {
            $c = Chauffeurs::find((string) ($row['details']['flexible_json']['dispatch']['driver_id'] ?? ''));
            if ($c !== null) {
                (new PushNotifier($this->config))->notify('d:' . $c['id'], ['title' => $title, 'body' => $body, 'url' => DriverController::appLink($c) . '&m=' . rawurlencode((string) $row['public_reference']), 'tag' => 'extra-' . $row['public_reference'], 'ref' => (string) $row['public_reference']], DAY_IN_SECONDS);
            }
        } catch (\Throwable $e) {
            Logger::error('Supplément : chauffeur non prévenu', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed> $row @param string[] $lines */
    private function toClient(array $row, string $title, array $lines, string $cta): void
    {
        try {
            $push = new PushNotifier($this->config);
            foreach (array_unique(array_filter([(string) ($row['contact_id'] ?? ''), (string) ($row['booked_by_contact_id'] ?? '')])) as $k) {
                $push->notify('c:' . $k, ['title' => $title, 'body' => $lines[0] ?? '', 'url' => home_url('/mon-espace/'), 'tag' => 'extra-' . $row['public_reference'], 'ref' => (string) $row['public_reference']], DAY_IN_SECONDS);
            }
            (new ClientJourney($this->config))->notice($row, $title, $lines, $cta);
        } catch (\Throwable $e) {
            Logger::error('Supplément : client non prévenu', ['error' => $e->getMessage()]);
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
            Logger::error('Supplément : Maison non prévenue', ['error' => $e->getMessage()]);
        }
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }
}
