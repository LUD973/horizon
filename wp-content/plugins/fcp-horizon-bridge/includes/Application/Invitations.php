<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

/**
 * Invitation nominative préparée par la Maison : un proche d'un client (ou d'un partenaire), dont on ne connaît
 * encore que le prénom et le nom. La Maison la confie à la personne qui recommande, qui la transmet ; le proche
 * ouvre son invitation à son nom, ajoute son e-mail et son téléphone, et son compte est ouvert, rattaché à la
 * personne qui l'a recommandé. Aucune fiche client n'existe tant que le proche ne s'est pas inscrit.
 *
 * Option « fcp_invitations » (V1, sans migration). Une invitation sert une fois et expire au bout de 60 jours.
 */
final class Invitations
{
    public const OPTION = 'fcp_invitations';
    public const TTL_DAYS = 60;
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        $raw = get_option(self::OPTION, []);
        $out = [];
        foreach (is_array($raw) ? $raw : [] as $i) {
            if (is_array($i) && preg_match('/^[a-z2-9]{12}$/', (string) ($i['id'] ?? ''))) {
                $i['status'] = self::status($i);
                $out[] = $i;
            }
        }
        return $out;
    }

    /** @param array<string,mixed> $i */
    public static function status(array $i, ?string $today = null): string
    {
        $today ??= wp_date('Y-m-d');
        if (!empty($i['cancelled'])) {
            return 'cancelled';
        }
        if (!empty($i['contact'])) {
            return 'joined';
        }
        if ((string) ($i['expires'] ?? '') < $today) {
            return 'expired';
        }
        if (!empty($i['opened'])) {
            return 'opened';
        }
        return !empty($i['sent']) ? 'sent' : 'prepared';
    }

    /** @param array<int,array<string,mixed>> $list */
    private static function save(array $list): void
    {
        foreach ($list as &$i) {
            unset($i['status']);
        }
        unset($i);
        update_option(self::OPTION, array_slice(array_values($list), -1000), false);
    }

    /**
     * @param array<string,mixed> $in  first, last, lang, note
     * @param array<string,mixed> $who code, label, contact, org
     * @return array<string,mixed>|string invitation ou message d'erreur
     */
    public static function create(array $in, array $who)
    {
        $t = static fn (string $k, int $n): string => trim(mb_substr(wp_strip_all_tags((string) ($in[$k] ?? '')), 0, $n));
        $first = $t('first', 60);
        $last = $t('last', 60);
        if (mb_strlen($first) < 2) {
            return 'Indiquez le prénom de la personne invitée.';
        }
        if (!preg_match('/^[a-z2-9]{8}$/', (string) ($who['code'] ?? '')) || (string) ($who['label'] ?? '') === '') {
            return 'Choisissez la personne qui recommande.';
        }
        $list = self::all();
        $id = '';
        for ($k = 0; $k < 5; $k++) {
            $id = '';
            for ($j = 0; $j < 12; $j++) {
                $id .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            if (self::find($id) === null) {
                break;
            }
        }
        $inv = [
            'id' => $id, 'civ' => \FCP\Horizon\Domain\FounderLetter::civ($in['civ'] ?? ''), 'first' => $first, 'last' => $last, 'lang' => ($in['lang'] ?? '') === 'en' ? 'en' : 'fr', 'note' => $t('note', 300),
            'code' => (string) $who['code'], 'by' => mb_substr((string) $who['label'], 0, 120), 'by_contact' => (string) ($who['contact'] ?? ''), 'by_org' => (string) ($who['org'] ?? ''),
            'created' => wp_date('Y-m-d'), 'expires' => wp_date('Y-m-d', time() + self::TTL_DAYS * DAY_IN_SECONDS),
            'sent' => '', 'opened' => '', 'contact' => '', 'joined' => '', 'cancelled' => '', 'author' => mb_substr((string) ($in['author'] ?? ''), 0, 60),
        ] + self::reserved($in);
        $list[] = $inv;
        self::save($list);
        $inv['status'] = 'prepared';
        return $inv;
    }

    /**
     * Ce que la Maison réserve à l'invité, appliqué à son compte dès son inscription : statut, attentions
     * (avec une date de fin facultative) et un mot d'accueil personnel qu'il lit sur son invitation.
     *
     * @param array<string,mixed> $in
     * @return array{offers:array<int,string>,tier:string,options:array<int,string>,until:string,welcome:string}
     */
    public static function reserved(array $in): array
    {
        $tier = (string) ($in['tier'] ?? '');
        $opts = array_values(array_intersect(array_map('strval', is_array($in['options'] ?? null) ? $in['options'] : []), array_keys(\FCP\Horizon\Domain\ClientProfile::OPTIONS)));
        $until = (string) ($in['until'] ?? '');
        $offers = array_values(array_filter(array_map('strval', is_array($in['offers'] ?? null) ? $in['offers'] : []), static fn ($x) => \FCP\Horizon\Domain\WelcomeOffers::offer($x) !== null));
        return [
            'offers'  => $offers,
            'tier'    => isset(\FCP\Horizon\Domain\ClientTier::TIERS[$tier]) && $tier !== 'standard' ? $tier : '',
            'options' => $opts,
            'until'   => preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) ? $until : '',
            'welcome' => trim(mb_substr(wp_strip_all_tags((string) ($in['welcome'] ?? '')), 0, 280)),
        ];
    }

    /** @return array<string,mixed>|null */
    public static function find(string $id): ?array
    {
        $id = strtolower(trim($id));
        if (!preg_match('/^[a-z2-9]{12}$/', $id)) {
            return null;
        }
        foreach (self::all() as $i) {
            if ($i['id'] === $id) {
                return $i;
            }
        }
        return null;
    }

    /** Invitation encore utilisable (ni annulée, ni expirée, ni déjà utilisée). @return array<string,mixed>|null */
    public static function usable(string $id): ?array
    {
        $i = self::find($id);
        return $i !== null && in_array($i['status'], ['prepared', 'sent', 'opened'], true) ? $i : null;
    }

    /** @param callable(array<string,mixed>):array<string,mixed> $fn */
    private static function update(string $id, callable $fn): ?array
    {
        $list = self::all();
        $out = null;
        foreach ($list as &$i) {
            if ($i['id'] === $id) {
                $i = $fn($i);
                $i['status'] = self::status($i);
                $out = $i;
            }
        }
        unset($i);
        if ($out !== null) {
            self::save($list);
        }
        return $out;
    }

    public static function markSent(string $id): ?array
    {
        return self::update($id, static fn (array $i): array => ['sent' => $i['sent'] ?: wp_date('Y-m-d')] + $i);
    }

    public static function markOpened(string $id): void
    {
        $i = self::usable($id);
        if ($i !== null && $i['opened'] === '') {
            self::update($id, static fn (array $x): array => ['opened' => wp_date('Y-m-d')] + $x);
        }
    }

    /** Le proche a ouvert son compte : l'invitation est utilisée. */
    public static function join(string $id, string $contactId): ?array
    {
        if (self::usable($id) === null || $contactId === '') {
            return null;
        }
        return self::update($id, static fn (array $i): array => ['contact' => $contactId, 'joined' => wp_date('Y-m-d')] + $i);
    }

    public static function renew(string $id): ?array
    {
        return self::update($id, static fn (array $i): array => $i['contact'] !== '' ? $i
            : ['expires' => wp_date('Y-m-d', time() + self::TTL_DAYS * DAY_IN_SECONDS), 'cancelled' => ''] + $i);
    }

    public static function cancel(string $id): ?array
    {
        return self::update($id, static fn (array $i): array => $i['contact'] !== '' ? $i : ['cancelled' => wp_date('Y-m-d')] + $i);
    }

    /** @return array<int,array<string,mixed>> invitations confiées à une personne qui recommande (par son lien) */
    public static function forCode(string $code): array
    {
        return array_values(array_filter(self::all(), static fn (array $i): bool => $i['code'] === strtolower($code) && $i['status'] !== 'cancelled'));
    }

    /** @param array<string,mixed> $i */
    public static function link(array $i): string
    {
        return home_url(($i['lang'] === 'en' ? '/en/my-space/' : '/mon-espace/') . '?de=' . $i['code'] . '&inv=' . $i['id']);
    }
}
