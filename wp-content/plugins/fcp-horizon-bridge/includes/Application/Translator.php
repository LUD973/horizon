<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

/**
 * Traduction des messages chauffeur ↔ client, via le client IA de WordPress (7.0+)
 * et le fournisseur configuré sur le site. Sans fournisseur, le message reste en version originale.
 */
final class Translator
{
    private const NAMES = [
        'fr' => 'French', 'en' => 'English', 'es' => 'Spanish', 'pt' => 'Portuguese', 'it' => 'Italian', 'de' => 'German',
        'nl' => 'Dutch', 'ar' => 'Arabic', 'zh' => 'Simplified Chinese', 'ja' => 'Japanese', 'ko' => 'Korean', 'ru' => 'Russian',
        'he' => 'Hebrew', 'tr' => 'Turkish', 'pl' => 'Polish', 'hi' => 'Hindi', 'th' => 'Thai', 'id' => 'Indonesian',
    ];

    public static function lang(string $raw, string $fallback = 'fr'): string
    {
        $l = strtolower(substr(preg_replace('/[^a-zA-Z]/', '', $raw) ?? '', 0, 2));
        return isset(self::NAMES[$l]) ? $l : $fallback;
    }

    public static function available(): bool
    {
        return function_exists('wp_ai_client_prompt');
    }

    /** Dernier échec du service de traduction (vide si tout va bien). */
    public static function lastError(): string
    {
        return (string) get_transient('fcp_tr_error');
    }

    /** Traduit vers $lang ; null si la traduction est impossible (le texte original sera montré). */
    public static function translate(string $text, string $lang): ?string
    {
        $text = trim($text);
        if ($text === '' || !isset(self::NAMES[$lang])) {
            return null;
        }
        if (!self::available()) {
            set_transient('fcp_tr_error', 'Client IA de WordPress absent', HOUR_IN_SECONDS);
            return null;
        }
        $cacheKey = 'fcp_tr_' . md5($lang . '|' . $text);
        $cached = get_transient($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        try {
            $out = wp_ai_client_prompt($text)
                ->using_system_instruction(
                    'You translate short messages exchanged between a private chauffeur and his passenger, for a French luxury '
                    . 'chauffeur service. Translate the message into ' . self::NAMES[$lang] . '. Keep the tone polite and natural, '
                    . 'keep names, addresses, flight numbers and times unchanged. If the message is already in '
                    . self::NAMES[$lang] . ', return it unchanged. Reply with the translation only, no quotes, no comment.'
                )
                ->using_temperature(0.1)
                ->generate_text();
        } catch (\Throwable $e) {
            set_transient('fcp_tr_error', mb_substr($e->getMessage(), 0, 200), HOUR_IN_SECONDS);
            \FCP\Horizon\Support\Logger::error('Translation failed', ['error' => $e->getMessage()]);
            return null;
        }
        if (is_object($out) && method_exists($out, 'get_error_message')) {
            set_transient('fcp_tr_error', mb_substr((string) $out->get_error_message(), 0, 200), HOUR_IN_SECONDS);
            \FCP\Horizon\Support\Logger::error('Translation failed', ['error' => (string) $out->get_error_message()]);
            return null;
        }
        if (!is_string($out) || trim($out) === '') {
            set_transient('fcp_tr_error', 'Réponse vide du fournisseur IA', HOUR_IN_SECONDS);
            return null;
        }
        delete_transient('fcp_tr_error');
        $out = trim(mb_substr($out, 0, 2000));
        set_transient($cacheKey, $out, WEEK_IN_SECONDS);
        return $out;
    }
}
