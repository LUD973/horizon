
/* ---------- Destination lointaine (DEC-2026-061) : la barre bascule sur « Organiser mon projet » ---------- */
var FAR_RX = [
  [/\b(guyane|guiana|cayenne|kourou|matoury|remire|maroni|oyapock)\b/, 'guyane'],
  [/\b(martinique|fort de france|guadeloupe|pointe a pitre|basse terre|marie galante|saint martin|sint maarten|saint barth\w*|st barth\w*|antilles|caraibes|caribbean|west indies)\b/, 'antilles'],
  [/\b(bresil|brasil|brazil|rio de janeiro|sao paulo|salvador de bahia|bahia|fortaleza|florianopolis|recife|manaus|buzios|paraty|ilha grande|foz do iguacu|iguazu)\b/, 'bresil']
];
function farOf(n) {
  var raw = FCPV(n) || '', t = norm(raw);
  if (!t) return '';
  var m = (String(VALS[n + '_pc'] || '') + ' ' + raw).match(/\b97(\d)\d\d\b/);
  if (m) return m[1] === '3' ? 'guyane' : 'antilles';
  for (var i = 0; i < FAR_RX.length; i++) if (FAR_RX[i][0].test(t)) return FAR_RX[i][1];
  return '';
}
API.farDest = function () {
  var o = FCPV('origin') ? 'origin' : 'qfrom', f = farOf('destination') || farOf(o);
  if (f) return f;
  /* Réservation directe : Paris et Île-de-France (au moins une extrémité du trajet). Ailleurs : projet sur mesure (décision du 21/12/2026). */
  if (zoneField(o) === 'hors' && zoneField('destination') === 'hors') return VALS['destination_pc'] ? 'france' : 'autre';
  return '';
};

