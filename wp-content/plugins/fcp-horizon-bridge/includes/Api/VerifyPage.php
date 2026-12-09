<?php
declare(strict_types=1);

namespace FCP\Horizon\Api;

/**
 * Page de vérification d'une carte de membre (scannée par un partenaire).
 * N'affiche que le nécessaire : statut, titulaire abrégé, formule, numéro, validité,
 * et, pour un privilège, son intitulé et le bouton de validation (espace partenaire).
 */
final class VerifyPage
{
    /**
     * @param array<string,mixed>|null $v
     * @param array<string,string>|null $priv
     */
    public static function render(?array $v, ?array $priv, string $token, string $redeemUrl, string $espaceUrl): string
    {
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $crest = defined('FCP_HORIZON_URL') ? FCP_HORIZON_URL . 'assets/img/crest-gold.png' : '';
        $date = static function (string $d): string {
            $t = strtotime($d);
            return $t ? date('d/m/Y', $t) : '';
        };
        if ($v === null) {
            $body = '<p class="k">VÉRIFICATION</p><h1>Carte non reconnue</h1><p>Ce code a expiré ou n’est pas valide. Le membre peut afficher un nouveau code depuis son application.</p>';
        } else {
            $ok = (bool) $v['valid'];
            $body = '<p class="k">VÉRIFICATION DU STATUT</p>'
                . '<div class="st ' . ($ok ? 'ok' : 'no') . '">' . ($ok ? 'Membre valide' : 'Adhésion non active') . '</div>'
                . '<h1>' . $e((string) $v['holder']) . '</h1>'
                . '<dl><div><dt>Statut</dt><dd>' . $e((string) $v['plan']) . '</dd></div>'
                . '<div><dt>Numéro</dt><dd>' . $e((string) $v['number']) . '</dd></div>'
                . ($v['until'] !== '' ? '<div><dt>Valide jusqu’au</dt><dd>' . $e($date((string) $v['until'])) . '</dd></div>' : '') . '</dl>';
            if ($priv !== null) {
                $body .= '<div class="pv"><p class="k">PRIVILÈGE</p><p class="t">' . $e($priv['title']) . '</p>'
                    . ($priv['conditions'] !== '' ? '<p class="c">' . $e($priv['conditions']) . '</p>' : '')
                    . ($priv['status'] === 'validated' ? '<p class="st no">Déjà utilisé</p>'
                        : ($ok ? '<button id="go" type="button">Valider le privilège</button><p id="msg" class="c" role="status"></p>' : ''))
                    . '</div>';
            }
            $body .= '<p class="n">Les informations personnelles du membre, ses paiements et ses réservations ne sont jamais communiqués.</p>';
        }
        $js = $priv !== null && $v !== null && $v['valid'] ? '<script>(function(){var b=document.getElementById("go"),m=document.getElementById("msg");if(!b)return;b.onclick=function(){b.disabled=true;fetch(' . json_encode($redeemUrl) . ',{method:"POST",credentials:"same-origin",headers:{"Content-Type":"application/json"},body:JSON.stringify({t:' . json_encode($token) . '})}).then(function(r){return r.json()}).then(function(j){m.textContent=j.message||"";if(j.ok){b.remove();}else{b.disabled=false;if(/Connectez/.test(j.message||"")){m.innerHTML=m.textContent+\' <a href="' . $e($espaceUrl) . '">Mon espace partenaire</a>\';}}}).catch(function(){b.disabled=false;m.textContent="Connexion impossible. Réessayez.";});};})();</script>' : '';
        return '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">'
            . '<title>Vérification membre · French Class Prestige</title>'
            . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500&family=Jost:wght@300;400;500&display=swap">'
            . '<style>body{margin:0;min-height:100vh;background:#10213D;color:#F7F4ED;font:300 16px/1.5 Jost,Helvetica,Arial,sans-serif;display:flex;justify-content:center}'
            . 'main{width:100%;max-width:440px;padding:32px 24px 48px;box-sizing:border-box}img{display:block;width:46px;height:auto;margin:0 0 28px}'
            . '.k{font-size:11px;letter-spacing:.24em;color:#C6A35E;margin:0 0 8px}h1{font:400 34px/1.1 "Cormorant Garamond",Georgia,serif;margin:10px 0 20px}'
            . '.st{display:inline-block;border-radius:20px;padding:6px 14px;font-size:13px;font-weight:500}.st.ok{background:#C6A35E;color:#10213D}.st.no{background:rgba(247,244,237,.12);color:#F7F4ED}'
            . 'dl{margin:0;border-top:1px solid rgba(198,163,94,.35)}dl div{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid rgba(247,244,237,.12)}dt{color:rgba(247,244,237,.7)}dd{margin:0;font-weight:400}'
            . '.pv{margin-top:24px;padding:18px;border:1px solid rgba(198,163,94,.45);border-radius:12px}.t{font:400 22px/1.2 "Cormorant Garamond",Georgia,serif;margin:0 0 8px}.c{font-size:13px;color:rgba(247,244,237,.75);margin:8px 0 0}'
            . 'button{margin-top:14px;width:100%;border:0;border-radius:8px;padding:14px;background:#C6A35E;color:#10213D;font:500 15px Jost,sans-serif;cursor:pointer}a{color:#C6A35E}'
            . '.n{margin-top:28px;font-size:12px;color:rgba(247,244,237,.6)}</style></head><body><main>'
            . ($crest !== '' ? '<img src="' . $e($crest) . '" alt="French Class Prestige">' : '')
            . $body . '</main>' . $js . '</body></html>';
    }
}
