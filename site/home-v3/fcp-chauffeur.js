/* French Class Prestige · page chauffeur (statut de la course le jour J).
   Ouverte par un lien signé : /chauffeur/?r=FCP-AAAA-NNNNNN&s=signature */
(function () {
  var root = document.getElementById('fcp-chauffeur');
  if (!root) return;
  var q = new URLSearchParams(location.search);
  var R = q.get('r') || '', SIG = q.get('s') || '';
  var DRV = q.get('d') || '', KEY = q.get('k') || '';
  var APP = !!(DRV && KEY);
  var API = '/wp-json/fcp/v1/';
  var S = { data: null, err: '', busy: '', app: null, view: 'list', prompt: null, chat: null, sending: false, chatErr: '' };
  var RANGE = { c: 'Confort', e: 'Business', s: 'Signature', v: 'Van', w: 'Van VIP', p: 'Sprinter VIP', g: 'Groupe' };
  var SUB = { transfer: 'Transfert', hourly: 'Mise à disposition', city_tour: 'City tour', excursion: 'Excursion' };
  var STEPS = [
    ['en_route', 'En route', 'Je pars vers le lieu de prise en charge'],
    ['on_site', 'Sur place', 'Je suis arrivé, j’attends le passager'],
    ['on_board', 'Passager à bord', 'La course a commencé'],
    ['done', 'Course terminée', 'Le passager est déposé']
  ];

  var css = [
    '#fcp-chauffeur{min-height:100vh;background:#0B1F3A;color:#F6F1E7;font-family:Jost,system-ui,sans-serif;padding:28px 20px 48px;box-sizing:border-box}',
    '#fcp-chauffeur *{box-sizing:border-box}',
    '#fcp-chauffeur .k{font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#C6A15B}',
    '#fcp-chauffeur h1{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:30px;line-height:1.15;margin:8px 0 4px}',
    '#fcp-chauffeur .card{background:rgba(246,241,231,.06);border:1px solid rgba(198,161,91,.3);border-radius:6px;padding:16px;margin:18px 0}',
    '#fcp-chauffeur .row{display:flex;justify-content:space-between;gap:12px;padding:6px 0;font-size:15px}',
    '#fcp-chauffeur .row span:first-child{color:rgba(246,241,231,.6)}',
    '#fcp-chauffeur .row span:last-child{text-align:right}',
    '#fcp-chauffeur a.l{color:#C6A15B}',
    '#fcp-chauffeur .acts{display:flex;gap:10px;margin-top:10px}',
    '#fcp-chauffeur .acts a{flex:1;text-align:center;padding:12px;border:1px solid rgba(198,161,91,.6);border-radius:4px;color:#C6A15B;text-decoration:none;font-size:13px;letter-spacing:.08em;text-transform:uppercase}',
    '#fcp-chauffeur button.st{display:block;width:100%;text-align:left;margin:10px 0;padding:18px 18px;border-radius:6px;border:1px solid rgba(198,161,91,.55);background:transparent;color:#F6F1E7;font:inherit;cursor:pointer}',
    '#fcp-chauffeur button.st b{display:block;font-family:"Cormorant Garamond",Georgia,serif;font-weight:500;font-size:24px}',
    '#fcp-chauffeur button.st small{display:block;margin-top:2px;color:rgba(246,241,231,.65);font-size:13px}',
    '#fcp-chauffeur button.st.done{background:rgba(198,161,91,.16);border-color:rgba(198,161,91,.4)}',
    '#fcp-chauffeur button.st.cur{background:#C6A15B;color:#0B1F3A;border-color:#C6A15B}',
    '#fcp-chauffeur button.st.cur small{color:rgba(11,31,58,.75)}',
    '#fcp-chauffeur button.st[disabled]{opacity:.6}',
    '#fcp-chauffeur .err{color:#F2B8A0;font-size:14px}',
    '#fcp-chauffeur .note{font-size:12px;color:rgba(246,241,231,.55);margin-top:18px;line-height:1.6}',
    '#fcp-chauffeur .back{background:none;border:0;color:#C6A15B;font:inherit;font-size:14px;padding:0 0 14px;cursor:pointer}',
    '#fcp-chauffeur .sec{margin:26px 0 8px;font-size:11px;letter-spacing:.2em;text-transform:uppercase;color:#C6A15B;border-bottom:1px solid rgba(198,161,91,.25);padding-bottom:6px}',
    '#fcp-chauffeur .it{display:flex;gap:14px;width:100%;text-align:left;background:rgba(246,241,231,.05);border:1px solid rgba(198,161,91,.25);border-radius:6px;padding:14px;margin:8px 0;color:#F6F1E7;font:inherit;cursor:pointer}',
    '#fcp-chauffeur .it.live{border-color:#C6A15B;background:rgba(198,161,91,.12)}',
    '#fcp-chauffeur .it.done{opacity:.5}',
    '#fcp-chauffeur .it .t{font-family:"Cormorant Garamond",Georgia,serif;font-size:28px;line-height:1;min-width:62px;color:#C6A15B}',
    '#fcp-chauffeur .it .b{flex:1;min-width:0;font-size:14px;line-height:1.45}',
    '#fcp-chauffeur .it .b strong{display:block;font-weight:500;font-size:15px}',
    '#fcp-chauffeur .it .b em{font-style:normal;color:rgba(246,241,231,.6);font-size:12px}',
    '#fcp-chauffeur .pill{display:inline-block;margin-top:6px;font-size:11px;padding:2px 8px;border-radius:10px;background:#C6A15B;color:#0B1F3A}',
    '#fcp-chauffeur .pill.x{background:#8c2f2f;color:#fff}',
    '#fcp-chauffeur .inst{background:rgba(198,161,91,.12);border:1px solid rgba(198,161,91,.4);border-radius:6px;padding:12px 14px;font-size:13px;line-height:1.5;margin-top:14px}',
    '#fcp-chauffeur .inst button{margin-top:8px;background:#C6A15B;color:#0B1F3A;border:0;border-radius:4px;padding:10px 14px;font:inherit;font-weight:500;cursor:pointer}',
    '#fcp-chauffeur .chat{margin-top:22px}',
    '#fcp-chauffeur .msgs{display:flex;flex-direction:column;gap:8px;margin:10px 0}',
    '#fcp-chauffeur .m{max-width:85%;padding:9px 12px;border-radius:10px;font-size:15px;line-height:1.4;background:rgba(246,241,231,.08)}',
    '#fcp-chauffeur .m.me{align-self:flex-end;background:#C6A15B;color:#0B1F3A}',
    '#fcp-chauffeur .m.mai{align-self:center;background:transparent;border:1px solid rgba(198,161,91,.4);font-size:13px}',
    '#fcp-chauffeur .m small{display:block;font-size:11px;opacity:.65;margin-top:3px}',
    '#fcp-chauffeur .m i{display:block;font-style:normal;font-size:12px;opacity:.6;margin-top:4px;border-top:1px solid rgba(127,127,127,.25);padding-top:3px}',
    '#fcp-chauffeur .send{display:flex;gap:8px}',
    '#fcp-chauffeur .send textarea{flex:1;border-radius:6px;border:1px solid rgba(198,161,91,.5);background:rgba(246,241,231,.06);color:#F6F1E7;font:inherit;font-size:15px;padding:10px;min-height:46px;resize:vertical}',
    '#fcp-chauffeur .send button{background:#C6A15B;color:#0B1F3A;border:0;border-radius:6px;padding:0 16px;font:inherit;font-weight:500;cursor:pointer}',
    '#fcp-chauffeur .pill.msg{background:#F6F1E7;color:#0B1F3A}',
    '#fcp-chauffeur .empty{color:rgba(246,241,231,.6);font-size:14px;padding:10px 0}'
  ].join('');
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  function esc(v) { return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function fmtDate(d, t) {
    if (!d) return t || '';
    var p = d.split('-'); var dt = new Date(+p[0], +p[1] - 1, +p[2]);
    return dt.toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' }) + (t ? ' · ' + t : '');
  }
  function hhmm(iso) { try { var d = new Date(iso); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); } catch (e) { return ''; } }
  function telDigits(p) { var d = String(p || '').replace(/[^0-9+]/g, ''); if (/^0[1-9][0-9]{8}$/.test(d)) d = '+33' + d.slice(1); return d; }

  function render() {
    if (APP && S.view === 'list') return renderList();
    var D = S.data;
    if (!D) { root.innerHTML = '<span class="k">French Class Prestige · Chauffeur</span><h1>' + (S.err ? 'Lien indisponible' : 'Chargement…') + '</h1>' + (S.err ? '<p class="err">' + esc(S.err) + '</p>' : ''); return; }
    var ride = D.ride || { status: '', at: {} };
    var curIdx = -1; STEPS.forEach(function (x, i) { if (x[0] === ride.status) curIdx = i; });
    var tel = telDigits(D.phone);
    var maps = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(ride.status === 'on_board' ? D.destination : D.origin);
    var html = (APP ? '<button class="back" data-back="1">← Mes courses</button><br>' : '') +
      '<span class="k">French Class Prestige · Course ' + esc(D.reference) + '</span>' +
      '<h1>' + esc(fmtDate(D.date, D.time)) + '</h1>' +
      '<div class="card">' +
      '<div class="row"><span>Passager</span><span>' + esc(D.name || '—') + '</span></div>' +
      (D.phone ? '<div class="row"><span>Téléphone</span><span><a class="l" href="tel:' + esc(tel) + '">' + esc(D.phone) + '</a></span></div>' : '') +
      '<div class="row"><span>Départ</span><span>' + esc(D.origin) + '</span></div>' +
      '<div class="row"><span>Arrivée</span><span>' + esc(D.destination) + '</span></div>' +
      (D.flight ? '<div class="row"><span>Vol</span><span>' + esc(D.flight) + '</span></div>' : '') +
      (D.train ? '<div class="row"><span>Train</span><span>' + esc(D.train) + '</span></div>' : '') +
      (D.passengers ? '<div class="row"><span>Passagers · bagages</span><span>' + D.passengers + ' · ' + (D.luggage || 0) + '</span></div>' : '') +
      (D.sub ? '<div class="row"><span>Prestation</span><span>' + esc((SUB[D.sub] || D.sub) + (D.hours ? ' · ' + D.hours + ' h' : '')) + '</span></div>' : '') +
      (D.range ? '<div class="row"><span>Véhicule</span><span>' + esc(RANGE[D.range] || D.range) + '</span></div>' : '') +
      (D.note ? '<div class="row"><span>Note</span><span>' + esc(D.note) + '</span></div>' : '') +
      '<div class="acts">' + (tel ? '<a href="tel:' + esc(tel) + '">Appeler</a><a href="https://wa.me/' + esc(tel.replace('+', '')) + '" target="_blank" rel="noopener">WhatsApp</a>' : '') + '<a href="' + esc(maps) + '" target="_blank" rel="noopener">Itinéraire</a></div>' +
      '</div>' +
      '<span class="k">Votre avancement</span>' +
      STEPS.map(function (x, i) {
        var cls = i === curIdx ? 'cur' : (i < curIdx ? 'done' : '');
        var at = ride.at && ride.at[x[0]] ? ' · ' + hhmm(ride.at[x[0]]) : '';
        return '<button class="st ' + cls + '" data-s="' + x[0] + '"' + (S.busy ? ' disabled' : '') + '><b>' + esc(x[1]) + esc(at) + '</b><small>' + esc(x[2]) + '</small></button>';
      }).join('') +
      (S.err ? '<p class="err">' + esc(S.err) + '</p>' : '') +
      '<p class="note">Chaque étape est visible en direct par le passager et par la personne qui a réservé, dans leur espace. En cas d’erreur, touchez simplement la bonne étape.</p>' +
      chatHtml();
    var keep = document.getElementById('fcpc-msg'), draft = keep ? keep.value : '';
    root.innerHTML = html;
    var ta = document.getElementById('fcpc-msg'); if (ta && draft) ta.value = draft;
    var box = root.querySelector('.msgs'); if (box) box.scrollTop = box.scrollHeight;
  }

  function hm2(iso) { return iso ? hhmm(iso) : ''; }
  function chatHtml() {
    var C = S.chat;
    if (!C) return '<div class="chat"><span class="k">Messages avec le passager</span><p class="empty">Chargement…</p></div>';
    var h = '<div class="chat"><span class="k">Messages avec le passager</span>' +
      '<p class="note" style="margin-top:6px">Écrivez dans votre langue : le passager lit dans la sienne, et ses réponses vous arrivent traduites. Aucun numéro n’est échangé.</p><div class="msgs">';
    if (!C.msgs.length) h += '<p class="empty">Aucun message pour l’instant.</p>';
    C.msgs.forEach(function (m) {
      var who = m.from === 'maison' ? 'La Maison' : (m.mine ? 'Vous' : 'Passager');
      h += '<div class="m ' + (m.mine ? 'me' : (m.from === 'maison' ? 'mai' : '')) + '">' + esc(m.text) + (m.orig ? '<i>Original : ' + esc(m.orig) + '</i>' : '') + '<small>' + who + ' · ' + hm2(m.at) + '</small></div>';
    });
    h += '</div>';
    if (C.open) h += '<div class="send"><textarea id="fcpc-msg" rows="2" maxlength="1000" placeholder="Votre message…"></textarea><button data-send="1"' + (S.sending ? ' disabled' : '') + '>Envoyer</button></div>';
    else h += '<p class="note">La messagerie est fermée pour cette course.</p>';
    if (S.chatErr) h += '<p class="err">' + esc(S.chatErr) + '</p>';
    return h + '</div>';
  }
  function loadChat() {
    if (!R || !SIG) return;
    fetch(API + 'driver/chat?r=' + encodeURIComponent(R) + '&s=' + encodeURIComponent(SIG), { cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (j) { if (j && j.ok) { var changed = !S.chat || S.chat.msgs.length !== j.msgs.length; S.chat = j; if (changed && !S.busy && (S.view === 'detail' || !APP)) render(); } })
      .catch(function () {});
  }
  function sendChat() {
    var ta = document.getElementById('fcpc-msg'); var t = ta ? ta.value.trim() : '';
    if (!t || S.sending) return;
    S.sending = true; S.chatErr = '';
    fetch(API + 'driver/chat', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: R, s: SIG, text: t }) })
      .then(function (res) { return res.json(); })
      .then(function (j) { S.sending = false; if (j && j.ok) { S.chat = j; ta.value = ''; } else S.chatErr = (j && j.message) || 'Message non envoyé.'; var d = document.getElementById('fcpc-msg'); if (d) d.value = ''; render(); })
      .catch(function () { S.sending = false; S.chatErr = 'Pas de connexion.'; render(); });
  }
  setInterval(function () { if (!document.hidden && (S.view === 'detail' || !APP) && S.data) loadChat(); }, 20000);
  function dayLabel(d, today) {
    if (d === today) return 'Aujourd’hui';
    var t = new Date(today + 'T12:00:00'); t.setDate(t.getDate() + 1);
    if (d === t.toISOString().slice(0, 10)) return 'Demain';
    return fmtDate(d, '');
  }
  function renderList() {
    var A = S.app;
    if (!A) { root.innerHTML = '<span class="k">French Class Prestige · Chauffeur</span><h1>' + (S.err ? 'Lien indisponible' : 'Chargement…') + '</h1>' + (S.err ? '<p class="err">' + esc(S.err) + '</p>' : ''); return; }
    var first = (A.driver.name || '').split(' ')[0];
    var html = '<span class="k">French Class Prestige · Chauffeur</span><h1>Bonjour ' + esc(first) + '</h1>' +
      '<div style="font-size:13px;color:rgba(246,241,231,.65)">' + esc([A.driver.vehicle, A.driver.plate].filter(Boolean).join(' · ')) + '</div>';
    var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone;
    if (!standalone) {
      var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
      html += '<div class="inst"><b>Installez l’application</b><br>' + (S.prompt ? 'Ajoutez-la à votre écran d’accueil pour l’ouvrir en un geste.<br><button data-install="1">Installer</button>' :
        (ios ? 'Dans Safari : bouton Partager, puis « Sur l’écran d’accueil ».' : 'Dans Chrome : menu ⋮, puis « Ajouter à l’écran d’accueil ».')) + '</div>';
    }
    var items = A.items || [], today = A.today, last = '';
    var upcoming = items.filter(function (x) { return x.date >= today; });
    if (!upcoming.length) html += '<p class="sec">Vos courses</p><p class="empty">Aucune course prévue pour le moment. La Maison vous préviendra sur WhatsApp.</p>';
    upcoming.forEach(function (x) {
      var lab = dayLabel(x.date, today);
      if (lab !== last) { last = lab; html += '<p class="sec">' + esc(lab) + '</p>'; }
      var rs = x.ride && x.ride.status, cls = rs === 'done' ? 'done' : (rs ? 'live' : '');
      var lbl = { en_route: 'En route', on_site: 'Sur place', on_board: 'Passager à bord', done: 'Terminée' }[rs] || '';
      html += '<button class="it ' + cls + '" data-open="' + esc(x.reference) + '"><span class="t">' + esc(x.time) + '</span><span class="b"><strong>' + esc(x.name || 'Passager') + '</strong>' +
        esc(x.origin) + (x.destination ? ' → ' + esc(x.destination) : '') + '<br><em>' + esc([x.passengers ? x.passengers + ' pass.' : '', x.flight ? 'Vol ' + x.flight : '', x.train ? 'Train ' + x.train : '', RANGE[x.range] || ''].filter(Boolean).join(' · ')) + '</em>' +
        (x.cancelled ? '<br><span class="pill x">Annulée</span>' : (lbl ? '<br><span class="pill">' + esc(lbl) + '</span>' : '')) + (x.unread ? ' <span class="pill msg">Nouveau message</span>' : '') + '</span></button>';
    });
    if (S.err) html += '<p class="err">' + esc(S.err) + '</p>';
    html += '<p class="note">Touchez une course pour l’itinéraire, appeler le passager et indiquer votre avancement. La liste se met à jour toute seule.</p>';
    root.innerHTML = html;
  }
  function openItem(ref) {
    var x = (S.app.items || []).filter(function (i) { return i.reference === ref; })[0];
    if (!x) return;
    R = x.reference; SIG = x.sig; S.data = x; S.view = 'detail'; S.err = ''; S.chat = null; S.chatErr = ''; render(); window.scrollTo(0, 0); loadChat();
  }
  function loadApp(silent) {
    fetch(API + 'driver/app?d=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY), { cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (j) {
        if (j && j.ok) {
          S.app = j; S.err = '';
          if (S.view === 'detail' && S.data) { var x = j.items.filter(function (i) { return i.reference === S.data.reference; })[0]; if (x && !S.busy) S.data = x; }
        } else if (!silent) { S.err = (j && j.message) || 'Lien invalide.'; }
        if (!S.busy) render();
      })
      .catch(function () { if (!silent) { S.err = 'Pas de connexion. Actualisez la page.'; render(); } });
  }

  root.addEventListener('click', function (e) {
    var sb = e.target.closest ? e.target.closest('[data-send]') : null;
    if (sb) { sendChat(); return; }
    var o = e.target.closest ? e.target.closest('[data-open],[data-back],[data-install]') : null;
    if (o) {
      if (o.hasAttribute('data-open')) openItem(o.getAttribute('data-open'));
      else if (o.hasAttribute('data-back')) { S.view = 'list'; S.err = ''; render(); }
      else if (S.prompt) { S.prompt.prompt(); S.prompt = null; render(); }
      return;
    }
    var b = e.target.closest ? e.target.closest('button.st') : null;
    if (!b || S.busy) return;
    var s = b.getAttribute('data-s');
    S.busy = s; S.err = ''; render();
    fetch(API + 'driver/status', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: R, s: SIG, status: s }) })
      .then(function (res) { return res.json(); })
      .then(function (j) {
        S.busy = '';
        if (j && j.ok) { S.data.ride = j.ride; } else { S.err = (j && j.message) || 'Le statut n’a pas pu être enregistré.'; }
        render();
      })
      .catch(function () { S.busy = ''; S.err = 'Pas de connexion. Réessayez dans un instant.'; render(); });
  });

  function load() {
    fetch(API + 'driver?r=' + encodeURIComponent(R) + '&s=' + encodeURIComponent(SIG), { cache: 'no-store' })
      .then(function (res) { return res.json(); })
      .then(function (j) { if (j && j.ok) { S.data = j; S.err = ''; loadChat(); } else { S.err = (j && j.message) || 'Lien invalide.'; } render(); })
      .catch(function () { S.err = 'Pas de connexion. Actualisez la page.'; render(); });
  }
  if (APP) {
    var man = document.createElement('link'); man.rel = 'manifest'; man.href = API + 'driver/manifest?d=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY); document.head.appendChild(man);
    [['apple-mobile-web-app-capable', 'yes'], ['mobile-web-app-capable', 'yes'], ['apple-mobile-web-app-title', 'FCP Chauffeur'], ['theme-color', '#0B1F3A'], ['apple-mobile-web-app-status-bar-style', 'black-translucent']].forEach(function (m) {
      var el = document.createElement('meta'); el.name = m[0]; el.content = m[1]; document.head.appendChild(el);
    });
    var ai = document.createElement('link'); ai.rel = 'apple-touch-icon'; ai.href = 'https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png'; document.head.appendChild(ai);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); S.prompt = e; if (S.view === 'list') render(); });
    render(); loadApp();
    setInterval(function () { if (!document.hidden) loadApp(true); }, 60000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) loadApp(true); });
  } else {
    render(); load();
  }
})();
