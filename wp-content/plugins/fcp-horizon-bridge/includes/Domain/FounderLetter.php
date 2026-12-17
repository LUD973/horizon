<?php
declare(strict_types=1);

namespace FCP\Horizon\Domain;

use FCP\Horizon\Support\PersonName;

/**
 * Lettre du fondateur : affichée une seule fois, à la toute première connexion d'un client à Mon espace.
 *
 * En-tête nominatif avec la civilité et le prénom et le nom saisis par le client
 * (« Chère Madame Carine Sinaï, »). Civilité inconnue : « Carine Sinaï, » (jamais de genre deviné).
 * Trois versions : invité avec une offre de bienvenue (la lettre du fondateur, qui annonce l'offre exclusive),
 * version générique pour toute autre première connexion (aucune offre promise), et lettre au partenaire
 * (hôtel, agence, conciergerie : il confie ses clients à la Maison, il n'en est pas un ; jamais d'offre client).
 */
final class FounderLetter
{
    public const CIVS = ['mme' => ['Madame', 'Mrs'], 'm' => ['Monsieur', 'Mr']];
    private const KEY = 'fcp_letter_';

    public static function civ(mixed $v): string
    {
        $v = is_string($v) ? strtolower(trim($v)) : '';
        return isset(self::CIVS[$v]) ? $v : '';
    }

    /** Première connexion : la lettre attend le client. */
    public static function queue(string $contactId): void
    {
        if ($contactId !== '' && get_option(self::KEY . md5($contactId)) === false) {
            update_option(self::KEY . md5($contactId), ['at' => wp_date('Y-m-d H:i'), 'read' => ''], false);
        }
    }

    public static function pending(string $contactId): bool
    {
        $l = get_option(self::KEY . md5($contactId));
        return is_array($l) && ($l['read'] ?? '') === '';
    }

    public static function markRead(string $contactId): void
    {
        $l = get_option(self::KEY . md5($contactId));
        if (is_array($l) && ($l['read'] ?? '') === '') {
            $l['read'] = wp_date('Y-m-d H:i');
            update_option(self::KEY . md5($contactId), $l, false);
        }
    }

    /** Prénom et nom tels que saisis, avec une majuscule si tout a été tapé en minuscules ou en capitales. */
    public static function fullName(string $first, string $last): string
    {
        return trim(PersonName::first($first) . ' ' . PersonName::first($last));
    }

    /**
     * Contenu de la lettre (pur, testable).
     *
     * @param array<int,string> $offers offres de bienvenue en attente, déjà rédigées
     * @param array{name?:string,trade?:string} $partner compte partenaire (vide : client)
     * @return array{hello:string,paras:array<int,string>,welcome:string,close:string,sign:string,role:string,kicker:string,button:string,offers:array<int,string>,offerTitle:string}
     */
    public static function compose(string $first, string $last, string $civ, bool $en, array $offers, array $partner = []): array
    {
        $name = self::fullName($first, $last);
        $civ = self::civ($civ);
        if ($partner !== []) {
            return self::partner($name, $civ, $en, $partner);
        }
        $hasOffer = $offers !== [];
        if ($en) {
            $hello = ($civ !== '' ? 'Dear ' . self::CIVS[$civ][1] . ' ' : ($name !== '' ? 'Dear ' : 'Dear guest')) . $name . ',';
            $paras = $hasOffer ? [
                'It is with great pleasure that I welcome you to the world of French Class Prestige, where elegance, comfort, discretion and excellence of service are at the heart of every journey.',
                'As founder of the Maison, I am delighted to introduce you to this privileged experience and to offer you an exclusive welcome gift.',
                'May each of your journeys be a true moment of serenity and prestige.',
            ] : [
                'Thank you for the trust you are placing in French Class Prestige. It is with great pleasure that I welcome you to the Maison, where elegance, comfort, discretion and excellence of service are at the heart of every journey.',
                'As founder, I personally ensure that each of your journeys lives up to your expectations. Our team is at your disposal for any request, even the most particular.',
                'May each of your journeys be a true moment of serenity and prestige.',
            ];
            return ['hello' => $hello, 'paras' => $paras, 'welcome' => 'Welcome to French Class Prestige.', 'close' => 'Warmest regards,',
                'sign' => 'Ludovic Simonnet', 'role' => 'Founder', 'kicker' => 'A letter from the founder', 'button' => 'Enter my space',
                'offers' => $offers, 'offerTitle' => 'Your welcome gift'];
        }
        $hello = $civ !== ''
            ? ($civ === 'mme' ? 'Chère ' : 'Cher ') . self::CIVS[$civ][0] . ($name !== '' ? ' ' . $name : '') . ','
            : ($name !== '' ? $name . ',' : 'Bonjour,');
        // Invité avec une offre de bienvenue : la lettre du fondateur. Sinon : la version générique.
        $paras = $hasOffer ? [
            'C’est avec grand plaisir que je vous accueille dans l’univers de French Class Prestige, où l’élégance, le confort, la discrétion et l’excellence du service sont au cœur de chaque déplacement.',
            'En tant que fondateur de la Maison, je suis heureux de vous faire découvrir cette expérience privilégiée et de vous faire bénéficier d’une offre de bienvenue exclusive.',
            'Que chacun de vos voyages soit un véritable moment de sérénité et de prestige.',
        ] : [
            'Je vous remercie de la confiance que vous accordez à French Class Prestige. C’est avec grand plaisir que je vous accueille au sein de la Maison, où l’élégance, le confort, la discrétion et l’excellence du service sont au cœur de chaque déplacement.',
            'En tant que fondateur, je veille personnellement à ce que chacun de vos trajets soit à la hauteur de vos attentes. Notre équipe reste à votre écoute pour toute demande, même la plus particulière.',
            'Que chacun de vos voyages soit un véritable moment de sérénité et de prestige.',
        ];
        return ['hello' => $hello, 'paras' => $paras, 'welcome' => 'Bienvenue chez French Class Prestige.', 'close' => 'Bien chaleureusement,',
            'sign' => 'Ludovic Simonnet', 'role' => 'Fondateur', 'kicker' => 'Une lettre du fondateur', 'button' => 'Entrer dans mon espace',
            'offers' => $offers, 'offerTitle' => 'Votre offre de bienvenue'];
    }

