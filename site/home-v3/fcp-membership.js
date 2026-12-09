/*! French Class Prestige — Mon espace : Horizon Membership (carte, droits, économies, privilèges, formules, entreprise, avantages à la réservation). */
(function () {
  'use strict';
  var API = '/wp-json/fcp/v1/portal/';
  var CREST = '/wp-content/plugins/fcp-horizon-bridge/assets/img/crest-gold.png';
  var X = null; // pont vers Mon espace : { render, esc, wa, account() }
  var M = { acct: null, data: null, off: false, tab: 'card', back: false, qr: null, qrT: null, plans: null, seg: 'private', priv: null, cat: '', red: null, comp: null, sav: 'since', opts: null, optKey: '', choice: '', optLoading: false, sim: 600, msg: '' };

  var CSS = [
    '#fcp-espace .fm-card{--w:100%;position:relative;width:100%;max-width:360px;aspect-ratio:85.6/53.98;border-radius:4.2% / 6.6%;overflow:hidden;box-shadow:0 14px 30px rgba(16,33,61,.28),0 2px 6px rgba(16,33,61,.18);font-family:Jost,Helvetica,Arial,sans-serif;container-type:inline-size}',
    '#fcp-espace .fm-card .br{position:absolute;inset:0;background:repeating-linear-gradient(90deg,rgba(255,255,255,.05) 0 1px,rgba(0,0,0,.035) 1px 3px)}',
    '#fcp-espace .fm-card .gl{position:absolute;inset:0;width:100%;height:100%;opacity:.22}',
    '#fcp-espace .fm-card .ed{position:absolute;inset:0;border-radius:inherit;box-shadow:inset 0 1px 0 rgba(255,255,255,.45),inset 0 -1px 0 rgba(0,0,0,.25),inset 0 0 0 1px var(--edge,rgba(0,0,0,.12))}',
    '#fcp-espace .fm-card .sh{position:absolute;inset:-40%;background:linear-gradient(115deg,transparent 40%,rgba(255,255,255,.28) 50%,transparent 60%);transform:translateX(-60%);animation:fmsh 6s ease-in-out 1.2s infinite}',
    '@keyframes fmsh{0%,70%{transform:translateX(-60%)}100%{transform:translateX(60%)}}',
    '@media (prefers-reduced-motion:reduce){#fcp-espace .fm-card .sh{animation:none;display:none}#fcp-espace .fm-flip .in{transition:none!important}}',
    '#fcp-espace .fm-card .ct{position:relative;height:100%;box-sizing:border-box;text-align:left;padding:5% 5.4% 4.6%;display:flex;flex-direction:column;justify-content:space-between;color:var(--ink);text-shadow:var(--emb)}',
    '#fcp-espace .fm-card .tp{display:flex;justify-content:space-between;align-items:flex-start}',
    '#fcp-espace .fm-card .lg{display:flex;align-items:center;gap:2.6cqw}#fcp-espace .fm-card .lg img{width:8cqw;height:auto;filter:var(--crf)}',
    '#fcp-espace .fm-card .wm{font-family:"Cormorant Garamond",Georgia,serif;font-size:3.1cqw;letter-spacing:.2em;line-height:1.25;font-weight:600}',
    '#fcp-espace .fm-card .pg{text-align:right;font-size:2.2cqw;letter-spacing:.26em;line-height:1.6;font-weight:500}',
    '#fcp-espace .fm-card .tr{font-family:"Cormorant Garamond",Georgia,serif;font-size:7.3cqw;letter-spacing:.32em;line-height:1;font-weight:500}',
    '#fcp-espace .fm-card .bt{display:flex;justify-content:space-between;align-items:flex-end}',
    '#fcp-espace .fm-card .hn{font-size:3.8cqw;letter-spacing:.16em;font-weight:500}#fcp-espace .fm-card .nb{font-size:2.5cqw;letter-spacing:.2em;margin-top:1cqw}',
    '#fcp-espace .fm-card .ms{text-align:right;font-size:2cqw;letter-spacing:.2em;line-height:1.5}#fcp-espace .fm-card .ms b{display:block;font-size:3.5cqw;letter-spacing:.14em;font-weight:500}',
    '#fcp-espace .fm-card .vs{position:relative;height:100%;text-align:left;display:flex;flex-direction:column;color:var(--ink)}',
    '#fcp-espace .fm-card .band{height:15%;margin-top:7%;background:#10213D;opacity:.9}',
    '#fcp-espace .fm-card .vr{display:flex;gap:5cqw;align-items:center;padding:4% 5%}#fcp-espace .fm-card .qr{background:#fff;padding:1.6cqw;border-radius:1.6cqw;line-height:0;width:24cqw;height:24cqw;display:flex;align-items:center;justify-content:center;color:#10213D;font-size:2.4cqw;text-align:center;line-height:1.2}',
    '#fcp-espace .fm-card .qr svg{width:100%;height:100%}#fcp-espace .fm-card .vi{display:flex;flex-direction:column;gap:1.2cqw;font-size:2.9cqw;letter-spacing:.04em;line-height:1.35}',
    '#fcp-espace .fm-card .fine{padding:0 5%;font-size:2.1cqw;letter-spacing:.06em;opacity:.85}',
    '#fcp-espace .fm-flip{perspective:1200px;width:100%;max-width:360px;background:none;border:0;padding:0;cursor:pointer;display:block;margin:0 auto}',
    '#fcp-espace .fm-flip .in{position:relative;width:100%;aspect-ratio:85.6/53.98;transform-style:preserve-3d;transition:transform .8s cubic-bezier(.2,.7,.2,1)}',
    '#fcp-espace .fm-flip.back .in{transform:rotateY(180deg)}#fcp-espace .fm-flip .fc{position:absolute;inset:0;backface-visibility:hidden;-webkit-backface-visibility:hidden}#fcp-espace .fm-flip .fc.b{transform:rotateY(180deg)}',
    '#fcp-espace .fm-reveal{animation:fmrv .9s cubic-bezier(.2,.7,.2,1) both}@keyframes fmrv{from{opacity:0;transform:translateY(14px) rotateX(18deg)}to{opacity:1;transform:none}}',
    '#fcp-espace .fm-disc{display:flex;justify-content:space-between;align-items:center;gap:12px;background:#fff;border:1px solid rgba(198,163,94,.5);border-radius:10px;padding:12px 14px}',
    '#fcp-espace .fm-disc b{font-family:"Cormorant Garamond",Georgia,serif;font-size:30px;font-weight:400;color:#10213D;white-space:nowrap}',
    '#fcp-espace .fm-tag{font-size:9.5px;letter-spacing:.18em;text-transform:uppercase}#fcp-espace .fm-tag.i{color:#2f6b4f}#fcp-espace .fm-tag.u{color:#7A5C2B}#fcp-espace .fm-tag.m{color:#10213D}#fcp-espace .fm-tag.x{color:#5a6476}',
    '#fcp-espace .fm-bar{height:4px;background:#ece6d8;border-radius:4px;overflow:hidden}#fcp-espace .fm-bar i{display:block;height:4px;background:#C6A35E}',
    '#fcp-espace .fm-rt{background:#fff;border:1px solid rgba(16,33,61,.1);border-radius:10px;padding:14px 16px;display:flex;flex-direction:column;gap:8px}',
    '#fcp-espace .fm-sub{display:flex;gap:6px;overflow-x:auto;padding-bottom:2px}#fcp-espace .fm-sub button{flex:none;border:1px solid rgba(16,33,61,.2);background:transparent;border-radius:20px;padding:8px 14px;font:13px Jost,sans-serif;color:#10213D;cursor:pointer}',
    '#fcp-espace .fm-sub button[aria-pressed="true"]{background:#10213D;color:#F7F4ED;border-color:#10213D}',
    '#fcp-espace .fm-opt{display:flex;gap:12px;align-items:flex-start;width:100%;text-align:left;background:#fff;border:1px solid rgba(16,33,61,.14);border-radius:12px;padding:14px 16px;cursor:pointer;font-family:inherit;color:#10213D}',
    '#fcp-espace .fm-opt[aria-pressed="true"]{border:1.5px solid #C6A35E;box-shadow:0 0 0 3px rgba(198,163,94,.15)}#fcp-espace .fm-opt .dt{flex:none;margin-top:3px;width:16px;height:16px;border-radius:50%;border:1.5px solid rgba(16,33,61,.35);box-sizing:border-box}',
    '#fcp-espace .fm-opt[aria-pressed="true"] .dt{border:5px solid #C6A35E}#fcp-espace .fm-opt .pr{flex:none;text-align:right;display:flex;flex-direction:column;gap:2px}#fcp-espace .fm-opt s{font-size:12px;color:#8b93a1}',
    '#fcp-espace .fm-opt .pv{font-family:"Cormorant Garamond",Georgia,serif;font-size:23px;line-height:1;white-space:nowrap}',
    '#fcp-espace .fm-sum{background:#F7F4ED;border-radius:10px;padding:12px 14px;display:flex;flex-direction:column;gap:6px;font-size:13.5px}#fcp-espace .fm-sum div{display:flex;justify-content:space-between;gap:10px}',
    '#fcp-espace .fm-ov{position:fixed;inset:0;z-index:99999;background:rgba(10,22,40,.94);display:flex;align-items:center;justify-content:center;padding:24px}',
    '#fcp-espace .fm-ov .bx{width:100%;max-width:380px;color:#F7F4ED;display:flex;flex-direction:column;gap:14px;align-items:center;text-align:center}#fcp-espace .fm-ov .q{background:#fff;padding:12px;border-radius:12px;line-height:0;width:220px;height:220px}#fcp-espace .fm-ov .q svg{width:100%;height:100%}',
    '#fcp-espace .fm-pl{background:#fff;border:1px solid rgba(16,33,61,.12);border-radius:12px;padding:16px;display:flex;flex-direction:column;gap:10px}#fcp-espace .fm-pl.cur{border:1.5px solid #C6A35E}',
    '#fcp-espace .fm-sw{flex:none;width:70px;height:44px;border-radius:5px;box-shadow:inset 0 0 0 1px rgba(198,163,94,.35),0 3px 8px rgba(16,33,61,.18)}',
    '#fcp-espace .fm-badge{flex:none;max-width:84px;text-align:center;background:#10213D;color:#F7F4ED;border-radius:8px;padding:6px 9px;font-size:11px;line-height:1.25}',
    '#fcp-espace .fm-pv{background:#fff;border:1px solid rgba(16,33,61,.1);border-radius:12px;overflow:hidden;display:flex;flex-direction:column}#fcp-espace .fm-pv .ph{height:120px;background:linear-gradient(160deg,#2a3f63,#10213D) center/cover;display:flex;align-items:flex-end;padding:12px 14px;color:#F7F4ED;font-size:10px;letter-spacing:.2em}',
    '#fcp-espace .fm-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}',
    '#fcp-espace .fm-perm{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 10px;font-size:13px}#fcp-espace .fm-perm label{display:flex;gap:6px;align-items:center}'
  ].join('');

  var FIN = {
    silver: { bg: 'linear-gradient(128deg,#80868d 0%,#e4e7ea 20%,#a4aab1 41%,#f3f4f5 58%,#959ba2 79%,#d2d6da 100%)', ink: '#2a2f35', light: 1 },
    gold: { bg: 'linear-gradient(128deg,#86652b 0%,#e3c578 19%,#ae863b 40%,#f2dc9c 58%,#977231 79%,#d6b66a 100%)', ink: '#3b2a0c', light: 1 },
    navy: { bg: 'radial-gradient(110% 120% at 15% 0%,#22385f 0%,#10213D 50%,#0a1628 100%)', ink: '#d6b86f', light: 0, edge: 'rgba(198,163,94,.35)' },
    black: { bg: 'radial-gradient(120% 90% at 85% 0%,#2a2722 0%,#0c0c0e 55%,#050506 100%)', ink: '#d9bd78', light: 0, edge: 'rgba(198,163,94,.55)' },
    ivory: { bg: 'linear-gradient(135deg,#fbf9f3 0%,#F7F4ED 45%,#ece5d4 100%)', ink: '#8a6a2e', light: 1, edge: 'rgba(198,163,94,.7)', ivory: 1 }
  };
  var RANGES = { c: 'Confort', e: 'Business', s: 'First · Classe S', v: 'Van' };

  function esc(s) { return X ? X.esc(s) : String(s == null ? '' : s); }
  function eur(c) { return c == null ? '' : (c / 100).toLocaleString('fr-FR', { minimumFractionDigits: c % 100 ? 2 : 0, maximumFractionDigits: 2 }) + ' €'; }
  function api(path, body) {
    return fetch(API + path, { method: body ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store', headers: body ? { 'Content-Type': 'application/json' } : {}, body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j.__status = r.status; return j; }); });
  }
  function rr() { if (X) X.render(); }
  function acct() { return X ? X.account() : 'perso'; }
  function q(a) { return a && a !== 'perso' ? '?account=' + encodeURIComponent(a) : ''; }
  function fdate(d) { if (!d) return ''; var p = d.split('-'); return p.length === 3 ? (+p[2]) + '/' + p[1] + '/' + p[0] : d; }

  function glo(light) {
    var c = light ? '#ffffff' : '#C6A35E', r = '';
    for (var i = 60; i <= 180; i += 20) r += '<ellipse cx="300" cy="40" rx="' + i + '" ry="' + i + '"/>';
    return '<svg class="gl" viewBox="0 0 342 216" preserveAspectRatio="none" aria-hidden="true"><g fill="none" stroke="' + c + '" stroke-width=".6">' + r + '</g></svg>';
  }
  function vars(f) {
    var F = FIN[f] || FIN.gold;
    return 'background:' + F.bg + ';--ink:' + F.ink + ';--edge:' + (F.edge || 'rgba(0,0,0,.12)') + ';--emb:' + (F.light ? '0 1px 0 rgba(255,255,255,.55),0 -1px 0 rgba(0,0,0,.28)' : '0 1px 0 rgba(0,0,0,.8),0 -1px 0 rgba(255,255,255,.12)') + ';--crf:' + (F.light && !F.ivory ? 'brightness(.55) saturate(.6)' : 'none');
  }
  /* Recto de la carte : logo de la Maison, programme, statut, titulaire, numéro, MEMBER SINCE. */
  function front(c) {
    var F = FIN[c.finish] || FIN.gold;
    return '<div class="fm-card" role="img" aria-label="Carte de membre ' + esc(c.plan) + ', ' + esc(c.holder) + ', numéro ' + esc(c.number) + '" style="' + vars(c.finish) + '">' +
      '<div class="br" style="opacity:' + (F.light ? 1 : .5) + '"></div>' + glo(F.light) + '<div class="sh" aria-hidden="true"></div><div class="ed"></div>' +
      '<div class="ct"><div class="tp"><div class="lg"><img src="' + CREST + '" alt=""><div class="wm">FRENCH CLASS<br>PRESTIGE</div></div><div class="pg">HORIZON<br>' + (c.segment === 'corporate' ? 'CORPORATE' : 'PRIVATE') + ' MEMBERSHIP</div></div>' +
      '<div class="tr">' + esc(String(c.plan || '').toUpperCase()) + '</div>' +
      '<div class="bt"><div><div class="hn">' + esc(c.holder || '') + '</div><div class="nb">MEMBER N° ' + esc(c.number || '') + '</div></div><div class="ms">MEMBER SINCE<b>' + esc(c.since || '') + '</b></div></div></div></div>';
  }
  /* Verso : QR sécurisé (affiché à la demande), validité, conditions, service client. */
  function back(c) {
    var F = FIN[c.finish] || FIN.gold;
    return '<div class="fm-card" style="' + vars(c.finish) + '"><div class="br" style="opacity:' + (F.light ? 1 : .5) + '"></div><div class="ed"></div><div class="vs"><div class="band"></div><div class="vr">' +
      '<div class="qr" id="fm-qr-mini">' + (M.qr && M.qr.svg ? M.qr.svg : 'QR sécurisé<br>à la demande') + '</div>' +
      '<div class="vi"><span style="font-size:2.2cqw;letter-spacing:.2em">VALIDE JUSQU’AU</span><b style="font-weight:500;font-size:3.8cqw">' + esc(fdate(c.valid_until) || '—') + '</b><span>Conditions du programme</span><span>Service membres · 7 j / 7</span></div></div>' +
      '<div class="fine">Carte de membre personnelle et non cessible. Ce n’est pas un moyen de paiement.</div></div></div>';
  }
  function cardOf(m) { return { plan: m.plan, segment: m.segment, finish: m.finish, holder: m.holder, number: m.number, since: m.since, valid_until: m.valid_until }; }

  /* ---------- Données ---------- */
  function load(force) {
    var a = acct();
    if (!force && M.acct === a && (M.data || M.loading)) return;
    M.acct = a; M.loading = true; M.data = null; M.comp = null; M.opts = null; M.choice = '';
    api('membership' + q(a)).then(function (j) {
      M.loading = false;
      if (!j.ok) { M.data = null; rr(); return; }
      M.off = j.enabled === false; M.data = j.enabled === false ? null : j; rr();
    }).catch(function () { M.loading = false; });
  }
  function member() { return M.data && M.data.member; }

  /* ---------- Accueil ---------- */
  function homeCard() {
    if (M.off || !M.data) return '';
    var m = member();
    if (m) {
      if (m.status === 'pending') return '<div class="es-card" data-fm="open" style="cursor:pointer"><span class="es-k">Mon Membership</span><span class="es-serif">Votre adhésion ' + esc(m.plan) + ' est en préparation</span><p class="es-note">Votre référent vous contacte pour la finaliser. Votre carte apparaîtra ici.</p></div>';
      return '<div class="es-card" style="gap:12px"><div class="es-row"><span class="es-k">Mon Membership</span><button type="button" class="es-link" data-fm="open" style="color:var(--gold-t)">Ouvrir ›</button></div>' +
        '<button type="button" data-fm="open" style="all:unset;cursor:pointer;display:block;width:100%;max-width:360px" aria-label="Ouvrir mon Membership">' + front(cardOf(m)) + '</button>' +
        (m.discount_label ? '<span class="es-note" style="font-size:13px">Votre remise ' + esc(m.plan) + ' : <b style="font-weight:500">' + esc(m.discount_label) + '</b> sur les prestations supplémentaires éligibles.</span>' : '') + '</div>';
    }
    var p = M.data.progress;
    if (!p) return '';
    var dots = ''; for (var i = 1; i <= p.needed; i++) dots += '<span style="flex:1;height:6px;border-radius:6px;background:' + (i <= p.done ? '#C6A35E' : '#e4ddcc') + '"></span>';
    return '<div class="es-card" style="gap:10px"><span class="es-k">Votre prochain statut : Silver</span><span class="es-serif">' + p.done + ' course' + (p.done > 1 ? 's' : '') + ' réalisée' + (p.done > 1 ? 's' : '') + ' sur ' + p.needed + '</span>' +
      '<div style="display:flex;gap:6px">' + dots + '</div><p class="es-note" style="margin:0">' + esc(p.message) + '</p>' +
      '<span class="es-note" style="font-size:11.5px">Courses payées et réalisées sur ' + p.window_months + ' mois glissants. Annulées, remboursées ou incluses dans un abonnement : non comptées.</span>' +
      '<button type="button" class="es-link" data-fm="tab" data-v="plans" style="align-self:flex-start;color:var(--gold-t);padding:0">Découvrir les formules ›</button></div>';
  }

  /* ---------- Page Membership ---------- */
  function page() {
    if (M.loading || !M.data) return '<div class="es-pg"><h1>Mon Membership</h1><p class="es-note">Chargement…</p></div>';
    var m = member(), a = acct(), corp = a !== 'perso';
    var tabs = [['card', corp ? 'Carte' : 'Ma carte'], ['savings', 'Économies'], ['privileges', 'Privilèges'], ['plans', 'Formules']];
    if (corp) tabs.push(['company', 'Mon entreprise']);
    if (!m && M.tab === 'card') M.tab = corp ? 'company' : 'plans';
    var h = '<div class="es-pg"><span class="es-k">' + (corp ? 'Mon entreprise — Membership' : 'Mon Membership') + '</span><h1>' + (m ? esc(m.segment === 'corporate' ? 'Corporate ' : '') + esc(m.plan) : 'Le Membership de la Maison') + '</h1>' +
      (M.data.preview ? '<p class="es-note" style="font-size:12px;color:var(--gold-t)">Aperçu de recette : formules et conditions en cours de validation.</p>' : '') +
      '<div class="fm-sub" role="group" aria-label="Rubriques">' + tabs.map(function (t) { return '<button type="button" data-fm="tab" data-v="' + t[0] + '" aria-pressed="' + (M.tab === t[0]) + '">' + t[1] + '</button>'; }).join('') + '</div>';
    if (M.msg) h += '<p class="es-note" role="status" style="color:var(--gold-t)">' + esc(M.msg) + '</p>';
    h += ({ card: tCard, savings: tSavings, privileges: tPriv, plans: tPlans, company: tCompany }[M.tab] || tCard)();
    return h + '</div>' + overlay();
  }

  function tCard() {
    var m = member();
    if (!m) return tPlans();
    if (m.status === 'pending') return '<div class="es-card"><span class="es-serif">Votre adhésion ' + esc(m.plan) + ' est en préparation.</span><p class="es-note">Votre référent vous contacte pour la finaliser. Aucun paiement n’a été demandé en ligne.</p></div>';
    var h = '<div class="fm-reveal" style="display:flex;flex-direction:column;gap:12px;align-items:center">' +
      '<button type="button" class="fm-flip' + (M.back ? ' back' : '') + '" data-fm="flip" aria-label="Retourner la carte"><div class="in"><div class="fc">' + front(cardOf(m)) + '</div><div class="fc b">' + back(cardOf(m)) + '</div></div></button>' +
      '<span class="es-note" style="font-size:12px">Touchez la carte pour la retourner.</span>';
    if (m.discount_label) h += '<div class="fm-disc" style="width:100%;max-width:360px"><span style="display:flex;flex-direction:column;gap:2px"><span class="fm-tag u">Votre remise ' + esc(m.plan) + '</span><span style="font-size:13px">Sur les prestations supplémentaires éligibles</span></span><b>' + (m.discount_pct ? esc(String(m.discount_pct).replace('.', ',')) + ' %' : '') + '</b></div>' +
      (m.discount_pct ? '<span class="es-note" style="font-size:11.5px;max-width:360px">' + esc(m.discount_label) + '. Votre prix membre est affiché avant chaque confirmation.</span>' : '');
    h += '<button type="button" class="es-main-btn" data-fm="qr" style="width:100%;max-width:360px">Présenter ma carte</button></div>';
    if (m.payment_state === 'late' || m.payment_state === 'paused' || m.status === 'suspended') h += '<div class="es-card" style="border-color:#9a5b12"><span class="es-k" style="color:#9a5b12">' + esc(m.payment_label || m.status_label) + '</span><p class="es-note">' + (m.payment_state === 'paused' ? 'Vos prestations incluses sont en pause le temps de régulariser votre mensualité. Vos courses déjà confirmées ne changent pas.' : 'Votre mensualité n’a pas pu être réglée. Mettez à jour votre moyen de paiement pour garder vos privilèges.') + '</p><a class="es-btn" href="' + esc(X.wa('Bonjour, je souhaite régulariser ma mensualité Membership ' + m.number + '.')) + '" target="_blank" rel="noopener">Contacter mon référent</a></div>';
    h += '<div class="es-list">' + [['Statut', m.status_label], ['Numéro de membre', m.number], ['Membre depuis', fdate(m.started)], ['Valide jusqu’au', fdate(m.valid_until)], m.renews ? ['Prochain renouvellement', fdate(m.renews)] : null, m.referent ? ['Votre référent', m.referent] : null].filter(Boolean).map(function (r) { return '<div class="es-li"><span>' + esc(r[0]) + '</span><span class="v">' + esc(r[1]) + '</span></div>'; }).join('') + '</div>';
    if (m.rights && m.rights.length) {
      h += '<span class="es-k8">Vos droits</span>' + m.rights.map(function (r) {
        var pct = r.granted ? Math.round(r.available / r.granted * 100) : 0, up = /upgrade/.test(r.kind);
        return '<div class="fm-rt"><div style="display:flex;justify-content:space-between;gap:10px"><span style="font-size:14px">' + esc(r.label) + (r.per === 'month' ? ' · ce mois' : '') + '</span><span style="white-space:nowrap"><b style="font-weight:500">' + fmtQ(r.available) + '</b> / ' + fmtQ(r.granted) + (r.kind === 'dispo_hours' ? ' h' : '') + '</span></div>' +
          '<div class="fm-bar"><i style="width:' + pct + '%"></i></div><span class="fm-tag ' + (up ? 'u' : 'i') + '">' + esc(r.tag) + '</span></div>';
      }).join('');
      if (!m.usable) h += '<p class="es-note" style="font-size:12px">Vos droits ne sont pas utilisables pour le moment.</p>';
    }
    if (m.perks && m.perks.length) h += '<span class="es-k8">Vos attentions</span><div class="es-list">' + m.perks.map(function (p) { return '<div class="es-li"><span>— ' + esc(p) + '</span></div>'; }).join('') + '</div>';
    if (m.segment === 'private') h += '<span class="es-k8">Ma famille et mes accompagnants</span><div class="es-list">' + (m.beneficiaries.length ? m.beneficiaries.map(function (b) { return '<div class="es-li"><span>' + esc(b.name) + '</span><span class="v">' + esc({ spouse: 'Conjoint', child: 'Enfant', companion: 'Accompagnant' }[b.relation] || '') + '</span></div>'; }).join('') : '<div class="es-li"><span class="es-note">Aucun bénéficiaire rattaché.</span></div>') + '</div>' +
      '<a class="es-link" href="' + esc(X.wa('Bonjour, je souhaite rattacher un proche à mon Membership ' + m.number + '.')) + '" target="_blank" rel="noopener" style="color:var(--gold-t)">Rattacher un proche ›</a><span class="es-note" style="font-size:11.5px">Les droits sont partagés entre les bénéficiaires : ils ne se multiplient pas.</span>';
    if (m.billing && m.billing.length) {
      h += '<span class="es-k8">Mes paiements et factures</span><div class="es-list">' + m.billing.slice(0, 6).map(function (b) { return '<div class="es-li"><span>' + esc(fdate(b.period)) + '</span><span class="v">' + eur(b.amount) + ' ' + esc(String(b.basis).toUpperCase()) + ' · ' + esc(b.label) + '</span></div>'; }).join('') + '</div>';
    }
    if (m.price) h += '<span class="es-k8">Mon abonnement</span><div class="es-list"><div class="es-li"><span>' + esc(m.plan) + '</span><span class="v">' + eur(m.price) + ' ' + esc(String(m.basis).toUpperCase()) + ' / mois</span></div></div><a class="es-link" href="' + esc(X.wa('Bonjour, je souhaite échanger au sujet de mon abonnement Membership ' + m.number + '.')) + '" target="_blank" rel="noopener" style="color:var(--gold-t)">Gérer mon abonnement avec mon référent ›</a>';
    return h;
  }
  function fmtQ(n) { return String(Math.round(n * 10) / 10).replace('.', ','); }

  function tSavings() {
    var m = member();
    if (!m) return '<p class="es-note">Vos économies apparaîtront ici dès votre adhésion.</p>';
    var s = m.savings || {}, d = (M.sav === 'month' ? s.month : s.since) || {};
    var h = '<div class="fm-sub" role="group"><button type="button" data-fm="sav" data-v="month" aria-pressed="' + (M.sav === 'month') + '">Ce mois-ci</button><button type="button" data-fm="sav" data-v="since" aria-pressed="' + (M.sav === 'since') + '">Depuis mon adhésion</button></div>';
    h += '<div class="es-card dark" style="gap:6px"><span class="es-k" style="color:#C6A35E">' + (M.sav === 'month' ? 'Ce mois-ci' : 'Depuis votre adhésion') + '</span><span class="es-serif" style="font-size:46px;line-height:1">' + eur(d.total || 0) + '</span><span class="es-note" style="color:rgba(247,244,237,.75)">Valeur au prix public, TTC</span></div>';
    h += '<div class="fm-rt" style="border-color:rgba(47,107,79,.35)"><span class="fm-tag i">Économies réelles</span><div class="es-row" style="margin:0"><span>Mes remises obtenues</span><b class="es-serif" style="font-size:24px">' + eur(d.discount || 0) + '</b></div><span class="es-note" style="font-size:12px">' + (d.discount_count || 0) + ' prestation(s) au tarif membre : différence entre le prix public et le prix payé.</span></div>';
    h += '<div class="fm-rt"><span class="fm-tag u">Valeur de vos privilèges</span>' +
      '<div class="es-row" style="margin:0"><span>Prestations incluses consommées</span><b class="es-serif" style="font-size:20px">' + eur(d.included || 0) + '</b></div>' +
      '<div class="es-row" style="margin:0"><span>Surclassements offerts</span><b class="es-serif" style="font-size:20px">' + eur(d.upgrade || 0) + '</b></div>' +
      '<div class="es-row" style="margin:0"><span>Privilèges partenaires utilisés</span><b class="es-serif" style="font-size:20px">' + (d.partner || 0) + '</b></div>' +
      '<span class="es-note" style="font-size:11.5px">Valeur commerciale de ce que couvre votre abonnement : elle ne s’ajoute pas à vos remises.</span></div>';
    var L = { discount: 'Tarif membre', included: 'Prestation incluse', upgrade: 'Surclassement offert', partner: 'Privilège partenaire' };
    if ((s.log || []).length) h += '<span class="es-k8">Derniers avantages</span><div class="es-list">' + s.log.map(function (l) { return '<div class="es-li"><span>' + esc(L[l.kind] || l.kind) + ' · ' + esc(fdate(l.date)) + (l.status === 'pending' ? ' · à venir' : '') + '</span><span class="v">' + (l.kind === 'partner' ? 'Offert' : eur(l.saving)) + '</span></div>'; }).join('') + '</div>';
    return h;
  }

  function tPriv() {
    if (!M.priv) { api('membership/privileges' + q(acct())).then(function (j) { M.priv = j.ok ? j : { items: [], used: [], categories: {} }; rr(); }); return '<p class="es-note">Chargement…</p>'; }
    var P = M.priv, cats = P.categories || {}, items = (P.items || []).filter(function (x) { return !M.cat || x.partner.category === M.cat; });
    var h = '<p class="es-note">Des attentions réservées aux membres, chez les partenaires de la Maison, même lorsque vous vous y rendez directement.</p>';
    var used = {}; (P.items || []).forEach(function (x) { used[x.partner.category] = 1; });
    h += '<div class="fm-sub"><button type="button" data-fm="cat" data-v="" aria-pressed="' + !M.cat + '">Tous</button>' + Object.keys(cats).filter(function (k) { return used[k]; }).map(function (k) { return '<button type="button" data-fm="cat" data-v="' + k + '" aria-pressed="' + (M.cat === k) + '">' + esc(cats[k]) + '</button>'; }).join('') + '</div>';
    if (!items.length) h += '<div class="es-card"><span class="es-serif">Vos premiers privilèges arrivent.</span><p class="es-note">La Maison sélectionne ses partenaires un à un. Ils apparaîtront ici dès la signature de chaque accord.</p></div>';
    h += '<div class="fm-grid">' + items.map(function (x) {
      var ph = x.partner.photos && x.partner.photos[0] ? 'background-image:linear-gradient(180deg,transparent 40%,rgba(10,22,40,.7)),url(' + esc(x.partner.photos[0]) + ')' : '';
      return '<div class="fm-pv"><div class="ph" style="' + ph + '">' + esc(String(x.partner.category_label).toUpperCase()) + '</div><div style="padding:14px 16px 16px;display:flex;flex-direction:column;gap:7px">' +
        '<span class="es-serif" style="font-size:22px;line-height:1.1">' + esc(x.partner.name) + '</span><span class="es-note" style="font-size:12px">' + esc([x.partner.address, x.partner.city, x.partner.country].filter(Boolean).join(' · ')) + '</span>' +
        (x.partner.presentation ? '<span class="es-note" style="font-size:12.5px">' + esc(x.partner.presentation) + '</span>' : '') +
        '<span style="font-size:15px;font-weight:400">' + esc(x.title) + '</span>' + (x.description ? '<span class="es-note" style="font-size:12.5px">' + esc(x.description) + '</span>' : '') +
        (x.conditions ? '<span class="es-note" style="font-size:12px">' + esc(x.conditions) + '</span>' : '') +
        '<span class="fm-tag u">' + esc(x.usage === 'single' ? 'Usage unique' : 'Utilisable plusieurs fois') + (x.valid_to ? ' · jusqu’au ' + esc(fdate(x.valid_to)) : '') + (x.availability ? ' · ' + esc(x.availability) : '') + '</span>' +
        (x.booking ? '<span class="es-note" style="font-size:12px">Réservation : ' + esc(x.booking) + '</span>' : '') +
        (x.eligible ? '<button type="button" class="es-main-btn" data-fm="redeem" data-v="' + esc(x.id) + '">Profiter de mon privilège</button>' : '<span class="es-note" style="font-size:12px">Réservé aux statuts ' + esc(x.plans.join(', ').replace(/private_|corporate_/g, '')) + '.</span>') + '</div></div>';
    }).join('') + '</div>';
    if ((P.used || []).length) h += '<span class="es-k8">Avantages utilisés</span><div class="es-list">' + P.used.map(function (u) { return '<div class="es-li"><span>' + esc(u.title) + ' · ' + esc(u.partner) + '</span><span class="v">' + esc(fdate(u.date)) + '</span></div>'; }).join('') + '</div>';
    return h;
  }

  function tPlans() {
    if (!M.plans) { api('membership/plans').then(function (j) { M.plans = j.ok ? j : { plans: [] }; rr(); }); return '<p class="es-note">Chargement…</p>'; }
    var m = member(), all = M.plans.plans || [], seg = M.seg, sw = { silver: FIN.silver.bg, gold: FIN.gold.bg, navy: FIN.navy.bg, black: FIN.black.bg, ivory: FIN.ivory.bg };
    var h = '<div class="fm-sub"><button type="button" data-fm="seg" data-v="private" aria-pressed="' + (seg === 'private') + '">Private</button><button type="button" data-fm="seg" data-v="corporate" aria-pressed="' + (seg === 'corporate') + '">Corporate</button></div>';
    if (!all.length) return h + '<div class="es-card"><span class="es-serif">Le Membership ouvre prochainement.</span><p class="es-note">La Maison finalise ses formules.</p></div>';
    h += '<div class="fm-rt"><span class="fm-tag m">Simulation de vos économies</span><label style="display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:14px">Vos trajets par mois (€ TTC)<input type="number" min="0" step="50" value="' + M.sim + '" data-fm-sim="1" style="width:110px;padding:8px;border:1px solid rgba(16,33,61,.2);border-radius:6px;font:inherit"></label><span class="es-note" style="font-size:11.5px">Estimation de la remise seule, hors prestations incluses et surclassements.</span></div>';
    h += all.filter(function (p) { return p.segment === seg; }).map(function (p) {
      var cur = m && m.code === p.code, est = p.discount_pct ? Math.round(M.sim * p.discount_pct / 100 * 12) : 0;
      var lines = (p.rights || []).map(function (r) { return fmtQ(r.qty) + ' ' + r.label.replace(/ inclus(es)?$| offerts$/, '').toLowerCase() + (r.per === 'month' ? ' par mois' : ' par an'); });
      if (p.welcome_upgrade) lines.unshift('Un surclassement de bienvenue offert');
      if (p.users) lines.unshift(p.users + ' utilisateurs autorisés');
      if (p.qualification) lines.unshift('Gratuit, après ' + p.qualification.rides + ' courses payées en ' + p.qualification.window_months + ' mois');
      return '<div class="fm-pl' + (cur ? ' cur' : '') + '"><div style="display:flex;gap:14px;align-items:center"><span class="fm-sw" style="background:' + (sw[p.finish] || sw.gold) + '"></span>' +
        '<span style="flex:1;display:flex;flex-direction:column;gap:2px;min-width:0"><span class="es-serif" style="font-size:24px;line-height:1">' + esc(p.name) + (p.draft ? ' <small style="font:11px Jost;color:#9a5b12">brouillon</small>' : '') + '</span><span class="es-note" style="font-size:13px">' + (p.price ? eur(p.price) + ' ' + String(p.basis).toUpperCase() + ' par mois' : p.code === 'corporate_bespoke' ? 'Sur devis' : 'Gratuit') + '</span></span>' +
        '<span class="fm-badge">' + esc(p.discount_label || '') + '</span></div>' +
        '<div style="display:flex;flex-direction:column;gap:4px">' + lines.concat(p.perks || []).slice(0, 8).map(function (l) { return '<span style="display:flex;gap:8px;font-size:13px"><span style="color:#C6A35E">—</span><span>' + esc(l) + '</span></span>'; }).join('') + '</div>' +
        (est ? '<span class="es-note" style="font-size:12px;color:#2f6b4f">Remise estimée : ' + eur(est * 100) + ' par an</span>' : '') +
        (cur ? '<span class="fm-tag u">Votre formule actuelle</span>' : p.code === 'private_silver' ? '' : p.code === 'corporate_bespoke' ? '<a class="es-btn" href="' + esc(X.wa('Bonjour, je souhaite échanger sur une formule Corporate Bespoke.')) + '" target="_blank" rel="noopener">Rencontrer la Maison</a>' :
          '<button type="button" class="es-btn" data-fm="subscribe" data-v="' + esc(p.code) + '"' + (p.draft ? ' disabled' : '') + '>' + (m ? 'Passer à ' + esc(p.name) : 'Demander mon adhésion') + '</button>') + '</div>';
    }).join('');
    return h + '<p class="es-note" style="font-size:11.5px">' + esc(M.plans.note || '') + ' Engagement annuel, paiement mensuel. Remises sur les prestations supplémentaires éligibles.</p>';
  }

  function tCompany() {
    if (!M.comp) { api('membership/company' + q(acct())).then(function (j) { M.comp = j; rr(); }); return '<p class="es-note">Chargement…</p>'; }
    if (!M.comp.ok) return '<p class="es-note">' + esc(M.comp.message || 'Réservé à l’administration du compte.') + '</p>';
    var c = M.comp.member;
    if (!c) return '<div class="es-card"><span class="es-serif">Votre entreprise n’a pas encore de formule Membership.</span><p class="es-note">Comparez les formules Corporate : droits partagés par votre équipe, facturation centralisée, reporting.</p><button type="button" class="es-btn" data-fm="tab" data-v="plans">Voir les formules</button></div>';
    var m = member() || {};
    var h = '<div style="display:flex;flex-direction:column;gap:12px;align-items:center">' + front({ plan: c.plan, segment: 'corporate', finish: m.finish || 'black', holder: m.holder, number: c.number, since: c.since }) +
      '<div class="fm-disc" style="width:100%;max-width:360px"><span style="display:flex;flex-direction:column;gap:2px"><span class="fm-tag u">Remise Corporate ' + esc(c.plan) + '</span><span style="font-size:13px">' + esc(c.discount_label) + '</span></span></div></div>';
    h += '<div class="es-list"><div class="es-li"><span>Utilisateurs autorisés</span><span class="v">' + c.users + (c.users_max ? ' / ' + c.users_max : '') + '</span></div><div class="es-li"><span>Actifs ce mois</span><span class="v">' + c.active_month + '</span></div></div>';
    h += '<span class="es-k8">Droits communs</span>' + (c.rights || []).map(function (r) { var pct = r.granted ? Math.round(r.available / r.granted * 100) : 0; return '<div class="fm-rt"><div style="display:flex;justify-content:space-between"><span>' + esc(r.label) + '</span><span><b style="font-weight:500">' + fmtQ(r.available) + '</b> / ' + fmtQ(r.granted) + '</span></div><div class="fm-bar"><i style="width:' + pct + '%"></i></div></div>'; }).join('');
    h += '<span class="es-k8">Droits et autorisations</span>' + (c.team || []).map(function (t) {
      var dis = c.can_edit ? '' : ' disabled';
      return '<div class="fm-rt" data-fm-perm="' + esc(t.id) + '"><div style="display:flex;justify-content:space-between;gap:10px"><span style="font-weight:400">' + esc(t.name || 'Collaborateur') + '</span><select name="membership_role"' + dis + ' style="font:inherit;font-size:12px">' + Object.keys(c.roles).map(function (k) { return '<option value="' + k + '"' + (t.membership_role === k ? ' selected' : '') + '>' + esc(c.roles[k]) + '</option>'; }).join('') + '</select></div>' +
        '<div class="fm-perm"><label><input type="checkbox" name="can_book"' + (t.can_book ? ' checked' : '') + dis + '> Réserve</label><label><input type="checkbox" name="can_use_included"' + (t.can_use_included ? ' checked' : '') + dis + '> Droits inclus</label><label><input type="checkbox" name="can_use_upgrades"' + (t.can_use_upgrades ? ' checked' : '') + dis + '> Surclassements</label><label><input type="checkbox" name="needs_approval"' + (t.needs_approval ? ' checked' : '') + dis + '> Validation préalable</label></div>' +
        '<div class="fm-perm">' + ['c', 'e', 's', 'v'].map(function (r) { return '<label><input type="checkbox" name="r_' + r + '"' + (t.allowed_ranges.indexOf(r) >= 0 ? ' checked' : '') + dis + '> ' + RANGES[r] + '</label>'; }).join('') + '</div>' +
        '<div class="fm-perm"><label>Plafond € / mois <input type="number" name="cap" min="0" value="' + (t.cap ? t.cap / 100 : '') + '"' + dis + ' style="width:80px"></label><label>Centre de coûts <input name="cost_center" value="' + esc(t.cost_center) + '"' + dis + ' style="width:100px"></label></div>' +
        (c.can_edit ? '<button type="button" class="es-link" data-fm="perm" data-v="' + esc(t.id) + '" style="align-self:flex-start;color:var(--gold-t);padding:0">Enregistrer</button>' : '') + '</div>';
    }).join('');
    if ((c.billing || []).length) h += '<span class="es-k8">Factures de l’abonnement</span><div class="es-list">' + c.billing.map(function (b) { return '<div class="es-li"><span>' + esc(fdate(b.period)) + '</span><span class="v">' + eur(b.amount) + ' HT · ' + esc(b.status) + '</span></div>'; }).join('') + '</div>';
    return h;
  }

  /* ---------- QR (carte ou privilège) ---------- */
  function overlay() {
    if (!M.red) return '';
    var R = M.red, left = Math.max(0, Math.round((R.expires * 1000 - Date.now()) / 1000));
    return '<div class="fm-ov" role="dialog" aria-modal="true" aria-label="Justificatif"><div class="bx"><span class="es-k" style="color:#C6A35E">' + esc(R.title ? 'Privilège · ' + R.partner : 'Carte de membre') + '</span>' +
      '<span class="es-serif" style="font-size:24px">' + esc(R.title || (member() || {}).plan || '') + '</span><div class="q" id="fm-qr">' + (R.svg || '') + '</div>' +
      (R.code ? '<span style="letter-spacing:.14em">' + esc(R.number) + ' · ' + esc(R.code.slice(0, 2) + ' ' + R.code.slice(2)) + '</span>' : '') +
      '<span id="fm-left" style="color:#C6A35E">' + (left > 0 ? 'Valable ' + Math.floor(left / 60) + ' min ' + ('0' + left % 60).slice(-2) + ' s' : 'Expiré : générez un nouveau code') + '</span>' +
      '<span class="es-note" style="color:rgba(247,244,237,.7);font-size:12px">Le partenaire voit uniquement votre statut, votre nom abrégé et le privilège. Jamais vos coordonnées, paiements ni réservations.</span>' +
      '<button type="button" class="es-main-btn" data-fm="close" style="background:#C6A35E;color:#10213D">Fermer</button></div></div>';
  }
  function qrSvg(url, cb) {
    var draw = function () { try { var z = window.qrcode(0, 'M'); z.addData(url); z.make(); cb(z.createSvgTag({ cellSize: 6, margin: 0, scalable: true })); } catch (x) { cb(''); } };
    if (window.qrcode) { draw(); return; }
    var s = document.createElement('script'); s.src = 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js'; s.onload = draw; s.onerror = function () { cb(''); }; document.head.appendChild(s);
  }
  function tick() {
    clearInterval(M.qrT);
    M.qrT = setInterval(function () {
      var el = document.getElementById('fm-left'); if (!M.red || !el) { clearInterval(M.qrT); return; }
      var left = Math.max(0, Math.round((M.red.expires * 1000 - Date.now()) / 1000));
      el.textContent = left > 0 ? 'Valable ' + Math.floor(left / 60) + ' min ' + ('0' + left % 60).slice(-2) + ' s' : 'Expiré : générez un nouveau code';
      if (!left) { var q0 = document.getElementById('fm-qr'); if (q0) q0.style.opacity = '.15'; clearInterval(M.qrT); }
    }, 1000);
  }
  function showToken(j, extra) {
    M.red = Object.assign({ expires: j.expires, url: j.url }, extra || {});
    qrSvg(j.url, function (svg) { if (M.red) { M.red.svg = svg; if (!extra || !extra.title) { M.qr = { svg: svg }; } rr(); tick(); } });
    rr();
  }

  /* ---------- Réservation : choix de l'avantage ---------- */
  function bookBlock(body, total) {
    if (M.off || !M.data || !member() || member().status !== 'active') return '';
    if (!total) return '';
    var key = JSON.stringify(body);
    if (M.optKey !== key && !M.optLoading) {
      M.optKey = key; M.optLoading = true; M.opts = null; M.choice = '';
      api('membership/options', body).then(function (j) { M.optLoading = false; if (M.optKey !== key) return; M.opts = j.ok && j.member ? j : null; if (M.opts && M.opts.options.length) M.choice = M.opts.options[0].code; rr(); }).catch(function () { M.optLoading = false; });
    }
    if (!M.opts) return M.optLoading ? '<p class="es-note">Calcul de vos avantages membre…</p>' : '';
    var O = M.opts;
    if (!O.options.length) return O.blocked ? '<p class="es-note" style="font-size:12px">' + esc(O.blocked) + '</p>' : '';
    var cls = function (o) { return /\+/.test(o.tag) || o.code === 'included' ? 'i' : o.code === 'upgrade' ? 'u' : o.code === 'member_rate' ? 'm' : 'x'; };
    var h = '<div style="display:flex;flex-direction:column;gap:10px"><span class="es-k">Vos avantages ' + esc(O.plan) + '</span>' + O.options.map(function (o) {
      var on = M.choice === o.code;
      return '<button type="button" class="fm-opt" data-fm="opt" data-v="' + esc(o.code) + '" aria-pressed="' + on + '"><span class="dt" aria-hidden="true"></span><span style="flex:1;display:flex;flex-direction:column;gap:4px;min-width:0">' +
        '<span class="fm-tag ' + cls(o) + '">' + esc(o.tag) + '</span><span style="font-size:15px;font-weight:400">' + esc(o.label) + '</span><span class="es-note" style="font-size:12px">' + esc(o.vehicle_label) +
        (Object.keys(o.uses || {}).length ? ' · ' + Object.keys(o.balance_after).map(function (k) { return 'reste ' + fmtQ(o.balance_after[k]) + ' ' + ({ transfer_business: 'transfert(s)', upgrade: 'surclassement(s)', welcome_upgrade: 'surclassement de bienvenue', dispo_hours: 'h' }[k] || ''); }).join(', ') : '') + '</span></span>' +
        '<span class="pr">' + (o.pay_cents < o.public_cents ? '<s>' + eur(o.public_cents) + '</s>' : '') + '<span class="pv">' + (o.pay_cents === 0 ? '0 €' : eur(o.pay_cents)) + '</span></span></button>';
    }).join('');
    if (O.blocked) h += '<p class="es-note" style="font-size:12px">' + esc(O.blocked) + '</p>';
    var c = choice();
    if (c) {
      h += '<div class="fm-sum"><div><span>Prix public</span><span style="text-decoration:line-through;color:#8b93a1">' + eur(c.public_cents) + ' TTC</span></div>' +
        (c.code === 'member_rate' ? '<div><span>Votre remise ' + esc(O.plan) + '</span><span>' + esc(String(c.pct).replace('.', ',')) + ' %</span></div><div><span><b style="font-weight:500">Votre tarif membre</b></span><span><b style="font-weight:500">' + eur(c.pay_cents) + ' TTC</b></span></div>' : '<div><span>' + esc(c.tag.charAt(0) + c.tag.slice(1).toLowerCase()) + '</span><span>' + esc(c.vehicle_label) + '</span></div>') +
        '<div style="color:#2f6b4f"><span>Votre économie</span><span>' + eur(c.saving_cents) + ' TTC</span></div>' +
        (Object.keys(c.uses || {}).length ? '<div><span>Droits utilisés</span><span>' + Object.keys(c.uses).map(function (k) { return fmtQ(c.uses[k]) + ' ' + ({ transfer_business: 'transfert inclus', upgrade: 'surclassement', welcome_upgrade: 'surclassement de bienvenue', dispo_hours: 'h incluses' }[k] || k); }).join(' + ') + '</span></div>' : '') + '</div>' +
        '<span class="es-note" style="font-size:11.5px">' + (Object.keys(c.uses || {}).length ? 'Le droit est réservé à la confirmation et consommé après la course ; il vous est rendu en cas d’annulation dans les délais. ' : '') + (/upgrade/.test(c.code) ? 'Surclassement selon disponibilité : s’il ne peut être confirmé, votre droit vous est rendu. ' : '') + 'Une remise et un surclassement ne se cumulent pas.</span>';
    }
    return h + '</div>';
  }
  function choice() { return M.opts && M.choice ? (M.opts.options || []).filter(function (o) { return o.code === M.choice; })[0] || null : null; }
  /* Montant à régler et éléments à joindre à la réservation (le serveur recalcule tout). */
  function bookTotal() { var c = choice(); return c ? c.pay_cents : null; }
  function bookPayload() { var c = choice(); return c ? { member_option: c.code, expected_member_pay: c.pay_cents } : null; }
  function resetBook() { M.opts = null; M.optKey = ''; M.choice = ''; }

  /* ---------- Clics ---------- */
  function onClick(t) {
    var a = t.getAttribute('data-fm'), v = t.getAttribute('data-v');
    if (!a) return false;
    M.msg = '';
    if (a === 'open') { M.tab = 'card'; X.go('member'); return true; }
    if (a === 'tab') { M.tab = v; if (X.sec() !== 'member') X.go('member'); else rr(); return true; }
    if (a === 'flip') { M.back = !M.back; rr(); return true; }
    if (a === 'sav' || a === 'seg' || a === 'cat') { M[{ sav: 'sav', seg: 'seg', cat: 'cat' }[a]] = v; rr(); return true; }
    if (a === 'opt') { M.choice = v; rr(); return true; }
    if (a === 'close') { M.red = null; clearInterval(M.qrT); rr(); return true; }
    if (a === 'qr') { t.disabled = true; api('membership/card', { account: acct() === 'perso' ? '' : acct() }).then(function (j) { t.disabled = false; if (j.ok) showToken(j); else { M.msg = j.message || 'Carte indisponible.'; rr(); } }); return true; }
    if (a === 'redeem') { t.disabled = true; api('membership/privilege', { id: v, account: acct() === 'perso' ? '' : acct() }).then(function (j) { t.disabled = false; if (j.ok) showToken(j, { title: j.title, partner: j.partner, code: j.code, number: j.number }); else { M.msg = j.message || 'Privilège indisponible.'; rr(); } }); return true; }
    if (a === 'subscribe') { t.disabled = true; api('membership/subscribe', { plan: v, account: acct() === 'perso' ? '' : acct() }).then(function (j) { M.msg = j.message || (j.ok ? 'Demande enregistrée.' : 'Demande impossible.'); if (j.ok) load(true); rr(); }); return true; }
    if (a === 'perm') {
      var box = t.closest('[data-fm-perm]'), g = function (n) { var el = box.querySelector('[name="' + n + '"]'); return el ? (el.type === 'checkbox' ? el.checked : el.value) : null; };
      api('membership/permission', { account: acct(), contact_id: v, membership_role: g('membership_role'), can_book: g('can_book'), can_use_included: g('can_use_included'), can_use_upgrades: g('can_use_upgrades'), needs_approval: g('needs_approval'),
        allowed_ranges: ['c', 'e', 's', 'v'].filter(function (r) { return g('r_' + r); }), cap: g('cap'), cost_center: g('cost_center') }).then(function (j) { M.msg = j.ok ? 'Autorisations enregistrées.' : (j.message || 'Enregistrement impossible.'); M.comp = null; rr(); });
      return true;
    }
    return false;
  }
  function onInput(t) { if (t.getAttribute('data-fm-sim')) { M.sim = Math.max(0, +t.value || 0); clearTimeout(M.simT); M.simT = setTimeout(rr, 500); return true; } return false; }

  window.FCPM = {
    bind: function (bridge) {
      X = bridge;
      if (!document.getElementById('fm-css')) { var s = document.createElement('style'); s.id = 'fm-css'; s.textContent = CSS; document.head.appendChild(s); }
      load();
    },
    load: load, homeCard: homeCard, page: page, bookBlock: bookBlock, bookTotal: bookTotal, bookPayload: bookPayload, resetBook: resetBook, onClick: onClick, onInput: onInput,
    visible: function () { return !M.off && !!M.data; },
    member: member
  };
  if (window.__fcpmWait) window.__fcpmWait();
})();
