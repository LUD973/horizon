<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

use FCP\Horizon\Domain\RideStatus;

/**
 * Statut de course (jour J), stocké dans enquiry_details.flexible_json.ride.
 * Aucune modification de schéma : flexible_json existe déjà.
 */
final class RideRepository
{
    public function __construct(private SupabaseGateway $client)
    {
    }

    /** @return array<string,mixed>|null demande + détails utiles au chauffeur */
    public function findByReference(string $reference): ?array
    {
        $rows = $this->client->select('enquiries', [
            'public_reference' => 'eq.' . $reference,
            'select' => 'id,public_reference,status,locale,'
                . 'contact:contacts!enquiries_contact_id_fkey(first_name,last_name,phone),'
                . 'details:enquiry_details(id,service_date,service_time,origin,destination,passengers,luggage,flight_number,train_number,flexible_json)',
            'limit'  => '1',
        ]);
        if (!isset($rows[0])) {
            return null;
        }
        $r = $rows[0];
        $d = $r['details'][0] ?? ($r['details'] ?? []);
        $r['details'] = is_array($d) ? $d : [];
        return $r;
    }

    /** @return array{status:string,at:array<string,string>} */
    public function setStatus(string $reference, string $status): array
    {
        $row = $this->findByReference($reference);
        if ($row === null || empty($row['details']['id'])) {
            throw new \RuntimeException('ride_not_found');
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $old = is_array($flex['ride'] ?? null) ? $flex['ride'] : null;
        $ride = $status === 'standby' ? RideStatus::standby($old ?? [], gmdate('c')) : RideStatus::apply($old, $status, gmdate('c'));
        $flex['ride'] = $ride;
        $this->client->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
        return $ride;
    }
}
