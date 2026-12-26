<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

/**
 * Espace client « Mon espace » : contacts, comptes (Entreprise / Partenaire),
 * rôles, délégations, liens de connexion et trajets visibles selon le rôle.
 *
 * Le jeton de connexion n'est jamais stocké en clair : seule son empreinte
 * SHA-256 est enregistrée.
 */
final class PortalRepository
{
    /** Rôles qui voient toutes les demandes du compte. */
    private const SEE_ALL = ['admin', 'travel_manager', 'partner_admin', 'partner_operator'];
    /** Rôles sans accès aux trajets (factures uniquement). */
    private const NO_TRIPS = ['accounting', 'partner_accounting'];

    public function __construct(private SupabaseGateway $client)
    {
    }

    /** @return array<string,mixed>|null */
    public function findContactByEmail(string $email): ?array
    {
        $rows = $this->client->select('contacts', [
            'email'  => 'ilike.' . addcslashes($email, '\\%_*'),
            'select' => 'id,first_name,last_name,email,preferred_language',
            'limit'  => '1',
        ]);
        return $rows[0] ?? null;
    }

    /** @return array<string,mixed>|null */
    public function findContact(string $id): ?array
    {
        $rows = $this->client->select('contacts', [
            'id'     => 'eq.' . $id,
            'select' => 'id,first_name,last_name,email,phone,portal_preferences,important_dates,preferred_language',
            'limit'  => '1',
        ]);
        return $rows[0] ?? null;
    }

    /**
     * Résumé des préférences d'un client connu, pour l'ajouter à sa demande.
     */
    public function preferencesLineByEmail(string $email): string
    {
        $rows = $this->client->select('contacts', [
            'email'  => 'ilike.' . addcslashes($email, '\\%_*'),
            'select' => 'portal_preferences,important_dates',
            'limit'  => '1',
        ]);
        if (!isset($rows[0])) {
            return '';
        }
        return \FCP\Horizon\Domain\ClientPreferences::describe(
            \FCP\Horizon\Domain\ClientPreferences::normalize($rows[0]['portal_preferences'] ?? []),
            \FCP\Horizon\Domain\ClientPreferences::normalizeDates($rows[0]['important_dates'] ?? [])
        );
    }

    /**
     * @param array<string,string>                      $prefs
     * @param array<int,array{label:string,date:string}> $dates
     */
    public function savePreferences(string $contactId, array $prefs, array $dates): void
    {
        $patch = [
            'portal_preferences'     => (object) $prefs,
            'important_dates'        => $dates,
            'preferences_updated_at' => gmdate('Y-m-d\\TH:i:s\\Z'),
        ];
        $this->client->update('contacts', ['id' => 'eq.' . $contactId], $patch);
    }

    public function createLoginToken(string $contactId, string $tokenHash, int $ttlSeconds): void
    {
        $this->client->insert('portal_login_tokens', [
            'contact_id' => $contactId,
            'token_hash' => $tokenHash,
            'expires_at' => gmdate('c', time() + $ttlSeconds),
        ]);
    }

    /**
     * Consomme un jeton (usage unique). Retourne l'id du contact, ou null si le
     * jeton est inconnu, déjà utilisé ou expiré.
     */
    public function consumeLoginToken(string $tokenHash): ?string
    {
        $rows = $this->client->updateReturning(
            'portal_login_tokens',
            [
                'token_hash' => 'eq.' . $tokenHash,
                'used_at'    => 'is.null',
                'expires_at' => 'gt.' . gmdate('Y-m-d\\TH:i:s\\Z'),
            ],
            ['used_at' => gmdate('c')]
        );
        return isset($rows[0]['contact_id']) ? (string) $rows[0]['contact_id'] : null;
    }

    /**
     * Comptes Entreprise / Partenaire du contact, avec son rôle.
     *
     * @return array<int,array<string,mixed>>
     */
    public function memberships(string $contactId): array
    {
        $q = ['contact_id' => 'eq.' . $contactId, 'status' => 'eq.active'];
        try {
            return $this->client->select('account_members', $q + ['select' => 'id,role,job_title,can_see_prices,can_see_invoices,organization:organizations(id,name,kind,partner_trade,status,profile)']);
        } catch (\Throwable $e) {
            // Base pas encore migrée (008_organizations_company_profile) : Mon espace reste ouvert, sans statut ni profil.
            return $this->client->select('account_members', $q + ['select' => 'id,role,job_title,can_see_prices,can_see_invoices,organization:organizations(id,name,kind,partner_trade)']);
        }
    }

    /** Rôles qui réservent et organisent pour tous les membres du compte. */
    public const ORGANISERS = ['admin', 'travel_manager', 'partner_admin', 'partner_operator'];

    /** Adhésion active du contact à un compte (null sinon). @return array<string,mixed>|null */
    public function member(string $contactId, string $account): ?array
    {
        foreach ($this->memberships($contactId) as $m) {
            if (($m['organization']['id'] ?? '') === $account) {
                return $m;
            }
        }
        return null;
    }

