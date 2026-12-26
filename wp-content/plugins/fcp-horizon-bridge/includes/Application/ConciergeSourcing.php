<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\ClientLang as L;
use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Conciergerie : une demande sur mesure (voyage, logement, table, expérience, événement) est confiée
 * à des partenaires de la Maison (agences de voyages, conciergeries, conciergeries Airbnb, restaurants…)
 * SANS jamais transmettre l'identité du client : le partenaire reçoit un brief rédigé par la Maison.
 *
 *  1. La Console prépare le brief (pré-rempli, sans nom ni coordonnées, modifiable).
 *  2. Elle l'envoie aux partenaires choisis, par e-mail ou WhatsApp, avec un lien personnel signé.
 *  3. Chaque partenaire répond sur sa page (/demande-partenaire/) : proposition et prix net.
 *  4. La Maison fixe son prix pour chaque proposition (sa marge) et envoie au client une ou plusieurs
 *     propositions au nom de French Class Prestige (jamais le nom des partenaires).
 *  5. Le client choisit dans Mon espace : la Maison est prévenue, la marge se lit dans Finances.
 *
 * Annuaire : option fcp_concierge_partners. Suivi : enquiry_details.flexible_json.sourcing.
 */
final class ConciergeSourcing
{
    private const OPTION = 'fcp_concierge_partners';
    private const PATH = '/demande-partenaire';

    public const KINDS = [
        'travel'     => 'Agence de voyages',
        'concierge'  => 'Conciergerie',
        'airbnb'     => 'Conciergerie Airbnb · logement',
        'restaurant' => 'Restaurant · réservation de table',
        'events'     => 'Événementiel',
        'vip'        => 'Transport · Van VIP, Sprinter VIP',
        'coach'      => 'Transport · minibus, autocar, groupes',
        'other'      => 'Autre prestataire',
    ];

    /** Partenaires suggérés selon le type de projet. */
    private const SUGGEST = [
        'voyage'       => ['travel', 'concierge'],
        'hebergement'  => ['airbnb', 'travel', 'concierge'],
        'experience'   => ['concierge', 'events', 'travel'],
        'conciergerie' => ['concierge', 'restaurant', 'airbnb'],
        'evenement'    => ['events', 'concierge', 'restaurant'],
    ];

