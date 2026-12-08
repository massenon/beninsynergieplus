# Architecture des processus métier de chaque page

Légende : **Acteur** = visiteur (V), membre candidat (C), administrateur connecté (A, avec rôle). **Composant** = classe Livewire ou vue Blade cible (`App\Livewire\...`, `resources/views/...`). Règles notées `PM-xx` (processus métier). Les pages statiques n'ont pas de composant Livewire : elles sont rendues en Blade (rendu serveur complet pour le SEO) et seuls les formulaires et listes filtrables sont Livewire.

## 0. Règles transverses
- PM-01 Toute page publique est rendue côté serveur en HTML complet (aucun contenu essentiel injecté par JS).
- PM-02 Toute écriture passe par une classe `Action` (`app/Actions/<Module>/`) appelée par le composant Livewire ; le composant ne contient ni requête métier ni règle.
- PM-03 Toute entrée est validée par un `Form Object` Livewire (`app/Livewire/Forms/`) qui réutilise les mêmes règles que le test.
- PM-04 Tout formulaire public a : jeton CSRF (automatique), honeypot + délai minimal (spatie/laravel-honeypot), limitation de débit (`RateLimiter`, voir SECURITE_LOGIN §7), consentement RGPD explicite et lien vers la politique de confidentialité.
- PM-05 Toute modification admin est journalisée (spatie/activitylog) : qui, quoi, ancien/nouveau (champs sensibles masqués).
- PM-06 États vides, chargement (`wire:loading`), erreur de champ, erreur serveur (page 500 propre + toast) sont définis pour chaque écran ; aucun écran ne reste muet.
- PM-07 Les e-mails et notifications sont envoyés en file (`ShouldQueue`), jamais dans la requête (NOTIFICATIONS_SYSTEMS_INSTRUCTION).
- PM-08 Suppressions logiques (`SoftDeletes`) pour adhésions, membres, dons, messages, événements, articles ; suppression définitive réservée au super admin (MODAL_DELETE_POPUP_WARNING).

---

## PARTIE A — Pages publiques

### A1. Accueil `/` (`index.html`)
- Objectif : présenter BESYP, orienter vers adhésion, don, alerte, événements.
- Acteur : V. Entrées : aucune (contenus lus en base : slides, domaines, chiffres, missions, événements à venir, équipe, témoignages, ateliers, FAQ, soutien).
- Étapes (ordre IMMUABLE, voir STRICT_RESPECT_PAGE_STRUCTURE_INSTRUCTION §A1) : slider héros (4 messages) → À propos → Domaines → bande « victime de violence ? » (CTA alerte, rouge `--red`) → Chiffres → Mission (6 axes) → GANHO Alerte VBG → Événements à venir (3) → Administration (défilement équipe) → Témoignages → Ateliers en images → FAQ (6 `details`) → Soutenez notre combat → pied de page.
- Règles : un seul H1 (le message du slide 1) ; les 3 autres slides sont des H2 ; la bande événements affiche les 3 prochains événements publiés (`starts_at >= now()`), sinon les 3 plus récents ; compteurs animés seulement si `prefers-reduced-motion: no-preference`; le slider ne défile pas automatiquement si réduit-mouvement, bouton pause obligatoire (WCAG 2.2.2).
- Sorties : page HTML + JSON-LD `Organization`, `WebSite`, `FAQPage`. États : contenu manquant = section masquée (jamais vide). Erreurs : aucune action utilisateur.
- Composant : vue `pages/accueil.blade.php` + Blade components `x-sections.*` ; Alpine `slider`, `counter`, `scroller` ; Livewire seulement `NewsletterForm` (pied de page).

