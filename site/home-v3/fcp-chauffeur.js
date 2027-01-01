/* French Class Prestige — Application chauffeur (maquette validée : Missions, Planning, Revenus, Documents, Profil). */
(function () {
  'use strict';
  var host = document.getElementById('fcp-chauffeur');
  if (!host) return;

  var q = new URLSearchParams(location.search);
  var R = q.get('r') || '', SIG = q.get('s') || '';
  var DRV = q.get('d') || '', KEY = q.get('k') || '';
  var APP = !!(DRV && KEY);
  var API = '/wp-json/fcp/v1/';
  var MAISON = '+33656898611';

  var RANGE = { c: 'Confort', e: 'Business', s: 'First', v: 'Van', w: 'Van VIP', p: 'Sprinter VIP', g: 'Groupe' };
  var SUB = { transfer: 'Transfert', hourly: 'Mise à disposition', city_tour: 'City tour', excursion: 'Excursion', event: 'Événement' };
  var DAYS = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
  var MONTHS = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
  var ORDER = ['', 'en_route', 'on_site', 'on_board', 'done'];
  var STEPS = ['À préparer', 'En route vers la prise en charge', 'Sur place · en attente du passager', 'Passager à bord', 'Mission terminée'];
  var NEXT = ['Partir vers la prise en charge', 'Je suis sur place · photo', 'Passager à bord', 'Passager déposé'];
  var CHECKS = ['Véhicule propre, intérieur et extérieur', 'Eau fraîche et mouchoirs à bord', 'Panneau nominatif prêt', 'Chargeurs et câbles disponibles', 'Tenue conforme à la charte', 'Siège enfant installé si prévu'];
  var INCIDENTS = ['Retard important (trafic, accident sur la route)', 'Passager absent au rendez-vous', 'Problème avec le véhicule', 'Accident', 'Urgence médicale à bord', 'Autre incident'];
  /* ---------- Langue du chauffeur ----------
     Choix fait dans le Profil > langue enregistrée par la Maison > langue du téléphone. Français ou anglais pour l'interface ;
     la messagerie avec le passager reste traduite dans la langue du chauffeur (français, anglais, portugais, espagnol, arabe, italien, allemand). */
  var CL = (function () {
    var nav = ((navigator.languages && navigator.languages[0]) || navigator.language || 'fr').slice(0, 2).toLowerCase(), st = '';
    try { st = localStorage.getItem('fcpd_lang') || ''; } catch (e) {}
    var l = st === 'fr' || st === 'en' ? st : (nav === 'fr' ? 'fr' : 'en');
    return { lang: l, en: l === 'en', set: !!st };
  })();
  var EN = {
    "Créer mon compte et continuer": "Create my account and continue",
    "Découvrez d’abord ce qui nous rassemble.": "First, discover what brings us together.",
    "Ensuite, dans votre application : vos documents, les photos de votre véhicule et la signature de votre charte d’engagement. La Maison valide votre dossier avant toute mission.": "Next, in your app: your documents, vehicle photos and the signature of your commitment charter. The Maison approves your file before any mission.",
    "Votre compte est créé. Deux étapes avant vos premières missions.": "Your account is created. Two steps before your first missions.",
    "Déposez vos documents et les photos de votre véhicule dans l’onglet Documents, et signez votre charte d’engagement. La Maison vérifie votre dossier, puis vous confie vos premières missions.": "Upload your documents and vehicle photos in the Documents tab, and sign your commitment charter. The Maison checks your file, then assigns your first missions.",
    "Signer ma charte d’engagement": "Sign my commitment charter",
    "Charte d’engagement signée. Merci.": "Commitment charter signed. Thank you.",
    "Mon engagement auprès de la Maison": "My commitment to the Maison",
    "Lire et signer ma charte": "Read and sign my charter",
    "Lire et signer": "Read and sign",
    "Relire la charte et les standards de la Maison": "Read the charter and the Maison’s standards again",
    "Suivi qualité": "Quality follow-up",
    "En cours d’évaluation": "Being evaluated",
    "Formations": "Training",
    "J’ai suivi ce module": "I have completed this module",
    "Ouvrir": "Open",
    "Validée": "Validated",
    "Suivie": "Completed",
    "À suivre": "To do",
    "Envoyer mes observations": "Send my observations",
    "Contester": "Contest",
    "Retour": "Back",
    "Attribution de nouvelles missions suspendue": "New mission assignments suspended",
    "Les missions déjà confiées restent inchangées. La Maison examine la situation avec vous ; vous pouvez transmettre vos observations depuis votre profil.": "Missions already assigned remain unchanged. The Maison is reviewing the situation with you; you can send your observations from your profile.",
    "Écrire à la Maison": "Write to the Maison",
    "Merci. La Maison a bien reçu vos observations.": "Thank you. The Maison has received your observations.",
    "Écrivez vos observations.": "Write your observations.",
    "Invitation personnelle": "Personal invitation",
    "de la part de": "on behalf of",
    "Chauffeur French Class Prestige": "French Class Prestige chauffeur",
    "Rejoindre la Maison": "Join the Maison",
    "1 · La charte": "1 · The charter",
    "2 · Vous": "2 · About you",
    "J’ai lu la Charte Chauffeur French Class Prestige et je m’engage à la respecter.": "I have read the French Class Prestige Chauffeur Charter and commit to upholding it.",
    "Prénom": "First name",
    "Nom": "Last name",
    "Téléphone (WhatsApp)": "Phone (WhatsApp)",
    "E-mail": "E-mail",
    "Société (facultatif)": "Company (optional)",
    "Choisir…": "Choose…",
    "J’accepte la charte et je continue": "I accept the charter and continue",
    "Envoi…": "Sending…",
    "Ensuite, vous déposerez vos documents et les photos de votre véhicule dans votre application. La Maison valide votre dossier avant toute mission.": "Next, you will upload your documents and vehicle photos in your app. The Maison approves your file before any mission.",
    "Invitation indisponible": "Invitation unavailable",
    "Charte chauffeur": "Chauffeur charter",
    "Relire la charte": "Read the charter again",
    "Lire et accepter la charte": "Read and accept the charter",
    "Lisez et acceptez la charte de la Maison.": "Read and accept the Maison’s charter.",
    "La charte a évolué : relisez-la et acceptez la nouvelle version.": "The charter has changed: read and accept the new version.",
    "Recommander un collègue": "Recommend a colleague",
    "Inviter un collègue": "Invite a colleague",
    "Vous connaissez un chauffeur qui a votre niveau d’exigence ? Envoyez-lui votre invitation : il lira notre charte, puis déposera son dossier.": "Know a chauffeur who shares your standards? Send them your invitation: they will read our charter, then submit their file.",
    "Dans l’équipe": "In the team",
    "Dossier en cours": "File under review",
    "En pause": "Paused",
    "Faire découvrir la Maison": "Introduce the Maison",
    "Partager French Class Prestige": "Share French Class Prestige",
    "Partagez French Class Prestige avec votre entourage : vos proches y seront accueillis de votre part.": "Share French Class Prestige with the people around you: they will be welcomed on your behalf.",
    "Supprimer mon compte": "Delete my account",
    "Supprimer définitivement": "Delete permanently",
    "Suppression…": "Deleting…",
    "Annuler": "Cancel",
    "Plus tard": "Later",
    "Fermer": "Close",
    "J’accepte la charte": "I accept the charter",
    "J’ai lu la charte et je m’engage à la respecter.": "I have read the charter and commit to upholding it.",
    "Pour confirmer, tapez SUPPRIMER": "To confirm, type DELETE",
    "Votre fiche, vos coordonnées, votre photo et votre accès à l’application seront supprimés. Cette action est définitive. Si vous avez déjà effectué des missions pour la Maison, vos pièces réglementaires (carte VTC, assurances, permis…) sont conservées le temps que la loi l’impose, dans un classeur privé, puis détruites.": "Your profile, contact details, photo and access to the app will be deleted. This cannot be undone. If you have already carried out missions for the Maison, your regulatory documents (VTC card, insurance, licence…) are kept for the period required by law in a private file, then destroyed.",
    "Seules les courses et les paiements déjà effectués restent dans la comptabilité de la Maison, comme la loi l’impose. Si des missions vous sont encore confiées, demandez d’abord au dispatch de les réattribuer.": "Only completed trips and payments remain in the Maison’s accounts, as required by law. If missions are still assigned to you, first ask dispatch to reassign them.",
    "Votre compte a été supprimé.": "Your account has been deleted.",
    "Vos données ont été effacées. Merci pour le chemin parcouru avec la Maison.": "Your data has been erased. Thank you for the journey with the Maison.",
    "Votre localisation est bloquée": "Your location is blocked",
    "La Maison ne vous voit pas sur la carte.": "The Maison cannot see you on the map.",
    "Position introuvable": "Position not found",
    "Le signal est trop faible pour le moment. La Maison vous verra de nouveau dès qu’il revient.": "The signal is too weak for now. The Maison will see you again as soon as it returns.",
    "iPhone : Réglages › Confidentialité et sécurité › Service de localisation › Safari (ou votre navigateur) › « Lorsque l’app est active ». Revenez ensuite ici.": "iPhone: Settings › Privacy & Security › Location Services › Safari (or your browser) › “While Using the App”. Then come back here.",
    "Android : Paramètres › Applications › Chrome (ou votre navigateur) › Autorisations › Position › Autoriser. Vérifiez aussi que la position du téléphone est activée. Revenez ensuite ici.": "Android: Settings › Apps › Chrome (or your browser) › Permissions › Location › Allow. Also check that the phone’s location is turned on. Then come back here.",
    "Autorisez la position pour ce site dans les réglages de votre navigateur, puis revenez ici.": "Allow location for this site in your browser settings, then come back here.",
    "Ce navigateur ne permet pas la localisation. Ouvrez l’application dans Safari ou Chrome.": "This browser does not support location. Open the app in Safari or Chrome.",
    "J’ai autorisé, réessayer": "I have allowed it, try again",
    "Position partagée avec la Maison jusqu’à la fin de la course. Gardez cette page ouverte : l’envoi s’interrompt si vous passez sur une autre application.": "Your position is shared with the Maison until the end of the job. Keep this page open: sharing pauses if you switch to another app.",
    "Bienvenue dans la Maison": "Welcome to the Maison",
    "Votre candidature": "Your application",
    "Déposer mes documents": "Upload my documents",
    "Déposez vos documents et les photos de votre véhicule dans l’onglet Documents. La Maison vérifie votre dossier, puis vous confie vos premières missions.": "Upload your documents and vehicle photos in the Documents tab. The Maison checks your file, then entrusts you with your first missions.",
    'Missions': 'Jobs', 'Planning': 'Schedule', 'Revenus': 'Earnings', 'Documents': 'Documents', 'Profil': 'Profile', 'Navigation chauffeur': 'Chauffeur navigation', 'French Class Prestige · Chauffeur': 'French Class Prestige · Chauffeur', 'FCP Chauffeur': 'FCP Chauffeur',
    'En service': 'On duty', 'Hors service': 'Off duty', 'Passez en service pour recevoir les courses proposées par la Maison.': 'Go on duty to receive jobs offered by the Maison.', 'Vous êtes en service.': 'You are on duty.', 'Vous êtes hors service.': 'You are off duty.',
    'Installez l’application': 'Install the app', 'Aujourd’hui': 'Today', 'Demain': 'Tomorrow', 'Prochaine': 'Next', 'Terminée': 'Completed', 'Annulée': 'Cancelled', 'Confirmée': 'Confirmed', 'Clôturée': 'Closed', 'À accepter': 'To accept', 'À préparer': 'To prepare',
    'Transfert': 'Transfer', 'Mise à disposition': 'Chauffeur at disposal', 'City tour': 'City tour', 'Excursion': 'Excursion', 'Confort': 'Comfort', 'Business': 'Business', 'First': 'First', 'Van': 'Van', 'Van VIP': 'VIP Van', 'Sprinter VIP': 'VIP Sprinter', 'Groupe': 'Group',
    'Course proposée': 'Job offered', 'J’accepte la course': 'I accept the job', 'Je ne peux pas': 'I can’t', 'Confirmer : je ne peux pas la faire': 'Confirm: I can’t do it', 'J’accepte la mission': 'I accept the job', 'Mission confiée par la Maison': 'Job assigned by the Maison',
    'Confirmez que vous la prenez : la Maison et le client comptent sur vous. Le nom du client, son vol, ses préférences et la messagerie s’affichent dès que vous acceptez.': 'Confirm you are taking it: the Maison and the client are counting on you. The client’s name, flight, preferences and messaging appear once you accept.',
    'Pour vous :': 'For you:', 'Nouvelle course': 'New job', 'Voir la course': 'View the job', 'Plus tard': 'Later',
    'La mission': 'The job', 'Prestation': 'Service', 'Passagers · bagages': 'Passengers · luggage', 'Préférences du passager': 'Passenger preferences', 'Aucune préférence enregistrée.': 'No preference recorded.', 'Accueil nominatif': 'Name-board welcome', 'Passager': 'Passenger',
    'Numéro du passager masqué : écrivez-lui par la messagerie traduite, ou passez par la Maison.': 'Passenger’s number hidden: message them through the translated chat, or go through the Maison.', 'Écrire au passager': 'Message the passenger', 'Écrire au dispatch': 'Message dispatch', 'Appeler la Maison': 'Call the Maison', 'Google Maps': 'Google Maps', 'Waze': 'Waze', 'Retour': 'Back', 'Fermer': 'Close',
    'Fin de la mise à disposition': 'End of the booking', 'Passager déposé · à sa disposition': 'Passenger dropped off · at their disposal', 'Passager déposé · je reste à disposition': 'Passenger dropped off · I remain available', 'Passager de nouveau à bord': 'Passenger back on board',
    'Partir vers la prise en charge': 'Head to the pick-up', 'En route vers la prise en charge': 'On the way to the pick-up', 'Je suis sur place · photo': 'I’m on site · photo', 'Envoyer · Je suis sur place': 'Send · I’m on site', 'Sur place · en attente du passager': 'On site · waiting for the passenger', 'Passager à bord': 'Passenger on board', 'Passager déposé': 'Passenger dropped off',
    'En route': 'On the way', 'Sur place': 'On site', 'À bord': 'On board', 'Prendre la photo': 'Take the photo', 'Reprendre la photo': 'Retake the photo', 'Relevé de votre position…': 'Getting your position…', 'Position enregistrée': 'Position saved', 'Position non disponible': 'Position unavailable',
    'Arrivée enregistrée · la Maison et le passager sont informés.': 'Arrival saved · the Maison and the passenger are informed.',
    'Check-list avant départ · obligatoire': 'Pre-departure checklist · mandatory', 'Check-list à compléter': 'Checklist to complete', 'Véhicule propre, intérieur et extérieur': 'Vehicle clean, inside and out', 'Eau fraîche et mouchoirs à bord': 'Fresh water and tissues on board', 'Chargeurs et câbles disponibles': 'Chargers and cables available',
    'Tenue conforme à la charte': 'Dress code respected', 'Siège enfant installé si prévu': 'Child seat installed if booked', 'Panneau nominatif prêt': 'Name board ready',
    'Compteur du véhicule · obligatoire': 'Vehicle odometer · required', 'Départ (km)': 'Start (km)', 'Arrivée (km)': 'End (km)', 'Photographier le compteur': 'Photograph the odometer', 'Reprendre la photo du compteur': 'Retake the odometer photo', 'Photographiez le compteur à l’arrivée.': 'Photograph the odometer at the end.', 'Indiquez le compteur au départ et à l’arrivée (en km). L’arrivée doit être supérieure au départ.': 'Enter the odometer at the start and at the end (km). The end reading must be higher than the start.',
    'Clôture de la mission': 'Job closure', 'Clôturer la mission': 'Close the job', 'Mission clôturée': 'Job closed', 'Mission clôturée. Merci.': 'Job closed. Thank you.', 'Mission terminée': 'Job completed', 'Mission annulée': 'Job cancelled', 'Attente (min)': 'Waiting (min)', 'Péage (€)': 'Tolls (€)', 'Parking (€)': 'Parking (€)', 'Note pour la Maison': 'Note for the Maison',
    'Une attention remarquée, une préférence nouvelle…': 'A noticed detail, a new preference…', 'Objet oublié dans le véhicule': 'Item left in the vehicle', 'Gardez les tickets de péage et de parking : la Maison peut vous les demander.': 'Keep toll and parking receipts: the Maison may ask for them.',
    'SOS': 'SOS', 'Incident ou urgence': 'Incident or emergency', 'Attention': 'Warning', 'Accident': 'Accident', 'Urgence médicale à bord': 'Medical emergency on board', 'Problème avec le véhicule': 'Vehicle problem', 'Passager absent au rendez-vous': 'Passenger no-show', 'Retard important (trafic, accident sur la route)': 'Major delay (traffic, accident on the road)', 'Autre incident': 'Other incident',
    'Accueil nominatif': 'Name-board welcome', 'Pancarte à la marque de la Maison, au nom du client.': 'Maison-branded sign with the client’s name.', 'Afficher la pancarte': 'Show the sign', 'Modifier': 'Edit', 'Envoyer sur ma tablette': 'Send to my tablet', 'QR code': 'QR code', 'PDF à imprimer': 'Printable PDF', 'Masquer ces boutons': 'Hide these buttons',
    'Avec l’appareil photo de la tablette, visez ce code :': 'With the tablet’s camera, scan this code:', 'la pancarte s’ouvre en plein écran.': 'the sign opens full screen.', 'Copier le lien': 'Copy link', 'Lien copié': 'Link copied', 'Une barre oblique / passe à la ligne': 'A slash / starts a new line', 'Pancarte d’accueil · French Class Prestige': 'Welcome sign · French Class Prestige',
    'Objet oublié par le client': 'Item left by the client', 'Je l’ai retrouvé': 'I found it', 'Il n’est pas dans mon véhicule': 'It isn’t in my vehicle', 'Objet rendu': 'Item returned', 'Merci : le client est prévenu.': 'Thank you: the client has been informed.', 'C’est noté : le client est prévenu.': 'Noted: the client has been informed.', 'Merci, c’est noté.': 'Thank you, noted.',
    'Mon planning': 'My schedule', 'Vos missions confiées par la Maison sur les 30 prochains jours.': 'Your jobs assigned by the Maison over the next 30 days.', 'Semaine': 'Week',
    'Mes revenus': 'My earnings', 'Missions ce mois': 'Jobs this month', 'Auto-factures hebdomadaires': 'Weekly self-billing invoices', 'Aucun relevé pour l’instant': 'No statement yet', 'Récapitulatifs mensuels': 'Monthly statements', 'Aucun récapitulatif pour l’instant': 'No statement yet', 'La Maison vous envoie chaque début de mois le récapitulatif du mois écoulé, par e-mail et ici.': 'At the start of each month, the Maison sends you last month’s statement, by email and here.', 'Récapitulatif d’activité : ce document n’est pas une facture. Un écart ? Écrivez à la Maison.': 'Activity statement: this is not an invoice. A discrepancy? Message the Maison.', 'Le montant de chaque mission, affiché sur sa fiche, est fixé par la Maison. Il figure sur votre récapitulatif du mois.': 'Each job’s amount, shown on its card, is set by the Maison. It appears on your monthly statement.', 'Votre premier relevé arrivera après votre première semaine de missions.': 'Your first statement will arrive after your first week of jobs.',
    'Le montant de chaque mission, affiché sur sa fiche, est fixé par la Maison. Il figure sur votre auto-facture de la semaine.': 'Each job’s amount, shown on its card, is set by the Maison. It appears on your weekly self-billing invoice.',
    'Le mandat d’auto-facturation n’est pas encore signé : la Maison vous le transmet pour que vos relevés puissent être émis.': 'The self-billing mandate is not signed yet: the Maison will send it to you so your statements can be issued.',
    'Mes documents': 'My documents', 'Dossier complet et validé par la Maison.': 'File complete and approved by the Maison.', 'Vos pièces sont en cours de validation par la Maison.': 'Your documents are being reviewed by the Maison.', 'Une pièce a expiré : vous ne recevez plus de courses tant qu’elle n’est pas renouvelée.': 'A document has expired: you will not receive jobs until it is renewed.',
    'Prenez la pièce en photo, bien à plat et lisible, ou envoyez le PDF. La Maison la valide, puis vous êtes prévenu ici 30 jours, puis 7 jours avant chaque échéance.': 'Photograph the document flat and legible, or send the PDF. The Maison approves it, then you are reminded here 30 days and 7 days before each expiry.',
    'Envoyer à la Maison': 'Send to the Maison', 'Envoyée · la Maison la vérifie': 'Sent · the Maison is checking it', 'En validation': 'Under review', 'Reçue par la Maison': 'Received by the Maison', 'Remplacer': 'Replace', 'Mettre à jour': 'Update', 'Expire bientôt': 'Expires soon', 'Pièce expirée': 'Expired document', 'Pièce à renouveler': 'Document to renew',
    'Indiquez la date d’échéance de la pièce.': 'Enter the document’s expiry date.', 'Choisissez la photo ou le PDF de la pièce.': 'Choose the photo or PDF of the document.', 'Pièce envoyée : la Maison la valide.': 'Document sent: the Maison will approve it.', 'Fichier illisible.': 'Unreadable file.', 'PDF trop lourd (8 Mo au plus).': 'PDF too large (8 MB max).',
    'Carte professionnelle VTC': 'VTC professional card', 'Inscription au registre VTC': 'VTC register registration', 'Permis de conduire': 'Driving licence', 'Assurance RC professionnelle': 'Professional liability insurance', 'Assurance transport de personnes à titre onéreux': 'Paid passenger transport insurance', 'Assurance auto du véhicule': 'Vehicle (motor) insurance', 'Carte grise du véhicule': 'Vehicle registration', 'Contrôle technique': 'Roadworthiness test', 'Kbis ou avis INSEE': 'Company registration (Kbis/INSEE)', 'RIB': 'Bank details',
    'Chauffeur de la Maison': 'Maison chauffeur', 'Photo de profil': 'Profile photo', 'Prendre une photo': 'Take a photo', 'Choisir dans mes photos': 'Choose from my photos', 'Le passager vous reconnaît avant même votre arrivée. Photo de face, en tenue, fond neutre ; validée par la Maison avant d’être montrée.': 'The passenger recognises you before you arrive. Front-facing photo, in uniform, neutral background; approved by the Maison before being shown.',
    'Photo envoyée : la Maison la valide avant de la montrer aux passagers.': 'Photo sent: the Maison approves it before showing it to passengers.', 'Nouvelle photo envoyée : en attente de validation par la Maison.': 'New photo sent: awaiting the Maison’s approval.', 'Validée. Le passager la voit avec votre prénom et votre véhicule.': 'Approved. The passenger sees it with your first name and vehicle.', 'Photo illisible.': 'Unreadable photo.', 'Photo illisible. Reprenez la photo.': 'Unreadable photo. Please retake it.',
    'Véhicule': 'Vehicle', 'Immatriculation': 'Registration', 'Langue de la messagerie': 'Messaging language', 'Statut': 'Status', 'Zone': 'Area', 'Paris et Île-de-France': 'Paris and Île-de-France', 'Langue': 'Language', 'Langue · Language': 'Langue · Language',
    'Ce lien est personnel : ne le partagez pas. Pour changer de véhicule ou de langue, écrivez au dispatch.': 'This link is personal: do not share it. To change your vehicle, message dispatch.', 'Ce lien est personnel : ne le partagez pas. Pour changer de véhicule, écrivez au dispatch.': 'This link is personal: do not share it. To change your vehicle, message dispatch.',
    'L’application et la messagerie s’affichent dans cette langue.': 'The app and messaging appear in this language.', 'Français': 'Français', 'English': 'English', 'Anglais': 'English', 'Portugais': 'Portuguese', 'Espagnol': 'Spanish', 'Arabe': 'Arabic', 'Italien': 'Italian', 'Allemand': 'German',
    'Notifications des nouvelles courses': 'New job notifications', 'Langue · Language': 'Langue · Language',
    'Notification': 'Notification', 'Activer': 'Enable', 'Activation…': 'Enabling…', 'Activé. Une notification d’essai arrive dans un instant.': 'Enabled. A test notification will arrive shortly.', 'Activées sur ce téléphone : un son doux et une vibration brève à chaque nouvelle course.': 'Enabled on this phone: a soft sound and a short vibration for each new job.', 'Coupées sur ce téléphone.': 'Off on this phone.', 'Notifications coupées sur ce téléphone.': 'Notifications off on this phone.', 'Activation impossible pour le moment.': 'Cannot enable right now.',
    'Écrivez dans votre langue : le passager lit dans la sienne, et ses réponses vous arrivent traduites.': 'Write in your language: the passenger reads it in theirs, and their replies reach you translated.', 'Envoyer': 'Send', 'Message non envoyé.': 'Message not sent.',
    'Pas de connexion.': 'No connection.', 'Pas de connexion. Réessayez.': 'No connection. Please try again.', 'Pas de connexion. Réessayez dans un instant.': 'No connection. Try again in a moment.', 'Pas de connexion. Réessayez : la photo est conservée.': 'No connection. Try again: the photo is kept.', 'Action impossible.': 'Action not possible.', 'Changement impossible.': 'Change not possible.', 'Envoi impossible.': 'Sending failed.', 'Lien indisponible': 'Link unavailable', 'Lien invalide.': 'Invalid link.', 'Chargement…': 'Loading…',
    'Appareil photo non pris en charge sur ce téléphone.': 'Camera not supported on this phone.', 'Photo non prise en charge sur ce téléphone.': 'Photo not supported on this phone.', 'Copiez ce lien :': 'Copy this link:', 'Date': 'Date', 'Chauffeur': 'Chauffeur', 'La Maison': 'The Maison',
    'Dans Safari : touchez Partager (le carré avec une flèche), puis « Sur l’écran d’accueil ».': 'In Safari: tap Share (the square with an arrow), then “Add to Home Screen”.', 'Dans Safari : menu Fichier › « Ajouter au Dock ».': 'In Safari: File menu › “Add to Dock”.',
    'Dans Chrome : cliquez l’icône d’installation à droite de la barre d’adresse, ou menu ⋮ › « Enregistrer et partager » › « Installer ».': 'In Chrome: click the install icon on the right of the address bar, or menu ⋮ › “Save and share” › “Install”.',
    'Dans Edge : touchez le menu ⋯ en bas, puis « Partager », puis « Sur l’écran d’accueil ».': 'In Edge: tap the ⋯ menu at the bottom, then “Share”, then “Add to Home Screen”.', 'Dans Firefox : touchez le menu ⋮, puis « Installer » (ou « Ajouter à l’écran d’accueil »).': 'In Firefox: tap the ⋮ menu, then “Install” (or “Add to Home Screen”).',
    'Dans Firefox : touchez le menu ☰, puis « Partager », puis « Sur l’écran d’accueil ».': 'In Firefox: tap the ☰ menu, then “Share”, then “Add to Home Screen”.', 'Dans Opera : touchez le menu ⋮, puis « Écran d’accueil ».': 'In Opera: tap the ⋮ menu, then “Home screen”.',
    'Auto-entrepreneur (micro-entreprise)': 'Self-employed (micro-enterprise)', 'Indépendant (entreprise individuelle)': 'Independent (sole trader)', 'Société (SASU, EURL, SARL…)': 'Company (SASU, EURL, SARL…)', 'Salarié': 'Employee', 'Via un gestionnaire de flotte': 'Through a fleet manager', 'Photos du véhicule': 'Vehicle photos', 'Photo du véhicule': 'Vehicle photo', 'Photo du véhicule · avant': 'Vehicle photo · front', 'Photo du véhicule · arrière': 'Vehicle photo · rear', 'Photo du véhicule · côté gauche': 'Vehicle photo · left side', 'Photo du véhicule · côté droit': 'Vehicle photo · right side', 'Photo du véhicule · intérieur (banquette arrière)': 'Vehicle photo · interior (rear seats)', 'Véhicule propre, de jour, en entier dans le cadre : avant, arrière, chaque côté, puis la banquette arrière. Elles sont demandées pour valider votre inscription.': 'Clean vehicle, in daylight, fully in frame: front, rear, each side, then the rear seats. They are required to approve your registration.', 'Validé': 'Approved', 'Expiré': 'Expired', 'À fournir': 'To provide', 'Envoyée · la Maison la vérifie': 'Sent · the Maison is checking it', 'Photo ou PDF de la pièce': 'Photo or PDF of the document', 'Date d’échéance indiquée sur la pièce': 'Expiry date shown on the document', 'Annuler': 'Cancel', 'Envoi…': 'Sending…', 'Pancarte à la marque de la Maison, au nom du client.': 'Maison-branded sign with the client’s name.', 'Particulier': 'Private client', 'Entreprise': 'Corporate', 'Client': 'Client', 'Client habitué': 'Regular client', 'VIP': 'VIP', 'Membre Silver': 'Silver member', 'Membre Gold': 'Gold member', 'Membre Black': 'Black member',
    'Client habitué de la Maison : il connaît nos standards, soyez à la hauteur de ses habitudes.': 'Regular client of the Maison: they know our standards, live up to their habits.',
    'Client VIP : accueil irréprochable, discrétion absolue, 15 minutes d’avance.': 'VIP client: impeccable welcome, absolute discretion, 15 minutes early.',
    'Membre Silver de la Maison : appliquez les attentions du membership.': 'Silver member of the Maison: apply the membership touches.', 'Membre Gold de la Maison : appliquez les attentions du membership.': 'Gold member of the Maison: apply the membership touches.',
    'Membre Black de la Maison : le plus haut niveau d’attention, discrétion absolue.': 'Black member of the Maison: the highest level of attention, absolute discretion.',
    'Température': 'Temperature', 'Ambiance': 'Ambience', 'Silence': 'Silence', 'Conversation': 'Conversation', 'Musique douce': 'Soft music', 'Jazz': 'Jazz', 'Eau à bord': 'Water on board', 'Plate': 'Still', 'Pétillante': 'Sparkling', 'Aucune': 'None',
    'Langue du chauffeur': 'Chauffeur’s language', 'Ouverture de porte': 'Door opening', 'Oui, toujours': 'Yes, always', 'Seulement à l’hôtel': 'Only at the hotel', 'Non merci': 'No thank you', 'Presse à bord': 'Press on board'
  };
  var EN_RX = [
    [/^Pancarte aux couleurs de (.+), au nom du client\.$/, 'Sign in $1’s colours, with the client’s name.'],
    [/^Bonjour, (.+)\.$/, 'Hello, $1.'], [/^Bonsoir, (.+)\.$/, 'Good evening, $1.'], [/^Aujourd’hui · (\d+) missions?$/, function (m, n) { return 'Today · ' + n + ' job' + (+n > 1 ? 's' : ''); }], [/^Demain · (\d+) missions?$/, function (m, n) { return 'Tomorrow · ' + n + ' job' + (+n > 1 ? 's' : ''); }],
    [/^Aujourd’hui à (.+)$/, 'Today at $1'], [/^Demain à (.+)$/, 'Tomorrow at $1'], [/^Mission · (.+)$/, 'Job · $1'], [/^(\d+) pass\.$/, '$1 pax'], [/^(\d+) passagers?$/, function (m, n) { return n + ' passenger' + (+n > 1 ? 's' : ''); }], [/^(\d+) bagages?$/, function (m, n) { return n + ' bag' + (+n > 1 ? 's' : ''); }],
    [/^(\d+) missions? confiées?, d’ici 30 jours$/, function (m, n) { return n + ' job' + (+n > 1 ? 's' : '') + ' assigned, within 30 days'; }], [/^À venir : (.+)$/, 'Upcoming: $1'], [/^\(dont prime (.+)\)$/, '(incl. bonus $1)'], [/^dont prime (.+)$/, 'incl. bonus $1'],
    [/^Course proposée · répondez sous (.+)$/, 'Job offered · reply within $1'], [/^Course proposée · délai écoulé$/, 'Job offered · time is up'], [/^Consigne de la Maison : (.+)$/, 'Maison’s instruction: $1'], [/^Pour vous : (.+)$/, 'For you: $1'],
    [/^Regardez dans votre véhicule\. Si vous le retrouvez, la restitution vous rapporte (.+)\.$/, 'Check your vehicle. If you find it, the return earns you $1.'], [/^Valide jusqu’au (.+)$/, 'Valid until $1'], [/^Expire le (.+)$/, 'Expires on $1'], [/^Expirée le (.+)$/, 'Expired on $1'], [/^Position relevée \(± (.+)\)$/, 'Position taken (± $1)'],
    [/^Mission terminée · (.+)$/, 'Job completed · $1'], [/^Pancarte · (.+)$/, 'Sign · $1'], [/^Vous êtes dans le navigateur d’une autre application\. Ouvrez ce lien dans (.+)$/, 'You are in another app’s browser. Open this link in $1'], [/^Vol (.+)$/, 'Flight $1'], [/^Train (.+)$/, 'Train $1'],
    [/^([^:]+) : (.+)$/, function (m, k, v) { return EN[k] ? EN[k] + ': ' + (EN[v] || v) : m; }],
        [/^★ Ce client vous a choisi comme chauffeur préféré$/, '★ This client chose you as preferred chauffeur'], [/^Client : (.+)$/, 'Client: $1']
  ];
  var DAYS_EN = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'], MONTHS_EN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
  var FR_DL = { dimanche: 'Sunday', lundi: 'Monday', mardi: 'Tuesday', mercredi: 'Wednesday', jeudi: 'Thursday', vendredi: 'Friday', samedi: 'Saturday' };
  var FR_ML = { janvier: 'January', 'février': 'February', mars: 'March', avril: 'April', mai: 'May', juin: 'June', juillet: 'July', 'août': 'August', septembre: 'September', octobre: 'October', novembre: 'November', 'décembre': 'December' };
  function trDate(s) {
    return s.replace(/\b(dimanche|lundi|mardi|mercredi|jeudi|vendredi|samedi)\b/g, function (m) { return FR_DL[m]; }).replace(/\b(janvier|février|mars|avril|mai|juin|juillet|août|septembre|octobre|novembre|décembre)\b/g, function (m) { return FR_ML[m]; })
      .replace(/\b(dim|lun|mar|mer|jeu|ven|sam)\. /g, function (m, d) { return DAYS_EN[['dim', 'lun', 'mar', 'mer', 'jeu', 'ven', 'sam'].indexOf(d)] + ' '; });
  }
  function trSeg(t) {
    var pre = (t.match(/^[★·\s]+/) || [''])[0];
    if (pre) { var r = trSeg(t.slice(pre.length)); return r == null ? null : pre + r; }
    if (EN[t] != null) return EN[t];
    for (var i = 0; i < EN_RX.length; i++) if (EN_RX[i][0].test(t)) return t.replace(EN_RX[i][0], EN_RX[i][1]);
    return null;
  }
  function tr(s) {
    if (!CL.en || !s) return s;
    var t = s.trim(); if (!t) return s;
    var out = trSeg(t);
    if (out == null && /^· /.test(t)) { var r0 = trSeg(t.slice(2)); if (r0 != null) out = '· ' + r0; }
    if (out == null && / · | → /.test(t)) { var sep = t.indexOf(' · ') > 0 ? ' · ' : ' → ', any = false, parts = t.split(sep).map(function (p) { var x = p ? trSeg(p) : null; if (x != null) { any = true; return x; } return p; }); if (any) out = parts.join(sep); }
    if (out == null) out = t;
    out = trDate(out);
    return out === t ? s : s.replace(t, out);
  }
  function trDom(el) {
    if (!CL.en || !el) return;
    var w = document.createTreeWalker(el, NodeFilter.SHOW_TEXT), n, list = [];
    while ((n = w.nextNode())) list.push(n);
    list.forEach(function (x) { if (x.parentNode && /^(SCRIPT|STYLE|TEXTAREA)$/.test(x.parentNode.nodeName)) return; var v = tr(x.nodeValue); if (v !== x.nodeValue) x.nodeValue = v; });
    (el.querySelectorAll ? el.querySelectorAll('[placeholder],[aria-label],[title]') : []).forEach(function (e) { ['placeholder', 'aria-label', 'title'].forEach(function (a) { var v = e.getAttribute(a); if (v) { var t2 = tr(v); if (t2 !== v) e.setAttribute(a, t2); } }); });
  }
  if (CL.en) {
    document.documentElement.lang = 'en';
    var _cf = window.confirm; window.confirm = function (m) { return _cf.call(window, tr(m)); };
    var _al = window.alert; window.alert = function (m) { return _al.call(window, tr(m)); };
    try { new MutationObserver(function (ms) { ms.forEach(function (m) { m.addedNodes.forEach(function (x) { if (x.nodeType === 1) trDom(x); else if (x.nodeType === 3 && x.parentNode) { var v = tr(x.nodeValue); if (v !== x.nodeValue) x.nodeValue = v; } }); if (m.type === 'characterData') { var v2 = tr(m.target.nodeValue); if (v2 !== m.target.nodeValue) m.target.nodeValue = v2; } }); }).observe(document.body, { childList: true, subtree: true, characterData: true }); } catch (e) {}
  }
  var TABS = [
    ['missions', 'Missions', 'M4 6h16M4 12h16M4 18h10'],
    ['planning', 'Planning', 'M4 6.5A1.5 1.5 0 0 1 5.5 5h13A1.5 1.5 0 0 1 20 6.5V20H4zM4 10h16M9 3v4M15 3v4'],
    ['revenus', 'Revenus', 'M5 19V9M12 19V5M19 19v-7'],
    ['docs', 'Documents', 'M7 3h7l4 4v14H7zM14 3v4h4M10 12h5M10 16h5'],
    ['profil', 'Profil', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 20c1.5-4 4.5-6 8-6s6.5 2 8 6']
  ];

  var S = { app: null, err: '', tab: ['missions', 'planning', 'revenus', 'docs', 'profil'].indexOf(q.get('tab')) >= 0 ? q.get('tab') : 'missions', open: null, single: null, busy: false, msg: '', chat: null, chatOpen: false, sending: false, chatErr: '', sos: false, close: { lost: false, wait: '', toll: '', parking: '', note: '' }, prompt: null, photo: null };

  // ---------- Page : l'application prend tout l'écran ----------
  (function () {
    var l = document.createElement('link'); l.rel = 'stylesheet';
    l.href = 'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Jost:wght@300;400;500&display=swap';
    document.head.appendChild(l);
    [['viewport', 'width=device-width, initial-scale=1, viewport-fit=cover'], ['theme-color', '#050E1F'], ['apple-mobile-web-app-capable', 'yes'], ['mobile-web-app-capable', 'yes'], ['apple-mobile-web-app-title', 'FCP Chauffeur'], ['apple-mobile-web-app-status-bar-style', 'black-translucent']].forEach(function (m) {
      var el = document.querySelector('meta[name="' + m[0] + '"]') || document.createElement('meta'); el.name = m[0]; el.content = m[1]; document.head.appendChild(el);
    });
    var css = document.createElement('style');
    css.textContent = [
      'html,body{background:#050E1F!important;overscroll-behavior:none}',
      '#fcpd{position:fixed;inset:0;z-index:2147483000;background:#050E1F;color:#F6F1E7;font-family:Jost,system-ui,sans-serif;-webkit-font-smoothing:antialiased;display:flex;justify-content:center}',
      '#fcpd *{box-sizing:border-box}',
      '#fcpd .wrap{position:relative;width:100%;max-width:480px;height:100%;overflow:hidden}',
      '#fcpd .scroll{position:absolute;inset:0 0 calc(82px + env(safe-area-inset-bottom)) 0;overflow-y:auto;-webkit-overflow-scrolling:touch;scrollbar-width:none}',
      '#fcpd .scroll::-webkit-scrollbar{display:none}',
      '#fcpd .pg{padding:calc(30px + env(safe-area-inset-top)) 20px 28px;display:flex;flex-direction:column;gap:14px}',
      '#fcpd .k{font-size:10px;letter-spacing:2.5px;text-transform:uppercase;color:#C9A867}',
      '#fcpd .serif{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400}',
      '#fcpd h1{margin:0;font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:30px;line-height:1.05}',
      '#fcpd .sub{font-size:13px;font-weight:300;color:rgba(246,241,231,.75)}',
      '#fcpd .card{display:flex;gap:14px;width:100%;padding:16px;border-radius:8px;border:1px solid rgba(246,241,231,.12);background:rgba(246,241,231,.04);color:#F6F1E7;font:inherit;text-align:left;cursor:pointer}',
      '#fcpd .card.next{border-color:#B08D4F;background:rgba(176,141,79,.1)}',
      '#fcpd .card.done{opacity:.55}',
      '#fcpd .card .t{display:flex;flex-direction:column;gap:2px;width:54px;flex:0 0 auto}',
      '#fcpd .card .t b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:24px;line-height:1}',
      '#fcpd .card .t small{font-size:10px;color:rgba(246,241,231,.6)}',
      '#fcpd .card .m{display:flex;flex-direction:column;gap:4px;flex:1;min-width:0}',
      '#fcpd .card .m span{font-size:15px}',
      '#fcpd .card .m em{font-style:normal;font-size:12px;font-weight:300;color:rgba(246,241,231,.78)}',
      '#fcpd .card .st{font-size:10px;letter-spacing:1px;text-transform:uppercase;white-space:nowrap;color:#C9A867}',
      '#fcpd .card .st{display:flex;flex-direction:column;align-items:flex-end;gap:4px}',
      '#fcpd .geo{display:flex;flex-direction:column;gap:6px;padding:14px 16px;border-radius:10px;border:1px solid #C9A867;background:#FBF3E2;color:#0B1F3A;font-size:13px;line-height:1.45}',
      '#fcpd .geo b{font-weight:500;font-size:16px}',
      '#fcpd .geo.bad{background:#FBECE9;border-color:#9A3A2C}',
      '#fcpd .geo.bad b{color:#9A3A2C}',
      '#fcpd .geo button{min-height:44px;margin-top:4px;border-radius:8px;border:0;background:#9A3A2C;color:#fff;font:500 14px Jost,sans-serif}',
      '#fcpd .geook{font-size:12px;line-height:1.45;color:#2f6b4f}',
      '#fcpd .duty{display:flex;align-items:center;gap:14px;padding:14px 16px;border-radius:10px;border:1px solid rgba(201,168,103,.45);background:rgba(255,255,255,.04)}',
      '#fcpd .duty.on{background:rgba(47,107,79,.25);border-color:#4f9b77}',
      '#fcpd .duty .dl{flex:1;display:flex;flex-direction:column;gap:3px}',
      '#fcpd .duty .dl b{font-weight:500;font-size:16px}',
      '#fcpd .duty .dl small{font-size:12px;opacity:.75;line-height:1.4}',
      '#fcpd .duty .sw{flex:0 0 auto;width:54px;height:32px;border-radius:16px;border:1px solid #C9A867;background:transparent;position:relative;padding:0}',
      '#fcpd .duty .sw i{position:absolute;top:3px;left:3px;width:24px;height:24px;border-radius:12px;background:#C9A867;transition:left .2s}',
      '#fcpd .duty.on .sw{background:#2f6b4f;border-color:#4f9b77}',
      '#fcpd .duty.on .sw i{left:25px;background:#F6F1E7}',
      '#fcpd .card .st .pay{font-family:"Cormorant Garamond",serif;font-size:19px;letter-spacing:0;text-transform:none;font-weight:500;color:inherit}',
      '#fcpd .tags{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px}',
      '#fcpd .tag{font-size:10px;padding:3px 8px;border-radius:10px;border:1px solid rgba(201,168,103,.6);color:#C9A867}',
      '#fcpd .tag.msg{background:#C9A867;color:#0B1F3A;border-color:#C9A867}',
      '#fcpd .row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:14px 16px;border-radius:8px;background:rgba(246,241,231,.05)}',
      '#fcpd .row .l{display:flex;flex-direction:column;gap:2px}',
      '#fcpd .row .l span{font-size:14px}',
      '#fcpd .row .l small{font-size:12px;font-weight:300;color:rgba(246,241,231,.7)}',
      '#fcpd .line{display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:54px;border-bottom:1px solid rgba(246,241,231,.1)}',
      '#fcpd .line .v{font-size:13px;color:#C9A867;text-align:right}',
      '#fcpd .pill{font-size:11px;padding:4px 10px;border-radius:10px;white-space:nowrap}',
      '#fcpd .pill.ok{background:rgba(70,140,90,.18);color:#9FD1AE}',
      '#fcpd .pill.soon{background:rgba(176,141,79,.22);color:#E2C58A}',
      '#fcpd .pill.bad{background:rgba(154,58,44,.28);color:#F0B3A8}',
      '#fcpd .ghost{height:34px;padding:0 12px;border-radius:17px;border:1px solid #C6A15B;background:transparent;color:#C9A867;font:inherit;font-size:12px;text-decoration:none;display:inline-flex;align-items:center;cursor:pointer}',
      '#fcpd .kpis{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}',
      '#fcpd .kpi{padding:12px;border-radius:8px;background:rgba(246,241,231,.06);display:flex;flex-direction:column;gap:4px}',
      '#fcpd .kpi b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:26px}',
      '#fcpd .kpi small{font-size:11px;font-weight:300;color:rgba(246,241,231,.7)}',
      '#fcpd .note{font-size:11px;font-weight:300;line-height:1.5;color:rgba(246,241,231,.65)}',
      '#fcpd .wide{height:50px;border:1px solid #C6A15B;border-radius:2px;background:transparent;color:#F6F1E7;font:inherit;font-size:12px;letter-spacing:1.5px;text-transform:uppercase;display:flex;align-items:center;justify-content:center;text-decoration:none;cursor:pointer}',
      '#fcpd .avatar{width:60px;height:60px;border-radius:30px;background:#0B1F3A;border:1px solid #B08D4F;display:flex;align-items:center;justify-content:center;font-family:"Cormorant Garamond",Georgia,serif;font-size:26px;color:#C9A867;flex:0 0 auto}',
      '#fcpd nav{position:absolute;left:0;right:0;bottom:0;height:calc(82px + env(safe-area-inset-bottom));padding-bottom:calc(18px + env(safe-area-inset-bottom));background:#0B1F3A;border-top:1px solid rgba(198,161,91,.25);display:grid;grid-template-columns:repeat(5,minmax(0,1fr))}',
      '#fcpd nav button{background:transparent;border:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;font:inherit;font-size:10px;letter-spacing:1px;text-transform:uppercase;color:rgba(246,241,231,.55);cursor:pointer}',
      '#fcpd nav button[aria-current="page"]{color:#C9A867}',
      '#fcpd .inst{padding:14px 16px;border-radius:8px;border:1px solid #C6A15B;background:rgba(198,161,91,.12);font-size:13px;line-height:1.5}',
      '#fcpd .inst button{margin-top:8px}',
      '#fcpd .err{color:#F0B3A8;font-size:13px}',
      // Fiche mission (ivoire)
      '#fcpd .sheet{position:absolute;inset:0;background:#F6F1E7;color:#0B1F3A;overflow-y:auto;scrollbar-width:none;z-index:5}',
      '#fcpd .sheet::-webkit-scrollbar{display:none}',
      '#fcpd .sh{background:#0B1F3A;color:#F6F1E7;padding:calc(18px + env(safe-area-inset-top)) 20px 22px;display:flex;flex-direction:column;gap:10px}',
      '#fcpd .back{align-self:flex-start;width:44px;height:44px;margin-left:-10px;background:transparent;border:0;color:#F6F1E7;display:flex;align-items:center;justify-content:center;cursor:pointer}',
      '#fcpd .bars{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:4px;margin-top:6px}',
      '#fcpd .bars i{height:3px;border-radius:2px;background:rgba(246,241,231,.2)}',
      '#fcpd .bars i.on{background:#B08D4F}',
      '#fcpd .sb{padding:18px 20px calc(120px + env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:18px}',
      '#fcpd .kd{font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#7A5C2B}',
      '#fcpd .white{display:flex;flex-direction:column;gap:8px;padding:14px;background:#fff;border:1px solid #B08D4F;border-radius:8px}',
      '#fcpd .white span{font-size:14px;font-weight:300}',
      '#fcpd .navy{display:flex;flex-direction:column;gap:6px;padding:14px;background:#0B1F3A;color:#F6F1E7;border-radius:8px}',
      '#fcpd .navy span{font-size:14px;font-weight:300;line-height:1.45}',
      '#fcpd .kv{display:flex;justify-content:space-between;gap:12px;min-height:44px;align-items:center;border-bottom:1px solid rgba(11,31,58,.1);font-size:14px}',
      '#fcpd .kv b{font-weight:400;text-align:right}',
      '#fcpd .chk{display:flex;align-items:center;gap:12px;min-height:48px;width:100%;background:transparent;border:0;border-bottom:1px solid rgba(11,31,58,.1);padding:0;font:inherit;font-size:14px;color:#0B1F3A;text-align:left;cursor:pointer}',
      '#fcpd .chk i{width:22px;height:22px;border-radius:4px;border:1px solid #0B1F3A;display:flex;align-items:center;justify-content:center;font-style:normal;font-size:13px;color:#F6F1E7;flex:0 0 auto}',
      '#fcpd .chk.on i{background:#0B1F3A}',
      '#fcpd .grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}',
      '#fcpd .act{min-height:64px;border-radius:8px;border:1px solid rgba(11,31,58,.2);background:transparent;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;text-decoration:none;font:inherit;font-size:12px;color:#0B1F3A;cursor:pointer;position:relative}',
      '#fcpd .act .dot{position:absolute;top:8px;right:10px;width:9px;height:9px;border-radius:50%;background:#B08D4F}',
      '#fcpd .foot{position:fixed;left:50%;transform:translateX(-50%);width:100%;max-width:480px;bottom:0;padding:14px 20px calc(18px + env(safe-area-inset-bottom));background:#F6F1E7;border-top:1px solid rgba(11,31,58,.1);display:flex;gap:10px;z-index:6}',
      '#fcpd .sos{width:56px;height:56px;flex:0 0 auto;border-radius:28px;border:1px solid #7A2E22;background:transparent;color:#7A2E22;font:inherit;font-size:11px;letter-spacing:1px;cursor:pointer}',
      '#fcpd .go{flex:1;height:56px;border:0;border-radius:2px;background:#0B1F3A;color:#F6F1E7;font:inherit;font-size:13px;letter-spacing:2px;text-transform:uppercase;cursor:pointer}',
      '#fcpd .go[disabled]{background:rgba(11,31,58,.2);color:rgba(11,31,58,.6);cursor:default}',
      '#fcpd .fld{display:flex;flex-direction:column;gap:6px;font-size:10px;letter-spacing:2px;text-transform:uppercase;color:#7A5C2B}',
      '#fcpd .fld input,#fcpd .fld textarea{border:1px solid rgba(11,31,58,.25);border-radius:4px;background:#fff;font:inherit;font-size:15px;color:#0B1F3A;padding:10px;text-transform:none;letter-spacing:0;resize:none}',
      '#fcpd .fees{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}',
      '#fcpd .ov{position:absolute;inset:0;background:rgba(5,14,31,.6);z-index:10;display:flex;align-items:flex-end}',
      '#fcpd .bs{width:100%;max-height:92%;overflow-y:auto;background:#F6F1E7;color:#0B1F3A;border-radius:22px 22px 0 0;padding:18px 20px calc(26px + env(safe-area-inset-bottom));display:flex;flex-direction:column;gap:10px}',
      '#fcpd .bs .wide{background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A}#fcpd .bs .ghost{color:#0B1F3A}',
      '#fcpd .inc{min-height:50px;padding:0 14px;border:1px solid rgba(122,46,34,.35);border-radius:6px;background:#fff;color:#7A2E22;font:inherit;font-size:14px;text-align:left;cursor:pointer}',
      '#fcpd .link{height:44px;background:transparent;border:0;font:inherit;font-size:13px;color:#0B1F3A;text-decoration:underline;cursor:pointer}',
      '#fcpd .msgs{display:flex;flex-direction:column;gap:8px;min-height:120px}',
      '#fcpd .bub{max-width:82%;padding:10px 13px;font-size:14px;line-height:1.45;font-weight:300;border-radius:14px 14px 14px 2px;background:#fff;align-self:flex-start}',
      '#fcpd .bub.me{align-self:flex-end;background:#0B1F3A;color:#F6F1E7;border-radius:14px 14px 2px 14px}',
      '#fcpd .bub.mai{align-self:center;background:transparent;border:1px solid rgba(122,92,43,.4);font-size:13px}',
      '#fcpd .bub small{display:block;margin-top:4px;font-size:10px;opacity:.6}',
      '#fcpd .bub i{display:block;font-style:normal;font-size:12px;opacity:.6;margin-top:4px}',
      '#fcpd .send{display:flex;gap:8px;align-items:center;padding:6px 6px 6px 14px;background:#fff;border:1px solid rgba(11,31,58,.12);border-radius:8px}',
      '#fcpd .send input{flex:1;height:40px;border:0;background:transparent;font:inherit;font-size:15px;color:#0B1F3A;outline:none}',
      '#fcpd .send button{width:44px;height:44px;border-radius:22px;border:0;background:#0B1F3A;color:#C9A867;display:flex;align-items:center;justify-content:center;cursor:pointer}',
      '#fcpd .cam{display:flex;align-items:center;justify-content:center;gap:10px;height:56px;border-radius:2px;background:#0B1F3A;color:#F6F1E7;font-size:13px;letter-spacing:2px;text-transform:uppercase;cursor:pointer;position:relative;overflow:hidden}',
      '#fcpd .cam input{position:absolute;inset:0;opacity:0;cursor:pointer}',
      '#fcpd .cam.ghost{background:transparent;color:#0B1F3A;border:1px solid rgba(11,31,58,.3)}',
      '#fcpd .prev{width:100%;border-radius:8px;display:block}',
      '#fcpd .gps{font-size:12px;font-weight:300;color:rgba(11,31,58,.75)}',
      '#fcpd .toast{position:absolute;left:50%;transform:translateX(-50%);bottom:calc(100px + env(safe-area-inset-bottom));background:#0B1F3A;color:#F6F1E7;border-left:3px solid #C6A15B;padding:10px 16px;font-size:13px;z-index:20;border-radius:2px;max-width:90%}'
    ].join('\n');
    document.head.appendChild(css);
  })();
  var app = document.createElement('div'); app.id = 'fcpd'; document.body.appendChild(app);
  host.style.display = 'none';

  // ---------- Outils ----------
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function iso(d) { return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2); }
  function today() { return (S.app && S.app.today) || iso(new Date()); }
  function addDays(s, n) { var d = new Date(s + 'T12:00:00'); d.setDate(d.getDate() + n); return iso(d); }
  function dayName(s) { var d = new Date(s + 'T12:00:00'); var t = today(); if (s === t) return 'Aujourd’hui'; if (s === addDays(t, 1)) return 'Demain'; var n = DAYS[d.getDay()]; return n.charAt(0).toUpperCase() + n.slice(1) + ' ' + d.getDate() + ' ' + MONTHS[d.getMonth()]; }
  function shortDate(s) { if (!s) return ''; var d = new Date(s + 'T12:00:00'); return d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear(); }
  function hm(isoStr) { if (!isoStr) return ''; var d = new Date(isoStr); return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2); }
  /* Événement en mise à disposition : l'invité est déposé, le chauffeur reste disponible, puis le reprend. */
  function dispo(m) { return !!(m.event && m.hours); }
  function step(m) { var st = m && m.ride ? m.ride.status : ''; var i = ORDER.indexOf(st || ''); return i < 0 ? 0 : i; }
  function closed(m) { return !!(m && m.ride && m.ride.close); }
  function eur(v) { return Number(v || 0).toLocaleString('fr-FR', { style: 'currency', currency: 'EUR' }); }
  function wa(text) { return 'https://wa.me/' + MAISON.replace(/\D/g, '') + '?text=' + encodeURIComponent(text); }
  function first(n) { return String(n || '').split(' ')[0]; }
  function toast(t) { S.msg = t; render(); clearTimeout(toast.h); toast.h = setTimeout(function () { S.msg = ''; render(); }, 2600); }
  function svg(d, w) { return '<svg width="' + (w || 22) + '" height="' + (w || 22) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path d="' + d + '"></path></svg>'; }
  function items() { return (S.app && S.app.items) || []; }
  function find(ref) { if (S.single && S.single.reference === ref) return S.single; return items().filter(function (x) { return x.reference === ref; })[0] || null; }
  function tags(m) {
    var t = [];
    if (m.range) t.push(RANGE[m.range] || m.range);
    if (m.sub && m.sub !== 'transfer') t.push(SUB[m.sub] || m.sub);
    if (m.hours) t.push(m.hours + ' h');
    if (m.flight) t.push('Vol ' + m.flight);
    if (m.train) t.push('Train ' + m.train);
    if (m.passengers) t.push(m.passengers + ' pass.');
    return t;
  }
  function stLabel(m, isNext) {
    if (m.cancelled) return ['Annulée', 'rgba(240,179,168,.9)'];
    var s = step(m);
    if (s === 4) return [closed(m) ? 'Clôturée' : 'Terminée', 'rgba(246,241,231,.5)'];
    if (s > 0) return [['', 'En route', 'Sur place', 'À bord'][s], '#C9A867'];
    return [isNext ? 'Prochaine' : 'Confirmée', isNext ? '#C9A867' : 'rgba(246,241,231,.75)'];
  }
  function card(m, isNext) {
    var st = stLabel(m, isNext), s = step(m);
    return '<button type="button" class="card' + (isNext ? ' next' : '') + (s === 4 || m.cancelled ? ' done' : '') + '" data-open="' + esc(m.reference) + '">' +
      '<span class="t"><b>' + esc(m.time || '—') + '</b><small>' + esc(m.hours ? m.hours + ' h' : (SUB[m.sub] || 'Transfert')) + '</small></span>' +
      '<span class="m"><span>' + esc(m.name || 'Passager') + (m.tier && m.tier !== 'standard' ? ' <b style="color:#C9A867;font-weight:500;font-size:11px;letter-spacing:.08em">★ ' + esc(m.clientKind.split(' · ').pop()) + '</b>' : '') + '</span><em>' + esc(m.origin || '') + (m.destination ? ' → ' + esc(m.destination) : '') + '</em>' +
      '<span class="tags">' + tags(m).map(function (x) { return '<span class="tag">' + esc(x) + '</span>'; }).join('') + (m.unread ? '<span class="tag msg">Nouveau message</span>' : '') + '</span></span>' +
      '<span class="st" style="color:' + (m.accepted === false && !m.cancelled ? '#C9A867' : st[1]) + '">' + esc(m.accepted === false && !m.cancelled ? 'À accepter' : st[0]) + (m.pay != null && !m.cancelled ? '<b class="pay">' + esc(eur(m.pay)) + '</b>' : '') + '</span></button>';
  }

  // ---------- Onglets ----------
  function tabMissions() {
    var A = S.app, D = A.driver, t = today();
    var list = items().filter(function (m) { return m.date === t; });
    var nextIdx = -1;
    list.forEach(function (m, i) { if (nextIdx < 0 && step(m) < 4 && !m.cancelled) nextIdx = i; });
    var h = '<div class="pg"><div style="display:flex;flex-direction:column;gap:2px"><span class="k">French Class Prestige · Chauffeur</span><h1>Bonjour, ' + esc(first(D.name)) + '.</h1></div>';
    h += geoAlert() + liveCard();
    h += pushCard();
    h += installCard();
    if (D.dossier === 'blocked') h += '<div class="inst"><b>Dossier à mettre à jour</b><br>Une pièce a expiré : la Maison ne peut plus vous affecter de courses. Voir l’onglet Documents.</div>';
    else h += docAlert();
    h += '<span class="sub">Aujourd’hui · ' + list.length + ' mission' + (list.length > 1 ? 's' : '') + (D.vehicle ? ' · ' + esc(D.vehicle) : '') + (D.plate ? ' · ' + esc(D.plate) : '') + '</span>';
    if (!list.length) h += '<div class="row"><div class="l"><span>Aucune mission aujourd’hui</span><small>La Maison vous prévient sur WhatsApp dès qu’une course vous est confiée.</small></div></div>';
    list.forEach(function (m, i) { h += card(m, i === nextIdx); });
    var later = items().filter(function (m) { return m.date > t && !m.cancelled; }).slice(0, 3);
    if (later.length) { h += '<span class="k" style="margin-top:8px">À venir</span>'; later.forEach(function (m) { h += '<div style="display:flex;flex-direction:column;gap:6px"><span class="sub" style="font-size:12px">' + esc(dayName(m.date)) + '</span>' + card(m, false) + '</div>'; }); }
    return h + '</div>';
  }
  function tabPlanning() {
    var t = today(), by = {};
    items().forEach(function (m) { if (m.date >= t && !m.cancelled) (by[m.date] = by[m.date] || []).push(m); });
    var days = Object.keys(by).sort();
    var h = '<div class="pg"><h1>Mon planning</h1><span class="sub">Vos missions confiées par la Maison sur les 30 prochains jours.</span>';
    if (!days.length) h += '<div class="row"><div class="l"><span>Rien de prévu pour l’instant</span><small>Vos prochaines missions apparaîtront ici.</small></div></div>';
    days.forEach(function (d) {
      var l = by[d];
      h += '<div class="row" data-day="' + d + '"><div class="l"><span>' + esc(dayName(d)) + '</span><small>' + esc(l[0].time) + (l.length > 1 ? ' – ' + esc(l[l.length - 1].time) : '') + ' · ' + l.map(function (m) { return first(m.name) || 'Passager'; }).join(', ') + '</small></div><span style="font-size:12px;color:#C9A867">' + l.length + '</span></div>';
      l.forEach(function (m) { h += card(m, false); });
    });
    return h + '</div>';
  }
  function tabRevenus() {
    var t = today(), mon = new Date(t + 'T12:00:00'); mon.setDate(mon.getDate() - ((mon.getDay() + 6) % 7));
    var wk = iso(mon), mo = t.slice(0, 7);
    var done = items().filter(function (m) { return step(m) === 4 && !m.cancelled; });
    var n = function (f) { return done.filter(f).length; };
    var st = (S.app.statements || []);
    var sum = function (f) { var x = done.filter(f), v = 0, k = 0; x.forEach(function (m) { if (m.pay != null) { v += +m.pay; k++; } }); return k ? eur(v) : ''; };
    var ahead = items().filter(function (m) { return m.date >= t && step(m) < 4 && !m.cancelled && m.pay != null; }), aheadV = 0; ahead.forEach(function (m) { aheadV += +m.pay; });
    var h = '<div class="pg"><h1>Mes revenus</h1><div class="kpis">' +
      '<div class="kpi"><span class="k">Aujourd’hui</span><b>' + n(function (m) { return m.date === t; }) + '</b><small>' + (sum(function (m) { return m.date === t; }) || 'missions') + '</small></div>' +
      '<div class="kpi"><span class="k">Semaine</span><b>' + n(function (m) { return m.date >= wk && m.date <= t; }) + '</b><small>' + (sum(function (m) { return m.date >= wk && m.date <= t; }) || 'missions') + '</small></div>' +
      '<div class="kpi"><span class="k">' + esc(MONTHS[new Date(t + 'T12:00:00').getMonth()]) + '</span><b>' + n(function (m) { return m.date.slice(0, 7) === mo; }) + '</b><small>' + (sum(function (m) { return m.date.slice(0, 7) === mo; }) || 'missions') + '</small></div></div>' +
      (ahead.length ? '<div class="row"><div class="l"><span>À venir : ' + esc(eur(aheadV)) + '</span><small>' + ahead.length + ' mission' + (ahead.length > 1 ? 's' : '') + ' confiée' + (ahead.length > 1 ? 's' : '') + ', d’ici 30 jours</small></div></div>' : '') +
      '<span class="note">Le montant de chaque mission, affiché sur sa fiche, est fixé par la Maison. Il figure sur votre récapitulatif du mois.</span>' +
      '<span class="k" style="margin-top:6px">Récapitulatifs mensuels</span>';
    var rc = S.app.recaps || [];
    if (!rc.length) h += '<div class="row"><div class="l"><span>Aucun récapitulatif pour l’instant</span><small>La Maison vous envoie chaque début de mois le récapitulatif du mois écoulé, par e-mail et ici.</small></div></div>';
    rc.forEach(function (x) {
      var open = S.rcOpen === x.month;
      h += '<button type="button" class="row" data-rc="' + esc(x.month) + '" style="width:100%;text-align:left;background:none;border-left:0;border-right:0;border-top:0;color:inherit;font:inherit"><div class="l"><span>' + esc(x.label.charAt(0).toUpperCase() + x.label.slice(1)) + '</span><small>' + x.count + ' mission' + (x.count > 1 ? 's' : '') + ' · reçu le ' + esc(shortDate(x.sent_at.slice(0, 10))) + '</small></div><span style="font-size:14px;color:#C9A867">' + eur(x.total) + '</span></button>';
      if (open) {
        (x.lines || []).forEach(function (l) {
          var more = []; if (l.fees && l.fees.toll) more.push('péage ' + eur(l.fees.toll)); if (l.fees && l.fees.parking) more.push('parking ' + eur(l.fees.parking)); if (l.fees && l.fees.wait) more.push('attente ' + l.fees.wait + ' min');
          more = more.concat(l.extras || []);
          h += '<div class="row" style="padding-left:14px"><div class="l"><span style="font-size:13px">' + esc(shortDate(l.date)) + ' · ' + esc(l.time) + ' · ' + esc(l.type + (l.range ? ' · ' + l.range : '')) + '</span><small>' + esc(l.route) + (more.length ? ' · ' + esc(more.join(' · ')) : '') + '</small></div><span style="font-size:13px">' + eur(l.amount) + '</span></div>';
        });
      }
    });
    h += '<span class="note">Récapitulatif d’activité : ce document n’est pas une facture. Un écart ? Écrivez à la Maison.</span>';
    return h + '</div>';
  }
  function tabDocs() {
    var D = S.app.driver, docs = D.docs || [], U = S.up || {};
    var todo = docs.filter(function (d) { return d.state !== 'ok' && !d.pending; }).length;
    var h = '<div class="pg"><h1>Mes documents</h1><span class="sub">' + (D.dossier === 'ok' ? 'Dossier complet et validé par la Maison.' : D.dossier === 'blocked' ? 'Une pièce a expiré : vous ne recevez plus de courses tant qu’elle n’est pas renouvelée.' : todo ? todo + ' pièce' + (todo > 1 ? 's demandent' : ' demande') + ' votre attention.' : 'Vos pièces sont en cours de validation par la Maison.') + '</span>';
    docs.forEach(function (d, i) {
      if (/^veh_/.test(d.key) && !(i && /^veh_/.test(docs[i - 1].key))) h += '<h2 style="font-size:20px;margin:22px 0 4px">Photos du véhicule</h2><span class="sub" style="margin-bottom:6px">Véhicule propre, de jour, en entier dans le cadre : avant, arrière, chaque côté, puis la banquette arrière. Elles sont demandées pour valider votre inscription.</span>';
      var M = d.pending ? ['En validation', 'soon', 'Envoyée · la Maison la vérifie'] : { ok: ['Validé', 'ok', d.expires ? 'Valide jusqu’au ' + shortDate(d.expires) : 'Reçue par la Maison'], soon: ['Expire bientôt', 'soon', 'Expire le ' + shortDate(d.expires)], expired: ['Expiré', 'bad', 'Expirée le ' + shortDate(d.expires)], todo: ['À fournir', 'bad', 'À fournir'] }[d.state];
      var open = U.doc === d.key;
      h += '<div class="line" style="flex-wrap:wrap"><div class="l" style="display:flex;flex-direction:column;gap:2px"><span style="font-size:14px">' + esc(d.label) + '</span><small style="font-size:11px;font-weight:300;color:rgba(246,241,231,.65)">' + esc(M[2]) + '</small></div>' +
        '<span style="display:flex;gap:6px;align-items:center"><span class="pill ' + M[1] + '">' + M[0] + '</span>' +
        (open ? '' : '<button type="button" class="ghost" data-updoc="' + d.key + '">' + (d.state === 'todo' && !d.pending ? 'Envoyer' : d.pending ? 'Remplacer' : 'Mettre à jour') + '</button>') + '</span>';
      if (open) {
        h += '<div style="flex-basis:100%;display:flex;flex-direction:column;gap:10px;margin-top:10px;padding:12px;border:1px solid rgba(198,161,91,.5);border-radius:8px">' +
          (/^veh_/.test(d.key) ? '<label style="display:flex;flex-direction:column;gap:6px;font-size:12px;color:#C9A867">Photo du véhicule<input type="file" accept="image/*" capture="environment" data-docfile="1" style="color:#F6F1E7"></label>' : '<label style="display:flex;flex-direction:column;gap:6px;font-size:12px;color:#C9A867">Photo ou PDF de la pièce<input type="file" accept="image/*,application/pdf" data-docfile="1" style="color:#F6F1E7"></label>') +
          (U.name ? '<small style="font-size:12px">' + esc(U.name) + '</small>' : '') +
          (d.withDate ? '<label style="display:flex;flex-direction:column;gap:6px;font-size:12px;color:#C9A867">Date d’échéance indiquée sur la pièce<input type="date" data-docexp="1" value="' + esc(U.exp || '') + '" min="' + today() + '" style="height:42px;border-radius:6px;border:1px solid rgba(246,241,231,.3);background:transparent;color:#F6F1E7;padding:0 10px"></label>' : '') +
          (U.err ? '<small style="color:#F0B4A8">' + esc(U.err) + '</small>' : '') +
          '<span style="display:flex;gap:8px"><button type="button" class="wide" data-senddoc="' + d.key + '"' + (U.busy ? ' disabled' : '') + '>' + (U.busy ? 'Envoi…' : 'Envoyer à la Maison') + '</button><button type="button" class="ghost" data-updoc="">Annuler</button></span></div>';
      }
      h += '</div>';
    });
    return h + '<span class="note">Prenez la pièce en photo, bien à plat et lisible, ou envoyez le PDF. La Maison la valide, puis vous êtes prévenu ici 30 jours, puis 7 jours avant chaque échéance.</span></div>';
  }
  function docAlert() {
    var D = S.app && S.app.driver; if (!D || !D.docs) return '';
    var due = D.docs.filter(function (d) { return !d.pending && (d.state === 'soon' || d.state === 'expired'); });
    if (!due.length) return '';
    var d0 = due[0], exp = d0.state === 'expired';
    return '<div class="inst"' + (exp ? ' style="border-color:#E08A7A;background:rgba(224,138,122,.12)"' : '') + '><b>' + (exp ? 'Pièce expirée' : 'Pièce à renouveler') + '</b><br>' + esc(d0.label) + (exp ? ' a expiré le ' : ' expire le ') + shortDate(d0.expires) + (due.length > 1 ? ' · et ' + (due.length - 1) + ' autre' + (due.length > 2 ? 's' : '') : '') + '.<br><button type="button" class="ghost" data-tab="docs">Envoyer la nouvelle pièce</button></div>';
  }
  function pickDoc(file) {
    var U = S.up; if (!U || !file) return;
    U.err = ''; U.data = null; U.name = file.name || '';
    if (file.type === 'application/pdf') {
      if (file.size > 7.5 * 1024 * 1024) { U.err = 'PDF trop lourd (8 Mo au plus).'; render(); return; }
      var fr = new FileReader(); fr.onload = function () { U.data = String(fr.result); render(); }; fr.onerror = function () { U.err = 'Fichier illisible.'; render(); }; fr.readAsDataURL(file); return;
    }
    var url = URL.createObjectURL(file), im = new Image();
    im.onload = function () {
      var w = im.naturalWidth || im.width, hh = im.naturalHeight || im.height, k = Math.min(1, 2000 / Math.max(w, hh));
      var cv = document.createElement('canvas'); cv.width = Math.round(w * k); cv.height = Math.round(hh * k);
      var cx = cv.getContext('2d'); URL.revokeObjectURL(url); if (!cx) { U.err = 'Photo non prise en charge sur ce téléphone.'; render(); return; }
      cx.drawImage(im, 0, 0, cv.width, cv.height); U.data = cv.toDataURL('image/jpeg', 0.85); render();
    };
    im.onerror = function () { U.err = 'Photo illisible. Reprenez la photo.'; render(); };
    im.src = url;
  }
  function sendDoc(key) {
    var U = S.up, d = (S.app.driver.docs || []).filter(function (x) { return x.key === key; })[0]; if (!U || !d) return;
    var ex = document.querySelector('[data-docexp]'); if (ex) U.exp = ex.value;
    if (!U.data) { U.err = 'Choisissez la photo ou le PDF de la pièce.'; render(); return; }
    if (d.withDate && !U.exp) { U.err = 'Indiquez la date d’échéance de la pièce.'; render(); return; }
    U.busy = true; U.err = ''; render();
    fetch(API + 'driver/document', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ d: DRV, k: KEY, doc: key, file: U.data, expires: U.exp || '' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.ok) { S.app.driver = Object.assign(S.app.driver, j.driver); S.up = null; toast('Pièce envoyée : la Maison la valide.'); } else { U.busy = false; U.err = (j && j.message) || 'Envoi impossible.'; render(); } })
      .catch(function () { U.busy = false; U.err = 'Pas de connexion. Réessayez.'; render(); });
  }
  function tabProfil() {
    var D = S.app.driver, t = today();
    var month = items().filter(function (m) { return step(m) === 4 && m.date.slice(0, 7) === t.slice(0, 7); }).length;
    var LG = { fr: 'Français', en: 'Anglais', pt: 'Portugais', es: 'Espagnol', ar: 'Arabe', it: 'Italien', de: 'Allemand' };
    var rows = [['Véhicule', D.vehicle || '—'], ['Immatriculation', D.plate || '—'], ['Langue de la messagerie', LG[D.lang] || 'Français'], ['Statut', (D.status || '—') + (D.company ? ' · ' + D.company : '')], ['Zone', 'Paris et Île-de-France'], ['Missions ce mois', String(month)]];
    var av = D.photo === 'ok' ? '<img alt="" src="' + API + 'driver/photo?d=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY) + '&v=' + (S.pv || 0) + '" style="width:100%;height:100%;border-radius:30px;object-fit:cover">' : esc(first(D.name).charAt(0) || 'C');
    var h = '<div class="pg"><div style="display:flex;align-items:center;gap:14px"><span class="avatar" style="overflow:hidden">' + av + '</span><span style="display:flex;flex-direction:column;gap:2px"><span class="serif" style="font-size:28px;line-height:1">' + esc(D.name) + '</span><span class="sub" style="font-size:12px">Chauffeur de la Maison</span></span></div>';
    h += '<div class="row" style="flex-direction:column;align-items:stretch;gap:10px"><div class="l"><span>Photo de profil</span><small>' +
      (S.pmsg ? esc(S.pmsg) : D.photoPending ? 'Nouvelle photo envoyée : en attente de validation par la Maison.' : D.photo === 'ok' ? 'Validée. Le passager la voit avec votre prénom et votre véhicule.' : 'Le passager vous reconnaît avant même votre arrivée. Photo de face, en tenue, fond neutre ; validée par la Maison avant d’être montrée.') + '</small></div>' +
      (S.pbusy ? '<span class="ghost" style="align-self:flex-start;height:38px;display:inline-flex;align-items:center">Envoi…</span>' :
      '<div style="display:flex;gap:8px;flex-wrap:wrap">' +
        '<label class="ghost" style="position:relative;overflow:hidden;height:38px;display:inline-flex;align-items:center">Prendre une photo<input type="file" accept="image/*" capture="user" data-avatar="1" style="position:absolute;inset:0;opacity:0"></label>' +
        '<label class="ghost" style="position:relative;overflow:hidden;height:38px;display:inline-flex;align-items:center">Choisir dans mes photos<input type="file" accept="image/*" data-avatar="1" style="position:absolute;inset:0;opacity:0"></label>' +
      '</div>') + '</div>';
    rows.forEach(function (r) { h += '<div class="line"><span style="font-size:14px">' + esc(r[0]) + '</span><span class="v">' + esc(r[1]) + '</span></div>'; });
    h += pushRow();
    h += '<a class="wide" style="margin-top:8px" target="_blank" rel="noopener" href="' + esc(wa('Bonjour, ici ' + D.name + '. ')) + '">Écrire au dispatch</a>';
    h += '<a class="wide" href="tel:' + MAISON + '">Appeler la Maison</a>';
    h += '<div class="row" style="flex-direction:column;align-items:stretch;gap:10px"><div class="l"><span>Langue · Language</span></div><div style="display:flex;gap:8px"><button type="button" data-lang="fr" aria-pressed="' + !CL.en + '" style="' + (CL.en ? 'height:44px;border-radius:22px;border:1px solid #C6A15B;background:transparent;color:#C9A867;font:inherit;font-size:13px;cursor:pointer;flex:1' : 'height:44px;border-radius:22px;border:1px solid #C6A15B;background:#C6A15B;color:#0B1F3A;font:inherit;font-size:13px;font-weight:500;cursor:pointer;flex:1') + '">Français</button><button type="button" data-lang="en" aria-pressed="' + CL.en + '" style="' + (CL.en ? 'height:44px;border-radius:22px;border:1px solid #C6A15B;background:#C6A15B;color:#0B1F3A;font:inherit;font-size:13px;font-weight:500;cursor:pointer;flex:1' : 'height:44px;border-radius:22px;border:1px solid #C6A15B;background:transparent;color:#C9A867;font:inherit;font-size:13px;cursor:pointer;flex:1') + '">English</button></div><span style="font-size:12px;color:rgba(246,241,231,.72)">L’application et la messagerie s’affichent dans cette langue.</span></div>';
    h += profileNet(D);
    h += '<span class="note">Ce lien est personnel : ne le partagez pas. Pour changer de véhicule, écrivez au dispatch.</span>';
    return h + '</div>';
  }
  // Installation guidée selon le téléphone et le navigateur (Safari, Chrome, Edge, Firefox, Samsung, Opera…).
  function installHow() {
    var ua = navigator.userAgent, ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var v = /OS (\d+)_(\d+)/.exec(ua), iosOk = !v || +v[1] > 16 || (+v[1] === 16 && +v[2] >= 4);
    var inApp = /FBAN|FBAV|Instagram|LinkedInApp|GmailApp|GSA\/|Line\/|Snapchat|WhatsApp|; wv\)/i.test(ua);
    if (inApp) return { open: true, t: 'Vous êtes dans le navigateur d’une autre application. Ouvrez ce lien dans ' + (ios ? 'Safari' : 'Chrome') + ' (menu ⋯ › « Ouvrir dans le navigateur »), puis installez l’application.' };
    if (ios) {
      if (/EdgiOS/.test(ua)) return iosOk ? { t: 'Dans Edge : touchez le menu ⋯ en bas, puis « Partager », puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/CriOS/.test(ua)) return iosOk ? { t: 'Dans Chrome : touchez l’icône Partager (en haut, dans la barre d’adresse), puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/FxiOS/.test(ua)) return iosOk ? { t: 'Dans Firefox : touchez le menu ☰, puis « Partager », puis « Sur l’écran d’accueil ».' } : { open: true, t: 'Sur cette version d’iPhone, l’installation se fait depuis Safari : ouvrez-y ce lien, puis Partager › « Sur l’écran d’accueil ».' };
      if (/OPiOS|DuckDuckGo|Brave/.test(ua)) return { t: 'Touchez « Partager » dans le menu du navigateur, puis « Sur l’écran d’accueil ». Si l’option manque, ouvrez ce lien dans Safari.', open: true };
      return { t: 'Dans Safari : touchez Partager (le carré avec une flèche), puis « Sur l’écran d’accueil ».' };
    }
    if (/android/i.test(ua)) {
      if (/EdgA/.test(ua)) return { t: 'Dans Edge : touchez le menu ⋯ en bas, puis « Ajouter au téléphone » (ou « Installer l’application »).' };
      if (/SamsungBrowser/.test(ua)) return { t: 'Dans Samsung Internet : touchez le menu ☰, puis « Ajouter la page à » › « Écran d’accueil ».' };
      if (/Firefox/.test(ua)) return { t: 'Dans Firefox : touchez le menu ⋮, puis « Installer » (ou « Ajouter à l’écran d’accueil »).' };
      if (/OPR|Opera/.test(ua)) return { t: 'Dans Opera : touchez le menu ⋮, puis « Écran d’accueil ».' };
      return { t: 'Dans Chrome : touchez le menu ⋮, puis « Installer l’application » (ou « Ajouter à l’écran d’accueil »).' };
    }
    if (/Edg\//.test(ua)) return { t: 'Dans Edge : cliquez l’icône « Installer » dans la barre d’adresse, ou menu ⋯ › Applications › « Installer cette application ».' };
    if (/Firefox/.test(ua)) return { open: true, t: 'Firefox sur ordinateur n’installe pas les applications web : ouvrez ce lien dans Chrome, Edge ou Safari.' };
    if (/Chrome/.test(ua)) return { t: 'Dans Chrome : cliquez l’icône d’installation à droite de la barre d’adresse, ou menu ⋮ › « Enregistrer et partager » › « Installer ».' };
    if (/Safari/.test(ua)) return { t: 'Dans Safari : menu Fichier › « Ajouter au Dock ».' };
    return { t: 'Ouvrez le menu de votre navigateur et choisissez « Installer » ou « Ajouter à l’écran d’accueil ».' };
  }
  function copyLink(btn) {
    var u = location.href, done = function () { btn.textContent = 'Lien copié'; setTimeout(function () { btn.textContent = 'Copier le lien'; }, 2000); };
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(u).then(done, function () { window.prompt('Copiez ce lien :', u); });
    else window.prompt('Copiez ce lien :', u);
  }
  function installCard() {
    var standalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone;
    if (standalone) return '';
    var h = installHow();
    return '<div class="inst"><b>Installez l’application</b><br>' + (S.prompt ? 'Ajoutez-la à votre écran d’accueil pour l’ouvrir en un geste.<br><button type="button" class="ghost" data-install="1">Installer</button>' : esc(h.t) +
      (h.open ? '<br><button type="button" class="ghost" data-copylink="1">Copier le lien</button>' : '')) + '</div>';
  }

  // ---------- Notifications : nouvelle course (son doux, une seule fois) ----------
  var PUSH = { ok: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window, on: false, busy: false, msg: '', reg: null };
  var AC = null;
  function pcreds() { return 'd=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY); }
  function pushApi(body) {
    return fetch(API + 'driver/push?' + pcreds(), body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : { cache: 'no-store' }).then(function (r) { return r.json(); });
  }
  function ub64(s) { s = s.replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) s += '='; var b = atob(s), u = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) u[i] = b.charCodeAt(i); return u; }
  function pushInit() {
    if (!APP || !('serviceWorker' in navigator)) return;
    if (!PUSH.ok) { navigator.serviceWorker.register('/?fcp_sw=1', { scope: '/' }).catch(function () {}); return; } // installation possible même sans notifications
    navigator.serviceWorker.register('/?fcp_sw=1', { scope: '/' }).then(function (reg) { PUSH.reg = reg; return reg.pushManager.getSubscription(); }).then(function (sub) {
      PUSH.on = !!sub && Notification.permission === 'granted';
      if (PUSH.on) pushApi({ action: 'on', sub: sub.toJSON() });
      if (S.app && !S.open) render();
    }).catch(function () { PUSH.ok = false; });
    navigator.serviceWorker.addEventListener('message', function (e) {
      var d = e.data || {};
      if (d.fcpPush) loadApp(true);
      if (d.fcpOpen && d.fcpOpen.ref) { S.open = d.fcpOpen.ref; S.alert = null; loadApp(true); }
    });
  }
  function pushOn(test) {
    if (!PUSH.reg) return;
    PUSH.busy = true; PUSH.msg = ''; render();
    Notification.requestPermission().then(function (perm) {
      if (perm !== 'granted') throw new Error('denied');
      return pushApi().then(function (k) { return PUSH.reg.pushManager.getSubscription().then(function (sub) { return sub || PUSH.reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: ub64(k.key) }); }); });
    }).then(function (sub) { return pushApi({ action: 'test', sub: sub.toJSON() }); }).then(function (j) {
      PUSH.busy = false; PUSH.on = !!j.on;
      PUSH.msg = j.ok ? 'Activé. Une notification d’essai arrive dans un instant.' : (j.message || 'Activation impossible pour le moment.');
      render();
    }).catch(function (e) {
      PUSH.busy = false;
      PUSH.msg = e && e.message === 'denied' ? 'Les notifications sont bloquées. Autorisez-les dans les réglages du téléphone, puis réessayez.' : 'Activation impossible pour le moment.';
      render();
    });
  }
  function pushOff() {
    if (!PUSH.reg) return;
    PUSH.reg.pushManager.getSubscription().then(function (sub) { if (!sub) return; pushApi({ action: 'off', sub: sub.toJSON() }); return sub.unsubscribe(); })
      .then(function () { PUSH.on = false; PUSH.msg = 'Notifications coupées sur ce téléphone.'; render(); });
  }
  function pushCard() {
    if (!APP || PUSH.on) return '';
    var ios = /iphone|ipad|ipod/i.test(navigator.userAgent), st = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone;
    if (!PUSH.ok) return ios && !st ? '<div class="inst"><b>Recevoir les nouvelles courses</b><br>Installez d’abord l’application sur l’écran d’accueil, puis ouvrez-la : vous pourrez activer les notifications.</div>' : '';
    return '<div class="inst"><b>Recevoir les nouvelles courses</b><br>Une notification avec un son doux dès que la Maison vous confie une course, même téléphone verrouillé.' +
      (PUSH.msg ? '<br><span style="opacity:.8">' + esc(PUSH.msg) + '</span>' : '') +
      '<br><button type="button" class="ghost" data-push="on"' + (PUSH.busy ? ' disabled' : '') + '>' + (PUSH.busy ? 'Activation…' : 'Activer') + '</button></div>';
  }
  function pushRow() {
    if (!APP || !PUSH.ok) return '';
    return '<div class="row" style="flex-direction:column;align-items:stretch;gap:10px"><div class="l"><span>Notifications des nouvelles courses</span><small>' +
      esc(PUSH.msg || (PUSH.on ? 'Activées sur ce téléphone : un son doux et une vibration brève à chaque nouvelle course.' : 'Coupées sur ce téléphone.')) + '</small></div>' +
      '<div style="display:flex;gap:8px;flex-wrap:wrap">' + (PUSH.on ? '<button type="button" class="ghost" data-push="test">Tester</button><button type="button" class="ghost" data-push="off">Couper</button>' : '<button type="button" class="ghost" data-push="on">Activer</button>') + '</div></div>';
  }
  function chime() {
    try {
      var C = window.AudioContext || window.webkitAudioContext; if (!C) return;
      AC = AC || new C(); if (AC.state === 'suspended') AC.resume();
      [[659.25, 0], [880, 0.22]].forEach(function (n) {
        var o = AC.createOscillator(), g = AC.createGain(), t0 = AC.currentTime + n[1];
        o.type = 'sine'; o.frequency.value = n[0];
        g.gain.setValueAtTime(0.0001, t0); g.gain.exponentialRampToValueAtTime(0.16, t0 + 0.02); g.gain.exponentialRampToValueAtTime(0.0001, t0 + 1.4);
        o.connect(g); g.connect(AC.destination); o.start(t0); o.stop(t0 + 1.5);
      });
    } catch (e) {}
    try { if (navigator.vibrate) navigator.vibrate([180]); } catch (e) {}
  }
  function unlockAudio() { try { var C = window.AudioContext || window.webkitAudioContext; if (C && !AC) AC = new C(); if (AC && AC.state === 'suspended') AC.resume(); } catch (e) {} }
  // Nouvelles courses repérées à l'ouverture ou pendant que l'application est ouverte.
  function seenKey() { return 'fcpd_seen_' + DRV; }
  function checkNew() {
    if (!S.app) return;
    var t = today(), live = items().filter(function (m) { return m.date >= t && !m.cancelled; }).map(function (m) { return m.reference; });
    var seen = null; try { seen = JSON.parse(localStorage.getItem(seenKey()) || 'null'); } catch (e) {}
    try { localStorage.setItem(seenKey(), JSON.stringify(live)); } catch (e) {}
    if (!seen) return; // première ouverture : rien à signaler
    var fresh = live.filter(function (r) { return seen.indexOf(r) < 0; });
    if (fresh.length && !S.open) { S.alert = { ref: fresh[0], n: fresh.length }; chime(); }
  }
  function payLine(m) { return m.pay != null ? 'Pour vous : <b style="font-weight:500">' + esc(eur(m.pay)) + '</b>' + (m.bonus > 0 ? ' <span style="font-size:12px;opacity:.8">(dont prime ' + esc(eur(m.bonus)) + ')</span>' : '') : '<span style="opacity:.8">Montant communiqué par la Maison</span>'; }
  function confirmBlock(m) {
    if (m.accepted !== false || m.cancelled) return '';
    var no = S.declineAsk === m.reference;
    return '<div class="white" style="border-left:3px solid #C9A867;gap:10px"><span class="kd">Mission confiée par la Maison</span><span style="font-size:16px">' + payLine(m) + '</span>' +
      '<span style="font-size:13px;opacity:.8">Confirmez que vous la prenez : la Maison et le client comptent sur vous. Le nom du client, son vol, ses préférences et la messagerie s’affichent dès que vous acceptez.</span>' +
      '<button type="button" class="wide" data-confirm="1" data-ref="' + esc(m.reference) + '" style="background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A"' + (S.busy ? ' disabled' : '') + '>J’accepte la mission</button>' +
      '<button type="button" class="ghost" data-confirm="0" data-ref="' + esc(m.reference) + '"' + (S.busy ? ' disabled' : '') + '>' + (no ? 'Confirmer : je ne peux pas la faire' : 'Je ne peux pas') + '</button></div>';
  }
  /* Pancarte d'accueil nominative : à l'écran (téléphone en paysage, écran maintenu allumé) ou en PDF à imprimer. */
  var SIGN_TPL = '/wp-content/plugins/fcp-horizon-bridge/assets/img/sign-template.jpg';
  function signBtn(m) {
    if (m.masked || m.accepted === false || m.cancelled || !m.name) return '';
    return '<div class="white" style="gap:8px"><span class="kd">Accueil nominatif</span><span style="font-size:13px;opacity:.8">' + (m.brand ? 'Pancarte aux couleurs de ' + esc(m.brand.name) + ', au nom du client.' : 'Pancarte à la marque de la Maison, au nom du client.') + '</span>' +
      '<button type="button" class="wide" data-sign="' + esc(m.reference) + '" style="background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A">Afficher la pancarte</button></div>';
  }
  var SIGN = { lock: null };
  function signOpen(ref) {
    var m = find(ref); if (!m) return;
    var name = SIGN.name && SIGN.ref === ref ? SIGN.name : String(m.name || '').toUpperCase();
    var lines = name.split(/\s*\/\s*/).filter(Boolean).slice(0, 2);
    SIGN.ref = ref; SIGN.name = name;
    var el = document.getElementById('fcp-sign') || document.body.appendChild(Object.assign(document.createElement('div'), { id: 'fcp-sign' }));
    var pdf = API + 'driver/sign?r=' + encodeURIComponent(m.reference) + '&s=' + encodeURIComponent(m.sig) + '&name=' + encodeURIComponent(name);
    el.setAttribute('style', 'position:fixed;inset:0;z-index:2147483000;background:#01071A;color:#F6F1E7;display:flex;align-items:center;justify-content:center;box-sizing:border-box');
    // Le modèle habituel de la Maison (cadre or, blason orné) ; le nom s'inscrit dans la zone libre, en lettres d'or.
    var bw = 'min(100vw, calc(100vh * 1.4165))', longest = Math.max.apply(null, lines.map(function (l) { return l.length; }).concat([4]));
    var fs = Math.min(lines.length > 1 ? 9.5 : 12, 125 / longest);
    var B = m.brand;
    if (B) el.style.background = '#ffffff';
    el.innerHTML = (B
      // Marque blanche : pancarte aux couleurs du client (logo, nom dans sa couleur, filet d'accent).
      ? '<div style="width:' + bw + ';aspect-ratio:1.4142;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4cqw;container-type:inline-size;border-top:1.4cqw solid ' + esc(B.primary) + ';box-sizing:border-box;background:#fff">' +
        (B.logo ? '<img src="' + esc(B.logo) + '" alt="" style="max-height:16cqw;max-width:50cqw;object-fit:contain">' : '<span style="font:400 6cqw Georgia,serif;color:' + esc(B.primary) + '">' + esc(B.name) + '</span>') +
        '<div style="width:22cqw;height:.5cqw;background:' + esc(B.accent) + '"></div><div id="fcp-sign-name" style="display:flex;flex-direction:column;align-items:center;color:' + esc(B.primary) + ';font-family:Georgia,\'Times New Roman\',serif;font-weight:700;line-height:1.08;font-size:' + Math.min(lines.length > 1 ? 9 : 11, 118 / longest) + 'cqw;text-align:center">' +
        lines.map(function (l) { return '<span style="white-space:nowrap">' + esc(l) + '</span>'; }).join('') + '</div></div>'
      : '<div style="position:relative;width:' + bw + ';aspect-ratio:1493/1054;background:url(' + SIGN_TPL + ') center/100% 100% no-repeat;container-type:inline-size">' +
      '<div id="fcp-sign-name" style="position:absolute;left:7%;right:7%;top:42%;bottom:30%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#FAD554;font-family:Georgia,\'Times New Roman\',serif;font-weight:700;line-height:1.05;font-size:' + fs + 'cqw;text-align:center">' +
      lines.map(function (l) { return '<span style="white-space:nowrap">' + esc(l) + '</span>'; }).join('') + '</div></div>') +
      '<div id="fcp-sign-bar" style="position:absolute;left:0;right:0;bottom:0;display:flex;gap:8px;justify-content:center;flex-wrap:wrap;padding:10px;background:rgba(0,0,0,.35)">' +
      '<input id="fcp-sign-in" value="' + esc(name) + '" maxlength="60" placeholder="M. LUAN / Mme CAROLINA" title="Une barre oblique / passe à la ligne" style="flex:1;min-width:160px;max-width:360px;padding:10px;border-radius:6px;border:1px solid #31476a;background:#13294a;color:#fff;font:16px Jost">' +
      '<button type="button" data-signact="apply" style="padding:10px 14px;border:0;border-radius:6px;background:#C6A15B;color:#0B1F3A;font:500 13px Jost">Modifier</button>' +
      (m.signUrl ? '<button type="button" data-signact="share" style="padding:10px 14px;border:0;border-radius:6px;background:#F6F1E7;color:#0B1F3A;font:500 13px Jost">Envoyer sur ma tablette</button><button type="button" data-signact="qr" style="padding:10px 14px;border:1px solid rgba(246,241,231,.4);border-radius:6px;background:transparent;color:#F6F1E7;font:500 13px Jost">QR code</button>' : '') +
      '<a href="' + pdf + '" target="_blank" rel="noopener" style=""padding:10px 14px;border-radius:6px;border:1px solid #C6A15B;color:#F6F1E7;font:500 13px Jost;text-decoration:none">PDF à imprimer</a>' +
      '<button type="button" data-signact="hide" style="padding:10px 14px;border:1px solid rgba(246,241,231,.4);border-radius:6px;background:transparent;color:#F6F1E7;font:500 13px Jost">Masquer ces boutons</button>' +
      '<button type="button" data-signact="close" style="padding:10px 14px;border:1px solid rgba(246,241,231,.4);border-radius:6px;background:transparent;color:#F6F1E7;font:500 13px Jost">Fermer</button></div>';
    el.onclick = function (e) {
      var b = e.target.closest('[data-signact]'), bar = document.getElementById('fcp-sign-bar');
      if (!b) { if (bar) bar.style.display = 'flex'; return; }
      var a = b.getAttribute('data-signact');
      if (a === 'apply') { SIGN.name = document.getElementById('fcp-sign-in').value.trim() || String(m.name || '').toUpperCase(); signOpen(ref); }
      else if (a === 'share') { signShare(m, name); }
      else if (a === 'qr') { signQR(m, name); }
      else if (a === 'qrclose') { var q = document.getElementById('fcp-sign-qr'); if (q) q.remove(); }
      else if (a === 'hide') { e.stopPropagation(); bar.style.display = 'none'; }
      else if (a === 'close') { el.remove(); try { if (document.fullscreenElement) document.exitFullscreen(); } catch (x) {} try { if (SIGN.lock) SIGN.lock.release(); } catch (x) {} SIGN.lock = null; }
    };
    try { if (!document.fullscreenElement && el.requestFullscreen) el.requestFullscreen().then(function () { try { screen.orientation.lock('landscape'); } catch (x) {} }).catch(function () {}); } catch (x) {}
    try { if (navigator.wakeLock && !SIGN.lock) navigator.wakeLock.request('screen').then(function (l) { SIGN.lock = l; }).catch(function () {}); } catch (x) {}
  }
  /* Envoyer la pancarte sur une tablette : partage du téléphone (AirDrop sur iPhone, Partage à proximité en Wi-Fi/Bluetooth sur Android),
     ou QR code que la tablette scanne avec son appareil photo. La tablette ouvre la pancarte en plein écran. */
  function signUrl(m, name) { return m.signUrl + (name ? '&n=' + encodeURIComponent(name) : ''); }
  function signShare(m, name) {
    var url = signUrl(m, name);
    if (navigator.share) { navigator.share({ title: 'Pancarte · ' + name, text: 'Pancarte d’accueil · French Class Prestige', url: url }).catch(function () {}); return; }
    signQR(m, name);
  }
  function signQR(m, name) {
    var url = signUrl(m, name), el = document.getElementById('fcp-sign'); if (!el) return;
    var draw = function () {
      var box = document.getElementById('fcp-sign-qr') || el.appendChild(Object.assign(document.createElement('div'), { id: 'fcp-sign-qr' }));
      box.setAttribute('style', 'position:absolute;inset:0;background:rgba(1,7,26,.92);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;color:#F6F1E7;font:15px Jost,sans-serif;text-align:center;padding:20px');
      var svg = '';
      try { var q = window.qrcode(0, 'M'); q.addData(url); q.make(); svg = q.createSvgTag(6, 2); } catch (x) {}
      box.innerHTML = '<div style="background:#fff;padding:10px;border-radius:8px;line-height:0">' + (svg || '') + '</div><div>Avec l’appareil photo de la tablette, visez ce code :<br>la pancarte s’ouvre en plein écran.</div>' +
        '<div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center"><button type="button" data-signact="copy" data-url="' + esc(url) + '" style="padding:10px 14px;border:1px solid #C6A15B;border-radius:6px;background:transparent;color:#F6F1E7;font:500 13px Jost">Copier le lien</button>' +
        '<button type="button" data-signact="qrclose" style="padding:10px 14px;border:0;border-radius:6px;background:#C6A15B;color:#0B1F3A;font:500 13px Jost">Fermer</button></div>';
      box.querySelector('[data-signact="copy"]').onclick = function (e) { e.stopPropagation(); try { navigator.clipboard.writeText(url); e.target.textContent = 'Lien copié'; } catch (x) {} };
    };
    if (window.qrcode) { draw(); return; }
    var sc = document.createElement('script'); sc.src = 'https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js'; sc.onload = draw; sc.onerror = draw; document.head.appendChild(sc);
  }
  /* Objet oublié par un client : le chauffeur vérifie son véhicule, puis rapporte l'objet une fois la restitution réglée. */
  function lostBlock(m) {
    var L = m.lost; if (!L || L.state === 'returned' || L.state === 'not_found') return '';
    var b = function (step, label, dark) { return '<button type="button" class="wide' + (dark ? '' : ' ghost') + '" data-lost="' + step + '" data-ref="' + esc(m.reference) + '" data-sig="' + esc(m.sig) + '"' + (dark ? ' style="background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A"' : '') + (S.busy ? ' disabled' : '') + '>' + label + '</button>'; };
    return '<div class="white" style="border-left:3px solid #C9A867;gap:10px"><span class="kd">Objet oublié par le client</span><span style="font-size:16px">' + esc(L.object) + '</span>' +
      (L.state === 'requested' ? '<span style="font-size:13px;opacity:.8">Regardez dans votre véhicule. Si vous le retrouvez, la restitution vous rapporte ' + String(L.pay).replace('.', ',') + ' €.</span>' + b('found', 'Je l’ai retrouvé', true) + b('not_found', 'Il n’est pas dans mon véhicule') : '') +
      (L.state === 'found' ? '<span style="font-size:13px;opacity:.8">Merci. Le client règle la restitution : vous recevez l’adresse dès que c’est fait. Gardez l’objet en lieu sûr.</span>' : '') +
      (L.state === 'paid' ? '<span style="font-size:13px;opacity:.8">Restitution réglée : ' + String(L.pay).replace('.', ',') + ' € pour vous. Rapportez l’objet à : <b>' + esc(L.address) + '</b>' + (L.when ? ' (' + esc(L.when) + ')' : '') + '.</span>' + b('returned', 'Objet rendu', true) : '') + '</div>';
  }
  function lostStep(ref, sig, step) {
    S.busy = true; render();
    fetch(API + 'driver/lost', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: ref, s: sig, step: step }) }).then(function (r) { return r.json(); }).then(function (j) {
      S.busy = false; S.msg = j && j.ok ? (step === 'found' ? 'Merci : le client est prévenu.' : step === 'returned' ? 'Merci, c’est noté.' : 'C’est noté : le client est prévenu.') : ((j && j.message) || 'Action impossible.');
      setTimeout(function () { S.msg = ''; render(); }, 4000); loadApp(true);
    }).catch(function () { S.busy = false; S.msg = 'Pas de connexion. Réessayez.'; render(); });
  }
  function confirmMission(ref, yes) {
    if (!yes && S.declineAsk !== ref) { S.declineAsk = ref; render(); return; }
    S.busy = true; S.declineAsk = ''; render();
    fetch(API + 'driver/confirm?' + pcreds(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ref: ref, accept: yes }) }).then(function (r) { return r.json(); }).then(function (j) {
      S.busy = false; S.alert = null; if (!yes) S.open = null;
      S.msg = (j && j.message) || ''; setTimeout(function () { S.msg = ''; render(); }, 4000);
      loadApp(true);
    }).catch(function () { S.busy = false; S.msg = 'Pas de connexion. Réessayez.'; render(); });
  }
  function alertSheet() {
    var m = S.alert && find(S.alert.ref); if (!m) return '';
    return '<div class="ov" data-ovclose="1"><div class="bs" style="gap:12px;text-align:center;align-items:center"><span class="k">Nouvelle course' + (S.alert.n > 1 ? ' · ' + S.alert.n + ' nouvelles' : '') + '</span>' +
      '<span class="serif" style="font-size:30px;line-height:1.1">' + esc(dayName(m.date)) + (m.time ? ' · ' + esc(m.time) : '') + '</span>' +
      '<span style="font-size:15px">' + esc([m.origin, m.destination].filter(Boolean).join(' → ')) + '</span>' +
      '<span style="font-size:15px">' + payLine(m) + '</span>' +
      (m.accepted === false ? '<button type="button" class="wide" data-confirm="1" data-ref="' + esc(m.reference) + '"' + (S.busy ? ' disabled' : '') + '>J’accepte la mission</button><button type="button" class="ghost" data-open="' + esc(m.reference) + '">Voir le détail</button>'
        : '<button type="button" class="wide" data-open="' + esc(m.reference) + '">Voir la course</button><button type="button" class="ghost" data-alertclose="1">Plus tard</button>') + '</div></div>';
  }

  // ---------- En service : position et courses proposées ----------
  var LIVE = { watch: null, pos: null, sent: 0, busy: false, timer: null, ring: 0, geo: '', told: '', got: 0, from: 0, wide: null, lock: null, off: '' };
  function liveOn() { return !!(S.app && S.app.live && S.app.live.on); }
  function liveCard() {
    if (!APP || !S.app) return '';
    var on = liveOn();
    return '<div class="duty' + (on ? ' on' : '') + '"><span class="dl"><b>' + (on ? 'En service' : 'Hors service') + '</b><small>' +
      (on ? 'La Maison vous voit sur la carte et peut vous proposer des courses. Gardez l’application ouverte.' : 'Passez en service pour recevoir les courses proposées par la Maison.') + '</small></span>' +
      '<button type="button" class="sw" role="switch" aria-checked="' + on + '" data-duty="' + (on ? 'off' : 'on') + '"' + (LIVE.busy ? ' disabled' : '') + ' aria-label="En service"><i></i></button></div>';
  }
  /* Course suivie : de « Partir » à la dépose, puis plus rien. */
  function trackRef() {
    var l = APP ? items() : (S.single ? [S.single] : []);
    var m = l.filter(function (x) { var i = step(x); return i > 0 && i < 4 && !x.cancelled && x.reference !== LIVE.off; })[0];
    return m ? m.reference : '';
  }
  function liveSend(extra) {
    var b = extra || {}, was = LIVE.geo;
    if (LIVE.pos) { b.lat = LIVE.pos.latitude; b.lng = LIVE.pos.longitude; b.acc = Math.round(LIVE.pos.accuracy || 0); }
    else if (LIVE.geo) b.geo = LIVE.geo === 'none' ? 'denied' : LIVE.geo;
    if (!APP) { b.r = R; b.s = SIG; }
    LIVE.sent = Date.now(); LIVE.told = was;
    return fetch(API + 'driver/live' + (APP ? '?' + pcreds() : ''), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(b) }).then(function (r) { return r.json(); });
  }
  function livePing() {
    var ref = trackRef();
    liveSend().then(function (j) {
      // La Maison ne suit plus cette course (terminée, réattribuée, oubliée) : le téléphone s'arrête aussi.
      if (j && j.ok && j.track === '' && ref && ref === trackRef() && !S.busy) { LIVE.off = ref; liveSync(); render(); }
    }).catch(function () {});
  }
  function geoState(g) {
    if (LIVE.geo === g) return;
    LIVE.geo = g;
    if (g === 'denied' || g === 'none') LIVE.pos = null;
    if (!S.chatOpen && !S.photo && !S.busy) render();
  }
  function watchStart() {
    var ride = !!trackRef();
    if (LIVE.watch !== null) navigator.geolocation.clearWatch(LIVE.watch);
    LIVE.pos = null; LIVE.wide = ride; LIVE.from = Date.now();
    LIVE.watch = navigator.geolocation.watchPosition(function (p) {
      LIVE.pos = p.coords; LIVE.got = Date.now(); geoState('');
      if (Date.now() - LIVE.sent > (trackRef() ? 15000 : 60000)) livePing();
    }, function (e) {
      if (e && e.code === 1) { geoState('denied'); if (LIVE.told !== 'denied') livePing(); }
    }, { enableHighAccuracy: ride, maximumAge: ride ? 5000 : 60000, timeout: 20000 });
  }
  function geoLost() { LIVE.pos = null; geoState('weak'); if (LIVE.told !== 'weak') livePing(); }
  function liveTick() {
    if (document.hidden) return;
    if (LIVE.watch !== null && LIVE.geo !== 'denied' && LIVE.geo !== 'none') {
      if (Date.now() - Math.max(LIVE.got, LIVE.from) > 90000 && (trackRef() || !LIVE.pos)) geoLost();
      // Véhicule à l'arrêt : le téléphone ne renvoie rien de lui-même, on redemande une vraie position (jamais l'ancienne).
      else if (trackRef() && Date.now() - Math.max(LIVE.got, LIVE.from) > 50000) navigator.geolocation.getCurrentPosition(function (p) { LIVE.pos = p.coords; LIVE.got = Date.now(); geoState(''); livePing(); }, function () {}, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
    }
    if (APP && !S.busy && !S.photo && !S.up) loadApp(true);
  }
  function screenOn() { // écran allumé pendant la course : verrouillé, le téléphone n'envoie plus sa position
    try {
      if (trackRef() && !document.hidden && navigator.wakeLock && !LIVE.lock) navigator.wakeLock.request('screen').then(function (l) { if (!trackRef()) { l.release(); return; } LIVE.lock = l; l.addEventListener('release', function () { LIVE.lock = null; }); }).catch(function () {});
      else if (!trackRef() && LIVE.lock) { LIVE.lock.release(); LIVE.lock = null; }
    } catch (x) {}
  }
  /* Une seule règle : la position est relevée si le chauffeur est en service ou en course, sinon jamais. */
  function liveSync(again) {
    var ride = !!trackRef(), want = ride || liveOn();
    if (!want) { if (LIVE.watch !== null || LIVE.timer) liveStop(); screenOn(); return; }
    if (!navigator.geolocation) { geoState('none'); if (LIVE.told !== 'none') livePing(); }
    else if (LIVE.watch === null || LIVE.wide !== ride || again) watchStart();
    if (!LIVE.timer) LIVE.timer = setInterval(liveTick, 20000);
    screenOn();
  }
  function liveStop() { if (LIVE.watch !== null && navigator.geolocation) navigator.geolocation.clearWatch(LIVE.watch); LIVE.watch = null; LIVE.pos = null; LIVE.geo = ''; LIVE.told = ''; clearInterval(LIVE.timer); LIVE.timer = null; }
  function geoHelp() {
    if (LIVE.geo === 'none') return 'Ce navigateur ne permet pas la localisation. Ouvrez l’application dans Safari ou Chrome.';
    var u = navigator.userAgent || '';
    if (/iPhone|iPad|iPod/.test(u) || (/Macintosh/.test(u) && navigator.maxTouchPoints > 1)) return 'iPhone : Réglages › Confidentialité et sécurité › Service de localisation › Safari (ou votre navigateur) › « Lorsque l’app est active ». Revenez ensuite ici.';
    if (/Android/.test(u)) return 'Android : Paramètres › Applications › Chrome (ou votre navigateur) › Autorisations › Position › Autoriser. Vérifiez aussi que la position du téléphone est activée. Revenez ensuite ici.';
    return 'Autorisez la position pour ce site dans les réglages de votre navigateur, puis revenez ici.';
  }
  function geoAlert() {
    if (LIVE.geo === 'denied' || LIVE.geo === 'none') return '<div class="geo bad" role="alert"><b>Votre localisation est bloquée</b><span>La Maison ne vous voit pas sur la carte.</span><span>' + esc(geoHelp()) + '</span>' + (LIVE.geo === 'denied' ? '<button type="button" data-geo="1">J’ai autorisé, réessayer</button>' : '') + '</div>';
    if (LIVE.geo === 'weak') return '<div class="geo" role="status"><b>Position introuvable</b><span>Le signal est trop faible pour le moment. La Maison vous verra de nouveau dès qu’il revient.</span></div>';
    return '';
  }
  // Localisation déjà refusée : le chauffeur est averti avant même de partir.
  try {
    navigator.permissions.query({ name: 'geolocation' }).then(function (p) {
      var f = function () { if (p.state === 'denied') geoState('denied'); else if (LIVE.geo === 'denied') { geoState(''); liveSync(true); } };
      f(); p.onchange = f;
    }).catch(function () {});
  } catch (x) {}
  function setDuty(on) {
    LIVE.busy = true; render();
    var go = function () {
      liveSend({ on: on }).then(function (j) {
        LIVE.busy = false;
        if (j && j.ok) { S.app.live = j.live; liveSync(); S.msg = on ? 'Vous êtes en service.' : 'Vous êtes hors service.'; setTimeout(function () { S.msg = ''; render(); }, 2500); if (on) loadApp(true); }
        else S.msg = (j && j.message) || 'Changement impossible.';
        render();
      }).catch(function () { LIVE.busy = false; S.msg = 'Pas de connexion.'; render(); });
    };
    if (on && navigator.geolocation) navigator.geolocation.getCurrentPosition(function (p) { LIVE.pos = p.coords; go(); }, go, { timeout: 8000, maximumAge: 60000 }); else go();
  }
  function offerNow() { var o = (S.app && S.app.offers) || []; return o.length ? o[0] : null; }
  function offerSheet(o) {
    var left = Math.max(0, Math.round((o._end - Date.now()) / 1000));
    return '<div class="ov"><div class="bs" style="gap:12px;text-align:center;align-items:center"><span class="k">Course proposée · ' + (left > 0 ? 'répondez sous ' + Math.floor(left / 60) + ':' + ('0' + left % 60).slice(-2) : 'délai écoulé') + '</span>' +
      (o.preferred ? '<span style="font-size:14px;color:#C9A867">★ Ce client vous a choisi comme chauffeur préféré</span>' : '') +
      (o.clientKind ? '<span style="font-size:13px;letter-spacing:.06em;opacity:.85">Client : ' + esc(o.clientKind) + '</span>' : '') +
      '<span class="serif" style="font-size:30px;line-height:1.1">' + esc(dayName(o.date)) + (o.time ? ' · ' + esc(o.time) : '') + '</span>' +
      '<span style="font-size:15px">' + esc([o.origin, o.destination].filter(Boolean).join(' → ')) + '</span>' +
      (o.note ? '<span style="font-size:13px;opacity:.9">Consigne de la Maison : ' + esc(o.note) + '</span>' : '') +
      '<span style="font-size:13px;opacity:.8">' + esc([RANGE[o.range] || '', o.passengers ? o.passengers + ' passager' + (o.passengers > 1 ? 's' : '') : '', o.luggage ? o.luggage + ' bagage' + (o.luggage > 1 ? 's' : '') : '', o.flight ? 'Vol ' + o.flight : ''].filter(Boolean).join(' · ')) + '</span>' +
      (o.pay != null ? '<span style="font-size:16px">Pour vous : <b style="font-weight:500">' + esc(eur(o.pay)) + '</b></span>' : '') +
      '<button type="button" class="wide" data-offer="1" data-ref="' + esc(o.reference) + '" style="background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A"' + (S.busy || left <= 0 ? ' disabled' : '') + '>J’accepte la course</button><button type="button" class="ghost" data-offer="0" data-ref="' + esc(o.reference) + '"' + (S.busy ? ' disabled' : '') + '>Je ne peux pas</button></div></div>';
  }
  function answerOffer(ref, yes) {
    S.busy = true; render();
    fetch(API + 'driver/offer?' + pcreds(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ref: ref, accept: yes }) }).then(function (r) { return r.json(); }).then(function (j) {
      S.busy = false; S.app.offers = (S.app.offers || []).filter(function (o) { return o.reference !== ref; });
      S.msg = (j && j.message) || ''; render(); setTimeout(function () { S.msg = ''; render(); }, 4000);
      if (j && j.ok && yes) { try { var seen = JSON.parse(localStorage.getItem(seenKey()) || '[]'); seen.push(ref); localStorage.setItem(seenKey(), JSON.stringify(seen)); } catch (e) {} S.goto = ref; }
      loadApp(true);
    }).catch(function () { S.busy = false; S.msg = 'Pas de connexion. Réessayez.'; render(); });
  }
  // Tant qu'une course est proposée : un carillon doux toutes les 20 secondes, et le compte à rebours.
  setInterval(function () {
    var o = offerNow(); if (!o) return;
    if (!o._end) o._end = Date.now() + (o.left || 0) * 1000;
    if (Date.now() - LIVE.ring > 20000 && o._end > Date.now()) { LIVE.ring = Date.now(); chime(); }
    if (!S.open && !S.busy) render();
  }, 1000);

  // ---------- Fiche mission ----------
  function checksOf(ref) { try { return JSON.parse(localStorage.getItem('fcpChk_' + ref) || '{}'); } catch (e) { return {}; } }
  function saveChecks(ref, c) { try { localStorage.setItem('fcpChk_' + ref, JSON.stringify(c)); } catch (e) {} }
  function mission(m) {
    var s = step(m), ck = checksOf(m.reference), noChk = m.checklist === false, all = noChk || CHECKS.every(function (x, i) { return ck[i]; });
    var target = s >= 3 ? (m.destination || m.origin) : m.origin;
    var h = '<div class="sheet" id="fcpd-sheet"><div class="sh">' +
      (APP ? '<button type="button" class="back" data-back="1" aria-label="Retour">' + svg('M15 6l-6 6 6 6', 20) + '</button>' : '<span style="height:10px"></span>') +
      '<span class="k">Mission · ' + esc(dayName(m.date)) + ' · ' + esc(m.time) + (m.range ? ' · ' + esc(RANGE[m.range] || m.range) : '') + '</span>' +
      '<span class="serif" style="font-size:30px;line-height:1.05">' + esc(m.name || 'Passager') + '</span>' +
      (m.clientKind ? '<span style="font-size:13px;color:#C9A867;letter-spacing:.06em">' + (m.tier && m.tier !== 'standard' ? '★ ' : '') + esc(m.clientKind) + '</span>' : '') +
      '<span style="font-size:13px;font-weight:300;color:rgba(246,241,231,.85)">' + esc(m.origin) + (m.destination ? ' → ' + esc(m.destination) : '') + (m.flight ? ' · Vol ' + esc(m.flight) : '') + (m.train ? ' · Train ' + esc(m.train) : '') + '</span>' +
      '<div class="bars">' + [0, 1, 2, 3, 4].map(function (i) { return '<i' + (i <= s ? ' class="on"' : '') + '></i>'; }).join('') + '</div>' +
      (m.pay != null && !m.cancelled ? '<span style="font-size:14px;color:#F6F1E7">Pour vous : <b style="color:#C9A867;font-weight:500">' + esc(eur(m.pay)) + '</b>' + (m.bonus > 0 ? ' · dont prime ' + esc(eur(m.bonus)) : '') + '</span>' : '') +
      '<span style="font-size:12px;color:#C9A867">' + esc(m.cancelled ? 'Mission annulée' : m.ride && m.ride.standby ? 'Passager déposé · à sa disposition' : STEPS[s]) + (m.ride && m.ride.at && m.ride.at[ORDER[s]] ? ' · ' + hm(m.ride.at[ORDER[s]]) : '') + '</span></div>' +
      '<div class="sb">';
    if (s < 4 && !m.cancelled) h += geoAlert() || (m.reference === trackRef() ? '<span class="geook">Position partagée avec la Maison jusqu’à la fin de la course. Gardez cette page ouverte : l’envoi s’interrompt si vous passez sur une autre application.</span>' : '');
    if (s === 3 && dispo(m) && !m.cancelled) h += '<button type="button" class="wide" data-standby="' + (m.ride.standby ? 'on_board' : 'standby') + '" style="background:#0B1F3A;color:#F6F1E7;border-color:#0B1F3A;min-height:52px"' + (S.busy ? ' disabled' : '') + '>' + (m.ride.standby ? 'Passager de nouveau à bord' : 'Passager déposé · je reste à disposition') + '</button>';
    h += confirmBlock(m) + lostBlock(m) + signBtn(m);
    if (m.tierHint) h += '<div class="white" style="border-left:3px solid #C9A867"><span class="kd">Attention</span><span>' + esc(m.tierHint) + '</span></div>';
    h += '<div class="white"><span class="kd">Préférences du passager</span>' + (m.prefs && m.prefs.length ? m.prefs.map(function (p) { return '<span>' + esc(p) + '</span>'; }).join('') : '<span>Aucune préférence enregistrée.</span>') + '</div>';
    if (m.note) h += '<div class="navy"><span class="k">À savoir</span><span>' + esc(m.note) + '</span><span style="font-size:11px;color:rgba(246,241,231,.6)">Pour votre attention, jamais à mentionner au passager.</span></div>';
    h += '<div><span class="kd">La mission</span>' +
      kv('Date', dayName(m.date) + ' à ' + m.time) + kv('Prestation', (SUB[m.sub] || 'Transfert') + (m.hours ? ' · ' + m.hours + ' h' : '')) +
      kv('Passagers · bagages', (m.passengers || '—') + ' · ' + (m.luggage || 0)) + (m.flight ? kv('Vol', m.flight) : '') + (m.train ? kv('Train', m.train) : '') + '</div>';
    if (m.arrival) {
      var c0 = creds(m);
      h += '<div class="white"><span class="kd">Arrivée enregistrée · ' + esc(m.arrival.time) + '</span><img class="prev" alt="Véhicule sur place" src="' + API + 'driver/arrival/photo?r=' + encodeURIComponent(c0.r) + '&s=' + encodeURIComponent(c0.s) + '"><span style="font-size:12px">' + (m.arrival.gps ? 'Position enregistrée' + (m.arrival.acc ? ' (± ' + m.arrival.acc + ' m)' : '') : 'Position non disponible') + ' · transmise à la Maison</span></div>';
    }
    if (s === 0 && !m.cancelled && !noChk) {
      h += '<div><span class="kd">Check-list avant départ · obligatoire</span>' + CHECKS.map(function (c, i) { return '<button type="button" class="chk' + (ck[i] ? ' on' : '') + '" data-chk="' + i + '" aria-pressed="' + (ck[i] ? 'true' : 'false') + '"><i>' + (ck[i] ? '✓' : '') + '</i>' + esc(c) + '</button>'; }).join('') + '</div>';
    }
    if (s === 4 && !closed(m)) {
      var C = S.close;
      h += '<div style="display:flex;flex-direction:column;gap:10px"><span class="kd">Clôture de la mission</span>' +
        '<button type="button" class="chk' + (C.lost ? ' on' : '') + '" data-lost="1"><i>' + (C.lost ? '✓' : '') + '</i>Objet oublié dans le véhicule</button>' +
        '<div class="fees"><label class="fld">Attente (min)<input inputmode="numeric" id="fcpd-wait" value="' + esc(C.wait) + '"></label><label class="fld">Péage (€)<input inputmode="decimal" id="fcpd-toll" value="' + esc(C.toll) + '"></label><label class="fld">Parking (€)<input inputmode="decimal" id="fcpd-park" value="' + esc(C.parking) + '"></label></div>' +
        (m.dispo ? '<div style="display:flex;flex-direction:column;gap:8px;padding:12px;border:1px solid #C9A867;border-radius:6px"><span class="kd" style="margin:0">Compteur du véhicule · obligatoire</span>' +
          '<span style="font-size:12px;font-weight:300">Forfait : ' + (m.dispo.days > 1 ? m.dispo.days + ' jours × ' + m.dispo.hours + ' h' : m.dispo.hours + ' h') + ', ' + m.dispo.km + ' km inclus. Relevez le compteur au départ et à l’arrivée, puis photographiez-le.</span>' +
          '<div class="fees" style="grid-template-columns:repeat(2,minmax(0,1fr))"><label class="fld">Départ (km)<input inputmode="numeric" id="fcpd-ks" value="' + esc(C.ks || '') + '"></label><label class="fld">Arrivée (km)<input inputmode="numeric" id="fcpd-ke" value="' + esc(C.ke || '') + '"></label></div>' +
          (C.odo ? '<img class="prev" alt="Compteur à l’arrivée" src="' + C.odo + '">' : '') +
          '<label class="ghost" style="position:relative;overflow:hidden;min-height:44px;display:inline-flex;align-items:center;justify-content:center">' + (C.odo ? 'Reprendre la photo du compteur' : 'Photographier le compteur') + '<input type="file" accept="image/*" capture="environment" data-odo="1" style="position:absolute;inset:0;opacity:0"></label>' +
          (C.ks && C.ke && +C.ke >= +C.ks ? '<span style="font-size:12px">' + (+C.ke - +C.ks) + ' km parcourus · ' + m.dispo.km + ' km inclus</span>' : '') + '</div>' : '') +
        '<label class="fld">Note pour la Maison<textarea rows="3" id="fcpd-note" placeholder="Une attention remarquée, une préférence nouvelle…">' + esc(C.note) + '</textarea></label>' +
        '<span style="font-size:11px;font-weight:300;color:rgba(11,31,58,.65)">Gardez les tickets de péage et de parking : la Maison peut vous les demander.</span></div>';
    }
    if (s === 4 && closed(m)) h += '<div class="white"><span class="kd">Mission clôturée</span><span>Merci. Votre compte rendu est transmis à la Maison.</span>' +
      (m.ride.close.km_end ? '<span style="font-size:12px">Compteur : ' + m.ride.close.km_start + ' → ' + m.ride.close.km_end + ' km · ' + (m.ride.close.km_end - m.ride.close.km_start) + ' km parcourus</span>' : '') +
      (m.extra && m.extra.state === 'paid' && m.extra.pay > 0 ? '<span style="font-size:12px">Dépassement réglé par le client : ' + esc(eur(m.extra.pay)) + ' de plus pour vous.</span>' : '') + '</div>';
    h += '<div class="grid2">' +
      '<a class="act" target="_blank" rel="noopener" href="https://waze.com/ul?q=' + encodeURIComponent(target) + '&navigate=yes">Waze</a>' +
      '<a class="act" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(target) + '">Google Maps</a>' +
      '<button type="button" class="act" data-chat="1">Écrire au passager' + (m.unread ? '<span class="dot"></span>' : '') + '</button>' +
      '<a class="act" href="tel:' + MAISON + '">Appeler la Maison</a></div>' +
      '<span style="font-size:11px;font-weight:300;color:rgba(11,31,58,.65)">Numéro du passager masqué : écrivez-lui par la messagerie traduite, ou passez par la Maison.</span>';
    if (S.err) h += '<span class="err" style="color:#9A3A2C">' + esc(S.err) + '</span>';
    h += '</div>';
    var label, dis = false;
    if (m.cancelled) { label = 'Mission annulée'; dis = true; }
    else if (s === 0 && !all) { label = 'Check-list à compléter'; dis = true; }
    else if (s === 3 && dispo(m)) label = 'Fin de la mise à disposition';
    else if (s < 4) label = NEXT[s];
    else if (!closed(m)) label = 'Clôturer la mission';
    else { label = 'Mission clôturée'; dis = true; }
    if (S.busy) { label = 'Envoi…'; dis = true; }
    h += '<div class="foot"><button type="button" class="sos" data-sos="1" aria-label="Incident ou urgence">SOS</button><button type="button" class="go" data-next="1"' + (dis ? ' disabled' : '') + '>' + esc(label) + '</button></div>';
    h += '</div>';
    if (S.sos) h += sosSheet(m);
    if (S.photo) h += photoSheet(m);
    if (S.chatOpen) h += chatSheet(m);
    return h;
  }
  function photoSheet(m) {
    var P = S.photo, g = P.pos;
    var gps = g ? 'Position relevée (± ' + Math.round(g.acc) + ' m)' : P.geoErr ? 'Position indisponible : ' + P.geoErr + '. La photo sera envoyée avec l’heure.' : 'Relevé de votre position…';
    var h = '<div class="ov"><div class="bs"><span class="serif" style="font-size:28px">Arrivée sur place</span>' +
      '<span style="font-size:13px;font-weight:300;line-height:1.5">Photographiez le véhicule au point de prise en charge, plaque visible. La photo, l’heure et votre position sont transmises à la Maison et aident le passager à vous retrouver.</span>' +
      '<span class="gps">' + esc(gps) + '</span>';
    if (P.data) h += '<img class="prev" alt="Aperçu" src="' + P.data + '">';
    h += '<label class="cam' + (P.data ? ' ghost' : '') + '">' + (P.data ? 'Reprendre la photo' : 'Prendre la photo') + '<input type="file" accept="image/*" capture="environment" data-photo="1"></label>';
    if (P.data) h += '<button type="button" class="go" data-arrive="1" style="flex:none"' + (S.busy ? ' disabled' : '') + '>' + (S.busy ? 'Envoi…' : 'Envoyer · Je suis sur place') + '</button>';
    if (P.err) h += '<span class="err" style="color:#9A3A2C">' + esc(P.err) + '</span>';
    return h + '<button type="button" class="link" data-photoclose="1">Annuler</button></div></div>';
  }
  function startGeo() {
    if (!navigator.geolocation) { S.photo.geoErr = 'non prise en charge'; return; }
    navigator.geolocation.getCurrentPosition(function (p) {
      if (!S.photo) return; S.photo.pos = { lat: p.coords.latitude, lng: p.coords.longitude, acc: p.coords.accuracy }; drawPhoto(); render();
    }, function (e) { if (!S.photo) return; S.photo.geoErr = e && e.code === 1 ? 'autorisation refusée' : 'signal trop faible'; render(); }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  }
  function pad(n) { return ('0' + n).slice(-2); }
  function drawPhoto() {
    var P = S.photo; if (!P || !P.img) return;
    var im = P.img, k = Math.min(1, 1600 / Math.max(im.naturalWidth || im.width, im.naturalHeight || im.height));
    var w = Math.round((im.naturalWidth || im.width) * k), h = Math.round((im.naturalHeight || im.height) * k);
    var cv = document.createElement('canvas'); cv.width = w; cv.height = h;
    var cx = cv.getContext('2d'); if (!cx) { P.err = 'Appareil photo non pris en charge sur ce téléphone.'; return; }
    cx.drawImage(im, 0, 0, w, h);
    var d = P.at, fs = Math.max(14, Math.round(w / 42)), band = fs * 3.6;
    cx.fillStyle = 'rgba(11,31,58,.78)'; cx.fillRect(0, h - band, w, band);
    cx.fillStyle = '#C9A867'; cx.font = '500 ' + fs + 'px Jost, sans-serif';
    cx.fillText('FRENCH CLASS PRESTIGE · ' + P.ref, fs * .8, h - band + fs * 1.4);
    cx.fillStyle = '#F6F1E7'; cx.font = '300 ' + fs + 'px Jost, sans-serif';
    cx.fillText(pad(d.getDate()) + '/' + pad(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds()) +
      (P.pos ? '  ·  ' + P.pos.lat.toFixed(5) + ', ' + P.pos.lng.toFixed(5) + ' (± ' + Math.round(P.pos.acc) + ' m)' : '  ·  position indisponible'), fs * .8, h - band + fs * 2.8);
    P.data = cv.toDataURL('image/jpeg', 0.82);
  }
  function onPhoto(file) {
    var P = S.photo; if (!P || !file) return;
    P.err = ''; P.at = new Date();
    var url = URL.createObjectURL(file), im = new Image();
    im.onload = function () { P.img = im; drawPhoto(); URL.revokeObjectURL(url); render(); };
    im.onerror = function () { P.err = 'Photo illisible. Reprenez la photo.'; render(); };
    im.src = url;
    if (!P.pos && !P.geoErr) startGeo();
  }
  function onAvatar(file) {
    if (!file) return;
    var url = URL.createObjectURL(file), im = new Image();
    im.onload = function () {
      var w = im.naturalWidth || im.width, hh = im.naturalHeight || im.height, side = Math.min(w, hh), out = Math.min(640, side);
      var cv = document.createElement('canvas'); cv.width = out; cv.height = out;
      var cx = cv.getContext('2d'); URL.revokeObjectURL(url);
      if (!cx) { S.pmsg = 'Photo non prise en charge sur ce téléphone.'; render(); return; }
      cx.drawImage(im, (w - side) / 2, (hh - side) / 2, side, side, 0, 0, out, out);
      S.pbusy = true; S.pmsg = ''; render();
      fetch(API + 'driver/photo', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ d: DRV, k: KEY, photo: cv.toDataURL('image/jpeg', 0.86) }) })
        .then(function (r) { return r.json(); })
        .then(function (j) { S.pbusy = false; if (j && j.ok) { S.app.driver = Object.assign(S.app.driver, j.driver); S.pmsg = 'Photo envoyée : la Maison la valide avant de la montrer aux passagers.'; } else S.pmsg = (j && j.message) || 'Envoi impossible.'; render(); })
        .catch(function () { S.pbusy = false; S.pmsg = 'Pas de connexion. Réessayez.'; render(); });
    };
    im.onerror = function () { S.pmsg = 'Photo illisible.'; render(); };
    im.src = url;
  }
  function sendArrival(m) {
    var P = S.photo, c = creds(m); if (!P || !P.data) return;
    S.busy = true; P.err = ''; render();
    fetch(API + 'driver/arrival', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: c.r, s: c.s, photo: P.data, lat: P.pos ? P.pos.lat : null, lng: P.pos ? P.pos.lng : null, acc: P.pos ? P.pos.acc : null, taken_at: P.at.toISOString() }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { S.busy = false; if (j && j.ok) { m.ride = j.ride; m.arrival = j.arrival; S.photo = null; liveSync(); toast('Arrivée enregistrée · la Maison et le passager sont informés.'); } else { P.err = (j && j.message) || 'Échec de l’envoi.'; render(); } })
      .catch(function () { S.busy = false; P.err = 'Pas de connexion. Réessayez : la photo est conservée.'; render(); });
  }
  function kv(k, v) { return '<div class="kv"><span>' + esc(k) + '</span><b>' + esc(v) + '</b></div>'; }
  function sosSheet(m) {
    return '<div class="ov" data-ovclose="1"><div class="bs"><span class="serif" style="font-size:28px">Signaler un incident</span>' +
      INCIDENTS.map(function (x, i) { return '<button type="button" class="inc" data-inc="' + i + '">' + esc(x) + '</button>'; }).join('') +
      '<a class="act" style="min-height:50px;flex-direction:row" href="tel:' + MAISON + '">Appeler la Maison maintenant</a>' +
      '<span style="font-size:12px;font-weight:300;color:rgba(11,31,58,.7)">La Maison est prévenue sur WhatsApp, avec la référence de la course et votre position si vous l’autorisez.</span>' +
      '<button type="button" class="link" data-ovclose="1">Annuler</button></div></div>';
  }
  function chatSheet(m) {
    var C = S.chat, h = '<div class="ov"><div class="bs" style="height:88%"><div style="display:flex;justify-content:space-between;align-items:center"><span class="serif" style="font-size:26px">' + esc(first(m.name) || 'Passager') + '</span><button type="button" class="link" data-chatclose="1">Fermer</button></div>' +
      '<span style="font-size:12px;font-weight:300;color:rgba(11,31,58,.7)">Écrivez dans votre langue : le passager lit dans la sienne, et ses réponses vous arrivent traduites. Aucun numéro n’est échangé.</span><div class="msgs" id="fcpd-msgs">';
    if (!C) h += '<span style="font-size:13px;color:rgba(11,31,58,.6)">Chargement…</span>';
    else if (!C.msgs.length) h += '<span style="font-size:13px;color:rgba(11,31,58,.6)">Aucun message pour l’instant.</span>';
    else C.msgs.forEach(function (x) { var who = x.from === 'maison' ? 'La Maison' : (x.mine ? 'Vous' : 'Passager'); h += '<div class="bub' + (x.mine ? ' me' : (x.from === 'maison' ? ' mai' : '')) + '">' + esc(x.text) + (x.orig ? '<i>Original : ' + esc(x.orig) + '</i>' : '') + '<small>' + who + ' · ' + hm(x.at) + '</small></div>'; });
    h += '</div>';
    if (C && C.trError && C.msgs.length) h += '<span style="font-size:12px;color:#9A3A2C">Traduction momentanément indisponible : messages affichés dans leur langue d’origine.</span>';
    if (C && !C.open) h += '<span style="font-size:12px;color:rgba(11,31,58,.6)">La messagerie de cette course est fermée.</span>';
    else h += '<div class="send"><input id="fcpd-msg" maxlength="1000" placeholder="Votre message…" autocomplete="off"><button type="button" data-send="1" aria-label="Envoyer">' + svg('M5 12h14M13 6l6 6-6 6', 18) + '</button></div>';
    if (S.chatErr) h += '<span class="err" style="color:#9A3A2C">' + esc(S.chatErr) + '</span>';
    return h + '</div></div>';
  }

  // ---------- Réseau : invitation d'un collègue et charte, faire découvrir la Maison, suppression du compte ----------
  var PCODE = (q.get('p') || '').toLowerCase();
  var NET = { sp: null, err: '', f: { status: '', lang: CL.lang }, errs: {}, busy: false, gone: false, sheet: '', ch: null, inv: null, share: null, delErr: '', welcome: q.get('welcome') === '1' };
  (function () {
    var st = document.createElement('style');
    st.textContent = '#fcpd .net-card{border:1px solid rgba(198,161,91,.45);border-radius:10px;padding:16px;display:flex;flex-direction:column;gap:10px;background:rgba(246,241,231,.04)}' +
      '#fcpd .net-inv{border:1px solid #C6A15B;border-radius:6px;padding:22px 18px;text-align:center;background:linear-gradient(160deg,#13294a,#0B1F3A);display:flex;flex-direction:column;gap:6px}' +
      '#fcpd .net-inv b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:30px;line-height:1.1;color:#F6F1E7}' +
      '#fcpd .net-ch{max-height:46vh;overflow-y:auto;border:1px solid rgba(198,161,91,.35);border-radius:8px;padding:14px 16px;font-size:14px;line-height:1.55;background:rgba(246,241,231,.05)}' +
      '#fcpd .bs .net-ch{background:#fff;border-color:#e4dccb}' +
      '#fcpd .net-ch h3{margin:14px 0 6px;font-family:"Cormorant Garamond",Georgia,serif;font-size:20px;font-weight:500}#fcpd .net-ch ul{margin:0;padding-left:18px}#fcpd .net-ch li{margin:0 0 6px}' +
      '#fcpd .net-f{display:flex;flex-direction:column;gap:5px;font-size:12px;color:#C9A867;letter-spacing:.5px}' +
      '#fcpd .net-f input,#fcpd .net-f select{height:46px;border-radius:6px;border:1px solid rgba(246,241,231,.25);background:rgba(246,241,231,.06);color:#F6F1E7;font:inherit;font-size:16px;padding:0 12px}' +
      '#fcpd .bs .net-f input{background:#fff;color:#0B1F3A;border-color:#d9cfbb}' +
      '#fcpd .net-f select option{color:#0B1F3A}#fcpd .net-e{color:#E9A99C;font-size:12px}#fcpd .bs .net-e{color:#9A3A2C}' +
      '#fcpd .net-ck{display:flex;gap:10px;align-items:flex-start;font-size:14px;line-height:1.45}#fcpd .net-ck input{width:22px;height:22px;flex:0 0 22px;margin-top:1px;accent-color:#C6A15B}' +
      '#fcpd .net-li{display:flex;justify-content:space-between;font-size:13px;padding:6px 0;border-bottom:1px solid rgba(246,241,231,.12)}';
    document.head.appendChild(st);
  })();
  function netApi(path, body) {
    return fetch(API + path, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : { cache: 'no-store' }).then(function (r) { return r.json(); });
  }
  function dk() { return 'd=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY); }
  function valuesHtml(V) {
    return '<div class="eng-vals">' + (V || []).map(function (v) { return '<div class="eng-val">' + svg(ICO[v[0]] || ICO.excellence, 22) + '<b>' + esc(v[1]) + '</b><span>' + esc(v[2]) + '</span></div>'; }).join('') + '</div>';
  }
  // Candidature : le collègue invité découvre les valeurs, indique qui il est ; ensuite, dossier et signature de la charte dans son application.
  function viewApply() {
    if (NET.err && !NET.sp) return '<div class="pg"><span class="k">French Class Prestige · Chauffeur</span><h1>Invitation indisponible</h1><span class="err">' + esc(NET.err) + '</span><a class="wide" href="' + esc(wa('Bonjour, j’ai reçu une invitation de chauffeur partenaire.')) + '" target="_blank" rel="noopener">Écrire à la Maison</a></div>';
    if (!NET.sp) return '<div class="pg"><span class="k">French Class Prestige · Chauffeur</span><h1>Chargement…</h1></div>';
    var F = NET.f, E = NET.errs, fl = function (k, label, type, ph, ac) { return '<label class="net-f">' + label + '<input name="' + k + '" type="' + (type || 'text') + '" value="' + esc(F[k] || '') + '"' + (ph ? ' placeholder="' + ph + '"' : '') + (ac ? ' autocomplete="' + ac + '"' : '') + '>' + (E[k] ? '<span class="net-e">' + esc(E[k]) + '</span>' : '') + '</label>'; };
    return '<div class="pg">' +
      '<div class="net-inv"><span class="k">Invitation personnelle</span><span style="font-family:\'Cormorant Garamond\',Georgia,serif;font-style:italic;color:#E9DFC8">de la part de</span><b>' + esc(NET.sp.sponsor) + '</b><span style="width:40px;height:1px;background:#C6A15B;margin:8px auto 2px"></span><img src="https://www.frenchclassprestige.com/wp-content/uploads/2026/11/fcp-logo-header.png" alt="French Class Prestige" width="160" style="width:160px;max-width:70%;height:auto;display:block;margin:8px auto 0"></div>' +
      '<h1>Rejoindre la Maison</h1><span style="font-size:15px;line-height:1.5">' + esc(first(NET.sp.sponsor)) + ' vous recommande comme chauffeur partenaire. Découvrez d’abord ce qui nous rassemble.</span>' +
      '<span class="k" style="margin-top:6px">1 · ' + esc(NET.sp.house.values_title) + '</span>' + valuesHtml(NET.sp.house.values) +
      '<span class="k" style="margin-top:10px">2 · Vous</span>' +
      '<form data-netapply="1" novalidate style="display:flex;flex-direction:column;gap:12px">' +
      fl('first_name', 'Prénom', 'text', '', 'given-name') + fl('last_name', 'Nom', 'text', '', 'family-name') + fl('phone', 'Téléphone (WhatsApp)', 'tel', '06 12 34 56 78', 'tel') + fl('email', 'E-mail', 'email', '', 'email') +
      '<label class="net-f">Statut<select name="status"><option value="">Choisir…</option>' + Object.keys(NET.sp.statuses || {}).map(function (k) { return '<option value="' + esc(k) + '"' + (F.status === k ? ' selected' : '') + '>' + esc(NET.sp.statuses[k]) + '</option>'; }).join('') + '</select>' + (E.status ? '<span class="net-e">' + esc(E.status) + '</span>' : '') + '</label>' +
      fl('company', 'Société (facultatif)') + fl('vehicle', 'Véhicule', 'text', 'Mercedes Classe E') + fl('plate', 'Immatriculation', 'text', 'AB-123-CD') +
      '<input name="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">' +
      (NET.msg ? '<span class="err">' + esc(NET.msg) + '</span>' : '') +
      '<button type="submit" class="wide" style="background:#C6A15B;color:#0B1F3A"' + (NET.busy ? ' disabled' : '') + '>' + (NET.busy ? 'Envoi…' : 'Créer mon compte et continuer') + '</button></form>' +
      '<span class="note">Ensuite, dans votre application : vos documents, les photos de votre véhicule et la signature de votre charte d’engagement. La Maison valide votre dossier avant toute mission.</span></div>';
  }
  function readApply(form) {
    ['first_name', 'last_name', 'phone', 'email', 'status', 'company', 'vehicle', 'plate'].forEach(function (k) { var el = form.querySelector('[name="' + k + '"]'); if (el) NET.f[k] = el.value.trim(); });
  }
  function applySubmit(form) {
    readApply(form);
    var F = NET.f, E = {};
    if ((F.first_name || '').length < 2) E.first_name = 'Indiquez votre prénom.';
    if (!F.last_name) E.last_name = 'Indiquez votre nom.';
    if ((F.phone || '').replace(/\D/g, '').length < 9) E.phone = 'Indiquez votre numéro.';
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(F.email || '')) E.email = 'Indiquez une adresse e-mail valide.';
    if (!F.status) E.status = 'Choisissez votre statut.';
    NET.errs = E; NET.msg = '';
    if (Object.keys(E).length) { render(); return; }
    NET.busy = true; render();
    netApi('driver/apply', Object.assign({ p: PCODE, lang: CL.lang, website: (form.querySelector('[name="website"]') || {}).value || '' }, F)).then(function (j) {
      NET.busy = false;
      if (j && j.ok && j.url) { location.href = j.url; return; }
      NET.errs = (j && j.errors) || {}; NET.msg = (j && j.message) || 'L’envoi n’a pas abouti. Réessayez.'; render();
    }).catch(function () { NET.busy = false; NET.msg = 'Pas de connexion. Réessayez.'; render(); });
  }
  function loadSponsor() {
    netApi('driver/sponsor?p=' + encodeURIComponent(PCODE) + '&lang=' + CL.lang).then(function (j) { if (j && j.ok) NET.sp = j; else NET.err = (j && j.message) || 'Invitation invalide.'; render(); })
      .catch(function () { NET.err = 'Pas de connexion. Réessayez dans un instant.'; render(); });
  }
  // Candidat : bienvenue et marche à suivre, en tête des missions.
  function candBanner() {
    var D = S.app && S.app.driver; if (!D || !D.candidate) return '';
    return '<div class="pg" style="padding-bottom:0"><div class="net-card"><span class="k">' + (NET.welcome ? 'Bienvenue dans la Maison' : 'Votre candidature') + '</span>' +
      '<span class="serif" style="font-size:24px;line-height:1.15">Votre compte est créé. Deux étapes avant vos premières missions.</span>' +
      '<span style="font-size:14px;line-height:1.5">Déposez vos documents et les photos de votre véhicule dans l’onglet Documents, et signez votre charte d’engagement. La Maison vérifie votre dossier, puis vous confie vos premières missions.</span>' +
      '<button type="button" class="wide" data-tab="docs">Déposer mes documents</button>' +
      (ENG.d && ENG.d.ready && ENG.d.status !== 'signed' ? '<button type="button" class="ghost" data-engstep="welcome">Signer ma charte d’engagement</button>' : (ENG.d && ENG.d.status === 'signed' ? '<span class="note">Charte d’engagement signée. Merci.</span>' : '')) + '</div></div>';
  }
  // Profil : charte, recommander un collègue, faire découvrir la Maison, supprimer le compte.
  function profileNet(D) {
    var h = '';
    h += engProfile();
    if (!D.candidate) {
      h += '<div class="net-card"><span class="k">Recommander un collègue</span><span style="font-size:14px;line-height:1.5">Vous connaissez un chauffeur qui a votre niveau d’exigence ? Envoyez-lui votre invitation : il lira notre charte, puis déposera son dossier.</span>' +
        '<button type="button" class="wide" data-netinvite="1">Inviter un collègue</button>' +
        (NET.inv && NET.inv.invited && NET.inv.invited.length ? '<div>' + NET.inv.invited.map(function (x) { return '<div class="net-li"><span>' + esc(x.name) + '</span><span style="color:#C9A867">' + (x.state === 'team' ? 'Dans l’équipe' : x.state === 'review' ? 'Dossier en cours' : 'En pause') + '</span></div>'; }).join('') + '</div>' : '') + '</div>';
      h += '<div class="net-card"><span class="k">Faire découvrir la Maison</span><span style="font-size:14px;line-height:1.5">Partagez French Class Prestige avec votre entourage : vos proches y seront accueillis de votre part.</span>' +
        '<button type="button" class="ghost" data-netshare="1" style="align-self:flex-start">Partager French Class Prestige</button>' + (NET.share && NET.share.guests ? '<span class="note">' + NET.share.guests + ' personne' + (NET.share.guests > 1 ? 's ont' : ' a') + ' rejoint la Maison de votre part. Merci.</span>' : '') + '</div>';
    }
    h += '<button type="button" class="ghost" data-netsheet="del" style="align-self:center;border-color:rgba(233,169,156,.5);color:#E9A99C;margin-top:6px">Supprimer mon compte</button>';
    return h;
  }
  function netSheet() {
    if (NET.sheet === 'del') {
      return '<div class="ov" data-ovclose="1"><div class="bs" style="gap:12px"><span class="serif" style="font-size:26px">Supprimer mon compte</span>' +
        '<span style="font-size:14px;line-height:1.55">Votre fiche, vos coordonnées, votre photo et votre accès à l’application seront supprimés. Cette action est définitive. Si vous avez déjà effectué des missions pour la Maison, vos pièces réglementaires (carte VTC, assurances, permis…) sont conservées le temps que la loi l’impose, dans un classeur privé, puis détruites.</span>' +
        '<span style="font-size:14px;line-height:1.55">Seules les courses et les paiements déjà effectués restent dans la comptabilité de la Maison, comme la loi l’impose. Si des missions vous sont encore confiées, demandez d’abord au dispatch de les réattribuer.</span>' +
        '<label class="net-f" style="color:#0B1F3A">Pour confirmer, tapez SUPPRIMER<input id="fcpd-delw" autocomplete="off" autocapitalize="characters"></label>' + (NET.delErr ? '<span class="net-e">' + esc(NET.delErr) + '</span>' : '') +
        '<button type="button" class="wide" data-netdel="1" style="background:#8C2F2F;border-color:#8C2F2F"' + (NET.busy ? ' disabled' : '') + '>' + (NET.busy ? 'Suppression…' : 'Supprimer définitivement') + '</button>' +
        '<button type="button" class="ghost" data-netclose="1" style="align-self:center">Annuler</button></div></div>';
    }
    return '';
  }
  function shareText(url, msg) {
    if (navigator.share) { navigator.share({ title: 'French Class Prestige', text: msg, url: url }).catch(function () {}); return; }
    var full = msg + ' ' + url;
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(full).then(function () { toast('Message copié : collez-le dans WhatsApp ou un SMS.'); }, function () { window.prompt('Copiez ce message :', full); });
    else window.prompt('Copiez ce message :', full);
  }
  function netClick(t) {
    var a;
    if ((a = t.getAttribute('data-netsheet'))) {
      NET.sheet = a; NET.delErr = ''; render();
      return true;
    }
    if (t.hasAttribute('data-netclose')) { NET.sheet = ''; render(); return true; }
    if (t.hasAttribute('data-netinvite')) {
      netApi('driver/invite?' + dk()).then(function (j) {
        if (!j || !j.ok) { toast((j && j.message) || 'Invitation indisponible.'); return; }
        NET.inv = j; render();
        shareText(j.url, first(j.name) + ', chauffeur French Class Prestige, vous invite à rejoindre la Maison comme chauffeur partenaire. Découvrez nos valeurs et déposez votre candidature :');
      });
      return true;
    }
    if (t.hasAttribute('data-netshare')) {
      netApi('driver/share?' + dk()).then(function (j) {
        if (!j || !j.ok) { toast((j && j.message) || 'Partage indisponible.'); return; }
        NET.share = j; render();
        shareText(j.url, 'Je vous fais découvrir French Class Prestige, la Maison avec laquelle je travaille comme chauffeur : transferts, mise à disposition, voyages sur mesure. Vous y serez accueilli de ma part.');
      });
      return true;
    }
    if (t.hasAttribute('data-netdel')) {
      var w = ((document.getElementById('fcpd-delw') || {}).value || '').trim().toUpperCase();
      if (w !== 'SUPPRIMER' && w !== 'DELETE') { NET.delErr = 'Tapez SUPPRIMER pour confirmer.'; render(); return true; }
      NET.busy = true; render();
      netApi('driver/delete?' + dk(), { confirm: w }).then(function (j) {
        NET.busy = false;
        if (j && j.ok) { NET.sheet = ''; NET.gone = true; try { localStorage.removeItem('fcpd_lang'); } catch (x) {} render(); return; }
        NET.delErr = (j && j.message) || 'La suppression n’a pas abouti.'; render();
      }).catch(function () { NET.busy = false; NET.delErr = 'Pas de connexion. Réessayez.'; render(); });
      return true;
    }
    return false;
  }

  // ---------- Engagement : charte d'engagement (bienvenue, valeurs, charte, signature), suivi qualité, formations, signalements ----------
  var ENG = { d: null, lang: '', flow: '', ro: false, checks: [false, false, false, false], sig: '', ink: 0, busy: false, err: '', done: null, auto: false, obs: {}, oerr: {} };
  var ICO = {
    excellence: 'M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.5 6.7 19.4l1.2-6L3.4 9.3l6-.7z', responsabilite: 'M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6z',
    sobriete: 'M12 3a9 9 0 1 0 .01 0M8 12h8', anticipation: 'M3 12s3.5-6 9-6 9 6 9 6-3.5 6-9 6-9-6-9-6zM12 9.5a2.5 2.5 0 1 0 .01 0',
    discretion: 'M3 11s3.5 5 9 5 9-5 9-5M7 14.5l-1.5 2M12 16v2.5M17 14.5l1.5 2', loyaute: 'M9 12a4 4 0 1 0 .01 0M15 12a4 4 0 1 0 .01 0',
    ponctualite: 'M12 3a9 9 0 1 0 .01 0M12 7v5l3 2', elegance: 'M3 8l7 4-7 4zM21 8l-7 4 7 4zM10 11h4v2h-4z',
    bienveillance: 'M12 20s-7-4.5-7-10a4 4 0 0 1 7-2.5A4 4 0 0 1 19 10c0 5.5-7 10-7 10z', confidentialite: 'M6 11h12v9H6zM8.5 11V8a3.5 3.5 0 0 1 7 0v3'
  };
  (function () {
    var st = document.createElement('style');
    st.textContent = '#fcpd .eng{display:flex;flex-direction:column;gap:14px}#fcpd .eng h1{font-family:"Cormorant Garamond",Georgia,serif;font-weight:400;font-size:34px;line-height:1.08;margin:0}' +
      '#fcpd .eng p{margin:0;font-size:15px;line-height:1.6}#fcpd .eng .gold{width:44px;height:1px;background:#C6A15B}' +
      '#fcpd .eng-vals{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}#fcpd .eng-val{border:1px solid rgba(198,161,91,.4);border-radius:8px;padding:14px 12px;display:flex;flex-direction:column;gap:6px;background:rgba(246,241,231,.04)}' +
      '#fcpd .eng-val b{font-family:"Cormorant Garamond",Georgia,serif;font-weight:500;font-size:20px;color:#F6F1E7}#fcpd .eng-val span{font-size:13px;line-height:1.45;color:rgba(246,241,231,.82)}#fcpd .eng-val svg{color:#C6A15B}' +
      '#fcpd .eng-txt{font-size:14.5px;line-height:1.6;display:flex;flex-direction:column;gap:8px}#fcpd .eng-txt h3{margin:14px 0 2px;font-family:"Cormorant Garamond",Georgia,serif;font-size:21px;font-weight:500;color:#E9DFC8}#fcpd .eng-txt ul{margin:0;padding-left:18px}#fcpd .eng-txt li{margin:0 0 5px}' +
      '#fcpd .eng-langs{display:flex;gap:6px;flex-wrap:wrap}#fcpd .eng-langs button{height:34px;padding:0 12px;border-radius:17px;border:1px solid rgba(198,161,91,.5);background:transparent;color:#F6F1E7;font:inherit;font-size:13px}#fcpd .eng-langs button[aria-pressed="true"]{background:#C6A15B;color:#0B1F3A}' +
      '#fcpd .eng-id{border:1px solid rgba(198,161,91,.4);border-radius:8px;padding:12px 14px;display:flex;flex-direction:column;gap:6px;font-size:13px}#fcpd .eng-id div{display:flex;justify-content:space-between;gap:10px}#fcpd .eng-id i{font-style:normal;color:#C9A867}' +
      '#fcpd .eng-sig{width:calc(100% + 16px);margin:0 -8px;height:min(320px,42vh);min-height:240px;border-radius:8px;background:#fff;touch-action:none;display:block;border:1px solid #C6A15B}' +
      '#fcpd .eng-box{border:1px solid rgba(198,161,91,.45);border-radius:10px;padding:14px;display:flex;flex-direction:column;gap:8px}#fcpd .eng-warn{border-color:#E08A7A;background:rgba(224,138,122,.12)}' +
      '#fcpd .eng-score{font-family:"Cormorant Garamond",Georgia,serif;font-size:38px;line-height:1;color:#F6F1E7}#fcpd .eng textarea,#fcpd .eng-box textarea{width:100%;min-height:80px;border-radius:6px;border:1px solid rgba(246,241,231,.25);background:rgba(246,241,231,.06);color:#F6F1E7;font:inherit;font-size:15px;padding:10px;box-sizing:border-box}';
    document.head.appendChild(st);
  })();
  function engLoad(lang) {
    if (lang) ENG.lang = lang;
    return netApi('driver/engagement?' + dk() + '&lang=' + encodeURIComponent(ENG.lang || (S.app && S.app.driver && S.app.driver.lang) || CL.lang)).then(function (j) {
      if (!j || !j.ok) return;
      ENG.d = j; ENG.lang = j.lang || ENG.lang;
      if (!ENG.auto && j.ready && j.version && j.status !== 'signed') {
        ENG.auto = true; var later = ''; try { later = sessionStorage.getItem('fcpd_eng_later') || ''; } catch (e) {}
        if (!later || (S.app && S.app.driver && S.app.driver.candidate)) ENG.flow = 'welcome';
      }
      if (!S.busy && !S.photo) render();
    }).catch(function () {});
  }
  function engC() { return (ENG.d && ENG.d.charter) || null; }
  function engUi(k) { var C = engC(); return (C && C.ui && C.ui[k]) || ''; }
  function engLangs() {
    var L = (ENG.d && ENG.d.langs) || {};
    return '<div class="eng-langs" role="group" aria-label="' + esc(engUi('lang')) + '">' + Object.keys(L).map(function (k) { return '<button type="button" data-englang="' + k + '" aria-pressed="' + (ENG.lang === k) + '">' + esc(L[k]) + '</button>'; }).join('') + '</div>';
  }
  function engCharterText(C) {
    var h = '<div class="eng-txt"><h3 style="margin-top:0">' + esc(C.preamble_title) + '</h3>' + (C.preamble || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('');
    (C.articles || []).forEach(function (a) {
      h += '<h3>' + esc(a[0]) + '</h3>' + (a[1] ? '<p>' + esc(a[1]) + '</p>' : '') + (a[2] && a[2].length ? '<ul>' + a[2].map(function (i) { return '<li>' + esc(i) + '</li>'; }).join('') + '</ul>' : '') + (a[3] || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('');
    });
    h += '<h3>' + esc(C.engagement_title) + '</h3>' + (C.engagement || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('');
    if (C.independence) h += '<p style="font-size:12.5px;color:rgba(246,241,231,.7)">' + esc(C.independence) + '</p>';
    return h + '</div>';
  }
  function engView() {
    var C = engC(), V = ENG.d.version || {}, me = ENG.d.me || {}, cand = S.app.driver && S.app.driver.candidate;
    var head = '<span class="k">French Class Prestige · ' + esc(C.title) + '</span>';
    var later = cand || ENG.ro ? '' : '<button type="button" class="ghost" data-englater="1" style="align-self:center">Plus tard</button>';
    if (ENG.flow === 'welcome') {
      return '<div class="pg eng">' + head + '<span class="gold"></span><h1>' + esc(C.welcome.title) + '</h1>' + (C.welcome.p || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') +
        (V.isUpdate ? '<div class="eng-box"><span class="k">Version ' + esc(V.version) + (V.deadline ? ' · à signer avant le ' + esc(V.deadline) : '') + '</span>' + (V.changes && V.changes.length ? '<ul style="margin:0;padding-left:18px;font-size:14px;line-height:1.5">' + V.changes.map(function (c) { return '<li>' + esc(c) + '</li>'; }).join('') + '</ul>' : '') + '</div>' : '') +
        '<span class="k" style="margin-top:4px">' + esc(engUi('lang')) + '</span>' + engLangs() +
        '<button type="button" class="wide" data-engstep="values" style="background:#C6A15B;color:#0B1F3A">' + esc(C.welcome.cta) + '</button>' + later + '</div>';
    }
    if (ENG.flow === 'values') {
      return '<div class="pg eng">' + head + '<h1>' + esc(C.values_title) + '</h1><div class="eng-vals">' + (C.values || []).map(function (v) {
        return '<div class="eng-val">' + svg(ICO[v[0]] || ICO.excellence, 22) + '<b>' + esc(v[1]) + '</b><span>' + esc(v[2]) + '</span></div>'; }).join('') + '</div>' +
        '<button type="button" class="wide" data-engstep="charter" style="background:#C6A15B;color:#0B1F3A">' + esc(engUi('read')) + '</button>' +
        '<button type="button" class="ghost" data-engstep="welcome" style="align-self:center">Retour</button></div>';
    }
    if (ENG.flow === 'charter') {
      return '<div class="pg eng">' + head + '<h1>' + esc(C.title) + '</h1><span style="font-size:13px;color:#C9A867">Version ' + esc(V.version) + ' · ' + esc(C.house) + '</span>' + engLangs() + engCharterText(C) +
        (ENG.ro ? '<button type="button" class="wide" data-engclose="1">Fermer</button>' :
          '<button type="button" class="wide" data-engstep="sign" style="background:#C6A15B;color:#0B1F3A">' + esc(engUi('to_sign')) + '</button><button type="button" class="ghost" data-engstep="values" style="align-self:center">Retour</button>') + '</div>';
    }
    if (ENG.flow === 'sign') {
      var now = new Date(), p2 = function (n) { return (n < 10 ? '0' : '') + n; };
      var ok = ENG.checks.every(Boolean) && ENG.ink > 8;
      return '<div class="pg eng">' + head + '<h1>' + esc(engUi('sign_title')) + '</h1>' +
        '<div class="eng-id">' + [[engUi('name'), me.name], [engUi('company'), me.company || '—'], [engUi('driver_id'), me.id], [engUi('version'), V.version + ' · ' + ((ENG.d.langs || {})[ENG.lang] || '')], [engUi('when'), p2(now.getDate()) + '/' + p2(now.getMonth() + 1) + '/' + now.getFullYear() + ' ' + p2(now.getHours()) + ':' + p2(now.getMinutes())]]
          .map(function (r) { return '<div><i>' + esc(r[0]) + '</i><span>' + esc(r[1] || '') + '</span></div>'; }).join('') + '</div>' +
        (C.checks || []).map(function (c, i) { return '<label class="net-ck"><input type="checkbox" data-engck="' + i + '"' + (ENG.checks[i] ? ' checked' : '') + '><span>' + esc(c) + '</span></label>'; }).join('') +
        '<span class="k" style="margin-top:4px">' + esc(engUi('sign_here')) + '</span><canvas id="fcpd-sig" class="eng-sig" aria-label="' + esc(engUi('sign_here')) + '"></canvas>' +
        '<button type="button" class="ghost" data-engclear="1" style="align-self:flex-start">' + esc(engUi('clear')) + '</button>' +
        (ENG.err ? '<span class="err">' + esc(ENG.err) + '</span>' : '') +
        '<button type="button" class="wide" id="fcpd-engsign" data-engsign="1" style="background:#C6A15B;color:#0B1F3A"' + (ok && !ENG.busy ? '' : ' disabled') + '>' + esc(ENG.busy ? engUi('signing') : engUi('sign_btn')) + '</button>' +
        '<span class="note">' + esc(engUi('simple')) + '</span><button type="button" class="ghost" data-engstep="charter" style="align-self:center">Retour</button></div>';
    }
    if (ENG.flow === 'done') {
      var dn = ENG.done || {};
      return '<div class="pg eng" style="text-align:center;align-items:center">' + head + '<span class="gold"></span><h1>' + esc(engUi('done_title')) + '</h1>' + (C.ui.done_p || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') +
        '<span style="font-size:13px;color:#C9A867">Version ' + esc(dn.version || V.version) + (dn.at ? ' · ' + esc(dn.at) : '') + '</span>' +
        (cand ? '<div class="eng-box" style="text-align:left"><span style="font-size:14px;line-height:1.5">' + esc(engUi('not_activation')) + '</span></div>' : '') +
        '<button type="button" class="ghost" data-engview="1" style="align-self:stretch">' + esc(engUi('view')) + '</button>' +
        (dn.id ? '<a class="ghost" style="align-self:stretch;text-align:center;display:inline-flex;align-items:center;justify-content:center;min-height:44px" href="' + esc(API + 'driver/engagement/pdf?' + dk() + '&id=' + encodeURIComponent(dn.id)) + '" download>' + esc(engUi('download')) + '</a>' : '') +
        '<button type="button" class="wide" data-engclose="1" style="align-self:stretch;background:#C6A15B;color:#0B1F3A">' + esc(engUi('continue')) + '</button></div>';
    }
    return '';
  }
  function engCanReady() {
    var b = document.getElementById('fcpd-engsign'); if (b) b.disabled = !(ENG.checks.every(Boolean) && ENG.ink > 8) || ENG.busy;
  }
  // Cadre de signature : tracé au doigt ou à la souris, gardé entre deux rendus.
  function engBind() {
    var cv = document.getElementById('fcpd-sig'); if (!cv || cv._b) return; cv._b = 1;
    var r = cv.getBoundingClientRect(), dpr = Math.min(2, window.devicePixelRatio || 1);
    cv.width = Math.round(r.width * dpr); cv.height = Math.round(r.height * dpr);
    var x = cv.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, cv.width, cv.height);
    x.lineCap = 'round'; x.lineJoin = 'round'; x.strokeStyle = '#0B1F3A'; x.lineWidth = 2.4 * dpr;
    if (ENG.sig) { var im = new Image(); im.onload = function () { x.drawImage(im, 0, 0, cv.width, cv.height); }; im.src = ENG.sig; }
    var down = false, pt = function (e) { var b = cv.getBoundingClientRect(); return [(e.clientX - b.left) * dpr, (e.clientY - b.top) * dpr]; };
    cv.addEventListener('pointerdown', function (e) { down = true; try { cv.setPointerCapture(e.pointerId); } catch (z) {} var p = pt(e); x.beginPath(); x.moveTo(p[0], p[1]); e.preventDefault(); });
    cv.addEventListener('pointermove', function (e) { if (!down) return; var p = pt(e); x.lineTo(p[0], p[1]); x.stroke(); ENG.ink++; e.preventDefault(); });
    var end = function () { if (!down) return; down = false; ENG.sig = cv.toDataURL('image/jpeg', 0.85); engCanReady(); };
    cv.addEventListener('pointerup', end); cv.addEventListener('pointercancel', end); cv.addEventListener('pointerleave', end);
  }
  function engSign() {
    if (!ENG.checks.every(Boolean) || ENG.ink <= 8 || !ENG.sig) { ENG.err = engUi('need_all'); render(); return; }
    ENG.busy = true; ENG.err = ''; render();
    netApi('driver/engagement/sign?' + dk(), { version_id: ENG.d.version.id, lang: ENG.lang, checks: ENG.checks, signature: ENG.sig, client_time: new Date().toString() }).then(function (j) {
      ENG.busy = false;
      if (j && j.ok) { ENG.done = j; ENG.flow = 'done'; ENG.sig = ''; ENG.ink = 0; ENG.checks = [false, false, false, false]; if (S.app && S.app.driver) S.app.driver.charter = { v: j.version, at: '', current: true }; engLoad(); window.scrollTo(0, 0); render(); return; }
      ENG.err = (j && j.message) || 'La signature n’a pas abouti. Réessayez.'; render();
    }).catch(function () { ENG.busy = false; ENG.err = 'Pas de connexion. Réessayez.'; render(); });
  }
  // Bandeaux en tête des missions : suspension des nouvelles attributions, charte à signer.
  function engBanner() {
    var d = ENG.d; if (!d || !d.ready) return '';
    var h = '';
    if (d.suspended) h += '<div class="pg" style="padding-bottom:0"><div class="eng-box eng-warn"><span class="k">Attribution de nouvelles missions suspendue</span><span style="font-size:14px;line-height:1.5">' + esc(d.suspended.replace(/^Attribution de nouvelles missions suspendue\s*:?\s*/, '').replace(/^./, function (c) { return c.toUpperCase(); })) + '</span><span style="font-size:13px;line-height:1.5">Les missions déjà confiées restent inchangées. La Maison examine la situation avec vous ; vous pouvez transmettre vos observations depuis votre profil.</span><a class="ghost" style="align-self:flex-start" target="_blank" rel="noopener" href="' + esc(wa('Bonjour, ici ' + (S.app.driver.name || '') + '. ')) + '">Écrire à la Maison</a></div></div>';
    if (d.version && d.status !== 'signed' && !(S.app.driver && S.app.driver.candidate)) h += '<div class="pg" style="padding-bottom:0"><div class="eng-box"><span class="k">Charte d’engagement · version ' + esc(d.version.version) + '</span><span style="font-size:14px;line-height:1.5">' + (d.status === 'outdated' ? 'La charte évolue. Merci de la relire et de la signer' : 'Merci de lire et de signer votre charte d’engagement') + (d.version.deadline ? ' avant le ' + esc(d.version.deadline) : '') + '.</span><button type="button" class="wide" data-engstep="welcome">Lire et signer</button></div></div>';
    return h;
  }
  // Profil : Mon engagement auprès de la Maison.
  function engProfile() {
    var d = ENG.d; if (!d || !d.ready || !d.version) return '';
    var V = d.version, h = '<div class="net-card"><span class="k">Mon engagement auprès de la Maison</span>';
    var last = (d.history || [])[0];
    if (d.status === 'signed') h += '<span style="font-size:14px;line-height:1.5">Charte signée le ' + esc(last ? last.at : '') + ' · version ' + esc(last ? last.version : V.version) + '.</span>';
    else h += '<span style="font-size:14px;line-height:1.5">' + (d.status === 'outdated' ? 'Nouvelle version ' + esc(V.version) + ' à signer' : 'Charte à signer') + (V.deadline ? ' avant le ' + esc(V.deadline) : '') + '.</span><button type="button" class="wide" data-engstep="welcome">Lire et signer ma charte</button>';
    h += '<button type="button" class="ghost" data-engview="1" style="align-self:flex-start">Relire la charte et les standards de la Maison</button>';
    if (d.history && d.history.length) h += '<div>' + d.history.map(function (a) { return '<div class="net-li"><span>Version ' + esc(a.version) + ' · ' + esc(a.at) + '</span><a style="color:#C9A867" href="' + esc(API + 'driver/engagement/pdf?' + dk() + '&id=' + encodeURIComponent(a.id)) + '" download>PDF</a></div>'; }).join('') + '</div>';
    h += '</div>';
    var sc = d.score || {};
    if (d.score) h += '<div class="net-card"><span class="k">Suivi qualité</span>' + (sc.state === 'scored'
      ? '<span class="eng-score">' + esc(String(sc.total).replace('.', ',')) + '<small style="font-size:18px;color:#C9A867"> / 100</small></span><span style="font-size:13px;line-height:1.5">Moyenne de vos ' + sc.count + ' dernières évaluations sur douze mois. Ponctualité, satisfaction client, sécurité, présentation, standards de service, communication et conformité.</span>'
      : '<span class="serif" style="font-size:22px">En cours d’évaluation</span><span style="font-size:13px;line-height:1.5">Votre score apparaîtra après ' + (sc.min || 3) + ' évaluations' + (sc.count ? ' (' + sc.count + ' à ce jour)' : '') + '.</span>') + '</div>';
    if (d.trainings && d.trainings.length) {
      h += '<div class="net-card"><span class="k">Formations</span>' + d.trainings.map(function (t) {
        var st = t.status === 'validated' ? 'Validée' : t.status === 'completed' ? 'Suivie' : 'À suivre';
        return '<div class="net-li" style="align-items:center;gap:8px"><span>' + esc(t.title) + '</span><span style="display:flex;gap:8px;align-items:center">' + (t.url ? '<a style="color:#C9A867" target="_blank" rel="noopener" href="' + esc(t.url) + '">Ouvrir</a>' : '') +
          (t.status === 'assigned' ? '<button type="button" class="ghost" style="height:32px" data-engtr="' + esc(t.code) + '">J’ai suivi ce module</button>' : '<span style="color:#C9A867">' + st + '</span>') + '</span></div>';
      }).join('') + '</div>';
    }
    (d.incidents || []).forEach(function (i) {
      h += '<div class="eng-box' + (i.canObserve ? ' eng-warn' : '') + '"><span class="k">Signalement · ' + esc(i.at) + ' · ' + esc(i.severity) + '</span><b style="font-weight:500">' + esc(i.nature) + '</b><span style="font-size:13px;line-height:1.5">' + esc(i.description) + '</span>' +
        '<span style="font-size:12px;color:#C9A867">' + esc(i.statusLabel) + '</span>' + (i.decision ? '<span style="font-size:13px;line-height:1.5">Décision de la Maison : ' + esc(i.decision) + '</span>' : '') +
        (i.observations ? '<span style="font-size:13px;line-height:1.5">Vos observations : ' + esc(i.observations) + '</span>' : '') +
        (i.canObserve ? '<textarea data-engobs="' + esc(i.id) + '" placeholder="Votre version des faits…">' + esc(ENG.obs[i.id] || '') + '</textarea>' + (ENG.oerr[i.id] ? '<span class="net-e">' + esc(ENG.oerr[i.id]) + '</span>' : '') +
          '<div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="wide" style="flex:1" data-engsend="' + esc(i.id) + '">Envoyer mes observations</button><button type="button" class="ghost" data-engcontest="' + esc(i.id) + '">Contester</button></div>' : '') + '</div>';
    });
    return h;
  }
  function engObserve(id, contest) {
    var ta = app.querySelector('[data-engobs="' + id + '"]'), txt = ta ? ta.value.trim() : '';
    ENG.obs[id] = txt;
    if (!txt) { ENG.oerr[id] = 'Écrivez vos observations.'; render(); return; }
    if (contest && !window.confirm('Contester ce signalement ? La Maison réexaminera les faits avec vos observations.')) return;
    netApi('driver/engagement/observe?' + dk(), { id: id, text: txt, contest: !!contest }).then(function (j) {
      if (j && j.ok) { delete ENG.obs[id]; ENG.oerr[id] = ''; toast('Merci. La Maison a bien reçu vos observations.'); engLoad(); }
      else { ENG.oerr[id] = (j && j.message) || 'Échec. Réessayez.'; render(); }
    }).catch(function () { ENG.oerr[id] = 'Pas de connexion.'; render(); });
  }
  function engClick(t) {
    var a;
    if ((a = t.getAttribute('data-engstep'))) { ENG.flow = a; ENG.ro = false; ENG.err = ''; render(); var sc = document.querySelector('#fcpd .scroll'); if (sc) sc.scrollTop = 0; return true; }
    if (t.hasAttribute('data-engview')) { ENG.flow = 'charter'; ENG.ro = true; render(); var s2 = document.querySelector('#fcpd .scroll'); if (s2) s2.scrollTop = 0; return true; }
    if (t.hasAttribute('data-engclose')) { ENG.flow = ''; ENG.ro = false; render(); return true; }
    if (t.hasAttribute('data-englater')) { try { sessionStorage.setItem('fcpd_eng_later', '1'); } catch (e) {} ENG.flow = ''; render(); return true; }
    if ((a = t.getAttribute('data-englang'))) { engLoad(a); return true; }
    if (t.hasAttribute('data-engclear')) { ENG.sig = ''; ENG.ink = 0; render(); return true; }
    if (t.hasAttribute('data-engsign')) { engSign(); return true; }
    if ((a = t.getAttribute('data-engsend'))) { engObserve(a, false); return true; }
    if ((a = t.getAttribute('data-engcontest'))) { engObserve(a, true); return true; }
    if ((a = t.getAttribute('data-engtr'))) { netApi('driver/engagement/training?' + dk(), { code: a }).then(function () { engLoad(); }); return true; }
    return false;
  }
  app.addEventListener('change', function (e) {
    var t = e.target, a = t.getAttribute && t.getAttribute('data-engck');
    if (a !== null && a !== undefined) { ENG.checks[+a] = !!t.checked; engCanReady(); }
  });
  app.addEventListener('input', function (e) { var a = e.target.getAttribute && e.target.getAttribute('data-engobs'); if (a) ENG.obs[a] = e.target.value; });

  // ---------- Rendu ----------
  function render() {
    var draft = document.getElementById('fcpd-msg'), dv = draft ? draft.value : '';
    var keepScroll = (document.querySelector('#fcpd .scroll') || {}).scrollTop || 0, keepSheet = (document.getElementById('fcpd-sheet') || {}).scrollTop || 0;
    readClose();
    var h = '<div class="wrap">';
    if (NET.gone) {
      h += '<div class="pg"><span class="k">French Class Prestige · Chauffeur</span><h1>Votre compte a été supprimé.</h1><span style="font-size:15px;line-height:1.5">Vos données ont été effacées. Merci pour le chemin parcouru avec la Maison.</span></div>';
    } else if (!APP && PCODE) {
      h += '<div class="scroll">' + viewApply() + '</div>';
    } else if (!APP) {
      if (S.single) h += mission(S.single);
      else h += '<div class="pg"><span class="k">French Class Prestige · Chauffeur</span><h1>' + (S.err ? 'Lien indisponible' : 'Chargement…') + '</h1>' + (S.err ? '<span class="err">' + esc(S.err) + '</span>' : '') + '</div>';
    } else if (!S.app) {
      h += '<div class="pg"><span class="k">French Class Prestige · Chauffeur</span><h1>' + (S.err ? 'Lien indisponible' : 'Chargement…') + '</h1>' + (S.err ? '<span class="err">' + esc(S.err) + '</span><a class="wide" href="tel:' + MAISON + '">Appeler la Maison</a>' : '') + '</div>';
    } else if (ENG.flow && engC()) {
      h += '<div class="scroll">' + engView() + '</div>';
    } else {
      var body = { missions: tabMissions, planning: tabPlanning, revenus: tabRevenus, docs: tabDocs, profil: tabProfil }[S.tab]();
      if (S.tab === 'missions') body = engBanner() + candBanner() + body;
      h += '<div class="scroll">' + body + '</div><nav aria-label="Navigation chauffeur">' + TABS.map(function (t) { return '<button type="button" data-tab="' + t[0] + '"' + (S.tab === t[0] ? ' aria-current="page"' : '') + '>' + svg(t[2]) + t[1] + '</button>'; }).join('') + '</nav>';
      var m = S.open ? find(S.open) : null;
      var of = offerNow();
      if (NET.sheet) h += netSheet();
      else if (of) { if (!of._end) of._end = Date.now() + (of.left || 0) * 1000; h += offerSheet(of); }
      else if (m) h += mission(m);
      else if (S.alert) h += alertSheet();
    }
    if (S.msg) h += '<div class="toast">' + esc(S.msg) + '</div>';
    app.innerHTML = h + '</div>';
    trDom(app);
    var nd = document.getElementById('fcpd-msg'); if (nd && dv) nd.value = dv;
    var sc = document.querySelector('#fcpd .scroll'); if (sc) sc.scrollTop = keepScroll;
    var sh = document.getElementById('fcpd-sheet'); if (sh) sh.scrollTop = keepSheet;
    engBind();
    var ms = document.getElementById('fcpd-msgs'); if (ms) ms.parentNode.scrollTop = ms.parentNode.scrollHeight;
  }
  function readClose() {
    var g = function (id) { var e = document.getElementById(id); return e ? e.value : null; };
    var w = g('fcpd-wait'); if (w !== null) { S.close.wait = w; S.close.toll = g('fcpd-toll'); S.close.parking = g('fcpd-park'); S.close.note = g('fcpd-note'); }
    var ks = g('fcpd-ks'); if (ks !== null) { S.close.ks = ks.replace(/\D/g, ''); S.close.ke = (g('fcpd-ke') || '').replace(/\D/g, ''); }
  }

  // ---------- Données ----------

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
  function loadApp(silent) {
    fetch(API + 'driver/app?d=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.ok && !CL.set && j.driver && j.driver.lang) { var dl = j.driver.lang === 'fr' ? 'fr' : 'en'; if (dl !== CL.lang) { try { localStorage.setItem('fcpd_lang', dl); } catch (x) {} location.reload(); return; } } if (j && j.ok) { S.app = j; S.err = ''; if (!ENG.loading) { ENG.loading = 1; engLoad(); } rtConnect(j.rt, function () { if (!S.busy && !S.photo && !S.up) loadApp(true); if (S.chatOpen) loadChat(); }); if (j.maison) MAISON = j.maison; if (S.goto && find(S.goto)) { S.open = S.goto; S.goto = ''; } liveSync(); var prevO = (S._of || ''), nowO = (j.offers || []).map(function (o) { return o.reference; }).join(','); if (nowO && nowO !== prevO) { LIVE.ring = 0; } S._of = nowO; checkNew(); } else if (!silent) S.err = (j && j.message) || 'Lien invalide.'; if (!S.busy && !S.chatOpen && !S.photo) render(); })
      .catch(function () { if (!silent) { S.err = 'Pas de connexion. Réessayez dans un instant.'; render(); } });
  }
  function loadSingle() {
    fetch(API + 'driver?r=' + encodeURIComponent(R) + '&s=' + encodeURIComponent(SIG), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.ok) { S.single = j; S.err = ''; if (j.maison) MAISON = j.maison; liveSync(); } else S.err = (j && j.message) || 'Lien invalide.'; render(); })
      .catch(function () { S.err = 'Pas de connexion. Réessayez dans un instant.'; render(); });
  }
  function current() { return APP ? find(S.open) : S.single; }
  function creds(m) { return APP ? { r: m.reference, s: m.sig } : { r: R, s: SIG }; }
  function setStatus(m, status) {
    var c = creds(m), old = m.ride; S.busy = true; S.err = ''; LIVE.off = '';
    // « Partir » : la position démarre dans le geste du chauffeur, pour que le téléphone demande l'autorisation tout de suite.
    if (status === 'en_route') { m.ride = { status: 'en_route', at: {} }; liveSync(); m.ride = old; }
    render();
    fetch(API + 'driver/status', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: c.r, s: c.s, status: status }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { S.busy = false; if (j && j.ok) { m.ride = j.ride; liveSync(); if (trackRef() && (LIVE.pos || LIVE.geo)) livePing(); toast('Étape enregistrée · la Maison et le passager sont informés.'); } else { S.err = (j && j.message) || 'Échec de l’envoi.'; liveSync(); render(); } })
      .catch(function () { S.busy = false; S.err = 'Pas de connexion. Réessayez.'; liveSync(); render(); });
  }
  /* Photo du compteur (mise à disposition) : réduite en JPEG avant l'envoi. */
  function onOdo(file) {
    if (!file) return;
    var url = URL.createObjectURL(file), im = new Image();
    im.onload = function () {
      var w = im.naturalWidth || im.width, hh = im.naturalHeight || im.height, k = Math.min(1, 1600 / Math.max(w, hh));
      var cv = document.createElement('canvas'); cv.width = Math.round(w * k); cv.height = Math.round(hh * k);
      var cx = cv.getContext('2d'); URL.revokeObjectURL(url); if (!cx) { S.err = 'Photo non prise en charge sur ce téléphone.'; render(); return; }
      cx.drawImage(im, 0, 0, cv.width, cv.height); S.close.odo = cv.toDataURL('image/jpeg', 0.82); S.err = ''; render();
    };
    im.onerror = function () { S.err = 'Photo illisible. Reprenez la photo.'; render(); };
    im.src = url;
  }
  function sendClose(m) {
    readClose();
    var c = creds(m), C = S.close;
    if (m.dispo) {
      if (!C.ks || !C.ke || +C.ke < +C.ks) { S.err = 'Indiquez le compteur au départ et à l’arrivée (en km). L’arrivée doit être supérieure au départ.'; render(); return; }
      if (!C.odo) { S.err = 'Photographiez le compteur à l’arrivée.'; render(); return; }
    }
    S.busy = true; S.err = ''; render();
    fetch(API + 'driver/close', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: c.r, s: c.s, lost: C.lost, note: C.note, fees: { wait: C.wait, toll: C.toll, parking: C.parking }, km_start: C.ks || '', km_end: C.ke || '', odo_photo: C.odo || '' }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { S.busy = false; if (j && j.ok) { m.ride = m.ride || { status: 'done', at: {} }; m.ride.close = j.close; S.close = { lost: false, wait: '', toll: '', parking: '', note: '' }; toast('Mission clôturée. Merci.'); } else { S.err = (j && j.message) || 'Échec de l’envoi.'; render(); } })
      .catch(function () { S.busy = false; S.err = 'Pas de connexion. Réessayez.'; render(); });
  }
  function loadChat() {
    var m = current(); if (!m) return; var c = creds(m);
    fetch(API + 'driver/chat?r=' + encodeURIComponent(c.r) + '&s=' + encodeURIComponent(c.s), { cache: 'no-store' })
      .then(function (r) { return r.json(); })
      .then(function (j) { if (j && j.ok) { var ch = !S.chat || S.chat.msgs.length !== j.msgs.length; S.chat = j; m.unread = false; if (ch && S.chatOpen) render(); } })
      .catch(function () {});
  }
  function sendChat() {
    var m = current(), el = document.getElementById('fcpd-msg'), t = el ? el.value.trim() : '';
    if (!m || !t || S.sending) return; var c = creds(m); S.sending = true; S.chatErr = '';
    fetch(API + 'driver/chat', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ r: c.r, s: c.s, text: t }) })
      .then(function (r) { return r.json(); })
      .then(function (j) { S.sending = false; if (j && j.ok) { S.chat = j; el.value = ''; } else S.chatErr = (j && j.message) || 'Message non envoyé.'; var e2 = document.getElementById('fcpd-msg'); if (e2) e2.value = ''; render(); })
      .catch(function () { S.sending = false; S.chatErr = 'Pas de connexion.'; render(); });
  }
  function sos(m, i) {
    var D = S.app ? S.app.driver.name : 'Chauffeur';
    var base = 'SOS · ' + INCIDENTS[i] + '\nCourse ' + m.reference + ' · ' + m.time + ' · ' + (m.name || '') + '\nChauffeur : ' + D;
    var w = window.open('', '_blank');
    var go = function (extra) { var u = wa(base + (extra || '')); if (w) w.location.href = u; else location.href = u; };
    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(function (p) { go('\nPosition : https://maps.google.com/?q=' + p.coords.latitude.toFixed(5) + ',' + p.coords.longitude.toFixed(5)); }, function () { go(''); }, { timeout: 4000, maximumAge: 60000 });
    } else go('');
    S.sos = false; render();
  }

  // ---------- Événements ----------
  app.addEventListener('click', function (e) {
    unlockAudio();
    var t = e.target.closest('button, a, [data-ovclose]'); if (!t) return;
    var a;
    if (netClick(t)) return;
    if (engClick(t)) return;
    if (NET.sheet && t.hasAttribute('data-ovclose') && e.target === t) { NET.sheet = ''; render(); return; }
    if (t.hasAttribute('data-copylink')) { copyLink(t); return; }
    if ((a = t.getAttribute('data-lang'))) {
      try { localStorage.setItem('fcpd_lang', a); } catch (x) {}
      var cur = (S.app && S.app.driver && S.app.driver.lang) || 'fr';
      // un chauffeur lusophone ou hispanophone garde sa langue de messagerie quand il choisit l'interface anglaise
      if (a === 'en' && cur !== 'fr') { location.reload(); return; }
      fetch(API + 'driver/lang?' + pcreds(), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ lang: a }) }).catch(function () {}).then(function () { location.reload(); });
      return;
    }
    if ((a = t.getAttribute('data-sign'))) { signOpen(a); return; }
    if ((a = t.getAttribute('data-lost'))) { lostStep(t.getAttribute('data-ref'), t.getAttribute('data-sig'), a); return; }
    if ((a = t.getAttribute('data-confirm'))) { confirmMission(t.getAttribute('data-ref'), a === '1'); return; }
    if (t.hasAttribute('data-geo')) { LIVE.geo = ''; LIVE.told = ''; if (trackRef() || liveOn()) liveSync(true); else if (navigator.geolocation) navigator.geolocation.getCurrentPosition(function () { geoState(''); }, function (e) { if (e && e.code === 1) geoState('denied'); }, { timeout: 8000 }); render(); return; }
    if ((a = t.getAttribute('data-duty'))) { setDuty(a === 'on'); return; }
    if ((a = t.getAttribute('data-offer'))) { answerOffer(t.getAttribute('data-ref'), a === '1'); return; }
    if ((a = t.getAttribute('data-push'))) { if (a === 'off') pushOff(); else pushOn(); return; }
    if (t.hasAttribute('data-alertclose') || (S.alert && t.hasAttribute('data-ovclose') && t === e.target)) { S.alert = null; render(); return; }
    if ((a = t.getAttribute('data-tab'))) { S.tab = a; S.open = null; render(); var sc = document.querySelector('#fcpd .scroll'); if (sc) sc.scrollTop = 0; return; }
    if ((a = t.getAttribute('data-rc'))) { S.rcOpen = S.rcOpen === a ? '' : a; render(); return; }
    if ((a = t.getAttribute('data-open'))) { S.alert = null; S.open = a; S.err = ''; S.chat = null; S.close = { lost: false, wait: '', toll: '', parking: '', note: '' }; render(); var sh = document.getElementById('fcpd-sheet'); if (sh) sh.scrollTop = 0; return; }
    if (t.hasAttribute('data-back')) { S.open = null; S.chatOpen = false; S.sos = false; render(); return; }
    if (t.hasAttribute('data-updoc')) { var dk = t.getAttribute('data-updoc'); S.up = dk ? { doc: dk } : null; render(); return; }
    if ((a = t.getAttribute('data-senddoc'))) { sendDoc(a); return; }
    if (t.hasAttribute('data-install')) { if (S.prompt) { S.prompt.prompt(); S.prompt = null; render(); } return; }
    var m = current();
    if ((a = t.getAttribute('data-chk')) !== null && m) { var ck = checksOf(m.reference); ck[a] = !ck[a]; saveChecks(m.reference, ck); render(); return; }
    if (t.hasAttribute('data-lost')) { readClose(); S.close.lost = !S.close.lost; render(); return; }
    if ((a = t.getAttribute('data-standby')) && m) { setStatus(m, a); return; }
    if (t.hasAttribute('data-next') && m) {
      var s = step(m);
      if (s === 1) { S.photo = { ref: m.reference, pos: null, geoErr: '', data: '', err: '' }; render(); startGeo(); }
      else if (s < 4) setStatus(m, ORDER[s + 1]); else if (!closed(m)) sendClose(m);
      return;
    }
    if (t.hasAttribute('data-photoclose')) { S.photo = null; render(); return; }
    if (t.hasAttribute('data-arrive') && m) { sendArrival(m); return; }
    if (t.hasAttribute('data-sos')) { S.sos = true; render(); return; }
    if ((a = t.getAttribute('data-inc')) !== null && m) { sos(m, +a); return; }
    if (t.hasAttribute('data-ovclose') && (t === e.target || t.tagName === 'BUTTON')) { S.sos = false; render(); return; }
    if (t.hasAttribute('data-chat')) { S.chatOpen = true; S.chatErr = ''; render(); loadChat(); return; }
    if (t.hasAttribute('data-chatclose')) { S.chatOpen = false; render(); return; }
    if (t.hasAttribute('data-send')) { sendChat(); return; }
  });
  app.addEventListener('change', function (e) { if (e.target.hasAttribute && e.target.hasAttribute('data-odo')) { readClose(); onOdo(e.target.files && e.target.files[0]); } if (e.target.hasAttribute && e.target.hasAttribute('data-photo')) onPhoto(e.target.files && e.target.files[0]); if (e.target.hasAttribute && e.target.hasAttribute('data-avatar')) onAvatar(e.target.files && e.target.files[0]); if (e.target.hasAttribute && e.target.hasAttribute('data-docfile')) pickDoc(e.target.files && e.target.files[0]); if (e.target.hasAttribute && e.target.hasAttribute('data-docexp') && S.up) S.up.exp = e.target.value; });
  app.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.id === 'fcpd-msg') { e.preventDefault(); sendChat(); } });

  setInterval(function () { if (!document.hidden && S.chatOpen) loadChat(); }, 20000);
  // Retour sur l'application (après Waze, écran verrouillé) : le relevé repart aussitôt avec une position fraîche.
  document.addEventListener('visibilitychange', function () { if (!document.hidden && (trackRef() || liveOn())) liveSync(true); });
  if (APP) {
    var man = document.createElement('link'); man.rel = 'manifest'; man.href = API + 'driver/manifest?d=' + encodeURIComponent(DRV) + '&k=' + encodeURIComponent(KEY); document.head.appendChild(man);
    var ai = document.createElement('link'); ai.rel = 'apple-touch-icon'; ai.href = '/wp-content/plugins/fcp-horizon-bridge/assets/img/icon-180.png'; document.head.appendChild(ai);
    window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); S.prompt = e; if (!S.open) render(); });
    S.goto = q.get('m') || '';
    render(); loadApp(); pushInit();
    setInterval(function () { if (!document.hidden && !S.busy && !S.chatOpen && !S.photo && !S.pbusy && !S.up) loadApp(true); }, 60000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) loadApp(true); });
  } else if (PCODE) {
    render(); loadSponsor();
    app.addEventListener('submit', function (e) { if (e.target.hasAttribute('data-netapply')) { e.preventDefault(); applySubmit(e.target); } });
  } else {
    render(); loadSingle();
    setInterval(function () { if (!document.hidden && !S.busy && !S.chatOpen && !S.photo) loadSingle(); }, 60000);
  }
})();
