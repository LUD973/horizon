/* Console FCP — back-office général (dispatch, planning, réservations, chauffeurs, paiements). */
(function () {
  'use strict';
  var C = window.FCP_CONSOLE || {};
  var root = document.getElementById('fcp-console');
  if (!root) return;

  var STATUS = {
    new: ['Nouvelle', 'bad'], qualified: ['Qualifiée', 'warn'], quote_draft: ['Tarif en préparation', 'warn'],
    quote_sent: ['Tarif proposé', 'g'], accepted: ['Confirmée', 'ok'], mission: ['En mission', 'ok'],
    closed: ['Clôturée', ''], rejected: ['Refusée', ''], expired: ['Expirée', '']
  };
  var NEXT_LABEL = { qualified: 'Qualifier', quote_draft: 'Préparer le tarif', quote_sent: 'Tarif proposé', accepted: 'Confirmer', mission: 'Passer en mission', closed: 'Clôturer', rejected: 'Refuser', expired: 'Expirée' };
  var RIDE = [['en_route', 'En route'], ['on_site', 'Sur place'], ['on_board', 'À bord'], ['done', 'Terminée']];
  var SUB = { transfer: 'Transfert', disposal: 'Mise à disposition', hourly: 'Mise à disposition', tour: 'City tour', city_tour: 'City tour', excursion: 'Excursion', event: 'Événement' };
  var RANGE = { c: 'Confort', e: 'Business', s: 'Signature', v: 'Van', w: 'Van VIP', p: 'Sprinter VIP', g: 'Groupe' };
  var CAN = C.can || { manage: true, dispatch: true, create: true };
  function rg(r) { return RANGE[r] || r; }
  var DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  var MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

  var S = { tab: 'today', date: C.today, drivers: [], items: [], list: [], pay: [], filter: 'open', q: '', timer: null, open: null };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(path, body) {
    var opt = { headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(C.api + path, opt).then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }
  function toast(m) {
    var t = document.querySelector('.fcpc-toast');
    if (!t) { t = document.createElement('div'); t.className = 'fcpc-toast'; document.body.appendChild(t); }
    t.textContent = m; t.classList.add('on'); clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('on'); }, 2600);
  }
  function addDays(iso, n) { var d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); }
  function longDate(iso) { if (!iso) return '—'; var d = new Date(iso + 'T12:00:00'); return DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + MONTHS[d.getMonth()]; }
  function shortDate(iso) { if (!iso) return '—'; var d = new Date(iso + 'T12:00:00'); return d.getDate() + ' ' + MONTHS[d.getMonth()].slice(0, 4) + '.'; }
  function hm(iso) { if (!iso) return ''; var d = new Date(iso); return ('0' + d.getHours()).slice(-2) + 'h' + ('0' + d.getMinutes()).slice(-2); }
  function waDigits(p) { var d = String(p || '').replace(/\D/g, ''); if (d.indexOf('00') === 0) d = d.slice(2); else if (d.length === 10 && d[0] === '0') d = '33' + d.slice(1); return d; }
  function money(c) { return (c / 100).toLocaleString('fr-FR', { style: 'currency', currency: 'EUR' }); }
  function tag(st) { var s = STATUS[st] || [st, '']; return '<span class="fcpc-tag ' + s[1] + '">' + esc(s[0]) + '</span>'; }
  function rideState(it) { return it.ride && it.ride.status ? it.ride.status : ''; }
  function cardClass(it) {
    var r = rideState(it);
    if (r === 'done' || it.status === 'closed') return 'done';
    if (r) return 'live';
    return it.dispatch ? 'ok' : 'todo';
  }
  function findItem(ref) {
    var all = S.items.concat(S.list);
    for (var i = 0; i < all.length; i++) if (all[i].ref === ref) return all[i];
    return null;
  }
  function replaceItem(it) {
    [S.items, S.list].forEach(function (arr) { for (var i = 0; i < arr.length; i++) if (arr[i].ref === it.ref) arr[i] = it; });
  }

  // ---------- Shell ----------
  function shell() {
    var tabs = [['today', 'Aujourd’hui'], ['week', 'Planning'], ['list', 'Réservations'], ['drivers', 'Chauffeurs']];
    if (CAN.manage) tabs.push(['pay', 'Paiements']);
    root.innerHTML = '<div class="fcpc-top"><div class="fcpc-brand">French Class Prestige<small>Console de la Maison</small></div>' +
      '<nav class="fcpc-tabs">' + tabs.map(function (t) { return '<button data-tab="' + t[0] + '"' + (S.tab === t[0] ? ' class="on"' : '') + '>' + t[1] + (t[0] === 'today' ? '<span class="n" id="fcpc-todo" hidden></span>' : '') + '</button>'; }).join('') + '</nav>' +
      (CAN.create ? '<button class="fcpc-btn gold" data-act="new">+ Nouvelle course</button>' : '') +
      '<span class="fcpc-me">' + esc(C.user || '') + '<small>' + esc(C.role || '') + '</small></span>' +
      '<button class="fcpc-tool" data-act="full">Plein écran</button></div><div class="fcpc-main" id="fcpc-main"></div><aside class="fcpc-drawer" id="fcpc-drawer"></aside>';
    try { if (localStorage.getItem('fcpcFull') === '1') document.body.classList.add('fcpc-full'); } catch (e) {}
  }

  function go(tab) {
    S.tab = tab;
    root.querySelectorAll('.fcpc-tabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-tab') === tab); });
    clearInterval(S.timer);
    var m = main();
    m.innerHTML = '<div class="fcpc-loading">Chargement…</div>';
    if (tab === 'today' || tab === 'week') { loadBoard(); S.timer = setInterval(function () { if (!document.hidden) loadBoard(true); }, 60000); }
    else if (tab === 'list') loadList();
    else if (tab === 'drivers') loadDrivers();
    else if (tab === 'pay') loadPay();
  }
  function main() { return document.getElementById('fcpc-main'); }

  // ---------- Dispatch (Aujourd'hui / Planning) ----------
  function loadBoard(silent) {
    var days = S.tab === 'week' ? 7 : 1;
    api('board?date=' + S.date + '&days=' + days).then(function (r) {
      if (!r.ok) { if (!silent) main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Lecture impossible.') + '</div>'; return; }
      S.items = r.items || []; S.drivers = r.drivers || [];
      renderBoard();
    });
  }

  function renderBoard() {
    var week = S.tab === 'week';
    var it = S.items;
    var todo = it.filter(function (x) { return !x.dispatch && cardClass(x) !== 'done'; }).length;
    var live = it.filter(function (x) { var r = rideState(x); return r && r !== 'done'; }).length;
    var done = it.filter(function (x) { return cardClass(x) === 'done'; }).length;
    var paid = it.reduce(function (s, x) { return s + (x.paid ? x.paid.amount : 0); }, 0);
    var pend = it.filter(function (x) { return x.pending; }).length;
    var badge = document.getElementById('fcpc-todo');
    if (badge && !week) { badge.hidden = !todo; badge.textContent = todo; }

    var title = week ? 'Planning <em>· 7 jours</em>' : (S.date === C.today ? 'Aujourd’hui' : 'Le ' + esc(longDate(S.date)));
    var sub = week ? 'Du ' + longDate(S.date) + ' au ' + longDate(addDays(S.date, 6)) : (S.date === C.today ? longDate(S.date) : '');
    var h = '<div class="fcpc-head"><div><h2>' + title + '</h2><div class="fcpc-sub">' + esc(sub) + '</div></div>' +
      '<div class="fcpc-nav"><button class="fcpc-btn" data-act="prev">‹</button><input type="date" id="fcpc-date" value="' + esc(S.date) + '">' +
      '<button class="fcpc-btn" data-act="next">›</button><button class="fcpc-btn" data-act="today">Aujourd’hui</button>' +
      '<button class="fcpc-btn" data-act="reload">Actualiser</button></div></div>';
    h += '<div class="fcpc-kpis">' +
      kpi(it.length, week ? 'Courses sur 7 jours' : 'Courses du jour') +
      kpi(todo, 'Chauffeur à affecter', todo > 0) +
      kpi(live, 'En cours') + kpi(done, 'Terminées') +
      kpi(pend, 'À valider', pend > 0) + '</div>';
    if (!S.drivers.length) h += '<div class="fcpc-empty" style="margin-bottom:18px;padding:18px">Aucun chauffeur enregistré pour l’instant. <button class="fcpc-btn sm gold" data-tab-go="drivers">Ajouter mes chauffeurs</button></div>';
    if (!it.length) {
      h += '<div class="fcpc-empty">Aucune course ' + (week ? 'sur ces 7 jours' : 'ce jour-là') + '.</div>';
    } else {
      var day = '';
      it.forEach(function (x) {
        if (week && x.date !== day) { day = x.date; h += '<div class="fcpc-day">' + esc(longDate(day)) + '</div>'; }
        h += card(x);
      });
    }
    h += '<p class="fcpc-note">Actualisation automatique chaque minute. Les statuts envoyés par le chauffeur depuis son lien apparaissent ici et dans Mon espace du client.</p>';
    main().innerHTML = h;
  }
  function kpi(v, l, alert) { return '<div class="fcpc-kpi' + (alert ? ' alert' : '') + '"><b>' + esc(v) + '</b><span>' + esc(l) + '</span></div>'; }

  function driverSelect(x) {
    var cur = x.dispatch ? x.dispatch.driver_id : '';
    var o = '<option value="">— Affecter un chauffeur —</option>';
    S.drivers.forEach(function (d) { if (d.active || d.id === cur) o += '<option value="' + esc(d.id) + '"' + (d.id === cur ? ' selected' : '') + '>' + esc(d.name + (d.vehicle ? ' · ' + d.vehicle : '')) + '</option>'; });
    if (cur && !S.drivers.some(function (d) { return d.id === cur; })) o += '<option value="' + esc(cur) + '" selected>' + esc(x.dispatch.name) + '</option>';
    return '<select data-assign="' + esc(x.ref) + '"' + (CAN.dispatch ? '' : ' disabled title="Réservé au dispatcher et au gérant"') + '>' + o + '</select>';
  }

  function card(x) {
    var r = rideState(x), at = (x.ride && x.ride.at) || {};
    var meta = [];
    meta.push(tag(x.status));
    if (x.sub) meta.push('<span class="fcpc-tag">' + esc(SUB[x.sub] || x.sub) + '</span>');
    if (x.pending) meta.unshift('<span class="fcpc-tag bad">À valider' + (x.by ? ' · saisie ' + esc(x.by) : '') + '</span>');
    if (x.range) meta.push('<span class="fcpc-tag g">' + esc(rg(x.range)) + '</span>');
    if (x.hours) meta.push('<span class="fcpc-tag">' + x.hours + ' h</span>');
    if (x.chatCount) meta.push('<span class="fcpc-tag g">' + x.chatCount + ' message' + (x.chatCount > 1 ? 's' : '') + '</span>');
    if (x.pax) meta.push('<span class="fcpc-tag">' + x.pax + ' pass.</span>');
    if (x.bags) meta.push('<span class="fcpc-tag">' + x.bags + ' bag.</span>');
    if (x.flight) meta.push('<span class="fcpc-tag g">Vol ' + esc(x.flight) + '</span>');
    if (x.train) meta.push('<span class="fcpc-tag g">Train ' + esc(x.train) + '</span>');
    if (x.paid) meta.push('<span class="fcpc-tag ok">Payé ' + money(x.paid.amount) + (x.paid.live ? '' : ' (test)') + '</span>');
    else if (x.total) meta.push('<span class="fcpc-tag">' + esc(x.total) + '</span>');
    var steps = RIDE.map(function (s) {
      return '<button data-ride="' + esc(x.ref) + '" data-s="' + s[0] + '"' + (at[s[0]] ? ' class="on"' : '') + (CAN.dispatch ? '' : ' disabled') + '>' + s[1] + (at[s[0]] ? '<small>' + hm(at[s[0]]) + '</small>' : '') + '</button>';
    }).join('');
    var acts = '';
    if (x.pending && CAN.manage) acts += '<button class="fcpc-btn sm pri" data-validate="' + esc(x.ref) + '">Valider la course</button>';
    if (x.dispatch && x.dispatch.phone) acts += '<button class="fcpc-btn sm gold" data-wa-driver="' + esc(x.ref) + '">WhatsApp au chauffeur</button>';
    acts += '<button class="fcpc-btn sm" data-copy="' + esc(x.driverLink) + '">Copier le lien chauffeur</button>';
    if (x.phone) acts += '<a class="fcpc-btn sm" href="tel:' + esc(x.phone.replace(/\s/g, '')) + '">Appeler le client</a>';
    return '<div class="fcpc-card ' + cardClass(x) + '">' +
      '<div class="fcpc-time">' + esc(x.time || '—') + '<small>' + esc(x.ref.replace('FCP-', '')) + '</small></div>' +
      '<div><div class="fcpc-who"><a href="#" data-open="' + esc(x.ref) + '">' + esc(x.client || 'Client') + '</a>' +
      (x.booker ? ' <span class="fcpc-tag">réservé par ' + esc(x.booker) + '</span>' : '') + '</div>' +
      '<div class="fcpc-route">' + esc(x.origin || '—') + '<i>→</i>' + esc(x.destination || '—') + '</div>' +
      '<div class="fcpc-meta">' + meta.join('') + '</div></div>' +
      '<div class="fcpc-side">' + driverSelect(x) + '<div class="fcpc-steps">' + steps + '</div><div class="fcpc-acts">' + acts + '</div></div></div>';
  }

  function assign(ref, driver, sel) {
    if (sel) sel.disabled = true;
    api('assign', { ref: ref, driver: driver }).then(function (r) {
      if (sel) sel.disabled = false;
      if (!r.ok) { toast(r.message || 'Affectation impossible.'); return; }
      if (r.item) replaceItem(r.item);
      toast(driver ? 'Chauffeur affecté.' : 'Affectation retirée.');
      rerender();
    });
  }
  function setRide(ref, s) {
    api('ride', { ref: ref, status: s }).then(function (r) {
      if (!r.ok) { toast(r.message || 'Statut impossible.'); return; }
      if (r.item) replaceItem(r.item);
      toast('Statut mis à jour : ' + RIDE.filter(function (x) { return x[0] === s; })[0][1] + '.');
      rerender();
    });
  }
  function setStatus(ref, s) {
    api('status', { ref: ref, status: s }).then(function (r) {
      if (!r.ok) { toast(r.message || 'Changement impossible.'); return; }
      if (r.item) replaceItem(r.item);
      toast('Demande : ' + (STATUS[s] ? STATUS[s][0] : s) + '.');
      rerender();
    });
  }
  function waDriver(ref) {
    var x = findItem(ref); if (!x || !x.dispatch) return;
    var t = 'Bonjour ' + x.dispatch.name.split(' ')[0] + ',\n\nCourse ' + x.ref + ' — ' + longDate(x.date) + ' à ' + x.time + '\n' +
      'Prise en charge : ' + x.origin + '\nDestination : ' + x.destination + '\n' +
      'Passager : ' + (x.client || '—') + (x.phone ? ' · ' + x.phone : '') + '\n' +
      (x.pax ? x.pax + ' passager(s)' : '') + (x.bags ? ' · ' + x.bags + ' bagage(s)' : '') + (x.flight ? ' · Vol ' + x.flight : '') + (x.train ? ' · Train ' + x.train : '') +
      '\n\nVotre lien de course (statuts : en route, sur place, à bord, terminée) :\n' + x.driverLink + '\n\nFrench Class Prestige — L’art d’accompagner';
    window.open('https://wa.me/' + waDigits(x.dispatch.phone) + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  }
  function rerender() {
    if (S.tab === 'today' || S.tab === 'week') renderBoard();
    if (S.tab === 'list') renderList();
    if (S.open) openDrawer(S.open);
  }

  // ---------- Réservations ----------
  function loadList() {
    api('enquiries').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Lecture impossible.') + '</div>'; return; }
      S.list = r.items || []; S.drivers = r.drivers || S.drivers; renderList();
    });
  }
  var FILTERS = [['pending', 'À valider'], ['open', 'À traiter'], ['upcoming', 'À venir'], ['confirmed', 'Confirmées'], ['past', 'Passées'], ['all', 'Toutes']];
  function matches(x) {
    var f = S.filter, today = C.today, closed = ['closed', 'rejected', 'expired'].indexOf(x.status) >= 0;
    if (f === 'pending' && !x.pending) return false;
    if (f === 'open' && (closed || ['accepted', 'mission'].indexOf(x.status) >= 0)) return false;
    if (f === 'upcoming' && (closed || !x.date || x.date < today)) return false;
    if (f === 'confirmed' && ['accepted', 'mission'].indexOf(x.status) < 0) return false;
    if (f === 'past' && (!x.date || x.date >= today)) return false;
    if (S.q) {
      var hay = (x.ref + ' ' + x.client + ' ' + x.email + ' ' + x.phone + ' ' + x.origin + ' ' + x.destination + ' ' + x.booker).toLowerCase();
      if (hay.indexOf(S.q.toLowerCase()) < 0) return false;
    }
    return true;
  }
  function renderList() {
    var rows = S.list.filter(matches);
    if (S.filter === 'upcoming') rows.sort(function (a, b) { return (a.date + a.time).localeCompare(b.date + b.time); });
    var h = '<div class="fcpc-head"><div><h2>Réservations</h2><div class="fcpc-sub">' + S.list.length + ' demandes · cliquez une ligne pour ouvrir la fiche</div></div>' +
      '<input type="search" id="fcpc-q" placeholder="Rechercher : nom, référence, téléphone, adresse…" value="' + esc(S.q) + '" style="min-width:320px"></div>';
    h += '<div class="fcpc-chips">' + FILTERS.map(function (f) {
      var n = S.list.filter(function (x) { var keep = S.filter, q = S.q; S.filter = f[0]; S.q = ''; var m = matches(x); S.filter = keep; S.q = q; return m; }).length;
      return '<button data-filter="' + f[0] + '"' + (S.filter === f[0] ? ' class="on"' : '') + '>' + f[1] + ' · ' + n + '</button>';
    }).join('') + '</div>';
    if (!rows.length) { main().innerHTML = h + '<div class="fcpc-empty">Aucune demande dans cette vue.</div>'; return; }
    h += '<table class="fcpc-table"><thead><tr><th>Date de service</th><th>Client</th><th>Trajet</th><th>Prestation</th><th>Chauffeur</th><th>Statut</th><th>Reçue le</th></tr></thead><tbody>';
    rows.forEach(function (x) {
      h += '<tr class="click" data-open="' + esc(x.ref) + '"><td><b>' + esc(shortDate(x.date)) + '</b> ' + esc(x.time) + '<br><code>' + esc(x.ref) + '</code></td>' +
        '<td>' + esc(x.client || '—') + (x.booker ? '<br><small style="color:#6b7280">par ' + esc(x.booker) + '</small>' : '') + '</td>' +
        '<td>' + esc(x.origin || '—') + '<br><span style="color:#7A5C2B">→</span> ' + esc(x.destination || '—') + '</td>' +
        '<td>' + esc(SUB[x.sub] || x.sub || x.category) + (x.range ? '<br><small>' + esc(rg(x.range)) + '</small>' : '') + '</td>' +
        '<td>' + (x.dispatch ? esc(x.dispatch.name) : '<span class="fcpc-tag bad">À affecter</span>') + '</td>' +
        '<td>' + (x.pending ? '<span class="fcpc-tag bad">À valider</span> ' : '') + tag(x.status) + (x.paid ? ' <span class="fcpc-tag ok">Payé</span>' : '') + '</td>' +
        '<td>' + esc(shortDate((x.created || '').slice(0, 10))) + '</td></tr>';
    });
    main().innerHTML = h + '</tbody></table>';
  }

  function openDrawer(ref) {
    var x = findItem(ref); if (!x) return;
    S.open = ref;
    var d = document.getElementById('fcpc-drawer');
    var next = (x.next || []).filter(function (s) { return CAN.manage || ['qualified', 'quote_draft', 'quote_sent'].indexOf(s) >= 0 || (s === 'mission' && CAN.dispatch); }).map(function (s) { return '<button class="fcpc-btn sm' + (s === 'accepted' || s === 'mission' ? ' pri' : '') + '" data-status="' + esc(x.ref) + '" data-s="' + s + '">' + esc(NEXT_LABEL[s] || s) + '</button>'; }).join(' ');
    var at = (x.ride && x.ride.at) || {};
    d.innerHTML = '<button class="x" data-act="close">×</button><div class="fcpc-sub"><code>' + esc(x.ref) + '</code></div>' +
      '<h2 style="font-size:28px;margin:6px 0 4px">' + esc(x.client || 'Client') + '</h2><div>' + tag(x.status) + (x.paid ? ' <span class="fcpc-tag ok">Payé ' + money(x.paid.amount) + (x.paid.live ? '' : ' (test)') + '</span>' : '') + '</div>' +
      '<h3>La course</h3><dl class="fcpc-kv">' +
      kv('Date', longDate(x.date) + (x.time ? ' à ' + x.time : '')) + kv('Prise en charge', x.origin) + kv('Destination', x.destination) +
      kv('Prestation', (SUB[x.sub] || x.sub || x.category) + (x.range ? ' · ' + rg(x.range) : '') + (x.hours ? ' · ' + x.hours + ' h' : '')) +
      kv('Passagers', (x.pax || '—') + (x.bags ? ' · ' + x.bags + ' bagage(s)' : '')) +
      (x.flight ? kv('Vol', x.flight) : '') + (x.train ? kv('Train', x.train) : '') + (x.total ? kv('Tarif', x.total) : '') + (x.note ? kv('Note', x.note) : '') + (x.by ? kv('Saisie par', x.by) : '') + '</dl>' +
      (x.pending && CAN.manage ? '<div class="fcpc-acts"><button class="fcpc-btn pri" data-validate="' + esc(x.ref) + '">Valider la course</button></div>' : '') +
      (x.pending && !CAN.manage ? '<p class="fcpc-note">Course en attente de validation par le gérant.</p>' : '') +
      (x.phone ? '<div class="fcpc-acts" style="margin-top:10px"><button class="fcpc-btn sm gold" data-wa-client="' + esc(x.ref) + '">Confirmation au client sur WhatsApp</button></div>' : '') +
      '<h3>Client</h3><dl class="fcpc-kv">' + kv('Téléphone', x.phone) + kv('E-mail', x.email) + (x.booker ? kv('Réservé par', x.booker) : '') + '</dl>' +
      '<div class="fcpc-acts">' + (x.phone ? '<a class="fcpc-btn sm" href="tel:' + esc(x.phone.replace(/\s/g, '')) + '">Appeler</a><a class="fcpc-btn sm" target="_blank" rel="noopener" href="https://wa.me/' + waDigits(x.phone) + '">WhatsApp</a>' : '') +
      (x.email ? '<a class="fcpc-btn sm" href="mailto:' + esc(x.email) + '">E-mail</a>' : '') + '</div>' +
      '<h3>Chauffeur</h3><div class="fcpc-side">' + driverSelect(x) +
      '<div class="fcpc-steps">' + RIDE.map(function (s) { return '<button data-ride="' + esc(x.ref) + '" data-s="' + s[0] + '"' + (at[s[0]] ? ' class="on"' : '') + (CAN.dispatch ? '' : ' disabled') + '>' + s[1] + (at[s[0]] ? '<small>' + hm(at[s[0]]) + '</small>' : '') + '</button>'; }).join('') + '</div>' +
      '<div class="fcpc-acts">' + (x.dispatch && x.dispatch.phone ? '<button class="fcpc-btn sm gold" data-wa-driver="' + esc(x.ref) + '">WhatsApp au chauffeur</button>' : '') +
      '<button class="fcpc-btn sm" data-copy="' + esc(x.driverLink) + '">Copier le lien chauffeur</button></div></div>' +
      (next ? '<h3>Étape suivante</h3><div class="fcpc-acts">' + next + '</div>' : '') +
      '<h3>Messages chauffeur ↔ client</h3><div id="fcpc-chat" data-ref="' + esc(x.ref) + '"><p class="fcpc-note">Chargement…</p></div>' +
      '<h3>Plus</h3><a class="fcpc-btn sm" href="' + esc(x.detailUrl) + '">Fiche complète (notes, messages, accès Mon espace du passager)</a>';
    d.classList.add('open');
    loadChat(x.ref);
  }
  var CHAT = { ref: '', data: null };
  function loadChat(ref) {
    CHAT.ref = ref;
    api('chat?ref=' + encodeURIComponent(ref)).then(function (r) { if (CHAT.ref !== ref) return; CHAT.data = r.ok ? r : null; renderChat(r.ok ? '' : (r.message || 'Lecture impossible.')); });
  }
  function renderChat(err) {
    var box = document.getElementById('fcpc-chat'); if (!box) return;
    var D = CHAT.data, h = '';
    if (err) { box.innerHTML = '<p class="fcpc-note">' + esc(err) + '</p>'; return; }
    if (!D.msgs.length) h += '<p class="fcpc-note">' + (D.open ? 'Aucun message. Le client et le chauffeur peuvent s’écrire depuis Mon espace et l’application chauffeur, chacun dans sa langue.' : 'La messagerie s’ouvre dès qu’un chauffeur est affecté.') + '</p>';
    D.msgs.forEach(function (m) {
      var who = { client: 'Client', driver: 'Chauffeur', maison: 'La Maison' }[m.from] || m.from;
      h += '<div class="fcpc-msg ' + esc(m.from) + '"><b>' + who + '</b> · ' + hm(m.at) + '<br>' + esc(m.text) + (m.orig ? '<i>Original : ' + esc(m.orig) + '</i>' : '') + '</div>';
    });
    if (D.translate === false) h += '<p class="fcpc-note">Traduction inactive : aucun fournisseur IA n’est configuré dans WordPress (Réglages → Connecteurs IA).</p>';
    h += '<div class="fcpc-acts" style="margin-top:8px"><input type="text" id="fcpc-chatin" maxlength="1000" placeholder="Intervenir au nom de la Maison…" style="flex:1"><button class="fcpc-btn sm pri" data-act="chat-send">Envoyer</button></div>';
    box.innerHTML = h;
  }
  function sendChatMsg(btn) {
    var i = document.getElementById('fcpc-chatin'); var t = i ? i.value.trim() : ''; if (!t) return;
    btn.disabled = true;
    api('chat', { ref: CHAT.ref, text: t }).then(function (r) { btn.disabled = false; if (r.ok) { CHAT.data = r; renderChat(''); } else toast(r.message || 'Message non envoyé.'); });
  }
  function kv(k, v) { return '<dt>' + esc(k) + '</dt><dd>' + esc(v || '—') + '</dd>'; }

  // ---------- Chauffeurs ----------
  function loadDrivers() { api('drivers').then(function (r) { S.drivers = (r && r.drivers) || []; renderDrivers(); }); }
  function renderDrivers() {
    var list = S.drivers.length ? S.drivers : [];
    var h = '<div class="fcpc-head"><div><h2>Chauffeurs</h2><div class="fcpc-sub">Votre équipe et vos partenaires. Ils reçoivent leurs courses sur WhatsApp, sans compte ni application à installer.</div></div>' +
      (CAN.manage ? '<div class="fcpc-nav"><button class="fcpc-btn" data-act="add-driver">Ajouter un chauffeur</button><button class="fcpc-btn pri" data-act="save-drivers">Enregistrer</button></div>' : '') + '</div>';
    if (!CAN.manage) {
      h += '<table class="fcpc-table"><thead><tr><th>Nom</th><th>Téléphone</th><th>Véhicule</th><th>Immatriculation</th></tr></thead><tbody>' +
        (list.length ? list.filter(function (d) { return d.active; }).map(function (d) { return '<tr><td>' + esc(d.name) + '</td><td>' + esc(d.phone) + '</td><td>' + esc(d.vehicle) + '</td><td>' + esc(d.plate) + '</td></tr>'; }).join('') : '<tr><td colspan="4">Aucun chauffeur enregistré.</td></tr>') + '</tbody></table>';
      main().innerHTML = h; return;
    }
    h += '<table class="fcpc-table fcpc-drv"><thead><tr><th>Nom</th><th>Téléphone (WhatsApp)</th><th>Véhicule</th><th>Immatriculation</th><th>Langue</th><th>Actif</th><th></th></tr></thead><tbody id="fcpc-drv">';
    list.forEach(function (d, i) { h += drvRow(d, i); });
    if (!list.length) h += drvRow({ id: '', name: '', phone: '', vehicle: '', plate: '', active: true }, 0);
    main().innerHTML = h + '</tbody></table><p class="fcpc-note">Les coordonnées restent internes : seul le prénom et le véhicule pourront plus tard apparaître au client.</p>';
  }
  function drvRow(d, i) {
    return '<tr data-id="' + esc(d.id) + '"><td><input type="text" data-f="name" value="' + esc(d.name) + '" placeholder="Prénom Nom"></td>' +
      '<td><input type="tel" data-f="phone" value="' + esc(d.phone) + '" placeholder="06 12 34 56 78"></td>' +
      '<td><input type="text" data-f="vehicle" value="' + esc(d.vehicle) + '" placeholder="Mercedes Classe E"></td>' +
      '<td><input type="text" data-f="plate" value="' + esc(d.plate) + '" placeholder="AB-123-CD"></td>' +
      '<td><select data-f="lang">' + [['fr', 'Français'], ['en', 'Anglais'], ['pt', 'Portugais'], ['es', 'Espagnol'], ['ar', 'Arabe'], ['it', 'Italien'], ['de', 'Allemand']].map(function (l) { return '<option value="' + l[0] + '"' + ((d.lang || 'fr') === l[0] ? ' selected' : '') + '>' + l[1] + '</option>'; }).join('') + '</select></td>' +
      '<td><input type="checkbox" data-f="active"' + (d.active !== false ? ' checked' : '') + '></td>' +
      '<td style="white-space:nowrap">' + (d.appLink ? '<button class="fcpc-btn sm gold" data-wa-app="' + esc(d.id) + '">Envoyer l’application</button> <button class="fcpc-btn sm" data-copy="' + esc(d.appLink) + '">Copier le lien</button> <button class="fcpc-btn sm" data-act="new-link" title="L’ancien lien cessera de fonctionner">Nouveau lien</button> ' : '') +
      '<button class="fcpc-btn sm" data-act="del-driver">Retirer</button></td></tr>';
  }
  function collectDrivers() {
    var out = [];
    root.querySelectorAll('#fcpc-drv tr').forEach(function (tr) {
      var o = { id: tr.getAttribute('data-id') || '' };
      tr.querySelectorAll('[data-f]').forEach(function (i) { o[i.getAttribute('data-f')] = i.type === 'checkbox' ? i.checked : i.value; });
      if (tr.getAttribute('data-new') === '1') o.new_link = true;
      if (o.name && o.name.trim()) out.push(o);
    });
    return out;
  }

  // ---------- Paiements ----------
  function loadPay() { api('payments').then(function (r) { S.pay = (r && r.items) || []; renderPay(r && r.ok === false ? r.message : ''); }); }
  function renderPay(err) {
    var live = S.pay.filter(function (p) { return p.livemode && p.status === 'paid'; });
    var tot = live.reduce(function (s, p) { return s + p.amount_cents; }, 0);
    var h = '<div class="fcpc-head"><div><h2>Paiements</h2><div class="fcpc-sub">Paiements en ligne (Stripe). Les paiements « test » ne sont pas de l’argent réel.</div></div></div>';
    h += '<div class="fcpc-kpis">' + kpi(live.length, 'Paiements réels') + kpi(tot ? money(tot) : '—', 'Encaissé (réel)') +
      kpi(S.pay.filter(function (p) { return !p.livemode; }).length, 'Essais (test)') + kpi(S.pay.filter(function (p) { return p.status === 'pending'; }).length, 'En attente') +
      kpi(S.pay.filter(function (p) { return p.status === 'failed'; }).length, 'Échoués', true) + '</div>';
    if (err) h += '<div class="fcpc-empty">' + esc(err) + '</div>';
    else if (!S.pay.length) h += '<div class="fcpc-empty">Aucun paiement pour l’instant.</div>';
    else {
      h += '<table class="fcpc-table"><thead><tr><th>Date</th><th>Référence</th><th>Montant</th><th>Statut</th><th>Mode</th><th>Client</th></tr></thead><tbody>';
      S.pay.forEach(function (p) {
        var st = { paid: ['Payé', 'ok'], pending: ['En attente', 'warn'], failed: ['Échoué', 'bad'], refunded: ['Remboursé', ''] }[p.status] || [p.status, ''];
        h += '<tr class="click" data-open-ref="' + esc(p.public_reference) + '"><td>' + esc(shortDate((p.paid_at || p.created_at || '').slice(0, 10))) + ' ' + hm(p.paid_at || p.created_at) + '</td><td><code>' + esc(p.public_reference) + '</code></td>' +
          '<td><b>' + money(p.amount_cents || 0) + '</b></td><td><span class="fcpc-tag ' + st[1] + '">' + esc(st[0]) + '</span></td>' +
          '<td>' + (p.livemode ? '<span class="fcpc-tag ok">Réel</span>' : '<span class="fcpc-tag">Test</span>') + '</td><td>' + esc(p.customer_email || '—') + '</td></tr>';
      });
      h += '</tbody></table>';
    }
    main().innerHTML = h;
  }

  // ---------- Nouvelle course ----------
  function validateCourse(ref, btn) {
    if (btn) btn.disabled = true;
    api('validate', { ref: ref }).then(function (r) {
      if (!r.ok) { if (btn) btn.disabled = false; toast(r.message || 'Validation impossible.'); return; }
      if (r.item) replaceItem(r.item);
      toast('Course validée et confirmée.');
      rerender();
    });
  }
  function waApp(d) {
    var t = 'Bonjour ' + d.name.split(' ')[0] + ',\n\nVoici votre application chauffeur French Class Prestige : toutes vos courses, l’itinéraire, le contact du passager et les statuts (en route, sur place, à bord, terminée).\n\n' + d.appLink +
      '\n\nPour l’installer : ouvrez le lien, puis « Ajouter à l’écran d’accueil » (Safari : bouton Partager ; Chrome : menu ⋮). Ce lien est personnel, ne le partagez pas.\n\nFrench Class Prestige — L’art d’accompagner';
    window.open('https://wa.me/' + waDigits(d.phone) + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  }
  function waClient(ref) {
    var x = findItem(ref); if (!x || !x.phone) return;
    var first = (x.client || '').split(' ')[0];
    var t = 'Bonjour ' + first + ',\n\nLa Maison confirme votre réservation ' + x.ref + ' :\n' + longDate(x.date) + ' à ' + x.time + '\n' +
      'Prise en charge : ' + x.origin + (x.destination ? '\nDestination : ' + x.destination : '') +
      (x.range ? '\nVéhicule : ' + rg(x.range) : '') + (x.total ? '\nTarif : ' + x.total : '') +
      (x.dispatch ? '\nVotre chauffeur : ' + x.dispatch.name.split(' ')[0] + (x.dispatch.vehicle ? ' · ' + x.dispatch.vehicle : '') : '') +
      '\n\nSuivez votre course dans Mon espace : https://www.frenchclassprestige.com/mon-espace/\n\nFrench Class Prestige — L’art d’accompagner';
    window.open('https://wa.me/' + waDigits(x.phone) + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  }
  function pick(id, opts, val) {
    return '<div class="fcpc-pick" id="' + id + '" data-val="' + esc(val) + '">' + opts.map(function (o) { return '<button type="button" data-pick="' + o[0] + '"' + (o[0] === val ? ' class="on"' : '') + '>' + o[1] + '</button>'; }).join('') + '</div>';
  }
  function field(id, label, type, extra) { return '<label class="fcpc-f"><span>' + label + '</span><input type="' + (type || 'text') + '" id="' + id + '"' + (extra || '') + '></label>'; }
  function openNew() {
    S.open = null;
    var d = document.getElementById('fcpc-drawer');
    var drv = '<option value="">— Plus tard —</option>' + S.drivers.filter(function (x) { return x.active; }).map(function (x) { return '<option value="' + esc(x.id) + '">' + esc(x.name + (x.vehicle ? ' · ' + x.vehicle : '')) + '</option>'; }).join('');
    d.innerHTML = '<button class="x" data-act="close">×</button><h2 style="font-size:30px;margin:0 0 4px">Nouvelle course</h2>' +
      '<div class="fcpc-sub">' + (CAN.manage ? 'Avec un tarif convenu, la course est confirmée directement.' : 'La course sera transmise au gérant pour validation.') + '</div>' +
      '<h3>Reçue par</h3>' + pick('nc-ch', [['phone', 'Téléphone'], ['whatsapp', 'WhatsApp'], ['email', 'E-mail'], ['onsite', 'Sur place'], ['partner', 'Partenaire']], 'phone') +
      '<h3>Client</h3><div class="fcpc-grid">' + field('nc-first', 'Prénom *') + field('nc-last', 'Nom') + field('nc-phone', 'Téléphone *', 'tel') + field('nc-email', 'E-mail', 'email') + '</div>' +
      '<label class="fcpc-chk"><input type="checkbox" id="nc-for"> Le passager est une autre personne</label>' +
      '<div id="nc-other" hidden class="fcpc-grid">' + field('nc-pname', 'Nom du passager') + field('nc-pphone', 'Téléphone du passager', 'tel') + '</div>' +
      '<h3>La course</h3>' + pick('nc-sub', [['transfer', 'Transfert'], ['hourly', 'Mise à disposition'], ['city_tour', 'City tour'], ['excursion', 'Excursion']], 'transfer') +
      '<div class="fcpc-grid" style="margin-top:10px">' + field('nc-date', 'Date *', 'date', ' value="' + esc(S.date || C.today) + '"') + field('nc-time', 'Heure *', 'time') + '</div>' +
      field('nc-origin', 'Prise en charge *') + '<div id="nc-dwrap">' + field('nc-dest', 'Destination *') + '</div>' +
      '<div id="nc-hwrap" hidden>' + field('nc-hours', 'Durée (heures, 3 minimum)', 'number', ' min="3" max="24" step="0.5" value="3"') + '</div>' +
      '<div class="fcpc-grid">' + field('nc-pax', 'Passagers', 'number', ' min="1" max="60" value="1"') + field('nc-bags', 'Bagages', 'number', ' min="0" max="99" value="0"') +
      field('nc-flight', 'Vol') + field('nc-train', 'Train') + '</div>' +
      '<h3>Véhicule et tarif</h3>' + pick('nc-range', [['c', 'Confort'], ['e', 'Business'], ['s', 'Signature'], ['v', 'Van'], ['w', 'Van VIP'], ['p', 'Sprinter VIP']], 'e') +
      '<div class="fcpc-grid" style="margin-top:10px">' + field('nc-price', 'Tarif convenu (€ TTC)', 'text', ' inputmode="decimal" placeholder="ex. 110"') +
      (CAN.dispatch ? '<label class="fcpc-f"><span>Chauffeur</span><select id="nc-driver">' + drv + '</select></label>' : '') + '</div>' +
      '<label class="fcpc-f"><span>Note interne</span><textarea id="nc-note" rows="3" maxlength="1000" placeholder="Préférences, panneau, siège enfant…"></textarea></label>' +
      '<div class="fcpc-acts" style="margin-top:16px"><button class="fcpc-btn pri" data-act="create">Enregistrer la course</button><button class="fcpc-btn" data-act="close">Annuler</button></div>' +
      '<p class="fcpc-note" id="nc-err"></p>';
    d.classList.add('open');
    if (!S.drivers.length) api('drivers').then(function (r) { S.drivers = (r && r.drivers) || []; var sel = document.getElementById('nc-driver'); if (sel && S.drivers.length) openNew(); });
    setTimeout(function () { var f = document.getElementById('nc-first'); if (f) f.focus(); }, 50);
  }
  function syncForm() {
    var sub = document.getElementById('nc-sub').getAttribute('data-val');
    document.getElementById('nc-hwrap').hidden = sub === 'transfer';
    var dl = document.querySelector('#nc-dwrap span'); if (dl) dl.textContent = sub === 'transfer' ? 'Destination *' : 'Destination ou programme';
  }
  function v(id) { var e = document.getElementById(id); return e ? e.value.trim() : ''; }
  function submitNew(btn) {
    var other = document.getElementById('nc-for').checked;
    var body = {
      channel: document.getElementById('nc-ch').getAttribute('data-val'), first_name: v('nc-first'), last_name: v('nc-last'), phone: v('nc-phone'), email: v('nc-email'),
      pax_name: other ? v('nc-pname') : '', pax_phone: other ? v('nc-pphone') : '',
      sub: document.getElementById('nc-sub').getAttribute('data-val'), date: v('nc-date'), time: v('nc-time'), origin: v('nc-origin'), destination: v('nc-dest'),
      hours: v('nc-hours'), pax: v('nc-pax'), bags: v('nc-bags'), flight: v('nc-flight'), train: v('nc-train'),
      range: document.getElementById('nc-range').getAttribute('data-val'), price: v('nc-price'), driver: v('nc-driver'), note: v('nc-note')
    };
    btn.disabled = true;
    api('create', body).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { document.getElementById('nc-err').textContent = r.message || 'Enregistrement impossible.'; document.getElementById('nc-err').style.color = '#8c2f2f'; return; }
      var it = r.item; S.list.unshift(it);
      if (it.date >= S.date && (S.tab === 'week' || it.date === S.date)) S.items.push(it);
      S.items.sort(function (a, b) { return (a.date + a.time).localeCompare(b.date + b.time); });
      toast('Course ' + it.ref + ' enregistrée.');
      rerender(); openDrawer(it.ref);
    });
  }

  // ---------- Événements ----------
  root.addEventListener('click', function (e) {
    var t = e.target.closest('button, a, tr');
    if (!t) return;
    var a;
    if ((a = t.getAttribute('data-tab'))) return go(a);
    if ((a = t.getAttribute('data-tab-go'))) return go(a);
    if ((a = t.getAttribute('data-open'))) { e.preventDefault(); return openDrawer(a); }
    if ((a = t.getAttribute('data-open-ref'))) { if (!findItem(a)) { api('enquiries').then(function (r) { S.list = r.items || []; openDrawer(a); }); } else openDrawer(a); return; }
    if ((a = t.getAttribute('data-ride'))) return setRide(a, t.getAttribute('data-s'));
    if ((a = t.getAttribute('data-status'))) { if (confirm('Passer la demande ' + a + ' à « ' + (NEXT_LABEL[t.getAttribute('data-s')] || '') + ' » ?')) setStatus(a, t.getAttribute('data-s')); return; }
    if ((a = t.getAttribute('data-wa-driver'))) return waDriver(a);
    if ((a = t.getAttribute('data-wa-app'))) { var dv = S.drivers.filter(function (x) { return x.id === a; })[0]; if (dv) waApp(dv); return; }
    if ((a = t.getAttribute('data-validate'))) return validateCourse(a, t);
    if ((a = t.getAttribute('data-wa-client'))) return waClient(a);
    if ((a = t.getAttribute('data-pick'))) { var g = t.parentNode; g.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b === t); }); g.setAttribute('data-val', a); if (g.id === 'nc-sub') syncForm(); return; }
    if ((a = t.getAttribute('data-copy'))) { (navigator.clipboard ? navigator.clipboard.writeText(a) : Promise.reject()).then(function () { toast('Lien chauffeur copié.'); }, function () { prompt('Lien chauffeur :', a); }); return; }
    switch (t.getAttribute('data-act')) {
      case 'prev': S.date = addDays(S.date, S.tab === 'week' ? -7 : -1); return loadBoard();
      case 'next': S.date = addDays(S.date, S.tab === 'week' ? 7 : 1); return loadBoard();
      case 'today': S.date = C.today; return loadBoard();
      case 'reload': return loadBoard();
      case 'new': return openNew();
      case 'chat-send': return sendChatMsg(t);
      case 'create': return submitNew(t);
      case 'other': document.getElementById('nc-other').hidden = !t.checked; return;
      case 'close': S.open = null; document.getElementById('fcpc-drawer').classList.remove('open'); return;
      case 'full': document.body.classList.toggle('fcpc-full'); try { localStorage.setItem('fcpcFull', document.body.classList.contains('fcpc-full') ? '1' : '0'); } catch (x) {} return;
      case 'add-driver': document.getElementById('fcpc-drv').insertAdjacentHTML('beforeend', drvRow({ id: '', name: '', phone: '', vehicle: '', plate: '', active: true })); return;
      case 'del-driver': t.closest('tr').remove(); return;
      case 'new-link':
        if (!confirm('Créer un nouveau lien pour ce chauffeur ? L’ancien cessera de fonctionner après enregistrement.')) return;
        t.closest('tr').setAttribute('data-new', '1'); t.textContent = 'Nouveau lien à l’enregistrement'; t.disabled = true; return;
      case 'save-drivers':
        t.disabled = true;
        api('drivers', { drivers: collectDrivers() }).then(function (r) { t.disabled = false; if (r.ok) { S.drivers = r.drivers; renderDrivers(); toast('Chauffeurs enregistrés.'); } else toast(r.message || 'Enregistrement impossible.'); });
        return;
    }
    if (t.tagName === 'TR' && (a = t.getAttribute('data-open'))) openDrawer(a);
  });
  root.addEventListener('change', function (e) {
    var t = e.target, a;
    if ((a = t.getAttribute('data-assign'))) return assign(a, t.value, t);
    if (t.id === 'fcpc-date' && t.value) { S.date = t.value; loadBoard(); }
    if (t.id === 'nc-for') document.getElementById('nc-other').hidden = !t.checked;
  });
  root.addEventListener('input', function (e) { if (e.target.id === 'fcpc-q') { S.q = e.target.value; var pos = e.target.selectionStart; renderList(); var q = document.getElementById('fcpc-q'); q.focus(); q.setSelectionRange(pos, pos); } });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && S.open) { S.open = null; document.getElementById('fcpc-drawer').classList.remove('open'); } });

  shell();
  go('today');
})();
