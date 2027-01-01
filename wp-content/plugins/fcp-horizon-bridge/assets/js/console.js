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
  var RANGE = { c: 'Confort', e: 'Business', s: 'First', v: 'Van', w: 'Van VIP', p: 'Sprinter VIP', g: 'Groupe' };
  var CAN = C.can || { manage: true, dispatch: true, create: true };
  function rg(r) { return RANGE[r] || r; }
  var DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  var MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

  var S = { fin: null, finItems: [], period: 'month', sb: null, sbDriver: '', sbWeek: '', geo: {}, tab: 'today', date: C.today, drivers: [], items: [], list: [], pay: [], filter: 'open', q: '', timer: null, open: null };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function api(path, body) {
    var opt = { headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' };
    if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(C.api + path, opt).then(function (r) { return r.json().catch(function () { return { ok: false }; }); }).then(function (j) { return j || { ok: false }; }, function () { return { ok: false, message: 'Connexion interrompue.' }; });
  }
  // Copie de secours quand le navigateur refuse l'accès au presse-papiers.
  function copyOld(v) {
    var e = document.createElement('textarea'), ok = false; e.value = v; e.readOnly = true; e.style.cssText = 'position:fixed;top:0;left:0;opacity:0;font-size:16px';
    document.body.appendChild(e); e.focus(); e.select(); e.setSelectionRange(0, v.length);
    try { ok = document.execCommand('copy'); } catch (x) {} e.remove();
    return ok ? Promise.resolve() : Promise.reject();
  }
  function toast(m) {
    var t = document.querySelector('.fcpc-toast');
    if (!t) { t = document.createElement('div'); t.className = 'fcpc-toast'; document.body.appendChild(t); }
    t.textContent = m; t.classList.add('on'); clearTimeout(t._h); t._h = setTimeout(function () { t.classList.remove('on'); }, 2600);
  }
  function addDays(iso, n) { var d = new Date(iso + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); }
  function longDate(iso) { if (!iso) return '—'; var d = new Date(iso + 'T12:00:00'); return DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + MONTHS[d.getMonth()]; }
  function longDateEn(iso) { return iso ? new Date(iso + 'T12:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }) : '—'; }
  var MSHORT = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
  function shortDate(iso) { if (!iso) return '—'; var d = new Date(iso + 'T12:00:00'); return d.getDate() + ' ' + MSHORT[d.getMonth()]; }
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
    var all = S.items.concat(S.list, S.finItems || []);
    for (var i = 0; i < all.length; i++) if (all[i].ref === ref) return all[i];
    return null;
  }
  /* ---------- Greeters : annuaire (Partenaires) et missions (fiche de la course) ---------- */
  var GR_AP = { cdg: 'Paris-Charles de Gaulle', orly: 'Paris-Orly' }, GR_KIND = { company: 'Société', solo: 'Indépendant' }, GR_LEG = { go: 'Aller', back: 'Retour' };
  function grLoad(cb) { api('greeters').then(function (r) { if (!r.ok) { toast(r.message || 'Greeters indisponibles.'); return; } S.gr = r.greeters; S.grRate = r.rate; if (cb) cb(); }); }
  function grIn(id, l, v, type, ph) { return '<label class="fcpc-f"><span>' + l + '</span><input id="' + id + '" type="' + (type || 'text') + '" value="' + esc(v == null ? '' : v) + '" placeholder="' + esc(ph || '') + '"' + (type === 'text-dec' ? ' inputmode="decimal"' : '') + '></label>'; }
  function grVal(id) { var e = document.getElementById(id); return e ? (e.type === 'checkbox' ? e.checked : e.value) : ''; }
  function greeterDirectory() {
    if (!S.gr) { grLoad(renderPartners); return '<div class="fcpc-loading">Chargement…</div>'; }
    var e = S.grEdit, c = e && e !== 'new' ? S.gr.filter(function (g) { return g.id === e; })[0] || {} : {};
    var h = grLedger() + '<p class="fcpc-note">Sociétés et indépendants qui accueillent vos clients à l’aéroport. Confiez-leur une mission depuis la fiche de la course.</p>' + (CAN.manage ? '<div class="fcpc-acts"><button class="fcpc-btn pri" data-gredit="new">+ Ajouter un Greeter</button></div>' : '');
    if (e) h += '<div class="fcpc-atnew"><div class="fcpc-grid">' + grIn('gr-phone', 'Numéro WhatsApp · suffit pour commencer', c.phone, 'tel') + grIn('gr-name', 'Société ou nom (facultatif)', c.name) +
      '<label class="fcpc-f"><span>Type</span><select id="gr-kind">' + Object.keys(GR_KIND).map(function (k) { return '<option value="' + k + '"' + (c.kind === k ? ' selected' : '') + '>' + GR_KIND[k] + '</option>'; }).join('') + '</select></label>' +
      grIn('gr-contact', 'Interlocuteur', c.contact) + grIn('gr-email', 'E-mail (facultatif)', c.email, 'email') + grIn('gr-langs', 'Langues', c.langs) +
      grIn('gr-rate', 'Tarif par défaut (€)', c.rate != null ? c.rate : S.grRate) + grIn('gr-pay', 'PayPal ou lien de paiement', c.pay) + '</div>' +
      '<div class="fcpc-acts">' + Object.keys(GR_AP).map(function (k) { return '<label class="fcpc-ck"><input type="checkbox" data-grap="' + k + '"' + ((c.airports || []).indexOf(k) >= 0 || !c.id ? ' checked' : '') + '> ' + GR_AP[k] + '</label>'; }).join('') +
      '<label class="fcpc-ck"><input type="checkbox" id="gr-rib"' + (c.rib ? ' checked' : '') + '> RIB reçu (non conservé ici)</label></div>' +
      '<label class="fcpc-f"><span>Notes internes</span><textarea id="gr-notes" rows="2">' + esc(c.notes || '') + '</textarea></label>' +
      '<div class="fcpc-acts"><button class="fcpc-btn pri" data-grsave="' + esc(c.id || '') + '">Enregistrer</button><button class="fcpc-btn" data-gredit="">Annuler</button>' + (c.id ? '<button class="fcpc-btn sm" data-grdo="delete" data-id="' + esc(c.id) + '">Supprimer</button>' : '') + '</div></div>';
    if (!S.gr.length) return h + (e ? '' : '<div class="fcpc-empty">Aucun Greeter pour l’instant. Ajoutez son numéro WhatsApp : il complétera lui-même ses informations avec son lien.</div>');
    return h + S.gr.map(function (g) {
      var p = g.pending, d = '';
      if (p) d = '<div class="fcpc-claim"><b>Informations à valider</b><span>' + [['name', 'Nom'], ['kind', 'Type'], ['contact', 'Interlocuteur'], ['phone', 'Téléphone'], ['email', 'E-mail'], ['airports', 'Aéroports'], ['langs', 'Langues'], ['pay', 'Paiement']].map(function (f) { var fm = function (v) { return f[0] === 'kind' ? GR_KIND[v] : Array.isArray(v) ? v.map(function (a) { return GR_AP[a]; }).join(', ') : v || ''; }, a = fm(g[f[0]]), b = fm(p[f[0]]); return a === b ? '' : esc(f[1]) + ' : ' + (a ? esc(a) + ' → ' : '') + '<b>' + esc(b || 'vide') + '</b>'; }).filter(Boolean).join('<br>') + '</span>' +
        (p.pay !== g.pay ? '<small>Le moyen de paiement change : confirmez-le par téléphone avant de valider.</small>' : '') + (CAN.manage ? '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-grdo="accept" data-id="' + esc(g.id) + '">Valider</button><button class="fcpc-btn sm" data-grdo="refuse" data-id="' + esc(g.id) + '">Refuser</button></div>' : '') + '</div>';
      return '<div class="fcpc-atnew"><div><b>' + esc(g.name) + '</b> <span class="fcpc-tag">' + esc(GR_KIND[g.kind] || '') + '</span> <span class="fcpc-tag gold">' + eur(g.rate) + '</span></div>' +
        '<div class="fcpc-note" style="margin:0">' + esc([g.contact, g.phone, g.email, (g.airports || []).map(function (a) { return GR_AP[a]; }).join(', '), g.langs].filter(Boolean).join(' · ')) + '<br>Paiement : ' + esc(g.pay || (g.rib ? 'virement, RIB reçu' : 'à compléter')) + (g.notes ? '<br>' + esc(g.notes) : '') + '</div>' + d +
        '<div class="fcpc-acts">' + (g.phone ? '<button class="fcpc-btn sm gold" data-grinvite="' + esc(g.id) + '">Lui demander ses informations</button>' : '') + '<button class="fcpc-btn sm" data-copy="' + esc(g.link) + '" data-copied="Lien personnel copié.">Copier son lien</button>' + (CAN.manage ? '<button class="fcpc-btn sm" data-gredit="' + esc(g.id) + '">Modifier</button>' : '') + '</div></div>';
    }).join('');
  }
  var GR_HOW = { paypal: 'PayPal', transfer: 'Virement', cash: 'Espèces', other: 'Autre' };
  function grMoney() { return CAN.manage || CAN.finance; }
  function grPayForm(ref, leg, amount) {
    return '<div class="fcpc-grid" data-grpf="' + esc(ref + leg) + '"><label class="fcpc-f"><span>Montant réglé (€)</span><input inputmode="decimal" data-grpa value="' + esc(String(amount).replace('.', ',')) + '"></label><label class="fcpc-f"><span>Moyen</span><select data-grph>' + Object.keys(GR_HOW).map(function (k) { return '<option value="' + k + '">' + GR_HOW[k] + '</option>'; }).join('') + '</select></label></div>' +
      '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-grpay="1" data-ref="' + esc(ref) + '" data-leg="' + leg + '">Marquer réglée</button></div>';
  }
  function grLedger() {
    if (!grMoney()) return '';
    if (!S.grL) { api('greeter-pay').then(function (r) { S.grL = r.ok ? r : { due: [], next: [], paid: [], err: r.message || 'Règlements indisponibles.' }; if (S.tab === 'partners' && S.pSeg === 'gre') renderPartners(); }); return '<div class="fcpc-loading">Chargement des règlements…</div>'; }
    var L = S.grL; if (L.err) return '<p class="fcpc-note">' + esc(L.err) + '</p>';
    var pay = function (id) { var g = (S.gr || []).filter(function (y) { return y.id === id; })[0]; return g ? (g.pay || (g.rib ? 'virement, RIB reçu' : 'moyen de paiement à compléter')) : 'fiche supprimée'; };
    var row = function (m, k) { return '<div class="fcpc-atnew"><div><b>' + esc(m.name) + '</b> · ' + esc(shortDate(m.date)) + ' · ' + GR_LEG[m.leg] + ' <span class="fcpc-tag ' + (k === 'due' ? 'bad' : k === 'paid' ? 'ok' : 'g') + '">' + eur(m.amount) + '</span></div><div class="fcpc-note" style="margin:0">' + esc(m.ref) + ' · ' + esc(k === 'paid' ? 'Réglé le ' + shortDate(m.paidAt) + ' · ' + m.how : pay(m.greeter)) + '</div>' +
      (k === 'due' ? grPayForm(m.ref, m.leg, m.amount) : k === 'paid' ? '<div class="fcpc-acts"><button class="fcpc-btn sm" data-grpay="0" data-ref="' + esc(m.ref) + '" data-leg="' + m.leg + '">Annuler ce règlement</button></div>' : '') + '</div>'; };
    var h = '<div class="fcpc-kpis">' + kpi(eur(L.dueTotal), 'À régler', L.dueTotal > 0) + kpi(eur(L.nextTotal), 'Missions à venir') + kpi(eur(L.paidMonth), 'Réglé ce mois') + '</div>';
    if (L.due.length) h += '<h3>À régler</h3>' + L.due.map(function (m) { return row(m, 'due'); }).join('') + '<p class="fcpc-note">Payez d’abord depuis votre PayPal ou votre banque : la Console note le règlement, elle n’envoie pas d’argent.</p>';
    if (L.next.length) h += '<details><summary>Missions à venir · ' + L.next.length + '</summary>' + L.next.map(function (m) { return row(m, 'next'); }).join('') + '</details>';
    if (L.paid.length) h += '<details><summary>Réglées · ' + L.paid.length + '</summary>' + L.paid.map(function (m) { return row(m, 'paid'); }).join('') + '</details>';
    return h + '<h3>Annuaire</h3>';
  }
  function grTag(x) {
    var L = x.greeters && x.greeters.legs, o = ''; if (!L) return '';
    ['go', 'back'].forEach(function (k) {
      if (!L[k].need) return; var st = L[k].m ? L[k].m.state : '', w = GR_LEG[k].toLowerCase();
      o += st === 'accepted' ? '<span class="fcpc-tag ok">Greeter ' + w + ' confirmé</span>' : st === 'sent' ? '<span class="fcpc-tag warn">Greeter ' + w + ' : réponse attendue</span>' : '<span class="fcpc-tag bad">Greeter ' + w + ' à ' + (st === 'declined' ? 'remplacer' : 'confirmer') + '</span>';
    });
    return o;
  }
  // Greeter et chauffeur confirmés : chacun reçoit les coordonnées de l'autre.
  function meetBlock(x) {
    var g = x.greeters.meets, d = x.dispatch; if (!g) return '';
    if (!d || !d.accepted_at) return '<p class="fcpc-note">Leurs coordonnées seront échangées dès qu’un chauffeur aura accepté la course.</p>';
    var W = longDate(x.date) + ' à ' + x.time, end = '\n\nContactez-vous directement pour convenir du point de rencontre.\n\nFrench Class Prestige',
      who = [g.who, g.phone].filter(Boolean).join(' · '), car = [d.vehicle, d.plate].filter(Boolean).join(' · '),
      tg = 'Bonjour,\n\nVoici le chauffeur de votre client ' + (x.client || '') + ' (' + W + (x.flight ? ', vol ' + x.flight : '') + ') :\n' + d.name + (d.phone ? ' · ' + d.phone : '') + (car ? '\n' + car : '') + end,
      td = 'Bonjour ' + d.name.split(' ')[0] + ',\n\nVoici le Greeter de votre course ' + x.ref + ' (' + W + (x.flight ? ', vol ' + x.flight : '') + ') :\n' + who + end,
      b = function (p, t, l) { return p ? '<a class="fcpc-btn sm gold" target="_blank" rel="noopener" data-meet href="https://wa.me/' + waDigits(p) + '?text=' + encodeURIComponent(t) + '">' + l + '</a>' : ''; };
    return '<div class="fcpc-claim"><b>Mise en relation</b><div class="fcpc-note" style="margin:4px 0">Greeter : ' + esc(who) + '<br>Chauffeur : ' + esc([d.name, d.phone, car].filter(Boolean).join(' · ')) + '</div><div class="fcpc-acts">' + b(g.phone, tg, 'Prévenir le Greeter') + b(d.phone, td, 'Prévenir le chauffeur') + '</div></div>';
  }
  function greeterBlock(x) {
    var D = x.greeters; if (!D || !CAN.dispatch && !CAN.manage) return '';
    if (!D.air && !D.todo && !D.legs.go.m && !D.legs.back.m && !D.meets) return '';
    var h = '<h3>Greeter</h3><div class="fcpc-find" id="gr-block">', add = '';
    ['go', 'back'].forEach(function (k) {
      var l = D.legs[k], m = l.m, id = 'gm-' + k + '-', ref = ' data-ref="' + esc(x.ref) + '" data-leg="' + k + '"', shown = l.need || (S.grOpen === x.ref + k);
      if (!shown && k === 'back' && x.ret && (x.ret.ref || x.ret.of)) return;
      if (!shown) { add += '<button class="fcpc-btn sm" data-gropen="' + k + '"' + ref + '>+ Greeter ' + GR_LEG[k].toLowerCase() + '</button>'; return; }
      h += '<div style="margin-bottom:14px"><b>' + GR_LEG[k] + '</b> ' + (m ? { sent: '<span class="fcpc-tag warn">Réponse attendue</span>', accepted: '<span class="fcpc-tag ok">Confirmé</span>', declined: '<span class="fcpc-tag bad">Refusé</span>' }[m.state] : '<span class="fcpc-tag bad">À confirmer</span>');
      if (m) h += '<div class="fcpc-note" style="margin:4px 0">' + esc([m.name, shortDate(m.date) + ' à ' + m.time, GR_AP[m.airport], m.flight ? 'Vol ' + m.flight : '', m.pax + ' pass.', eur(m.rate)].filter(Boolean).join(' · ')) + (m.state === 'accepted' ? '<br>Agent présent : <b>' + esc([m.agent, m.agent_phone].filter(Boolean).join(' · ') || 'à préciser') + '</b>' : '') + (m.paid && grMoney() ? '<br>Réglée : ' + eur(m.paid.amount) + ' · ' + esc(GR_HOW[m.paid.how] || '') : '') + '</div>';
      if (m && m.state === 'accepted' && !m.paid && grMoney() && m.date <= C.today) h += grPayForm(x.ref, k, m.rate);
      if (m && m.state === 'sent') h += '<div class="fcpc-grid">' + grIn(id + 'agent', 'Agent présent', '') + grIn(id + 'aphone', 'Son téléphone', '', 'tel') + '</div><p class="fcpc-note" style="margin:0 0 6px">À remplir seulement s’il vous a confirmé par téléphone.</p>';
      if (m && m.state !== 'declined') h += '<div class="fcpc-acts">' + (m.state === 'sent' ? '<button class="fcpc-btn sm pri" data-gract="confirm"' + ref + '>Marquer confirmé</button>' : '') + '<button class="fcpc-btn sm gold" data-gract="again"' + ref + '>' + (m.state === 'sent' ? 'Relancer sur WhatsApp' : 'Renvoyer sur WhatsApp') + '</button><button class="fcpc-btn sm" data-gract="cancel"' + ref + '>Retirer la mission</button></div>';
      if (!m || m.state === 'declined') {
        if (!S.gr) { grLoad(function () { if (S.open === x.ref) openDrawer(x.ref); }); h += '<div class="fcpc-loading">Chargement…</div></div>'; return; }
        var v = m || l.def;
        h += '<div class="fcpc-grid" style="margin-top:8px"><label class="fcpc-f"><span>Greeter</span><select id="' + id + 'greeter" data-grpick="' + k + '">' + (S.gr.length ? '<option value="">— Choisir —</option>' : '') + '<option value="new" data-rate="' + S.grRate + '">+ Nouveau numéro WhatsApp</option>' + S.gr.map(function (g) { return '<option value="' + esc(g.id) + '" data-rate="' + g.rate + '">' + esc(g.name) + ' · ' + eur(g.rate) + ((g.airports || []).length && g.airports.indexOf(v.airport) < 0 ? ' · autre aéroport' : '') + '</option>'; }).join('') + '</select></label>' +
          grIn(id + 'phone', 'Numéro WhatsApp', '', 'tel', '06 12 34 56 78').replace('<label', '<label data-grnew="' + k + '"' + (S.gr.length ? ' style="display:none"' : '')) +
          grIn(id + 'rate', 'Tarif de la mission (€)', v.rate) +
          '<label class="fcpc-f"><span>Aéroport</span><select id="' + id + 'airport"><option value="">— Choisir —</option>' + Object.keys(GR_AP).map(function (a) { return '<option value="' + a + '"' + (v.airport === a ? ' selected' : '') + '>' + GR_AP[a] + '</option>'; }).join('') + '</select></label>' +
          '<label class="fcpc-f"><span>Accueil</span><select id="' + id + 'meet"><option value="arr">À l’arrivée</option><option value="dep"' + (v.meet === 'dep' ? ' selected' : '') + '>Au départ</option></select></label>' +
          grIn(id + 'date', 'Date', v.date, 'date') + grIn(id + 'time', 'Heure de l’accueil', v.time, 'time') + grIn(id + 'flight', 'Vol', v.flight) + grIn(id + 'lead', 'Client', v.lead) + grIn(id + 'pax', 'Passagers', v.pax, 'number') + grIn(id + 'bags', 'Bagages', v.bags, 'number') + '</div>' +
          '<label class="fcpc-f"><span>Nom de chaque passager</span><textarea id="' + id + 'names" rows="2" placeholder="Un nom par ligne">' + esc(v.names || '') + '</textarea></label>' +
          '<label class="fcpc-f"><span>Informations transmises par le client</span><textarea id="' + id + 'info" rows="2" placeholder="Classe de voyage, enfants, mobilité réduite, bagages particuliers…">' + esc(v.info || '') + '</textarea></label>' +
          '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-gract="send"' + ref + '>Proposer la mission</button></div><p class="fcpc-note" style="margin:6px 0 0">Vérifiez le nombre de passagers avant l’envoi. Le Greeter ne voit le nom du client qu’après avoir accepté, et jamais le prix payé.</p>';
      }
      h += '</div>';
    });
    h += meetBlock(x);
    var s = S.grSent; if (s && s.ref === x.ref) h += '<div class="fcpc-claim"><b>' + (s.mailed ? 'E-mail envoyé. ' : '') + 'Envoyez aussi la mission sur WhatsApp</b><div class="fcpc-acts"><a class="fcpc-btn sm gold" href="' + esc(s.wa) + '" target="_blank" rel="noopener">Ouvrir WhatsApp</a><button class="fcpc-btn sm" data-copied="Message copié." data-copy="' + esc(s.text) + '">Copier le message</button></div></div>';
    return h + (add ? '<div class="fcpc-acts">' + add + '</div>' : '') + '</div>';
  }
  function greeterClick(t) {
    var a, ref = t.getAttribute('data-ref'), leg = t.getAttribute('data-leg');
    if ((a = t.getAttribute('data-rebook'))) { var xr = findItem(ref); if (xr) openRebook(xr, a === 'return'); return true; }
    if (t.hasAttribute('data-gredit')) { S.grEdit = t.getAttribute('data-gredit'); renderPartners(); return true; }
    if (t.hasAttribute('data-grsave')) {
      t.disabled = true;
      api('greeters', { id: t.getAttribute('data-grsave'), name: grVal('gr-name'), kind: grVal('gr-kind'), contact: grVal('gr-contact'), phone: grVal('gr-phone'), email: grVal('gr-email'), langs: grVal('gr-langs'), rate: grVal('gr-rate'), pay: grVal('gr-pay'), rib: grVal('gr-rib'), notes: grVal('gr-notes'), airports: [].filter.call(document.querySelectorAll('[data-grap]'), function (c) { return c.checked; }).map(function (c) { return c.getAttribute('data-grap'); }) })
        .then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.gr = r.greeters; S.grEdit = ''; renderPartners(); toast('Greeter enregistré.'); });
      return true;
    }
    if ((a = t.getAttribute('data-grdo'))) {
      if (a === 'delete' && !confirm('Supprimer ce Greeter ? Son lien personnel ne fonctionnera plus.')) return true;
      t.disabled = true; api('greeters', { do: a, id: t.getAttribute('data-id') }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); return; } S.gr = r.greeters; S.grEdit = ''; renderPartners(); toast(a === 'accept' ? 'Informations validées.' : a === 'refuse' ? 'Modification refusée.' : 'Greeter supprimé.'); }); return true;
    }
    if ((a = t.getAttribute('data-grinvite'))) {
      var g = S.gr.filter(function (y) { return y.id === a; })[0]; if (!g) return true;
      window.open('https://wa.me/' + waDigits(g.phone) + '?text=' + encodeURIComponent('Bonjour' + (g.contact ? ' ' + g.contact.split(' ')[0] : '') + ',\n\nPour vous confier nos missions Greeter et vous régler plus simplement, merci de compléter vos informations ici :\n' + g.link + '\n\nCe lien est personnel.\nFrench Class Prestige'), '_blank', 'noopener'); return true;
    }
    if ((a = t.getAttribute('data-grpay'))) {
      if (a === '0' && !confirm('Annuler ce règlement ? La mission redevient à régler.')) return true;
      var f = document.querySelectorAll('[data-grpf="' + ref + leg + '"]'), fm = f.length ? t.parentNode.previousElementSibling : null;
      t.disabled = true;
      api('greeter-pay', { ref: ref, leg: leg, paid: a === '1', amount: fm ? fm.querySelector('[data-grpa]').value : '', how: fm ? fm.querySelector('[data-grph]').value : '' }).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); return; }
        [S.items, S.list, S.finItems || []].forEach(function (L) { L.forEach(function (y) { if (y.ref === ref) { y.greeters = r.desk; if (r.finance) y.finance = r.finance; } }); });
        S.grL = null; if (S.tab === 'partners' && S.pSeg === 'gre') renderPartners(); else openDrawer(ref);
        toast(a === '1' ? 'Règlement noté.' : 'Règlement annulé.');
      });
      return true;
    }
    if ((a = t.getAttribute('data-gropen'))) { S.grOpen = ref + a; openDrawer(ref); return true; }
    if ((a = t.getAttribute('data-gract'))) {
      if (a === 'cancel' && !confirm('Retirer cette mission ? Le lien du Greeter ne fonctionnera plus. Prévenez-le s’il avait accepté.')) return true;
      var p = 'gm-' + leg + '-', b = { ref: ref, leg: leg, do: a };
      if (a === 'send') { ['greeter', 'phone', 'rate', 'airport', 'meet', 'date', 'time', 'flight', 'lead', 'pax', 'bags', 'names', 'info'].forEach(function (f) { b[f] = grVal(p + f); }); if (!b.greeter) { toast('Choisissez un Greeter ou « Nouveau numéro WhatsApp ».'); return true; } if (b.greeter === 'new' && b.phone.replace(/\D/g, '').length < 8) { toast('Saisissez son numéro WhatsApp.'); return true; } }
      if (a === 'confirm') { b.agent = grVal(p + 'agent'); b.agent_phone = grVal(p + 'aphone'); }
      t.disabled = true;
      api('greeter', b).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); return; }
        [S.items, S.list, S.finItems || []].forEach(function (L) { L.forEach(function (y) { if (y.ref === ref) { y.greeters = r.desk; if (r.finance) y.finance = r.finance; } }); });
        S.grL = null; if (b.greeter === 'new') S.gr = null;
        S.grSent = r.wa ? { ref: ref, wa: r.wa, text: r.text, mailed: r.mailed } : null; S.grOpen = '';
        if (S.tab === 'today') loadBoard(true);
        openDrawer(ref); var k = document.getElementById('gr-block'); if (k) k.scrollIntoView({ block: 'center' });
        toast({ send: 'Mission enregistrée. Envoyez-la sur WhatsApp.', confirm: 'Greeter confirmé.', cancel: 'Mission retirée.', again: 'Message prêt.' }[a]);
      });
      return true;
    }
    return false;
  }
  document.addEventListener('change', function (e) { var k = e.target.getAttribute && e.target.getAttribute('data-grpick'); if (!k) return; var o = e.target.options[e.target.selectedIndex], r = document.getElementById('gm-' + k + '-rate'); if (r && o.getAttribute('data-rate')) r.value = o.getAttribute('data-rate'); var n = document.querySelector('[data-grnew="' + k + '"]'); if (n) { n.style.display = o.value === 'new' ? '' : 'none'; if (o.value === 'new') n.querySelector('input').focus(); } });

  // Trouver un chauffeur : en service (automatique), partenaires WhatsApp.
  function findBlock(x) {
    if (x.dispatch || !CAN.dispatch || ['rejected', 'expired', 'closed'].indexOf(x.status) >= 0) return '';
    var a = x.auto, o = x.open, h = '<h3>Trouver un chauffeur</h3><div class="fcpc-find">';
    if (x.prefDriver) h += '<p class="fcpc-note" style="margin:0 0 8px">★ Chauffeur préféré du client : <b>' + esc(x.prefDriver.name) + '</b>. Il est sollicité en premier, jusqu’à 7 jours avant la course.</p>';
    if (a && a.state === 'pref_wait') h += '<p class="fcpc-note" style="margin:0 0 8px">Le chauffeur préféré n’a pas pris la course. La recherche générale démarrera 24 h avant.</p>';
    if (o && o.state === 'claimed' && o.claim) {
      var c = o.claim;
      h += '<div class="fcpc-claim"><b>' + esc(c.name) + '</b> veut prendre la course<span>' + esc([c.phone, c.email, c.company, c.vehicle + ' ' + c.plate].filter(Boolean).join(' · ')) + '</span>' +
        '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-claim="1" data-ref="' + esc(x.ref) + '">Confirmer ce chauffeur</button><button class="fcpc-btn sm" data-claim="0" data-ref="' + esc(x.ref) + '">Refuser et rouvrir</button></div>' +
        '<small>En confirmant : il est ajouté à vos chauffeurs, reçoit son bon de mission par e-mail, et WhatsApp s’ouvre avec son lien d’application (documents, RIB).</small></div>';
    }
    if (a && a.state === 'offering') {
      var dn = a.offer ? ((S.drivers.filter(function (d) { return d.id === a.offer.driver; })[0] || {}).name || 'un chauffeur') : '';
      h += '<p class="fcpc-note" style="margin:0 0 8px"><b>Recherche en cours · tentative ' + a.attempt + '/' + a.max + '</b>' + (a.offer ? ' · proposée à ' + esc(dn) + (a.offer.pref ? ' (chauffeur préféré)' : '') + ', ' + (a.offer.left > 120 ? Math.ceil(a.offer.left / 60) + ' min' : a.offer.left + ' s') + ' pour répondre' : ' · en attente d’un chauffeur en service') + '</p>';
    } else if (a && a.state === 'failed') {
      h += '<p class="fcpc-note" style="margin:0 0 8px;color:#8c2f2f"><b>Aucun chauffeur après ' + a.max + ' tentatives.</b> Affectez vous-même, partagez sur WhatsApp ou relancez.</p>';
    }
    h += '<div class="fcpc-acts">' + (a && a.state === 'offering' ? '<button class="fcpc-btn sm" data-auto="0" data-ref="' + esc(x.ref) + '">Arrêter la recherche</button>' : '<button class="fcpc-btn sm pri" data-auto="1" data-ref="' + esc(x.ref) + '">' + (a && a.state === 'failed' ? 'Relancer la recherche' : 'Solliciter les chauffeurs en service') + '</button>') +
      (!(o && o.state === 'claimed') ? '<button class="fcpc-btn sm gold" data-share="' + esc(x.ref) + '">Partager sur WhatsApp</button><button class="fcpc-btn sm" data-sharetext="' + esc(x.ref) + '">Copier le lien de la course</button>' : '') + '</div>';
    if (CAN.manage || CAN.finance) {
      var cb = x.finance && x.finance.bonus > 0 ? x.finance.bonus : 0;
      h += '<div class="fcpc-acts" style="margin-top:6px"><span class="fcpc-note" style="margin:0 6px 0 0">Inciter les chauffeurs' + (cb ? ' (prime actuelle ' + eur(cb) + ')' : '') + ' :</span>' +
        [10, 20, 30].map(function (n) { return '<button class="fcpc-btn sm" data-prime="' + (cb + n) + '" data-ref="' + esc(x.ref) + '">+' + n + ' € de prime</button>'; }).join('') +
        (cb ? '<button class="fcpc-btn sm" data-prime="0" data-ref="' + esc(x.ref) + '">Retirer la prime</button>' : '') + '</div>';
    }
    var log = [].concat(a ? a.log : [], o ? o.log : []);
    if (log.length) h += '<div class="fcpc-athist" style="margin-top:8px">' + log.map(function (l) { return '<div><span>' + esc(l.at) + '</span> ' + esc(l.txt) + '</div>'; }).join('') + '</div>';
    return h + '<p class="fcpc-note" style="margin:8px 0 0">Automatique pour les courses des 24 h à venir : proposée au chauffeur en service le plus proche, 2 minutes pour accepter, 5 tentatives.</p></div>';
  }
  function findClick(t) {
    var a, ref = t.getAttribute('data-ref');
    var after = function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); return; } if (r.item) replaceItem(r.item); openDrawer(ref || r.item.ref); if (S.tab === 'today' || S.tab === 'week') loadBoard(true); };
    if ((a = t.getAttribute('data-auto'))) { t.disabled = true; api('autodispatch', { ref: ref, start: a === '1' }).then(function (r) { after(r); if (r.ok) toast(a === '1' ? 'Recherche lancée auprès des chauffeurs en service.' : 'Recherche arrêtée.'); }); return true; }
    if ((a = t.getAttribute('data-share'))) {
      var win = window.open('', '_blank');
      api('share', { ref: a }).then(function (r) { if (!r.ok) { if (win) win.close(); toast(r.message || 'Partage impossible.'); return; } if (win) win.location = r.wa; else location.href = r.wa; toast('Choisissez le groupe WhatsApp : le message est prêt.'); });
      return true;
    }
    // Même message que le partage WhatsApp, affiché pour être copié (Safari n'autorise la copie qu'au toucher).
    if ((a = t.getAttribute('data-sharetext'))) {
      t.disabled = true;
      api('share', { ref: a }).then(function (r) {
        t.disabled = false;
        if (!r.ok) { toast(r.message || 'Lien indisponible.'); return; }
        var host = t.parentNode, old = host.parentNode.querySelector('.fcpc-sharebox'); if (old) old.remove();
        var b = document.createElement('div'); b.className = 'fcpc-sharebox'; b.style.cssText = 'margin-top:10px;display:grid;gap:8px';
        b.innerHTML = '<textarea readonly rows="9" aria-label="Message à envoyer aux chauffeurs" style="width:100%;box-sizing:border-box;font:inherit;font-size:14px;padding:10px;user-select:text;-webkit-user-select:text">' + esc(r.text) + '</textarea>' +
          '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-copied="Message copié : collez-le dans WhatsApp." data-copy="' + esc(r.text) + '">Copier le message</button><button class="fcpc-btn sm" data-copied="Lien de la course copié." data-copy="' + esc(r.link) + '">Copier le lien seul</button><a class="fcpc-btn sm gold" href="' + esc(r.wa) + '" target="_blank" rel="noopener">Ouvrir WhatsApp</a></div>';
        host.parentNode.insertBefore(b, host.nextSibling);
      });
      return true;
    }
    if ((a = t.getAttribute('data-claim'))) {
      if (a === '1' && !confirm('Confirmer ce chauffeur pour la course ? Il recevra son bon de mission.')) return true;
      var w2 = window.open('', '_blank'); t.disabled = true;
      api('claim', { ref: ref, accept: a === '1' }).then(function (r) { t.disabled = false; if (!r.ok) { if (w2) w2.close(); toast(r.message || 'Action impossible.'); return; } if (r.wa) { if (w2) w2.location = r.wa; } else if (w2) w2.close(); toast(a === '1' ? 'Chauffeur confirmé. Envoyez-lui le message WhatsApp ouvert.' : 'Course rouverte.'); loadBoard(true); setTimeout(function () { openDrawer(ref); }, 600); });
      return true;
    }
    if ((a = t.getAttribute('data-prime')) !== null && t.hasAttribute('data-prime')) {
      t.disabled = true;
      api('finance/course', { ref: ref, bonus: a === '0' ? '' : a, relaunch: a !== '0' }).then(function (r) { after(r); if (r.ok) toast(a === '0' ? 'Prime retirée.' : 'Prime de ' + a + ' € ajoutée : la recherche est relancée, les chauffeurs voient le nouveau montant.'); });
      return true;
    }
    if (csClick(t)) return true;
    if (collectClick(t)) return true;
    if ((a = t.getAttribute('data-lost'))) { t.disabled = true; api('lost', { ref: a, step: t.getAttribute('data-step') }).then(function (r) { t.disabled = false; toast(r.ok ? 'C’est noté : le client est prévenu.' : (r.message || 'Action impossible.')); if (r.ok) { if (S.tab === 'concierge') loadConcierge(true); else if (S.tab === 'list') loadList(); else loadBoard(true); } }); return true; }
    if ((a = t.getAttribute('data-extra'))) {
      var st = t.getAttribute('data-step'), v = function (id) { var e = document.getElementById(id); return e ? e.value : ''; };
      if (st === 'waive' && !window.confirm('Ne rien facturer au client pour ce dépassement ?')) return true;
      t.disabled = true;
      api('extra', { ref: a, step: st, km_start: v('fx-ks'), km_end: v('fx-ke'), amount: v('fx-amt'), pay: v('fx-pay') }).then(function (r) {
        t.disabled = false;
        toast(r.ok ? (st === 'send' ? 'Supplément envoyé : le client reçoit le détail et le lien de paiement.' : st === 'waive' ? 'C’est noté : rien n’est facturé.' : 'Calcul enregistré.') : (r.message || 'Action impossible.'));
        if (r.ok) { if (S.tab === 'list') loadList(); else loadBoard(true); }
      });
      return true;
    }
    if ((a = t.getAttribute('data-bon'))) { t.disabled = true; api('mission-order', { ref: a }).then(function (r) { t.disabled = false; toast(r.ok ? 'Bon de mission renvoyé au chauffeur.' : (r.message || 'Envoi impossible.')); }); return true; }
    return false;
  }
  function replaceItem(it) {
    [S.items, S.list, S.finItems || []].forEach(function (arr) { for (var i = 0; i < arr.length; i++) if (arr[i].ref === it.ref) arr[i] = it; });
  }

  // ---------- Shell ----------
  function shell() {
    var tabs = [['today', 'Aujourd’hui'], ['week', 'Planning'], ['map', 'Carte'], ['list', 'Réservations'], ['devis', 'Devis'], ['concierge', 'Conciergerie'], ['drivers', 'Chauffeurs'], ['clients', 'Clients'], ['partners', 'Partenaires'], ['classeur', 'Classeur'], ['finance', 'Finances'], ['selfbill', 'Récapitulatifs'], ['pay', 'Paiements'], ['releves', 'Relevés']];
    tabs = tabs.filter(function (t) { return allowed(t[0]); });
    if (CAN.manage) { tabs.push(['team', 'Équipe']); tabs.push(['dest', 'Destinations']); tabs.push(['visi', 'Visibilité']); tabs.push(['atelier', 'Atelier']); }
    root.innerHTML = '<div class="fcpc-top"><div class="fcpc-brand">French Class Prestige<small>Console de la Maison</small></div>' +
      '<nav class="fcpc-tabs">' + tabs.map(function (t) { return '<button data-tab="' + t[0] + '"' + (S.tab === t[0] ? ' class="on"' : '') + '>' + t[1] + (t[0] === 'today' ? '<span class="n" id="fcpc-todo" hidden></span>' : '') + '</button>'; }).join('') + '</nav>' +
      (CAN.create ? '<button class="fcpc-btn gold" data-act="new">+ Nouvelle course</button>' : '') +
      '<span class="fcpc-me">' + esc(C.user || '') + '<small>' + esc(C.role || '') + '</small></span>' +
      (C.front ? '' : '<button class="fcpc-tool" data-act="full">Plein écran</button>') + (C.logout ? '<a class="fcpc-tool" href="' + esc(C.logout) + '">Se déconnecter</a>' : '') + '</div>' +
      '<div class="fcpc-gbar"><div class="fcpc-gsearch"><input type="search" id="fcpc-gq" placeholder="Rechercher : client, société, référence, adresse, chauffeur, plaque…" autocomplete="off" aria-label="Recherche"><kbd>⌘K</kbd><div class="fcpc-gres" id="fcpc-gres" hidden></div></div></div><div class="fcpc-main" id="fcpc-main"></div><aside class="fcpc-drawer" id="fcpc-drawer"></aside>';
    try { if (localStorage.getItem('fcpcFull') === '1') document.body.classList.add('fcpc-full'); } catch (e) {}
  }

  // Retour sur l'onglet du navigateur : mise à jour immédiate, sans attendre le prochain cycle.

  /* Suivi instantané : un signal temps réel (sans aucune donnée) déclenche une relecture immédiate.
     Si la connexion temps réel tombe, la mise à jour régulière prend le relais, et la connexion se rétablit seule. */
  var RT = { on: false };
  function rtConnect(cfg, onPing) {
    if (!cfg || !cfg.url || !cfg.ch || !window.WebSocket || RT.cfg) return;
    RT.cfg = cfg;
    var ws = null, hb = null, n = 0, retry = 1000, t = null, last = 0, wait = null;
    var ping = function () { var now = Date.now(), gap = now - last; clearTimeout(t); t = setTimeout(function () { last = Date.now(); onPing(); }, gap > 1500 ? 250 : 1500 - gap); };
    var later = function () { RT.on = false; clearTimeout(wait); wait = setTimeout(open, retry); retry = Math.min(retry * 2, 60000); };
    function open() {
      if (ws && ws.readyState < 2) return;
      try { ws = new WebSocket(cfg.url); } catch (e) { later(); return; }
      ws.onopen = function () {
        retry = 1000; RT.on = true;
        ws.send(JSON.stringify({ topic: 'realtime:' + cfg.ch, event: 'phx_join', payload: { config: { broadcast: { self: false, ack: false }, presence: { key: '' }, postgres_changes: [], private: false } }, ref: String(++n), join_ref: String(n) }));
        clearInterval(hb); hb = setInterval(function () { if (ws && ws.readyState === 1) ws.send(JSON.stringify({ topic: 'phoenix', event: 'heartbeat', payload: {}, ref: String(++n) })); }, 25000);
      };
      ws.onmessage = function (m) { var d; try { d = JSON.parse(m.data); } catch (e) { return; } if (d && d.event === 'broadcast' && d.payload && d.payload.event === 'refresh') ping(); };
      ws.onclose = function () { clearInterval(hb); later(); };
      ws.onerror = function () { try { ws.close(); } catch (e) {} };
    }
    document.addEventListener('visibilitychange', function () { if (!document.hidden && (!ws || ws.readyState > 1)) { retry = 1000; open(); } });
    open();
  }
  function liveRefresh() { if (document.hidden) return; if (S.tab === 'today' || S.tab === 'week') loadBoard(true); else if (S.tab === 'map') { S.mapSilent = true; loadMap(); } else if (S.tab === 'concierge') loadConcierge(true); }
  document.addEventListener('visibilitychange', liveRefresh);
  rtConnect(C.live, liveRefresh);
  function allowed(tab) { if (CAN.manage) return true; if (tab === 'team' || tab === 'atelier' || tab === 'dest' || tab === 'visi') return false; return CAN.tabs ? CAN.tabs.indexOf(tab) >= 0 : ['finance', 'selfbill', 'pay', 'releves', 'devis'].indexOf(tab) < 0; }
  function go(tab) {
    if (!allowed(tab)) { main().innerHTML = '<div class="fcpc-empty">Cet onglet ne vous est pas ouvert. Demandez au gérant s’il vous est utile.</div>'; return; }
    S.tab = tab;
    root.querySelectorAll('.fcpc-tabs button').forEach(function (b) { b.classList.toggle('on', b.getAttribute('data-tab') === tab); });
    clearInterval(S.timer);
    var m = main();
    m.innerHTML = '<div class="fcpc-loading">Chargement…</div>';
    S.mapObj = null; S.mapSilent = false;
    // Suivi en direct : les étapes du chauffeur (en route, sur place, à bord, terminée) apparaissent en quelques secondes.
    if (tab === 'today' || tab === 'week') { loadBoard(); S.timer = setInterval(function () { if (!document.hidden) loadBoard(true); }, tab === 'today' ? 15000 : 30000); }
    else if (tab === 'map') { loadMap(); S.timer = setInterval(function () { if (!document.hidden) { S.mapSilent = true; loadMap(); } }, 15000); }
    else if (tab === 'list') loadList();
    else if (tab === 'concierge') loadConcierge();
    else if (tab === 'drivers') loadDrivers();
    else if (tab === 'pay') loadPay();
    else if (tab === 'finance') loadFinance();
    else if (tab === 'releves') loadStatements();
    else if (tab === 'devis') { QT.cur = null; QT.edit = null; QT.sent = null; loadQuotes(); }
    else if (tab === 'selfbill') loadRecaps(); // l'onglet garde son identifiant : les droits d'équipe déjà donnés restent valables
    else if (tab === 'team') loadTeam();
    else if (tab === 'atelier') loadAtelier();
    else if (tab === 'dest') loadDest();
    else if (tab === 'visi') loadVisibility();
    else if (tab === 'clients') loadClients();
    else if (tab === 'partners') loadPartners();
    else if (tab === 'classeur') loadClasseur();
  }
  function main() { return document.getElementById('fcpc-main'); }

  // ---------- Équipe (gérant) : membres, droits case par case, rôles ----------
  function loadTeam() {
    api('team').then(function (r) { if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">Équipe indisponible.</div>'; return; } S.team = r; renderTeam(); });
  }
  function permBoxes(prefix, perms, cat) {
    var groups = {}; cat.forEach(function (p) { (groups[p.group] = groups[p.group] || []).push(p); });
    return Object.keys(groups).map(function (g) {
      return '<div class="fcpc-pg"><span class="fcpc-pgt">' + (g === 'Voir' ? 'Onglets visibles' : 'Ce que la personne peut faire') + '</span>' + groups[g].map(function (p) {
        return '<label class="fcpc-ck"><input type="checkbox" data-' + prefix + '="' + esc(p.cap) + '"' + (perms.indexOf(p.cap) >= 0 ? ' checked' : '') + '> ' + esc(p.label) + '</label>';
      }).join('') + '</div>';
    }).join('');
  }
  function renderTeam() {
    var r = S.team || { team: [], profiles: [], catalog: [] }, view = S.teamView || 'members';
    var h = '<div class="fcpc-head"><div><h2>Équipe</h2><div class="fcpc-sub">Chacun se connecte sur <b>' + esc(r.url || '/console/') + '</b> avec son e-mail (lien ou code, sans mot de passe) et ne voit jamais WordPress. Vous décidez de ce que chacun voit et peut faire.</div></div>' +
      '<div class="fcpc-nav"><div class="fcpc-seg"><button data-teamview="members" class="' + (view === 'members' ? 'on' : '') + '">Membres</button><button data-teamview="roles" class="' + (view === 'roles' ? 'on' : '') + '">Rôles</button></div></div></div>';
    if (view === 'roles') {
      var P = S.profDraft || (S.profDraft = JSON.parse(JSON.stringify(r.profiles || [])));
      h += '<p class="fcpc-note" style="margin-top:0">Un rôle est un ensemble de droits (par exemple Comptabilité, Accueil hôtels, Dispatch de nuit). Modifier un rôle met à jour toutes les personnes qui l’ont.</p><div class="fcpc-roles">';
      P.forEach(function (p, i) {
        var n = (r.team || []).filter(function (m) { return m.profile === p.id; }).length;
        h += '<div class="fcpc-role"><div class="fcpc-roleh"><input class="fcpc-rname" data-rname="' + i + '" value="' + esc(p.name) + '" maxlength="40" aria-label="Nom du rôle"><span class="fcpc-tag">' + n + ' personne' + (n > 1 ? 's' : '') + '</span>' +
          '<button class="fcpc-btn sm" data-rdel="' + i + '"' + (n ? ' title="Les personnes concernées gardent leurs droits, en Personnalisé"' : '') + '>Supprimer</button></div>' + permBoxes('rperm-' + i, p.perms, r.catalog) + '</div>';
      });
      h += '</div><div style="display:flex;gap:10px;margin-top:16px"><button class="fcpc-btn" data-act="role-add">+ Nouveau rôle</button><button class="fcpc-btn gold" data-act="roles-save">Enregistrer les rôles</button>' +
        (S.profDirty ? '<span class="fcpc-note" style="margin:8px 0 0">Modifications non enregistrées</span>' : '') + '</div>';
      main().innerHTML = h; return;
    }
    var opts = (r.profiles || []).map(function (p) { return '<option value="' + esc(p.id) + '">' + esc(p.name) + '</option>'; }).join('');
    h += '<div style="background:#fff;border:1px solid var(--line);padding:18px 20px;margin-bottom:18px"><div style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end">' +
      '<div style="flex:1 1 180px">' + field('tm-name', 'Nom') + '</div><div style="flex:1 1 220px">' + field('tm-email', 'E-mail', 'email') + '</div><div style="flex:1 1 200px">' +
      '<label class="fcpc-f"><span>Rôle</span><select id="tm-role">' + opts + '</select></label></div>' +
      '<button class="fcpc-btn gold" style="margin-bottom:10px" data-act="team-add">Ajouter et envoyer l’accès</button></div><p class="fcpc-note" style="margin:0">Vous pourrez ensuite ajuster ses droits case par case.</p></div>';
    if (!r.team.length) { h += '<div class="fcpc-loading">Aucun membre pour l’instant. Ajoutez votre première personne ci-dessus.</div>'; main().innerHTML = h; return; }
    h += '<div class="fcpc-members">' + r.team.map(function (m) {
      var open = S.teamOpen === m.id;
      var sel = '<select data-mprof="' + m.id + '">' + (r.profiles || []).map(function (p) { return '<option value="' + esc(p.id) + '"' + (p.id === m.profile ? ' selected' : '') + '>' + esc(p.name) + '</option>'; }).join('') + '<option value="custom"' + (m.profile === 'custom' || !(r.profiles || []).some(function (p) { return p.id === m.profile; }) ? ' selected' : '') + '>Personnalisé</option></select>';
      var visible = (r.catalog || []).filter(function (p) { return p.group === 'Voir' && m.perms.indexOf(p.cap) >= 0; }).map(function (p) { return p.label; });
      return '<div class="fcpc-member' + (open ? ' open' : '') + '"><div class="fcpc-mrow"><div class="fcpc-mwho"><b>' + esc(m.name) + '</b><span>' + esc(m.email) + ' · ' + esc(m.last ? 'vu le ' + m.last : 'jamais connecté') + '</span></div>' +
        '<div class="fcpc-mrole">' + sel + '<span class="fcpc-note" style="margin:4px 0 0">' + esc(visible.length ? 'Voit : ' + visible.join(', ') : 'Ne voit aucun onglet') + '</span></div>' +
        '<div style="white-space:nowrap;display:flex;gap:6px"><button class="fcpc-btn sm" data-mopen="' + m.id + '">' + (open ? 'Fermer' : 'Droits') + '</button><button class="fcpc-btn sm" data-team-link="' + m.id + '">Renvoyer l’accès</button><button class="fcpc-btn sm" data-team-del="' + m.id + '" data-name="' + esc(m.name) + '">Retirer</button></div></div>' +
        (open ? '<div class="fcpc-mperms">' + permBoxes('mperm-' + m.id, m.perms, r.catalog) + '<div style="display:flex;gap:10px;align-items:center"><button class="fcpc-btn gold sm" data-msave="' + m.id + '">Enregistrer ses droits</button><span class="fcpc-note" style="margin:0">Ses droits deviennent « Personnalisé ». Prise d’effet à son prochain chargement de la Console.</span></div></div>' : '') + '</div>';
    }).join('') + '</div>';
    main().innerHTML = h;
  }
  function readRoles() {
    (S.profDraft || []).forEach(function (p, i) {
      var n = main().querySelector('[data-rname="' + i + '"]'); if (n) p.name = n.value;
      var boxes = main().querySelectorAll('[data-rperm-' + i + ']');
      if (boxes.length) p.perms = [].filter.call(boxes, function (b) { return b.checked; }).map(function (b) { return b.getAttribute('data-rperm-' + i); });
    });
  }
  function teamAdd(t) {
    var v = function (id) { return (document.getElementById(id).value || '').trim(); };
    var b = { name: v('tm-name'), email: v('tm-email'), profile: v('tm-role') };
    if (b.name.length < 2 || !/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(b.email)) { toast('Indiquez le nom et une adresse e-mail valide.'); return; }
    t.disabled = true;
    api('team', b).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Ajout impossible.'); return; } S.team = r; renderTeam(); toast(r.sent ? 'Accès envoyé à ' + b.email + '.' : 'Membre ajouté, mais l’e-mail n’est pas parti : utilisez « Renvoyer l’accès ».'); });
  }
  function teamClick(t) {
    var a;
    if ((a = t.getAttribute('data-teamview'))) { if (a === 'roles') { S.profDraft = null; S.profDirty = false; } S.teamView = a; renderTeam(); return true; }
    if ((a = t.getAttribute('data-mopen'))) { S.teamOpen = S.teamOpen === +a ? null : +a; renderTeam(); return true; }
    if ((a = t.getAttribute('data-msave'))) {
      var perms = [].filter.call(main().querySelectorAll('[data-mperm-' + a + ']'), function (b) { return b.checked; }).map(function (b) { return b.getAttribute('data-mperm-' + a); });
      t.disabled = true;
      api('team/perms', { id: +a, perms: perms }).then(function (r) { if (!r.ok) { t.disabled = false; toast(r.message || 'Enregistrement impossible.'); return; } S.team = r; S.teamOpen = null; renderTeam(); toast('Droits enregistrés.'); });
      return true;
    }
    if ((a = t.getAttribute('data-rdel')) !== null) { readRoles(); S.profDraft.splice(+a, 1); S.profDirty = true; renderTeam(); return true; }
    if (t.getAttribute('data-act') === 'role-add') { readRoles(); S.profDraft.push({ id: '', name: 'Nouveau rôle', perms: ['fcp_view_today', 'fcp_view_planning'] }); S.profDirty = true; renderTeam(); var ins = main().querySelectorAll('.fcpc-rname'); if (ins.length) { ins[ins.length - 1].focus(); ins[ins.length - 1].select(); } return true; }
    if (t.getAttribute('data-act') === 'roles-save') {
      readRoles(); t.disabled = true;
      api('team/profiles', { profiles: S.profDraft }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.team = r; S.profDraft = null; S.profDirty = false; renderTeam(); toast('Rôles enregistrés.'); });
      return true;
    }
    return false;
  }

  // ---------- Clients : comptes créés par l'équipe ----------
  function loadClients(q) {
    if (S.clView === 'acc') { loadAccounts(); return; }
    // Toute la clientèle est chargée une fois : recherche, filtres et tris se font sur place, sans attendre.
    if (!S.clViews) api('clients/views').then(function (r) { S.clViews = (r && r.views) || []; if (S.tab === 'clients' && S.clView !== 'acc') renderClients(); });
    api('clients').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Clients indisponibles.') + '</div>'; return; }
      setClients(r); renderClients();
    });
  }
  /* ---------- Comptes entreprise et partenaires : membres, rôles, assistantes de direction ---------- */
  function clViewSwitch() {
    if (S.tab === 'partners') return '<div style="margin-bottom:14px"><button class="fcpc-btn sm" data-pback="1">‹ Suivi des partenaires</button></div>';
    return '<div class="fcpc-seg" style="margin-bottom:14px">' + [['people', 'Particuliers et contacts'], ['acc', 'Comptes entreprise et partenaires']].map(function (x) { return '<button class="fcpc-btn sm' + ((S.clView || 'people') === x[0] ? ' gold' : '') + '" data-clview="' + x[0] + '">' + x[1] + '</button>'; }).join(' ') + '</div>';
  }
  function loadAccounts() {
    api('accounts').then(function (r) {
      if (!r.ok) { main().innerHTML = clViewSwitch() + '<div class="fcpc-empty">' + esc(r.message || 'Comptes indisponibles.') + '</div>'; return; }
      if (S.tab === 'partners') r.items = r.items.filter(function (o) { return o.kind === 'partner'; });
      S.acc = r; renderAccounts();
    });
  }
  /* ---------- Marque blanche et programmes (événements, services dédiés) ---------- */
  function orgOf(id) { return ((S.acc && S.acc.items) || []).filter(function (o) { return o.id === id; })[0] || { name: '', members: [] }; }
  function loadProgs(org) { S.pg = { view: 'list', org: org }; api('programs?org=' + encodeURIComponent(org)).then(function (r) { if (!r.ok) { toast(r.message || 'Indisponible.'); return; } S.pg.data = r; renderPg(); }); }
  function loadProg(id) { S.pg = { view: 'one', id: id, org: (S.pg && S.pg.org) || '' }; api('program?id=' + encodeURIComponent(id)).then(function (r) { if (!r.ok) { toast(r.message || 'Indisponible.'); return; } S.pg.data = r; S.pg.org = r.program.org; renderPg(); }); }
  var ST_PG = { planned: ['En préparation', ''], assigned: ['Chauffeur confirmé', 'g'], en_route: ['En route', 'warn'], on_site: ['Sur place', 'warn'], standby: ['À disposition', 'warn'], on_board: ['À bord', 'ok'], done: ['Terminée', 'ok'] };
  function brandPreview(b) { return '<div style="display:inline-flex;align-items:center;gap:14px;padding:14px 20px;border-radius:10px;background:' + esc(b.primary) + ';color:#fff;min-width:260px">' + (b.logo ? '<img src="' + esc(b.logo) + '" alt="" style="max-height:38px;max-width:140px;object-fit:contain">' : '<span style="font-family:Georgia,serif;font-size:20px">' + esc(b.name || 'Nom affiché') + '</span>') + '<span style="margin-left:auto;padding:4px 10px;border-radius:14px;background:' + esc(b.accent) + ';color:#111;font-size:11px">Statut</span></div>'; }
  /* Aperçu en direct de la marque blanche : écran de l'application et pancarte d'accueil avec un nom d'essai. */
  function brPrev() {
    var box = document.getElementById('br-prev'), D = S.brDraft; if (!box || !D) return;
    var v = function (k) { var el = document.getElementById(k); return el ? el.value.trim() : ''; };
    var b = { name: v('br-name') || D.fallback, logo: D.logo, primary: v('br-primary') || D.primary, accent: v('br-accent') || D.accent }, sc = (+v('br-scale') || 100) / 100;
    var sv = document.getElementById('br-scale-v'); if (sv) sv.textContent = Math.round(sc * 100) + ' %';
    var lines = (v('br-test') || 'M. Jean DUPONT').split(/\s*\/\s*/).filter(Boolean).slice(0, 2), longest = Math.max.apply(null, lines.map(function (l) { return l.length; }).concat([4]));
    var top = b.logo ? '<img src="' + esc(b.logo) + '" alt="" style="max-height:' + (16 * sc) + 'cqw;max-width:' + Math.min(80, 50 * sc) + 'cqw;object-fit:contain">' : '<span style="font:400 6cqw Georgia,serif;color:' + esc(b.primary) + '">' + esc(b.name) + '</span>';
    var sign = '<div style="width:420px;aspect-ratio:1.4142;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4cqw;container-type:inline-size;border:1px solid #ddd;border-top:1.4cqw solid ' + esc(b.primary) + ';background:#fff;box-shadow:0 6px 18px rgba(0,0,0,.08)">' + top +
      '<div style="width:22cqw;height:.5cqw;background:' + esc(b.accent) + '"></div><div style="display:flex;flex-direction:column;align-items:center;color:' + esc(b.primary) + ';font:700 ' + Math.min(lines.length > 1 ? 9 : 11, 118 / longest) + 'cqw/1.08 Georgia,serif;text-align:center">' + lines.map(function (l) { return '<span style="white-space:nowrap">' + esc(l) + '</span>'; }).join('') + '</div></div>';
    var phone = '<div style="width:190px;border-radius:22px;overflow:hidden;border:6px solid #111;background:#F6F1E7;box-shadow:0 6px 18px rgba(0,0,0,.12)"><div style="background:' + esc(b.primary) + ';color:#fff;padding:22px 14px 30px">' + (b.logo ? '<img src="' + esc(b.logo) + '" alt="" style="max-height:' + Math.round(28 * sc) + 'px;max-width:' + Math.round(130 * Math.min(sc, 1.25)) + 'px;object-fit:contain;display:block">' : '<span style="font-size:10px;letter-spacing:2px;text-transform:uppercase;color:' + esc(b.accent) + '">' + esc(b.name) + '</span>') +
      '<div style="font:400 22px/1.1 Georgia,serif;margin-top:10px">Bonjour,<br><em style="color:' + esc(b.accent) + '">Jean.</em></div></div><div style="margin:-16px 10px 10px;background:#fff;border-radius:6px;padding:10px;font-size:10px;color:#333"><div style="letter-spacing:1px;text-transform:uppercase;font-size:8px">Votre prochain trajet</div><div style="font:15px Georgia,serif;margin:6px 0">Aéroport CDG</div><div style="background:' + esc(b.primary) + ';color:#fff;text-align:center;padding:6px;border-radius:3px;font-size:8px;letter-spacing:1px">ÉCRIRE À MON CHAUFFEUR</div></div>' +
      '<div style="display:flex;justify-content:space-around;padding:6px 0 8px;background:#fff;font-size:7px;color:' + esc(b.primary) + '"><span>MON VOYAGE</span><span>TRAJETS</span><span>PROFIL</span></div></div>';
    box.innerHTML = '<div><div class="fcpc-note" style="margin:0 0 6px">Application</div>' + phone + '</div><div><div class="fcpc-note" style="margin:0 0 6px">Pancarte du chauffeur (écran, tablette, PDF)</div>' + sign + '</div>';
  }
  /* Capture d'écran d'un logo : on retire le fond uni qui l'entoure (depuis les bords, sans toucher l'intérieur)
     et on recadre au plus près, pour que le logo prenne toute sa place. Image réduite à 1200 px au plus. */
  function trimLogo(dataUrl, done) {
    var img = new Image();
    img.onload = function () {
      var k = Math.min(1, 1200 / Math.max(img.width, img.height)), W = Math.max(1, Math.round(img.width * k)), H = Math.max(1, Math.round(img.height * k));
      var c = document.createElement('canvas'); c.width = W; c.height = H; var x = c.getContext('2d'); x.drawImage(img, 0, 0, W, H);
      var d = x.getImageData(0, 0, W, H), p = d.data, votes = {}, edge = [], i, best = '', n = 0;
      for (i = 0; i < W; i += Math.max(1, W / 60 | 0)) edge.push(i, (H - 1) * W + i);
      for (i = 0; i < H; i += Math.max(1, H / 60 | 0)) edge.push(i * W, i * W + W - 1);
      var keyOf = function (j) { return p[j * 4 + 3] < 30 ? 'T' : (p[j * 4] >> 4) + '-' + (p[j * 4 + 1] >> 4) + '-' + (p[j * 4 + 2] >> 4); };
      edge.forEach(function (j) { var kk = keyOf(j); votes[kk] = (votes[kk] || 0) + 1; if (votes[kk] > n) { n = votes[kk]; best = kk; } });
      if (n < edge.length * 0.5) { done(c.toDataURL('image/png'), false); return; }
      var bg = [0, 0, 0], m = 0;
      edge.forEach(function (j) { if (keyOf(j) === best && best !== 'T') { bg[0] += p[j * 4]; bg[1] += p[j * 4 + 1]; bg[2] += p[j * 4 + 2]; m++; } });
      if (m) bg = bg.map(function (v) { return v / m; });
      var isBg = function (j) { return p[j * 4 + 3] < 30 || (best !== 'T' && Math.abs(p[j * 4] - bg[0]) + Math.abs(p[j * 4 + 1] - bg[1]) + Math.abs(p[j * 4 + 2] - bg[2]) < 42); };
      var seen = new Uint8Array(W * H), st = [];
      for (i = 0; i < W; i++) st.push(i, (H - 1) * W + i);
      for (i = 0; i < H; i++) st.push(i * W, i * W + W - 1);
      while (st.length) { var j = st.pop(); if (seen[j]) continue; seen[j] = 1; if (!isBg(j)) continue; p[j * 4 + 3] = 0; var xx = j % W, yy = (j / W) | 0; if (xx > 0) st.push(j - 1); if (xx < W - 1) st.push(j + 1); if (yy > 0) st.push(j - W); if (yy < H - 1) st.push(j + W); }
      var x0 = W, y0 = H, x1 = -1, y1 = -1;
      for (var yy2 = 0; yy2 < H; yy2++) for (var xx2 = 0; xx2 < W; xx2++) if (p[(yy2 * W + xx2) * 4 + 3] > 20) { if (xx2 < x0) x0 = xx2; if (xx2 > x1) x1 = xx2; if (yy2 < y0) y0 = yy2; if (yy2 > y1) y1 = yy2; }
      if (x1 < 0) { done(dataUrl, false); return; }
      x.putImageData(d, 0, 0);
      var pad = Math.round(Math.max(x1 - x0, y1 - y0) * 0.03); x0 = Math.max(0, x0 - pad); y0 = Math.max(0, y0 - pad); x1 = Math.min(W - 1, x1 + pad); y1 = Math.min(H - 1, y1 + pad);
      var o = document.createElement('canvas'); o.width = x1 - x0 + 1; o.height = y1 - y0 + 1; o.getContext('2d').drawImage(c, x0, y0, o.width, o.height, 0, 0, o.width, o.height);
      done(o.toDataURL('image/png'), true);
    };
    img.onerror = function () { done(dataUrl, false); };
    img.src = dataUrl;
  }
  function leadRow(l) { return '<div class="fcpc-grid" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr))">' + [['name', 'Prénom', 'Claire'], ['role', 'Rôle (facultatif)', 'Accueil à l’hôtel'], ['phone', 'WhatsApp (avec l’indicatif)', '+33 6 12 34 56 78']].map(function (x) { return '<label class="fcpc-f"><span>' + x[1] + '</span><input data-l="' + x[0] + '" placeholder="' + x[2] + '" value="' + esc(l[x[0]] || '') + '"></label>'; }).join('') + '</div>'; }
  function saveBackups(ids) { var id = S.pg.id; api('programs', { action: 'update', id: id, backups: ids }).then(function (r) { toast(r.ok ? 'Réserve enregistrée.' : (r.message || 'Enregistrement impossible.')); loadProg(id); }); }
  /* Un chauffeur de réserve prend la course : mêmes contrôles que l'affectation habituelle, l'invité et les deux chauffeurs sont prévenus. */
  function useBackup(ref, driver, el) {
    var id = S.pg.id, name = el.options[el.selectedIndex].text;
    if (!window.confirm('Confier cette course à ' + name + ' ? Le chauffeur actuel, s’il y en a un, est prévenu.')) { el.value = ''; return; }
    el.disabled = true;
    api('assign', { ref: ref, driver: driver }).then(function (r) { toast(r.ok ? 'Course confiée à ' + name + '.' : (r.message || 'Affectation impossible.')); loadProg(id); });
  }
  function renderPg() {
    var P = S.pg, canEdit = CAN.manage || CAN.create, o = orgOf(P.org), h = '';
    if (P.view === 'list') {
      var r = P.data, b = r.brand;
      h += '<div style="margin-bottom:14px"><button class="fcpc-btn sm" data-pgback="acc">‹ Comptes</button></div><div class="fcpc-head"><div><h2>' + esc(o.name) + ' · marque blanche</h2><div class="fcpc-sub">L’application des invités et des collaborateurs s’affiche au nom et aux couleurs du client. Une mention discrète « Service opéré par French Class Prestige » reste en bas de page.</div></div></div>';
      h += '<div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-grid">' +
        '<label class="fcpc-f"><span>Nom affiché</span><input id="br-name" value="' + esc(b.name) + '" placeholder="' + esc(o.name) + '"></label>' +
        '<label class="fcpc-f"><span>Couleur principale</span><input type="color" id="br-primary" value="' + esc(b.primary) + '"></label>' +
        '<label class="fcpc-f"><span>Couleur d’accent</span><input type="color" id="br-accent" value="' + esc(b.accent) + '"></label>' +
        '<label class="fcpc-f"><span>Logo : fichier du client ou capture d’écran (recadrée automatiquement)</span><input type="file" id="br-logo" accept="image/png,image/jpeg,image/webp"></label>' +
        '<label class="fcpc-f"><span>Taille du logo : <b id="br-scale-v">' + (b.scale || 100) + ' %</b></span><input type="range" id="br-scale" min="50" max="200" step="5" value="' + (b.scale || 100) + '"></label>' +
        '<label class="fcpc-f" style="grid-column:1/-1"><span>Adresse de l’hôtel ou du siège : proposée d’office au départ des courses, modifiable</span><input id="br-address" value="' + esc(b.address || '') + '" placeholder="Ex. Hôtel Le Collectionneur, 51-57 rue de Courcelles, 75008 Paris"></label></div>' +
        '<label class="fcpc-ck" style="margin:6px 0 12px"><input type="checkbox" id="br-on"' + (b.on ? ' checked' : '') + '> Activer la marque blanche pour ce compte</label>' +
        '<div class="fcpc-sub" style="margin:6px 0"><b>Aperçu</b> · l’application et la pancarte du chauffeur, telles que le client les verra</div>' +
        '<label class="fcpc-f" style="max-width:360px"><span>Nom d’essai sur la pancarte</span><input id="br-test" value="M. Jean DUPONT" maxlength="60" placeholder="Une barre oblique / passe à la ligne"></label>' +
        '<div id="br-prev" style="display:flex;gap:18px;flex-wrap:wrap;align-items:flex-start;margin:10px 0 14px"></div>' +
        (canEdit ? '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-brsave="' + esc(P.org) + '">Enregistrer la marque</button></div>' : '') + '</div>';
      S.brDraft = { name: b.name || o.name, logo: b.logo, primary: b.primary, accent: b.accent, fallback: o.name, scale: b.scale || 100 };
      h += '<div class="fcpc-head"><div><h2 style="font-size:24px">Programmes</h2><div class="fcpc-sub">Un événement (Fashion Week, séminaire, mariage) ou un service permanent (les clients d’un hôtel, les dirigeants d’une société). Chaque invité reçoit son lien personnel.</div></div></div>';
      if (canEdit) h += '<div class="fcpc-atnew" style="margin-bottom:14px"><div class="fcpc-grid">' +
        '<label class="fcpc-f"><span>Nom du programme</span><input id="pg-name" placeholder="Ex. Paris Fashion Week · mars 2027"></label>' +
        '<label class="fcpc-f"><span>Du (facultatif)</span><input type="date" id="pg-start"></label><label class="fcpc-f"><span>Au (facultatif : vide = permanent)</span><input type="date" id="pg-end"></label>' +
        '<label class="fcpc-f"><span>Coordinateur côté client</span><select id="pg-coord"><option value="">—</option>' + o.members.filter(function (m) { return m.status === 'active'; }).map(function (m) { return '<option value="' + esc(m.contact) + '">' + esc((m.first + ' ' + m.last).trim()) + '</option>'; }).join('') + '</select></label></div>' +
        '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-pgnew="' + esc(P.org) + '">Créer le programme</button></div></div>';
      h += r.items.length ? '<table class="fcpc-table"><thead><tr><th>Programme</th><th>Dates</th><th>Invités</th><th></th></tr></thead><tbody>' + r.items.map(function (p) {
        return '<tr><td><b>' + esc(p.name) + '</b></td><td>' + (p.start ? esc(p.start) + (p.end ? ' → ' + esc(p.end) : '') : 'Permanent') + '</td><td>' + p.guests + '</td><td><button class="fcpc-btn sm" data-pgopen="' + esc(p.id) + '">Ouvrir</button></td></tr>';
      }).join('') + '</tbody></table>' : '<div class="fcpc-empty">Aucun programme pour ce compte.</div>';
    } else {
      var d = P.data, pr = d.program, rides = d.rides || [], byG = {};
      rides.forEach(function (x) { (byG[x.guest] = byG[x.guest] || []).push(x); });
      h += '<div style="margin-bottom:14px"><button class="fcpc-btn sm" data-pgback="list">‹ ' + esc(o.name || 'Programmes') + '</button></div>';
      h += '<div class="fcpc-head"><div><h2>' + esc(pr.name) + '</h2><div class="fcpc-sub">' + (pr.start ? 'Du ' + esc(pr.start) + (pr.end ? ' au ' + esc(pr.end) : '') : 'Programme permanent') + ' · ' + pr.guests.length + ' invité' + (pr.guests.length > 1 ? 's' : '') + ' · ' + rides.length + ' course' + (rides.length > 1 ? 's' : '') + '</div></div><div>' + brandPreview(d.applied) + '</div></div>';
      h += '<div class="fcpc-kpis">' + kpi(rides.filter(function (x) { return x.state === 'planned'; }).length, 'Sans chauffeur', rides.some(function (x) { return x.state === 'planned'; })) + kpi(rides.filter(function (x) { return ['en_route', 'on_site', 'on_board', 'standby'].indexOf(x.state) >= 0; }).length, 'En cours') + kpi(rides.filter(function (x) { return x.state === 'done'; }).length, 'Terminées') + '</div>';
      var lds = (pr.leads || []).concat(canEdit ? [{}] : []);
      h += '<h3>Coordinateurs de la Maison</h3><div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-sub" style="margin-bottom:8px">Une ou plusieurs personnes de French Class Prestige sur l’événement. Les invités et l’agence les joignent par WhatsApp. Sans numéro, ils joignent celui de la Maison.</div>' +
        (canEdit ? '<div id="pg-leads">' + lds.map(leadRow).join('') + '</div><div class="fcpc-atbar"><button class="fcpc-btn" data-pgleadadd="1">Ajouter un coordinateur</button><button class="fcpc-btn gold" data-pglead="' + esc(pr.id) + '">Enregistrer</button></div><p class="fcpc-note">Pour retirer quelqu’un, videz sa ligne puis enregistrez.</p>' : lds.map(function (l) { return '<div><b>' + esc(l.name) + '</b> ' + esc([l.role, l.phone].filter(Boolean).join(' · ')) + '</div>'; }).join('') || 'Aucun') + '</div>';
      var mo = pr.map || {};
      h += '<h3>Carte</h3><div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-sub" style="margin-bottom:8px">La position du chauffeur, pendant la course seulement. Les étapes (en route, sur place, à disposition) sont toujours affichées, avec ou sans carte.</div>' +
        [['guest', 'Montrer la carte aux invités'], ['agency', 'Montrer la carte à l’agence']].map(function (x) { return '<label class="fcpc-ck" style="display:block;margin-bottom:8px"><input type="checkbox" data-pgmap="' + x[0] + '"' + (mo[x[0]] ? ' checked' : '') + (canEdit ? '' : ' disabled') + '> ' + x[1] + '</label>'; }).join('') + '</div>';
      var bk = pr.backups || [], drs = d.drivers || [], used = {}, free;
      rides.forEach(function (x) { if (x.driver && x.state !== 'done') used[x.driver] = 1; });
      var bks = drs.filter(function (c) { return bk.indexOf(c.id) >= 0; });
      free = bks.filter(function (c) { return !used[c.id]; });
      h += '<h3>Chauffeurs de réserve</h3><div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-sub" style="margin-bottom:8px">Prêts à prendre le relais pendant l’événement. Ces jours-là, le dispatch automatique ne leur propose aucune autre course.</div>' +
        (bks.length ? bks.map(function (c) { return '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:8px"><b>' + esc(c.name) + '</b><span>' + esc([c.vehicle, c.phone].filter(Boolean).join(' · ')) + '</span><span class="fcpc-tag ' + (used[c.id] ? 'warn' : 'ok') + '">' + (used[c.id] ? 'Mobilisé' : 'Disponible') + '</span>' + (canEdit ? '<button class="fcpc-btn sm" data-bkrm="' + esc(c.id) + '">Retirer</button>' : '') + '</div>'; }).join('') : '<p class="fcpc-note">Aucun chauffeur de réserve.</p>') +
        (canEdit ? '<select data-bkadd="1" aria-label="Ajouter un chauffeur de réserve"><option value="">Ajouter un chauffeur…</option>' + drs.filter(function (c) { return bk.indexOf(c.id) < 0; }).map(function (c) { return '<option value="' + esc(c.id) + '">' + esc(c.name + (c.vehicle ? ' · ' + c.vehicle : '')) + '</option>'; }).join('') + '</select>' : '') + '</div>';
      h += '<h3>Invités</h3>' + (pr.guests.length ? '<table class="fcpc-table"><thead><tr><th>Invité</th><th>Contact</th><th>Langue</th><th>Courses</th><th>Son application</th><th></th></tr></thead><tbody>' + pr.guests.map(function (g) {
        var wa = g.phone ? 'https://wa.me/' + g.phone.replace(/\D/g, '') + '?text=' + encodeURIComponent((g.lang === 'fr' ? 'Bonjour ' + g.first + ', voici votre programme et votre chauffeur pour ' : 'Hello ' + g.first + ', here are your programme and chauffeur for ') + pr.name + ' : ' + g.link) : '';
        return '<tr><td><b>' + esc((g.first + ' ' + g.last).trim()) + '</b></td><td>' + esc(g.phone || '—') + '<br><span class="fcpc-note" style="margin:0">' + esc(g.email || '') + '</span></td><td>' + esc((g.lang || 'fr').toUpperCase()) + '</td><td>' + ((byG[g.id] || []).length) + '</td>' +
          '<td style="white-space:nowrap"><button class="fcpc-btn sm" data-pgcopy="' + esc(g.link) + '">Copier le lien</button>' + (wa ? ' <a class="fcpc-btn sm" href="' + esc(wa) + '" target="_blank" rel="noopener">WhatsApp</a>' : '') + ' <a class="fcpc-btn sm" href="' + esc(g.link) + '" target="_blank" rel="noopener">Voir</a></td>' +
          '<td>' + (canEdit ? '<button class="fcpc-btn sm" data-pgrm="' + esc(g.id) + '">Retirer</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table>' : '<div class="fcpc-empty">Aucun invité pour l’instant.</div>');
      if (canEdit) h += '<div class="fcpc-atnew" style="margin:12px 0 18px"><div class="fcpc-sub" style="margin-bottom:6px"><b>Ajouter des invités</b> · une ligne par invité, collée depuis un tableur : Prénom Nom ; téléphone ; e-mail ; langue (fr, en, it…)</div><textarea id="pg-guests" rows="4" placeholder="Anna Rossi ; +39 333 123 4567 ; anna@exemple.it ; it"></textarea><div class="fcpc-atbar"><button class="fcpc-btn gold" data-pgguests="' + esc(pr.id) + '">Ajouter</button></div></div>';
      h += '<h3>Plan de mission</h3>';
      if (canEdit) h += '<div class="fcpc-atnew" style="margin-bottom:14px"><div class="fcpc-sub" style="margin-bottom:6px">Une ligne par course, collée depuis le tableur du client : <b>date ; heure ; invité ; départ ; arrivée ; vol ou train ; passagers ; gamme (c, e, s, v) ; durée</b>. La durée, en heures, crée une mise à disposition (3 h minimum) ; laissez-la vide pour un transfert. Départ ou arrivée laissé vide : l’adresse du compte (l’hôtel, le siège). Les courses arrivent « à valider » : vous fixez le tarif et affectez les chauffeurs comme d’habitude.</div><textarea id="pg-plan" rows="5" placeholder="03/03/2027 ; 08:30 ; Anna Rossi ; Hôtel Plaza Athénée ; Carrousel du Louvre ; ; 1 ; s&#10;05/03/2027 ; 18:00 ; Anna Rossi ; Hôtel Plaza Athénée ; ; ; 1 ; s ; 6">' + esc(P.plan || '') + '</textarea>' +
        (P.prev ? '<div style="margin-top:10px">' + (P.prev.errors && P.prev.errors.length ? '<p class="fcpc-note" style="color:#9b2c2c">' + P.prev.errors.map(esc).join('<br>') + '</p>' : '<table class="fcpc-table"><thead><tr><th>Date</th><th>Heure</th><th>Invité</th><th>Trajet</th><th>Vol / train</th><th>Pax</th><th>Gamme</th><th>Durée</th></tr></thead><tbody>' + P.prev.preview.map(function (x) { return '<tr><td>' + esc(x.date) + '</td><td>' + esc(x.time) + '</td><td>' + esc(x.guest) + '</td><td>' + esc(x.origin) + (x.dest ? ' → ' + esc(x.dest) : '') + '</td><td>' + esc(x.travel) + '</td><td>' + x.pax + '</td><td>' + esc(x.range) + '</td><td>' + (x.hours ? esc(x.hours) + ' h' : '') + '</td></tr>'; }).join('') + '</tbody></table>') + '</div>' : '') +
        '<div class="fcpc-atbar"><button class="fcpc-btn" data-pgplan="dry">Vérifier</button>' + (P.prev && !(P.prev.errors && P.prev.errors.length) && P.prev.preview.length ? '<button class="fcpc-btn gold" data-pgplan="go">Créer ' + P.prev.preview.length + ' course' + (P.prev.preview.length > 1 ? 's' : '') + '</button>' : '') + '</div></div>';
      h += rides.length ? '<table class="fcpc-table"><thead><tr><th>Date</th><th>Heure</th><th>Invité</th><th>Trajet</th><th>Chauffeur</th><th>Statut</th><th></th></tr></thead><tbody>' + rides.map(function (x) {
        var g = pr.guests.filter(function (y) { return y.id === x.guest; })[0], st = ST_PG[x.state] || [x.label, ''];
        return '<tr><td>' + esc(x.date) + '</td><td>' + esc(x.time) + (x.hours ? ' · ' + esc(x.hours) + ' h' : '') + '</td><td>' + esc(g ? (g.first + ' ' + g.last).trim() : '—') + '</td><td>' + esc(x.origin) + (x.dest ? ' → ' + esc(x.dest) : '') + (x.flight ? '<br><span class="fcpc-note" style="margin:0">Vol ' + esc(x.flight) + '</span>' : '') + '</td><td>' + (x.chauffeur ? esc(x.chauffeur.name + ' · ' + x.chauffeur.vehicle) : '<span class="fcpc-note" style="margin:0">À affecter</span>') + (CAN.dispatch && free.length && x.state !== 'done' ? '<br><select data-bkuse="' + esc(x.ref) + '" aria-label="Chauffeur de réserve"><option value="">' + (x.chauffeur ? 'Remplacer par…' : 'Confier à…') + '</option>' + free.map(function (c) { return '<option value="' + esc(c.id) + '">' + esc(c.name + (c.vehicle ? ' · ' + c.vehicle : '')) + '</option>'; }).join('') + '</select>' : '') + '</td><td><span class="fcpc-tag ' + st[1] + '">' + esc(st[0]) + '</span></td><td><button class="fcpc-btn sm" data-pgref="' + esc(x.ref) + '">Fiche</button></td></tr>';
      }).join('') + '</tbody></table>' : '';
    }
    main().innerHTML = h;
    if (P.view === 'list') brPrev();
  }
  function pgClick(t) {
    var a, P = S.pg;
    if ((a = t.getAttribute('data-pgorg'))) { loadProgs(a); return true; }
    if (!P) return false;
    if ((a = t.getAttribute('data-pgback'))) { if (a === 'acc') { S.pg = null; renderAccounts(); } else loadProgs(P.org); return true; }
    if ((a = t.getAttribute('data-pgopen'))) { loadProg(a); return true; }
    if ((a = t.getAttribute('data-pgref'))) { var ref = a; if (findItem(ref)) { openDrawer(ref); return true; } api('enquiries').then(function (r) { S.list = r.items || S.list; if (findItem(ref)) openDrawer(ref); else toast('Course ' + ref + ' : ouvrez-la dans Réservations.'); }); return true; }
    if ((a = t.getAttribute('data-brsave'))) {
      var v = function (k) { var el = document.getElementById(k); return el ? el.value.trim() : ''; }, f = document.getElementById('br-logo');
      var body = { action: 'brand', org: a, name: v('br-name'), primary: v('br-primary'), accent: v('br-accent'), address: v('br-address'), scale: v('br-scale'), on: document.getElementById('br-on').checked };
      var send = function () { t.disabled = true; api('programs', body).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Logo refusé : PNG, JPEG ou WebP de 1,5 Mo au plus.'); return; } toast('Marque enregistrée.'); loadProgs(a); }); };
      if (S.brDraft && S.brDraft.upload) { body.logo_data = S.brDraft.upload; send(); } else send();
      return true;
    }
    if ((a = t.getAttribute('data-pgnew'))) {
      var n = document.getElementById('pg-name').value.trim(); if (n.length < 2) { toast('Donnez un nom au programme.'); return true; }
      api('programs', { action: 'create', org: a, name: n, start: document.getElementById('pg-start').value, end: document.getElementById('pg-end').value, coord: document.getElementById('pg-coord').value }).then(function (r) { if (!r.ok) { toast(r.message || 'Création impossible.'); return; } loadProg(r.id); });
      return true;
    }
    if ((a = t.getAttribute('data-pgguests'))) { var tx = document.getElementById('pg-guests').value; if (!tx.trim()) return true; api('programs', { action: 'guests', id: a, text: tx }).then(function (r) { toast(r.ok ? r.added + ' invité' + (r.added > 1 ? 's' : '') + ' ajouté' + (r.added > 1 ? 's' : '') + '.' : (r.message || 'Ajout impossible.')); loadProg(a); }); return true; }
    if ((a = t.getAttribute('data-bkrm'))) { saveBackups((P.data.program.backups || []).filter(function (x) { return x !== a; })); return true; }
    if (t.hasAttribute('data-pgleadadd')) { document.getElementById('pg-leads').insertAdjacentHTML('beforeend', leadRow({})); return true; }
    if ((a = t.getAttribute('data-pglead'))) {
      var ls = [].map.call(document.querySelectorAll('#pg-leads .fcpc-grid'), function (r) { var o = {}; [].forEach.call(r.querySelectorAll('input'), function (x) { o[x.getAttribute('data-l')] = x.value; }); return o; });
      t.disabled = true; api('programs', { action: 'update', id: a, leads: ls }).then(function (r) { t.disabled = false; toast(r.ok ? 'Coordinateurs enregistrés.' : (r.message || 'Enregistrement impossible.')); if (r.ok) loadProg(a); }); return true;
    }
    if ((a = t.getAttribute('data-pgrm'))) { if (!window.confirm('Retirer cet invité ? Son lien ne fonctionnera plus.')) return true; api('programs', { action: 'guest_remove', id: P.id, guest: a }).then(function () { loadProg(P.id); }); return true; }
    if ((a = t.getAttribute('data-pgcopy'))) { try { navigator.clipboard.writeText(a); toast('Lien copié.'); } catch (e) { window.prompt('Copiez ce lien :', a); } return true; }
    if ((a = t.getAttribute('data-pgplan'))) {
      P.plan = document.getElementById('pg-plan').value; if (!P.plan.trim()) { toast('Collez le plan de mission.'); return true; }
      t.disabled = true;
      api('programs', { action: 'plan', id: P.id, text: P.plan, dry: a === 'dry' }).then(function (r) {
        t.disabled = false;
        if (a === 'dry' || !r.ok) { P.prev = r; renderPg(); if (!r.ok && a !== 'dry') toast(r.message || 'Création impossible.'); return; }
        P.plan = ''; P.prev = null; toast(r.made.length + ' course' + (r.made.length > 1 ? 's créées' : ' créée') + ' : à valider et affecter.'); loadProg(P.id);
      });
      return true;
    }
    return false;
  }
  function renderAccounts() {
    if (S.pg) { renderPg(); return; }
    var r = S.acc, canCreate = CAN.manage || CAN.create, open = S.accOpen || '';
    var h = clViewSwitch() + '<div class="fcpc-head"><div><h2>Comptes entreprise et partenaires</h2><div class="fcpc-sub">Une société, ses collaborateurs et leurs rôles. L’assistante de direction réserve pour les dirigeants qu’on lui confie et suit leur planning ; le travel manager organise pour toute l’équipe. Chacun se connecte à Mon espace avec son e-mail, sans mot de passe.</div></div>' +
      (canCreate ? '<div class="fcpc-nav"><button class="fcpc-btn gold" data-act="acc-new">+ Nouveau compte</button></div>' : '') + '</div>';
    if (S.accNew && canCreate) {
      h += '<div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-grid">' +
        '<label class="fcpc-f"><span>Société</span><input id="acc-name" placeholder="Nom de la société"></label>' +
        '<label class="fcpc-f"><span>Type</span><select id="acc-kind">' + (S.tab === 'partners' ? '' : '<option value="company">Entreprise (Corporate)</option>') +
          '<optgroup label="Partenaire">' + Object.keys(r.trades).map(function (k) { return '<option value="partner:' + k + '"' + (S.tab === 'partners' && k === 'hotel' ? ' selected' : '') + '>' + esc(k === 'other' ? 'Autre partenaire' : r.trades[k]) + '</option>'; }).join('') + '</optgroup></select></label>' +
        '<label class="fcpc-f"><span>N° TVA · facultatif</span><input id="acc-vat"></label></div>' +
        '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-act="acc-save">Créer le compte</button><button class="fcpc-btn" data-act="acc-cancel">Annuler</button></div></div>';
    }
    if (!r.items.length) { h += '<div class="fcpc-empty">Aucun compte entreprise pour l’instant. Créez-en un, puis ajoutez ses collaborateurs.</div>'; main().innerHTML = h; return; }
    var pend = r.items.filter(function (o) { return o.pending; }).length;
    if (pend) h += '<div class="fcpc-note" style="margin:0 0 14px;padding:10px 14px;border-radius:6px;background:rgba(176,141,79,.12);color:#0B1F3A"><b>' + pend + ' entreprise' + (pend > 1 ? 's inscrites' : ' inscrite') + ' depuis le site, en attente de validation.</b> Ouvrez la fiche pour voir son profil, puis validez. Le règlement reste par carte tant que vous ne choisissez pas la facture mensuelle.</div>';
    h += r.items.map(function (o) {
      var roles = r.roles[o.kind] || r.roles.company, on = open === o.id, act = o.members.filter(function (m) { return m.status === 'active'; }).length;
      var x = '<div class="fcpc-acc" style="margin-bottom:12px;padding:14px 16px;border:1px solid rgba(11,31,58,.15);border-radius:6px;background:#fff">' +
        '<button type="button" style="display:flex;width:100%;justify-content:space-between;align-items:center;gap:12px;cursor:pointer;background:none;border:0;padding:0;text-align:left;font:inherit;color:inherit" data-accopen="' + esc(o.id) + '"><div><b style="font-size:16px">' + esc(o.name) + '</b> <span class="fcpc-tag' + (o.kind === 'partner' ? ' gold' : '') + '">' + (o.kind === 'partner' ? 'Partenaire · ' + esc(r.trades[o.trade] || 'type à préciser') : 'Entreprise') + '</span>' + (o.pending ? ' <span class="fcpc-tag warn">À valider · inscrite' + (o.signup ? ' le ' + esc(o.signup) : '') + '</span>' : '') + '<div class="fcpc-note" style="margin:2px 0 0">' + act + ' membre' + (act > 1 ? 's' : '') + ' actif' + (act > 1 ? 's' : '') + (o.vat ? ' · TVA ' + esc(o.vat) : '') + '</div></div><span>' + (on ? '▴' : '▾') + '</span></button>';
      if (!on) return x + '</div>';
      if (o.kind === 'company' && (o.pending || (o.profile && o.profile.length))) {
        x += '<div style="margin-top:12px;padding:12px 14px;border-radius:6px;background:#F7F4EE"><div class="fcpc-sub" style="margin-bottom:6px"><b>Profil de l’entreprise</b>' + (o.profileDone ? '' : ' · pas encore complété par le client') + '</div>' +
          (o.profile && o.profile.length ? '<table class="fcpc-table" style="margin:0"><tbody>' + o.profile.map(function (l) { return '<tr><td style="width:40%">' + esc(l[0]) + '</td><td><b>' + esc(l[1]) + '</b></td></tr>'; }).join('') + '</tbody></table>' : '') +
          (o.pending && CAN.manage ? '<div style="margin-top:10px;display:flex;gap:10px;align-items:center;flex-wrap:wrap"><button class="fcpc-btn gold" data-accvalid="' + esc(o.id) + '">Valider ce compte entreprise</button><span class="fcpc-note" style="margin:0">La validation ouvre l’accès et envoie à chaque membre sa lettre de bienvenue. Pour refuser une inscription, utilisez « Supprimer le compte » en bas de la fiche.</span></div>' : '') + '</div>';
      }
      var execs = o.members.filter(function (m) { return m.status === 'active' && ['executive', 'traveller', 'travel_manager', 'admin'].indexOf(m.role) >= 0; });
      x += '<table class="fcpc-table" style="margin-top:12px"><thead><tr><th>Membre</th><th>Rôle</th><th>Contact</th><th>Mon espace</th><th></th></tr></thead><tbody>' + o.members.map(function (m) {
        var del = m.role === 'assistant' ? '<div class="fcpc-note" style="margin:6px 0 0">Réserve et organise pour :</div><div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:4px">' + (execs.length ? execs.map(function (e) { var sel = m.execs.indexOf(e.contact) >= 0; return '<button class="fcpc-btn sm' + (sel ? ' gold' : '') + '"' + (canCreate ? '' : ' disabled') + ' data-accdel="' + esc(m.id) + '" data-exec="' + esc(e.contact) + '" data-on="' + (sel ? 0 : 1) + '">' + (sel ? '✓ ' : '+ ') + esc((e.first + ' ' + e.last).trim()) + '</button>'; }).join('') : '<span class="fcpc-note" style="margin:0">Ajoutez d’abord les dirigeants du compte.</span>') + '</div>' : '';
        return '<tr' + (m.status !== 'active' ? ' style="opacity:.55"' : '') + '><td><b>' + esc((m.first + ' ' + m.last).trim()) + '</b>' + (m.job ? '<br><span class="fcpc-note" style="margin:0">' + esc(m.job) + '</span>' : '') + del + '</td>' +
          '<td>' + (canCreate ? '<select data-accrole="' + esc(m.id) + '">' + Object.keys(roles).map(function (k) { return '<option value="' + k + '"' + (k === m.role ? ' selected' : '') + '>' + esc(roles[k]) + '</option>'; }).join('') + '</select>' : esc(roles[m.role] || m.role)) + '</td>' +
          '<td>' + esc(m.email) + '<br><span class="fcpc-note" style="margin:0">' + esc(m.phone) + '</span></td>' +
          '<td>' + (m.status === 'suspended' ? '<span class="fcpc-tag warn">Suspendu</span>' : m.invited ? '<span class="fcpc-tag ok">Invité le ' + esc(m.invited) + '</span>' : '<span class="fcpc-note" style="margin:0">Pas encore invité</span>') + '</td>' +
          '<td style="white-space:nowrap">' + (canCreate ? '<button class="fcpc-btn sm" data-clinv="' + esc(m.contact) + '">' + (m.invited ? 'Renvoyer l’invitation' : 'Inviter') + '</button> <button class="fcpc-btn sm" data-accst="' + esc(m.id) + '" data-v="' + (m.status === 'active' ? 'suspended' : 'active') + '">' + (m.status === 'active' ? 'Suspendre' : 'Réactiver') + '</button> <button class="fcpc-btn sm" data-accst="' + esc(m.id) + '" data-v="removed">Retirer</button>' : '') + '</td></tr>';
      }).join('') + '</tbody></table>';
      x += '<div style="margin-top:12px;display:flex;gap:10px;align-items:center;flex-wrap:wrap"><button class="fcpc-btn gold" data-pgorg="' + esc(o.id) + '">Marque blanche et programmes</button><span class="fcpc-note" style="margin:0">Logo et couleurs du client, événements et services dédiés, invités, plan de mission.</span>' +
        (o.kind === 'partner' ? '<label class="fcpc-f" style="margin:0;min-width:200px"><span>Type de partenaire</span><select data-acctrade="' + esc(o.id) + '"' + (canCreate ? '' : ' disabled') + '>' + Object.keys(r.trades).map(function (k) { return '<option value="' + k + '"' + (k === (o.trade || 'other') ? ' selected' : '') + '>' + esc(r.trades[k]) + '</option>'; }).join('') + '</select></label>' : '') +
        '<label class="fcpc-f" style="margin:0;min-width:230px"><span>Règlement des courses</span><select data-accbill="' + esc(o.id) + '"' + (r.canRates ? '' : ' disabled') + '><option value="invoice">Facture mensuelle à la société</option><option value="card"' + (o.rates && o.rates.billing === 'card' ? ' selected' : '') + '>Carte, à la réservation</option></select></label>' +
        '<button class="fcpc-btn" data-ratesopen="' + esc(o.id) + '">Tarifs négociés' + (o.rates && o.rates.on ? ' · actifs' : ' · tarif public') + '</button>' +
        (CAN.manage ? '<button class="fcpc-btn sm" data-accdelorg="' + esc(o.id) + '" style="margin-left:auto;color:#9b2c2c;border-color:#e3b5b5">Supprimer le compte</button>' : '') + '</div>';
      if (S.ratesOpen === o.id) x += ratesForm(o, r);
      if (canCreate) x += '<div class="fcpc-atnew" style="margin-top:12px"><div class="fcpc-sub" style="margin-bottom:8px"><b>Ajouter un membre</b></div><div class="fcpc-grid">' +
        ['first:Prénom', 'last:Nom', 'email:E-mail (identifiant)', 'phone:Téléphone', 'job:Fonction · facultatif'].map(function (f) { var k = f.split(':'); return '<label class="fcpc-f"><span>' + k[1] + '</span><input data-accf="' + k[0] + '" data-org="' + esc(o.id) + '"' + (k[0] === 'email' ? ' type="email"' : k[0] === 'phone' ? ' type="tel"' : '') + '></label>'; }).join('') +
        '<label class="fcpc-f"><span>Rôle</span><select data-accf="role" data-org="' + esc(o.id) + '">' + Object.keys(roles).map(function (k) { return '<option value="' + k + '">' + esc(roles[k]) + '</option>'; }).join('') + '</select></label>' +
        '<label class="fcpc-f"><span>Langue</span><select data-accf="lang" data-org="' + esc(o.id) + '"><option value="fr">Français</option><option value="en">English</option></select></label></div>' +
        '<label class="fcpc-ck" style="margin:4px 0 10px"><input type="checkbox" data-accf="invite" data-org="' + esc(o.id) + '" checked> Envoyer son invitation à Mon espace</label>' +
        '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-accadd="' + esc(o.id) + '">Ajouter</button></div></div>';
      return x + '</div>';
    }).join('');
    main().innerHTML = h;
  }
  /* ---------- Partenaires : activité des apporteurs, fournisseurs, journal de suivi ---------- */
  function loadPartners() {
    if (S.pView === 'acc') { loadAccounts(); return; }
    api('partner-hub').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Partenaires indisponibles.') + '</div>'; return; }
      S.ph = r; renderPartners();
    });
  }
  function pNotes(target) { return ((S.ph && S.ph.notes) || []).filter(function (n) { return n.target === target; }).sort(function (a, b) { return b.at.localeCompare(a.at); }); }
  function pNoteBlock(target, name) {
    var L = pNotes(target), open = S.pNote === target, last = L[0];
    var h = last ? '<div class="fcpc-note" style="margin:0">' + esc(last.when) + ' · ' + esc(last.by) + ' : ' + esc(last.note.length > 110 ? last.note.slice(0, 110) + '…' : last.note) + (last.next && !last.done ? ' <span class="fcpc-tag' + (last.next <= S.ph.today ? ' warn' : '') + '">Relance ' + esc(fmtD(last.next)) + '</span>' : '') + '</div>' : '<div class="fcpc-note" style="margin:0">Aucun suivi pour l’instant.</div>';
    h += '<button class="fcpc-btn sm" data-pnote="' + esc(target) + '" style="margin-top:6px">' + (open ? 'Fermer' : '+ Note de suivi') + '</button>' + (L.length > 1 && !open ? ' <button class="fcpc-btn sm" data-pnote="' + esc(target) + '">Historique (' + L.length + ')</button>' : '');
    if (open) {
      h += '<div class="fcpc-atnew" style="margin-top:8px"><textarea id="pn-text" rows="3" maxlength="1200" placeholder="Appel, rendez-vous, relance, tarif négocié… avec ' + esc(name) + '"></textarea>' +
        '<div class="fcpc-atbar"><label class="fcpc-f" style="margin:0"><span>Prochaine action le (facultatif)</span><input type="date" id="pn-next"></label><button class="fcpc-btn gold" data-pnsave="' + esc(target) + '">Enregistrer</button></div>' +
        (L.length ? '<div style="margin-top:10px;display:flex;flex-direction:column;gap:6px">' + L.map(function (n) { return '<div class="fcpc-note" style="margin:0;padding:8px 10px;background:#faf7f0;border-radius:4px"><b>' + esc(n.when) + ' · ' + esc(n.by) + '</b><br>' + esc(n.note) + (n.next ? '<br>Prochaine action : ' + esc(fmtD(n.next)) + (n.done ? ' · faite' : ' <button class="fcpc-btn sm" data-pndone="' + esc(n.id) + '">Marquer faite</button>') : '') + '</div>'; }).join('') + '</div>' : '') + '</div>';
    }
    return h;
  }
  function fmtD(iso) { var d = new Date(iso + 'T12:00:00'); return isNaN(d) ? iso : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function renderPartners() {
    var r = S.ph, seg = S.pSeg || 'acc', canEdit = CAN.manage || CAN.create;
    var due = (r.notes || []).filter(function (n) { return n.next && !n.done && n.next <= r.today; });
    var nameOf = function (target) { var k = target.split(':'), L = k[0] === 'acc' ? r.accounts : r.suppliers, x = L.filter(function (y) { return y.id === k[1]; })[0]; return x ? x.name : 'Partenaire'; };
    var month = r.accounts.reduce(function (a, x) { return a + x.month; }, 0), quiet = r.accounts.filter(function (x) { return x.lastDays === null || x.lastDays > 30; }).length;
    var h = '<div class="fcpc-head"><div><h2>Partenaires</h2><div class="fcpc-sub">Hôtels, agences et conciergeries qui vous confient leurs clients ; fournisseurs et transporteurs de la conciergerie. Leur activité, et le suivi de chaque relation : notes d’échange et relances datées.</div></div>' +
      (canEdit ? '<div class="fcpc-nav"><button class="fcpc-btn gold" data-pacc="new">+ Nouveau partenaire</button><button class="fcpc-btn" data-pacc="list">Gérer les comptes et leurs membres</button></div>' : '') + '</div>';
    h += '<div class="fcpc-kpis">' + kpi(r.accounts.length, 'Partenaires apporteurs') + kpi(month, 'Réservations ce mois') + kpi(quiet, 'Sans réservation depuis 30 jours', quiet > 0) + kpi(due.length, 'Relances à faire', due.length > 0) + kpi(r.suppliers.length, 'Fournisseurs et transporteurs') + '</div>';
    if (due.length) h += '<div class="fcpc-atnew" style="margin-bottom:16px"><div class="fcpc-sub" style="margin-bottom:6px"><b>À relancer</b></div>' + due.map(function (n) { return '<div style="display:flex;justify-content:space-between;gap:12px;align-items:center;padding:6px 0;border-bottom:1px solid rgba(11,31,58,.08)"><span><b>' + esc(nameOf(n.target)) + '</b> · prévu le ' + esc(fmtD(n.next)) + '<br><span class="fcpc-note" style="margin:0">' + esc(n.note) + '</span></span><span style="white-space:nowrap"><button class="fcpc-btn sm" data-pnote="' + esc(n.target) + '" data-pseg="' + (n.target.indexOf('acc:') === 0 ? 'acc' : 'sup') + '">Suivi</button> <button class="fcpc-btn sm" data-pndone="' + esc(n.id) + '">Marquer faite</button></span></div>'; }).join('') + '</div>';
    h += '<div class="fcpc-seg" style="margin-bottom:12px">' + [['acc', 'Apporteurs d’affaires (' + r.accounts.length + ')'], ['sup', 'Fournisseurs et transporteurs (' + r.suppliers.length + ')'], ['gre', 'Greeters']].concat(CAN.manage ? [['off', 'Offres des agences'], ['tbk', 'Carnets de voyage']] : []).map(function (x) { return '<button class="fcpc-btn sm' + (seg === x[0] ? ' gold' : '') + '" data-pseg="' + x[0] + '">' + x[1] + '</button>'; }).join(' ') + '</div>';
    if (seg === 'off') {
      h += renderAgencyOffers();
    } else if (seg === 'tbk') {
      h += renderTravelBooks();
    } else if (seg === 'gre') {
      h += greeterDirectory();
    } else if (seg === 'acc') {
      if (!r.accounts.length) h += '<div class="fcpc-empty">Aucun partenaire apporteur pour l’instant. Créez le compte d’un hôtel ou d’une agence : ses équipes réservent pour leurs clients depuis Mon espace.</div>';
      else h += '<table class="fcpc-table"><thead><tr><th>Partenaire</th><th>Membres</th><th>Réservations</th><th>À venir</th><th>Dernière réservation</th><th style="width:38%">Suivi</th></tr></thead><tbody>' + r.accounts.map(function (a) {
        return '<tr><td><b>' + esc(a.name) + '</b><br><span class="fcpc-note" style="margin:0">' + esc(a.trade) + (a.since ? ' · depuis le ' + esc(a.since) : '') + '</span></td>' +
          '<td>' + a.members + (a.members ? '<br><span class="fcpc-note" style="margin:0">' + a.invited + ' invité' + (a.invited > 1 ? 's' : '') + '</span>' : '<br><span class="fcpc-tag warn">Aucun membre</span>') + '</td>' +
          '<td><b>' + a.month + '</b> ce mois<br><span class="fcpc-note" style="margin:0">' + a.total + ' au total</span></td><td>' + a.upcoming + '</td>' +
          '<td>' + (a.last ? esc(a.last) + (a.lastDays > 30 ? '<br><span class="fcpc-tag warn">À relancer</span>' : '') : '<span class="fcpc-note" style="margin:0">Jamais</span>') + '</td>' +
          '<td>' + pNoteBlock('acc:' + a.id, a.name) + '</td></tr>';
      }).join('') + '</tbody></table>';
    } else {
      if (!r.suppliers.length) h += '<div class="fcpc-empty">Aucun fournisseur. Ajoutez agences, conciergeries, restaurants et transporteurs depuis l’onglet Conciergerie (annuaire des partenaires).</div>';
      else h += '<table class="fcpc-table"><thead><tr><th>Fournisseur</th><th>Contact</th><th>Demandes reçues</th><th>Propositions</th><th>Retenues</th><th style="width:38%">Suivi</th></tr></thead><tbody>' + r.suppliers.map(function (p) {
        var rate = p.sent ? Math.round(100 * p.quotes / p.sent) : null;
        return '<tr><td><b>' + esc(p.name) + '</b>' + (p.city ? '<br><span class="fcpc-note" style="margin:0">' + esc(p.city) + '</span>' : '') + '</td><td>' + esc(p.email || '—') + '<br><span class="fcpc-note" style="margin:0">' + esc(p.phone || '') + '</span></td>' +
          '<td>' + p.sent + (p.last ? '<br><span class="fcpc-note" style="margin:0">dernière le ' + esc(p.last) + '</span>' : '') + '</td><td>' + p.quotes + (rate !== null ? '<br><span class="fcpc-note" style="margin:0">' + rate + ' % de réponses</span>' : '') + '</td><td>' + p.won + '</td>' +
          '<td>' + pNoteBlock('sup:' + p.id, p.name) + '</td></tr>';
      }).join('') + '</tbody></table>';
    }
    main().innerHTML = h;
  }
  function partnersClick(t) {
    var a;
    if (t.getAttribute('data-pback')) { S.pView = ''; S.accNew = false; loadPartners(); return true; }
    if ((a = t.getAttribute('data-pacc'))) { S.pView = 'acc'; S.accNew = a === 'new'; loadAccounts(); return true; }
    if (S.pView === 'acc') return accountsClick(t);
    if ((S.pSeg === 'off') && agencyOffersClick(t)) return true;
    if ((S.pSeg === 'tbk') && travelBooksClick(t)) return true;
    if ((a = t.getAttribute('data-pnote'))) { if (t.getAttribute('data-pseg')) S.pSeg = t.getAttribute('data-pseg'); S.pNote = S.pNote === a ? '' : a; renderPartners(); var x = document.getElementById('pn-text'); if (x) x.focus(); return true; }
    if ((a = t.getAttribute('data-pseg'))) { S.pSeg = a; S.grL = null; renderPartners(); return true; }
    if ((a = t.getAttribute('data-pnsave'))) {
      var tx = document.getElementById('pn-text'), nx = document.getElementById('pn-next');
      if (!tx || !tx.value.trim()) { toast('Écrivez la note de suivi.'); return true; }
      t.disabled = true;
      api('partner-hub/note', { target: a, note: tx.value.trim(), next: nx ? nx.value : '' }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.ph.notes = r.notes; S.pNote = ''; renderPartners(); toast('Suivi enregistré.'); });
      return true;
    }
    if ((a = t.getAttribute('data-pndone'))) { api('partner-hub/note', { done: a }).then(function (r) { if (r.ok) { S.ph.notes = r.notes; renderPartners(); } }); return true; }
    return false;
  }
  /* ---------- Partenaires : carnets de voyage (tous les carnets ; carnets de la Maison pour ses propres clients) ---------- */
  function loadTravelBooks() {
    api('travel-books').then(function (r) {
      if (!r.ok) { toast(r.message || 'Carnets indisponibles.'); return; }
      S.tbk = r; renderPartners();
    });
  }
  var TBK_KIND = ['vol', 'accueil', 'table', 'visite', 'hotel', 'libre'];
  function tbkLines(b) {
    return {
      hotels: (b.hotels || []).map(function (x) { return [x.name, x.detail, x.from, x.nights].join(' | '); }).join('\n'),
      steps: (b.steps || []).map(function (x) { return [x.date, x.time, x.kind, x.title, x.place, x.note, x.policy, x.inc ? 'inclus' : ''].join(' | '); }).join('\n')
    };
  }
  function tbkForm(b) {
    var L = tbkLines(b), id = b.id || 'new', f = function (n, label, v, ph, wide) { return '<label class="fcpc-f' + (wide ? ' wide' : '') + '"><span>' + label + '</span><input data-tbf="' + n + '" value="' + esc(v || '') + '" placeholder="' + esc(ph || '') + '"></label>'; };
    return '<div class="fcpc-atnew" style="margin:10px 0 16px"><div class="fcpc-sub" style="margin-bottom:8px"><b>' + (b.id ? 'Modifier le carnet' : 'Nouveau carnet de la Maison') + '</b>' + (b.brand && b.brand !== 'maison' ? ' · au nom de ' + esc(b.brandName) : '') + '</div>' +
      '<div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px">' +
      f('title', 'Titre du voyage', b.title, 'Votre voyage de noces en France') + f('travellers', 'Pour', b.travellers, 'Clara et Thomas Whitfield') +
      f('cities', 'Étapes', (b.cities || []).join(', '), 'Paris, Bordeaux') + f('refs', 'Dossiers (références, séparées par des virgules)', (b.refs || []).join(', '), 'FCP-…') +
      f('aname', 'Concierge ou conseiller', (b.advisor || {}).name, 'Prénom') + f('aphone', 'Son téléphone', (b.advisor || {}).phone, '+33 6 …') + '</div>' +
      '<label class="fcpc-f wide" style="margin-top:8px"><span>Mot d’accueil</span><textarea data-tbf="welcome" rows="2">' + esc(b.welcome || '') + '</textarea></label>' +
      '<label class="fcpc-f wide" style="margin-top:8px"><span>Hôtels · une ligne par hôtel : nom | précision | arrivée (AAAA-MM-JJ) | nuits</span><textarea data-tbf="hotels" rows="3" style="font-family:monospace;font-size:12px">' + esc(L.hotels) + '</textarea></label>' +
      '<label class="fcpc-f wide" style="margin-top:8px"><span>Étapes · une ligne par étape : date | heure | type (' + TBK_KIND.join(', ') + ') | titre | lieu | note | conditions | inclus</span><textarea data-tbf="steps" rows="6" style="font-family:monospace;font-size:12px">' + esc(L.steps) + '</textarea></label>' +
      '<p class="fcpc-note">Les trajets avec chauffeur des dossiers indiqués s’ajoutent d’eux-mêmes et restent à jour.</p>' +
      '<div style="display:flex;gap:8px"><button class="fcpc-btn gold" data-tbsave="' + esc(id) + '">Enregistrer</button><button class="fcpc-btn" data-tbopen="">Annuler</button></div></div>';
  }
  function tbkRead() {
    var g = function (n) { var x = document.querySelector('[data-tbf="' + n + '"]'); return x ? x.value : ''; };
    var rows = function (n) { return g(n).split('\n').map(function (l) { return l.split('|').map(function (c) { return c.trim(); }); }).filter(function (c) { return c.join('') !== ''; }); };
    return {
      refs: g('refs').split(/[,\s]+/).filter(Boolean),
      book: {
        title: g('title'), travellers: g('travellers'), cities: g('cities'), welcome: g('welcome'), advisor: { name: g('aname'), phone: g('aphone') },
        hotels: rows('hotels').map(function (c) { return { name: c[0], detail: c[1] || '', from: c[2] || '', nights: c[3] || 1 }; }),
        steps: rows('steps').map(function (c) { return { date: c[0], time: c[1] || '', kind: c[2] || 'visite', title: c[3] || '', place: c[4] || '', note: c[5] || '', policy: c[6] || '', inc: /^incl/i.test(c[7] || '') }; })
      }
    };
  }
  function renderTravelBooks() {
    var r = S.tbk;
    if (!r) { loadTravelBooks(); return '<div class="fcpc-empty">Chargement des carnets…</div>'; }
    var h = '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:8px"><p class="fcpc-note" style="margin:0">Le carnet de voyage digital de chaque voyageur : créé par les agences pour leurs clients, ou par la Maison pour les siens. Le voyageur l’ouvre par un lien secret, sans compte.</p><button class="fcpc-btn gold" data-tbopen="new">+ Nouveau carnet</button></div>';
    if (S.tbOpen === 'new') h += tbkForm({ cities: [], refs: [], hotels: [], steps: [], brand: 'maison' });
    if (!r.books.length) return h + '<div class="fcpc-empty">Aucun carnet pour l’instant.</div>';
    h += '<table class="fcpc-table"><thead><tr><th>Voyage</th><th>Au nom de</th><th>Contenu</th><th>Voyageur</th><th>Actions</th></tr></thead><tbody>' + r.books.map(function (b) {
      return '<tr><td><b>' + esc(b.title) + '</b><br><span class="fcpc-note" style="margin:0">Pour ' + esc(b.travellers) + '</span></td><td>' + esc(b.brand === 'maison' ? 'La Maison' : b.brandName) + '</td>' +
        '<td>' + (b.refs || []).length + ' dossier(s) · ' + (b.hotels || []).length + ' hôtel(s) · ' + (b.steps || []).length + ' étape(s)</td>' +
        '<td>' + (b.opened_at ? 'Ouvert le ' + esc(fmtD(b.opened_at.slice(0, 10))) : '<span class="fcpc-note" style="margin:0">Pas encore ouvert</span>') + '</td>' +
        '<td style="white-space:nowrap"><a class="fcpc-btn sm" href="' + esc(b.url) + '" target="_blank" rel="noopener">Ouvrir</a> <button class="fcpc-btn sm" data-tbcopy="' + esc(b.url) + '">Copier le lien</button> <button class="fcpc-btn sm" data-tbopen="' + esc(b.id) + '">Modifier</button> <button class="fcpc-btn sm" data-tbtoken="' + esc(b.id) + '">Nouveau lien</button> <button class="fcpc-btn sm" data-tbdel="' + esc(b.id) + '">Supprimer</button></td></tr>' +
        (S.tbOpen === b.id ? '<tr><td colspan="5">' + tbkForm(b) + '</td></tr>' : '');
    }).join('') + '</tbody></table>';
    return h;
  }
  function travelBooksClick(t) {
    var a, done = function (msg) { return function (r) { if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.tbk = r; S.tbOpen = ''; renderPartners(); toast(msg); }; };
    if ((a = t.getAttribute('data-tbopen')) !== null) { S.tbOpen = S.tbOpen === a ? '' : a; renderPartners(); return true; }
    if ((a = t.getAttribute('data-tbcopy'))) { (navigator.clipboard ? navigator.clipboard.writeText(a) : Promise.reject()).then(function () { toast('Lien copié.'); }, function () { window.prompt('Lien du carnet', a); }); return true; }
    if ((a = t.getAttribute('data-tbsave'))) { var x = tbkRead(), body = { action: 'save', book: x.book, refs: x.refs }; if (a !== 'new') body.id = a; t.disabled = true; api('travel-books', body).then(function (r) { t.disabled = false; done('Carnet enregistré.')(r); }); return true; }
    if ((a = t.getAttribute('data-tbtoken'))) { if (!window.confirm('Créer un nouveau lien ? L’ancien lien ne fonctionnera plus.')) return true; api('travel-books', { action: 'token', id: a }).then(done('Nouveau lien créé. Envoyez-le au voyageur.')); return true; }
    if ((a = t.getAttribute('data-tbdel'))) { if (!window.confirm('Supprimer ce carnet ? Le lien du voyageur ne fonctionnera plus.')) return true; api('travel-books', { action: 'delete', id: a }).then(done('Carnet supprimé.')); return true; }
    return false;
  }
  /* ---------- Partenaires : offres des agences (relecture, interrupteurs, saisie pour l'agence) ---------- */
  function loadAgencyOffers() {
    api('agency-offers').then(function (r) {
      if (!r.ok) { toast(r.message || 'Offres indisponibles.'); return; }
      S.ao = r; renderPartners();
    });
  }
  function aoEur(n) { return n ? Number(n).toLocaleString('fr-FR') + ' €' : '—'; }
  function aoSwitch(on, attr, label) {
    return '<button class="fcpc-btn sm' + (on ? ' gold' : '') + '" ' + attr + ' aria-pressed="' + (on ? 'true' : 'false') + '" style="min-width:118px">' + (on ? '● ' : '○ ') + esc(label || (on ? 'Activée' : 'Désactivée')) + '</button>';
  }
  function aoStateTag(o) {
    var cls = { 'En ligne': 'ok', 'En relecture': 'g', 'Modification demandée': 'warn', 'Refusée': 'bad', 'Expirée': 'warn', 'Désactivée': '', 'Masquée (général)': 'warn' }[o.state] || '';
    return '<span class="fcpc-tag ' + cls + '">' + esc(o.state) + '</span>';
  }
  function aoForm(o, r) {
    var A = (o && o.advantages) || {}, th = (o && o.themes) || [], ph = ((o && o.photos) || []).join('\n'), isNew = !o;
    var opt = function (L, v) { return Object.keys(L).map(function (k) { return '<option value="' + esc(k) + '"' + (k === v ? ' selected' : '') + '>' + esc(L[k]) + '</option>'; }).join(''); };
    var f = function (lab, inner, wide) { return '<label class="fcpc-f"' + (wide ? ' style="grid-column:1/-1"' : '') + '><span>' + lab + '</span>' + inner + '</label>'; };
    var v = function (k) { return esc(o ? (o[k] == null ? '' : o[k]) : ''); };
    var h = '<div class="fcpc-grid">';
    if (isNew) h += f('Agence partenaire', '<select id="ao-org"><option value="">Choisir…</option>' + r.agencies.filter(function (a) { return !a.trade || a.trade === 'agency'; }).map(function (a) { return '<option value="' + esc(a.id) + '">' + esc(a.name) + '</option>'; }).join('') + '</select>', true);
    h += f('Titre du voyage', '<input id="ao-title" maxlength="90" value="' + v('title') + '" placeholder="Entre fleuve et forêt">', true) +
      f('Destination (libre)', '<input id="ao-place" maxlength="80" value="' + esc(o ? (o.place || r.destinations[o.destination] || '') : '') + '" placeholder="Bali, Indonésie · Toscane · Guyane">') +
      f('Page destination de la Maison', '<select id="ao-destination"><option value="">Aucune · Inspirations seulement</option>' + opt(r.destinations, o && o.destination) + '</select>') +
      f('Période', '<input id="ao-period" maxlength="60" value="' + v('period') + '" placeholder="août à décembre">') +
      f('Nuits', '<input id="ao-nights" type="number" min="1" max="60" value="' + v('nights') + '">') +
      f('Valable jusqu’au', '<input id="ao-ends" type="date" value="' + v('ends') + '">') +
      f('Tarif public par personne (€)', '<input id="ao-price_public" inputmode="numeric" value="' + v('price_public') + '">') +
      f('Tarif membre par personne (€)', '<input id="ao-price_member" inputmode="numeric" value="' + v('price_member') + '">') +
      f('Ce qui est inclus', '<textarea id="ao-included" rows="3" maxlength="900">' + v('included') + '</textarea>', true) +
      f('Conditions (acompte, annulation)', '<textarea id="ao-conditions" rows="2" maxlength="900">' + v('conditions') + '</textarea>', true) + '</div>';
    h += '<div class="fcpc-sub" style="margin:10px 0 6px"><b>Avantages par niveau</b> · un avantage par niveau, le financeur se décide offre par offre</div><div class="fcpc-grid">' +
      Object.keys(r.levels).map(function (l) { var a = A[l] || {}; return f(esc(r.levels[l]), '<input id="ao-adv-' + l + '" maxlength="120" value="' + esc(a.text || '') + '">') + f('Offert par', '<select id="ao-fund-' + l + '">' + opt(r.funders, a.funder || 'agence') + '</select>'); }).join('') + '</div>';
    h += '<div class="fcpc-sub" style="margin:10px 0 6px"><b>Thèmes</b> · deux au plus, pour les Inspirations</div><div>' +
      Object.keys(r.themes).map(function (k) { return '<label class="fcpc-ck" style="display:inline-flex;margin:0 14px 6px 0"><input type="checkbox" class="ao-th" value="' + esc(k) + '"' + (th.indexOf(k) >= 0 ? ' checked' : '') + '> ' + esc(r.themes[k]) + '</label>'; }).join('') + '</div>';
    h += (o && (o.photos || []).length ? '<div style="display:flex;gap:6px;flex-wrap:wrap;margin:6px 0">' + o.photos.map(function (u) { return '<img src="' + esc(u) + '" alt="" style="width:96px;height:72px;object-fit:cover;border-radius:4px">'; }).join('') + '</div>' : '') +
      f('Photos (une adresse https par ligne, trois au moins : des voyageurs avant les lieux)', '<textarea id="ao-photos" rows="3">' + esc(ph) + '</textarea>', true) +
      f('Lien vidéo (YouTube ou Vimeo, facultatif)', '<input id="ao-video" value="' + esc((o && o.video) || '') + '" placeholder="https://youtu.be/…">', true);
    return h;
  }
  function aoRead(isNew) {
    var g = function (id) { var x = document.getElementById('ao-' + id); return x ? x.value : ''; }, adv = {};
    Object.keys(S.ao.levels).forEach(function (l) { adv[l] = { text: g('adv-' + l), funder: g('fund-' + l) }; });
    var o = { title: g('title'), place: g('place'), video: g('video'), destination: g('destination'), period: g('period'), nights: g('nights'), ends: g('ends'), price_public: g('price_public'), price_member: g('price_member'),
      included: g('included'), conditions: g('conditions'), advantages: adv,
      themes: [].slice.call(document.querySelectorAll('.ao-th:checked')).map(function (x) { return x.value; }),
      photos: g('photos').split(/\s+/).filter(Boolean) };
    if (isNew) o.org = g('org');
    return o;
  }
  function renderAgencyOffers() {
    var r = S.ao;
    if (!r) { loadAgencyOffers(); return '<div class="fcpc-empty">Chargement des offres…</div>'; }
    var L = r.offers, open = S.aoOpen, h = '';
    var n = function (st) { return L.filter(function (o) { return o.state === st; }).length; };
    h += '<div class="fcpc-atnew" style="margin-bottom:14px;display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap"><div><b>Afficher les offres partenaires sur le site et l’application</b><br><span class="fcpc-note" style="margin:0">' +
      (r.switch ? 'Les offres publiées et activées sont visibles dans les pages destination et le carrousel Inspirations de Mon voyage.' : 'Éteint : aucun client ne voit d’offre. Les agences continuent de proposer, vous continuez de relire. À allumer après l’avis de l’avocat.') +
      '</span></div>' + (CAN.manage ? aoSwitch(r.switch, 'data-aoall="' + (r.switch ? '0' : '1') + '"', r.switch ? 'Allumé' : 'Éteint') : '') + '</div>';
    h += '<div class="fcpc-kpis">' + kpi(n('En relecture'), 'À relire', n('En relecture') > 0) + kpi(n('En ligne'), 'En ligne') + kpi(L.filter(function (o) { return o.status === 'published'; }).length, 'Publiées') + kpi(r.requests.length, 'Demandes reçues') + '</div>';
    h += '<div class="fcpc-nav" style="margin-bottom:12px"><button class="fcpc-btn gold" data-aoopen="new">+ Saisir une offre pour une agence</button></div>';
    if (open === 'new') h += '<div class="fcpc-atnew" style="margin-bottom:16px"><div class="fcpc-sub" style="margin-bottom:8px"><b>Nouvelle offre</b> · saisie par la Maison pour l’agence, elle part directement en relecture</div>' + aoForm(null, r) +
      '<div class="fcpc-atbar"><button class="fcpc-btn" data-aoopen="">Annuler</button><button class="fcpc-btn gold" data-aosave="new">Enregistrer</button></div></div>';
    if (!L.length && open !== 'new') h += '<div class="fcpc-empty">Aucune offre pour l’instant. Les agences partenaires proposent leurs voyages depuis leur espace, rubrique Mes offres ; vous pouvez aussi en saisir une pour elles.</div>';
    else if (L.length) h += '<table class="fcpc-table"><thead><tr><th>Voyage</th><th>Tarifs</th><th>État</th><th>Demandes</th><th>Interrupteur</th><th></th></tr></thead><tbody>' + L.map(function (o) {
      var row = '<tr><td><b>' + esc(o.title || 'Sans titre') + '</b><br><span class="fcpc-note" style="margin:0">' + esc(o.agency) + ' · ' + esc(o.place || r.destinations[o.destination] || '—') + (o.destination ? ' · page ' + esc(r.destinations[o.destination]) : '') + (o.nights ? ' · ' + o.nights + ' nuits' : '') + '</span></td>' +
        '<td>' + aoEur(o.price_public) + '<br><span class="fcpc-note" style="margin:0">membre ' + aoEur(o.price_member) + '</span></td><td>' + aoStateTag(o) + '</td><td>' + (o.requests || 0) + '</td>' +
        '<td>' + (o.status === 'published' ? aoSwitch(!!o.enabled, 'data-aotog="' + esc(o.id) + '" data-on="' + (o.enabled ? '0' : '1') + '"') : '<span class="fcpc-note" style="margin:0">après publication</span>') + '</td>' +
        '<td><button class="fcpc-btn sm' + (o.status === 'review' ? ' gold' : '') + '" data-aoopen="' + esc(o.id) + '">' + (open === o.id ? 'Fermer' : o.status === 'review' ? 'Relire' : 'Ouvrir') + '</button></td></tr>';
      if (open === o.id) {
        var A = o.advantages || {};
        row += '<tr><td colspan="6"><div class="fcpc-atnew">' + aoForm(o, r) +
          '<div class="fcpc-sub" style="margin:14px 0 6px"><b>Décision de la Maison</b> · la commission et les notes ne sont jamais montrées aux clients</div><div class="fcpc-grid">' +
          '<label class="fcpc-f"><span>Commission convenue</span><input id="ao-commission" maxlength="40" value="' + esc(o.commission || '') + '" placeholder="10 % du voyage"></label>' +
          '<label class="fcpc-f"><span>Note interne</span><input id="ao-note" maxlength="600" value="' + esc(o.note || '') + '"></label>' +
          '<label class="fcpc-f" style="grid-column:1/-1"><span>Message à l’agence (obligatoire pour demander une modification)</span><textarea id="ao-message" rows="2" maxlength="600">' + esc(o.status === 'changes' ? (o.message || '') : '') + '</textarea></label></div>' +
          '<div class="fcpc-atbar" style="flex-wrap:wrap;gap:8px"><button class="fcpc-btn" data-aosave="' + esc(o.id) + '">Enregistrer le contenu</button>' +
          (o.status !== 'published' ? '<button class="fcpc-btn gold" data-aorev="publish" data-id="' + esc(o.id) + '">Publier</button>' : '<button class="fcpc-btn" data-aorev="withdraw" data-id="' + esc(o.id) + '">Retirer de la Sélection</button>') +
          '<button class="fcpc-btn" data-aorev="changes" data-id="' + esc(o.id) + '">Demander une modification</button><button class="fcpc-btn" data-aorev="refuse" data-id="' + esc(o.id) + '">Refuser</button></div>' +
          '<div class="fcpc-note" style="margin-top:8px">Mention affichée : « Voyage proposé avec ' + esc(o.agency) + ', agence immatriculée Atout France ».</div>' +
          '<div class="fcpc-sub" style="margin:12px 0 4px"><b>Journal</b></div>' + (o.log || []).slice().reverse().map(function (x) { return '<div class="fcpc-note" style="margin:0 0 3px">' + esc(new Date(x.at).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })) + ' · ' + esc(x.by) + ' · ' + esc(x.what) + '</div>'; }).join('') +
          '</div></td></tr>';
      }
      return row;
    }).join('') + '</tbody></table>';
    if (r.requests.length) {
      var RS = r.reqStatuses || {}, eur = function (n) { return Math.round(n || 0).toLocaleString('fr-FR') + ' €'; };
      var tone = { sent: 'warn', proposed: 'g', accepted: 'g', booked: 'ok', paid: 'ok', declined: '', lost: '' };
      h += '<div class="fcpc-sub" style="margin:18px 0 6px"><b>Demandes de voyage</b> · transmises aussitôt à l’agence, sans les coordonnées du voyageur ; vous notez l’accord du voyageur, l’agence reçoit alors ses coordonnées</div><table class="fcpc-table"><thead><tr><th>Reçue le</th><th>Voyage</th><th>Voyageurs</th><th>Étape</th><th>Voyageur</th><th style="width:26%"></th></tr></thead><tbody>' +
        r.requests.slice(0, 40).map(function (q) {
          var x = q.request || {}, act = '';
          if (q.status === 'proposed') act = '<b>' + eur(q.proposal.price) + '</b> · jusqu’au ' + esc(q.proposal.until) + '<br><span class="fcpc-note" style="margin:0;white-space:pre-line">' + esc(q.proposal.message.slice(0, 220)) + (q.proposal.message.length > 220 ? '…' : '') + '</span><br><button class="fcpc-btn sm gold" data-aorq="accept" data-rid="' + esc(q.id) + '">Le voyageur accepte</button> <button class="fcpc-btn sm" data-aorq="lost" data-rid="' + esc(q.id) + '">Sans suite</button>';
          else if (q.status === 'sent') act = '<span class="fcpc-note" style="margin:0">Réponse de l’agence attendue avant ' + esc(new Date(q.due).toLocaleString('fr-FR', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })) + '</span><br><button class="fcpc-btn sm" data-aorq="lost" data-rid="' + esc(q.id) + '">Sans suite</button>';
          else if (q.status === 'accepted') act = '<span class="fcpc-note" style="margin:0">L’agence contacte le voyageur et confirme la réservation.</span>';
          else if (q.status === 'booked') act = 'Voyage ' + eur(q.booked.amount) + ' · commission <b>' + eur(q.commission.amount) + '</b>' + (q.commission.pct === null ? ' <span class="fcpc-tag warn">à fixer</span>' : '') + '<br><button class="fcpc-btn sm gold" data-aorq="paid" data-rid="' + esc(q.id) + '">Commission reçue</button>' + (q.commission.pct === null ? ' <button class="fcpc-btn sm" data-aorq="commission" data-rid="' + esc(q.id) + '">Fixer la commission</button>' : '');
          else if (q.status === 'paid') act = 'Commission reçue : ' + eur(q.commission.amount);
          else if (q.reason) act = '<span class="fcpc-note" style="margin:0">' + esc(q.reason) + '</span>';
          return '<tr><td>' + esc(new Date(q.at).toLocaleDateString('fr-FR')) + '</td><td>' + esc(q.title) + '<br><span class="fcpc-note" style="margin:0">' + esc(q.agency) + ' · ' + esc(q.place || '') + '</span></td><td>' + esc(x.month || '') + '<br><span class="fcpc-note" style="margin:0">' + (x.adults || 0) + ' ad.' + (x.children ? ', ' + x.children + ' enf. (' + (x.ages || []).join(', ') + ' ans)' : '') + (x.babies ? ', ' + x.babies + ' bébé' + (x.babies > 1 ? 's' : '') : '') + '</span></td>' +
            '<td><span class="fcpc-tag ' + (tone[q.status] || '') + '">' + esc(RS[q.status] || q.status) + '</span></td><td>' + esc(q.name) + '<br><span class="fcpc-note" style="margin:0">' + esc(q.email || '') + ' ' + esc(q.phone || '') + '</span></td><td>' + act + '</td></tr>';
        }).join('') + '</tbody></table>';
    }
    return h;
  }
  function agencyOffersClick(t) {
    var a, done = function (msg) { return function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.ao = r; renderPartners(); if (msg) toast(msg); }; };
    if ((a = t.getAttribute('data-aoall'))) {
      if (a === '1' && !confirm('Afficher les offres partenaires publiées sur le site et dans l’application ?')) return true;
      t.disabled = true; api('agency-offers', { action: 'switch', on: a === '1' }).then(done(a === '1' ? 'Offres partenaires visibles.' : 'Offres partenaires masquées.')); return true;
    }
    if ((a = t.getAttribute('data-aotog'))) { t.disabled = true; api('agency-offers', { action: 'toggle', id: a, on: t.getAttribute('data-on') === '1' }).then(done(t.getAttribute('data-on') === '1' ? 'Offre activée.' : 'Offre désactivée.')); return true; }
    if ((a = t.getAttribute('data-aorq'))) {
      var rid = t.getAttribute('data-rid'), body = { action: 'req', rid: rid, op: a };
      if (a === 'lost') { var why = prompt('Le voyageur ne donne pas suite. Motif (facultatif) :', ''); if (why === null) return true; body.reason = why; }
      if (a === 'commission') { var am = prompt('Montant de la commission due par l’agence (€) :', ''); if (am === null) return true; body.amount = am; }
      if (a === 'accept' && !confirm('Le voyageur accepte la proposition ? Ses coordonnées seront transmises à l’agence.')) return true;
      t.disabled = true; api('agency-offers', body).then(done({ accept: 'Coordonnées transmises à l’agence.', lost: 'Demande close.', paid: 'Commission notée comme reçue.', commission: 'Commission fixée.' }[a])); return true;
    }
    if (t.hasAttribute('data-aoopen')) { a = t.getAttribute('data-aoopen'); S.aoOpen = S.aoOpen === a ? '' : a; renderPartners(); return true; }
    if ((a = t.getAttribute('data-aosave'))) { t.disabled = true; var body = { action: 'save', offer: aoRead(a === 'new') }; if (a !== 'new') body.id = a; api('agency-offers', body).then(function (r) { if (r.ok && a === 'new') S.aoOpen = ''; done('Offre enregistrée.')(r); }); return true; }
    if ((a = t.getAttribute('data-aorev'))) {
      var id = t.getAttribute('data-id'), g = function (k) { var x = document.getElementById('ao-' + k); return x ? x.value : ''; }, funders = {};
      Object.keys(S.ao.levels).forEach(function (l) { funders[l] = g('fund-' + l); });
      if (a === 'refuse' && !confirm('Refuser cette offre ? L’agence en sera prévenue.')) return true;
      t.disabled = true;
      // Le contenu éventuellement corrigé par le gérant est enregistré avant la décision.
      api('agency-offers', { action: 'save', id: id, offer: aoRead(false) }).then(function (s) {
        if (!s.ok) { t.disabled = false; toast(s.message || 'Enregistrement impossible.'); return; }
        api('agency-offers', { action: 'review', id: id, decision: a, commission: g('commission'), note: g('note'), message: g('message'), funders: funders })
          .then(done({ publish: 'Offre publiée.', changes: 'Demande envoyée à l’agence.', refuse: 'Offre refusée.', withdraw: 'Offre retirée.' }[a]));
      });
      return true;
    }
    return false;
  }
  /* Tarifs négociés d'un compte : remise globale, prix fixes par trajet et par gamme, règlement, commission. */
  function ratesForm(o, r) {
    var R = o.rates || {}, edit = r.canRates, G = R.grid || {}, P = r.public || {}, TT = [['c', 'Confort'], ['e', 'Business'], ['s', 'First'], ['v', 'Van']];
    var dis = edit ? '' : ' disabled';
    var h = '<div class="fcpc-atnew" style="margin-top:12px"><div class="fcpc-sub" style="margin-bottom:8px"><b>Tarifs négociés · ' + esc(o.name) + '</b> · appliqués automatiquement quand ses membres réservent depuis Mon espace. Un prix fixe prime sur la remise ; les options (Greeter, majorations de nuit ou de dernière minute) restent au tarif habituel.</div>' +
      '<label class="fcpc-ck" style="margin:0 0 10px"><input type="checkbox" id="rt-on"' + (R.set ? ' checked' : '') + dis + '> Activer les tarifs négociés</label><div class="fcpc-grid">' +
      '<label class="fcpc-f"><span>Remise fixe sur toute la grille (%)</span><input id="rt-pct" inputmode="decimal" value="' + (R.pct || '') + '" placeholder="Ex. 5"' + dis + '></label>' +
      '<label class="fcpc-f"><span>Commission reversée au partenaire (%)</span><input id="rt-com" inputmode="decimal" value="' + (R.commission || '') + '" placeholder="Ex. 10"' + dis + '></label>' +
      '<label class="fcpc-f"><span>Valable jusqu’au (facultatif)</span><input type="date" id="rt-until" value="' + esc(R.until || '') + '"' + dis + '></label>' +
      '<label class="fcpc-f" style="grid-column:1/-1"><span>Note interne (accord, contact, conditions)</span><input id="rt-note" value="' + esc(R.note || '') + '" maxlength="300"' + dis + '></label></div>' +
      '<label class="fcpc-ck" style="margin:8px 0 4px"><input type="checkbox" id="rt-vol"' + (R.volume ? ' checked' : '') + dis + '> Remise par paliers selon le nombre de courses du mois (la plus favorable entre la remise fixe et le palier atteint)</label>' +
      '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:4px 0 10px">' + (r.volumeTiers || []).map(function (v, i) { return '<span class="fcpc-tag" style="padding:6px 10px">' + (CAN.manage ? '<input data-vt="' + i + '.0" value="' + v[0] + '" style="width:46px"> courses → <input data-vt="' + i + '.1" value="' + v[1] + '" style="width:46px"> %' : 'dès ' + v[0] + ' course' + (v[0] > 1 ? 's' : '') + ' : ' + v[1] + ' %') + '</span>'; }).join('') +
      (CAN.manage ? '<button class="fcpc-btn sm" data-vtsave="1">Enregistrer les paliers (communs à tous les comptes)</button>' : '') + '</div>' +
      '<div class="fcpc-sub" style="margin:10px 0 6px">Prix fixes TTC par trajet · vide = prix public' + (R.pct ? ' moins la remise' : '') + '</div><table class="fcpc-table"><thead><tr><th>Trajet</th>' + TT.map(function (x) { return '<th>' + x[1] + '</th>'; }).join('') + '</tr></thead><tbody>' +
      Object.keys(r.routes).map(function (k) { return '<tr><td>' + esc(r.routes[k]) + '</td>' + TT.map(function (x) { var pub = (P[k] || {})[x[0]]; return '<td><input data-rt="' + k + '.' + x[0] + '" inputmode="decimal" value="' + ((G[k] || {})[x[0]] || '') + '" placeholder="' + (pub ? pub + ' €' : '') + '" style="width:90px"' + dis + '></td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table>' +
      (edit ? '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-ratessave="' + esc(o.id) + '">Enregistrer les tarifs</button></div>' : '<p class="fcpc-note">Les tarifs négociés sont fixés par le gérant.</p>') + '</div>';
    return h;
  }
  function accountsClick(t) {
    if (pgClick(t)) return true;
    var ra;
    if (t.getAttribute('data-vtsave')) {
      var rows = [];
      [].forEach.call(main().querySelectorAll('[data-vt]'), function (el) { var k = el.getAttribute('data-vt').split('.'); rows[+k[0]] = rows[+k[0]] || []; rows[+k[0]][+k[1]] = el.value.trim(); });
      api('accounts', { action: 'volume_tiers', tiers: rows }).then(function (r) { toast(r.ok ? 'Paliers enregistrés : ils s’appliquent à tous les comptes concernés.' : (r.message || 'Enregistrement impossible.')); if (r.ok) loadAccounts(); });
      return true;
    }
    if ((ra = t.getAttribute('data-ratesopen'))) { S.ratesOpen = S.ratesOpen === ra ? '' : ra; renderAccounts(); return true; }
    if ((ra = t.getAttribute('data-ratessave'))) {
      var gv = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; }, grid = {};
      [].forEach.call(main().querySelectorAll('[data-rt]'), function (el) { var k = el.getAttribute('data-rt').split('.'); if (el.value.trim()) { grid[k[0]] = grid[k[0]] || {}; grid[k[0]][k[1]] = el.value.trim(); } });
      t.disabled = true;
      api('accounts', { action: 'rates', org: ra, rates: { on: document.getElementById('rt-on').checked, volume: document.getElementById('rt-vol').checked, pct: gv('rt-pct'), commission: gv('rt-com'), until: gv('rt-until'), note: gv('rt-note'), grid: grid } }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } toast('Tarifs négociés enregistrés.'); loadAccounts(); });
      return true;
    }
    var a, act = t.getAttribute('data-act');
    if ((a = t.getAttribute('data-clview'))) { S.clView = a; if (a === 'acc') loadAccounts(); else loadClients(S.cq); return true; }
    if (S.clView !== 'acc' && !(S.tab === 'partners' && S.pView === 'acc')) return false;
    if (act === 'acc-new') { S.accNew = true; renderAccounts(); var n = document.getElementById('acc-name'); if (n) n.focus(); return true; }
    if (act === 'acc-cancel') { S.accNew = false; renderAccounts(); return true; }
    if (act === 'acc-save') {
      var v = function (k) { var el = document.getElementById('acc-' + k); return el ? el.value.trim() : ''; };
      if (v('name').length < 2) { toast('Indiquez le nom de la société.'); return true; }
      t.disabled = true;
      api('accounts', { action: 'org', name: v('name'), kind: v('kind').split(':')[0], trade: v('kind').split(':')[1] || '', vat: v('vat') }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Création impossible.'); return; } S.accNew = false; S.accOpen = r.id; toast(r.exists ? 'Ce compte existe déjà : il est ouvert ci-dessous.' : 'Compte créé : ajoutez maintenant ses membres.'); loadAccounts(); });
      return true;
    }
    if ((a = t.getAttribute('data-accdelorg'))) {
      var og = orgOf(a);
      if (!window.confirm('Supprimer le compte « ' + og.name + ' » ?\n\nSes ' + og.members.length + ' membre(s) perdent leur accès, sa marque blanche et ses programmes sont effacés. Les courses passées restent dans l’historique et la comptabilité.\n\nCette suppression est définitive.')) return true;
      t.disabled = true;
      api('accounts', { action: 'delete', org: a }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Suppression impossible.'); return; } S.accOpen = ''; toast('Compte « ' + og.name + ' » supprimé.'); loadAccounts(); });
      return true;
    }
    if ((a = t.getAttribute('data-accopen'))) { S.accOpen = S.accOpen === a ? '' : a; renderAccounts(); return true; }
    if ((a = t.getAttribute('data-accadd'))) {
      var b = { action: 'member', org: a };
      [].forEach.call(main().querySelectorAll('[data-accf][data-org="' + a + '"]'), function (el) { b[el.getAttribute('data-accf')] = el.type === 'checkbox' ? el.checked : el.value.trim(); });
      if ((b.first || '').length < 2 || !b.last) { toast('Indiquez le prénom et le nom.'); return true; }
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(b.email || '')) { toast('Indiquez une adresse e-mail valide.'); return true; }
      t.disabled = true;
      api('accounts', b).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Ajout impossible.'); return; } toast('Membre ajouté' + (b.invite ? (r.sent ? ', invitation envoyée.' : ', mais l’invitation n’est pas partie.') : '.')); loadAccounts(); });
      return true;
    }
    if ((a = t.getAttribute('data-accvalid'))) { t.disabled = true; api('accounts', { action: 'validate', org: a }).then(function (r) { t.disabled = false; toast(r.ok ? 'Compte entreprise validé' + (r.sent ? ' · ' + r.sent + (r.sent > 1 ? ' lettres de bienvenue envoyées' : ' lettre de bienvenue envoyée') : '') + (r.failed ? ' · ' + r.failed + ' lettre(s) non partie(s) : vérifiez Brevo' : '') + '.' : (r.message || 'Validation impossible.')); if (r.ok) loadAccounts(); }); return true; }
    if ((a = t.getAttribute('data-accdel'))) { t.disabled = true; api('accounts', { action: 'delegate', id: a, exec: t.getAttribute('data-exec'), on: t.getAttribute('data-on') === '1' }).then(function (r) { if (!r.ok) toast(r.message || 'Modification impossible.'); loadAccounts(); }); return true; }
    if ((a = t.getAttribute('data-accst'))) {
      var st = t.getAttribute('data-v');
      if (st === 'removed' && !window.confirm('Retirer ce membre du compte ? Il ne verra plus les trajets de la société.')) return true;
      api('accounts', { action: 'edit', id: a, status: st }).then(function (r) { if (!r.ok) toast(r.message || 'Modification impossible.'); loadAccounts(); });
      return true;
    }
    if ((a = t.getAttribute('data-clinv'))) { t.disabled = true; api('clients/invite', { id: a }).then(function (r) { t.disabled = false; toast(r.ok ? 'Invitation envoyée.' : (r.message || 'Envoi impossible.')); if (r.ok) loadAccounts(); }); return true; }
    return false;
  }
  function clientsClick(t) {
    if (accountsClick(t)) return true;
    if (invClick(t)) return true;
    var a, act = t.getAttribute('data-act');
    if (act === 'cl-new') { S.clNew = true; S.clDraft = {}; renderClients(); var x = document.getElementById('cl-first'); if (x) x.focus(); return true; }
    if (act === 'cl-cancel') { S.clNew = false; renderClients(); return true; }
    if (act === 'cl-save') {
      var v = function (k) { var el = document.getElementById('cl-' + k); return el ? el.value.trim() : ''; };
      var b = { first: v('first'), last: v('last'), email: v('email'), phone: v('phone'), lang: v('lang'), type: v('type'), tier: v('tier'), referred_by: v('referred_by'), invite: document.getElementById('cl-invite').checked };
      S.clDraft = b;
      if (b.first.length < 2 || !b.last) { toast('Indiquez le prénom et le nom.'); return true; }
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(b.email)) { toast('Indiquez une adresse e-mail valide.'); return true; }
      t.disabled = true;
      api('clients', b).then(function (r) {
        t.disabled = false;
        if (!r.ok) { toast(r.message || 'Création impossible.'); return; }
        S.clNew = false; S.clDraft = null; S.cq = b.email;
        toast(r.exists ? r.message : ('Compte créé' + (b.invite ? (r.sent ? ' et invitation envoyée à ' + b.email + '.' : ', mais l’invitation n’est pas partie.') : '.')));
        loadClients();
      });
      return true;
    }
    if ((a = t.getAttribute('data-clinv'))) { t.disabled = true; api('clients/invite', { id: a }).then(function (r) { t.disabled = false; toast(r.ok ? 'Invitation envoyée.' : (r.message || 'Envoi impossible.')); if (r.ok) loadClients(S.cq); }); return true; }
    if ((a = t.getAttribute('data-clbook'))) {
      var c = (S.clients || []).filter(function (x) { return x.id === a; })[0]; if (!c) return true;
      S.date = C.today; openNew();
      setTimeout(function () { var set = function (id, val) { var el = document.getElementById(id); if (el && val) { el.value = val; el.dispatchEvent(new Event('input', { bubbles: true })); } }; set('nc-first', c.first); set('nc-last', c.last); set('nc-email', c.email); set('nc-phone', c.phone); }, 30);
      return true;
    }
    return false;
  }

  // ---------- Atelier (gérant) : demandes mises en forme par l'IA ----------
  var ST_CLASS = { new: '', progress: 'g', review: 'warn', done: 'ok', dropped: '' };
  function loadAtelier() {
    api('atelier').then(function (r) { if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">Atelier indisponible.</div>'; return; } S.at = r; renderAtelier(); });
  }
  /* ---------- Visibilité (gérant) : relevés Google et propositions à valider ; aucun changement du site n'est fait d'ici ---------- */
  var VI_N = ['Aucune', 'Une', 'Deux', 'Trois', 'Quatre', 'Cinq', 'Six', 'Sept', 'Huit', 'Neuf', 'Dix'];
  function loadVisibility() {
    api('visibilite').then(function (r) {
      if (S.tab !== 'visi') return;
      if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">' + esc(r.message || 'Visibilité indisponible.') + '<br><br><button class="fcpc-btn" data-tab-go="visi">Réessayer</button></div>'; return; }
      S.vi = r; renderVisibility();
    });
  }
  function viGain(g, compared) {
    if (g === null || g === undefined) return compared ? 'Première mesure' : '';
    if (!g) return 'Stable';
    return (g > 0 ? 'Gagne ' : 'Perd ') + Math.abs(g) + ' place' + (Math.abs(g) > 1 ? 's' : '');
  }
  function viItem(p) {
    var diff = p.before || p.after ? '<details><summary>Voir le changement</summary><dl>' + (p.before ? '<dt>Aujourd’hui</dt><dd>' + esc(p.before) + '</dd>' : '') + (p.after ? '<dt>Proposé</dt><dd>' + esc(p.after) + '</dd>' : '') + '</dl></details>' : '';
    var act = p.status === 'pending'
      ? '<button class="fcpc-btn" data-vi="refused" data-id="' + esc(p.id) + '" aria-label="Refuser : ' + esc(p.title) + '">Refuser</button><button class="fcpc-btn pri" data-vi="approved" data-id="' + esc(p.id) + '" aria-label="Valider : ' + esc(p.title) + '">Valider</button>'
      : '<b>' + (p.status === 'approved' ? 'Validé, à appliquer' : 'Refusé') + '</b><button class="vi-lnk" data-vi="pending" data-id="' + esc(p.id) + '" aria-label="Annuler ma décision : ' + esc(p.title) + '">Annuler</button>';
    return '<div class="vi-it"><div class="vi-tx"><h3>' + esc(p.title) + '</h3>' + (p.why ? '<p>' + esc(p.why) + '</p>' : '') + (p.url ? '<a href="' + esc(p.url) + '" target="_blank" rel="noopener">Ouvrir la page</a>' : '') + diff + '</div><div class="vi-ac">' + act + '</div></div>';
  }
  function renderVisibility() {
    var r = S.vi, h = '<div class="fcpc-vis">';
    if (!r.ready) { main().innerHTML = h + '<h2>Visibilité<br><em>bientôt en service.</em></h2><p class="vi-lead">Les relevés Google et les propositions s’afficheront ici dès que leur espace de stockage sera ouvert.</p></div>'; return; }
    var P = r.proposals || [], n = P.filter(function (p) { return p.status === 'pending'; }).length, s = r.snapshot, e = r.enquiries || { recent: 0, before: 0 };
    h += '<header><div><h2>' + (n ? (VI_N[n] || n) + ' proposition' + (n > 1 ? 's' : '') + '<br><em>' + (n > 1 ? 'attendent' : 'attend') + ' votre accord.</em>' : 'Rien n’attend<br><em>votre accord.</em>') + '</h2>' +
      '<p class="vi-lead">Rien n’est publié sans vous. Une décision s’annule tant que le changement n’est pas appliqué.</p></div>' + (s ? '<span class="vi-soft">Relevé du ' + shortDate(s.takenOn) + ' ' + esc(s.takenOn.slice(0, 4)) + '</span>' : '') + '</header>';
    if (P.length) h += '<section class="vi-paper" aria-label="Propositions">' + P.map(viItem).join('') + '</section>';
    h += '<div class="vi-cols"><section><h3>Demandes reçues par le site</h3><div class="vi-big"><strong>' + e.recent + '</strong><span class="vi-soft">dossier' + (e.recent > 1 ? 's' : '') + ' en 30 jours, essais compris<br>' + e.before + ' sur les 30 jours précédents</span></div>' +
      '<p class="vi-soft">Les clics vers WhatsApp et le téléphone ne sont pas encore comptés.</p>';
    if (s && s.countries.length) {
      var max = s.countries[0].impressions || 1;
      h += '<h3 class="vi-gap">D’où l’on vous cherche</h3>' + s.countries.map(function (c) { return '<div class="vi-bar"><span>' + esc(c.name) + '</span><i><u style="width:' + Math.max(1, Math.round(c.impressions / max * 100)) + '%"></u></i><span>' + c.impressions.toLocaleString('fr-FR') + '</span></div>'; }).join('') +
        '<p class="vi-soft vi-sm">Apparitions dans Google, du ' + shortDate(s.from) + ' au ' + shortDate(s.to) + '</p>';
    }
    h += '</section><section><h3>Les recherches qui comptent</h3>';
    if (s && s.queries.length) {
      h += s.queries.map(function (q) { var g = q.position === null ? 'Pas encore visible' : viGain(q.gain, s.previousOn); return '<div class="vi-row"><div>' + esc(q.q) + '<small>' + esc([q.page, g].filter(Boolean).join(' · ')) + '</small></div><strong>' + (q.position === null ? '—' : q.position + '<sup>' + (q.position === 1 ? 'er' : 'e') + '</sup>') + '</strong></div>'; }).join('') +
        '<p class="vi-soft vi-sm">Position moyenne dans Google. ' + (s.previousOn ? 'Évolution depuis le relevé du ' + shortDate(s.previousOn).replace(/\.$/, '') + '.' : 'L’évolution apparaîtra au prochain relevé.') + '</p>';
    } else h += '<p class="vi-soft">Aucun relevé pour l’instant.</p>';
    h += '</section></div>';
    if ((r.done || []).length) h += '<section class="vi-last"><h3>Derniers changements appliqués</h3>' + r.done.map(function (p) { return '<div class="vi-row"><div>' + esc(p.title) + '</div></div>'; }).join('') + '</section>';
    main().innerHTML = h + '</div>';
  }
  function visiClick(t) {
    var to = t.getAttribute('data-vi'), id = t.getAttribute('data-id'); if (!to) return false;
    t.closest('.vi-ac').querySelectorAll('button').forEach(function (b) { b.disabled = true; });
    api('visibilite/decision', { id: id, decision: to }).then(function (r) {
      if (!r.ok) { toast(r.message || 'Votre décision n’a pas été enregistrée.'); if (S.tab === 'visi') loadVisibility(); return; }
      S.vi.proposals = S.vi.proposals.map(function (p) { return p.id === id ? r.proposal : p; });
      toast(to === 'approved' ? 'Validé.' : to === 'refused' ? 'Refusé.' : 'Décision annulée.');
      if (S.tab !== 'visi') return;
      renderVisibility();
      var f = main().querySelector('[data-id="' + id + '"]'); if (f) f.focus();
    });
    return true;
  }
  /* ---------- Destinations de Mon espace : À voir, À vivre, Agenda, tenus par la Maison ---------- */
  function loadDest() {
    main().innerHTML = '<div class="fcpc-loading">Chargement…</div>';
    api('destinations').then(function (r) { if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">Destinations indisponibles.</div>'; return; } S.ds = r; if (!S.dsId || !dsCur()) S.dsId = (r.list[0] || {}).id; renderDest(); });
  }
  function dsCur() { return ((S.ds && S.ds.list) || []).filter(function (d) { return d.id === S.dsId; })[0]; }
  function renderDest() {
    var J = S.ds, d = dsCur();
    var h = '<div class="fcpc-head"><div><h2>Destinations</h2><div class="fcpc-sub">Le contenu des destinations dans Mon espace : ce qu’il faut voir, ce que la Maison organise, l’agenda. Ajoutez, retirez ou remplacez une ligne quand vous le souhaitez ; les clients voient le changement à leur prochaine visite.</div></div>' +
      '<div class="fcpc-nav">' + (J.custom ? '<button class="fcpc-btn" data-act="ds-reset">Rétablir le contenu de départ</button>' : '') + '</div></div>';
    h += '<div class="fcpc-seg" style="flex-wrap:wrap;margin:0 0 14px">' + J.list.map(function (x) { return '<button data-ds="' + esc(x.id) + '" class="' + (x.id === S.dsId ? 'on' : '') + '">' + esc(x.name) + (x.hidden ? ' · masquée' : '') + ' <span class="fcpc-note" style="margin:0">' + x.items.length + '</span></button>'; }).join('') + '<button data-act="ds-new">+ Destination</button></div>';
    if (!d) { main().innerHTML = h + '<div class="fcpc-empty">Choisissez une destination.</div>'; return; }
    var fam = '<select data-dsf="fam">' + Object.keys(J.families).map(function (k) { return '<option value="' + k + '"' + (d.fam === k ? ' selected' : '') + '>' + esc(J.families[k]) + '</option>'; }).join('') + '</select>';
    h += '<div class="fcpc-grid">' +
      '<label class="fcpc-f"><span>Nom</span><input type="text" data-dsf="name" maxlength="60" value="' + esc(d.name) + '"></label>' +
      '<label class="fcpc-f"><span>Sous-titre</span><input type="text" data-dsf="sub" maxlength="90" value="' + esc(d.sub) + '"></label>' +
      '<label class="fcpc-f"><span>Famille</span>' + fam + '</label>' +
      '<label class="fcpc-f"><span>Photo (adresse https de la médiathèque)</span><input type="text" data-dsf="img" value="' + esc(d.img) + '" placeholder="https://www.frenchclassprestige.com/wp-content/uploads/…"></label></div>' +
      '<label class="fcpc-ck" style="margin:6px 0 14px"><input type="checkbox" data-dsf="hidden"' + (d.hidden ? ' checked' : '') + '> Masquer cette destination dans Mon espace</label>';
    var kinds = '<option value="voir">À voir</option><option value="vivre">À vivre</option><option value="agenda">Agenda</option>';
    h += '<div class="fcpc-tablewrap"><table class="fcpc-table"><thead><tr><th>Rubrique</th><th>Titre</th><th>Détail</th><th>Quand (agenda, conseil)</th><th></th></tr></thead><tbody>' +
      d.items.map(function (x, i) {
        return '<tr data-dsi="' + i + '"><td><select data-dsk>' + kinds.replace('value="' + x.k + '"', 'value="' + x.k + '" selected') + '</select></td>' +
          '<td><input type="text" data-dst maxlength="80" value="' + esc(x.t) + '" style="min-width:200px"></td>' +
          '<td><input type="text" data-dsd maxlength="160" value="' + esc(x.d) + '" style="min-width:240px"></td>' +
          '<td><input type="text" data-dsw maxlength="40" value="' + esc(x.w) + '" placeholder="Facultatif" style="width:150px"></td>' +
          '<td style="white-space:nowrap"><button class="fcpc-btn sm" data-act="ds-up" data-i="' + i + '" aria-label="Monter">↑</button> <button class="fcpc-btn sm" data-act="ds-del" data-i="' + i + '">Retirer</button></td></tr>';
      }).join('') + '</tbody></table></div>' +
      '<div class="fcpc-atbar" style="justify-content:space-between"><button class="fcpc-btn" data-act="ds-add">+ Ajouter une ligne</button><button class="fcpc-btn gold" data-act="ds-save">Enregistrer</button></div>' +
      '<p class="fcpc-note">« À voir » : les lieux incontournables. « À vivre » : ce que la Maison organise, sur demande. « Agenda » : un événement, avec sa date dans « Quand ». Les dates d’un événement se vérifient à la source avant d’être publiées.</p>';
    main().innerHTML = h;
  }
  function dsCollect() {
    var d = dsCur(); if (!d) return;
    var q = function (k) { return main().querySelector('[data-dsf="' + k + '"]'); };
    d.name = q('name').value; d.sub = q('sub').value; d.fam = q('fam').value; d.img = q('img').value.trim(); d.hidden = q('hidden').checked;
    d.items = Array.prototype.map.call(main().querySelectorAll('tr[data-dsi]'), function (tr) {
      var old = d.items[+tr.getAttribute('data-dsi')] || {};
      return { id: old.id || '', k: tr.querySelector('[data-dsk]').value, t: tr.querySelector('[data-dst]').value, d: tr.querySelector('[data-dsd]').value, w: tr.querySelector('[data-dsw]').value };
    });
  }
  function destClick(t) {
    var a = t.getAttribute('data-act'), d = dsCur();
    if (t.hasAttribute('data-ds')) { dsCollect(); S.dsId = t.getAttribute('data-ds'); renderDest(); return true; }
    if (a === 'ds-add') { dsCollect(); d.items.push({ id: '', k: 'voir', t: '', d: '', w: '' }); renderDest(); var ins = main().querySelectorAll('[data-dst]'); if (ins.length) ins[ins.length - 1].focus(); return true; }
    if (a === 'ds-del') { dsCollect(); d.items.splice(+t.getAttribute('data-i'), 1); renderDest(); return true; }
    if (a === 'ds-up') { dsCollect(); var i = +t.getAttribute('data-i'); if (i > 0) { var m = d.items.splice(i, 1)[0]; d.items.splice(i - 1, 0, m); } renderDest(); return true; }
    if (a === 'ds-new') {
      dsCollect(); var name = window.prompt('Nom de la nouvelle destination'); if (!name) return true;
      var id = name.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '').slice(0, 32) || ('dest-' + Date.now());
      S.ds.list.push({ id: id, fam: 'france', name: name, sub: '', img: '', hidden: true, items: [] }); S.dsId = id; renderDest(); toast('Destination créée, masquée tant qu’elle est vide.'); return true;
    }
    if (a === 'ds-save') {
      dsCollect(); t.disabled = true;
      api('destinations', { list: S.ds.list }).then(function (r) { t.disabled = false; if (r.ok) { S.ds = r; if (!dsCur()) S.dsId = (r.list[0] || {}).id; renderDest(); toast('Destinations enregistrées.'); } else toast(r.message || 'Enregistrement impossible.'); });
      return true;
    }
    if (a === 'ds-reset') {
      if (!window.confirm('Rétablir le contenu de départ ? Vos ajouts et modifications seront remplacés.')) return true;
      api('destinations', { action: 'reset' }).then(function (r) { if (r.ok) { S.ds = r; S.dsId = (r.list[0] || {}).id; renderDest(); toast('Contenu de départ rétabli.'); } });
      return true;
    }
    return false;
  }
  /* ---------- Relevés mensuels : comptes réglés en fin de mois, à reprendre dans le logiciel de facturation ---------- */
  var MOIS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  function monthLabel(m) { var p = (m || '').split('-'); return p.length === 2 ? MOIS[+p[1] - 1] + ' ' + p[0] : m; }
  function loadStatements(month) {
    main().innerHTML = '<div class="fcpc-loading">Préparation des relevés…</div>';
    api('statements' + (month ? '?month=' + month : '')).then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">' + esc(r.message || 'Relevés indisponibles.') + '</div>'; return; }
      S.st = r; if (S.stKey && !stCur()) S.stKey = null; renderStatements();
    });
  }
  function stCur() { return ((S.st && S.st.list) || []).filter(function (a) { return a.key === S.stKey; })[0]; }
  function renderStatements() {
    var R = S.st, a = stCur();
    var h = '<div class="fcpc-head"><div><h2>Relevés mensuels</h2><div class="fcpc-sub">Les courses réalisées du mois pour les comptes réglés en fin de mois : sociétés sur facture mensuelle et particuliers « Règlement en fin de mois ». Téléchargez le relevé, établissez la facture dans votre logiciel, puis notez son numéro ici.</div></div>' +
      '<div class="fcpc-nav"><select data-stmonth>' + R.months.map(function (m) { return '<option value="' + m + '"' + (m === R.month ? ' selected' : '') + '>' + esc(monthLabel(m)) + '</option>'; }).join('') + '</select></div></div>';
    if (!R.list.length) { main().innerHTML = h + '<div class="fcpc-empty">Aucune course à relever pour ' + esc(monthLabel(R.month)) + '.</div>'; return; }
    if (!a) {
      var tot = R.list.reduce(function (s, x) { return s + x.totals.due; }, 0), left = R.list.filter(function (x) { return !x.invoiced; }).length;
      h += '<p class="fcpc-note" style="margin-top:0">' + R.list.length + ' compte' + (R.list.length > 1 ? 's' : '') + ' · ' + eur(tot) + ' à facturer · ' + (left ? left + ' relevé' + (left > 1 ? 's' : '') + ' pas encore facturé' + (left > 1 ? 's' : '') : 'tout est facturé') + '</p>';
      h += '<div class="fcpc-tablewrap"><table class="fcpc-table"><thead><tr><th>Compte</th><th>Courses</th><th>Montant TTC</th><th>Déjà réglé</th><th>À facturer</th><th>Suivi</th></tr></thead><tbody>' +
        R.list.map(function (x) {
          var T = x.totals;
          return '<tr class="click" data-stopen="' + esc(x.key) + '"><td><b>' + esc(x.name) + '</b><br><small class="fcpc-note">' + (x.kind === 'o' ? 'Société · facture mensuelle' : 'Particulier · fin de mois') + '</small></td><td>' + T.count + '</td><td>' + eur(T.price) + '</td><td>' + (T.paid ? eur(T.paid) : '—') + '</td><td><b>' + eur(T.due) + '</b></td><td>' +
            (x.invoiced ? '<span class="fcpc-pill ok">Facturé · ' + esc(x.invoiced.invoice) + '</span>' : T.missing ? '<span class="fcpc-pill warn">' + T.missing + ' montant' + (T.missing > 1 ? 's' : '') + ' à compléter</span>' : '<span class="fcpc-pill">À facturer</span>') + '</td></tr>';
        }).join('') + '</tbody></table></div>';
      main().innerHTML = h; return;
    }
    var T = a.totals;
    h += '<p><button class="fcpc-btn sm" data-stback>← Tous les comptes</button></p><h3 style="margin-top:0">' + esc(a.name) + ' · ' + esc(monthLabel(R.month)) + '</h3>';
    if (T.missing) h += '<p class="fcpc-note" style="color:#8a5a00">' + T.missing + ' course' + (T.missing > 1 ? 's' : '') + ' sans montant : complétez le prix dans la réservation avant de facturer.</p>';
    h += '<div class="fcpc-tablewrap"><table class="fcpc-table"><thead><tr><th>Date</th><th>Réf.</th><th>Passager</th><th>Trajet</th><th>Montant TTC</th><th>Déjà réglé</th><th>À facturer</th><th>Frais déclarés</th></tr></thead><tbody>' +
      a.lines.map(function (l) {
        var fees = [l.toll ? 'Péages ' + eur(l.toll) : '', l.parking ? 'Parking ' + eur(l.parking) : '', l.wait ? 'Attente ' + l.wait + ' min' : ''].filter(Boolean).join(' · ');
        return '<tr><td>' + esc(l.date.split('-').reverse().join('/')) + (l.time ? ' ' + esc(l.time) : '') + '</td><td><code>' + esc(l.ref) + '</code></td><td>' + esc(l.passenger) + (l.booker ? '<br><small class="fcpc-note">réservé par ' + esc(l.booker) + '</small>' : '') + '</td><td>' + esc(l.route) + (l.range ? '<br><small class="fcpc-note">' + esc(l.range) + '</small>' : '') + '</td><td>' + (l.offered ? 'Offerte' : eur(l.price)) + '</td><td>' + (l.paid ? eur(l.paid) : '—') + '</td><td><b>' + eur(l.due) + '</b></td><td><small>' + esc(fees || '—') + '</small></td></tr>';
      }).join('') + '</tbody></table></div>';
    h += '<div class="fcpc-ckpi"><div><b>' + T.count + '</b><span>Courses</span></div><div><b>' + eur(T.ht) + '</b><span>Total HT</span></div><div><b>' + eur(T.vat) + '</b><span>TVA</span></div><div><b>' + eur(T.price) + '</b><span>Total TTC</span></div><div><b>' + eur(T.due) + '</b><span>À facturer</span></div></div>';
    if (T.fees) h += '<p class="fcpc-note">Péages et parking déclarés par les chauffeurs : ' + eur(T.fees) + '. Ils ne sont pas inclus dans les totaux ; reprenez-les sur la facture s’ils sont refacturés au client.</p>';
    h += '<div class="fcpc-acts"><button class="fcpc-btn" data-stcsv>Télécharger le relevé (CSV)</button><button class="fcpc-btn" data-stprint>Imprimer ou enregistrer en PDF</button></div>';
    h += '<div class="fcpc-rateline" style="margin-top:14px"><label class="fcpc-f"><span>Numéro de la facture établie</span><input data-stinv maxlength="40" value="' + esc(a.invoiced ? a.invoiced.invoice : '') + '" placeholder="FA-2026-0042"></label><button class="fcpc-btn sm gold" data-stmark>' + (a.invoiced ? 'Mettre à jour' : 'Marquer comme facturé') + '</button></div>' +
      (a.invoiced ? '<p class="fcpc-note">Facturé le ' + esc(a.invoiced.at.split('-').reverse().join('/')) + (a.invoiced.by ? ' par ' + esc(a.invoiced.by) : '') + '. Videz le champ et enregistrez pour annuler.</p>' : '') +
      '<p class="fcpc-note">Le relevé est un document de travail : il ne vaut pas facture. La facture, numérotée et avec ses mentions légales, s’établit dans votre logiciel de facturation.</p>';
    main().innerHTML = h;
  }
  function stNum(v) { return v == null ? '' : String(Number(v).toFixed(2)).replace('.', ','); }
  function stCsv(a) {
    var head = ['Date', 'Heure', 'Référence', 'Passager', 'Réservé par', 'Prestation', 'Trajet', 'Gamme', 'Montant TTC', 'Montant HT', 'TVA', 'Déjà réglé', 'À facturer', 'Péages', 'Parking', 'Attente (min)'];
    var q = function (x) { x = x == null ? '' : String(x); return /[;"\n]/.test(x) ? '"' + x.replace(/"/g, '""') + '"' : x; };
    var rows = a.lines.map(function (l) { return [l.date.split('-').reverse().join('/'), l.time, l.ref, l.passenger, l.booker, l.service, l.route, l.range, stNum(l.price), stNum(l.ht), stNum(l.price != null && l.ht != null ? l.price - l.ht : null), stNum(l.paid), stNum(l.due), stNum(l.toll), stNum(l.parking), l.wait || '']; });
    var T = a.totals; rows.push(['Total', '', '', '', '', '', '', '', stNum(T.price), stNum(T.ht), stNum(T.vat), stNum(T.paid), stNum(T.due), '', '', '']);
    var txt = '﻿' + [head].concat(rows).map(function (r) { return r.map(q).join(';'); }).join('\r\n');
    var blob = new Blob([txt], { type: 'text/csv;charset=utf-8' }), u = URL.createObjectURL(blob), el = document.createElement('a');
    el.href = u; el.download = 'Releve ' + a.name.replace(/[^\wÀ-ſ -]/g, '') + ' ' + S.st.month + '.csv'; document.body.appendChild(el); el.click(); setTimeout(function () { URL.revokeObjectURL(u); el.remove(); }, 500);
  }
  function stPrint(a) {
    var T = a.totals, w = window.open('', '_blank'); if (!w) { toast('Autorisez l’ouverture de fenêtres pour imprimer.'); return; }
    var rows = a.lines.map(function (l) { return '<tr><td>' + esc(l.date.split('-').reverse().join('/')) + '</td><td>' + esc(l.ref) + '</td><td>' + esc(l.passenger) + '</td><td>' + esc(l.route) + '</td><td class="n">' + (l.offered ? 'Offerte' : eur(l.price)) + '</td><td class="n">' + (l.paid ? eur(l.paid) : '') + '</td><td class="n">' + eur(l.due) + '</td></tr>'; }).join('');
    w.document.write('<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>Relevé ' + esc(a.name) + ' ' + esc(S.st.month) + '</title><style>body{font:13px/1.45 Georgia,serif;color:#0B1F3A;margin:32px}h1{font-weight:400;font-size:26px;margin:0}.s{letter-spacing:3px;font-size:10px;text-transform:uppercase;color:#8a6d3b;margin:0 0 18px}table{width:100%;border-collapse:collapse;margin:18px 0;font:12px/1.4 Helvetica,Arial,sans-serif}th,td{border-bottom:1px solid #ddd;padding:6px 8px;text-align:left}th{font-size:10px;letter-spacing:1px;text-transform:uppercase;color:#555}.n{text-align:right;white-space:nowrap}.t td{font-weight:bold;border-top:2px solid #0B1F3A}.f{margin-top:28px;font:11px Helvetica,Arial,sans-serif;color:#666}</style></head><body>' +
      '<p class="s">French Class Prestige · Relevé de courses</p><h1>' + esc(a.name) + '</h1><p>' + esc(monthLabel(S.st.month)) + ' · ' + T.count + ' course' + (T.count > 1 ? 's' : '') + '</p>' +
      '<table><thead><tr><th>Date</th><th>Référence</th><th>Passager</th><th>Trajet</th><th class="n">Montant TTC</th><th class="n">Déjà réglé</th><th class="n">À facturer</th></tr></thead><tbody>' + rows +
      '<tr class="t"><td colspan="4">Total · HT ' + eur(T.ht) + ' · TVA ' + eur(T.vat) + '</td><td class="n">' + eur(T.price) + '</td><td class="n">' + (T.paid ? eur(T.paid) : '') + '</td><td class="n">' + eur(T.due) + '</td></tr></tbody></table>' +
      '<p class="f">Document récapitulatif, ne vaut pas facture. French Class Prestige · 60 rue François 1er, 75008 Paris.</p><script>window.onload=function(){window.print()}<\/script></body></html>');
    w.document.close();
  }
  function stClick(t) {
    var a = stCur(), k;
    if ((k = t.closest('[data-stopen]'))) { S.stKey = k.getAttribute('data-stopen'); renderStatements(); return true; }
    if (t.hasAttribute('data-stback')) { S.stKey = null; renderStatements(); return true; }
    if (t.hasAttribute('data-stcsv') && a) { stCsv(a); return true; }
    if (t.hasAttribute('data-stprint') && a) { stPrint(a); return true; }
    if (t.hasAttribute('data-stmark') && a) {
      var v = (main().querySelector('[data-stinv]') || {}).value || ''; t.disabled = true;
      api('statements', { month: S.st.month, key: a.key, invoice: v }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } a.invoiced = r.invoiced; toast(r.invoiced ? 'Relevé marqué comme facturé.' : 'Suivi annulé.'); renderStatements(); });
      return true;
    }
    return false;
  }
  function renderAtelier() {
    var r = S.at, f = S.atFilter || 'open';
    var items = r.items.filter(function (x) { return f === 'all' ? true : f === 'open' ? ['done', 'dropped'].indexOf(x.status) < 0 : x.status === f; });
    var who = function (id) { var m = r.team.filter(function (x) { return x.id === id; })[0]; return m ? m.name : ''; };
    var h = '<div class="fcpc-head"><div><h2>Atelier</h2><div class="fcpc-sub">Décrivez en une phrase ce que vous voulez créer ou changer. ' + (r.ai ? 'L’IA en fait une fiche claire, vous décidez, et chaque demande est suivie jusqu’au bout.' : 'Chaque demande est suivie jusqu’au bout.') + ' Rien ne part en ligne sans vous ; paiements et données clients restent hors de portée.</div></div></div>';
    h += '<div class="fcpc-atnew"><textarea id="at-text" rows="3" maxlength="2000" placeholder="Ex. « Ajouter un onglet Hôtels partenaires avec leurs tarifs négociés » ou « Préparer la liste des chauffeurs disponibles pour le salon du 12 mars »"></textarea>' +
      '<div class="fcpc-atbar"><select id="at-kind">' + Object.keys(r.kinds).map(function (k) { return '<option value="' + k + '">' + esc(r.kinds[k]) + '</option>'; }).join('') + '</select>' +
      '<select id="at-who"><option value="0">Pour qui ? (facultatif)</option>' + r.team.map(function (m) { return '<option value="' + m.id + '">' + esc(m.name) + '</option>'; }).join('') + '</select>' +
      '<input type="date" id="at-due" title="Échéance (facultatif)"><button class="fcpc-btn gold" data-act="at-create">' + (r.ai ? 'Créer et rédiger la fiche' : 'Créer la demande') + '</button></div></div>';
    var counts = {}; r.items.forEach(function (x) { counts[x.status] = (counts[x.status] || 0) + 1; });
    h += '<div class="fcpc-seg" style="margin:4px 0 14px">' + [['open', 'En cours de traitement'], ['review', 'À valider'], ['done', 'Terminées'], ['all', 'Toutes']].map(function (b) { return '<button data-atf="' + b[0] + '" class="' + (f === b[0] ? 'on' : '') + '">' + b[1] + (b[0] === 'review' && counts.review ? ' · ' + counts.review : '') + '</button>'; }).join('') + '</div>';
    if (!items.length) h += '<div class="fcpc-empty">' + (r.items.length ? 'Rien dans cette vue.' : 'Aucune demande pour l’instant. Écrivez la première ci-dessus.') + '</div>';
    items.forEach(function (x) {
      var open = S.atOpen === x.id, a = x.ai;
      h += '<div class="fcpc-at' + (open ? ' open' : '') + '"><button type="button" class="fcpc-atrow" data-atopen="' + esc(x.id) + '" aria-expanded="' + open + '"><span class="w"><b>' + esc(x.title) + '</b><span>' + esc(r.kinds[x.kind] || '') + (x.assignee && who(x.assignee) ? ' · pour ' + esc(who(x.assignee)) : '') + (x.due ? ' · échéance ' + esc(shortDate(x.due)) : '') + ' · ' + esc(shortDate(x.at.slice(0, 10))) + '</span></span>' +
        (a && a.sensitive ? '<span class="fcpc-tag bad">Paiements ou données clients</span>' : '') + (a && a.effort ? '<span class="fcpc-tag">Effort ' + esc(a.effort) + '</span>' : '') + '<span class="fcpc-tag ' + (ST_CLASS[x.status] || '') + '">' + esc(r.statuses[x.status] || x.status) + '</span></button>';
      if (open) {
        h += '<div class="fcpc-atbody"><p class="fcpc-atq">« ' + esc(x.text) + ' »</p>';
        if (a) {
          h += (a.summary ? '<p>' + esc(a.summary) + '</p>' : '') + (a.why ? '<p class="fcpc-note" style="margin:0 0 10px">Pourquoi : ' + esc(a.why) + '</p>' : '') +
            (a.steps.length ? '<div class="fcpc-atl"><span>Étapes</span><ol>' + a.steps.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ol></div>' : '') +
            (a.check.length ? '<div class="fcpc-atl"><span>Comment vérifier</span><ul>' + a.check.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ul></div>' : '') +
            (a.questions.length ? '<div class="fcpc-atl q"><span>À trancher par vous</span><ul>' + a.questions.map(function (s) { return '<li>' + esc(s) + '</li>'; }).join('') + '</ul></div>' : '') +
            (a.areas.length ? '<p class="fcpc-note" style="margin:6px 0 0">Touche : ' + esc(a.areas.join(', ')) + '</p>' : '');
        } else if (r.ai) h += '<p class="fcpc-note">Pas encore de fiche.</p>';
        h += '<div class="fcpc-athist">' + x.history.slice().reverse().map(function (e) { return '<div><span>' + esc(shortDate(e.at.slice(0, 10))) + ' · ' + esc(e.by) + '</span> ' + (e.status ? '<b>' + esc(r.statuses[e.status] || e.status) + '</b> ' : '') + esc(e.note || '') + '</div>'; }).join('') + '</div>';
        h += '<textarea id="at-note" rows="2" maxlength="1000" placeholder="Une précision, une réponse aux questions, un commentaire…"></textarea><div class="fcpc-atbar">' +
          Object.keys(r.statuses).filter(function (s) { return s !== x.status; }).map(function (s) { return '<button class="fcpc-btn sm' + (s === 'done' ? ' gold' : '') + '" data-atst="' + s + '" data-id="' + esc(x.id) + '">' + esc(r.statuses[s]) + '</button>'; }).join('') +
          '<button class="fcpc-btn sm" data-atnote="' + esc(x.id) + '">Ajouter le commentaire</button>' + (r.ai ? '<button class="fcpc-btn sm" data-atdraft="' + esc(x.id) + '">' + (a ? 'Revoir la fiche avec ma précision' : 'Rédiger la fiche') + '</button>' : '') +
          (['done', 'dropped', 'new'].indexOf(x.status) >= 0 ? '<button class="fcpc-btn sm" data-atdel="' + esc(x.id) + '">Supprimer</button>' : '') + '</div></div>';
      }
      h += '</div>';
    });
    h += '<details class="fcpc-atkey"><summary>Clé de l’IA · ' + (r.ai ? 'active' : 'non configurée') + '</summary><p class="fcpc-note">L’IA qui rédige les fiches est Claude, d’Anthropic. Créez une clé sur console.anthropic.com (rubrique API Keys) et collez-la ici. Elle reste sur votre serveur et n’est jamais réaffichée.</p>' +
      '<div class="fcpc-atbar"><input type="password" id="at-key" placeholder="sk-ant-…" autocomplete="off" style="flex:1"><button class="fcpc-btn" data-act="at-key">Enregistrer la clé</button>' + (r.ai ? '<button class="fcpc-btn" data-act="at-key-del">Retirer la clé</button>' : '') + '</div></details>';
    main().innerHTML = h;
  }
  function atelierClick(t) {
    var a, note = function () { var n = document.getElementById('at-note'); return n ? n.value.trim() : ''; };
    var done = function (msg) { return function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); if (r.items) { S.at = r; renderAtelier(); } return; } S.at = r; renderAtelier(); if (msg || r.note) toast(r.note || msg); }; };
    if ((a = t.getAttribute('data-atf'))) { S.atFilter = a; renderAtelier(); return true; }
    if ((a = t.getAttribute('data-atopen'))) { S.atOpen = S.atOpen === a ? null : a; renderAtelier(); return true; }
    if ((a = t.getAttribute('data-atst'))) { t.disabled = true; api('atelier/update', { id: t.getAttribute('data-id'), status: a, note: note() }).then(done('Statut mis à jour.')); return true; }
    if ((a = t.getAttribute('data-atnote'))) { if (!note()) { toast('Écrivez d’abord votre commentaire.'); return true; } t.disabled = true; api('atelier/update', { id: a, note: note() }).then(done('Commentaire ajouté.')); return true; }
    if ((a = t.getAttribute('data-atdraft'))) { t.disabled = true; t.textContent = 'Rédaction en cours…'; api('atelier/draft', { id: a, note: note() }).then(done('Fiche rédigée.')); return true; }
    if ((a = t.getAttribute('data-atdel'))) { if (!confirm('Supprimer cette demande ?')) return true; api('atelier/update', { id: a, delete: 1 }).then(done('Demande supprimée.')); return true; }
    var act = t.getAttribute('data-act');
    if (act === 'at-create') {
      var text = (document.getElementById('at-text').value || '').trim();
      if (text.length < 8) { toast('Décrivez votre demande en une phrase.'); return true; }
      t.disabled = true; t.textContent = S.at.ai ? 'L’IA rédige la fiche…' : 'Création…';
      api('atelier', { text: text, kind: document.getElementById('at-kind').value, assignee: +document.getElementById('at-who').value, due: document.getElementById('at-due').value }).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Création impossible.'); renderAtelier(); return; } S.at = r; S.atOpen = r.id; S.atFilter = 'open'; renderAtelier(); toast(r.note || 'Demande créée.');
      });
      return true;
    }
    if (act === 'at-key' || act === 'at-key-del') {
      var k = act === 'at-key' ? (document.getElementById('at-key').value || '').trim() : '';
      if (act === 'at-key' && !k) { toast('Collez la clé d’abord.'); return true; }
      api('atelier/key', { key: k }).then(done(k ? 'Clé enregistrée : l’IA est prête.' : 'Clé retirée.'));
      return true;
    }
    return false;
  }


  // ---------- Planning : calendrier Année · Mois · Semaine · Jour ----------
  var WD = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
  var MFULL = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
  function dParts(iso) { return { y: +iso.slice(0, 4), m: +iso.slice(5, 7) - 1, d: +iso.slice(8, 10) }; }
  function isoOf(y, m, d) { var x = new Date(y, m, d, 12); return x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2) + '-' + ('0' + x.getDate()).slice(-2); }
  function monday(iso) { var d = new Date(iso + 'T12:00:00'); return addDays(iso, -((d.getDay() + 6) % 7)); }
  function calRange() {
    var v = S.calView || 'month', a = S.date, p = dParts(a);
    if (v === 'year') return [isoOf(p.y, 0, 1), isoOf(p.y, 11, 31)];
    if (v === 'month') { var f = monday(isoOf(p.y, p.m, 1)); return [f, addDays(f, 41)]; }
    if (v === 'week') { var m = monday(a); return [m, addDays(m, 6)]; }
    return [a, a];
  }
  function loadCal(silent) {
    var r = calRange();
    api('board?date=' + r[0] + '&to=' + r[1]).then(function (res) {
      if (!res.ok) { if (!silent) main().innerHTML = '<div class="fcpc-empty">' + esc(res.message || 'Lecture impossible.') + '</div>'; return; }
      S.items = res.items || []; S.drivers = res.drivers || []; S.calKey = r.join('|');
      renderCal();
    });
  }
  function byDay() { var o = {}; S.items.forEach(function (x) { (o[x.date] = o[x.date] || []).push(x); }); return o; }
  function calShift(n) {
    var v = S.calView || 'month', p = dParts(S.date);
    if (v === 'year') S.date = isoOf(p.y + n, p.m, 1);
    else if (v === 'month') S.date = isoOf(p.y, p.m + n, 1);
    else S.date = addDays(S.date, v === 'week' ? 7 * n : n);
  }
  function calTitle() {
    var v = S.calView || 'month', p = dParts(S.date);
    if (v === 'year') return String(p.y);
    if (v === 'month') return MFULL[p.m] + ' <em>' + p.y + '</em>';
    if (v === 'week') { var m = monday(S.date), e = addDays(m, 6), a = dParts(m), b = dParts(e); return 'Semaine du ' + a.d + (a.m !== b.m ? ' ' + MSHORT[a.m] : '') + ' au ' + b.d + ' ' + MSHORT[b.m] + ' <em>' + b.y + '</em>'; }
    var t = longDate(S.date); return esc(t.charAt(0).toUpperCase() + t.slice(1)) + ' <em>' + p.y + '</em>';
  }
  function evClass(x) { return x.pending ? 'pend' : cardClass(x); }
  function evLabel(x) { var place = function (a) { return String(a || '').split(/,| — | - /)[0]; }; return (x.time ? x.time + ' ' : '') + (x.client || 'Client') + (x.destination ? ' · ' + place(x.destination) : ''); }
  function renderCal() {
    var v = S.calView || 'month', it = S.items, D = byDay();
    var todo = it.filter(function (x) { return !x.dispatch && cardClass(x) !== 'done'; }).length;
    var pend = it.filter(function (x) { return x.pending; }).length;
    var done = it.filter(function (x) { return cardClass(x) === 'done'; }).length;
    var h = '<div class="fcpc-head"><div><h2>' + calTitle() + '</h2><div class="fcpc-sub">' + (v === 'day' && S.date === C.today ? 'Aujourd’hui' : '') + '</div></div>' +
      '<div class="fcpc-nav"><div class="fcpc-seg">' + [['year', 'Année'], ['month', 'Mois'], ['week', 'Semaine'], ['day', 'Jour']].map(function (b) { return '<button class="' + (v === b[0] ? 'on' : '') + '" data-calview="' + b[0] + '">' + b[1] + '</button>'; }).join('') + '</div>' +
      '<button class="fcpc-btn" data-act="cal-prev" aria-label="Précédent">‹</button><button class="fcpc-btn" data-act="cal-today">Aujourd’hui</button><button class="fcpc-btn" data-act="cal-next" aria-label="Suivant">›</button>' +
      '<input type="date" id="fcpc-caldate" value="' + esc(S.date) + '"></div></div>';
    h += '<div class="fcpc-kpis">' + kpi(it.length, v === 'year' ? 'Courses sur l’année' : v === 'month' ? 'Courses sur le mois' : v === 'week' ? 'Courses sur la semaine' : 'Courses du jour') +
      kpi(todo, 'Chauffeur à affecter', todo > 0) + kpi(pend, 'À valider', pend > 0) + kpi(done, 'Terminées') + '</div>';
    if (v === 'year') h += calYear(D);
    else if (v === 'month') h += calMonth(D);
    else if (v === 'week') h += calWeek(D);
    else h += calDay(D);
    h += '<div class="fcpc-legend"><span><i class="todo"></i>À affecter</span><span><i class="ok"></i>Chauffeur affecté</span><span><i class="live"></i>En cours</span><span><i class="pend"></i>À valider</span><span><i class="done"></i>Terminée</span></div>';
    main().innerHTML = h;
    if (v === 'week' || v === 'day') { var g = main().querySelector('.fcpc-tg-scroll'); if (g) g.scrollTop = 6.6 * 48; }
  }
  function calYear(D) {
    var y = dParts(S.date).y, h = '<div class="fcpc-year">';
    for (var m = 0; m < 12; m++) {
      var first = isoOf(y, m, 1), start = monday(first), n = 0, cells = '';
      var last = addDays(isoOf(y, m + 1, 1), -1), cellsN = Math.ceil((dParts(last).d + (new Date(first + 'T12:00:00').getDay() + 6) % 7) / 7) * 7;
      for (var i = 0; i < cellsN; i++) {
        var d = addDays(start, i), p = dParts(d), inM = p.m === m, c = inM ? (D[d] || []).length : 0;
        if (inM) n += c;
        cells += '<button class="' + (inM ? '' : 'out ') + (d === C.today ? 'today ' : '') + (c ? 'h' + Math.min(4, c > 3 ? 4 : c) : '') + '"' + (inM ? ' data-calday="' + d + '"' : ' tabindex="-1" disabled') + ' title="' + (c ? c + ' course' + (c > 1 ? 's' : '') : '') + '">' + p.d + '</button>';
      }
      h += '<div class="fcpc-ym"><button class="fcpc-ymt" data-calmonth="' + first + '">' + MFULL[m] + (n ? ' <b>' + n + '</b>' : '') + '</button><div class="fcpc-ywd">' + WD.map(function (w) { return '<span>' + w[0] + '</span>'; }).join('') + '</div><div class="fcpc-yg">' + cells + '</div></div>';
    }
    return h + '</div>';
  }
  function calMonth(D) {
    var p = dParts(S.date), start = monday(isoOf(p.y, p.m, 1)), h = '<div class="fcpc-month"><div class="fcpc-mwd">' + WD.map(function (w) { return '<span>' + w + '</span>'; }).join('') + '</div><div class="fcpc-mg">';
    for (var i = 0; i < 42; i++) {
      var d = addDays(start, i), q = dParts(d), ev = D[d] || [];
      h += '<div class="fcpc-mc' + (q.m !== p.m ? ' out' : '') + (d === C.today ? ' today' : '') + '"><div class="fcpc-mtop"><button class="fcpc-mn" data-calday="' + d + '" title="Ouvrir la journée">' + q.d + '</button>' + (d >= C.today ? '<button class="fcpc-add" data-calnew="' + d + '" title="Nouvelle course ce jour" aria-label="Nouvelle course le ' + esc(longDate(d)) + '">+</button>' : '') + '</div>' +
        ev.slice(0, 3).map(function (x) { return '<button class="fcpc-ev ' + evClass(x) + '" data-open="' + esc(x.ref) + '" title="' + esc(evLabel(x)) + '">' + esc(evLabel(x)) + '</button>'; }).join('') +
        (ev.length > 3 ? '<button class="fcpc-more" data-calday="' + d + '">+ ' + (ev.length - 3) + ' autre' + (ev.length > 4 ? 's' : '') + '</button>' : '') + '</div>';
    }
    return h + '</div></div>';
  }
  function hourOf(x) { var m = /^(\d{1,2}):(\d{2})/.exec(x.time || ''); return m ? +m[1] + +m[2] / 60 : 9; }
  function durOf(x) { return x.hours ? Math.max(1, +x.hours) : (x.sub === 'hourly' ? 3 : 1); }
  function timeGrid(days, D) {
    var hours = ''; for (var hh = 0; hh < 24; hh++) hours += '<div class="fcpc-tgh"><span>' + ('0' + hh).slice(-2) + ':00</span></div>';
    var cols = days.map(function (d) {
      var ev = (D[d] || []).slice().sort(function (a, b) { return hourOf(a) - hourOf(b); }), lanes = [];
      var html = ev.map(function (x) {
        var s = hourOf(x), e = Math.min(24, s + durOf(x)), lane = 0;
        while (lanes[lane] !== undefined && lanes[lane] > s) lane++;
        lanes[lane] = e;
        x._lane = lane; return x;
      });
      html = html.map(function (x) {
        var s = hourOf(x), e = Math.min(24, s + durOf(x)), n = 1;
        html.forEach(function (o) { var os = hourOf(o), oe = Math.min(24, os + durOf(o)); if (os < e && oe > s) n = Math.max(n, o._lane + 1); });
        return '<button class="fcpc-tev ' + evClass(x) + '" data-open="' + esc(x.ref) + '" style="top:' + (s * 48) + 'px;height:' + Math.max(26, (e - s) * 48 - 3) + 'px;left:calc(' + (x._lane * 100 / n) + '% + 2px);width:calc(' + (100 / n) + '% - 4px)"><b>' + esc(x.time || '') + ' · ' + esc(x.client || 'Client') + '</b><span>' + esc([String(x.origin || '').split(',')[0], String(x.destination || '').split(',')[0]].filter(Boolean).join(' → ')) + '</span>' + (x.dispatch ? '<span>' + esc(x.dispatch.name) + '</span>' : '<span class="w">Chauffeur à affecter</span>') + '</button>';
      }).join('');
      var now = '';
      if (d === C.today) { var t = new Date(); now = '<i class="fcpc-now" style="top:' + ((t.getHours() + t.getMinutes() / 60) * 48) + 'px"></i>'; }
      return '<div class="fcpc-tgc' + (d === C.today ? ' today' : '') + '">' + html + now + '</div>';
    }).join('');
    var head = days.length > 1 ? '<div class="fcpc-tghead"><span></span>' + days.map(function (d, i) { var p = dParts(d); return '<button data-calday="' + d + '" class="' + (d === C.today ? 'today' : '') + '">' + WD[i] + ' <b>' + p.d + '</b></button>'; }).join('') + '</div>' : '';
    return '<div class="fcpc-tg" style="--cols:' + days.length + '">' + head + '<div class="fcpc-tg-scroll"><div class="fcpc-tgb"><div class="fcpc-tghs">' + hours + '</div>' + cols + '</div></div></div>';
  }
  function calWeek(D) { var m = monday(S.date), days = []; for (var i = 0; i < 7; i++) days.push(addDays(m, i)); return timeGrid(days, D); }
  function calDay(D) {
    var ev = D[S.date] || [];
    var todo = ev.filter(function (x) { return !x.dispatch && cardClass(x) !== 'done'; }).length;
    return '<div class="fcpc-dayv"><div>' + timeGrid([S.date], D) + '</div><div class="fcpc-dayl"><div class="fcpc-dayact">' +
      (S.date >= C.today ? '<button class="fcpc-btn gold" data-calnew="' + S.date + '">+ Nouvelle course ce jour</button>' : '') +
      '<button class="fcpc-btn" data-calview="week">Voir la semaine</button>' + (todo ? '<span class="fcpc-tag bad">' + todo + ' chauffeur' + (todo > 1 ? 's' : '') + ' à affecter</span>' : '') + '</div>' +
      (ev.length ? ev.map(card).join('') : '<div class="fcpc-empty">Aucune course ce jour-là.</div>') + '</div></div>';
  }

  // ---------- Dispatch (Aujourd'hui / Planning) ----------
  function loadBoard(silent) {
    if (S.tab === 'week') return loadCal(silent);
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
    if (!week && S.date === C.today) { h += digestHtml(); loadDigest(); }
    h += '<div class="fcpc-kpis">' +
      kpi(it.length, week ? 'Courses sur 7 jours' : 'Courses du jour') +
      kpi(todo, 'Chauffeur à affecter', todo > 0) +
      (function () { var g = it.reduce(function (n, x) { return n + (cardClass(x) !== 'done' && x.greeters ? x.greeters.todo : 0); }, 0); return g ? kpi(g, 'Greeter à confirmer', true) : ''; })() +
      kpi(live, 'En cours') + kpi(done, 'Terminées') +
      kpi(pend, 'À valider', pend > 0) + '</div>';
    h += dossierAlerts();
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

  // Année du véhicule : Business, Van, First à partir de 2020 ; Confort à partir de 2023.
  var MIN_YEAR = { c: 2023, e: 2020, v: 2020, s: 2020 };
  // Gamme du véhicule face à la gamme réservée : même gamme, secours une gamme au-dessus, jamais en dessous.
  var TIER_L = { c: 'Confort', e: 'Business', s: 'First', v: 'Van' }, TIER_UP = { c: 'e', e: 'v' };
  function tierWarn(d, range) {
    if (!TIER_L[range]) return '';
    var t = d.tierEff || '';
    if (!t) return ' · gamme du véhicule à renseigner';
    if (t === range) return '';
    return TIER_UP[range] === t ? ' · surclassement en ' + TIER_L[t] : ' · ⚠ gamme ' + TIER_L[t] + ' : ne correspond pas';
  }
  function yearWarn(d, range) {
    if (!d.year) return ' · année du véhicule à renseigner';
    var min = MIN_YEAR[range] || 2020;
    return d.year < min ? ' · ⚠ véhicule de ' + d.year + ' : non accepté dans cette gamme' : (d.year < 2024 && range !== 'c' ? ' · tarif ' + '2020–2023' : '');
  }
  function driverSelect(x) {
    var cur = x.dispatch ? x.dispatch.driver_id : '';
    var o = '<option value="">— Affecter un chauffeur —</option>';
    S.drivers.forEach(function (d) { if (d.active || d.id === cur) o += '<option value="' + esc(d.id) + '"' + (d.id === cur ? ' selected' : '') + '>' + esc(d.name + (d.vehicle ? ' · ' + d.vehicle : '') + (d.check && d.check.state === 'blocked' ? ' · ⚠ documents expirés' : '') + tierWarn(d, x.range) + yearWarn(d, x.range)) + '</option>'; });
    if (cur && !S.drivers.some(function (d) { return d.id === cur; })) o += '<option value="' + esc(cur) + '" selected>' + esc(x.dispatch.name) + '</option>';
    return '<select data-assign="' + esc(x.ref) + '"' + (CAN.dispatch ? '' : ' disabled title="Réservé au dispatcher et au gérant"') + '>' + o + '</select>';
  }

  function card(x) {
    var r = rideState(x), at = (x.ride && x.ride.at) || {};
    var meta = [];
    meta.push(tag(x.status));
    if (x.sub) meta.push('<span class="fcpc-tag">' + esc(SUB[x.sub] || x.sub) + '</span>');
    if (x.dispatch && !x.dispatch.accepted_at && cardClass(x) !== 'done') meta.unshift('<span class="fcpc-tag warn">Réponse du chauffeur attendue</span>');
    if (x.review && x.review.n <= 3) meta.unshift('<span class="fcpc-tag bad">Avis ' + x.review.n + '/5</span>');
    if (x.extra && ['proposed', 'sent'].indexOf(x.extra.state) >= 0) meta.unshift('<span class="fcpc-tag gold">' + esc(x.extra.label) + (x.extra.amount ? ' · ' + x.extra.amount + ' €' : '') + '</span>');
    if (x.lost && ['requested', 'found', 'paid'].indexOf(x.lost.state) >= 0) meta.unshift('<span class="fcpc-tag gold">Objet oublié · ' + esc(x.lost.label) + '</span>');
    if (x.tier && x.tier !== 'standard') meta.unshift('<span class="fcpc-tag gold">' + esc((x.clientKind || '').split(' · ').pop()) + '</span>');
    else if (x.clientType === 'company') meta.unshift('<span class="fcpc-tag">Entreprise</span>');
    if (x.program) meta.unshift('<span class="fcpc-tag gold">' + esc(x.program) + '</span>');
    if (x.pending) meta.unshift('<span class="fcpc-tag bad">À valider' + (x.by ? ' · saisie ' + esc(x.by) : '') + '</span>');
    if (!x.dispatch && x.open && x.open.state === 'claimed') meta.unshift('<span class="fcpc-tag warn">Partenaire à confirmer</span>');
    if (!x.dispatch && x.auto && x.auto.state === 'offering') meta.unshift('<span class="fcpc-tag g">Recherche chauffeur ' + x.auto.attempt + '/' + x.auto.max + '</span>');
    if (!x.dispatch && x.auto && x.auto.state === 'failed') meta.unshift('<span class="fcpc-tag bad">Aucun chauffeur trouvé</span>');
    if (x.range) meta.push('<span class="fcpc-tag g">' + esc(rg(x.range)) + '</span>');
    if (x.hours) meta.push('<span class="fcpc-tag">' + x.hours + ' h</span>');
    if (x.chatCount) meta.push('<span class="fcpc-tag g">' + x.chatCount + ' message' + (x.chatCount > 1 ? 's' : '') + '</span>');
    if (x.pax) meta.push('<span class="fcpc-tag">' + x.pax + ' pass.</span>');
    if (x.bags) meta.push('<span class="fcpc-tag">' + x.bags + ' bag.</span>');
    if (x.flight) meta.push('<span class="fcpc-tag g">Vol ' + esc(x.flight) + '</span>');
    if (x.greeters) meta.unshift(grTag(x));
    if (x.train) meta.push('<span class="fcpc-tag g">Train ' + esc(x.train) + '</span>');
    if (CAN.finance && x.finance && x.finance.pct != null) meta.push('<span class="fcpc-tag ' + (x.finance.pct < 20 ? 'bad' : 'ok') + '">Marge ' + x.finance.pct + ' %</span>');
    if (x.paid) meta.push('<span class="fcpc-tag ok">Payé ' + money(x.paid.amount) + (x.paid.live ? '' : ' (test)') + '</span>');
    else if (x.total) meta.push('<span class="fcpc-tag">' + esc(x.total) + '</span>');
    var steps = RIDE.map(function (s) {
      return '<button data-ride="' + esc(x.ref) + '" data-s="' + s[0] + '"' + (at[s[0]] ? ' class="on"' : '') + (CAN.dispatch ? '' : ' disabled') + '>' + s[1] + (at[s[0]] ? '<small>' + hm(at[s[0]]) + '</small>' : '') + '</button>';
    }).join('');
    var acts = '';
    if (x.pending && (CAN.manage || CAN.validate)) acts += '<button class="fcpc-btn sm pri" data-validate="' + esc(x.ref) + '">Valider la course</button>';
    if (!x.dispatch && CAN.dispatch && x.category !== 'private' && cardClass(x) !== 'done' && ['rejected', 'expired', 'closed'].indexOf(x.status) < 0) acts += '<button class="fcpc-btn sm gold" data-open="' + esc(x.ref) + '">Trouver un chauffeur</button>';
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

  function assign(ref, driver, sel, force) {
    if (sel) sel.disabled = true;
    api('assign', { ref: ref, driver: driver, force: !!force }).then(function (r) {
      if (sel) sel.disabled = false;
      if (!r.ok && r.blocked && CAN.manage && !force) {
        if (confirm(r.message + '\n\nAffecter quand même, sous votre responsabilité ?')) return assign(ref, driver, sel, true);
        rerender(); return;
      }
      if (!r.ok) { toast(r.message || 'Affectation impossible.'); rerender(); return; }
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
      (x.greeter === 'go' || x.greeter === 'both' ? '\nService Greeter : un agent spécialisé prend en charge le client à l’aéroport.' : '') +
      (x.greeters && x.greeters.meets && x.dispatch.accepted_at ? '\nGreeter : ' + [x.greeters.meets.who, x.greeters.meets.phone].filter(Boolean).join(' · ') : '') +
      '\nCourse en compte : rien à encaisser auprès du client, la Maison vous règle.' +
      '\n\nVotre lien de course (statuts : en route, sur place, à bord, terminée) :\n' + x.driverLink + '\n\nFrench Class Prestige — L’art d’accompagner';
    window.open('https://wa.me/' + waDigits(x.dispatch.phone) + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  }
  function rerender() {
    if (S.tab === 'today') renderBoard(); else if (S.tab === 'week') renderCal();
    if (S.tab === 'list') renderList();
    if (S.tab === 'finance' && S.fin) renderFinance();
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
    if (x.category === 'private') return false; // projets sur mesure : onglet Conciergerie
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

  /* ---------- Conciergerie : projets sur mesure des clients (voyage, expérience, conciergerie, événement, hébergement) ---------- */
  var KIND = { voyage: 'Voyage sur mesure', experience: 'Expérience privée', conciergerie: 'Conciergerie', evenement: 'Événement', hebergement: 'Hébergement' };
  var CSTEPS = [['new', 'Nouvelles demandes', ['new']], ['work', 'En préparation', ['qualified', 'quote_draft']], ['sent', 'Proposition envoyée', ['quote_sent']], ['ok', 'Confirmées', ['accepted', 'mission']], ['end', 'Terminées', ['closed', 'rejected', 'expired']]];
  function loadConcierge(silent) {
    if (!silent) main().innerHTML = '<div class="fcpc-loading">Chargement des demandes…</div>';
    api('enquiries').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Lecture impossible.') + '</div>'; return; }
      S.list = r.items || []; S.drivers = r.drivers || S.drivers; if (S.tab === 'concierge') renderConcierge();
    });
  }
  // Quatre vues : projets sur mesure, transport sur devis (Van VIP, Sprinter, groupes), partenaires, transporteurs.
  function renderConcierge() {
    var v = S.csView || 'requests';
    var projects = S.list.filter(function (x) { return x.category === 'private'; });
    var transport = S.list.filter(function (x) { return x.category !== 'private' && x.sourcing; });
    var P = S.csP || [], isT = function (p) { return (p.kinds || []).some(function (k) { return k === 'vip' || k === 'coach'; }); };
    var chip = function (k, l) { return '<button data-cs-view="' + k + '"' + (v === k ? ' class="on"' : '') + '>' + l + '</button>'; };
    var h = '<div class="fcpc-head"><div><h2>Conciergerie</h2><div class="fcpc-sub">Demandes sur mesure et transports sur devis, confiés à vos partenaires sans l’identité du client</div></div>' +
      '<div class="fcpc-chips">' + chip('requests', 'Projets · ' + projects.length) + chip('transport', 'Transport sur devis · ' + transport.length) +
      chip('partners', 'Partenaires' + (S.csP ? ' · ' + P.filter(function (p) { return !isT(p); }).length : '')) + chip('carriers', 'Transporteurs' + (S.csP ? ' · ' + P.filter(isT).length : '')) + '</div></div>';
    if (v === 'partners' || v === 'carriers') { main().innerHTML = h + csPartnersView(v === 'carriers'); return; }
    var all = v === 'transport' ? transport : projects;
    if (!all.length) { main().innerHTML = h + '<div class="fcpc-empty">' + (v === 'transport' ? 'Aucune demande de transport sur devis. Les réservations Van VIP, Sprinter VIP et groupes (minibus, autocar) arrivent ici.' : 'Aucun projet pour le moment. Les demandes de voyage, d’expérience, de conciergerie, d’événement et d’hébergement arrivent ici.') + '</div>'; return; }
    h += '<div class="fcpc-kanban">' + CSTEPS.map(function (st) {
      var col = all.filter(function (x) { return st[2].indexOf(x.status) >= 0; }).sort(function (a, b) { return (b.created || '').localeCompare(a.created || ''); });
      return '<div class="fcpc-kcol"><div class="fcpc-kh">' + st[1] + ' · ' + col.length + '</div>' + (col.length ? col.map(function (x) {
        var tr = v === 'transport';
        return '<button type="button" class="fcpc-kcard' + (x.status === 'new' ? ' new' : '') + '" data-open="' + esc(x.ref) + '"><span class="fcpc-tag gold">' + esc(tr ? (x.sourcing.label || 'Transport sur devis').replace('Transport sur devis · ', '') : (KIND[x.sub] || 'Projet')) + '</span>' +
          '<b>' + esc(tr ? shortPlace(x.origin) + ' → ' + shortPlace(x.destination) : (x.destination || 'Destination à préciser')) + '</b><span>' + esc(x.client || '—') + (x.pax ? ' · ' + x.pax + ' pers.' : '') + '</span>' +
          '<small>' + (x.date ? (tr ? esc(longDate(x.date)) + (x.time ? ' à ' + esc(x.time) : '') : 'À partir du ' + esc(longDate(x.date))) : 'Dates à préciser') + '</small>' +
          (x.sourcing && (x.sourcing.sent.length || x.sourcing.quotes.length) ? '<small><b>' + x.sourcing.sent.length + ' partenaire(s) sollicité(s) · ' + x.sourcing.quotes.length + ' proposition(s)</b></small>' : '') +
          (x.wishes ? '<em>' + esc(x.wishes.length > 140 ? x.wishes.slice(0, 139) + '…' : x.wishes) + '</em>' : '') +
          '<small>Reçue le ' + esc(shortDate((x.created || '').slice(0, 10))) + ' · <code>' + esc(x.ref) + '</code></small></button>';
      }).join('') : '<p class="fcpc-note">—</p>') + '</div>';
    }).join('') + '</div>';
    main().innerHTML = h;
  }
  function shortPlace(a) { a = String(a || '—'); var i = a.indexOf(','); return i > 0 ? a.slice(0, i) : a; }
  /* Conciergerie : brief anonyme → partenaires → propositions → offres au client, au nom de la Maison. */
  function csLoad(cb) { api('concierge/partners').then(function (j) { if (j.ok) { S.csP = j.partners; S.csKinds = j.kinds; } if (cb) cb(); }); }
  function csBlock(x) {
    var Q = x.sourcing || { quotes: [], sent: [], offers: [] };
    if (!S.csP) { csLoad(function () { if (S.open === x.ref) openDrawer(x.ref); }); }
    var P = S.csP || [], K = S.csKinds || {}, sug = Q.suggest || [];
    var rank = function (p) { var r = 9; (p.kinds || []).forEach(function (k) { var i = sug.indexOf(k); if (i >= 0 && i < r) r = i; }); return r; };
    var list = P.slice().sort(function (a, b) { return rank(a) - rank(b) || a.name.localeCompare(b.name); });
    var sentTo = {}; (Q.sent || []).forEach(function (s) { sentTo[s.partner] = s; });
    var ag = Q.how === 'agency' && !Q.vehicle;
    var h = (Q.vehicle ? '<h3>Transport sur devis · ' + esc((Q.label || '').replace('Transport sur devis · ', '')) + '</h3><p class="fcpc-note">Demande hors grille : sollicitez vos transporteurs, composez votre prix, le client choisit et règle en ligne. Vous pouvez aussi affecter un de vos chauffeurs plus bas.</p>' : '<h3>Qui vend ?</h3><div class="fcpc-chips"><button data-cs-mode="maison" data-ref="' + esc(x.ref) + '"' + (ag ? '' : ' class="on"') + '>La Maison (sa marge, paiement en ligne)</button><button data-cs-mode="agency" data-ref="' + esc(x.ref) + '"' + (ag ? ' class="on"' : '') + '>L’agence partenaire (commission)</button></div>') +
      (Q.vehicle ? '' : '<p class="fcpc-note">' + (ag ? 'Voyage ou hébergement : l’agence immatriculée Atout France vend et facture le client ; la Maison perçoit sa commission.' : 'Conciergerie, table, expérience : la Maison vend en son nom, fixe son prix et encaisse en ligne.') + '</p>') +
      '<h3>Confier à nos partenaires</h3><p class="fcpc-note">Le partenaire reçoit ce brief et un lien pour répondre. Jamais le nom, l’e-mail ni le téléphone du client : relisez avant d’envoyer.</p>' +
      '<label class="fcpc-f"><span>Brief envoyé aux partenaires</span><textarea id="cs-brief" rows="7" style="width:100%;font:14px Jost">' + esc(Q.brief || Q.draft || '') + '</textarea></label>';
    h += !P.length ? '<p class="fcpc-note">Aucun partenaire dans l’annuaire. <button class="fcpc-btn sm" data-cs-partners="1">Ajouter des partenaires</button></p>' :
      '<div class="fcpc-csp">' + list.map(function (p) {
        var s = sentTo[p.id];
        return '<label class="fcpc-ck"><input type="checkbox" data-csp="' + esc(p.id) + '"' + (rank(p) < 9 && !s ? ' checked' : '') + '> <b>' + esc(p.name) + '</b> <small>' + esc((p.kinds || []).map(function (k) { return K[k] || k; }).join(' · ')) + (p.zone ? ' · ' + esc(p.zone) : '') + (s ? ' · envoyé le ' + esc(shortDate(s.at.slice(0, 10))) : '') + '</small></label>';
      }).join('') + '</div><div class="fcpc-acts"><button class="fcpc-btn pri" data-cs-send="' + esc(x.ref) + '" data-ch="email">Envoyer par e-mail</button><button class="fcpc-btn gold" data-cs-send="' + esc(x.ref) + '" data-ch="whatsapp">Préparer les WhatsApp</button></div>' +
      (S.csWa && S.csWa.ref === x.ref ? '<div class="fcpc-acts">' + S.csWa.list.map(function (w) { return '<a class="fcpc-btn sm gold" target="_blank" rel="noopener" href="' + esc(w.url) + '">WhatsApp · ' + esc(w.name) + '</a>'; }).join('') + '</div>' : '');
    var quotes = Q.quotes || [];
    h += '<h3>Propositions reçues · ' + quotes.length + '</h3>';
    if (!quotes.length) h += '<p class="fcpc-note">Les réponses des partenaires arrivent ici (vous êtes aussi prévenu par e-mail).</p>';
    else {
      var off = {}; (Q.offers || []).forEach(function (o) { off[o.i] = o; });
      h += quotes.map(function (q, i) {
        var o = off[i], cp = o ? o.price : Math.ceil(q.price * 1.2), pp = (S.csP || []).filter(function (p) { return p.id === q.partner; })[0] || {}, pct = o && o.pct != null ? o.pct : (pp.commission || 10);
        return '<div class="fcpc-quote"><div class="fcpc-row"><b>' + esc(q.name) + '</b><span>Prix net : ' + money(q.price * 100) + (q.valid ? ' · valable ' + esc(q.valid) : '') + '</span></div>' +
          '<label class="fcpc-ck"><input type="checkbox" data-csq="' + i + '"' + (o || !Q.offers || !Q.offers.length ? ' checked' : '') + '> Proposer au client</label>' +
          '<label class="fcpc-f"><span>Titre pour le client</span><input data-cst="' + i + '" value="' + esc(o ? o.title : 'Proposition ' + (i + 1)) + '"></label>' +
          '<label class="fcpc-f"><span>Texte pour le client (retirez le nom du partenaire)</span><textarea data-csx="' + i + '" rows="5" style="width:100%;font:14px Jost">' + esc(o ? o.text : q.text) + '</textarea></label>' +
          (ag ? '<div class="fcpc-row"><span>Prix de l’agence au client : <b>' + money(q.price * 100) + '</b>' + (pp.atout ? ' · ' + esc(pp.atout) : ' · <span style="color:#8c2f2f">n° Atout France manquant dans l’annuaire</span>') + '</span><label class="fcpc-f" style="max-width:160px"><span>Commission (%)</span><input data-cspct="' + i + '" inputmode="decimal" value="' + String(pct).replace('.', ',') + '"></label><span class="fcpc-note">≈ ' + money(q.price * pct) + ' pour la Maison</span></div></div>'
            : '<div class="fcpc-row"><label class="fcpc-f" style="max-width:200px"><span>Prix client TTC (€)</span><input data-csp2="' + i + '" data-net="' + q.price + '" inputmode="decimal" value="' + String(cp).replace('.', ',') + '"></label><span class="fcpc-note" data-csm="' + i + '">Marge : ' + money((cp - q.price) * 100) + '</span></div></div>');
      }).join('') + '<div class="fcpc-acts"><button class="fcpc-btn pri" data-cs-offer="' + esc(x.ref) + '">Envoyer les propositions au client</button></div>';
    }
    if (Q.offers && Q.offers.length) h += '<p class="fcpc-note">' + Q.offers.length + ' proposition(s) envoyée(s) au client' + (Q.pick != null && Q.offers[Q.pick] ? ' · <b>choisie : ' + esc(Q.offers[Q.pick].title) + '</b>' : ' · en attente de son choix') + '.</p>';
    if (Q.commission) h += '<div class="fcpc-acts"><span class="fcpc-tag ' + (Q.commission.state === 'received' ? 'ok' : 'warn') + '">Commission ' + money(Q.commission.amount * 100) + ' · ' + (Q.commission.state === 'received' ? 'perçue' : 'à percevoir') + '</span>' + (Q.commission.state === 'received' ? '' : '<button class="fcpc-btn sm" data-cs-comm="' + esc(x.ref) + '">Commission reçue</button>') + '</div>';
    return h;
  }
  function csClick(t) {
    var a;
    if ((a = t.getAttribute('data-cs-send'))) {
      var ids = []; main().ownerDocument.querySelectorAll('[data-csp]').forEach(function (i) { if (i.checked) ids.push(i.getAttribute('data-csp')); });
      var ch = t.getAttribute('data-ch'); t.disabled = true;
      api('concierge/send', { ref: a, ids: ids, brief: document.getElementById('cs-brief').value, channel: ch }).then(function (j) {
        t.disabled = false;
        if (!j.ok) { toast(j.message || 'Envoi impossible.'); return; }
        if (ch === 'whatsapp') S.csWa = { ref: a, list: j.wa || [] };
        toast(ch === 'whatsapp' ? 'Touchez chaque bouton WhatsApp pour envoyer.' : j.sent + ' partenaire(s) sollicité(s).' + (j.errors && j.errors.length ? ' ' + j.errors.join(', ') : ''));
        loadConcierge(true); setTimeout(function () { if (S.open === a) openDrawer(a); }, 900);
      });
      return true;
    }
    if ((a = t.getAttribute('data-cs-offer'))) {
      var offers = [], d = document;
      d.querySelectorAll('[data-csq]').forEach(function (c) { if (!c.checked) return; var i = c.getAttribute('data-csq'), pr = d.querySelector('[data-csp2="' + i + '"]'), pc = d.querySelector('[data-cspct="' + i + '"]'); offers.push({ i: +i, title: d.querySelector('[data-cst="' + i + '"]').value, text: d.querySelector('[data-csx="' + i + '"]').value, price: pr ? +String(pr.value).replace(',', '.') : 1, pct: pc ? +String(pc.value).replace(',', '.') : '' }); });
      if (!offers.length) { toast('Cochez au moins une proposition.'); return true; }
      if (!confirm('Envoyer ' + offers.length + ' proposition(s) au client, au nom de French Class Prestige ?')) return true;
      t.disabled = true;
      api('concierge/offer', { ref: a, offers: offers }).then(function (j) { t.disabled = false; toast(j.ok ? 'Propositions envoyées au client.' : (j.message || 'Envoi impossible.')); if (j.ok) { loadConcierge(true); setTimeout(function () { if (S.open === a) openDrawer(a); }, 900); } });
      return true;
    }
    if ((a = t.getAttribute('data-cs-mode'))) { var rf = t.getAttribute('data-ref'); api('concierge/mode', { ref: rf, mode: a }).then(function (j) { if (j.ok) { loadConcierge(true); setTimeout(function () { if (S.open === rf) openDrawer(rf); }, 700); } }); return true; }
    if ((a = t.getAttribute('data-cs-comm'))) { api('concierge/mode', { ref: a, commission: 1 }).then(function (j) { toast(j.ok ? 'Commission notée comme perçue.' : 'Action impossible.'); if (j.ok) { loadConcierge(true); setTimeout(function () { if (S.open === a) openDrawer(a); }, 700); } }); return true; }
    if (t.getAttribute('data-cs-partners')) { S.csView = 'partners'; closeDrawerIfAny(); go('concierge'); return true; }
    if (t.getAttribute('data-cs-view')) { S.csView = t.getAttribute('data-cs-view'); renderConcierge(); return true; }
    if ((a = t.getAttribute('data-cs-edit'))) { S.csEdit = a === 'none' ? '' : a; renderConcierge(); return true; }
    if ((a = t.getAttribute('data-cs-del'))) { if (!confirm('Retirer ce partenaire de l’annuaire ?')) return true; api('concierge/partners', { id: a, delete: 1 }).then(function (j) { if (j.ok) { S.csP = j.partners; renderConcierge(); } }); return true; }
    if (t.getAttribute('data-cs-save')) {
      var b = { id: S.csEdit && S.csEdit !== 'new' ? S.csEdit : '', kinds: [] };
      ['name', 'contact', 'email', 'phone', 'zone', 'notes', 'atout', 'commission'].forEach(function (k) { b[k] = document.getElementById('csf-' + k).value; });
      document.querySelectorAll('[data-csk]').forEach(function (i) { if (i.checked) b.kinds.push(i.getAttribute('data-csk')); });
      t.disabled = true;
      api('concierge/partners', b).then(function (j) { t.disabled = false; if (!j.ok) { toast(j.message || 'Enregistrement impossible.'); return; } S.csP = j.partners; S.csEdit = ''; renderConcierge(); toast('Partenaire enregistré.'); });
      return true;
    }
    return false;
  }
  function closeDrawerIfAny() { var d = document.getElementById('fcpc-drawer'); if (d) d.classList.remove('open'); S.open = null; }
  document.addEventListener('input', function (e) { var i = e.target; if (!i.getAttribute || !i.getAttribute('data-csp2')) return; var m = document.querySelector('[data-csm="' + i.getAttribute('data-csp2') + '"]'), v = +String(i.value).replace(',', '.'), n = +i.getAttribute('data-net'); if (m && v > 0) m.textContent = 'Marge : ' + money((v - n) * 100) + ' (' + Math.round((v - n) / v * 100) + ' %)'; });
  function csPartnersView(carriers) {
    var P0 = S.csP, K = S.csKinds || {};
    var isT = function (p) { return (p.kinds || []).some(function (k) { return k === 'vip' || k === 'coach'; }); };
    var P = P0 ? P0.filter(function (p) { return carriers ? isT(p) : !isT(p); }) : P0;
    if (!P) { csLoad(renderConcierge); return '<div class="fcpc-loading">Chargement…</div>'; }
    var e = S.csEdit, cur = e && e !== 'new' ? P0.filter(function (p) { return p.id === e; })[0] || {} : { kinds: carriers ? ['vip', 'coach'] : [] };
    var h = '<div class="fcpc-acts"><button class="fcpc-btn pri" data-cs-edit="new">+ Ajouter ' + (carriers ? 'un transporteur' : 'un partenaire') + '</button></div>';
    if (e) {
      var f = function (k, l, ph) { return '<label class="fcpc-f"><span>' + l + '</span><input id="csf-' + k + '" value="' + esc(cur[k] || '') + '" placeholder="' + esc(ph || '') + '"></label>'; };
      h += '<div class="fcpc-payout" style="padding:14px"><div class="fcpc-grid">' + f('name', 'Nom du partenaire') + f('contact', 'Interlocuteur') + f('email', 'E-mail') + f('phone', 'Téléphone (WhatsApp)') + f('zone', carriers ? 'Flotte et zone' : 'Zone ou spécialité', carriers ? 'Ex. 2 Sprinter VIP, minibus 19 places, autocar 53 places · Île-de-France' : 'Ex. Amérique du Sud, Côte d’Azur, Paris 8e') + (carriers ? '' : f('atout', 'N° Atout France (agences de voyages)', 'IM075…') + f('commission', 'Commission pour la Maison (%)', 'Ex. 10')) + f('notes', 'Notes internes') + '</div>' +
        '<div class="fcpc-csp">' + Object.keys(K).map(function (k) { return '<label class="fcpc-ck"><input type="checkbox" data-csk="' + k + '"' + ((cur.kinds || []).indexOf(k) >= 0 ? ' checked' : '') + '> ' + esc(K[k]) + '</label>'; }).join('') + '</div>' +
        '<div class="fcpc-acts"><button class="fcpc-btn pri" data-cs-save="1">Enregistrer</button><button class="fcpc-btn" data-cs-edit="none">Annuler</button></div></div>';
    }
    if (!P.length) return h + '<div class="fcpc-empty">' + (carriers ? 'Ajoutez vos transporteurs : sociétés de Van VIP, de Sprinter VIP, de minibus et d’autocars. Les demandes de transport sur devis leur seront envoyées selon le véhicule demandé.' : 'Ajoutez vos agences de voyages, conciergeries, conciergeries Airbnb, restaurants et prestataires d’événements : les demandes des clients leur seront proposées selon leur spécialité.') + '</div>';
    return h + '<table class="fcpc-table"><thead><tr><th>Partenaire</th><th>Spécialités</th><th>Contact</th><th></th></tr></thead><tbody>' + P.map(function (p) {
      return '<tr><td><b>' + esc(p.name) + '</b>' + (p.zone ? '<br><small>' + esc(p.zone) + '</small>' : '') + (p.atout ? '<br><small>' + esc(p.atout) + (p.commission ? ' · commission ' + p.commission + ' %' : '') + '</small>' : '') + '</td><td>' + esc((p.kinds || []).map(function (k) { return K[k] || k; }).join(', ')) + '</td><td>' + esc([p.contact, p.email, p.phone].filter(Boolean).join(' · ')) + '</td>' +
        '<td><button class="fcpc-btn sm" data-cs-edit="' + esc(p.id) + '">Modifier</button><button class="fcpc-btn sm" data-cs-del="' + esc(p.id) + '">Retirer</button></td></tr>';
    }).join('') + '</tbody></table>';
  }
  /* Objet oublié : suivi dans la fiche de la course. */
  function lostBlock(x) {
    var L = x.lost; if (!L) return '';
    var act = function (step, label, pri) { return '<button class="fcpc-btn sm' + (pri ? ' pri' : '') + '" data-lost="' + esc(x.ref) + '" data-step="' + step + '">' + label + '</button>'; };
    return '<h3>Objet oublié</h3><dl class="fcpc-kv">' + kv('Objet', L.object) + kv('Suivi', L.label) + kv('Restitution', L.address + (L.when ? ' · ' + L.when : '')) +
      (CAN.finance ? kv('Montants', money(L.price * 100) + ' payés par le client · ' + money(L.pay * 100) + ' pour le chauffeur') : '') + '</dl>' +
      (CAN.dispatch ? '<div class="fcpc-acts">' + (L.state === 'requested' ? act('found', 'Le chauffeur l’a trouvé', true) + act('not_found', 'Pas trouvé') : '') + (L.state === 'found' ? act('not_found', 'Finalement pas trouvé') : '') + (L.state === 'paid' ? act('returned', 'Objet rendu', true) : '') + '</div>' : '');
  }
  // Supplément de mise à disposition : relevé du compteur, détail du calcul, validation du gérant.
  // ---------- Encaisser : course réservée par téléphone, WhatsApp ou sur place ----------
  var PAY_HOW = [['transfer', 'Virement'], ['cash', 'Espèces'], ['terminal', 'Terminal de paiement'], ['cheque', 'Chèque'], ['other', 'Autre']];
  var COL_ST = { paid: ['Payé', 'ok'], pending: ['Lien envoyé · en attente', 'warn'], expired: ['Lien expiré', ''], failed: ['Échoué', 'bad'], refunded: ['Remboursé', ''], partially_refunded: ['Remboursé en partie', 'warn'], offered: ['Offert', 'gold'], cancelled: ['Annulé', ''] };
  function collectBlock(x) {
    if (!(CAN.finance || CAN.manage)) return '';
    var f = x.finance || {}, P = x.payments || [], paid = x.paid ? x.paid.amount : 0;
    var due = f.price != null ? Math.round(f.price * 100) - paid : 0;
    var val = due > 0 ? String(due / 100).replace('.', ',') : '';
    if (f.offered) return '<h3>Encaisser</h3><p class="fcpc-note"><span class="fcpc-tag gold">Offerte au client</span> Rien à encaisser : la Maison règle le chauffeur (' + esc(f.cost != null ? money(Math.round(f.cost * 100)) : 'montant à saisir') + ').</p>';
    if (x.ret && x.ret.of && f.price === 0) return '<h3>Encaisser</h3><p class="fcpc-note">Retour compris dans le prix de la course ' + esc(x.ret.of) + ' : rien à encaisser.</p>';
    var h = '<h3>Encaisser</h3>';
    if (P.length) {
      h += '<dl class="fcpc-kv">' + P.map(function (p) { var st = COL_ST[p.status] || [p.status, '']; return '<dt>' + esc(money(p.amount)) + '</dt><dd><span class="fcpc-tag ' + st[1] + '">' + esc(st[0]) + '</span> ' + esc(p.how) + (p.live ? '' : ' (test)') + (p.at ? ' · ' + esc(shortStamp(p.at)) : '') + '</dd>'; }).join('') + '</dl>';
    }
    if (paid && f.price != null && due <= 0) return h + '<p class="fcpc-note">La course est réglée.</p>';
    if (paid && due > 0) h += '<p class="fcpc-note">Déjà réglé : ' + esc(money(paid)) + '. Reste à encaisser : ' + esc(money(due)) + '.</p>';
    h += '<div class="fcpc-grid"><label class="fcpc-f"><span>Montant TTC (€)</span><input type="text" inputmode="decimal" id="col-amt" value="' + esc(val) + '" placeholder="Ex. 120"></label>' +
      '<label class="fcpc-f"><span>E-mail du client</span><input type="email" id="col-mail" value="' + esc(x.email || '') + '" placeholder="Pour recevoir le lien"></label></div>' +
      '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-collect="' + esc(x.ref) + '" data-step="link">Envoyer le lien de paiement</button>' +
      '<button class="fcpc-btn sm" data-collect="' + esc(x.ref) + '" data-step="manualopen">Déjà réglé autrement</button></div>' +
      '<p class="fcpc-note">Le client reçoit un lien Stripe sécurisé, valable 24 heures, par e-mail et sur WhatsApp. Il saisit sa carte lui-même : personne à la Maison ne voit ses données. La course passe « Payé » d’elle-même dès le règlement.</p>';
    if (S.colManual === x.ref) {
      h += '<div class="fcpc-payout" style="padding:14px"><div class="fcpc-grid"><label class="fcpc-f"><span>Moyen de paiement</span><select id="col-how">' + PAY_HOW.map(function (m) { return '<option value="' + m[0] + '">' + m[1] + '</option>'; }).join('') + '</select></label>' +
        '<label class="fcpc-f"><span>Précision (facultatif)</span><input id="col-note" maxlength="200" placeholder="Ex. virement reçu le 7/12, réf. banque…"></label></div>' +
        '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-collect="' + esc(x.ref) + '" data-step="manual">Enregistrer comme payé</button></div></div>';
    }
    if (S.colLink && S.colLink.ref === x.ref) {
      h += '<div class="fcpc-payout" style="padding:14px"><p class="fcpc-note" style="margin-top:0">' + (S.colLink.mailed ? 'E-mail envoyé au client. ' : 'Aucun e-mail envoyé (adresse manquante). ') + 'Vous pouvez aussi lui transmettre le lien :</p>' +
        '<div class="fcpc-acts">' + (/wa\.me\/\d{8,}/.test(S.colLink.wa) ? '<a class="fcpc-btn sm gold" target="_blank" rel="noopener" href="' + esc(S.colLink.wa) + '">Envoyer sur WhatsApp</a>' : '') +
        '<button class="fcpc-btn sm" data-copied="Message copié : collez-le dans un SMS." data-copy="' + esc(S.colLink.text) + '">Copier le message (SMS)</button>' +
        '<button class="fcpc-btn sm" data-copied="Lien de paiement copié." data-copy="' + esc(S.colLink.url) + '">Copier le lien seul</button></div></div>';
    }
    return h;
  }
  function shortStamp(iso) { var d = new Date(iso); return isNaN(d) ? '' : d.toLocaleDateString('fr-FR', { day: 'numeric', month: 'short' }) + ' ' + d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' }); }
  function collectClick(t) {
    var a = t.getAttribute('data-collect'); if (!a) return false;
    var st = t.getAttribute('data-step'), v = function (id) { var e = document.getElementById(id); return e ? e.value.trim() : ''; };
    if (st === 'manualopen') { S.colManual = S.colManual === a ? '' : a; openDrawer(a); return true; }
    var amt = v('col-amt');
    if (!amt) { toast('Indiquez le montant TTC.'); return true; }
    if (st === 'manual' && !window.confirm('Enregistrer ' + amt + ' € comme déjà réglés par le client ? Le montant compte dans les finances.')) return true;
    t.disabled = true;
    var body = st === 'link' ? { ref: a, step: 'link', amount: amt, email: v('col-mail'), mail: !!v('col-mail') } : { ref: a, step: 'manual', amount: amt, method: v('col-how'), note: v('col-note') };
    api('collect', body).then(function (r) {
      t.disabled = false;
      if (!r.ok) { toast(r.message || 'Action impossible.'); return; }
      if (st === 'link') {
        S.colLink = { ref: a, url: r.url, wa: r.wa, text: r.text, mailed: r.mailed };
        toast(r.mailed ? 'Lien envoyé par e-mail. Vous pouvez aussi l’envoyer sur WhatsApp.' : 'Lien créé : envoyez-le sur WhatsApp ou par SMS.');
      } else { S.colManual = ''; toast('Règlement enregistré.'); }
      if (r.item) replaceItem(r.item);
      if (S.tab === 'list') loadList(); else loadBoard(true);
      setTimeout(function () { openDrawer(a); }, 500);
    });
    return true;
  }
  function extraBlock(x) {
    var E = x.extra, P = x.dispo; if (!P) return '';
    var n = function (v) { return Number(v || 0).toLocaleString('fr-FR'); };
    var h = '<h3>Mise à disposition · forfait</h3><dl class="fcpc-kv">' + kv('Forfait', (P.days > 1 ? P.days + ' jours × ' + P.hours + ' h' : P.hours + ' h') + ' · ' + n(P.km) + ' km inclus');
    if (!E) {
      h += kv('Compteur', 'Pas encore relevé par le chauffeur') + '</dl>';
      if (CAN.dispatch) h += '<div class="fcpc-acts" style="align-items:flex-end"><label class="fcpc-f" style="max-width:150px"><span>Compteur départ</span><input inputmode="numeric" id="fx-ks"></label><label class="fcpc-f" style="max-width:150px"><span>Compteur arrivée</span><input inputmode="numeric" id="fx-ke"></label><button class="fcpc-btn sm" data-extra="' + esc(x.ref) + '" data-step="record">Calculer</button></div>';
      return h;
    }
    h += kv('Compteur', n(E.km_start) + ' → ' + n(E.km_end) + ' km · ' + n(E.km_driven) + ' km parcourus') +
      (E.minutes ? kv('Durée réelle', Math.floor(E.minutes / 60) + ' h ' + ('0' + E.minutes % 60).slice(-2) + (E.over_min ? ' · ' + E.over_min + ' min au-delà du forfait' : '')) : '') +
      kv('Calcul', (E.lines && E.lines.length ? E.lines.join(' · ') : 'Dans le forfait (tolérances : 10 km et 15 min)')) +
      kv('Suivi', E.label + (E.by ? ' · relevé par ' + E.by : '')) + '</dl>';
    if (E.photo) h += '<a href="' + esc(C.api + 'extra-photo?ref=' + encodeURIComponent(x.ref) + '&_wpnonce=' + C.nonce) + '" target="_blank" rel="noopener"><img alt="Compteur à l’arrivée" style="width:100%;max-height:200px;object-fit:cover;border-radius:6px;display:block" src="' + esc(C.api + 'extra-photo?ref=' + encodeURIComponent(x.ref) + '&_wpnonce=' + C.nonce) + '"></a>';
    if ((E.state === 'proposed' || E.state === 'none') && CAN.manage) {
      h += '<div class="fcpc-acts" style="align-items:flex-end"><label class="fcpc-f" style="max-width:150px"><span>Montant client TTC (€)</span><input inputmode="decimal" id="fx-amt" value="' + (E.amount || '') + '"></label><label class="fcpc-f" style="max-width:150px"><span>Part du chauffeur (€)</span><input inputmode="decimal" id="fx-pay" value="' + (E.pay || 0) + '"></label>' +
        '<button class="fcpc-btn sm pri" data-extra="' + esc(x.ref) + '" data-step="send">Envoyer au client</button>' + (E.state === 'proposed' ? '<button class="fcpc-btn sm" data-extra="' + esc(x.ref) + '" data-step="waive">Ne rien facturer</button>' : '') + '</div>' +
        '<p class="fcpc-note">Rien ne part sans vous. Le client reçoit le détail et règle en ligne ; la part du chauffeur s’ajoute à sa course une fois le supplément réglé.</p>';
    } else if (E.state === 'proposed') {
      h += '<p class="fcpc-note">En attente de la validation du gérant.</p>';
    } else if (E.state === 'sent' || E.state === 'paid') {
      h += '<dl class="fcpc-kv">' + kv('Envoyé au client', money((E.amount || 0) * 100) + (CAN.finance || CAN.manage ? ' · ' + money((E.pay || 0) * 100) + ' pour le chauffeur' : '')) + '</dl>' +
        (E.state === 'sent' && CAN.manage ? '<div class="fcpc-acts"><button class="fcpc-btn sm" data-extra="' + esc(x.ref) + '" data-step="waive">Annuler · ne rien facturer</button></div>' : '');
    }
    return h;
  }
  // Ouvre une fiche même si la liste des réservations n'a pas encore été chargée (Planning, Clients…).
  function openRef(ref, then) {
    var done = function () { openDrawer(ref); if (then && S.open === ref) then(); };
    if (findItem(ref)) return done();
    api('enquiries').then(function (r) { if (r.ok) S.list = r.items || []; if (findItem(ref)) done(); else toast('Réservation introuvable.'); });
  }
  // ---------- Fiche client (onglet Clients › Particuliers et contacts) ----------
  function openClient(id) {
    var c = (S.clients || []).filter(function (x) { return x.id === id; })[0];
    if (!c) { if (!S.clientsAt) ensureClients(function () { if ((S.clients || []).some(function (x) { return x.id === id; })) openClient(id); }); return; }
    var d = document.getElementById('fcpc-drawer'), canCreate = CAN.manage || CAN.create;
    S.open = 'client:' + id;
    var tl = (S.clTiers || []).filter(function (x) { return x.id === c.tier; })[0];
    var name = (c.first + ' ' + c.last).trim() || 'Client';
    var mine = function (x) { return x.cid === id || x.bid === id || (!x.cid && ((c.email && x.email === c.email) || (c.phone && x.phone === c.phone))); };
    var draw = function () {
      if (S.open !== 'client:' + id) return;
      var rides = (S.list || []).filter(mine).sort(function (a, b) { return ((b.date || '') + (b.time || '')).localeCompare((a.date || '') + (a.time || '')); });
      var today = C.today, next = rides.filter(function (x) { return x.date && x.date >= today && ['closed', 'rejected', 'expired'].indexOf(x.status) < 0; }).reverse(), past = rides.filter(function (x) { return next.indexOf(x) < 0; });
      var line = function (x) {
        return '<button class="fcpc-clride" data-clref="' + esc(x.ref) + '" data-back="' + esc(id) + '"><span><b>' + esc(shortDate(x.date) || '—') + '</b> ' + esc(x.time || '') + (x.bid === id && x.cid !== id ? ' <small>· pour ' + esc(x.client) + '</small>' : '') + '<br><small>' + esc(x.origin || '—') + ' → ' + esc(x.destination || '—') + '</small></span><span>' + tag(x.status) + '</span></button>';
      };
      var statusHtml = canCreate ? '<h3>Statut</h3><div class="fcpc-chips">' + (S.clTiers || []).map(function (x) { return '<button class="fcpc-chip' + (x.id === c.tier ? ' on' : '') + '" data-cltierchip="' + esc(id) + '" data-v="' + x.id + '"' + (x.manager && !S.clMgr ? ' disabled title="Réservé au gérant"' : '') + '>' + esc(x.label.replace(/^Membre /, '')) + '</button>'; }).join('') + '</div><p class="fcpc-note">Le chauffeur voit ce statut sur ses courses. Silver, Gold et Signature sont attribués par le gérant.</p>' : '';
      var h = '<button class="x" data-act="close" aria-label="Fermer">×</button><div class="fcpc-sub">Fiche client</div>' +
        '<h2 style="font-size:28px;margin:6px 0 6px">' + esc(name) + '</h2><div>' + '<span class="fcpc-tag">' + (c.type === 'company' ? 'Entreprise' : 'Particulier') + '</span>' + (tl && c.tier !== 'standard' ? ' <span class="fcpc-tag gold">' + esc(tl.label) + '</span>' : '') + '</div>' +
        '<div class="fcpc-sub" style="margin-top:6px">' + esc(['Client depuis le ' + (c.since || '—'), c.referred_by ? 'recommandé par ' + c.referred_by : '', c.lang === 'en' ? 'English' : 'Français'].filter(Boolean).join(' · ')) + '</div>' +
        (c.seen || (c.stats || {}).rides ? '' : '<div class="fcpc-attn" style="margin-top:10px"><b>Compte préparé, pas encore ouvert.</b> ' + (c.referred_by ? 'Il retrouvera son statut et ses attentions à sa première connexion.' : 'S’il arrive par le lien d’invitation d’un client, la recommandation s’y rattachera d’elle-même.') + '</div>') +
        '<div class="fcpc-acts" style="margin-top:14px">' + (c.phone ? '<a class="fcpc-btn sm" href="tel:' + esc(c.phone.replace(/\s/g, '')) + '">Appeler</a><a class="fcpc-btn sm" target="_blank" rel="noopener" href="https://wa.me/' + waDigits(c.phone) + '">WhatsApp</a>' : '') + (c.email ? '<a class="fcpc-btn sm" href="mailto:' + esc(c.email) + '">E-mail</a>' : '') +
        (canCreate ? '<button class="fcpc-btn sm gold" data-clbook="' + esc(id) + '">Nouvelle course</button>' : '') + '</div>' +
        (S.deskP && S.deskP.id === id ? deskBlocks('c', id, S.deskP, statusHtml) : '<p class="fcpc-note">Chargement de la fiche…</p>') +
        '<h3>Coordonnées</h3><dl class="fcpc-kv">' + kv('Téléphone', c.phone || '—') + kv('E-mail', c.email || '—') + kv('Langue', c.lang === 'en' ? 'English' : 'Français') + kv('Client depuis', c.since || '—') + kv('Mon espace', c.invited ? 'Invité le ' + c.invited : 'Pas encore invité') + '</dl>' +
        (c.email && canCreate ? '<div class="fcpc-acts"><button class="fcpc-btn sm" data-clinv="' + esc(id) + '">' + (c.invited ? 'Renvoyer l’invitation' : 'Envoyer l’invitation') + '</button></div>' : '') +
        '<h3>Préférences à bord</h3>' + ((c.prefsList || []).length ? '<ul class="fcpc-clprefs">' + c.prefsList.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('') + '</ul>' : '<p class="fcpc-note">Aucune préférence renseignée.</p>') +
        '<h3>Courses' + (rides.length ? ' · ' + rides.length : '') + '</h3>' +
        (S.listFresh || S.list.length ? (rides.length ? (next.length ? '<div class="fcpc-sub" style="margin:0 0 6px">À venir</div>' + next.map(line).join('') : '') + (past.length ? '<div class="fcpc-sub" style="margin:12px 0 6px">Historique</div>' + past.map(line).join('') : '') : '<p class="fcpc-note">Aucune course pour ce client.</p>') : '<p class="fcpc-note">Chargement…</p>');
      d.innerHTML = h; d.classList.add('open'); d.scrollTop = 0;
    };
    draw();
    if (!(S.deskP && S.deskP.id === id)) deskProfile('c', id, function (r) { r.id = id; S.deskP = r; draw(); });
    if (!S.listFresh) api('enquiries').then(function (r) { if (r.ok) { S.list = r.items || []; S.listFresh = true; setTimeout(function () { S.listFresh = false; }, 60000); } draw(); });
  }
  function openDrawer(ref) {
    var x = findItem(ref); if (!x) return;
    S.open = ref;
    var d = document.getElementById('fcpc-drawer');
    var next = (x.next || []).filter(function (s) { return CAN.manage || CAN.validate || ['qualified', 'quote_draft', 'quote_sent'].indexOf(s) >= 0 || (s === 'mission' && CAN.dispatch); }).map(function (s) { return '<button class="fcpc-btn sm' + (s === 'accepted' || s === 'mission' ? ' pri' : '') + '" data-status="' + esc(x.ref) + '" data-s="' + s + '">' + esc(NEXT_LABEL[s] || s) + '</button>'; }).join(' ');
    var at = (x.ride && x.ride.at) || {};
    d.innerHTML = '<button class="x" data-act="close">×</button><div class="fcpc-sub"><code>' + esc(x.ref) + '</code></div>' +
      '<h2 style="font-size:28px;margin:6px 0 4px">' + esc(x.client || 'Client') + '</h2><div>' + tag(x.status) + (x.paid ? ' <span class="fcpc-tag ok">Payé ' + money(x.paid.amount) + (x.paid.live ? '' : ' (test)') + '</span>' : '') + '</div>' +
      '<h3>' + (x.category === 'private' ? 'Le projet' : 'La course') + '</h3><dl class="fcpc-kv">' +
      kv('Date', longDate(x.date) + (x.time ? ' à ' + x.time : '')) + kv('Prise en charge', x.origin) + kv('Destination', x.destination) +
      kv('Prestation', (SUB[x.sub] || x.sub || x.category) + (x.range ? ' · ' + rg(x.range) : '') + (x.hours ? ' · ' + x.hours + ' h' : '')) +
      kv('Passagers', (x.pax || '—') + (x.bags ? ' · ' + x.bags + ' bagage(s)' : '')) +
      (x.flight ? kv('Vol', x.flight) : '') + (x.train ? kv('Train', x.train) : '') + (x.total ? kv('Tarif', x.total) : '') + (x.co2 ? kv(x.co2.final ? 'CO₂' : 'CO₂ estimé', x.co2.label + (x.co2.km ? ' · ' + x.co2.km + ' km' : '')) : '') + (x.note ? kv('Note', x.note) : '') + (x.by ? kv('Saisie par', x.by) : '') + '</dl>' +
      (x.pending && (CAN.manage || CAN.validate) ? '<div class="fcpc-acts"><button class="fcpc-btn pri" data-validate="' + esc(x.ref) + '">Valider la course</button></div>' : '') +
      (x.pending && !(CAN.manage || CAN.validate) ? '<p class="fcpc-note">Course en attente de validation par le gérant.</p>' : '') +
      (x.phone ? '<div class="fcpc-acts" style="margin-top:10px"><button class="fcpc-btn sm gold" data-wa-client="' + esc(x.ref) + '">Confirmation au client sur WhatsApp</button></div>' : '') +
      (CAN.finance ? finBlock(x) : '') + collectBlock(x) +
      '<h3>Client</h3><div id="fcpc-attn"></div><dl class="fcpc-kv">' + kv('Statut', x.clientKind || '') + kv('Téléphone', x.phone) + kv('E-mail', x.email) + (x.booker ? kv('Réservé par', x.booker) : '') + '</dl>' +
      '<div class="fcpc-acts">' + (x.phone ? '<a class="fcpc-btn sm" href="tel:' + esc(x.phone.replace(/\s/g, '')) + '">Appeler</a><a class="fcpc-btn sm" target="_blank" rel="noopener" href="https://wa.me/' + waDigits(x.phone) + '">WhatsApp</a>' : '') +
      (x.email ? '<a class="fcpc-btn sm" href="mailto:' + esc(x.email) + '">E-mail</a>' : '') + '</div>' +
      (x.category === 'private' ? csBlock(x) + '<div style="display:none">' : (x.sourcing ? csBlock(x) : '')) +
      '<h3>Chauffeur</h3><div class="fcpc-side">' + driverSelect(x) +
      '<div class="fcpc-steps">' + RIDE.map(function (s) { return '<button data-ride="' + esc(x.ref) + '" data-s="' + s[0] + '"' + (at[s[0]] ? ' class="on"' : '') + (CAN.dispatch ? '' : ' disabled') + '>' + s[1] + (at[s[0]] ? '<small>' + hm(at[s[0]]) + '</small>' : '') + '</button>'; }).join('') + '</div>' +
      '<div class="fcpc-acts">' + (x.dispatch && x.dispatch.phone ? '<button class="fcpc-btn sm gold" data-wa-driver="' + esc(x.ref) + '">WhatsApp au chauffeur</button>' : '') +
      (x.dispatch ? '<span class="fcpc-note" style="margin:0 8px 0 0">' + (x.dispatch.accepted_at ? '✓ Acceptée par ' + esc(x.dispatch.name.split(' ')[0]) : 'En attente de l’acceptation de ' + esc(x.dispatch.name.split(' ')[0])) + '</span>' : '') +
      '<button class="fcpc-btn sm" data-copy="' + esc(x.driverLink) + '">Copier le lien chauffeur</button>' + (x.dispatch && CAN.dispatch ? '<button class="fcpc-btn sm" data-bon="' + esc(x.ref) + '">Renvoyer le bon de mission</button>' : '') + '</div>' + registerHint(x) + '</div>' +
      (x.category === 'private' ? '' : findBlock(x) + greeterBlock(x)) + rebookBlock(x) + (x.category === 'private' ? '</div>' : '') + lostBlock(x) + extraBlock(x) +
      (x.review ? '<h3>Avis du client</h3><dl class="fcpc-kv">' + kv('Note', '★★★★★'.slice(0, x.review.n) + '☆☆☆☆☆'.slice(0, 5 - x.review.n) + ' · ' + x.review.n + '/5') + (x.review.comment ? kv('Commentaire', x.review.comment) : '') + '</dl>' : '') +
      (x.reviewAsk ? '<h3>Demande d’avis</h3><dl class="fcpc-kv">' + kv('Envoyée le', new Date(x.reviewAsk.ask).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })) + (x.reviewAsk.reminder ? kv('Relance le', new Date(x.reviewAsk.reminder).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' })) : '') + kv('Page Google', x.reviewAsk.google ? 'Ouverte le ' + new Date(x.reviewAsk.google).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : 'Pas encore ouverte') + '</dl>' : '') +
      (next ? '<h3>Étape suivante</h3><div class="fcpc-acts">' + next + '</div>' : '') +
      (x.arrival ? '<h3>Arrivée du chauffeur</h3><a href="' + esc(C.api + 'arrival?ref=' + encodeURIComponent(x.ref) + '&_wpnonce=' + C.nonce) + '" target="_blank" rel="noopener"><img alt="Véhicule sur place" style="width:100%;max-height:260px;object-fit:cover;border-radius:6px;display:block" src="' + esc(C.api + 'arrival?ref=' + encodeURIComponent(x.ref) + '&_wpnonce=' + C.nonce) + '"></a><dl class="fcpc-kv">' +
        kv('Photo prise à', x.arrival.time) + kv('Position', x.arrival.gps ? x.arrival.lat.toFixed(5) + ', ' + x.arrival.lng.toFixed(5) + (x.arrival.acc ? ' (± ' + x.arrival.acc + ' m)' : '') : 'Refusée ou indisponible') + '</dl>' +
        (x.arrival.gps ? '<a class="fcpc-link" target="_blank" rel="noopener" href="https://www.google.com/maps?q=' + x.arrival.lat + ',' + x.arrival.lng + '">Voir sur la carte</a>' : '') : '') +
      (x.ride && x.ride.close ? '<h3>Clôture du chauffeur</h3><dl class="fcpc-kv">' + kv('Objet oublié', x.ride.close.lost ? 'Oui, à récupérer' : 'Non') +
        kv('Frais déclarés', [x.ride.close.wait ? 'attente ' + x.ride.close.wait + ' min' : '', x.ride.close.toll ? 'péage ' + eur(x.ride.close.toll) : '', x.ride.close.parking ? 'parking ' + eur(x.ride.close.parking) : ''].filter(Boolean).join(' · ') || 'Aucun') +
        (x.ride.close.note ? kv('Note', x.ride.close.note) : '') + '</dl>' : '') +
      (x.category === 'private' ? (x.wishes ? '<h3>Les envies du client</h3><p style="white-space:pre-line">' + esc(x.wishes) + '</p>' : '') : '<h3>Messages chauffeur ↔ client</h3><div id="fcpc-chat" data-ref="' + esc(x.ref) + '"><p class="fcpc-note">Chargement…</p></div>') +
      '<h3>Plus</h3><a class="fcpc-btn sm" href="' + esc(x.detailUrl) + '">Fiche complète (notes, messages, accès Mon espace du passager)</a>';
    d.classList.add('open');
    loadChat(x.ref);
    attnFill(x);
  }
  var CHAT = { ref: '', data: null };
  function loadChat(ref) {
    CHAT.ref = ref;
    api('chat?ref=' + encodeURIComponent(ref)).then(function (r) { if (CHAT.ref !== ref) return; CHAT.data = r.ok ? r : null; renderChat(r.ok ? '' : (r.message || 'Lecture impossible.')); });
  }
  function renderChat(err) {
    var box = document.getElementById('fcpc-chat'); if (!box) return;
    var D = CHAT.data || { msgs: [] }, h = ''; D.msgs = D.msgs || [];
    if (err) { box.innerHTML = '<p class="fcpc-note">' + esc(err) + '</p>'; return; }
    if (!D.msgs.length) h += '<p class="fcpc-note">' + (D.open ? 'Aucun message. Le client et le chauffeur peuvent s’écrire depuis Mon espace et l’application chauffeur, chacun dans sa langue.' : 'La messagerie s’ouvre dès qu’un chauffeur est affecté.') + '</p>';
    D.msgs.forEach(function (m) {
      var who = { client: 'Client', driver: 'Chauffeur', maison: 'La Maison' }[m.from] || m.from;
      h += '<div class="fcpc-msg ' + esc(m.from) + '"><b>' + who + '</b> · ' + hm(m.at) + '<br>' + esc(m.text) + (m.orig ? '<i>Original : ' + esc(m.orig) + '</i>' : '') + '</div>';
    });
    if (D.translate === false) h += '<p class="fcpc-note">Traduction inactive : aucun fournisseur IA n’est configuré dans WordPress (Réglages → Connecteurs IA).</p>';
    else if (D.trError) h += '<p class="fcpc-note" style="color:#9A3A2C">Traduction en échec : ' + esc(D.trError) + '. Vérifiez la clé Anthropic dans Réglages → Connecteurs IA.</p>';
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
  function loadDrivers() {
    S.fleetOn = false;
    api('drivers').then(function (r) { S.drivers = (r && r.drivers) || []; renderDrivers(); });
    if (CAN.manage || CAN.drivers) api('fleets').then(function (r) { if (r && r.ok) { S.fleets = r.fleets; if (S.tab === 'drivers' && !S.fleetOn && !DQ.on) renderDrivers(); } });
  }
  // ---------- Chauffeurs › Gestionnaires de flotte ----------
  function renderFleets() {
    var L = S.fleets || [];
    var h = '<div class="fcpc-head"><div><h2>Gestionnaires de flotte</h2><div class="fcpc-sub">Sociétés qui mettent plusieurs chauffeurs et véhicules au service de la Maison. Chacune a son espace : ses chauffeurs, leurs courses et leur rémunération, les pièces de la société. La Maison affecte toujours chaque course à un chauffeur précis.</div></div>' +
      '<div class="fcpc-nav"><button class="fcpc-btn" data-act="fleet-back">‹ Chauffeurs</button><button class="fcpc-btn" data-act="fleet-add">Ajouter une flotte</button><button class="fcpc-btn pri" data-act="fleet-save">Enregistrer</button></div></div>';
    h += '<table class="fcpc-table fcpc-drv"><thead><tr><th>Société</th><th>Contact</th><th>SIRET · adresse</th><th>TVA</th><th>Chauffeurs</th><th>Active</th><th></th></tr></thead><tbody id="fcpc-fleets">' +
      (L.length ? L.map(fleetRow).join('') : fleetRow({ id: '', name: '', active: true })) + '</tbody></table>' +
      '<p class="fcpc-note">Rattachez ensuite chaque chauffeur à sa flotte dans l’onglet Chauffeurs, colonne Flotte. Les pièces de la société arrivent dans le Classeur, rubrique Partenaires, à valider. Le relevé des chauffeurs d’une flotte est établi au nom de sa société.</p>';
    main().innerHTML = h;
  }
  function fleetRow(f) {
    var v = function (k) { return esc(f[k] || ''); };
    return '<tr data-id="' + v('id') + '"><td><input type="text" data-f="name" value="' + v('name') + '" placeholder="Raison sociale"></td>' +
      '<td><input type="text" data-f="contact" value="' + v('contact') + '" placeholder="Nom du gestionnaire"><input data-f="phone" type="tel" value="' + v('phone') + '" placeholder="Téléphone" style="margin-top:4px"><input data-f="email" type="email" value="' + v('email') + '" placeholder="E-mail" style="margin-top:4px"></td>' +
      '<td><input type="text" data-f="siret" value="' + v('siret') + '" placeholder="SIRET"><input type="text" data-f="evtc" value="' + v('evtc') + '" placeholder="N° registre VTC (EVTC…)" style="margin-top:4px"><input type="text" data-f="address" value="' + v('address') + '" placeholder="Adresse du siège" style="margin-top:4px"></td>' +
      '<td><select data-f="vat"><option value="">—</option><option value="assujetti"' + (f.vat === 'assujetti' ? ' selected' : '') + '>Assujettie</option><option value="franchise"' + (f.vat === 'franchise' ? ' selected' : '') + '>Franchise</option></select><input type="text" data-f="vat_no" value="' + v('vat_no') + '" placeholder="N° TVA" style="margin-top:4px"></td>' +
      '<td>' + (f.id ? (f.drivers || 0) : '—') + '</td><td><input type="checkbox" data-f="active"' + (f.active !== false ? ' checked' : '') + '></td>' +
      '<td style="white-space:nowrap">' + (f.link ? '<button class="fcpc-btn sm gold" data-fleet-wa="' + v('id') + '">Envoyer son espace</button> <button class="fcpc-btn sm" data-copy="' + esc(f.link) + '">Copier le lien</button> <a class="fcpc-btn sm" href="' + esc(f.link) + '" target="_blank" rel="noopener">Ouvrir</a> <button class="fcpc-btn sm" data-act="fleet-newlink" title="L’ancien lien cessera de fonctionner">Nouveau lien</button> ' : '<small>Lien après enregistrement</small> ') +
      '<button class="fcpc-btn sm" data-act="fleet-del">Retirer</button></td></tr>';
  }
  function collectFleets() {
    var out = [];
    root.querySelectorAll('#fcpc-fleets tr').forEach(function (tr) {
      var o = { id: tr.getAttribute('data-id') || '' };
      tr.querySelectorAll('[data-f]').forEach(function (i) { o[i.getAttribute('data-f')] = i.type === 'checkbox' ? i.checked : i.value; });
      if (tr.getAttribute('data-new') === '1') o.new_link = true;
      if (o.name && o.name.trim()) out.push(o);
    });
    return out;
  }
  function fleetClick(t) {
    var a = t.getAttribute('data-act'), id = t.getAttribute('data-fleet-wa');
    if (id) {
      var f = (S.fleets || []).filter(function (x) { return x.id === id; })[0]; if (!f) return true;
      var msg = 'Bonjour' + (f.contact ? ' ' + f.contact.split(' ')[0] : '') + ', voici l’espace de ' + f.name + ' chez French Class Prestige : vos chauffeurs, leurs courses et leur rémunération, et les pièces de votre société. Ce lien vous est personnel. ' + f.link;
      window.open('https://wa.me/' + String(f.phone || '').replace(/\D/g, '').replace(/^0/, '33') + '?text=' + encodeURIComponent(msg), '_blank', 'noopener');
      return true;
    }
    if (a === 'fleet-open') { S.fleetOn = true; if (S.fleets) renderFleets(); else api('fleets').then(function (r) { S.fleets = (r && r.fleets) || []; renderFleets(); }); return true; }
    if (a === 'fleet-back') { S.fleetOn = false; renderDrivers(); return true; }
    if (a === 'fleet-add') { document.getElementById('fcpc-fleets').insertAdjacentHTML('beforeend', fleetRow({ id: '', name: '', active: true })); return true; }
    if (a === 'fleet-del') { if (confirmFleetDel(t)) t.closest('tr').remove(); return true; }
    if (a === 'fleet-newlink') { t.closest('tr').setAttribute('data-new', '1'); toast('Un nouveau lien sera créé à l’enregistrement.'); return true; }
    if (a === 'fleet-save') {
      t.disabled = true;
      api('fleets', { fleets: collectFleets() }).then(function (r) { t.disabled = false; if (r.ok) { S.fleets = r.fleets; renderFleets(); toast('Flottes enregistrées.'); } else toast(r.message || 'Enregistrement impossible.'); });
      return true;
    }
    return false;
  }
  function confirmFleetDel(t) {
    var n = +((t.closest('tr').children[4] || {}).textContent || 0);
    return !n || window.confirm('Ses ' + n + ' chauffeur(s) redeviendront indépendants dans l’annuaire. Retirer cette flotte ?');
  }
  function renderDrivers() {
    if (S.fleetOn) return renderFleets();
    var list = S.drivers.length ? S.drivers : [];
    var h = '<div class="fcpc-head"><div><h2>Chauffeurs</h2><div class="fcpc-sub">Votre équipe et vos partenaires. Ils reçoivent leurs courses sur WhatsApp, sans compte ni application à installer.</div></div>' +
      ((CAN.manage || CAN.drivers) ? '<div class="fcpc-nav"><button class="fcpc-btn" data-dq-open="1">Qualité &amp; Conformité</button><button class="fcpc-btn" data-act="fleet-open">Flottes' + (S.fleets && S.fleets.length ? ' (' + S.fleets.length + ')' : '') + '</button><button class="fcpc-btn" data-act="add-driver">Ajouter un chauffeur</button><button class="fcpc-btn pri" data-act="save-drivers">Enregistrer</button></div>' : '') + '</div>';
    if (!(CAN.manage || CAN.drivers)) {
      h += '<table class="fcpc-table"><thead><tr><th>Nom</th><th>Téléphone</th><th>Véhicule</th><th>Immatriculation</th></tr></thead><tbody>' +
        (list.length ? list.filter(function (d) { return d.active; }).map(function (d) { return '<tr><td>' + esc(d.name) + '</td><td>' + esc(d.phone) + '</td><td>' + esc(d.vehicle) + '</td><td>' + esc(d.plate) + '</td></tr>'; }).join('') : '<tr><td colspan="4">Aucun chauffeur enregistré.</td></tr>') + '</tbody></table>';
      main().innerHTML = h; return;
    }
    h += '<table class="fcpc-table fcpc-drv"><thead><tr><th>Nom</th><th>Téléphone · e-mail</th><th>Véhicule</th><th>Immatriculation</th><th>Flotte</th><th>Langue</th><th>Dossier</th><th>Actif</th><th title="Check-list avant départ dans l’application">Check-list</th><th title="Score qualité visible dans l’application du chauffeur">Score visible</th><th></th></tr></thead><tbody id="fcpc-drv">';
    list.forEach(function (d, i) { h += drvRow(d, i); });
    if (!list.length) h += drvRow({ id: '', name: '', phone: '', vehicle: '', plate: '', active: true }, 0);
    main().innerHTML = h + '</tbody></table><p class="fcpc-note">Les coordonnées restent internes : seul le prénom et le véhicule pourront plus tard apparaître au client.</p>';
  }
  function drvRow(d, i) {
    var cand = d.stage === 'candidate';
    return '<tr data-id="' + esc(d.id) + '"' + (cand ? ' class="fcpc-cand"' : '') + '><td><input type="text" data-f="name" value="' + esc(d.name) + '" placeholder="Prénom Nom">' +
      (cand ? '<div class="fcpc-candbox"><b>Candidat</b> · recommandé par ' + esc(d.sponsorName || '—') + (d.applied ? ' · le ' + esc(d.applied.split('-').reverse().join('/')) : '') + '<br>' + (d.charterCurrent ? 'Charte d’engagement signée le ' + esc(d.charterAt) : 'Charte d’engagement pas encore signée') + '<br><button class="fcpc-btn sm gold" data-drvok="' + esc(d.id) + '">Valider ce chauffeur</button></div>' :
        (d.id ? '<div class="fcpc-note" style="margin:4px 0 0">' + (d.charterAt ? 'Charte signée le ' + esc(d.charterAt) + (d.charterCurrent ? '' : ' (ancienne version, à signer de nouveau)') : 'Charte d’engagement pas encore signée') + (d.sponsorName ? ' · recommandé par ' + esc(d.sponsorName) : '') + '</div>' : '')) + '</td>' +
      '<td><input type="tel" data-f="phone" value="' + esc(d.phone) + '" placeholder="06 12 34 56 78"><input type="email" data-f="email" value="' + esc(d.email || '') + '" placeholder="E-mail (bon de mission)" style="margin-top:4px"></td>' +
      '<td><input type="text" data-f="vehicle" value="' + esc(d.vehicle) + '" placeholder="Mercedes Classe E">' +
      '<input type="text" inputmode="numeric" maxlength="4" data-f="year" value="' + (d.year ? d.year : '') + '" placeholder="Année (carte grise)" title="Année de première immatriculation : fixe la part du chauffeur (tarif plein à partir de 2024) et les gammes acceptées" style="margin-top:4px' + (d.id && !d.year ? ';border-color:#C6A15B' : '') + '">' +
      '<select data-f="tier" title="Gamme du véhicule : le dispatch propose d’abord les courses de cette gamme ; en secours seulement, une gamme au-dessus (Confort → Business, Business → Van), jamais en dessous" style="margin-top:4px' + (d.id && !d.tierEff ? ';border-color:#C6A15B' : '') + '">' + [['', 'Gamme : d’après le modèle' + (d.tierEff && !d.tier ? ' (' + (TIER_L[d.tierEff] || '') + ')' : (d.id && !d.tierEff ? ' (inconnue)' : ''))], ['c', 'Confort'], ['e', 'Business'], ['s', 'First'], ['v', 'Van']].map(function (o) { return '<option value="' + o[0] + '"' + ((d.tier || '') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' +
      '<select data-f="energy" title="Énergie du véhicule : sert au calcul du CO₂ de chaque course" style="margin-top:4px">' + [['', 'Énergie : d’après le modèle'], ['diesel', 'Diesel'], ['petrol', 'Essence'], ['hybrid', 'Hybride'], ['phev', 'Hybride rechargeable'], ['electric', 'Électrique']].map(function (o) { return '<option value="' + o[0] + '"' + ((d.energy || '') === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></td>' +
      '<td><input type="text" data-f="plate" value="' + esc(d.plate) + '" placeholder="AB-123-CD"></td>' +
      '<td><select data-f="fleet" title="Gestionnaire de flotte du chauffeur"><option value="">Indépendant</option>' + (S.fleets || []).map(function (f) { return '<option value="' + esc(f.id) + '"' + (d.fleet === f.id ? ' selected' : '') + '>' + esc(f.name) + '</option>'; }).join('') +
        (d.fleet && !(S.fleets || []).some(function (f) { return f.id === d.fleet; }) ? '<option value="' + esc(d.fleet) + '" selected>' + (S.fleets ? 'Flotte retirée' : 'Chargement…') + '</option>' : '') + '</select></td>' +
      '<td><select data-f="lang">' + [['fr', 'Français'], ['en', 'Anglais'], ['pt', 'Portugais'], ['es', 'Espagnol'], ['ar', 'Arabe'], ['it', 'Italien'], ['de', 'Allemand']].map(function (l) { return '<option value="' + l[0] + '"' + ((d.lang || 'fr') === l[0] ? ' selected' : '') + '>' + l[1] + '</option>'; }).join('') + '</select></td>' +
      '<td>' + (d.id ? '<button class="fcpc-btn sm" data-dossier="' + esc(d.id) + '">' + dossierPill(d) + '</button>' : '<small>Après enregistrement</small>') + '</td>' +
      '<td><input type="checkbox" data-f="active"' + (d.active !== false ? ' checked' : '') + '></td>' +
      '<td><input type="checkbox" data-f="checklist" title="Décochée : le chauffeur fait seulement son suivi et la photo d’arrivée"' + (d.checklist !== false ? ' checked' : '') + '></td>' +
      '<td><input type="checkbox" data-f="quality" title="Décochée : le score n’apparaît plus dans l’application du chauffeur ; la Maison continue d’évaluer"' + (d.quality !== false ? ' checked' : '') + '></td>' +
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

  // ---------- Chauffeurs › Qualité & Conformité ----------
  var DQ = { on: false, d: null, q: '', co: '', st: '', per: '365', det: null, view: '' };
  var DQ_CH = { signed: ['Signée', 'ok'], outdated: ['Ancienne version', 'warn'], pending: ['À signer', 'bad'] };
  function dqLoad() { main().innerHTML = '<p class="fcpc-note">Chargement…</p>'; api('quality').then(function (r) { DQ.d = r; renderQuality(); }); }
  function dqDays(iso) { if (!iso) return 99999; return (Date.now() - new Date(iso.slice(0, 10) + 'T12:00:00').getTime()) / 864e5; }
  function dqScore(s) { return s && s.state === 'scored' ? '<b>' + String(s.total).replace('.', ',') + '</b><small> / 100</small>' : '<small>En cours d’évaluation (' + ((s && s.count) || 0) + '/' + ((s && s.min) || 3) + ')</small>'; }
  function renderQuality() {
    var R = DQ.d || {}, h = '<div class="fcpc-head"><div><h2>Qualité &amp; Conformité</h2><div class="fcpc-sub">Charte d’engagement, suivi qualité, signalements et formations. Toute décision est humaine et inscrite au journal.</div></div>' +
      '<div class="fcpc-nav"><button class="fcpc-btn" data-dq="back">‹ Chauffeurs</button><button class="fcpc-btn" data-dq="export">Exporter (CSV)</button><button class="fcpc-btn" data-dq="audit">Journal</button>' + (CAN.manage ? '<button class="fcpc-btn" data-dq="settings">Réglages</button><button class="fcpc-btn pri" data-dq="versions">Versions de la charte</button>' : '') + '</div></div>';
    if (R.ready === false) { main().innerHTML = h + '<p class="fcpc-note">Le module n’est pas encore installé dans la base (migration 010). Il s’activera dès son application.</p>'; return; }
    if (!R.ok) { main().innerHTML = h + '<p class="fcpc-note">' + esc(R.message || 'Lecture impossible.') + '</p>'; return; }
    var V = R.version || {}, L = R.drivers || [];
    var act = L.filter(function (d) { return d.active || d.stage === 'candidate'; });
    var nSig = act.filter(function (d) { return d.charter.state === 'signed'; }).length, nInc = act.reduce(function (n, d) { return n + d.incidents.length; }, 0), nBl = act.filter(function (d) { return d.blocked; }).length;
    var sc = act.filter(function (d) { return d.score.state === 'scored'; }), avg = sc.length ? Math.round(sc.reduce(function (n, d) { return n + d.score.total; }, 0) / sc.length * 10) / 10 : null;
    h += '<div class="fcpc-kpis"><div class="fcpc-kpi"><span>Charte en vigueur</span><b>' + esc(V.version || '—') + '</b><small>' + (V.deadline ? 'à signer avant le ' + esc(V.deadline.split('-').reverse().join('/')) + (V.block ? ' · blocage activé' : '') : 'sans date limite') + '</small></div>' +
      '<div class="fcpc-kpi' + (nSig < act.length ? ' alert' : '') + '"><span>Signatures</span><b>' + nSig + '/' + act.length + '</b></div>' +
      '<div class="fcpc-kpi"><span>Score moyen</span><b>' + (avg === null ? '—' : String(avg).replace('.', ',')) + '</b></div>' +
      '<div class="fcpc-kpi' + (nInc ? ' alert' : '') + '"><span>Signalements ouverts</span><b>' + nInc + '</b></div>' +
      '<div class="fcpc-kpi' + (nBl ? ' alert' : '') + '"><span>Missions bloquées</span><b>' + nBl + '</b></div></div>';
    if (CAN.manage && R.version) h += '<div class="fcpc-acts" style="margin:0 0 14px;flex-wrap:wrap;align-items:flex-end;gap:10px"><label class="fcpc-f" style="max-width:190px"><span>Date limite de signature</span><input type="date" id="dq-dl" value="' + esc(V.deadline || '') + '"></label>' +
      '<label style="display:flex;gap:6px;align-items:center;font-size:13px"><input type="checkbox" id="dq-bl"' + (V.block ? ' checked' : '') + '> Après cette date, bloquer les nouvelles missions des chauffeurs non signataires</label><button class="fcpc-btn sm" data-dq="deadline">Enregistrer</button>' +
      '<button class="fcpc-btn sm gold" data-dq="remind">Relancer les non-signataires</button></div>';
    var cos = {}; L.forEach(function (d) { if (d.company) cos[d.company] = 1; });
    h += '<div class="fcpc-acts" style="margin:0 0 12px;flex-wrap:wrap;gap:8px"><input type="search" id="dq-q" placeholder="Chauffeur…" value="' + esc(DQ.q) + '" style="max-width:220px">' +
      '<select id="dq-co"><option value="">Toutes les sociétés</option>' + Object.keys(cos).sort().map(function (c) { return '<option' + (DQ.co === c ? ' selected' : '') + '>' + esc(c) + '</option>'; }).join('') + '</select>' +
      '<select id="dq-st">' + [['', 'Tous les statuts'], ['pending', 'Charte à signer'], ['outdated', 'Ancienne version'], ['signed', 'Charte signée'], ['inc', 'Signalement ouvert'], ['blocked', 'Missions bloquées'], ['eval', 'En cours d’évaluation'], ['cand', 'Candidats']].map(function (o) { return '<option value="' + o[0] + '"' + (DQ.st === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>' +
      '<select id="dq-per" title="Période de signature">' + [['30', '30 derniers jours'], ['90', '90 jours'], ['365', '12 mois'], ['all', 'Toute période']].map(function (o) { return '<option value="' + o[0] + '"' + (DQ.per === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></div>';
    var q = DQ.q.toLowerCase(), rows = L.filter(function (d) {
      if (q && (d.name + ' ' + d.company).toLowerCase().indexOf(q) < 0) return false;
      if (DQ.co && d.company !== DQ.co) return false;
      if (DQ.per !== 'all' && d.charter.at && dqDays(d.charter.at) > +DQ.per) return false;
      switch (DQ.st) { case 'pending': case 'outdated': case 'signed': return d.charter.state === DQ.st; case 'inc': return d.incidents.length > 0; case 'blocked': return !!d.blocked; case 'eval': return d.score.state !== 'scored'; case 'cand': return d.stage === 'candidate'; }
      return d.active || d.stage === 'candidate';
    });
    h += '<table class="fcpc-table"><thead><tr><th>Chauffeur</th><th>Société</th><th>Charte</th><th>Score qualité</th><th>Signalements</th><th>Formations</th><th>Nouvelles missions</th></tr></thead><tbody>' +
      (rows.length ? rows.map(function (d) {
        var c = DQ_CH[d.charter.state];
        return '<tr data-dqd="' + esc(d.id) + '" style="cursor:pointer"><td><b>' + esc(d.name) + '</b>' + (d.stage === 'candidate' ? ' <span class="fcpc-tag">Candidat</span>' : '') + '</td><td>' + esc(d.company || '—') + '</td>' +
          '<td><span class="fcpc-tag ' + c[1] + '">' + c[0] + '</span>' + (d.charter.version ? '<br><small>v' + esc(d.charter.version) + ' · ' + esc(d.charter.at.split('-').reverse().join('/')) + '</small>' : '') + '</td>' +
          '<td>' + dqScore(d.score) + (d.scoreVisible === false ? '<br><span class="fcpc-tag">Masqué au chauffeur</span>' : '') + '</td><td>' + (d.incidents.length ? d.incidents.map(function (s) { return '<span class="fcpc-tag ' + (s === 'critical' ? 'bad' : s === 'major' ? 'warn' : '') + '">' + ({ minor: 'Mineur', major: 'Majeur', critical: 'Critique' }[s]) + '</span>'; }).join(' ') : '—') + '</td>' +
          '<td>' + (((d.trainings.completed || 0) + (d.trainings.validated || 0)) + '/' + (((d.trainings.assigned || 0) + (d.trainings.completed || 0) + (d.trainings.validated || 0)) || 0)) + '</td>' +
          '<td>' + (d.blocked ? '<span class="fcpc-tag bad" title="' + esc(d.blocked) + '">Bloquées</span>' : '<span class="fcpc-tag ok">Autorisées</span>') + '</td></tr>';
      }).join('') : '<tr><td colspan="7">Aucun chauffeur pour ces filtres.</td></tr>') + '</tbody></table>' +
      '<p class="fcpc-note">Le score s’affiche après ' + ((R.settings && R.settings.min_evaluations) || 3) + ' évaluations ; jamais de note par défaut. Aucune exclusion n’est automatique : une suspension ne porte que sur les nouvelles attributions et se lève ici.</p>';
    main().innerHTML = h;
  }
  function dqOpen(id) {
    var dr = document.getElementById('fcpc-drawer'); S.open = 'dq:' + id;
    dr.innerHTML = '<button class="x" data-act="close">×</button><p class="fcpc-note">Chargement…</p>'; dr.classList.add('open');
    api('quality/driver?id=' + encodeURIComponent(id)).then(function (r) { DQ.det = r; dqDrawer(); });
  }
  function dqSel(id, opts, v) { return '<select id="' + id + '">' + opts.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (v === o[0] ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'; }
  function dqDrawer() {
    var r = DQ.det || {}, dr = document.getElementById('fcpc-drawer'); if (!r.ok) { dr.innerHTML = '<button class="x" data-act="close">×</button><p class="fcpc-note">' + esc(r.message || 'Lecture impossible.') + '</p>'; return; }
    var D = r.driver, R = DQ.d || {}, crit = R.criteria || {}, h = '<button class="x" data-act="close">×</button><h2 style="margin-top:0">' + esc(D.name) + '</h2><div class="fcpc-sub">' + esc(D.company || 'Sans société') + ' · ' + (D.stage === 'candidate' ? 'Candidat' : D.active ? 'Actif' : 'Inactif') + '</div>';
    var cp = r.compliance || { ok: true };
    h += '<h3>Attribution de nouvelles missions</h3>' + (cp.ok ? '<p><span class="fcpc-tag ok">Autorisée</span></p>' : '<p><span class="fcpc-tag bad">Bloquée</span> ' + esc(cp.reason) + '</p>') +
      '<div class="fcpc-acts" style="gap:8px;flex-wrap:wrap"><input type="text" id="dq-why" placeholder="Motif (obligatoire pour suspendre)" style="flex:1;min-width:200px"><button class="fcpc-btn sm" data-dqsus="1">Suspendre</button><button class="fcpc-btn sm gold" data-dqsus="0">Réactiver</button></div>' +
      '<p class="fcpc-note">La suspension ne touche que les nouvelles attributions ; les missions déjà confiées sont inchangées. Le chauffeur est prévenu.</p>';
    h += '<h3>Charte d’engagement</h3>' + (r.acceptances.length ? '<table class="fcpc-table"><tbody>' + r.acceptances.map(function (a) { return '<tr><td>v' + esc(a.version) + ' · ' + esc(a.lang.toUpperCase()) + '</td><td>' + esc(new Date(a.signed_at).toLocaleString('fr-FR')) + '</td><td><a class="fcpc-btn sm" href="' + esc(C.api + 'quality/pdf?id=' + encodeURIComponent(a.id) + '&_wpnonce=' + C.nonce) + '">PDF</a></td></tr>'; }).join('') + '</tbody></table>' : '<p class="fcpc-note">Aucune signature.</p>');
    h += '<h3>Suivi qualité</h3><p>' + dqScore(r.score) + (D.scoreVisible === false ? ' <span class="fcpc-tag">Masqué au chauffeur</span>' : '') + '</p>' +
      '<p class="fcpc-note">' + (D.scoreVisible === false ? 'Le chauffeur ne voit pas son score. ' : 'Le chauffeur voit son score dans son application. ') + 'Réglage dans l’onglet Chauffeurs, colonne « Score visible ».</p>';
    if (r.reviews && r.reviews.length) h += '<p class="fcpc-note">Avis clients (12 mois) : ' + r.reviews.length + ' · moyenne ' + String(r.reviewAvg).replace('.', ',') + ' ★</p>' + r.reviews.slice(0, 5).map(function (v) { return '<p class="fcpc-note" style="margin:2px 0">' + '★'.repeat(v.n) + ' · ' + esc(v.ref) + (v.comment ? ' · « ' + esc(v.comment) + ' »' : '') + '</p>'; }).join('');
    if (r.evaluations.length) h += '<table class="fcpc-table"><tbody>' + r.evaluations.slice(0, 8).map(function (e) { return '<tr><td>' + esc(e.created_at.slice(0, 10).split('-').reverse().join('/')) + '</td><td>' + esc({ maison: 'Maison', client: 'Client', mystery: 'Client mystère', audit: 'Audit' }[e.source] || e.source) + (e.mission_ref ? ' · ' + esc(e.mission_ref) : '') + '</td><td><b>' + String(e.total).replace('.', ',') + '</b></td></tr>'; }).join('') + '</tbody></table>';
    h += '<details><summary class="fcpc-btn sm" style="margin:8px 0">Nouvelle évaluation</summary><div style="display:grid;grid-template-columns:1fr 90px;gap:6px;align-items:center;margin:8px 0">' +
      Object.keys(crit).map(function (k) { return '<span style="font-size:13px">' + esc(crit[k]) + ' <small>(' + ((R.settings && R.settings.weights[k]) || '') + ' pts)</small></span>' + dqSel('dq-r-' + k, [['', '—'], ['5', '5'], ['4', '4'], ['3', '3'], ['2', '2'], ['1', '1']], ''); }).join('') + '</div>' +
      '<div class="fcpc-acts" style="gap:6px;flex-wrap:wrap">' + dqSel('dq-src', [['maison', 'Évaluation Maison'], ['client', 'Retour client'], ['mystery', 'Client mystère'], ['audit', 'Audit']], 'maison') + '<input type="text" id="dq-mref" placeholder="Référence mission" style="max-width:150px"></div>' +
      '<textarea id="dq-com" rows="2" placeholder="Commentaire" style="width:100%;margin:6px 0"></textarea><button class="fcpc-btn sm pri" data-dq="evaluate">Enregistrer l’évaluation</button></details>';
    h += '<h3>Signalements</h3>' + (r.incidents.length ? r.incidents.map(function (i) {
      return '<div style="border:1px solid var(--line);padding:10px 12px;margin:0 0 8px"><b>' + esc(R.severity[i.severity] || i.severity) + '</b> · ' + esc(i.occurred_at.slice(0, 16).replace('T', ' ')) + (i.mission_ref ? ' · ' + esc(i.mission_ref) : '') + ' · <span class="fcpc-tag">' + esc(R.statuses[i.status] || i.status) + '</span>' +
        '<p style="margin:6px 0"><b>' + esc(i.nature) + '</b> — ' + esc(i.description) + '</p>' + (i.evidence ? '<p class="fcpc-note">Éléments : ' + esc(i.evidence) + '</p>' : '') +
        (i.driver_observations ? '<p style="margin:4px 0;background:#f7f3ea;padding:6px 8px">' + (i.contested ? 'Contestation' : 'Observations') + ' du chauffeur : ' + esc(i.driver_observations) + '</p>' : '') +
        (i.decision ? '<p class="fcpc-note">Décision (' + esc(i.decided_by || '') + ') : ' + esc(i.decision) + '</p>' : '') +
        (i.status !== 'closed' ? '<div class="fcpc-acts" style="gap:6px;flex-wrap:wrap">' + dqSel('dq-is-' + i.id, Object.keys(R.statuses).map(function (k) { return [k, R.statuses[k]]; }), i.status) + '<input type="text" id="dq-id-' + esc(i.id) + '" placeholder="Décision écrite (obligatoire pour clore)" style="flex:1;min-width:180px"><button class="fcpc-btn sm" data-dqdec="' + esc(i.id) + '">Mettre à jour</button></div>' : '') + '</div>';
    }).join('') : '<p class="fcpc-note">Aucun signalement.</p>');
    h += '<details><summary class="fcpc-btn sm" style="margin:8px 0">Nouveau signalement</summary><div style="display:flex;flex-direction:column;gap:6px;margin:8px 0">' +
      dqSel('dq-sev', [['', 'Gravité…'], ['minor', 'Manquement mineur'], ['major', 'Manquement majeur'], ['critical', 'Manquement critique']], '') +
      '<input type="text" id="dq-nat" placeholder="Nature (ex. retard, tenue, comportement)"><input type="datetime-local" id="dq-at"><input type="text" id="dq-imref" placeholder="Référence mission (facultatif)">' +
      '<textarea id="dq-desc" rows="3" placeholder="Description des faits"></textarea><textarea id="dq-ev" rows="2" placeholder="Éléments, témoignages, pièces (facultatif)"></textarea>' +
      '<label style="font-size:13px"><input type="checkbox" id="dq-ask" checked> Demander les observations du chauffeur</label>' +
      '<label style="font-size:13px"><input type="checkbox" id="dq-susp"> Incident critique : suspendre les nouvelles attributions pendant l’examen</label>' +
      '<button class="fcpc-btn sm pri" data-dq="report" style="align-self:flex-start">Enregistrer le signalement</button></div></details>';
    var tr = (R.settings && R.settings.trainings) || [];
    h += '<h3>Formations</h3>' + (r.trainings.length ? '<table class="fcpc-table"><tbody>' + r.trainings.map(function (t) { return '<tr><td>' + esc(t.title) + '</td><td>' + ({ assigned: 'À suivre', completed: 'Suivie', validated: 'Validée' }[t.status]) + '</td><td>' + (t.status === 'completed' ? '<button class="fcpc-btn sm" data-dqtv="' + esc(t.module_code) + '">Valider</button>' : '') + '</td></tr>'; }).join('') + '</tbody></table>' : '<p class="fcpc-note">Aucune formation attribuée.</p>') +
      (tr.length ? '<div class="fcpc-acts" style="gap:6px">' + dqSel('dq-tr', tr.map(function (t) { return [t.code, t.title]; }), '') + '<button class="fcpc-btn sm" data-dq="assign">Attribuer</button></div>' : '');
    h += '<h3>Message au chauffeur</h3><div class="fcpc-acts" style="gap:6px"><input type="text" id="dq-msg" placeholder="Notification et e-mail" style="flex:1"><button class="fcpc-btn sm" data-dq="msg">Envoyer</button></div>';
    var chk = DQ.d && (S.drivers || []).filter(function (x) { return x.id === D.id; })[0];
    h += '<h3>Journal</h3>' + (r.audit.length ? '<table class="fcpc-table"><tbody>' + r.audit.slice(0, 30).map(function (a) { return '<tr><td>' + esc(new Date(a.at).toLocaleString('fr-FR')) + '</td><td>' + esc(dqAct(a)) + '</td><td>' + esc(a.actor) + '</td></tr>'; }).join('') + '</tbody></table>' : '<p class="fcpc-note">Rien pour l’instant.</p>');
    dr.innerHTML = h;
  }
  function dqVersions() {
    var R = DQ.d || {}, dr = document.getElementById('fcpc-drawer'); S.open = 'dqv';
    dr.innerHTML = '<button class="x" data-act="close">×</button><p class="fcpc-note">Chargement…</p>'; dr.classList.add('open');
    var draft = (R.versions || []).filter(function (v) { return v.status === 'draft'; })[0];
    api('quality/version' + (draft ? '?id=' + draft.id : '')).then(function (r) {
      var E = r.edit || {}, L = R.langs || {}, h = '<button class="x" data-act="close">×</button><h2 style="margin-top:0">Versions de la charte</h2>';
      h += '<table class="fcpc-table"><tbody>' + (R.versions || []).map(function (v) { return '<tr><td>v' + esc(v.version) + '</td><td>' + esc({ draft: 'Brouillon', published: 'En vigueur', archived: 'Archivée' }[v.status]) + '</td><td>' + esc((v.published_at || v.created_at || '').slice(0, 10).split('-').reverse().join('/')) + '</td></tr>'; }).join('') + '</tbody></table>';
      h += '<p class="fcpc-note">Une version publiée n’est jamais modifiée : toute évolution crée une nouvelle version, que chaque chauffeur relit et signe. Les signatures déjà données restent attachées à leur version.</p>';
      h += '<h3>' + (draft ? 'Brouillon v' + esc(draft.version) : 'Nouvelle version (à partir du texte en vigueur)') + '</h3>' + (draft ? '' : '<input type="text" id="dqv-num" placeholder="Numéro, ex. 2027.1" style="max-width:160px">');
      Object.keys(L).forEach(function (l) {
        var e = E[l] || {};
        h += '<details' + (l === 'fr' ? ' open' : '') + '><summary style="cursor:pointer;font-weight:600;margin:10px 0 6px">' + esc(L[l]) + '</summary>' +
          '<label class="fcpc-f"><span>Ce qui change (une ligne par point, montré aux chauffeurs)</span><textarea rows="3" data-dqv="' + l + ':changes">' + esc(e.changes || '') + '</textarea></label>' +
          '<label class="fcpc-f"><span>Préambule</span><textarea rows="4" data-dqv="' + l + ':preamble">' + esc(e.preamble || '') + '</textarea></label>' +
          '<label class="fcpc-f"><span>Articles · « ## Titre », « > introduction », « - point », paragraphe</span><textarea rows="14" data-dqv="' + l + ':articles" style="font-family:monospace;font-size:12px">' + esc(e.articles || '') + '</textarea></label>' +
          '<label class="fcpc-f"><span>Engagement final</span><textarea rows="3" data-dqv="' + l + ':engagement">' + esc(e.engagement || '') + '</textarea></label></details>';
      });
      h += '<div class="fcpc-acts" style="gap:8px;flex-wrap:wrap;margin-top:10px">' + (draft ? '<button class="fcpc-btn" data-dqv-save="' + esc(draft.id) + '">Enregistrer le brouillon</button>' : '<button class="fcpc-btn" data-dqv-new="1">Créer le brouillon</button>') + '</div>';
      if (draft) h += '<h3>Publier</h3><div class="fcpc-acts" style="gap:8px;flex-wrap:wrap;align-items:flex-end"><label class="fcpc-f" style="max-width:180px"><span>Date limite de signature</span><input type="date" id="dqv-dl"></label><label style="font-size:13px"><input type="checkbox" id="dqv-bl"> Bloquer les nouvelles missions après cette date</label><button class="fcpc-btn gold" data-dqv-pub="' + esc(draft.id) + '">Publier et prévenir les chauffeurs</button></div>';
      dr.innerHTML = h;
    });
  }
  function dqTexts() { var o = {}; root.querySelectorAll('[data-dqv]').forEach(function (t) { var p = t.getAttribute('data-dqv').split(':'); (o[p[0]] = o[p[0]] || {})[p[1]] = t.value; }); return o; }
  function dqSettings() {
    var R = DQ.d || {}, S2 = R.settings || {}, crit = R.criteria || {}, dr = document.getElementById('fcpc-drawer'); S.open = 'dqs';
    var h = '<button class="x" data-act="close">×</button><h2 style="margin-top:0">Réglages qualité</h2><h3>Barème du score (total 100)</h3><div style="display:grid;grid-template-columns:1fr 80px;gap:6px;align-items:center">' +
      Object.keys(crit).map(function (k) { return '<span style="font-size:13px">' + esc(crit[k]) + '</span><input type="number" min="0" max="100" data-dqw="' + k + '" value="' + esc(S2.weights[k]) + '">'; }).join('') + '</div><p class="fcpc-note" id="dq-wsum"></p>' +
      '<label class="fcpc-f" style="max-width:260px"><span>Évaluations avant d’afficher un score</span><input type="number" min="1" max="20" id="dq-min" value="' + esc(S2.min_evaluations) + '"></label>' +
      '<h3>Modules de formation</h3><label class="fcpc-f"><span>Une ligne par module : code | titre | lien (facultatif)</span><textarea rows="6" id="dq-trs" style="font-family:monospace;font-size:12px">' + esc((S2.trainings || []).map(function (t) { return t.code + ' | ' + t.title + (t.url ? ' | ' + t.url : ''); }).join('\n')) + '</textarea></label>' +
      '<button class="fcpc-btn pri" data-dq="savesettings">Enregistrer</button><p class="fcpc-note">Les évaluations déjà enregistrées gardent le barème de leur date.</p>';
    dr.innerHTML = h; dr.classList.add('open'); dqSum();
  }
  function dqSum() { var n = 0; root.querySelectorAll('[data-dqw]').forEach(function (i) { n += +i.value || 0; }); var e = document.getElementById('dq-wsum'); if (e) { e.textContent = 'Total : ' + n + ' / 100'; e.style.color = n === 100 ? '' : '#9A3A2C'; } }
  function dqAudit() {
    var dr = document.getElementById('fcpc-drawer'); S.open = 'dqa'; dr.innerHTML = '<button class="x" data-act="close">×</button><p class="fcpc-note">Chargement…</p>'; dr.classList.add('open');
    api('quality/audit').then(function (r) {
      dr.innerHTML = '<button class="x" data-act="close">×</button><h2 style="margin-top:0">Journal d’audit</h2><p class="fcpc-note">Signatures, évaluations, signalements, décisions, suspensions, formations, versions et notifications. Le journal ne peut être ni modifié ni effacé.</p><table class="fcpc-table"><tbody>' +
        (r.items || []).map(function (a) { return '<tr><td>' + esc(new Date(a.at).toLocaleString('fr-FR')) + '</td><td>' + esc(a.driverName || '—') + '</td><td>' + esc(dqAct(a)) + '</td><td>' + esc(a.actor) + '</td></tr>'; }).join('') + '</tbody></table>';
    });
  }
  var DQ_ACT = { 'charter_acceptance.sign': 'Charte signée', 'charter_version.publish': 'Version de la charte publiée', 'charter_version.draft': 'Brouillon de charte créé', 'charter_version.edit_draft': 'Brouillon de charte modifié', 'charter_version.deadline': 'Date limite de signature', 'quality_score.evaluate': 'Évaluation qualité', 'incident.report': 'Signalement enregistré', 'incident.observe': 'Observations du chauffeur', 'incident.contest': 'Contestation du chauffeur', 'incident.decide': 'Décision sur un signalement', 'compliance.suspend': 'Nouvelles attributions suspendues', 'compliance.reactivate': 'Réactivation', 'training.assign': 'Formation attribuée', 'training.completed': 'Formation suivie', 'training.validated': 'Formation validée', 'settings.update': 'Réglages qualité', 'notification.send': 'Message envoyé' };
  function dqAct(a) { return DQ_ACT[a.entity + '.' + a.action] || (a.entity + ' · ' + a.action); }
  function dqDone(r, msg, reopen) { if (!r.ok) { toast(r.message || 'Action impossible.'); return; } if (msg) toast(msg); api('quality').then(function (x) { DQ.d = x; renderQuality(); if (reopen) dqOpen(reopen); }); }
  function dqClick(t) {
    var a, id = DQ.det && DQ.det.driver && DQ.det.driver.id, v = function (k) { var e = document.getElementById(k); return e ? (e.type === 'checkbox' ? e.checked : e.value) : ''; };
    if ((a = t.getAttribute('data-dqd'))) { dqOpen(a); return true; }
    if ((a = t.getAttribute('data-dqsus')) !== null && a !== undefined && t.hasAttribute('data-dqsus')) { api('quality/suspend', { driver: id, on: a === '1', reason: v('dq-why') }).then(function (r) { dqDone(r, a === '1' ? 'Nouvelles attributions suspendues. Le chauffeur est prévenu.' : 'Chauffeur réactivé.', id); }); return true; }
    if ((a = t.getAttribute('data-dqdec'))) { api('quality/decide', { id: a, status: v('dq-is-' + a), decision: v('dq-id-' + a) }).then(function (r) { dqDone(r, 'Signalement mis à jour.', id); }); return true; }
    if ((a = t.getAttribute('data-dqtv'))) { api('quality/training', { driver: id, code: a, status: 'validated' }).then(function (r) { dqDone(r, 'Formation validée.', id); }); return true; }
    if ((a = t.getAttribute('data-dqv-new'))) { api('quality/version', { action: 'draft', version: v('dqv-num'), texts: dqTexts() }).then(function (r) { if (!r.ok) return toast(r.message || 'Création impossible.'); api('quality').then(function (x) { DQ.d = x; dqVersions(); }); }); return true; }
    if ((a = t.getAttribute('data-dqv-save'))) { api('quality/version', { action: 'update', id: a, texts: dqTexts() }).then(function (r) { toast(r.ok ? 'Brouillon enregistré.' : (r.message || 'Échec.')); }); return true; }
    if ((a = t.getAttribute('data-dqv-pub'))) {
      if (!confirm('Publier cette version ? Elle devient la charte en vigueur, ne pourra plus être modifiée, et tous les chauffeurs seront invités à la signer.')) return true;
      api('quality/version', { action: 'update', id: a, texts: dqTexts() }).then(function () { return api('quality/version', { action: 'publish', id: a, deadline: v('dqv-dl'), block: v('dqv-bl') }); }).then(function (r) { if (r.ok) { document.getElementById('fcpc-drawer').classList.remove('open'); S.open = null; } dqDone(r, 'Nouvelle version publiée. Les chauffeurs sont prévenus.'); });
      return true;
    }
    if (!(a = t.getAttribute('data-dq'))) return false;
    switch (a) {
      case 'back': DQ.on = false; renderDrivers(); break;
      case 'export': api('quality/export').then(function (r) { if (!r.ok) return toast(r.message || 'Export impossible.'); var b = new Blob([r.csv], { type: 'text/csv;charset=utf-8' }), u = URL.createObjectURL(b), l = document.createElement('a'); l.href = u; l.download = r.name; document.body.appendChild(l); l.click(); l.remove(); setTimeout(function () { URL.revokeObjectURL(u); }, 1000); }); break;
      case 'audit': dqAudit(); break;
      case 'settings': dqSettings(); break;
      case 'versions': dqVersions(); break;
      case 'deadline': api('quality/version', { action: 'deadline', deadline: v('dq-dl'), block: v('dq-bl') }).then(function (r) { dqDone(r, 'Date limite enregistrée.'); }); break;
      case 'remind': var m = prompt('Message aux chauffeurs qui n’ont pas signé la charte en vigueur :', 'Merci de lire et de signer votre charte d’engagement dans votre espace chauffeur.'); if (m) api('quality/notify', { target: 'pending', message: m }).then(function (r) { dqDone(r, (r.sent || 0) + ' chauffeur(s) relancé(s).'); }); break;
      case 'msg': api('quality/notify', { target: id, message: v('dq-msg') }).then(function (r) { dqDone(r, 'Message envoyé.', id); }); break;
      case 'evaluate': var rt = {}; Object.keys((DQ.d || {}).criteria || {}).forEach(function (k) { rt[k] = +v('dq-r-' + k); }); api('quality/evaluate', { driver: id, ratings: rt, source: v('dq-src'), mission: v('dq-mref'), comment: v('dq-com') }).then(function (r) { dqDone(r, 'Évaluation enregistrée.', id); }); break;
      case 'report': api('quality/incident', { driver: id, severity: v('dq-sev'), nature: v('dq-nat'), occurred_at: v('dq-at'), mission_ref: v('dq-imref'), description: v('dq-desc'), evidence: v('dq-ev'), ask_driver: v('dq-ask'), suspend: v('dq-susp') }).then(function (r) { dqDone(r, 'Signalement enregistré.', id); }); break;
      case 'assign': api('quality/training', { driver: id, code: v('dq-tr') }).then(function (r) { dqDone(r, 'Formation attribuée.', id); }); break;
      case 'savesettings':
        var w = {}; root.querySelectorAll('[data-dqw]').forEach(function (i) { w[i.getAttribute('data-dqw')] = +i.value || 0; });
        var trs = v('dq-trs').split('\n').map(function (l) { var p = l.split('|').map(function (x) { return x.trim(); }); return { code: p[0] || '', title: p[1] || '', url: p[2] || '' }; }).filter(function (x) { return x.code && x.title; });
        api('quality/settings', { weights: w, min_evaluations: +v('dq-min'), trainings: trs }).then(function (r) { if (r.ok) { document.getElementById('fcpc-drawer').classList.remove('open'); S.open = null; } dqDone(r, 'Réglages enregistrés.'); }); break;
      default: return false;
    }
    return true;
  }
  root.addEventListener('input', function (e) {
    var t = e.target; if (!t || !t.id) { if (t && t.hasAttribute && t.hasAttribute('data-dqw')) dqSum(); return; }
    if (t.id === 'dq-q') { DQ.q = t.value; clearTimeout(dqClick._h); dqClick._h = setTimeout(function () { renderQuality(); var i = document.getElementById('dq-q'); if (i) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); } }, 250); }
  });
  root.addEventListener('change', function (e) {
    if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-stmonth')) { S.stKey = null; loadStatements(e.target.value); return; }
    var t = e.target; if (!t || !t.id) return;
    if (t.id === 'dq-co') { DQ.co = t.value; renderQuality(); } else if (t.id === 'dq-st') { DQ.st = t.value; renderQuality(); } else if (t.id === 'dq-per') { DQ.per = t.value; renderQuality(); }
  });

  // ---------- Classeur : pièces des chauffeurs, clients, sociétés et partenaires ----------
  var VK = { d: null, kind: '', q: '', st: '', own: null, up: null, odet: null };
  var VK_KIND = { driver: 'Chauffeur', client: 'Client', company: 'Société', partner: 'Partenaire' };
  var VK_ST = { current: ['En cours', 'ok'], pending: ['En attente de validation', 'warn'], archived: ['Archivée', ''], refused: ['Refusée', 'bad'] };
  function vkDate(s) { return s ? String(s).slice(0, 10).split('-').reverse().join('/') : '—'; }
  function loadClasseur() { api('classeur').then(function (r) { VK.d = r; renderClasseur(); }); }
  function renderClasseur() {
    var R = VK.d || {}, h = '<div class="fcpc-head"><div><h2>Classeur</h2><div class="fcpc-sub">Toutes les pièces de la Maison, rangées par titulaire. Rien n’est effacé en silence : une pièce remplacée est archivée ; au terme de sa durée de conservation, elle vous est proposée à la destruction.</div></div>' +
      '<div class="fcpc-nav"><button class="fcpc-btn pri" data-vk="upnew">Déposer une pièce</button>' + (R.canManage ? '<button class="fcpc-btn" data-vk="destroylist">À détruire' + (R.stats && R.stats.destroy ? ' · ' + R.stats.destroy : '') + '</button>' : '') + '</div></div>';
    if (R.ready === false) { main().innerHTML = h + '<p class="fcpc-note">Le classeur n’est pas encore installé dans la base (migration 011). Il s’activera dès son application ; d’ici là, les pièces chauffeurs restent gérées comme avant.</p>'; return; }
    if (!R.ok) { main().innerHTML = h + '<p class="fcpc-note">' + esc(R.message || 'Lecture impossible.') + '</p>'; return; }
    var S2 = R.stats || {};
    h += '<div class="fcpc-kpis"><div class="fcpc-kpi' + (S2.expired ? ' alert' : '') + '"><span>Pièces expirées</span><b>' + (S2.expired || 0) + '</b></div><div class="fcpc-kpi"><span>Expirent sous 30 jours</span><b>' + (S2.soon || 0) + '</b></div>' +
      '<div class="fcpc-kpi' + (S2.missing ? ' alert' : '') + '"><span>Dossiers incomplets</span><b>' + (S2.missing || 0) + '</b></div><div class="fcpc-kpi"><span>En attente de validation</span><b>' + (S2.pending || 0) + '</b></div>' +
      '<div class="fcpc-kpi"><span>Durée écoulée</span><b>' + (S2.destroy || 0) + '</b><small>à détruire, sur confirmation</small></div></div>';
    var chip = function (k, l) { return '<button data-vkk="' + k + '" class="' + (VK.kind === k ? 'on' : '') + '">' + l + '</button>'; };
    var L = R.owners || [], cnt = function (k) { return L.filter(function (o) { return !k || o.kind === k; }).length; };
    h += '<div class="fcpc-chips">' + chip('', 'Tous · ' + cnt('')) + chip('driver', 'Chauffeurs · ' + cnt('driver')) + chip('client', 'Clients · ' + cnt('client')) + chip('company', 'Sociétés · ' + cnt('company')) + chip('partner', 'Partenaires · ' + cnt('partner')) + '</div>';
    h += '<div class="fcpc-acts" style="margin:0 0 12px;gap:8px;flex-wrap:wrap"><input type="search" id="vk-q" placeholder="Rechercher un titulaire…" value="' + esc(VK.q) + '" style="max-width:240px">' +
      '<select id="vk-st">' + [['', 'Tous les dossiers'], ['missing', 'Incomplets'], ['expired', 'Pièce expirée'], ['soon', 'Expire sous 30 jours'], ['pending', 'En attente de validation'], ['ended', 'Relation terminée'], ['destroy', 'Durée de conservation écoulée']].map(function (o) { return '<option value="' + o[0] + '"' + (VK.st === o[0] ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select></div>';
    var q = VK.q.toLowerCase(), rows = L.filter(function (o) {
      if (VK.kind && o.kind !== VK.kind) return false;
      if (q && o.name.toLowerCase().indexOf(q) < 0) return false;
      switch (VK.st) { case 'missing': return o.missing.length > 0; case 'expired': return o.expired > 0; case 'soon': return o.soon > 0; case 'pending': return o.counts.pending > 0; case 'ended': return !!o.ended; case 'destroy': return o.destroy > 0; }
      return true;
    });
    h += '<table class="fcpc-table"><thead><tr><th>Titulaire</th><th>Type</th><th>Pièces</th><th>À surveiller</th><th>Dernier dépôt</th></tr></thead><tbody>' + (rows.length ? rows.map(function (o) {
      var att = [];
      if (o.expired) att.push('<span class="fcpc-tag" style="background:#F6DEDA;color:#8C2F2F">' + o.expired + ' expirée' + (o.expired > 1 ? 's' : '') + '</span>');
      if (o.soon) att.push('<span class="fcpc-tag">' + o.soon + ' expire' + (o.soon > 1 ? 'nt' : '') + ' bientôt</span>');
      if (o.counts.pending) att.push('<span class="fcpc-tag">' + o.counts.pending + ' à valider</span>');
      if (o.missing.length) att.push('<span class="fcpc-tag" title="' + esc(o.missing.join(', ')) + '">' + o.missing.length + ' manquante' + (o.missing.length > 1 ? 's' : '') + '</span>');
      if (o.ended) att.push('<span class="fcpc-tag">Relation terminée le ' + vkDate(o.ended) + '</span>');
      return '<tr data-vko="' + esc(o.kind + '|' + o.id) + '" style="cursor:pointer"><td><b>' + esc(o.name) + '</b>' + (o.sub ? '<br><small>' + esc(o.sub) + '</small>' : '') + '</td><td>' + VK_KIND[o.kind] + '</td>' +
        '<td>' + (o.counts.current || 0) + ' en cours' + (o.counts.archived ? ' · ' + o.counts.archived + ' archivée' + (o.counts.archived > 1 ? 's' : '') : '') + (o.counts.refused ? ' · ' + o.counts.refused + ' refusée' + (o.counts.refused > 1 ? 's' : '') : '') + '</td>' +
        '<td>' + (att.join(' ') || '<span class="fcpc-note" style="margin:0">—</span>') + '</td><td>' + vkDate(o.last) + '</td></tr>';
    }).join('') : '<tr><td colspan="5">Aucun dossier pour ces filtres. Les clients, sociétés et partenaires apparaissent ici dès leur première pièce.</td></tr>') + '</tbody></table>';
    main().innerHTML = h;
  }
  function vkDrawer(html) { var dr = document.getElementById('fcpc-drawer'); dr.innerHTML = '<button class="x" data-act="close">×</button>' + html; dr.classList.add('open'); return dr; }
  function vkOwner(kind, id) {
    var o = ((VK.d || {}).owners || []).filter(function (x) { return x.kind === kind && x.id === id; })[0] || { kind: kind, id: id, name: (VK.up && VK.up.name) || '', missing: [] };
    VK.own = o; S.open = 'vk';
    vkDrawer('<p class="fcpc-note">Chargement…</p>');
    api('classeur/owner?kind=' + kind + '&id=' + encodeURIComponent(id)).then(function (r) { VK.odet = r; vkOwnerRender(); });
  }
  function vkOwnerRender() {
    var o = VK.own, r = VK.odet || {}, cat = ((VK.d || {}).catalog || {})[o.kind] || {}, docs = r.docs || [];
    var h = '<h2 style="margin-top:0">' + esc(o.name || '—') + '</h2><div class="fcpc-sub">' + VK_KIND[o.kind] + (o.sub ? ' · ' + esc(o.sub) : '') + '</div>' +
      '<div class="fcpc-acts" style="gap:8px;flex-wrap:wrap;margin:10px 0"><button class="fcpc-btn sm pri" data-vk="uphere">Déposer une pièce</button>' +
      '<a class="fcpc-btn sm" href="' + esc(C.api + 'classeur/zip?kind=' + o.kind + '&id=' + encodeURIComponent(o.id) + '&name=' + encodeURIComponent(o.name || '') + '&_wpnonce=' + C.nonce) + '">Télécharger le dossier complet (ZIP)</a></div>';
    if (o.missing && o.missing.length) h += '<p class="fcpc-note" style="color:#8C2F2F">Pièces manquantes : ' + esc(o.missing.join(', ')) + '.</p>';
    if (VK.up && VK.up.here) h += vkUpForm();
    var groups = [['pending', 'En attente de validation'], ['current', 'En cours'], ['archived', 'Archives'], ['refused', 'Refusées']];
    groups.forEach(function (g) {
      var list = docs.filter(function (d) { return d.status === g[0]; });
      if (!list.length && g[0] !== 'current') return;
      h += '<h3>' + g[1] + ' · ' + list.length + '</h3>' + (list.length ? list.map(vkDocCard).join('') : '<p class="fcpc-note">Aucune pièce en cours.</p>');
    });
    var ended = r.ended || '';
    h += '<h3>Relation avec la Maison</h3><p class="fcpc-note">' + (ended ? 'Terminée le ' + vkDate(ended) + ' : les durées de conservation « après la relation » courent depuis cette date.' : 'En cours : les pièces sont gardées tant que la relation dure.') + '</p>' +
      '<div class="fcpc-acts" style="gap:8px;align-items:flex-end;flex-wrap:wrap"><label class="fcpc-f" style="max-width:180px"><span>Fin de la relation</span><input type="date" id="vk-end" value="' + esc(ended) + '"></label><button class="fcpc-btn sm" data-vk="relation">Enregistrer</button>' + (ended ? '<button class="fcpc-btn sm" data-vk="resume">La relation reprend</button>' : '') + '</div>';
    h += '<h3>Journal</h3>' + ((r.events || []).length ? '<table class="fcpc-table"><tbody>' + r.events.slice(0, 40).map(function (e) {
      return '<tr><td>' + esc(new Date(e.at).toLocaleString('fr-FR')) + '</td><td>' + esc({ deposit: 'Dépôt', validate: 'Validation', refuse: 'Refus', archive: 'Archivage', view: 'Consultation', export: 'Export du dossier', destroy: 'Destruction', hold: 'Mise sous conservation (litige)', release: 'Fin de conservation pour litige', end_relation: 'Fin de relation', resume_relation: 'Reprise de la relation' }[e.action] || e.action) + '</td><td>' + esc(e.actor) + '</td></tr>';
    }).join('') + '</tbody></table>' : '<p class="fcpc-note">Rien pour l’instant.</p>');
    var dr = document.getElementById('fcpc-drawer'); dr.innerHTML = '<button class="x" data-act="close">×</button>' + h;
  }
  function vkDocCard(d) {
    var url = C.api + 'classeur/file?id=' + d.id + '&_wpnonce=' + C.nonce, st = VK_ST[d.status] || ['', ''];
    var v = d.validity === 'expired' ? '<span class="fcpc-tag" style="background:#F6DEDA;color:#8C2F2F">Expirée le ' + vkDate(d.valid_until) + '</span>' : d.validity === 'soon' ? '<span class="fcpc-tag">Expire le ' + vkDate(d.valid_until) + '</span>' : d.valid_until ? '<small>Valable jusqu’au ' + vkDate(d.valid_until) + '</small>' : '';
    var h = '<div style="border:1px solid var(--line);padding:10px 12px;margin:0 0 8px;display:flex;flex-direction:column;gap:4px">' +
      '<div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap"><b>' + esc(d.label) + '</b>' + v + '</div>' +
      (d.title && d.title !== d.label ? '<span>' + esc(d.title) + '</span>' : '') +
      '<small>Déposée le ' + vkDate(d.uploaded_at) + (d.uploaded_by ? ' par ' + esc(d.uploaded_by) : '') + (d.doc_date ? ' · document du ' + vkDate(d.doc_date) : '') + (d.validated_by && d.status === 'current' ? ' · validée par ' + esc(d.validated_by) : '') + (d.archived_at ? ' · archivée le ' + vkDate(d.archived_at) : '') + '</small>' +
      (d.refused_reason ? '<small style="color:#8C2F2F">Motif du refus : ' + esc(d.refused_reason) + '</small>' : '') + (d.note ? '<small>' + esc(d.note) + '</small>' : '') +
      '<small style="color:var(--muted,#777)">' + (d.legal_hold ? 'Conservée pour litige ou contrôle : jamais proposée à la destruction.' : d.keep_until ? 'À garder jusqu’au ' + vkDate(d.keep_until) : 'À garder tant que la relation dure') + '</small>' +
      '<div class="fcpc-acts" style="gap:6px;flex-wrap:wrap;margin-top:4px"><a class="fcpc-btn sm" target="_blank" rel="noopener" href="' + esc(url) + '">Voir</a><a class="fcpc-btn sm" href="' + esc(url + '&dl=1') + '">Télécharger</a>';
    if (d.status === 'pending') h += (d.validity !== undefined && ((VK.d.catalog[d.owner_kind] || {})[d.category] || {}).validity ? '<input type="date" id="vk-vu-' + d.id + '" value="' + esc(d.valid_until || '') + '" title="Valable jusqu’au" style="max-width:150px">' : '') +
      '<button class="fcpc-btn sm gold" data-vkst="current|' + d.id + '">Valider</button><input type="text" id="vk-why-' + d.id + '" placeholder="Motif du refus" style="max-width:180px"><button class="fcpc-btn sm" data-vkst="refused|' + d.id + '">Refuser</button>';
    if (d.status === 'current') h += '<button class="fcpc-btn sm" data-vkst="archived|' + d.id + '">Archiver</button>';
    if ((VK.d || {}).canManage) h += '<button class="fcpc-btn sm" data-vkhold="' + (d.legal_hold ? '0' : '1') + '|' + d.id + '">' + (d.legal_hold ? 'Lever la conservation pour litige' : 'Conserver (litige ou contrôle)') + '</button>';
    return h + '</div></div>';
  }
  function vkUpForm() {
    var U = VK.up || {}, cats = ((VK.d || {}).catalog || {})[U.kind] || {}, c = cats[U.cat] || null;
    var h = '<div class="fcpc-card" style="border:1px solid var(--gold,#C6A15B);padding:14px;margin:10px 0;display:flex;flex-direction:column;gap:8px"><b>Déposer une pièce</b>';
    if (!U.here) {
      h += '<label class="fcpc-f"><span>Titulaire</span><select id="vk-ukind">' + Object.keys(VK_KIND).map(function (k) { return '<option value="' + k + '"' + (U.kind === k ? ' selected' : '') + '>' + VK_KIND[k] + '</option>'; }).join('') + '</select></label>';
      if (U.id) h += '<p style="margin:0"><b>' + esc(U.name) + '</b> <button class="fcpc-btn sm" data-vk="upwho">Changer</button></p>';
      else h += '<input type="search" id="vk-uq" placeholder="' + (U.kind === 'driver' ? 'Nom du chauffeur…' : 'Nom, e-mail ou société…') + '" value="' + esc(U.q || '') + '"><div id="vk-ures">' + (U.res || []).map(function (x) { return '<button class="fcpc-btn sm" style="margin:2px" data-vkpick="' + esc(x.kind + '|' + x.id + '|' + x.label) + '">' + esc(x.label) + (x.sub ? ' · ' + esc(x.sub) : '') + '</button>'; }).join('') + '</div>';
    }
    h += '<label class="fcpc-f"><span>Catégorie</span><select id="vk-ucat"><option value="">Choisir…</option>' + Object.keys(cats).map(function (k) { return '<option value="' + k + '"' + (U.cat === k ? ' selected' : '') + '>' + esc(cats[k].label) + '</option>'; }).join('') + '</select></label>' +
      (c ? '<p class="fcpc-note" style="margin:0">Conservation : ' + esc(c.rule) + '.</p>' : '') +
      '<label class="fcpc-f"><span>Intitulé (facultatif)</span><input type="text" id="vk-utitle" value="' + esc(U.title || '') + '" placeholder="Ex. Facture n° 2026-118"></label>' +
      '<div style="display:flex;gap:8px;flex-wrap:wrap"><label class="fcpc-f" style="max-width:170px"><span>Date du document</span><input type="date" id="vk-udate" value="' + esc(U.date || '') + '"></label>' +
      (c && c.validity ? '<label class="fcpc-f" style="max-width:170px"><span>Valable jusqu’au</span><input type="date" id="vk-uvu" value="' + esc(U.vu || '') + '"></label>' : '') + '</div>' +
      '<label class="fcpc-f"><span>Note (facultatif)</span><input type="text" id="vk-unote" value="' + esc(U.note || '') + '"></label>' +
      '<label class="fcpc-f"><span>Fichier · PDF, JPEG ou PNG, 12 Mo au plus</span><input type="file" id="vk-ufile" accept="application/pdf,image/jpeg,image/png"></label>' +
      (U.err ? '<p class="fcpc-note" style="color:#8C2F2F">' + esc(U.err) + '</p>' : '') +
      '<div class="fcpc-acts" style="gap:8px"><button class="fcpc-btn sm pri" data-vk="upsend"' + (U.busy ? ' disabled' : '') + '>' + (U.busy ? 'Envoi…' : 'Ranger au classeur') + '</button><button class="fcpc-btn sm" data-vk="upcancel">Annuler</button></div></div>';
    return h;
  }
  function vkUpOpen() { S.open = 'vkup'; vkDrawer('<h2 style="margin-top:0">Déposer une pièce</h2>' + vkUpForm()); }
  function vkUpRead() {
    var U = VK.up, g = function (id) { var e = document.getElementById(id); return e ? e.value : undefined; };
    if (!U) return;
    ['cat:vk-ucat', 'title:vk-utitle', 'date:vk-udate', 'vu:vk-uvu', 'note:vk-unote'].forEach(function (p) { var a = p.split(':'), v = g(a[1]); if (v !== undefined) U[a[0]] = v; });
  }
  function vkUpRerender() { vkUpRead(); if (VK.up.here) vkOwnerRender(); else vkUpOpen(); }
  function vkUpSend() {
    vkUpRead(); var U = VK.up, f = document.getElementById('vk-ufile');
    if (!U.id) { U.err = 'Choisissez le titulaire.'; return vkUpRerender(); }
    if (!U.cat) { U.err = 'Choisissez la catégorie.'; return vkUpRerender(); }
    if (!f || !f.files || !f.files[0]) { U.err = 'Choisissez le fichier.'; return vkUpRerender(); }
    if (f.files[0].size > 12 * 1024 * 1024) { U.err = 'Fichier trop lourd (12 Mo au plus).'; return vkUpRerender(); }
    var rd = new FileReader();
    rd.onload = function () {
      U.busy = true; U.err = ''; var here = U.here;
      api('classeur/upload', { kind: U.kind, id: U.id, name: U.name, category: U.cat, title: U.title, doc_date: U.date, valid_until: U.vu, note: U.note, file: rd.result }).then(function (r) {
        U.busy = false;
        if (!r.ok) { U.err = r.message || 'Le dépôt n’a pas abouti.'; return vkUpRerender(); }
        toast('Pièce rangée au classeur.'); VK.up = null;
        api('classeur').then(function (x) { VK.d = x; if (S.tab === 'classeur') renderClasseur(); vkOwner(U.kind, U.id); });
      });
    };
    rd.readAsDataURL(f.files[0]);
  }
  function vkSearch(q) {
    var U = VK.up; U.q = q;
    if (U.kind === 'driver') {
      U.res = ((VK.d || {}).owners || []).filter(function (o) { return o.kind === 'driver' && (!q || o.name.toLowerCase().indexOf(q.toLowerCase()) >= 0); }).slice(0, 8).map(function (o) { return { kind: 'driver', id: o.id, label: o.name, sub: o.sub }; });
      return vkUpRerender();
    }
    if (q.length < 2) { U.res = []; return vkUpRerender(); }
    api('search?q=' + encodeURIComponent(q)).then(function (r) {
      var g = (r && r.groups) || {};
      U.res = U.kind === 'client' ? (g.clients || []).map(function (x) { return { kind: 'client', id: x.id, label: x.label, sub: x.sub }; })
        : (g.orgs || []).filter(function (x) { return U.kind === 'partner' ? x.kind === 'partner' : x.kind !== 'partner'; }).map(function (x) { return { kind: U.kind, id: x.id, label: x.label, sub: x.sub }; });
      vkUpRerender(); var i = document.getElementById('vk-uq'); if (i) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); }
    });
  }
  function vkDestroyList() {
    S.open = 'vkd'; vkDrawer('<p class="fcpc-note">Chargement…</p>');
    api('classeur/destroy').then(function (r) {
      var it = r.items || [];
      vkDrawer('<h2 style="margin-top:0">À détruire</h2><p class="fcpc-note">Ces pièces ont dépassé leur durée de conservation. Rien n’est détruit sans votre confirmation ; une pièce mise sous conservation pour litige n’apparaît jamais ici. La destruction efface le fichier et garde une trace au journal.</p>' +
        (it.length ? '<table class="fcpc-table"><tbody>' + it.map(function (d) { return '<tr><td><input type="checkbox" data-vkdel="' + d.id + '" checked></td><td><b>' + esc(d.owner_name || '—') + '</b><br><small>' + VK_KIND[d.owner_kind] + '</small></td><td>' + esc(d.label) + (d.title && d.title !== d.label ? '<br><small>' + esc(d.title) + '</small>' : '') + '</td><td>Gardée jusqu’au ' + vkDate(d.keep_until) + '</td></tr>'; }).join('') + '</tbody></table>' +
          '<button class="fcpc-btn" style="background:#8C2F2F;border-color:#8C2F2F;color:#fff" data-vk="destroygo">Détruire les pièces cochées</button>' : '<p>Aucune pièce à détruire aujourd’hui.</p>'));
    });
  }
  function vkClick(t) {
    var a;
    if ((a = t.getAttribute('data-vko'))) { var p = a.split('|'); VK.up = null; vkOwner(p[0], p.slice(1).join('|')); return true; }
    if ((a = t.getAttribute('data-vkk')) !== null) { VK.kind = a; renderClasseur(); return true; }
    if ((a = t.getAttribute('data-vkpick'))) { var q = a.split('|'); VK.up.kind = q[0]; VK.up.id = q[1]; VK.up.name = q.slice(2).join('|'); VK.up.res = []; vkUpRerender(); return true; }
    if ((a = t.getAttribute('data-vkst'))) {
      var s = a.split('|'), body = { id: s[1], status: s[0] }, w = document.getElementById('vk-why-' + s[1]), vu = document.getElementById('vk-vu-' + s[1]);
      if (s[0] === 'refused') body.reason = w ? w.value : '';
      if (vu) body.valid_until = vu.value;
      api('classeur/status', body).then(function (r) { if (!r.ok) return toast(r.message || 'Action impossible.'); toast(s[0] === 'current' ? 'Pièce validée.' : s[0] === 'refused' ? 'Pièce refusée et gardée un an.' : 'Pièce archivée.'); api('classeur').then(function (x) { VK.d = x; if (S.tab === 'classeur') renderClasseur(); vkOwner(VK.own.kind, VK.own.id); }); });
      return true;
    }
    if ((a = t.getAttribute('data-vkhold'))) { var hh = a.split('|'); api('classeur/hold', { id: hh[1], on: hh[0] === '1' }).then(function () { vkOwner(VK.own.kind, VK.own.id); }); return true; }
    if (!(a = t.getAttribute('data-vk'))) return false;
    switch (a) {
      case 'upnew': VK.up = { kind: VK.kind || 'driver', res: [] }; vkUpOpen(); if (VK.up.kind === 'driver') vkSearch(''); break;
      case 'uphere': VK.up = { kind: VK.own.kind, id: VK.own.id, name: VK.own.name, here: true }; vkOwnerRender(); break;
      case 'upwho': VK.up.id = ''; VK.up.name = ''; vkUpRerender(); if (VK.up.kind === 'driver') vkSearch(''); break;
      case 'upcancel': if (VK.up && VK.up.here) { VK.up = null; vkOwnerRender(); } else { VK.up = null; document.getElementById('fcpc-drawer').classList.remove('open'); S.open = null; } break;
      case 'upsend': vkUpSend(); break;
      case 'relation': case 'resume':
        api('classeur/relation', { kind: VK.own.kind, id: VK.own.id, ended_on: a === 'resume' ? '' : (document.getElementById('vk-end') || {}).value || '' }).then(function () { toast('Relation mise à jour.'); api('classeur').then(function (x) { VK.d = x; if (S.tab === 'classeur') renderClasseur(); vkOwner(VK.own.kind, VK.own.id); }); });
        break;
      case 'destroylist': vkDestroyList(); break;
      case 'destroygo':
        var ids = []; root.querySelectorAll('[data-vkdel]').forEach(function (c) { if (c.checked) ids.push(c.getAttribute('data-vkdel')); });
        if (!ids.length || !confirm('Détruire définitivement ' + ids.length + ' pièce(s) ? Le fichier sera effacé ; une trace restera au journal.')) break;
        api('classeur/destroy', { ids: ids }).then(function (r) { toast((r.destroyed || 0) + ' pièce(s) détruite(s).'); loadClasseur(); vkDestroyList(); });
        break;
      default: return false;
    }
    return true;
  }
  root.addEventListener('change', function (e) {
    var t = e.target; if (!t || !t.id) return;
    if (t.id === 'vk-st') { VK.st = t.value; renderClasseur(); }
    else if (t.id === 'vk-ukind') { vkUpRead(); VK.up.kind = t.value; VK.up.id = ''; VK.up.name = ''; VK.up.cat = ''; VK.up.res = []; vkUpRerender(); if (t.value === 'driver') vkSearch(''); }
    else if (t.id === 'vk-ucat') vkUpRerender();
  });
  root.addEventListener('input', function (e) {
    var t = e.target; if (!t || !t.id) return;
    if (t.id === 'vk-q') { VK.q = t.value; clearTimeout(vkClick._h); vkClick._h = setTimeout(function () { renderClasseur(); var i = document.getElementById('vk-q'); if (i) { i.focus(); i.setSelectionRange(i.value.length, i.value.length); } }, 250); }
    else if (t.id === 'vk-uq') { clearTimeout(vkClick._s); var v = t.value; vkClick._s = setTimeout(function () { vkSearch(v); }, 300); }
  });

  // ---------- Paiements ----------
  var PAY_ST = { paid: ['Payé', 'ok'], pending: ['En attente', 'warn'], failed: ['Échoué', 'bad'], expired: ['Expiré', ''], refunded: ['Remboursé', ''], partially_refunded: ['Remboursé en partie', 'warn'], offered: ['Offert · geste commercial', 'gold'], cancelled: ['Annulé', ''] };
  function payClick(t) {
    var a;
    if ((a = t.getAttribute('data-payedit'))) { S.payEdit = S.payEdit === a ? '' : a; renderPay(); return true; }
    if ((a = t.getAttribute('data-paysave'))) {
      var st = document.getElementById('pay-st').value, note = document.getElementById('pay-note').value.trim(), amt = document.getElementById('pay-amt').value.trim();
      if (['refunded', 'partially_refunded', 'offered', 'cancelled'].indexOf(st) >= 0 && note.length < 3) { toast('Indiquez le motif.'); return true; }
      if (st === 'partially_refunded' && !amt) { toast('Indiquez le montant remboursé.'); return true; }
      t.disabled = true;
      api('payments/status', { id: a, status: st, note: note, amount: amt }).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; } S.payEdit = ''; toast('Statut enregistré.'); loadPay(); });
      return true;
    }
    return false;
  }
  function loadPay() { api('payments').then(function (r) { S.pay = (r && r.items) || []; renderPay(r && r.ok === false ? r.message : ''); }); }
  function renderPay(err) {
    var live = S.pay.filter(function (p) { return p.livemode && (p.status === 'paid' || p.status === 'partially_refunded'); });
    var tot = live.reduce(function (s, p) { return s + p.amount_cents - (p.status === 'partially_refunded' ? (p.refunded_cents || 0) : 0); }, 0);
    var h = '<div class="fcpc-head"><div><h2>Paiements</h2><div class="fcpc-sub">Paiements en ligne (Stripe) et règlements enregistrés à la main (virement, espèces, terminal). Pour encaisser une course réservée par téléphone, ouvrez-la : bloc « Encaisser ». Les paiements « test » ne sont pas de l’argent réel.</div></div></div>';
    h += '<div class="fcpc-kpis">' + kpi(live.length, 'Paiements réels') + kpi(tot ? money(tot) : '—', 'Encaissé net (réel)') +
      kpi(S.pay.filter(function (p) { return !p.livemode; }).length, 'Essais (test)') + kpi(S.pay.filter(function (p) { return p.status === 'pending'; }).length, 'En attente') +
      kpi(S.pay.filter(function (p) { return p.status === 'failed'; }).length, 'Échoués', true) + '</div>';
    if (err) h += '<div class="fcpc-empty">' + esc(err) + '</div>';
    else if (!S.pay.length) h += '<div class="fcpc-empty">Aucun paiement pour l’instant.</div>';
    else {
      h += '<table class="fcpc-table"><thead><tr><th>Date</th><th>Référence</th><th>Montant</th><th>Statut</th><th>Mode</th><th>Client</th><th></th></tr></thead><tbody>';
      S.pay.forEach(function (p) {
        var st = PAY_ST[p.status] || [p.status, ''], open = S.payEdit === p.id;
        h += '<tr><td>' + esc(shortDate((p.paid_at || p.created_at || '').slice(0, 10))) + ' ' + hm(p.paid_at || p.created_at) + '</td><td><code>' + esc(p.public_reference) + '</code></td>' +
          '<td><b>' + money(p.amount_cents || 0) + '</b>' + (p.refunded_cents && p.status === 'partially_refunded' ? '<br><span class="fcpc-note" style="margin:0">dont ' + money(p.refunded_cents) + ' remboursés</span>' : '') + '</td>' +
          '<td><span class="fcpc-tag ' + st[1] + '">' + esc(st[0]) + '</span>' + (p.status_note ? '<br><span class="fcpc-note" style="margin:0">' + esc(p.status_note) + (p.status_set_by ? ' · ' + esc(p.status_set_by) : '') + '</span>' : '') + '</td>' +
          '<td>' + (p.provider === 'manual' ? '<span class="fcpc-tag gold">Hors ligne</span>' : p.livemode ? '<span class="fcpc-tag ok">Réel</span>' : '<span class="fcpc-tag">Test</span>') + '</td><td>' + esc(p.customer_email || '—') + '</td>' +
          '<td style="white-space:nowrap">' + (p.id ? '<button class="fcpc-btn sm" data-payedit="' + esc(p.id) + '">' + (open ? 'Fermer' : 'Changer le statut') + '</button>' : '') + '</td></tr>';
        if (open) h += '<tr><td colspan="7"><div class="fcpc-atnew"><div class="fcpc-grid">' +
          '<label class="fcpc-f"><span>Nouveau statut</span><select id="pay-st">' + ['paid', 'pending', 'refunded', 'partially_refunded', 'offered', 'cancelled'].map(function (k) { return '<option value="' + k + '"' + (k === p.status ? ' selected' : '') + '>' + PAY_ST[k][0] + '</option>'; }).join('') + '</select></label>' +
          '<label class="fcpc-f"><span>Montant remboursé (si partiel)</span><input id="pay-amt" inputmode="decimal" placeholder="Ex. 40"></label>' +
          '<label class="fcpc-f" style="grid-column:span 2"><span>Motif (obligatoire pour un remboursement, un geste ou une annulation)</span><input id="pay-note" maxlength="300" placeholder="Ex. retard du chauffeur, trajet offert au client fidèle…"></label></div>' +
          '<p class="fcpc-note">Ce changement met à jour la Console, les finances et le reçu. Il n’envoie pas d’argent : pour rembourser une carte, faites-le dans Stripe (le statut remonte alors tout seul).</p>' +
          '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-paysave="' + esc(p.id) + '">Enregistrer</button></div></div></td></tr>';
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
    var en = /^en/i.test(x.locale || '');
    var t = en ? 'Hello ' + first + ',\n\nThe Maison confirms your booking ' + x.ref + ':\n' + longDateEn(x.date) + (x.time ? ' at ' + x.time : '') + '\n' +
      'Pick-up: ' + x.origin + (x.destination ? '\nDestination: ' + x.destination : '') +
      (x.range ? '\nVehicle: ' + String(rg(x.range)).replace('Confort', 'Comfort') : '') + (x.total ? '\nPrice: ' + x.total : '') +
      (x.dispatch ? '\nYour chauffeur: ' + x.dispatch.name.split(' ')[0] + (x.dispatch.vehicle ? ' · ' + x.dispatch.vehicle : '') : '') +
      '\n\nFollow your journey in My space: https://www.frenchclassprestige.com/en/my-space/\n\nFrench Class Prestige — The art of looking after you'
      : 'Bonjour ' + first + ',\n\nLa Maison confirme votre réservation ' + x.ref + ' :\n' + longDate(x.date) + ' à ' + x.time + '\n' +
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
  // Depuis la fiche d'une course : retour ou nouvelle course pour le même client.
  function rebookBlock(x) {
    if (!(CAN.manage || CAN.create) || x.category === 'private') return '';
    var r = x.ret || {}, h = '<h3>Réserver pour ce client</h3>';
    if (r.of) h += '<p class="fcpc-note">Ceci est le retour de la course <a href="#" data-open="' + esc(r.of) + '">' + esc(r.of) + '</a>.</p>';
    if (r.ref) h += '<p class="fcpc-note"><span class="fcpc-tag ok">Retour réservé</span> <a href="#" data-open="' + esc(r.ref) + '">' + esc(r.ref) + '</a></p>';
    else if (r.included) h += '<p class="fcpc-note"><span class="fcpc-tag warn">Retour à planifier</span> Le client l’a réservé avec l’aller, au même prix total. Rien de plus à encaisser.</p>';
    return h + '<div class="fcpc-acts">' + (!r.ref && !r.of && (!x.sub || x.sub === 'transfer') ? '<button class="fcpc-btn sm' + (r.included ? ' pri' : '') + '" data-rebook="return" data-ref="' + esc(x.ref) + '">Réserver le retour</button>' : '') +
      '<button class="fcpc-btn sm" data-rebook="new" data-ref="' + esc(x.ref) + '">Réserver une autre course</button></div>';
  }
  function openRebook(x, back) {
    var r = x.ret || {}, L = back && x.greeters ? x.greeters.legs.back.def : {};
    S.newFrom = { ref: x.ref, back: back, included: back && r.included, client: x.client, locale: x.locale, range: x.range, origin: back ? x.destination : '', destination: back ? x.origin : '', pax: x.pax, bags: x.bags, date: L.date || '', time: L.time || '', flight: L.flight || '' };
    openNew(true);
  }
  function openNew(keep) {
    if (keep !== true) S.newFrom = null;
    var F = S.newFrom;
    S.open = null;
    var d = document.getElementById('fcpc-drawer');
    var drv = '<option value="">— Plus tard —</option>' + S.drivers.filter(function (x) { return x.active; }).map(function (x) { return '<option value="' + esc(x.id) + '">' + esc(x.name + (x.vehicle ? ' · ' + x.vehicle : '')) + '</option>'; }).join('');
    d.innerHTML = '<button class="x" data-act="close">×</button><h2 style="font-size:30px;margin:0 0 4px">' + (F && F.back ? 'Réserver le retour' : 'Nouvelle course') + '</h2>' +
      '<div class="fcpc-sub">' + ((CAN.manage || CAN.validate) ? 'Avec un tarif convenu, la course est confirmée directement.' : 'La course sera transmise au gérant pour validation.') + '</div>' +
      (F ? '<p class="fcpc-note">Client : <b>' + esc(F.client || 'même client') + '</b> · repris de la course ' + esc(F.ref) + (F.included ? '<br>Retour compris dans le prix de l’aller : rien de plus à encaisser.' : '') + '</p>' : '') +
      '<h3>Reçue par</h3>' + pick('nc-ch', [['phone', 'Téléphone'], ['whatsapp', 'WhatsApp'], ['email', 'E-mail'], ['onsite', 'Sur place'], ['partner', 'Partenaire']], 'phone') +
      '<div' + (F ? ' hidden' : '') + '><h3>Client</h3><div class="fcpc-grid">' + field('nc-first', 'Prénom *') + field('nc-last', 'Nom') + field('nc-phone', 'Téléphone *', 'tel') + field('nc-email', 'E-mail', 'email') + '</div>' +
      '<label class="fcpc-chk"><input type="checkbox" id="nc-for"> Le passager est une autre personne</label>' +
      '<div id="nc-other" hidden class="fcpc-grid">' + field('nc-pname', 'Nom du passager') + field('nc-pphone', 'Téléphone du passager', 'tel') + '</div></div>' +
      '<h3>La course</h3>' + pick('nc-sub', [['transfer', 'Transfert'], ['hourly', 'Mise à disposition'], ['city_tour', 'City tour'], ['excursion', 'Excursion']], 'transfer') +
      '<div class="fcpc-grid" style="margin-top:10px">' + field('nc-date', 'Date *', 'date', ' value="' + esc(F ? F.date : S.date || C.today) + '"') + field('nc-time', 'Heure *', 'time', F ? ' value="' + esc(F.time) + '"' : '') + '</div>' +
      field('nc-origin', 'Prise en charge *', 'text', F ? ' value="' + esc(F.origin) + '"' : '') + '<div id="nc-dwrap">' + field('nc-dest', 'Destination *', 'text', F ? ' value="' + esc(F.destination) + '"' : '') + '</div>' +
      '<div id="nc-hwrap" hidden>' + field('nc-hours', 'Durée (heures, 3 minimum)', 'number', ' min="3" max="24" step="0.5" value="3"') + '</div>' +
      '<div class="fcpc-grid">' + field('nc-pax', 'Passagers', 'number', ' min="1" max="60" value="' + (F && F.pax || 1) + '"') + field('nc-bags', 'Bagages', 'number', ' min="0" max="99" value="' + (F && F.bags || 0) + '"') +
      field('nc-flight', 'Vol', 'text', F ? ' value="' + esc(F.flight) + '"' : '') + field('nc-train', 'Train') + '</div>' +
      '<h3>Véhicule et tarif</h3>' + pick('nc-range', [['c', 'Confort'], ['e', 'Business'], ['s', 'First'], ['v', 'Van'], ['w', 'Van VIP'], ['p', 'Sprinter VIP']], F && F.range || 'e') +
      '<div class="fcpc-grid" style="margin-top:10px">' + field('nc-price', 'Tarif convenu (€ TTC)', 'text', ' inputmode="decimal" ' + (F && F.included ? 'disabled placeholder="compris dans l’aller"' : 'placeholder="ex. 110"')) +
      (CAN.dispatch ? '<label class="fcpc-f"><span>Chauffeur</span><select id="nc-driver">' + drv + '</select></label>' : '') + '</div>' +
      '<label class="fcpc-f"><span>Note interne</span><textarea id="nc-note" rows="3" maxlength="1000" placeholder="Préférences, panneau, siège enfant…"></textarea></label>' +
      '<div class="fcpc-acts" style="margin-top:16px"><button class="fcpc-btn pri" data-act="create">Enregistrer la course</button><button class="fcpc-btn" data-act="close">Annuler</button></div>' +
      '<p class="fcpc-note" id="nc-err"></p>';
    d.classList.add('open');
    if (!S.drivers.length) api('drivers').then(function (r) { S.drivers = (r && r.drivers) || []; var sel = document.getElementById('nc-driver'); if (sel && S.drivers.length && sel.options.length < 2) S.drivers.filter(function (x) { return x.active; }).forEach(function (x) { sel.add(new Option(x.name + (x.vehicle ? ' · ' + x.vehicle : ''), x.id)); }); });
    setTimeout(function () { var f = document.getElementById(F ? 'nc-date' : 'nc-first'); if (f) f.focus(); }, 50);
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
      hours: document.getElementById('nc-hwrap').hidden ? '' : v('nc-hours'), pax: v('nc-pax'), bags: v('nc-bags'), flight: v('nc-flight'), train: v('nc-train'),
      range: document.getElementById('nc-range').getAttribute('data-val'), price: v('nc-price'), driver: v('nc-driver'), note: v('nc-note')
    };
    var F = S.newFrom; if (F) { body.from = F.ref; body['return'] = !!F.back; body.locale = F.locale; }
    btn.disabled = true;
    api('create', body).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { document.getElementById('nc-err').textContent = r.message || 'Enregistrement impossible.'; document.getElementById('nc-err').style.color = '#8c2f2f'; return; }
      var it = r.item; S.list.unshift(it);
      if (F && F.back) [S.items, S.list].forEach(function (L) { L.forEach(function (y) { if (y.ref === F.ref && y.ret) y.ret.ref = it.ref; }); });
      S.newFrom = null;
      if (it.date >= S.date && (S.tab === 'week' || it.date === S.date)) S.items.push(it);
      S.items.sort(function (a, b) { return (a.date + a.time).localeCompare(b.date + b.time); });
      toast('Course ' + it.ref + ' enregistrée.');
      rerender(); openDrawer(it.ref);
    });
  }

  // ---------- Finances ----------
  function eur(v) { return v == null ? '—' : Number(v).toLocaleString('fr-FR', { style: 'currency', currency: 'EUR' }); }
  function finBlock(x) {
    var f = x.finance || {};
    var cls = f.pct == null ? '' : (f.pct < 20 ? 'bad' : 'ok');
    var auto = f.cost != null && f.costSource && f.costSource !== 'saisi';
    return '<h3>Finances</h3><div class="fcpc-grid">' +
      '<label class="fcpc-f"><span>Prix client TTC (€)</span><input type="text" inputmode="decimal" id="fin-price" value="' + (f.price != null ? String(f.price).replace('.', ',') : '') + '"' + (f.offered ? ' disabled' : '') + '></label>' +
      '<label class="fcpc-f"><span>Pour le chauffeur (€)</span><input type="text" inputmode="decimal" id="fin-cost" value="' + (f.cost != null && !auto && !(f.bonus > 0) ? String(f.cost).replace('.', ',') : '') + '" placeholder="' + (auto ? esc(String(f.cost).replace('.', ',') + ' · ' + f.costSource) : 'Montant de la sous-traitance') + '"></label>' +
      '<label class="fcpc-f"><span>Prime chauffeur (€)</span><input type="text" inputmode="decimal" id="fin-bonus" value="' + (f.bonus > 0 ? String(f.bonus).replace('.', ',') : '') + '" placeholder="0"></label></div>' +
      '<label class="fcpc-ck" style="margin:0 0 10px"><input type="checkbox" id="fin-off"' + (f.offered ? ' checked' : '') + '> Course offerte au client (geste commercial) : il ne paie rien, la Maison règle le chauffeur</label>' +
      '<div class="fcpc-meta" style="margin:0 0 8px">' +
      (f.cost != null ? '<span class="fcpc-tag g">Chauffeur ' + eur(f.cost) + (auto ? ' · ' + esc(f.costSource) : '') + '</span>' : '') +
      (f.greeter > 0 ? '<span class="fcpc-tag g">Greeter ' + eur(f.greeter) + '</span>' : x.greeters && x.greeters.todo ? '<span class="fcpc-tag warn">Greeter non déduit : pas encore confirmé</span>' : '') +
      (f.marginTtc != null ? '<span class="fcpc-tag ' + cls + '">Maison ' + eur(f.marginTtc) + ' TTC</span>' : '') +
      (f.offered ? '<span class="fcpc-tag gold">Offerte au client · geste commercial</span>' : f.margin != null ? '<span class="fcpc-tag">Après TVA ' + eur(f.margin) + ' · ' + f.pct + ' %</span>' : '<span class="fcpc-tag warn">Marge non calculée</span>') +
      (f.source && f.source !== 'saisi' ? '<span class="fcpc-tag">Prix ' + esc(f.source) + '</span>' : '') + '</div>' +
      (f.marginTtc != null && f.vat != null ? '<p class="fcpc-note" style="margin:0 0 8px">Sur ' + eur(f.price) + ' payés par le client : ' + eur(f.cost) + ' pour le chauffeur, ' + (f.greeter > 0 ? eur(f.greeter) + ' pour le Greeter, ' : '') + eur(f.marginTtc) + ' pour la Maison, dont ' + eur(f.vat) + ' de TVA (10 %) à reverser. Il reste ' + eur(f.margin) + '.</p>' : '') +
      (auto ? '<p class="fcpc-note" style="margin:0 0 8px">Montant calculé par votre règle de sous-traitance (onglet Finances). Saisissez un montant pour cette course seulement si elle fait exception.</p>' : '') +
      (f.pct != null && f.pct < 20 ? '<p class="fcpc-note" style="color:#8c2f2f">Marge sous le seuil de 20 %.</p>' : '') +
      '<div class="fcpc-acts"><button class="fcpc-btn sm pri" data-act="fin-save" data-ref="' + esc(x.ref) + '">Enregistrer les montants</button></div>';
  }
  function saveFin(btn) {
    var ref = btn.getAttribute('data-ref');
    btn.disabled = true;
    api('finance/course', { ref: ref, offered: !!(document.getElementById('fin-off') || {}).checked, price: (document.getElementById('fin-off') || {}).checked ? '0' : document.getElementById('fin-price').value, cost: document.getElementById('fin-cost').value, bonus: (document.getElementById('fin-bonus') || {}).value || '' }).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; }
      if (r.item) replaceItem(r.item);
      toast('Montants enregistrés.');
      if (S.tab === 'finance') loadFinance(true); else rerender();
      openDrawer(ref);
    });
  }
  function periodRange(p) {
    var t = new Date(C.today + 'T12:00:00'), y = t.getFullYear(), m = t.getMonth();
    function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
    if (p === 'last') return [iso(new Date(y, m - 1, 1)), iso(new Date(y, m, 0))];
    if (p === 'week') { var w = new Date(t); w.setDate(t.getDate() - ((t.getDay() + 6) % 7)); var e = new Date(w); e.setDate(w.getDate() + 6); return [iso(w), iso(e)]; }
    if (p === '30') { var a = new Date(t); a.setDate(t.getDate() - 30); return [iso(a), C.today]; }
    if (p === 'year') return [y + '-01-01', y + '-12-31'];
    if (p === 'custom') { var f = document.getElementById('fin-from'), to = document.getElementById('fin-to'); if (f && to && f.value && to.value) return [f.value, to.value]; }
    return [iso(new Date(y, m, 1)), iso(new Date(y, m + 1, 0))];
  }
  // Grille des prix clients TTC, modifiable par le gérant.
  function gridBlock() {
    var G = S.grid;
    if (!G) { api('grid').then(function (j) { if (j.ok) { S.grid = j; if (S.tab === 'finance') renderFinance(); } }); return ''; }
    var g = G.grid, d = G.default, ed = CAN.manage, T = [['c', 'Confort'], ['e', 'Business'], ['s', 'First'], ['v', 'Van']];
    var cell = function (sec, row, t, v, dv) { var key = sec + '|' + row + '|' + t; return '<td' + (v != dv ? ' class="chg" title="Tarif d’origine : ' + String(dv).replace('.', ',') + '"' : '') + '>' + (ed ? '<input data-grid="' + key + '" inputmode="decimal" value="' + String(v).replace('.', ',') + '">' : eur(v)) + '</td>'; };
    var row = function (sec, k, label) { return '<tr><th>' + esc(label) + '</th>' + T.map(function (t) { return cell(sec, k, t[0], g[sec][k][t[0]], d[sec][k][t[0]]); }).join('') + '</tr>'; };
    var h = '<details class="fcpc-payout"' + (S.gridOpen ? ' open' : '') + '><summary><b>Grille des prix clients</b> · ' + (G.changed ? 'modifiée' : 'tarifs d’origine') + ' · prix TTC par gamme</summary>' +
      '<p class="fcpc-note">Les prix que paient vos clients, avant majorations (haute période, dernière minute). Ils s’appliquent à la réservation en ligne, à Mon espace et au paiement dès l’enregistrement. Une case modifiée est surlignée ; survolez-la pour voir le tarif d’origine.</p>' +
      '<table class="fcpc-table fcpc-grid2"><thead><tr><th>Trajet</th>' + T.map(function (t) { return '<th>' + t[1] + '</th>'; }).join('') + '</tr></thead><tbody>' +
      Object.keys(G.rows.prices).map(function (k) { return row('prices', k, G.rows.prices[k]); }).join('') +
      '<tr class="sep"><th colspan="5">Trajets dans Paris et autour, selon la zone</th></tr>' + Object.keys(G.rows.zones).map(function (k) { return row('zones', k, G.rows.zones[k]); }).join('') +
      '<tr class="sep"><th colspan="5">Mise à disposition et longues distances</th></tr>' +
      '<tr><th>Mise à disposition, par heure</th>' + T.map(function (t) { return cell('hourly', '', t[0], g.hourly[t[0]], d.hourly[t[0]]); }).join('') + '</tr>' +
      '<tr><th>Prix au kilomètre (hors Paris)</th>' + T.map(function (t) { return cell('rates', '', t[0], g.rates[t[0]], d.rates[t[0]]); }).join('') + '</tr></tbody></table>' +
      (ed ? '<div class="fcpc-acts" style="margin-top:10px"><button class="fcpc-btn pri" data-act="grid-save">Enregistrer la grille</button>' + (G.changed ? '<button class="fcpc-btn" data-act="grid-reset">Revenir aux tarifs d’origine</button>' : '') + '</div>' : '<p class="fcpc-note">Seul le gérant peut modifier la grille.</p>') +
      '<p class="fcpc-note">Les prix écrits dans le texte des pages (« à partir de 110 € ») ne changent pas d’eux-mêmes : demandez-moi de les mettre à jour après un changement de grille.</p></details>';
    return h;
  }
  function saveGrid(btn, reset) {
    var b = { prices: {}, zones: {}, hourly: {}, rates: {} };
    if (reset) { if (!confirm('Revenir aux tarifs d’origine pour toute la grille ?')) return; b = { reset: 1 }; }
    else main().querySelectorAll('[data-grid]').forEach(function (i) {
      var p = i.getAttribute('data-grid').split('|'), v = +String(i.value).replace(',', '.').replace(/\s|€/g, '');
      if (!(v > 0)) return;
      if (p[0] === 'hourly' || p[0] === 'rates') b[p[0]][p[2]] = v; else { b[p[0]][p[1]] = b[p[0]][p[1]] || {}; b[p[0]][p[1]][p[2]] = v; }
    });
    btn.disabled = true;
    api('grid', b).then(function (j) { btn.disabled = false; if (!j.ok) { toast(j.message || 'Enregistrement impossible.'); return; } S.grid = j; S.gridOpen = true; renderFinance(); toast(reset ? 'Grille d’origine rétablie.' : 'Grille enregistrée : les nouveaux prix s’appliquent dès maintenant.'); });
  }
  function legalBlock() {
    if (!CAN.manage) return '';
    var G = S.legal;
    if (!G) { api('legal').then(function (j) { if (j.ok) { S.legal = j.legal; if (S.tab === 'finance') renderFinance(); } }); return ''; }
    var f = function (k, l, ph) { return '<label class="fcpc-f"><span>' + l + '</span><input id="lg-' + k + '" value="' + esc(G[k] || '') + '" placeholder="' + esc(ph || '') + '"></label>'; };
    return '<details class="fcpc-payout"><summary><b>Bon de mission</b> · ' + (G.evtc ? 'registre VTC ' + esc(G.evtc) : '<span style="color:#8c2f2f">numéro d’inscription au registre VTC à compléter</span>') + '</summary>' +
      '<p class="fcpc-note">Envoyé par e-mail au chauffeur dès qu’une course lui est confiée. Il vaut justificatif de réservation préalable : exploitant et numéro au registre VTC, nom et téléphone du client, date et heure de la réservation, date, heure et lieu de prise en charge.</p>' +
      '<div class="fcpc-grid">' + f('evtc', 'N° d’inscription au registre VTC', 'EVTC…') + f('company', 'Exploitant') + f('address', 'Adresse') + f('siret', 'SIRET') + f('review', 'Lien « Laisser un avis » Google', 'https://g.page/r/…/review') + f('phone', 'Téléphone de la Maison') + '</div>' +
      '<div class="fcpc-acts"><button class="fcpc-btn pri" data-act="lg-save">Enregistrer</button></div></details>';
  }
  function pricingBlock() {
    var P = S.pricing;
    if (!P) { api('pricing').then(function (j) { if (j.ok) { S.pricing = j.rules; if (S.tab === 'finance') renderFinance(); } }); return ''; }
    var per = S.perDraft || (S.perDraft = JSON.parse(JSON.stringify(P.periods)));
    var now = C.today, cur = per.filter(function (p) { return now >= p.from && now <= p.to; })[0];
    var h = '<details class="fcpc-payout"' + (S.pricingOpen ? ' open' : '') + '><summary><b>Tarifs : réservation, dernière minute, hautes périodes</b> · ' +
      (cur ? 'en ce moment : ' + esc(cur.name) + ' +' + String(cur.pct).replace('.', ',') + ' %' : 'grille normale') + ' · réservation au moins ' + P.lead + ' min avant' + (P.lm_on ? ' · dernière minute +' + String(P.lm_pct).replace('.', ',') + ' %' : '') + '</summary>' +
      '<p class="fcpc-note">S’applique à toutes les réservations en ligne (site et Mon espace), au prix affiché comme au prix encaissé. Les courses que vous saisissez dans la Console gardent le prix que vous indiquez.</p>' +
      '<div class="fcpc-pay"><label class="fcpc-f"><span>Réservation au moins (minutes avant)</span><input type="number" min="0" max="1440" step="15" id="pr-lead" value="' + P.lead + '"></label>' +
      '<label class="fcpc-ck"><input type="checkbox" id="pr-lm"' + (P.lm_on ? ' checked' : '') + '> Accepter la dernière minute, majorée</label>' +
      '<label class="fcpc-f"><span>Majoration dernière minute (%)</span><input type="text" inputmode="decimal" id="pr-lmpct" value="' + String(P.lm_pct).replace('.', ',') + '"></label></div>' +
      '<p class="fcpc-note">Sans la case, une course demandée moins de ' + P.lead + ' min avant est refusée, avec une invitation à écrire à la Maison sur WhatsApp.</p>' +
      '<span class="fcpc-pgt" style="display:block;margin-top:10px">Hautes périodes</span><table class="fcpc-table fcpc-per"><thead><tr><th>Événement</th><th>Du</th><th>Au</th><th>Majoration</th><th></th></tr></thead><tbody>' +
      (per.length ? per.map(function (p, i) {
        return '<tr' + (now >= p.from && now <= p.to ? ' class="cur"' : '') + '><td><input data-per="' + i + '" data-k="name" value="' + esc(p.name) + '" maxlength="60" placeholder="Fashion Week"></td><td><input type="date" data-per="' + i + '" data-k="from" value="' + esc(p.from) + '"></td><td><input type="date" data-per="' + i + '" data-k="to" value="' + esc(p.to) + '"></td>' +
          '<td><input data-per="' + i + '" data-k="pct" inputmode="decimal" value="' + String(p.pct).replace('.', ',') + '" style="width:60px"> %</td><td><button class="fcpc-btn sm" data-perdel="' + i + '">Retirer</button></td></tr>';
      }).join('') : '<tr><td colspan="5" class="fcpc-note">Aucune haute période : la grille normale s’applique toute l’année.</td></tr>') + '</tbody></table>' +
      '<div class="fcpc-acts" style="margin-top:10px"><button class="fcpc-btn" data-act="per-add">+ Haute période</button><button class="fcpc-btn pri" data-act="pr-save">Enregistrer les tarifs</button></div></details>';
    return h;
  }
  function readPeriods() {
    main().querySelectorAll('[data-per]').forEach(function (i) { var p = S.perDraft[+i.getAttribute('data-per')]; if (p) { var k = i.getAttribute('data-k'); p[k] = k === 'pct' ? +String(i.value).replace(',', '.') || 0 : i.value; } });
  }
  function savePricing(btn) {
    readPeriods();
    var n = function (id) { return +String(document.getElementById(id).value || '').replace(',', '.') || 0; };
    var b = { lead: n('pr-lead'), lm_on: document.getElementById('pr-lm').checked, lm_pct: n('pr-lmpct'), periods: S.perDraft.filter(function (p) { return p.from && p.to; }) };
    btn.disabled = true;
    api('pricing', b).then(function (j) { btn.disabled = false; if (!j.ok) { toast(j.message || 'Enregistrement impossible.'); return; } S.pricing = j.rules; S.perDraft = null; S.pricingOpen = true; renderFinance(); toast('Tarifs enregistrés : ils s’appliquent dès maintenant.'); });
  }
  function payoutBlock() {
    var P = S.payout;
    if (!P) { api('payout').then(function (j) { if (j.ok) { S.payout = j; if (S.tab === 'finance') renderFinance(); } }); return ''; }
    var R = P.rules, ex = 130, base = R.base === 'ttc' ? ex : ex / 1.1, v = base * R.pct / 100;
    v = R.round === 5 ? Math.floor(v / 5) * 5 : (R.round === 1 ? Math.floor(v) : Math.round(v * 100) / 100);
    var vat = Math.round((ex - ex / 1.1) * 100) / 100;
    var h = '<details class="fcpc-payout"' + (S.payoutOpen ? ' open' : '') + '><summary><b>Rémunération des chauffeurs</b> · ' + (R.on ? 'automatique : ' + String(R.pct).replace('.', ',') + ' % du prix ' + R.base.toUpperCase() : 'saisie course par course') + '</summary>' +
      '<p class="fcpc-note">Programmez une fois ce qui revient au chauffeur : la Console le calcule sur chaque course, le chauffeur le voit dès qu’elle lui est confiée, et la marge de la Maison apparaît partout. Un montant saisi sur une course reste toujours prioritaire.</p>' +
      '<div class="fcpc-pay"><label class="fcpc-ck"><input type="checkbox" id="po-on"' + (R.on ? ' checked' : '') + '> Calculer automatiquement</label>' +
      '<label class="fcpc-f"><span>Part du chauffeur (%)</span><input type="text" inputmode="decimal" id="po-pct" value="' + String(R.pct).replace('.', ',') + '"></label>' +
      '<label class="fcpc-f"><span>Calculée sur le prix</span><select id="po-base"><option value="ttc"' + (R.base === 'ttc' ? ' selected' : '') + '>TTC (payé par le client)</option><option value="ht"' + (R.base === 'ht' ? ' selected' : '') + '>HT</option></select></label>' +
      '<label class="fcpc-f"><span>Arrondi</span><select id="po-round"><option value="1"' + (R.round === 1 ? ' selected' : '') + '>À l’euro inférieur</option><option value="5"' + (R.round === 5 ? ' selected' : '') + '>Aux 5 € inférieurs</option><option value="0"' + (R.round === 0 ? ' selected' : '') + '>Au centime</option></select></label></div>' +
      '<p class="fcpc-note">Exemple : course à ' + eur(ex) + ' → chauffeur ' + eur(v) + ', Maison ' + eur(ex - v) + ' TTC, dont ' + eur(vat) + ' de TVA à reverser.</p>' +
      subGridHtml(R.sub) +
      '<div class="fcpc-pay2"><div><span class="fcpc-pgt">Par chauffeur (si différent)</span>' + P.drivers.map(function (d) {
        var k = String(d.id).toLowerCase().replace(/[^a-z0-9_\-]/g, '');
        return '<label class="fcpc-pr"><span>' + esc(d.name) + '</span><input type="text" inputmode="decimal" data-podrv="' + esc(k) + '" value="' + (R.drivers[k] != null ? String(R.drivers[k]).replace('.', ',') : '') + '" placeholder="' + String(R.pct).replace('.', ',') + '"> %</label>';
      }).join('') + '</div><div><span class="fcpc-pgt">Par gamme (si différent)</span>' + Object.keys(RANGE).map(function (k) {
        return '<label class="fcpc-pr"><span>' + esc(RANGE[k]) + '</span><input type="text" inputmode="decimal" data-porng="' + k + '" value="' + (R.ranges[k] != null ? String(R.ranges[k]).replace('.', ',') : '') + '" placeholder="' + String(R.pct).replace('.', ',') + '"> %</label>';
      }).join('') + '</div></div><p class="fcpc-note">Priorité : montant saisi sur la course, puis le pourcentage du chauffeur, puis la grille de sous-traitance, puis le pourcentage de la gamme, puis la règle générale.</p>' +
      '<div class="fcpc-acts"><button class="fcpc-btn pri" data-act="po-save">Enregistrer la règle</button></div></details>';
    return h;
  }
  // Grille de sous-traitance : ce que touche le chauffeur, trajet par trajet et par gamme (tarif plein, véhicule récent).
  function subGridHtml(SG) {
    if (!SG || !SG.routes) return '';
    var T = [['c', 'Confort'], ['e', 'Business (Classe E)'], ['v', 'Van (Classe V)'], ['s', 'First (Classe S)']];
    var f = function (v) { return v == null ? '' : String(v).replace('.', ','); };
    return '<div class="fcpc-sgbox"><label class="fcpc-ck"><input type="checkbox" id="sg-on"' + (SG.on ? ' checked' : '') + '> Grille de sous-traitance (montant minimum versé au chauffeur, TTC)</label>' +
      '<p class="fcpc-note" style="margin:4px 0 8px">Montants du tarif plein, véhicule de ' + SG.fullFrom + ' ou plus récent. Business, Van et First de ' + (SG.fullFrom - 4) + ' à ' + (SG.fullFrom - 1) + ' : la décote ci-dessous est retirée par course et par heure. Case vide : la course se paie au kilomètre.</p>' +
      '<table class="fcpc-table fcpc-grid2"><thead><tr><th>Trajet</th>' + T.map(function (t) { return '<th>' + t[1] + '</th>'; }).join('') + '</tr></thead><tbody>' +
      Object.keys(SG.routes).map(function (k) {
        return '<tr><th>' + esc(SG.routes[k]) + (k === 'hour' ? ' <small>(' + SG.minh + ' h min.)</small>' : '') + '</th>' + T.map(function (t) {
          var v = SG.grid[t[0]][k], old = t[0] !== 'c' && v != null ? v - SG.age : null;
          return '<td><input data-sg="' + t[0] + '|' + k + '" inputmode="decimal" value="' + f(v) + '" placeholder="au km">' + (old != null ? '<small class="fcpc-sgm">' + (SG.fullFrom - 4) + '–' + (SG.fullFrom - 1) + ' : ' + eur(old) + '</small>' : '') + '</td>';
        }).join('') + '</tr>';
      }).join('') +
      '<tr><th>Prix au kilomètre (hors forfait)</th>' + T.map(function (t) { return '<td><input data-sgkm="' + t[0] + '" inputmode="decimal" value="' + (SG.km[t[0]] != null ? Number(SG.km[t[0]]).toFixed(2).replace('.', ',') : '') + '"></td>'; }).join('') + '</tr>' +
      '</tbody></table>' +
      '<div class="fcpc-pay"><label class="fcpc-f"><span>Décote ' + (SG.fullFrom - 4) + '–' + (SG.fullFrom - 1) + ' (€ par course et par heure)</span><input type="text" inputmode="decimal" id="sg-age" value="' + f(SG.age) + '"></label>' +
      '<label class="fcpc-f"><span>Accueil en gare (€, Business, Van, First)</span><input type="text" inputmode="decimal" id="sg-gare" value="' + f(SG.gare) + '"></label>' +
      '<label class="fcpc-f"><span>Confort : minimum par course (€)</span><input type="text" inputmode="decimal" id="sg-cmin" value="' + f(SG.cmin) + '"></label>' +
      '<label class="fcpc-f"><span>Mise à disposition : heures minimum payées</span><input type="text" inputmode="numeric" id="sg-minh" value="' + SG.minh + '"></label></div>' +
      '<p class="fcpc-note">Véhicules acceptés : Business, Van et First à partir de ' + SG.minYear.e + ', Confort à partir de ' + SG.minYear.c + '. L’année se renseigne dans Chauffeurs (carte grise). Année manquante : tarif ' + (SG.fullFrom - 4) + '–' + (SG.fullFrom - 1) + ' appliqué. Banlieue = petite couronne (92, 93, 94) ; au-delà, prix au kilomètre sur la distance de la course.</p></div>';
  }
  // Objet oublié : part du chauffeur et frais Stripe → prix payé par le client (arrondi à l'euro supérieur).
  function lostSetBlock() {
    var L = S.lostSet;
    if (!L) { api('lost-settings').then(function (j) { if (j.ok) { S.lostSet = j.lost; if (S.tab === 'finance') renderFinance(); } }); return ''; }
    var f = function (v) { return String(v).replace('.', ','); };
    return '<details class="fcpc-payout"><summary><b>Objet oublié</b> · le client paie ' + L.price + ' € · ' + f(L.pay) + ' € pour le chauffeur</summary>' +
      '<p class="fcpc-note">Quand un client signale un objet oublié et que le chauffeur le retrouve, le client règle la restitution en ligne. Le prix couvre la part du chauffeur et les frais Stripe : le chauffeur touche sa part en entier, ajoutée à sa rémunération de la course.</p>' +
      '<div class="fcpc-pay"><label class="fcpc-f"><span>Part du chauffeur (€)</span><input id="lo-pay" inputmode="decimal" value="' + f(L.pay) + '"' + (CAN.manage ? '' : ' disabled') + '></label>' +
      '<label class="fcpc-f"><span>Frais Stripe (%)</span><input id="lo-pct" inputmode="decimal" value="' + f(L.pct) + '"' + (CAN.manage ? '' : ' disabled') + '></label>' +
      '<label class="fcpc-f"><span>Frais Stripe fixes (€)</span><input id="lo-fixed" inputmode="decimal" value="' + f(L.fixed) + '"' + (CAN.manage ? '' : ' disabled') + '></label></div>' +
      '<p class="fcpc-note">Cartes européennes standard : 1,5 % + 0,25 €. Hors Europe, Stripe prend davantage : l’arrondi à l’euro supérieur couvre la différence.</p>' +
      (CAN.manage ? '<div class="fcpc-acts"><button class="fcpc-btn pri" data-act="lo-save">Enregistrer</button></div>' : '') + '</details>';
  }
  function savePayout(btn) {
    var n = function (v) { v = String(v || '').replace(',', '.').trim(); return v === '' ? null : +v; };
    var b = { on: document.getElementById('po-on').checked, pct: n(document.getElementById('po-pct').value), base: document.getElementById('po-base').value, round: +document.getElementById('po-round').value, drivers: {}, ranges: {} };
    main().querySelectorAll('[data-podrv]').forEach(function (i) { var v = n(i.value); if (v != null) b.drivers[i.getAttribute('data-podrv')] = v; });
    main().querySelectorAll('[data-porng]').forEach(function (i) { var v = n(i.value); if (v != null) b.ranges[i.getAttribute('data-porng')] = v; });
    var sg = document.getElementById('sg-on');
    if (sg) {
      b.sub = { v: 2, on: sg.checked, minh: +document.getElementById('sg-minh').value || 3, age: n(document.getElementById('sg-age').value), gare: n(document.getElementById('sg-gare').value), cmin: n(document.getElementById('sg-cmin').value), grid: {}, km: {} };
      main().querySelectorAll('[data-sg]').forEach(function (i) { var p = i.getAttribute('data-sg').split('|'), v = n(i.value); b.sub.grid[p[0]] = b.sub.grid[p[0]] || {}; b.sub.grid[p[0]][p[1]] = v > 0 ? v : null; });
      main().querySelectorAll('[data-sgkm]').forEach(function (i) { var v = n(i.value); if (v > 0) b.sub.km[i.getAttribute('data-sgkm')] = v; });
    }
    if (!(b.pct > 0 && b.pct <= 100)) { toast('Indiquez un pourcentage entre 1 et 100.'); return; }
    btn.disabled = true;
    api('payout', b).then(function (j) { btn.disabled = false; if (!j.ok) { toast(j.message || 'Enregistrement impossible.'); return; } S.payout = j; S.payoutOpen = true; toast('Règle enregistrée. Les courses sont recalculées.'); loadFinance(true); });
  }
  function loadFinance(silent) {
    var r = periodRange(S.period);
    if (!silent) main().innerHTML = '<div class="fcpc-loading">Calcul des finances…</div>';
    api('finance?from=' + r[0] + '&to=' + r[1]).then(function (j) {
      if (!j.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(j.message || 'Lecture impossible.') + '</div>'; return; }
      S.fin = j; S.finItems = j.items || []; renderFinance();
    });
  }
  function bars(rows, label) {
    if (!rows.length) return '<p class="fcpc-note">Aucune donnée.</p>';
    var max = Math.max.apply(null, rows.map(function (r) { return r.ht || 0; }).concat([1]));
    return '<table class="fcpc-table"><thead><tr><th>' + label + '</th><th>Courses</th><th>CA HT mesuré</th><th>Rémunérations</th><th>Marge</th><th style="width:28%"></th></tr></thead><tbody>' +
      rows.map(function (r) {
        var cls = r.pct == null ? '' : (r.pct < 20 ? 'bad' : 'ok');
        return '<tr><td>' + esc(r.label || r.key) + '</td><td>' + r.courses + (r.measured < r.courses ? ' <small style="color:#9a5b12">(' + (r.courses - r.measured) + ' sans marge)</small>' : '') + '</td><td>' + eur(r.ht) + '</td><td>' + eur(r.cost) + '</td>' +
          '<td>' + (r.pct == null ? '—' : '<span class="fcpc-tag ' + cls + '">' + eur(r.margin) + ' · ' + r.pct + ' %</span>') + '</td>' +
          '<td><div class="fcpc-bar"><i style="width:' + Math.round((r.ht || 0) / max * 100) + '%"></i></div></td></tr>';
      }).join('') + '</tbody></table>';
  }
  function renderFinance() {
    var F = S.fin, T = F.summary.totals, B = F.summary.by, A = F.summary.alerts;
    var per = [['month', 'Ce mois'], ['last', 'Mois dernier'], ['week', 'Cette semaine'], ['30', '30 derniers jours'], ['year', 'Cette année']];
    var h = '<div class="fcpc-head"><div><h2>Finances</h2><div class="fcpc-sub">Du ' + longDate(F.from) + ' au ' + longDate(F.to) + ' · marge calculée sur le prix HT (TVA transport 10 %)</div></div>' +
      '<div class="fcpc-nav"><input type="date" id="fin-from" value="' + esc(F.from) + '"><input type="date" id="fin-to" value="' + esc(F.to) + '"></div></div>';
    h += '<div class="fcpc-chips">' + per.map(function (p) { return '<button data-period="' + p[0] + '"' + (S.period === p[0] ? ' class="on"' : '') + '>' + p[1] + '</button>'; }).join('') + '</div>';
    h += '<div class="fcpc-kpis">' + kpi(T.courses, 'Courses') + kpi(eur(T.ttc), 'Chiffre d’affaires TTC') + kpi(eur(T.ht), 'Chiffre d’affaires HT') +
      kpi(eur(T.margin), 'Marge mesurée') + kpi(T.pct == null ? '—' : T.pct + ' %', 'Taux de marge', T.pct != null && T.pct < 20) + '</div>';
    h += '<p class="fcpc-note" style="margin-top:-10px">' + T.priced + ' course(s) avec prix, ' + T.costed + ' avec rémunération chauffeur. La marge n’est mesurée que lorsque les deux sont connus.</p>';
    h += gridBlock();
    h += pricingBlock();
    h += payoutBlock();
    h += lostSetBlock();
    h += legalBlock();
    h += '<h3>À surveiller · ' + A.length + '</h3>';
    if (!A.length) h += '<p class="fcpc-note">Rien à signaler sur la période.</p>';
    else h += '<table class="fcpc-table"><thead><tr><th>Date</th><th>Course</th><th>Client</th><th>Motif</th></tr></thead><tbody>' + A.map(function (a) {
      return '<tr class="click" data-open="' + esc(a.ref) + '"><td>' + esc(shortDate(a.date)) + '</td><td><code>' + esc(a.ref) + '</code></td><td>' + esc(a.client || '—') + '</td><td>' +
        (a.why === 'marge' ? '<span class="fcpc-tag bad">Marge ' + a.pct + ' % · ' + eur(a.margin) + '</span>' : '<span class="fcpc-tag warn">' + (a.why === 'prix' ? 'Prix à renseigner' : 'Rémunération à renseigner') + '</span>') + '</td></tr>';
    }).join('') + '</tbody></table>';
    h += '<h3>Par gamme</h3>' + bars(B.range.map(function (r) { r.label = RANGE[r.key] || r.key; return r; }), 'Gamme');
    h += '<h3>Par chauffeur</h3>' + bars(B.driver, 'Chauffeur');
    h += '<h3>Par prestation</h3>' + bars(B.sub.map(function (r) { r.label = SUB[r.key] || r.key; return r; }), 'Prestation');
    main().innerHTML = h;
  }

  // ---------- Dossier chauffeur ----------
  var DOCS = [['vtc_card', 'Carte professionnelle VTC', 1], ['registry', 'Inscription au registre VTC', 1], ['licence', 'Permis de conduire', 1], ['insurance', 'Assurance RC professionnelle', 1],
    ['transport_ins', 'Assurance transport de personnes à titre onéreux', 1], ['vehicle_ins', 'Assurance auto du véhicule', 1], ['registration', 'Carte grise du véhicule', 0], ['inspection', 'Contrôle technique', 1], ['kbis', 'Kbis ou avis INSEE', 0], ['urssaf', 'Attestation de vigilance URSSAF (6 mois)', 1], ['rib', 'RIB reçu (non conservé ici)', 0],
    ['veh_front', 'Photo du véhicule · avant', 0], ['veh_back', 'Photo du véhicule · arrière', 0], ['veh_left', 'Photo du véhicule · côté gauche', 0], ['veh_right', 'Photo du véhicule · côté droit', 0], ['veh_inside', 'Photo du véhicule · intérieur (banquette arrière)', 0]];
  function docUrl(d, doc, pending) { return C.api + 'driver-doc?id=' + encodeURIComponent(d.id) + '&doc=' + doc + (pending ? '&which=pending' : '') + '&_wpnonce=' + C.nonce + '&v=' + Date.now(); }
  function pendingDocs(d) { var n = 0, x = (d.dossier && d.dossier.docs) || {}; for (var k in x) if (x[k] && x[k].pending) n++; return n; }
  function dossierPill(d) {
    var st = (d.check && d.check.state) || 'incomplete';
    var m = { ok: ['Complet', 'ok'], soon: ['Échéance proche', 'warn'], incomplete: ['À compléter', 'warn'], blocked: ['Bloqué', 'bad'] }[st];
    return '<span class="fcpc-tag ' + m[1] + '">' + m[0] + '</span>' + (d.photoPending ? ' <span class="fcpc-tag warn">Photo à valider</span>' : '') + (pendingDocs(d) ? ' <span class="fcpc-tag warn">' + pendingDocs(d) + ' pièce' + (pendingDocs(d) > 1 ? 's' : '') + ' à valider</span>' : '');
  }
  function dossierAlerts() {
    if (!(CAN.manage || CAN.drivers) || !S.drivers.length) return '';
    var rows = [];
    S.drivers.forEach(function (d) {
      if (!d.active || !d.check) return;
      if (d.check.expired.length) rows.push('<li><b>' + esc(d.name) + '</b> : ' + esc(d.check.expired.join(', ')) + ' expiré(s). Affectation bloquée. <a href="#" data-dossier="' + esc(d.id) + '">Ouvrir le dossier</a></li>');
      if (d.photoPending) rows.push('<li><b>' + esc(d.name) + '</b> : nouvelle photo de profil à valider. <a href="#" data-dossier="' + esc(d.id) + '">Voir la photo</a></li>');
      (d.check.soon || []).forEach(function (s) { rows.push('<li><b>' + esc(d.name) + '</b> : ' + esc(s.doc) + ' expire le ' + esc(shortDate(s.date)) + '. <a href="#" data-dossier="' + esc(d.id) + '">Ouvrir le dossier</a></li>'); });
    });
    return rows.length ? '<div class="fcpc-alert"><b>Documents chauffeurs</b><ul>' + rows.join('') + '</ul></div>' : '';
  }
  function openDossier(id) {
    var d = S.drivers.filter(function (x) { return x.id === id; })[0]; if (!d) return;
    S.open = null;
    var D = d.dossier || { docs: {} }, docs = D.docs || {}, ck = d.check || { missing: [], expired: [], soon: [] };
    var dr = document.getElementById('fcpc-drawer');
    function sel(id2, opts, v) { return '<select id="' + id2 + '">' + opts.map(function (o) { return '<option value="' + o[0] + '"' + (o[0] === v ? ' selected' : '') + '>' + o[1] + '</option>'; }).join('') + '</select>'; }
    dr.innerHTML = '<button class="x" data-act="close">×</button><div class="fcpc-sub">Dossier chauffeur</div><h2 style="font-size:30px;margin:4px 0 6px">' + esc(d.name) + '</h2>' + dossierPill(d) +
      (ck.missing.length ? '<p class="fcpc-note">À compléter : ' + esc(ck.missing.join(', ')) + '.</p>' : '') +
      photoBlock(d) +
      '<h3>Statut</h3><div class="fcpc-grid">' +
      '<label class="fcpc-f"><span>Statut</span>' + sel('dz-status', [['micro', 'Auto-entrepreneur (micro-entreprise)'], ['independant', 'Indépendant (entreprise individuelle)'], ['societe', 'Société (SASU, EURL, SARL…)'], ['salarie', 'Salarié'], ['flotte', 'Via un gestionnaire de flotte']], D.status || 'independant') + '</label>' +
      '<label class="fcpc-f"><span>Raison sociale (société ou flotte)</span><input id="dz-company" value="' + esc(D.company || '') + '" placeholder="Ex. KB Prestige SASU"></label>' +
      '<label class="fcpc-f"><span>SIRET (14 chiffres)</span><input id="dz-siret" inputmode="numeric" value="' + esc(D.siret || '') + '"></label>' +
      '<label class="fcpc-f"><span>N° au registre VTC (bon de mission)</span><input id="dz-evtc" autocapitalize="characters" value="' + esc(D.evtc || '') + '" placeholder="EVTC…"></label>' +
      '<label class="fcpc-f"><span>TVA</span>' + sel('dz-vat', [['franchise', 'Franchise en base (art. 293 B)'], ['assujetti', 'Assujetti à la TVA']], D.vat || 'franchise') + '</label>' +
      '<label class="fcpc-f"><span>N° de TVA (si assujetti)</span><input id="dz-vatno" value="' + esc(D.vat_no || '') + '"></label>' +
      '<label class="fcpc-f"><span>Mandat d’autofacturation signé le</span><input type="date" id="dz-mandate" value="' + esc(D.mandate || '') + '"></label></div>' +
      '<label class="fcpc-f"><span>Adresse professionnelle</span><input id="dz-address" value="' + esc(D.address || '') + '"></label>' +
      '<h3>Pièces réglementaires</h3><table class="fcpc-table"><thead><tr><th>Pièce</th><th>Reçue</th><th>Échéance</th><th>Copie</th></tr></thead><tbody>' +
      DOCS.map(function (k) {
        var x = docs[k[0]] || {}, pend = '';
        if (x.pending) pend = '<tr><td colspan="4" style="background:#fbf6ea"><div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center"><span class="fcpc-tag warn">Nouvelle pièce envoyée' + (x.sent_at ? ' le ' + esc(shortDate(x.sent_at)) : '') + '</span>' +
          '<a class="fcpc-btn sm" target="_blank" rel="noopener" href="' + docUrl(d, k[0], true) + '">Voir la pièce</a>' +
          (k[2] ? '<label style="display:flex;gap:6px;align-items:center;font-size:12px">Échéance lue sur la pièce <input type="date" data-revexp="' + k[0] + '" value="' + esc(x.pending_expires || '') + '"></label>' : '') +
          '<button class="fcpc-btn sm pri" data-docrev="approve" data-id="' + esc(d.id) + '" data-doc="' + k[0] + '">Valider</button><button class="fcpc-btn sm" data-docrev="reject" data-id="' + esc(d.id) + '" data-doc="' + k[0] + '">Refuser</button></div></td></tr>';
        return '<tr><td>' + esc(k[1]) + '</td><td><input type="checkbox" data-doc="' + k[0] + '"' + (x.ok ? ' checked' : '') + '></td><td>' + (k[2] ? '<input type="date" data-docexp="' + k[0] + '" value="' + esc(x.expires || '') + '">' : '<small>—</small>') + '</td><td>' + (x.file ? '<a target="_blank" rel="noopener" href="' + docUrl(d, k[0], false) + '">Voir</a>' : '<small>—</small>') + '</td></tr>' + pend;
      }).join('') +
      '</tbody></table><p class="fcpc-note">Le chauffeur envoie ses pièces depuis son application (photo ou PDF) : vous les validez ici en vérifiant la date d’échéance. Rappels automatiques 30 jours, 7 jours et le jour de l’échéance, dans son application et par e-mail à la Maison. Une pièce expirée bloque l’affectation du chauffeur.</p>' +
      '<label class="fcpc-f"><span>Notes internes</span><textarea id="dz-notes" rows="3" maxlength="500">' + esc(D.notes || '') + '</textarea></label>' +
      '<div class="fcpc-acts"><button class="fcpc-btn pri" data-act="dossier-save" data-id="' + esc(d.id) + '">Enregistrer le dossier</button></div>';
    dr.classList.add('open');
  }
  function photoUrl(d, pending) { return C.api + 'driver-photo?id=' + encodeURIComponent(d.id) + (pending ? '&which=pending' : '') + '&_wpnonce=' + C.nonce + '&v=' + Date.now(); }
  function photoBlock(d) {
    var img = function (src) { return '<img alt="" src="' + esc(src) + '" style="width:96px;height:96px;border-radius:48px;object-fit:cover;border:1px solid #C6A15B">'; };
    var h = '<h3>Photo de profil</h3><p class="fcpc-note">Montrée au client avec le prénom et le véhicule. De face, en tenue, fond neutre.</p><div style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">';
    h += d.hasPhoto ? '<div style="text-align:center">' + img(photoUrl(d, false)) + '<br><small>Validée</small></div>' : '<div style="width:96px;height:96px;border-radius:48px;border:1px dashed #C6A15B;display:flex;align-items:center;justify-content:center"><small>Aucune</small></div>';
    if (d.photoPending) h += '<div style="text-align:center">' + img(photoUrl(d, true)) + '<br><small>Proposée par le chauffeur</small><br><button class="fcpc-btn sm gold" data-photo-act="approve" data-id="' + esc(d.id) + '">Valider</button> <button class="fcpc-btn sm" data-photo-act="reject" data-id="' + esc(d.id) + '">Refuser</button></div>';
    h += '<label class="fcpc-btn sm" style="position:relative;overflow:hidden">Déposer une photo<input type="file" accept="image/jpeg,image/*" data-photo-up="' + esc(d.id) + '" style="position:absolute;inset:0;opacity:0"></label>' +
      (d.hasPhoto ? ' <button class="fcpc-btn sm" data-photo-act="remove" data-id="' + esc(d.id) + '">Retirer</button>' : '');
    return h + '</div>';
  }
  function photoSaved(r, id) {
    if (!r.ok) { toast(r.message || 'Opération impossible.'); return; }
    S.drivers = r.drivers; toast('Photo mise à jour.'); openDossier(id);
  }
  function photoUpload(input) {
    var f = input.files && input.files[0], id = input.getAttribute('data-photo-up'); if (!f) return;
    var url = URL.createObjectURL(f), im = new Image();
    im.onload = function () {
      var w = im.naturalWidth, hh = im.naturalHeight, side = Math.min(w, hh), out = Math.min(640, side), cv = document.createElement('canvas');
      cv.width = out; cv.height = out; cv.getContext('2d').drawImage(im, (w - side) / 2, (hh - side) / 2, side, side, 0, 0, out, out); URL.revokeObjectURL(url);
      api('driver-photo', { id: id, action: 'upload', photo: cv.toDataURL('image/jpeg', 0.86) }).then(function (r) { photoSaved(r, id); });
    };
    im.src = url;
  }
  // Numéro au registre VTC du chauffeur absent : il manquerait sur son bon de mission.
  function registerHint(x) {
    if (!x.dispatch || !(CAN.manage || CAN.drivers)) return '';
    var d = S.drivers.filter(function (y) { return y.id === x.dispatch.driver_id; })[0]; if (!d || !d.dossier) return '';
    var f = d.fleet && (S.fleets || []).filter(function (y) { return y.id === d.fleet; })[0];
    if (d.dossier.status === 'salarie' || d.dossier.evtc || (d.fleet && (!f || f.evtc))) return '';
    return '<p class="fcpc-note"><span class="fcpc-tag warn">N° au registre VTC du chauffeur manquant</span> Il figure sur le bon de mission. <a href="#" data-dossier="' + esc(d.id) + '">Compléter son dossier</a></p>';
  }
  function saveDossier(btn) {
    var id = btn.getAttribute('data-id'), docs = {};
    DOCS.forEach(function (k) { var c = document.querySelector('[data-doc="' + k[0] + '"]'), e = document.querySelector('[data-docexp="' + k[0] + '"]'); docs[k[0]] = { ok: !!(c && c.checked), expires: e ? e.value : '' }; });
    var v = function (i) { var e = document.getElementById(i); return e ? e.value : ''; };
    var ev = v('dz-evtc').replace(/[^a-z0-9]/gi, '');
    if (ev && !/^(evtc)?\d{6,12}$/i.test(ev)) { toast('Vérifiez le n° au registre VTC : EVTC suivi de chiffres.'); return; }
    btn.disabled = true;
    api('dossier', { id: id, dossier: { status: v('dz-status'), company: v('dz-company'), siret: v('dz-siret'), evtc: v('dz-evtc'), vat: v('dz-vat'), vat_no: v('dz-vatno'), mandate: v('dz-mandate'), address: v('dz-address'), notes: v('dz-notes'), docs: docs } }).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; }
      for (var i = 0; i < S.drivers.length; i++) if (S.drivers[i].id === id) S.drivers[i] = r.driver;
      toast('Dossier enregistré.');
      openDossier(id);
      if (S.tab === 'drivers') renderDrivers(); else if (S.tab === 'today') renderBoard(); else if (S.tab === 'week') renderCal();
    });
  }

  // ---------- Récapitulatif mensuel des chauffeurs ----------
  // Préparé le 1er du mois pour le mois écoulé ; le gérant relit puis envoie (e-mail au chauffeur + « Mes revenus »).
  function loadRecaps(month) {
    main().innerHTML = '<p class="fcpc-note">Préparation des récapitulatifs…</p>';
    api('recaps' + (month || S.rcMonth ? '?month=' + encodeURIComponent(month || S.rcMonth) : '')).then(function (r) {
      if (!r.ok) { main().innerHTML = '<p class="fcpc-note">' + esc(r.message || 'Lecture impossible.') + '</p>'; return; }
      S.rc = r; S.rcMonth = r.month; renderRecaps();
    });
  }
  function renderRecaps() {
    var R = S.rc, list = R.items || [];
    var ready = list.filter(function (x) { return !x.sent && !x.missing && x.count; }).length;
    var h = '<div class="fcpc-head"><div><h2>Récapitulatifs</h2><div class="fcpc-sub">Le récapitulatif mensuel de chaque chauffeur : ses missions, le montant qui lui revient, ses frais et le total du mois. Préparé le 1er du mois ; rien ne part sans vous. Ce n’est pas une facture.</div></div>' +
      '<div class="fcpc-acts"><input type="month" id="rc-month" value="' + esc(R.month) + '">' + (CAN.manage && ready ? '<button class="fcpc-btn pri" data-rcsend="all">Envoyer les ' + ready + ' récapitulatif' + (ready > 1 ? 's' : '') + ' prêt' + (ready > 1 ? 's' : '') + '</button>' : '') + '</div></div>';
    if (!list.length) { main().innerHTML = h + '<p class="fcpc-note">Aucune mission réalisée par un chauffeur en ' + esc(R.label) + '.</p>'; return; }
    h += '<table class="fcpc-table"><thead><tr><th>Chauffeur</th><th>Missions</th><th>Total</th><th>État</th><th></th></tr></thead><tbody>' + list.map(function (x) {
      var st = x.sent ? (x.sent.changed ? '<span class="fcpc-tag gold">Envoyé le ' + esc(shortDate(x.sent.at.slice(0, 10))) + ' · modifié depuis</span>' : '<span class="fcpc-tag ok">Envoyé le ' + esc(shortDate(x.sent.at.slice(0, 10))) + '</span>')
        : x.missing ? '<span class="fcpc-tag gold">' + x.missing + ' mission' + (x.missing > 1 ? 's' : '') + ' sans montant</span>' : '<span class="fcpc-tag">Prêt à envoyer</span>';
      if (!x.hasEmail) st += ' <span class="fcpc-tag gold">Pas d’e-mail : visible dans son application seulement</span>';
      return '<tr class="click" data-rcopen="' + esc(x.driver.id) + '"><td>' + esc(x.driver.name) + '</td><td>' + x.count + '</td><td>' + eur(x.total) + '</td><td>' + st + '</td><td style="text-align:right">' +
        (CAN.manage && !x.missing && x.count ? '<button class="fcpc-btn sm' + (x.sent ? '' : ' pri') + '" data-rcsend="' + esc(x.driver.id) + '">' + (x.sent ? 'Renvoyer' : 'Envoyer') + '</button>' : '') + '</td></tr>' +
        (S.rcOpen === x.driver.id ? '<tr><td colspan="5">' + recapDetail(x) + '</td></tr>' : '');
    }).join('') + '</tbody></table>';
    main().innerHTML = h;
  }
  function recapDetail(x) {
    var f = x.fees || {}, fees = [];
    if (f.toll) fees.push('péages ' + eur(f.toll)); if (f.parking) fees.push('parkings ' + eur(f.parking)); if (f.wait) fees.push('attente ' + f.wait + ' min');
    return '<div class="fcpc-card" style="display:block;border-left-color:#C6A15B"><div class="fcpc-sub" style="margin-bottom:8px">Ce que recevra ' + esc(x.driver.name) + ' pour ' + esc(x.label) + ' :</div>' +
      '<table class="fcpc-table"><thead><tr><th>Date</th><th>Mission</th><th>Montant</th></tr></thead><tbody>' + x.lines.map(function (l) {
        var more = [];
        if (l.fees && l.fees.toll) more.push('péage ' + eur(l.fees.toll)); if (l.fees && l.fees.parking) more.push('parking ' + eur(l.fees.parking)); if (l.fees && l.fees.wait) more.push('attente ' + l.fees.wait + ' min');
        more = more.concat(l.extras || []);
        return '<tr><td>' + esc(shortDate(l.date)) + ' · ' + esc(l.time) + '</td><td>' + esc(l.type + (l.range ? ' · ' + l.range : '')) + '<br><small>' + esc(l.route) + '</small>' + (more.length ? '<br><small style="color:#9a7b3f">' + esc(more.join(' · ')) + '</small>' : '') + '</td><td>' + (l.amount == null ? '<span class="fcpc-tag gold">À renseigner</span>' : eur(l.amount)) + '</td></tr>';
      }).join('') + '</tbody></table>' +
      '<p class="fcpc-note">Total : ' + eur(x.total) + (fees.length ? ' · frais déclarés : ' + esc(fees.join(' · ')) : '') + '. Une mission sans montant se complète dans sa fiche (Finances de la course) ; le récapitulatif se met à jour.</p></div>';
  }
  function recapClick(t) {
    var a;
    if ((a = t.getAttribute('data-rcsend'))) {
      var who = a === 'all' ? 'tous les chauffeurs prêts' : ((S.rc.items || []).filter(function (x) { return x.driver.id === a; })[0] || { driver: { name: '' } }).driver.name;
      if (!window.confirm('Envoyer le récapitulatif de ' + S.rc.label + ' à ' + who + ' ?')) return true;
      t.disabled = true;
      api('recap', { month: S.rc.month, driver: a }).then(function (r) {
        t.disabled = false;
        toast(r.ok ? r.sent + ' récapitulatif' + (r.sent > 1 ? 's envoyés' : ' envoyé') + (r.skipped && r.skipped.length ? ' · non envoyés : ' + r.skipped.join(' ; ') : '') + '.' : (r.message || 'Envoi impossible.'));
        if (r.items) { S.rc.items = r.items; renderRecaps(); }
      });
      return true;
    }
    if ((a = t.getAttribute('data-rcopen'))) { S.rcOpen = S.rcOpen === a ? '' : a; renderRecaps(); return true; }
    return false;
  }
  // ---------- Auto-facturation (mise de côté) ----------
  function loadSelfbills() {
    Promise.all([api('selfbills'), S.drivers.length ? Promise.resolve({ drivers: S.drivers }) : api('drivers')]).then(function (r) {
      S.sbHist = (r[0] && r[0].items) || []; if (!S.sbWeek) S.sbWeek = (r[0] && r[0].week) || '';
      S.drivers = (r[1] && r[1].drivers) || S.drivers;
      renderSelfbill();
      if (S.sbDriver) loadStatement();
    });
  }
  function renderSelfbill() {
    var h = '<div class="fcpc-head"><div><h2>Auto-factures</h2><div class="fcpc-sub">Chaque semaine, la Maison établit au nom de chaque chauffeur indépendant le relevé de ses courses réalisées (mandat d’autofacturation préalable).</div></div></div>';
    h += '<div class="fcpc-acts" style="margin-bottom:16px"><select id="sb-driver"><option value="">— Choisir un chauffeur —</option>' +
      S.drivers.filter(function (d) { return !d.dossier || d.dossier.status !== 'salarie'; }).map(function (d) { return '<option value="' + esc(d.id) + '"' + (d.id === S.sbDriver ? ' selected' : '') + '>' + esc(d.name) + '</option>'; }).join('') +
      '</select><input type="week" id="sb-week" value="' + esc(S.sbWeek) + '"></div>';
    h += '<div id="sb-box">' + (S.sbDriver ? '<p class="fcpc-note">Chargement du relevé…</p>' : '<p class="fcpc-note">Choisissez un chauffeur et une semaine.</p>') + '</div>';
    h += '<h3>Relevés émis</h3>' + ((S.sbHist || []).length ? '<table class="fcpc-table"><thead><tr><th>Numéro</th><th>Chauffeur</th><th>Semaine</th><th>Courses</th><th>Total</th><th>Émis le</th></tr></thead><tbody>' +
      S.sbHist.map(function (x) { return '<tr class="click" data-sbopen="' + esc(x.driverId + '|' + x.week) + '"><td><code>' + esc(x.number) + '</code></td><td>' + esc(x.driver) + '</td><td>' + esc(x.week) + '</td><td>' + x.courses + '</td><td>' + eur(x.ttc) + '</td><td>' + esc(shortDate(x.issued_at.slice(0, 10))) + '</td></tr>'; }).join('') + '</tbody></table>' : '<p class="fcpc-note">Aucun relevé émis pour l’instant.</p>');
    main().innerHTML = h;
  }
  function loadStatement() {
    if (!S.sbDriver || !S.sbWeek) return;
    var box = document.getElementById('sb-box'); if (box) box.innerHTML = '<p class="fcpc-note">Chargement du relevé…</p>';
    api('selfbill?driver=' + encodeURIComponent(S.sbDriver) + '&week=' + encodeURIComponent(S.sbWeek)).then(function (r) {
      if (!r.ok) { if (box) box.innerHTML = '<p class="fcpc-note">' + esc(r.message || 'Lecture impossible.') + '</p>'; return; }
      S.sb = r; renderStatement();
    });
  }
  function renderStatement() {
    var box = document.getElementById('sb-box'); if (!box || !S.sb) return;
    var st = S.sb.statement, iss = st.issued, rg = st.range;
    var h = '<div class="fcpc-card" style="display:block;border-left-color:' + (iss ? '#C6A15B' : '#e4dccb') + '">' +
      '<div class="fcpc-head" style="margin-bottom:8px"><div><h3 style="margin:0">' + esc(st.driver.name) + ' · semaine du ' + esc(longDate(rg[0])) + ' au ' + esc(longDate(rg[1])) + '</h3>' +
      '<div class="fcpc-sub">' + (iss ? 'Relevé ' + esc(iss.number) + ' émis le ' + esc(shortDate(iss.issued_at.slice(0, 10))) : 'Relevé non émis') + '</div></div></div>';
    var lines = iss ? iss.lines : st.lines;
    if (!lines.length) h += '<p class="fcpc-note">Aucune course réalisée par ce chauffeur sur la semaine.</p>';
    else h += '<table class="fcpc-table"><thead><tr><th>Date</th><th>Course</th><th>Trajet</th><th style="text-align:right">Montant HT</th></tr></thead><tbody>' + lines.map(function (l) {
      return '<tr' + (iss ? '' : ' class="click" data-open="' + esc(l.ref) + '"') + '><td>' + esc(shortDate(l.date)) + ' ' + esc(l.time) + '</td><td><code>' + esc(l.ref) + '</code></td><td>' + esc(l.label) + '</td><td style="text-align:right">' + (l.amount == null ? '<span class="fcpc-tag warn">À renseigner</span>' : eur(l.amount)) + '</td></tr>';
    }).join('') + '</tbody></table>';
    var T = iss || st;
    h += '<div class="fcpc-kv" style="max-width:360px;margin-left:auto"><dt>Total HT</dt><dd style="text-align:right">' + eur(T.ht) + '</dd><dt>TVA</dt><dd style="text-align:right">' + (T.vat ? eur(T.vat) : 'Non applicable') + '</dd><dt><b>Total à verser</b></dt><dd style="text-align:right"><b>' + eur(T.ttc) + '</b></dd></div>';
    if (!iss && st.blockers.length) h += '<div class="fcpc-alert"><b>Avant d’émettre</b><ul>' + st.blockers.map(function (b) { return '<li>' + esc(b) + '</li>'; }).join('') + '</ul><a href="#" data-dossier="' + esc(st.driver.id) + '">Ouvrir le dossier du chauffeur</a></div>';
    h += '<div class="fcpc-acts">' + (iss ? '' : '<button class="fcpc-btn pri" data-act="sb-issue"' + (st.blockers.length ? ' disabled' : '') + '>Émettre le relevé</button>') +
      (iss ? '<button class="fcpc-btn pri" data-act="sb-print">Imprimer ou enregistrer en PDF</button><button class="fcpc-btn gold" data-act="sb-wa">Prévenir le chauffeur sur WhatsApp</button>' : '') + '</div>' +
      '<p class="fcpc-note">Une fois émis, le relevé est numéroté et figé. Le chauffeur dispose de son droit de contestation prévu au mandat.</p></div>';
    box.innerHTML = h;
  }
  function issueStatement(btn) {
    if (!confirm('Émettre ce relevé ? Il sera numéroté et ne pourra plus être modifié.')) return;
    btn.disabled = true;
    api('selfbill', { driver: S.sbDriver, week: S.sbWeek }).then(function (r) {
      btn.disabled = false;
      if (!r.ok) { toast(r.message || 'Émission impossible.'); return; }
      S.sb = r; toast('Relevé ' + r.statement.issued.number + ' émis.'); api('selfbills').then(function (h) { S.sbHist = h.items || []; renderSelfbill(); renderStatement(); });
    });
  }
  function printStatement() {
    var st = S.sb.statement, I = st.issued, E = S.sb.issuer, d = I.driver, w = window.open('', '_blank');
    if (!w) { toast('Autorisez les fenêtres pour imprimer.'); return; }
    var rows = I.lines.map(function (l) { return '<tr><td>' + esc(shortDate(l.date)) + ' ' + esc(l.time) + '</td><td>' + esc(l.ref) + '</td><td>' + esc(l.label) + '</td><td class="r">' + eur(l.amount) + '</td></tr>'; }).join('');
    w.document.write('<!doctype html><html lang="fr"><head><meta charset="utf-8"><title>' + esc(I.number) + '</title><style>' +
      'body{font-family:Georgia,serif;color:#0B1F3A;margin:40px;font-size:13px}h1{font-weight:normal;font-size:26px;margin:0 0 4px}.k{font-family:Arial,sans-serif;font-size:10px;letter-spacing:.2em;text-transform:uppercase;color:#7A5C2B}' +
      '.g{display:flex;justify-content:space-between;gap:30px;margin:26px 0}.g div{flex:1;line-height:1.6}table{width:100%;border-collapse:collapse;margin-top:10px;font-family:Arial,sans-serif;font-size:12px}th,td{padding:7px 6px;border-bottom:1px solid #e4dccb;text-align:left}.r{text-align:right}' +
      '.t{margin-left:auto;width:300px;margin-top:14px}.t td{border:0}.m{margin-top:28px;font-family:Arial,sans-serif;font-size:11px;color:#444;line-height:1.6}</style></head><body>' +
      '<div class="k">Autofacturation</div><h1>Facture ' + esc(I.number) + '</h1><div>Émise le ' + esc(longDate(I.issued_at.slice(0, 10))) + ' · prestations du ' + esc(longDate(I.range[0])) + ' au ' + esc(longDate(I.range[1])) + '</div>' +
      '<div class="g"><div><div class="k">Prestataire (émetteur de la facture)</div><b>' + esc(['micro', 'independant'].indexOf(d.status) >= 0 ? (d.company || d.name) + ' EI' : (d.company || d.name)) + '</b><br>' + (['micro', 'independant'].indexOf(d.status) >= 0 ? (d.status === 'micro' ? 'Entrepreneur individuel · micro-entreprise' : 'Entrepreneur individuel') + '<br>' : '') + (d.company && d.company !== d.name ? esc(d.name) + '<br>' : '') + esc(d.address) + '<br>SIRET ' + esc(d.siret) + (d.vat === 'assujetti' ? '<br>TVA ' + esc(d.vat_no) : '') + '</div>' +
      '<div><div class="k">Client (établit la facture par mandat)</div><b>' + esc(E.name) + '</b> (' + esc(E.form) + ')<br>' + esc(E.address) + '<br>SIRET ' + esc(E.siret) + '</div></div>' +
      '<table><thead><tr><th>Date</th><th>Référence</th><th>Prestation de transport</th><th class="r">Montant HT</th></tr></thead><tbody>' + rows + '</tbody></table>' +
      '<table class="t"><tr><td>Total HT</td><td class="r">' + eur(I.ht) + '</td></tr><tr><td>TVA ' + (I.vat ? '10 %' : '') + '</td><td class="r">' + (I.vat ? eur(I.vat) : '—') + '</td></tr><tr><td><b>Total</b></td><td class="r"><b>' + eur(I.ttc) + '</b></td></tr></table>' +
      '<div class="m">Facture établie par ' + esc(E.name) + ' au nom et pour le compte de ' + esc(d.company || d.name) + ', en application du mandat d’autofacturation signé le ' + esc(longDate(d.mandate)) + ' (art. 289-I-2 du CGI).' +
      (d.vat === 'assujetti' ? '' : '<br>TVA non applicable, article 293 B du CGI.') + '<br>Paiement par virement, sous 7 jours. Le prestataire peut contester cette facture dans les conditions prévues au mandat.</div>' +
      '<script>window.onload=function(){window.print()}<\/script></body></html>');
    w.document.close();
  }
  function waStatement() {
    var st = S.sb.statement, I = st.issued, dv = S.drivers.filter(function (x) { return x.id === st.driver.id; })[0];
    if (!dv || !dv.phone) { toast('Numéro du chauffeur manquant.'); return; }
    var t = 'Bonjour ' + dv.name.split(' ')[0] + ',\n\nVotre relevé ' + I.number + ' (semaine du ' + longDate(I.range[0]) + ' au ' + longDate(I.range[1]) + ') est établi : ' + I.lines.length + ' course(s), ' + eur(I.ttc) + '.\nLe document vous est transmis en PDF. Le virement suit sous 7 jours.\n\nFrench Class Prestige — L’art d’accompagner';
    window.open('https://wa.me/' + waDigits(dv.phone) + '?text=' + encodeURIComponent(t), '_blank', 'noopener');
  }

  // ---------- Carte du jour ----------
  function loadLeaflet(cb) {
    if (window.L) return cb();
    var css = document.createElement('link'); css.rel = 'stylesheet'; css.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css'; document.head.appendChild(css);
    var js = document.createElement('script'); js.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js'; js.onload = cb; js.onerror = function () { main().innerHTML = '<div class="fcpc-empty">La carte n’a pas pu se charger.</div>'; }; document.head.appendChild(js);
  }
  function geoCache() { try { return JSON.parse(localStorage.getItem('fcpcGeo') || '{}'); } catch (e) { return {}; } }
  function geoSave(c) { try { localStorage.setItem('fcpcGeo', JSON.stringify(c)); } catch (e) {} }
  function geocode(list, done) {
    var cache = geoCache(), i = 0;
    (function next() {
      if (i >= list.length) { geoSave(cache); return done(cache); }
      var a = list[i++], k = a.toLowerCase();
      if (cache[k] !== undefined) return next();
      fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=fr&q=' + encodeURIComponent(a.replace(/[—·].*$/, '').trim()), { headers: { 'Accept-Language': 'fr' } })
        .then(function (r) { return r.json(); }).then(function (j) { cache[k] = j && j[0] ? [+j[0].lat, +j[0].lon] : null; })
        .catch(function () { cache[k] = null; }).then(function () { setTimeout(next, 1100); });
    })();
  }
  function ago(ts) { var m = Math.round((Date.now() / 1000 - ts) / 60); return m < 1 ? 'à l’instant' : m < 60 ? 'il y a ' + m + ' min' : 'il y a ' + Math.round(m / 60) + ' h'; }
  function liveBar() {
    var el = document.getElementById('fcpc-livebar'); if (!el) return;
    var L2 = S.live || [];
    var nr = L2.filter(function (d) { return d.ride; }).length, ns = L2.length - nr;
    el.innerHTML = '<b>' + nr + ' en course · ' + ns + ' en service</b>' + (L2.length ? L2.map(function (d) {
      var ko = d.geo === 'denied', p = ko ? 'localisation bloquée sur son téléphone' + (d.lat != null ? ', dernière position ' + ago(d.pos || d.seen) : '') : d.lat != null ? 'position ' + ago(d.pos || d.seen) : d.geo === 'weak' ? 'signal trop faible' : 'position en attente';
      return '<span class="fcpc-tag ' + (ko ? 'bad' : 'ok') + '">' + esc(d.name) + (d.vehicle ? ' · ' + esc(d.vehicle) : '') + (d.ride ? ' · en course' : '') + ' · ' + p + '</span>';
    }).join('') : '<span class="fcpc-note" style="margin:0">Un chauffeur apparaît ici dès qu’il part en course ou se met en service.</span>');
  }
  function drawLive(map) {
    (S.liveLayer || []).forEach(function (m) { map.removeLayer(m); });
    S.liveLayer = [];
    var known = S.liveSeen || {}, seen = {}, fresh = [];
    (S.live || []).filter(function (d) { return d.lat != null; }).forEach(function (d) {
      var old = Date.now() / 1000 - (d.pos || d.seen) > 600;
      var ic = L.divIcon({ className: '', html: '<div class="fcpc-car' + (d.ride ? ' ride' : '') + (old ? ' old' : '') + '">' + esc((d.name || '?').split(' ').map(function (w) { return w.charAt(0); }).join('').slice(0, 2).toUpperCase()) + '</div>', iconSize: [34, 34], iconAnchor: [17, 17] });
      S.liveLayer.push(L.marker([d.lat, d.lng], { icon: ic, zIndexOffset: 1000 }).addTo(map).bindPopup('<b>' + esc(d.name) + '</b> · ' + (d.ride ? 'en course' : 'en service') + '<br>' + esc([d.vehicle, d.plate].filter(Boolean).join(' · ')) + '<br>Position ' + ago(d.pos || d.seen) + (d.ride ? '<br><a href="#" data-open="' + esc(d.ride) + '">Ouvrir la course</a>' : '')));
      seen[d.id] = true; if (!known[d.id]) fresh.push([d.lat, d.lng]);
    });
    S.liveSeen = seen;
    // Un chauffeur qui vient d'apparaître hors du cadre (aéroport, banlieue) : la carte s'élargit pour le montrer.
    if (fresh.some(function (p) { return !map.getBounds().contains(p); })) { var bd = map.getBounds(); fresh.forEach(function (p) { bd.extend(p); }); map.fitBounds(bd); }
    liveBar();
  }
  function loadMap() {
    var silent = S.mapSilent; S.mapSilent = false;
    api('board?date=' + S.date + '&days=1').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-empty">' + esc(r.message || 'Lecture impossible.') + '</div>'; return; }
      S.items = r.items || []; S.drivers = r.drivers || S.drivers; S.live = r.live || [];
      var it = S.items.filter(function (x) { return x.origin; }), lv = S.live.filter(function (d) { return d.lat != null; });
      if (silent && S.mapObj && document.getElementById('fcpc-map')) { drawLive(S.mapObj); return; }
      main().innerHTML = '<div class="fcpc-head"><div><h2>Carte <em>· ' + esc(S.date === C.today ? 'aujourd’hui' : longDate(S.date)) + '</em></h2><div class="fcpc-sub">Points de prise en charge du jour, numérotés par heure. Rouge : chauffeur à affecter · or : affecté · vert : en cours.</div></div>' +
        '<div class="fcpc-nav"><input type="date" id="fcpc-date" value="' + esc(S.date) + '"><button class="fcpc-btn" data-act="map-reload">Actualiser</button></div></div>' +
        '<div id="fcpc-livebar" class="fcpc-livebar"></div><div id="fcpc-map" class="fcpc-map"></div><div id="fcpc-maplist" class="fcpc-note"></div>';
      liveBar();
      loadLeaflet(function () {
        var map = L.map('fcpc-map', { zoomSnap: 0.25 }).setView([48.8566, 2.3522], 11);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '© OpenStreetMap' }).addTo(map);
        S.mapObj = map; S.liveLayer = []; S.liveSeen = {}; drawLive(map);
        // La carte de Paris reste toujours affichée, même un jour sans course ni chauffeur en service.
        setTimeout(function () { map.invalidateSize(); }, 200);
        if (!it.length) { var lp = lv.map(function (d) { return [d.lat, d.lng]; }); if (lp.length) map.fitBounds(lp, { padding: [60, 60], maxZoom: 13 }); document.getElementById('fcpc-maplist').textContent = 'Aucune course ce jour-là' + (lv.length ? '.' : ', et aucun chauffeur en service.'); return; }
        document.getElementById('fcpc-maplist').textContent = 'Localisation des adresses…';
        geocode(it.map(function (x) { return x.origin; }), function (cache) {
          var pts = [], miss = [];
          it.forEach(function (x, n) {
            var c = cache[x.origin.toLowerCase()];
            if (!c) { miss.push(x.time + ' ' + x.origin); return; }
            var cls = cardClass(x), col = cls === 'todo' ? '#8c2f2f' : cls === 'live' ? '#2f6b4f' : cls === 'done' ? '#9aa1ab' : '#C6A15B';
            var ic = L.divIcon({ className: '', html: '<div class="fcpc-pin" style="background:' + col + '">' + (n + 1) + '</div>', iconSize: [28, 28], iconAnchor: [14, 14] });
            L.marker(c, { icon: ic }).addTo(map).bindPopup('<b>' + esc(x.time) + ' · ' + esc(x.client || 'Client') + '</b><br>' + esc(x.origin) + ' → ' + esc(x.destination || '') + '<br>' + (x.dispatch ? 'Chauffeur : ' + esc(x.dispatch.name) : '<span style="color:#8c2f2f">Chauffeur à affecter</span>') + '<br><a href="#" data-open="' + esc(x.ref) + '">Ouvrir la course</a>');
            pts.push(c);
          });
          lv.forEach(function (d) { pts.push([d.lat, d.lng]); });
          if (pts.length) map.fitBounds(pts, { padding: [40, 40], maxZoom: 14 });
          document.getElementById('fcpc-maplist').textContent = miss.length ? 'Adresses non localisées : ' + miss.join(' · ') : pts.length + ' prise(s) en charge sur la carte.';
        });
        setTimeout(function () { map.invalidateSize(); }, 200);
      });
    });
  }

  // ---------- Clients : classer, reconnaître, personnaliser ----------
  var CL_LAST = [['', 'Dernière course : toutes'], ['30', 'Dans les 30 derniers jours'], ['90', 'Dans les 90 derniers jours'], ['quiet', 'Plus de 90 jours'], ['never', 'Jamais']];
  var CL_SORT = [['recent', 'Trier : arrivée récente'], ['revenue', 'Trier : montant 12 mois'], ['rides', 'Trier : nombre de courses'], ['last', 'Trier : dernière course'], ['name', 'Trier : nom']];
  var TIER_CLS = { silver: 'silver', gold: 'gold', black: 'sig', vip: 'vip', regular: '', access: '', business: 'biz', executive: 'exe', signature: 'sig', bespoke: 'sig' };
  function clf() { return S.clf || (S.clf = { type: 'all', tier: '', tag: '', last: '', sort: 'recent' }); }
  function daysAgo(iso) { if (!iso) return -1; return Math.round((new Date(C.today + 'T12:00:00') - new Date(iso + 'T12:00:00')) / 86400000); }
  function agoLabel(iso) { var n = daysAgo(iso); if (n < 0) return 'aucune'; if (n === 0) return 'aujourd’hui'; if (n === 1) return 'hier'; if (n < 30) return 'il y a ' + n + ' j'; if (n < 365) return 'il y a ' + Math.round(n / 30) + ' mois'; return 'il y a plus d’un an'; }
  function euro0(c) { return c == null ? '' : (c / 100).toLocaleString('fr-FR', { style: 'currency', currency: 'EUR', maximumFractionDigits: 0 }); }
  function tierPill(id, label) { return id && id !== 'standard' ? '<span class="fcpc-tier ' + (TIER_CLS[id] || '') + '">' + esc(label) + '</span>' : ''; }
  function tierLabel(id) { var t = (S.clTiers || []).filter(function (x) { return x.id === id; })[0]; return t ? t.label.replace(/^Membre /, '') : ''; }
  /* Contacts qui ne sont membres que de comptes partenaires (aucun compte société). */
  function clPartnerOnly() {
    var p = {}, c = {};
    (S.clOrgs || []).forEach(function (o) { (o.members || []).forEach(function (m) { (o.kind === 'partner' ? p : c)[m.contact] = true; }); });
    Object.keys(c).forEach(function (k) { delete p[k]; });
    return p;
  }
  function clRows() {
    var f = clf(), q = (S.cq || '').toLowerCase().trim(), rows = [];
    var person = function (c, sub) { return { kind: 'c', id: c.id, name: (c.first + ' ' + c.last).trim() || c.email || '—', type: c.type, tier: c.tier, tierL: tierLabel(c.tier), tags: c.tags || [], s: c.stats || {}, sub: sub || '', c: c, since: c.since, hay: (c.first + ' ' + c.last + ' ' + c.email + ' ' + c.phone + ' ' + (c.tags || []).join(' ')).toLowerCase() }; };
    var byId = {}; (S.clients || []).forEach(function (c) { byId[c.id] = c; });
    var inOrg = {}, PO = clPartnerOnly();
    (S.clOrgs || []).forEach(function (o) { (o.members || []).forEach(function (m) { inOrg[m.contact] = true; }); });
    var keep = function (r) {
      if (f.tier && r.tier !== f.tier) return false;
      if (f.tag && r.tags.indexOf(f.tag) < 0) return false;
      var n = daysAgo(r.s.last);
      if (f.last === '30' && !(n >= 0 && n <= 30)) return false;
      if (f.last === '90' && !(n >= 0 && n <= 90)) return false;
      if (f.last === 'quiet' && !(n > 90)) return false;
      if (f.last === 'never' && n >= 0) return false;
      return !q || r.hay.indexOf(q) >= 0;
    };
    // Les partenaires (hôtels, agences, conciergeries) et leurs équipes sont des fournisseurs : onglet Partenaires, pas Clients.
    if (f.type !== 'org') (S.clients || []).forEach(function (c) { if (PO[c.id]) return; if (f.type === 'all' || (f.type === 'ind' && !inOrg[c.id] && c.type !== 'company')) { var r = person(c); if (keep(r)) rows.push(r); } });
    if (f.type !== 'ind') (S.clOrgs || []).forEach(function (o) {
      if (o.kind === 'partner') return;
      var r = { kind: 'o', id: o.id, name: o.name, type: o.kind, tier: o.tier, tierL: (S.clOrgTiers || {})[o.tier] || '', tags: o.tags || [], s: o.stats || {}, since: o.since, o: o, hay: (o.name + ' ' + (o.tags || []).join(' ')).toLowerCase() };
      var kids = (o.members || []).map(function (m) { var c = byId[m.contact]; return c ? person(c, m.role) : null; }).filter(Boolean);
      var kidHit = q && kids.some(function (k) { return k.hay.indexOf(q) >= 0; });
      if (keep(r) || kidHit) { r.kids = f.type === 'org' ? kids : []; rows.push(r); }
    });
    var key = { revenue: function (r) { return -(r.s.revenue || 0); }, rides: function (r) { return -(r.s.rides || 0); }, last: function (r) { var n = daysAgo(r.s.last); return n < 0 ? 1e9 : n; }, name: function (r) { return r.name.toLowerCase(); } }[f.sort];
    if (key) rows.sort(function (a, b) { var x = key(a), y = key(b); return x < y ? -1 : x > y ? 1 : 0; });
    return rows;
  }
  // ---------- Clients › Invitations nominatives et partenaires privilégiés ----------
  var INV_ST = { prepared: ['Préparée', ''], sent: ['Confiée', ''], opened: ['Ouverte par l’invité', 'warn'], joined: ['A rejoint la Maison', 'ok'], expired: ['Expirée', 'bad'], cancelled: ['Annulée', 'bad'] };
  function invLoad() { api('invitations').then(function (r) { S.inv = r.ok ? r : { err: r.message || 'Invitations indisponibles.' }; renderInvites(); }); }
  // Offres de bienvenue (surclassements), Ambassadeurs et apporteurs, suivi : réservé au gérant.
  function offersHtml(J) {
    var row = function (o) { return offerRow(J, o); };
    return offersHead(J) + (J.offers || []).map(row).join('') + offersFoot();
  }
  function offerRow(J, o) {
    var TN = J.tierNames || {}, ord = ['c', 'e', 'v', 's'];
    var tsel = function (k, v) { return '<select data-of="' + k + '">' + ord.map(function (t) { return '<option value="' + t + '"' + (v === t ? ' selected' : '') + '>' + esc(TN[t] || t) + '</option>'; }).join('') + '</select>'; };
    return '<tr data-offer="' + esc(o.id || '') + '"><td><input type="text" data-of="name" value="' + esc(o.name || '') + '" placeholder="Touriste, Famille…"></td><td>' + tsel('from', o.from || 'c') + '</td><td>' + tsel('to', o.to || 'e') + '</td>' +
        '<td><input type="text" inputmode="numeric" data-of="rides" value="' + (o.rides || 1) + '" style="width:60px"></td>' +
        '<td><select data-of="scope">' + Object.keys(J.scopes || {}).map(function (k) { return '<option value="' + k + '"' + ((o.scope || 'airport') === k ? ' selected' : '') + '>' + esc(J.scopes[k]) + '</option>'; }).join('') + '</select></td>' +
        '<td><input type="text" inputmode="numeric" data-of="days" value="' + (o.days || 60) + '" style="width:60px"></td><td><input type="checkbox" data-of="active"' + (o.active !== false ? ' checked' : '') + '></td>' +
        '<td class="fcpc-note" style="margin:0">' + esc(o.text ? 'Offre de bienvenue · ' + o.text : '') + '</td><td><button class="fcpc-btn sm" data-act="of-del">Retirer</button></td></tr>';
  }
  function offersHead(J) {
    return '<h3 style="margin:28px 0 6px">Offres de bienvenue</h3><p class="fcpc-note" style="margin:0 0 10px">Des surclassements, jamais un prix ni un code. L’invité réserve et paie la gamme de départ ; la Maison envoie la gamme d’arrivée, et la course est enregistrée dans cette gamme (dispatch et rémunération du chauffeur). Pour les nouveaux clients seulement. Le texte se compose seul.</p>' +
      '<table class="fcpc-table"><thead><tr><th>Nom interne</th><th>Réservé en</th><th>Surclassé en</th><th>Courses</th><th>Trajets</th><th>Validité (jours)</th><th>Active</th><th>Ce que lit l’invité</th><th></th></tr></thead><tbody id="inv-offers">';
  }
  function offersFoot() {
    return '</tbody></table><div class="fcpc-atbar"><button class="fcpc-btn" data-act="of-add">Ajouter une offre</button><button class="fcpc-btn gold" data-act="of-save">Enregistrer les offres</button></div>';
  }
  function apEditRow(J, l, offCk, PAY) {
    var n = 8 + ((J.links || [])[0] && J.links[0].revenue !== null ? 1 : 0), org = !!l.org;
    return '<tr class="fcpc-apedit" data-link="' + esc(l.code) + '"><td colspan="' + n + '" style="background:var(--bg2,rgba(200,169,106,.06))"><div class="fcpc-grid">' +
      '<label class="fcpc-f"><span>Rôle</span><select data-le="kind"' + (org ? ' disabled' : '') + '><option value="ambassador"' + (l.kind === 'ambassador' ? ' selected' : '') + '>Ambassadeur de la Maison</option><option value="apporteur"' + (l.kind !== 'ambassador' ? ' selected' : '') + '>Apporteur</option></select>' + (org ? '<em class="fcpc-note" style="margin:2px 0 0">Une société reste Apporteur.</em>' : '') + '</label>' +
      '<label class="fcpc-f"><span>Plafond par mois (0 = illimité)</span><input type="text" inputmode="numeric" data-le="cap" value="' + l.cap + '"></label>' +
      '<label class="fcpc-f"><span>Qui finance les surclassements</span><select data-le="payer">' + Object.keys(PAY).map(function (k) { return '<option value="' + k + '"' + (l.payer === k ? ' selected' : '') + '>' + esc(PAY[k]) + '</option>'; }).join('') + '</select></label></div>' +
      '<div class="fcpc-f"><span>Offres de bienvenue attachées</span><div style="margin-top:4px">' + offCk(l.offers, 'data-leoffer') + '</div><em class="fcpc-note" style="margin:4px 0 0">S’applique aux prochains invités. Les offres déjà reçues restent valables.</em></div>' +
      '<div class="fcpc-atbar"><button class="fcpc-btn" data-act="ap-edit">Annuler</button><button class="fcpc-btn gold" data-act="ap-upd">Enregistrer les changements</button></div></td></tr>';
  }
  function linksHtml(J) {
    var A = S.apDraft || {}, PAY = J.payers || {};
    var people = S.clients || [], q = (A.q || '').toLowerCase();
    var opts = (J.partners || []).map(function (o) { return ['o:' + o.id, o.name + ' · partenaire']; }).concat((J.companies || []).map(function (o) { return ['o:' + o.id, o.name + ' · entreprise']; }))
      .concat(people.map(function (c) { return ['c:' + c.id, (((c.first || '') + ' ' + (c.last || '')).trim() || c.email || '—') + (c.email ? ' · ' + c.email : '')]; }))
      .filter(function (o) { return !q || o[1].toLowerCase().indexOf(q) >= 0; }).slice(0, 200);
    if (q && opts.length && !opts.some(function (o) { return o[0] === A.by; })) A.by = opts[0][0];
    var offCk = function (sel, attr) { return (J.offers || []).filter(function (o) { return o.active; }).map(function (o) { return '<label class="fcpc-ck"><input type="checkbox" ' + attr + '="' + o.id + '"' + ((sel || []).indexOf(o.id) >= 0 ? ' checked' : '') + '> ' + esc(o.name || o.text) + '</label>'; }).join(' '); };
    var h = '<h3 style="margin:28px 0 6px">Ambassadeurs et apporteurs</h3><p class="fcpc-note" style="margin:0 0 10px">Chaque personne arrivée par leur lien reçoit leurs offres de bienvenue, « avec les compliments de » leur nom. Un Ambassadeur de la Maison prépare aussi lui-même ses invitations nominatives depuis Mon espace. Plafond : nouvelles invitations ou nouveaux invités par mois (0 = illimité).</p>' +
      '<div class="fcpc-atnew" style="margin-bottom:12px"><div class="fcpc-grid"><label class="fcpc-f"><span>Rechercher</span><input type="search" id="ap-q" value="' + esc(A.q || '') + '" placeholder="Client, partenaire, entreprise"></label>' +
      '<label class="fcpc-f"><span>Personne ou société</span><select id="ap-by"><option value="">' + (q && !opts.length ? 'Aucun résultat' : 'Choisir…') + '</option>' + opts.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (A.by === o[0] ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select></label></div>' +
      '<div class="fcpc-grid"><label class="fcpc-f"><span>Rôle</span><select id="ap-kind"><option value="ambassador"' + (A.kind !== 'apporteur' ? ' selected' : '') + '>Ambassadeur de la Maison (client)</option><option value="apporteur"' + (A.kind === 'apporteur' ? ' selected' : '') + '>Apporteur (partenaire, entreprise, campagne)</option></select></label>' +
      '<label class="fcpc-f"><span>Plafond par mois (0 = illimité)</span><input type="text" inputmode="numeric" id="ap-cap" value="' + (A.cap || 0) + '"></label>' +
      '<label class="fcpc-f"><span>Qui finance les surclassements</span><select id="ap-payer">' + Object.keys(PAY).map(function (k) { return '<option value="' + k + '">' + esc(PAY[k]) + '</option>'; }).join('') + '</select></label></div>' +
      '<div class="fcpc-f"><span>Offres de bienvenue attachées</span><div style="margin-top:4px">' + offCk(A.offers || ['o1'], 'data-apoffer') + '</div></div>' +
      '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-act="ap-save">Enregistrer</button></div></div>';
    var L = J.links || [];
    h += L.length ? '<table class="fcpc-table"><thead><tr><th>Nom</th><th>Rôle</th><th>Offres</th><th>Plafond · ce mois</th><th class="num">Ont rejoint</th><th class="num">2ᵉ course</th>' + (L[0].revenue !== null ? '<th class="num">Réglé · 12 mois</th>' : '') + '<th class="num">Surclassements</th><th></th></tr></thead><tbody>' + L.map(function (l) {
      var names = (l.offers || []).map(function (o) { var x = (J.offers || []).filter(function (y) { return y.id === o; })[0]; return x ? (x.name || x.text) : ''; }).filter(Boolean).join(', ');
      return '<tr data-link="' + esc(l.code) + '"><td><b>' + esc(l.label) + '</b>' + (l.active ? '' : ' <span class="fcpc-tag bad">suspendu</span>') + '</td><td>' + (l.kind === 'ambassador' ? '<span class="fcpc-tag gold">Ambassadeur</span>' : 'Apporteur') + '</td>' +
        '<td>' + esc(names || '—') + '</td><td style="white-space:nowrap">' + (l.cap ? l.cap : 'illimité') + ' · ' + l.month + ' ce mois</td>' +
        '<td class="num">' + l.joined + '</td><td class="num">' + l.second + (l.joined ? ' <span class="fcpc-note" style="margin:0">(' + Math.round(100 * l.second / l.joined) + ' %)</span>' : '') + '</td>' + (l.revenue !== null ? '<td class="num">' + euro0(l.revenue) + '</td>' : '') + '<td class="num">' + l.upgrades + '</td>' +
        '<td style="white-space:nowrap"><button class="fcpc-btn sm' + (S.apEdit === l.code ? ' gold' : '') + '" data-act="ap-edit">' + (S.apEdit === l.code ? 'Fermer' : 'Modifier') + '</button> <button class="fcpc-btn sm" data-act="ap-toggle">' + (l.active ? 'Suspendre' : 'Réactiver') + '</button> <button class="fcpc-btn sm" data-act="ap-del">Retirer</button></td></tr>' +
        (S.apEdit === l.code ? apEditRow(J, l, offCk, PAY) : '');
    }).join('') + '</tbody></table>' : '<div class="fcpc-empty">Aucun Ambassadeur ni apporteur pour l’instant.</div>';
    if ((J.log || []).length) h += '<h3 style="margin:22px 0 6px">Surclassements utilisés</h3><table class="fcpc-table"><thead><tr><th>Date</th><th>Course</th><th>Surclassement</th><th>Avec les compliments de</th><th>Financé par</th></tr></thead><tbody>' +
      J.log.map(function (x) { var TN = J.tierNames || {}; return '<tr><td>' + esc(x.date) + '</td><td>' + esc(x.ref) + '</td><td>' + esc((TN[x.from] || x.from) + ' → ' + (TN[x.to] || x.to)) + '</td><td>' + esc(x.by || '—') + '</td><td>' + esc(PAY[x.payer] || x.payer) + '</td></tr>'; }).join('') + '</tbody></table>';
    return h;
  }
  function renderInvites() {
    var J = S.inv;
    var h = '<div class="fcpc-head"><div><h2>Invitations</h2><div class="fcpc-sub">Préparez l’invitation d’un proche dont vous ne connaissez que le nom, et confiez-la à la personne qui le recommande. Le proche ouvre une invitation à son nom, ajoute ses coordonnées, et son compte se rattache seul. Validité : ' + ((J && J.ttl) || 60) + ' jours, un seul compte par invitation.</div></div>' +
      '<div class="fcpc-nav"><button class="fcpc-btn" data-act="inv-back">‹ Clients</button></div></div>';
    if (!J) { main().innerHTML = h + '<p class="fcpc-note">Chargement…</p>'; return; }
    if (J.err) { main().innerHTML = h + '<p class="fcpc-note">' + esc(J.err) + '</p>'; return; }
    var D = S.invDraft || {};
    // Toute personne inscrite peut recommander, y compris un membre d’un compte entreprise (en son nom propre).
    var people = S.clients || [];
    var q = (D.q || '').toLowerCase();
    var opts = (J.partners || []).filter(function (o) { return !q || o.name.toLowerCase().indexOf(q) >= 0; }).map(function (o) { return ['o:' + o.id, o.name + ' · partenaire']; })
      .concat((J.companies || []).filter(function (o) { return !q || o.name.toLowerCase().indexOf(q) >= 0; }).map(function (o) { return ['o:' + o.id, o.name + ' · entreprise']; }))
      .concat(people.map(function (c) { return [c, ((c.first || '') + ' ' + (c.last || '')).trim() || c.email || '—']; }).filter(function (x) { return !q || (x[1] + ' ' + (x[0].email || '') + ' ' + (x[0].phone || '')).toLowerCase().indexOf(q) >= 0; }).slice(0, 200).map(function (x) { return ['c:' + x[0].id, x[1] + (x[0].email ? ' · ' + x[0].email : '')]; }));
    // Une recherche dont le choix précédent a disparu : le premier résultat est retenu.
    if (q && opts.length && !opts.some(function (o) { return o[0] === D.by; })) D.by = opts[0][0];
    h += '<div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-grid">' +
      '<label class="fcpc-f" style="max-width:160px"><span>Civilité</span><select id="inv-civ"><option value="">—</option><option value="mme"' + (D.civ === 'mme' ? ' selected' : '') + '>Madame</option><option value="m"' + (D.civ === 'm' ? ' selected' : '') + '>Monsieur</option></select></label>' +
      '<label class="fcpc-f"><span>Prénom de l’invité</span><input type="text" id="inv-first" value="' + esc(D.first || '') + '"></label>' +
      '<label class="fcpc-f"><span>Nom</span><input type="text" id="inv-last" value="' + esc(D.last || '') + '"></label>' +
      '<label class="fcpc-f"><span>Langue</span><select id="inv-lang"><option value="fr">Français</option><option value="en"' + (D.lang === 'en' ? ' selected' : '') + '>English</option></select></label></div>' +
      '<div class="fcpc-grid"><label class="fcpc-f"><span>Recommandé par · rechercher</span><input type="search" id="inv-q" value="' + esc(D.q || '') + '" placeholder="Nom, e-mail, partenaire"></label>' +
      '<label class="fcpc-f"><span>Recommandé par</span><select id="inv-by"><option value="">' + (q && !opts.length ? 'Aucun résultat pour « ' + esc(D.q) + ' »' : 'Choisir…') + '</option>' + opts.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (D.by === o[0] ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select></label></div>' +
      '<label class="fcpc-f"><span>Note pour l’équipe (facultatif, jamais vue par l’invité)</span><input type="text" id="inv-note" value="' + esc(D.note || '') + '" placeholder="Ami proche de M. Lambert, accueil soigné"></label>' +
      '<div style="border-top:1px solid var(--line);margin:14px 0 4px;padding-top:12px"><b>Ce que la Maison réserve à l’invité</b><p class="fcpc-note" style="margin:2px 0 8px">Affiché sur son invitation, et appliqué à son compte dès son inscription.</p></div>' +
      '<div class="fcpc-grid"><label class="fcpc-f"><span>Statut à l’arrivée</span><select id="inv-tier"><option value="">Client</option>' + (J.tiers || []).filter(function (x) { return x.id !== 'standard' && (!x.manager || J.manager); }).map(function (x) { return '<option value="' + x.id + '"' + (D.tier === x.id ? ' selected' : '') + '>' + esc(x.label) + '</option>'; }).join('') + '</select></label>' +
      '<label class="fcpc-f"><span>Attentions jusqu’au (facultatif)</span><input type="date" id="inv-until" value="' + esc(D.until || '') + '"></label></div>' +
      '<div class="fcpc-f"><span>Attentions offertes</span><div style="display:flex;flex-wrap:wrap;gap:8px 18px;margin-top:4px">' + Object.keys(J.attentions || {}).map(function (k) { return '<label class="fcpc-ck"><input type="checkbox" data-invopt="' + k + '"' + ((D.options || []).indexOf(k) >= 0 ? ' checked' : '') + '> ' + esc(J.attentions[k]) + '</label>'; }).join('') + '</div></div>' +
      ((J.offers || []).some(function (o) { return o.active; }) ? '<div class="fcpc-f"><span>Offres de bienvenue (surclassements)</span><div style="display:flex;flex-direction:column;gap:6px;margin-top:4px">' + J.offers.filter(function (o) { return o.active; }).map(function (o) { return '<label class="fcpc-ck"><input type="checkbox" data-invoffer="' + o.id + '"' + ((D.offers || []).indexOf(o.id) >= 0 ? ' checked' : '') + '> <b>' + esc(o.name || 'Offre') + '</b> · ' + esc(o.text) + '</label>'; }).join('') + '</div></div>' : '') +
      '<label class="fcpc-f"><span>Mot d’accueil personnel (lu par l’invité, facultatif)</span><textarea id="inv-welcome" rows="2" maxlength="280" placeholder="Romaric nous a beaucoup parlé de vous. Nous serons heureux de vous accueillir à Paris.">' + esc(D.welcome || '') + '</textarea></label>' +
      '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-act="inv-create">Préparer l’invitation</button></div></div>';
    var L = J.invites || [];
    h += L.length ? '<table class="fcpc-table"><thead><tr><th>Invité</th><th>Recommandé par</th><th>État</th><th>Valable jusqu’au</th><th></th></tr></thead><tbody>' + L.map(function (i) {
      var st = INV_ST[i.status] || ['', ''], live = ['prepared', 'sent', 'opened'].indexOf(i.status) >= 0;
      var res = [i.tier ? (((J.tiers || []).filter(function (x) { return x.id === i.tier; })[0] || {}).label || i.tier) : ''].concat((i.options || []).map(function (o) { return (J.attentions || {})[o] || o; }).concat((i.offers || []).map(function (o) { var x = (J.offers || []).filter(function (y) { return y.id === o; })[0]; return x ? 'Offre : ' + x.text : ''; }))).filter(Boolean);
      return '<tr><td><b>' + esc(i.first + ' ' + i.last) + '</b>' + (res.length ? '<br><span class="fcpc-note" style="margin:0;color:var(--gold2)">' + esc(res.join(' · ')) + (i.until ? ' · jusqu’au ' + esc(i.until) : '') + '</span>' : '') + (i.note ? '<br><span class="fcpc-note" style="margin:0">' + esc(i.note) + '</span>' : '') + '</td><td>' + esc(i.by) + '</td>' +
        '<td><span class="fcpc-tag ' + st[1] + '">' + st[0] + '</span>' + (i.joined ? '<br><span class="fcpc-note" style="margin:0">le ' + esc(i.joined) + '</span>' : '') + '</td><td>' + (live ? esc(i.expires) : '—') + '</td>' +
        '<td style="white-space:nowrap">' + (live ? '<button class="fcpc-btn sm gold" data-inv-wa="' + esc(i.id) + '">Confier à ' + esc(i.by_first || 'la personne') + '</button> <button class="fcpc-btn sm" data-copy="' + esc(i.link) + '" data-copied="Lien d’invitation copié. Collez-le dans un message.">Copier le lien</button> <button class="fcpc-btn sm" data-inv-do="cancel" data-id="' + esc(i.id) + '">Annuler</button>' : '') +
        (i.status === 'expired' || i.status === 'cancelled' ? '<button class="fcpc-btn sm" data-inv-do="renew" data-id="' + esc(i.id) + '">Renouveler</button>' : '') + '</td></tr>';
    }).join('') + '</tbody></table>' : '<div class="fcpc-empty">Aucune invitation pour l’instant.</div>';
    if (J.manager) h += offersHtml(J) + linksHtml(J);
    main().innerHTML = h;
  }
  function invClick(t) {
    var a = t.getAttribute('data-act'), id;
    var val = function (k) { var el = document.getElementById('inv-' + k); return el ? el.value.trim() : ''; };
    if (a === 'inv-open') { S.invOn = true; S.inv = null; renderInvites(); if (!S.clients) loadClients(); invLoad(); return true; }
    if (a === 'inv-back') { S.invOn = false; renderClients(); return true; }
    if (a === 'inv-create') {
      var b = { action: 'create', civ: val('civ'), first: val('first'), last: val('last'), lang: val('lang'), by: val('by'), note: val('note'), tier: val('tier'), until: val('until'), welcome: val('welcome'),
        options: Array.prototype.map.call(document.querySelectorAll('[data-invopt]:checked'), function (x) { return x.getAttribute('data-invopt'); }),
        offers: Array.prototype.map.call(document.querySelectorAll('[data-invoffer]:checked'), function (x) { return x.getAttribute('data-invoffer'); }) };
      S.invDraft = Object.assign({}, S.invDraft, b);
      if (b.first.length < 2) { toast('Indiquez le prénom de l’invité.'); return true; }
      if (!b.by) { toast('Choisissez la personne qui recommande.'); return true; }
      t.disabled = true;
      api('invitations', b).then(function (r) { t.disabled = false; if (r.ok) { S.inv = r; S.invDraft = {}; renderInvites(); toast('Invitation préparée. Confiez-la maintenant à la personne qui recommande.'); } else toast(r.message || 'Préparation impossible.'); });
      return true;
    }
    if ((id = t.getAttribute('data-inv-do'))) {
      if (id === 'cancel' && !window.confirm('Annuler cette invitation ? Le lien cessera de fonctionner.')) return true;
      api('invitations', { action: id, id: t.getAttribute('data-id') }).then(function (r) { if (r.ok) { S.inv = r; renderInvites(); } else toast(r.message || 'Action impossible.'); });
      return true;
    }
    if ((id = t.getAttribute('data-inv-wa'))) {
      var i = ((S.inv && S.inv.invites) || []).filter(function (x) { return x.id === id; })[0]; if (!i) return true;
      var en = i.lang === 'en';
      var msg = 'Bonjour ' + (i.by_first || '') + ', comme convenu, voici l’invitation personnelle de la Maison pour ' + i.first + ' ' + i.last + '. Il vous suffit de la lui transmettre : ' + (en ? 'elle est en anglais et ' : '') + 'elle s’ouvre à son nom, de votre part. ' + i.link;
      var ph = String(i.by_phone || '').replace(/\D/g, '').replace(/^0/, '33');
      window.open(ph ? 'https://wa.me/' + ph + '?text=' + encodeURIComponent(msg) : 'mailto:' + encodeURIComponent(i.by_email || '') + '?subject=' + encodeURIComponent('Invitation pour ' + i.first + ' ' + i.last) + '&body=' + encodeURIComponent(msg), '_blank', 'noopener');
      api('invitations', { action: 'sent', id: id }).then(function (r) { if (r.ok) { S.inv = r; renderInvites(); } });
      return true;
    }
    if (a === 'of-add') { document.getElementById('inv-offers').insertAdjacentHTML('beforeend', offerRow(S.inv, { from: 'c', to: 'e', rides: 1, scope: 'airport', days: 60, active: true })); return true; }
    if (a === 'of-del') { t.closest('tr').remove(); return true; }
    if (a === 'of-save') {
      var list = Array.prototype.map.call(document.querySelectorAll('#inv-offers tr'), function (tr) {
        var g = function (k) { return tr.querySelector('[data-of="' + k + '"]'); };
        return { id: tr.getAttribute('data-offer') || '', name: g('name').value, from: g('from').value, to: g('to').value, rides: +g('rides').value || 1, scope: g('scope').value, days: +g('days').value || 60, active: g('active').checked };
      });
      if (list.some(function (o) { return ['c', 'e', 'v', 's'].indexOf(o.to) <= ['c', 'e', 'v', 's'].indexOf(o.from); })) { toast('Un surclassement monte toujours vers une gamme supérieure.'); return true; }
      t.disabled = true;
      api('welcome-offers', { offers: list }).then(function (r) { t.disabled = false; if (r.ok) { S.inv = r; renderInvites(); toast('Offres enregistrées.'); } else toast(r.message || 'Enregistrement impossible.'); });
      return true;
    }
    if (a === 'ap-save') {
      var gv = function (k) { var el = document.getElementById('ap-' + k); return el ? el.value : ''; };
      var bd = { by: gv('by'), kind: gv('kind'), cap: +gv('cap') || 0, payer: gv('payer'), offers: Array.prototype.map.call(document.querySelectorAll('[data-apoffer]:checked'), function (x) { return x.getAttribute('data-apoffer'); }) };
      if (!bd.by) { toast('Choisissez la personne ou la société.'); return true; }
      if (bd.kind === 'ambassador' && bd.by.indexOf('c:') !== 0) { toast('Un Ambassadeur est une personne. Pour une société, choisissez « Apporteur ».'); return true; }
      t.disabled = true;
      api('offer-links', bd).then(function (r) { t.disabled = false; if (r.ok) { S.inv = r; S.apDraft = {}; renderInvites(); toast(bd.kind === 'ambassador' ? 'Ambassadeur enregistré.' : 'Apporteur enregistré.'); } else toast(r.message || 'Enregistrement impossible.'); });
      return true;
    }
    if (a === 'ap-edit') { var c0 = t.closest('tr').getAttribute('data-link'); S.apEdit = S.apEdit === c0 ? '' : c0; renderInvites(); return true; }
    if (a === 'ap-upd') {
      var tr3 = t.closest('tr'), c3 = tr3.getAttribute('data-link'), l3 = ((S.inv && S.inv.links) || []).filter(function (x) { return x.code === c3; })[0];
      if (!l3) return true;
      var ge = function (k) { return tr3.querySelector('[data-le="' + k + '"]'); };
      var offs = Array.prototype.map.call(tr3.querySelectorAll('[data-leoffer]:checked'), function (x) { return x.getAttribute('data-leoffer'); });
      if (!offs.length && !window.confirm('Aucune offre cochée : ses prochains invités n’auront pas de surclassement. Continuer ?')) return true;
      var cap = parseInt(ge('cap').value, 10);
      t.disabled = true;
      api('offer-links', { code: c3, kind: ge('kind').disabled ? l3.kind : ge('kind').value, offers: offs, payer: ge('payer').value, cap: isNaN(cap) ? l3.cap : Math.max(0, cap), active: l3.active })
        .then(function (r) { t.disabled = false; if (r.ok) { S.inv = r; S.apEdit = ''; renderInvites(); toast('« ' + l3.label + ' » mis à jour.'); } else toast(r.message || 'Enregistrement impossible.'); });
      return true;
    }
    if (a === 'ap-toggle' || a === 'ap-del') {
      var tr2 = t.closest('tr'), code = tr2.getAttribute('data-link'), l = ((S.inv && S.inv.links) || []).filter(function (x) { return x.code === code; })[0];
      if (!l) return true;
      if (a === 'ap-del' && !window.confirm('Retirer « ' + l.label + ' » ? Les offres déjà reçues par ses invités restent valables.')) return true;
      var body = a === 'ap-del' ? { action: 'remove', code: code } : { code: code, kind: l.kind, offers: l.offers, payer: l.payer, cap: l.cap, active: a === 'ap-toggle' ? !l.active : l.active };
      api('offer-links', body).then(function (r) { if (r.ok) { S.inv = r; renderInvites(); } else toast(r.message || 'Action impossible.'); });
      return true;
    }
    return false;
  }
  function renderClients() {
    if (S.invOn) return renderInvites();
    var canCreate = CAN.manage || CAN.create, f = clf(), money = S.clMoney;
    var all = S.clients || [], orgs = S.clOrgs || [];
    var PO = clPartnerOnly();
    all = all.filter(function (c) { return !PO[c.id]; }); orgs = orgs.filter(function (o) { return o.kind !== 'partner'; });
    var nInd = all.filter(function (c) { return c.type !== 'company'; }).length;
    var tags = {}; all.forEach(function (c) { (c.tags || []).forEach(function (t) { tags[t] = 1; }); }); orgs.forEach(function (o) { (o.tags || []).forEach(function (t) { tags[t] = 1; }); });
    var tierOpts = [['', 'Statut : tous']].concat((S.clTiers || []).filter(function (x) { return x.id !== 'standard'; }).map(function (x) { return [x.id, x.label.replace(/^Membre /, '')]; }), Object.keys(S.clOrgTiers || {}).filter(Boolean).map(function (k) { return [k, S.clOrgTiers[k] + ' (société)']; }));
    var sel = function (k, opts) { return '<select data-clf="' + k + '">' + opts.map(function (o) { return '<option value="' + esc(o[0]) + '"' + (f[k] === o[0] ? ' selected' : '') + '>' + esc(o[1]) + '</option>'; }).join('') + '</select>'; };
    var h = clViewSwitch() + '<div class="fcpc-head"><div><h2>Clients</h2><div class="fcpc-sub">Classez vos clients et vos sociétés, ouvrez une fiche pour régler son statut, ses attentions et sa note interne. Hôtels, agences et conciergeries partenaires : onglet Partenaires.</div></div>' +
      '<div class="fcpc-nav"><input type="search" id="fcpc-cq" placeholder="Nom, e-mail, téléphone, étiquette" value="' + esc(S.cq || '') + '" style="min-width:240px">' + (canCreate ? '<button class="fcpc-btn" data-act="inv-open">Invitations</button><button class="fcpc-btn gold" data-act="cl-new">+ Nouveau client</button>' : '') + '</div></div>';
    if (S.clNew && canCreate) {
      var D = S.clDraft || {};
      var fl = function (k, l, type, ph) { return '<label class="fcpc-f"><span>' + l + '</span><input id="cl-' + k + '" type="' + (type || 'text') + '" value="' + esc(D[k] || '') + '"' + (ph ? ' placeholder="' + ph + '"' : '') + '></label>'; };
      h += '<div class="fcpc-atnew" style="margin-bottom:18px"><div class="fcpc-grid">' + fl('first', 'Prénom') + fl('last', 'Nom') + fl('email', 'E-mail (identifiant Mon espace)', 'email', 'client@exemple.com') + fl('phone', 'Téléphone (WhatsApp)', 'tel', '+33 6 12 34 56 78') +
        '<label class="fcpc-f"><span>Langue</span><select id="cl-lang"><option value="fr">Français</option><option value="en"' + (D.lang === 'en' ? ' selected' : '') + '>English</option></select></label>' +
        '<label class="fcpc-f"><span>Type</span><select id="cl-type"><option value="individual">Particulier</option><option value="company"' + (D.type === 'company' ? ' selected' : '') + '>Entreprise</option></select></label>' +
        '<label class="fcpc-f"><span>Statut</span><select id="cl-tier">' + (S.clTiers || [{ id: 'standard', label: 'Client' }]).map(function (x) { return '<option value="' + x.id + '"' + (D.tier === x.id ? ' selected' : '') + (x.manager && !S.clMgr ? ' disabled' : '') + '>' + esc(x.label) + (x.manager ? ' (membership)' : '') + '</option>'; }).join('') + '</select></label></div>' +
        '<div class="fcpc-grid">' + fl('referred_by', 'Recommandé par (facultatif)', 'text', 'M. Lambert, Mme Durand…') + '</div>' +
        '<p class="fcpc-note" style="margin:2px 0 8px">S’il est renseigné, l’e-mail de bienvenue nomme et remercie la personne qui a recommandé la Maison.</p>' +
        '<label class="fcpc-ck" style="margin:4px 0 4px"><input type="checkbox" id="cl-invite" checked> Envoyer tout de suite son invitation à Mon espace (e-mail de bienvenue)</label>' +
        '<p class="fcpc-note" style="margin:0 0 10px">Décochez pour <b>préparer son compte</b> : réglez son statut, ses attentions et son tarif dans sa fiche. Quand un client le recommandera par son lien d’invitation, la recommandation se rattachera à ce compte (même e-mail) et il trouvera tout prêt à sa première connexion.</p>' +
        '<div class="fcpc-atbar"><button class="fcpc-btn gold" data-act="cl-save">Créer le compte</button><button class="fcpc-btn" data-act="cl-cancel">Annuler</button></div></div>';
    }
    h += '<div class="fcpc-cltabs">' + [['all', 'Tous', all.length + orgs.length], ['ind', 'Particuliers', nInd], ['org', 'Sociétés', orgs.length]].map(function (x) { return '<button class="' + (f.type === x[0] ? 'on' : '') + '" data-cltype-tab="' + x[0] + '">' + x[1] + ' · ' + x[2] + '</button>'; }).join('') + '</div>' +
      '<div class="fcpc-clfilters">' + sel('tier', tierOpts) + sel('tag', [['', 'Étiquette : toutes']].concat(Object.keys(tags).sort().map(function (t) { return [t, t]; }))) + sel('last', CL_LAST) + sel('sort', money ? CL_SORT : CL_SORT.filter(function (x) { return x[0] !== 'revenue'; })) + '</div>' +
      '<div class="fcpc-clviews"><span>Mes vues :</span>' + (S.clViews || []).map(function (v, i) { return '<button class="fcpc-view" data-clview-go="' + i + '">★ ' + esc(v.name) + '</button><button class="fcpc-viewx" data-clview-del="' + i + '" aria-label="Supprimer la vue">×</button>'; }).join('') + '<button class="fcpc-view add" data-act="clview-save">+ Enregistrer cette vue</button></div>';
    var rows = clRows();
    if (!rows.length) { h += '<div class="fcpc-empty">' + (S.cq ? 'Aucun résultat pour « ' + esc(S.cq) + ' ».' : 'Aucun client ne correspond à ces filtres.') + '</div>'; main().innerHTML = h; return; }
    var line = function (r, child) {
      var st = r.s || {};
      return '<tr class="click' + (child ? ' child' : '') + '" ' + (r.kind === 'o' ? 'data-org="' : 'data-client="') + esc(r.id) + '"><td>' + (child ? '<span class="fcpc-arrow">↳</span> ' : '') + '<b>' + esc(r.name) + '</b>' +
        (r.kind === 'o' ? ' <span class="fcpc-note" style="margin:0">· ' + (r.type === 'partner' ? 'partenaire' : 'société') + '</span>' : (child && r.sub ? ' <span class="fcpc-note" style="margin:0">· ' + esc(r.sub) + '</span>' : '') + (r.c && !r.c.seen && !((r.c.stats || {}).rides) ? ' <span class="fcpc-ctag" style="border-color:#d9c08a;color:var(--gold2)">Compte préparé</span>' : '')) +
        (r.tags.length ? '<br>' + r.tags.map(function (t) { return '<span class="fcpc-ctag">' + esc(t) + '</span>'; }).join('') : '') + '</td>' +
        '<td>' + tierPill(r.tier, r.tierL) + '</td>' + (money ? '<td class="num">' + (st.revenue ? euro0(st.revenue) : '—') + '</td>' : '') +
        '<td class="num">' + (st.rides || 0) + '<br><span class="fcpc-note" style="margin:0">' + esc(st.last ? agoLabel(st.last) : '') + '</span></td><td>' + esc(r.since || '') + '</td></tr>';
    };
    h += '<table class="fcpc-table fcpc-cltable"><thead><tr><th>Client</th><th>Statut</th>' + (money ? '<th class="num">Réglé · 12 mois</th>' : '') + '<th class="num">Courses · 12 mois</th><th>Client depuis</th></tr></thead><tbody>' +
      rows.slice(0, 400).map(function (r) { return line(r) + (r.kids || []).map(function (k) { return line(k, true); }).join(''); }).join('') + '</tbody></table>' +
      (rows.length > 400 ? '<p class="fcpc-note">400 premiers résultats : affinez avec les filtres ou la recherche.</p>' : '');
    main().innerHTML = h;
  }
  function clSaveViews() { return api('clients/views', { views: S.clViews || [] }); }

  // Fiche client ou société : chiffres, statut, étiquettes, attentions, tarif négocié, note interne, historique.
  function deskProfile(kind, id, then) {
    api('clients/profile?kind=' + kind + '&id=' + encodeURIComponent(id)).then(function (r) { if (!r.ok) { toast(r.message || 'Fiche indisponible.'); return; } then(r); });
  }
  function deskBlocks(kind, id, P, statusHtml) {
    var p = P.profile || {}, st = P.stats || {}, canEdit = CAN.manage || CAN.create, h = '';
    h += '<div class="fcpc-ckpi">' + (P.money ? '<div><b>' + euro0(st.revenue || 0) + '</b><span>Réglé · 12 mois</span></div>' : '') + '<div><b>' + (st.rides || 0) + '</b><span>Courses · 12 mois</span></div>' +
      (P.money ? '<div><b>' + (st.avg ? euro0(st.avg) : '—') + '</b><span>Panier moyen</span></div>' : '') + '<div><b>' + esc(st.last ? agoLabel(st.last) : '—') + '</b><span>Dernière course</span></div>' + (kind === 'c' ? '<div><b>' + (P.referrals || 0) + '</b><span>Recommandés</span></div>' : '') + '</div>';
    if (kind === 'c' && statusHtml) h += statusHtml;
    if (kind === 'o') {
      h += '<h3>Statut</h3><div class="fcpc-chips">' + Object.keys(P.orgTiers).map(function (k) { return '<button class="fcpc-chip' + ((p.tier || '') === k ? ' on' : '') + '" data-ptier="' + esc(k) + '"' + (P.manager ? '' : ' disabled') + '>' + esc(P.orgTiers[k]) + '</button>'; }).join('') + '</div>';
    }
    if (P.manager) h += '<label class="fcpc-f" style="max-width:260px;margin-top:8px"><span>Statut garanti jusqu’au (facultatif)</span><input type="date" data-puntil value="' + esc(p.until || '') + '"></label>';
    else if (p.until) h += '<p class="fcpc-note">Statut garanti jusqu’au ' + esc(p.until.split('-').reverse().join('/')) + '.</p>';
    h += '<h3>Étiquettes</h3><div class="fcpc-chips">' + (p.tags || []).map(function (t) { return '<span class="fcpc-ctag big">' + esc(t) + (canEdit ? '<button data-ptagdel="' + esc(t) + '" aria-label="Retirer">×</button>' : '') + '</span>'; }).join('') +
      (canEdit ? '<input class="fcpc-tagin" data-ptagadd placeholder="+ ajouter (VIP, À relancer…)" maxlength="30" list="fcpc-taglist"><datalist id="fcpc-taglist">' + ['VIP', 'À relancer', 'Discrétion', 'Hôtel partenaire', 'Chauffeur préféré', 'Presse', 'Famille'].map(function (t) { return '<option value="' + t + '">'; }).join('') + '</datalist>' : '') + '</div>';
    h += '<h3>Attentions personnelles</h3><p class="fcpc-note" style="margin-top:0">Consignes de la Maison pour ce client : l’équipe les retrouve sur chacune de ses réservations.</p><div class="fcpc-opts">' + Object.keys(P.options).map(function (k) {
      var on = !!(p.options || {})[k];
      return '<label class="fcpc-opt"><span>' + esc(P.options[k]) + '</span><input type="checkbox" data-popt="' + esc(k) + '"' + (on ? ' checked' : '') + (canEdit ? '' : ' disabled') + '><i></i></label>';
    }).join('') + '</div>';
    if (kind === 'c' && ((P.wallet || []).length || P.manager)) {
      h += '<h3>Offres de bienvenue</h3>' + ((P.wallet || []).length ? (P.wallet).map(function (w) {
        return '<div class="fcpc-wline' + (w.expired || !w.left ? ' off' : '') + '"><span><b>' + esc(w.text.charAt(0).toUpperCase() + w.text.slice(1)) + '</b><br><small>' +
          (w.left ? w.left + ' sur ' + w.rides + ' restante' + (w.left > 1 ? 's' : '') : 'Utilisée') + ' · ' + (w.expired ? 'expirée le ' : 'jusqu’au ') + esc(w.expires.split('-').reverse().join('/')) + (w.by ? ' · de la part de ' + esc(w.by) : '') + '</small></span>' +
          (P.manager ? '<button class="fcpc-btn sm" data-pwrev="' + w.i + '">Retirer</button>' : '') + '</div>';
      }).join('') : '<p class="fcpc-note" style="margin-top:0">Aucune offre pour ce client.</p>') +
        (P.manager && (P.offerCatalog || []).length ? '<div class="fcpc-rateline"><label class="fcpc-f"><span>Accorder une offre</span><select data-pwoffer>' + P.offerCatalog.map(function (o) { return '<option value="' + esc(o.id) + '">' + esc(o.name + ' · ' + o.text) + '</option>'; }).join('') + '</select></label><button class="fcpc-btn sm gold" data-pwgrant>Accorder</button></div>' : '') +
        '<p class="fcpc-note">Appliquées automatiquement à ses réservations dans Mon espace, sur les trajets concernés.</p>';
    }
    if (kind === 'c' && P.rates) {
      var R = P.rates;
      h += '<h3>Tarif négocié</h3><div class="fcpc-rateline"><label class="fcpc-ck"><input type="checkbox" id="pr-on"' + (R.on ? ' checked' : '') + '> Activer</label>' +
        '<label class="fcpc-f"><span>Remise sur le tarif public (%)</span><input id="pr-pct" type="number" min="0" max="30" step="0.5" value="' + (R.pct || '') + '"></label>' +
        '<label class="fcpc-f"><span>Jusqu’au (facultatif)</span><input id="pr-until" type="date" value="' + esc(R.until || '') + '"></label><button class="fcpc-btn sm gold" data-prsave="' + esc(id) + '">Enregistrer</button></div>' +
        '<p class="fcpc-note">Appliqué automatiquement à ses réservations dans Mon espace (30 % au plus). Le Greeter et les options restent au tarif public.</p>';
    } else if (kind === 'o') {
      h += '<p class="fcpc-note">Tarifs négociés et règlement de la société : <button class="fcpc-btn sm" data-clview="acc">Comptes entreprise</button></p>';
    }
    if (kind === 'c') {
      if (CAN.manage) h += '<label class="fcpc-ck" style="margin:0 0 12px;display:flex;gap:8px;align-items:flex-start"><input type="checkbox" data-pdemo' + (p.demo ? ' checked' : '') + '> <span><b>Compte de démonstration</b><br><span class="fcpc-note" style="margin:0">Montre les adresses de la Maison et l’espace partenaire, masqués pour les clients tant qu’il n’y a pas de partenaires. Pour présenter l’idée aux partenaires.</span></span></label>';
      h += '<label class="fcpc-f" style="max-width:220px"><span>Civilité</span><select data-pciv' + (canEdit ? '' : ' disabled') + '><option value="">Non renseignée</option><option value="mme"' + (p.civ === 'mme' ? ' selected' : '') + '>Madame</option><option value="m"' + (p.civ === 'm' ? ' selected' : '') + '>Monsieur</option></select></label>';
      h += '<h3>Dates à retenir</h3>' + (P.dates || []).map(function (d) { return '<div class="fcpc-note" style="margin:0 0 4px">' + esc(d.label) + ' · ' + esc(d.date.split('-').reverse().join('/')) + ' <small>(renseigné par le client)</small></div>'; }).join('') +
        '<label class="fcpc-f" style="max-width:220px"><span>Anniversaire (jour et mois)</span><input data-pbday placeholder="JJ/MM" value="' + esc(p.birthday ? p.birthday.split('-').reverse().join('/') : '') + '"' + (canEdit ? '' : ' disabled') + '></label>';
    }
    h += '<h3>Note interne <small class="fcpc-note">· jamais visible du client</small></h3><textarea class="fcpc-pnote" data-pnote rows="3" maxlength="1500"' + (canEdit ? '' : ' disabled') + ' placeholder="Préfère le silence le matin, eau plate à température ambiante…">' + esc(p.note || '') + '</textarea>' +
      (canEdit ? '<div class="fcpc-acts"><button class="fcpc-btn sm" data-pnotesave>Enregistrer la note</button></div>' : '');
    h += '<h3>Historique</h3>' + ((p.history || []).length ? '<div class="fcpc-athist">' + p.history.slice(0, 15).map(function (l) { return '<div><span>' + esc(l.at.split('-').reverse().join('/')) + '</span> ' + esc(l.txt) + (l.by ? ' · ' + esc(l.by) : '') + '</div>'; }).join('') + '</div>' : '<p class="fcpc-note">Aucune modification pour l’instant.</p>');
    if (kind === 'c' && P.manager) h += '<h3>Supprimer le compte</h3><p class="fcpc-note" style="margin-top:0">À la demande du client. Son identité, ses coordonnées, ses préférences, son accès à Mon espace et cette fiche sont effacés. Ses courses et paiements passés restent dans la comptabilité, sans nom, e-mail ni téléphone (obligation légale de 10 ans). Impossible tant qu’une course à venir est ouverte.</p><button class="fcpc-btn sm" style="color:#8c2f2f;border-color:#e2c3c3" data-pdel="' + esc(id) + '">Supprimer ce compte…</button>';
    return '<div class="fcpc-desk" data-pkind="' + kind + '" data-pid="' + esc(id) + '">' + h + '</div>';
  }
  function deskSave(box, body, msg) {
    var kind = box.getAttribute('data-pkind'), id = box.getAttribute('data-pid');
    body.kind = kind; body.id = id;
    return api('clients/profile', body).then(function (r) {
      if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; }
      if (S.deskP) { S.deskP.profile = r.profile; }
      [S.clients || [], S.clOrgs || []].forEach(function (L) { L.forEach(function (x) { if (x.id === id) x.tags = r.profile.tags; }); });
      if (msg) toast(msg);
      redrawDesk();
    });
  }
  function redrawDesk() {
    var box = document.querySelector('.fcpc-desk'); if (!box || !S.deskP) return;
    var kind = box.getAttribute('data-pkind'), id = box.getAttribute('data-pid'), d = document.getElementById('fcpc-drawer'), y = d ? d.scrollTop : 0;
    if (kind === 'c') openClient(id); else box.outerHTML = deskBlocks(kind, id, S.deskP);
    if (d) d.scrollTop = y;
  }
  function deskClick(t) {
    var box = t.closest('.fcpc-desk'), a;
    if (!box) return false;
    if (t.hasAttribute('data-pwgrant') || t.hasAttribute('data-pwrev')) {
      var wid = box.getAttribute('data-pid'), wb = t.hasAttribute('data-pwgrant') ? { id: wid, action: 'grant', offer: (box.querySelector('[data-pwoffer]') || {}).value } : { id: wid, action: 'revoke', i: +t.getAttribute('data-pwrev') };
      if (wb.action === 'revoke' && !window.confirm('Retirer cette offre du compte du client ?')) return true;
      t.disabled = true;
      api('clients/wallet', wb).then(function (r) { t.disabled = false; if (!r.ok) { toast(r.message || 'Action impossible.'); return; } if (S.deskP) S.deskP.wallet = r.wallet; toast(wb.action === 'grant' ? 'Offre accordée.' : 'Offre retirée.'); redrawDesk(); });
      return true;
    }
    if ((a = t.getAttribute('data-ptier')) !== null && t.hasAttribute('data-ptier')) { deskSave(box, { tier: a }, 'Statut enregistré.'); return true; }
    if ((a = t.getAttribute('data-ptagdel'))) { deskSave(box, { tags: (S.deskP.profile.tags || []).filter(function (x) { return x !== a; }) }); return true; }
    if (t.hasAttribute('data-pnotesave')) { deskSave(box, { note: box.querySelector('[data-pnote]').value }, 'Note enregistrée.'); return true; }
    if ((a = t.getAttribute('data-pdel'))) {
      var w = prompt('Supprimer définitivement ce compte client ? Cette action est irréversible.\nTapez SUPPRIMER pour confirmer.');
      if (!w || w.trim().toUpperCase() !== 'SUPPRIMER') { if (w !== null) toast('Suppression annulée : le mot saisi ne correspond pas.'); return true; }
      t.disabled = true;
      api('clients/delete', { id: a, confirm: 'SUPPRIMER' }).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Suppression impossible.'); return; }
        S.clients = (S.clients || []).filter(function (c) { return c.id !== a; }); S.deskP = null;
        var d = document.getElementById('fcpc-drawer'); if (d) d.classList.remove('open'); S.open = null;
        if (S.tab === 'clients') renderClients(); toast('Compte supprimé. Les courses passées restent en comptabilité, anonymisées.');
      });
      return true;
    }
    if ((a = t.getAttribute('data-prsave'))) {
      t.disabled = true;
      api('clients/rates', { id: a, on: document.getElementById('pr-on').checked, pct: document.getElementById('pr-pct').value, until: document.getElementById('pr-until').value }).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; }
        S.deskP.rates = r.rates; S.deskP.profile = r.profile; redrawDesk(); toast(r.rates.on ? 'Tarif négocié enregistré : il s’applique à ses prochaines réservations.' : 'Tarif négocié désactivé.');
      });
      return true;
    }
    return false;
  }
  function deskChange(t) {
    var box = t.closest && t.closest('.fcpc-desk'), a;
    if (!box) return false;
    if ((a = t.getAttribute('data-popt'))) { var o = {}; o[a] = t.checked; deskSave(box, { options: o }, t.checked ? 'Attention activée.' : 'Attention retirée.'); return true; }
    if (t.hasAttribute('data-ptagadd')) { var v = t.value.trim(); if (v) deskSave(box, { tags: (S.deskP.profile.tags || []).concat([v]) }, 'Étiquette ajoutée.'); return true; }
    if (t.hasAttribute('data-pdemo')) { deskSave(box, { demo: t.checked }, t.checked ? 'Compte de démonstration activé.' : 'Compte de démonstration retiré.'); return true; }
    if (t.hasAttribute('data-pciv')) { deskSave(box, { civ: t.value }, 'Civilité enregistrée.'); return true; }
    if (t.hasAttribute('data-puntil')) { deskSave(box, { until: t.value }, 'Échéance enregistrée.'); return true; }
    if (t.hasAttribute('data-pbday')) { var m = t.value.trim().match(/^(\d{1,2})[\/.\- ](\d{1,2})$/); if (t.value.trim() && !m) { toast('Indiquez le jour et le mois, par exemple 14/03.'); return true; } deskSave(box, { birthday: m ? ('0' + m[2]).slice(-2) + '-' + ('0' + m[1]).slice(-2) : '' }, 'Anniversaire enregistré.'); return true; }
    return false;
  }
  function openOrg(id) {
    var o = (S.clOrgs || []).filter(function (x) { return x.id === id; })[0]; if (!o) return;
    var d = document.getElementById('fcpc-drawer'); S.open = 'org:' + id;
    var byId = {}; (S.clients || []).forEach(function (c) { byId[c.id] = c; });
    var head = '<button class="x" data-act="close" aria-label="Fermer">×</button><div class="fcpc-sub">' + (o.kind === 'partner' ? 'Partenaire' : 'Société') + '</div><h2 style="font-size:28px;margin:6px 0 6px">' + esc(o.name) + '</h2>' +
      '<div class="fcpc-sub" style="margin-bottom:6px">' + (o.since ? 'Cliente depuis le ' + esc(o.since) : '') + '</div>';
    var members = '<h3>Membres · ' + (o.members || []).length + '</h3>' + (o.members || []).map(function (m) { var c = byId[m.contact]; return c ? '<button class="fcpc-clride" data-client="' + esc(c.id) + '"><span><b>' + esc((c.first + ' ' + c.last).trim()) + '</b><br><small>' + esc(m.role) + '</small></span><span>' + tierPill(c.tier, tierLabel(c.tier)) + '</span></button>' : ''; }).join('');
    d.innerHTML = head + '<p class="fcpc-note">Chargement…</p>' + members; d.classList.add('open'); d.scrollTop = 0;
    deskProfile('o', id, function (r) { if (S.open !== 'org:' + id) return; r.id = id; S.deskP = r; d.innerHTML = head + deskBlocks('o', id, r) + members; });
  }

  // ---------- Recherche unique (en haut de la Console, ⌘K) ----------
  function gsRun(q) {
    var box = document.getElementById('fcpc-gres'); if (!box) return;
    if (q.trim().length < 2) { box.hidden = true; return; }
    api('search?q=' + encodeURIComponent(q.trim())).then(function (r) {
      var g = (r && r.groups) || {}, h = '', n = 0;
      var block = function (k, title, attr) { if (!(g[k] || []).length) return; h += '<div class="g">' + title + '</div>' + g[k].map(function (x) { n++; return '<button class="r" ' + attr + '="' + esc(x.ref || x.id) + '"' + (x.kind ? ' data-gkind="' + esc(x.kind) + '"' : '') + '><span>' + esc(x.label) + '</span><i>' + esc(x.sub || '') + '</i></button>'; }).join(''); };
      block('orgs', 'Sociétés et partenaires', 'data-gorg'); block('clients', 'Clients', 'data-gclient'); block('bookings', 'Réservations', 'data-gref'); block('drivers', 'Chauffeurs', 'data-gdrv');
      box.innerHTML = n ? h : '<div class="g">Aucun résultat pour « ' + esc(q) + ' »</div>'; box.hidden = false;
    });
  }
  function gsClose() { var b = document.getElementById('fcpc-gres'); if (b) b.hidden = true; }
  function ensureClients(then) {
    if (S.clients && S.clientsAt && Date.now() - S.clientsAt < 120000) return then();
    api('clients').then(function (r) { if (r.ok) setClients(r); then(); });
  }
  function setClients(r) { S.clients = r.items || []; S.clOrgs = r.orgs || []; S.clTiers = r.tiers || []; S.clOrgTiers = r.orgTiers || {}; S.clMgr = !!r.manager; S.clMoney = !!r.money; S.clientsAt = Date.now(); }
  function gsClick(t) {
    var a;
    if ((a = t.getAttribute('data-gclient'))) { gsClose(); ensureClients(function () { if (allowed('clients') && S.tab !== 'clients') { go('clients'); } setTimeout(function () { openClient(a); }, 50); }); return true; }
    if ((a = t.getAttribute('data-gorg'))) { gsClose(); ensureClients(function () { if (allowed('clients') && S.tab !== 'clients') { S.clf = null; clf().type = 'org'; go('clients'); } setTimeout(function () { openOrg(a); }, 50); }); return true; }
    if ((a = t.getAttribute('data-gref'))) { gsClose(); openRef(a); return true; }
    if ((a = t.getAttribute('data-gdrv'))) { gsClose(); openDossier(a); return true; }
    return false;
  }

  // ---------- Aujourd'hui : ce qui demande votre attention, alertes ----------
  function loadDigest(force) {
    if (!force && S.digest && Date.now() - S.digestAt < 60000) return;
    S.digestAt = Date.now();
    api('digest').then(function (r) { if (!r.ok) return; S.digest = r; var box = document.getElementById('fcpc-digest'); if (box) box.outerHTML = digestHtml(); });
  }
  function digestHtml() {
    var D = S.digest; if (!D) return '<div id="fcpc-digest"></div>';
    var T = D.todo || {}, h = '<div id="fcpc-digest"><div class="fcpc-greet">' + (new Date().getHours() < 18 ? 'Bonjour' : 'Bonsoir') + (C.user ? ' ' + esc(String(C.user).split(' ')[0]) : '') + '<small>Voici ce qui demande votre attention aujourd’hui.</small></div>';
    var age = function (m) { return m < 60 ? m + ' min' : m < 1440 ? Math.round(m / 60) + ' h' : Math.round(m / 1440) + ' j'; };
    h += '<div class="fcpc-todo4">' +
      '<div class="' + (T.nodriver ? 'r' : '') + '"><b>' + (T.nodriver || 0) + '</b><span>Sans chauffeur</span><em>' + (T.nextNoDriver ? 'la prochaine ' + esc(T.nextNoDriver.slice(0, 10) === C.today ? 'à ' + T.nextNoDriver.slice(11) : 'le ' + shortDate(T.nextNoDriver.slice(0, 10)) + ' à ' + T.nextNoDriver.slice(11)) : 'tout est affecté') + '</em></div>' +
      '<div class="' + (T.unpaid ? 'w' : '') + '"><b>' + (T.unpaid || 0) + '</b><span>Paiements attendus</span><em>' + (T.unpaidCents ? euro0(T.unpaidCents) + ' au total' : (T.unpaid ? 'courses à venir non réglées' : 'rien en attente')) + '</em></div>' +
      '<div class="' + (T['new'] ? 'w' : '') + '"><b>' + (T['new'] || 0) + '</b><span>Demandes sans réponse</span><em>' + (T['new'] ? 'la plus ancienne : ' + age(T.oldestNew || 0) : 'toutes traitées') + '</em></div>' + '</div>';
    var al = (D.alerts || []).filter(function (a) { return a.kind !== 'driver' || a.level !== 'red'; });
    if (al.length) h += '<div class="fcpc-alerts"><div class="k">Alertes</div>' + al.map(function (a) {
      var attr = a.kind === 'booking' ? 'data-open-ref' : a.kind === 'driver' ? 'data-dossier' : a.kind === 'org' ? 'data-gorg' : 'data-gclient';
      return '<div class="al"><span class="d ' + esc(a.level) + '"></span><div><b>' + esc(a.title) + '</b><small>' + esc(a.sub) + '</small><button class="lnk" ' + attr + '="' + esc(a.id) + '">' + esc(a.action) + ' →</button></div></div>';
    }).join('') + (D.flights ? '' : '<p class="fcpc-note" style="margin:6px 0 0">Suivi des retards de vol : à activer avec la clé AeroDataBox.</p>') + '</div>';
    return h + '</div>';
  }
  function attnFill(x) {
    var box = document.getElementById('fcpc-attn'); if (!box || !x.cid || !(CAN.manage || allowed('clients'))) return;
    api('clients/profile?kind=c&id=' + encodeURIComponent(x.cid)).then(function (r) {
      if (!r.ok || S.open !== x.ref) return;
      var p = r.profile || {}, lines = p.optionLines || [];
      if (!lines.length && !p.note && !(p.tags || []).length) return;
      box.innerHTML = '<div class="fcpc-attn"><div class="k">Fiche client · pour l’équipe</div>' + ((p.tags || []).length ? '<div>' + p.tags.map(function (t) { return '<span class="fcpc-ctag">' + esc(t) + '</span>'; }).join('') + '</div>' : '') +
        (lines.length ? '<ul>' + lines.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul>' : '') + (p.note ? '<p>« ' + esc(p.note) + ' »</p>' : '') + '<button class="fcpc-btn sm" data-gclient="' + esc(x.cid) + '">Ouvrir la fiche</button></div>';
    });
  }

  // ---------- Événements ----------
  root.addEventListener('click', function (e) {
    var t = e.target.closest('button, a, tr');
    if (!t) return;
    var a;
    if (t.hasAttribute('data-dq-open')) { DQ.on = true; return dqLoad(); }
    if (vkClick(t)) return;
    if (dqClick(t)) return;
    if (S.tab === 'drivers' && fleetClick(t)) return;
    if ((a = t.getAttribute('data-tab'))) return go(a);
    if ((a = t.getAttribute('data-tab-go'))) return go(a);
    if ((a = t.getAttribute('data-filter'))) { S.filter = a; return renderList(); }
    if ((a = t.getAttribute('data-drvok'))) {
      t.disabled = true;
      var go2 = function (force) { return api('drivers/approve', { id: a, force: force }).then(function (r) {
        t.disabled = false;
        if (!r.ok && r.incomplete && confirm(r.message + '\n\nValider quand même ? Il ne recevra aucune course tant que ses pièces bloquantes ne sont pas validées.')) return go2(true);
        if (!r.ok) { toast(r.message || 'Validation impossible.'); return; }
        S.drivers = S.drivers.map(function (x) { return x.id === a ? Object.assign(x, { active: true, stage: '' }) : x; }); renderDrivers(); toast('Chauffeur validé : il rejoint l’équipe et peut recevoir des courses.');
      }); };
      return go2(false);
    }
    if (gsClick(t)) return;
    if (deskClick(t)) return;
    if ((a = t.getAttribute('data-org')) && t.tagName === 'TR') { e.preventDefault(); return openOrg(a); }
    if ((a = t.getAttribute('data-cltype-tab'))) { clf().type = a; return renderClients(); }
    if ((a = t.getAttribute('data-clview-go'))) { var vw = (S.clViews || [])[+a]; if (vw) { S.clf = JSON.parse(JSON.stringify(vw.f)); renderClients(); } return; }
    if ((a = t.getAttribute('data-clview-del'))) { S.clViews.splice(+a, 1); clSaveViews(); return renderClients(); }
    if (t.getAttribute('data-act') === 'clview-save') { var nm = prompt('Nom de cette vue (ex. Sociétés Executive) :'); if (nm && nm.trim()) { S.clViews = (S.clViews || []).concat([{ name: nm.trim().slice(0, 40), f: JSON.parse(JSON.stringify(clf())) }]); clSaveViews().then(function (r) { if (r.ok) S.clViews = r.views; renderClients(); toast('Vue enregistrée.'); }); } return; }
    if ((a = t.getAttribute('data-cltierchip'))) {
      var tv = t.getAttribute('data-v'); t.disabled = true;
      return api('clients/status', { id: a, tier: tv }).then(function (r) {
        t.disabled = false; if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return; }
        (S.clients || []).forEach(function (c) { if (c.id === a) c.tier = tv; }); toast('Statut enregistré : le chauffeur le verra sur ses prochaines courses.');
        deskProfile('c', a, function (pr) { pr.id = a; S.deskP = pr; openClient(a); }); if (S.tab === 'clients' && S.clView !== 'acc') renderClients();
      });
    }
    if ((a = t.getAttribute('data-client')) && !(e.target.closest('select, input, textarea') || (e.target.closest('button, a') && e.target.closest('button, a') !== t))) { e.preventDefault(); return openClient(a); }
    if ((a = t.getAttribute('data-clref'))) { var back = t.getAttribute('data-back'); return openRef(a, function () { var d = document.getElementById('fcpc-drawer'); d.insertAdjacentHTML('afterbegin', '<button class="fcpc-btn sm" data-client="' + esc(back) + '" style="margin-bottom:10px">‹ Fiche client</button>'); }); }
    if ((a = t.getAttribute('data-open'))) { e.preventDefault(); return openRef(a); }
    if ((a = t.getAttribute('data-calview'))) { S.calView = a; return loadCal(); }
    if ((a = t.getAttribute('data-calnew'))) { S.date = a; return openNew(); }
    if ((a = t.getAttribute('data-calday'))) { S.date = a; S.calView = 'day'; return loadCal(); }
    if ((a = t.getAttribute('data-calmonth'))) { S.date = a; S.calView = 'month'; return loadCal(); }
    if ((a = t.getAttribute('data-open-ref'))) return openRef(a);
    if ((a = t.getAttribute('data-ride'))) return setRide(a, t.getAttribute('data-s'));
    if ((a = t.getAttribute('data-status'))) { if (confirm('Passer la demande ' + a + ' à « ' + (NEXT_LABEL[t.getAttribute('data-s')] || '') + ' » ?')) setStatus(a, t.getAttribute('data-s')); return; }
    if ((a = t.getAttribute('data-wa-driver'))) return waDriver(a);
    if ((a = t.getAttribute('data-dossier'))) { e.preventDefault(); return openDossier(a); }
    if ((a = t.getAttribute('data-photo-act'))) { var pid = t.getAttribute('data-id'); t.disabled = true; return api('driver-photo', { id: pid, action: a }).then(function (r) { photoSaved(r, pid); }); }
    if ((a = t.getAttribute('data-perdel')) !== null && a !== '') { readPeriods(); S.perDraft.splice(+a, 1); S.pricingOpen = true; return renderFinance(); }
    if ((a = t.getAttribute('data-period'))) { S.period = a; return loadFinance(); }
    if ((a = t.getAttribute('data-sbopen'))) { var pr = a.split('|'); S.sbDriver = pr[0]; S.sbWeek = pr[1]; renderSelfbill(); return loadStatement(); }
    if ((a = t.getAttribute('data-wa-app'))) { var dv = S.drivers.filter(function (x) { return x.id === a; })[0]; if (dv) waApp(dv); return; }
    if ((a = t.getAttribute('data-validate'))) return validateCourse(a, t);
    if ((a = t.getAttribute('data-docrev'))) {
      var did = t.getAttribute('data-id'), dk = t.getAttribute('data-doc'), ex = document.querySelector('[data-revexp="' + dk + '"]');
      if (a === 'approve' && ex && !ex.value) { toast('Indiquez la date d’échéance lue sur la pièce.'); return; }
      if (a === 'reject' && !confirm('Refuser cette pièce ? Le chauffeur devra en envoyer une autre.')) return;
      t.disabled = true;
      return api('driver-doc', { id: did, doc: dk, action: a, expires: ex ? ex.value : '' }).then(function (r) {
        if (!r.ok) { t.disabled = false; toast(r.message || 'Impossible.'); return; }
        S.drivers = S.drivers.map(function (x) { return x.id === did ? r.driver : x; }); openDossier(did); toast(a === 'approve' ? 'Pièce validée.' : 'Pièce refusée.');
        if (S.tab === 'drivers') renderDrivers();
      });
    }
    if (S.tab === 'clients' && clientsClick(t)) return;
    if (S.tab === 'partners' && (greeterClick(t) || partnersClick(t))) return;
    if (S.tab === 'selfbill' && recapClick(t)) return;
    if (S.tab === 'releves' && stClick(t)) return;
    if (S.tab === 'devis' && qtClick(t)) return;
    if (S.tab === 'pay' && payClick(t)) return;
    if (greeterClick(t)) return;
    if (findClick(t)) return;
    if (S.tab === 'team' && teamClick(t)) return;
    if (S.tab === 'atelier' && atelierClick(t)) return;
    if (S.tab === 'dest' && destClick(t)) return;
    if (S.tab === 'visi' && visiClick(t)) return;
    if ((a = t.getAttribute('data-team-link'))) { t.disabled = true; return api('team/link', { id: +a }).then(function (r) { t.disabled = false; toast(r.ok ? 'Nouveau lien d’accès envoyé.' : (r.message || 'Envoi impossible.')); }); }
    if ((a = t.getAttribute('data-team-del'))) { if (!confirm('Retirer ' + t.getAttribute('data-name') + ' de l’équipe ? Son accès à la Console est coupé immédiatement.')) return; return api('team/remove', { id: +a }).then(function (r) { if (r.ok) { S.team = r; renderTeam(); toast('Accès retiré.'); } else toast(r.message || 'Impossible.'); }); }
    if ((a = t.getAttribute('data-wa-client'))) return waClient(a);
    if ((a = t.getAttribute('data-pick'))) { var g = t.parentNode; g.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b === t); }); g.setAttribute('data-val', a); if (g.id === 'nc-sub') syncForm(); return; }
    if ((a = t.getAttribute('data-copy'))) { (navigator.clipboard ? navigator.clipboard.writeText(a) : Promise.reject()).catch(function () { return copyOld(a); }).then(function () { toast(t.getAttribute('data-copied') || 'Lien chauffeur copié.'); }, function () { prompt('À copier :', a); }); return; }
    switch (t.getAttribute('data-act')) {
      case 'prev': S.date = addDays(S.date, S.tab === 'week' ? -7 : -1); return loadBoard();
      case 'next': S.date = addDays(S.date, S.tab === 'week' ? 7 : 1); return loadBoard();
      case 'today': S.date = C.today; return loadBoard();
      case 'reload': return loadBoard();
      case 'po-save': return savePayout(t);
      case 'pr-save': return savePricing(t);
      case 'lo-save': { var n = function (id) { return +String(document.getElementById(id).value).replace(',', '.'); }; t.disabled = true; return api('lost-settings', { pay: n('lo-pay'), pct: n('lo-pct'), fixed: n('lo-fixed') }).then(function (j) { t.disabled = false; if (j.ok) { S.lostSet = j.lost; renderFinance(); toast('Enregistré : le client paiera ' + j.lost.price + ' €.'); } else toast(j.message || 'Enregistrement impossible.'); }); }
      case 'grid-save': return saveGrid(t, false);
      case 'grid-reset': return saveGrid(t, true);
      case 'lg-save': var lg = {}; ['evtc', 'company', 'address', 'siret', 'phone', 'review'].forEach(function (k) { lg[k] = document.getElementById('lg-' + k).value; }); t.disabled = true; return api('legal', lg).then(function (j) { t.disabled = false; if (j.ok) { S.legal = j.legal; renderFinance(); toast('Mentions du bon de mission enregistrées.'); } else toast(j.message || 'Enregistrement impossible.'); });
      case 'per-add': readPeriods(); S.perDraft.push({ name: '', from: C.today, to: C.today, pct: 20 }); S.pricingOpen = true; return renderFinance();
      case 'cal-prev': calShift(-1); return loadCal();
      case 'cal-next': calShift(1); return loadCal();
      case 'cal-today': S.date = C.today; return loadCal();
      case 'new': return openNew(false);
      case 'team-add': return teamAdd(t);
      case 'chat-send': return sendChatMsg(t);
      case 'fin-save': return saveFin(t);
      case 'dossier-save': return saveDossier(t);
      case 'sb-load': return loadStatement();
      case 'sb-issue': return issueStatement(t);
      case 'sb-print': return printStatement();
      case 'sb-wa': return waStatement();
      case 'map-reload': return loadMap(true);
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
  root.addEventListener('input', function (e) { if (/^br-(name|test|primary|accent|scale)$/.test(e.target.id || '')) brPrev(); });
  root.addEventListener('change', function (e) {
    var t = e.target, a;
    if (deskChange(t)) return;
    if ((a = t.getAttribute('data-clf'))) { clf()[a] = t.value; return renderClients(); }
    if ((a = t.getAttribute('data-assign'))) return assign(a, t.value, t);
    if (t.hasAttribute('data-pgmap')) { var mv = {}, pid = S.pg.id; [].forEach.call(document.querySelectorAll('[data-pgmap]'), function (x) { mv[x.getAttribute('data-pgmap')] = x.checked; }); api('programs', { action: 'update', id: pid, map: mv }).then(function (r) { toast(r.ok ? 'Choix de la carte enregistré.' : (r.message || 'Enregistrement impossible.')); loadProg(pid); }); return; }
    if (t.hasAttribute('data-bkadd')) { if (t.value) saveBackups((S.pg.data.program.backups || []).concat(t.value)); return; }
    if ((a = t.getAttribute('data-bkuse'))) { if (t.value) useBackup(a, t.value, t); return; }
    if (t.hasAttribute('data-photo-up')) return photoUpload(t);
    if ((a = t.getAttribute('data-cltype')) || (a = t.getAttribute('data-cltier'))) {
      var body = { id: a }; body[t.hasAttribute('data-cltype') ? 'type' : 'tier'] = t.value; t.disabled = true;
      return api('clients/status', body).then(function (r) { t.disabled = false; toast(r.ok ? 'Statut enregistré : le chauffeur le verra sur ses prochaines courses.' : (r.message || 'Enregistrement impossible.')); loadClients(S.cq); });
    }
    if (t.id === 'dz-status') {
      // Repères usuels : un auto-entrepreneur est le plus souvent en franchise de TVA, une société y est assujettie. Modifiable.
      var vt = document.getElementById('dz-vat'); if (vt) { if (t.value === 'micro') vt.value = 'franchise'; else if (t.value === 'societe') vt.value = 'assujetti'; }
      var co = document.getElementById('dz-company'); if (co && (t.value === 'societe' || t.value === 'flotte') && !co.value) co.focus();
      return;
    }
    if (t.id === 'br-logo' && t.files && t.files[0]) {
      if (t.files[0].size > 15000000) { toast('Image trop lourde (15 Mo au plus).'); t.value = ''; return; }
      var rd = new FileReader();
      rd.onload = function () { trimLogo(rd.result, function (url, cropped) { if (S.brDraft) { S.brDraft.logo = url; S.brDraft.upload = url; brPrev(); } toast(cropped ? 'Logo recadré automatiquement : le fond autour a été retiré.' : 'Logo chargé.'); }); };
      rd.readAsDataURL(t.files[0]);
      return;
    }
    if (/^br-(primary|accent)$/.test(t.id || '')) { brPrev(); return; }
    if ((a = t.getAttribute('data-acctrade'))) {
      t.disabled = true;
      return api('accounts', { action: 'trade', org: a, trade: t.value }).then(function (r) { t.disabled = false; toast(r.ok ? 'Type de partenaire enregistré.' : (r.message || 'Enregistrement impossible.')); loadAccounts(); });
    }
    if ((a = t.getAttribute('data-accbill'))) {
      t.disabled = true;
      return api('accounts', { action: 'billing', org: a, mode: t.value }).then(function (r) { t.disabled = false; toast(r.ok ? (t.value === 'card' ? 'Ce compte réglera désormais par carte à la réservation.' : 'Les courses de ce compte iront désormais sur sa facture mensuelle.') : (r.message || 'Enregistrement impossible.')); loadAccounts(); });
    }
    if ((a = t.getAttribute('data-accrole'))) {
      t.disabled = true;
      return api('accounts', { action: 'edit', id: a, role: t.value }).then(function (r) { toast(r.ok ? 'Rôle enregistré.' : (r.message || 'Modification impossible.')); loadAccounts(); });
    }
    if ((a = t.getAttribute('data-mprof'))) {
      if (t.value === 'custom') { S.teamOpen = +a; renderTeam(); return; }
      t.disabled = true;
      return api('team/perms', { id: +a, profile: t.value }).then(function (r) { if (!r.ok) { toast(r.message || 'Changement impossible.'); return loadTeam(); } S.team = r; renderTeam(); toast('Rôle mis à jour.'); });
    }
    if (t.hasAttribute && t.className === 'fcpc-rname') { S.profDirty = true; }
    if (t.id === 'fcpc-caldate' && t.value) { S.date = t.value; return loadCal(); }
    if (t.id === 'fcpc-date' && t.value) { S.date = t.value; if (S.tab === 'map') loadMap(); else loadBoard(); }
    if (t.id === 'sb-driver') { S.sbDriver = t.value; if (S.sbDriver) loadStatement(); }
    if (t.id === 'rc-month' && t.value) { S.rcOpen = ''; loadRecaps(t.value); }
    if (t.id === 'sb-week') { S.sbWeek = t.value; if (S.sbDriver) loadStatement(); }
    if (t.id === 'fin-from' || t.id === 'fin-to') { S.period = 'custom'; loadFinance(); }
    if (t.id === 'nc-for') document.getElementById('nc-other').hidden = !t.checked;
  });
  root.addEventListener('input', function (e) {
    if (e.target.id === 'ap-q') {
      var g2 = function (k) { return (document.getElementById('ap-' + k) || {}).value; };
      S.apDraft = { q: e.target.value, kind: g2('kind'), cap: g2('cap'), offers: Array.prototype.map.call(document.querySelectorAll('[data-apoffer]:checked'), function (x) { return x.getAttribute('data-apoffer'); }) };
      clearTimeout(S.apT); S.apT = setTimeout(function () { renderInvites(); var q = document.getElementById('ap-q'); if (q) { q.focus(); var n = q.value.length; try { q.setSelectionRange(n, n); } catch (x) {} } }, 200); return;
    }
    if (e.target.id === 'inv-q') {
      var gv = function (k) { return (document.getElementById('inv-' + k) || {}).value; };
      var keep = { first: gv('first'), last: gv('last'), lang: gv('lang'), note: gv('note'), tier: gv('tier'), until: gv('until'), welcome: gv('welcome'), by: '',
        options: Array.prototype.map.call(document.querySelectorAll('[data-invopt]:checked'), function (x) { return x.getAttribute('data-invopt'); }),
        offers: Array.prototype.map.call(document.querySelectorAll('[data-invoffer]:checked'), function (x) { return x.getAttribute('data-invoffer'); }) };
      S.invDraft = Object.assign({}, S.invDraft, keep, { q: e.target.value }); clearTimeout(S.invT);
      S.invT = setTimeout(function () { renderInvites(); var q = document.getElementById('inv-q'); if (q) { q.focus(); var n = q.value.length; try { q.setSelectionRange(n, n); } catch (x) {} } }, 200); return;
    }
    if (e.target.id === 'fcpc-cq') { S.cq = e.target.value; clearTimeout(S.cqT); S.cqT = setTimeout(function () { var pos = e.target.selectionStart; renderClients(); var q = document.getElementById('fcpc-cq'); if (q) { q.focus(); try { q.setSelectionRange(pos, pos); } catch (x) {} } }, 200); return; }
    if (e.target.id === 'fcpc-gq') { clearTimeout(S.gqT); var gv = e.target.value; S.gqT = setTimeout(function () { gsRun(gv); }, 220); return; }
    if (e.target.id === 'fcpc-q') { S.q = e.target.value; var pos = e.target.selectionStart; renderList(); var q = document.getElementById('fcpc-q'); q.focus(); q.setSelectionRange(pos, pos); } });
  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) { var g = document.getElementById('fcpc-gq'); if (g) { e.preventDefault(); g.focus(); g.select(); } return; }
    if (e.key === 'Escape') gsClose();
    if (e.key === 'Enter' && e.target && e.target.id === 'fcpc-gq') { var first = document.querySelector('#fcpc-gres .r'); if (first) first.click(); }
  });
  document.addEventListener('click', function (e) { if (!e.target.closest('.fcpc-gsearch')) gsClose(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && S.open) { S.open = null; document.getElementById('fcpc-drawer').classList.remove('open'); } });

  /* ---------- Devis : propositions établies par la Maison (côté client : « Votre proposition ») ---------- */
  var QT = { d: null, f: 'all', cur: null, edit: null, sent: null, set: false };
  var QTF = [['all', 'Tous', null], ['draft', 'Brouillons', ['draft']], ['sent', 'Envoyés', ['sent', 'opened']], ['adjust', 'Ajustements', ['adjust']], ['balance', 'Soldes à suivre', ['deposit', 'late']], ['accepted', 'Acceptés', ['accepted', 'deposit', 'late', 'paid']], ['closed', 'Sans suite · expirés', ['refused', 'expired']]];
  var QTPILL = { draft: '', sent: 'warn', opened: 'warn', adjust: 'warn', accepted: 'warn', deposit: 'warn', late: 'warn', paid: 'ok', refused: '', expired: '' };
  // Règle de la Maison (DEC-2026-034) : acompte de 30 % au-delà de 500 € TTC si la première prestation est à 7 jours ou plus.
  function qtFirstDate(q) { var d = q.lines.map(function (l) { return l.date; }).filter(Boolean).sort(); return d[0] || ''; }
  function qtSuggest(q) {
    var R = (QT.d && QT.d.payRule) || { from: 50000, pct: 30, within: 7, today: new Date().toISOString().slice(0, 10) }, first = qtFirstDate(q);
    var lim = new Date(R.today + 'T12:00:00Z'); lim.setUTCDate(lim.getUTCDate() + R.within);
    return qtTotals(q.lines, q.disc || 0).ttc > R.from && first && first >= lim.toISOString().slice(0, 10) ? 'deposit' : 'full';
  }
  function qtAutoPay(q) {
    return q; // DEC-2026-037 : acompte au choix du gérant, plus de bascule automatique.
    q.pay.mode = qtSuggest(q); if (q.pay.mode === 'deposit') q.pay.pct = (QT.d && QT.d.payRule && QT.d.payRule.pct) || 30;
    var sel = document.getElementById('qe-paymode'), pct = document.getElementById('qe-paypct');
    if (sel) sel.value = q.pay.mode; if (pct && q.pay.mode === 'deposit') pct.value = q.pay.pct;
    return q;
  }
  function qtEur(c) { return money(c || 0); }
  function qtCents(v) { v = String(v == null ? '' : v).replace(/[\s €]/g, '').replace(',', '.'); return v === '' || isNaN(+v) ? null : Math.round(+v * 100); }
  function qtNum(c) { return c == null ? '' : String((c / 100).toFixed(2)).replace('.', ',').replace(/,00$/, ''); }
  function loadQuotes(open) {
    api('quotes').then(function (r) {
      if (!r.ok) { main().innerHTML = '<div class="fcpc-loading">' + esc(r.message || 'Devis indisponibles.') + '</div>'; return; }
      QT.d = r;
      if (open) return qtOpen(open);
      renderQuotes();
    });
  }
  function renderQuotes() {
    var R = QT.d, f = QTF.filter(function (x) { return x[0] === QT.f; })[0] || QTF[0];
    var items = R.items.filter(function (x) { return !f[2] || f[2].indexOf(x.status) >= 0; });
    var h = '<div class="fcpc-head"><div><h2>Devis</h2><div class="fcpc-sub">Pour les clients venus par téléphone, WhatsApp, e-mail ou recommandation. Le client reçoit « Votre proposition » : il la consulte sans compte, l’accepte et règle par carte ou virement ; ses réservations sont alors créées dans le planning.</div></div>' +
      '<div class="fcpc-nav">' + (R.canManage ? '<button class="fcpc-btn sm" data-qtset>Réglages et coordonnées bancaires</button>' : '') + '<label class="fcpc-btn sm" style="cursor:pointer">Importer un devis préparé<input type="file" data-qtimport accept=".json,application/json" style="position:absolute;opacity:0;width:1px;height:1px"></label><button class="fcpc-btn gold" data-qtnew>+ Nouveau devis</button></div></div>';
    if (QT.set) h += qtSettings();
    h += '<div class="fcpc-chips">' + QTF.map(function (x) { var n = R.items.filter(function (i) { return !x[2] || x[2].indexOf(i.status) >= 0; }).length; return '<button data-qtf="' + x[0] + '"' + (QT.f === x[0] ? ' class="on"' : '') + '>' + x[1] + ' · ' + n + '</button>'; }).join('') + '</div>';
    if (!items.length) { main().innerHTML = h + '<div class="fcpc-empty">' + (R.items.length ? 'Aucun devis dans cette catégorie.' : 'Aucun devis pour le moment. Créez le premier avec « + Nouveau devis ».') + '</div>'; return; }
    h += '<div class="fcpc-tablewrap"><table class="fcpc-table"><thead><tr><th>Client</th><th>Proposition</th><th>Origine</th><th>Montant TTC</th><th>Marge</th><th>Statut</th></tr></thead><tbody>' +
      items.map(function (x) {
        return '<tr class="click" data-qtopen="' + esc(x.id) + '"><td><b>' + esc(x.client) + '</b>' + (x.company ? '<br><small class="fcpc-note">' + esc(x.company) + '</small>' : '') + '</td>' +
          '<td>' + esc(x.heading) + '<br><small class="fcpc-note">' + esc(x.num) + (x.version > 1 ? ' · V' + x.version : '') + (x.first ? ' · ' + esc(shortDate(x.first)) : '') + '</small></td>' +
          '<td>' + esc(x.origin) + '</td><td>' + qtEur(x.total) + '</td><td>' + (x.margin == null ? '—' : '<span' + (x.margin < R.alert ? ' style="color:#8c2f2f"' : '') + '>' + String(x.margin).replace('.', ',') + ' %</span>') + '</td>' +
          '<td><span class="fcpc-pill ' + (QTPILL[x.status] || '') + '">' + esc(x.label) + '</span>' + (x.follow ? '<br><small class="fcpc-note">' + esc(x.follow) + '</small>' : '') + (x.status === 'sent' || x.status === 'opened' ? '<br><small class="fcpc-note">Valable jusqu’au ' + esc(shortDate(x.until)) + '</small>' : '') + (x.balance ? '<br><small class="fcpc-note"' + (x.status === 'late' ? ' style="color:#8c2f2f"' : '') + '>Solde ' + qtEur(x.balance.amount) + ' avant le ' + esc(shortDate(x.balance.due)) + '</small>' : '') + '</td></tr>';
      }).join('') + '</tbody></table></div>';
    main().innerHTML = h;
  }
  // Devis préparé hors de la Console (fichier .json) : ouvert comme brouillon, rien n'est enregistré ni envoyé avant relecture.
  function qtImport(txt) {
    var d; try { d = JSON.parse(txt); } catch (e) { d = null; }
    if (!d || d.type !== 'fcp-devis' || !d.quote || !Array.isArray(d.quote.lines)) { toast('Ce fichier n’est pas un devis préparé.'); return false; }
    var b = qtBlank(), q = d.quote, k; for (k in b) if (k !== 'client' && k !== 'pay' && q[k] != null) b[k] = q[k];
    Object.keys(b.client).forEach(function (x) { if (q.client && q.client[x] != null) b.client[x] = String(q.client[x]); });
    Object.keys(b.pay).forEach(function (x) { if (q.pay && q.pay[x] != null) b.pay[x] = q.pay[x]; });
    b.id = ''; b.lines = q.lines.map(function (l) { var o = {}; Object.keys(l).forEach(function (x) { if (x !== 'id') o[x] = l[x]; }); return o; });
    QT.cur = null; QT.sent = null; QT.edit = b; renderQuote(); toast('Devis importé : relisez-le, complétez le client, puis enregistrez.'); return true;
  }
  document.addEventListener('change', function (e) {
    var t = e.target; if (!t.hasAttribute || !t.hasAttribute('data-qtimport') || !t.files || !t.files[0]) return;
    var r = new FileReader(); r.onload = function () { qtImport(String(r.result)); }; r.readAsText(t.files[0]); t.value = '';
  });
  function qtSettings() {
    var s = QT.d.settings, f = function (k, l, ph) { return '<label class="fcpc-f"><span>' + l + '</span><input id="qs-' + k + '" value="' + esc(s[k] || '') + '" placeholder="' + esc(ph || '') + '"></label>'; };
    return '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin-bottom:16px"><h3 style="margin-top:0">Réglages des devis</h3><p class="fcpc-note">Coordonnées imprimées sur chaque proposition (PDF et page client) pour le règlement par virement. Elles ne sont visibles que du client qui reçoit sa proposition.</p>' +
      '<div class="fcpc-grid">' + f('holder', 'Titulaire du compte') + f('iban', 'IBAN', 'FR76 …') + f('bic', 'BIC', 'BNPAFRPP') + f('bank', 'Banque (facultatif)') + f('vat', 'N° de TVA intracommunautaire') + '</div>' +
      '<label class="fcpc-f"><span>Phrase d’accueil par défaut</span><textarea id="qs-intro" rows="2">' + esc(s.intro || '') + '</textarea></label>' +
      '<h3>Tarifs groupes (TTC, prix client)</h3><p class="fcpc-note">Repris dans les devis quand vous choisissez Sprinter, Minibus ou Autocar. Laissez vide ce que vous chiffrez au cas par cas. Le coût est calculé en retirant votre marge.</p>' +
      '<div class="fcpc-tablewrap"><table class="fcpc-table"><thead><tr><th>Prestation</th>' + ['p', 'm', 'a'].map(function (t) { return '<th>' + esc(QT.d.ranges[t]) + '</th>'; }).join('') + '</tr></thead><tbody>' +
      Object.keys(QT.d.groupRows).map(function (r) { return '<tr><td>' + esc(QT.d.groupRows[r]) + '</td>' + ['p', 'm', 'a'].map(function (t) { var v = (s.groups && s.groups[t] && s.groups[t][r]) || ''; return '<td><input id="qg-' + t + '-' + r + '" value="' + esc(v === '' ? '' : String(v).replace('.', ',')) + '" inputmode="decimal" placeholder="€" style="width:100px" aria-label="' + esc(QT.d.ranges[t] + ' · ' + QT.d.groupRows[r]) + '"></td>'; }).join('') + '</tr>'; }).join('') +
      '</tbody></table></div>' + f('group_margin', 'Marge sur les groupes (%)', '20') +
      '<div class="fcpc-acts"><button class="fcpc-btn pri" data-qtsetsave>Enregistrer</button><button class="fcpc-btn sm" data-qtset>Fermer</button></div></div>';
  }
  function qtBlank() {
    return { id: '', version: 1, client: { civ: '', first: '', last: '', phone: '', email: '', company: '', kind: 'private', locale: 'fr' }, origin: 'whatsapp', title: '', intro: (QT.d && QT.d.settings.intro) || '', pax: 1, bags: 0,
      lines: [qtLine('transfer')], validity: 7, pay: { mode: 'full', pct: 30, methods: ['card', 'transfer'], auto: true }, message: '', note: '' };
  }
  function qtLine(sub) { return { id: '', date: '', time: '', sub: sub, title: '', detail: '', range: sub === 'service' ? '' : 'e', from: '', to: '', hours: sub === 'hourly' ? 3 : 0, qty: 1, price: null, cost: null, vat: QT.d ? QT.d.subs[sub].vat : 10, fleet: sub === 'service' ? [] : [{ range: 'e', qty: 1, price: null, cost: null }] }; }
  // Véhicules d'une ligne de transport (ancien format : une gamme × nombre).
  function qtFleet(l) { if (l.sub === 'service') return []; if (l.fleet && l.fleet.length) return l.fleet; return [{ range: l.range || '', qty: l.qty || 1, price: l.price, cost: l.cost }]; }
  function qtLineTotal(l) { if (l.sub === 'service') return l.price || 0; return qtFleet(l).reduce(function (s, f) { return s + (f.price || 0) * Math.max(1, +f.qty || 1); }, 0); }
  function qtLineCost(l) { if (l.sub === 'service') return l.cost; var fl = qtFleet(l), c = 0; for (var i = 0; i < fl.length; i++) { if (fl[i].cost == null) return null; c += fl[i].cost * Math.max(1, +fl[i].qty || 1); } return c; }
  function qtDisc(v) { v = +String(v == null ? '' : v).replace(',', '.').replace('%', ''); return isNaN(v) ? 0 : Math.max(0, Math.min(90, Math.round(v * 10) / 10)); }
  function qtLineNet(l, g) { return Math.round(qtLineTotal(l) * (1 - (l.disc || 0) / 100) * (1 - (g || 0) / 100)); }
  function qtPreset(k) { return ((QT.d && QT.d.catalog) || []).filter(function (c) { return c.k === k; })[0] || null; }
  // Tarif de la grille : prix et coût de chaque gamme (par heure pour la mise à disposition à l'heure).
  function qtApplyPreset(l, only) {
    var c = qtPreset(l.preset); if (!c) return;
    var mult = c.perHour ? Math.max(1, +l.hours || c.hours || 1) : 1, cents = function (v) { return v == null ? null : Math.round(v * mult * 100); };
    if (l.sub === 'service') { l.price = cents(c.prices['']); if (c.costs[''] != null) l.cost = cents(c.costs['']); return; }
    qtFleet(l).forEach(function (f, j) { if (only != null && j !== only) return; f.price = cents(c.prices[f.range]); f.cost = cents(c.costs[f.range]); });
  }
  function qtFleetLabel(l) { var fl = qtFleet(l); return fl.map(function (f) { var r = QT.d.ranges[f.range] || ''; return (f.qty > 1 || fl.length > 1) ? f.qty + ' × ' + (r || 'véhicule') : r; }).filter(Boolean).join(' + '); }
  function qtOpen(id) {
    main().innerHTML = '<div class="fcpc-loading">Ouverture du devis…</div>';
    api('quotes/one?id=' + encodeURIComponent(id)).then(function (r) { if (!r.ok) { toast(r.message || 'Devis introuvable.'); return renderQuotes(); } QT.cur = r; QT.edit = r.summary.status === 'draft' ? JSON.parse(JSON.stringify(r.quote)) : null; QT.sent = null; renderQuote(); });
  }
  function qtSel(id, opts, val) { return '<select id="' + id + '">' + Object.keys(opts).map(function (k) { return '<option value="' + esc(k) + '"' + (String(val) === k ? ' selected' : '') + '>' + esc(opts[k]) + '</option>'; }).join('') + '</select>'; }
  function qtIn(id, label, val, attrs) { return '<label class="fcpc-f"><span>' + label + '</span><input id="' + id + '" value="' + esc(val == null ? '' : val) + '"' + (attrs || '') + '></label>'; }
  function qtTotals(lines, gdisc) {
    var t = { ttc: 0, ht: 0, rates: {}, cost: 0, costed: 0, cp: 0 };
    var g0 = 0; lines.forEach(function (l) { g0 += qtLineTotal(l); }); t.gross = g0;
    lines.forEach(function (l) { var p = qtLineNet(l, gdisc), lc = qtLineCost(l), r = +l.vat || 0, h = Math.round(p * 100 / (100 + r)); t.ttc += p; t.ht += h; t.rates[r] = (t.rates[r] || 0) + p - h; if (lc != null) { t.cost += lc; t.cp += p; t.costed++; } });
    t.margin = t.costed && t.cp ? Math.round((t.cp - t.cost) * 1000 / t.cp) / 10 : null; return t;
  }
  function qtTotalsHtml(q) {
    var t = qtTotals(q.lines, q.disc || 0), due = q.pay.mode === 'deposit' ? Math.round(t.ttc * q.pay.pct / 100 / 100) * 100 : t.ttc, alert = QT.d.alert;
    return '<div class="fcpc-ckpi">' + (t.gross > t.ttc ? '<div><b>' + qtEur(t.gross) + '</b><span>Prix de référence</span></div><div><b>− ' + qtEur(t.gross - t.ttc) + '</b><span>Remises</span></div>' : '') + '<div><b>' + qtEur(t.ht) + '</b><span>Total HT</span></div>' + Object.keys(t.rates).map(function (r) { return '<div><b>' + qtEur(t.rates[r]) + '</b><span>TVA ' + r + ' %</span></div>'; }).join('') +
      '<div><b>' + qtEur(t.ttc) + '</b><span>Total TTC</span></div><div><b' + (t.margin != null && t.margin < alert ? ' style="color:#8c2f2f"' : t.margin != null ? ' style="color:#1F5A33"' : '') + '>' + (t.margin == null ? '—' : String(t.margin).replace('.', ',') + ' %') + '</b><span>Marge estimée' + (t.costed && t.costed < q.lines.length ? ' (' + t.costed + ' ligne' + (t.costed > 1 ? 's' : '') + ' chiffrée' + (t.costed > 1 ? 's' : '') + ')' : '') + '</span></div>' +
      (due !== t.ttc ? '<div><b>' + qtEur(due) + '</b><span>Acompte à l’acceptation</span></div>' : '') + '</div>' +
      (t.margin != null && t.margin < alert ? '<p class="fcpc-note" style="color:#8c2f2f">Marge sous votre seuil d’alerte (' + alert + ' %). Vérifiez les prix ou les coûts avant l’envoi.</p>' : '') +
      (t.margin == null ? '<p class="fcpc-note">Indiquez le coût (chauffeur, partenaire) de chaque ligne pour suivre la marge. Le client ne le voit jamais.</p>' : '');
  }
  // Lit le formulaire du devis en cours d'édition.
  function qtRead() {
    var q = QT.edit, v = function (id) { var e = document.getElementById(id); return e ? e.value : ''; };
    if (!q || !document.getElementById('qe-first')) return q;
    q.client = { civ: v('qe-civ'), first: v('qe-first'), last: v('qe-last'), phone: v('qe-phone'), email: v('qe-email'), company: v('qe-company'), kind: v('qe-kind'), locale: v('qe-locale') === 'en' ? 'en' : 'fr' };
    q.origin = v('qe-origin'); q.title = v('qe-title'); q.intro = v('qe-intro'); q.pax = +v('qe-pax') || 1; q.bags = +v('qe-bags') || 0;
    q.validity = +v('qe-validity') || 7; q.disc = qtDisc(v('qe-disc')); q.message = v('qe-message'); q.note = v('qe-note');
    q.pay = { mode: v('qe-paymode'), pct: +v('qe-paypct') || 30, methods: ['card', 'transfer'].filter(function (m) { var c = document.getElementById('qe-m-' + m); return c && c.checked; }), auto: !(q.pay && q.pay.auto === false) };
    q.lines = q.lines.map(function (l, i) {
      var g = function (k) { return v('ql-' + i + '-' + k); };
      return { id: l.id, preset: g('preset'), disc: qtDisc(g('disc')), date: g('date'), time: g('time'), sub: g('sub'), title: g('title'), detail: g('detail'), range: g('range'), from: g('from'), to: g('to'), hours: +String(g('hours') || 0).replace(',', '.') || 0, fleet: (g('sub') === 'service' ? [] : qtFleet(l)).map(function (f, j) { var h = function (k) { return v('ql-' + i + '-f' + j + '-' + k); }; return { range: h('range'), qty: Math.max(1, Math.min(50, parseInt(h('qty'), 10) || 1)), price: qtCents(h('price')), cost: qtCents(h('cost')) }; }), price: qtCents(g('price')), cost: qtCents(g('cost')), vat: +g('vat') };
    });
    return q;
  }
  function qtLineHtml(l, i) {
    var D = QT.d, subs = {}, ranges = { '': '—' }, p = function (k) { return 'ql-' + i + '-' + k; };
    Object.keys(D.subs).forEach(function (k) { subs[k] = D.subs[k].label; }); Object.keys(D.ranges).forEach(function (k) { ranges[k] = D.ranges[k]; });
    var transport = l.sub !== 'service';
    return '<div style="background:#fff;border:1px solid #E7E1D4;padding:14px;margin-bottom:10px"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px"><b>Ligne ' + (i + 1) + '</b><button class="fcpc-btn sm" data-qtdel="' + i + '" aria-label="Retirer la ligne ' + (i + 1) + '">Retirer</button></div>' +
      '<div class="fcpc-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">' + '<label class="fcpc-f"><span>Type</span>' + qtSel(p('sub'), subs, l.sub) + '</label>' + qtPresetSel(l, p('preset')) + qtIn(p('date'), 'Date', l.date, ' type="date"') + qtIn(p('time'), 'Heure', l.time, ' type="time"') +
      '<input type="hidden" id="' + p('range') + '" value="">' +
      (transport ? '' : qtIn(p('price'), 'Prix TTC (€)', qtNum(l.price), ' inputmode="decimal" data-qtcalc') + qtIn(p('cost'), 'Coût (€, interne)', qtNum(l.cost), ' inputmode="decimal" data-qtcalc')) +
      '<label class="fcpc-f"><span>TVA</span>' + qtSel(p('vat'), { 10: '10 % (transport)', 20: '20 % (service)', 0: '0 %' }, l.vat) + '</label>' + qtIn(p('disc'), 'Remise (%)', l.disc || '', ' inputmode="decimal" placeholder="0" data-qtcalc') + '</div>' +
      (transport ? qtFleetHtml(l, i, ranges) : '') +
      '<div class="fcpc-grid2">' + qtIn(p('title'), 'Prestation (vue par le client)', l.title, ' placeholder="' + (transport ? 'Accueil à Roissy-CDG et transfert vers l’hôtel' : 'Greeter en zone sous douane, 2 personnes') + '"') + qtIn(p('detail'), 'Détail', l.detail, ' placeholder="' + (transport ? 'Vol AF 0083 · suivi du vol inclus' : 'Service assuré par notre partenaire aéroportuaire') + '"') + '</div>' +
      (transport ? '<div class="fcpc-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">' + qtIn(p('from'), 'Prise en charge', l.from) + qtIn(p('to'), 'Destination', l.to) + (l.sub === 'hourly' ? qtIn(p('hours'), 'Durée (heures)', l.hours, ' inputmode="decimal"') : '<input type="hidden" id="' + p('hours') + '" value="0">') + '</div>'
        : '<input type="hidden" id="' + p('from') + '" value=""><input type="hidden" id="' + p('to') + '" value=""><input type="hidden" id="' + p('hours') + '" value="0">') + '</div>';
  }
  function qtPresetSel(l, id) {
    var opts = ((QT.d && QT.d.catalog) || []).filter(function (c) { return c.sub === l.sub; });
    if (!opts.length) return '<input type="hidden" id="' + id + '" value="">';
    return '<label class="fcpc-f" style="grid-column:span 2"><span>Tarif de la grille</span><select id="' + id + '"><option value="">Prix libre</option>' + opts.map(function (c) { return '<option value="' + esc(c.k) + '"' + (l.preset === c.k ? ' selected' : '') + '>' + esc(c.label) + '</option>'; }).join('') + '</select></label>';
  }
  function qtFleetHtml(l, i, ranges) {
    var fl = qtFleet(l); delete ranges[''];
    return '<div style="margin:10px 0 4px"><div class="fcpc-note" style="margin-bottom:6px">Véhicules : combinez les gammes (ex. 2 Van + 1 Business). Prix et coût par véhicule.</div>' +
      fl.map(function (f, j) { var q = function (k) { return 'ql-' + i + '-f' + j + '-' + k; };
        return '<div style="display:grid;grid-template-columns:repeat(4,minmax(110px,1fr)) 90px;gap:10px;align-items:end;margin-bottom:6px">' +
          '<label class="fcpc-f"><span>Gamme</span>' + qtSel(q('range'), ranges, f.range || 'e') + '</label>' + qtIn(q('qty'), 'Nombre', f.qty || 1, ' type="number" min="1" max="50" data-qtcalc') +
          qtIn(q('price'), 'Prix TTC / véhicule (€)', qtNum(f.price), ' inputmode="decimal" data-qtcalc') + qtIn(q('cost'), 'Coût / véhicule (€)', qtNum(f.cost), ' inputmode="decimal" data-qtcalc') +
          (fl.length > 1 ? '<button class="fcpc-btn sm" data-qtfdel="' + i + '|' + j + '" aria-label="Retirer cette gamme">Retirer</button>' : '<span></span>') + '</div>'; }).join('') +
      (l.preset && fl.some(function (f) { return f.price == null; }) ? '<p class="fcpc-note" style="color:#8a5a00;margin:4px 0">Pas de tarif de grille pour une des gammes : saisissez le prix' + (fl.some(function (f) { return ['p', 'm', 'a'].indexOf(f.range) >= 0 && f.price == null; }) ? ', ou complétez la grille groupes dans les Réglages des devis' : '') + '.</p>' : '') +
      '<button class="fcpc-btn sm" data-qtfadd="' + i + '">+ Ajouter une gamme</button></div>';
  }
  function renderQuote() {
    var r = QT.cur, s = r ? r.summary : null, q = QT.edit || (r && r.quote);
    var h = '<p><button class="fcpc-btn sm" data-qtback>← Tous les devis</button></p>';
    h += '<div class="fcpc-head"><div><div class="fcpc-sub" style="text-transform:uppercase;letter-spacing:.12em;font-size:11px">' + (s ? esc(s.num) + ' · Version ' + s.version + ' · ' + esc(s.label) : 'Nouveau devis') + '</div><h2>' + esc(s ? s.heading : 'Nouvelle proposition') + '</h2></div>' +
      (s ? '<div class="fcpc-nav"><button class="fcpc-btn sm" data-qtact="duplicate">Dupliquer</button>' + (['draft', 'accepted', 'paid', 'deposit', 'late'].indexOf(s.status) < 0 ? '<button class="fcpc-btn sm" data-qtact="version">Nouvelle version</button>' : '') + '<a class="fcpc-btn sm" href="' + esc(r.link) + '" target="_blank" rel="noopener">Voir comme le client</a><a class="fcpc-btn sm" href="' + esc(r.pdf) + '" target="_blank" rel="noopener">PDF</a></div>' : '') + '</div>';
    if (QT.sent) {
      h += '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin-bottom:16px;border-left:3px solid #C6A15B"><h3 style="margin-top:0">' + (QT.sent.balance ? 'Rappel du solde' : 'Proposition envoyée') + '</h3><p class="fcpc-note">' + (QT.sent.mailed ? 'L’e-mail est parti au client. ' : '') + 'Envoyez maintenant le message WhatsApp depuis votre téléphone ou WhatsApp Web :</p>' +
        '<div class="fcpc-acts"><a class="fcpc-btn gold" href="' + esc(QT.sent.wa) + '" target="_blank" rel="noopener">Ouvrir WhatsApp</a><button class="fcpc-btn" data-copy="' + esc(QT.sent.text) + '" data-copied="Message copié.">Copier le message</button><button class="fcpc-btn" data-copy="' + esc(QT.sent.url) + '" data-copied="Lien copié.">Copier le lien</button></div></div>';
    }
    if (QT.edit) {
      var c = q.client;
      h += '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin-bottom:14px"><h3 style="margin-top:0">Client</h3><div class="fcpc-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">' +
        '<label class="fcpc-f"><span>Civilité</span>' + qtSel('qe-civ', { '': '—', 'Mme': 'Madame', 'M.': 'Monsieur' }, c.civ) + '</label>' + qtIn('qe-first', 'Prénom', c.first) + qtIn('qe-last', 'Nom', c.last) +
        qtIn('qe-phone', 'Téléphone', c.phone, ' type="tel"') + qtIn('qe-email', 'E-mail', c.email, ' type="email"') + qtIn('qe-company', 'Société (facultatif)', c.company) +
        '<label class="fcpc-f"><span>Univers</span>' + qtSel('qe-kind', { private: 'Private', corporate: 'Corporate' }, c.kind) + '</label><label class="fcpc-f"><span>Langue du client</span>' + qtSel('qe-locale', { fr: 'Français', en: 'English' }, c.locale === 'en' ? 'en' : 'fr') + '</label><label class="fcpc-f"><span>Origine de la demande</span>' + qtSel('qe-origin', QT.d.origins, q.origin) + '</label></div></div>';
      h += '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin-bottom:14px"><h3 style="margin-top:0">Séjour</h3><div class="fcpc-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">' + qtIn('qe-title', 'Titre vu par le client', q.title, ' placeholder="Séjour à Paris, du 12 au 15 mars (sinon déduit des dates)"') + qtIn('qe-pax', 'Voyageurs', q.pax, ' type="number" min="1"') + qtIn('qe-bags', 'Bagages', q.bags, ' type="number" min="0"') + '</div>' +
        '<label class="fcpc-f"><span>Phrase d’accueil</span><textarea id="qe-intro" rows="2">' + esc(q.intro) + '</textarea></label></div>';
      h += '<h3>Prestations</h3>' + q.lines.map(qtLineHtml).join('') +
        '<div class="fcpc-acts" style="margin:4px 0 16px">' + Object.keys(QT.d.subs).map(function (k) { return '<button class="fcpc-btn sm" data-qtadd="' + k + '">+ ' + esc(QT.d.subs[k].label) + '</button>'; }).join('') + '</div>';
      h += '<div id="qt-totals">' + qtTotalsHtml(q) + '</div>';
      h += '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin:14px 0"><h3 style="margin-top:0">Validité et règlement</h3><div class="fcpc-grid" style="grid-template-columns:repeat(auto-fill,minmax(160px,1fr))">' + qtIn('qe-validity', 'Validité (jours)', q.validity, ' type="number" min="1" max="90"') +
        '<label class="fcpc-f"><span>Règlement à l’acceptation</span>' + qtSel('qe-paymode', { full: 'Intégral', deposit: 'Acompte' }, (qtAutoPay(q), q.pay.mode)) + '<small class="fcpc-note" id="qt-payauto">' + 'À votre appréciation. Repère : acompte de 30 % pour un dossier important réservé longtemps à l’avance ; à moins de 7 jours, le client règle tout.' + '</small></label>' + qtIn('qe-paypct', 'Acompte (%)', q.pay.pct, ' type="number" min="10" max="90"') + qtIn('qe-disc', 'Remise sur l’ensemble (%)', q.disc || '', ' inputmode="decimal" placeholder="0" data-qtcalc') + '</div>' + (QT.d.maxDisc < 90 ? '<p class="fcpc-note">Remises jusqu’à ' + QT.d.maxDisc + ' % ; au-delà, le gérant les accorde.</p>' : '') +
        '<p class="fcpc-note" style="margin:8px 0 4px">Moyens proposés au client</p><label class="fcpc-chk"><input type="checkbox" id="qe-m-card"' + (q.pay.methods.indexOf('card') >= 0 ? ' checked' : '') + '> Carte, Apple Pay, Google Pay</label> <label class="fcpc-chk"><input type="checkbox" id="qe-m-transfer"' + (q.pay.methods.indexOf('transfer') >= 0 ? ' checked' : '') + '> Virement' + (QT.d.settings.iban ? '' : ' <span style="color:#8c2f2f">(IBAN à renseigner dans les réglages)</span>') + '</label>' +
        '<label class="fcpc-f"><span>Message d’envoi (WhatsApp et e-mail)</span><textarea id="qe-message" rows="2" placeholder="Voici la proposition que nous avons préparée pour vous. Vous pouvez la consulter, l’accepter ou nous demander un ajustement depuis ce lien.">' + esc(q.message) + '</textarea></label>' +
        '<label class="fcpc-f"><span>Note interne (jamais vue par le client)</span><textarea id="qe-note" rows="2">' + esc(q.note) + '</textarea></label></div>';
      h += '<div class="fcpc-acts"><button class="fcpc-btn" data-qtsave>Enregistrer le brouillon</button>' + (s ? '<button class="fcpc-btn" data-qtact="delete">Supprimer le brouillon</button>' : '') +
        '<label class="fcpc-chk"><input type="checkbox" id="qe-mail" checked> Envoyer aussi par e-mail</label><button class="fcpc-btn gold" data-qtsend>Envoyer la proposition</button></div>';
      main().innerHTML = h; return;
    }
    // Proposition envoyée : lecture, suivi et actions.
    var t = r.totals, a = q.accepted || {}, b = q.client;
    h += '<div class="fcpc-grid2"><div style="background:#fff;border:1px solid #E7E1D4;padding:16px"><h3 style="margin-top:0">Client</h3><p style="margin:0"><b>' + esc((b.civ ? b.civ + ' ' : '') + b.first + ' ' + b.last) + '</b>' + (b.company ? ' · ' + esc(b.company) : '') + '<br>' + esc(b.phone || '') + (b.email ? ' · ' + esc(b.email) : '') + '</p><p class="fcpc-note">Origine : ' + esc(s.origin) + ' · ' + q.pax + ' voyageur' + (q.pax > 1 ? 's' : '') + '</p></div>' +
      '<div style="background:#fff;border:1px solid #E7E1D4;padding:16px"><h3 style="margin-top:0">Suivi</h3><p style="margin:0"><span class="fcpc-pill ' + (QTPILL[s.status] || '') + '">' + esc(s.label) + '</span></p>' +
      (q.issued ? '<p class="fcpc-note">Envoyée le ' + esc(q.issued.date.split('-').reverse().join('/')) + ' · valable jusqu’au ' + esc(q.issued.until.split('-').reverse().join('/')) + (q.opens ? ' · ouverte ' + q.opens + ' fois' : ' · pas encore ouverte') + '</p>' : '') +
      (s.follow ? '<p class="fcpc-note" style="color:#8a5a00">' + esc(s.follow) + ' : <a href="' + esc('https://wa.me/' + waDigits(b.phone)) + '" target="_blank" rel="noopener">écrire au client</a></p>' : '') +
      (q.adjust ? '<p style="margin:8px 0 0"><b>Ajustement demandé :</b> « ' + esc(q.adjust.text) + ' »</p><p class="fcpc-note">Préparez une « Nouvelle version », puis envoyez-la.</p>' : '') +
      (a.at ? '<p class="fcpc-note">Acceptée le ' + esc(a.at.slice(0, 10).split('-').reverse().join('/')) + ' · ' + (a.method === 'transfer' ? 'virement' : a.method === 'card' ? 'carte' : 'Maison') + ' · ' + qtEur(a.amount) + '</p>' : '') +
      (q.refs && q.refs.length ? '<p class="fcpc-note">Réservations : ' + q.refs.map(function (x) { return '<code>' + esc(x) + '</code>'; }).join(', ') + '</p>' : '') + '</div></div>';
    h += '<div class="fcpc-tablewrap" style="margin-top:14px"><table class="fcpc-table"><thead><tr><th>Date</th><th>Prestation</th><th>Gamme</th><th>Prix TTC</th><th>Coût</th></tr></thead><tbody>' +
      q.lines.map(function (l) { return '<tr><td>' + (l.date ? esc(shortDate(l.date)) + (l.time ? ' · ' + esc(l.time) : '') : '—') + '</td><td><b>' + esc(l.title) + '</b>' + (l.detail ? '<br><small class="fcpc-note">' + esc(l.detail) + '</small>' : '') + '</td><td>' + esc(qtFleetLabel(l) || '—') + '</td><td>' + qtEur(qtLineNet(l, 0)) + (l.disc ? '<br><small class="fcpc-note">remise ' + String(l.disc).replace('.', ',') + ' % · au lieu de ' + qtEur(qtLineTotal(l)) + '</small>' : '') + (qtFleet(l).reduce(function (s, f) { return s + (+f.qty || 1); }, 0) > 1 ? '<br><small class="fcpc-note">' + qtFleet(l).map(function (f) { return esc(QT.d.ranges[f.range] || 'Véhicule') + ' ' + qtEur(f.price); }).join(' · ') + ' / véhicule</small>' : '') + '</td><td>' + (qtLineCost(l) == null ? '—' : qtEur(qtLineCost(l))) + '</td></tr>'; }).join('') +
      '</tbody></table></div>' + qtTotalsHtml(q);
    // Règlement : acompte, solde et suivi du solde.
    var P = q.pay || {}, B = QT.cur.balance;
    h += '<p class="fcpc-note" style="margin-top:10px">Règlement : ' + (P.mode === 'deposit' ? 'acompte de ' + (P.pct || 30) + ' % à l’acceptation (' + qtEur(QT.cur.due) + ')' + (QT.cur.due < t.ttc ? ', solde de ' + qtEur(t.ttc - QT.cur.due) + ' 3 jours avant (7 pour un séjour ou un groupe)' : '') : 'intégral à l’acceptation') + '' + '</p>';
    if (B) {
      var late = s.status === 'late', sent = B.sent || {};
      h += '<div style="background:#fff;border:1px solid #E7E1D4;padding:18px;margin-top:14px;border-left:3px solid ' + (B.paid ? '#1F5A33' : late ? '#8c2f2f' : '#C6A15B') + '"><h3 style="margin-top:0">Solde</h3>' +
        (B.paid ? '<p style="margin:0"><b>Réglé</b> · ' + qtEur(B.paid.amount) + ' le ' + esc(B.paid.at.slice(0, 10).split('-').reverse().join('/')) + ' · ' + esc({ card: 'carte', transfer: 'virement', revolut: 'Revolut', other: 'autre' }[B.paid.via] || B.paid.via) + '</p>' :
          '<p style="margin:0"><b>' + qtEur(B.amount) + '</b> à régler avant le <b>' + esc(B.due.split('-').reverse().join('/')) + '</b>' + (late ? ' · <span style="color:#8c2f2f">échéance dépassée : appelez le client</span>' : '') + '</p>' +
          '<p class="fcpc-note">Rappels : ' + [['soon', 'avant l’échéance'], ['due', 'à l’échéance'], ['late', 'alerte Maison'], ['manual', 'envoyé par vous']].filter(function (x) { return sent[x[0]]; }).map(function (x) { return x[1] + ' le ' + esc(sent[x[0]].slice(0, 10).split('-').reverse().join('/')); }).join(' · ') + ([].concat(Object.keys(sent)).length ? '' : 'aucun pour le moment. Le premier part automatiquement 2 jours avant l’échéance.') +
          (B.transfer_at ? '<br>Le client a choisi le virement (référence ' + esc(B.ref) + ').' : '') + '</p>' +
          '<div class="fcpc-acts" style="align-items:flex-end"><button class="fcpc-btn gold" data-qtact="balance_remind">Envoyer le rappel du solde</button>' +
          '<label class="fcpc-f" style="max-width:150px"><span>Montant reçu (€)</span><input id="qt-brecv" value="' + esc(qtNum(B.amount)) + '" inputmode="decimal"></label>' +
          '<label class="fcpc-f" style="max-width:150px"><span>Reçu par</span>' + qtSel('qt-bvia', { transfer: 'Virement', revolut: 'Revolut', other: 'Autre' }, 'transfer') + '</label><button class="fcpc-btn" data-qtact="balance_received">Solde reçu</button></div>' +
          '<div class="fcpc-acts" style="align-items:flex-end"><label class="fcpc-f" style="flex:1;min-width:240px"><span>Lien de paiement externe (Revolut), facultatif</span><input id="qt-blink" value="' + esc(B.link || '') + '" placeholder="https://… · vide = carte via Stripe"></label><button class="fcpc-btn sm" data-qtact="balance_link">Enregistrer le lien</button></div>' +
          '<p class="fcpc-note">Le client règle lui-même depuis sa proposition : carte (Stripe, ou votre lien Revolut s’il est enregistré) ou virement. Un paiement Stripe est enregistré automatiquement ; un virement ou un paiement Revolut, avec « Solde reçu ».</p>') + '</div>';
    }
    var acts = [];
    if (['sent', 'opened', 'expired', 'adjust'].indexOf(s.status) >= 0) acts.push('<button class="fcpc-btn" data-qtact="resend">' + (s.status === 'expired' ? 'Renvoyer (nouvelle validité)' : 'Renvoyer le lien') + '</button>');
    if (s.status === 'accepted' && a.method === 'transfer') acts.push('<label class="fcpc-f" style="max-width:180px"><span>Montant reçu (€)</span><input id="qt-recv" value="' + esc(qtNum(a.amount)) + '" inputmode="decimal"></label><button class="fcpc-btn gold" data-qtact="transfer">Virement reçu</button>');
    if (QT.d.canManage && ['sent', 'opened', 'adjust', 'accepted', 'expired'].indexOf(s.status) >= 0) acts.push('<button class="fcpc-btn" data-qtact="confirm">Confirmer sans attendre le règlement</button>');
    if (['sent', 'opened', 'adjust', 'expired'].indexOf(s.status) >= 0) acts.push('<button class="fcpc-btn" data-qtact="refuse">Classer sans suite</button>');
    if (s.status === 'refused') acts.push('<button class="fcpc-btn" data-qtact="reopen">Rouvrir</button>');
    if (acts.length) h += '<div class="fcpc-acts" style="align-items:flex-end;margin-top:16px">' + acts.join('') + '</div>';
    if (s.status === 'accepted' && a.method === 'transfer') h += '<p class="fcpc-note">Le client a accepté et réglera par virement (référence ' + esc(s.num) + '). À réception des fonds, cliquez « Virement reçu » : ses réservations sont créées et confirmées dans le planning.</p>';
    if (q.events && q.events.length) h += '<h3>Historique</h3><div class="fcpc-note">' + q.events.slice().reverse().map(function (e) { return '<div>' + esc(e.at.slice(0, 16).replace('T', ' ')) + ' · ' + esc(e.what) + (e.by && e.by !== 'client' ? ' · ' + esc(e.by) : '') + '</div>'; }).join('') + '</div>';
    main().innerHTML = h;
  }
  function qtSave(then) {
    var q = qtRead();
    return api('quotes', q).then(function (r) {
      if (!r.ok) { toast(r.message || 'Enregistrement impossible.'); return null; }
      QT.cur = r; QT.edit = JSON.parse(JSON.stringify(r.quote)); if (then) return then(r);
      toast('Brouillon enregistré.'); renderQuote(); return r;
    });
  }
  function qtAct(action, extra) {
    var body = Object.assign({ id: QT.cur.quote.id, action: action }, extra || {});
    return api('quotes/act', body).then(function (r) {
      if (!r.ok) { toast(r.message || 'Action impossible.'); return null; }
      if (r.deleted) { toast('Brouillon supprimé.'); QT.cur = null; return loadQuotes(); }
      QT.cur = r; QT.edit = r.summary.status === 'draft' ? JSON.parse(JSON.stringify(r.quote)) : null;
      QT.sent = r.wa ? { wa: r.wa, text: r.text, url: r.url, mailed: r.mailed } : null;
      renderQuote(); api('quotes').then(function (x) { if (x.ok) QT.d = x; }); return r;
    });
  }
  function qtClick(t) {
    var a;
    if ((a = t.getAttribute('data-qtf'))) { QT.f = a; renderQuotes(); return true; }
    if (t.hasAttribute('data-qtset')) { QT.set = !QT.set; renderQuotes(); return true; }
    if (t.hasAttribute('data-qtsetsave')) {
      var b = {}; ['holder', 'iban', 'bic', 'bank', 'vat', 'intro', 'group_margin'].forEach(function (k) { b[k] = (document.getElementById('qs-' + k) || {}).value || ''; });
      b.groups = {}; ['p', 'm', 'a'].forEach(function (g) { b.groups[g] = {}; Object.keys(QT.d.groupRows).forEach(function (r) { b.groups[g][r] = (document.getElementById('qg-' + g + '-' + r) || {}).value || ''; }); }); t.disabled = true;
      api('quotes/settings', b).then(function (r) { t.disabled = false; if (!r.ok) return toast(r.message || 'Enregistrement impossible.'); QT.d.settings = r.settings; QT.set = false; loadQuotes(); toast(b.iban && !r.settings.iban ? 'IBAN illisible : vérifiez-le.' : 'Réglages enregistrés.'); });
      return true;
    }
    if (t.hasAttribute('data-qtnew')) { QT.cur = null; QT.sent = null; QT.edit = qtBlank(); renderQuote(); return true; }
    if ((a = t.getAttribute('data-qtopen'))) { qtOpen(a); return true; }
    if (t.hasAttribute('data-qtback')) { QT.cur = null; QT.edit = null; QT.sent = null; loadQuotes(); return true; }
    if ((a = t.getAttribute('data-qtadd'))) { qtRead(); QT.edit.lines.push(qtLine(a)); renderQuote(); return true; }
    if ((a = t.getAttribute('data-qtdel'))) { qtRead(); QT.edit.lines.splice(+a, 1); renderQuote(); return true; }
    if ((a = t.getAttribute('data-qtfadd'))) { qtRead(); var ln = QT.edit.lines[+a]; ln.fleet = qtFleet(ln).concat([{ range: 'v', qty: 1, price: null, cost: null }]); renderQuote(); return true; }
    if ((a = t.getAttribute('data-qtfdel'))) { qtRead(); var pr = a.split('|'); QT.edit.lines[+pr[0]].fleet.splice(+pr[1], 1); renderQuote(); return true; }
    if (t.hasAttribute('data-qtsave')) { t.disabled = true; qtSave().then(function () { t.disabled = false; }); return true; }
    if (t.hasAttribute('data-qtsend')) {
      var mail = (document.getElementById('qe-mail') || {}).checked; t.disabled = true;
      qtSave(function () { return qtAct('send', { mail: !!mail }); }).then(function (r) { t.disabled = false; if (r && r.summary && r.summary.status !== 'draft') toast('Proposition envoyée.'); });
      return true;
    }
    if ((a = t.getAttribute('data-qtact'))) {
      if (a === 'delete' && !confirm('Supprimer ce brouillon ?')) return true;
      if (a === 'refuse') { var why = prompt('Motif (facultatif) : prix, dates, autre prestataire…', ''); if (why === null) return true; t.disabled = true; qtAct('refuse', { reason: why }); return true; }
      if (a === 'confirm' && !confirm('Confirmer sans attendre le règlement ? Les réservations sont créées tout de suite dans le planning (compte réglé en fin de mois, client de confiance).')) return true;
      if (a === 'transfer' && !confirm('Confirmer la réception du virement ? Les réservations sont créées et confirmées.')) return true;
      if (a === 'balance_received' && !confirm('Confirmer la réception du solde ? Le séjour passe en « réglé » et le client reçoit un e-mail de remerciement.')) return true;
      t.disabled = true;
      var ex = a === 'transfer' ? { amount: (document.getElementById('qt-recv') || {}).value || '' } : a === 'resend' ? { mail: true } : a === 'balance_received' ? { amount: (document.getElementById('qt-brecv') || {}).value || '', via: (document.getElementById('qt-bvia') || {}).value || 'transfer' } : a === 'balance_link' ? { url: (document.getElementById('qt-blink') || {}).value || '' } : null;
      qtAct(a === 'resend' ? 'send' : a, ex).then(function (r) {
        t.disabled = false;
        if (r && a === 'balance_remind') { if (QT.sent) { QT.sent.balance = true; renderQuote(); } toast(r.mailed ? 'E-mail envoyé. Envoyez aussi le message WhatsApp.' : 'Envoyez le message WhatsApp au client.'); }
        if (r && a === 'balance_received') toast('Solde enregistré : séjour réglé.');
        if (r && a === 'balance_link') toast('Lien enregistré.');
        if (r && a === 'duplicate') toast('Copie créée : complétez-la puis envoyez-la.');
        if (r && a === 'version') toast('Nouvelle version prête à modifier.');
        if (r && (a === 'transfer' || a === 'confirm')) toast('Réservations créées dans le planning.');
      });
      return true;
    }
    return false;
  }
  root.addEventListener('input', function (e) {
    if (S.tab !== 'devis' || !QT.edit || !e.target.hasAttribute || !e.target.hasAttribute('data-qtcalc')) return;
    var box = document.getElementById('qt-totals'); if (box) box.innerHTML = qtTotalsHtml(qtAutoPay(qtRead()));
  });
  root.addEventListener('change', function (e) {
    if (S.tab !== 'devis' || !QT.edit || !e.target.id) return;
    var pm = /^ql-(\d+)-preset$/.exec(e.target.id);
    if (pm) { qtRead(); var pl = QT.edit.lines[+pm[1]], pc = qtPreset(pl.preset); if (pc) { if (!pl.title) pl.title = pc.title; if (pl.sub === 'hourly' || pl.sub === 'tour' || pl.sub === 'excursion') pl.hours = pc.perHour ? (pl.hours || pc.hours) : pc.hours; if (pl.sub === 'service') pl.vat = 20; qtApplyPreset(pl); } renderQuote(); return; }
    var fm = /^ql-(\d+)-f(\d+)-range$/.exec(e.target.id);
    if (fm) { qtRead(); var fl2 = QT.edit.lines[+fm[1]]; if (fl2.preset) { qtApplyPreset(fl2, +fm[2]); renderQuote(); return; } }
    var hm = /^ql-(\d+)-hours$/.exec(e.target.id);
    if (hm) { qtRead(); var hl = QT.edit.lines[+hm[1]], hc = qtPreset(hl.preset); if (hc && hc.perHour) { qtApplyPreset(hl); renderQuote(); return; } }
    var m = /^ql-(\d+)-sub$/.exec(e.target.id);
    if (m) { qtRead(); var l = QT.edit.lines[+m[1]]; l.preset = ''; l.vat = QT.d.subs[l.sub].vat; if (l.sub === 'service') { l.range = ''; l.fleet = []; } else { if (!l.range) l.range = 'e'; if (!l.fleet || !l.fleet.length) l.fleet = [{ range: 'e', qty: 1, price: l.price, cost: l.cost }]; } if (l.sub === 'hourly' && !l.hours) l.hours = 3; renderQuote(); return; }
    if (/^qe-paymode$|^qe-paypct$/.test(e.target.id) && QT.edit.pay) { QT.edit.pay.auto = false; }
    if (/^ql-\d+-date$/.test(e.target.id)) { var bx = document.getElementById('qt-totals'); if (bx) bx.innerHTML = qtTotalsHtml(qtAutoPay(qtRead())); return; }
    if (/^ql-\d+-vat$|^ql-\d+-f\d+-range$|^qe-paymode$|^qe-paypct$/.test(e.target.id)) { var box = document.getElementById('qt-totals'); if (box) box.innerHTML = qtTotalsHtml(qtAutoPay(qtRead())); }
  });

  shell();
  go(['today', 'week', 'list', 'map', 'drivers', 'finance', 'pay', 'selfbill'].filter(allowed)[0] || 'today');
})();
