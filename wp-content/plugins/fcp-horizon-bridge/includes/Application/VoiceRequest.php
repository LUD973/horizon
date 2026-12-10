<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\Logger;

/**
 * Demande dictée (ou écrite) dans Mon espace : « Demain j'arrive à Orly par le vol AF1234 à 9 h 40, je vais rue de Rivoli ».
 *
 * L'IA ne fait que comprendre et ranger la demande : elle ne fixe aucun prix et ne réserve rien.
 * Le formulaire de réservation habituel est prérempli, le prix vient de la grille (devis serveur),
 * et le client vérifie puis confirme lui-même. Une demande qui n'est pas un trajet part en conciergerie.
 */
final class VoiceRequest
{
    public const PLACES = ['cdg', 'orly', 'lbg', 'bva', 'disney', 'nord', 'lyon', 'mtp', 'est', 'stl', 'aus'];
    private const INTENTS = ['transfer', 'dispo', 'concierge', 'other'];
    private const DURS = ['hour', 'half', 'day', 'days'];
    private const KINDS = ['conciergerie', 'voyage', 'experience', 'evenement'];

    public static function key(): string
    {
        $k = defined('ANTHROPIC_API_KEY') ? (string) constant('ANTHROPIC_API_KEY') : (string) getenv('ANTHROPIC_API_KEY');
        return $k !== '' ? $k : (string) get_option('fcp_anthropic_key', '');
    }

    public static function available(): bool
    {
        return self::key() !== '';
    }

