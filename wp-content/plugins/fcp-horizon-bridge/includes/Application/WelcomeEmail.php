<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\EmailLayout;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\PersonName;

/**
 * Lettre de bienvenue de la Maison : l'expérience commence dès ce premier message.
 *
 * Trois façons d'arriver, trois premières phrases :
 *  - invité par la Maison (compte créé dans la Console) ;
 *  - recommandé par un client (« M. Lambert nous a fait l'honneur de nous recommander auprès de vous ») ;
 *  - venu de lui-même, en créant son espace (envoyée une seule fois, après la première connexion).
 * Le reste de la lettre est commun : l'espace, les préférences transmises à chaque chauffeur, une équipe joignable.
 */
final class WelcomeEmail
{
    public const INVITED = 'invited';
    public const SPONTANEOUS = 'spontaneous';
    /** Première réservation payée sur le site. */
    public const BOOKED = 'booked';

    public function __construct(private Config $config)
    {
    }

    /** Option qui retient « qui a recommandé la Maison » à ce client (en attendant la table des recommandations). */
    public static function referrerKey(string $contactId): string
    {
        return 'fcp_ref_' . md5($contactId);
    }

    public static function cleanReferrer(string $v): string
    {
        $v = trim(preg_replace('/\s+/u', ' ', wp_strip_all_tags($v)) ?? '');
        return mb_substr($v, 0, 60);
    }

