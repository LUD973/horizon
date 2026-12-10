<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Charte Chauffeur French Class Prestige (Chauffeur Excellence System V1, Annexe A).
 * Lue et acceptée avant tout dépôt de dossier ; l'acceptation est datée et gardée dans la fiche du chauffeur.
 * Changer le texte = changer VERSION : chaque chauffeur est alors invité à relire et accepter la nouvelle version.
 */
final class DriverCharter
{
    public const VERSION = '2026-12';

    /** @return array{version:string,title:string,intro:string,sections:array<int,array{title:string,items:array<int,string>}>,closing:string} */
    public static function text(bool $en = false): array
    {
        if ($en) {
            return [
                'version' => self::VERSION,
                'title' => 'French Class Prestige Chauffeur Charter',
                'intro' => 'I join French Class Prestige as a chauffeur. I understand that I do not transport people: I carry their time, their peace of mind, their image and their privacy, and at every moment I am the Maison. I commit to embody its ten values: Excellence, Responsibility, Sobriety, Anticipation, Discretion, Loyalty, Punctuality, Elegance, Kindness, Confidentiality.',
                'sections' => [
                    ['title' => 'I commit to', 'items' => [
                        'Welcome every client as a host welcomes a distinguished guest, and make myself forgotten once everything is settled.',
                        'Present myself impeccably — person, attire, vehicle — at every pick-up.',
                        'Be on site 10 minutes before the agreed time, and warn of any setback before it happens, never after.',
                        'Drive for my passenger’s comfort and safety, never for myself.',
                        'Put people’s safety before any other consideration.',
                    ]],
                    ['title' => 'Without exception, I will never', 'items' => [
                        'Drive under the influence of alcohol or drugs, or when unfit to drive.',
                        'Hold my phone while driving.',
                        'Disclose, post or photograph anything concerning a client.',
                        'Publicly recognise, betray or expose a client, especially a VIP.',
                        'Search or use a client’s belongings.',
                        'Accept a payment outside the agreed framework, or divert a client from the Maison.',
                        'Miss a mission without warning.',
                    ]],
                ],
                'closing' => 'I understand that a disqualifying fault leads to immediate suspension, and that my certification follows my quality score.',
            ];
        }
        return [
            'version' => self::VERSION,
            'title' => 'Charte Chauffeur French Class Prestige',
            'intro' => 'Je rejoins French Class Prestige comme chauffeur. Je comprends que je ne transporte pas des personnes : je porte leur temps, leur tranquillité, leur image et leur confidentialité, et qu’à chaque instant, je suis la Maison. Je m’engage à incarner ses dix valeurs : Excellence, Responsabilité, Sobriété, Anticipation, Discrétion, Loyauté, Ponctualité, Élégance, Bienveillance, Confidentialité.',
            'sections' => [
                ['title' => 'Je m’engage à', 'items' => [
                    'Recevoir chaque client comme un hôte reçoit un invité de marque, et me faire oublier quand tout est réglé.',
                    'Me présenter irréprochable — corps, tenue, véhicule — à chaque prise en charge.',
                    'Être présent 10 minutes avant l’heure convenue, et informer avant tout aléa, jamais après.',
                    'Conduire pour le confort et la sécurité de mon passager, jamais pour moi.',
                    'Protéger la sécurité des personnes avant toute autre considération.',
                ]],
                ['title' => 'Je m’engage, sans exception, à ne jamais', 'items' => [
                    'Conduire sous l’emprise de l’alcool, de stupéfiants ou en état d’inaptitude.',
                    'Utiliser mon téléphone en main au volant.',
                    'Divulguer, publier ou photographier quoi que ce soit concernant un client.',
                    'Reconnaître publiquement, trahir ou exposer un client, en particulier un VIP.',
                    'Fouiller ou exploiter les affaires d’un client.',
                    'Accepter un paiement hors cadre ou détourner un client de la Maison.',
                    'Manquer une mission sans prévenir.',
                ]],
            ],
            'closing' => 'Je comprends qu’une faute éliminatoire entraîne la suspension immédiate, et que ma certification suit mon score qualité.',
        ];
    }

    /** Acceptation enregistrée : version, date, empreinte (jamais l'adresse IP en clair). */
    public static function acceptance(string $ip): array
    {
        return ['v' => self::VERSION, 'at' => gmdate('c'), 'ip' => substr(hash('sha256', $ip . '|' . wp_salt('auth')), 0, 16)];
    }

    /** @param mixed $raw */
    public static function clean($raw): array
    {
        if (!is_array($raw) || !preg_match('/^\d{4}-\d{2}$/', (string) ($raw['v'] ?? '')) || !preg_match('/^\d{4}-\d{2}-\d{2}T/', (string) ($raw['at'] ?? ''))) {
            return [];
        }
        return ['v' => (string) $raw['v'], 'at' => (string) $raw['at'], 'ip' => preg_replace('/[^a-f0-9]/', '', (string) ($raw['ip'] ?? '')) ?? ''];
    }

    public static function upToDate(array $c): bool
    {
        return ($c['charter']['v'] ?? '') === self::VERSION;
    }
}
