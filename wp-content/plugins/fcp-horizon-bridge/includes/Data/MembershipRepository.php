<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

/**
 * Accès aux tables Membership (migration 009). Clé service_role uniquement.
 * Les droits ne sont JAMAIS modifiés ici directement : uniquement par les fonctions SQL
 * atomiques (membership_reserve, membership_settle, membership_grant, membership_adjust).
 */
final class MembershipRepository
{
    private const LIVE = 'in.(pending,active,suspended)';
    private const PLAN = 'plan:membership_plans(id,code,segment,rank,name,finish,status)';
    private const VERSION = 'version:membership_plan_versions(id,version,status,price_cents,price_basis,billing_period,joining_fee_cents,commitment_months,terms)';

    public function __construct(private SupabaseGateway $db)
    {
    }

    /* ---------- Réglages ---------- */

    /** @return array<string,mixed> */
    public function settings(): array
    {
        $r = $this->db->select('membership_settings', ['key' => 'eq.program', 'select' => 'value', 'limit' => '1']);
        return is_array($r[0]['value'] ?? null) ? $r[0]['value'] : [];
    }

    /** @param array<string,mixed> $value */
    public function saveSettings(array $value, string $actor): void
    {
        $this->db->update('membership_settings', ['key' => 'eq.program'], ['value' => $value, 'updated_at' => gmdate('c'), 'updated_by' => $actor]);
    }

    public function flag(): bool
    {
        $r = $this->db->select('feature_flags', ['name' => 'eq.membership_enabled', 'select' => 'enabled', 'limit' => '1']);
        return !empty($r[0]['enabled']);
    }

    public function setFlag(bool $on): void
    {
        $this->db->update('feature_flags', ['name' => 'eq.membership_enabled'], ['enabled' => $on]);
    }

    /* ---------- Formules ---------- */

    /** @return array<int,array<string,mixed>> */
    public function plans(): array
    {
        return $this->db->select('membership_plans', [
            'select' => '*,current:membership_plan_versions!membership_plans_current_version_fk(*)',
            'order'  => 'segment.desc,rank.asc',
        ]);
    }

