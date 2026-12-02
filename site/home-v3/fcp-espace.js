/*! French Class Prestige — Mon espace (connexion sans mot de passe, comptes, trajets) */
(function () {
  'use strict';
  var API = '/wp-json/fcp/v1/portal/';
  var LOGO = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png';
  var WA = 'https://wa.me/33656898611?text=' + encodeURIComponent('Bonjour French Class Prestige, je vous écris depuis mon espace.');
  var FONTS = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Jost:wght@300;400;500&display=swap';

  var CSS = [
    'body.fcp-espace-page .main_title,body.fcp-espace-page #sidebar,body.fcp-espace-page .et_pb_post_title{display:none!important}',
    'body.fcp-espace-page #main-content .container{width:100%!important;max-width:none!important;padding:0!important}',
    'body.fcp-espace-page #main-content .container:before{display:none!important}',
    'body.fcp-espace-page #left-area{width:100%!important;padding:0!important;float:none!important}',
    'body.fcp-espace-page article.page,body.fcp-espace-page .entry-content{padding:0!important;margin:0!important}',
    '#fcp-espace{--navy:#0B1F3A;--gold:#C6A15B;--gold-t:#7A5C2B;--ivory:#F6F1E7;min-height:100vh;background:var(--ivory);color:var(--navy);font-family:Jost,Helvetica,Arial,sans-serif;font-weight:300;font-size:16px;line-height:1.5;text-align:left}',
    '#fcp-espace *{box-sizing:border-box}',
    '#fcp-espace .es-top{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-bar{max-width:1080px;margin:0 auto;padding:18px 24px;display:flex;align-items:center;justify-content:space-between;gap:16px}',
    '#fcp-espace .es-bar img{display:block;width:150px;height:auto}',
    '#fcp-espace .es-bar a,#fcp-espace .es-link{color:#C9A867;font-size:13px;letter-spacing:.06em;text-decoration:none;background:none;border:0;cursor:pointer;font-family:inherit;padding:8px 0}',
    '#fcp-espace .es-hero{max-width:1080px;margin:0 auto;padding:28px 24px 40px}',
    '#fcp-espace .es-eb{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:#C9A867}',
    '#fcp-espace h1{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:clamp(34px,5vw,52px);line-height:1.05;margin:8px 0 0;color:inherit}',
    '#fcp-espace h1 em{color:#C9A867}',
    '#fcp-espace .es-main{max-width:1080px;margin:0 auto;padding:28px 24px 64px;display:flex;flex-direction:column;gap:20px}',
    '#fcp-espace .es-card{background:#fff;border:1px solid rgba(11,31,58,.1);border-radius:8px;padding:22px}',
    '#fcp-espace .es-login{max-width:480px;margin:40px auto;display:flex;flex-direction:column;gap:14px}',
    '#fcp-espace label{display:flex;flex-direction:column;gap:6px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace input{height:48px;border:0;border-bottom:1px solid rgba(11,31,58,.35);background:transparent;font-family:inherit;font-size:17px;color:var(--navy);padding:0;outline:none;border-radius:0}',
    '#fcp-espace input:focus{border-bottom-color:var(--gold)}',
    '#fcp-espace .es-btn{height:50px;padding:0 24px;background:var(--gold);color:var(--navy);border:0;border-radius:2px;font-family:inherit;font-size:12px;font-weight:500;letter-spacing:.16em;text-transform:uppercase;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}',
    '#fcp-espace .es-btn.ghost{background:transparent;border:1px solid rgba(11,31,58,.3);font-weight:400}',
    '#fcp-espace .es-btn[disabled]{opacity:.6;cursor:wait}',
    '#fcp-espace .es-note{font-size:13px;color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-err{font-size:14px;color:#9A3A2C}',
    '#fcp-espace .es-accts{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}',
    '#fcp-espace .es-acct{height:38px;padding:0 16px;border-radius:19px;border:1px solid rgba(198,161,91,.7);background:transparent;color:var(--ivory);font-family:inherit;font-size:13px;cursor:pointer}',
    '#fcp-espace .es-acct[aria-pressed="true"]{background:var(--gold);color:var(--navy)}',
    '#fcp-espace .es-acct small{opacity:.75;margin-left:6px;font-size:11px}',
    '#fcp-espace .es-tabs{display:flex;gap:6px;flex-wrap:wrap;align-items:center;justify-content:space-between}',
    '#fcp-espace .es-tab{height:38px;padding:0 16px;border-radius:19px;border:1px solid var(--navy);background:transparent;color:var(--navy);font-family:inherit;font-size:13px;cursor:pointer}',
    '#fcp-espace .es-tab[aria-pressed="true"]{background:var(--navy);color:var(--ivory)}',
    '#fcp-espace .es-trips{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(min(100%,320px),1fr))}',
    '#fcp-espace .es-trip{background:#fff;border:1px solid rgba(11,31,58,.1);border-radius:8px;padding:18px 20px;display:flex;flex-direction:column;gap:8px}',
    '#fcp-espace .es-when{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-t)}',
    '#fcp-espace .es-route{font-family:"Cormorant Garamond",Georgia,serif;font-size:22px;line-height:1.2}',
    '#fcp-espace .es-meta{font-size:13px;color:rgba(11,31,58,.7)}',
    '#fcp-espace .es-pill{align-self:flex-start;font-size:11px;padding:4px 10px;border-radius:12px;background:rgba(176,141,79,.18);color:var(--gold-t)}',
    '#fcp-espace .es-pill.done{background:rgba(11,31,58,.07);color:rgba(11,31,58,.75)}',
    '#fcp-espace .es-actions{display:flex;flex-wrap:wrap;gap:10px}',
    '#fcp-espace .es-empty{text-align:center;padding:36px 20px;display:flex;flex-direction:column;gap:12px;align-items:center}',
    '#fcp-espace .es-empty p{margin:0}',
    '#fcp-espace .es-serif{font-family:"Cormorant Garamond",Georgia,serif;font-size:26px;line-height:1.15}',
    '#fcp-espace a:focus-visible,#fcp-espace button:focus-visible,#fcp-espace input:focus-visible{outline:2px solid var(--gold);outline-offset:2px}'
  ].join('\n');

  var S = { view: 'loading', me: null, account: 'perso', tab: 'up', trips: null, role: '', email: '', err: '', busy: false };
  var root;

  function esc(v) { return String(v == null ? '' : v).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function api(path, opts) {
    opts = opts || {};
    return fetch(API + path, {
      method: opts.method || 'GET', credentials: 'same-origin', cache: 'no-store',
      headers: opts.body ? { 'Content-Type': 'application/json' } : {},
      body: opts.body ? JSON.stringify(opts.body) : undefined
    }).then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { j.__status = r.status; return j; }); });
  }
  function set(p) { for (var k in p) S[k] = p[k]; render(); }
  var MONTHS = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  var DAYS = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
  function fmtDate(d, t) {
    if (!d) return 'Date à confirmer';
    var p = d.split('-'), dt = new Date(+p[0], +p[1] - 1, +p[2]);
    return DAYS[dt.getDay()] + ' ' + (+p[2]) + ' ' + MONTHS[+p[1] - 1] + ' ' + p[0] + (t ? ' · ' + t.replace(':', ' h ') : '');
  }

  function viewLogin() {
    if (S.view === 'sent') {
      return '<div class="es-card es-login"><span class="es-serif">Le lien est parti.</span>' +
        '<p style="margin:0">Si un compte existe pour <strong>' + esc(S.email) + '</strong>, vous venez de recevoir un e-mail. Ouvrez le lien depuis cet appareil : il est valable 20 minutes et ne sert qu’une fois.</p>' +
        '<p class="es-note" style="margin:0">Rien reçu ? Regardez dans les indésirables, ou écrivez-nous sur WhatsApp.</p>' +
        '<div class="es-actions"><button type="button" class="es-btn ghost" data-act="again">Utiliser une autre adresse</button><a class="es-btn ghost" href="' + WA + '" target="_blank" rel="noopener">WhatsApp</a></div></div>';
    }
    return '<form class="es-card es-login" data-form="login" novalidate>' +
      '<span class="es-serif">Accédez à votre espace</span>' +
      '<p style="margin:0">Indiquez l’adresse e-mail utilisée pour vos demandes. Nous vous envoyons un lien de connexion, sans mot de passe.</p>' +
      '<label>Adresse e-mail<input type="email" name="email" autocomplete="email" required value="' + esc(S.email) + '" placeholder="vous@exemple.com"></label>' +
      (S.err ? '<p class="es-err" role="alert" style="margin:0">' + esc(S.err) + '</p>' : '') +
      '<button type="submit" class="es-btn"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Recevoir mon lien') + '</button>' +
      '<p class="es-note" style="margin:0">Votre espace s’ouvre dès votre première demande. Entreprises et partenaires : votre accès est créé par la Maison.</p>' +
      '</form>';
  }

  function viewDash() {
    var me = S.me, acc = (me.accounts || []).filter(function (a) { return a.id === S.account; })[0] || me.accounts[0];
    var trips = S.trips || [];
    var up = trips.filter(function (t) { return t.upcoming; }), past = trips.filter(function (t) { return !t.upcoming; });
    var list = S.tab === 'up' ? up : past;
    var isAcc = acc.role === 'accounting' || acc.role === 'partner_accounting';
    var bookLabel = acc.kind === 'partner' ? 'Réserver pour un client' : acc.kind === 'company' && acc.role !== 'executive' && acc.role !== 'traveller' ? 'Réserver pour un collaborateur' : 'Nouvelle demande';
    var h = '';
    if (isAcc) {
      h += '<div class="es-card es-empty"><span class="es-serif">Vos factures et relevés</span><p>Ils arrivent prochainement dans cet espace. En attendant, la Maison vous les adresse par e-mail chaque mois.</p><a class="es-btn ghost" href="' + WA + '" target="_blank" rel="noopener">Écrire à la Maison</a></div>';
      return h;
    }
    h += '<div class="es-tabs"><div style="display:flex;gap:6px;flex-wrap:wrap">' +
      '<button type="button" class="es-tab" data-tab="up" aria-pressed="' + (S.tab === 'up') + '">À venir (' + up.length + ')</button>' +
      '<button type="button" class="es-tab" data-tab="past" aria-pressed="' + (S.tab === 'past') + '">Passés (' + past.length + ')</button></div>' +
      '<a class="es-btn" href="/#reserver">' + bookLabel + '</a></div>';
    if (S.trips === null) return h + '<p class="es-note">Chargement de vos trajets…</p>';
    if (!list.length) {
      h += '<div class="es-card es-empty"><span class="es-serif">' + (S.tab === 'up' ? 'Aucun trajet à venir' : 'Aucun trajet passé') + '</span>' +
        '<p>' + (S.tab === 'up' ? 'Votre prochaine demande apparaîtra ici, avec son statut et votre chauffeur.' : 'Vos trajets réalisés s’afficheront ici.') + '</p></div>';
      return h;
    }
    h += '<div class="es-trips">' + list.map(function (t) {
      var done = /closed|rejected|expired/.test(t.status);
      var meta = [t.reference, t.passengers ? t.passengers + (t.passengers > 1 ? ' passagers' : ' passager') : '', t.flight ? 'Vol ' + t.flight : '', t.train ? 'Train ' + t.train : ''].filter(Boolean).join(' · ');
      return '<article class="es-trip"><span class="es-when">' + esc(fmtDate(t.date, t.time)) + '</span>' +
        '<span class="es-route">' + esc(t.origin || 'Départ à préciser') + ' → ' + esc(t.destination || 'À préciser') + '</span>' +
        (t.traveller ? '<span class="es-meta">Pour ' + esc(t.traveller) + '</span>' : '') +
        '<span class="es-meta">' + esc(meta) + (t.total ? ' · ' + esc(t.total) : '') + '</span>' +
        '<span class="es-pill' + (done ? ' done' : '') + '">' + esc(t.statusLabel) + '</span></article>';
    }).join('') + '</div>';
    return h;
  }

  function render() {
    if (!root) return;
    var top = '<div class="es-top"><div class="es-bar"><a href="/" aria-label="French Class Prestige, accueil"><img src="' + LOGO + '" alt="French Class Prestige"></a>' +
      (S.view === 'dash' ? '<button type="button" class="es-link" data-act="logout">Se déconnecter</button>' : '<a href="/">Retour au site</a>') + '</div>';
    var hero = '', body = '';
    if (S.view === 'dash') {
      var me = S.me, first = me.contact.first_name || '';
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>Bonjour' + (first ? ',<br><em>' + esc(first) + '.</em>' : '.') + '</h1>';
      if (me.accounts.length > 1) {
        hero += '<div class="es-accts" role="group" aria-label="Choisir le compte">' + me.accounts.map(function (a) {
          return '<button type="button" class="es-acct" data-acct="' + esc(a.id) + '" aria-pressed="' + (a.id === S.account) + '">' + esc(a.name) + (a.role_label ? '<small>' + esc(a.role_label) + '</small>' : '') + '</button>';
        }).join('') + '</div><p class="es-note" style="color:rgba(246,241,231,.7);margin:10px 0 0">Une seule connexion. Chaque compte garde ses propres trajets.</p>';
      }
      hero += '</div>';
      body = viewDash();
      body += '<div class="es-card" style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px"><span><span class="es-serif" style="font-size:22px">Une question, un changement ?</span><br><span class="es-note">La Maison vous répond, en général sous 30 minutes.</span></span><a class="es-btn ghost" href="' + WA + '" target="_blank" rel="noopener">Écrire sur WhatsApp</a></div>';
    } else if (S.view === 'loading' || S.view === 'verify') {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>' + (S.view === 'verify' ? 'Connexion…' : 'Un instant.') + '</h1></div>';
      body = S.err ? '<div class="es-card es-login"><p class="es-err" role="alert" style="margin:0">' + esc(S.err) + '</p><button type="button" class="es-btn" data-act="again">Recevoir un nouveau lien</button></div>' : '';
    } else {
      hero = '<div class="es-hero"><span class="es-eb">Mon espace</span><h1>Vos trajets,<br><em>en un seul endroit.</em></h1></div>';
      body = viewLogin();
    }
    root.innerHTML = top + hero + '</div><main class="es-main">' + body + '</main>';
    var inp = root.querySelector('input[name="email"]');
    if (inp && S.view === 'login' && !S.busy) { try { inp.focus({ preventScroll: true }); } catch (e) {} }
  }

  function loadTrips() {
    S.trips = null; render();
    api('trips?account=' + encodeURIComponent(S.account)).then(function (j) {
      if (j.__status === 401) { set({ view: 'login', me: null }); return; }
      set({ trips: j.trips || [], role: j.role || '' });
    }).catch(function () { set({ trips: [] }); });
  }
  function loadMe() {
    return api('me').then(function (j) {
      if (!j.ok) { set({ view: 'login' }); return; }
      var saved = '';
      try { saved = localStorage.getItem('fcp_espace_acct') || ''; } catch (e) {}
      var ids = j.accounts.map(function (a) { return a.id; });
      var acct = ids.indexOf(saved) > -1 ? saved : (j.accounts.length > 1 ? j.accounts[1].id : 'perso');
      S.me = j; S.account = acct; S.view = 'dash';
      loadTrips();
    }).catch(function () { set({ view: 'login', err: 'Connexion impossible pour le moment. Réessayez.' }); });
  }

  function onClick(e) {
    var t = e.target.closest('[data-act],[data-acct],[data-tab]');
    if (!t) return;
    if (t.dataset.acct) { S.account = t.dataset.acct; S.tab = 'up'; try { localStorage.setItem('fcp_espace_acct', S.account); } catch (x) {} loadTrips(); return; }
    if (t.dataset.tab) { set({ tab: t.dataset.tab }); return; }
    if (t.dataset.act === 'again') { set({ view: 'login', err: '' }); return; }
    if (t.dataset.act === 'logout') { api('logout', { method: 'POST', body: {} }).then(function () { set({ view: 'login', me: null, trips: null }); }); }
  }
  function onSubmit(e) {
    var f = e.target.closest('form[data-form="login"]');
    if (!f) return;
    e.preventDefault();
    var email = (f.querySelector('input[name="email"]').value || '').trim();
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) { set({ email: email, err: 'Indiquez une adresse e-mail valide.' }); return; }
    set({ email: email, busy: true, err: '' });
    api('login', { method: 'POST', body: { email: email } }).then(function (j) {
      if (j.ok) set({ busy: false, view: 'sent' }); else set({ busy: false, err: j.message || 'L’envoi n’a pas abouti. Réessayez.' });
    }).catch(function () { set({ busy: false, err: 'L’envoi n’a pas abouti. Réessayez.' }); });
  }

  function boot() {
    var holder = document.getElementById('fcp-espace');
    if (!holder) { holder = document.createElement('div'); holder.id = 'fcp-espace'; document.body.insertBefore(holder, document.body.firstChild); }
    holder.removeAttribute('style'); root = holder;
    document.body.classList.add('fcp-espace-page');
    var st = document.createElement('style'); st.textContent = CSS; document.head.appendChild(st);
    if (!document.querySelector('link[data-fcp-fonts]')) { var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = FONTS; l.setAttribute('data-fcp-fonts', ''); document.head.appendChild(l); }
    root.addEventListener('click', onClick);
    root.addEventListener('submit', onSubmit);
    var m = /[?&]t=([a-f0-9]{64})/.exec(location.search);
    if (m) {
      set({ view: 'verify' });
      try { history.replaceState(null, '', location.pathname); } catch (e) {}
      api('verify', { method: 'POST', body: { token: m[1] } }).then(function (j) {
        if (j.ok) loadMe(); else set({ err: j.message || 'Ce lien n’est plus valable.' });
      }).catch(function () { set({ err: 'Connexion impossible pour le moment.' }); });
    } else {
      render(); loadMe();
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
