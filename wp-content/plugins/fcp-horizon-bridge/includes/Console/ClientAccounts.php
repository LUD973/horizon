<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\ContactRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\ClientTier;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Onglet Clients de la Console : rechercher un client, créer son compte à sa place
 * (sans qu'il s'inscrive), lui envoyer son invitation à Mon espace.
 *
 * Le client n'a pas de mot de passe : l'invitation l'envoie sur Mon espace, où il saisit son e-mail
 * et reçoit un code. Une adresse déjà connue n'est jamais écrasée : la Console l'indique simplement.
 */
final class ClientAccounts
{
    private const NS = 'fcp/v1';
    public const VIEW = 'fcp_view_clients';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', function (): void {
            $view = static fn (): bool => current_user_can(Roles::MANAGE) || current_user_can(self::VIEW);
            $create = static fn (): bool => current_user_can(Roles::MANAGE) || (current_user_can(self::VIEW) && current_user_can(Roles::CREATE));
            register_rest_route(self::NS, '/console/clients', ['methods' => 'GET', 'callback' => [$this, 'list'], 'permission_callback' => $view]);
            register_rest_route(self::NS, '/console/clients', ['methods' => 'POST', 'callback' => [$this, 'create'], 'permission_callback' => $create]);
            register_rest_route(self::NS, '/console/clients/status', ['methods' => 'POST', 'callback' => [$this, 'status'], 'permission_callback' => $create]);
            register_rest_route(self::NS, '/console/clients/invite', ['methods' => 'POST', 'callback' => [$this, 'invite'], 'permission_callback' => $create]);
        });
    }

    public function list(WP_REST_Request $req): WP_REST_Response
    {
        $q = trim(mb_substr(sanitize_text_field((string) $req->get_param('q')), 0, 60));
        $params = [
            'select' => 'id,type,client_tier,first_name,last_name,email,phone,preferred_language,created_at,portal_preferences',
            'order'  => 'created_at.desc',
            'limit'  => '60',
        ];
        if ($q !== '') {
            $like = '*' . str_replace(['*', ',', '(', ')'], '', $q) . '*';
            $digits = preg_replace('/\D/', '', $q) ?? '';
            $or = ['first_name.ilike.' . $like, 'last_name.ilike.' . $like, 'email.ilike.' . $like];
            if (strlen($digits) >= 4) {
                $or[] = 'phone.ilike.*' . substr($digits, -8) . '*';
            }
            $params['or'] = '(' . implode(',', $or) . ')';
        }
        try {
            $rows = (new SupabaseClient($this->config))->select('contacts', $params);
        } catch (\Throwable $e) {
            Logger::error('Clients illisibles', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Liste des clients indisponible.'], 503);
        }
        $out = array_map(static fn (array $c): array => [
            'id'      => (string) $c['id'],
            'type'    => ClientTier::type($c['type'] ?? null),
            'tier'    => ClientTier::tier($c['client_tier'] ?? null),
            'first'   => (string) ($c['first_name'] ?? ''),
            'last'    => (string) ($c['last_name'] ?? ''),
            'email'   => (string) ($c['email'] ?? ''),
            'phone'   => (string) ($c['phone'] ?? ''),
            'lang'    => (string) ($c['preferred_language'] ?? 'fr'),
            'since'   => !empty($c['created_at']) ? wp_date('j M Y', (int) strtotime((string) $c['created_at'])) : '',
            'invited' => (string) get_option('fcp_inv_' . md5((string) $c['id']), ''),
            'prefs'   => is_array($c['portal_preferences'] ?? null) && $c['portal_preferences'] !== [],
        ], $rows);
        $tiers = [];
        foreach (ClientTier::TIERS as $k => [$label, , $mgr]) {
            $tiers[] = ['id' => $k, 'label' => $label, 'manager' => $mgr];
        }
        return $this->out(['ok' => true, 'items' => $out, 'tiers' => $tiers, 'manager' => current_user_can(Roles::MANAGE)], 200);
    }

    public function create(WP_REST_Request $req): WP_REST_Response
    {
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $req->get_param($k)), 0, $n));
        $first = $t('first', 60);
        $last = $t('last', 60);
        $email = strtolower(sanitize_email((string) $req->get_param('email')));
        $raw = $t('phone', 24);
        $phone = (str_starts_with($raw, '+') ? '+' : '') . (preg_replace('/\D/', '', $raw) ?? '');
        $lang = (string) $req->get_param('lang') === 'en' ? 'en' : 'fr';
        $type = (string) $req->get_param('type') === 'company' ? 'company' : 'individual';
        $tier = ClientTier::tier($req->get_param('tier'));
        if (!ClientTier::canSet($tier, current_user_can(Roles::MANAGE))) {
            $tier = 'standard';
        }
        if (mb_strlen($first) < 2 || $last === '') {
            return $this->out(['ok' => false, 'message' => 'Indiquez le prénom et le nom du client.'], 422);
        }
        if (!is_email($email)) {
            return $this->out(['ok' => false, 'message' => 'Une adresse e-mail valide est nécessaire : c’est son identifiant pour Mon espace.'], 422);
        }
        if (strlen(preg_replace('/\D/', '', $phone) ?? '') < 9) {
            return $this->out(['ok' => false, 'message' => 'Indiquez un numéro de téléphone joignable.'], 422);
        }
        try {
            $client = new SupabaseClient($this->config);
            $existing = $client->select('contacts', ['email' => 'ilike.' . addcslashes($email, '\\%_*'), 'select' => 'id,first_name,last_name', 'limit' => '1']);
            $exists = isset($existing[0]['id']);
            $id = $exists ? (string) $existing[0]['id'] : (new ContactRepository($client))->matchOrCreate([
                'type' => $type, 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'phone' => $phone,
                'preferred_language' => $lang, 'preferred_channel' => 'whatsapp', 'client_tier' => $tier,
            ], false);
        } catch (\Throwable $e) {
            Logger::error('Création client impossible', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le compte n’a pas pu être créé. Réessayez.'], 503);
        }
        $sent = false;
        if ($req->get_param('invite')) {
            $sent = $this->sendInvite($id, $email, $exists ? (string) ($existing[0]['first_name'] ?? $first) : $first, $lang);
        }
        Logger::info('Compte client créé depuis la Console', ['contact' => $id, 'by' => get_current_user_id(), 'existing' => $exists]);
        return $this->out([
            'ok'      => true,
            'id'      => $id,
            'exists'  => $exists,
            'sent'    => $sent,
            'message' => $exists ? 'Ce client existait déjà (même e-mail) : sa fiche est conservée telle quelle.' : '',
        ], 200);
    }

    /** Particulier ou entreprise, et rang (habitué, VIP ; Silver, Gold, Black réservés au gérant). */
    public function status(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id)) {
            return $this->out(['ok' => false, 'message' => 'Client introuvable.'], 404);
        }
        $patch = [];
        if ($req->has_param('type')) {
            $patch['type'] = ClientTier::type($req->get_param('type'));
        }
        if ($req->has_param('tier')) {
            $tier = (string) $req->get_param('tier');
            if (!ClientTier::canSet($tier, current_user_can(Roles::MANAGE))) {
                return $this->out(['ok' => false, 'message' => 'Les statuts du membership sont attribués par le gérant.'], 403);
            }
            $patch['client_tier'] = $tier;
        }
        if ($patch === []) {
            return $this->out(['ok' => false, 'message' => 'Rien à modifier.'], 422);
        }
        try {
            (new SupabaseClient($this->config))->update('contacts', ['id' => 'eq.' . $id], $patch);
        } catch (\Throwable $e) {
            Logger::error('Statut client non enregistré', ['error' => $e->getMessage()]);
            return $this->out(['ok' => false, 'message' => 'Le statut n’a pas pu être enregistré.'], 503);
        }
        Logger::info('Statut client modifié', ['contact' => $id, 'by' => get_current_user_id()] + $patch);
        return $this->out(['ok' => true], 200);
    }

    public function invite(WP_REST_Request $req): WP_REST_Response
    {
        $id = (string) $req->get_param('id');
        if (!preg_match('/^[0-9a-f-]{36}$/', $id)) {
            return $this->out(['ok' => false, 'message' => 'Client introuvable.'], 404);
        }
        $rows = (new SupabaseClient($this->config))->select('contacts', ['id' => 'eq.' . $id, 'select' => 'id,first_name,email,preferred_language', 'limit' => '1']);
        $c = $rows[0] ?? null;
        if ($c === null || !is_email((string) ($c['email'] ?? ''))) {
            return $this->out(['ok' => false, 'message' => 'Ce client n’a pas d’adresse e-mail.'], 422);
        }
        $ok = $this->sendInvite($id, (string) $c['email'], (string) ($c['first_name'] ?? ''), (string) ($c['preferred_language'] ?? 'fr'));
        return $this->out(['ok' => $ok, 'message' => $ok ? '' : 'L’invitation n’est pas partie : vérifiez la configuration des e-mails (Brevo).'], $ok ? 200 : 503);
    }

    /** Invitation : sans lien à durée limitée, le client se connecte quand il veut avec un code. */
    private function sendInvite(string $id, string $email, string $first, string $lang): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $en = $lang === 'en';
            $url = home_url($en ? '/en/my-space/' : '/mon-espace/');
            $hello = $first !== '' ? ($en ? 'Dear ' : 'Bonjour ') . esc_html($first) . ',' : ($en ? 'Hello,' : 'Bonjour,');
            $body = $en
                ? 'Your personal space at French Class Prestige is ready. Book your journeys, follow your chauffeur live, find your receipts and tell us your preferences on board.'
                : 'Votre espace personnel French Class Prestige est prêt. Vous pourrez y réserver vos trajets, suivre votre chauffeur en direct, retrouver vos reçus et nous indiquer vos préférences à bord.';
            $how = $en
                ? 'No password: open your space, enter this e-mail address, and you will receive a 6-digit code.'
                : 'Sans mot de passe : ouvrez votre espace, saisissez cette adresse e-mail, et vous recevrez un code à 6 chiffres.';
            $btn = $en ? 'Open my space' : 'Ouvrir mon espace';
            $html = '<div style="font-family:Georgia,serif;background:#F6F1E7;padding:32px 16px"><div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5dcc8;padding:32px">'
                . '<p style="font-size:13px;letter-spacing:3px;text-transform:uppercase;color:#7A5C2B;margin:0 0 16px">French Class Prestige</p>'
                . '<p style="font-size:18px;color:#0B1F3A">' . $hello . '</p>'
                . '<p style="font-size:16px;color:#0B1F3A;line-height:1.6">' . esc_html($body) . '</p>'
                . '<p style="font-size:15px;color:#0B1F3A;line-height:1.6">' . esc_html($how) . '</p>'
                . '<p style="margin:28px 0"><a href="' . esc_url($url) . '" style="display:inline-block;background:#C6A15B;color:#0B1F3A;text-decoration:none;font-family:Helvetica,Arial,sans-serif;font-size:13px;letter-spacing:2px;text-transform:uppercase;padding:14px 26px">' . esc_html($btn) . '</a></p>'
                . '<p style="font-size:13px;color:#555;line-height:1.6">' . ($en ? 'On your phone, you can then add it to your home screen, like an app.' : 'Sur votre téléphone, vous pourrez ensuite l’ajouter à l’écran d’accueil, comme une application.') . '</p>'
                . '</div></div>';
            $text = ($first !== '' ? ($en ? 'Dear ' : 'Bonjour ') . $first . ",\n\n" : '') . $body . "\n\n" . $how . "\n" . $url;
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $email,
                $en ? 'Your French Class Prestige space is ready' : 'Votre espace French Class Prestige est prêt', $html, $text);
            update_option('fcp_inv_' . md5($id), wp_date('j M Y'), false);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Invitation client non envoyée', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