    /** @return array<string,mixed>|null */
    public function planByCode(string $code): ?array
    {
        $r = $this->db->select('membership_plans', ['code' => 'eq.' . $code, 'select' => '*,current:membership_plan_versions!membership_plans_current_version_fk(*)', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @return array<int,array<string,mixed>> */
    public function versions(string $planId): array
    {
        return $this->db->select('membership_plan_versions', ['plan_id' => 'eq.' . $planId, 'select' => '*', 'order' => 'version.desc']);
    }

    /** @return array<string,mixed>|null */
    public function version(string $id): ?array
    {
        $r = $this->db->select('membership_plan_versions', ['id' => 'eq.' . $id, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @param array<string,mixed> $row */
    public function createVersion(string $planId, array $row): array
    {
        $last = $this->db->select('membership_plan_versions', ['plan_id' => 'eq.' . $planId, 'select' => 'version', 'order' => 'version.desc', 'limit' => '1']);
        return $this->db->insert('membership_plan_versions', $row + ['plan_id' => $planId, 'version' => (int) ($last[0]['version'] ?? 0) + 1, 'status' => 'draft']);
    }

    /** @param array<string,mixed> $patch */
    public function updateVersion(string $id, array $patch): void
    {
        $this->db->update('membership_plan_versions', ['id' => 'eq.' . $id], $patch);
    }

    /** @param array<string,mixed> $patch */
    public function updatePlan(string $id, array $patch): void
    {
        $this->db->update('membership_plans', ['id' => 'eq.' . $id], $patch);
    }

    /* ---------- Adhésions ---------- */

    private function sel(): string
    {
        return '*,' . self::PLAN . ',' . self::VERSION . ',contact:contacts!memberships_contact_id_fkey(id,first_name,last_name,email),organization:organizations(id,name)';
    }

    /** Adhésion vivante d'un titulaire. @return array<string,mixed>|null */
    public function liveFor(string $holderCol, string $holderId): ?array
    {
        $r = $this->db->select('memberships', [$holderCol => 'eq.' . $holderId, 'status' => self::LIVE, 'select' => $this->sel(), 'order' => 'created_at.desc', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** Adhésions dont le contact est bénéficiaire (conjoint, enfant…). @return array<int,array<string,mixed>> */
    public function asBeneficiary(string $contactId): array
    {
        $rows = $this->db->select('membership_beneficiaries', ['contact_id' => 'eq.' . $contactId, 'status' => 'eq.active', 'relation' => 'neq.holder', 'select' => 'relation,can_use_entitlements,can_use_upgrades,membership_id']);
        $out = [];
        foreach ($rows as $b) {
            $m = $this->find((string) $b['membership_id']);
            if ($m !== null && in_array($m['status'], ['active', 'suspended'], true)) {
                $out[] = $m + ['beneficiary' => $b];
            }
        }
        return $out;
    }

    /** @return array<string,mixed>|null */
    public function find(string $id): ?array
    {
        $r = $this->db->select('memberships', ['id' => 'eq.' . $id, 'select' => $this->sel(), 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @return array<int,array<string,mixed>> */
    public function all(int $limit = 500): array
    {
        return $this->db->select('memberships', ['select' => $this->sel(), 'order' => 'created_at.desc', 'limit' => (string) $limit]);
    }

    /** @param array<string,mixed> $row */
    public function create(array $row): array
    {
        $row['member_number'] = (string) $this->db->rpcResult('membership_next_number', ['p_segment' => $row['segment']]);
        return $this->db->insert('memberships', $row);
    }

    /** @param array<string,mixed> $patch */
    public function update(string $id, array $patch): void
    {
        $this->db->update('memberships', ['id' => 'eq.' . $id], $patch);
    }

    /* ---------- Cartes et bénéficiaires ---------- */

    /** @return array<string,mixed>|null */
    public function card(string $membershipId): ?array
    {
        $r = $this->db->select('membership_cards', ['membership_id' => 'eq.' . $membershipId, 'revoked_at' => 'is.null', 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    public function issueCard(string $membershipId, string $holder, string $finish): array
    {
        $old = $this->card($membershipId);
        $kv = 1;
        if ($old !== null) {
            $kv = (int) $old['key_version'] + 1;
            $this->db->update('membership_cards', ['id' => 'eq.' . $old['id']], ['revoked_at' => gmdate('c')]);
        }
        return $this->db->insert('membership_cards', ['membership_id' => $membershipId, 'holder_label' => $holder, 'finish' => $finish, 'key_version' => $kv]);
    }

    /** @return array<int,array<string,mixed>> */
    public function beneficiaries(string $membershipId): array
    {
        return $this->db->select('membership_beneficiaries', ['membership_id' => 'eq.' . $membershipId, 'status' => 'eq.active', 'select' => '*,contact:contacts(id,first_name,last_name,email)']);
    }

    public function addBeneficiary(string $membershipId, string $contactId, string $relation): void
    {
        $have = $this->db->select('membership_beneficiaries', ['membership_id' => 'eq.' . $membershipId, 'contact_id' => 'eq.' . $contactId, 'select' => 'id']);
        if ($have !== []) {
            $this->db->update('membership_beneficiaries', ['id' => 'eq.' . $have[0]['id']], ['status' => 'active', 'relation' => $relation]);
            return;
        }
        $this->db->insert('membership_beneficiaries', ['membership_id' => $membershipId, 'contact_id' => $contactId, 'relation' => $relation]);
    }

    public function removeBeneficiary(string $membershipId, string $contactId): void
    {
        $this->db->update('membership_beneficiaries', ['membership_id' => 'eq.' . $membershipId, 'contact_id' => 'eq.' . $contactId, 'relation' => 'neq.holder'], ['status' => 'removed']);
    }

    /* ---------- Droits ---------- */

    /** @return array<string,float> kind => disponible */
    public function balances(string $membershipId): array
    {
        $out = [];
        foreach ($this->db->select('membership_balances', ['membership_id' => 'eq.' . $membershipId, 'select' => 'kind,granted,consumed,reserved,available,next_expiry']) as $r) {
            $out[(string) $r['kind']] = (float) $r['available'];
        }
        return $out;
    }

    /** @return array<int,array<string,mixed>> */
    public function balanceRows(string $membershipId): array
    {
        return $this->db->select('membership_balances', ['membership_id' => 'eq.' . $membershipId, 'select' => 'kind,granted,consumed,reserved,available,next_expiry']);
    }

    /** @return array<int,array<string,mixed>> */
    public function entitlements(string $membershipId): array
    {
        return $this->db->select('membership_entitlements', ['membership_id' => 'eq.' . $membershipId, 'select' => '*', 'order' => 'expires_at.desc', 'limit' => '200']);
    }

    /** @return array<int,array<string,mixed>> */
    public function allEntitlements(): array
    {
        return $this->db->select('membership_entitlements', ['select' => 'membership_id,kind,granted,consumed,reserved', 'limit' => '20000']);
    }

    /** @return array<int,array<string,mixed>> */
    public function allPermissions(): array
    {
        return $this->db->select('corporate_permissions', ['select' => 'organization_id,contact_id,cost_center', 'limit' => '5000']);
    }

    /** @param array<string,mixed> $patch */
    public function usageCost(string $enquiryId, string $kind, ?int $cost): void
    {
        $this->db->update('membership_usages', ['enquiry_id' => 'eq.' . $enquiryId, 'kind' => 'eq.' . $kind], ['cost_cents' => $cost]);
    }

    /** @return array<int,array<string,mixed>> */
    public function transactions(string $membershipId, int $limit = 100): array
    {
        return $this->db->select('membership_entitlement_transactions', ['membership_id' => 'eq.' . $membershipId, 'select' => '*', 'order' => 'created_at.desc', 'limit' => (string) $limit]);
    }

    /** @return array<string,mixed> */
    public function grant(string $membershipId, string $kind, float $qty, string $start, string $end, string $expires, string $key, string $actor): array
    {
        $r = $this->db->rpcResult('membership_grant', ['p_membership' => $membershipId, 'p_kind' => $kind, 'p_qty' => $qty, 'p_start' => $start, 'p_end' => $end, 'p_expires' => $expires, 'p_key' => $key, 'p_actor' => $actor]);
        return is_array($r) ? $r : ['ok' => false];
    }

    /** @return array<string,mixed> */
    public function reserve(string $membershipId, string $kind, float $qty, string $enquiryId, string $key, ?string $beneficiary, string $actor): array
    {
        $r = $this->db->rpcResult('membership_reserve', ['p_membership' => $membershipId, 'p_kind' => $kind, 'p_qty' => $qty, 'p_enquiry' => $enquiryId, 'p_key' => $key, 'p_beneficiary' => $beneficiary, 'p_actor' => $actor]);
        return is_array($r) ? $r : ['ok' => false, 'code' => 'error'];
    }

    /** @return array<string,mixed> */
    public function settle(string $enquiryId, string $action, string $actor): array
    {
        $r = $this->db->rpcResult('membership_settle', ['p_enquiry' => $enquiryId, 'p_action' => $action, 'p_actor' => $actor]);
        return is_array($r) ? $r : ['ok' => false];
    }

    /** @return array<string,mixed> */
    public function adjust(string $entitlementId, float $delta, string $key, string $actor, string $note): array
    {
        $r = $this->db->rpcResult('membership_adjust', ['p_entitlement' => $entitlementId, 'p_delta' => $delta, 'p_key' => $key, 'p_actor' => $actor, 'p_note' => $note]);
        return is_array($r) ? $r : ['ok' => false];
    }

    /* ---------- Remises, surclassements, registre ---------- */

    /** @return array<int,array<string,mixed>> */
    public function discounts(): array
    {
        return $this->db->select('membership_discounts', ['select' => '*', 'order' => 'plan_code.asc,created_at.asc']);
    }

    /** @param array<string,mixed> $row */
    public function saveDiscount(?string $id, array $row): void
    {
        if ($id === null) {
            $this->db->insert('membership_discounts', $row);
            return;
        }
        $this->db->update('membership_discounts', ['id' => 'eq.' . $id], $row);
    }

    /** @param array<string,mixed> $row */
    public function recordUpgrade(array $row): void
    {
        $this->db->insert('membership_upgrades', $row);
    }

    /** Surclassements réservés, à confirmer par le dispatch. @return array<int,array<string,mixed>> */
    public function pendingUpgrades(): array
    {
        return $this->db->select('membership_upgrades', ['status' => 'eq.reserved', 'select' => 'from_range,to_range,created_at,enquiry:enquiries(public_reference,status,details:enquiry_details(service_date,service_time,origin,destination))', 'order' => 'created_at.asc', 'limit' => '200']);
    }

    public function upgradeStatus(string $enquiryId, string $status): void
    {
        $this->db->update('membership_upgrades', ['enquiry_id' => 'eq.' . $enquiryId], ['status' => $status]);
    }

    /** @param array<string,mixed> $row */
    public function recordUsage(array $row): void
    {
        $this->db->insert('membership_usages', $row);
    }

    /** @param array<string,mixed> $patch */
    public function usagesForEnquiry(string $enquiryId, array $patch): void
    {
        $this->db->update('membership_usages', ['enquiry_id' => 'eq.' . $enquiryId], $patch);
    }

    public function cancelUsage(string $enquiryId, string $kind): void
    {
        $this->db->update('membership_usages', ['enquiry_id' => 'eq.' . $enquiryId, 'kind' => 'eq.' . $kind], ['status' => 'cancelled']);
    }

    /** @return array<int,array<string,mixed>> */
    public function usages(?string $membershipId = null, int $limit = 1000): array
    {
        $q = ['select' => '*', 'order' => 'occurred_on.desc', 'limit' => (string) $limit];
        if ($membershipId !== null) {
            $q['membership_id'] = 'eq.' . $membershipId;
        }
        return $this->db->select('membership_usages', $q);
    }

    /* ---------- Qualification Silver ---------- */

    /** @param array<string,mixed> $row */
    public function saveQualifying(array $row): void
    {
        $have = $this->db->select('membership_qualifying_rides', ['enquiry_id' => 'eq.' . $row['enquiry_id'], 'select' => 'id']);
        if ($have !== []) {
            $this->db->update('membership_qualifying_rides', ['id' => 'eq.' . $have[0]['id']], ['counted' => $row['counted'], 'reason' => $row['reason'], 'amount_cents' => $row['amount_cents']]);
            return;
        }
        $this->db->insert('membership_qualifying_rides', $row);
    }

    /** @return array<int,array{service_date:string,counted:bool}> */
    public function qualifying(string $contactId, string $since): array
    {
        return $this->db->select('membership_qualifying_rides', ['contact_id' => 'eq.' . $contactId, 'service_date' => 'gt.' . $since, 'select' => 'service_date,counted,reason', 'order' => 'service_date.asc']);
    }

    /* ---------- Corporate ---------- */

    /** @return array<string,mixed>|null */
    public function permission(string $org, string $contactId): ?array
    {
        $r = $this->db->select('corporate_permissions', ['organization_id' => 'eq.' . $org, 'contact_id' => 'eq.' . $contactId, 'select' => '*', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @return array<int,array<string,mixed>> */
    public function permissions(string $org): array
    {
        return $this->db->select('corporate_permissions', ['organization_id' => 'eq.' . $org, 'select' => '*']);
    }

    /** @param array<string,mixed> $row */
    public function savePermission(string $org, string $contactId, array $row): void
    {
        if ($this->permission($org, $contactId) !== null) {
            $this->db->update('corporate_permissions', ['organization_id' => 'eq.' . $org, 'contact_id' => 'eq.' . $contactId], $row);
            return;
        }
        $this->db->insert('corporate_permissions', $row + ['organization_id' => $org, 'contact_id' => $contactId]);
    }

    /* ---------- Partenaires ---------- */

    /** @return array<int,array<string,mixed>> */
    public function partners(bool $publishedOnly): array
    {
        $q = ['select' => '*,privileges:membership_partner_privileges(*)', 'order' => 'name.asc', 'limit' => '300'];
        if ($publishedOnly) {
            $q['status'] = 'eq.published';
            $q['is_demo'] = 'eq.false';
        }
        return $this->db->select('membership_partners', $q);
    }

    /** @return array<string,mixed>|null */
    public function privilege(string $id): ?array
    {
        $r = $this->db->select('membership_partner_privileges', ['id' => 'eq.' . $id, 'select' => '*,partner:membership_partners(*)', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @param array<string,mixed> $row */
    public function savePartner(?string $id, array $row): array
    {
        if ($id === null) {
            return $this->db->insert('membership_partners', $row);
        }
        $this->db->update('membership_partners', ['id' => 'eq.' . $id], $row);
        return ['id' => $id];
    }

    /** @param array<string,mixed> $row */
    public function savePrivilege(?string $id, array $row): array
    {
        if ($id === null) {
            return $this->db->insert('membership_partner_privileges', $row);
        }
        $this->db->update('membership_partner_privileges', ['id' => 'eq.' . $id], $row);
        return ['id' => $id];
    }

    /** @param array<string,mixed> $row */
    public function createRedemption(array $row): array
    {
        return $this->db->insert('membership_partner_redemptions', $row);
    }

    /** @return array<int,array<string,mixed>> */
    public function redemptions(string $membershipId, ?string $privilegeId = null): array
    {
        $q = ['membership_id' => 'eq.' . $membershipId, 'select' => '*,privilege:membership_partner_privileges(id,title,partner:membership_partners(name,category))', 'order' => 'issued_at.desc', 'limit' => '100'];
        if ($privilegeId !== null) {
            $q['privilege_id'] = 'eq.' . $privilegeId;
        }
        return $this->db->select('membership_partner_redemptions', $q);
    }

    /** @return array<string,mixed>|null */
    public function redemptionByHash(string $hash): ?array
    {
        $r = $this->db->select('membership_partner_redemptions', ['token_hash' => 'eq.' . $hash, 'select' => '*,privilege:membership_partner_privileges(id,title,conditions,partner:membership_partners(id,name,organization_id))', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @return array<string,mixed>|null */
    public function redemptionByCode(string $membershipId, string $code): ?array
    {
        $r = $this->db->select('membership_partner_redemptions', ['membership_id' => 'eq.' . $membershipId, 'short_code' => 'eq.' . $code, 'status' => 'eq.issued', 'select' => 'token_hash', 'order' => 'issued_at.desc', 'limit' => '1']);
        return $r[0] ?? null;
    }

    /** @return array<string,mixed> */
    public function redeem(string $hash, string $by): array
    {
        $r = $this->db->rpcResult('membership_redeem', ['p_token_hash' => $hash, 'p_by' => $by]);
        return is_array($r) ? $r : ['ok' => false, 'code' => 'error'];
    }

    /** @return array<string,mixed>|null */
    public function byNumber(string $number): ?array
    {
        $r = $this->db->select('memberships', ['member_number' => 'eq.' . $number, 'select' => $this->sel(), 'limit' => '1']);
        return $r[0] ?? null;
    }

    /* ---------- Facturation ---------- */

    /** @return array<int,array<string,mixed>> */
    public function billing(?string $membershipId = null, int $limit = 1000): array
    {
        $q = ['select' => '*', 'order' => 'period_start.desc', 'limit' => (string) $limit];
        if ($membershipId !== null) {
            $q['membership_id'] = 'eq.' . $membershipId;
        }
        return $this->db->select('membership_billing', $q);
    }

    /** @param array<string,mixed> $row */
    public function scheduleBilling(array $row): void
    {
        $have = $this->db->select('membership_billing', ['membership_id' => 'eq.' . $row['membership_id'], 'period_start' => 'eq.' . $row['period_start'], 'select' => 'id']);
        if ($have === []) {
            $this->db->insert('membership_billing', $row);
        }
    }

    /** @param array<string,mixed> $patch */
    public function updateBilling(string $id, array $patch): void
    {
        $this->db->update('membership_billing', ['id' => 'eq.' . $id], $patch);
    }

    /** @param array<string,mixed> $patch */
    public function updateBillingByRef(string $ref, array $patch): void
    {
        $this->db->update('membership_billing', ['provider_ref' => 'eq.' . $ref], $patch);
    }

    public function eventOnce(string $eventId, string $type): bool
    {
        return (bool) $this->db->rpcResult('membership_billing_event_once', ['p_event' => $eventId, 'p_type' => $type]);
    }

    /* ---------- Courses ---------- */

    /** @return array<string,mixed>|null */
    public function enquiryByRef(string $ref): ?array
    {
        $r = $this->db->select('enquiries', [
            'public_reference' => 'eq.' . $ref,
            'select'           => 'id,public_reference,contact_id,organization_id,status,subcategory,details:enquiry_details(id,service_date,service_time,origin,destination,flexible_json),payments(status,amount_cents,refunded_cents)',
            'limit'            => '1',
        ]);
        return $r[0] ?? null;
    }

    /** @param array<string,mixed> $patch */
    public function patchFlex(string $detailsId, array $flex): void
    {
        $this->db->update('enquiry_details', ['id' => 'eq.' . $detailsId], ['flexible_json' => $flex]);
    }

    /** Dépenses d'un collaborateur ce mois (paiements réglés). */
    public function monthSpend(string $org, string $contactId, string $monthStart): int
    {
        $rows = $this->db->select('enquiries', ['organization_id' => 'eq.' . $org, 'contact_id' => 'eq.' . $contactId, 'created_at' => 'gte.' . $monthStart, 'select' => 'payments(status,amount_cents)']);
        $sum = 0;
        foreach ($rows as $r) {
            foreach ((array) ($r['payments'] ?? []) as $p) {
                if (($p['status'] ?? '') === 'paid') {
                    $sum += (int) $p['amount_cents'];
                }
            }
        }
        return $sum;
    }

    public function audit(string $action, string $table, string $id, array $values): void
    {
        try {
            $this->db->insert('audit_logs', ['action' => $action, 'table_name' => $table, 'record_id' => $id, 'new_values' => $values]);
        } catch (\Throwable $e) {
            // Le journal ne bloque jamais une opération déjà faite.
        }
    }
}
