/*! French Class Prestige — Console : Horizon Membership (formules, adhérents, remises, privilèges, mensualités, pilotage). */
(function () {
  'use strict';
  var H = {}, D = null, V = { sub: 'dash', seg: 'private', open: null, detail: null, edit: null, partner: null };
  var eur = function (c) { return c == null ? '—' : (c / 100).toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; };
  var eur0 = function (c) { return c == null ? '—' : Math.round(c / 100).toLocaleString('fr-FR') + ' €'; };
  var e = function (s) { return H.esc(s); };
  var RANGES = { c: 'Confort', e: 'Business', s: 'First / Classe S', v: 'Van' };
  var SERVICES = { transfer: 'Transferts', dispo: 'Mise à disposition', tour: 'City tours', excursion: 'Excursions' };
  var ROUTES = { airport: 'Paris ↔ aéroports', ville: 'Dans Paris', gare: 'Gares', cdgorly: 'CDG ↔ Orly', beauvais: 'Beauvais', disney: 'Disneyland' };
  var ST = { pending: ['En préparation', 'warn'], active: ['Actif', 'ok'], suspended: ['Suspendu', 'bad'], cancelled: ['Résilié', ''], expired: ['Expiré', ''] };
  var PAY = { none: 'Sans mensualité', ok: 'À jour', late: 'En retard', paused: 'Droits en pause', suspended: 'Suspendu' };
  var BILL = { scheduled: 'Prévue', paid: 'Payée', failed: 'Échouée', refunded: 'Remboursée', offered: 'Offerte', cancelled: 'Annulée' };
  var VS = { draft: ['Brouillon', 'warn'], approved: ['Approuvée', 'g'], active: ['En vigueur', 'ok'], archived: ['Archivée', ''] };
  var root;

  function load(silent) {
    if (!silent) root.innerHTML = '<div class="fcpc-loading">Chargement du Membership…</div>';
    return H.api('membership').then(function (j) {
      if (!j.ok) { root.innerHTML = '<div class="fcpc-empty">' + e(j.message || 'Membership indisponible.') + '</div>'; return; }
      D = j; render();
    });
  }
  function post(path, body, msg) {
    return H.api('membership/' + path, body).then(function (r) {
      if (!r.ok) { H.toast(r.message || 'Action impossible.'); return r; }
      if (msg) H.toast(msg);
      return load(true).then(function () { return r; });
    });
  }
  function tag(t, c) { return '<span class="fcpc-tag ' + (c || '') + '">' + e(t) + '</span>'; }
  function kpi(v, l, alert) { return '<div class="fcpc-kpi' + (alert ? ' alert' : '') + '"><b>' + v + '</b><span>' + e(l) + '</span></div>'; }
  function plan(code) { return (D.plans || []).filter(function (p) { return p.code === code; })[0]; }
  function fld(label, html) { return '<label class="fcpc-f" style="display:flex;flex-direction:column;gap:4px;min-width:150px"><span style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:#6b7280">' + e(label) + '</span>' + html + '</label>'; }
  function inp(name, v, type, extra) { return '<input type="' + (type || 'text') + '" name="' + name + '" value="' + e(v == null ? '' : v) + '" ' + (extra || '') + '>'; }
  function sel(name, opts, v) { return '<select name="' + name + '">' + Object.keys(opts).map(function (k) { return '<option value="' + e(k) + '"' + (String(v == null ? '' : v) === k ? ' selected' : '') + '>' + e(opts[k]) + '</option>'; }).join('') + '</select>'; }
  function box(h) { return '<div style="background:#fff;border:1px solid #e4dccb;padding:18px;margin-bottom:14px">' + h + '</div>'; }
  function row(h) { return '<div style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;margin:8px 0">' + h + '</div>'; }
  function form(el) { var o = {}; el.querySelectorAll('input,select,textarea').forEach(function (i) { if (!i.name) return; if (i.type === 'checkbox') { if (i.name.slice(-2) === '[]') { var n = i.name.slice(0, -2); o[n] = o[n] || []; if (i.checked) o[n].push(i.value); } else o[i.name] = i.checked; } else o[i.name] = i.value; }); return o; }

  function render() {
    var subs = [['dash', 'Pilotage'], ['members', 'Adhérents'], ['plans', 'Formules'], ['discounts', 'Remises'], ['partners', 'Privilèges partenaires'], ['billing', 'Mensualités'], ['settings', 'Réglages et ouverture']];
    var h = '<div class="fcpc-head"><div><h2>Horizon <em>Membership</em></h2><div class="fcpc-sub">' +
      (D.enabled ? tag('Ouvert aux clients', 'ok') : tag('Fermé aux clients · recette uniquement', 'warn')) + ' &nbsp;' +
      (D.settings.commercial_status === 'active' ? tag('Conditions commerciales validées', 'ok') : tag('Conditions commerciales en brouillon', 'warn')) +
      '</div></div><div class="fcpc-nav">' + subs.map(function (s) { return '<button class="fcpc-btn sm' + (V.sub === s[0] ? ' pri' : '') + '" data-msub="' + s[0] + '">' + s[1] + '</button>'; }).join('') + '</div></div>';
    h += ({ dash: dash, members: members, plans: plans, discounts: discounts, partners: partners, billing: billing, settings: settings }[V.sub])();
    root.innerHTML = h;
  }

  /* ---------- Pilotage ---------- */
  function dash() {
    var d = D.dashboard;
    if (!d) return '<div class="fcpc-empty">Le pilotage financier est réservé au gérant.</div>';
    var p = d.private, c = d.corporate, g = d.global, s = V.seg;
    var h = '<div class="fcpc-nav" style="margin-bottom:14px">' + [['private', 'Private'], ['corporate', 'Corporate'], ['global', 'Synthèse']].map(function (x) { return '<button class="fcpc-btn sm' + (s === x[0] ? ' gold' : '') + '" data-mseg="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div>';
    var pct = function (v) { return v == null ? '—' : String(v).replace('.', ',') + ' %'; };
    if (s === 'private') {
      h += '<div class="fcpc-kpis">' + kpi(p.members, 'Membres') + kpi(p.by_plan.private_silver || 0, 'Silver') + kpi(p.by_plan.private_gold || 0, 'Gold') + kpi(p.by_plan.private_signature || 0, 'Signature') + kpi(p.pending, 'Demandes en attente', p.pending > 0) + '</div>';
      h += '<div class="fcpc-kpis">' + kpi(pct(p.conversion_silver_gold), 'Silver → Gold') + kpi(pct(p.conversion_gold_signature), 'Gold → Signature') + kpi(pct(p.consumption_pct), 'Droits consommés') + kpi(p.late, 'Paiements en retard', p.late > 0) + kpi(p.cancellations, 'Résiliations') + '</div>';
      h += fin(p);
    } else if (s === 'corporate') {
      h += '<div class="fcpc-kpis">' + kpi(c.by_plan.corporate_access || 0, 'Access') + kpi(c.by_plan.corporate_business || 0, 'Business') + kpi(c.by_plan.corporate_executive || 0, 'Executive') + kpi(c.by_plan.corporate_signature || 0, 'Signature') + kpi(c.bespoke, 'Bespoke') + '</div>';
      h += fin(c);
      h += '<h3>Rentabilité par entreprise</h3>' + table(['Entreprise', 'Formule', 'Abonnement HT encaissé', 'Réservations avec avantage', 'Coûts des droits', 'Marge'], (c.companies || []).map(function (x) { return [e(x.name), e(x.plan), eur0(x.revenue_ht), eur0(x.extra), eur0(x.cost), '<b style="color:' + (x.margin < 0 ? '#8c2f2f' : '#2f6b4f') + '">' + eur0(x.margin) + '</b>']; }));
      h += '<h3>Consommation par centre de coûts</h3>' + table(['Centre de coûts', 'Avantages utilisés'], Object.keys(c.by_cost_center || {}).map(function (k) { return [e(k), c.by_cost_center[k]]; }));
    } else {
      h += '<div class="fcpc-kpis">' + kpi(g.members, 'Membres') + kpi(eur0(g.subscriptions_ht), 'Abonnements HT encaissés') + kpi(eur0(g.costs), 'Coûts réels des droits') + kpi(eur0(g.discounts), 'Remises accordées') + kpi(eur0(g.margin), 'Marge abonnements', g.margin < 0) + '</div>';
      h += '<p class="fcpc-sub">Taux de TVA utilisé pour passer les mensualités Private en HT : ' + String(g.vat_pct_used).replace('.', ',') + ' % (réglage, à confirmer avec l’expert-comptable).</p>';
    }
    if ((D.upgrades || []).length) {
      h += '<h3>Surclassements à confirmer</h3>' + table(['Course', 'Date', 'Trajet', 'Gamme', ''], D.upgrades.map(function (u) { var q = u.enquiry || {}, dd = (q.details || [])[0] || {}; return [e(q.public_reference), e((dd.service_date || '') + ' ' + (dd.service_time || '').slice(0, 5)), e((dd.origin || '') + ' → ' + (dd.destination || '')), e(RANGES[u.from_range] + ' → ' + RANGES[u.to_range]), '<button class="fcpc-btn sm" data-mupno="' + e(q.public_reference) + '">Indisponible : rendre le droit</button>']; }));
    }
    return h;
  }
  function fin(x) {
    return '<h3>Revenus et coûts</h3>' + table(['', 'Montant'], [
      ['Abonnements encaissés (HT)', eur0(x.subscriptions_ht)],
      ['Courses payées avec un avantage membre (TTC)', eur0(x.paid_rides)],
      ['Remises accordées', eur0(x.discounts)],
      ['Coûts réels des prestations incluses', eur0(x.included_cost) + (x.costs_missing ? ' ' + tag(x.costs_missing + ' coût(s) non renseigné(s)', 'warn') : '')],
      ['Surcoûts réels des surclassements', eur0(x.upgrade_cost)],
      ['<b>Marge des abonnements</b> (HT encaissé − coûts réels)', '<b>' + eur0(x.margin) + '</b>'],
      ['<span style="color:#6b7280">Valeur publique des prestations incluses (information, jamais un chiffre d’affaires)</span>', '<span style="color:#6b7280">' + eur0(x.included_value) + '</span>'],
      ['<span style="color:#6b7280">Valeur des surclassements offerts (information)</span>', '<span style="color:#6b7280">' + eur0(x.upgrade_value) + '</span>']
    ]);
  }
  function table(head, rows) {
    if (!rows.length) return '<div class="fcpc-empty" style="padding:14px">Rien pour l’instant.</div>';
    return '<div style="overflow-x:auto"><table class="widefat" style="background:#fff;border:1px solid #e4dccb;border-collapse:collapse;width:100%"><thead><tr>' + head.map(function (x) { return '<th style="text-align:left;padding:8px 10px;font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#6b7280">' + x + '</th>'; }).join('') + '</tr></thead><tbody>' +
      rows.map(function (r) { return '<tr>' + r.map(function (x) { return '<td style="padding:8px 10px;border-top:1px solid #f0ead9">' + x + '</td>'; }).join('') + '</tr>'; }).join('') + '</tbody></table></div>';
  }

  /* ---------- Adhérents ---------- */
  function members() {
    var plans = {}; (D.plans || []).forEach(function (p) { plans[p.code] = (p.segment === 'private' ? 'Private ' : 'Corporate ') + p.name + (p.status !== 'active' ? ' (brouillon)' : ''); });
    var h = box('<b>Nouvelle adhésion</b><div data-mform="new">' + row(fld('Formule', sel('plan', plans, 'private_gold')) + fld('E-mail du client (Private)', inp('email', '', 'email')) + fld('Compte entreprise (Corporate) · identifiant', inp('organization_id', '')) +
      fld('Début', inp('start', '', 'date')) + fld('Statut', sel('status', { pending: 'En préparation', active: 'Active' }, 'pending')) + '<button class="fcpc-btn gold" data-mact="create">Créer</button>') +
      '<p class="fcpc-sub" style="margin:4px 0 0">Une adhésion active reçoit sa carte, ses droits et son calendrier de mensualités. Aucun prélèvement n’est lancé automatiquement.</p></div>');
    if (V.detail) h += detail();
    h += table(['Numéro', 'Titulaire', 'Formule', 'Statut', 'Paiement', 'Depuis', 'Valide jusqu’au', ''], (D.members || []).map(function (m) {
      var st = ST[m.status] || [m.status, ''];
      return ['<b>' + e(m.number) + '</b>', e(m.holder) + (m.email ? '<br><small style="color:#6b7280">' + e(m.email) + '</small>' : ''), e(m.plan) + ' <small>v' + e(m.version) + '</small>', tag(st[0], st[1]), e(PAY[m.payment_state] || ''), e(m.since || ''), e(m.valid_until || ''),
        '<button class="fcpc-btn sm" data-mopen="' + e(m.id) + '">Ouvrir</button>'];
    }));
    return h;
  }
  function detail() {
    var x = V.detail, m = x.member, st = ST[m.status] || [m.status, ''];
    var acts = { activate: 'Activer', suspend: 'Suspendre', resume: 'Réactiver', cancel: 'Résilier' };
    var h = '<div style="display:flex;justify-content:space-between;align-items:center"><h3 style="margin:0">' + e(m.number) + ' · ' + e(m.holder) + ' · ' + e(m.plan) + ' ' + tag(st[0], st[1]) + '</h3><button class="fcpc-btn sm" data-mclose="1">Fermer</button></div>';
    h += row(Object.keys(acts).filter(function (a) { return (a === 'activate' && m.status === 'pending') || (a === 'suspend' && m.status === 'active') || (a === 'resume' && m.status === 'suspended') || (a === 'cancel' && m.status !== 'cancelled'); }).map(function (a) { return '<button class="fcpc-btn sm' + (a === 'cancel' ? '' : ' pri') + '" data-mstat="' + a + '">' + acts[a] + '</button>'; }).join('') +
      '<span data-mform="ref">' + fld('Référent', inp('referent', m.referent)) + '</span><button class="fcpc-btn sm" data-mact="referent">Enregistrer</button>' +
      '<span data-mform="prov">' + fld('Moyen de paiement', sel('provider', { manual: 'Suivi manuel', invoice: 'Facture mensuelle', sepa: 'Prélèvement SEPA', stripe: 'Carte (Stripe)' }, (m.overrides && m.overrides.billing_provider) || 'manual')) + '</span><button class="fcpc-btn sm" data-mact="provider">Enregistrer</button>');
    h += '<h3>Droits</h3>' + table(['Droit', 'Période', 'Expire', 'Attribué', 'Réservé', 'Consommé', 'Ajuster'], (x.entitlements || []).map(function (t) {
      return [e(D.kinds[t.kind] || t.kind), e(t.period_start + ' → ' + t.period_end), e(t.expires_at), t.granted, t.reserved, t.consumed,
        '<span data-mform="adj-' + e(t.id) + '" style="display:inline-flex;gap:6px">' + inp('delta', '', 'number', 'style="width:70px" step="0.5" placeholder="±"') + inp('note', '', 'text', 'placeholder="Raison" style="width:150px"') + '</span><button class="fcpc-btn sm" data-madj="' + e(t.id) + '">OK</button>'];
    }));
    if (m.segment === 'private') {
      h += '<h3>Bénéficiaires</h3>' + table(['Nom', 'Lien'], (x.beneficiaries || []).map(function (b) { return [e(((b.contact || {}).first_name || '') + ' ' + ((b.contact || {}).last_name || '')), e({ holder: 'Titulaire', spouse: 'Conjoint', child: 'Enfant', companion: 'Accompagnant' }[b.relation] || b.relation)]; })) +
        '<div data-mform="ben">' + row(fld('E-mail', inp('email', '', 'email')) + fld('Lien', sel('relation', { spouse: 'Conjoint', child: 'Enfant', companion: 'Accompagnant' }, 'spouse')) + '<button class="fcpc-btn sm" data-mact="ben-add">Ajouter</button><button class="fcpc-btn sm" data-mact="ben-del">Retirer</button>') + '</div>';
    }
    h += '<h3>Économies du membre</h3><p class="fcpc-sub">Remises : ' + eur(x.savings.since.discount) + ' · prestations incluses (valeur) : ' + eur(x.savings.since.included) + ' · surclassements (valeur) : ' + eur(x.savings.since.upgrade) + ' · privilèges partenaires : ' + x.savings.since.partner + '</p>';
    h += '<h3>Derniers mouvements</h3>' + table(['Date', 'Droit', 'Mouvement', 'Quantité', 'Par'], (x.transactions || []).slice(0, 30).map(function (t) { return [e((t.created_at || '').slice(0, 16).replace('T', ' ')), e(D.kinds[t.kind] || t.kind), e({ grant: 'Attribution', reserve: 'Réservation', consume: 'Consommation', release: 'Restitution', forfeit: 'Perte (annulation tardive)', adjust: 'Ajustement', expire: 'Expiration' }[t.op] || t.op), t.quantity, e(t.actor || '')]; }));
    return box(h);
  }

  /* ---------- Formules et versions ---------- */
  function plans() {
    var h = '<p class="fcpc-sub">Chaque formule a des versions. Une version <b>approuvée</b> est figée : changer un tarif ou un quota crée une nouvelle version, sans modifier les adhésions déjà souscrites. Une formule n’est proposée aux clients qu’une fois <b>ouverte</b>.</p>';
    ['private', 'corporate'].forEach(function (seg) {
      h += '<h3>' + (seg === 'private' ? 'Private' : 'Corporate') + '</h3>';
      (D.plans || []).filter(function (p) { return p.segment === seg; }).forEach(function (p) {
        var cur = p.current || {}, t = cur.terms || {};
        var ps = { draft: ['Fermée', 'warn'], active: ['Ouverte aux clients', 'ok'], retired: ['Retirée', ''] }[p.status];
        var x = '<div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:center"><div><b style="font-family:\'Cormorant Garamond\',serif;font-size:22px">' + e(p.name) + '</b> ' + tag(ps[0], ps[1]) + ' <span class="fcpc-sub">version en vigueur : v' + e(cur.version || '—') + ' ' + (cur.status ? tag(VS[cur.status][0], VS[cur.status][1]) : '') + '</span>' +
          '<div class="fcpc-sub">' + (cur.price_cents == null ? 'Sur devis / gratuit' : eur(cur.price_cents) + ' ' + String(cur.price_basis || '').toUpperCase() + ' par mois') + ' · remise ' + e(t.discount_label || ((t.discount_pct || 0) + ' %')) + ' · engagement ' + e(cur.commitment_months) + ' mois</div></div><div class="fcpc-nav">' +
          (p.status !== 'active' ? '<button class="fcpc-btn sm gold" data-mplan="' + e(p.id) + '" data-to="active">Ouvrir aux clients</button>' : '<button class="fcpc-btn sm" data-mplan="' + e(p.id) + '" data-to="draft">Fermer</button>') +
          '<button class="fcpc-btn sm" data-mver="new" data-plan="' + e(p.id) + '">Nouvelle version</button></div></div>';
        x += table(['Version', 'Statut', 'Prix', 'Droits', 'Remise', ''], (p.versions || []).map(function (v) {
          var tt = v.terms || {}, ents = tt.entitlements || {};
          return ['v' + v.version, tag(VS[v.status][0], VS[v.status][1]), v.price_cents == null ? '—' : eur(v.price_cents) + ' ' + String(v.price_basis).toUpperCase(),
            Object.keys(ents).map(function (k) { return e(D.kinds[k] || k) + ' : ' + ents[k].qty + (ents[k].per === 'month' ? ' / mois' : ' / an'); }).join('<br>') || '—',
            e((tt.discount_pct || 0) + ' %'),
            (v.status === 'draft' ? '<button class="fcpc-btn sm" data-mver="edit" data-id="' + e(v.id) + '" data-plan="' + e(p.id) + '">Modifier</button> <button class="fcpc-btn sm pri" data-mvact="approve" data-id="' + e(v.id) + '">Approuver</button>' : '') +
            (v.status === 'approved' ? '<button class="fcpc-btn sm gold" data-mvact="activate" data-id="' + e(v.id) + '">Mettre en vigueur</button>' : '')];
        }));
        if (V.edit && V.edit.plan === p.id) x += editor(p);
        h += box(x);
      });
    });
    return h;
  }
  function editor(p) {
    var v = V.edit.id ? (p.versions || []).filter(function (x) { return x.id === V.edit.id; })[0] : (p.current || {});
    v = v || {}; var t = v.terms || {}, ents = t.entitlements || {}, q = t.qualification || {};
    var h = '<div data-mform="ver" style="border-top:1px solid #e4dccb;margin-top:12px;padding-top:12px"><b>' + (V.edit.id ? 'Modifier la version v' + v.version : 'Nouvelle version (à partir de la version en vigueur)') + '</b>';
    h += row(fld('Mensualité (€)', inp('price', v.price_cents == null ? '' : (v.price_cents / 100), 'number', 'step="0.01" placeholder="vide = sur devis / gratuit"')) + fld('Base', sel('basis', { ttc: 'TTC', ht: 'HT' }, v.price_basis || (p.segment === 'corporate' ? 'ht' : 'ttc'))) +
      fld('Frais d’adhésion (€)', inp('joining_fee', (v.joining_fee_cents || 0) / 100, 'number', 'step="0.01"')) + fld('Engagement (mois)', inp('commitment', v.commitment_months == null ? 12 : v.commitment_months, 'number')) +
      fld('Remise (%)', inp('discount_pct', t.discount_pct || 0, 'number', 'step="0.5"')) + fld('Libellé de la remise', inp('discount_label', t.discount_label || '')) + fld('Report des droits (mois)', inp('carry_over_months', t.carry_over_months == null ? 3 : t.carry_over_months, 'number')) +
      (p.segment === 'corporate' ? fld('Utilisateurs autorisés', inp('users', t.users || '', 'number')) : fld('Surclassement de bienvenue', inp('welcome_upgrade', t.welcome_upgrade || 0, 'number'))));
    h += '<div style="margin:10px 0 4px;font-weight:500">Droits inclus</div>';
    Object.keys(D.kinds).filter(function (k) { return k !== 'welcome_upgrade'; }).forEach(function (k) {
      var x = ents[k] || {};
      h += row('<span style="min-width:300px">' + e(D.kinds[k]) + '</span>' + inp('q_' + k, x.qty || '', 'number', 'step="0.5" style="width:90px" placeholder="0"') + sel('p_' + k, { year: 'par an', month: 'par mois' }, x.per || 'year') + '<label><input type="checkbox" name="c_' + k + '"' + (x.carry !== false ? ' checked' : '') + '> cumulable</label>');
    });
    if (p.code === 'private_silver') h += row(fld('Courses requises', inp('q_rides', q.rides || 6, 'number')) + fld('Période glissante (mois)', inp('q_window', q.window_months || 6, 'number')) + fld('Validité (mois)', inp('q_validity', q.validity_months || 12, 'number')) + fld('Courses pour renouveler', inp('q_renew', q.renew_rides || 6, 'number')));
    h += fld('Avantages affichés (un par ligne)', '<textarea name="perks" rows="4" style="width:100%">' + e((t.perks || []).join('\n')) + '</textarea>');
    h += fld('Bénéficiaires', '<span><label><input type="checkbox" name="ben[]" value="spouse"' + ((t.beneficiaries || []).indexOf('spouse') >= 0 ? ' checked' : '') + '> conjoint</label> <label><input type="checkbox" name="ben[]" value="child"' + ((t.beneficiaries || []).indexOf('child') >= 0 ? ' checked' : '') + '> enfants</label></span>');
    h += fld('Note interne', inp('note', v.note || ''));
    h += row('<button class="fcpc-btn pri" data-mact="ver-save" data-plan="' + e(p.id) + '" data-id="' + e(V.edit.id || '') + '">Enregistrer le brouillon</button><button class="fcpc-btn" data-mact="ver-cancel">Annuler</button>');
    return h + '</div>';
  }
  function saveVersion(btn) {
    var f = form(root.querySelector('[data-mform="ver"]')), ents = {};
    Object.keys(D.kinds).forEach(function (k) { if (f['q_' + k] && +f['q_' + k] > 0) ents[k] = { qty: +f['q_' + k], per: f['p_' + k], carry: !!f['c_' + k] }; });
    var p = (D.plans || []).filter(function (x) { return x.id === btn.dataset.plan; })[0], old = (p.current || {}).terms || {};
    var terms = { discount_pct: +f.discount_pct || 0, discount_label: f.discount_label, carry_over_months: +f.carry_over_months, entitlements: ents, perks: (f.perks || '').split('\n'), beneficiaries: f.ben || [], users: f.users ? +f.users : null, welcome_upgrade: +(f.welcome_upgrade || 0), bespoke: !!old.bespoke };
    if (f.q_rides) terms.qualification = { rides: +f.q_rides, window_months: +f.q_window, validity_months: +f.q_validity, renew_rides: +f.q_renew };
    post('version', { action: 'draft', plan_id: btn.dataset.plan, id: btn.dataset.id, price: f.price === '' ? null : f.price, basis: f.basis, joining_fee: f.joining_fee, commitment: f.commitment, terms: terms, note: f.note }, 'Brouillon enregistré.').then(function (r) { if (r && r.ok) { V.edit = null; render(); } });
  }

  /* ---------- Remises ---------- */
  function discounts() {
    var plans = { '': 'Toutes les formules' }; (D.plans || []).forEach(function (p) { plans[p.code] = (p.segment === 'private' ? 'Private ' : 'Corporate ') + p.name; });
    var any = function (o) { var r = { '': 'Toutes' }; Object.keys(o).forEach(function (k) { r[k] = o[k]; }); return r; };
    var h = '<p class="fcpc-sub">La règle la plus précise s’applique (formule, puis prestation, gamme, destination). Sans règle active : aucune remise. Le moteur tarifaire réduit toujours la remise si elle passe sous la marge minimale de ' + String(D.settings.min_margin_pct).replace('.', ',') + ' %.</p>';
    h += box('<b>Nouvelle règle</b><div data-mform="disc-new">' + row(fld('Formule', sel('plan_code', plans, '')) + fld('Prestation', sel('service', any(SERVICES), '')) + fld('Gamme', sel('range_code', any(RANGES), '')) + fld('Destination', sel('destination', any(ROUTES), '')) + fld('Remise (%)', inp('pct', '', 'number', 'step="0.5" style="width:80px"')) +
      fld('Du', inp('valid_from', '', 'date')) + fld('Au', inp('valid_to', '', 'date')) + fld('Statut', sel('status', { draft: 'Brouillon', active: 'Active', disabled: 'Désactivée' }, 'draft')) + '<button class="fcpc-btn gold" data-mdisc="">Ajouter</button>') + '</div>');
    h += table(['Formule', 'Prestation', 'Gamme', 'Destination', 'Remise', 'Période', 'Statut', ''], (D.discounts || []).map(function (d) {
      return [e(plans[d.plan_code || ''] || d.plan_code), e(SERVICES[d.service] || 'Toutes'), e(RANGES[d.range_code] || 'Toutes'), e(ROUTES[d.destination] || 'Toutes'),
        '<span data-mform="disc-' + e(d.id) + '">' + inp('pct', d.pct, 'number', 'step="0.5" style="width:70px"') + '<input type="hidden" name="plan_code" value="' + e(d.plan_code || '') + '"><input type="hidden" name="service" value="' + e(d.service || '') + '"><input type="hidden" name="range_code" value="' + e(d.range_code || '') + '"><input type="hidden" name="destination" value="' + e(d.destination || '') + '"><input type="hidden" name="valid_from" value="' + e(d.valid_from || '') + '"><input type="hidden" name="valid_to" value="' + e(d.valid_to || '') + '"> %',
        e((d.valid_from || '…') + ' → ' + (d.valid_to || '…')), sel('status', { draft: 'Brouillon', active: 'Active', disabled: 'Désactivée' }, d.status) + '</span>', '<button class="fcpc-btn sm" data-mdisc="' + e(d.id) + '">Enregistrer</button>'];
    }));
    return h;
  }

  /* ---------- Partenaires ---------- */
  function partners() {
    var plans = {}; (D.plans || []).forEach(function (p) { plans[p.code] = (p.segment === 'private' ? 'Private ' : 'Corporate ') + p.name; });
    var P = V.partner || {};
    var h = '<p class="fcpc-sub">Le partenaire propose, vous validez. Un privilège n’est jamais publié sans la date de signature de l’accord ; un partenaire marqué « démonstration » ne se publie jamais. Le partenaire ne voit jamais les coordonnées des membres.</p>';
    h += box('<b>' + (P.id ? 'Modifier ' + e(P.name) : 'Nouveau partenaire') + '</b><div data-mform="partner">' + row(fld('Nom', inp('name', P.name)) + fld('Catégorie', sel('category', D.categories, P.category || 'hotel')) + fld('Ville', inp('city', P.city)) + fld('Pays', inp('country', P.country)) + fld('Destination', inp('destination', P.destination))) +
      row(fld('Adresse', inp('address', P.address, 'text', 'style="width:320px"')) + fld('Logo (URL)', inp('logo_url', P.logo_url, 'url')) + fld('Photos (URL, séparées par des virgules)', inp('photos', (P.photos || []).join(', '), 'text', 'style="width:320px"'))) +
      row(fld('Compte partenaire (identifiant)', inp('organization_id', P.organization_id)) + fld('Accord signé le', inp('agreement_signed_at', P.agreement_signed_at, 'date')) + fld('Statut', sel('status', { draft: 'Brouillon', pending: 'Proposé par le partenaire', published: 'Publié', archived: 'Archivé' }, P.status || 'draft')) + '<label><input type="checkbox" name="is_demo"' + (P.is_demo ? ' checked' : '') + '> démonstration</label>') +
      fld('Présentation', '<textarea name="presentation" rows="3" style="width:100%">' + e(P.presentation || '') + '</textarea>') + row('<button class="fcpc-btn gold" data-mact="partner-save" data-id="' + e(P.id || '') + '">Enregistrer</button>' + (P.id ? '<button class="fcpc-btn" data-mact="partner-new">Nouveau</button>' : '')) + '</div>');
    (D.partners || []).forEach(function (p) {
      var x = '<div style="display:flex;justify-content:space-between;align-items:center"><div><b>' + e(p.name) + '</b> · ' + e(D.categories[p.category] || p.category) + ' · ' + e([p.city, p.country].filter(Boolean).join(', ')) + ' ' + tag({ draft: 'Brouillon', pending: 'Proposé', published: 'Publié', archived: 'Archivé' }[p.status], p.status === 'published' ? 'ok' : 'warn') + (p.is_demo ? ' ' + tag('Démonstration', 'bad') : '') + (p.agreement_signed_at ? '' : ' ' + tag('Accord non signé', 'warn')) + '</div><button class="fcpc-btn sm" data-mpedit="' + e(p.id) + '">Modifier</button></div>';
      x += table(['Privilège', 'Statuts éligibles', 'Usage', 'Validité', 'Statut', ''], (p.privileges || []).map(function (v) {
        return [e(v.title), e((v.eligible_plan_codes || []).map(function (c) { return plans[c] || c; }).join(', ') || 'Tous les membres'), v.usage === 'single' ? 'Unique' : 'Plusieurs fois' + (v.max_uses ? ' (max ' + v.max_uses + ')' : ''), e((v.valid_from || '…') + ' → ' + (v.valid_to || '…')),
          '<span data-mform="pv-' + e(v.id) + '">' + sel('status', { draft: 'Brouillon', pending: 'Proposé', published: 'Publié', archived: 'Archivé' }, v.status) + '</span>', '<button class="fcpc-btn sm" data-mpvst="' + e(v.id) + '" data-partner="' + e(p.id) + '">Enregistrer</button>'];
      }));
      x += '<details style="margin-top:8px"><summary style="cursor:pointer;color:#7A5C2B">Ajouter un privilège</summary><div data-mform="pv-new-' + e(p.id) + '">' + row(fld('Intitulé', inp('title', '', 'text', 'style="width:280px"')) + fld('Usage', sel('usage', { multiple: 'Plusieurs fois', single: 'Usage unique' }, 'multiple')) + fld('Utilisations max', inp('max_uses', '', 'number', 'style="width:80px"')) + fld('Du', inp('valid_from', '', 'date')) + fld('Au', inp('valid_to', '', 'date'))) +
        row(fld('Description', inp('description', '', 'text', 'style="width:320px"')) + fld('Conditions', inp('conditions', '', 'text', 'style="width:320px"')) + fld('Disponibilité', inp('availability', '')) + fld('Mode de réservation', inp('booking_mode', ''))) +
        row('<span>' + Object.keys(plans).map(function (c) { return '<label style="margin-right:10px"><input type="checkbox" name="eligible_plan_codes[]" value="' + e(c) + '"> ' + e(plans[c]) + '</label>'; }).join('') + '</span>') + row('<button class="fcpc-btn gold" data-mpvnew="' + e(p.id) + '">Ajouter en brouillon</button>') + '</div></details>';
      h += box(x);
    });
    return h;
  }

  /* ---------- Mensualités ---------- */
  function billing() {
    var mem = {}; (D.members || []).forEach(function (m) { mem[m.id] = m; });
    var today = new Date().toISOString().slice(0, 10);
    var due = (D.billing || []).filter(function (b) { return b.period_start <= today && (b.status === 'scheduled' || b.status === 'failed'); });
    var paid = (D.billing || []).filter(function (b) { return b.status === 'paid' && b.period_start.slice(0, 7) === today.slice(0, 7); }).reduce(function (a, b) { return a + b.amount_cents; }, 0);
    var h = '<div class="fcpc-kpis">' + kpi(due.length, 'Mensualités à encaisser', due.length > 0) + kpi((D.billing || []).filter(function (b) { return b.status === 'failed'; }).length, 'Échecs', false) + kpi(eur0(paid), 'Encaissé ce mois') +
      kpi((D.members || []).filter(function (m) { return m.payment_state === 'paused' || m.payment_state === 'suspended'; }).length, 'Droits en pause ou suspendus') + kpi('<a class="fcpc-btn sm" data-mexp="billing">Export CSV</a>', 'Comptabilité') + '</div>';
    h += '<p class="fcpc-sub">Le prélèvement automatique n’est pas activé : chaque mensualité se suit ici (payée, échouée, offerte). Après ' + D.settings.pause_after_days + ' jours de retard, les droits inclus sont mis en pause ; après ' + D.settings.suspend_after_days + ' jours, l’abonnement est suspendu. Une course déjà confirmée n’est jamais remise en cause.</p>';
    var rows = (D.billing || []).filter(function (b) { return b.period_start <= today || b.status !== 'scheduled'; }).slice(0, 300);
    h += table(['Période', 'Membre', 'Formule', 'Montant', 'Moyen', 'Statut', ''], rows.map(function (b) {
      var m = mem[b.membership_id] || {};
      return [e(b.period_start), e((m.number || '') + ' · ' + (m.holder || '')), e(m.plan || ''), eur(b.amount_cents) + ' ' + String(b.basis).toUpperCase(), e({ manual: 'Manuel', invoice: 'Facture', sepa: 'SEPA', stripe: 'Carte' }[b.provider] || b.provider),
        tag(BILL[b.status], { paid: 'ok', failed: 'bad', scheduled: 'warn', offered: 'g' }[b.status] || ''),
        b.status === 'paid' ? '' : ['paid', 'failed', 'offered'].map(function (s) { return '<button class="fcpc-btn sm" data-mbill="' + e(b.id) + '" data-st="' + s + '">' + BILL[s] + '</button>'; }).join(' ')];
    }));
    return h;
  }

  /* ---------- Réglages ---------- */
  function settings() {
    var s = D.settings;
    var h = box('<b>Programme</b><div data-mform="set">' + row(fld('Marge minimale (%)', inp('min_margin_pct', s.min_margin_pct, 'number', 'step="0.5"')) + fld('Durée du QR (secondes)', inp('qr_ttl_seconds', s.qr_ttl_seconds, 'number')) + fld('Pause des droits après (jours)', inp('pause_after_days', s.pause_after_days, 'number')) + fld('Suspension après (jours)', inp('suspend_after_days', s.suspend_after_days, 'number')) +
      fld('Annulation : droit rendu jusqu’à (h avant)', inp('cancel_release_hours', s.cancel_release_hours, 'number')) + fld('TVA des mensualités Private (%)', inp('subscription_vat_pct', s.subscription_vat_pct, 'number', 'step="0.1"'))) +
      fld('Trajets couverts par les transferts inclus', '<span>' + Object.keys(ROUTES).map(function (r) { return '<label style="margin-right:12px"><input type="checkbox" name="included_routes[]" value="' + r + '"' + (s.included_routes.indexOf(r) >= 0 ? ' checked' : '') + '> ' + ROUTES[r] + '</label>'; }).join('') + '</span>') +
      fld('Conditions commerciales', sel('commercial_status', { draft: 'Brouillon : propositions à valider', active: 'Validées par la Maison' }, s.commercial_status)) +
      row('<button class="fcpc-btn pri" data-mact="settings">Enregistrer</button>') + '</div>');
    h += box('<b>Recette</b><p class="fcpc-sub">Ces clients voient le Membership dans Mon espace avant l’ouverture, formules en brouillon comprises (identifiants de contact, un par ligne).</p><div data-mform="prev"><textarea name="preview" rows="3" style="width:100%">' + e((D.preview || []).join('\n')) + '</textarea>' + row('<button class="fcpc-btn" data-mact="preview">Enregistrer</button>') + '</div>');
    h += box('<b>Ouverture aux clients</b><p class="fcpc-sub">' + (D.enabled ? 'Le Membership est visible par tous les clients dans Mon espace.' : 'Le Membership est fermé : seuls les clients de recette le voient. Avant d’ouvrir : versions approuvées et en vigueur, formules ouvertes, remises actives, conditions validées.') + '</p>' +
      row(D.enabled ? '<button class="fcpc-btn" data-mflag="0">Fermer aux clients</button>' : '<button class="fcpc-btn gold" data-mflag="1">Ouvrir aux clients</button>'));
    return h;
  }

  /* ---------- Événements ---------- */
  function onClick(ev) {
    var t = ev.target.closest('button,a'); if (!t || !root.contains(t)) return;
    var d = t.dataset, f;
    if (d.msub) { V.sub = d.msub; V.edit = null; render(); return; }
    if (d.mseg) { V.seg = d.mseg; render(); return; }
    if (d.mopen) { H.api('membership/member-detail?id=' + encodeURIComponent(d.mopen)).then(function (j) { if (j.ok) { V.detail = j; render(); window.scrollTo(0, 0); } }); return; }
    if (d.mclose) { V.detail = null; render(); return; }
    if (d.mstat) { if (d.mstat === 'cancel' && !confirm('Résilier cette adhésion ?')) return; post('member', { action: d.mstat, id: V.detail.member.id }, 'C’est fait.').then(function () { H.api('membership/member-detail?id=' + V.detail.member.id).then(function (j) { if (j.ok) { V.detail = j; render(); } }); }); return; }
    if (d.madj) { f = form(root.querySelector('[data-mform="adj-' + d.madj + '"]')); post('adjust', { entitlement_id: d.madj, delta: f.delta, note: f.note }, 'Droit ajusté.').then(function () { t.dataset.mopen = V.detail.member.id; H.api('membership/member-detail?id=' + V.detail.member.id).then(function (j) { if (j.ok) { V.detail = j; render(); } }); }); return; }
    if (d.mplan) { post('plan', { id: d.mplan, status: d.to }, d.to === 'active' ? 'Formule ouverte.' : 'Formule fermée.'); return; }
    if (d.mver) { V.edit = { plan: d.plan, id: d.mver === 'edit' ? d.id : null }; render(); return; }
    if (d.mvact) { if (d.mvact === 'approve' && !confirm('Une version approuvée ne peut plus être modifiée. Approuver ?')) return; post('version', { action: d.mvact, id: d.id }, d.mvact === 'approve' ? 'Version approuvée.' : 'Version en vigueur pour les nouvelles adhésions.'); return; }
    if (d.mdisc != null && d.mdisc !== undefined && t.hasAttribute('data-mdisc')) { f = form(root.querySelector(d.mdisc ? '[data-mform="disc-' + d.mdisc + '"]' : '[data-mform="disc-new"]')); f.id = d.mdisc; post('discount', f, 'Règle enregistrée.'); return; }
    if (d.mpedit) { V.partner = (D.partners || []).filter(function (p) { return p.id === d.mpedit; })[0]; render(); window.scrollTo(0, 0); return; }
    if (d.mpvst) { f = form(root.querySelector('[data-mform="pv-' + d.mpvst + '"]')); var pv = null; (D.partners || []).forEach(function (p) { (p.privileges || []).forEach(function (x) { if (x.id === d.mpvst) pv = x; }); }); if (!pv) return; post('privilege', Object.assign({}, pv, { status: f.status, id: pv.id }), 'Privilège enregistré.'); return; }
    if (d.mpvnew) { f = form(root.querySelector('[data-mform="pv-new-' + d.mpvnew + '"]')); f.partner_id = d.mpvnew; f.status = 'draft'; post('privilege', f, 'Privilège ajouté en brouillon.'); return; }
    if (d.mbill) { var note = d.st === 'offered' ? prompt('Motif (geste commercial, client VIP…)') : ''; if (note === null) return; post('billing', { id: d.mbill, status: d.st, note: note || '' }, 'Mensualité mise à jour.'); return; }
    if (d.mupno) { if (!confirm('Le surclassement ne peut pas être assuré : le droit est rendu au membre et la course revient à la gamme réservée. Continuer ?')) return; post('upgrade-unavailable', { ref: d.mupno }, 'Droit rendu au membre.'); return; }
    if (d.mflag) { if (!confirm(d.mflag === '1' ? 'Ouvrir le Membership à tous les clients ?' : 'Fermer le Membership aux clients ?')) return; post('settings', { settings: {}, enabled: d.mflag === '1' }, d.mflag === '1' ? 'Membership ouvert.' : 'Membership fermé.'); return; }
    if (d.mexp) { ev.preventDefault(); H.api('membership/export?kind=' + d.mexp).then(function (j) { if (!j.ok) return; var a = document.createElement('a'); a.href = URL.createObjectURL(new Blob([j.csv], { type: 'text/csv;charset=utf-8' })); a.download = j.filename; a.click(); }); return; }
    var a = d.mact;
    if (!a) return;
    if (a === 'create') { f = form(root.querySelector('[data-mform="new"]')); f.action = 'create'; post('member', f).then(function (r) { if (r && r.ok) H.toast('Adhésion ' + r.number + ' créée.'); }); }
    else if (a === 'referent') { f = form(root.querySelector('[data-mform="ref"]')); post('member', { action: 'referent', id: V.detail.member.id, referent: f.referent }, 'Référent enregistré.'); }
    else if (a === 'provider') { f = form(root.querySelector('[data-mform="prov"]')); post('member', { action: 'billing_provider', id: V.detail.member.id, provider: f.provider }, 'Moyen de paiement enregistré.'); }
    else if (a === 'ben-add' || a === 'ben-del') { f = form(root.querySelector('[data-mform="ben"]')); post('beneficiary', { membership_id: V.detail.member.id, email: f.email, relation: f.relation, action: a === 'ben-add' ? 'add' : 'remove' }, 'Bénéficiaires mis à jour.').then(function () { H.api('membership/member-detail?id=' + V.detail.member.id).then(function (j) { if (j.ok) { V.detail = j; render(); } }); }); }
    else if (a === 'ver-save') saveVersion(t);
    else if (a === 'ver-cancel') { V.edit = null; render(); }
    else if (a === 'partner-new') { V.partner = null; render(); }
    else if (a === 'partner-save') { f = form(root.querySelector('[data-mform="partner"]')); f.id = d.id; f.photos = (f.photos || '').split(',').map(function (x) { return x.trim(); }).filter(Boolean); post('partner', f, 'Partenaire enregistré.').then(function (r) { if (r && r.ok) { V.partner = null; render(); } }); }
    else if (a === 'settings') { f = form(root.querySelector('[data-mform="set"]')); post('settings', { settings: f }, 'Réglages enregistrés.'); }
    else if (a === 'preview') { f = form(root.querySelector('[data-mform="prev"]')); post('settings', { settings: {}, preview: (f.preview || '').split(/\s+/).filter(Boolean) }, 'Clients de recette enregistrés.'); }
  }

  window.FCPMembershipConsole = {
    mount: function (el, helpers) {
      H = helpers; root = el;
      if (!el.__fcpm) { el.addEventListener('click', onClick); el.__fcpm = true; }
      load();
    }
  };
})();