### A2. Qui sommes-nous `/qui-sommes-nous`
Objectif : identité, références administratives, siège, présence nationale, mission/vision/valeurs. Acteur V. Sections : héros nuit (H1) → Un réseau d'associations identitaires → Références administratives → Siège social → Un réseau présent sur tout le territoire → Mission, vision, valeurs (3 cartes) → Un réseau national engagé (4 piliers) → Soutenez notre combat → Contactez BESYP. Règles : données administratives lues dans `settings` (jamais en dur) ; carte/adresse en texte, pas d'iframe tierce. Composant : Blade `pages/qui-sommes-nous`.

### A3. Actions et programmes `/actions-programmes`
Objectif : 4 axes (santé/VIH, droits/VBG, inclusion, autonomisation), programme RHRN 2 (quatre piliers), trois outils (GANHO Alerte VBG, Forum GANHO, BESYP Observatoire), soutien. Ancres obligatoires : `#sante #droits #inclusion #autonomisation #programme` (liens du pied de page). Les liens vers les outils externes portent `rel="noopener"`. Règle : texte en dégradé du chapeau RHRN 2 uniquement sur fond nuit, taille >= 24 px. Composant : Blade.

### A4. Devenir membre `/devenir-membre` (processus clé : adhésion)
- Objectif : recueillir une demande d'adhésion. Acteur : C. Entrées : prénom, nom, e-mail, téléphone (optionnel), profession, adresse, ville, centres d'intérêt (4 cases), compétences, motivations (obligatoire), expérience associative, consentement RGPD.
- Étapes : 3 étapes (identité → profil → motivations et confirmation), détaillées dans THREESTEP_... §A. Section « Préférez-vous nous parler ? » (téléphone, e-mail) conservée au-dessus.
- Règles : PM-10 e-mail unique par demande ouverte (doublon -> message neutre « demande déjà reçue », sans révéler l'état) ; PM-11 e-mail confirmé par lien signé (24 h) avant que la demande ne devienne visible comme « à étudier » ; PM-12 une adhésion acceptée crée un `Member` (numéro `BSY-AAAA-NNNN`) et envoie l'e-mail de bienvenue ; PM-13 refus = motif interne obligatoire, e-mail courtois optionnel.
- Sorties : enregistrement `membership_applications`, e-mail de confirmation, notification admin. États : `brouillon` (local), `a_confirmer`, `nouvelle`, `en_etude`, `acceptee`, `refusee`, `expiree` (non confirmée sous 7 jours, purge à 30 jours). Erreurs : champ invalide (message sous le champ + résumé en tête), débit dépassé (message avec délai), échec d'envoi d'e-mail (la demande est conservée, relance en file).
- Composant : `App\Livewire\Public\MembershipWizard` (+ `Forms\MembershipForm`).

```mermaid
flowchart TD
  A[Visiteur ouvre /devenir-membre] --> B[Etape 1 Identite]
  B -->|valide| C[Etape 2 Profil]
  C -->|valide| D[Etape 3 Motivations + consentement + recapitulatif]
  D -->|Envoyer| E{Honeypot, delai, debit OK ?}
  E -->|non| X[Erreur neutre 429/422]
  E -->|oui| F[Creation application statut a_confirmer]
  F --> G[E-mail avec lien signe 24 h]
  G -->|clic| H[Statut nouvelle + page Merci]
  H --> I[Notification admin + toast]
  I --> J{Decision gestionnaire}
  J -->|accepter| K[Creation Member + e-mail bienvenue]
  J -->|refuser| L[Motif interne + e-mail optionnel]
  G -->|7 jours sans clic| M[Statut expiree]
```

### A5. Faire un don `/faire-un-don` (processus clé : don)
- Objectif : enregistrer une intention de don et guider le paiement. Acteur : V. Entrées : prénom, nom, e-mail, mode de paiement (Mobile Money, Virement bancaire, PayPal, Espèces), montant (20, 30, 50, 70, 100 $ ou autre), comment avez-vous connu l'association (optionnel), consentement.
- Règles : PM-20 aucun paiement n'est traité par le site en v1 : l'intention est enregistrée, l'e-mail de réponse donne les instructions du mode choisi (coordonnées lues dans `settings`, jamais en dur) ; PM-21 montant libre : décimal > 0, plafond 10 000 $ (au-delà : message de contact) ; PM-22 la réception est confirmée par un gestionnaire (statut `recu`), jamais par le visiteur ; PM-23 un reçu n'est émis qu'à `recu`.
- Sorties : `donations`, e-mail d'instructions, notification admin. États : `intention`, `instructions_envoyees`, `recu`, `annule`, `expire` (60 jours). Erreurs : montant invalide, mode manquant, débit.
- Composant : `App\Livewire\Public\DonationForm`. Question ouverte : passerelle de paiement (Q1).

```mermaid
sequenceDiagram
  actor V as Visiteur
  participant F as DonationForm
  participant S as Serveur
  participant G as Gestionnaire
  V->>F: choisit montant + mode
  F->>S: valider (Form Object)
  S-->>V: page Merci + instructions de paiement
  S->>G: notification admin (file)
  V->>V: paie hors site
  G->>S: marque recu + reference
  S-->>V: e-mail de remerciement (+ recu)
```

### A6. Événements `/evenements` et fiches `/evenements/{slug}`
Liste : objectif présenter les événements (3 initiaux : 1er mars Zéro Discrimination, Festival des Identités et Cultures MSG, 1er décembre VIH/SIDA). Filtre à venir/passés (composant `Public\EventList`, URL `?quand=`). Fiche : H1, date, lieu, description, « Aller plus loin », « Découvrir aussi » (2 autres événements), Soutenez notre combat, Contact. Règles : événement `brouillon` = 404 pour le public ; JSON-LD `Event` ; slug stable (redirection 301 si renommé).

#### Processus : publication d'un événement
```mermaid
flowchart LR
  A[Editeur cree brouillon] --> B[Renseigne titre, dates, lieu, image alt/title, SEO]
  B --> C{Controle publication}
  C -->|champs requis manquants| B
  C -->|OK| D[Statut programme ou publie]
  D --> E[Cache page vide + sitemap mis a jour]
  E --> F[Activity log + toast]
  D -->|date passee| G[Affiche dans Passes]
  D -->|depublier| A
```
Contrôle de publication : titre, slug, date de début, image avec `alt` et `title`, résumé (<= 160 caractères) présents.

### A7. Actualités `/actualites` et `/actualites/{slug}`
Objectif : articles et affiches (14 visuels de `blogs-images`, textes à fournir). Liste paginée 9 par page, filtre par catégorie, `rel=prev/next` ; fiche : H1, date, auteur, image, corps (HTML assaini), partage sans traceur. Règle : article sans corps = fiche non publiable (le publier comme « affiche » avec image seule est permis, type `affiche`). Composant : `Public\ArticleList` + Blade fiche. Question ouverte Q2.

### A8. Contact (section `#contact`, présente sur 4 pages) et message
- Objectif : écrire à BESYP. Entrées : nom, e-mail, sujet (liste), message (<= 2000), consentement. Processus : validation -> `contact_messages` (`nouveau`) -> accusé de réception -> notification admin -> traitement (`lu`, `repondu`, `archive`, `spam`). Règle : réponse depuis l'admin = e-mail enregistré dans l'historique du message. Composant : `Public\ContactForm`. Les coordonnées affichées viennent de `settings`.

```mermaid
flowchart TD
  A[Formulaire contact] --> B{Valide + anti-spam ?}
  B -->|non| C[Erreur de champ / 429]
  B -->|oui| D[Message statut nouveau]
  D --> E[Accuse de reception]
  D --> F[Notification admin + badge messages non lus]
  F --> G[Admin lit, repond, archive]
```

### A9. Newsletter (pied de page, toutes pages)
Entrée : e-mail. Double opt-in : e-mail de confirmation (lien signé 48 h) ; seuls les abonnements confirmés sont exportables. Désinscription en un clic (lien signé dans chaque envoi). Réponse identique que l'adresse existe ou non. Composant : `Public\NewsletterForm` (`wire:navigate` ne le recharge pas : le footer n'est pas persisté mais le formulaire est sans état).

