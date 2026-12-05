<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\SupabaseGateway;
use FCP\Horizon\Domain\Chauffeurs;

/**
 * Messagerie de course entre le client, son chauffeur et la Maison, sans échange de numéros.
 * Chacun écrit et lit dans sa langue : chaque message est traduit à l'envoi.
 * Stockage : enquiry_details.flexible_json.chat (V1, sans changement de schéma).
 */
final class RideChat
{
    public const MAX = 200;

    public function __construct(private SupabaseGateway $client)
    {
    }

    /** @return array<string,mixed>|null course normalisée (voir ConsoleRepository) */
    public function course(string $ref): ?array
    {
        return (new ConsoleRepository($this->client))->byReference($ref);
    }

    /** La messagerie est ouverte dès qu'un chauffeur est affecté, jusqu'au lendemain de la course. */
    public static function isOpen(array $course): bool
    {
        $flex = self::flex($course);
        $date = (string) ($course['details']['service_date'] ?? '');
        return !empty($flex['dispatch']['driver_id']) && $date !== '' && $date >= wp_date('Y-m-d', time() - DAY_IN_SECONDS)
            && !in_array((string) $course['status'], ['rejected', 'expired'], true);
    }

    public static function driverLang(array $course): string
    {
        $c = Chauffeurs::find((string) (self::flex($course)['dispatch']['driver_id'] ?? ''));
        return Translator::lang((string) ($c['lang'] ?? 'fr'));
    }

    public static function clientLang(array $course): string
    {
        $chat = self::flex($course)['chat'] ?? [];
        return Translator::lang((string) ($chat['client_lang'] ?? ''), Translator::lang((string) ($course['locale'] ?? 'fr')));
    }

    /**
     * Messages vus par un participant, dans sa langue.
     *
     * @return array<int,array{from:string,text:string,orig:string,at:string,mine:bool}>
     */
    public static function view(array $course, string $viewer, string $lang): array
    {
        $out = [];
        foreach ((array) (self::flex($course)['chat']['msgs'] ?? []) as $m) {
            if (!is_array($m)) {
                continue;
            }
            $orig = (string) ($m['text'] ?? '');
            $tr = is_array($m['tr'] ?? null) ? $m['tr'] : [];
            if (($m['from'] ?? '') === $viewer) {
                $text = $orig;
            } elseif (isset($tr[$lang])) {
                $text = (string) $tr[$lang];
            } else {
                // La langue déclarée (téléphone, fiche chauffeur) peut être fausse : on traduit à la lecture,
                // le modèle rend le texte inchangé s'il est déjà dans la bonne langue (résultat mis en cache).
                $text = Translator::translate($orig, $lang) ?? $orig;
            }
            $out[] = [
                'from' => (string) ($m['from'] ?? ''),
                'text' => $text,
                'orig' => $text !== $orig ? $orig : '',
                'at'   => (string) ($m['at'] ?? ''),
                'mine' => ($m['from'] ?? '') === $viewer,
            ];
        }
        return $out;
    }

    /**
     * Ajoute un message (traduit pour les autres participants).
     *
     * @param 'client'|'driver'|'maison' $from
     * @return array<string,mixed> la course à jour
     */
    public function post(string $ref, string $from, string $text, string $lang): array
    {
        $course = $this->course($ref);
        if ($course === null || empty($course['details']['id'])) {
            throw new \RuntimeException('not_found');
        }
        $text = trim(mb_substr(wp_strip_all_tags($text), 0, 1000));
        if ($text === '') {
            throw new \InvalidArgumentException('empty');
        }
        $targets = array_unique([self::driverLang($course), $from === 'client' ? $lang : self::clientLang($course), 'fr']);
        $tr = [];
        foreach ($targets as $t) {
            $x = Translator::translate($text, $t);
            if ($x !== null) {
                $tr[$t] = $x;
            }
        }
        // Relecture juste avant l'écriture : limite le risque d'écraser un message envoyé au même moment.
        $course = $this->course($ref) ?? $course;
        $flex = self::flex($course);
        $chat = is_array($flex['chat'] ?? null) ? $flex['chat'] : [];
        $msgs = is_array($chat['msgs'] ?? null) ? $chat['msgs'] : [];
        $msgs[] = ['from' => $from, 'text' => $text, 'lang' => $lang, 'tr' => $tr, 'at' => gmdate('c')];
        $chat['msgs'] = array_slice($msgs, -self::MAX);
        if ($from === 'client') {
            $chat['client_lang'] = $lang;
        }
        $flex['chat'] = $chat;
        $this->client->update('enquiry_details', ['id' => 'eq.' . $course['details']['id']], ['flexible_json' => $flex]);
        $course['details']['flexible_json'] = $flex;
        \FCP\Horizon\Support\Live::course($course); // le message apparaît aussitôt chez le client et le chauffeur
        return $course;
    }

    /** @return array<string,mixed> */
    private static function flex(array $course): array
    {
        $f = $course['details']['flexible_json'] ?? [];
        return is_array($f) ? $f : [];
    }
}
