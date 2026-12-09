# Horizon Membership — livraison 0.67.0 (branche `feature/membership`)

Programme Private (Silver, Gold, Signature) et Corporate (Access, Business, Executive, Signature, Bespoke),
intégré au bridge WordPress et à Mon espace sans rien retirer de l'existant.

**État à la livraison : fermé.** Drapeau `membership_enabled` coupé, formules, versions, remises et privilèges en
brouillon, aucun prélèvement automatique. Les clients ne voient rien tant que le gérant n'a pas ouvert le programme
(Console › Membership › Réglages et ouverture), sauf les clients de recette qu'il désigne.

## Ce qui a été ajouté

| Domaine | Fichiers |
|---|---|
| Base (non destructive) | `supabase/migrations/009_membership.sql`, tests `supabase/tests/009_membership_test.sql`, retour arrière `docs/009_membership_rollback.sql` |
| Moteurs métier purs | `includes/Domain/Membership/` : Catalog, MemberPricing, BookingOptions, Qualification, Schedule, CardToken, BillingPolicy, Savings, CorporatePolicy, Dashboard |
| Données | `includes/Data/MembershipRepository.php`, `SupabaseGateway::rpcResult` |
| Cas d'usage | `includes/Application/Membership/MembershipService.php` |
| API | `includes/Api/MembershipController.php` (Mon espace, partenaires, Console), `VerifyPage.php` |
| Réservation | `PortalController::book` accepte `member_option` (recalcul serveur), `Checkout` accepte un montant en centimes |
| Mon espace | `site/home-v3/fcp-membership.js` (chargé par `fcp-espace.js`) |
| Console | onglet Membership : `assets/js/membership-console.js` |

Correspondance avec les entités demandées : `corporate_members` = `organizations` + `account_members` existants ;
`partners` = `membership_partners` (fiche publique, reliée si besoin au compte partenaire) ; `partner_privileges` =
`membership_partner_privileges` ; `partner_redemptions` = `membership_partner_redemptions` ; `membership_audit_logs` =
`audit_logs` existant. Ajouts : `membership_settings`, `membership_usages` (registre des avantages et des coûts réels),
`membership_billing_events` (webhooks rejoués sans effet), vue `membership_balances`.

## Règles appliquées

- **Tout est administrable** : mensualités, frais, engagement, quotas, périodicité, report, remises par formule /
  prestation / gamme / destination, marge minimale, trajets couverts, délais, TVA des mensualités, privilèges.
  Aucun montant dans l'interface : Mon espace affiche ce que renvoie le serveur.
- **Versions figées** : une version approuvée ne se modifie plus (déclencheur SQL). Une adhésion garde sa version.
- **Distinction stricte** : INCLUS DANS VOTRE ABONNEMENT · SURCLASSEMENT OFFERT · TARIF MEMBRE · PRESTATION
  SUPPLÉMENTAIRE PAYANTE. Remise + surclassement jamais cumulés ; inclus + surclassement autorisé.
- **Droits** : réservés à la confirmation, consommés à la clôture de la course, rendus si annulation au-delà du délai
  réglé (24 h), perdus en deçà. Fonctions SQL atomiques avec verrou et clé d'idempotence : pas de double consommation.
- **Remise** : calculée côté serveur, réduite automatiquement si elle passe sous la marge minimale (20 %) ; coûts et
  marges jamais envoyés au client. Comptes à tarif négocié : la remise Membership ne s'y ajoute pas.
- **Silver** : 6 courses payantes, réalisées et intégralement réglées sur 6 mois glissants ; annulées, remboursées,
  offertes ou incluses exclues. Notifications à la 3e, 5e et 6e course. Attribution automatique seulement une fois
  la formule Silver ouverte.
- **Carte** : nominative, métal et relief selon le statut, retournement, QR au verso. Le QR est un jeton signé de
  5 minutes sans donnée personnelle ; la page de vérification n'affiche que statut, nom abrégé, formule, numéro, validité.
