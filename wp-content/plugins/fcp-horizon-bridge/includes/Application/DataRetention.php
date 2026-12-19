<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\CompanyAccount;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Durées de conservation annoncées dans la politique de confidentialité (DEC-2026-042), appliquées chaque jour :
 *  - invitations (fcp_invitations) : 3 ans au plus après leur création ;
 *  - demandes « Ouvrir un compte entreprise » (fcp_company_requests) : 3 ans au plus ;
 *  - comptes entreprise restés « en attente » (jamais validés) : effacés 3 ans après la demande.
 * Un compte validé, ses courses et ses factures ne sont jamais touchés ici.
 */
final class DataRetention
{
    public const HOOK = 'fcp_horizon_data_retention';
    public const YEARS = 3;

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action(self::HOOK, [$this, 'run']);
        add_action('init', static function (): void {
            if (!wp_next_scheduled(self::HOOK)) {
                wp_schedule_event((int) strtotime('tomorrow 03:20:00', time()), 'daily', self::HOOK);
            }
        });
    }

    /** Date limite (Y-m-d) : tout ce qui est plus ancien est effacé. */
    public static function cutoff(string $today): string
    {
        return gmdate('Y-m-d', (int) strtotime($today . ' 12:00:00 UTC -' . self::YEARS . ' years'));
    }

    /**
     * Garde les éléments dont la date (champ $field, « 2026-12-19 » ou ISO 8601) n'est pas antérieure à $cutoff.
     * Un élément sans date lisible est gardé : on n'efface jamais à l'aveugle.
     * @param array<int,mixed> $list
     * @return array<int,mixed>
     */
    public static function prune(array $list, string $field, string $cutoff): array
    {
        return array_values(array_filter($list, static function ($i) use ($field, $cutoff): bool {
            $d = is_array($i) ? substr((string) ($i[$field] ?? ''), 0, 10) : '';
            return !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d >= $cutoff;
        }));
    }

    /** @return array{invitations:int,requests:int,pending:int} nombre d'éléments effacés */
    public function run(): array
    {
        $cut = self::cutoff(gmdate('Y-m-d'));
        $done = ['invitations' => 0, 'requests' => 0, 'pending' => 0];
        foreach (['invitations' => [Invitations::OPTION, 'created'], 'requests' => [CompanyAccount::OPTION, 'at']] as $k => [$opt, $field]) {
            $list = get_option($opt, []);
            if (!is_array($list) || $list === []) {
                continue;
            }
            $kept = self::prune($list, $field, $cut);
            $done[$k] = count($list) - count($kept);
            if ($done[$k] > 0) {
                update_option($opt, $kept, false);
            }
        }
        try {
            $db = new SupabaseClient($this->config);
            $old = $db->select('organizations', ['status' => 'eq.pending', 'kind' => 'eq.company', 'created_at' => 'lt.' . $cut . 'T00:00:00Z', 'select' => 'id', 'limit' => '200']);
            foreach ($old as $o) {
                $db->delete('organizations', ['id' => 'eq.' . (string) $o['id'], 'status' => 'eq.pending']);
                $done['pending']++;
            }
        } catch (\Throwable $e) {
            Logger::error('Conservation : comptes en attente non vérifiés', ['error' => $e->getMessage()]);
        }
        if (array_sum($done) > 0) {
            Logger::info('Conservation des données : éléments effacés', $done);
        }
        return $done;
    }
}