    /**
     * @param string $company nom de la société pour une inscription entreprise (venue spontanée)
     * @param array{kind?:string,name?:string,trade?:string,role?:string} $account compte auquel la personne est invitée
     *        (partenaire : lettre de partenaire, jamais « parmi les clients »)
     */
    public function send(string $contactId, string $email, string $first, string $lang, string $origin, string $company = '', array $account = []): bool
    {
        try {
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $this->config->get('FCP_MAIL_FROM') === '') {
                return false;
            }
            $c = self::compose($first, $lang, $origin, self::cleanReferrer((string) get_option(self::referrerKey($contactId), '')), $company,
                trim((string) $this->config->get('FCP_MAIL_SIGNER', '')), preg_replace('/\D/', '', (string) $this->config->get('FCP_WHATSAPP_NUMBER', '')) ?? '',
                home_url($lang === 'en' ? '/en/my-space/' : '/mon-espace/'), $account);
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), $this->config->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $email, $c['subject'], $c['html'], $c['text']);
            update_option('fcp_inv_' . md5($contactId), wp_date('j M Y'), false);
            return true;
        } catch (\Throwable $e) {
            Logger::error('Lettre de bienvenue non envoyée', ['error' => $e->getMessage(), 'origin' => $origin, 'kind' => (string) ($account['kind'] ?? '')]);
            return false;
        }
    }

    /**
     * Contenu de la lettre (pur, testable).
     *
     * @param array{kind?:string,name?:string,trade?:string,role?:string} $account
     * @return array{subject:string,html:string,text:string,paras:array<int,string>}
     */
    public static function compose(string $first, string $lang, string $origin, string $referrer, string $company, string $signer, string $wa, string $url, array $account = []): array
    {
        if (($account['kind'] ?? '') === 'partner') {
            return self::composePartner($first, $lang, $account, $signer, $wa, $url);
        }
        $en = $lang === 'en';
        $org = ($account['kind'] ?? '') === 'company' ? trim((string) ($account['name'] ?? '')) : '';
        $first = PersonName::first($first);
        $spont = $origin === self::SPONTANEOUS;
        $booked = $origin === self::BOOKED;
        $company = trim($company);
        // « Claire Durand, de Maison Vendôme, nous a fait l'honneur… » : virgule de fermeture dans la phrase.
        $refSubj = $referrer !== '' && (str_contains($referrer, ', de ')) ? $referrer . ',' : $referrer;
        if ($en) {
            $hello = $first !== '' ? 'Dear ' . $first . ',' : 'Dear guest,';
            $open = $referrer !== ''
                ? $referrer . ' did us the honour of recommending the Maison to you. We are deeply grateful to them, and we thank you in turn for the trust you are placing in us.'
                : ($spont
                    ? ($company !== ''
                        ? 'Thank you for choosing French Class Prestige for the journeys of ' . $company . '. We are delighted to welcome you, and grateful for the trust you are placing in us.'
                        : 'You chose to join us, and we are truly delighted. Thank you for the trust you are placing in the Maison.')
                    : ($booked ? 'Thank you for your booking, and for the trust you are placing in the Maison. We look forward to welcoming you.' : ($org !== '' ? 'It is a pleasure to welcome you to French Class Prestige, for the journeys of ' . $org . '.' : 'It is a pleasure to welcome you to French Class Prestige.')));
            $paras = [
                $open,
                'Your personal space is now open. It will accompany you before, during and after each journey: book in a few moments, follow your chauffeur’s arrival, find your receipts, and share how you like to travel — temperature on board, music, water, quiet or conversation. We pass your preferences on to every chauffeur, so you never have to repeat them.',
                'Behind this space is a team that knows you by name. For any request, even the most particular, simply write to us: we will answer you personally.',
            ];
            if ($spont && $company !== '') {
                $paras[] = 'Your company account is being reviewed by the Maison; until then, your bookings are simply paid by card.';
            }
            $btn = $spont ? 'Open my space' : 'Discover my space';
            $how = $spont
                ? 'To come back, no password: enter your e-mail address and you will receive a 6-digit code. On your phone, add your space to the home screen, like an app.'
                : 'No password needed: enter this e-mail address and you will receive a 6-digit code. On your phone, you can then add your space to the home screen, like an app.';
            $close = 'We look forward to accompanying you very soon.';
            $sign = $signer !== '' ? $signer : 'The French Class Prestige team';
            $subject = $referrer !== '' ? 'Recommended by ' . $referrer . ' — welcome to French Class Prestige' : 'Welcome to French Class Prestige' . ($first !== '' ? ', ' . $first : '');
            $ps = $wa !== '' ? 'P.S. Travelling soon? Write to us on WhatsApp and we will take care of everything.' : 'P.S. Travelling soon? Simply reply to this message and we will take care of everything.';
            if ($booked) {
                $ps = $wa !== '' ? 'P.S. A question about your booking? Write to us on WhatsApp and we will take care of everything.' : 'P.S. A question about your booking? Simply reply to this message.';
            }
            $kicker = 'Welcome';
        } else {
            $hello = $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,';
            $open = $referrer !== ''
                ? $refSubj . ' nous a fait l’honneur de nous recommander auprès de vous. Nous l’en remercions chaleureusement, et vous remercions à notre tour de la confiance que vous nous accordez.'
                : ($spont
                    ? ($company !== ''
                        ? 'Merci d’avoir choisi French Class Prestige pour les déplacements de ' . $company . '. Nous sommes heureux de vous accueillir, et sensibles à la confiance que vous nous accordez.'
                        : 'Vous avez choisi de nous rejoindre, et nous en sommes sincèrement heureux. Merci pour la confiance que vous accordez à la Maison.')
                    : ($booked ? 'Merci pour votre réservation et pour la confiance que vous accordez à la Maison. Nous nous réjouissons de vous accueillir.' : ($org !== '' ? 'C’est un plaisir de vous accueillir parmi les clients de la Maison, pour les déplacements de ' . $org . '.' : 'C’est un plaisir de vous accueillir parmi les clients de la Maison.')));
            $paras = [
                $open,
                'Votre espace personnel est désormais ouvert. Il vous accompagnera avant, pendant et après chacun de vos déplacements : réserver en quelques instants, suivre l’arrivée de votre chauffeur, retrouver vos reçus, et nous confier vos préférences — la température à bord, la musique, l’eau, le silence ou la conversation. Nous les transmettons à chaque chauffeur, pour que vous n’ayez jamais à les répéter.',
                'Derrière cet espace, il y a une équipe qui vous connaît par votre nom. Pour toute demande, même la plus particulière, écrivez-nous : nous vous répondrons personnellement.',
            ];
            if ($spont && $company !== '') {
                $paras[] = 'Votre compte entreprise est en cours de validation par la Maison ; d’ici là, vos réservations se règlent simplement par carte.';
            }
            $btn = $spont ? 'Ouvrir mon espace' : 'Découvrir mon espace';
            $how = $spont
                ? 'Pour revenir, aucun mot de passe : saisissez votre adresse e-mail, un code à 6 chiffres vous est envoyé. Sur votre téléphone, ajoutez votre espace à l’écran d’accueil, comme une application.'
                : 'Aucun mot de passe : saisissez simplement cette adresse e-mail, un code à 6 chiffres vous est envoyé. Sur votre téléphone, vous pourrez ensuite ajouter votre espace à l’écran d’accueil, comme une application.';
            $close = 'Au plaisir de vous accompagner très bientôt.';
            $sign = $signer !== '' ? $signer : 'La Maison French Class Prestige';
            $subject = $referrer !== '' ? 'De la part de ' . $referrer . ' — bienvenue chez French Class Prestige' : 'Bienvenue chez French Class Prestige' . ($first !== '' ? ', ' . $first : '');
            $ps = $wa !== '' ? 'P.-S. Vous voyagez bientôt ? Écrivez-nous sur WhatsApp : nous nous occupons de tout.' : 'P.-S. Vous voyagez bientôt ? Répondez simplement à ce message : nous nous occupons de tout.';
            if ($booked) {
                $ps = $wa !== '' ? 'P.-S. Une question sur votre réservation ? Écrivez-nous sur WhatsApp : nous nous occupons de tout.' : 'P.-S. Une question sur votre réservation ? Répondez simplement à ce message.';
            }
            $kicker = 'Bienvenue';
        }
        // Membre d'un compte entreprise : la lettre parle de ce qu'il fera, selon sa place dans la société.
        $role = $org !== '' ? self::roleParas((string) ($account['role'] ?? ''), $org, $en) : null;
        if ($role !== null) {
            array_splice($paras, 1, 1, $role);
        }
        return self::render($hello, $paras, $btn, $how, $close, $sign, $ps, $kicker, $subject, $wa, $url, $en, $referrer, $referrer !== '' || $spont);
    }

    /**
     * Paragraphes propres au rôle dans un compte entreprise (ils remplacent le paragraphe « votre espace »).
     * Administrateur, travel manager, assistante, dirigeant, collaborateur, comptabilité : chacun lit ce qu'il fera.
     * @return array<int,string>|null null pour un rôle inconnu (la lettre commune s'applique)
     */
    public static function roleParas(string $role, string $org, bool $en): ?array
    {
        $prefs = $en
            ? 'Share how you like to travel — temperature on board, music, water, quiet or conversation: we pass your preferences on to every chauffeur, so you never have to repeat them.'
            : 'Confiez-nous vos préférences — la température à bord, la musique, l’eau, le silence ou la conversation : nous les transmettons à chaque chauffeur, pour que vous n’ayez jamais à les répéter.';
        $r = $en ? [
            'admin' => [
                'You are the administrator of the ' . $org . ' account. From your space, you book for yourself and for your team, follow each journey until arrival, and find the account’s statements and invoices.',
                'To give a colleague access, simply send us their name, position and e-mail address: the Maison opens it the same day, and they receive their own welcome letter.',
            ],
            'travel_manager' => [
                'You organise the journeys of ' . $org . '. From your space, you book for the members of your team, follow each chauffeur in real time and find the account’s statements and invoices.',
                'Each chauffeur receives the traveller’s name and preferences: your colleagues are welcomed by name, without you having to brief anyone.',
            ],
            'assistant' => [
                'You organise the journeys of the executives who have entrusted you with their diary. From your space, you book in their name, follow their chauffeur’s arrival and receive every confirmation.',
                'Their preferences are passed on to every chauffeur: you never have to repeat them, and they are welcomed by name.',
            ],
            'executive' => [
                'Your personal space is now open: book in a few moments, follow your chauffeur’s arrival and find each journey. ' . $prefs,
                'Your journeys can also be arranged by your assistant: you receive each confirmation and your chauffeur’s details all the same.',
            ],
            'traveller' => [
                'Your personal space is now open: book your business journeys in a few moments, follow your chauffeur’s arrival and find each journey. They are attached to the ' . $org . ' account.',
                $prefs,
            ],
            'accounting' => [
                'You follow the ' . $org . ' account. Your space brings together, each month, the statement of journeys completed and the account’s invoices, ready for your accounts.',
            ],
        ] : [
            'admin' => [
                'Vous administrez le compte ' . $org . '. Depuis votre espace, vous réservez pour vous et pour votre équipe, suivez chaque trajet jusqu’à l’arrivée et retrouvez les relevés et les factures du compte.',
                'Pour ouvrir l’accès d’un collègue, envoyez-nous simplement son nom, sa fonction et son adresse e-mail : la Maison s’en occupe le jour même, et il reçoit à son tour sa lettre de bienvenue.',
            ],
            'travel_manager' => [
                'Vous organisez les déplacements de ' . $org . '. Depuis votre espace, vous réservez pour les membres de votre équipe, suivez chaque chauffeur en temps réel et retrouvez les relevés et les factures du compte.',
                'Chaque chauffeur reçoit le nom du voyageur et ses préférences : vos collaborateurs sont accueillis par leur nom, sans que vous ayez à briefer qui que ce soit.',
            ],
            'assistant' => [
                'Vous organisez les déplacements des dirigeants qui vous ont confié leur agenda. Depuis votre espace, vous réservez en leur nom, suivez l’arrivée de leur chauffeur et recevez chaque confirmation.',
                'Leurs préférences sont transmises à chaque chauffeur : vous n’avez jamais à les répéter, et ils sont accueillis par leur nom.',
            ],
            'executive' => [
                'Votre espace personnel est désormais ouvert : réserver en quelques instants, suivre l’arrivée de votre chauffeur, retrouver chacun de vos trajets. ' . $prefs,
                'Vos trajets peuvent aussi être organisés par votre assistante : vous recevez de la même façon chaque confirmation et les coordonnées de votre chauffeur.',
            ],
            'traveller' => [
                'Votre espace personnel est désormais ouvert : réserver vos déplacements professionnels en quelques instants, suivre l’arrivée de votre chauffeur, retrouver chacun de vos trajets. Ils sont rattachés au compte de ' . $org . '.',
                $prefs,
            ],
            'accounting' => [
                'Vous suivez le compte ' . $org . '. Votre espace réunit chaque mois le relevé des trajets réalisés et les factures du compte, prêts pour votre comptabilité.',
            ],
        ];
        return $r[$role] ?? null;
    }

    /**
     * Lettre d'un partenaire (hôtel, agence, conciergerie) : il confie ses clients à la Maison, il n'en est pas un.
     *
     * @param array{kind?:string,name?:string,trade?:string,role?:string} $a
     * @return array{subject:string,html:string,text:string,paras:array<int,string>}
     */
    private static function composePartner(string $first, string $lang, array $a, string $signer, string $wa, string $url): array
    {
        $en = $lang === 'en';
        $first = PersonName::first($first);
        $org = trim((string) ($a['name'] ?? ''));
        $agency = ($a['trade'] ?? '') === 'agency';
        $accounting = ($a['role'] ?? '') === 'partner_accounting';
        if ($en) {
            $hello = $first !== '' ? 'Dear ' . $first . ',' : 'Dear partner,';
            $paras = [
                'It is a pleasure to welcome you' . ($org !== '' ? ', with ' . $org . ',' : '') . ' among the partners of French Class Prestige.',
                $accounting
                    ? 'Your partner space is now open. You will find your bookings, your statements and your invoices there, at any time.'
                    : 'Your partner space is now open. Entrust us with your clients’ journeys in a few moments, follow each ride until they arrive, and find your bookings, statements and commissions.'
                        . ($agency ? ' You can also propose your trips to the Maison’s Selection, from the “My offers” section.' : ''),
                'Behind this space is a team dedicated to our partners, who knows your house and your clients. For any request, simply write to us: we will answer you personally.',
            ];
            $btn = 'Open my partner space';
            $how = 'No password needed: enter this e-mail address and you will receive a 6-digit code. On your phone, you can then add your space to the home screen, like an app.';
            $close = 'We look forward to working together.';
            $sign = $signer !== '' ? $signer : 'The French Class Prestige team';
            $subject = 'Welcome among the partners of French Class Prestige' . ($first !== '' ? ', ' . $first : '');
            $ps = $wa !== '' ? 'P.S. A client to welcome soon? Write to us on WhatsApp and we will take care of everything.' : 'P.S. A client to welcome soon? Simply reply to this message and we will take care of everything.';
            $kicker = 'Partner';
        } else {
            $hello = $first !== '' ? 'Bonjour ' . $first . ',' : 'Bonjour,';
            $paras = [
                'C’est un plaisir de vous accueillir' . ($org !== '' ? ', avec ' . $org . ',' : '') . ' parmi les partenaires de la Maison.',
                $accounting
                    ? 'Votre espace partenaire est désormais ouvert. Vous y retrouvez à tout moment vos réservations, vos relevés et vos factures.'
                    : 'Votre espace partenaire est désormais ouvert. Vous y confiez à la Maison les déplacements de vos clients en quelques instants, suivez chaque trajet jusqu’à leur arrivée, et retrouvez vos réservations, vos relevés et vos commissions.'
                        . ($agency ? ' Vous pouvez aussi y proposer vos voyages à la Sélection de la Maison, depuis la rubrique « Mes offres ».' : ''),
                'Derrière cet espace, une équipe dédiée à nos partenaires, qui connaît votre maison et vos clients. Pour toute demande, écrivez-nous : nous vous répondrons personnellement.',
            ];
            $btn = 'Ouvrir mon espace partenaire';
            $how = 'Aucun mot de passe : saisissez simplement cette adresse e-mail, un code à 6 chiffres vous est envoyé. Sur votre téléphone, vous pourrez ensuite ajouter votre espace à l’écran d’accueil, comme une application.';
            $close = 'Au plaisir de travailler ensemble.';
            $sign = $signer !== '' ? $signer : 'La Maison French Class Prestige';
            $subject = 'Bienvenue parmi les partenaires de French Class Prestige' . ($first !== '' ? ', ' . $first : '');
            $ps = $wa !== '' ? 'P.-S. Un client à accueillir bientôt ? Écrivez-nous sur WhatsApp : nous nous occupons de tout.' : 'P.-S. Un client à accueillir bientôt ? Répondez simplement à ce message : nous nous occupons de tout.';
            $kicker = 'Partenaire';
        }
        return self::render($hello, $paras, $btn, $how, $close, $sign, $ps, $kicker, $subject, $wa, $url, $en, '', false);
    }

    /**
     * @param array<int,string> $paras
     * @return array{subject:string,html:string,text:string,paras:array<int,string>}
     */
    private static function render(string $hello, array $paras, string $btn, string $how, string $close, string $sign, string $ps, string $kicker, string $subject, string $wa, string $url, bool $en, string $referrer, bool $accentFirst): array
    {
        $e = static fn (string $t): string => esc_html($t);
        $inner = '';
        if ($referrer !== '') {
            [$who, $org] = self::splitReferrer($referrer);
            $inner .= EmailLayout::inviteCard($who, $org, $en ? 'en' : 'fr');
        }
        $inner .= '<p style="font-size:20px;margin:0 0 18px">' . $e($hello) . '</p>';
        foreach ($paras as $i => $t) {
            $accent = $i === 0 && $accentFirst;
            $inner .= '<p style="font-size:16px;line-height:1.65;margin:0 0 14px' . ($accent ? ';font-style:italic;color:#7A5C2B' : '') . '">' . $e($t) . '</p>';
        }
        $inner .= EmailLayout::button($url, $btn)
            . '<p style="font-size:13px;color:#555;line-height:1.6;margin:0 0 22px">' . $e($how) . '</p>'
            . '<p style="font-size:16px;line-height:1.6;margin:0">' . $e($close) . '</p>'
            . '<p style="font-size:16px;line-height:1.6;margin:6px 0 0;font-style:italic">' . $e($sign) . '</p>'
            . '<p style="font-size:13px;color:#555;line-height:1.6;margin:22px 0 0">'
            . ($wa !== '' ? '<a href="' . esc_url('https://wa.me/' . $wa) . '" style="color:#7A5C2B">' . $e($ps) . '</a>' : $e($ps)) . '</p>';
        return [
            'subject' => $subject,
            'html'    => EmailLayout::wrap($inner, $kicker, $en ? 'en' : 'fr'),
            'text'    => $hello . "\n\n" . implode("\n\n", $paras) . "\n\n" . $btn . ' : ' . $url . "\n\n" . $how . "\n\n" . $close . "\n" . $sign . "\n\n" . $ps . ($wa !== '' ? ' https://wa.me/' . $wa : ''),
            'paras'   => $paras,
        ];
    }

    /**
     * « Claire Durand, de Maison Vendôme » → ['Claire Durand', 'Maison Vendôme'].
     *
     * @return array{0:string,1:string}
     */
    public static function splitReferrer(string $referrer): array
    {
        if (preg_match('/^(.+?), (?:de|of) (.+)$/u', trim($referrer), $m)) {
            return [trim($m[1]), trim($m[2])];
        }
        return [trim($referrer), ''];
    }
}
