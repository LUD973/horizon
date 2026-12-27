<?php
declare(strict_types=1);

namespace FCP\Horizon\Application;

use FCP\Horizon\Api\DriverController;
use FCP\Horizon\Console\ConsoleRepository;
use FCP\Horizon\Console\Finance;
use FCP\Horizon\Console\Roles;
use FCP\Horizon\Data\Providers\Brevo\BrevoClient;
use FCP\Horizon\Data\SupabaseClient;
use FCP\Horizon\Domain\Chauffeurs;
use FCP\Horizon\Domain\DriverDossier;
use FCP\Horizon\Domain\PublicReference;
use FCP\Horizon\Support\Config;
use FCP\Horizon\Support\Logger;
use FCP\Horizon\Support\RateLimiter;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Course partagée dans les groupes WhatsApp de partenaires.
 *
 * La Maison partage un lien (bouton « Partager sur WhatsApp » de la Console). Le chauffeur disponible l'ouvre,
 * voit la course sans aucune donnée du client (date, heure, trajet, gamme, rémunération), et la prend en laissant
 * son nom, son téléphone, son e-mail et son véhicule. Dès ce moment, plus personne ne peut la prendre.
 * La Maison confirme (ou refuse, et la course se rouvre) depuis la Console : le partenaire est alors ajouté
 * aux chauffeurs, reçoit son bon de mission et son lien d'application (documents, RIB).
 *
 * État dans enquiry_details.flexible_json.open : state (open|claimed|closed), claim{…}, shared_at, log[].
 */
final class PartnerOffer
{
    private const NS = 'fcp/v1';
    private const PATH = '/course-partenaire';

