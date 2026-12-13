<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\ClientProfile;
use FCP\Horizon\Domain\Pricing\Negotiated;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Suppression d'un compte client (à sa demande depuis Mon espace, ou par la Maison depuis la Console).
 *
 * Supprimé ou effacé : identité et coordonnées, préférences, dates importantes, accès à Mon espace, rattachements
 * aux comptes société, fiche interne de la Maison (statut, attentions, note, étiquettes), lien d'invitation,
 * messages échangés avec le chauffeur, coordonnées des passagers.
 * Conservé, sans nom, e-mail ni téléphone : les courses et paiements passés, que la loi impose de garder dix ans
 * pour la comptabilité (article L123-22 du Code de commerce).
 * Refusé tant qu'une course à venir est en cours : il faut l'annuler d'abord.
 */
final class AccountEraser
{
    private const OPEN = ['new', 'qualified', 'quote_sent', 'accepted', 'mission'];

    public function __construct(private Config $config)
    {
    }

    /** Compte supprimé : la fiche reste pour la comptabilité, mais ne s'affiche plus nulle part. @param array<string,mixed> $c */
    public static function isErased(array $c): bool
    {
        $id = (string) ($c['id'] ?? '');
        if ($id !== '' && get_option('fcp_erased_' . md5($id)) !== false) {
            return true;
        }
        return ($c['first_name'] ?? '') === 'Compte' && ($c['last_name'] ?? '') === 'supprimé' && (string) ($c['email'] ?? '') === '' && (string) ($c['phone'] ?? '') === '';
    }

    /** @param array<int,array<string,mixed>> $rows @return array<int,array<string,mixed>> */
    public static function withoutErased(array $rows): array
    {
        return array_values(array_filter($rows, static fn ($c): bool => !is_array($c) || !self::isErased($c)));
    }

    /** Nombre de courses à venir encore ouvertes pour ce client. */
    public function upcoming(string $contactId): int
    {
        $db = new SupabaseClient($this->config);
        $rows = $db->select('enquiries', [
            'select' => 'id,status,details:enquiry_details!inner(service_date)',
            'contact_id' => 'eq.' . $contactId,
            'status' => 'in.(' . implode(',', self::OPEN) . ')',
            'details.service_date' => 'gte.' . wp_date('Y-m-d'),
            'limit' => '50',
        ]);
        return count($rows);
    }

    /** @return array{ok:bool,message?:string,upcoming?:int} */
    public function erase(string $contactId, string $by): array
    {
        if (!preg_match('/^[0-9a-f-]{36}$/', $contactId)) {
            return ['ok' => false, 'message' => 'Compte introuvable.'];
        }
        $db = new SupabaseClient($this->config);
        $n = $this->upcoming($contactId);
        if ($n > 0) {
            return ['ok' => false, 'upcoming' => $n, 'message' => $n . ' course' . ($n > 1 ? 's' : '') . ' à venir : annulez-la' . ($n > 1 ? 's' : '') . ' d’abord, puis supprimez le compte.'];
        }
        // 1. Courses passées : on garde ce que la comptabilité exige, on retire tout ce qui identifie la personne.
        $enq = $db->select('enquiries', ['select' => 'id,details:enquiry_details(id,flexible_json)', 'contact_id' => 'eq.' . $contactId, 'limit' => '2000']);
        $ids = [];
        foreach ($enq as $e) {
            $ids[] = (string) $e['id'];
            $ds = $e['details'] ?? [];
            $ds = is_array($ds) && !array_is_list($ds) ? [$ds] : (is_array($ds) ? $ds : []);
            foreach ($ds as $d) {
                if (!is_array($d) || empty($d['id'])) {
                    continue;
                }
                $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
                foreach (['passenger', 'chat', 'notify', 'arrival', 'review', 'prefs', 'traveller'] as $k) {
                    unset($flex[$k]);
                }
                $db->update('enquiry_details', ['id' => 'eq.' . $d['id']], ['notes' => null, 'flexible_json' => (object) $flex]);
            }
        }
        foreach (array_chunk($ids, 80) as $chunk) {
            $in = 'in.(' . implode(',', $chunk) . ')';
            $db->update('payments', ['enquiry_id' => $in], ['customer_email' => null]);
            $db->update('communications', ['enquiry_id' => $in], ['recipient' => null]);
        }
        // Courses réservées pour d'autres : la personne n'apparaît plus comme « réservée par ».
        $db->update('enquiries', ['booked_by_contact_id' => 'eq.' . $contactId], ['booked_by_contact_id' => null]);
        // 2. Accès et rattachements.
        $db->delete('portal_login_tokens', ['contact_id' => 'eq.' . $contactId]);
        $db->delete('member_delegations', ['executive_contact_id' => 'eq.' . $contactId]);
        $db->delete('account_members', ['contact_id' => 'eq.' . $contactId]);
        // 3. Identité : la fiche reste (les courses passées y sont rattachées), vidée de toute donnée personnelle.
        $db->update('contacts', ['id' => 'eq.' . $contactId], [
            'first_name' => 'Compte', 'last_name' => 'supprimé', 'email' => null, 'phone' => null,
            'portal_preferences' => (object) [], 'important_dates' => [], 'consent_marketing' => false, 'consent_marketing_at' => null,
            'client_tier' => 'standard', 'preferences_updated_at' => null,
        ]);
        // 4. Ce que WordPress garde pour ce client.
        $m = md5($contactId);
        foreach (['fcp_ref_' . $m, 'fcp_refby_' . $m, 'fcp_welcome_' . $m, 'fcp_wallet_' . $m, 'fcp_stripe_cus_l_' . $m, 'fcp_stripe_cus_t_' . $m, 'fcp_cards_' . $m, 'fcp_inv_' . $m, ClientProfile::key('c', $contactId)] as $k) {
            delete_option($k);
        }
        foreach (['fcp_rcode_' . md5($contactId . '|'), 'fcp_rcode_' . $m] as $k) {
            $code = (string) get_option($k, '');
            if ($code !== '') {
                delete_option('fcp_rcodeinv_' . $code);
                delete_option('fcp_refs_' . $code);
            }
            delete_option($k);
        }
        $neg = get_option(Negotiated::OPTION);
        if (is_array($neg) && isset($neg['c:' . $contactId])) {
            unset($neg['c:' . $contactId]);
            update_option(Negotiated::OPTION, $neg, false);
        }
        update_option('fcp_erased_' . $m, ['at' => gmdate('c'), 'by' => $by], false); // trace sans donnée personnelle
        // Classeur : factures, bons et contrats restent le temps légal ; la fin de relation fait courir les durées.
        try {
            $v = new Vault($this->config);
            if ($v->ready()) {
                $v->endRelation('client', $contactId, wp_date('Y-m-d'), 'suppression du compte (' . $by . ')');
            }
        } catch (\Throwable $e) {
            Logger::error('Classeur : fin de relation client non inscrite', ['error' => $e->getMessage()]);
        }
        Logger::info('Compte client supprimé', ['contact' => $contactId, 'by' => $by]);
        return ['ok' => true];
    }
}