- **Partenaires** : un privilège ne se publie jamais sans date d'accord signé, ni pour un partenaire de démonstration
  (contrôle SQL). Validation par l'espace partenaire, en scannant le QR ou par numéro de membre + code à 4 chiffres.
- **Pilotage** : la valeur publique d'une prestation incluse n'est jamais comptée en chiffre d'affaires ; aucun coût
  forfaitaire (pas de 35 € par Silver) ; seuls les coûts réels relevés à la clôture entrent dans les marges.
- **Mensualités** : calendrier prévu sur l'engagement ; suivi manuel (payée, échouée, offerte) ; retard → droits actifs
  7 jours, puis pause des droits inclus, suspension à 30 jours ; une course confirmée n'est jamais remise en cause.

## Interprétations à valider

1. « Signature » est à la fois une gamme de véhicule (code `s`) et un statut. Côté client, la gamme s'affiche
   « First · Classe S » dans le Membership. Le reste du site garde « Signature » pour la gamme : à harmoniser.
2. Le statut « Black » prévu jusqu'ici devient « Signature » (valeur conservée en base, affichée Signature).
3. Transferts, surclassements et Greeters attribués en début d'année d'adhésion (comme l'exemple « 48 disponibles ») ;
   heures de mise à disposition attribuées chaque mois (3 h Executive et Signature Private, 6 h Corporate Signature),
   reportables 3 mois ; conciergerie mensuelle non reportable. Tout est modifiable par version.
4. Transferts inclus : forfaits Paris ↔ aéroports, dans Paris, gares, CDG ↔ Orly (réglable). Aller-retour ou Greeter :
   la Maison applique les droits à la confirmation (le choix automatique porte sur un trajet simple).
5. Couleurs : le cahier des charges (#10213D, #C6A35E, #F7F4ED) est appliqué aux écrans Membership ; Mon espace et la
   Console utilisent encore #0B1F3A et #C6A15B. Une seule référence est à choisir.

## Non activé volontairement

- Prélèvement automatique (Stripe Billing, SEPA) : structure prête (`membership_billing`, événements idempotents),
  création d'abonnement Stripe non branchée. La souscription crée une demande traitée par le référent.
- Ouverture aux clients, formules, remises, privilèges : brouillons à valider.
- TVA des mensualités : 20 % par défaut pour le calcul HT interne, **à confirmer avec l'expert-comptable**
  (abonnement mêlant transport à 10 % et conciergerie à 20 %).

## Tests

- SQL : `supabase/tests/009_membership_test.sql` sur une copie locale du schéma de production (numéros, une adhésion
  par titulaire, attribution idempotente, cas 3 « 48 → 47 », double clic, consommation rejouée, restitution,
  solde insuffisant sans réservation partielle, droits en pause, report par ordre d'expiration, ajustement refusé,
  version figée, privilège sans accord refusé, justificatif à usage unique et expiré, webhook rejoué). Migration
  appliquée deux fois (idempotente) puis retour arrière et réapplication.
- PHP : `tests/Unit/MembershipTest.php` (27 cas, dont tous les exemples chiffrés du cahier des charges) ; toute la
  suite unitaire et d'intégration passe ; `php -l` sur tout le plugin.
- Front : test de rendu du module Mon espace (carte, droits, économies, formules, choix à la réservation) et captures
  des cinq finitions.

## Mise en production (après accord)

1. Sauvegarde de la base, puis `009_membership.sql` sur la base de recette, puis `supabase/tests/009_membership_test.sql`.
2. Publication du bridge 0.67.0 sur le site de recette ; mise à jour de la référence jsDelivr de `fcp-espace.js`
   (le module Membership est chargé depuis le même dossier).
3. Console › Membership : approuver et mettre en vigueur les versions, régler les remises, ajouter les clients de recette.
4. Recette complète (adhésion, réservation avec chaque option, annulation, clôture, partenaire, mensualités).
5. Base de production, puis ouverture aux clients quand les conditions commerciales sont validées.