### A10. Pages légales `/mentions-legales`, `/politique-de-confidentialite`, `/politique-de-cookies`
Contenu éditable (module Pages), H1 + H2 de structure, date de mise à jour affichée, versionnées (activity log). Les mentions : éditeur, hébergement, propriété intellectuelle, responsabilité, droit applicable, contact. Les valeurs « à compléter » du client (forme juridique, hébergeur, durées) restent marquées `[À compléter]` et BLOQUENT la mise en production (check de recette, SANITY_CHECK §9).

### A11. Consentement cookies (bandeau, toutes pages) (processus clé : cookies)
Aujourd'hui : bannière `ck-banner`, choix `all|none` en `localStorage` 12 mois, aucun traceur. Cible : même bannière, même texte, même durée, boutons « Tout accepter » / « Refuser les optionnels » + lien « Personnaliser » seulement si des catégories optionnelles existent. Règles : PM-30 refuser est aussi simple qu'accepter (même niveau visuel) ; PM-31 aucun script optionnel n'est chargé avant consentement ; PM-32 le choix est conservé dans un cookie `besyp_consent` (1re partie, `SameSite=Lax`, `Secure`, 12 mois, valeur = version + choix) ; le journal de preuve (`cookie_consents`) ne stocke ni IP ni identifiant (juste date, version, choix agrégé) ; PM-33 lien « Gérer mes cookies » dans le pied de page rouvre la bannière. Composant : Alpine `cookieConsent` dans `@persist('cookies')` (non rechargé par `wire:navigate`) + route `POST /consentement` (throttle).