    public function __construct(private Config $config)
    {
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'routes']);
        // Servie dès « init » : la page ne dépend ni du thème, ni d'une page WordPress, ni des extensions qui gèrent les 404.
        add_action('init', [$this, 'serve'], 1);
    }

    public static function sign(string $ref): string
    {
        return substr(hash_hmac('sha256', 'open|' . $ref, DriverController::secret()), 0, 20);
    }

    public static function link(string $ref): string
    {
        return home_url(self::PATH . '/?r=' . rawurlencode($ref) . '&s=' . self::sign($ref));
    }

    public function routes(): void
    {
        $open = '__return_true';
        $dispatch = static fn (): bool => current_user_can(Roles::DISPATCH) || current_user_can(Roles::MANAGE);
        register_rest_route(self::NS, '/offer', ['methods' => 'GET', 'callback' => [$this, 'show'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/offer/claim', ['methods' => 'POST', 'callback' => [$this, 'claim'], 'permission_callback' => $open]);
        register_rest_route(self::NS, '/console/share', ['methods' => 'POST', 'callback' => [$this, 'share'], 'permission_callback' => $dispatch]);
        register_rest_route(self::NS, '/console/claim', ['methods' => 'POST', 'callback' => [$this, 'decide'], 'permission_callback' => $dispatch]);
    }

    /* ---------- Côté partenaire (public, lien signé) ---------- */

    /** @return array<string,mixed>|null */
    private function rowFor(WP_REST_Request $req): ?array
    {
        $ref = (string) $req->get_param('r');
        if (!PublicReference::isValid($ref) || !hash_equals(self::sign($ref), (string) $req->get_param('s'))) {
            return null;
        }
        return $this->repo()->byReference($ref);
    }

    public function show(WP_REST_Request $req): WP_REST_Response
    {
        $row = $this->rowFor($req);
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 404);
        }
        return $this->out(['ok' => true, 'course' => self::publicView($row), 'state' => self::state($row)], 200);
    }

    public function claim(WP_REST_Request $req): WP_REST_Response
    {
        if (!(new RateLimiter(6))->allow('claim_' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? '')))) {
            return $this->out(['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans une minute.'], 429);
        }
        $row = $this->rowFor($req);
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Lien invalide.'], 404);
        }
        $t = static fn ($k, int $n) => trim(mb_substr(sanitize_text_field((string) $req->get_param($k)), 0, $n));
        $claim = [
            'name'    => $t('name', 80),
            'phone'   => preg_replace('/[^0-9+ ]/', '', $t('phone', 24)) ?? '',
            'email'   => sanitize_email($t('email', 120)),
            'vehicle' => $t('vehicle', 60),
            'plate'   => strtoupper(preg_replace('/[^A-Za-z0-9\- ]/', '', $t('plate', 16)) ?? ''),
            'company' => $t('company', 120),
            'evtc'    => DriverDossier::evtc($t('evtc', 40)),
            'at'      => gmdate('Y-m-d\TH:i:s\Z') . '-' . bin2hex(random_bytes(4)), // unique : départage deux demandes à la même seconde
        ];
        if (mb_strlen($claim['name']) < 3 || strlen(preg_replace('/\D/', '', $claim['phone']) ?? '') < 9 || !is_email($claim['email']) || mb_strlen($claim['vehicle']) < 3 || strlen($claim['plate']) < 5) {
            return $this->out(['ok' => false, 'message' => 'Indiquez votre nom, votre téléphone, votre e-mail, votre véhicule et son immatriculation.'], 422);
        }
        if ($t('evtc', 40) !== '' && $claim['evtc'] === '') {
            return $this->out(['ok' => false, 'message' => 'Vérifiez votre numéro au registre VTC (EVTC suivi de chiffres).'], 422);
        }
        if (!$req->get_param('ok_rules')) {
            return $this->out(['ok' => false, 'message' => 'Confirmez que vous êtes chauffeur VTC en règle (carte, assurance, véhicule).'], 422);
        }
        // Relecture juste avant d'écrire : la première personne qui prend la course l'obtient.
        $row = $this->repo()->byReference((string) $row['public_reference']);
        $state = $row ? self::state($row) : 'closed';
        if ($state !== 'open') {
            return $this->out(['ok' => false, 'taken' => true, 'message' => 'Cette course vient d’être prise. Merci, et à très vite pour la prochaine.'], 409);
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $before = $flex;
        $open = is_array($flex['open'] ?? null) ? $flex['open'] : [];
        $open['state'] = 'claimed';
        $open['claim'] = $claim;
        $open['log'][] = ['at' => time(), 'txt' => 'Prise par ' . $claim['name'] . ' (' . $claim['phone'] . ')'];
        $flex['open'] = $open;
        if (!\FCP\Horizon\Data\RideLock::take(new SupabaseClient($this->config), (string) $row['details']['id'], $before, $flex)) {
            return $this->out(['ok' => false, 'taken' => true, 'message' => 'Cette course vient d’être prise. Merci, et à très vite pour la prochaine.'], 409);
        }
        $this->alertMaison($row, $claim);
        return $this->out(['ok' => true, 'message' => 'Merci ' . strtok($claim['name'], ' ') . ' ! La course vous est réservée. La Maison vous confirme sous quelques minutes par WhatsApp, avec votre bon de mission.'], 200);
    }

    /* ---------- Côté Maison (Console) ---------- */

    public function share(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $row = PublicReference::isValid($ref) ? $this->repo()->byReference($ref) : null;
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $before = $flex;
        if (!empty($flex['dispatch'])) {
            return $this->out(['ok' => false, 'message' => 'Cette course a déjà un chauffeur.'], 409);
        }
        $open = is_array($flex['open'] ?? null) ? $flex['open'] : ['log' => []];
        if (($open['state'] ?? '') !== 'claimed') {
            $open['state'] = 'open';
        }
        $open['shared_at'] = time();
        $open['log'][] = ['at' => time(), 'txt' => 'Lien partagé sur WhatsApp'];
        $flex['open'] = $open;
        if (!\FCP\Horizon\Data\RideLock::take(new SupabaseClient($this->config), (string) $row['details']['id'], $before, $flex)) {
            return $this->out(['ok' => false, 'message' => 'Cette course vient de changer. Rouvrez la fiche.'], 409);
        }
        $v = self::publicView($row);
        $pay = $v['pay'] !== null ? number_format((float) $v['pay'], 0, ',', ' ') . ' €' : 'à convenir';
        $text = "*French Class Prestige · Course à pourvoir*\n"
            . $v['when'] . "\n\n"
            . 'Départ : ' . $v['origin'] . "\n"
            . ($v['destination'] !== '' ? 'Arrivée : ' . $v['destination'] . "\n" : '')
            . 'Gamme : ' . trim($v['range'] . ($v['passengers'] ? ' · ' . $v['passengers'] . ' passager' . ($v['passengers'] > 1 ? 's' : '') : '') . ($v['luggage'] ? ' · ' . $v['luggage'] . ' bagage' . ($v['luggage'] > 1 ? 's' : '') : ''), ' ·') . "\n"
            . (in_array(\FCP\Horizon\Domain\GreeterInfo::way((string) ($row['details']['notes'] ?? '')), ['go', 'both'], true) ? "Greeter : oui, un agent spécialisé prend en charge le client à l’aéroport\n" : '')
            . 'Rémunération : ' . $pay . "\n"
            . \FCP\Horizon\Domain\RideStatus::ON_ACCOUNT . "\n\n"
            . "Si vous êtes disponible, confirmez votre présence ici :\n" . self::link($ref);
        return $this->out(['ok' => true, 'link' => self::link($ref), 'text' => $text, 'wa' => 'https://wa.me/?text=' . rawurlencode($text)], 200);
    }

    /** Confirmer (le partenaire devient chauffeur de la course) ou refuser (la course se rouvre). */
    public function decide(WP_REST_Request $req): WP_REST_Response
    {
        $ref = (string) $req->get_param('ref');
        $repo = $this->repo();
        $row = PublicReference::isValid($ref) ? $repo->byReference($ref) : null;
        if ($row === null) {
            return $this->out(['ok' => false, 'message' => 'Course introuvable.'], 404);
        }
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $before = $flex;
        $open = is_array($flex['open'] ?? null) ? $flex['open'] : [];
        $claim = is_array($open['claim'] ?? null) ? $open['claim'] : null;
        if (!empty($flex['dispatch'])) {
            return $this->out(['ok' => false, 'message' => 'Cette course a déjà un chauffeur : ' . (string) ($flex['dispatch']['name'] ?? '') . '.'], 409);
        }
        if (($open['state'] ?? '') !== 'claimed' || $claim === null) {
            return $this->out(['ok' => false, 'message' => 'Aucune demande en attente sur cette course.'], 409);
        }
        $who = wp_get_current_user()->display_name ?: 'La Maison';
        if (!$req->get_param('accept')) {
            $open['state'] = 'open';
            $open['log'][] = ['at' => time(), 'txt' => 'Proposition de ' . $claim['name'] . ' refusée par ' . $who . ' : course de nouveau ouverte'];
            unset($open['claim']);
            $flex['open'] = $open;
            if (!\FCP\Horizon\Data\RideLock::take(new SupabaseClient($this->config), (string) $row['details']['id'], $before, $flex)) {
                return $this->out(['ok' => false, 'message' => 'Cette course vient de changer. Rouvrez la fiche.'], 409);
            }
            $text = 'Bonjour ' . strtok($claim['name'], ' ') . ', merci pour votre réactivité. La course ' . $ref . ' a finalement été confiée autrement. À très vite pour la prochaine. French Class Prestige';
            return $this->out(['ok' => true, 'wa' => 'https://wa.me/' . preg_replace('/\D/', '', self::intl($claim['phone'])) . '?text=' . rawurlencode($text), 'item' => null], 200);
        }
        // Chauffeur déjà connu (même téléphone) ou nouveau partenaire.
        $digits = substr(preg_replace('/\D/', '', $claim['phone']) ?? '', -9);
        $c = null;
        foreach (Chauffeurs::all() as $x) {
            if ($digits !== '' && substr(preg_replace('/\D/', '', $x['phone']) ?? '', -9) === $digits) {
                $c = $x;
            }
        }
        if ($c === null) {
            $c = Chauffeurs::add([
                'name' => $claim['name'], 'phone' => $claim['phone'], 'email' => $claim['email'], 'vehicle' => $claim['vehicle'],
                'plate' => $claim['plate'], 'active' => true, 'source' => 'partner',
                'dossier' => ['company' => $claim['company'] ?? '', 'evtc' => $claim['evtc'] ?? '', 'notes' => 'Partenaire venu d’un groupe WhatsApp le ' . wp_date('j/m/Y') . '. Documents et RIB à recevoir.'],
            ]);
        }
        // Chauffeur déjà connu, numéro au registre encore absent : complété avec celui qu'il vient de donner.
        if ($c !== null && ($claim['evtc'] ?? '') !== '' && ($c['dossier']['evtc'] ?? '') === '') {
            $c = Chauffeurs::patch($c['id'], static function (array $x) use ($claim): array {
                $x['dossier']['evtc'] = $claim['evtc'];
                return $x;
            }) ?? $c;
        }
        if ($c === null) {
            return $this->out(['ok' => false, 'message' => 'Le chauffeur n’a pas pu être enregistré.'], 500);
        }
        $open['state'] = 'closed';
        $open['log'][] = ['at' => time(), 'txt' => 'Confirmée par ' . $who . ' pour ' . $c['name']];
        $flex['open'] = $open;
        $flex['dispatch'] = [
            'driver_id' => $c['id'], 'name' => $c['name'], 'phone' => $c['phone'], 'vehicle' => $claim['vehicle'] ?: $c['vehicle'], 'plate' => $claim['plate'] ?: $c['plate'],
            'assigned_at' => gmdate('c'), 'assigned_by' => $who . ' (partenaire WhatsApp)', 'accepted_at' => gmdate('c'),
        ];
        if (is_array($flex['auto'] ?? null)) {
            $flex['auto']['state'] = 'done';
            $flex['auto']['offer'] = null;
        }
        if (!\FCP\Horizon\Data\RideLock::take(new SupabaseClient($this->config), (string) $row['details']['id'], $before, $flex)) {
            return $this->out(['ok' => false, 'message' => 'Cette course vient d’être confiée à un autre chauffeur. Rouvrez la fiche.'], 409);
        }
        do_action('fcp_dispatch', $ref);
        $app = DriverController::appLink($c);
        $text = 'Bonjour ' . strtok($c['name'], ' ') . ", la course $ref est confirmée pour vous. Votre bon de mission vient de partir par e-mail.\n\n"
            . "Votre application chauffeur (missions, statuts du jour J, documents) :\n$app\n\n"
            . "Après la course, déposez-y vos documents (carte VTC, assurance, carte grise, Kbis…) et votre RIB pour être réglé.\nFrench Class Prestige";
        $row = $repo->byReference($ref);
        return $this->out(['ok' => true, 'wa' => 'https://wa.me/' . preg_replace('/\D/', '', self::intl($c['phone'])) . '?text=' . rawurlencode($text)], 200);
    }

    /* ---------- Page publique ---------- */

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
        status_header(200);
        header('X-Robots-Tag: noindex, nofollow');
        header('Content-Type: text/html; charset=utf-8');
        $api = esc_url_raw(rest_url(self::NS . '/'));
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">'
            . '<title>Course à pourvoir · French Class Prestige</title><meta name="theme-color" content="#0B1F3A">'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>body{margin:0;background:#0B1F3A;color:#F6F1E7;font:16px/1.5 Jost,system-ui,sans-serif}main{max-width:520px;margin:0 auto;padding:28px 20px 48px}'
            . '.k{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#C6A15B}h1{font:500 34px/1.1 "Cormorant Garamond",serif;margin:8px 0 18px}'
            . '.c{background:#F6F1E7;color:#0B1F3A;border-radius:10px;padding:18px 18px 8px;margin-bottom:18px}.r{display:flex;justify-content:space-between;gap:12px;padding:9px 0;border-bottom:1px solid #e5dcc8;font-size:15px}.r:last-child{border:0}.r span:first-child{color:#7A5C2B}'
            . '.pay{font:500 30px "Cormorant Garamond",serif;color:#C6A15B;margin:4px 0 18px}label{display:block;font-size:12px;letter-spacing:.12em;text-transform:uppercase;color:#C6A15B;margin:12px 0 4px}'
            . 'input{width:100%;box-sizing:border-box;padding:12px;border-radius:6px;border:1px solid #31476a;background:#13294a;color:#fff;font:16px Jost}.ck{display:flex;gap:10px;text-transform:none;letter-spacing:0;font-size:14px;color:#F6F1E7;margin-top:16px}.ck input{width:20px;height:20px}'
            . 'button{width:100%;margin-top:20px;padding:15px;border:0;border-radius:6px;background:#C6A15B;color:#0B1F3A;font:500 14px Jost;letter-spacing:.16em;text-transform:uppercase}button:disabled{opacity:.6}'
            . '.msg{margin-top:16px;padding:14px;border-radius:8px;background:#13294a;font-size:15px}.err{background:#4a1f1f}.note{font-size:13px;color:rgba(246,241,231,.7);margin-top:18px}</style></head><body><main id="m"><span class="k">French Class Prestige</span><h1>Chargement…</h1></main>'
            . '<script>(function(){var A=' . wp_json_encode($api) . ',q=new URLSearchParams(location.search),r=q.get("r")||"",s=q.get("s")||"",m=document.getElementById("m");'
            . 'function e(x){return String(x==null?"":x).replace(/[&<>"]/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\\"":"&quot;"}[c];});}'
            . 'function view(j){if(!j.ok){m.innerHTML="<span class=k>French Class Prestige</span><h1>Lien indisponible</h1><p>"+e(j.message||"")+"</p>";return;}var c=j.course,t=j.state!=="open";'
            . 'var h="<span class=k>French Class Prestige · Course à pourvoir</span><h1>"+e(c.when)+"</h1><div class=c>"+[["Départ",c.origin],["Arrivée",c.destination],["Gamme",c.range],["Passagers",c.passengers],["Bagages",c.luggage],["Consigne de la Maison",c.note]].filter(function(x){return x[1];}).map(function(x){return"<div class=r><span>"+x[0]+"</span><span>"+e(x[1])+"</span></div>";}).join("")+"</div>";'
            . 'h+="<div class=pay>"+(c.pay!=null?"Rémunération : "+e(c.payTxt):"Rémunération à convenir avec la Maison")+"</div><p>' . esc_html(\FCP\Horizon\Domain\RideStatus::ON_ACCOUNT) . '</p>";'
            . 'if(t){h+="<div class=msg>Cette course a déjà été prise. Merci, et à très vite pour la prochaine.</div>";m.innerHTML=h;return;}'
            . 'h+="<form id=f><label>Nom et prénom<input name=name required autocomplete=name></label><label>Téléphone (WhatsApp)<input name=phone type=tel required autocomplete=tel></label><label>E-mail (bon de mission)<input name=email type=email required autocomplete=email></label><label>Société (facultatif)<input name=company></label><label>N° au registre VTC (sur le bon de mission)<input name=evtc autocapitalize=characters placeholder=\"EVTC…\"></label><label>Véhicule<input name=vehicle required placeholder=\"Mercedes Classe E\"></label><label>Immatriculation<input name=plate required placeholder=\"AB-123-CD\"></label>";'
            . 'h+="<label class=ck><input type=checkbox name=ok_rules required> Je suis chauffeur VTC en règle : carte professionnelle, assurance et véhicule à jour.</label><button>Je prends la course</button><div id=o></div></form><p class=note>Dès votre envoi, la course vous est réservée et la Maison vous confirme par WhatsApp. Après la course, vous déposerez vos documents et votre RIB dans votre application.</p>";m.innerHTML=h;'
            . 'document.getElementById("f").addEventListener("submit",function(ev){ev.preventDefault();var f=ev.target,b=f.querySelector("button"),o=document.getElementById("o"),d={r:r,s:s};[].forEach.call(f.elements,function(i){if(i.name)d[i.name]=i.type==="checkbox"?i.checked:i.value;});b.disabled=true;b.textContent="Envoi…";'
            . 'fetch(A+"offer/claim",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(d)}).then(function(x){return x.json();}).then(function(j){if(j.ok){m.innerHTML="<span class=k>French Class Prestige</span><h1>C’est noté</h1><div class=msg>"+e(j.message)+"</div>";}else{b.disabled=false;b.textContent="Je prends la course";o.innerHTML="<div class=\'msg err\'>"+e(j.message||"Envoi impossible.")+"</div>";if(j.taken)setTimeout(load,1500);}}).catch(function(){b.disabled=false;b.textContent="Je prends la course";o.innerHTML="<div class=\'msg err\'>Pas de connexion. Réessayez.</div>";});});}'
            . 'function load(){fetch(A+"offer?r="+encodeURIComponent(r)+"&s="+encodeURIComponent(s),{cache:"no-store"}).then(function(x){return x.json();}).then(view).catch(function(){view({ok:false,message:"Pas de connexion."});});}load();})();</script></body></html>';
        exit;
    }

    /* ---------- Outils ---------- */

    /** @param array<string,mixed> $row */
    public static function state(array $row): string
    {
        $flex = is_array($row['details']['flexible_json'] ?? null) ? $row['details']['flexible_json'] : [];
        $before = $flex;
        if (!empty($flex['dispatch']) || !in_array((string) $row['status'], ['accepted', 'mission', 'qualified', 'quote_sent', 'quote_draft', 'new'], true)) {
            return 'closed';
        }
        $s = (string) ($flex['open']['state'] ?? 'open');
        return $s === 'claimed' ? 'claimed' : ($s === 'closed' ? 'closed' : 'open');
    }

    /** Vue partenaire : jamais le nom, le téléphone ni les consignes du client. @return array<string,mixed> */
    public static function publicView(array $row): array
    {
        $d = $row['details'] ?? [];
        $flex = is_array($d['flexible_json'] ?? null) ? $d['flexible_json'] : [];
        $date = (string) ($d['service_date'] ?? '');
        $ts = (int) strtotime($date . ' 12:00:00');
        $time = substr((string) ($d['service_time'] ?? ''), 0, 5);
        $pay = Finance::course($flex, is_array($row['payments'] ?? null) ? $row['payments'] : [], (string) ($d['notes'] ?? ''), $d)['cost'];
        $place = static fn ($p) => trim((string) preg_split('/,(?=[^,]*$)/', (string) $p)[0]);
        return [
            'when'        => ($date !== '' ? ucfirst(wp_date('l j F', $ts)) : '') . ($time !== '' ? ' · ' . $time : ''),
            'origin'      => $place($d['origin'] ?? ''),
            'destination' => $place($d['destination'] ?? ''),
            'range'       => ['c' => 'Confort', 'e' => 'Business', 's' => 'First', 'v' => 'Van', 'w' => 'Van VIP', 'p' => 'Sprinter VIP', 'g' => 'Groupe'][$flex['range'] ?? ''] ?? '',
            'passengers'  => (int) ($d['passengers'] ?? 0),
            'luggage'     => (int) ($d['luggage'] ?? 0),
            // Consigne de la Maison (jamais le nom, le téléphone, le vol ni les préférences du client).
            'note'        => trim(\FCP\Horizon\Domain\GreeterInfo::forDriver((string) ($d['notes'] ?? ''), (string) ($d['origin'] ?? ''), (string) ($d['destination'] ?? '')) . ' ' . (str_starts_with((string) ($d['notes'] ?? ''), '[Console') ? trim(preg_replace(['/^\[[^\]]*\]\s*/u', '/\s*•\s*Total indicatif.*$/u'], '', (string) $d['notes']) ?? '') : '')),
            'pay'         => $pay,
            'payTxt'      => $pay !== null ? number_format((float) $pay, $pay == floor((float) $pay) ? 0 : 2, ',', ' ') . ' €' : '',
        ];
    }

    /** Pour la Console. @return array<string,mixed>|null */
    public static function present(array $flex): ?array
    {
        $o = $flex['open'] ?? null;
        if (!is_array($o)) {
            return null;
        }
        return [
            'state' => (string) ($o['state'] ?? ''),
            'claim' => is_array($o['claim'] ?? null) ? $o['claim'] : null,
            'log'   => array_slice(array_map(static fn ($l) => ['at' => wp_date('j/m H:i', (int) $l['at']), 'txt' => (string) $l['txt']], is_array($o['log'] ?? null) ? $o['log'] : []), -6),
        ];
    }

    private static function intl(string $phone): string
    {
        $d = preg_replace('/\D/', '', $phone) ?? '';
        return str_starts_with($d, '0') && strlen($d) === 10 ? '33' . substr($d, 1) : $d;
    }

    private function alertMaison(array $row, array $claim): void
    {
        try {
            $to = $this->config->get('FCP_MAIL_INTERNAL') !== '' ? $this->config->get('FCP_MAIL_INTERNAL') : (string) get_option('admin_email');
            $brevo = new BrevoClient($this->config);
            if (!$brevo->isConfigured() || $to === '' || $this->config->get('FCP_MAIL_FROM') === '') {
                return;
            }
            $ref = (string) $row['public_reference'];
            $v = self::publicView($row);
            $txt = $claim['name'] . ' (' . $claim['phone'] . ', ' . $claim['vehicle'] . ' ' . $claim['plate'] . ') veut prendre la course ' . $ref . ' : ' . $v['when'] . ', ' . $v['origin'] . ' → ' . $v['destination'] . ".\nConfirmez ou refusez dans la Console : " . home_url('/console/');
            $brevo->sendEmail($this->config->get('FCP_MAIL_FROM'), 'Console FCP', $to, 'À confirmer : ' . $claim['name'] . ' prend la course ' . $ref, '<p>' . nl2br(esc_html($txt)) . '</p>', $txt);
        } catch (\Throwable $e) {
            Logger::error('Alerte partenaire non envoyée', ['error' => $e->getMessage()]);
        }
    }

    private function repo(): ConsoleRepository
    {
        return new ConsoleRepository(new SupabaseClient($this->config));
    }

    /** @param array<string,mixed> $data */
    private function out(array $data, int $status): WP_REST_Response
    {
        $r = new WP_REST_Response($data, $status);
        $r->header('Cache-Control', 'no-store');
        return $r;
    }
}
