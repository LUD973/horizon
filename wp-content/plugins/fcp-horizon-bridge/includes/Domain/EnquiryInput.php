<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Données de demande VALIDÉES et NORMALISÉES (logique pure).
 *
 * Immuable : construite uniquement par EnquiryValidator après contrôle serveur.
 * Fournit les lignes prêtes à persister (contact / enquiry / details) sans
 * connaître Supabase (aucune dépendance à la couche Data).
 */
final class EnquiryInput
{
    /**
     * @param array<string,mixed> $data données déjà normalisées
     */
    public function __construct(private array $data)
    {
    }

    public function email(): string
    {
        return (string) $this->data['email'];
    }

    public function consentMarketing(): bool
    {
        return (bool) $this->data['consent_marketing'];
    }

    public function preferredChannel(): string
    {
        return (string) $this->data['preferred_channel'];
    }

    /** @return array{name:string,first_name:string,last_name:string,phone:string,email:string}|null */
    public function passenger(): ?array
    {
        $p = $this->data['passenger'] ?? null;
        return is_array($p) ? $p : null;
    }

    /** @return array<string,mixed> Ligne pour la table contacts. */
    public function contactRow(): array
    {
        return [
            'type'               => $this->data['profile'],
            'first_name'         => $this->data['first_name'],
            'last_name'          => $this->data['last_name'],
            'email'              => $this->data['email'],
            'phone'              => $this->data['phone'],
            'preferred_language' => $this->data['locale'],
            'preferred_channel'  => $this->data['preferred_channel'],
        ];
    }

    /**
     * @return array<string,mixed> Ligne pour la table enquiries.
     *   public_reference est volontairement absent : généré côté serveur (trigger).
     */
    public function enquiryRow(): array
    {
        return [
            'category'          => $this->data['category'],
            'subcategory'       => $this->data['subcategory'],
            'source'            => (string) ($this->data['source'] ?? 'website'),
            'preferred_channel' => $this->data['preferred_channel'],
            'locale'            => $this->data['locale'],
            'summary'           => $this->summary(),
        ];
    }

    /** @return array<string,mixed> Ligne pour la table enquiry_details. */
    public function detailsRow(): array
    {
        return [
            // Champ vide → NULL : une chaîne vide est refusée par les colonnes date et heure (projets sur mesure sans heure).
            'service_date'  => $this->data['service_date'] !== '' ? $this->data['service_date'] : null,
            'service_time'  => $this->data['service_time'] !== '' ? $this->data['service_time'] : null,
            'origin'        => $this->data['origin'],
            'destination'   => $this->data['destination'],
            'passengers'    => $this->data['passengers'],
            'luggage'       => $this->data['luggage'],
            'flight_number' => $this->data['flight_number'],
            'train_number'  => $this->data['train_number'],
            'notes'         => $this->data['notes'],
            'flexible_json' => [
                'range'          => $this->data['range'],
                'organization'   => $this->data['organization_name'],
                'passenger'      => $this->passenger(),
            ] + (is_array($this->data['dispo'] ?? null) ? ['dispo' => $this->data['dispo'], 'hours' => (int) $this->data['dispo']['hours'] * max(1, (int) ($this->data['dispo']['days'] ?? 1))] : []),
        ];
    }

    /** Résumé formel court (une ligne), sans donnée superflue. */
    public function summary(): string
    {
        $parts = [];
        if ($this->data['origin'] !== '' && $this->data['destination'] !== '') {
            $parts[] = $this->data['origin'] . ' → ' . $this->data['destination'];
        }
        if ($this->data['service_date'] !== '') {
            $parts[] = $this->data['service_date']
                . ($this->data['service_time'] !== '' ? ' ' . $this->data['service_time'] : '');
        }
        if ($this->data['passengers'] > 0) {
            $parts[] = $this->data['passengers'] . ' pax';
        }
        return implode(' · ', $parts);
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return $this->data;
    }
}
