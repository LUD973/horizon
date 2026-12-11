/* French Class Prestige · Espace gestionnaire de flotte (/flotte/?f=&k=). */
(function () {
  'use strict';
  var C = window.FCP_FLEET || {}, root = document.getElementById('fcp-fleet');
  if (!root) return;
  var qs = new URLSearchParams(location.search), F = qs.get('f') || '', K = qs.get('k') || '';
  var S = { tab: 'home', d: null, month: new Date().toISOString().slice(0, 7), courses: null, add: null, up: null, err: '' };
  var RANGE = { c: 'Confort', e: 'Business', v: 'Van', s: 'First' };
  var MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function eur(n) { return n == null ? '—' : (Math.round(n * 100) / 100).toLocaleString('fr-FR', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 }) + ' €'; }
  var SHORT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  function day(d) { var p = d.split('-'); return +p[2] + ' ' + SHORT[+p[1] - 1]; }
  function monthLabel(m) { var p = m.split('-'); return MONTHS[+p[1] - 1] + ' ' + p[0]; }
  function api(path, body) {
    var u = C.api + path + (path.indexOf('?') < 0 ? '?' : '&') + 'f=' + encodeURIComponent(F) + '&k=' + encodeURIComponent(K);
    return fetch(u, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ f: F, k: K }, body)) } : { cache: 'no-store' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); })
      .catch(function () { return { ok: false, message: 'Connexion interrompue. Réessayez.' }; });
  }

  var css = [
    '#fcp-fleet{--navy:#0B1F3A;--gold:#C6A15B;--gold-t:#9A7A3C;--ivory:#F6F1E7;--line:#E4DCCB;--muted:#5B6472;font-family:Inter,system-ui,sans-serif;color:var(--navy);min-height:100vh;background:var(--ivory)}',
    '#fcp-fleet *{box-sizing:border-box}',
    '#fcp-fleet .hd{background:var(--navy);color:var(--ivory);padding:18px 20px 0;position:sticky;top:0;z-index:5}',
    '#fcp-fleet .hd .top{display:flex;align-items:center;justify-content:space-between;gap:12px;max-width:980px;margin:0 auto}',
    '#fcp-fleet .hd img{height:34px;width:auto;display:block}',
    '#fcp-fleet .hd .who{text-align:right;font-size:12px;color:rgba(246,241,231,.75);line-height:1.35}#fcp-fleet .hd .who b{display:block;color:var(--ivory);font-weight:500;font-size:14px}',
    '#fcp-fleet nav{display:flex;gap:4px;max-width:980px;margin:14px auto 0;overflow-x:auto}',
    '#fcp-fleet nav button{background:none;border:0;color:rgba(246,241,231,.7);font:inherit;font-size:13px;letter-spacing:.08em;text-transform:uppercase;padding:12px 12px 14px;border-bottom:2px solid transparent;cursor:pointer;white-space:nowrap}',
    '#fcp-fleet nav button[aria-current="page"]{color:var(--ivory);border-color:var(--gold)}',
    '@media(max-width:480px){#fcp-fleet nav{gap:0}#fcp-fleet nav button{font-size:12px;letter-spacing:.04em;padding:12px 9px 14px}}',
    '#fcp-fleet main{max-width:980px;margin:0 auto;padding:26px 20px 60px;display:flex;flex-direction:column;gap:22px}',
    '#fcp-fleet h1,#fcp-fleet h2{font-family:"Cormorant Garamond",Georgia,serif;font-weight:500;margin:0}',
    '#fcp-fleet h1{font-size:32px;line-height:1.1}#fcp-fleet h2{font-size:24px}',
    '#fcp-fleet .k{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:var(--gold-t);margin:0 0 6px}',
    '#fcp-fleet .note{color:var(--muted);font-size:14px;line-height:1.55;margin:0}',
    '#fcp-fleet .kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px}',
    '#fcp-fleet .kpi{background:#fff;border:1px solid var(--line);border-radius:10px;padding:16px}#fcp-fleet .kpi b{display:block;font-family:"Cormorant Garamond",serif;font-size:30px;font-weight:500}#fcp-fleet .kpi span{font-size:12px;color:var(--muted)}',
    '#fcp-fleet .card{background:#fff;border:1px solid var(--line);border-radius:10px;padding:18px;display:flex;flex-direction:column;gap:12px}',
    '#fcp-fleet .alert{border-left:3px solid var(--gold);background:#FFFDF8}',
    '#fcp-fleet .row{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 0;border-top:1px solid var(--line)}#fcp-fleet .row:first-child{border-top:0}',
    '#fcp-fleet .row .t{font-weight:500}#fcp-fleet .row .m{font-size:13px;color:var(--muted);margin-top:2px}',
    '#fcp-fleet .tag{display:inline-block;font-size:11px;letter-spacing:.06em;padding:3px 9px;border-radius:20px;background:#EEF3EC;color:#2F5D3A;white-space:nowrap}',
    '#fcp-fleet .tag.w{background:#FBF1DC;color:#8A5A12}#fcp-fleet .tag.b{background:#F8E3DF;color:#8A2A1E}#fcp-fleet .tag.n{background:#EDEFF3;color:var(--muted)}',
    '#fcp-fleet .btn{font:inherit;font-size:13px;letter-spacing:.1em;text-transform:uppercase;padding:13px 18px;border-radius:6px;border:1px solid var(--navy);background:var(--navy);color:var(--ivory);cursor:pointer;text-align:center;text-decoration:none;display:inline-block}',
    '#fcp-fleet .btn.g{background:transparent;color:var(--navy)}#fcp-fleet .btn.s{padding:8px 12px;font-size:11px}#fcp-fleet .btn[disabled]{opacity:.5}',
    '#fcp-fleet .grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:560px){#fcp-fleet .grid{grid-template-columns:1fr}}',
    '#fcp-fleet label.f{display:flex;flex-direction:column;gap:6px;font-size:13px;color:var(--muted)}',
    '#fcp-fleet input,#fcp-fleet select{font:inherit;font-size:16px;color:var(--navy);padding:12px;border:1px solid rgba(11,31,58,.22);border-radius:6px;background:#fff;width:100%}',
    '#fcp-fleet .err{color:#8A2A1E;font-size:13px;margin:0}',
    '#fcp-fleet table{width:100%;border-collapse:collapse;font-size:14px}#fcp-fleet th{text-align:left;font-weight:500;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);padding:8px 6px;border-bottom:1px solid var(--line)}',
    '#fcp-fleet td{padding:10px 6px;border-bottom:1px solid var(--line);vertical-align:top}#fcp-fleet td.a{text-align:right;white-space:nowrap;font-weight:500}',
    '#fcp-fleet .mnav{display:flex;align-items:center;gap:10px}#fcp-fleet .mnav b{font-family:"Cormorant Garamond",serif;font-size:22px;font-weight:500;min-width:170px;text-align:center;text-transform:capitalize}',
    '#fcp-fleet .tot{display:flex;justify-content:space-between;font-weight:600;padding-top:10px}',
    '#fcp-fleet .ft{font-size:12px;color:var(--muted);text-align:center;padding:10px 20px 30px}',
    '@media print{#fcp-fleet .hd nav,#fcp-fleet .noprint{display:none!important}#fcp-fleet .hd{position:static}#fcp-fleet{background:#fff}#fcp-fleet .card{border:0;padding:0}}'
  ].join('\n');
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  function load() {
    api('fleet').then(function (j) {
      if (!j.ok) { root.innerHTML = '<main><h1>Espace flotte</h1><p class="note">' + esc(j.message || 'Ce lien n’est plus valable.') + '</p></main>'; return; }
      S.d = j; render();
      if (!S.courses) loadCourses();
    });
  }
  function loadCourses() {
    S.courses = null;
    api('fleet/courses?month=' + S.month).then(function (j) { S.courses = j.ok ? j : { items: [], err: j.message || 'Lecture impossible.' }; render(); });
  }

  function head() {
    var t = [['home', 'Accueil'], ['drivers', 'Chauffeurs'], ['courses', 'Courses'], ['docs', 'Documents']];
    return '<div class="hd"><div class="top"><img src="' + esc(C.logo) + '" alt="French Class Prestige"><div class="who"><b>' + esc(S.d.fleet.name) + '</b>Espace gestionnaire de flotte</div></div>' +
      '<nav>' + t.map(function (x) { return '<button data-tab="' + x[0] + '"' + (S.tab === x[0] ? ' aria-current="page"' : '') + '>' + x[1] + '</button>'; }).join('') + '</nav></div>';
  }
  function dossierTag(x) {
    if (x.state === 'candidate') return '<span class="tag w">En attente de validation</span>';
    if (x.state === 'inactive') return '<span class="tag n">Inactif</span>';
    if (x.expired) return '<span class="tag b">Pièce expirée</span>';
    if (x.missing) return '<span class="tag w">' + x.missing + ' pièce' + (x.missing > 1 ? 's' : '') + ' manquante' + (x.missing > 1 ? 's' : '') + '</span>';
    return '<span class="tag">Actif</span>';
  }
  function docTag(d) {
    return { current: '<span class="tag">Validée</span>', pending: '<span class="tag w">En vérification</span>', refused: '<span class="tag b">Refusée</span>', expired: '<span class="tag b">Expirée</span>', missing: d.required ? '<span class="tag b">À déposer</span>' : '<span class="tag n">Facultative</span>' }[d.state] || '';
  }
  function done() { return ((S.courses && S.courses.items) || []).filter(function (x) { return x.done; }); }

  function home() {
    var D = S.d, act = D.drivers.filter(function (x) { return x.state === 'active'; }).length, wait = D.drivers.filter(function (x) { return x.state === 'candidate'; }).length;
    var dn = done(), sum = dn.reduce(function (a, x) { return a + (x.amount || 0); }, 0);
    var todo = D.docs.filter(function (d) { return d.required && (d.state === 'missing' || d.state === 'expired' || d.state === 'refused'); });
    var drvTodo = D.drivers.filter(function (x) { return x.state !== 'inactive' && (x.missing || x.expired || !x.charter); });
    var h = '<div><p class="k">Bonjour' + (D.fleet.contact ? ' ' + esc(D.fleet.contact.split(' ')[0]) : '') + '</p><h1>Votre flotte au service de la Maison</h1>' +
      '<p class="note" style="margin-top:8px">Vos chauffeurs, leurs courses et vos documents. La Maison affecte chaque course à un chauffeur précis et vous tient informé ici.</p></div>';
    h += '<div class="kpis"><div class="kpi"><b>' + act + '</b><span>chauffeur' + (act > 1 ? 's' : '') + ' actif' + (act > 1 ? 's' : '') + '</span></div><div class="kpi"><b>' + wait + '</b><span>en attente de validation</span></div>' +
      '<div class="kpi"><b>' + (S.courses ? dn.length : '…') + '</b><span>course' + (dn.length > 1 ? 's' : '') + ' réalisée' + (dn.length > 1 ? 's' : '') + ' en ' + esc(monthLabel(S.month)) + '</span></div><div class="kpi"><b>' + (S.courses ? eur(sum) : '…') + '</b><span>rémunération du mois, TTC</span></div></div>';
    if (todo.length || drvTodo.length) {
      h += '<div class="card alert"><h2>À faire</h2>' + todo.map(function (d) { return '<div class="row"><div><div class="t">' + esc(d.label) + '</div><div class="m">Pièce de votre société</div></div><button class="btn s" data-tab="docs">Déposer</button></div>'; }).join('') +
        drvTodo.map(function (x) { return '<div class="row"><div><div class="t">' + esc(x.name) + '</div><div class="m">' + (x.expired ? 'Une pièce a expiré' : x.missing ? x.missing + ' pièce(s) à déposer dans son application' : 'Charte d’engagement à signer dans son application') + '</div></div><button class="btn s g" data-share="' + esc(x.app) + '" data-name="' + esc(x.name) + '">Lui renvoyer son lien</button></div>'; }).join('') + '</div>';
    }
    h += '<div class="card"><h2>Comment ça marche</h2><p class="note">1. Vous proposez un chauffeur. Il reçoit son application, dépose ses pièces et signe la charte de la Maison.<br>2. La Maison vérifie son dossier et le valide.<br>3. La Maison lui confie ses courses directement. Vous suivez ici les courses et la rémunération, mois par mois.</p></div>';
    return h;
  }

  function drivers() {
    var D = S.d, A = S.add;
    var h = '<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap"><div><p class="k">Chauffeurs</p><h1>' + D.drivers.length + ' chauffeur' + (D.drivers.length > 1 ? 's' : '') + '</h1></div>' +
      (A ? '' : '<button class="btn" data-act="add">Proposer un chauffeur</button>') + '</div>';
    if (A) {
      if (A.ok) {
        h += '<div class="card alert"><h2>' + esc(A.ok.name) + ' est proposé à la Maison</h2><p class="note">Envoyez-lui maintenant son application : il y dépose ses pièces (carte VTC, permis, assurance, carte grise, photos du véhicule) et signe la charte. La Maison le valide ensuite.</p>' +
          '<div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn" data-share="' + esc(A.ok.app) + '" data-name="' + esc(A.ok.name) + '">Envoyer par WhatsApp</button><button class="btn g" data-copy="' + esc(A.ok.app) + '">Copier le lien</button><button class="btn g" data-act="addclose">Terminé</button></div></div>';
      } else {
        var E = A.err || {}, e = function (k) { return E[k] ? '<p class="err">' + esc(E[k]) + '</p>' : ''; };
        var v = function (k) { return esc(A.v[k] || ''); };
        h += '<form class="card" data-form="add"><h2>Proposer un chauffeur</h2><p class="note">La Maison accepte les véhicules de ' + D.minYear.e + ' et plus récents en Business, Van et First, et de ' + D.minYear.c + ' et plus récents en Confort.</p><div class="grid">' +
          '<label class="f">Prénom<input name="first_name" value="' + v('first_name') + '" autocomplete="off">' + e('first_name') + '</label>' +
          '<label class="f">Nom<input name="last_name" value="' + v('last_name') + '" autocomplete="off">' + e('last_name') + '</label>' +
          '<label class="f">Téléphone (WhatsApp)<input name="phone" type="tel" value="' + v('phone') + '">' + e('phone') + '</label>' +
          '<label class="f">E-mail (facultatif)<input name="email" type="email" value="' + v('email') + '">' + e('email') + '</label>' +
          '<label class="f">Véhicule<input name="vehicle" value="' + v('vehicle') + '" placeholder="Mercedes Classe E">' + e('vehicle') + '</label>' +
          '<label class="f">Immatriculation<input name="plate" value="' + v('plate') + '" placeholder="AB-123-CD"></label>' +
          '<label class="f">Année de première immatriculation<input name="year" inputmode="numeric" maxlength="4" value="' + v('year') + '" placeholder="2024">' + e('year') + '</label></div>' +
          (A.msg ? '<p class="err">' + esc(A.msg) + '</p>' : '') +
          '<div style="display:flex;gap:10px;flex-wrap:wrap"><button class="btn" type="submit"' + (A.busy ? ' disabled' : '') + '>' + (A.busy ? 'Envoi…' : 'Proposer à la Maison') + '</button><button class="btn g" type="button" data-act="addclose">Annuler</button></div></form>';
      }
    }
    h += '<div class="card">' + (D.drivers.length ? D.drivers.map(function (x) {
      return '<div class="row"><div><div class="t">' + esc(x.name) + '</div><div class="m">' + esc([x.vehicle, x.year || '', x.plate].filter(Boolean).join(' · ')) + '</div></div><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;justify-content:flex-end">' + dossierTag(x) +
        (x.state !== 'inactive' ? '<button class="btn s g noprint" data-share="' + esc(x.app) + '" data-name="' + esc(x.name) + '">Son application</button>' : '') + '</div></div>';
    }).join('') : '<p class="note">Aucun chauffeur pour l’instant. Proposez le premier.</p>') + '</div>';
    return h;
  }

  function courses() {
    var Cc = S.courses, h = '<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap"><div><p class="k">Courses confiées à vos chauffeurs</p><h1>Relevé du mois</h1></div>' +
      '<div class="mnav noprint"><button class="btn s g" data-m="-1" aria-label="Mois précédent">‹</button><b>' + esc(monthLabel(S.month)) + '</b><button class="btn s g" data-m="1" aria-label="Mois suivant">›</button></div></div>';
    if (!Cc) return h + '<p class="note">Chargement…</p>';
    if (Cc.err) return h + '<p class="err">' + esc(Cc.err) + '</p>';
    var items = Cc.items, dn = done();
    if (!items.length) return h + '<div class="card"><p class="note">Aucune course confiée à vos chauffeurs en ' + esc(monthLabel(S.month)) + '.</p></div>';
    var by = {};
    dn.forEach(function (x) { by[x.driver] = by[x.driver] || { n: 0, sum: 0 }; by[x.driver].n++; by[x.driver].sum += x.amount || 0; });
    var tot = dn.reduce(function (a, x) { return a + (x.amount || 0); }, 0);
    h += '<div class="card"><h2>Par chauffeur</h2><table><thead><tr><th>Chauffeur</th><th>Courses réalisées</th><th style="text-align:right">Rémunération</th></tr></thead><tbody>' +
      Object.keys(by).map(function (n) { return '<tr><td>' + esc(n) + '</td><td>' + by[n].n + '</td><td class="a">' + eur(by[n].sum) + '</td></tr>'; }).join('') +
      '</tbody></table><div class="tot"><span>Total du mois, TTC</span><span>' + eur(tot) + '</span></div></div>';
    h += '<div class="card"><h2>Détail</h2><table><thead><tr><th>Date</th><th>Chauffeur</th><th>Trajet</th><th style="text-align:right">Montant</th></tr></thead><tbody>' +
      items.map(function (x) { return '<tr><td>' + esc(day(x.date)) + (x.time ? '<br><small style="color:var(--muted)">' + esc(x.time) + '</small>' : '') + '</td><td>' + esc(x.driver) + '<br><small style="color:var(--muted)">' + esc(RANGE[x.range] || '') + '</small></td><td>' + esc(x.route) + (x.done ? '' : '<br><span class="tag n">À venir</span>') + '</td><td class="a">' + eur(x.amount) + '</td></tr>'; }).join('') +
      '</tbody></table><p class="note" style="font-size:12px">Montants TTC versés selon la grille de sous-traitance de la Maison, selon la gamme et l’année du véhicule. Les adresses des clients ne sont jamais affichées.</p>' +
      '<div class="noprint"><button class="btn g" data-act="print">Imprimer ou enregistrer en PDF</button></div></div>';
    return h;
  }

  function docs() {
    var D = S.d, U = S.up;
    var h = '<div><p class="k">Documents</p><h1>Les pièces de votre société</h1><p class="note" style="margin-top:8px">Déposez-les une fois ; la Maison les vérifie et vous prévient avant leur échéance. Les pièces de chaque chauffeur se déposent dans son application.</p></div>';
    h += '<div class="card">' + D.docs.filter(function (d) { return d.cat !== 'contract' || d.state !== 'missing'; }).map(function (d) {
      var open = U && U.cat === d.cat;
      var r = '<div class="row" style="flex-wrap:wrap"><div><div class="t">' + esc(d.label) + '</div><div class="m">' + (d.until ? 'Valable jusqu’au ' + esc(d.until.split('-').reverse().join('/')) : (d.required ? 'Obligatoire' : '')) + (d.note ? ' · ' + esc(d.note) : '') + '</div></div>' +
        '<div style="display:flex;gap:8px;align-items:center">' + docTag(d) + (d.cat !== 'contract' && !open ? '<button class="btn s' + (d.state === 'current' ? ' g' : '') + '" data-up="' + d.cat + '">' + (d.state === 'missing' ? 'Déposer' : 'Remplacer') + '</button>' : '') + '</div></div>';
      if (open) {
        r += '<form data-form="up" style="display:flex;flex-direction:column;gap:10px;padding:0 0 14px"><label class="f">Fichier (PDF, photo)<input type="file" name="file" accept="application/pdf,image/jpeg,image/png"></label>' +
          (d.dated ? '<label class="f">Fin de validité<input type="date" name="until"></label>' : '') + (U.msg ? '<p class="err">' + esc(U.msg) + '</p>' : '') +
          '<div style="display:flex;gap:10px"><button class="btn" type="submit"' + (U.busy ? ' disabled' : '') + '>' + (U.busy ? 'Envoi…' : 'Envoyer') + '</button><button class="btn g" type="button" data-act="upclose">Annuler</button></div></form>';
      }
      return r;
    }).join('') + '</div>';
    return h;
  }

  function render() {
    if (!S.d) { root.innerHTML = '<main><p class="note">Chargement…</p></main>'; return; }
    var body = { home: home, drivers: drivers, courses: courses, docs: docs }[S.tab]();
    root.innerHTML = head() + '<main>' + body + '</main><p class="ft">French Class Prestige · Maison de mobilité premium · Paris<br>Une question ? Écrivez à la Maison' + (C.wa ? ' sur <a href="https://wa.me/' + esc(C.wa) + '" style="color:inherit">WhatsApp</a>' : '') + '.</p>';
  }

  function toast(m) { var t = document.createElement('div'); t.textContent = m; t.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#0B1F3A;color:#F6F1E7;padding:12px 18px;border-radius:8px;font:14px Inter,sans-serif;z-index:50'; document.body.appendChild(t); setTimeout(function () { t.remove(); }, 2600); }
  function copy(v) { (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { toast('Lien copié.'); }, function () { prompt('Copiez ce lien :', v); }); }

  root.addEventListener('click', function (e) {
    var t = e.target.closest('[data-tab],[data-act],[data-share],[data-copy],[data-m],[data-up]');
    if (!t) return;
    if (t.dataset.tab) { S.tab = t.dataset.tab; render(); window.scrollTo(0, 0); return; }
    if (t.dataset.share) {
      var msg = 'Bonjour ' + t.dataset.name.split(' ')[0] + ', voici votre application chauffeur French Class Prestige : déposez vos pièces et signez la charte de la Maison. ' + t.dataset.share;
      window.open('https://wa.me/?text=' + encodeURIComponent(msg), '_blank', 'noopener'); return;
    }
    if (t.dataset.copy) { copy(t.dataset.copy); return; }
    if (t.dataset.m) { var p = S.month.split('-'), d = new Date(+p[0], +p[1] - 1 + +t.dataset.m, 1); S.month = d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2); loadCourses(); render(); return; }
    if (t.dataset.up) { S.up = { cat: t.dataset.up }; render(); return; }
    var a = t.dataset.act;
    if (a === 'add') { S.add = { v: {}, err: {} }; render(); return; }
    if (a === 'addclose') { S.add = null; render(); return; }
    if (a === 'upclose') { S.up = null; render(); return; }
    if (a === 'print') { window.print(); return; }
  });
  root.addEventListener('submit', function (e) {
    var fm = e.target; e.preventDefault();
    if (fm.dataset.form === 'add') {
      var A = S.add, fd = new FormData(fm); A.v = {}; fd.forEach(function (v, k) { A.v[k] = String(v).trim(); });
      A.busy = true; A.msg = ''; A.err = {}; render();
      api('fleet/driver', A.v).then(function (j) {
        A.busy = false;
        if (j.ok) { A.ok = j; api('fleet').then(function (k) { if (k.ok) { S.d = k; render(); } }); }
        else { A.err = j.errors || {}; A.msg = j.errors ? '' : (j.message || 'Envoi impossible.'); }
        render();
      });
    }
    if (fm.dataset.form === 'up') {
      var U = S.up, file = fm.file.files[0], until = fm.until ? fm.until.value : '';
      if (!file) { U.msg = 'Choisissez un fichier.'; render(); return; }
      if (file.size > 12 * 1024 * 1024) { U.msg = 'Fichier trop lourd (12 Mo au plus).'; render(); return; }
      var rd = new FileReader();
      rd.onload = function () {
        U.busy = true; U.msg = ''; render();
        api('fleet/document', { cat: U.cat, until: until, file: rd.result }).then(function (j) {
          U.busy = false;
          if (j.ok) { S.d.docs = j.docs; S.up = null; toast('Pièce envoyée. La Maison la vérifie.'); } else U.msg = j.message || 'Envoi impossible.';
          render();
        });
      };
      rd.readAsDataURL(file);
    }
  });
  render(); load();
})();