    /**
     * Collaborateurs pour lesquels ce membre peut réserver et dont il voit le planning :
     * tout le compte pour l'administrateur ou le travel manager, ses dirigeants pour une assistante,
     * lui seul sinon. Le premier élément est toujours le membre lui-même.
     *
     * @return array<int,array{id:string,first:string,last:string,job:string,role:string,phone:bool,me:bool}>
     */
    public function team(string $contactId, array $member): array
    {
        $role = (string) $member['role'];
        $org = (string) ($member['organization']['id'] ?? '');
        $rows = [];
        if (in_array($role, self::ORGANISERS, true)) {
            $rows = $this->client->select('account_members', [
                'organization_id' => 'eq.' . $org,
                'status'          => 'eq.active',
                'select'          => 'role,job_title,contact:contacts(id,first_name,last_name,phone)',
                'limit'           => '300',
            ]);
        } elseif ($role === 'assistant') {
            $ids = [];
            foreach ($this->client->select('member_delegations', ['assistant_member_id' => 'eq.' . $member['id'], 'select' => 'executive_contact_id,valid_until']) as $d) {
                $until = $d['valid_until'] ?? null;
                if ($until === null || strtotime((string) $until) > time()) {
                    $ids[] = (string) $d['executive_contact_id'];
                }
            }
            $ids[] = $contactId;
            $rows = $this->client->select('account_members', [
                'organization_id' => 'eq.' . $org,
                'status'          => 'eq.active',
                'contact_id'      => 'in.(' . implode(',', array_unique($ids)) . ')',
                'select'          => 'role,job_title,contact:contacts(id,first_name,last_name,phone)',
            ]);
        }
        $out = [];
        $self = null;
        foreach ($rows as $r) {
            $c = $r['contact'] ?? null;
            if (!is_array($c) || empty($c['id'])) {
                continue;
            }
            $x = ['id' => (string) $c['id'], 'first' => (string) ($c['first_name'] ?? ''), 'last' => (string) ($c['last_name'] ?? ''), 'job' => (string) ($r['job_title'] ?? ''),
                'role' => (string) $r['role'], 'phone' => (string) ($c['phone'] ?? '') !== '', 'me' => (string) $c['id'] === $contactId];
            if ($x['me']) {
                $self = $x;
            } elseif (!in_array($x['role'], ['accounting', 'partner_accounting'], true)) {
                $out[] = $x;
            }
        }
        usort($out, static fn (array $a, array $b): int => strcmp($a['last'] . $a['first'], $b['last'] . $b['first']));
        if ($self === null) {
            $self = ['id' => $contactId, 'first' => '', 'last' => '', 'job' => (string) ($member['job_title'] ?? ''), 'role' => $role, 'phone' => true, 'me' => true];
        }
        return array_merge([$self], $out);
    }

    /** Rattache une course réservée depuis un compte : entreprise, voyageur et « réservé par ». */
    public function attach(string $enquiryId, string $org, string $traveller, string $bookedBy): void
    {
        $patch = ['organization_id' => $org];
        if ($traveller !== $bookedBy) {
            $patch['contact_id'] = $traveller;
            $patch['booked_by_contact_id'] = $bookedBy;
        }
        $this->client->update('enquiries', ['id' => 'eq.' . $enquiryId], $patch);
    }

    /**
     * Demandes visibles pour un compte donné.
     *  - 'perso' : les demandes personnelles du contact (sans entreprise).
     *  - un id d'organisation : selon le rôle du contact dans ce compte.
     *
     * @return array{rows:array<int,array<string,mixed>>,can_see_prices:bool,role:string}|null
     *         null si le contact n'est pas membre du compte demandé.
     */
    public function trips(string $contactId, string $account): ?array
    {
        $select = 'id,public_reference,status,category,subcategory,summary,created_at,contact_id,booked_by_contact_id,'
            . 'contact:contacts!enquiries_contact_id_fkey(first_name,last_name),'
            . 'details:enquiry_details(service_date,service_time,origin,destination,passengers,luggage,flight_number,train_number,notes,flexible_json),'
            . 'payments(status)';

        if ($account === 'perso') {
            $rows = $this->client->select('enquiries', [
                // Ses courses, et celles qu'il a réservées pour quelqu'un d'autre.
                'or'              => '(contact_id.eq.' . $contactId . ',booked_by_contact_id.eq.' . $contactId . ')',
                'organization_id' => 'is.null',
                'select'          => $select,
                'order'           => 'created_at.desc',
                'limit'           => '100',
            ]);
            return ['rows' => $rows, 'can_see_prices' => true, 'role' => 'personal'];
        }

        $member = null;
        foreach ($this->memberships($contactId) as $m) {
            if (($m['organization']['id'] ?? '') === $account) {
                $member = $m;
                break;
            }
        }
        if ($member === null) {
            return null;
        }

        $role = (string) $member['role'];
        $query = [
            'organization_id' => 'eq.' . $account,
            'select'          => $select,
            'order'           => 'created_at.desc',
            'limit'           => '200',
        ];

        if (in_array($role, self::NO_TRIPS, true)) {
            $rows = [];
        } elseif (in_array($role, self::SEE_ALL, true)) {
            $rows = $this->client->select('enquiries', $query);
        } else {
            $ids = [$contactId];
            if ($role === 'assistant') {
                foreach ($this->client->select('member_delegations', [
                    'assistant_member_id' => 'eq.' . $member['id'],
                    'select'              => 'executive_contact_id,valid_until',
                ]) as $d) {
                    $until = $d['valid_until'] ?? null;
                    if ($until === null || strtotime((string) $until) > time()) {
                        $ids[] = (string) $d['executive_contact_id'];
                    }
                }
            }
            $query['contact_id'] = 'in.(' . implode(',', array_unique($ids)) . ')';
            $rows = $this->client->select('enquiries', $query);
        }

        return ['rows' => $rows, 'can_see_prices' => (bool) $member['can_see_prices'], 'role' => $role];
    }
}
