<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\ClientLang as L;
use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;

/**
 * Avis du client après la course.
 *
 * Le client note son trajet (1 à 5) d'un geste, depuis l'e-mail de fin de course, son reçu ou Mon espace :
 * page /avis/?r=REF&s=SIGNATURE&n=NOTE (lien signé, sans connexion). La note et le commentaire sont gardés
 * sur la course (flexible_json.review) et visibles dans la Console. Une note de 3 ou moins alerte la Maison.
 *
 * Tous les clients se voient proposer l'avis Google (jamais seulement les satisfaits : règle de Google) ;
 * il est simplement mis en avant après une bonne note.
 */
final class Review
{
    private const PATH = '/avis';
    /** Lien d'avis de la fiche Google de la Maison, si aucun n'est saisi dans Console › Finances › Bon de mission. */
    private const GOOGLE = 'https://g.page/r/CQvbEMQbWvdyEAE/review';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'serve'], 1);
    }

    public static function sign(string $ref): string
    {
        return substr(hash_hmac('sha256', 'review|' . $ref, DriverController::secret()), 0, 20);
    }

    public static function link(string $ref, int $note = 0): string
    {
        return home_url(self::PATH . '/?r=' . rawurlencode($ref) . '&s=' . self::sign($ref) . ($note > 0 ? '&n=' . $note : ''));
    }

    public static function google(): string
    {
        $u = MissionOrder::legal()['review'];
        return $u !== '' ? $u : self::GOOGLE;
    }

    /** Étoiles cliquables pour un e-mail (chaque étoile enregistre la note). */
    public static function starsHtml(string $ref): string
    {
        $h = '';
        for ($i = 1; $i <= 5; $i++) {
            $h .= '<a href="' . esc_url(self::link($ref, $i)) . '" style="font-size:30px;line-height:1;color:#C6A15B;text-decoration:none;padding:0 3px" title="' . $i . L::t(' sur 5') . '">★</a>';
        }
        return '<p style="margin:6px 0 2px">' . $h . '</p>';
    }

    /** @param array<string,mixed> $flex @return array{n:int,comment:string,at:string}|null */
    public static function of(array $flex): ?array
    {
        $r = $flex['review'] ?? null;
        return is_array($r) && !empty($r['n']) ? ['n' => (int) $r['n'], 'comment' => (string) ($r['comment'] ?? ''), 'at' => (string) ($r['at'] ?? '')] : null;
    }

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . self::PATH) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        $ref = sanitize_text_field(wp_unslash((string) ($_REQUEST['r'] ?? '')));
        $ok = $ref !== '' && hash_equals(self::sign($ref), sanitize_text_field(wp_unslash((string) ($_REQUEST['s'] ?? ''))));
        $row = null;
        $msg = '';
        if ($ok && !empty($_GET['g'])) {
            $this->toGoogle($ref);
        }
        if ($ok && !empty($_GET['stop'])) {
            $this->stop($ref);
        }
        if ($ok) {
            try {
                $repo = new ConsoleRepository(new SupabaseClient($this->config));
                $row = $repo->byReference($ref);
                $n = (int) ($_REQUEST['n'] ?? 0);
                $comment = isset($_POST['comment']) ? trim(mb_substr(sanitize_textarea_field(wp_unslash((string) $_POST['comment'])), 0, 1000)) : null;
                if ($row !== null && ($n >= 1 && $n <= 5 || $comment !== null)) {
                    $row = $this->save($row, $n >= 1 && $n <= 5 ? $n : null, $comment);
                    $msg = $comment !== null ? 'saved' : '';
                }
            } catch (\Throwable $e) {
                Logger::error('Avis non enregistré', ['ref' => $ref, 'error' => $e->getMessage()]);
            }
        }
        status_header(200);
        echo $this->page($row, $msg);
        exit;
    }

    /** Bouton « Laisser un avis sur Google » de l'e-mail : on note le passage (pas de relance), puis on ouvre la fiche. */
    private function toGoogle(string $ref): void
    {
        try {
            $db = new SupabaseClient($this->config);
            $row = (new ConsoleRepository($db))->byReference($ref);
            $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
            if (!empty($row['details']['id']) && empty($flex['review']['google'])) {
                $flex['review'] = is_array($flex['review'] ?? null) ? $flex['review'] : [];
                $flex['review']['google'] = gmdate('c');
                $db->update('enquiry_details', ['id' => 'eq.' . $row['details']['id']], ['flexible_json' => $flex]);
            }
        } catch (\Throwable $e) {
            Logger::error('Passage vers Google non noté', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
        wp_redirect(self::google(), 302, 'French Class Prestige');
        exit;
    }

    /** « Ne plus recevoir de rappel » : confirmé d'un geste (les messageries ouvrent parfois les liens toutes seules). */
    private function stop(string $ref): void
    {
        $row = null;
        $done = false;
        try {
            $row = (new ConsoleRepository(new SupabaseClient($this->config)))->byReference($ref);
            if ($row !== null && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
                foreach ([$row['contact']['email'] ?? '', $row['contact'] === [] || empty($row['contact']['email']) ? ($row['booker']['email'] ?? '') : ''] as $m) {
                    if (is_email((string) $m)) {
                        AbandonedBooking::optOut((string) $m);
                        $done = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            Logger::error('Refus des rappels non enregistré', ['ref' => $ref, 'error' => $e->getMessage()]);
        }
        $en = str_starts_with(strtolower((string) ($row['locale'] ?? 'fr')), 'en');
        status_header(200);
        echo '<!doctype html><html lang="' . ($en ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>French Class Prestige</title></head>'
            . '<body style="margin:0;background:#0B1F3A;color:#F6F1E7;font:16px/1.6 Helvetica,Arial,sans-serif;text-align:center"><main style="max-width:480px;margin:0 auto;padding:80px 24px">'
            . '<h1 style="font:400 32px Georgia,serif">' . ($done ? ($en ? 'It is noted.' : 'C’est noté.') : ($en ? 'No more reminders?' : 'Ne plus recevoir de rappel ?')) . '</h1>'
            . ($done
                ? '<p>' . ($en ? 'The Maison will not send you any more reminders.' : 'La Maison ne vous enverra plus de rappel.') . '</p>'
                : '<form method="post" action="' . esc_url(self::link($ref) . '&stop=1') . '"><button style="padding:14px 24px;background:#C6A15B;color:#0B1F3A;border:0;font-size:15px;cursor:pointer">' . ($en ? 'Confirm' : 'Confirmer') . '</button></form>')
            . '</main></body></html>';
        exit;
    }

    /** @param array<string,mixed> $row @return array<string,mixed> */
    private function save(array $row, ?int $n, ?string $comment): array
    {
        $d = $row['details'];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $prev = is_array($flex['review'] ?? null) ? $flex['review'] : [];
        $rev = array_merge($prev, array_filter(['n' => $n, 'comment' => $comment, 'at' => gmdate('c')], static fn ($v) => $v !== null));
        $flex['review'] = $rev;
        (new SupabaseClient($this->config))->update('enquiry_details', ['id' => 'eq.' . $d['id']], ['flexible_json' => $flex]);
        $row['details']['flexible_json'] = $flex;
        // Note basse (ou commentaire après une note basse) : la Maison est prévenue tout de suite.
        $low = (int) ($rev['n'] ?? 5) <= 3;
        if ($low && ($n !== null && ($prev['n'] ?? null) !== $n || $comment !== null && $comment !== '')) {
            $this->alert($row, (int) $rev['n'], (string) ($rev['comment'] ?? ''));
        }
        return $row;
    }

    /** @param array<string,mixed> $row */
    private function alert(array $row, int $n, string $comment): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $c = $row['contact'] ?? [];
            $ref = (string) $row['public_reference'];
            $txt = 'Le client ' . trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')) . ' a noté la course ' . $ref . ' : ' . $n . '/5.'
                . ($comment !== '' ? "\nSon commentaire : " . $comment : '') . "\nChauffeur : " . (string) ($row['details']['flexible_json']['dispatch']['name'] ?? '—')
                . "\nUn appel de la Maison est conseillé. Téléphone : " . (string) ($c['phone'] ?? '—') . "\nConsole : " . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'Avis à traiter (' . $n . '/5) · ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte avis non envoyée', ['error' => $e->getMessage()]);
        }
    }

    /** @param array<string,mixed>|null $row */
    private function page(?array $row, string $msg): string
    {
        return L::run(\FCP\Horizon\Domain\ServiceLabel::isEn((string) ($row['locale'] ?? 'fr')), fn (): string => $this->render($row, $msg));
    }

    /** @param array<string,mixed>|null $row */
    private function render(?array $row, string $msg): string
    {
        $head = '<!doctype html><html lang="' . (L::en() ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>' . L::t('Votre avis · French Class Prestige') . '</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>body{margin:0;background:#0B1F3A;color:#F6F1E7;font:16px/1.55 Jost,system-ui,sans-serif}main{max-width:520px;margin:0 auto;padding:40px 22px 56px;text-align:center}'
            . '.k{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#C6A15B}h1{font:500 34px/1.15 "Cormorant Garamond",Georgia,serif;margin:12px 0 10px}p{color:rgba(246,241,231,.85)}'
            . '.st{display:flex;justify-content:center;gap:6px;margin:18px 0}.st a{font-size:44px;line-height:1;text-decoration:none;color:rgba(198,161,91,.35)}.st a.on{color:#C6A15B}'
            . 'textarea{width:100%;box-sizing:border-box;min-height:110px;padding:12px;border-radius:6px;border:1px solid #31476a;background:#13294a;color:#fff;font:16px Jost}'
            . '.btn{display:inline-block;margin-top:14px;padding:14px 24px;background:#C6A15B;color:#0B1F3A;border:0;font:500 13px Jost;letter-spacing:.16em;text-transform:uppercase;text-decoration:none;cursor:pointer}.btn.g{background:transparent;color:#F6F1E7;border:1px solid rgba(246,241,231,.4)}'
            . '.note{font-size:13px;color:rgba(246,241,231,.65);margin-top:22px}</style></head><body><main><span class="k">French Class Prestige</span>';
        $foot = '</main></body></html>';
        if ($row === null) {
            return $head . '<h1>' . L::t('Lien indisponible') . '</h1><p>' . L::t('Ce lien n’est pas valide. Vous pouvez nous écrire sur WhatsApp : +33 6 56 89 86 11.') . '</p>' . $foot;
        }
        $ref = (string) $row['public_reference'];
        $rev = self::of(is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : []);
        $n = $rev['n'] ?? 0;
        $stars = '<div class="st">';
        for ($i = 1; $i <= 5; $i++) {
            $stars .= '<a href="' . esc_url(self::link($ref, $i)) . '"' . ($i <= $n ? ' class="on"' : '') . ' aria-label="' . $i . L::t(' sur 5') . '">★</a>';
        }
        $stars .= '</div>';
        $google = self::google();
        $h = $head;
        if ($n === 0) {
            return $h . '<h1>' . L::t('Comment s’est passé votre trajet ?') . '</h1><p>' . L::t('Votre avis nous aide à rester à la hauteur de vos attentes.') . '</p>' . $stars . $foot;
        }
        $h .= '<h1>' . ($n >= 4 ? L::t('Merci pour votre confiance.') : L::t('Merci de nous le dire.')) . '</h1>'
            . '<p>' . ($n >= 4 ? L::t('Votre note est transmise à la Maison et à votre chauffeur.') : L::t('Nous sommes désolés que ce trajet n’ait pas été à la hauteur. La Maison vous recontacte personnellement.')) . '</p>' . $stars;
        $h .= $msg === 'saved'
            ? '<p>' . L::t('Votre message est bien reçu. Merci.') . '</p>'
            : '<form method="post" action="' . esc_url(self::link($ref)) . '"><textarea name="comment" placeholder="' . ($n >= 4 ? L::t('Un mot sur votre chauffeur ou votre trajet (facultatif)') : L::t('Que s’est-il passé ? (facultatif)')) . '">' . esc_textarea($rev['comment'] ?? '') . '</textarea><br><button class="btn' . ($n >= 4 ? ' g' : '') . '">' . L::t('Envoyer') . '</button></form>';
        if ($google !== '') {
            $h .= '<p class="note">' . ($n >= 4 ? L::t('Vous pouvez aussi partager votre expérience publiquement :') : L::t('Vous pouvez aussi laisser un avis public :')) . '</p><a class="btn' . ($n >= 4 ? '' : ' g') . '" href="' . esc_url($google) . '" target="_blank" rel="noopener">' . L::t('Laisser un avis sur Google') . '</a>';
        }
        return $h . $foot;
    }
}