    private const PROJECT = ['voyage' => 'Voyage sur mesure', 'experience' => 'Expérience privée', 'conciergerie' => 'Conciergerie', 'evenement' => 'Événement', 'hebergement' => 'Hébergement'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'serve'], 1);
    }

    /* ---------- Annuaire ---------- */

    /** @return array<int,array<string,mixed>> */
    public static function partners(): array
    {
        $l = get_option(self::OPTION);
        return is_array($l) ? array_values($l) : [];
    }

    /** @param array<string,mixed> $in @return array<int,array<string,mixed>> */
    public static function savePartner(array $in): array
    {
        $t = static fn ($v, int $n) => trim(mb_substr(sanitize_text_field((string) $v), 0, $n));
        $list = self::partners();
        $id = sanitize_key((string) ($in['id'] ?? ''));
        if (!empty($in['delete'])) {
            update_option(self::OPTION, array_values(array_filter($list, static fn ($p) => $p['id'] !== $id)), false);
            return self::partners();
        }
        $p = [
            'id'      => $id !== '' ? $id : 'p' . substr(md5(uniqid('', true)), 0, 10),
            'name'    => $t($in['name'] ?? '', 120),
            'kinds'   => array_values(array_intersect(array_keys(self::KINDS), is_array($in['kinds'] ?? null) ? $in['kinds'] : [])),
            'contact' => $t($in['contact'] ?? '', 80),
            'email'   => sanitize_email((string) ($in['email'] ?? '')),
            'phone'   => $t($in['phone'] ?? '', 24),
            'zone'    => $t($in['zone'] ?? '', 120),
            'atout'   => strtoupper($t($in['atout'] ?? '', 30)), // n° d'immatriculation Atout France (IM…) : obligatoire pour vendre des voyages
            'commission' => max(0, min(50, (float) str_replace(',', '.', (string) ($in['commission'] ?? 0)))), // % reversé à la Maison
            'notes'   => trim(mb_substr(sanitize_textarea_field((string) ($in['notes'] ?? '')), 0, 500)),
        ];
        if ($p['name'] === '' || ($p['email'] === '' && $p['phone'] === '')) {
            throw new \InvalidArgumentException('Indiquez le nom du partenaire et au moins un e-mail ou un téléphone.');
        }
        $found = false;
        foreach ($list as $i => $x) {
            if ($x['id'] === $p['id']) {
                $list[$i] = $p;
                $found = true;
            }
        }
        if (!$found) {
            $list[] = $p;
        }
        update_option(self::OPTION, array_values($list), false);
        return self::partners();
    }

    /**
     * Qui vend ? « maison » : la Maison vend en son nom, avec sa marge, paiement Stripe (conciergerie, tables, expériences).
     * « agency » : l'agence partenaire immatriculée vend et facture le voyage, la Maison perçoit une commission (voyages, hébergements).
     */
    public static function mode(array $row): string
    {
        $m = (string) ($row['details']['flexible_json']['sourcing']['mode'] ?? '');
        return in_array($m, ['maison', 'agency'], true) ? $m : (in_array((string) ($row['subcategory'] ?? ''), ['voyage', 'hebergement'], true) ? 'agency' : 'maison');
    }

    public function setMode(array $row, string $mode): void
    {
        $this->update($row, static function (array $s) use ($mode): array {
            $s['mode'] = $mode === 'agency' ? 'agency' : 'maison';
            return $s;
        });
    }

    /** @return array<string,mixed>|null */
    public static function partner(string $id): ?array
    {
        foreach (self::partners() as $p) {
            if ($p['id'] === $id) {
                return $p;
            }
        }
        return null;
    }

    /** @return string[] */
    public static function suggestedKinds(string $sub, string $range = ''): array
    {
        if ($range !== '') {
            return ['w' => ['vip'], 'p' => ['vip', 'coach'], 'g' => ['coach', 'vip']][$range] ?? ['coach', 'vip'];
        }
        return self::SUGGEST[$sub] ?? ['concierge'];
    }

    /** @param array<string,mixed> $row */
    public static function label(array $row): string
    {
        $v = self::vehicle($row);
        return $v !== '' ? 'Transport sur devis · ' . (['w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => 'Groupe'][$v] ?? '') : (self::PROJECT[(string) ($row['subcategory'] ?? '')] ?? 'Projet sur mesure');
    }

    public const VEHICLES = ['w' => 'Van VIP (Mercedes Classe V aménagée)', 'p' => 'Sprinter VIP', 'g' => 'Groupe : sprinter, minibus ou autocar'];

    /** Demande à confier aux partenaires : projet sur mesure, ou transport sur devis (Van VIP, Sprinter VIP, groupes de 8 et plus). @param array<string,mixed> $row */
    public static function eligible(array $row): bool
    {
        if ((string) ($row['category'] ?? '') === 'private') {
            return true;
        }
        $d = $row['details'] ?? [];
        $range = (string) ($d['flexible_json']['range'] ?? '');
        return (string) ($row['category'] ?? '') === 'mobility' && (isset(self::VEHICLES[$range]) || (int) ($d['passengers'] ?? 0) >= 8);
    }

    /** Véhicule demandé pour un transport sur devis ('' pour un projet). @param array<string,mixed> $row */
    public static function vehicle(array $row): string
    {
        if ((string) ($row['category'] ?? '') === 'private') {
            return '';
        }
        $range = (string) ($row['details']['flexible_json']['range'] ?? '');
        return isset(self::VEHICLES[$range]) ? $range : 'g';
    }

    /* ---------- Brief et suivi ---------- */

    /** Brief anonyme proposé par défaut : jamais le nom, l'e-mail, le téléphone ni les préférences du client. @param array<string,mixed> $row */
    public static function defaultBrief(array $row): string
    {
        $d = $row['details'] ?? [];
        $veh = self::vehicle($row);
        if ($veh !== '') {
            // Transport sur devis : le trajet et le véhicule, jamais l'identité du client ni ses coordonnées.
            $note = trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u', '/\s*\(Demande envoyée depuis Mon espace\.\)\s*/u'], '', (string) ($d['notes'] ?? '')) ?? '');
            $hours = (float) ($d['flexible_json']['hours'] ?? 0);
            return implode("\n", array_filter([
                'Demande de transport sur devis : ' . self::VEHICLES[$veh],
                !empty($d['service_date']) ? 'Date : ' . wp_date('l j F Y', (int) strtotime($d['service_date'] . ' 12:00:00')) . (!empty($d['service_time']) ? ' à ' . substr((string) $d['service_time'], 0, 5) : '') : '',
                $hours > 0 ? 'Mise à disposition : ' . rtrim(rtrim(number_format($hours, 1, ',', ''), '0'), ',') . ' h' : '',
                !empty($d['origin']) ? 'Prise en charge : ' . $d['origin'] : '',
                !empty($d['destination']) ? 'Destination : ' . $d['destination'] : '',
                !empty($d['passengers']) ? 'Passagers : ' . (int) $d['passengers'] : '',
                isset($d['luggage']) && $d['luggage'] !== null ? 'Bagages : ' . (int) $d['luggage'] : '',
                !empty($d['flight_number']) ? 'Arrivée par vol (horaire suivi par la Maison)' : '',
                $note !== '' ? 'Précisions : ' . $note : '',
                'Clientèle haut de gamme, chauffeur en tenue, véhicule récent. Merci de nous adresser votre prix net et vos conditions.',
            ]));
        }
        $notes = trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*\(Demande envoyée depuis Mon espace\.\)\s*/u'], '', (string) ($d['notes'] ?? '')) ?? '');
        $lines = array_filter([
            'Demande : ' . self::label($row),
            !empty($d['destination']) ? 'Destination ou lieu : ' . $d['destination'] : '',
            !empty($d['service_date']) ? 'À partir du : ' . wp_date('j F Y', (int) strtotime($d['service_date'] . ' 12:00:00')) : '',
            !empty($d['passengers']) ? 'Nombre de personnes : ' . (int) $d['passengers'] : '',
            $notes !== '' ? $notes : '',
            'Clientèle haut de gamme. Merci de nous adresser votre meilleure proposition et votre prix net.',
        ]);
        return implode("\n", $lines);
    }

    /** @param array<string,mixed> $flex @return array<string,mixed> */
    public static function view(array $flex): array
    {
        $s = is_array($flex['sourcing'] ?? null) ? $flex['sourcing'] : [];
        $names = [];
        foreach (self::partners() as $p) {
            $names[$p['id']] = $p['name'];
        }
        $sent = array_map(static fn ($x) => $x + ['name' => $names[$x['partner']] ?? 'Partenaire'], is_array($s['sent'] ?? null) ? $s['sent'] : []);
        $quotes = array_map(static fn ($x) => $x + ['name' => $names[$x['partner']] ?? (string) ($x['company'] ?? 'Partenaire')], is_array($s['quotes'] ?? null) ? $s['quotes'] : []);
        return ['brief' => (string) ($s['brief'] ?? ''), 'sent' => $sent, 'quotes' => $quotes, 'offers' => is_array($s['offers'] ?? null) ? $s['offers'] : [], 'pick' => isset($s['pick']) ? (int) $s['pick'] : null,
            'mode' => (string) ($s['mode'] ?? ''), 'commission' => is_array($s['commission'] ?? null) ? $s['commission'] : null];
    }

    /** Ce que voit le client : les propositions de la Maison, sans aucun nom de partenaire. @param array<string,mixed> $flex @param array<int,array<string,mixed>> $payments @return array<string,mixed>|null */
    public static function clientView(array $flex, array $payments = []): ?array
    {
        $s = is_array($flex['sourcing'] ?? null) ? $flex['sourcing'] : [];
        $offers = is_array($s['offers'] ?? null) ? $s['offers'] : [];
        if ($offers === []) {
            return null;
        }
        $paid = false;
        foreach ($payments as $p) {
            $paid = $paid || ($p['status'] ?? '') === 'paid';
        }
        return ['offers' => array_map(static fn ($o) => ['title' => (string) $o['title'], 'text' => (string) $o['text'], 'price' => (float) $o['price'], 'agency' => (string) ($o['agency'] ?? ''), 'atout' => (string) ($o['atout'] ?? '')], $offers),
            'pick' => isset($s['pick']) ? (int) $s['pick'] : null, 'paid' => $paid];
    }

    /** Paiement intégral de la proposition choisie (Stripe Checkout). @param array<string,mixed> $row */
    public function checkout(array $row, string $email): string
    {
        $fresh = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference((string) $row['public_reference']) ?? $row;
        $s = self::view(is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : []);
        $o = $s['pick'] !== null ? ($s['offers'][$s['pick']] ?? null) : null;
        if ($o === null) {
            throw new \InvalidArgumentException('Choisissez d’abord une proposition.');
        }
        if (!empty($o['agency'])) {
            throw new \InvalidArgumentException('Ce voyage se règle auprès de l’agence qui l’organise.');
        }
        foreach (is_array($fresh['payments'] ?? null) ? $fresh['payments'] : [] as $p) {
            if (($p['status'] ?? '') === 'paid') {
                throw new \InvalidArgumentException('Ce projet est déjà réglé.');
            }
        }
        $stripe = new \FCP\Horizon\Data\Providers\Stripe\StripeClient($this->config);
        if (!$stripe->isConfigured()) {
            throw new \RuntimeException('stripe_off');
        }
        $ref = (string) $row['public_reference'];
        $cents = (int) round((float) $o['price'] * 100);
        $payments = new \FCP\Horizon\Data\PaymentRepository(new SupabaseClient($this->config));
        $id = $payments->create([
            'enquiry_id' => (string) $fresh['id'], 'public_reference' => $ref, 'amount_cents' => $cents, 'currency' => 'eur', 'status' => 'pending',
            'customer_email' => $email, 'description' => mb_substr((string) $o['title'], 0, 200), 'pricing' => ['project' => $ref], 'livemode' => $stripe->isLive(),
        ]);
        $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr'));
        $back = home_url($en ? '/en/my-space/' : '/mon-espace/');
        $session = $stripe->createCheckoutSession([
            'locale' => $en ? 'en' : 'fr',
            'reference' => $ref, 'email' => $email, 'amount_cents' => $cents,
            'name' => \FCP\Horizon\Domain\ServiceLabel::text(self::label($row), $en) . ' · ' . mb_substr((string) $o['title'], 0, 120),
            'description' => mb_substr((string) $o['text'], 0, 300) . ($en ? ' · Ref. ' : ' · Réf. ') . $ref,
            'success_url' => $back . '#paiement?ref=' . rawurlencode($ref) . '&etat=ok', 'cancel_url' => $back . '#paiement?ref=' . rawurlencode($ref) . '&etat=annule',
        ]);
        $payments->attachSession($id, $session['id'], $stripe->isLive());
        return (string) $session['url'];
    }

    /**
     * Propositions au client, au nom de la Maison. @param array<string,mixed> $row
     * @param array<int,array<string,mixed>> $offers [{ i (index de la proposition partenaire), title, text, price (prix client TTC) }]
     */
    public function offer(array $row, array $offers): int
    {
        $mode = self::mode($row);
        $clean = [];
        $quotes = self::view(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [])['quotes'];
        foreach ($offers as $o) {
            $i = (int) ($o['i'] ?? -1);
            $price = round((float) ($o['price'] ?? 0), 2);
            $text = trim(mb_substr(sanitize_textarea_field((string) ($o['text'] ?? '')), 0, 3000));
            if (!isset($quotes[$i]) || $price <= 0 || $text === '') {
                continue;
            }
            $item = ['i' => $i, 'title' => trim(mb_substr(sanitize_text_field((string) ($o['title'] ?? '')), 0, 120)) ?: 'Proposition ' . (count($clean) + 1), 'text' => $text, 'price' => $price, 'cost' => (float) $quotes[$i]['price']];
            if ($mode === 'agency') {
                // L'agence vend : le client paie son prix, la Maison perçoit sa commission. Nom et immatriculation de l'agence montrés au client (obligation légale).
                $p = self::partner((string) $quotes[$i]['partner']);
                if ($p === null || ($p['atout'] ?? '') === '') {
                    throw new \InvalidArgumentException('« ' . ($quotes[$i]['name'] ?? 'Ce partenaire') . ' » n’a pas de numéro Atout France dans l’annuaire : impossible de proposer son voyage en mode agence.');
                }
                $pct = isset($o['pct']) && $o['pct'] !== '' ? max(0, min(50, (float) $o['pct'])) : (float) ($p['commission'] ?? 0);
                $item = array_merge($item, ['price' => (float) $quotes[$i]['price'], 'agency' => $p['name'], 'atout' => $p['atout'], 'partner' => $p['id'], 'pct' => $pct, 'commission' => round((float) $quotes[$i]['price'] * $pct / 100, 2)]);
            }
            $clean[] = $item;
        }
        if ($clean === []) {
            throw new \InvalidArgumentException('Indiquez au moins une proposition avec son texte et votre prix client.');
        }
        $en = \FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr'));
        if ($en) {
            // Le client lit sa proposition en anglais, dans l'e-mail comme dans Mon espace.
            $tr = L::translateAll(array_merge(array_column($clean, 'title'), array_column($clean, 'text')));
            foreach ($clean as $k => $o) {
                $clean[$k]['title'] = $tr[trim($o['title'])] ?? preg_replace('/^Proposition (\d+)$/', 'Proposal $1', $o['title']);
                $clean[$k]['text'] = $tr[trim($o['text'])] ?? $o['text'];
            }
        }
        $this->update($row, static function (array $s) use ($clean): array {
            $s['offers'] = $clean;
            unset($s['pick']);
            $s['offered_at'] = gmdate('c');
            return $s;
        });
        $client = new SupabaseClient($this->config);
        $client->update('enquiries', ['id' => 'eq.' . $row['id']], ['status' => 'quote_sent']);
        do_action('fcp_enquiry_status', (string) $row['public_reference'], 'quote_sent');
        $eur = static fn (float $v): string => $en ? '€' . number_format($v, $v == floor($v) ? 0 : 2) : number_format($v, $v == floor($v) ? 0 : 2, ',', ' ') . ' €';
        [$intro, $vat, $by, $end, $subject, $cta] = L::run($en, static fn (): array => [
            count($clean) > 1 ? L::t('La Maison a le plaisir de vous adresser %s propositions pour votre projet.', count($clean)) : L::t('La Maison a le plaisir de vous adresser sa proposition pour votre projet.'),
            L::t('TTC'), L::t('organisé par'), L::t('Choisissez celle qui vous ressemble dans votre espace : la Maison s’occupe de tout.'),
            L::t('Vos propositions sur mesure'), L::t('Voir mes propositions'),
        ]);
        $lines = [$intro, ''];
        foreach ($clean as $o) {
            $lines[] = '<b>' . esc_html($o['title']) . '</b> · ' . esc_html($eur($o['price'])) . ' ' . $vat . (!empty($o['agency']) ? ' · ' . $by . ' ' . esc_html($o['agency']) . ' (' . esc_html($o['atout']) . ')' : '');
            $lines[] = nl2br(esc_html(mb_substr($o['text'], 0, 600)));
            $lines[] = '';
        }
        $lines[] = $end;
        (new ClientJourney($this->config))->notice($row, $subject, $lines, $cta);
        return count($clean);
    }

    /** Le client choisit une proposition (Mon espace). @param array<string,mixed> $row */
    public function pick(array $row, int $i): void
    {
        $s = self::view(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : []);
        $o = $s['offers'][$i] ?? null;
        if ($o === null || $s['pick'] !== null) {
            throw new \InvalidArgumentException('Cette proposition n’est plus disponible.');
        }
        $fresh = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference((string) $row['public_reference']) ?? $row;
        $flex = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
        $flex['sourcing']['pick'] = $i;
        $flex['sourcing']['picked_at'] = gmdate('c');
        $agency = !empty($o['agency']);
        if ($agency) {
            // Mode agence : la Maison ne facture pas le voyage ; son revenu est la commission à percevoir.
            $flex['sourcing']['commission'] = ['pct' => (float) $o['pct'], 'amount' => (float) $o['commission'], 'partner' => (string) $o['partner'], 'state' => 'due'];
            $flex['finance'] = array_merge(is_array($flex['finance'] ?? null) ? $flex['finance'] : [], ['price' => (float) $o['commission'], 'cost' => 0.0]);
        } else {
            // Prix client et coût partenaire : la marge de la Maison apparaît dans Finances.
            $flex['finance'] = array_merge(is_array($flex['finance'] ?? null) ? $flex['finance'] : [], ['price' => (float) $o['price'], 'cost' => (float) $o['cost']]);
        }
        $client = new SupabaseClient($this->config);
        $client->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $flex]);
        $client->update('enquiries', ['id' => 'eq.' . $fresh['id']], ['status' => 'accepted']);
        do_action('fcp_enquiry_status', (string) $row['public_reference'], 'accepted');
        if ($agency) {
            $this->handOver($fresh, $o);
        }
        $partner = 'le partenaire';
        $pid = (string) ($s['quotes'][(int) $o['i']]['partner'] ?? '');
        foreach (self::partners() as $p) {
            if ($p['id'] === $pid) {
                $partner = $p['name'];
            }
        }
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if ($brevo->isConfigured() && $to !== '' && $this->config->get('FCP_MAIL_FROM') !== '') {
                $ref = (string) $row['public_reference'];
                $txt = $agency ? 'Le client a choisi « ' . $o['title'] . ' » (' . $o['agency'] . ') pour la demande ' . $ref . '. L’agence reçoit ses coordonnées pour finaliser la vente. Commission attendue : ' . number_format((float) $o['commission'], 2, ',', ' ') . ' € (' . $o['pct'] . " %).\nConsole : " . home_url('/console/') : 'Le client a choisi « ' . $o['title'] . ' » pour la demande ' . $ref . ' : ' . number_format((float) $o['price'], 2, ',', ' ') . ' € TTC (partenaire : ' . $partner . ', prix net ' . number_format((float) $o['cost'], 2, ',', ' ') . " €).\nConfirmez auprès du partenaire et organisez la suite. Console : " . home_url('/console/');
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Proposition choisie · ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
            }
        } catch (\Throwable $e) {
            Logger::error('Alerte choix client', ['error' => $e->getMessage()]);
        }
    }

    /** Mode agence : l'agence retenue reçoit les coordonnées du client (il a choisi son offre) pour finaliser la vente. @param array<string,mixed> $row @param array<string,mixed> $o */
    private function handOver(array $row, array $o): void
    {
        try {
            $p = self::partner((string) $o['partner']);
            $brevo = new BrevoClient($this->config);
            if ($p === null || $p['email'] === '' || !$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $c = $row['contact'] ?? [];
            $ref = (string) $row['public_reference'];
            $txt = 'Bonjour' . ($p['contact'] !== '' ? ' ' . strtok($p['contact'], ' ') : '') . ",\n\nLe client de la Maison a retenu votre proposition « " . $o['title'] . ' » (' . number_format((float) $o['price'], 2, ',', ' ') . " € TTC).\n\n"
                . 'Client : ' . trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) . "\nE-mail : " . ($c['email'] ?? '') . "\nTéléphone : " . ($c['phone'] ?? '')
                . "\n\nMerci de le contacter pour finaliser la vente et le règlement, en lien avec la Maison. Commission convenue : " . $o['pct'] . ' %, référence ' . $ref . ".\n\nFrench Class Prestige";
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $p['email'], 'Proposition retenue · ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Transmission à l’agence impossible', ['error' => $e->getMessage()]);
        }
    }

    /** Commission perçue (mode agence). @param array<string,mixed> $row */
    public function commissionReceived(array $row): void
    {
        $this->update($row, static function (array $s): array {
            if (is_array($s['commission'] ?? null)) {
                $s['commission']['state'] = 'received';
                $s['commission']['received_at'] = gmdate('c');
            }
            return $s;
        });
    }

    public static function sign(string $ref, string $pid): string
    {
        return substr(hash_hmac('sha256', 'cs|' . $ref . '|' . $pid, DriverController::secret()), 0, 20);
    }

    public static function link(string $ref, string $pid): string
    {
        return home_url(self::PATH . '/?r=' . rawurlencode($ref) . '&p=' . rawurlencode($pid) . '&s=' . self::sign($ref, $pid));
    }

    /**
     * Envoie le brief aux partenaires choisis.
     * @param array<string,mixed> $row
     * @param string[] $ids
     * @return array{sent:int,wa:array<int,array{name:string,url:string}>,errors:string[]}
     */
    public function send(array $row, array $ids, string $brief, string $channel): array
    {
        $brief = trim(mb_substr($brief, 0, 3000));
        if (mb_strlen($brief) < 20) {
            throw new \InvalidArgumentException('Le brief est trop court.');
        }
        $ref = (string) $row['public_reference'];
        $by = [];
        foreach (self::partners() as $p) {
            $by[$p['id']] = $p;
        }
        $out = ['sent' => 0, 'wa' => [], 'errors' => []];
        $log = [];
        $brevo = new BrevoClient($this->config);
        foreach (array_unique($ids) as $id) {
            $p = $by[$id] ?? null;
            if ($p === null) {
                continue;
            }
            $link = self::link($ref, $p['id']);
            $hello = 'Bonjour' . ($p['contact'] !== '' ? ' ' . strtok($p['contact'], ' ') : '') . ',';
            $txt = $hello . "\n\nLa Maison French Class Prestige a une demande pour vous :\n\n" . $brief . "\n\nVotre proposition (texte et prix net) se dépose ici :\n" . $link . "\n\nMerci,\nFrench Class Prestige";
            if ($channel === 'whatsapp' && $p['phone'] !== '') {
                $d = preg_replace('/\D/', '', $p['phone']) ?? '';
                $d = str_starts_with($d, '0') && strlen($d) === 10 ? '33' . substr($d, 1) : $d;
                $out['wa'][] = ['name' => $p['name'], 'url' => 'https://wa.me/' . $d . '?text=' . rawurlencode($txt)];
                $log[] = ['partner' => $p['id'], 'at' => gmdate('c'), 'channel' => 'whatsapp'];
                continue;
            }
            if ($p['email'] === '' || !$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                $out['errors'][] = $p['name'] . ' : pas d’e-mail';
                continue;
            }
            try {
                $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:28px 14px"><div style="max-width:560px;margin:0 auto;background:#fff;border:1px solid #e5dcc8;padding:30px">'
                    . '<p style="font-size:12px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 16px">French Class Prestige · Demande partenaire</p>'
                    . '<p style="font-size:16px;color:#0B1F3A">' . esc_html($hello) . '</p><p style="font-size:16px;color:#0B1F3A">La Maison a une demande pour vous :</p>'
                    . '<div style="border-left:3px solid #C6A15B;padding:6px 14px;margin:14px 0;font-size:15px;line-height:1.6;color:#0B1F3A">' . nl2br(esc_html($brief)) . '</div>'
                    . '<p style="margin:22px 0"><a href="' . esc_url($link) . '" style="display:inline-block;background:#0B1F3A;color:#F6F1E7;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:2px;text-transform:uppercase;padding:14px 24px">Déposer ma proposition</a></p>'
                    . '<p style="font-size:13px;color:#7A5C2B">Merci,<br>La Maison French Class Prestige</p></div></div>';
                $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $p['email'], 'Demande · ' . self::label($row) . ' · ' . $ref, $html, $txt);
                $out['sent']++;
                $log[] = ['partner' => $p['id'], 'at' => gmdate('c'), 'channel' => 'email'];
            } catch (\Throwable $e) {
                Logger::error('Brief partenaire non envoyé', ['error' => $e->getMessage()]);
                $out['errors'][] = $p['name'] . ' : envoi impossible';
            }
        }
        $this->update($row, static function (array $s) use ($brief, $log): array {
            $s['brief'] = $brief;
            $s['sent'] = array_merge(is_array($s['sent'] ?? null) ? $s['sent'] : [], $log);
            return $s;
        });
        return $out;
    }

    /** @param array<string,mixed> $row @param callable(array<string,mixed>):array<string,mixed> $fn */
    private function update(array $row, callable $fn): void
    {
        $fresh = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference((string) $row['public_reference']) ?? $row;
        $flex = is_array($fresh['details']['flexible_json'] ?? null) ? $fresh['details']['flexible_json'] : [];
        $flex['sourcing'] = $fn(is_array($flex['sourcing'] ?? null) ? $flex['sourcing'] : []);
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $fresh['details']['id']], ['flexible_json' => $flex]);
    }

    /* ---------- Page du partenaire ---------- */

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . self::PATH) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        $ref = sanitize_text_field(wp_unslash((string) ($_REQUEST['r'] ?? '')));
        $pid = sanitize_key((string) ($_REQUEST['p'] ?? ''));
        $ok = $ref !== '' && $pid !== '' && hash_equals(self::sign($ref, $pid), sanitize_text_field(wp_unslash((string) ($_REQUEST['s'] ?? ''))));
        $row = null;
        $done = false;
        $err = '';
        if ($ok) {
            try {
                $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
                if ($row !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                    $text = trim(mb_substr(sanitize_textarea_field(wp_unslash((string) ($_POST['text'] ?? ''))), 0, 3000));
                    $price = (float) str_replace([' ', ','], ['', '.'], (string) ($_POST['price'] ?? ''));
                    if (mb_strlen($text) < 10 || $price <= 0) {
                        $err = 'Décrivez votre proposition et indiquez votre prix net.';
                    } else {
                        $q = ['partner' => $pid, 'text' => $text, 'price' => round($price, 2), 'valid' => trim(mb_substr(sanitize_text_field(wp_unslash((string) ($_POST['valid'] ?? ''))), 0, 80)), 'at' => gmdate('c')];
                        $this->update($row, static function (array $s) use ($q): array {
                            $s['quotes'] = array_values(array_filter(is_array($s['quotes'] ?? null) ? $s['quotes'] : [], static fn ($x) => ($x['partner'] ?? '') !== $q['partner'] || !empty($x['locked'])));
                            $s['quotes'][] = $q;
                            return $s;
                        });
                        $this->alert($row, $pid, $q);
                        $done = true;
                    }
                }
            } catch (\Throwable $e) {
                Logger::error('Page partenaire conciergerie', ['error' => $e->getMessage()]);
                $err = 'Service momentanément indisponible. Réessayez.';
            }
        }
        status_header(200);
        echo $this->page($row, $ref, $pid, $done, $err);
        exit;
    }

    /** @param array<string,mixed> $row @param array<string,mixed> $q */
    private function alert(array $row, string $pid, array $q): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $name = 'Un partenaire';
            foreach (self::partners() as $p) {
                if ($p['id'] === $pid) {
                    $name = $p['name'];
                }
            }
            $ref = (string) $row['public_reference'];
            $txt = $name . ' a répondu à la demande ' . $ref . ' : ' . number_format((float) $q['price'], 2, ',', ' ') . " € net.\n\n" . $q['text'] . "\n\nComparez et retenez une proposition dans la Console, onglet Conciergerie : " . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Proposition reçue · ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte proposition partenaire', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed>|null $row */
    private function page(?array $row, string $ref, string $pid, bool $done, string $err): string
    {
        $head = '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Demande partenaire · French Class Prestige</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>body{margin:0;background:#0B1F3A;color:#F6F1E7;font:16px/1.55 Jost,system-ui,sans-serif}main{max-width:560px;margin:0 auto;padding:30px 20px 56px}'
            . '.k{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#C6A15B}h1{font:500 32px/1.15 "Cormorant Garamond",Georgia,serif;margin:10px 0 16px}'
            . '.c{background:#F6F1E7;color:#0B1F3A;border-radius:10px;padding:18px;margin-bottom:18px;white-space:pre-line}label{display:block;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#C6A15B;margin:14px 0 4px}'
            . 'input,textarea{width:100%;box-sizing:border-box;padding:12px;border-radius:6px;border:1px solid #31476a;background:#13294a;color:#fff;font:16px Jost}textarea{min-height:140px}'
            . 'button{width:100%;margin-top:20px;padding:15px;border:0;border-radius:6px;background:#C6A15B;color:#0B1F3A;font:500 14px Jost;letter-spacing:.16em;text-transform:uppercase}'
            . '.msg{margin-top:16px;padding:14px;border-radius:8px;background:#13294a}.err{background:#4a1f1f}.note{font-size:13px;color:rgba(246,241,231,.7);margin-top:18px}</style></head><body><main><span class="k">French Class Prestige · Demande partenaire</span>';
        $foot = '</main></body></html>';
        if ($row === null) {
            return $head . '<h1>Lien indisponible</h1><p>Ce lien n’est pas valide. Contactez la Maison : +33 6 56 89 86 11.</p>' . $foot;
        }
        $v = self::view(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : []);
        if (in_array((string) $row['status'], ['accepted', 'mission', 'closed', 'rejected', 'expired'], true) || $v['pick'] !== null) {
            return $head . '<h1>Demande attribuée</h1><p>Merci pour votre réactivité. Cette demande a été confiée. À très vite pour la prochaine.</p>' . $foot;
        }
        $mine = null;
        foreach ($v['quotes'] as $q) {
            if ($q['partner'] === $pid) {
                $mine = $q;
            }
        }
        $h = $head . '<h1>' . esc_htmlself::label($row) . '</h1><div class="c">' . esc_html($v['brief'] !== '' ? $v['brief'] : self::defaultBrief($row)) . '</div>';
        if ($done) {
            return $h . '<div class="msg">Merci, votre proposition est bien reçue. La Maison revient vers vous rapidement.</div>' . $foot;
        }
        $h .= ($err !== '' ? '<div class="msg err">' . esc_html($err) . '</div>' : '') . ($mine ? '<div class="msg">Votre proposition est reçue. Vous pouvez la modifier ci-dessous.</div>' : '')
            . '<form method="post" action="' . esc_url(self::link($ref, $pid)) . '"><label>Votre proposition<textarea name="text" required placeholder="Programme, hébergement, prestations incluses, conditions…">' . esc_textarea((string) ($mine['text'] ?? '')) . '</textarea></label>'
            . '<label>' . (self::mode($row) === 'agency' ? 'Votre prix de vente TTC au client (€), commission de la Maison incluse' : 'Votre prix net pour la Maison (€ TTC)') . '<input name="price" inputmode="decimal" required value="' . esc_attr(isset($mine['price']) ? (string) $mine['price'] : '') . '"></label>'
            . '<label>Validité de l’offre (facultatif)<input name="valid" value="' . esc_attr((string) ($mine['valid'] ?? '')) . '" placeholder="Ex. 48 heures, jusqu’au 10 décembre"></label>'
            . '<button>Envoyer ma proposition</button></form><p class="note">Les coordonnées du client restent confidentielles : la Maison reste votre seule interlocutrice.</p>';
        return $h . $foot;
    }
}
