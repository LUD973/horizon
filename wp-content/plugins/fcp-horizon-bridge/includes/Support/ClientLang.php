<?php
declare(strict_types=1);

namespace FCP\Horizon\Support;

/**
 * Langue des documents remis au client (devis, PDF, reçu, avis, e-mails de devis).
 *
 * Le texte français reste écrit dans le document ; t() en donne la version anglaise pendant le rendu d'un client
 * anglophone. Les compléments (%s) sont insérés après la traduction. Le test ClientLangTest refuse toute phrase
 * française passée à t() qui n'a pas sa version anglaise : les deux langues restent synchrones.
 */
final class ClientLang
{
    private static bool $en = false;
    /** @var array<string,string> */
    private static array $own = [];
    /** @var array<string,string>|null */
    private static ?array $map = null;

    public static function en(): bool
    {
        return self::$en;
    }

    /** @param array<string,string> $own traductions propres au document (textes saisis par la Maison)
     * Exécute un rendu dans la langue du client, puis rétablit la langue précédente. */
    public static function run(bool $en, callable $fn, array $own = []): mixed
    {
        [$was, $wasOwn] = [self::$en, self::$own];
        self::$en = $en;
        self::$own = $own;
        try {
            return $fn();
        } finally {
            self::$en = $was;
            self::$own = $wasOwn;
        }
    }

    /** @param string|int|float ...$args */
    public static function t(string $fr, ...$args): string
    {
        $s = self::$en ? (self::map()[$fr] ?? $fr) : $fr;
        return $args === [] ? $s : vsprintf($s, $args);
    }

    /** @return array<string,string> */
    public static function map(): array
    {
        return self::$map ??= require __DIR__ . '/lang-en.php';
    }

    /**
     * Texte saisi par la Maison (titre, détail, mot d'introduction) : traduction faite à l'envoi (translateAll),
     * sinon libellés connus. À défaut, le texte d'origine est montré.
     */
    public static function free(string $text): string
    {
        if (!self::$en || trim($text) === '') {
            return $text;
        }
        return self::$own[$text] ?? self::known($text) ?? $text;
    }

    /** Libellé courant traduit sans service extérieur ; null s'il reste du français. */
    private static function known(string $text): ?string
    {
        $en = \FCP\Horizon\Domain\ServiceLabel::text($text, true);
        return self::french($en) ? null : $en;
    }

    public static function french(string $s): bool
    {
        return preg_match('/[àçèêùœ]|\b(le|la|les|des|du|et|avec|pour|votre|vos|vous|nous|une?|par|dans|sur)\b/iu', $s) === 1;
    }

    /**
     * Traduit à l'envoi les textes saisis par la Maison (service de traduction du site). Seules les traductions
     * réussies sont gardées ; appelé une fois par version, jamais pendant la lecture du client.
     * @param string[] $texts @return array<string,string>
     */
    public static function translateAll(array $texts): array
    {
        $out = [];
        foreach (array_unique(array_filter(array_map('trim', $texts))) as $t) {
            if (self::known($t) !== null) {
                continue;
            }
            $en = \FCP\Horizon\Application\Translator::translate($t, 'en');
            if ($en !== null) {
                $out[$t] = $en;
            }
        }
        return $out;
    }

    /** « 12,5 » en français, « 12.5 » en anglais. */
    public static function num(string $n): string
    {
        return self::$en ? $n : str_replace('.', ',', $n);
    }

    /** « 12 janvier 2027 » ou « 12 January 2027 ». */
    public static function date(int $ts, string $fr, string $en): string
    {
        return self::$en ? (new \DateTimeImmutable('@' . $ts))->setTimezone(wp_timezone())->format($en) : (string) wp_date($fr, $ts);
    }
}
