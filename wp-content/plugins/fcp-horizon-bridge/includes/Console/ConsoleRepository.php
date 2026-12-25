<?php
declare(strict_types=1);

namespace FCP\Horizon\Console;

use FCP\Horizon\Data\SupabaseGateway;

/**
 * Lectures et écritures du back-office général (Console).
 * Affectation du chauffeur : enquiry_details.flexible_json.dispatch (pas de changement de schéma).
 */
final class ConsoleRepository
{
    private const SELECT = 'id,public_reference,status,category,subcategory,source,locale,created_at,contact_id,booked_by_contact_id,organization_id,'
        . 'contact:contacts!enquiries_contact_id_fkey(first_name,last_name,email,phone,portal_preferences,type,client_tier),'
        . 'booker:contacts!enquiries_booked_by_contact_id_fkey(first_name,last_name,phone,email),'
        . 'details:enquiry_details!inner(id,service_date,service_time,origin,destination,passengers,luggage,flight_number,train_number,notes,flexible_json),'
        . 'payments(status,amount_cents,livemode,paid_at,refunded_cents,provider,status_note,created_at)';

    public function __construct(private SupabaseGateway $client)
    {
    }

    /** @return array<int,array<string,mixed>> courses entre deux dates incluses */
    public function between(string $from, string $to): array
    {
        $rows = $this->client->select('enquiries', [
            'select'               => self::SELECT,
            'details.service_date' => 'gte.' . $from,
            'limit'                => '2000',
        ]);
        return array_values(array_filter(
            $this->normalize($rows),
            static fn (array $r): bool => (string) ($r['details']['service_date'] ?? '') <= $to
        ));
    }

    /** @return array<int,array<string,mixed>> demandes récentes (création) */
    public function recent(int $limit = 200): array
    {
        $rows = $this->client->select('enquiries', [
            'select' => self::SELECT,
            'order'  => 'created_at.desc',
            'limit'  => (string) $limit,
        ]);
        return $this->normalize($rows);
    }

    /** @return array<string,mixed>|null */
    public function byReference(string $ref): ?array
    {
        $rows = $this->client->select('enquiries', [
            'select'           => self::SELECT,
            'public_reference' => 'eq.' . $ref,
            'limit'            => '1',
        ]);
        $n = $this->normalize($rows);
        return $n[0] ?? null;
    }

    /** @param array<string,mixed>|null $dispatch */
    public function setDispatch(string $ref, ?array $dispatch): void
    {
        $row = $this->byReference($ref);
        if ($row === null || empty($row['details']['id'])) {
            throw new \RuntimeException('not_found');
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $before = $flex;
        if ($dispatch !== null && is_array($flex['open'] ?? null)) {
            $flex['open']['state'] = 'closed'; // la Maison a choisi : plus personne ne peut prendre la course par le lien partagé
        }
        if ($dispatch === null) {
            unset($flex['dispatch']);
        } else {
            $flex['dispatch'] = $dispatch;
        }
        if (!\FCP\Horizon\Data\RideLock::take($this->client, (string) $row['details']['id'], $before, $flex)) {
            throw new \RuntimeException('ride_changed');
        }
    }

    public function setStatus(string $enquiryId, string $status): void
    {
        $this->client->update('enquiries', ['id' => 'eq.' . $enquiryId], ['status' => $status, 'updated_at' => gmdate('c')]);
    }

    /** @return array<int,array<string,mixed>> */
    public function payments(int $limit = 100): array
    {
        return $this->client->select('payments', [
            'select' => 'id,public_reference,provider,status,amount_cents,currency,livemode,customer_email,description,paid_at,created_at,error_message,refunded_cents,status_note,status_set_by,status_set_at',
            'order'  => 'created_at.desc',
            'limit'  => (string) $limit,
        ]);
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,mixed>>
     */
    private function normalize(array $rows): array
    {
        foreach ($rows as &$r) {
            foreach (['contact', 'booker', 'details'] as $k) {
                $v = $r[$k] ?? null;
                if (is_array($v) && isset($v[0]) && is_array($v[0])) {
                    $r[$k] = $v[0];
                } elseif (!is_array($v)) {
                    $r[$k] = [];
                }
            }
            $r['payments'] = is_array($r['payments'] ?? null) ? $r['payments'] : [];
        }
        unset($r);
        return $rows;
    }
}