    /**
     * @param array{name?:string,trade?:string} $p
     * @return array{hello:string,paras:array<int,string>,welcome:string,close:string,sign:string,role:string,kicker:string,button:string,offers:array<int,string>,offerTitle:string}
     */
    private static function partner(string $name, string $civ, bool $en, array $p): array
    {
        $org = trim((string) ($p['name'] ?? ''));
        $agency = ($p['trade'] ?? '') === 'agency';
        if ($en) {
            $hello = ($civ !== '' ? 'Dear ' . self::CIVS[$civ][1] . ' ' : ($name !== '' ? 'Dear ' : 'Dear partner')) . $name . ',';
            return ['hello' => $hello, 'paras' => [
                'Thank you for joining the partners of French Class Prestige' . ($org !== '' ? ', with ' . $org : '') . '. It is an honour to be among those to whom you entrust your clients.',
                'As founder, I personally ensure that each of them is welcomed with the same care as our own guests: punctuality, discretion, attention to the smallest detail. Our team is at your disposal for every request, even the most particular.'
                    . ($agency ? ' Your journeys will also find their place in the Maison’s Selection.' : ''),
                'May our collaboration be a long one, worthy of the trust your clients place in you.',
            ], 'welcome' => 'Welcome among the partners of the Maison.', 'close' => 'Warmest regards,',
                'sign' => 'Ludovic Simonnet', 'role' => 'Founder', 'kicker' => 'A letter from the founder', 'button' => 'Enter my partner space',
                'offers' => [], 'offerTitle' => ''];
        }
        $hello = $civ !== ''
            ? ($civ === 'mme' ? 'Chère ' : 'Cher ') . self::CIVS[$civ][0] . ($name !== '' ? ' ' . $name : '') . ','
            : ($name !== '' ? $name . ',' : 'Bonjour,');
        return ['hello' => $hello, 'paras' => [
            'Je vous remercie de rejoindre les partenaires de French Class Prestige' . ($org !== '' ? ', avec ' . $org : '') . '. C’est un honneur de compter parmi ceux à qui vous confiez vos clients.',
            'En tant que fondateur, je veille personnellement à ce que chacun d’eux soit accueilli avec la même exigence que nos propres hôtes : ponctualité, discrétion, attention au moindre détail. Notre équipe reste à votre écoute pour chaque demande, même la plus particulière.'
                . ($agency ? ' Vos voyages trouveront aussi leur place dans la Sélection de la Maison.' : ''),
            'Que notre collaboration soit longue, et à la hauteur de la confiance que vos clients vous accordent.',
        ], 'welcome' => 'Bienvenue parmi les partenaires de la Maison.', 'close' => 'Bien chaleureusement,',
            'sign' => 'Ludovic Simonnet', 'role' => 'Fondateur', 'kicker' => 'Une lettre du fondateur', 'button' => 'Entrer dans mon espace partenaire',
            'offers' => [], 'offerTitle' => ''];
    }
}
