<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\EmailLayout;
use FCP\Horizon\Support\Logger;

/**
 * Demande d'avis après la course (décision du Fondateur, 29/12/2026).
 *
 *  1. 30 minutes après la dépose : un e-mail à part du reçu, avec un bouton direct vers l'avis Google
 *     et, en second, les étoiles pour un avis privé à la Maison ;
 *  2. deux jours plus tard, une seule relance si le client n'a ni noté ni ouvert la page Google.
 *
 * Le même message part à tous les clients, satisfaits ou non (règle de Google : ne pas trier les avis).
 * Une seule demande par client sur 30 jours, après son dernier trajet s'il en a un autre dans les 7 jours.
 * Envois entre 8 h et 21 h. Rien pour les courses d'un programme en marque blanche, ni pour les courses
 * terminées avant la mise en service. Suivi : flexible_json.notify.review_ask / review_reminder.
 */
final class ReviewRequest
{
    public const HOOK = 'fcp_horizon_review_requests';
    public const SINCE = 'fcp_review_requests_since';
    private const AFTER = 1800;          // 30 min après la dépose
    private const WINDOW = 86400;        // au-delà, on ne demande plus
    private const REMIND = 172800;       // relance : 2 jours après la demande
    private const REMIND_UNTIL = 345600; // et jamais plus de 4 jours après
    private const QUIET_DAYS = 30;
    private const NEXT_DAYS = 7;
    private const OPEN_HOUR = 8;
    private const CLOSE_HOUR = 21;

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action(self::HOOK, [$this, 'run']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event(time() + 120, 'fcp_5min', self::HOOK);
            }
        });
    }

    // --- Règles (testables sans WordPress) ---

    /**
     * Que faut-il envoyer pour cette course, maintenant ?
     *
     * @param array<string,mixed> $row
     * @param array<int,array<string,mixed>> $all toutes les courses de la période (pour voir les autres trajets du client)
     * @return string '' | 'review_ask' | 'review_reminder'
     */
    public static function due(array $row, array $all, int $now, int $since = 0): string
    {
        $hour = (int) (new \DateTimeImmutable('@' . $now))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('G');
        if ($hour < self::OPEN_HOUR || $hour >= self::CLOSE_HOUR || in_array((string) ($row['status'] ?? ''), ['rejected', 'expired'], true)) {
            return '';
        }
        $flex = self::flex($row);
        $done = self::ts($flex['ride']['at']['done'] ?? null);
        if ($done === 0 || $done < $since || ($flex['ride']['status'] ?? '') !== 'done' || !empty($flex['program'])) {
            return '';
        }
        // Déjà noté, ou page Google déjà ouverte : le client a répondu, quelle que soit sa note.
        if (!empty($flex['review']['n']) || !empty($flex['review']['google'])) {
            return '';
        }
        $asked = self::ts($flex['notify']['review_ask'] ?? null);
        if ($asked > 0) {
            $age = $now - $asked;
            return empty($flex['notify']['review_reminder']) && $age >= self::REMIND && $age <= self::REMIND_UNTIL ? 'review_reminder' : '';
        }
        $age = $now - $done;
        if ($age < self::AFTER || $age > self::WINDOW) {
            return '';
        }
        $who = (string) ($row['contact_id'] ?? '');
        foreach ($all as $o) {
            if ($who === '' || (string) ($o['contact_id'] ?? '') !== $who || ($o['public_reference'] ?? '') === ($row['public_reference'] ?? '')) {
                continue;
            }
            $f = self::flex($o);
            $prev = self::ts($f['notify']['review_ask'] ?? null);
            if ($prev > 0 && $now - $prev < self::QUIET_DAYS * 86400) {
                return ''; // déjà sollicité récemment (retour, plusieurs véhicules…)
            }
            $state = (string) ($f['ride']['status'] ?? '');
            if ($state === 'done' || !in_array((string) ($o['status'] ?? ''), ['accepted', 'mission'], true)) {
                continue;
            }
            $svc = AbandonedBooking::serviceTs(trim((string) ($o['details']['service_date'] ?? '') . ' ' . substr((string) ($o['details']['service_time'] ?? ''), 0, 5)));
            if (in_array($state, ['en_route', 'on_site', 'on_board'], true) || ($svc !== null && $svc > $now && $svc < $now + self::NEXT_DAYS * 86400)) {
                return ''; // le séjour continue : la demande partira après le dernier trajet
            }
        }
        return 'review_ask';
    }

    /**
     * @return array{subject:string,kicker:string,html:string,text:string}
     */
    public static function message(string $ref, string $first, bool $en, bool $reminder, string $google, string $stars, string $stop): array
    {
        $hello = ($en ? 'Dear ' : 'Bonjour ') . ($first !== '' ? $first : ($en ? 'Sir or Madam' : 'Madame, Monsieur')) . ',';
        if ($reminder) {
            $subject = $en ? 'A word about your journey?' : 'Un mot sur votre trajet ?';
            $p1 = $en
                ? 'We hope your journey with the Maison met your expectations. If you have a minute, your review on Google would be precious to us and to future travellers.'
                : 'Nous espérons que votre trajet avec la Maison a été à la hauteur de vos attentes. Si vous avez une minute, votre avis sur Google nous serait précieux, ainsi qu’aux prochains voyageurs.';
        } else {
            $subject = $en ? 'How was your journey?' : 'Comment s’est passé votre trajet ?';
            $p1 = $en
                ? 'Thank you for travelling with the Maison. Would you share your experience on Google? It takes a minute, and helps other travellers choose with confidence.'
                : 'Merci d’avoir voyagé avec la Maison. Accepteriez-vous de partager votre expérience sur Google ? Cela prend une minute et aide d’autres voyageurs à choisir en confiance.';
        }
        $label = $en ? 'Leave a Google review' : 'Laisser un avis sur Google';
        $p2 = $en ? 'If you would rather tell us privately, tap a star:' : 'Si vous préférez nous répondre en privé, touchez une étoile :';
        $p3 = $en ? 'Reference: ' . $ref . '.' : 'Référence : ' . $ref . '.';
        if ($reminder) {
            $p3 .= $en ? ' This is our only reminder.' : ' Cette relance est la seule.';
        }
        $no = $en ? 'Do not send me reminders' : 'Ne plus recevoir de rappel';
        $p = static fn (string $t): string => '<p style="margin:0 0 14px;font-size:16px;line-height:1.6">' . esc_html($t) . '</p>';
        return [
            'subject' => $subject,
            'kicker'  => $en ? 'Your review' : 'Votre avis',
            'html'    => $p($hello) . $p($p1) . EmailLayout::button($google, $label) . $p($p2) . $stars
                . '<p style="margin:24px 0 0;font-size:12px;line-height:1.6;color:#6B7280">' . esc_html($p3) . ' <a href="' . esc_url($stop) . '" style="color:#7A5C2B">' . esc_html($no) . '</a></p>',
            'text'    => $hello . "\n\n" . $p1 . "\n\n" . $label . ' : ' . $google . "\n\n" . $p3 . "\n" . $no . ' : ' . $stop,
        ];
    }

    /** Pour la fiche de la course dans la Console. @param array<string,mixed> $flex @return array<string,string>|null */
    public static function view(array $flex): ?array
    {
        $n = is_array($flex['notify'] ?? null) ? $flex['notify'] : [];
        return empty($n['review_ask']) ? null : [
            'ask' => (string) $n['review_ask'], 'reminder' => (string) ($n['review_reminder'] ?? ''), 'google' => (string) ($flex['review']['google'] ?? ''),
        ];
    }

    // --- Passage planifié (toutes les 5 minutes) ---

    public function run(): int
    {
        $now = time();
        $since = (int) get_option(self::SINCE, 0);
        if ($since === 0) {
            $since = $now; // mise en service : aucune demande pour les courses déjà terminées
            update_option(self::SINCE, $since, false);
        }
        if (get_transient('fcp_review_run')) {
            return 0;
        }
        set_transient('fcp_review_run', 1, 240);
        $sent = 0;
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return 0;
            }
            $repo = new ConsoleRepository(new SupabaseClient($this->config));
            $rows = $repo->between(wp_date('Y-m-d', $now - (self::QUIET_DAYS + 5) * 86400), wp_date('Y-m-d', $now + (self::NEXT_DAYS + 1) * 86400));
            foreach ($rows as $i => $row) {
                $step = self::due($row, $rows, $now, $since);
                $ref = (string) ($row['public_reference'] ?? '');
                if ($step === '' || get_transient('fcp_review_wait_' . md5($ref))) {
                    continue;
                }
                if ($this->send($repo, $brevo, $ref, $step, $rows, $now, $since)) {
                    $sent++;
                    $rows[$i]['details']['flexible_json']['notify'][$step] = gmdate('c', $now); // les autres courses du même client en tiennent compte
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Demandes d’avis : passage interrompu', ['error' => $e->getMessage()]);
        } finally {
            delete_transient('fcp_review_run');
        }
        return $sent;
    }

    /** @param array<int,array<string,mixed>> $all */
    private function send(ConsoleRepository $repo, BrevoClient $brevo, string $ref, string $step, array $all, int $now, int $since): bool
    {
        $marked = false;
        try {
            $row = $repo->byReference($ref); // relecture : le client a pu répondre entre-temps
            if ($row === null || empty($row['details']['id']) || self::due($row, $all, $now, $since) !== $step) {
                return false;
            }
            $c = is_email((string) ($row['contact']['email'] ?? '')) ? $row['contact'] : ($row['booker'] ?? []);
            $email = (string) ($c['email'] ?? '');
            if (!is_email($email) || AbandonedBooking::optedOut($email)) {
                return false;
            }
            // Noter l'envoi avant d'écrire au client : une panne ne doit jamais provoquer un doublon.
            $this->mark($repo, $ref, $step, gmdate('c', $now));
            $marked = true;
            $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
            $stars = \FCP\Horizon\Support\ClientLang::run($en, static fn (): string => Review::starsHtml($ref));
            $m = self::message($ref, trim((string) ($c['first_name'] ?? '')), $en, $step === 'review_reminder', Review::link($ref) . '&g=1', $stars, Review::link($ref) . '&stop=1');
            $brevo->sendEmail(
                $this->config->get('FCP_MAIL_FROM'),
                $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'),
                $email,
                $m['subject'] . ' — French Class Prestige',
                EmailLayout::wrap($m['html'], $m['kicker'], $en ? 'en' : 'fr'),
                $m['text']
            );
            Logger::info('Demande d’avis envoyée', ['ref' => $ref, 'step' => $step]);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Demande d’avis non envoyée', ['ref' => $ref, 'step' => $step, 'error' => $e->getMessage()]);
            set_transient('fcp_review_wait_' . md5($ref), 1, 3600); // nouvel essai dans une heure
            if ($marked) {
                try {
                    $this->mark($repo, $ref, $step, null);
                } catch (\Throwable $x) {
                    Logger::error('Demande d’avis : trace non retirée', ['ref' => $ref, 'error' => $x->getMessage()]);
                }
            }
            return false;
        }
    }

    private function mark(ConsoleRepository $repo, string $ref, string $step, ?string $at): void
    {
        $row = $repo->byReference($ref);
        if ($row === null || empty($row['details']['id'])) {
            throw new \RuntimeException('not_found');
        }
        $flex = self::flex($row);
        $flex['notify'] = is_array($flex['notify'] ?? null) ? $flex['notify'] : [];
        if ($at === null) {
            unset($flex['notify'][$step]);
        } else {
            $flex['notify'][$step] = $at;
        }
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private static function flex(array $row): array
    {
        return is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
    }

    private static function ts(mixed $v): int
    {
        return is_string($v) && $v !== '' ? (int) strtotime($v) : 0;
    }
}