```mermaid
flowchart TD
  A[Chargement page] --> B{cookie besyp_consent valide <12 mois et bonne version ?}
  B -->|oui| C[Applique choix, banniere cachee]
  B -->|non| D[Banniere role=dialog]
  D -->|Tout accepter| E[Cookie all + charge scripts optionnels]
  D -->|Refuser| F[Cookie none, rien ne charge]
  E --> G[POST /consentement agrege]
  F --> G
  C --> H[Lien Gerer mes cookies rouvre D]
```

### A12. Erreurs 404 / 419 / 429 / 500 / 503
Gabarit public, H1 « Page introuvable » etc., lien d'accueil et recherche des liens principaux ; code HTTP réel ; `noindex`. 419 : message « votre session a expiré », bouton recharger ; 429 : délai (`Retry-After`) affiché.

### A13. `robots.txt` et `sitemap.xml` (dynamiques)
Routes serveur ; sitemap = pages publiques + événements et articles publiés avec `lastmod` ; robots : `Disallow: /administration`, `/connexion`, `/livewire`, `/api`.

---

## PARTIE B — Écrans du tableau de bord (préfixe `/administration`, noindex)

Format commun : acteur = rôle minimal ; permission = `module.action` (ROLES_ET_PERMISSIONS) ; états = chargement, vide, erreur, succès.

