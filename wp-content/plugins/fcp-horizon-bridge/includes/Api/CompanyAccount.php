<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\EmailLayout;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Demande d'ouverture de compte entreprise (page Corporate, audit P1).
 *
 *   POST /wp-json/fcp/v1/company-account
 *
 * Crée (ou retrouve) la fiche du contact en « entreprise » dans la Console › Clients, garde la demande
 * complète (société, fonction, volume, facturation, message) dans la liste des demandes de compte,
 * prévient la Maison par e-mail et accuse réception au demandeur. Aucune remise ni condition n'est
 * promise : les conditions sont convenues ensuite, au cas par cas (décision du 6 décembre 2026).
 */
final class CompanyAccount
{
    private const NS = 'fcp/v1';
    public const OPTION = 'fcp_company_requests';
    private const VOLUMES = ['1-5', '6-20', '21-50', '50+', 'unknown'];

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            register_rest_route(self::NS, '/company-account', ['methods' => 'POST', 'callback' => [$this, 'create'], 'permission_callback' => '__return_true']);
        });
    }

    public function create(WP_REST_Request $req): WP_REST_Response
    {
        $p = $req->get_json_params();
        if (!is_array($p)) {
            $p = $req->get_body_params();
        }
        if (trim((string) ($p['company_website'] ?? '')) !== '') {
            return $this->out(['ok' => false, 'message' => 'Requête rejetée.'], 400);
        }
        if (!wp_verify_nonce((string) ($p['_fcp_nonce'] ?? ''), 'fcp_enquiry')) {
            return $this->out(['ok' => false, 'message' => 'Jeton de sécurité expiré : rechargez la page.'], 403);
        }
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!(new RateLimiter(3))->allow('company|' . $ip)) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes : patientez une minute.'], 429);
        }
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) ($p[$k] ?? '')), 0, $n));
        $en = ($p['lang'] ?? '') === 'en';
        $d = [
            'company' => $t('company', 120),
            'first'   => $t('first', 60),
            'last'    => $t('last', 60),
            'role'    => $t('role', 80),
            'email'   => strtolower(sanitize_email((string) ($p['email'] ?? ''))),
            'phone'   => $t('phone', 24),
            'volume'  => in_array($p['volume'] ?? '', self::VOLUMES, true) ? (string) $p['volume'] : 'unknown',
            'billing' => ($p['billing'] ?? '') === 'ride' ? 'ride' : 'monthly',
            'message' => trim(mb_substr(sanitize_textarea_field((string) ($p['message'] ?? '')), 0, 1500)),
            'lang'    => $en ? 'en' : 'fr',
        ];
        $err = [];
        if (mb_strlen($d['company']) < 2) {
            $err[] = $en ? 'Enter your company name.' : 'Indiquez le nom de votre société.';
        }
        if (mb_strlen($d['first']) < 2 || mb_strlen($d['last']) < 2) {
            $err[] = $en ? 'Enter your first and last name.' : 'Indiquez votre prénom et votre nom.';
        }
        if (!is_email($d['email'])) {
            $err[] = $en ? 'Enter a valid business e-mail.' : 'Indiquez une adresse e-mail valide.';
        }
        $digits = preg_replace('/\D/', '', $d['phone']) ?? '';
        if (strlen($digits) < 8) {
            $err[] = $en ? 'Enter a phone number.' : 'Indiquez un numéro de téléphone.';
        }
        if (empty($p['consent'])) {
            $err[] = $en ? 'Please accept the processing of your request.' : 'Merci d’accepter le traitement de votre demande.';
        }
        if ($err !== []) {
            return $this->out(['ok' => false, 'message' => implode(' ', $err)], 422);
        }
        $phone = (str_starts_with($d['phone'], '+') ? '+' : '') . $digits;

        $contact = '';
        $org = '';
        try {
            $db = new SupabaseClient($this->config);
            $contact = (new ContactRepository($db))->matchOrCreate([
                'type' => 'company', 'first_name' => $d['first'], 'last_name' => $d['last'], 'email' => $d['email'], 'phone' => $phone,
                'preferred_language' => $d['lang'], 'preferred_channel' => 'email', 'client_tier' => 'standard',
            ], false);
            $org = $this->pendingAccount($db, $contact, $d);
        } catch (\Throwable $e) {
            // La demande est gardée et la Maison prévenue même si le compte n'a pas pu être préparé.
            Logger::error('Compte entreprise : compte non préparé', ['error' => $e->getMessage()]);
        }

        $list = get_option(self::OPTION, []);
        $list = is_array($list) ? $list : [];
        array_unshift($list, $d + ['contact' => $contact, 'org' => $org, 'at' => gmdate('c'), 'status' => 'new']);
        update_option(self::OPTION, array_slice($list, 0, 200), false);
        Logger::info('Demande de compte entreprise', ['contact' => $contact, 'company' => $d['company']]);

        $this->mail($d, $contact, $org);
        return $this->out(['ok' => true, 'message' => $en
            ? 'Thank you. The Maison will contact you within 2 hours, from 7 am to 9 pm, to set up your account.'
            : 'Merci. La Maison vous contacte sous 2 heures, de 7 h à 21 h, pour ouvrir votre compte.'], 200);
    }

    private function mail(array $d, string $contact, string $org): void
    {
        try {
            $brevo = new BrevoClient($this->config);
            $from = $this->config->get('FCP_MAIL_FROM');
            if (!$brevo->isConfigured() || $from === '') {
                return;
            }
            $vol = ['1-5' => '1 à 5 trajets par mois', '6-20' => '6 à 20 trajets par mois', '21-50' => '21 à 50 trajets par mois', '50+' => 'plus de 50 trajets par mois', 'unknown' => 'à préciser'][$d['volume']];
            $lines = [
                'Société : ' . $d['company'],
                'Contact : ' . $d['first'] . ' ' . $d['last'] . ($d['role'] !== '' ? ' (' . $d['role'] . ')' : ''),
                'E-mail : ' . $d['email'],
                'Téléphone : ' . $d['phone'],
                'Volume estimé : ' . $vol,
                'Facturation souhaitée : ' . ($d['billing'] === 'ride' ? 'à chaque trajet' : 'mensuelle'),
                'Langue : ' . ($d['lang'] === 'en' ? 'anglais' : 'français'),
            ];
            if ($d['message'] !== '') {
                $lines[] = '';
                $lines[] = $d['message'];
            }
            $lines[] = '';
            $lines[] = $org !== ''
                ? 'Le compte attend votre validation en tête de la Console › Clients › Comptes. Un clic sur « Valider ce compte entreprise » ouvre l’accès et envoie la lettre de bienvenue : ' . home_url('/console/')
                : 'Le compte n’a pas pu être préparé automatiquement : créez-le dans la Console › Clients › Comptes : ' . home_url('/console/');
            $txt = implode("\n", $lines);
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            if ($to !== '') {
                $brevo->sendEmail($from, 'Console FCP', $to, 'Demande de compte entreprise · ' . $d['company'], '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
            }
            $en = $d['lang'] === 'en';
            $hello = ($en ? 'Dear ' : 'Bonjour ') . $d['first'] . ',';
            $body = $en
                ? 'Thank you for your interest in a corporate account with French Class Prestige. Your request for ' . $d['company'] . ' is in good hands: the Maison will contact you within 2 hours, from 7 am to 9 pm (Paris time), to agree on how you book, how you are invoiced and who your dedicated contact will be.'
                : 'Merci de votre intérêt pour un compte entreprise French Class Prestige. Votre demande pour ' . $d['company'] . ' est entre de bonnes mains : la Maison vous contacte sous 2 heures, de 7 h à 21 h, pour convenir avec vous des modalités de réservation, de la facturation et de votre interlocuteur dédié.';
            $inner = '<p style="margin:0 0 14px;font-size:16px">' . esc_html($hello) . '</p><p style="margin:0 0 14px;font-size:15px;line-height:1.6">' . esc_html($body) . '</p>'
                . '<p style="margin:0;font-size:15px;line-height:1.6">' . ($en ? 'In the meantime, you can reach us on WhatsApp at +33 6 56 89 86 11.' : 'D’ici là, vous pouvez nous joindre sur WhatsApp au +33 6 56 89 86 11.') . '</p>';
            $brevo->sendEmail($from, 'French Class Prestige', $d['email'], $en ? 'Your corporate account request' : 'Votre demande de compte entreprise', EmailLayout::wrap($inner, $en ? 'Corporate' : 'Corporate', $d['lang']), $hello . "\n\n" . $body);
        } catch (\Throwable $e) {
            Logger::error('Compte entreprise : e-mail non envoyé', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Compte « en attente de validation », comme une inscription depuis Mon espace : réglé par carte tant que
     * le gérant n'a pas choisi la facture mensuelle, le demandeur en est l'administrateur. Aucune invitation
     * ne part avant la validation : la lettre de bienvenue est envoyée au moment où le gérant valide.
     * Jamais rattaché à un compte existant du même nom : quelqu'un pourrait se dire d'une société qui n'est pas la sienne.
     */
    private function pendingAccount(SupabaseClient $db, string $contact, array $d): string
    {
        if ($contact === '') {
            return '';
        }
        $mine = $db->select('account_members', ['contact_id' => 'eq.' . $contact, 'role' => 'eq.admin', 'select' => 'organization:organizations(id,name,status)', 'limit' => '20']);
        foreach ($mine as $m) {
            $o = is_array($m['organization'] ?? null) ? $m['organization'] : [];
            if (($o['status'] ?? '') === 'pending' && mb_strtolower((string) ($o['name'] ?? '')) === mb_strtolower($d['company'])) {
                return (string) $o['id'];
            }
        }
        $trips = ['1-5' => '<5', '6-20' => '5-20', '21-50' => '20-50', '50+' => '50+'][$d['volume']] ?? '';
        $profile = ['signup_at' => gmdate('c'), 'source' => 'corporate_form', 'billing_wish' => $d['billing'], 'request' => $d['message']];
        if ($trips !== '') {
            $profile['trips'] = $trips;
        }
        $o = $db->insert('organizations', ['name' => $d['company'], 'kind' => 'company', 'status' => 'pending', 'profile' => $profile]);
        $id = (string) ($o['id'] ?? '');
        if ($id === '') {
            return '';
        }
        \FCP\Horizon\Domain\Pricing\Negotiated::saveBilling($id, 'card');
        $db->insert('account_members', ['organization_id' => $id, 'contact_id' => $contact, 'role' => 'admin', 'job_title' => $d['role'] !== '' ? $d['role'] : null,
            'status' => 'active', 'can_see_prices' => true, 'can_see_invoices' => true]);
        return $id;
    }

    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
