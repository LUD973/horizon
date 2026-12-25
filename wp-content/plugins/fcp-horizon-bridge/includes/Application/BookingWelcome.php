<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\ClientDesk;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Première réservation payée sur le site : la lettre qui présente l'espace client part toute seule, une seule fois,
 * quelques minutes après la confirmation de paiement. Jamais à qui a déjà été invité ou s'est déjà connecté,
 * ni aux membres d'un compte entreprise ou partenaire (la Maison les invite elle-même, avec leur rôle).
 */
final class BookingWelcome
{
    private const HOOK = 'fcp_horizon_booking_welcome';
    private const DELAY = 600;

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action(self::HOOK, [$this, 'run'], 10, 1);
    }

    public static function schedule(string $ref): void
    {
        if ($ref !== '' && !wp_next_scheduled(self::HOOK, [$ref])) {
            wp_schedule_single_event(time() + self::DELAY, self::HOOK, [$ref]);
        }
    }

    /** Règle d'envoi (pure, testable). */
    public static function due(string $status, string $email, bool $invited, bool $seen, bool $member): bool
    {
        return !in_array($status, ['rejected', 'expired'], true) && is_email($email) !== false && !$invited && !$seen && !$member;
    }

    public function run(string $ref): void
    {
        try {
            $client = new SupabaseClient($this->config);
            $row = (new ConsoleRepository($client))->byReference($ref);
            // Réservation pour un tiers : l'espace est présenté à la personne qui a réservé, pas au passager.
            $id = (string) (($row['booked_by_contact_id'] ?? '') ?: ($row['contact_id'] ?? ''));
            if ($row === null || $id === '') {
                return;
            }
            $portal = new PortalRepository($client);
            $c = $portal->findContact($id);
            $email = (string) ($c['email'] ?? '');
            if ($c === null || !self::due((string) ($row['status'] ?? ''), $email, (string) get_option('fcp_inv_' . md5($id), '') !== '',
                ClientDesk::read('c', $id)['seen'] !== '', $portal->memberships($id) !== [])) {
                return;
            }
            $en = str_starts_with(strtolower((string) ($row['locale'] ?? $c['preferred_language'] ?? 'fr')), 'en');
            if ((new WelcomeEmail($this->config))->send($id, $email, (string) ($c['first_name'] ?? ''), $en ? 'en' : 'fr', WelcomeEmail::BOOKED)) {
                delete_option('fcp_welcome_' . md5($id)); // pas de seconde lettre à la première connexion
            }
        } catch (\Throwable $e) {
            Logger::error('Invitation après réservation non envoyée', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
    }
}