    /**
     * @return array{0:array<string,mixed>|null,1:string} demande rangée, ou message d'erreur
     */
    public static function understand(string $text, string $lang): array
    {
        $text = trim(mb_substr(wp_strip_all_tags($text), 0, 1200));
        if (mb_strlen($text) < 4) {
            return [null, $lang === 'en' ? 'Tell us a little more about what you need.' : 'Dites-nous en un peu plus sur ce qu’il vous faut.'];
        }
        $now = new \DateTimeImmutable('now', wp_timezone());
        $days = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $system = 'Tu es l’assistant de réservation de French Class Prestige, Maison française de chauffeurs privés et de conciergerie à Paris. '
            . 'Un client dicte ou écrit sa demande. Tu la ranges dans un objet JSON, sans rien inventer : un champ que le client n’a pas donné reste vide ("" ou null) et figure dans "missing". '
            . 'Nous sommes le ' . $days[(int) $now->format('w')] . ' ' . $now->format('Y-m-d') . ', il est ' . $now->format('H:i') . ' à Paris. Résous « demain », « vendredi », « ce soir » en dates réelles (jamais dans le passé). '
            . 'Lieux connus (utilise la clé dans *_place quand le lieu en fait partie) : cdg = aéroport Charles de Gaulle / Roissy ; orly = aéroport d’Orly ; lbg = aéroport du Bourget ; bva = aéroport de Beauvais ; disney = Disneyland Paris ; '
            . 'nord = gare du Nord ; lyon = gare de Lyon ; mtp = gare Montparnasse ; est = gare de l’Est ; stl = gare Saint-Lazare ; aus = gare d’Austerlitz. '
            . 'Intentions : "transfer" = aller d’un point A à un point B (aéroport, gare, adresse) ; "dispo" = un chauffeur à disposition pendant des heures ou des jours ; '
            . '"concierge" = tout le reste que la Maison organise (restaurant, voyage, hôtel, billets, expérience, événement) ; "other" = question ou message sans demande précise. '
            . 'Pour une arrivée en avion ou en train, l’heure est l’heure d’arrivée annoncée et le lieu de départ est l’aéroport ou la gare. Les numéros de vol s’écrivent sans espace (ex. AF1234). '
            . 'Gammes : c = Confort, e = Business, s = First (Classe S, anciennement « Signature »), v = Van (Classe V) ; ne remplis "tier" que si le client en parle. '
            . 'Mise à disposition : "dur" = hour (à l’heure, "hours" = nombre d’heures, 3 minimum), half (demi-journée), day (journée), days (plusieurs jours, "days" = nombre de jours). '
            . 'Réponds UNIQUEMENT avec ce JSON : {"intent":"","origin":"adresse telle que dite","origin_place":"","destination":"","destination_place":"","date":"AAAA-MM-JJ","time":"HH:MM",'
            . '"flight":"","train":"","passengers":null,"bags":null,"tier":"","dur":"","hours":null,"days":null,"return_date":"","return_time":"","return_flight":"","children_ages":[],'
            . '"note":"ce qui reste utile pour le chauffeur ou la Maison","concierge":{"kind":"conciergerie|voyage|experience|evenement","destination":"","date_start":"","date_end":"","travellers":null,"wishes":"la demande, reformulée clairement"},'
            . '"summary":"une phrase qui reformule la demande, dans la langue du client","missing":["date","time","origin","destination",...]}';
        $res = wp_remote_post('https://api.anthropic.com/v1/messages', [
            'timeout' => 25,
            'headers' => ['x-api-key' => self::key(), 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json'],
            'body'    => (string) wp_json_encode([
                'model'      => defined('FCP_ANTHROPIC_FAST_MODEL') ? (string) constant('FCP_ANTHROPIC_FAST_MODEL') : 'claude-haiku-5-5',
                'max_tokens' => 800,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => 'Langue du client : ' . ($lang === 'en' ? 'anglais' : 'français') . "\nDemande : " . $text]],
            ]),
        ]);
        $fail = $lang === 'en' ? 'We could not read your request right now. You can book with the form, or message the Maison.' : 'Votre demande n’a pas pu être lue pour le moment. Vous pouvez réserver avec le formulaire, ou écrire à la Maison.';
        if (is_wp_error($res)) {
            Logger::error('Demande dictée : IA injoignable', ['error' => $res->get_error_message()]);
            return [null, $fail];
        }
        $j = json_decode((string) wp_remote_retrieve_body($res), true);
        if ((int) wp_remote_retrieve_response_code($res) !== 200 || !is_array($j)) {
            Logger::error('Demande dictée : IA en erreur', ['code' => wp_remote_retrieve_response_code($res)]);
            return [null, $fail];
        }
        $txt = '';
        foreach ($j['content'] ?? [] as $b) {
            if (($b['type'] ?? '') === 'text') {
                $txt .= (string) $b['text'];
            }
        }
        $raw = preg_match('/\{.*\}/s', $txt, $m) ? json_decode($m[0], true) : null;
        if (!is_array($raw)) {
            return [null, $fail];
        }
        return [self::clean($raw, $text, $now), ''];
    }

    /**
     * Rien de ce que renvoie l'IA n'est pris tel quel : chaque champ est vérifié et borné.
     *
     * @param array<string,mixed> $r
     * @return array<string,mixed>
     */
    public static function clean(array $r, string $said, \DateTimeImmutable $now): array
    {
        $s = static fn ($v, int $n = 160): string => trim(mb_substr(sanitize_text_field(is_scalar($v) ? (string) $v : ''), 0, $n));
        $in = static fn ($v, array $ok): string => in_array((string) (is_scalar($v) ? $v : ''), $ok, true) ? (string) $v : '';
        $int = static fn ($v, int $min, int $max): ?int => is_numeric($v) && (int) $v >= $min && (int) $v <= $max ? (int) $v : null;
        $today = $now->format('Y-m-d');
        $date = static function ($v) use ($today): string {
            $v = is_string($v) ? $v : '';
            $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            return $d && $d->format('Y-m-d') === $v && $v >= $today && $v <= (new \DateTimeImmutable($today))->modify('+18 months')->format('Y-m-d') ? $v : '';
        };
        $time = static fn ($v): string => is_string($v) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v : '';
        $flight = static function ($v): string {
            $f = strtoupper(preg_replace('/\s+/', '', is_string($v) ? $v : '') ?? '');
            return preg_match('/^[A-Z0-9]{2,3}\d{1,4}[A-Z]?$/', $f) ? $f : '';
        };
        $c = is_array($r['concierge'] ?? null) ? $r['concierge'] : [];
        $ages = array_values(array_filter(array_map(static fn ($a) => is_numeric($a) ? max(0, min(11, (int) $a)) : null, array_slice(is_array($r['children_ages'] ?? null) ? $r['children_ages'] : [], 0, 6)), static fn ($a) => $a !== null));
        $out = [
            'intent'            => $in($r['intent'] ?? '', self::INTENTS) ?: 'other',
            'origin'            => $s($r['origin'] ?? ''),
            'origin_place'      => $in($r['origin_place'] ?? '', self::PLACES),
            'destination'       => $s($r['destination'] ?? ''),
            'destination_place' => $in($r['destination_place'] ?? '', self::PLACES),
            'date'              => $date($r['date'] ?? ''),
            'time'              => $time($r['time'] ?? ''),
            'flight'            => $flight($r['flight'] ?? ''),
            'train'             => $s($r['train'] ?? '', 12),
            'passengers'        => $int($r['passengers'] ?? null, 1, 60),
            'bags'              => $int($r['bags'] ?? null, 0, 40),
            'tier'              => $in($r['tier'] ?? '', ['c', 'e', 's', 'v']),
            'dur'               => $in($r['dur'] ?? '', self::DURS),
            'hours'             => $int($r['hours'] ?? null, 3, 24),
            'days'              => $int($r['days'] ?? null, 2, 30),
            'return_date'       => $date($r['return_date'] ?? ''),
            'return_time'       => $time($r['return_time'] ?? ''),
            'return_flight'     => $flight($r['return_flight'] ?? ''),
            'children_ages'     => $ages,
            'note'              => $s($r['note'] ?? '', 500),
            'summary'           => $s($r['summary'] ?? '', 300),
            'concierge'         => [
                'kind'        => $in($c['kind'] ?? '', self::KINDS) ?: 'conciergerie',
                'destination' => $s($c['destination'] ?? ''),
                'date_start'  => $date($c['date_start'] ?? ''),
                'date_end'    => $date($c['date_end'] ?? ''),
                'travellers'  => $int($c['travellers'] ?? null, 1, 60),
                'wishes'      => $s($c['wishes'] ?? '', 1000) ?: $s($said, 1000),
            ],
            'said'              => $s($said, 1200),
        ];
        $out['missing'] = array_values(array_intersect(['date', 'time', 'origin', 'destination'], is_array($r['missing'] ?? null) ? array_map('strval', $r['missing']) : []));
        return $out;
    }
}