| # | Écran / route | Objectif | Acteur / permission | Composant |
|---|---|---|---|---|
| B1 | Connexion `/connexion` | S'authentifier (e-mail + mot de passe) | tout admin | `Auth\Login` (Fortify) |
| B2 | Défi 2FA `/connexion/2fa` | Code TOTP ou code de secours | tout admin | `Auth\TwoFactorChallenge` |
| B3 | Mot de passe oublié / réinitialiser | Reset sûr | tout admin | `Auth\ForgotPassword`, `Auth\ResetPassword` |
| B4 | Écran verrouillé `/verrouille` | Reprendre après inactivité | admin connecté | `Auth\LockScreen` |
| B5 | Tableau de bord `/administration` | Vue d'ensemble, KPIs, accès rapides | `dashboard.view` | `Admin\Dashboard` |
| B6 | Adhésions `/administration/adhesions` (+ offcanvas détail) | Étudier, accepter, refuser | `applications.*` | `Admin\Applications\Index`, `Show` |
| B7 | Membres `/administration/membres` | Annuaire, fiche, statut, export | `members.*` | `Admin\Members\Index`, `Form` |
| B8 | Dons `/administration/dons` | Suivre, confirmer réception, reçus | `donations.*` | `Admin\Donations\Index`, `Show` |
| B9 | Messages `/administration/messages` | Boîte de réception, réponse | `messages.*` | `Admin\Messages\Index`, `Thread` |
| B10 | Newsletter `/administration/newsletter` | Abonnés, export, envoi (v2) | `newsletter.*` | `Admin\Newsletter\Index` |
| B11 | Événements `/administration/evenements` | CRUD, publication | `events.*` | `Admin\Events\Index`, `Form` |
| B12 | Actualités `/administration/actualites` | CRUD articles, catégories | `articles.*` | `Admin\Articles\Index`, `Form` |
| B13 | Contenus `/administration/contenus` (onglets : Slides, Domaines, Chiffres, Équipe, Témoignages, FAQ, Soutien) | Éditer les sections de l'accueil | `content.*` | `Admin\Content\{Slides,Domains,Stats,Team,Testimonials,Faq,Support}` |
| B14 | Pages légales `/administration/pages` | Éditer les 3 pages légales + versions | `pages.*` | `Admin\Pages\Index`, `Form` |
| B15 | Médiathèque `/administration/medias` | Envoi, alt, title, légende | `media.*` | `Admin\Media\Library` |
| B16 | Utilisateurs `/administration/utilisateurs` | Comptes admin, rôles, 2FA reset | `users.*` | `Admin\Users\Index`, `Form` |
| B17 | Rôles `/administration/roles` | Lire la matrice (édition = super admin) | `roles.*` | `Admin\Roles\Index` |
| B18 | Journal `/administration/journal` | Audit : qui a fait quoi | `activity.view` | `Admin\Activity\Index` |
| B19 | Paramètres `/administration/parametres` (onglets : Site, Coordonnées, Dons, E-mails, SEO, Sécurité) | Configurer | `settings.*` | `Admin\Settings\*` |
| B20 | Mon compte `/administration/compte` | Profil, mot de passe, 2FA, sessions | tout admin | `Admin\Account\{Profile,Password,TwoFactor,Sessions}` |
| B21 | Notifications `/administration/notifications` | Centre de notifications, marquer lu | tout admin | `Admin\Notifications\Index` |
| B22 | Recherche globale (touche `/`) | Trouver adhésion, membre, don, message | selon droits | `Admin\GlobalSearch` |

### Détail des écrans clés

**B1 Connexion.** Entrées : e-mail, mot de passe. Étapes : validation -> limitation (5 essais/min par e-mail+IP) -> contrôle -> 2FA obligatoire -> session régénérée -> redirection tableau de bord. Erreurs : message unique « Identifiants invalides » (pas d'énumération), compte désactivé = même message, verrou temporaire = délai affiché. Sorties : session, entrée du journal (`login`, `login_failed`). Voir THREESTEP_... §B.

**B6 Adhésions.** Liste : recherche (nom, e-mail), filtres statut/date/ville, tri, 15 par page, actions en masse (marquer en étude, export CSV, archiver). Offcanvas détail : toutes les réponses, historique, notes internes. Actions : Accepter (crée le membre, confirmation), Refuser (modale avec motif obligatoire), Demander un complément (e-mail modèle). Règle : une seule décision finale ; modification après décision réservée à `applications.override`. États vides : « Aucune adhésion pour ces filtres » + bouton « Réinitialiser ».

**B7 Membres.** Statuts `actif`, `suspendu`, `ancien`. Fiche : identité, centres d'intérêt, notes, historique (adhésion d'origine, dons liés par e-mail). Règle : e-mail et téléphone masqués partiellement pour `lecteur` (`j***@exemple.invalid`). Export CSV : permission distincte `members.export`, journalisé.

