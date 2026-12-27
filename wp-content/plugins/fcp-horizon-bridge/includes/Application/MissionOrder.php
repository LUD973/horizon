<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Finance;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Bon de mission envoyé par e-mail au chauffeur dès qu'une course lui est confiée
 * (acceptation dans l'application, affectation par la Maison, partenaire confirmé).
 *
 * Il vaut justificatif de réservation préalable (code des transports, VTC) : exploitant et son numéro
 * d'inscription au registre, nom et téléphone du client, date et heure de la réservation,
 * date, heure et lieu de prise en charge ; plus tout ce qu'il faut pour exécuter la course.
 * Un nouveau bon part si l'heure, le lieu ou le chauffeur changent.
 */
final class MissionOrder
{
    private const LEGAL = 'fcp_legal';
    /** Inscription de French Class Prestige au registre des VTC (mentions légales du site). */
    public const EVTC = 'EVTC075250071';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        // Le bon de mission (avec les coordonnées du client) part quand le chauffeur a accepté la course, jamais avant.
        add_action('fcp_dispatch', function (string $ref): void {
            $this->send($ref);
        }, 25, 1);
        add_action('fcp_mission_accepted', function (string $ref): void {
            $this->send($ref);
        }, 25, 1);
    }

    /** @return array{evtc:string,company:string,address:string,siret:string,phone:string} */
    public static function legal(): array
    {
        $l = get_option(self::LEGAL);
        $l = is_array($l) ? $l : [];
        return [
            'evtc'    => trim((string) ($l['evtc'] ?? '')) !== '' ? (string) $l['evtc'] : self::EVTC,
            'company' => (string) ($l['company'] ?? 'French Class Prestige (EURL)'),
            'address' => (string) ($l['address'] ?? '60 rue François 1er, 75008 Paris'),
            'siret'   => (string) ($l['siret'] ?? '930 486 451 00014'),
            'phone'   => (string) ($l['phone'] ?? '+33 6 56 89 86 11'),
            'review'  => (string) ($l['review'] ?? ''), // lien « laisser un avis Google » de la Maison
        ];
    }

    /**
     * En-tête légal. Les arrêtés du 14 février 1986 (art. 5, billet collectif) et du 6 janvier 1993 (art. 3, ordre de mission)
     * ont été abrogés par l'arrêté du 28 décembre 2011 (art. 4) et visaient le transport collectif : ne pas les citer ici.
     */
    public const HEADER = [
        'Service de voiture de transport avec chauffeur (VTC)',
        'Justificatif de réservation préalable et ordre de mission',
        'Article R. 3120-2 du Code des transports · arrêté du 6 août 2025',
    ];

    /** Tenue et présentation, rappelées sur chaque bon. */
    public const ADVICE = [
        'Tenue : costume, cravate et chaussures de ville.',
        'Véhicule propre, intérieur et extérieur.',
        'Bouteilles d’eau à disposition du client, à bouchon classique : pas de format « tétine » (bouchon sport, comme certaines Evian).',
        'Aidez toujours le client avec ses bagages : à l’aéroport, à la gare et jusqu’à la conciergerie de l’hôtel.',
        'Pas de carte de visite : ne remettez jamais la vôtre au client.',
    ];

    /** À qui adresser un client qui demande un retour ou un autre trajet : l'hôtel partenaire qui a réservé, sinon la Maison. */
    public static function returnAdvice(string $hotel, string $phone): string
    {
        return 'Le client demande un retour ou un autre trajet ? ' . ($hotel !== ''
            ? 'Orientez-le vers le concierge de l’hôtel (' . $hotel . ').'
            : 'Orientez-le vers French Class Prestige, au ' . $phone . '.');
    }

    /** Nom de l'hôtel partenaire qui a réservé la course, '' sinon. @param array<string,mixed> $row */
    private function partnerHotel(array $row): string
    {
        $id = (string) ($row['organization_id'] ?? '');
        if ($id === '') {
            return '';
        }
        try {
            $o = (new SupabaseClient($this->config))->select('organizations', ['id' => 'eq.' . $id, 'select' => 'name,kind,partner_trade', 'limit' => '1'])[0] ?? [];
            return ($o['kind'] ?? '') === 'partner' && ($o['partner_trade'] ?? '') === 'hotel' ? (string) ($o['name'] ?? '') : '';
        } catch (\Throwable $e) {
            return ''; // le bon part quand même, avec le numéro de la Maison
        }
    }

    /**
     * Quand se présenter. Arrivée d'un vol commercial : compté depuis l'atterrissage réel.
     * Le Bourget (aviation privée, sortie immédiate) et toute autre adresse : 10 minutes en avance.
     * @return array<int,string>
     */
    public static function arriveAt(string $origin, bool $greeter = false): array
    {
        if (preg_match('/a[ée]roport|airport|\bcdg\b|\borly\b|roissy|beauvais/iu', $origin) !== 1 || preg_match('/bourget/iu', $origin) === 1) {
            return ['Présentez-vous 10 minutes en avance.'];
        }
        if ($greeter) { // le client sort plus vite : le délai après l'atterrissage ne s'applique pas
            return ['Soyez sur place dès l’atterrissage et convenez du point de rencontre avec le Greeter.'];
        }
        return [
            'Vol international : présentez-vous 30 minutes après l’atterrissage.',
            'Vol européen ou intérieur : présentez-vous 15 minutes après l’atterrissage.',
            'Client avec très peu de bagages : soyez sur place dès l’atterrissage.',
        ];
    }

    /**
     * Inscription au registre VTC sous laquelle roule le chauffeur : la sienne, celle de sa flotte, ou celle de la Maison s'il est salarié.
     * @param array<string,mixed> $c @return array{0:string,1:string}
     */
    public static function driverRegister(array $c): array
    {
        $label = 'Registre VTC du chauffeur';
        $dz = is_array($c['dossier'] ?? null) ? $c['dossier'] : [];
        if (($dz['status'] ?? '') === 'salarie') {
            return [$label, self::legal()['evtc'] . ' (salarié de la Maison)'];
        }
        $fleet = \FCP\Horizon\Domain\Fleets::find((string) ($c['fleet'] ?? ''));
        $company = $fleet !== null ? (string) $fleet['name'] : (string) ($dz['company'] ?? '');
        $no = $fleet !== null && $fleet['evtc'] !== '' ? (string) $fleet['evtc'] : (string) ($dz['evtc'] ?? '');
        return [$label, ($company !== '' ? $company . ' · ' : '') . ($no !== '' ? $no : 'à compléter : transmettez votre numéro à la Maison')];
    }

    /** @param array<string,mixed> $in */
    public static function saveLegal(array $in): array
    {
        $t = static fn ($v, int $n) => trim(mb_substr(sanitize_text_field((string) $v), 0, $n));
        $cur = self::legal();
        update_option(self::LEGAL, [
            'evtc'    => $t($in['evtc'] ?? $cur['evtc'], 40),
            'company' => $t($in['company'] ?? $cur['company'], 120) ?: $cur['company'],
            'address' => $t($in['address'] ?? $cur['address'], 200) ?: $cur['address'],
            'siret'   => $t($in['siret'] ?? $cur['siret'], 20) ?: $cur['siret'],
            'phone'   => $t($in['phone'] ?? $cur['phone'], 24) ?: $cur['phone'],
            'review'  => esc_url_raw(trim((string) ($in['review'] ?? $cur['review']))),
        ], false);
        return self::legal();
    }

    public function send(string $ref, bool $force = false): bool
    {
        try {
            $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
            if ($row === null || in_array((string) $row['status'], ['rejected', 'expired'], true)) {
                return false;
            }
            $d = $row['details'] ?? [];
            $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
            $disp = is_array($flex['dispatch'] ?? null) ? $flex['dispatch'] : null;
            if ($disp === null || empty($disp['accepted_at'])) {
                return false; // pas encore acceptée : aucune donnée du client ne part
            }
            $c = Chauffeurs::find((string) ($disp['driver_id'] ?? ''));
            if ($c === null || !is_email($c['email'] ?? '')) {
                return false;
            }
            $sig = md5($ref . '|' . $c['id'] . '|' . ($d['service_date'] ?? '') . ($d['service_time'] ?? '') . '|' . ($d['origin'] ?? '') . '|' . ($d['destination'] ?? ''));
            if (!$force && get_transient('fcp_bon_' . $sig)) {
                return false;
            }
            $row['partner_hotel'] = $this->partnerHotel($row);
            [$subject, $html, $text] = $this->render($row, $flex, $c);
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'French Class Prestige · Dispatch', (string) $c['email'], $subject, $html, $text);
            set_transient('fcp_bon_' . $sig, 1, 60 * DAY_IN_SECONDS);
            $this->file($row, $d, $html);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Bon de mission non envoyé', ['ref' => $ref, 'error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Copie figée du bon de mission au classeur, au moment où il part (le bon de commande est exigé en cas de contrôle VTC).
     * Rangé au dossier de la société quand la course est professionnelle, sinon au dossier du client.
     */
    private function file(array $row, array $d, string $html): void
    {
        try {
            $v = new Vault($this->config);
            if (!$v->ready()) {
                return;
            }
            $org = (string) ($row['organization_id'] ?? '');
            $kind = $org !== '' ? 'company' : 'client';
            $owner = $org !== '' ? $org : (string) ($row['contact_id'] ?? '');
            if ($owner === '') {
                return;
            }
            $ct = is_array($row['contact'] ?? null) ? $row['contact'] : [];
            $name = $org !== '' ? (string) ($row['organization']['name'] ?? '') : trim((string) ($ct['first_name'] ?? '') . ' ' . (string) ($ct['last_name'] ?? ''));
            $v->deposit($kind, $owner, $name, $kind === 'company' ? 'po' : 'order', $html, 'text/html', 'html', [
                'title' => 'Bon de mission ' . (string) $row['public_reference'], 'doc_date' => (string) ($d['service_date'] ?? ''), 'source' => 'system', 'by' => 'Dispatch',
            ]);
        } catch (\Throwable $e) {
            Logger::error('Classeur : bon de mission non archivé', ['ref' => $row['public_reference'] ?? '', 'error' => $e->getMessage()]);
        }
    }

    /**
     * @param array<string,mixed> $row
     * @param array<string,mixed> $flex
     * @param array<string,mixed> $c chauffeur
     * @return array{0:string,1:string,2:string}
     */
    public function render(array $row, array $flex, array $c): array
    {
        $L = self::legal();
        $d = $row['details'] ?? [];
        $ref = (string) $row['public_reference'];
        $ct = is_array($row['contact'] ?? null) ? $row['contact'] : [];
        $pax = is_array($flex['passenger'] ?? null) ? $flex['passenger'] : null;
        $client = $pax !== null ? (string) ($pax['name'] ?? '') : trim((string) ($ct['first_name'] ?? '') . ' ' . (string) ($ct['last_name'] ?? ''));
        $phone = $pax !== null && !empty($pax['phone']) ? (string) $pax['phone'] : (string) ($ct['phone'] ?? '');
        $date = (string) ($d['service_date'] ?? '');
        $ts = (int) strtotime($date . ' 12:00:00');
        $when = $date !== '' ? wp_date('l j F Y', $ts) : '';
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $booked = !empty($row['created_at']) ? wp_date('j F Y à H\hi', (int) strtotime((string) $row['created_at'])) : '';
        $fin = Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($d['notes'] ?? ''), $d);
        $range = ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van', 'w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => 'Groupe'][$flex['range'] ?? ''] ?? '';
        $notes = (string) ($d['notes'] ?? '');
        $notes = trim((string) preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u'], '', $notes));
        $greeter = \FCP\Horizon\Domain\GreeterInfo::forDriver($notes, (string) ($d['origin'] ?? ''), (string) ($d['destination'] ?? ''));
        $greeter = trim($greeter . ' ' . \FCP\Horizon\Domain\Greeters::contactForDriver($flex));
        $notes = \FCP\Horizon\Domain\GreeterInfo::strip($notes);
        $app = DriverController::appLink($c);
        $arrive = self::arriveAt((string) ($d['origin'] ?? ''), in_array(\FCP\Horizon\Domain\GreeterInfo::way((string) ($d['notes'] ?? '')), ['go', 'both'], true) || \FCP\Horizon\Domain\Greeters::meets($flex) !== null);
        $advice = [...self::ADVICE, self::returnAdvice((string) ($row['partner_hotel'] ?? ''), $L['phone'])];

        $legal = [
            ['Exploitant', $L['company'] . ' · ' . $L['address'] . ' · SIRET ' . $L['siret']],
            ['Registre VTC de la Maison', $L['evtc']],
            ['Téléphone de la Maison', $L['phone']],
            ['Client', ($client !== '' ? $client : '—') . ' · ' . \FCP\Horizon\Domain\ClientTier::label($ct['type'] ?? null, $ct['client_tier'] ?? null)],
            ['Téléphone du client', $phone !== '' ? $phone : '—'],
            ['Réservation effectuée le', $booked],
            ['Prise en charge', $when . ($time !== '' ? ' à ' . str_replace(':', ' h ', $time) : '')],
            ['Lieu de prise en charge', (string) ($d['origin'] ?? '')],
        ];
        $mission = array_values(array_filter([
            ['Destination', (string) ($d['destination'] ?? '')],
            ['Prestation', trim(($range !== '' ? $range : '') . (!empty($flex['hours']) ? ' · ' . $flex['hours'] . ' h' : ''), ' ·')],
            ['Passagers', (string) (int) ($d['passengers'] ?? 0)],
            ['Bagages', (string) (int) ($d['luggage'] ?? 0)],
            !empty($d['flight_number']) ? ['Vol', (string) $d['flight_number'] . ' (le chauffeur suit l’heure réelle d’arrivée)'] : null,
            ['Règlement', \FCP\Horizon\Domain\RideStatus::ON_ACCOUNT],
            $greeter !== '' ? ['Greeter', $greeter] : null,
            !empty($d['train_number']) ? ['Train', (string) $d['train_number']] : null,
            \FCP\Horizon\Domain\ClientTier::hint($ct['client_tier'] ?? null) !== '' ? ['Attention', \FCP\Horizon\Domain\ClientTier::hint($ct['client_tier'] ?? null)] : null,
            $notes !== '' ? ['Consignes', $notes] : null,
            ['Chauffeur', $c['name'] . ($c['phone'] ? ' · ' . $c['phone'] : '')],
            self::driverRegister($c),
            ['Véhicule', trim($c['vehicle'] . ($c['plate'] ? ' · ' . $c['plate'] : ''))],
            $fin['cost'] !== null ? ['Votre rémunération', number_format((float) $fin['cost'], 2, ',', ' ') . ' €'] : null,
        ], static fn ($x) => $x !== null && $x[1] !== ''));

        $tbl = static function (array $rows): string {
            $h = '<table style="width:100%;border-collapse:collapse;font-family:Helvetica,Arial,sans-serif;font-size:14px">';
            foreach ($rows as [$k, $v]) {
                $h .= '<tr><td style="padding:7px 10px 7px 0;color:#7A5C2B;width:42%;vertical-align:top;border-bottom:1px solid #efe7d6">' . esc_html($k) . '</td><td style="padding:7px 0;color:#0B1F3A;vertical-align:top;border-bottom:1px solid #efe7d6">' . esc_html($v) . '</td></tr>';
            }
            return $h . '</table>';
        };
        $subject = 'Bon de mission ' . $ref . ' · ' . ($when !== '' ? $when : '') . ($time !== '' ? ' ' . $time : '');
        $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:28px 14px"><div style="max-width:600px;margin:0 auto;background:#fff;border:1px solid #e5dcc8;padding:30px">'
            . '<p style="font-family:Helvetica,Arial,sans-serif;font-size:13px;line-height:1.5;color:#0B1F3A;text-align:center;border-bottom:1px solid #B08D4F;margin:0 0 20px;padding:0 0 14px"><strong>' . esc_html(self::HEADER[0]) . '</strong><br>' . esc_html(self::HEADER[1]) . '<br><span style="font-size:12px;color:#7A5C2B">' . esc_html(self::HEADER[2]) . '</span></p>'
            . '<p style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 6px">French Class Prestige · Bon de mission</p>'
            . '<p style="font-size:24px;color:#0B1F3A;margin:0 0 4px">' . esc_html($ref) . '</p>'
            . '<p style="font-size:15px;color:#0B1F3A;margin:0 0 20px">Bonjour ' . esc_html((string) strtok($c['name'], ' ')) . ', voici votre mission. Ce bon vaut justificatif de réservation préalable : gardez-le sur votre téléphone pendant la course.</p>'
            . '<p style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#7A5C2B;margin:0 0 6px">Réservation préalable</p>' . $tbl($legal)
            . '<p style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#7A5C2B;margin:22px 0 6px">Mission</p>' . $tbl($mission)
            . '<p style="font-size:12px;letter-spacing:2px;text-transform:uppercase;color:#7A5C2B;margin:22px 0 6px">Préconisations de la Maison</p>'
            . '<ul style="font-size:14px;color:#0B1F3A;line-height:1.7;margin:0;padding:0 0 0 18px">' . implode('', array_map(static fn (string $x): string => '<li>' . esc_html($x) . '</li>', $advice)) . '</ul>'
            . '<p style="font-size:15px;color:#0B1F3A;line-height:1.6;margin:16px 0 0;padding:12px 14px;background:#F6F1E7;border-left:3px solid #B08D4F"><strong>' . implode('<br>', array_map('esc_html', $arrive)) . '</strong></p>'
            . '<p style="font-size:14px;color:#0B1F3A;line-height:1.6;margin:16px 0 0">Prévoyez le panneau au nom du client si demandé. Le jour J, indiquez chaque étape dans l’application (en route, sur place avec photo, à bord, terminée) : le client est prévenu automatiquement.</p>'
            . '<p style="margin:22px 0 6px"><a href="' . esc_url($app) . '" style="display:inline-block;background:#0B1F3A;color:#F6F1E7;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:2px;text-transform:uppercase;padding:13px 24px">Ouvrir la mission</a></p>'
            . '<p style="font-size:12px;color:#777;line-height:1.5;margin:18px 0 0">Données du client confidentielles : à utiliser uniquement pour cette course. Un empêchement ? Prévenez immédiatement la Maison au ' . esc_html($L['phone']) . '.</p>'
            . '</div></div>';
        $text = implode("\n", self::HEADER) . "\n\nBon de mission $ref\n\n";
        foreach (array_merge($legal, $mission) as [$k, $v]) {
            $text .= $k . ' : ' . $v . "\n";
        }
        $text .= "\nPréconisations de la Maison\n- " . implode("\n- ", $advice) . "\n\n" . implode("\n", $arrive) . "\n";
        $text .= "\nOuvrir la mission : " . $app;
        return [$subject, $html, $text];
    }
}
