<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

use FCP\Horizon\Api\DriverController;

/**
 * Suivi instantané : dès qu'une course change (étape du chauffeur, affectation, acceptation, réservation, paiement),
 * un signal part en temps réel (Supabase Realtime, canal « broadcast ») vers la Console, l'espace du client
 * et l'application du chauffeur concernés, qui relisent aussitôt leurs données par leurs accès habituels.
 *
 * Le signal ne transporte AUCUNE donnée : seulement « il y a du nouveau ». Les noms de canaux sont signés (HMAC),
 * impossibles à deviner. La clé publique (anon) n'ouvre aucune table : RLS active, aucune règle pour anon.
 * Si le temps réel est indisponible, chaque écran garde sa mise à jour régulière (15 s).
 */
final class Live
{
    /** Clé publique du projet (anon) : faite pour le navigateur, elle ne donne accès à aucune donnée. */
    private const ANON = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6InBkaXZkdGdiZXhqaXpneGVwY250Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODQ1NTYwNDQsImV4cCI6MjEwMDEzMjA0NH0.fRvfcuiPqWCFFVtDcvLN2rDC5vIC2J-r4wVw1nYauvI';

    private static ?Config $config = null;
    /** @var array<string,true> */
    private static array $queue = [];
    private static bool $hooked = false;

    public static function boot(Config $config): void
    {
        self::$config = $config;
    }

    public static function topic(string $kind, string $id): string
    {
        return 'fcp-' . $kind . '-' . substr(hash_hmac('sha256', 'live|' . $kind . '|' . $id, DriverController::secret()), 0, 24);
    }

    /** Ce dont le navigateur a besoin pour écouter un canal. @return array{url:string,key:string,ch:string}|null */
    public static function client(string $kind, string $id): ?array
    {
        $url = self::$config ? rtrim((string) self::$config->get('SUPABASE_URL'), '/') : '';
        if ($url === '' || $id === '') {
            return null;
        }
        $key = self::$config->get('SUPABASE_ANON_KEY', self::ANON);
        $ws = preg_replace('#^http#', 'ws', $url) . '/realtime/v1/websocket?apikey=' . rawurlencode($key) . '&vsn=1.0.0';
        return ['url' => $ws, 'key' => $key, 'ch' => self::topic($kind, $id)];
    }

    /** Un changement de données : la Console est prévenue (envoi groupé en fin de requête). */
    public static function console(): void
    {
        self::queue(self::topic('console', 'all'));
    }

    public static function contact(string $id): void
    {
        if ($id !== '') {
            self::queue(self::topic('c', $id));
        }
    }

    public static function driver(string $id): void
    {
        if ($id !== '') {
            self::queue(self::topic('d', $id));
        }
    }

    /** Une course a changé : Console, client (passager et personne qui a réservé) et chauffeur affecté. @param array<string,mixed> $row */
    public static function course(array $row): void
    {
        self::console();
        self::contact((string) ($row['contact_id'] ?? ''));
        self::contact((string) ($row['booked_by_contact_id'] ?? ''));
        self::driver((string) ($row['details']['flexible_json']['dispatch']['driver_id'] ?? ''));
    }

    private static function queue(string $topic): void
    {
        self::$queue[$topic] = true;
        if (!self::$hooked) {
            self::$hooked = true;
            add_action('shutdown', [self::class, 'flush'], 1);
        }
    }

    public static function flush(): void
    {
        $c = self::$config;
        if ($c === null || self::$queue === [] || !$c->supabaseConfigured()) {
            return;
        }
        $msgs = [];
        foreach (array_keys(self::$queue) as $t) {
            $msgs[] = ['topic' => $t, 'event' => 'refresh', 'payload' => ['at' => time()], 'private' => false];
        }
        self::$queue = [];
        $key = (string) $c->get('SUPABASE_SERVICE_ROLE_KEY');
        // La réponse est déjà partie : le visiteur n'attend pas l'envoi du signal.
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } elseif (function_exists('litespeed_finish_request')) {
            litespeed_finish_request();
        }
        wp_remote_post(rtrim((string) $c->get('SUPABASE_URL'), '/') . '/realtime/v1/api/broadcast', [
            'timeout'  => 4,
            'headers'  => ['apikey' => $key, 'Authorization' => 'Bearer ' . $key, 'Content-Type' => 'application/json'],
            'body'     => (string) wp_json_encode(['messages' => $msgs]),
        ]);
    }
}
