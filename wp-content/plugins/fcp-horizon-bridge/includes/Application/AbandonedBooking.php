<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\PaymentRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\Providers\Stripe\StripeClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Quotes;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\EmailLayout;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;

/**
 * Réservations commencées, non réglées (audit P2, décision du Fondateur du 20/12/2026).
 *
 * Une réservation à prix affiché est enregistrée avant le paiement Stripe (paiement « pending »,
 * session valable 1 heure). Si personne n'a payé une heure plus tard :
 *  - la Console affiche « Réservation commencée, non réglée » pendant 72 heures ;
 *  - le client reçoit UN SEUL e-mail : « Votre trajet vous attend », avec un lien qui rouvre le paiement
 *    au même tarif, et un lien pour ne plus recevoir de rappel. Jamais de deuxième relance, jamais de remise.
 * Pas de rappel si la prise en charge est dans moins de 3 heures, si la réservation a été réglée
 * entre-temps, si la Maison l'a déjà prise en main, ou si l'adresse a refusé les rappels. Trace effacée après 30 jours.
 */
final class AbandonedBooking
{
    public const HOOK = 'fcp_horizon_abandoned_bookings';
    public const OPTION = 'fcp_abandoned_bookings';
    public const OPTOUT = 'fcp_reminder_optout';
    private const NS = 'fcp/v1';
    private const AFTER_MIN = 60;      // délai avant de considérer la réservation comme abandonnée
    private const WINDOW_H = 24;       // au-delà, on ne relance plus
    private const MIN_LEAD_H = 3;      // pas de rappel pour une prise en charge imminente
    private const KEEP_DAYS = 30;      // conservation de la trace
    public const ALERT_H = 72;         // durée de l'alerte Console

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action(self::HOOK, [$this, 'run']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time() + 300, 'fcp_5min', self::HOOK);
            }
        });
        add_action('rest_api_init', function (): void {
            register_rest_route(self::NS, '/reprendre', ['methods' => 'GET', 'callback' => [$this, 'resume'], 'permission_callback' => '__return_true']);
            register_rest_route(self::NS, '/rappel-stop', ['methods' => 'GET', 'callback' => [$this, 'stop'], 'permission_callback' => '__return_true']);
        });
    }

    // --- Règles (testables sans WordPress) ---

    /** Référence d'une réservation ordinaire (pas un objet trouvé, un supplément, un devis ou un solde). */
    public static function isPlainBooking(string $ref): bool
    {
        return $ref !== ''
            && !str_ends_with($ref, LostItem::SUFFIX)
            && !str_ends_with($ref, DispoExtra::SUFFIX)
            && !Quotes::isBalanceRef($ref)
            && !Quotes::isNumber($ref);
    }

    /** « 2026-12-24 09:30 » (heure de Paris) → horodatage, ou null. */
    public static function serviceTs(string $when): ?int
    {
        if (!preg_match('/^(\d{4}-\d{2}-\d{2})(?:\s+(\d{1,2}:\d{2}))?/', trim($when), $m)) {
            return null;
        }
        try {
            $d = new \DateTimeImmutable($m[1] . ' ' . ($m[2] ?? '12:00'), new \DateTimeZone('Europe/Paris'));
        } catch (\Exception $e) {
            return null;
        }
        return $d->getTimestamp();
    }

    /** Un rappel peut-il partir maintenant ? */
    public static function canRemind(?int $serviceTs, int $now): bool
    {
        return $serviceTs === null || $serviceTs > $now + self::MIN_LEAD_H * 3600;
    }

    /** Date lisible : « 24 décembre à 09:30 » / « 24 December at 09:30 ». */
    public static function humanDate(?int $ts, string $lang): string
    {
        if ($ts === null) {
            return '';
        }
        $d = (new \DateTimeImmutable('@' . $ts))->setTimezone(new \DateTimeZone('Europe/Paris'));
        $fr = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        $day = (int) $d->format('j');
        $time = $d->format('H:i');
        return $lang === 'en'
            ? $day . ' ' . $d->format('F') . ($time !== '12:00' ? ' at ' . $time : '')
            : ($day === 1 ? '1er' : (string) $day) . ' ' . $fr[(int) $d->format('n') - 1] . ($time !== '12:00' ? ' à ' . $time : '');
    }

    public static function key(string $kind, string $ref): string
    {
        return substr(hash_hmac('sha256', 'rappel|' . $kind . '|' . $ref, wp_salt('auth') . '|fcp-rappel'), 0, 20);
    }

    private static function emailHash(string $email): string
    {
        return hash('sha256', strtolower(trim($email)));
    }

    // --- Passage planifié (toutes les 5 minutes) ---

    /** @return array{seen:int,reminded:int} */
    public function run(): array
    {
        $out = ['seen' => 0, 'reminded' => 0];
        $now = time();
        $list = get_option(self::OPTION, []);
        $list = is_array($list) ? $list : [];
        try {
            $db = new SupabaseClient($this->config);
            $rows = $db->select('payments', [
                'status'    => 'in.(pending,expired)',
                'livemode'  => 'eq.true',
                'and'       => '(created_at.gte.' . gmdate('Y-m-d\TH:i:s\Z', $now - self::WINDOW_H * 3600) . ',created_at.lte.' . gmdate('Y-m-d\TH:i:s\Z', $now - self::AFTER_MIN * 60) . ')',
                'select'    => 'id,enquiry_id,public_reference,amount_cents,customer_email,description,pricing,created_at',
                'order'     => 'created_at.desc',
                'limit'     => '50',
            ]);
            foreach ($rows as $p) {
                $ref = (string) ($p['public_reference'] ?? '');
                if (!self::isPlainBooking($ref) || isset($list[$ref])) {
                    continue;
                }
                $out['seen']++;
                if ($this->isPaid($db, $ref)) {
                    continue;
                }
                $enq = (string) ($p['enquiry_id'] ?? '') !== '' ? $db->select('enquiries', ['id' => 'eq.' . $p['enquiry_id'], 'select' => 'status,locale', 'limit' => '1']) : [];
                $status = (string) ($enq[0]['status'] ?? '');
                // La Maison a déjà pris la demande en main (qualifiée, acceptée, refusée…) : pas de relance automatique.
                if ($status !== '' && $status !== 'new') {
                    continue;
                }
                $pricing = is_array($p['pricing'] ?? null) ? $p['pricing'] : [];
                $svc = self::serviceTs((string) ($pricing['service_date'] ?? ''));
                if ($svc !== null && $svc < $now) {
                    continue;
                }
                $lang = str_starts_with(strtolower((string) ($enq[0]['locale'] ?? 'fr')), 'en') ? 'en' : 'fr';
                $entry = [
                    'ref' => $ref, 'name' => sanitize_text_field((string) ($pricing['first_name'] ?? '')), 'email' => (string) ($p['customer_email'] ?? ''),
                    'cents' => (int) ($p['amount_cents'] ?? 0), 'label' => (string) ($p['description'] ?? ''), 'service' => $svc, 'lang' => $lang,
                    'at' => $now, 'reminded' => 0, 'paid' => 0,
                ];
                if (is_email($entry['email']) && self::canRemind($svc, $now) && !self::optedOut($entry['email']) && $this->send($entry)) {
                    $entry['reminded'] = $now;
                    $out['reminded']++;
                }
                $list[$ref] = $entry;
            }
            // Réservations réglées depuis : l'alerte disparaît.
            foreach ($list as $ref => $e) {
                if (empty($e['paid']) && ($now - (int) ($e['at'] ?? 0)) < self::ALERT_H * 3600 && $this->isPaid($db, (string) $ref)) {
                    $list[$ref]['paid'] = $now;
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Relance des réservations : passage interrompu', ['error' => $e->getMessage()]);
        }
        $list = array_filter($list, static fn ($e) => is_array($e) && ($now - (int) ($e['at'] ?? 0)) < self::KEEP_DAYS * 86400);
        update_option(self::OPTION, array_slice($list, -200, null, true), false);
        return $out;
    }

    private function isPaid(SupabaseClient $db, string $ref): bool
    {
        return $db->select('payments', ['public_reference' => 'eq.' . $ref, 'status' => 'in.(paid,partially_refunded,refunded)', 'select' => 'id', 'limit' => '1']) !== [];
    }

    /** L'adresse ne reçoit plus aucun rappel automatique (réservation non réglée, demande d'avis). */
    public static function optOut(string $email): void
    {
        $o = get_option(self::OPTOUT, []);
        $o = is_array($o) ? $o : [];
        $h = self::emailHash($email);
        if (!in_array($h, $o, true)) {
            $o[] = $h;
            update_option(self::OPTOUT, array_slice($o, -5000), false);
        }
    }

    public static function optedOut(string $email): bool
    {
        $o = get_option(self::OPTOUT, []);
        return is_array($o) && in_array(self::emailHash($email), $o, true);
    }

    /** @param array<string,mixed> $e */
    private function send(array $e): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            $from = $this->config->get('FCP_MAIL_FROM');
            if (!$brevo->isConfigured() || $from === '') {
                return false;
            }
            $en = $e['lang'] === 'en';
            $ref = (string) $e['ref'];
            $resume = rest_url(self::NS . '/reprendre') . '?ref=' . rawurlencode($ref) . '&k=' . self::key('reprendre', $ref);
            $stop = rest_url(self::NS . '/rappel-stop') . '?ref=' . rawurlencode($ref) . '&k=' . self::key('stop', $ref);
            $when = self::humanDate($e['service'] ?? null, $en ? 'en' : 'fr');
            $hello = ($en ? 'Dear ' : 'Bonjour ') . ($e['name'] !== '' ? $e['name'] : ($en ? 'Sir or Madam' : 'Madame, Monsieur')) . ',';
            $trip = trim((string) $e['label']) . ($when !== '' ? ($en ? ', on ' : ', le ') . $when : '');
            $p1 = $en
                ? 'Your booking (' . $trip . ') was not completed: we have not received the payment. If you wish, you can pick it up again in one click, at the same fare.'
                : 'Votre réservation (' . $trip . ') n’a pas été finalisée : le paiement ne nous est pas parvenu. Si vous le souhaitez, vous pouvez la reprendre en un clic, au même tarif.';
            $p2 = $en
                ? 'A question, a detail to adjust? Simply reply to this message, or write to us on WhatsApp at +33 6 56 89 86 11.'
                : 'Une question, un détail à ajuster ? Répondez simplement à ce message, ou écrivez-nous sur WhatsApp au +33 6 56 89 86 11.';
            $p3 = $en
                ? 'This is the only reminder the Maison will send about this booking.'
                : 'Ce rappel est unique : la Maison ne vous écrira pas d’autre message au sujet de cette réservation.';
            $inner = '<p style="margin:0 0 14px;font-size:16px">' . esc_html($hello) . '</p>'
                . '<p style="margin:0 0 14px;font-size:15px;line-height:1.6">' . esc_html($p1) . '</p>'
                . EmailLayout::button($resume, $en ? 'Complete my booking' : 'Finaliser ma réservation')
                . '<p style="margin:0 0 14px;font-size:15px;line-height:1.6">' . esc_html($p2) . '</p>'
                . '<p style="margin:22px 0 0;font-size:12px;line-height:1.6;color:#6B7280">' . esc_html($p3) . ' <a href="' . esc_url($stop) . '" style="color:#7A5C2B">' . ($en ? 'Do not send me reminders' : 'Ne plus recevoir de rappel') . '</a></p>';
            $subject = $en
                ? ($when !== '' ? 'Your journey on ' . $when . ' is waiting for you' : 'Your journey is waiting for you')
                : ($when !== '' ? 'Votre trajet du ' . $when . ' vous attend' : 'Votre trajet vous attend');
            $text = $hello . "\n\n" . $p1 . "\n" . $resume . "\n\n" . $p2 . "\n\n" . $p3 . ' ' . $stop;
            $brevo->sendEmail($from, 'French Class Prestige', (string) $e['email'], $subject, EmailLayout::wrap($inner, $en ? 'Your booking' : 'Votre réservation', $en ? 'en' : 'fr'), $text);
            Logger::info('Relance envoyée', ['ref' => $ref]);
            return true;
        } catch (\Throwable $ex) {
            Logger::error('Relance non envoyée', ['ref' => (string) $e['ref'], 'error' => $ex->getMessage()]);
            return false;
        }
    }

    // --- Liens de l'e-mail ---

    /** « Finaliser ma réservation » : nouveau paiement Stripe, même montant, puis redirection. */
    public function resume(WP_REST_Request $req): void
    {
        $ref = sanitize_text_field((string) $req->get_param('ref'));
        $ok = $ref !== '' && hash_equals(self::key('reprendre', $ref), sanitize_text_field((string) $req->get_param('k')));
        $home = home_url('/');
        if (!$ok) {
            self::redirect($home);
        }
        try {
            $db = new SupabaseClient($this->config);
            if ($this->isPaid($db, $ref)) {
                self::redirect($home . '#paiement?ref=' . rawurlencode($ref) . '&etat=ok');
            }
            $rows = $db->select('payments', ['public_reference' => 'eq.' . $ref, 'status' => 'in.(pending,expired)', 'order' => 'created_at.desc', 'limit' => '1',
                'select' => 'enquiry_id,amount_cents,customer_email,description,pricing,livemode']);
            $p = $rows[0] ?? null;
            $list = get_option(self::OPTION, []);
            $en = is_array($list) && (($list[$ref]['lang'] ?? 'fr') === 'en');
            $base = $en ? home_url('/en/') : $home;
            $pricing = is_array($p['pricing'] ?? null) ? $p['pricing'] : [];
            $svc = self::serviceTs((string) ($pricing['service_date'] ?? ''));
            if ($p === null || ($svc !== null && $svc < time() + 3600)) {
                // Trop tard pour payer en ligne : la Maison reprend la main.
                self::redirect($base . '#reserver');
            }
            $stripe = new StripeClient($this->config);
            $payments = new PaymentRepository($db);
            $id = $payments->create([
                'enquiry_id' => $p['enquiry_id'] ?? null, 'public_reference' => $ref, 'amount_cents' => (int) $p['amount_cents'], 'currency' => 'eur',
                'status' => 'pending', 'customer_email' => (string) $p['customer_email'], 'description' => (string) $p['description'],
                'pricing' => $pricing, 'livemode' => $stripe->isLive(),
            ]);
            $session = $stripe->createCheckoutSession([
                'reference' => $ref, 'email' => (string) $p['customer_email'], 'amount_cents' => (int) $p['amount_cents'],
                'locale' => $en ? 'en' : 'fr',
                'name' => \FCP\Horizon\Domain\ServiceLabel::text((string) $p['description'], $en),
                'description' => trim(($en ? \FCP\Horizon\Domain\ServiceLabel::dateEn((string) ($pricing['service_date'] ?? '')) . ' · Ref. ' : (string) ($pricing['service_date'] ?? '') . ' · Réf. ') . $ref, ' ·'),
                'success_url' => $base . '#paiement?ref=' . rawurlencode($ref) . '&etat=ok',
                'cancel_url' => $base . '#paiement?ref=' . rawurlencode($ref) . '&etat=annule',
                'saved_for' => '', 'customer_name' => (string) ($pricing['first_name'] ?? ''),
            ]);
            $payments->attachSession($id, $session['id'], $stripe->isLive());
            if (is_array($list) && isset($list[$ref])) {
                $list[$ref]['resumed'] = time();
                update_option(self::OPTION, $list, false);
            }
            self::redirect((string) $session['url']);
        } catch (\Throwable $e) {
            Logger::error('Reprise de réservation impossible', ['ref' => $ref, 'error' => $e->getMessage()]);
            self::redirect($home . '#reserver');
        }
    }

    /** « Ne plus recevoir de rappel ». */
    public function stop(WP_REST_Request $req): void
    {
        $ref = sanitize_text_field((string) $req->get_param('ref'));
        $ok = $ref !== '' && hash_equals(self::key('stop', $ref), sanitize_text_field((string) $req->get_param('k')));
        $list = get_option(self::OPTION, []);
        $en = is_array($list) && (($list[$ref]['lang'] ?? 'fr') === 'en');
        if ($ok) {
            $email = '';
            try {
                $rows = (new SupabaseClient($this->config))->select('payments', ['public_reference' => 'eq.' . $ref, 'select' => 'customer_email', 'limit' => '1']);
                $email = (string) ($rows[0]['customer_email'] ?? '');
            } catch (\Throwable $e) {
                Logger::error('Refus des rappels : lecture impossible', ['error' => $e->getMessage()]);
            }
            if ($email !== '') {
                self::optOut($email);
            }
        }
        $title = $ok ? ($en ? 'It is noted.' : 'C’est noté.') : ($en ? 'Link not valid.' : 'Lien non valide.');
        $msg = $ok
            ? ($en ? 'The Maison will not send you any more reminders.' : 'La Maison ne vous enverra plus de rappel.')
            : ($en ? 'Please use the link in the message you received, or write to us on WhatsApp.' : 'Utilisez le lien du message reçu, ou écrivez-nous sur WhatsApp.');
        status_header($ok ? 200 : 400);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html lang="' . ($en ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>French Class Prestige</title></head>'
            . '<body style="margin:0;background:#0B1F3A;color:#F6F1E7;font-family:Helvetica,Arial,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;text-align:center">'
            . '<div style="padding:40px 24px"><p style="letter-spacing:4px;text-transform:uppercase;color:#C6A15B;font-size:12px;margin:0 0 18px">French Class Prestige</p>'
            . '<h1 style="font-family:Georgia,serif;font-weight:400;font-size:34px;margin:0 0 12px">' . esc_html($title) . '</h1><p style="margin:0 0 28px;opacity:.8">' . esc_html($msg) . '</p>'
            . '<a href="' . esc_url($en ? home_url('/en/') : home_url('/')) . '" style="color:#C6A15B">' . ($en ? 'Back to the Maison' : 'Retour à la Maison') . '</a></div></body></html>';
        exit;
    }

    private static function redirect(string $url): void
    {
        nocache_headers();
        wp_redirect($url, 302, 'French Class Prestige');
        exit;
    }

    /**
     * Alertes « Réservation commencée, non réglée » pour la Console (72 heures).
     * @return array<int,array<string,string>>
     */
    public static function alerts(bool $money): array
    {
        $list = get_option(self::OPTION, []);
        $out = [];
        if (!is_array($list)) {
            return $out;
        }
        $now = time();
        foreach (array_reverse($list, true) as $ref => $e) {
            if (!is_array($e) || !empty($e['paid']) || ($now - (int) ($e['at'] ?? 0)) > self::ALERT_H * 3600) {
                continue;
            }
            $when = self::humanDate(isset($e['service']) ? (int) $e['service'] : null, 'fr');
            $sub = [];
            if ($money && (int) ($e['cents'] ?? 0) > 0) {
                $sub[] = number_format((int) $e['cents'] / 100, 0, ',', "\u{202F}") . ' €';
            }
            if ($when !== '') {
                $sub[] = 'prise en charge le ' . $when;
            }
            $sub[] = !empty($e['resumed']) ? 'lien de rappel ouvert' : (!empty($e['reminded']) ? 'rappel envoyé' : 'aucun rappel envoyé');
            $out[] = ['level' => 'gold', 'kind' => 'booking', 'id' => (string) $ref,
                'title' => 'Réservation commencée, non réglée' . (($e['name'] ?? '') !== '' ? ' · ' . $e['name'] : ''),
                'sub' => implode(' · ', $sub), 'action' => 'Appeler le client'];
        }
        return array_slice($out, 0, 10);
    }
}
