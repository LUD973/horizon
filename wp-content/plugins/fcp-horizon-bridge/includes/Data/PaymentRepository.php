<?php
declare(strict_types=1);

namespace FCP\Horizon\Data;

/**
 * Accès à la table payments (paiements Stripe Checkout).
 */
final class PaymentRepository
{
    public function __construct(private SupabaseGateway $client)
    {
    }

    /** @param array<string,mixed> $row */
    public function create(array $row): string
    {
        $created = $this->client->insert('payments', $row);
        return (string) $created['id'];
    }

    public function attachSession(string $id, string $sessionId, bool $live): void
    {
        $this->client->update('payments', ['id' => 'eq.' . $id], [
            'provider_session_id' => $sessionId,
            'livemode'            => $live,
            'updated_at'          => gmdate('c'),
        ]);
    }

    public function markFailed(string $id, string $error): void
    {
        $this->client->update('payments', ['id' => 'eq.' . $id], [
            'status'        => 'failed',
            'error_message' => mb_substr($error, 0, 300),
            'updated_at'    => gmdate('c'),
        ]);
    }

    /**
     * Passe un paiement « pending » à un nouveau statut. Retourne la ligne si la
     * transition a eu lieu (null si déjà traitée : webhooks rejoués).
     *
     * @param array<string,mixed> $patch
     * @return array<string,mixed>|null
     */
    public function transition(string $sessionId, string $status, array $patch = []): ?array
    {
        $rows = $this->client->updateReturning('payments', [
            'provider_session_id' => 'eq.' . $sessionId,
            'status'              => 'eq.pending',
        ], array_merge($patch, ['status' => $status, 'updated_at' => gmdate('c')]));
        return $rows[0] ?? null;
    }

    /** @return array<string,mixed>|null */
    public function findByReference(string $reference): ?array
    {
        $rows = $this->client->select('payments', [
            'public_reference' => 'eq.' . $reference,
            'order'            => 'created_at.desc',
            'limit'            => '1',
        ]);
        return $rows[0] ?? null;
    }
}