/* ---------- Organiser mon projet : parcours en cinq étapes (maquette du 21/12/2026) ---------- */
var PJ_TXT = {
  fr: {
    kicker: 'Organiser mon projet', close: 'Fermer', step: 'Étape {n} sur 5', sent: 'Envoyée', back: '← Retour', next: 'Continuer', send: 'Envoyer ma demande', sending: 'Envoi…',
    q1: 'Que souhaitez-vous que la Maison organise ?', s1: 'Une seule question à la fois. Comptez deux minutes.',
    kinds: { private: ['Un séjour ou un voyage', 'Famille, couple, voyage sur mesure, conciergerie sur place'], corporate: ['Un déplacement professionnel', 'Dirigeants, roadshow, délégation, salon'], event: ['Un événement ou un groupe', 'Séminaire, mariage, soirée, invités à accueillir'], other: ['Autre chose', 'Dites-le-nous simplement, nous nous occupons du reste'] },
    partner: 'Hôtel, agence ou conciergerie ?', partnerLink: 'Rejoindre le Partner Hub →',
    q2: 'Où et quand ?', s2: 'Un mois suffit. Une date précise, si vous l’avez déjà.',
    lDest: 'Destination', lOther: 'Précisez la destination', phOther: 'Ex. Côte d’Azur, Genève, Londres', lMonth: 'Arrivée', lDate: 'Date précise (facultatif)', lDur: 'Durée (facultatif)', phDur: 'Ex. 10 jours, un week-end', tbd: 'Dates à définir',
    dests: [['paris', 'Paris et Île-de-France'], ['france', 'France'], ['europe', 'Europe'], ['bresil', 'Brésil'], ['guyane', 'Guyane'], ['antilles', 'Martinique et Guadeloupe'], ['autre', 'Autre']],
    q3: { private: 'Qui voyage ?', corporate: 'Votre déplacement', event: 'Votre événement', other: 'Pour combien de personnes ?' },
    s3: { private: 'Pour choisir les véhicules, les chambres et le bon rythme.', corporate: 'Pour proposer les bons véhicules et la bonne équipe.', event: 'Pour dimensionner l’accueil et les transferts.', other: 'Pour préparer une réponse juste.' },
    adults: ['Adultes', '12 ans et plus'], kids: ['Enfants', '2 à 11 ans'], babies: ['Bébés', 'moins de 2 ans'], minus: 'Retirer', plus: 'Ajouter',
    lOcc: 'L’occasion', occ: ['Vacances', 'Anniversaire', 'Voyage de noces', 'Retour aux sources', 'Affaires et plaisir', 'Autre'],
    lOrg: 'Société', phOrg: 'Nom de votre société', lRole: 'Votre fonction', phRole: 'Ex. assistante de direction',
    lPart: 'Nombre de participants', parts: [['1', 1], ['2 à 5', 5], ['6 à 15', 15], ['16 à 50', 50], ['Plus de 50', 60]],
    lNeed: 'Le besoin', needs: ['Déplacements de dirigeants', 'Roadshow', 'Délégation', 'Salon ou congrès', 'Autre'],
    lFreq: 'Fréquence', freqs: ['Ponctuel', 'Régulier'],
    lGuests: 'Nombre d’invités', guests: [['Moins de 10', 10], ['10 à 20', 20], ['20 à 50', 50], ['50 à 100', 60], ['Plus de 100', 60]],
    lType: 'Type d’événement', types: ['Séminaire', 'Mariage', 'Soirée ou gala', 'Congrès ou salon', 'Autre'],
    q4: 'Où en est votre projet ?', s4: 'Pour vous proposer le bon niveau de détail, dès le premier échange.',
    lAdv: 'Avancement', advs: ['Je m’informe', 'Je planifie', 'Je suis prêt à partir'],
    lBud: 'Budget indicatif, hors vols', buds: ['Moins de 3 000 €', '3 000 – 8 000 €', '8 000 – 15 000 €', '15 000 – 30 000 €', '30 000 – 50 000 €', '50 000 € et plus', 'Je préfère en parler'],
    lBudEv: 'Budget indicatif', budsEv: ['Moins de 10 000 €', '10 000 – 30 000 €', '30 000 – 80 000 €', '80 000 € et plus', 'Je préfère en parler'],
    lFly: 'Les vols', flys: ['Je m’en occupe', 'La Maison peut s’en charger'],
    lAgency: 'Agence', agencies: ['Je travaille avec une agence', 'Sans agence'],
    lBill: 'Facturation', bills: ['Par carte', 'Compte entreprise, facture mensuelle'],
    q5: 'Comment vous joindre ?', s5: 'Une personne de la Maison reprend votre projet avec vous.',
    lFirst: 'Prénom', lLast: 'Nom', lMail: 'E-mail', lTel: 'Téléphone', lChan: 'Je préfère être contacté par', chans: [['whatsapp', 'WhatsApp'], ['phone', 'Téléphone'], ['email', 'E-mail']],
    lMsg: 'Un mot sur votre projet (facultatif)', phMsg: 'Vos envies, contraintes, préférences…',
    consent: 'J’accepte que la Maison utilise ces informations pour préparer ma proposition.', privacy: 'Politique de confidentialité', privacyHref: '/politique-de-confidentialite/',
    thanks: 'Merci{name}.', thanks2: 'Votre projet est entre nos mains.', reply: 'La Maison vous répond sous deux heures, entre 7 h et 21 h, {chan}.', chanTxt: { whatsapp: 'sur WhatsApp comme vous l’avez souhaité', phone: 'par téléphone comme vous l’avez souhaité', email: 'par e-mail comme vous l’avez souhaité' },
    ref: 'Référence', wa: 'Écrire sur WhatsApp', home: 'Fermer',
    e1: 'Choisissez ce que la Maison organise.', e2d: 'Choisissez une destination.', e2o: 'Précisez la destination.', e2m: 'Indiquez le mois d’arrivée, ou « Dates à définir ».', e2p: 'La date doit être aujourd’hui ou ultérieure.', e3o: 'Indiquez le nom de votre société.', e3p: 'Indiquez le nombre de participants.', e3g: 'Indiquez le nombre d’invités.', e4: 'Indiquez où en est votre projet.',
    e5n: 'Indiquez votre prénom et votre nom.', e5m: 'Indiquez une adresse e-mail valide.', e5t: 'Indiquez un numéro de téléphone joignable.', e5c: 'Merci d’accepter le traitement de votre demande.', eNet: 'Connexion interrompue. Réessayez, ou écrivez-nous sur WhatsApp.', eSend: 'L’envoi n’a pas abouti. Réessayez, ou écrivez-nous sur WhatsApp.',
    origin: { private: 'Projet sur mesure · séjour ou voyage', corporate: 'Projet sur mesure · déplacement professionnel', event: 'Projet sur mesure · événement ou groupe', other: 'Projet sur mesure · autre demande' },
    farSeen: 'Destination lointaine · projet sur mesure', farSeenFr: 'Hors Île-de-France · projet sur mesure', farNote: 'Pour cette destination, un interlocuteur de la Maison prépare votre arrivée sur mesure.', farCta: 'Organiser mon projet'
  },
  en: {
    kicker: 'Plan my project', close: 'Close', step: 'Step {n} of 5', sent: 'Sent', back: '← Back', next: 'Continue', send: 'Send my request', sending: 'Sending…',
    q1: 'What would you like the Maison to arrange?', s1: 'One question at a time. About two minutes.',
    kinds: { private: ['A stay or a trip', 'Family, couple, bespoke travel, concierge on site'], corporate: ['A business trip', 'Executives, roadshow, delegation, trade show'], event: ['An event or a group', 'Seminar, wedding, evening, guests to welcome'], other: ['Something else', 'Just tell us, we take care of the rest'] },
    partner: 'A hotel, agency or concierge?', partnerLink: 'Join the Partner Hub →',
    q2: 'Where and when?', s2: 'A month is enough. An exact date, if you already have one.',
    lDest: 'Destination', lOther: 'Tell us the destination', phOther: 'E.g. French Riviera, Geneva, London', lMonth: 'Arrival', lDate: 'Exact date (optional)', lDur: 'Length of stay (optional)', phDur: 'E.g. 10 days, a weekend', tbd: 'Dates to be decided',
    dests: [['paris', 'Paris and Île-de-France'], ['france', 'France'], ['europe', 'Europe'], ['bresil', 'Brazil'], ['guyane', 'French Guiana'], ['antilles', 'Martinique and Guadeloupe'], ['autre', 'Elsewhere']],
    q3: { private: 'Who is travelling?', corporate: 'Your trip', event: 'Your event', other: 'For how many people?' },
    s3: { private: 'So we choose the right cars, rooms and pace.', corporate: 'So we propose the right cars and team.', event: 'So we size the welcome and the transfers.', other: 'So we prepare the right answer.' },
    adults: ['Adults', '12 and over'], kids: ['Children', '2 to 11'], babies: ['Infants', 'under 2'], minus: 'Remove', plus: 'Add',
    lOcc: 'The occasion', occ: ['Holiday', 'Birthday', 'Honeymoon', 'Back to my roots', 'Business and leisure', 'Other'],
    lOrg: 'Company', phOrg: 'Your company name', lRole: 'Your role', phRole: 'E.g. executive assistant',
    lPart: 'Number of travellers', parts: [['1', 1], ['2 to 5', 5], ['6 to 15', 15], ['16 to 50', 50], ['More than 50', 60]],
    lNeed: 'The need', needs: ['Executive travel', 'Roadshow', 'Delegation', 'Trade show or congress', 'Other'],
    lFreq: 'Frequency', freqs: ['One-off', 'Regular'],
    lGuests: 'Number of guests', guests: [['Fewer than 10', 10], ['10 to 20', 20], ['20 to 50', 50], ['50 to 100', 60], ['More than 100', 60]],
    lType: 'Type of event', types: ['Seminar', 'Wedding', 'Evening or gala', 'Congress or trade show', 'Other'],
    q4: 'Where does your project stand?', s4: 'So our first reply has the right level of detail.',
    lAdv: 'Progress', advs: ['Just exploring', 'Planning', 'Ready to go'],
    lBud: 'Indicative budget, excluding flights', buds: ['Under €3,000', '€3,000 – 8,000', '€8,000 – 15,000', '€15,000 – 30,000', '€30,000 – 50,000', '€50,000 and over', 'I’d rather discuss it'],
    lBudEv: 'Indicative budget', budsEv: ['Under €10,000', '€10,000 – 30,000', '€30,000 – 80,000', '€80,000 and over', 'I’d rather discuss it'],
    lFly: 'Flights', flys: ['I’ll book them', 'The Maison can handle them'],
    lAgency: 'Agency', agencies: ['I work with an agency', 'No agency'],
    lBill: 'Billing', bills: ['By card', 'Company account, monthly invoice'],
    q5: 'How can we reach you?', s5: 'Someone from the Maison takes your project forward with you.',
    lFirst: 'First name', lLast: 'Last name', lMail: 'Email', lTel: 'Phone', lChan: 'I prefer to be contacted by', chans: [['whatsapp', 'WhatsApp'], ['phone', 'Phone'], ['email', 'Email']],
    lMsg: 'A word about your project (optional)', phMsg: 'Your wishes, constraints, preferences…',
    consent: 'I agree that the Maison may use this information to prepare my proposal.', privacy: 'Privacy policy', privacyHref: '/en/privacy-policy/',
    thanks: 'Thank you{name}.', thanks2: 'Your project is in good hands.', reply: 'The Maison replies within two hours, between 7 am and 9 pm (Paris time), {chan}.', chanTxt: { whatsapp: 'on WhatsApp as you asked', phone: 'by phone as you asked', email: 'by email as you asked' },
    ref: 'Reference', wa: 'Message us on WhatsApp', home: 'Close',
    e1: 'Choose what the Maison should arrange.', e2d: 'Choose a destination.', e2o: 'Tell us the destination.', e2m: 'Choose the month of arrival, or “Dates to be decided”.', e2p: 'The date must be today or later.', e3o: 'Tell us your company name.', e3p: 'Tell us the number of travellers.', e3g: 'Tell us the number of guests.', e4: 'Tell us where your project stands.',
    e5n: 'Please give your first and last name.', e5m: 'Please give a valid email address.', e5t: 'Please give a phone number we can reach.', e5c: 'Please accept the processing of your request.', eNet: 'Connection lost. Please try again, or message us on WhatsApp.', eSend: 'Your request could not be sent. Please try again, or message us on WhatsApp.',
    origin: { private: 'Bespoke project · stay or trip', corporate: 'Bespoke project · business trip', event: 'Bespoke project · event or group', other: 'Bespoke project · other request' },
    farSeen: 'Long-haul destination · bespoke project', farSeenFr: 'Outside the Paris region · bespoke project', farNote: 'For this destination, someone from the Maison prepares your arrival personally.', farCta: 'Plan my project'
  }
};
function pjL() { return PJ_TXT[window.FCP_LANG === 'en' ? 'en' : 'fr']; }
API.pjText = pjL;
API.openProject = function (comp, o) {
  o = o || {};
  var K = { private: 1, corporate: 1, event: 1, other: 1 }, D = { paris: 1, france: 1, europe: 1, bresil: 1, guyane: 1, antilles: 1, autre: 1 };
  comp.setState({
    sheet: 'project', pjStep: 1, pjKind: K[o.kind] ? o.kind : null, pjDest: D[o.dest] ? o.dest : null, pjNeed: o.need ? String(o.need).slice(0, 60) : null, pjTopic: o.topic ? String(o.topic).slice(0, 60) : null,
    pjMonth: null, pjAd: 2, pjKid: 0, pjBb: 0, pjOcc: null, pjPart: null, pjCNeed: null, pjFreq: null, pjGuest: null, pjType: null, pjAdv: null, pjBud: null, pjFly: null, pjAgency: null, pjBill: null,
    pjChan: 'whatsapp', pjErr: '', pjBusy: false, pjRef: null, pjWa: null, pjKey: null
  });
};
function pjMonths(L) {
  var d = new Date(), out = [], loc = window.FCP_LANG === 'en' ? 'en-GB' : 'fr-FR';
  for (var i = 0; i < 12; i++) {
    var x = new Date(d.getFullYear(), d.getMonth() + i, 1), k = x.getFullYear() + '-' + ('0' + (x.getMonth() + 1)).slice(-2), lb;
    try { lb = x.toLocaleDateString(loc, { month: 'long', year: 'numeric' }); } catch (e) { lb = k; }
    out.push([k, lb.charAt(0).toUpperCase() + lb.slice(1)]);
  }
  out.push(['tbd', L.tbd]);
  return out;
}
function pjChip(on) { return on ? { bg: '#C6A15B', fg: '#050E1F', bd: '#C6A15B', sel: 'true' } : { bg: 'transparent', fg: '#F6F1E7', bd: 'rgba(246,241,231,.3)', sel: 'false' }; }
function pjServiceDate(S) {
  var t = today(), d = FCPV('pj_date') || '';
  if (d) return d;
  if (!S.pjMonth || S.pjMonth === 'tbd') { var n = new Date(); n.setMonth(n.getMonth() + 1, 1); var k = n.getFullYear() + '-' + ('0' + (n.getMonth() + 1)).slice(-2) + '-01'; return k; }
  var f = S.pjMonth + '-01';
  return f < t ? t : f;
}
function pjCheck(S, L, step) {
  if (step === 1 && !S.pjKind) return L.e1;
  if (step === 2) {
    if (!S.pjDest) return L.e2d;
    if (S.pjDest === 'autre' && (FCPV('pj_dest_other') || '').length < 2) return L.e2o;
    if (!S.pjMonth && !FCPV('pj_date')) return L.e2m;
    if (FCPV('pj_date') && FCPV('pj_date') < today()) return L.e2p;
  }
  if (step === 3) {
    if (S.pjKind === 'corporate' && (FCPV('pj_org') || '').length < 2) return L.e3o;
    if (S.pjKind === 'corporate' && !S.pjPart) return L.e3p;
    if (S.pjKind === 'event' && !S.pjGuest) return L.e3g;
  }
  if (step === 4 && !S.pjAdv) return L.e4;
  if (step === 5) {
    if ((FCPV('pj_first') || '').length < 2 || (FCPV('pj_last') || '').length < 2) return L.e5n;
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(FCPV('pj_email') || '')) return L.e5m;
    if ((FCPV('pj_phone') || '').replace(/[^0-9]/g, '').length < 8) return L.e5t;
    if (!FCPV('pj_consent')) return L.e5c;
  }
  return '';
}
function pjLabel(list, k) { for (var i = 0; i < list.length; i++) if (list[i][0] === k) return list[i][1]; return ''; }
function pjSummary(S, L) {
  var dest = S.pjDest === 'autre' ? (FCPV('pj_dest_other') || pjLabel(L.dests, 'autre')) : pjLabel(L.dests, S.pjDest);
  var when = FCPV('pj_date') || (S.pjMonth === 'tbd' ? L.tbd : pjLabel(pjMonths(L), S.pjMonth));
  var who = S.pjKind === 'corporate' ? (S.pjPart || '') + ' · ' + (FCPV('pj_org') || '') : S.pjKind === 'event' ? (S.pjGuest || '') + (S.pjType ? ' · ' + S.pjType : '') : S.pjAd + ' ' + L.adults[0].toLowerCase() + (S.pjKid ? ', ' + S.pjKid + ' ' + L.kids[0].toLowerCase() : '') + (S.pjBb ? ', ' + S.pjBb + ' ' + L.babies[0].toLowerCase() : '') + (S.pjOcc ? ' · ' + S.pjOcc : '');
  return [dest + (when ? ' · ' + when : '') + (FCPV('pj_dur') ? ' · ' + FCPV('pj_dur') : ''), who, [S.pjAdv, S.pjBud || S.pjBill].filter(Boolean).join(' · ')].filter(function (x) { return x && x.replace(/[ ·]/g, ''); });
}
API.sendProject2 = function (comp) {
  var S = comp.state, L = pjL();
  if (S.pjBusy) return;
  var err = pjCheck(S, L, 5); if (err) { comp.setState({ pjErr: err }); return; }
  var pax = S.pjKind === 'corporate' ? (pjLabel(L.parts, S.pjPart) || 1) : S.pjKind === 'event' ? (pjLabel(L.guests, S.pjGuest) || 10) : Math.max(1, S.pjAd + S.pjKid + S.pjBb);
  var dest = S.pjDest === 'autre' ? (FCPV('pj_dest_other') || 'Autre') : pjLabel(PJ_TXT.fr.dests, S.pjDest);
  var lines = ['[Organiser mon projet]', 'Projet : ' + PJ_TXT.fr.kinds[S.pjKind][0]];
  if (S.pjNeed) lines.push('Venant de : ' + S.pjNeed + (S.pjTopic ? ' · ' + S.pjTopic : ''));
  lines.push('Destination : ' + dest);
  lines.push('Arrivée : ' + (FCPV('pj_date') || (S.pjMonth === 'tbd' || !S.pjMonth ? 'dates à définir' : pjLabel(pjMonths(PJ_TXT.fr), S.pjMonth))) + (FCPV('pj_dur') ? ' · durée : ' + FCPV('pj_dur') : ''));
  if (S.pjKind === 'corporate') { lines.push('Société : ' + FCPV('pj_org') + (FCPV('pj_role') ? ' · ' + FCPV('pj_role') : '')); lines.push('Participants : ' + S.pjPart); if (S.pjCNeed) lines.push('Besoin : ' + S.pjCNeed); if (S.pjFreq) lines.push('Fréquence : ' + S.pjFreq); if (S.pjBill) lines.push('Facturation : ' + S.pjBill); }
  else if (S.pjKind === 'event') { lines.push('Invités : ' + S.pjGuest); if (S.pjType) lines.push('Type : ' + S.pjType); if (S.pjAgency) lines.push('Agence : ' + S.pjAgency); }
  else { lines.push('Voyageurs : ' + S.pjAd + ' adulte(s), ' + S.pjKid + ' enfant(s), ' + S.pjBb + ' bébé(s)'); if (S.pjOcc) lines.push('Occasion : ' + S.pjOcc); if (S.pjFly) lines.push('Vols : ' + S.pjFly); }
  lines.push('Avancement : ' + S.pjAdv);
  if (S.pjBud) lines.push('Budget : ' + S.pjBud);
  if (FCPV('pj_msg')) lines.push('Message : ' + FCPV('pj_msg'));
  if (window.FCP_LANG === 'en') lines.push('(Demande envoyée depuis le site anglais.)');
  var corp = S.pjKind === 'corporate';
  var payload = {
    _fcp_nonce: '', category: 'private', subcategory: ({ private: 'voyage', corporate: 'deplacement', event: 'evenement', other: 'conciergerie' })[S.pjKind], locale: window.FCP_LANG === 'en' ? 'en' : 'fr',
    profile: corp ? 'company' : 'individual', organization_name: corp ? (FCPV('pj_org') || '') : '',
    first_name: FCPV('pj_first'), last_name: FCPV('pj_last'), email: FCPV('pj_email'), phone: FCPV('pj_phone'),
    service_date: pjServiceDate(S), service_time: '', origin: PJ_TXT.fr.origin[S.pjKind], destination: dest.slice(0, 160),
    passengers: Math.min(60, pax), luggage: '', flight_number: '', train_number: '', range: S.pjBud || '',
    preferred_channel: S.pjChan || 'whatsapp', message: lines.join('  •  ').slice(0, 1500),
    consent_processing: '1', consent_marketing: '', company_website: ''
  };
  var key = S.pjKey || uuid(); comp.state.pjKey = key;
  comp.setState({ pjBusy: true, pjErr: '' });
  getToken().then(function (t) {
    payload._fcp_nonce = t;
    return fetch(API_ROOT + 'enquiries', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Idempotency-Key': key }, body: JSON.stringify(payload) });
  }).then(function (res) { return res.json().then(function (j) { return { ok: res.ok, status: res.status, j: j }; }); })
    .then(function (o) {
      if (o.ok && o.j && o.j.success) comp.setState({ pjBusy: false, pjKey: null, pjStep: 6, pjRef: o.j.reference || null, pjWa: o.j.whatsapp_url || WA });
      else if (o.status === 422 && o.j && o.j.errors) { var m = []; for (var f in o.j.errors) m.push(o.j.errors[f]); comp.setState({ pjBusy: false, pjErr: m.join(' ') }); }
      else comp.setState({ pjBusy: false, pjErr: (o.j && o.j.message) || L.eSend });
    }).catch(function () { comp.setState({ pjBusy: false, pjErr: L.eNet }); });
};
API.projVals = function (comp, S) {
  var L = pjL(), st = S.pjStep || 1, k = S.pjKind || 'private', set = function (o) { return function () { o.pjErr = ''; comp.setState(o); }; };
  var chips = function (list, key, vals) {
    return list.map(function (x) { var v = vals ? x[0] : x, lb = vals ? x[1] : x, c = pjChip(S[key] === v), o = {}; o[key] = v; return { label: lb, bg: c.bg, fg: c.fg, bd: c.bd, sel: c.sel, pick: set(o) }; });
  };
  var step = function (key, lab, min, max) {
    var v = S[key] || 0, m = {}, p = {}; m[key] = Math.max(min, v - 1); p[key] = Math.min(max, v + 1);
    return { label: lab[0], sub: lab[1], val: v, minus: set(m), plus: set(p), minusL: L.minus + ' · ' + lab[0], plusL: L.plus + ' · ' + lab[0] };
  };
  var g3 = [], g4 = [];
  if (k === 'corporate') { g3 = [{ label: L.lPart, chips: chips(L.parts.map(function (x) { return x[0]; }), 'pjPart') }, { label: L.lNeed, chips: chips(L.needs, 'pjCNeed') }, { label: L.lFreq, chips: chips(L.freqs, 'pjFreq') }]; g4 = [{ label: L.lAdv, chips: chips(L.advs, 'pjAdv') }, { label: L.lBill, chips: chips(L.bills, 'pjBill') }]; }
  else if (k === 'event') { g3 = [{ label: L.lGuests, chips: chips(L.guests.map(function (x) { return x[0]; }), 'pjGuest') }, { label: L.lType, chips: chips(L.types, 'pjType') }]; g4 = [{ label: L.lAdv, chips: chips(L.advs, 'pjAdv') }, { label: L.lBudEv, chips: chips(L.budsEv, 'pjBud') }, { label: L.lAgency, chips: chips(L.agencies, 'pjAgency') }]; }
  else { g3 = [{ label: L.lOcc, chips: chips(L.occ, 'pjOcc') }]; g4 = [{ label: L.lAdv, chips: chips(L.advs, 'pjAdv') }, { label: L.lBud, chips: chips(L.buds, 'pjBud') }, { label: L.lFly, chips: chips(L.flys, 'pjFly') }]; }
  var first = (FCPV('pj_first') || '').split(' ')[0];
  return {
    pjOpen: S.sheet === 'project', pjT: L,
    pjStepLabel: st > 5 ? L.sent : L.step.replace('{n}', st), pjPct: Math.min(100, st * 20) + '%',
    pjS1: st === 1, pjS2: st === 2, pjS3: st === 3, pjS4: st === 4, pjS5: st === 5, pjS6: st === 6,
    pjKinds: ['private', 'corporate', 'event', 'other'].map(function (x) { var on = S.pjKind === x; return { t: L.kinds[x][0], d: L.kinds[x][1], sel: on ? 'true' : 'false', bg: on ? 'rgba(198,161,91,.14)' : 'transparent', bd: on ? '#C6A15B' : 'rgba(246,241,231,.22)', pick: set({ pjKind: x }) }; }),
    pjPartnerHref: window.FCP_LANG === 'en' ? '/en/partners/' : '/partenaires/',
    pjDests: chips(L.dests, 'pjDest', true), pjDestOther: S.pjDest === 'autre',
    pjMonths: chips(pjMonths(L), 'pjMonth', true), pjMinDate: today(),
    pjQ3: L.q3[k], pjS3t: L.s3[k], pjCorp: k === 'corporate', pjTravel: k === 'private' || k === 'other',
    pjSteppers: [step('pjAd', L.adults, 1, 40), step('pjKid', L.kids, 0, 20), step('pjBb', L.babies, 0, 10)],
    pjG3: g3, pjG4: g4, pjChans: chips(L.chans, 'pjChan', true),
    pjErr: S.pjErr || '', pjHasErr: !!S.pjErr, pjNav: st < 6, pjBack: st > 1, pjNextL: st === 5 ? (S.pjBusy ? L.sending : L.send) : L.next, pjBusy: !!S.pjBusy,
    pjGoBack: set({ pjStep: Math.max(1, st - 1) }),
    pjGoNext: function () { if (st === 5) { API.sendProject2(comp); return; } var e = pjCheck(S, L, st); if (e) { comp.setState({ pjErr: e }); return; } comp.setState({ pjStep: st + 1, pjErr: '' }); var c = document.querySelector('#fcp-home .fcp-pj-card'); if (c) c.scrollTop = 0; },
    pjClose: function () { comp.setState({ sheet: null }); },
    pjThanks: L.thanks.replace('{name}', first ? ', ' + first : ''), pjReply: L.reply.replace('{chan}', L.chanTxt[S.pjChan || 'whatsapp']),
    pjRecap: st === 6 ? pjSummary(S, L) : [], pjRef: S.pjRef || '', pjHasRef: !!S.pjRef, pjWa: S.pjWa || WA,
    pjWaOpen: function () { API.waOpened(S.pjRef); }
  };
};
