<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

/**
 * Portefeuille de cartes du client (Mon espace › Profil › Mes cartes). Les cartes vivent chez Stripe : ici, seulement
 * l'usage que le client leur donne (personnel ou professionnel) et sa carte préférée pour chaque usage.
 */
final class CardWallet
{
    public const USAGES = ['perso' => ['Usage personnel', 'Personal use'], 'pro' => ['Usage professionnel', 'Business use']];

    public static function key(string $contactId): string
    {
        return 'fcp_cards_' . md5($contactId);
    }

    /** @return array{meta:array<string,array<string,string>>,default:array<string,string>} */
    public static function read(string $contactId): array
    {
        $w = get_option(self::key($contactId), []);
        return ['meta' => is_array($w['meta'] ?? null) ? $w['meta'] : [], 'default' => is_array($w['default'] ?? null) ? $w['default'] : []];
    }

    /** @param array{meta:array<string,array<string,string>>,default:array<string,string>} $w */
    private static function write(string $contactId, array $w): void
    {
        update_option(self::key($contactId), $w, false);
    }

    public static function usage(string $u): string
    {
        return isset(self::USAGES[$u]) ? $u : 'perso';
    }

    /**
     * Vue des cartes Stripe pour Mon espace, avec usage et préférée. Une carte sans usage noté est personnelle.
     *
     * @param array<int,array<string,mixed>> $stripeCards objets PaymentMethod de Stripe
     * @return array<int,array<string,mixed>>
     */
    public static function view(string $contactId, array $stripeCards, ?string $today = null): array
    {
        $today ??= gmdate('Y-m');
        $w = self::read($contactId);
        $out = [];
        foreach ($stripeCards as $pm) {
            $id = (string) ($pm['id'] ?? '');
            $c = is_array($pm['card'] ?? null) ? $pm['card'] : [];
            if (!preg_match('/^pm_[A-Za-z0-9]+$/', $id) || $c === []) {
                continue;
            }
            $usage = self::usage((string) ($w['meta'][$id]['usage'] ?? 'perso'));
            $exp = sprintf('%04d-%02d', (int) ($c['exp_year'] ?? 0), (int) ($c['exp_month'] ?? 0));
            $out[] = ['id' => $id, 'brand' => (string) ($c['brand'] ?? 'card'), 'last4' => preg_replace('/\D/', '', (string) ($c['last4'] ?? '')),
                'exp' => sprintf('%02d/%02d', (int) ($c['exp_month'] ?? 0), ((int) ($c['exp_year'] ?? 0)) % 100), 'expired' => $exp < $today,
                'usage' => $usage, 'default' => ($w['default'][$usage] ?? '') === $id];
        }
        // Une seule carte pour un usage : elle est la préférée.
        foreach (array_keys(self::USAGES) as $u) {
            $same = array_keys(array_filter($out, static fn ($x) => $x['usage'] === $u && !$x['expired']));
            if (count($same) >= 1 && !array_filter($out, static fn ($x) => $x['usage'] === $u && $x['default'])) {
                $out[$same[0]]['default'] = true;
            }
        }
        return $out;
    }

    /** Carte conseillée pour un usage. @param array<int,array<string,mixed>> $view */
    public static function preferred(array $view, string $usage): ?array
    {
        foreach ($view as $c) {
            if ($c['usage'] === $usage && $c['default'] && !$c['expired']) {
                return $c;
            }
        }
        return null;
    }

    public static function setUsage(string $contactId, string $pmId, string $usage): void
    {
        $w = self::read($contactId);
        $old = (string) ($w['meta'][$pmId]['usage'] ?? '');
        $w['meta'][$pmId] = ['usage' => self::usage($usage)];
        if ($old !== '' && ($w['default'][$old] ?? '') === $pmId && $old !== $usage) {
            unset($w['default'][$old]);
        }
        self::write($contactId, $w);
    }

    public static function setDefault(string $contactId, string $pmId, string $usage): void
    {
        $w = self::read($contactId);
        $w['default'][self::usage($usage)] = $pmId;
        self::write($contactId, $w);
    }

    public static function forget(string $contactId, string $pmId): void
    {
        $w = self::read($contactId);
        unset($w['meta'][$pmId]);
        foreach ($w['default'] as $u => $id) {
            if ($id === $pmId) {
                unset($w['default'][$u]);
            }
        }
        self::write($contactId, $w);
    }
}
