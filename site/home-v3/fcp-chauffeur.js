/* French Class Prestige · page chauffeur (statut de la course le jour J).
   Ouverte par un lien signé : /chauffeur/?r=FCP-AAAA-NNNNNN&s=signature */
(function () {
  var root = document.getElementById('fcp-chauffeur');
  if (!root) return;
  var q = new URLSearchParams(location.search);
  var R = q.get('r') || '', SIG = q.get('s') || '';
  var API = '/wp-json/fcp/v1/';
  var S = { data: null, err: '', busy: '' };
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
    '#fcp-chauffeur .note{font-size:12px;color:rgba(246,241,231,.55);margin-top:18px;line-height:1.6}'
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
    var D = S.data;
    if (!D) { root.innerHTML = '<span class="k">French Class Prestige · Chauffeur</span><h1>' + (S.err ? 'Lien indisponible' : 'Chargement…') + '</h1>' + (S.err ? '<p class="err">' + esc(S.err) + '</p>' : ''); return; }
    var ride = D.ride || { status: '', at: {} };
    var curIdx = -1; STEPS.forEach(function (x, i) { if (x[0] === ride.status) curIdx = i; });
    var tel = telDigits(D.phone);
    var maps = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(ride.status === 'on_board' ? D.destination : D.origin);
    var html = '<span class="k">French Class Prestige · Course ' + esc(D.reference) + '</span>' +
      '<h1>' + esc(fmtDate(D.date, D.time)) + '</h1>' +
      '<div class="card">' +
      '<div class="row"><span>Passager</span><span>' + esc(D.name || '—') + '</span></div>' +
      (D.phone ? '<div class="row"><span>Téléphone</span><span><a class="l" href="tel:' + esc(tel) + '">' + esc(D.phone) + '</a></span></div>' : '') +
      '<div class="row"><span>Départ</span><span>' + esc(D.origin) + '</span></div>' +
      '<div class="row"><span>Arrivée</span><span>' + esc(D.destination) + '</span></div>' +
      (D.flight ? '<div class="row"><span>Vol</span><span>' + esc(D.flight) + '</span></div>' : '') +
      (D.train ? '<div class="row"><span>Train</span><span>' + esc(D.train) + '</span></div>' : '') +
      (D.passengers ? '<div class="row"><span>Passagers · bagages</span><span>' + D.passengers + ' · ' + (D.luggage || 0) + '</span></div>' : '') +
      '<div class="acts">' + (tel ? '<a href="tel:' + esc(tel) + '">Appeler</a><a href="https://wa.me/' + esc(tel.replace('+', '')) + '" target="_blank" rel="noopener">WhatsApp</a>' : '') + '<a href="' + esc(maps) + '" target="_blank" rel="noopener">Itinéraire</a></div>' +
      '</div>' +
      '<span class="k">Votre avancement</span>' +
      STEPS.map(function (x, i) {
        var cls = i === curIdx ? 'cur' : (i < curIdx ? 'done' : '');
        var at = ride.at && ride.at[x[0]] ? ' · ' + hhmm(ride.at[x[0]]) : '';
        return '<button class="st ' + cls + '" data-s="' + x[0] + '"' + (S.busy ? ' disabled' : '') + '><b>' + esc(x[1]) + esc(at) + '</b><small>' + esc(x[2]) + '</small></button>';
      }).join('') +
      (S.err ? '<p class="err">' + esc(S.err) + '</p>' : '') +
      '<p class="note">Chaque étape est visible en direct par le passager et par la personne qui a réservé, dans leur espace. En cas d’erreur, touchez simplement la bonne étape.</p>';
    root.innerHTML = html;
  }

  root.addEventListener('click', function (e) {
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
      .then(function (j) { if (j && j.ok) { S.data = j; S.err = ''; } else { S.err = (j && j.message) || 'Lien invalide.'; } render(); })
      .catch(function () { S.err = 'Pas de connexion. Actualisez la page.'; render(); });
  }
  render(); load();
})();
