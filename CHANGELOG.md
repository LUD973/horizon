# Changelog — fcp-horizon-bridge

Toutes les évolutions notables du plugin et du socle Horizon.

## 0.66.89 — 29 décembre 2026

- Console › Visibilité : les lignes « D'où l'on vous cherche » étaient illisibles (fond gris de l'administration WordPress). Noms de classe propres à la page, contrôle automatique ajouté, italique d'origine de la police.

## 0.66.88 — 29 décembre 2026

- Console › Visibilité (gérant) : relevés Google (pays, recherches suivies, évolution), demandes reçues par le site sur 30 jours, propositions à valider ou refuser. La décision est enregistrée ; l'écran ne modifie jamais le site.
- Migration 013 (tables seo_snapshots et seo_proposals). Sans elle, l'onglet indique qu'il n'est pas encore en service et le reste ne change pas.

## 0.66.87 — 29 décembre 2026

- Référencement : un seul titre principal (H1) par page. Le titre masqué ajouté par Divi est retiré quand la page a déjà le sien ; rien ne change à l'écran.

## 0.66.86 — 29 décembre 2026

- Demande d'avis : e-mail à part, 30 minutes après la dépose, avec un bouton direct vers l'avis Google (et les étoiles pour un avis privé). Une seule relance deux jours plus tard, sans réponse du client. Même message pour tous les clients.
- Une seule demande par client sur 30 jours, après son dernier trajet ; envois entre 8 h et 21 h ; rien pour les programmes en marque blanche ni pour les courses déjà terminées à l'installation.
- L'e-mail du reçu ne contient plus les étoiles. Fiche de la course : date de la demande, de la relance et ouverture de la page Google.

## 0.66.85 — 27 décembre 2026

- Console › Devis : « Importer un devis préparé » ouvre un fichier .json comme brouillon à relire. Rien n'est enregistré ni envoyé sans action du gérant.

## 0.66.84 — 27 décembre 2026

- Bon de mission : en-tête légal « Service de voiture de transport avec chauffeur », avec le texte en vigueur (art. R. 3120-2 du Code des transports, arrêté du 6 août 2025).

## 0.66.83 — 27 décembre 2026

- Bon de mission : bouteilles d'eau à bouchon classique, pas de format « tétine ».

## 0.66.82 — 27 décembre 2026

- Bon de mission, arrivée avec Greeter : « Soyez sur place dès l'atterrissage et convenez du point de rencontre avec le Greeter » remplace les délais après l'atterrissage.

## 0.66.81 — 27 décembre 2026

- Bon de mission : aide aux bagages (aéroport, gare, jusqu'à la conciergerie de l'hôtel) ; un client qui demande un retour est orienté vers le concierge de l'hôtel partenaire qui a réservé, sinon vers la Maison ; client avec très peu de bagages : chauffeur sur place dès l'atterrissage.

## 0.66.80 — 27 décembre 2026

- Bon de mission : « Registre VTC de la Maison » toujours rempli (EVTC075250071 par défaut) et nouvelle ligne « Registre VTC du chauffeur » (société et numéro ; celui de la flotte pour un chauffeur rattaché, celui de la Maison pour un salarié).
- Numéro à saisir dans le dossier du chauffeur ou la fiche de la flotte ; demandé aussi au partenaire qui prend une course par le lien WhatsApp. La fiche de la course signale un numéro manquant.
- Préconisations sur chaque bon : costume, cravate, chaussures de ville ; véhicule propre ; bouteilles d'eau ; pas de carte de visite.
- À l'arrivée d'un vol, en gras : se présenter 30 minutes après l'atterrissage (international), 15 minutes (européen ou intérieur). Ailleurs, et au Bourget : 10 minutes en avance.

## 0.66.79 — 26 décembre 2026

- Position du chauffeur : relevée automatiquement dès « Partir » et arrêtée à la dépose, sans avoir à se mettre « en service ». Elle est ensuite effacée, sauf si le chauffeur est en service. Une course en cours n'ouvre pas aux nouvelles propositions.
- Application chauffeur : alerte quand la localisation est bloquée, avec la marche à suivre selon le téléphone ; écran gardé allumé pendant la course.
- Console › Carte : les chauffeurs en course apparaissent (en vert), avec l'heure de leur dernière position ; « localisation bloquée sur son téléphone » est signalé.
- Aucun changement côté client.

## 0.66.78 — 26 décembre 2026

- Les deux langues restent synchrones : devis (page, PDF, e-mails, rappels de solde, WhatsApp), reçu (page et PDF), avis et propositions sur mesure sont en anglais pour un client anglophone. Les textes saisis par la Maison sont traduits à l'envoi quand le service de traduction du site est disponible.
- Console › Devis : choix « Langue du client » (la langue était toujours enregistrée en français).
- Mon espace : tous les textes et messages d'erreur ont leur version anglaise.
- Tests : une phrase client sans version anglaise fait échouer les contrôles (ClientLangTest, tests/ui/langue.mjs).

## 0.66.77 — 26 décembre 2026

- Signature des messages au client : « L’art d’accompagner » ou « The art of looking after you » sous le nom de la Maison, selon sa langue (accusé de réception, paiement reçu, étapes de la course, lien de paiement, pied des e-mails).
- Console, « WhatsApp au client » : message en anglais pour un client anglophone.
- Mon espace : « Écrire à la Maison » propose l’e-mail ou WhatsApp.

## 0.66.76 — 26 décembre 2026

- Réservation déjà réglée : « Confirmer » en un seul clic dans la Console, sans passer par les étapes de tarif. Une demande non réglée garde le parcours habituel.
- Chauffeur affecté avant la confirmation : son nom part au client dès la confirmation si la course est proche (jour même, ou lendemain après 18 h), sinon la veille à 18 h.
- En anglais pour un client anglophone : e-mail « Paiement reçu », code de connexion à Mon espace, messages d'objet oublié, page de paiement Stripe (textes et libellés). La Console garde les libellés français.

## 0.66.75 — 25 décembre 2026

- Première réservation payée sur le site : l'invitation à l'espace client part automatiquement, environ dix minutes après le paiement, en français ou en anglais. Une seule fois ; jamais à un client déjà invité ou déjà connecté, ni aux membres d'un compte entreprise ou partenaire.

## 0.66.74 — 25 décembre 2026

- Mise en relation du Greeter et du chauffeur : dès que les deux ont accepté, chacun voit le nom et le téléphone de l'autre (plus véhicule et plaque pour le Greeter). Notification et e-mail automatiques quand l'adresse est connue ; deux boutons WhatsApp dans la fiche de la course.
- Vaut aussi pour le retour réservé comme une course à part. Un Greeter connu par son seul numéro est joignable à ce numéro.

## 0.66.73 — 25 décembre 2026

- Fiche de la course : « Réserver le retour » et « Réserver une autre course » pour le même client, sans ressaisie (client, passager, compte, trajet inversé, gamme, passagers, bagages, date et vol du retour s'ils sont connus).
- Un retour commandé avec l'aller devient une vraie course au planning, avec son chauffeur, sans nouvel encaissement ; un seul retour par course. Un Greeter prévu au retour suit la course de retour.

## 0.66.72 — 25 décembre 2026

- Greeters : un numéro WhatsApp suffit. Depuis la fiche de la course, « + Nouveau numéro WhatsApp » crée la fiche et propose la mission d'un seul geste ; un numéro déjà connu retrouve sa fiche. Nom et e-mail facultatifs, à compléter ensuite.

## 0.66.71 — 25 décembre 2026

- « Course en compte : rien à encaisser auprès du client, la Maison vous règle » : application chauffeur, proposition de course, page et message partagés sur WhatsApp, bon de mission, message « WhatsApp au chauffeur ».

## 0.66.70 — 25 décembre 2026

- Une course, un seul chauffeur : la prise d'une course (lien WhatsApp, application, choix de la Maison) est vérifiée par la base au moment même de l'écriture. Deux demandes simultanées : une seule réussit, l'autre voit « déjà prise ».
- Un chauffeur de l'application ne peut plus accepter une course réservée par un partenaire WhatsApp. Le lien partagé se ferme dès que la course est confiée. Une autre écriture (message, statut, Greeter) ne peut plus effacer l'attribution.
- Greeters : règlements à faire, à venir et effectués (Partenaires › Greeters) ; la marge de chaque course déduit les Greeters confirmés. La part du chauffeur ne change pas.

## 0.66.69 — 25 décembre 2026

- Greeters (sociétés et indépendants) : annuaire dans Partenaires › Greeters, tarif par défaut 150 € modifiable par Greeter et par mission. Lien personnel où chacun complète ses informations et son PayPal ; toute saisie est validée par la Maison. Aucun IBAN enregistré.
- Mission Greeter confiée depuis la fiche de la course (aller ou retour), par e-mail et WhatsApp : acceptation ou refus, nom et téléphone de l'agent présent. Nom du client visible après acceptation seulement, jamais le prix payé.
- « Greeter à confirmer » affiché tant que personne n'a accepté ; le chauffeur voit l'agent qui lui remet le client. Inclut 0.66.68.

## 0.66.68 — 25 décembre 2026

- Le chauffeur est prévenu du Service Greeter : application chauffeur (« À savoir »), proposition de course, page et message partagés sur WhatsApp, bon de mission, message « WhatsApp au chauffeur ». Jamais le prix payé par le client. Étiquette « Greeter » sur la carte de la Console.

## 0.66.67 — 25 décembre 2026

- Console : bouton « Copier le lien de la course » (message complet ou lien seul, sans aucune donnée client) à côté de « Partager sur WhatsApp », et raccourci « Trouver un chauffeur » sur les cartes sans chauffeur. Copie de secours quand le téléphone refuse l'accès au presse-papiers.
- Inclut 0.66.66 et 0.66.65.

## 0.66.66 — 25 décembre 2026

- Service Greeter en option pour le retour (accueil FR/EN, Mon espace) : même tarif que l'aller, 250 € + 50 € par voyageur supplémentaire. Aller, retour ou les deux ; calculé côté serveur (`greeter_ret`).
- Inclut 0.66.65.

## 0.66.65 — 25 décembre 2026

- Nombre exact de voyageurs (réservation FCP-2026-000031) : la page d'accueil (FR/EN) et Mon espace demandent 1 à 7 ou « 8 et + », plus de tranche « 1 – 3 ». Obligatoire avant paiement.
- Service Greeter : 250 € + 50 € par voyageur supplémentaire désormais encaissés (seuls 250 € l'étaient), calcul refait côté serveur (`pax_n`). Indiqué « aller uniquement » quand un retour est réservé.
- Retour payé d'avance : date et heure obligatoires, postérieures à l'aller, contrôlées par la page et par le serveur.
- Compatible avec les pages encore en cache : sans `pax_n`, le calcul précédent s'applique.

## 0.66.62 — 20 décembre 2026

- Balises hreflang FR ↔ EN pour la nouvelle page Mise à disposition (/chauffeur-mise-a-disposition-paris/ ↔ /en/paris-chauffeur-by-the-hour/), audit P3.

## 0.66.61 — 19 décembre 2026

- Bandeau cookies en anglais sur toutes les pages /en/ (texte, boutons et lien vers /en/privacy-policy/) : traduit côté serveur par le filtre de Cookie Notice, avec un petit script en filet de sécurité. Les pages françaises ne changent pas.

## 0.66.60 — 19 décembre 2026

- Conservation des données (politique de confidentialité, DEC-2026-042) : tâche quotidienne qui efface les invitations de plus de 3 ans, les demandes « Ouvrir un compte entreprise » de plus de 3 ans et les comptes entreprise restés « en attente » 3 ans après la demande. Un élément sans date lisible est gardé ; un compte validé n’est jamais touché.
- Balises hreflang FR ↔ EN ajoutées pour Première Vision, Rétromobile, Contact, Mon espace et les trois pages légales.

## 0.66.59 — 19 décembre 2026

- Compte entreprise (audit P1) : nouvelle route publique `POST /fcp/v1/company-account` (jeton, champ piège, 3 demandes par minute et par adresse IP). Elle crée ou retrouve la fiche « entreprise » dans la Console › Clients, garde la demande complète dans l’option `fcp_company_requests` (200 dernières), prévient la Maison par e-mail et accuse réception au demandeur, en français ou en anglais. Aucune condition tarifaire n’est promise.
- La demande prépare aussi le compte « en attente de validation » (réglé par carte tant que le gérant n’a pas choisi la facture mensuelle), avec le demandeur comme administrateur. Il apparaît en tête de la Console › Clients › Comptes, avec la facturation souhaitée et le besoin exprimé. Jamais rattaché à un compte existant du même nom.
- « Valider ce compte entreprise » envoie désormais à chaque membre actif sa lettre de bienvenue, une seule fois.
- Lettre de bienvenue selon le rôle dans un compte entreprise : administrateur, travel manager, assistante de direction, dirigeant, collaborateur, comptabilité (français et anglais). La même lettre part quand la Maison ajoute un membre avec invitation.

## [plugin 0.66.58] — Page 404 aux couleurs de la Maison

Audit du 19 décembre 2026, P1. La 404 Divi par défaut était une page blanche, sans en-tête ni lien.
- `PublicSite\NotFoundPage` : sur toute adresse introuvable, page sobre bleu nuit et ivoire (logo, « Réserver un chauffeur », WhatsApp, six pages les plus consultées : CDG, Orly, Corporate, Private, Partner Hub, Contact, e-mail contact@).
- Anglais sous /en/, français ailleurs. Le statut HTTP reste 404 et la page porte `noindex` : rien n'est indexé.
- Inclut 0.66.56 et 0.66.57.

## [plugin 0.66.57] — Acompte au choix du gérant

DEC-2026-037 (révise DEC-2026-034). Ludovic décide de l'acompte devis par devis.
- `Quotes::applyPayRule` n'impose plus l'acompte de 30 % au-delà de 500 € : le règlement choisi dans la proposition est respecté, intégral par défaut. `suggestedMode` reste un repère.
- Console › Devis : plus de bascule automatique ; repère affiché sous « Règlement à l'acceptation ».
- Conditions de la proposition (page et PDF) : « le montant à régler pour confirmer figure sur cette proposition : le prix total, ou un acompte ».
- Inclut 0.66.56 (médiateur CM2C). Tests : `QuotesTest` adapté (24 cas).

## [plugin 0.66.56] — Médiateur de la consommation sur les propositions, les reçus et les confirmations de paiement

DEC-2026-036 (audit du 19 décembre 2026, P0). Le Code de la consommation (art. L.616-1 et R.616-1) impose le nom, l'adresse et le site du médiateur sur le site, les conditions et les bons de commande.
- `Support\Mediation` : coordonnées de CM2C (49 rue de Ponthieu, 75008 Paris, www.cm2c.net), en un seul endroit.
- Proposition (page client et PDF) : rubrique « Médiation » ajoutée aux conditions de la réservation.
- Reçu de course (page et PDF) : ligne « Médiateur de la consommation ».
- E-mail « Paiement reçu » au client : paragraphe de médiation en fin de message.

## [plugin 0.66.55] — Trois assurances distinctes pour les chauffeurs

(Remplace un premier paquet 0.66.54 diffusé avec deux assurances seulement.)

DEC-2026-033. La pièce « Assurance RC pro et transport de personnes » mélangeait plusieurs assurances en une seule case.
- Trois pièces distinctes, chacune avec sa date d’échéance, ses rappels et son blocage : « Assurance RC professionnelle » (clé `insurance`), « Assurance transport de personnes à titre onéreux » (nouvelle clé `transport_ins`) et « Assurance auto du véhicule » (clé `vehicle_ins`, ex-« Attestation d’assurance du véhicule »).
- Mêmes libellés dans l’application chauffeur (français et anglais), la Console et le coffre-fort. Les pièces déjà déposées gardent leur place ; la nouvelle pièce est à demander aux chauffeurs.

## [plugin 0.66.53] — Carnet de voyage digital, créé à partir des dossiers

Demande de Ludovic (18 décembre 2026) : le carnet n'existait qu'en démonstration (/carnet-exemple/) ; il se crée désormais pour de vrais voyageurs.
- `Domain\TravelBook` : un carnet regroupe les dossiers d'un voyageur et ce que l'agence ou la Maison y ajoute (hôtels avec arrivée et nuits, réservations, expériences, vols, accueils, temps libres, conditions d'annulation, contact sur place, mot d'accueil, conseiller). Les trajets avec chauffeur ne sont pas recopiés : relus à chaque ouverture (heure, chauffeur, véhicule, immatriculation), dossiers annulés ou expirés écartés. Jours calculés de la première à la dernière date (45 au plus), « Cette nuit » d'après les hôtels.
- Page du voyageur `/carnet/<jeton>/` (`Console\TravelBookDesk`, gabarit `assets/carnet/book.html` tiré de la démonstration) : lien secret de 32 caractères, sans compte, non indexée, sans cache. Marque de l'agence ou de la conciergerie (« Orchestré par French Class Prestige ») ou de la Maison. Prochaine étape, jours, programme, hôtels, bouton WhatsApp du conseiller (à défaut, la Maison). Le téléphone du chauffeur n'apparaît que la veille et le jour du trajet. Dernier état gardé si la base ne répond pas.
- Espace partenaire (Direction et Réservations) : « Carnets de voyage » (carte sur l'accueil, lien depuis Dossiers). Créer un carnet à partir des trajets d'un voyageur (dossiers regroupés par voyageur), ajouter hôtels et étapes, ouvrir, envoyer par WhatsApp, copier le lien, modifier, supprimer. L'agence ne peut joindre que les dossiers de son compte.
- Console (Partenaires › Carnets de voyage) : tous les carnets, carnet de la Maison pour ses propres clients (dossiers par référence, hôtels et étapes une ligne chacun), nouveau lien (l'ancien cesse de fonctionner), suppression.
- Désinstallation : option `fcp_travel_books` supprimée. Tests : `TravelBookTest`.

## [plugin 0.66.52] — Offres des agences : transmission des demandes

Demande de Ludovic (18 décembre 2026) : la demande du voyageur arrive à l'agence comme un dossier.
- `Domain\AgencyRequests` : étapes Transmise → Proposition de l'agence → Acceptée par le voyageur → Voyage réservé → Commission reçue (ou Sans suite, agence ou voyageur), journal par demande.
- Transmission automatique dès la demande, sans les coordonnées du voyageur ; e-mail à l'agence (Direction et Réservations) et à la Maison ; réponse attendue sous 24 h (« en retard » au-delà).
- Agence (Mes offres › Demandes de voyage) : faire ou modifier une proposition (message, prix total, validité), « Je ne peux pas donner suite » (motif), puis « Le voyage est réservé » (montant). Les coordonnées du voyageur n'apparaissent qu'après son accord. Accueil partenaire : « Demandes en cours » et « À traiter ».
- Console (Offres des agences › Demandes de voyage) : proposition lisible, « Le voyageur accepte » (coordonnées transmises à l'agence), « Sans suite », commission calculée au pourcentage convenu sur l'offre (ou fixée à la main), « Commission reçue ».
- Tests : `AgencyRequestsTest`.

## [plugin 0.66.51] — Offres des agences : destination libre, photos envoyées, vidéo

Demande de Ludovic (18 décembre 2026).
- Destination libre : l'agence écrit la destination (« Bali, Indonésie », « Toscane »…). Le gérant rattache s'il le souhaite l'offre à une page destination de la Maison (Console, « Page destination de la Maison » ; « Aucune » : Inspirations seulement). L'agence ne modifie pas ce rattachement.
- Photos envoyées depuis le formulaire (`POST /portal/agency-offers/photo`, en-tête `X-FCP-Upload`) : JPG, PNG ou WebP, 10 Mo au plus, 1 200 px au moins sur le grand côté (1 600 px conseillés), 3 à 8 photos, la première en couverture ; HEIC refusé avec la marche à suivre ; réduites à 2 400 px et réenregistrées (métadonnées de l'appareil retirées), rangées dans la médiathèque.
- Vidéo facultative : lien YouTube ou Vimeo.
- Consignes de format affichées sous les photos et la vidéo.
- Tests : `AgencyOffersTest` (destination libre, vidéo).

## [plugin 0.66.50] — Accueil de l'espace partenaire

Maquette validée par Ludovic (17 décembre 2026) : un partenaire ne voyage pas, il confie ses clients à la Maison.
- Mon espace, compte partenaire : accueil dédié — « Confier un client à la Maison · Réserver pour un client », « Demander un devis », chiffres (clients confiés ce mois, trajets à venir, commission du mois estimée, demandes de la Sélection pour une agence), « Vos clients · à venir » (jour, heure, client, trajet, état), colonne « À traiter », Mes offres, relevé du mois, interlocuteur WhatsApp.
- Onglets du partenaire : Accueil, Dossiers, Messages, Relevés, Profil (ceux des clients ne changent pas).
- API `trips` : résumé `partner` pour un compte partenaire (`Domain\PartnerHome`) — commission estimée au taux « Commission reversée au partenaire » des tarifs négociés du compte (Console › Partenaires › comptes), masquée sans droit de voir les prix.
- Tests : `PartnerHomeTest` ; maquette d'écran agence enrichie (trajets et résumé).

## [plugin 0.66.49] — Lettre du fondateur aux partenaires

- À sa première connexion, un partenaire (sans espace personnel) reçoit la lettre du fondateur aux partenaires : remerciement de rejoindre les partenaires « avec [établissement] », engagement d'accueillir ses clients avec la même exigence que les hôtes de la Maison, Sélection de la Maison pour une agence, « Bienvenue parmi les partenaires de la Maison », bouton « Entrer dans mon espace partenaire ». Aucune offre de bienvenue client.
- Tests : `FounderLetterTest`.

## [plugin 0.66.48] — Un partenaire n'est pas un client

Un hôtel, une agence ou une conciergerie partenaire est un fournisseur de la Maison, pas un consommateur.
- Mon espace : un contact qui n'est membre que de comptes partenaires, sans trajet à titre personnel, n'a plus d'espace « Personnel » ; il arrive directement sur son compte partenaire. L'onglet d'accueil s'appelle « Accueil » (et non « Mon voyage »), le lien « Vous êtes un établissement ? » disparaît.
- Console › Clients : les comptes partenaires et leurs équipes ne figurent plus parmi les clients (onglets Tous, Particuliers, Sociétés et compteurs) ; ils restent dans l'onglet Partenaires. Un contact aussi membre d'une société reste visible.
- Tests : `PortalPartnerOnlyTest`.

## [plugin 0.66.47] — Lettre de bienvenue : partenaire ou client

- Un membre d'un compte partenaire (hôtel, agence, conciergerie) reçoit la lettre des partenaires : « C’est un plaisir de vous accueillir, avec [établissement], parmi les partenaires de la Maison », espace partenaire (confier les déplacements de ses clients, suivre chaque trajet, relevés et commissions), « Mes offres » pour une agence, relevés et factures pour la comptabilité, bouton « Ouvrir mon espace partenaire », en-tête « Partenaire ». Jamais « parmi les clients ».
- Un membre d'un compte entreprise est accueilli « pour les déplacements de [société] ».
- Le renvoi d'une invitation depuis la fiche d'un contact retrouve son compte (partenaire en priorité).
- Tests : `WelcomeEmailTest` (2 cas ajoutés).

## [plugin 0.66.46] — Offres des agences partenaires (lot 2 : Mes offres dans l'espace agence)

- Mon espace, comptes partenaires « Agence de voyages » (rôles Direction et Réservations) : carte « Mes offres » sur l'accueil et écran « Mes offres » — liste avec état, message de la Maison, demandes reçues, commission convenue ; formulaire pour proposer ou modifier un voyage (deux tarifs, un avantage par niveau, thèmes, photos) ; brouillon ou soumission à la Maison, erreurs affichées sous chaque champ.
- Une agence voit « Publiée » tant que l'affichage général est éteint.
- Interface client inchangée : la barre et les écrans des voyageurs ne bougent pas ; rien n'apparaît pour les autres comptes.
- Contrôle des écrans : trois maquettes d'agence ajoutées (accueil, Mes offres, nouvelle offre), aux quatre largeurs.

## [plugin 0.66.45] — Offres des agences partenaires (lot 1 : agences et Console)

Spécification « Offres des agences partenaires V1 ». Les agences immatriculées proposent des voyages que la Maison met en avant, avec un tarif public et un tarif membre unique (Silver, Gold, Signature), un avantage par niveau.

- Modèle `Domain\AgencyOffers` : saisie contrôlée (tarif membre inférieur au tarif public, un ou deux thèmes, trois photos au moins, date de fin), relecture du gérant (publier, demander une modification, refuser, retirer), journal par offre. Publier exige une commission convenue et un financeur décidé pour chaque avantage. Une offre publiée modifiée par l'agence repasse en relecture.
- Interrupteurs : un général « Afficher les offres partenaires » (option `fcp_agency_offers_on`, ÉTEINT par défaut, en attente de l'avis de l'avocat) et un par offre. Désactiver ne supprime rien.
- Console, onglet Partenaires : nouveau segment « Offres des agences » (gérant seulement) — interrupteur général, liste et états, relecture, saisie d'une offre pour une agence pendant le pilote, dernières demandes.
- API : `GET/POST /console/agency-offers` (gérant), `GET/POST /portal/agency-offers` (agence connectée à Mon espace, rôle Direction ou Réservations ; une agence ne peut pas désigner la Maison comme financeur), `GET /offers` (public, vide si l'interrupteur est éteint ; jamais de commission, de financeur ni de note), `POST /offers/request` (mois de départ, adultes, enfants avec leur âge, bébés, trajets avec la Maison ; la Maison est prévenue, l'agence ne reçoit pas les coordonnées).
- Aucun changement de l'interface client du site ni de l'application dans ce lot.
- Tests : `tests/Unit/AgencyOffersTest.php`.

## [plugin 0.66.44] — Acompte et solde des propositions

Règles du Journal des Décisions DEC-2026-034 (spécification « Acompte et solde V1 »).

- Acompte automatique : à l'envoi, une proposition de plus de 500 € TTC dont la première prestation est dans 7 jours ou plus demande un acompte de 30 % ; sinon, règlement intégral. L'éditeur l'affiche en direct ; un choix fait à la main est respecté. Une proposition acceptée à moins de 7 jours de la prestation est réglée en entier.
- Solde : après l'acompte, le devis passe en « Acompte reçu · solde attendu », puis « Solde en attente » après l'échéance (J-3, ou J-7 pour un séjour sur plusieurs jours ou un groupe Sprinter, Minibus, Autocar).
- Le client règle lui-même son solde depuis sa proposition : carte (Stripe, référence « …-S », confirmé automatiquement) ou virement (référence « … SOLDE »). Aucun débit automatique.
- Lien Revolut : la Maison peut coller un lien de paiement externe pour le solde ; le bouton carte du client y mène. Le paiement se confirme avec « Solde reçu » (virement, Revolut ou autre).
- Rappels chaque matin à 9 h : e-mail « Votre séjour approche » 2 jours avant l'échéance, e-mail « Régler le solde » le jour de l'échéance, et le lendemain une alerte à la Maison pour appeler le client. Chaque étape une seule fois. Bouton « Envoyer le rappel du solde » : e-mail + message WhatsApp prêt.
- Console › Devis : filtre « Soldes à suivre », solde et échéance dans la liste, bloc « Solde » sur la proposition.
- Page client, e-mails et PDF : acompte, solde et date d'échéance affichés ; conditions résumées mises à jour (règlement, solde non réglé).

## [plugin 0.66.39] — Dispatch automatique par gamme

- Une course est proposée d'abord aux chauffeurs dont le véhicule est de la gamme réservée (Confort, Business, First, Van).
- En secours seulement, si personne n'est disponible dans cette gamme : une gamme au-dessus, jamais plus (Confort → Business, Business → Van). Jamais une gamme en dessous. First et Van n'ont pas de gamme de secours (Business ne monte jamais en First).
- Le surclassement se fait au prix de la gamme réservée : le chauffeur est rémunéré au tarif de cette gamme, et il voit ce montant avant d'accepter. Il est inscrit au journal de la course (« Surclassement Confort → Business »).
- Le chauffeur préféré du client suit la même règle. Un véhicule trop ancien pour la gamme (Confort avant 2023, autres avant 2020) n'est pas sollicité.
- Console › Chauffeurs : nouveau choix « Gamme » pour chaque véhicule. Laissé vide, la gamme est devinée d'après le modèle (Classe C ou Tesla : Confort ; Classe E : Business ; Classe S : First ; Classe V : Van). Gamme inconnue : le chauffeur ne reçoit pas de course automatique tant qu'elle n'est pas choisie (case soulignée en or).
- Affectation manuelle : la liste des chauffeurs indique « surclassement en … » ou « ⚠ gamme … : ne correspond pas ».

## [plugin 0.66.35] — Mes cartes : portefeuille personnel et professionnel

- Mon espace › Profil › « Mes cartes » : les cartes enregistrées chez Stripe, chacune marquée « Personnel » ou « Professionnel », une carte préférée par usage, retrait d'une carte, ajout d'une carte sans paiement (page Stripe sécurisée).
- À la réservation, la carte préférée pour le compte utilisé est indiquée (compte personnel : carte personnelle ; compte société : carte professionnelle) ; le client choisit toujours sa carte sur la page de paiement Stripe.
- Les numéros restent chez Stripe ; le site ne garde que l'usage choisi et la carte préférée. Une carte ne peut être modifiée ou retirée que par son titulaire connecté.

## [plugin 0.66.34] — Carte enregistrée pour les prochaines réservations

- Réservation payée depuis Mon espace (client connecté) : la page de paiement Stripe propose une case facultative, jamais précochée, pour garder la carte. À la réservation suivante, la carte est déjà proposée ; le client peut aussi la retirer depuis la page de paiement.
- La carte reste chez Stripe : le site et la console ne voient jamais ses numéros. Un client Stripe est créé une fois par client connecté (mode test et mode réel séparés).
- Jamais pour une demande anonyme du site (formulaire public, lien de paiement envoyé par la Maison) : une adresse e-mail saisie ne suffit pas à retrouver une carte.
- Suppression d'un compte : le lien avec le client Stripe est effacé.

## [plugin 0.66.33] — Relevés mensuels

- Console, onglet « Relevés » (gérant et droit Finances) : pour chaque mois, les courses réalisées des comptes réglés en fin de mois (sociétés sur facture mensuelle, particuliers « Règlement en fin de mois »), avec montant TTC, HT, TVA, déjà réglé, reste à facturer, frais déclarés par les chauffeurs, courses sans montant signalées.
- Export CSV (pour le logiciel de facturation), impression ou PDF, et suivi « facturé » avec le numéro de la facture. Le relevé ne vaut pas facture.
- Particulier « Règlement en fin de mois » : sa réservation dans Mon espace part confirmée sans paiement en ligne, comme une société sur facture mensuelle.

## [plugin 0.66.32] — Les comptes supprimés disparaissent de la console

- Un compte supprimé n'apparaît plus dans la liste des clients, la recherche, les clients à relancer ni les dates à retenir. Sa fiche anonyme reste en base pour la comptabilité des courses passées.

## [plugin 0.66.31] — Offres de bienvenue : correctif important

- Défaut corrigé : à l'inscription d'un invité, les offres de bienvenue (surclassements) étaient écrasées par le drapeau de la lettre de bienvenue, qui portait le même nom d'enregistrement. Le portefeuille d'offres a désormais son propre nom.
- Réparation automatique, une seule fois : les invités inscrits par un lien d'apporteur ou une invitation, sans course faite et sans offre, reçoivent à nouveau les offres prévues ; leur fiche le note.
- Fiche client (console) : bloc « Offres de bienvenue » (offre, courses restantes, échéance, de la part de qui) ; le gérant peut accorder une offre du catalogue ou la retirer.
- Destinations : photos pour Côte d'Azur (Èze), Londres, São Paulo, Fortaleza et Jericoacoara ; une destination enregistrée sans photo reprend celle de la Maison.

## [plugin 0.66.30] — Correctif de l'onglet Destinations

- L'onglet « Destinations » de la console appelait une adresse erronée et restait vide ; il lit et enregistre désormais le contenu.
- Brésil : cinq destinations ajoutées, celles de la page Brésil du site (São Paulo, Fortaleza, Jericoacoara, Cumbuco, Belém), chacune avec À voir, À vivre et Agenda. Photo de Belém (Ver-o-Peso) ; les autres affichent un fond marine en attendant leurs photos.

## [plugin 0.66.29] — Destinations et expériences dans Mon espace

- Nouveau contenu « Destinations » servi à Mon espace : 13 destinations du site (France, Europe, Brésil, Guyane, Antilles), chacune en trois rubriques À voir, À vivre, Agenda.
- Console, onglet « Destinations » (gérant) : modifier nom, sous-titre, famille, photo ; masquer une destination ; ajouter, retirer, remonter ou remplacer une ligne (un lieu par une activité ou un événement) ; rétablir le contenu de départ.
- Côté client : rail « Inspirations » sur l'accueil, fiche destination à onglets, sélection libre d'envies envoyée à la Maison comme demande de projet. Aucune réservation ni paiement déclenché.
- Correctif d'affichage bureau : la colonne principale de Mon espace ne peut plus déborder sous la colonne de droite.

## [plugin 0.66.28] — Pas de publicité sur le site de la Maison

- Code AdSense de Site Kit bloqué (filtre prévu par Site Kit) : 630 Ko de moins par page, plus d'emplacement publicitaire vide. Réautorisable par l'option fcp_adsense_allowed.

## [plugin 0.66.27] — Pages servies par le plugin : réponse 200

- /carnet-exemple/, /flotte/ et la console répondaient avec un statut HTTP 404 (contenu affiché, mais vu comme une erreur par les outils et les moteurs) : statut 200 forcé.

## [plugin 0.66.26] — Carnet de voyage en démonstration pour les partenaires

- Page publique /carnet-exemple/ (servie par le plugin, non indexée, données fictives) : le carnet de voyage digital, en trois versions, au choix ou par lien (?vue=maison|agence|conciergerie).
- Noms harmonisés avec l'espace partenaire : Atelier Voyages Monceau (agence), Conciergerie Saint-Germain.
- Mon espace › espace partenaire : carnet présenté dans les secteurs Agence de voyages et Conciergerie, avec « Ouvrir le carnet complet ».
- Carnet : bouton « Écrire sur WhatsApp » qui ne déborde plus sur téléphone.

## [plugin 0.66.25] — Adresses de la Maison : masquées, compte de démonstration

- Les adresses de la Maison (et l'aperçu « Vous êtes un établissement ? ») sont masquées pour les clients tant qu'il n'y a pas de partenaires.
- Fiche client (gérant) : case « Compte de démonstration », qui les rend visibles sur ce compte pour les présenter aux partenaires.
- Interrupteur général prévu : option fcp_addresses_live (le jour où les partenaires arrivent, visibles par tous).

## [plugin 0.66.24] — Lettre du fondateur et civilité

- Lettre du fondateur, signée Ludovic Simonnet, affichée une seule fois à la toute première connexion à Mon espace (FR et EN). En-tête nominatif : civilité, prénom et nom saisis (« Chère Madame Carine Sinaï, ») ; civilité inconnue : « Carine Sinaï, ».
- Deux versions : invité avec une offre de bienvenue (offre exclusive annoncée, offre exacte affichée sous la lettre) ; version générique pour toute autre première connexion.
- Civilité facultative (Madame / Monsieur) : inscription, invitation préparée par la Maison, invitation d'un Ambassadeur, fiche client de la console (historisée).
- Route POST /portal/letter (lettre lue). Clients déjà venus : pas de lettre.
- Contrôles d'écran : scénario « lettre du fondateur ».

## [plugin 0.66.23] — Ambassadeurs : modifier une ligne

- Console › Invitations › Ambassadeurs et apporteurs : bouton « Modifier » sur chaque ligne. Rôle, offres de bienvenue attachées, plafond mensuel et financeur se changent sur place, sans ressaisir la personne. Une société reste Apporteur.
- Les changements d'offres valent pour les prochains invités ; les offres déjà reçues restent valables.
- Colonne « Plafond · ce mois » lisible (« illimité · 1 ce mois »).
- Libellé du bouton de copie d'une invitation : « Lien d'invitation copié ».

## [plugin 0.66.22] — Recommandations : être prévenu

- La Maison reçoit un e-mail quand un Ambassadeur envoie une invitation, et quand un proche recommandé rejoint la Maison (quel que soit le lien : client, Ambassadeur, partenaire, entreprise).
- La personne qui a recommandé reçoit une courte lettre : « Carine a rejoint la Maison… Merci de votre confiance. » (prénom de l'invité seulement).
- L'invité reçoit toujours la lettre de bienvenue qui nomme et remercie la personne qui l'a recommandé.

## [plugin 0.66.21] — Offres de bienvenue (surclassements) et Ambassadeurs de la Maison

- **Offres de bienvenue** (Console › Clients › Invitations, gérant) : catalogue de surclassements (gamme réservée → gamme envoyée, nombre de courses librement réglable, trajets aéroports CDG/Orly ↔ Paris ou tous, validité). Texte composé seul : « Offre de bienvenue · Avec les compliments de … : votre première course aéroport surclassée, du Confort à la Business ». Jamais de prix ni de code. Catalogue de départ : Touriste (Confort → Business, 1 course), Famille (Business → Van), Dirigeant (Confort → Business, 3 courses).
- **Réservation** : l'invité réserve et paie la gamme de départ ; la course est enregistrée dans la gamme d'arrivée (dispatch, rémunération du chauffeur) avec la mention de l'offre. Nouveaux clients seulement ; journal des surclassements utilisés (course, apporteur, qui finance).
- **Ambassadeurs et apporteurs** : offres attachées au lien d'un client (Ambassadeur), d'un partenaire, d'une entreprise ou d'une campagne ; plafond mensuel facultatif (0 = illimité) ; suspension, retrait. Suivi : invités ayant rejoint, deuxième course, réglé sur 12 mois, surclassements offerts.
- **Mon espace › Ambassadeur de la Maison** : l'Ambassadeur prépare lui-même ses invitations nominatives (prénom, nom, langue), avec ses offres attachées d'office, et les transmet.
- Remplace le geste « Business au prix du Confort » (0.66.17). Aucune migration.

## [plugin 0.66.20] — Invitations : ce que la Maison réserve à l'invité

- Console › Clients › Invitations : statut à l'arrivée (Client habitué, VIP ; Silver, Gold, Signature par le gérant), attentions offertes (Greeter, attente prolongée, chauffeur préféré, attention à bord…), date de fin facultative et mot d'accueil personnel.
- L'invité les lit sur son invitation (« Ce que la Maison vous réserve ») ; tout s'applique à son compte dès son inscription (statut, attentions, historique de la fiche avec la note interne).

## [plugin 0.66.19] — Invitations : les membres des comptes entreprise peuvent recommander

- Correctif : la recherche « Recommandé par » écartait les personnes enregistrées comme membres d'un compte entreprise (ex. client VIP rattaché à sa société). Toute personne inscrite peut désormais recommander, en son nom propre.

## [plugin 0.66.18] — Invitations : recherche de la personne qui recommande

- Correctif : la recherche « Recommandé par » ne trouvait aucun client (nom lu dans un champ absent). Elle cherche désormais dans le prénom, le nom, l'e-mail et le téléphone, et retient d'elle-même le premier résultat ; « Aucun résultat » s'affiche si rien ne correspond.
- Les entreprises clientes peuvent aussi recommander (au nom de la société).

## [plugin 0.66.17] — Invitations nominatives et partenaires privilégiés

- **Console › Clients › Invitations** : la Maison prépare l'invitation d'un proche (prénom, nom, langue, recommandé par un client ou un partenaire, note interne) sans e-mail ni téléphone, puis la confie à la personne qui recommande (WhatsApp ou e-mail). États : préparée, confiée, ouverte, a rejoint la Maison, expirée, annulée. Validité 60 jours, un seul compte par invitation, renouvellement possible.
- **Mon espace** : le proche ouvre une invitation à son nom (prénom et nom déjà remplis), ajoute e-mail et téléphone ; son compte se rattache à la personne qui l'a recommandé. Dans « Recommander la Maison », la personne qui recommande voit les invitations préparées pour elle et les transmet d'un geste.
- **Partenaires privilégiés** (gérant) : geste « Avec les compliments de <partenaire> : votre première course en Business au prix du Confort ». Une seule fois, nouveau client, compte personnel, 60 jours, jamais sous le prix Confort du trajet, plafond de nouveaux invités par mois. Qui finance (partenaire sur sa commission, Maison, moitié-moitié) et coût de chaque geste dans le journal des gestes.
- Inclut 0.66.16 (gestionnaires de flotte). Aucune migration.

## [plugin 0.66.16] — Gestionnaires de flotte

- **Console › Chauffeurs › Flottes** : fiche de chaque gestionnaire (raison sociale, contact, SIRET, adresse, TVA), lien personnel envoyé par WhatsApp, nouveau lien, retrait. Chaque chauffeur se rattache à sa flotte (colonne Flotte).
- **Espace flotte** (`/flotte/?f=&k=`, servi par le plugin, sans page WordPress) : chauffeurs et état de leur dossier, proposition d'un nouveau chauffeur (candidat validé par la Maison, refusé si le véhicule est trop ancien), courses confiées à ses chauffeurs et rémunération par mois (relevé imprimable), pièces de la société à déposer (Kbis, registre VTC, assurance flotte, RC pro, URSSAF).
- Le gestionnaire ne voit ni le prix client ni l'adresse des clients (seulement aéroport, gare ou code postal) et n'affecte aucune course : la Maison affecte chauffeur par chauffeur.
- Pièces de la flotte rangées dans le Classeur (Partenaires, « fleet-… »), en attente de validation. Relevé d'auto-facturation d'un chauffeur de flotte établi au nom de la société.
- Inclut la 0.66.15 (grille de sous-traitance par année). Aucune migration.

## [plugin 0.66.15] — Grille de sous-traitance par gamme et par année du véhicule

- **Finances › Rémunération des chauffeurs** : nouvelle grille Confort, Business, Van, First (CDG, Orly, Le Bourget, Beauvais, Disneyland, Paris, petite couronne, mise à disposition), modifiable case par case. Case vide : prix au kilomètre (1,60 / 2,20 / 2,50 / 3,50 €) sur la distance de la course ; Confort au minimum 40 €.
- **Année du véhicule** (Chauffeurs, carte grise) : Business, Van, First de 2020 à 2023 payés 10 € de moins par course et par heure ; tarif plein à partir de 2024. Année manquante : tarif 2020–2023. Accueil en gare : + 5 € (Business, Van, First).
- **Véhicules acceptés** : Business, Van, First à partir de 2020 ; Confort à partir de 2023. Un véhicule trop ancien est signalé dans le choix du chauffeur et sur la ligne de rémunération.
- L'ancienne grille Paris (4 trajets) est remplacée. Aucune migration.

## [plugin 0.66.14] — Réserver une table chez une adresse partenaire

- **Mon espace › fiche d'une adresse** : « Réserver une table » ouvre un formulaire guidé (formule, jour, service et heure par créneaux de 15 min, adultes, enfants avec l'âge de chacun, chaise haute si un enfant a moins de 4 ans, occasion, fenêtre, allergies, chauffeur aller ou aller-retour). Jours de fermeture et capacité appliqués côté client et serveur.
- **Route `/portal/venue-request`** : la demande entre dans la file de la Maison (demande privée, expérience, source espace) et une copie part au partenaire avec le prénom et l'initiale du nom seulement, sans téléphone, e-mail ni adresse de prise en charge. Pour une adresse d'exemple, la copie partenaire arrive à l'adresse interne de la Maison, marquée « [Copie partenaire · exemple] ».
- Aucune migration.

## [plugin 0.66.13] — Classeur des pièces (migration 011)

- **Console › Classeur** : toutes les pièces des chauffeurs, clients, sociétés et partenaires, rangées par titulaire ; en cours, en attente, archives, refusées ; journal ; export ZIP du dossier complet ; pièces expirées, bientôt expirées, dossiers incomplets.
- **Plus aucune pièce chauffeur effacée** : une pièce remplacée est archivée, une pièce refusée reste un an (motif gardé). Reprise automatique des pièces déjà déposées.
- **Durées de conservation** par catégorie (10 ans pièces comptables, 5 ans contrats, collaboration + 5 ans pièces réglementaires) ; « À détruire » sur confirmation du gérant, jamais automatique ; conservation pour litige.
- **Bon de mission archivé automatiquement** au dossier du client ou de la société à chaque envoi.
- **Attestation de vigilance URSSAF** ajoutée au dossier chauffeur (6 mois, non bloquante).
- Suppression de compte : un candidat ne laisse rien ; un chauffeur qui a roulé garde ses pièces réglementaires le temps légal ; un client garde ses factures et bons.
- **0.66.11–0.66.12** : score qualité masquable par chauffeur ; changement de téléphone et d’e-mail dans Mon espace (code à la nouvelle adresse, ancienne prévenue).

## [plugin 0.66.10] — Horizon Driver : charte d’engagement, qualité et conformité

- **Charte d’engagement du chauffeur** (version 2026.1, en français, anglais, portugais et espagnol), dans l’application : écran de bienvenue, les dix valeurs de la Maison, texte officiel (articles 1 à 8 ; article 8 « Qualité et engagement professionnel »), signature. Écran de signature : nom, raison sociale, identifiant, version, date et heure, quatre cases jamais précochées, signature manuscrite au doigt avec « Effacer et recommencer », bouton « Signer mon engagement ». Confirmation avec Consulter / Télécharger le PDF signé / Continuer.
- Preuve conservée en base (tables 010) : horodatage du serveur, version et langue présentées, empreinte SHA-256 du texte, empreinte de la signature, IP hachée, navigateur. L’image de la signature est dans un dossier privé du site. Présentée comme signature électronique simple, jamais comme signature qualifiée. Une signature ne peut être ni modifiée ni supprimée.
- La signature n’active pas le compte : un candidat signe dans son application et la Maison le valide ensuite (validation refusée tant que la charte en vigueur n’est pas signée). La page d’invitation présente désormais les valeurs ; la charte se signe dans l’application.
- **Profil › Mon engagement auprès de la Maison** : statut et date de signature, versions signées (PDF), relecture de la charte et des standards, score qualité (« En cours d’évaluation » avant 3 évaluations, jamais 100 par défaut), formations, signalements avec observations ou contestation.
- **Console › Chauffeurs › Qualité & Conformité** : tableau filtrable (chauffeur, société, statut, période), export CSV, journal d’audit en ajout seul. Fiche chauffeur : signatures et PDF, évaluations (barème 20/20/20/15/10/10/5 modifiable), avis clients, signalements en trois niveaux avec décision écrite, suspension et réactivation des nouvelles attributions (motif obligatoire, missions déjà confiées inchangées), formations, message au chauffeur. Aucune exclusion automatique.
- **Versions de la charte** : brouillon à partir du texte en vigueur, liste des changements par langue, publication avec date limite et blocage facultatif des nouvelles missions après cette date. Une version publiée n’est jamais modifiée. Les chauffeurs sont prévenus (notification et e-mail).
- Le dispatch automatique et l’affectation manuelle respectent la suspension et, si activé, le blocage après date limite (le gérant peut forcer une affectation).
- Certification interne : non activée. Feature flag `driver_certification_enabled = false`, table préparée, aucune mention dans les interfaces.
- **Check-list avant départ par chauffeur** : case « Check-list » dans Console › Chauffeurs. Décochée, le chauffeur n’a plus la check-list ; il fait son suivi et la photo d’arrivée comme d’habitude.
- **Dossier chauffeur** : le contrôle du casier ne fait plus partie des pièces demandées.
- **Carton d’invitation** (Mon espace, e-mail, application chauffeur) : le logo officiel de la Maison remplace la mention « French Class Prestige » écrite en toutes lettres.
- Migration `supabase/migrations/010_driver_quality.sql` (non destructive), retour arrière `docs/010_driver_quality_rollback.sql`. Sans la migration, le module reste en retrait sans gêner le reste.

## [plugin 0.66.9] — Gamme de véhicule habituelle

- Mon espace › Mes préférences : le client choisit sa gamme habituelle (Confort, Business, First ou Van · Classe V).
- À la réservation, seule cette gamme est proposée et présélectionnée, avec « Voir les autres gammes › » pour en choisir une autre ce jour-là. Si les bagages ou le nombre de passagers imposent un Van, toutes les gammes réapparaissent.
- La gamme habituelle figure dans les préférences visibles par la Maison et le chauffeur.

## [plugin 0.66.8] — Réseau des chauffeurs, charte qualité, suppression de compte

- **Recommander un collègue** (application chauffeur › Profil) : lien d’invitation nominatif. Le collègue lit la Charte Chauffeur (Chauffeur Excellence System, Annexe A), l’accepte (date, version et empreinte conservées), renseigne son identité, son statut et son véhicule, puis dépose son dossier dans son application. Il reste inactif, sans aucune course, jusqu’à la validation par la Maison (Console › Chauffeurs › « Valider ce chauffeur », refusée si la charte manque ; avertissement si des pièces bloquantes manquent). La Maison reçoit un e-mail à chaque candidature.
- **Charte pour l’équipe en place** : chaque chauffeur peut la lire et l’accepter depuis son Profil ; une nouvelle version la redemande. La Console affiche la date d’acceptation et le parrain.
- **Faire découvrir la Maison** : le chauffeur partage un lien Mon espace à son nom ; ses proches sont accueillis « de la part de » lui (même mécanique que la recommandation client).
- **Supprimer mon compte** : depuis Mon espace (client), l’application chauffeur, et la fiche client de la Console (gérant). Confirmation écrite (SUPPRIMER). Effacé : identité, coordonnées, préférences, dates, accès, rattachements, fiche interne, messages, coordonnées des passagers, photos et documents (chauffeur). Conservé sans nom, e-mail ni téléphone : courses et paiements passés (obligation comptable de 10 ans). Refusé tant qu’une course ou mission à venir est ouverte.

## [plugin 0.66.7] — Comptes préparés : la recommandation s’y rattache

- La Maison peut préparer le compte d’un invité avant sa recommandation (Nouveau client, invitation décochée) et régler son statut, ses attentions et son tarif.
- Quand cette personne arrive ensuite par le lien d’invitation d’un client et s’inscrit ou se connecte avec le même e-mail, la recommandation se rattache à son compte préparé : la fiche le note, et sa lettre de bienvenue nomme la personne qui l’a recommandée.
- Garde-fous : seulement pour un compte jamais ouvert, sans course passée, et pas déjà recommandé ; la première recommandation reste la bonne. Aucun rattachement par téléphone seul (personne ne peut réclamer le compte d’un autre).
- Mon espace : carte « Préparé pour vous par la Maison » (statut, attentions offertes, tarif préférentiel, qui l’a recommandé). Les consignes internes (discrétion, note, étiquettes) n’y apparaissent jamais.
- Console : repère « Compte préparé » dans la liste et sur la fiche ; première connexion notée dans l’historique.

## [plugin 0.66.6] — Console : clients classés, fiche client enrichie, recherche unique, page « Aujourd’hui »

- **Clients** : onglets Tous · Particuliers · Sociétés (collaborateurs rangés sous leur société), filtres statut, étiquette et dernière course, tris (montant réglé sur 12 mois, nombre de courses, dernière course, nom), vues enregistrées par membre de l’équipe. Recherche instantanée dans la liste.
- **Fiche client et fiche société** : chiffres sur 12 mois (réglé, courses, panier moyen, dernière course, recommandés), statut en un clic (Silver, Gold, Signature réservés au gérant ; Access, Business, Executive, Signature, Bespoke pour les sociétés), échéance du statut, étiquettes libres, attentions personnelles à cocher, tarif négocié d’un particulier (remise jusqu’à 30 %, appliquée à ses réservations dans Mon espace), anniversaire, note interne jamais visible du client, historique daté de chaque changement.
- Les attentions, étiquettes et la note apparaissent sur chaque réservation du client dans la Console.
- **Recherche unique** en haut de la Console (⌘K / Ctrl K) : clients, sociétés, références, adresses, chauffeurs, plaques.
- **Aujourd’hui** : sans chauffeur, paiements attendus, demandes sans réponse ; alertes avec action (vol en retard ou annulé si AeroDataBox est configuré, documents de chauffeur, bon client qui ne réserve plus, anniversaires et dates importantes de la semaine).
- Statut « Black » affiché « Signature » (clé interne inchangée).
- Aucune migration de base : fiches gardées dans WordPress (`fcp_cprof_*`), vues dans les préférences de l’utilisateur.

## [plugin 0.66.5] — La gamme Classe S s’appelle désormais « First »

- Le nom « Signature » est réservé au statut de membre le plus élevé ; la gamme de véhicule Mercedes Classe S devient « First » partout : site, Mon espace, console, grilles de tarifs, reçus, ordres de mission, récapitulatifs, application chauffeur.
- Seul le libellé change : le code interne de la gamme reste `s`, les tarifs et les réservations existantes ne sont pas touchés.

## [plugin 0.66.4] — Carton d’invitation dans la lettre de bienvenue

- La lettre reçue par une personne recommandée s’ouvre sur le carton « Invitation personnelle — de la part de [Nom] », avec la société le cas échéant (bleu nuit et or, compatible Gmail, Outlook et Apple Mail).
- `EmailLayout::inviteCard()`, `WelcomeEmail::splitReferrer()` ; test ajouté (86 tests unitaires).

## [plugin 0.66.3] — Invitation nominative, à titre personnel ou au nom de la société

- **Carton d'invitation** (Mon espace › Profil) : « Invitation personnelle — de la part de Ludovic Simonnet — French Class
  Prestige », bouton « Partager mon invitation ». Message partagé signé du nom complet (« Ludovic Simonnet vous invite à
  découvrir French Class Prestige… Vous y serez accueilli de sa part. »).
- **Au nom de la société** : dans un compte professionnel, l'invitation porte aussi le nom de l'entreprise
  (« Claire Durand, de Maison Vendôme »), avec un lien distinct du lien personnel ; chacun a sa liste
  « Ils nous ont rejoints de votre part ».
- **Arrivée par le lien** : le même carton, nom complet en grand, puis « Bienvenue à la Maison ».
- **Aperçu du lien** dans WhatsApp, Messages, Mail : « Ludovic Simonnet vous invite chez French Class Prestige ».
- Lettre de bienvenue : « Claire Durand, de Maison Vendôme, nous a fait l’honneur de nous recommander auprès de vous… »

## [plugin 0.66.2] — E-mail de bienvenue plus chaleureux, recommandation, mode sombre

- **Bienvenue dans Mon espace** : nouveau texte (accueil de la Maison, préférences transmises à chaque chauffeur,
  équipe joignable personnellement, P.-S. WhatsApp), emblème de la Maison sur bandeau bleu nuit, signature
  « L’art d’accompagner ». Objet « Bienvenue chez French Class Prestige, Prénom ».
- **Recommandation** : champ « Recommandé par » à la création d'un client dans la Console. L'e-mail nomme et remercie
  la personne (« M. Lambert nous a fait l’honneur de nous recommander auprès de vous… ») et l'objet devient
  « De la part de M. Lambert — bienvenue chez French Class Prestige ». Mention visible dans la liste des clients.
  Stockage provisoire en option WordPress, en attendant la table des recommandations (spécification « Partager et recommander »).
- **Prénoms** : « ludovic » ou « LUDOVIC » s'affichent « Ludovic » dans tous les e-mails et messages (graphies mixtes respectées).
- **Mode sombre** : tous les e-mails demandent aux messageries de garder les couleurs claires (Apple Mail et iOS
  assombrissaient l'ivoire et ternissaient l'or). Lien de connexion et accès Console reprennent le même gabarit.
- **Client venu de lui-même** : à sa première connexion (adresse prouvée), il reçoit une seule fois la même lettre de
  bienvenue, ouverte par « Vous avez choisi de nous rejoindre, et nous en sommes sincèrement heureux. Merci pour la confiance
  que vous accordez à la Maison. » Pour une entreprise : remerciement au nom de la société et mention de la validation en cours.
  Lettre commune aux trois cas : `Application/WelcomeEmail` (testée).
- **Recommander la Maison** (Mon espace › Profil) : lien personnel partagé par la feuille de partage du téléphone
  (WhatsApp, Messages, Mail…) ou copié sur ordinateur ; liste « A rejoint la Maison » (prénom et initiale seulement).
  Le proche qui ouvre le lien arrive sur la création de compte avec « De la part de Ludovic S. — Bienvenue à la Maison » ;
  sa lettre de bienvenue nomme et remercie la personne qui l'a recommandé. Lien valable 30 jours sur l'appareil,
  sans vocabulaire de parrainage ni réduction. Routes `GET /portal/recommend` et `GET /portal/referrer`.
- **Comptes personnel et professionnel** (Mon espace › Profil › Mes comptes) : chaque compte est présenté avec son usage
  (« Vos déplacements privés », « Compte professionnel ») et un bouton « Passer en personnel » / « Passer en professionnel ».
  Un client inscrit à titre personnel peut « Ajouter le compte de ma société » (société, fonction, département) sans
  se réinscrire : compte entreprise en attente de validation, réglé par carte d'ici là, lui administrateur, Maison prévenue,
  questionnaire entreprise proposé ensuite. Trajets et factures restent séparés. Route `POST /portal/add-company`.
- Un proche arrivé par un lien de recommandation choisit librement Particulier ou Entreprise à la création de son compte.
- Signature réglable par la variable `FCP_MAIL_SIGNER` (par défaut « La Maison French Class Prestige »).

## [plugin 0.66.1] — Console : filtres des réservations et fiche client

- Réservations : les filtres À valider, À traiter, À venir, Confirmées, Passées et Toutes réagissent enfin au clic (ils n'étaient pas branchés).
- Une course s'ouvre aussi depuis le Planning ou une fiche client quand la liste des réservations n'a pas encore été chargée.
- Clients › Particuliers et contacts : toucher un client ouvre sa fiche — coordonnées, appel, WhatsApp, e-mail, préférences à bord, courses à venir et historique (chaque course s'ouvre, avec retour à la fiche), nouvelle course et invitation.
- Téléphone : panneau latéral plein écran et vraiment caché une fois fermé (plus d'ombre sur le bord droit), barre du haut allégée.

## [plugin 0.66.0] — Mes envies et la Sélection de la Maison

- Préférences du client enrichies : envies (gastronomie, culture, bien-être…), voyages et séjours (week-ends, étranger, sur mesure, croisières), moments, budget indicatif.
- Interrupteur « Suggestions de la Maison » (coupé = aucune proposition) et option « Autour de moi » (position approximative, jamais enregistrée).
- « Mes voyages » : destinations déclarées par le client, même sans réservation chez la Maison ; retirées 2 jours après la fin du séjour.
- Mon espace : écran Mes envies, entrée dans Profil, carte « La Sélection de la Maison » sur l'accueil (particuliers).

## [plugin 0.65.0] — Inscription des entreprises depuis le site

- **Mon espace, inscription** : choix « Particulier / Entreprise ». Une entreprise indique sa société,
  sa fonction (facultatif) et le département concerné par les déplacements (direction générale,
  administration, commercial, marketing, communication, ressources humaines, achats, autre).
- **Création du compte** une fois l'e-mail prouvé (lien ou code de l'e-mail d'inscription) : compte
  entreprise « en attente de validation », la personne inscrite en est l'administratrice, règlement
  **par carte** à la réservation (jamais sur facture avant la décision du gérant). E-mail d'alerte à la Maison.
- **Profil de votre entreprise** (`POST /fcp/v1/portal/company-profile`, `Domain/CompanyProfile`) :
  collaborateurs, utilisateurs réguliers de taxi ou VTC, trajets par mois, besoins, prestataire actuel,
  budget mensuel facultatif. Écran ouvert juste après l'inscription (bouton « Plus tard »), puis rappelé
  sur l'accueil de Mon espace tant qu'il n'est pas rempli. Réservé à l'administrateur et au travel manager.
- **Console** (Clients → Comptes) : entreprises à valider en tête avec un bandeau, profil lisible sur la
  fiche, bouton « Valider ce compte entreprise » (gérant). Refuser = « Supprimer le compte ».
- **Base** : migration `008_organizations_company_profile` (`organizations.status`, `profile`,
  `validated_at`). À appliquer **avant** de publier le plugin ; sans elle, Mon espace et la Console
  restent lisibles mais aucune entreprise ne peut s'inscrire.

## [plugin 0.64.0] — CO₂ de chaque course (information GES, art. L1431-3 du Code des transports)

- **Calcul** (`Domain/Carbon`) : distance × consommation réelle moyenne du véhicule × facteurs ADEME
  Base Empreinte (gazole B7 3,10 kg/L, essence E10 2,70 kg/L, électricité 0,052 kg/kWh).
  Gabarit berline ou van selon la gamme ; énergie du véhicule renseignée dans la Console
  (onglet Chauffeurs), sinon devinée d'après le modèle (300e, EQV…), sinon diesel (prudent).
- **Distance** (`Application/CarbonService`) : compteur relevé en fin de mise à disposition ;
  sinon distance routière du trajet (Géoplateforme IGN + OSRM) ; sinon kilomètres inclus du forfait.
- **Moments** : estimation à la confirmation et à l'affectation du chauffeur ; valeur définitive
  à la fin de la course. Enregistrée dans `flexible_json.co2`.
- **Affichage** : reçu (page et PDF, avec la mention de méthode), e-mails de confirmation et de reçu,
  Mon espace (chaque trajet, onglet Facturation : total de l'année et relevé CSV pour le bilan
  carbone), Console (détail de la course). Rien dans l'application chauffeur.

## [1.1.0] — Contrôle des numéros de vol (plugin v0.9.0)

- Nouvelle route `GET /fcp/v1/flight-check?flight=&date=&airport=&dir=` : le vol doit
  arriver (`dir=arr`) ou partir (`dir=dep`) de l'aéroport **exact** du trajet (CDG ≠ Orly ≠ Le Bourget).
- `POST /enquiries` : si `flight_airport` est fourni, un vol qui ne correspond pas est refusé (422,
  `errors.flight_number`) ; si le fournisseur est indisponible, la demande passe avec la mention
  « [Vol à vérifier par la Maison] ».
- Fournisseur : AeroDataBox (RapidAPI). Réglages wp-config : `AERODATABOX_API_KEY`
  (obligatoire pour activer le contrôle), `AERODATABOX_HOST` (facultatif). Réponses en cache 30 min.
- Tests unitaires : `FlightVerifierTest`.

## [1.0.1] — Remise en cohérence (documentation, environnement, script de migration)

> **Aucune modification applicative.** Le code exécuté (plugin **v0.8.1**,
> thème **v0.2.0**) est **inchangé** par rapport à `v1.0.0` : aucun
> comportement, aucune signature, aucune requête modifiés. **Aucune nouvelle
> migration** n'est introduite — le script `001` existant est corrigé pour les
> futurs déploiements ; les bases déjà en service ne nécessitent aucune action.

### Corrigé
- **`supabase/migrations/001_initial_schema.sql`** *(correctif déjà présent
  depuis le commit `6d565fa`, antérieur à cette entrée)* : ajout de
  `alter table public.enquiry_reference_counters enable row level security;`,
  omis à l'origine alors que l'en-tête du script annonçait « RLS activée sur
  toutes les tables ». **La production était déjà conforme** (RLS activée lors
  du déploiement via l'assistant Supabase) ; le correctif garantit qu'un
  **redéploiement depuis le dépôt** reproduise le même état. Le tag `v1.0.0`
  ne contenait pas cette ligne, d'où la présente version.
- **`.env.example`** : retrait de 7 variables devenues obsolètes en v0.8.0
  (`DIDOMI_SDK_EMBED`, `DIDOMI_NOTICE_ID`, `DIDOMI_PURPOSE_ANALYTICS`,
  `DIDOMI_PURPOSE_MARKETING`, `DIDOMI_VENDOR_PLAUSIBLE`, `PLAUSIBLE_DOMAIN`,
  `PLAUSIBLE_SCRIPT_URL`) et ajout des 4 variables réellement consommées mais
  absentes du modèle (`TARTEAUCITRON_PRIVACY_URL`, `TARTEAUCITRON_SCRIPT_URL`,
  `GOATCOUNTER_ENDPOINT`, `GOATCOUNTER_SCRIPT_URL`). Un environnement
  configuré depuis l'ancien modèle aurait eu consentement et analytics
  inopérants. `BREVO_WHATSAPP_SENDER` conservée en réservé commenté.
- **`docs/HORIZON_CONTINUITY_SPRINT1.md`** : 10 tables (et non 9), RLS 10/10,
  59 tests (et non 56), repère de commit actualisé, correction RLS signalée
  comme déjà reportée dans le dépôt, écart `v1.0.0` documenté, Sprint 1
  explicitement clôturé avec passage au Sprint 2.
- **Commentaires de code uniquement** (aucun changement de comportement) :
  `Support/Logger.php` — le commentaire annonçait `WP_DEBUG_LOG` alors que le
  code teste `WP_DEBUG` ; `Support/RateLimiter.php` — le commentaire annonçait
  une « fenêtre glissante » alors que l'implémentation est une fenêtre fixe
  ancrée sur la dernière requête autorisée.

### Garantie
- 59 tests / 153 assertions — inchangés, 0 régression.
- Aucun fichier applicatif modifié hors commentaires.

## [0.8.1] — Semaine 6 (correctif recette — `wp_localize_script` stringifie les booléens)
### Corrigé
- Recette staging du lot 0.8.0 : `fcpConsentConfig.configured` /
  `fcpAnalyticsConfig.configured` sont reçus comme la **chaîne** `'1'`/`''`
  côté navigateur (`wp_localize_script()` convertit toujours ses valeurs en
  texte — comportement WordPress standard), alors que `consent.js`/
  `analytics.js` comparaient strictement à `true`. Le CMP ne s'initialisait
  donc jamais malgré une configuration correcte. Comparaison élargie pour
  accepter `true` et `'1'`.
### Garantie
- Aucune autre modification — 59 tests / 153 assertions, 0 régression.

## [0.8.0] — Semaine 6 (migration vers des solutions gratuites — consentement/analytics)
### Changé
- **Consentement** : Didomi → **tarteaucitron.js** (open source, gratuit,
  auto-hébergeable). Façade `window.fcpConsent` gardée **strictement
  identique** (`hasConsent`/`onChange`/`openPreferences`) — aucun appelant
  (`form.js`, `analytics.js`) n'a eu besoin d'être modifié pour cette
  raison. Intégration uniquement via les points officiels documentés
  (`tarteaucitron.services`, `tarteaucitron.job`, `tarteaucitron.init()`,
  `tarteaucitron.userInterface.openPanel()`).
- **Analytics** : Plausible → **GoatCounter** (gratuit en faible volume,
  aucun serveur à gérer). Façade `window.fcpAnalytics` gardée strictement
  identique (file bornée/dédupliquée). Utilise uniquement
  `window.goatcounter.count()` ; une petite file d'attente locale gère la
  fenêtre de chargement du script (absente chez GoatCounter, contrairement
  au shim `window.plausible.q`).
- `Config` : `DIDOMI_*`/`PLAUSIBLE_*` remplacés par `TARTEAUCITRON_PRIVACY_URL`/
  `TARTEAUCITRON_SCRIPT_URL` et `GOATCOUNTER_ENDPOINT`/`GOATCOUNTER_SCRIPT_URL`.
- `ConsentCategory::isDidomiManaged()` → `isCmpManaged()` (renommage neutre,
  logique inchangée).
- Nouvelle documentation : `docs/CONSENT_TARTEAUCITRON.md`,
  `docs/ANALYTICS_GOATCOUNTER.md`. Les docs Didomi/Plausible d'origine sont
  conservées comme historique (marquées comme remplacées).
### Garantie
- Aucune modification de `Communication`/Brevo, des consentements métier
  Horizon (`contacts.consent_marketing`), ni du formulaire lui-même.
- 59 tests / 153 assertions — 0 régression.

## [0.7.3] — Semaine 5 (correctif recette — `hidden` neutralisé par le thème)
### Corrigé
- **A2 (suite)** : le correctif 0.7.2 positionnait correctement l'attribut
  `hidden` (vérifié via `element.hidden === true`), mais le thème applique un
  `display` explicite aux balises `<section>`, ce qui neutralise l'effet
  visuel natif de `[hidden]`. Ajout de `.fcp-summary[hidden]`,
  `.fcp-confirmation[hidden] { display: none; }` dans `form.css` pour
  rétablir l'effet attendu sans dépendre du thème.
### Garantie
- Aucune autre modification — 56 tests / 153 assertions, 0 régression.

## [0.7.2] — Semaine 5 (correctif recette — désynchronisation du récapitulatif)
### Corrigé
- **A2** (recette staging) : les champs du formulaire restent modifiables
  pendant l'affichage du récapitulatif (pas de verrouillage). Toute
  modification (`input`/`change`) alors que le récapitulatif est affiché
  l'invalide désormais automatiquement (retour à « Vérifier ma demande »)
  au lieu de laisser un texte qui ne correspond plus aux données réellement
  envoyées à la confirmation.
### Garantie
- Aucune autre modification — 56 tests / 153 assertions, 0 régression.

## [0.7.1] — Semaine 5 (correctif recette — focus programmatique C1/C2)
### Corrigé
- **A4** (recette staging) : le focus automatique vers `#fcp-form-errors`
  (après erreur, C1) et `#fcp-confirmation` (après succès, C2) pouvait être
  ignoré par le navigateur lorsque l'appel `.focus()` intervenait dans la
  même exécution que le retrait de `hidden` (recalcul d'affichage pas encore
  effectué). Le focus est désormais différé d'une frame (`requestAnimationFrame`,
  repli synchrone si indisponible) via un nouvel helper `focusSoon()`.
### Garantie
- Aucune autre modification (`Communication`/Brevo, Didomi/Plausible,
  consentements, logique métier) — 56 tests / 153 assertions, 0 régression.

## [0.7.0] — Semaine 5 (UX, responsive, accessibilité — formulaire)
### Ajouté
- **C1** : `tabindex="-1"` sur `#fcp-form-errors` — le focus programmatique
  déjà appelé dans `form.js` devient réellement effectif après une erreur.
- **C2** : `tabindex="-1"` sur `#fcp-confirmation` + `focus({preventScroll:true})`
  après succès réel, sans double déplacement de défilement.
- **C3** : état d'envoi visible (« Envoi en cours… », `aria-busy`, bouton
  visuellement désactivé), restauré uniquement en cas d'échec.
- **C4** : `scrollIntoView` instantané si `prefers-reduced-motion: reduce`,
  repli sûr si `matchMedia` indisponible.
- `tests/Unit/FormRendererMarkupTest.php` + stubs WP de test dans
  `tests/bootstrap.php` (aucun effet en environnement réel).
- `docs/UX_ACCESSIBILITY_S5.md`, `docs/RECETTE_UX_S5.md` : documentation,
  constat sur les template-parts inertes (décision reportée après RC),
  protocole de mesure C5/C6/C7 (contraste, zones tactiles, zoom 200 %) —
  corrections conditionnelles à un écart mesuré en staging, non anticipées.
### Garantie
- Aucune modification de `Communication`/`Brevo`, `Didomi`/`Plausible`,
  des événements analytics ni des consentements métier Horizon.
- 56 tests / 153 assertions — 0 régression sur les 54 précédents.

## [0.6.0] — Semaine 5 (analytics Plausible, gated par consentement)
### Ajouté
- **`window.fcpAnalytics`** (`track`/`trackOnce`) : file d'attente bornée (20)
  et dédupliquée par clé, mémoire de page uniquement (jamais persistée).
  N'interroge jamais Didomi directement — s'appuie uniquement sur
  `window.fcpConsent`. Utilise le shim officiel Plausible (aucun moteur de
  chargement maison).
- **Injection du script Plausible** strictement post-consentement, unique
  (garde d'état `not_started/loading/loaded/failed`), sans relance automatique
  après échec réseau/bloqueur.
- **`consent.js`** (additif) : `hasConsent('analytics')` exige désormais
  purpose **et** vendor Plausible quand `DIDOMI_VENDOR_PLAUSIBLE` est
  configuré ; comportement inchangé si vide.
- **Instrumentation formulaire** : `enquiry_form_viewed/_started/_submitted/
  _success/_error`, mutuellement exclusifs et scopés par tentative
  (`attemptId`) — un nouvel essai après échec redéclenche `submitted`.
- **Clics de contact** génériques (`tel:`, `mailto:`, `wa.me`) : `phone_clicked`,
  `email_clicked`, `whatsapp_clicked`, sans aucune donnée transmise.
- `Config` : `PLAUSIBLE_SCRIPT_URL`, domaine/URL validés et neutralisés si
  invalides (jamais transmis tels quels au navigateur).
- `docs/ANALYTICS_PLAUSIBLE.md` : configuration, événements, procédure de
  recette, limite connue sur le retrait de consentement.
### Garantie
- Sans `PLAUSIBLE_DOMAIN` ou sans consentement analytics : **aucune requête**
  vers Plausible. Une panne Plausible ne produit **aucune erreur bloquante**
  et n'affecte jamais la création d'une demande Horizon.
- 54 tests / 148 assertions — 0 régression sur les 48 tests précédents.

## [0.5.0] — Semaine 5 (consentement Didomi)
### Ajouté
- **Consentement (Didomi)** : injection du snippet officiel (jamais reconstruit)
  au plus haut de `<head>`, injection unique, aucune sortie sans configuration.
- `ConsentCategory` (Domain, pur) : functional/analytics/marketing ; `functional`
  jamais envoyé à l'API Didomi (garde-fou testé).
- Configuration centralisée sans valeur en dur : `DIDOMI_SDK_EMBED`,
  `DIDOMI_PURPOSE_ANALYTICS`, `DIDOMI_PURPOSE_MARKETING`, `DIDOMI_VENDOR_PLAUSIBLE`.
- Façade `window.fcpConsent` (`hasConsent`, `onChange`, `openPreferences`) —
  s'appuie uniquement sur les points d'intégration officiels Didomi
  (`didomiOnReady`/`didomiEventListeners`), aucun moteur de chargement maison.
- `docs/CONSENT_DIDOMI.md` : configuration console, variables, mécanisme de
  chargement natif à appliquer au lot Plausible, procédure de recette.
### Garantie
- Sans configuration : `functional` = `true`, `analytics`/`marketing` = `false`
  (deny-by-default), aucune bannière, aucune erreur.
- Aucun impact sur la couche Communication/Brevo ni sur les consentements
  métier Horizon (`contacts.consent_marketing` reste séparé).
- 48 tests / 138 assertions — 0 régression sur les 43 tests précédents.

## [0.4.0] — Semaine 5 (couche de communication + Brevo Email)
### Ajouté
- **Couche de communication générique** indépendante du fournisseur : contrats
  `CommunicationProvider` / `EmailProvider` / `WhatsAppProvider` (réservé),
  objets-valeur (`OutboundMessage`, `EmailMessage`, `SendOutcome`), rendu de
  templates FR i18n-ready (`EmailTemplateRegistry`).
- **Outbox résiliente** (`OutboxProcessor`) : file `pending → processing → sent /
  retry_scheduled → failed`, « claim » atomique (pas de double envoi), réessais
  bornés à délai progressif, relance manuelle.
- **Brevo Email** (`BrevoEmailProvider` + `BrevoClient`) : accusé de réception
  client + notification interne équipe, historisés.
- Migration `005_communication_messages.sql` (source de vérité + outbox).
- Back-office : section **Messages transactionnels** dans la fiche (sens, statut,
  horodatages, erreurs, bouton **Relancer**).
- Traitement asynchrone via WP-cron (immédiat après une demande + filet 5 min).
### Garantie
- **Un échec d'e-mail n'empêche ni ne perd jamais une demande Horizon.**
- Le lien `wa.me` vers le numéro public reste inchangé.

## [0.3.0] — Semaine 4 (back-office Horizon)
- Menu Horizon protégé par capacité `fcp_horizon_access`, tableau de bord, liste,
  fiche (client, mission, communications, journal), changement de statut contrôlé
  + note interne. Migration `004_enquiry_notes.sql`.

## [0.2.x] — Semaine 3 (durcissements)
- `/form-token` (jeton anti-cache), `Idempotency-Key`, `/receipt`, compat clés
  Supabase legacy/`sb_secret_`, purge IP 12 mois (`003`), harnais de tests
  d'intégration hors ligne.

## [0.1.0] — Semaines 1–2 (socle + parcours public)
- Plugin, API v1 (`/health`, `/enquiries`, `whatsapp-opened`), formulaire
  intelligent, référence FCP serveur, migrations `001`/`002`, thème enfant Divi.
