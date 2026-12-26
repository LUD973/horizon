<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Support\ClientLang as L;
use FCP\Horizon\Domain\Quotes;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Mediation;
use FCP\Horizon\Support\RateLimiter;
use FCP\Horizon\Support\SimplePdf;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Page client d'une proposition : /proposition/?q=CLÉ (lien secret, sans compte ni téléchargement).
 * Le client lit son programme jour par jour, télécharge le PDF, demande un ajustement ou accepte et règle
 * (carte via Stripe, ou virement). Une fois confirmé, l'application de la Maison lui est proposée.
 */
final class QuotePage
{
    private const NS = 'fcp/v1';
    /** Langue de la proposition en cours (messages d'erreur du formulaire). */
    private bool $en = false;

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('init', [$this, 'serve'], 1);
        add_action('rest_api_init', function (): void {
            register_rest_route(self::NS, '/proposition', ['methods' => 'POST', 'callback' => [$this, 'act'], 'permission_callback' => '__return_true']);
        });
    }

    public function serve(): void
    {
        $path = (string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        $home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
        if (rtrim($path, '/') !== $home . QuoteService::PATH) {
            return;
        }
        if (!defined('DONOTCACHEPAGE')) {
            define('DONOTCACHEPAGE', true);
        }
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        $key = isset($_GET['q']) ? sanitize_text_field(wp_unslash((string) $_GET['q'])) : '';
        $q = Quotes::byKey($key);
        if ($q !== null && isset($_GET['pdf'])) {
            $pdf = self::pdf($q);
            status_header(200);
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="' . (Quotes::isEn($q) ? 'Proposal-' : 'Proposition-') . preg_replace('/[^A-Za-z0-9-]/', '', (string) $q['num']) . '.pdf"');
            header('Content-Length: ' . strlen($pdf));
            echo $pdf;
            exit;
        }
        if ($q !== null && !isset($_GET['etat'])) {
            (new QuoteService($this->config))->opened($q);
        }
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        echo self::page($q, isset($_GET['etat']) ? sanitize_key((string) $_GET['etat']) : '');
        exit;
    }

    /** Acceptation ou demande d'ajustement (formulaire de la page). */
    public function act(WP_REST_Request $r): WP_REST_Response
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (!(new RateLimiter(8))->allow('quote_' . md5($ip))) {
            return $this->out(['ok' => false, 'message' => 'Trop de demandes. Réessayez dans une minute.'], 429);
        }
        $q = Quotes::byKey((string) $r->get_param('q'));
        if ($q === null) {
            return $this->out(['ok' => false, 'message' => 'Proposition introuvable.'], 404);
        }
        $this->en = Quotes::isEn($q);
        $t = static fn (string $k, int $n): string => trim(mb_substr(sanitize_text_field((string) $r->get_param($k)), 0, $n));
        $svc = new QuoteService($this->config);
        if ((string) $r->get_param('action') === 'adjust') {
            $text = trim(mb_substr(sanitize_textarea_field((string) $r->get_param('text')), 0, 1000));
            if (mb_strlen($text) < 3) {
                return $this->out(['ok' => false, 'message' => 'Dites-nous ce que vous souhaitez changer.'], 422);
            }
            if (!in_array(Quotes::status($q, wp_date('Y-m-d')), ['sent', 'opened', 'adjust'], true)) {
                return $this->out(['ok' => false, 'message' => 'Cette proposition n’est plus ouverte. Écrivez-nous sur WhatsApp.'], 409);
            }
            $svc->adjust($q, $text);
            return $this->out(['ok' => true]);
        }
        if ((string) $r->get_param('action') === 'balance') {
            $res = $svc->payBalance($q, (string) $r->get_param('method') === 'transfer' ? 'transfer' : 'card');
            return $this->out($res, $res['ok'] ? 200 : 422);
        }
        $res = $svc->accept($q, ['first' => $t('first', 60), 'last' => $t('last', 60), 'phone' => $t('phone', 30), 'email' => strtolower($t('email', 160))], (string) $r->get_param('method'));
        return $this->out($res, $res['ok'] ? 200 : 422);
    }

    /** @param array<string,mixed> $d */
    private function out(array $d, int $status = 200): WP_REST_Response
    {
        if (isset($d['message'])) {
            $d['message'] = L::run($this->en, static fn (): string => L::t((string) $d['message']));
        }
        $res = new WP_REST_Response($d, $status);
        $res->header('Cache-Control', 'no-store');
        return $res;
    }

    /* ---------- Page ---------- */

    private static function e(string $s): string
    {
        return esc_html($s);
    }

    /** Lignes regroupées par jour, dans l'ordre. @param array<string,mixed> $q @return array<string,array<int,array<string,mixed>>> */
    private static function byDay(array $q): array
    {
        $out = [];
        $lines = $q['lines'] ?? [];
        // Par jour ; dans une journée, l'ordre de saisie (tri stable).
        usort($lines, static fn (array $a, array $b): int => strcmp($a['date'] ?: '9999', $b['date'] ?: '9999'));
        foreach ($lines as $l) {
            $out[$l['date'] ?: ''][] = $l;
        }
        return $out;
    }

    /** +33612345618 → +33 6 12 34 56 18 (les autres numéros restent tels quels). */
    public static function phone(string $p): string
    {
        if (preg_match('/^\+33(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $p, $m)) {
            return '+33 ' . $m[1] . ' ' . $m[2] . ' ' . $m[3] . ' ' . $m[4] . ' ' . $m[5];
        }
        if (preg_match('/^0(\d)(\d{2})(\d{2})(\d{2})(\d{2})$/', $p, $m)) {
            return '0' . $m[1] . ' ' . $m[2] . ' ' . $m[3] . ' ' . $m[4] . ' ' . $m[5];
        }
        return $p;
    }

    private static function waNumber(): string
    {
        $d = preg_replace('/\D/', '', MissionOrder::legal()['phone']) ?? '';
        return str_starts_with($d, '0') && strlen($d) === 10 ? '33' . substr($d, 1) : $d;
    }

    /** Le client lit sa proposition dans sa langue. @param array<string,mixed>|null $q */
    public static function page(?array $q, string $etat = ''): string
    {
        return L::run(Quotes::isEn($q), static fn (): string => self::render($q, $etat), $q['tr'] ?? []);
    }

    /** @param array<string,mixed>|null $q */
    private static function render(?array $q, string $etat): string
    {
        $css = ':root{--n:#0B1F3A;--g:#C6A15B;--gd:#7A5C2B;--i:#F6F1E7;--m:#B7C0CE}*{box-sizing:border-box}'
            . 'body{margin:0;background:var(--n);color:var(--i);font:16px/1.55 Jost,system-ui,sans-serif;-webkit-font-smoothing:antialiased}'
            . 'main{max-width:680px;margin:0 auto}.brand{text-align:center;padding:26px 20px 0}.brand b{display:block;font:500 18px "Cormorant Garamond",Georgia,serif;letter-spacing:.16em;text-transform:uppercase}'
            . '.brand small{display:block;font-size:10px;letter-spacing:.28em;text-transform:uppercase;color:var(--g);margin-top:4px}'
            . '.hero{padding:56px 24px 34px;background:linear-gradient(180deg,rgba(6,18,42,.2),rgba(6,18,42,.88)),radial-gradient(120% 90% at 70% 0%,#1d3560 0%,#0B1F3A 70%)}'
            . '.k{font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:var(--g)}h1{font:500 40px/1.06 "Cormorant Garamond",Georgia,serif;margin:12px 0 0}'
            . '.for{margin:12px 0 0;color:#D5DAE3;font-size:15px}.meta{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:16px 24px;border-bottom:1px solid rgba(198,161,91,.3);font-size:13px;color:var(--m)}'
            . '.sec{padding:26px 24px 6px}h2{font:500 28px/1.15 "Cormorant Garamond",Georgia,serif;margin:0 0 8px}.intro{font:italic 500 19px/1.45 "Cormorant Garamond",Georgia,serif;color:#E6E1D6;margin:0}'
            . '.day{padding:20px 0;border-bottom:1px solid rgba(246,241,231,.12)}.day:last-child{border-bottom:0}.it{margin-top:10px}.it h3{font:500 22px/1.2 "Cormorant Garamond",Georgia,serif;margin:4px 0 0}'
            . '.it p{margin:6px 0 0;font-size:14px;color:#D5DAE3}.row{display:flex;justify-content:space-between;gap:12px;margin-top:8px;font-size:14px}.row span:first-child{color:var(--m)}'
            . '.tot{margin:8px 24px 0;padding:22px 20px;background:var(--i);color:var(--n)}.tot .l{display:flex;justify-content:space-between;align-items:baseline}.tot b{font:600 34px "Cormorant Garamond",Georgia,serif}'
            . '.tot small{display:block;text-align:right;color:#4A5466;font-size:12px}.tot p{margin:14px 0 0;padding-top:14px;border-top:1px solid #DDD3BF;font-size:13px;line-height:1.5}'
            . '.acts{padding:24px;display:flex;flex-direction:column;gap:12px}.btn{display:block;width:100%;text-align:center;text-decoration:none;font:500 15px Jost,sans-serif;padding:17px;border:0;cursor:pointer}'
            . '.gold{background:var(--g);color:var(--n)}.ghost{background:transparent;color:var(--i);border:1px solid rgba(246,241,231,.5)}.lnk{color:var(--g);font-size:14px;text-align:center;padding:8px}'
            . '.box{margin:0 24px;padding:20px;border:1px solid rgba(198,161,91,.4)}.box h2{font-size:22px}.note{font-size:13px;line-height:1.6;color:var(--m)}'
            . 'form{display:none}form.on{display:block}label{display:block;font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:var(--m);margin-top:14px}'
            . 'input,textarea{display:block;width:100%;margin-top:6px;font:15px Jost,sans-serif;background:transparent;border:0;border-bottom:1px solid rgba(246,241,231,.35);color:var(--i);padding:8px 0;letter-spacing:0;text-transform:none}'
            . 'textarea{border:1px solid rgba(246,241,231,.35);padding:10px;min-height:110px}.two{display:grid;grid-template-columns:1fr 1fr;gap:14px}'
            . '.pay{display:flex;gap:10px;margin-top:10px}.pay label{flex:1;margin:0;border:1px solid rgba(246,241,231,.35);padding:14px;text-transform:none;letter-spacing:0;font-size:14px;color:var(--i);cursor:pointer}'
            . '.pay input{display:inline;width:auto;margin:0 8px 0 0}.err{color:#F2B8A8;font-size:14px;min-height:20px;margin-top:10px}.ok{width:56px;height:56px;border:1px solid var(--g);border-radius:50%;display:flex;align-items:center;justify-content:center;color:var(--g);margin-bottom:18px}'
            . '.bank{margin-top:14px;font-size:15px;line-height:1.8}.bank span{color:var(--m)}.foot{padding:30px 24px 40px;text-align:center;font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#7F8BA0}'
            . '.app{margin:20px 24px 0;padding:22px 20px;background:var(--i);color:var(--n)}.app h2{font-size:24px}.app ul{margin:12px 0 18px;padding:0;list-style:none;font-size:14px}.app li{padding:4px 0}.app li:before{content:"— ";color:var(--gd)}'
            . '.app .btn{background:var(--n);color:var(--i)}@media(min-width:720px){main{padding-bottom:30px}.hero{padding:80px 40px 44px}h1{font-size:52px}.sec,.acts{padding-left:40px;padding-right:40px}.meta{padding:16px 40px}.tot,.box,.app{margin-left:40px;margin-right:40px}}'
            . '@media print{form,.acts,.box{display:none}}';
        $head = '<!doctype html><html lang="' . (L::en() ? 'en' : 'fr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
            . '<title>' . L::t('Votre proposition') . ' · French Class Prestige</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>' . $css . '</style></head><body><main><div class="brand"><b>French Class Prestige</b><small>' . L::t('L’art d’accompagner') . '</small></div>';
        $foot = '<div class="foot">French Class Prestige · Paris</div></main></body></html>';
        $wa = 'https://wa.me/' . self::waNumber();
        if ($q === null) {
            return $head . '<div class="hero"><span class="k">' . L::t('Votre proposition') . '</span><h1>' . L::t('Lien introuvable') . '</h1><p class="for">' . L::t('Ce lien n’est pas valide. Écrivez-nous : nous vous renvoyons votre proposition.') . '</p></div>'
                . '<div class="acts"><a class="btn gold" href="' . esc_url($wa) . '">' . L::t('Écrire sur WhatsApp') . '</a></div>' . $foot;
        }
        $today = wp_date('Y-m-d');
        $st = Quotes::status($q, $today);
        $c = $q['client'];
        $who = Quotes::addressee($c);
        $t = Quotes::totalsOf($q);
        $due = Quotes::dueNow($q, $today);
        $waQ = esc_url($wa . '?text=' . rawurlencode(L::t('Bonjour, à propos de ma proposition ') . $q['num'] . ' : '));
        $pdf = esc_url(add_query_arg('pdf', '1', QuoteService::link($q)));

        // Acompte reçu : séjour confirmé, solde à régler par le client lui-même.
        if (in_array($st, ['deposit', 'late'], true)) {
            $bal = Quotes::balanceAmount($q);
            $api = esc_url_raw(rest_url(self::NS . '/proposition'));
            $back = $etat === 'solde';
            $hasCard = in_array('card', $q['pay']['methods'] ?? ['card', 'transfer'], true) || (string) ($q['balance']['link'] ?? '') !== '';
            $h = $head . '<div class="sec" style="padding-top:44px"><div class="ok" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>'
                . '<span class="k">' . ($back ? L::t('Paiement reçu') : L::t('Votre séjour est confirmé')) . '</span><h1 style="margin-top:12px">' . ($back ? L::t('Merci') . ($who !== '' ? ', ' . self::e($who) : '') . '.' : L::t('Votre séjour approche.')) . '</h1>'
                . '<p class="for">' . ($back ? L::t('Nous enregistrons votre règlement : cette page se met à jour dans un instant.') : L::t('Votre acompte est bien reçu et vos prestations sont réservées. Il reste le solde, à régler avant le ') . self::e(Quotes::longDate(Quotes::balanceDue($q))) . '.') . '</p></div>';
            if ($back) {
                return $h . '<script>setTimeout(function(){location.href=location.href.replace(/&etat=solde/,"")},5000)</script>' . $foot;
            }
            $h .= '<div class="tot"><div class="l"><span class="k" style="color:var(--n)">' . L::t('Solde à régler') . '</span><b>' . self::e(Quotes::eur($bal)) . '</b></div>'
                . '<small>' . L::t('avant le ') . self::e(Quotes::longDate(Quotes::balanceDue($q))) . '</small><small>' . L::t('Total du séjour ') . self::e(Quotes::eur($t['ttc'])) . ' · ' . L::t('acompte reçu ') . self::e(Quotes::eur((int) ($q['paid']['amount'] ?? 0))) . '</small></div>'
                . '<div class="acts" id="acts">' . ($hasCard ? '<button class="btn gold" type="button" data-bal="card">' . L::t('Régler le solde par carte') . '</button>' : '')
                . '<button class="btn ghost" type="button" data-bal="transfer">' . L::t('Régler par virement') . '</button><div class="err" role="alert"></div></div>'
                . '<div class="box" id="bank" style="display:none"><h2>' . L::t('Votre virement') . '</h2>' . self::bankHtml($bal, Quotes::balanceRef($q)) . '<p class="note" style="margin:12px 0 0">' . L::t('Nous vous écrivons dès réception des fonds.') . '</p></div>'
                . '<div class="acts" style="padding-top:8px"><a class="lnk" href="' . $pdf . '">' . L::t('Télécharger ma proposition (PDF)') . '</a><a class="lnk" href="' . $waQ . '">' . L::t('Une question ? Écrire sur WhatsApp') . '</a></div>'
                . self::conditionsHtml()
                . '<script>(function(){var K=' . wp_json_encode((string) $q['key']) . ',API=' . wp_json_encode($api) . ',E=document.querySelector("#acts .err");'
                . 'document.querySelectorAll("[data-bal]").forEach(function(b){b.addEventListener("click",function(){var m=b.getAttribute("data-bal");E.textContent="";b.disabled=true;'
                . 'fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({q:K,action:"balance",method:m})}).then(function(r){return r.json()}).then(function(j){b.disabled=false;'
                . 'if(!j||!j.ok){E.textContent=(j&&j.message)||"' . L::t('Une erreur est survenue. Réessayez.') . '";return}if(j.redirect){location.href=j.redirect;return}var x=document.getElementById("bank");x.style.display="block";x.scrollIntoView({behavior:"smooth",block:"start"})},function(){b.disabled=false;E.textContent="' . L::t('Connexion interrompue. Réessayez.') . '"})})})})();</script>';
            return $h . $foot;
        }
        // Réglée : confirmation et invitation à l'application.
        if ($st === 'paid') {
            return $head . '<div class="sec" style="padding-top:44px"><div class="ok" aria-hidden="true"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></div>'
                . '<h1>' . L::t('Merci') . ($who !== '' ? ', ' . self::e($who) : '') . '.<br><em style="color:var(--g)">' . L::t('Votre séjour est confirmé.') . '</em></h1>'
                . '<p class="for">' . L::t('Vos prestations sont réservées. Votre confirmation vient de vous être envoyée par e-mail.') . '</p></div>'
                . self::appCard() . '<div class="acts" style="padding-top:8px"><a class="lnk" href="' . $pdf . '">' . L::t('Télécharger ma proposition (PDF)') . '</a></div>' . $foot;
        }
        // Acceptée, virement attendu.
        if ($st === 'accepted' && ($q['accepted']['method'] ?? '') === 'transfer') {
            return $head . '<div class="sec" style="padding-top:44px"><span class="k">' . L::t('Proposition acceptée') . '</span><h1 style="margin-top:12px">' . L::t('Merci') . ($who !== '' ? ', ' . self::e($who) : '') . '.</h1>'
                . '<p class="for">' . L::t('Votre séjour sera confirmé dès réception de votre virement') . ((int) ($q['accepted']['amount'] ?? $due) < $t['ttc'] ? L::t(' d’acompte. Le solde sera à régler avant le ') . self::e(Quotes::longDate(Quotes::balanceDue($q))) : '') . L::t('. Nous vous écrivons à ce moment-là.') . '</p></div>'
                . '<div class="box" style="margin-top:20px"><h2>' . L::t('Votre virement') . '</h2>' . self::bankHtml((int) ($q['accepted']['amount'] ?? $due), (string) $q['num']) . '</div>'
                . '<div class="acts"><a class="btn ghost" href="' . $pdf . '">' . L::t('Télécharger ma proposition (PDF)') . '</a><a class="lnk" href="' . $waQ . '">' . L::t('Une question ? Écrire sur WhatsApp') . '</a></div>' . $foot;
        }
        // Retour du paiement par carte, webhook pas encore reçu.
        if ($st === 'accepted' && $etat === 'ok') {
            return $head . '<div class="sec" style="padding-top:44px"><span class="k">' . L::t('Paiement reçu') . '</span><h1 style="margin-top:12px">' . L::t('Merci') . ($who !== '' ? ', ' . self::e($who) : '') . '.</h1>'
                . '<p class="for">' . L::t('Nous finalisons la confirmation de votre séjour : cette page se met à jour dans un instant.') . '</p></div>'
                . '<script>setTimeout(function(){location.href=location.href.replace(/&etat=ok/,"")},5000)</script>' . $foot;
        }

        $h = $head . '<div class="hero"><span class="k">' . L::t('Votre proposition') . '</span><h1>' . self::e(Quotes::heading($q)) . '</h1>'
            . '<p class="for">' . ($who !== '' ? L::t('Préparée pour ') . self::e($who) . ' · ' : '') . (int) $q['pax'] . ' ' . L::t((int) $q['pax'] > 1 ? 'voyageurs' : 'voyageur') . '</p></div>'
            . '<div class="meta"><span>' . L::t('Réf. ') . self::e((string) $q['num']) . ((int) $q['version'] > 1 ? ' · V' . (int) $q['version'] : '') . '</span><span>'
            . ($st === 'expired' ? L::t('Expirée le ') . self::e(Quotes::longDate((string) $q['issued']['until'])) : (!empty($q['issued']['until']) ? L::t('Valable jusqu’au ') . self::e(Quotes::longDate((string) $q['issued']['until'])) : '')) . '</span></div>';
        $h .= '<div class="sec"><h2>' . L::t('Votre séjour, jour par jour') . '</h2>' . (($q['intro'] ?? '') !== '' ? '<p class="intro">' . nl2br(self::e(L::free((string) $q['intro']))) . '</p>' : '') . '</div><div class="sec" style="padding-top:0">';
        foreach (self::byDay($q) as $day => $lines) {
            $h .= '<div class="day"><span class="k">' . self::e($day !== '' ? Quotes::dayLabel($day) : L::t('Pendant votre séjour')) . '</span>';
            foreach ($lines as $l) {
                $sub = Quotes::fleet($l);
                $per = Quotes::fleetPrices($l);
                $h .= '<div class="it"><h3>' . self::e(L::free((string) $l['title'])) . '</h3>' . ($l['detail'] !== '' ? '<p>' . self::e(L::free((string) $l['detail'])) . '</p>' : '')
                    . ($per !== '' ? '<p>' . self::e($per) . '</p>' : '')
                    . ((float) ($l['disc'] ?? 0) > 0 ? '<p>' . L::t('Remise de ') . self::e(L::num((string) $l['disc'])) . L::t(' % · au lieu de ') . self::e(Quotes::eur(Quotes::lineTotal($l), false)) . '</p>' : '')
                    . '<div class="row"><span>' . self::e(trim(($l['time'] !== '' ? $l['time'] . ' · ' : '') . $sub, ' ·')) . '</span><span>' . self::e(Quotes::eur(Quotes::lineNet($l), false)) . '</span></div></div>';
            }
            $h .= '</div>';
        }
        // Les remises des prestations sont déjà dans chaque ligne ; ici, la remise d'ensemble seulement.
        $gd = (float) ($q['disc'] ?? 0);
        $sub = Quotes::totals($q['lines'])['ttc'];
        $h .= '</div>' . ($gd > 0 ? '<div class="sec" style="padding-top:4px"><div class="row"><span>' . L::t('Sous-total') . '</span><span>' . self::e(Quotes::eur($sub)) . '</span></div>'
            . '<div class="row"><span>' . L::t('Remise de ') . self::e(L::num((string) $gd)) . ' %</span><span>− ' . self::e(Quotes::eur($sub - $t['ttc'])) . '</span></div></div>' : '') . '<div class="tot"><div class="l"><span class="k" style="color:var(--n)">' . L::t('Total TTC') . '</span><b>' . self::e(Quotes::eur($t['ttc'])) . '</b></div><small>' . L::t('dont TVA ') . self::e(Quotes::eur($t['vat'])) . '</small>'
            . ($due !== $t['ttc'] ? '<small>' . L::t('À régler à l’acceptation : ') . self::e(Quotes::eur($due)) . L::t(' (acompte ') . (int) $q['pay']['pct'] . L::t(' %) · solde de ') . self::e(Quotes::eur($t['ttc'] - $due)) . ' ' . L::t('avant le ') . self::e(Quotes::longDate(Quotes::balanceDue($q))) . '</small>' : '')
            . '<p>' . L::t('Toujours inclus : chauffeur bilingue, rafraîchissements, Wi-Fi et chargeurs à bord, suivi de vos vols.') . '</p></div>';

        if (in_array($st, ['expired', 'refused', 'draft'], true)) {
            $h .= '<div class="acts"><p class="note" style="margin:0">' . ($st === 'expired' ? L::t('Cette proposition a expiré. Écrivez-nous : nous vous en préparons une nouvelle, à jour.') : L::t('Cette proposition n’est plus ouverte.')) . '</p>'
                . '<a class="btn gold" href="' . $waQ . '">' . L::t('Écrire sur WhatsApp') . '</a><a class="lnk" href="' . $pdf . '">' . L::t('Télécharger la proposition (PDF)') . '</a></div>';
            return $h . self::conditionsHtml() . $foot;
        }
        if ($st === 'accepted') {
            $h .= '<div class="acts" style="padding-bottom:0"><p class="note" style="margin:0">' . L::t('Votre paiement n’a pas été finalisé. Vous pouvez le reprendre ci-dessous, par carte ou par virement.') . '</p></div>';
        }
        $methods = $q['pay']['methods'] ?? ['card', 'transfer'];
        $adjSent = $st === 'adjust';
        $h .= '<div class="acts" id="acts"><button class="btn gold" type="button" data-open="acc">' . L::t('Accepter et régler') . '</button>'
            . '<button class="btn ghost" type="button" data-open="adj">' . ($adjSent ? L::t('Ajustement demandé · en préparer un autre') : L::t('Demander un ajustement')) . '</button>'
            . '<a class="lnk" href="' . $pdf . '">' . L::t('Télécharger la proposition (PDF)') . '</a></div>';
        $h .= '<form class="box" id="acc" novalidate><h2>' . L::t('Confirmer votre séjour') . '</h2><p class="note" style="margin:0">' . L::t('Vérifiez vos informations : votre espace client est ouvert en même temps, pour suivre vos chauffeurs et retrouver vos factures.') . '</p>'
            . '<div class="two"><label>' . L::t('Prénom') . '<input name="first" autocomplete="given-name" value="' . esc_attr((string) $c['first']) . '" required></label><label>' . L::t('Nom') . '<input name="last" autocomplete="family-name" value="' . esc_attr((string) $c['last']) . '"></label></div>'
            . '<label>' . L::t('Téléphone') . '<input name="phone" type="tel" autocomplete="tel" value="' . esc_attr((string) $c['phone']) . '" required></label>'
            . '<label>E-mail<input name="email" type="email" autocomplete="email" value="' . esc_attr((string) $c['email']) . '" placeholder="' . L::t('Pour recevoir vos confirmations') . '" required></label>'
            . '<label style="margin-top:20px">' . L::t('Règlement · ') . self::e(Quotes::eur($due)) . '</label><div class="pay">'
            . (in_array('card', $methods, true) ? '<label><input type="radio" name="method" value="card" checked>' . L::t('Carte, Apple Pay, Google Pay') . '</label>' : '')
            . (in_array('transfer', $methods, true) ? '<label><input type="radio" name="method" value="transfer"' . (!in_array('card', $methods, true) ? ' checked' : '') . '>' . L::t('Virement') . '</label>' : '') . '</div>'
            . '<p class="note">' . L::t('Par carte, votre séjour est confirmé immédiatement. Par virement, il l’est à réception des fonds. En continuant, vous acceptez les conditions de réservation ci-dessous.') . '</p>'
            . '<div class="err" role="alert"></div><button class="btn gold" type="submit">' . L::t('Confirmer et régler') . '</button></form>';
        $h .= '<form class="box" id="adj" novalidate><h2>' . L::t('Que souhaitez-vous ajuster ?') . '</h2><label>' . L::t('Votre message') . '<textarea name="text" placeholder="' . L::t('Un autre horaire, un véhicule plus grand, une journée en plus…') . '"></textarea></label>'
            . '<div class="err" role="alert"></div><button class="btn gold" type="submit">' . L::t('Envoyer ma demande') . '</button></form>';
        $h .= self::conditionsHtml();
        $h .= '<div class="box" style="margin-top:8px"><h2>' . L::t('Une question ?') . '</h2><p class="note" style="margin:0">' . L::t('La Maison vous répond sous 2 heures, de 7 h à 21 h.') . '</p><p style="margin:10px 0 0"><a class="lnk" style="padding:0" href="' . $waQ . '">' . L::t('Écrire sur WhatsApp') . '</a></p></div>';
        $api = esc_url_raw(rest_url(self::NS . '/proposition'));
        $h .= '<script>(function(){var K=' . wp_json_encode((string) $q['key']) . ',API=' . wp_json_encode($api) . ';'
            . 'document.querySelectorAll("[data-open]").forEach(function(b){b.addEventListener("click",function(){var f=document.getElementById(b.getAttribute("data-open"));document.querySelectorAll("form").forEach(function(x){x.classList.toggle("on",x===f&&!x.classList.contains("on"))});if(f.classList.contains("on"))f.scrollIntoView({behavior:"smooth",block:"start"})})});'
            . 'function send(f,body){var e=f.querySelector(".err"),btn=f.querySelector("button[type=submit]");e.textContent="";btn.disabled=true;body.q=K;'
            . 'return fetch(API,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(body)}).then(function(r){return r.json()}).then(function(j){btn.disabled=false;if(!j||!j.ok){e.textContent=(j&&j.message)||"' . L::t('Une erreur est survenue. Réessayez.') . '";return null}return j},function(){btn.disabled=false;e.textContent="' . L::t('Connexion interrompue. Réessayez.') . '";return null})}'
            . 'document.getElementById("acc").addEventListener("submit",function(ev){ev.preventDefault();var f=ev.target,d={action:"accept"};["first","last","phone","email"].forEach(function(k){d[k]=f.elements[k].value});var m=f.querySelector("input[name=method]:checked");d.method=m?m.value:"";'
            . 'send(f,d).then(function(j){if(!j)return;if(j.redirect){location.href=j.redirect}else{location.reload()}})});'
            . 'document.getElementById("adj").addEventListener("submit",function(ev){ev.preventDefault();var f=ev.target;send(f,{action:"adjust",text:f.elements.text.value}).then(function(j){if(!j)return;f.innerHTML="<h2>' . L::t('Merci, c’est noté.') . '</h2><p class=\"note\" style=\"margin:0\">' . L::t('Nous préparons une nouvelle version de votre proposition et vous l’envoyons très vite.') . '</p>"})});'
            . '})();</script>';
        return $h . $foot;
    }

    private static function appCard(): string
    {
        return '<div class="app"><span class="k" style="color:var(--gd)">' . L::t('L’application de la Maison') . '</span><h2 style="margin-top:8px">' . L::t('Votre séjour vous y attend déjà.') . '</h2><ul>'
            . '<li>' . L::t('Le prénom et la photo de votre chauffeur la veille') . '</li><li>' . L::t('Son arrivée suivie en direct') . '</li><li>' . L::t('Vos trajets, vos reçus et vos factures') . '</li><li>' . L::t('La Maison à un message, pour tout le reste') . '</li></ul>'
            . '<a class="btn" href="' . esc_url(home_url(L::en() ? '/en/my-space/' : '/mon-espace/')) . '">' . L::t('Ouvrir l’application') . '</a>'
            . '<p class="note" style="color:#4A5466;margin:12px 0 0">' . L::t('Connectez-vous avec votre e-mail : un code vous est envoyé. Sur votre téléphone, « Ajouter à l’écran d’accueil » installe l’application.') . '</p></div>';
    }

    private static function bankHtml(int $cents, string $ref): string
    {
        $b = QuoteService::settings();
        return '<div class="bank"><div><span>' . L::t('Montant') . '</span> · <b>' . esc_html(Quotes::eur($cents)) . '</b></div><div><span>' . L::t('Titulaire') . '</span> · ' . esc_html($b['holder']) . '</div>'
            . ($b['iban'] !== '' ? '<div><span>IBAN</span> · ' . esc_html($b['iban']) . '</div>' : '<div><span>IBAN</span> · ' . L::t('communiqué par la Maison') . '</div>')
            . ($b['bic'] !== '' ? '<div><span>BIC</span> · ' . esc_html($b['bic']) . '</div>' : '')
            . '<div><span>' . L::t('Référence à indiquer') . '</span> · <b>' . esc_html($ref) . '</b></div></div>';
    }

    /** Conditions résumées (reprises des conditions de réservation de la Maison). @return array<int,array{0:string,1:string}> */
    public static function conditions(): array
    {
        return [
            [L::t('Règlement'), L::t('Le montant à régler pour confirmer figure sur cette proposition : le prix total, ou un acompte. Lorsqu’un acompte est demandé, le solde est à régler au plus tard 3 jours avant la première prestation (7 jours pour un séjour ou un groupe). Les sommes versées constituent un acompte. Par carte, confirmation immédiate ; par virement, à réception des fonds. Aucune donnée de carte n’est conservée par la Maison.')],
            [L::t('Solde'), L::t('Un rappel vous est adressé avant l’échéance. Si le solde n’est pas reçu la veille de la prestation, la Maison peut annuler la réservation ; l’acompte lui reste alors acquis, sans autres frais.')],
            [L::t('Annulation'), L::t('Sans frais jusqu’à 24 h avant un transfert, 48 h avant une mise à disposition ou un groupe. 50 % entre ce délai et 2 h avant ; 100 % à moins de 2 h ou en cas de non-présentation.')],
            [L::t('Attente'), L::t('Offerte : 60 min à l’aéroport dès l’atterrissage réel, 30 min en gare, 15 min à une adresse. Au-delà, au tarif horaire de la gamme, par tranche de 15 min.')],
            [L::t('Vols'), L::t('Les retards sont suivis sans frais. Vol annulé : report sans frais ou avoir. Si le chauffeur est déjà sur place, 50 % restent dus.')],
            [L::t('Mise à disposition'), L::t('Toute heure commencée est due, avec une tolérance de 15 minutes. Les kilomètres au-delà du forfait sont relevés en fin de journée.')],
            [L::t('Confidentialité'), L::t('Vos trajets et vos informations restent strictement confidentiels. Nos chauffeurs sont liés par un engagement de discrétion.')],
            [L::t('Médiation'), L::t('Toute réclamation est à adresser par écrit à la Maison. À défaut de solution amiable, le client consommateur peut saisir gratuitement le médiateur de la consommation ') . Mediation::NAME . ', ' . Mediation::ADDRESS . ' · ' . Mediation::SITE . '.'],
        ];
    }

    private static function conditionsHtml(): string
    {
        $h = '<div class="sec"><h2 style="font-size:22px">' . L::t('Conditions de votre réservation') . '</h2>';
        foreach (self::conditions() as [$k, $v]) {
            $h .= '<p class="note" style="margin:0 0 10px"><b style="color:var(--g);font-weight:500">' . esc_html($k) . '.</b> ' . esc_html($v) . '</p>';
        }
        return $h . '</div>';
    }

    /* ---------- PDF (A4, deux pages) ---------- */

    /** Découpe un texte à la largeur donnée (points). @return string[] */
    private static function wrap(string $s, float $size, float $width, string $font = 'R'): array
    {
        $out = [];
        $cur = '';
        foreach (preg_split('/\s+/u', trim($s)) ?: [] as $w) {
            $try = $cur === '' ? $w : $cur . ' ' . $w;
            if ($cur !== '' && SimplePdf::width($try, $size, $font) > $width) {
                $out[] = $cur;
                $cur = $w;
            } else {
                $cur = $try;
            }
        }
        if ($cur !== '') {
            $out[] = $cur;
        }
        return $out;
    }

    /** @param array<string,mixed> $q */
    public static function pdf(array $q): string
    {
        return L::run(Quotes::isEn($q), static fn (): string => self::renderPdf($q), $q['tr'] ?? []);
    }

    /** @param array<string,mixed> $q */
    private static function renderPdf(array $q): string
    {
        $L = MissionOrder::legal();
        $B = QuoteService::settings();
        $navy = [0.043, 0.122, 0.227];
        $gold = [0.541, 0.416, 0.184];
        $line = [0.776, 0.631, 0.357];
        $grey = [0.29, 0.33, 0.40];
        $rule = [0.886, 0.855, 0.792];
        $eur = static fn (int $c): string => L::en() ? '€' . number_format($c / 100, 2) : number_format($c / 100, 2, ',', ' ') . ' €';
        $c = $q['client'];
        $t = Quotes::totalsOf($q);
        $due = Quotes::dueNow($q);
        $x0 = 48.0;
        $x1 = 547.0;
        $p = new SimplePdf();
        $legal = $L['company'] . ' · ' . $L['address'] . ' · SIRET ' . $L['siret'] . ($B['vat'] !== '' ? ' · ' . L::t('TVA ') . $B['vat'] : '') . ($L['evtc'] !== '' ? ' · ' . L::t('Registre VTC ') . $L['evtc'] : '');
        $footer = static function (SimplePdf $p, string $page) use ($legal, $x0, $x1, $grey, $rule): void {
            $p->line($x0, 58, $x1, 58, $rule, 0.6);
            $yy = 44.0;
            foreach (self::wrap($legal, 7.5, 420) as $l) {
                $p->text($x0, $yy, $l, 7.5, 'R', $grey);
                $yy -= 10;
            }
            $p->text($x1 - 18, 44, $page, 7.5, 'R', $grey);
        };
        $issued = (string) ($q['issued']['date'] ?? wp_date('Y-m-d'));
        $until = (string) ($q['issued']['until'] ?? Quotes::validUntil($issued, (int) $q['validity']));

        // Page 1 : la proposition.
        $p->rect(0, 836, 595.28, 6, $navy);
        $p->text($x0, 790, 'FRENCH CLASS PRESTIGE', 15, 'T', $navy, 2.4);
        $p->text($x0, 776, L::t('L’ART D’ACCOMPAGNER'), 6.5, 'R', $gold, 2.4);
        $r = static fn (float $y, string $s, float $size, string $f, array $rgb) => $p->text($x1 - SimplePdf::width($s, $size, $f === 'B' ? 'R' : $f), $y, $s, $size, $f, $rgb);
        $r(792, (L::en() ? 'No. ' : 'N° ') . $q['num'] . ((int) $q['version'] > 1 ? ' · V' . (int) $q['version'] : ''), 9, 'B', $navy);
        $r(780, L::t('Émise le ') . Quotes::longDate($issued), 8.5, 'R', $grey);
        $r(768, L::t('Valable jusqu’au ') . Quotes::longDate($until), 8.5, 'R', $grey);
        $p->line($x0, 748, $x1, 748, $line, 0.8);
        $p->text($x0, 724, L::t('PROPOSITION'), 7.5, 'R', $gold, 2.2);
        $y = 698.0;
        foreach (self::wrap(Quotes::heading($q), 26, $x1 - $x0, 'T') as $l) {
            $p->text($x0, $y, $l, 26, 'T', $navy);
            $y -= 28;
        }
        $y -= 8;
        $p->line($x0, $y, 290, $y, $rule, 0.6);
        $p->line(310, $y, $x1, $y, $rule, 0.6);
        $y -= 16;
        $p->text($x0, $y, L::t('PRÉPARÉE POUR'), 7, 'R', $grey, 1.4);
        $p->text(310, $y, L::t('VOTRE INTERLOCUTEUR'), 7, 'R', $grey, 1.4);
        $y -= 16;
        $p->text($x0, $y, Quotes::addressee($c) !== '' ? Quotes::addressee($c) : '—', 11, 'R', $navy);
        $p->text(310, $y, 'French Class Prestige', 11, 'R', $navy);
        $y -= 14;
        $p->text($x0, $y, trim(($c['company'] !== '' ? $c['company'] . ' · ' : '') . self::phone((string) $c['phone'])), 9, 'R', $grey);
        $p->text(310, $y, 'WhatsApp ' . $L['phone'], 9, 'R', $grey);
        $y -= 12;
        $p->text($x0, $y, (int) $q['pax'] . ' ' . L::t((int) $q['pax'] > 1 ? 'voyageurs' : 'voyageur') . ((int) $q['bags'] > 0 ? ' · ' . (int) $q['bags'] . ' ' . L::t((int) $q['bags'] > 1 ? 'bagages' : 'bagage') : ''), 9, 'R', $grey);
        $p->text(310, $y, 'reservation@frenchclassprestige.com', 9, 'R', $grey);
        $y -= 26;
        if (($q['intro'] ?? '') !== '') {
            $intro = (Quotes::addressee($c) !== '' ? Quotes::addressee($c) . ', ' : '') . lcfirst(L::free((string) $q['intro']));
            foreach (array_slice(self::wrap($intro, 12, $x1 - $x0, 'T'), 0, 4) as $l) {
                $p->text($x0, $y, $l, 12, 'T', [0.12, 0.18, 0.28]);
                $y -= 16;
            }
            $y -= 6;
        }
        // Tableau des prestations.
        $cols = [$x0 + 4, $x0 + 84, 400, $x1 - 4];
        $p->text($cols[0], $y, 'DATE', 7, 'R', $grey, 1.2);
        $p->text($cols[1], $y, L::t('PRESTATION'), 7, 'R', $grey, 1.2);
        $p->text($cols[2], $y, L::t('GAMME'), 7, 'R', $grey, 1.2);
        $p->text($cols[3] - SimplePdf::width(L::t('PRIX TTC'), 7, 'R') - 10, $y, L::t('PRIX TTC'), 7, 'R', $grey, 1.2);
        $y -= 7;
        $p->line($x0, $y, $x1, $y, $navy, 0.8);
        $rows = [];
        foreach (self::byDay($q) as $lines) {
            foreach ($lines as $l) {
                $rows[] = $l;
            }
        }
        $page = 1;
        foreach ($rows as $l) {
            $title = self::wrap(L::free((string) $l['title']), 9.5, 300, 'B');
            $detail = $l['detail'] !== '' ? self::wrap(L::free((string) $l['detail']), 8, 300) : [];
            if (Quotes::fleetPrices($l) !== '') {
                $detail = array_merge($detail, self::wrap(Quotes::fleetPrices($l), 8, 300));
            }
            if ((float) ($l['disc'] ?? 0) > 0) {
                $detail[] = L::t('Remise de ') . L::num((string) $l['disc']) . L::t(' % · au lieu de ') . $eur(Quotes::lineTotal($l));
            }
            $hgt = max(12 * count($title) + 10 * count($detail), 11 * count(explode(' + ', Quotes::fleet($l)))) + 14;
            if ($y - $hgt < 230) {
                // Trop de lignes : suite du tableau sur une page intermédiaire.
                $footer($p, (string) $page);
                $p->newPage();
                $page++;
                $p->rect(0, 836, 595.28, 6, $navy);
                $p->text($x0, 790, 'FRENCH CLASS PRESTIGE', 12, 'T', $navy, 2);
                $r(790, (L::en() ? 'No. ' : 'N° ') . $q['num'], 8.5, 'R', $grey);
                $y = 750;
            }
            $y -= 16;
            $date = $l['date'] !== '' ? Quotes::dayLabel((string) $l['date']) : '';
            $p->text($cols[0], $y, $date !== '' ? mb_substr($date, 0, 3) . '. ' . mb_substr($date, mb_strpos($date, ' ') + 1) : '—', 9, 'R', $navy);
            $yy = $y;
            foreach ($title as $tl) {
                $p->text($cols[1], $yy, $tl, 9.5, 'B', $navy);
                $yy -= 12;
            }
            foreach ($detail as $dl) {
                $p->text($cols[1], $yy + 1, $dl, 8, 'R', $grey);
                $yy -= 10;
            }
            $gy = $y;
            foreach (Quotes::fleet($l) !== '' ? explode(' + ', Quotes::fleet($l)) : ['—'] as $gl) {
                $p->text($cols[2], $gy, $gl, 9, 'R', $navy);
                $gy -= 11;
            }
            $yy = min($yy, $gy + 1);
            $price = $eur(Quotes::lineNet($l));
            $p->text($cols[3] - SimplePdf::width($price, 9, 'R'), $y, $price, 9, 'R', $navy);
            $y = $yy - 4;
            $p->line($x0, $y, $x1, $y, $rule, 0.5);
        }
        // Totaux et inclus.
        $y -= 22;
        $ty = $y;
        $p->text($x0, $ty, L::t('TOUJOURS INCLUS'), 7, 'R', $navy, 1.4);
        $ty -= 14;
        foreach (self::wrap(L::t('Chauffeur bilingue en tenue, rafraîchissements, Wi-Fi et chargeurs à bord, suivi de vos vols, un seul interlocuteur pour tout le séjour : French Class Prestige.'), 8.5, 230) as $l) {
            $p->text($x0, $ty, $l, 8.5, 'R', $grey);
            $ty -= 12;
        }
        $tx = 340.0;
        $kv = static function (string $k, string $v, float $yy) use ($p, $tx, $x1, $grey): void {
            $p->text($tx, $yy, $k, 9, 'R', $grey);
            $p->text($x1 - SimplePdf::width($v, 9, 'R'), $yy, $v, 9, 'R', $grey);
        };
        if ((float) ($q['disc'] ?? 0) > 0) {
            $sub = Quotes::totals($q['lines'])['ttc'];
            $kv(L::t('Sous-total'), $eur($sub), $y);
            $y -= 15;
            $kv(L::t('Remise de ') . L::num((string) $q['disc']) . ' %', '− ' . $eur($sub - $t['ttc']), $y);
            $y -= 15;
        }
        $kv(L::t('Total HT'), $eur($t['ht']), $y);
        $y -= 15;
        foreach ($t['rates'] as $rate => $v) {
            $kv(L::t('TVA ') . $rate . ' %', $eur($v['vat']), $y);
            $y -= 15;
        }
        $p->line($tx, $y + 8, $x1, $y + 8, $navy, 0.8);
        $y -= 14;
        $p->text($tx, $y + 4, L::t('TOTAL TTC'), 7.5, 'R', $navy, 1.4);
        $tot = $eur($t['ttc']);
        $p->text($x1 - SimplePdf::width($tot, 20, 'TB'), $y, $tot, 20, 'TB', $navy);
        $y -= 16;
        $payTxt = $due !== $t['ttc'] ? L::t('Acompte de ') . (int) $q['pay']['pct'] . L::t(' % à l’acceptation : ') . $eur($due) . L::t(' · solde avant le ') . Quotes::longDate(Quotes::balanceDue($q)) : L::t('Règlement à l’acceptation, par carte ou virement');
        $p->text($x1 - SimplePdf::width($payTxt, 8.5, 'R'), $y, $payTxt, 8.5, 'R', $grey);
        $footer($p, (string) $page);

        // Dernière page : conditions, règlement, accord.
        $p->newPage();
        $p->rect(0, 836, 595.28, 6, $navy);
        $p->text($x0, 790, 'FRENCH CLASS PRESTIGE', 12, 'T', $navy, 2);
        $r(790, (L::en() ? 'No. ' : 'N° ') . $q['num'] . ((int) $q['version'] > 1 ? ' · V' . (int) $q['version'] : ''), 8.5, 'R', $grey);
        $p->line($x0, 772, $x1, 772, $line, 0.8);
        $p->text($x0, 740, L::t('Conditions de votre réservation'), 21, 'T', $navy);
        $y = 712.0;
        $colW = 232.0;
        $conds = self::conditions();
        for ($i = 0; $i < count($conds); $i += 2) {
            $rowY = $y;
            $min = $y;
            foreach ([0, 1] as $k) {
                if (!isset($conds[$i + $k])) {
                    continue;
                }
                [$ttl, $txt] = $conds[$i + $k];
                $cx = $k === 0 ? $x0 : $x0 + $colW + 35;
                $p->text($cx, $rowY, mb_strtoupper($ttl), 7.5, 'B', $gold, 1.4);
                $yy = $rowY - 14;
                foreach (self::wrap($txt, 8.5, $colW) as $l) {
                    $p->text($cx, $yy, $l, 8.5, 'R', $navy);
                    $yy -= 12;
                }
                $min = min($min, $yy);
            }
            $y = $min - 14;
        }
        // Encadré de règlement.
        $y -= 6;
        $boxTop = $y;
        $boxH = 150.0;
        $p->line($x0, $boxTop, $x1, $boxTop, $navy, 0.8);
        $p->line($x0, $boxTop - $boxH, $x1, $boxTop - $boxH, $navy, 0.8);
        $p->line($x0, $boxTop, $x0, $boxTop - $boxH, $navy, 0.8);
        $p->line($x1, $boxTop, $x1, $boxTop - $boxH, $navy, 0.8);
        $p->text($x0 + 18, $boxTop - 26, L::t('Régler votre séjour'), 16, 'T', $navy);
        $amount = ($due !== $t['ttc'] ? L::t('Acompte : ') : L::t('Montant : ')) . $eur($due);
        $p->text($x1 - 18 - SimplePdf::width($amount, 9.5, 'R'), $boxTop - 24, $amount, 9.5, 'B', $navy);
        $p->line($x0, $boxTop - 38, $x1, $boxTop - 38, $rule, 0.6);
        $mid = ($x0 + $x1) / 2;
        $p->line($mid, $boxTop - 38, $mid, $boxTop - $boxH, $rule, 0.6);
        $p->text($x0 + 18, $boxTop - 58, L::t('PAR CARTE'), 7.5, 'B', $gold, 1.4);
        $yy = $boxTop - 74;
        foreach (self::wrap(L::t('Ouvrez votre proposition en ligne : vous l’acceptez et réglez par carte, Apple Pay ou Google Pay, depuis votre téléphone ou l’application de la Maison.'), 8.5, $mid - $x0 - 36) as $l) {
            $p->text($x0 + 18, $yy, $l, 8.5, 'R', $grey);
            $yy -= 12;
        }
        $p->text($x0 + 18, $yy - 4, L::t('Le lien vous a été envoyé par WhatsApp et e-mail.'), 8.5, 'B', $navy);
        $bx = $mid + 18;
        $p->text($bx, $boxTop - 58, L::t('PAR VIREMENT'), 7.5, 'B', $gold, 1.4);
        $bank = [[L::t('Titulaire'), $B['holder']], ['IBAN', $B['iban'] !== '' ? $B['iban'] : L::t('communiqué par la Maison')], ['BIC', $B['bic'] !== '' ? $B['bic'] : '—'], [L::t('Référence'), (string) $q['num']]];
        $yy = $boxTop - 76;
        foreach ($bank as [$k, $v]) {
            $p->text($bx, $yy, $k, 8.5, 'R', $grey);
            $p->text($bx + 58, $yy, $v, 8.5, $k === L::t('Référence') ? 'B' : 'R', $navy);
            $yy -= 15;
        }
        $y = $boxTop - $boxH - 30;
        $p->text($x0, $y, L::t('OU BON POUR ACCORD · DATE'), 7, 'R', $grey, 1.2);
        $p->text(310, $y, 'SIGNATURE', 7, 'R', $grey, 1.2);
        $p->line($x0, $y - 32, 290, $y - 32, [0.54, 0.58, 0.64], 0.6);
        $p->line(310, $y - 32, $x1, $y - 32, [0.54, 0.58, 0.64], 0.6);
        $y -= 66;
        $p->text($x0, $y, L::t('Au plaisir de vous accompagner.'), 13, 'T', [0.12, 0.18, 0.28]);
        $p->text($x0, $y - 16, 'FRENCH CLASS PRESTIGE', 8, 'R', $navy, 2);
        $footer($p, (string) ($page + 1));
        return $p->output();
    }
}
