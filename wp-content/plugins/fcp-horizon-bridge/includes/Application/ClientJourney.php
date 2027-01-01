<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Le client est tenu informé, sans avoir à le demander (promesse « un seul interlocuteur ») :
 *  1. « Votre réservation est confirmée »  : quand la Maison confirme la course ;
 *  2. « Votre chauffeur »                  : la veille à 18 h (ou aussitôt si l'affectation est tardive),
 *                                            prénom, véhicule, plaque et point de rendez-vous ;
 *  3. « Votre chauffeur vous attend »      : quand le chauffeur se signale sur place.
 *
 * Un seul envoi par étape (mémorisé dans flexible_json.notify) ; nouveau message si le chauffeur change.
 * Jamais le numéro personnel du chauffeur : le client passe par la Maison ou Mon espace.
 * Ne bloque jamais l'action de l'équipe : toute erreur est journalisée et ignorée.
 */
final class ClientJourney
{
    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('fcp_enquiry_status', function (string $ref, string $to): void {
            if ($to === 'accepted') {
                $this->send($ref, 'confirmed');
                // Chauffeur affecté avant la confirmation : son nom part aussitôt si la course est proche, sinon la veille à 18 h.
                $this->send($ref, 'driver', true);
            }
        }, 10, 2);
        add_action('fcp_dispatch', function (string $ref): void {
            $this->send($ref, 'driver', true);
        }, 10, 1);
        add_action('fcp_ride_status', function (string $ref, string $status): void {
            if ($status === 'on_site') {
                $this->send($ref, 'on_site');
            }
            if ($status === 'done') {
                $this->send($ref, 'done'); // e-mail « votre reçu » (la notification part de PushNotifier)
            }
        }, 10, 2);
        add_action('fcp_horizon_client_eve', [$this, 'runEve']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled('fcp_horizon_client_eve')) {
                $at = new \DateTimeImmutable('today 18:00', wp_timezone());
                if ($at->getTimestamp() < time()) {
                    $at = $at->modify('+1 day');
                }
                wp_schedule_event($at->getTimestamp(), 'daily', 'fcp_horizon_client_eve');
            }
        });
    }

    /** La veille à 18 h : chaque client de demain reçoit le nom et le véhicule de son chauffeur. */
    public function runEve(): void
    {
        $tomorrow = wp_date('Y-m-d', time() + DAY_IN_SECONDS);
        try {
            $rows = $this->repo()->between($tomorrow, $tomorrow);
        } catch (\Throwable $e) {
            Logger::error('Messages de la veille impossibles', ['error' => $e->getMessage()]);
            return;
        }
        foreach ($rows as $r) {
            $this->send((string) $r['public_reference'], 'driver');
        }
    }

    /**
     * @param string $step confirmed | driver | on_site
     * @param bool   $fromAssign affectation : envoyer seulement si la course est aujourd'hui, ou demain après 18 h
     */
    public function send(string $ref, string $step, bool $fromAssign = false): void
    {
        try {
            $row = $this->repo()->byReference($ref);
            if ($row === null || in_array((string) $row['status'], $step === 'done' ? ['rejected', 'expired'] : ['rejected', 'expired', 'closed'], true)) {
                return;
            }
            $d = $row['details'] ?? [];
            $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
            $disp = is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : null;
            $sent = is_array($flex['notify'] ?? null) ? $flex['notify'] : [];
            $date = (string) ($d['service_date'] ?? '');
            $today = wp_date('Y-m-d');

            if ($step === 'driver') {
                if ($disp === null || !in_array((string) $row['status'], ['accepted', 'mission'], true) || $date < $today) {
                    return;
                }
                if (($sent['driver'] ?? '') === (string) ($disp['driver_id'] ?? '')) {
                    return; // déjà annoncé (même chauffeur)
                }
                $tomorrow = wp_date('Y-m-d', time() + DAY_IN_SECONDS);
                $late = $date === $today || ($date === $tomorrow && (int) wp_date('G') >= 18);
                if ($fromAssign && !$late) {
                    return; // le message partira la veille à 18 h
                }
            } elseif (!empty($sent[$step])) {
                return;
            }
            if ($step === 'on_site' && $date !== $today) {
                return;
            }

            if ($step === 'done' && !Receipt::ready($flex)) {
                return;
            }
            if ($step !== 'on_site' && $step !== 'done') { // « sur place » : envoyé par PushNotifier avec les autres étapes du trajet
                (new PushNotifier($this->config))->client($row, $step, $disp);
            }
            if (!empty($flex['program'])) {
                // Invité d'un événement : au nom de l'agence, vers son lien personnel. Jamais de confirmation ni de reçu (le tarif ne le regarde pas).
                $pg = Programs::guestOfRow($row);
                $m = $pg !== null && in_array($step, ['driver', 'on_site'], true) ? PushNotifier::guestText($row, $step, $disp, $pg[1]['lang'] !== 'fr') : null;
                if ($m === null || !is_email((string) $pg[1]['email'])) {
                    return;
                }
                $en = $pg[1]['lang'] !== 'fr';
                $this->mail((string) $pg[1]['email'], $m[0], $this->greet((string) $pg[1]['first'], $en), [$m[0] . '.', $m[1]], $en ? 'Open my programme' : 'Ouvrir mon programme', $en, Programs::guestLink($pg[0], $pg[1]), Programs::brandOf($pg[0])['name']);
            } else {
                $to = $this->recipients($row);
                if ($to === []) {
                    return;
                }
                $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
                [$subject, $lines, $cta] = $this->content($step, $row, $disp, $en);
                foreach ($to as $email => $first) {
                    $this->mail($email, $subject, $this->greet($first, $en), $lines, $cta, $en, $step === 'done' ? Receipt::link($ref) : '');
                }
            }

            // Mémoriser l'envoi (relecture pour ne rien écraser).
            $fresh = $this->repo()->byReference($ref);
            if ($fresh === null || empty($fresh['details']['id'])) {
                return;
            }
            $ff = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : $flex;
            $ff['notify'] = is_array($ff['notify'] ?? null) ? $ff['notify'] : [];
            $ff['notify'][$step] = $step === 'driver' ? (string) $disp['driver_id'] : gmdate('c');
            (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $ff]);
        } catch (\Throwable $e) {
            Logger::error('Information client non envoyée', ['ref' => $ref, 'step' => $step, 'error' => $e->getMessage()]);
        }
    }

    /** Message ponctuel au client (objet oublié…), à la marque de la Maison. @param array<string,mixed> $row @param array<int,string> $lines */
    public function notice(array $row, string $subject, array $lines, string $cta, string $link = ''): int
    {
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        $lines[] = '';
        $lines[] = ($en ? 'Reference: ' : 'Référence : ') . (string) $row['public_reference'];
        $n = 0;
        foreach ($this->recipients($row) as $email => $first) {
            $this->mail($email, $subject, $this->greet($first, $en), $lines, $cta, $en, $link);
            $n++;
        }
        return $n;
    }

    /** Justificatif demandé depuis l'onglet Factures de Mon espace. @param array<string,mixed> $row */
    public function receiptTo(array $row, string $email, string $first): void
    {
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        [$subject, $lines, $cta] = $this->content('done', $row, null, $en);
        $this->mail($email, $subject, $this->greet($first, $en), $lines, $cta, $en, Receipt::link((string) $row['public_reference']));
    }

    /** @return array<string,string> e-mail => prénom (passager, et la personne qui a réservé pour lui) */
    private function recipients(array $row): array
    {
        $out = [];
        $c = $row['contact'] ?? [];
        $b = $row['booker'] ?? [];
        if (is_email((string) ($c['email'] ?? ''))) {
            $out[strtolower((string) $c['email'])] = (string) ($c['first_name'] ?? '');
        }
        if (is_email((string) ($b['email'] ?? '')) && !isset($out[strtolower((string) $b['email'])])) {
            $out[strtolower((string) $b['email'])] = (string) ($b['first_name'] ?? '');
        }
        return $out;
    }

    /**
     * @param array<string,mixed>|null $disp
     * @return array{0:string,1:array<int,string>,2:string}
     */
    private function content(string $step, array $row, ?array $disp, bool $en): array
    {
        $d = $row['details'] ?? [];
        $ref = (string) $row['public_reference'];
        $pax = trim((string) (($row['contact']['first_name'] ?? '') . ' ' . ($row['contact']['last_name'] ?? '')));
        $date = (string) ($d['service_date'] ?? '');
        $ts = (int) strtotime($date . ' 12:00:00');
        $when = $date !== '' ? ($en ? gmdate('l j F Y', $ts) : wp_date('l j F Y', $ts)) : '';
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $from = (string) ($d['origin'] ?? '');
        $dest = (string) ($d['destination'] ?? '');
        $route = $from . ($dest !== '' && $dest !== $from ? ' → ' . $dest : '');
        $flight = (string) ($d['flight_number'] ?? '');
        $train = (string) ($d['train_number'] ?? '');
        $name = $disp ? (string) strtok((string) $disp['name'], ' ') : '';
        $car = $disp ? trim((string) $disp['vehicle']) : '';
        $plate = $disp ? trim((string) $disp['plate']) : '';
        $airport = (bool) preg_match('/a[ée]roport|airport|\bcdg\b|orly|bourget|beauvais/i', $from);
        $station = (bool) preg_match('/^gare\b|station/i', $from);
        $meet = $airport
            ? ($en ? 'Your chauffeur follows your flight and waits for you in the arrivals hall, holding a sign with your name.' : 'Votre chauffeur suit votre vol et vous attend dans le hall des arrivées, avec un panneau à votre nom.')
            : ($station
                ? ($en ? 'Your chauffeur waits for you at the end of the platform, holding a sign with your name.' : 'Votre chauffeur vous attend en bout de quai, avec un panneau à votre nom.')
                : ($en ? 'Your chauffeur will be waiting for you at the pick-up address, a few minutes early.' : 'Votre chauffeur vous attend à l’adresse de prise en charge, quelques minutes en avance.'));
        $trip = array_values(array_filter([
            ($en ? 'Reference: ' : 'Référence : ') . $ref,
            $when !== '' ? ($en ? 'Date: ' : 'Date : ') . $when . ($time !== '' ? ($en ? ' at ' : ' à ') . str_replace(':', ' h ', $time) : '') : '',
            $route !== '' ? ($en ? 'Journey: ' : 'Trajet : ') . $route : '',
            $flight !== '' ? ($en ? 'Flight: ' : 'Vol : ') . $flight : '',
            $train !== '' ? ($en ? 'Train: ' : 'Train : ') . $train : '',
            $pax !== '' ? ($en ? 'Passenger: ' : 'Passager : ') . $pax : '',
        ]));
        $espace = $en ? 'Open my space' : 'Ouvrir mon espace';
        // Information GES (art. L1431-3 du Code des transports) : estimation à la confirmation, valeur définitive sur le reçu.
        $co2 = CarbonService::line(is_array($d['flexible_json']['co2'] ?? null) ? $d['flexible_json']['co2'] : null, $en);
        $co2Lines = $co2 !== '' ? [$co2] : [];

        if ($step === 'done') {
            return [
                $en ? 'Your receipt · ' . $ref : 'Votre reçu · ' . $ref,
                array_merge(
                    [$en ? 'Thank you for travelling with the Maison. Your receipt is ready: you can view it, print it or save it as a PDF.' : 'Merci d’avoir voyagé avec la Maison. Votre reçu est prêt : vous pouvez le consulter, l’imprimer ou l’enregistrer en PDF.', ''],
                    $trip,
                    $co2Lines,
                    ['', $en ? 'It is also kept in your personal space. An invoice in your name or your company’s name is available on request.' : 'Il reste disponible dans votre espace. Une facture à votre nom ou à celui de votre société vous est adressée sur simple demande.']
                ),
                $en ? 'View my receipt' : 'Voir mon reçu',
            ];
        }

        if ($step === 'confirmed') {
            return [
                $en ? 'Your booking is confirmed · ' . $ref : 'Votre réservation est confirmée · ' . $ref,
                array_merge(
                    [$en ? 'We are delighted to confirm your booking.' : 'Nous avons le plaisir de vous confirmer votre réservation.', ''],
                    $trip,
                    $co2Lines,
                    ['', $en ? 'The evening before, you will receive the name of your chauffeur and the details of the vehicle. Everything is also in your personal space.' : 'La veille, vous recevrez le nom de votre chauffeur et le véhicule qui vous attend. Tout est également dans votre espace.']
                ),
                $espace,
            ];
        }
        if ($step === 'driver') {
            return [
                $en ? 'Your chauffeur for ' . ($when !== '' ? $when : 'your journey') : 'Votre chauffeur · ' . ($when !== '' ? $when : 'votre trajet'),
                array_merge(
                    [
                        ($en ? 'Your chauffeur will be ' : 'Votre chauffeur sera ') . '<b>' . esc_html($name) . '</b>' . ($car !== '' ? ($en ? ', at the wheel of a ' : ', au volant d’une ') . esc_html($car) : '') . ($plate !== '' ? ' (' . esc_html($plate) . ')' : '') . '.',
                        $meet,
                        '',
                    ],
                    $trip,
                    ['', $en ? 'You can follow your chauffeur live in your personal space. A question? Write to the Maison on WhatsApp: +33 6 56 89 86 11.' : 'Le jour J, suivez votre chauffeur en direct dans votre espace. Une question ? Écrivez à la Maison sur WhatsApp : +33 6 56 89 86 11.']
                ),
                $en ? 'Follow my chauffeur' : 'Suivre mon chauffeur',
            ];
        }
        return [
            $en ? 'Your chauffeur is waiting for you' : 'Votre chauffeur vous attend',
            [
                '<b>' . esc_html($name !== '' ? $name : ($en ? 'Your chauffeur' : 'Votre chauffeur')) . '</b> ' . ($en ? 'has arrived' : 'est arrivé') . ($car !== '' ? ($en ? ' with the ' : ' avec la ') . esc_html($car) : '') . ($plate !== '' ? ' · ' . esc_html($plate) : '') . '.',
                $airport ? ($en ? 'Take your time: waiting time is included. He will be in the arrivals hall with a sign bearing your name.' : 'Prenez votre temps : l’attente est offerte. Il vous attend dans le hall des arrivées, avec un panneau à votre nom.') : ($en ? 'The photo of the vehicle on site is in your personal space.' : 'La photo du véhicule sur place est dans votre espace.'),
                '',
                ($en ? 'Reference: ' : 'Référence : ') . $ref,
            ],
            $en ? 'See where he is' : 'Voir où il se trouve',
        ];
    }

    private function greet(string $first, bool $en): string
    {
        $first = \FCP\Horizon\Support\PersonName::first($first);
        return $en ? ($first !== '' ? 'Dear ' . $first . ',' : 'Hello,') : ($first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,');
    }

    /** @param array<int,string> $lines HTML déjà sûr (textes de la Maison, données échappées) */
    private function mail(string $to, string $subject, string $hello, array $lines, string $cta, bool $en, string $link = '', string $brand = ''): void
    {
        $white = $brand !== '' && $brand !== 'French Class Prestige';
        $brevo = new BrevoClient($this->config);
        if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
            throw new \RuntimeException('mail_not_configured');
        }
        $url = $link !== '' ? $link : home_url($en ? '/en/my-space/' : '/mon-espace/');
        $body = '';
        $text = $hello . "\n\n";
        foreach ($lines as $l) {
            $safe = $l === strip_tags($l) ? esc_html($l) : $l;
            $body .= $l === '' ? '<div style="height:10px"></div>' : '<p style="margin:0 0 8px;font-size:16px;line-height:1.6;color:#0B1F3A">' . $safe . '</p>';
            $text .= wp_strip_all_tags($l) . "\n";
        }
        $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:32px 16px"><div style="max-width:540px;margin:0 auto;background:#ffffff;border:1px solid #e5dcc8;padding:32px">'
            . '<p style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 18px">' . esc_html($white ? $brand : 'French Class Prestige') . '</p>'
            . '<p style="font-size:18px;color:#0B1F3A;margin:0 0 14px">' . esc_html($hello) . '</p>' . $body
            . '<p style="margin:26px 0 8px"><a href="' . esc_url($url) . '" style="display:inline-block;background:#0B1F3A;color:#F6F1E7;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:2px;text-transform:uppercase;padding:14px 26px">' . esc_html($cta) . '</a></p>'
            . ($white ? '<p style="font-size:13px;color:#7A5C2B;margin:22px 0 0">' . ($en ? 'Service operated by French Class Prestige' : 'Service opéré par French Class Prestige') . '</p>' : '<p style="font-size:13px;color:#7A5C2B;margin:22px 0 0">' . ($en ? 'With our warmest regards,<br>The Maison French Class Prestige' : 'Avec nos sentiments dévoués,<br>La Maison French Class Prestige') . '<br><i>' . esc_html(\FCP\Horizon\Support\Tagline::text($en)) . '</i></p>')
            . '</div></div>';
        $brevo->sendEmail(
            $this->config->get('FCP_MAIL_FROM'),
            $white ? $brand : $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'),
            $to,
            $subject . ' — ' . ($white ? $brand : 'French Class Prestige'),
            $html,
            $text . "\n" . $cta . ' : ' . $url . "\n\nFrench Class Prestige\n" . \FCP\Horizon\Support\Tagline::text($en)
        );
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }
}