**B8 Dons.** Colonnes : date, donateur, montant, devise, mode, statut, référence. Action « Confirmer la réception » (montant réel, référence, date) -> statut `recu` -> e-mail de remerciement + reçu PDF (v2). KPI : total reçu du mois, nombre, don moyen. Règle : un don `recu` n'est modifiable qu'avec `donations.correct` et motif (journalisé).

**B9 Messages.** Vue boîte : non lus en gras (et texte « Non lu » pas seulement la graisse), fil de réponses, marquer spam. Réponse = e-mail enregistré. Règle : lecture = passage à `lu` à l'ouverture de l'offcanvas.

**B11 / B12 Événements, Actualités.** Formulaire modal large (ou page dédiée pour l'article, éditeur riche Trix ou TipTap, HTML assaini par `mews/purifier` ou `HTMLPurifier`). Bloc SEO (titre <= 60, description <= 160, image sociale). Statuts : `brouillon`, `programme` (publication planifiée), `publie`, `archive`. Prévisualisation signée (lien 1 h) avant publication.

**B13 Contenus.** Chaque section de l'accueil est un enregistrement ordonné (glisser-déposer + boutons haut/bas au clavier). Règle : impossible de supprimer le dernier slide ; chaque image exige `alt` et `title` ; texte des slides = 1 H1 (premier) puis H2.

**B16 Utilisateurs.** Création par invitation (e-mail à lien signé 72 h pour définir le mot de passe + enrôler la 2FA). Un super admin ne peut ni se rétrograder ni se supprimer s'il est le dernier. Réinitialiser la 2FA d'un utilisateur : super admin + mot de passe confirmé.

**B19 Paramètres.** Clés typées (`settings` : groupe, clé, valeur chiffrée si sensible). Les coordonnées de paiement des dons sont ici (jamais dans le code). Modification des paramètres de sécurité = confirmation de mot de passe.

## Questions ouvertes (documents 1)
- Q1 Passerelle de paiement en ligne (Mobile Money, PayPal) : v1 = intention + instructions manuelles. Devise principale : USD (comme les montants du site) ou XOF ?
- Q2 Textes des articles d'actualité : non sauvegardés ; les 14 visuels sont des affiches. Contenu à fournir.
- Q3 Existe-t-il un espace membre connecté ? Par défaut NON : « membre » = fiche administrative, la connexion ne concerne que l'administration.
- Q4 Langues : français seul en v1 (champ `lang` prévu, pas d'interface de traduction).
- Q5 Mode sombre de l'administration : **tranché, NON** (D-01, 2026-12-07).
- Q6 « Se souvenir de moi » : **tranché, OUI** (D-03) : cookie 7 jours, 2FA conservée ; ancienne note : .
- Q7 Anti-robots renforcé (Cloudflare Turnstile) : **tranché, NON** (D-02) ; ancienne note : à décider si du spam apparaît.
- Q8 Durées de conservation (adhésions refusées 12 mois, messages 12 mois, abonnés non confirmés 30 jours) : propositions à valider par le client/juriste.
- Q9 Mesure d'audience : aucune en v1 ; si souhaitée, outil sans cookie à choisir.
- Q10 **Tranché en phase 0** (DECISIONS ADR-02/03) : Livewire 4.4.11 est injecté (pas de montage Vite), nonce via `Vite::cspNonce()`, `csp_safe` à activer au premier `x-data` ; Fortify 1.44, spatie/permission 8.6, spatie/activitylog 4.12 compatibles Laravel 13.
