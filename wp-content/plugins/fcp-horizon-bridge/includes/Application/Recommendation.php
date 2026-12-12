<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\PersonName;

/**
 * « Recommander la Maison » : l'invitation est NOMINATIVE.
 *
 * Chaque client a un lien personnel ; s'il agit pour sa société, un second lien au nom de la société.
 * Le proche qui l'ouvre voit « Invitation de Ludovic Simonnet » (ou « Claire Durand · Maison Vendôme »),
 * l'aperçu WhatsApp/Messages porte ce nom, et la lettre de bienvenue le remercie nommément.
 *
 * Version 1, sans migration : options WordPress (non chargées automatiquement).
 *  - fcp_rcode_<md5(contact|org)> → code ; fcp_rcodeinv_<code> → ['c' => contact, 'o' => org|''] ;
 *  - fcp_ref_<md5(invité)> → nom affiché (WelcomeEmail::referrerKey) ; fcp_refby_<md5(invité)> → ['c','o'] ;
 *  - fcp_refs_<code> → invités arrivés par ce lien.
 * Jamais de vocabulaire « parrainage », « code promo » ni « réduction ».
 */
final class Recommendation
{
    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function codeFor(string $contactId, string $orgId = ''): string
    {
        $key = 'fcp_rcode_' . md5($contactId . '|' . $orgId);
        $code = (string) get_option($key, '');
        if ($orgId === '' && !preg_match('/^[a-z2-9]{8}$/', $code)) {
            $code = (string) get_option('fcp_rcode_' . md5($contactId), ''); // liens créés avant les liens société
        }
        if (preg_match('/^[a-z2-9]{8}$/', $code)) {
            return $code;
        }
        for ($i = 0; $i < 5; $i++) {
            $code = '';
            for ($j = 0; $j < 8; $j++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            if (get_option('fcp_rcodeinv_' . $code, '') === '') {
                break;
            }
        }
        update_option('fcp_rcodeinv_' . $code, ['c' => $contactId, 'o' => $orgId], false);
        update_option($key, $code, false);
        return $code;
    }

    /** Lien d'un chauffeur de la Maison pour faire découvrir French Class Prestige à son entourage. */
    public static function codeForDriver(string $driverId): string
    {
        $key = 'fcp_rcode_d_' . md5($driverId);
        $code = (string) get_option($key, '');
        if (preg_match('/^[a-z2-9]{8}$/', $code)) {
            return $code;
        }
        for ($i = 0; $i < 5; $i++) {
            $code = '';
            for ($j = 0; $j < 8; $j++) {
                $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            if (get_option('fcp_rcodeinv_' . $code, '') === '') {
                break;
            }
        }
        update_option('fcp_rcodeinv_' . $code, ['c' => '', 'o' => '', 'd' => $driverId], false);
        update_option($key, $code, false);
        return $code;
    }

    /** @return array{c:string,o:string,d:string}|null */
    public static function resolveFull(string $code): ?array
    {
        $code = strtolower(trim($code));
        if (!preg_match('/^[a-z2-9]{8}$/', $code)) {
            return null;
        }
        $v = get_option('fcp_rcodeinv_' . $code, '');
        $r = is_array($v) ? ['c' => (string) ($v['c'] ?? ''), 'o' => (string) ($v['o'] ?? ''), 'd' => (string) ($v['d'] ?? '')] : ['c' => (string) $v, 'o' => '', 'd' => ''];
        if ($r['d'] !== '' && preg_match('/^[a-z0-9]{1,16}$/', $r['d'])) {
            return $r;
        }
        return preg_match('/^[0-9a-f-]{36}$/', $r['c']) ? $r : null;
    }

    /** Contact qui recommande. */
    public static function resolve(string $code): ?string
    {
        return self::resolveFull($code)['c'] ?? null;
    }

    /** « Ludovic Simonnet ». */
    public static function fullName(array $c): string
    {
        return trim(PersonName::first((string) ($c['first_name'] ?? '')) . ' ' . PersonName::first((string) ($c['last_name'] ?? '')));
    }

    /** « Ludovic S. » : pour la liste des invités vue par celui qui recommande. */
    public static function shortName(array $c): string
    {
        $last = PersonName::first((string) ($c['last_name'] ?? ''));
        return trim(PersonName::first((string) ($c['first_name'] ?? '')) . ($last !== '' ? ' ' . mb_substr($last, 0, 1) . '.' : ''));
    }

    /** « Ludovic Simonnet » ou « Claire Durand, de Maison Vendôme » (« Claire Durand of Maison Vendôme »). */
    public static function display(string $person, string $company, bool $en = false): string
    {
        $company = trim($company);
        if ($company === '') {
            return $person;
        }
        return $person === '' ? $company : $person . ($en ? ' of ' : ', de ') . $company;
    }

    /**
     * Nom et société d'un lien, lus en base.
     *
     * @return array{person:string,company:string,contact:string,org:string}|null
     */
    public static function lookup(string $code, ?PortalRepository $repo = null, ?SupabaseClient $db = null): ?array
    {
        $r = self::resolveFull($code);
        if ($r === null) {
            return null;
        }
        if ($r['d'] !== '') {
            // Un chauffeur de la Maison : son nom tel que la Maison l'a enregistré, tant qu'il fait partie de l'équipe.
            $d = \FCP\Horizon\Domain\Chauffeurs::find($r['d']);
            return $d !== null && $d['active'] ? ['person' => (string) $d['name'], 'company' => '', 'contact' => '', 'org' => '', 'driver' => $r['d']] : null;
        }
        $db ??= new SupabaseClient(Config::fromEnvironment());
        $repo ??= new PortalRepository($db);
        $c = $repo->findContact($r['c']);
        if ($c === null) {
            return null;
        }
        $company = '';
        if ($r['o'] !== '') {
            $o = $db->select('organizations', ['id' => 'eq.' . $r['o'], 'select' => 'name', 'limit' => '1']);
            $company = trim((string) ($o[0]['name'] ?? ''));
        }
        return ['person' => self::fullName($c), 'company' => $company, 'contact' => $r['c'], 'org' => $r['o']];
    }

    /** Nouveau client arrivé par un lien : la Maison retient qui l'a recommandé (et pour quelle société). */
    public static function record(string $guestId, string $code, array $who, bool $en = false): void
    {
        if ($guestId === ($who['contact'] ?? '')) {
            return;
        }
        $name = self::display((string) ($who['person'] ?? ''), (string) ($who['company'] ?? ''), $en);
        if ($name === '') {
            return;
        }
        update_option(WelcomeEmail::referrerKey($guestId), mb_substr($name, 0, 120), false);
        update_option('fcp_refby_' . md5($guestId), ['c' => (string) ($who['contact'] ?? ''), 'o' => (string) ($who['org'] ?? ''), 'd' => (string) ($who['driver'] ?? '')], false);
        // Apporteur (Ambassadeur, partenaire, entreprise, campagne) : ses offres de bienvenue sont réservées au nouveau client.
        $link = \FCP\Horizon\Domain\WelcomeOffers::link($code);
        if ($link !== null && $link['offers'] !== [] && \FCP\Horizon\Domain\WelcomeOffers::open($code)
            && \FCP\Horizon\Domain\WelcomeOffers::grant($guestId, $link['offers'], $name, $code) > 0) {
            \FCP\Horizon\Domain\WelcomeOffers::count($code);
        }
        // La Maison et la personne qui a recommandé sont prévenues (une seule fois : ce lien n'est enregistré qu'à l'arrivée).
        if (!in_array($guestId, array_column(self::guests($code), 'id'), true) && ($who['driver'] ?? '') === '') {
            ReferralNotice::joined($guestId, $who, $name);
        }
        $k = 'fcp_refs_' . strtolower($code);
        $list = get_option($k, []);
        $list = is_array($list) ? $list : [];
        if (!in_array($guestId, array_column($list, 'id'), true)) {
            $list[] = ['id' => $guestId, 'at' => gmdate('Y-m-d')];
            update_option($k, array_slice($list, -200), false);
        }
    }

    /** @return array<int,array{id:string,at:string}> */
    public static function guests(string $code): array
    {
        $l = get_option('fcp_refs_' . strtolower($code), []);
        return is_array($l) ? $l : [];
    }

    /**
     * Aperçu du lien partagé (WhatsApp, Messages, Mail) : « Ludovic Simonnet vous invite chez French Class Prestige ».
     * Ne s'applique qu'aux pages Mon espace ouvertes avec ?de=<code valide>.
     */
    public static function registerPreview(): void
    {
        $title = static function ($t) {
            $n = self::previewName();
            return $n === null ? $t : ($n['en'] ? $n['name'] . ' invites you to French Class Prestige' : $n['name'] . ' vous invite chez French Class Prestige');
        };
        $desc = static function ($d) {
            $n = self::previewName();
            return $n === null ? $d : ($n['en'] ? 'A personal invitation. You will be welcomed on behalf of ' . $n['name'] . ', with the same care.' : 'Une invitation personnelle. Vous serez accueilli de la part de ' . $n['name'] . ', avec la même attention.');
        };
        add_filter('wpseo_opengraph_title', $title);
        add_filter('wpseo_twitter_title', $title);
        add_filter('wpseo_opengraph_desc', $desc);
        add_filter('wpseo_twitter_description', $desc);
    }

    /** @return array{name:string,en:bool}|null */
    private static function previewName(): ?array
    {
        static $memo = false;
        if ($memo !== false) {
            return $memo;
        }
        $memo = null;
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $de = isset($_GET['de']) ? (string) wp_unslash($_GET['de']) : '';
        if ($de === '' || !preg_match('#^/(mon-espace|en/my-space)/?$#', $path)) {
            return null;
        }
        try {
            $w = self::lookup($de);
        } catch (\Throwable $e) {
            return null;
        }
        $en = str_starts_with($path, '/en/');
        $name = $w !== null ? self::display($w['person'], $w['company'], $en) : '';
        $memo = $name !== '' ? ['name' => $name, 'en' => $en] : null;
        return $memo;
    }
}
