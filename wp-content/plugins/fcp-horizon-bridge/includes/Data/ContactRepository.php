<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

/**
 * Accès aux contacts. Rapprochement par e-mail (unicité en base).
 */
final class ContactRepository
{
    /**
     * Passe à true une fois la migration « contacts_email_optional_for_passengers »
     * appliquée : un passager sans e-mail pourra alors avoir son propre compte.
     */
    private static bool $emailOptional = false;

    public function __construct(private SupabaseGateway $client)
    {
    }

    /**
     * Rapproche par e-mail, sinon crée. Le consentement marketing n'est mis à
     * jour que s'il est explicitement donné (jamais rétrogradé silencieusement).
     *
     * @param array<string,mixed> $contactRow
     * @return string id du contact
     */
    public function matchOrCreate(array $contactRow, bool $consentMarketing): string
    {
        $email = (string) $contactRow['email'];

        $found = $this->findIdByEmail($email);
        if ($found !== null) {
            $this->applyMarketingConsent($found, $consentMarketing);
            return $found;
        }

        $row = $contactRow;
        $row['consent_marketing'] = $consentMarketing;
        if ($consentMarketing) {
            $row['consent_marketing_at'] = gmdate('c');
        }

        try {
            $created = $this->client->insert('contacts', $row);
            return (string) $created['id'];
        } catch (SupabaseException $e) {
            // Course concurrente : un autre appel a créé le contact entre le
            // SELECT et l'INSERT. La contrainte UNIQUE (lower(email)) a rejeté
            // l'insertion (HTTP 409). On relit le contact existant, sans erreur
            // utilisateur.
            if ($e->getCode() === 409) {
                $again = $this->findIdByEmail($email);
                if ($again !== null) {
                    $this->applyMarketingConsent($again, $consentMarketing);
                    return $again;
                }
            }
            throw $e;
        }
    }

    /**
     * Passager d'une réservation faite par un tiers : rapproché par e-mail s'il
     * est donné, sinon par téléphone ; créé sinon. Retourne null si le passager
     * n'a pas d'e-mail et n'est pas déjà connu (création impossible tant que
     * l'e-mail reste obligatoire en base). N'écrase jamais un contact existant.
     *
     * @param array{first_name:string,last_name:string,phone:string,email:string} $p
     */
    public function matchOrCreatePassenger(array $p, string $locale): ?string
    {
        if ($p['email'] !== '') {
            $found = $this->findIdByEmail($p['email']);
            if ($found !== null) {
                return $found;
            }
        } else {
            $rows = $this->client->select('contacts', [
                'phone'  => 'eq.' . $p['phone'],
                'select' => 'id',
                'order'  => 'created_at.asc',
                'limit'  => '1',
            ]);
            if (isset($rows[0]['id'])) {
                return (string) $rows[0]['id'];
            }
            if (!self::$emailOptional) {
                return null;
            }
        }
        $created = $this->client->insert('contacts', [
            'type'               => 'individual',
            'first_name'         => $p['first_name'],
            'last_name'          => $p['last_name'],
            'email'              => $p['email'] !== '' ? $p['email'] : null,
            'phone'              => $p['phone'],
            'preferred_language' => $locale === 'en' ? 'en' : 'fr',
            'preferred_channel'  => 'whatsapp',
            'consent_marketing'  => false,
        ]);
        return (string) $created['id'];
    }

    private function findIdByEmail(string $email): ?string
    {
        $rows = $this->client->select('contacts', [
            'email'  => 'eq.' . $email,
            'select' => 'id',
            'limit'  => '1',
        ]);
        return isset($rows[0]['id']) ? (string) $rows[0]['id'] : null;
    }

    private function applyMarketingConsent(string $id, bool $consentMarketing): void
    {
        if (!$consentMarketing) {
            return; // Jamais de rétrogradation silencieuse.
        }
        $this->client->update('contacts', ['id' => 'eq.' . $id], [
            'consent_marketing'    => true,
            'consent_marketing_at' => gmdate('c'),
        ]);
    }
}
