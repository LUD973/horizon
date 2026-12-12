<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Data\PortalRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\PersonName;

/**
 * Prévenir sans en faire trop :
 *  - la Maison, quand un Ambassadeur envoie une invitation, et quand un proche recommandé rejoint la Maison ;
 *  - la personne qui a recommandé, quand son proche rejoint la Maison (prénom seulement, jamais rien d'autre).
 * Le proche, lui, reçoit déjà la lettre de bienvenue qui nomme et remercie la personne qui l'a recommandé.
 */
final class ReferralNotice
{
    public static function internal(string $subject, string $text): void
    {
        try {
            $cfg = Config::fromEnvironment();
            $brevo = new BrevoClient($cfg);
            $to = $cfg->get('FCP_MAIL_INTERNAL') !== '' ? $cfg->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            if (!$brevo->isConfigured() || $to === '' || $cfg->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $brevo->sendEmail($cfg->get('FCP_MAIL_FROM'), 'Console FCP', $to, $subject, '<p>' . nl2br(esc_html($text)) . '</p>', $text);
        } catch (\Throwable $e) {
            Logger::error('Alerte recommandation non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /** Lettre à la personne qui a recommandé (pure, testable). @return array{subject:string,text:string,html:string} */
    public static function joinedLetter(string $referrerFirst, string $guestFirst, bool $en, string $signer = ''): array
    {
        $g = PersonName::first($guestFirst);
        $r = PersonName::first($referrerFirst);
        if ($en) {
            $subject = $g . ' has joined the Maison';
            $paras = [($r !== '' ? 'Dear ' . $r . ',' : 'Hello,'),
                $g . ' has just joined French Class Prestige on your recommendation. We will welcome them on your behalf, with the same care we have for you.',
                'Thank you for your trust.', $signer !== '' ? $signer : 'The French Class Prestige team'];
        } else {
            $subject = $g . ' a rejoint la Maison';
            $paras = [($r !== '' ? 'Bonjour ' . $r . ',' : 'Bonjour,'),
                $g . ' vient de rejoindre French Class Prestige sur votre recommandation. Nous l’accueillerons de votre part, avec la même attention que celle que nous vous portons.',
                'Merci de votre confiance.', $signer !== '' ? $signer : 'L’équipe French Class Prestige'];
        }
        $html = '<div style="font-family:Georgia,serif;font-size:16px;line-height:1.6;color:#0B1F3A;max-width:520px">'
            . implode('', array_map(static fn (string $p): string => '<p style="margin:0 0 14px">' . esc_html($p) . '</p>', $paras)) . '</div>';
        return ['subject' => $subject, 'text' => implode("\n\n", $paras), 'html' => $html];
    }

    /**
     * Un proche recommandé vient d'ouvrir son compte : la Maison et la personne qui l'a recommandé sont prévenues.
     *
     * @param array<string,mixed> $who person, company, contact, org
     */
    public static function joined(string $guestId, array $who, string $display): void
    {
        try {
            $cfg = Config::fromEnvironment();
            $repo = new PortalRepository(new SupabaseClient($cfg));
            $guest = $repo->findContact($guestId);
            $gFirst = PersonName::first((string) ($guest['first_name'] ?? ''));
            $gName = trim($gFirst . ' ' . PersonName::first((string) ($guest['last_name'] ?? '')));
            self::internal(($gName !== '' ? $gName : 'Un proche') . ' a rejoint la Maison, recommandé par ' . $display,
                ($gName !== '' ? $gName : 'Un nouveau client') . ' vient d’ouvrir son compte, sur la recommandation de ' . $display . ".\nFiche client et suivi de l’apporteur : " . home_url('/console/'));
            $rid = (string) ($who['contact'] ?? '');
            if ($rid === '' || $gFirst === '') {
                return;
            }
            $ref = $repo->findContact($rid);
            $email = (string) ($ref['email'] ?? '');
            $brevo = new BrevoClient($cfg);
            if ($ref === null || !is_email($email) || !$brevo->isConfigured() || $cfg->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $l = self::joinedLetter((string) ($ref['first_name'] ?? ''), $gFirst, (string) ($ref['preferred_language'] ?? '') === 'en', trim((string) $cfg->get('FCP_MAIL_SIGNER', '')));
            $brevo->sendEmail($cfg->get('FCP_MAIL_FROM'), $cfg->get('FCP_MAIL_FROM_NAME', 'French Class Prestige'), $email, $l['subject'], $l['html'], $l['text']);
        } catch (\Throwable $e) {
            Logger::error('Avis « a rejoint la Maison » non envoyé', ['error' => $e->getMessage()]);
        }
    }
}
