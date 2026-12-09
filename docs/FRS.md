# FRS : Functional Requirements Specification

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026
Partie 1 : site public, page par page. Partie 2 : formulaires. Partie 3 : tableau de bord, module par module, écran par écran, onglet par onglet.
Références : [BRS](BRS.md), [PRD](PRD.md), [SRS](SRS.md), [BASE_DE_DONNEES](BASE_DE_DONNEES.md) ; instructions : `docs/instructions/` (LAYOUT_INSTRUCTION, UI_UX_DESIGN_SYSTEM, TOAST_INSTRUCTION, ROLES_ET_PERMISSIONS, SECURITE_LOGIN, CARTOGRAPHIE_DES_MODULES).

## Sommaire

**Partie 1 : site public**
1. [Règles communes du site public](#1-règles-communes-du-site-public)
2. [Gabarit : en-tête, pied de page, bandeau cookies](#2-gabarit--en-tête-pied-de-page-bandeau-cookies)
3. [Accueil](#3-accueil)
4. [Qui sommes-nous](#4-qui-sommes-nous)
5. [Actions et programmes](#5-actions-et-programmes)
6. [Événements et pages d'événement](#6-événements-et-pages-dévénement)
7. [Devenir membre](#7-devenir-membre)
8. [Faire un don](#8-faire-un-don)
9. [Contact](#9-contact)
10. [Actualités et affiches](#10-actualités-et-affiches)
11. [Pages légales](#11-pages-légales)
12. [Pages d'erreur, sitemap, robots, manifeste](#12-pages-derreur-sitemap-robots-manifeste)

**Partie 2 : formulaires**
13. [Formulaires publics](#13-formulaires-publics)

**Partie 3 : tableau de bord**
14. [Règles communes de l'administration](#14-règles-communes-de-ladministration)
15. [Module Tableau de bord (DASH)](#15-module-tableau-de-bord-dash)
16. [Module Pages et sections (PAGE)](#16-module-pages-et-sections-page)
17. [Module Navigation et pied de page (NAV)](#17-module-navigation-et-pied-de-page-nav)
18. [Module Événements (EVT)](#18-module-événements-evt)
19. [Module Programmes et actions (PRG)](#19-module-programmes-et-actions-prg)
20. [Module Actualités et affiches (NEWS)](#20-module-actualités-et-affiches-news)
21. [Module FAQ (FAQ)](#21-module-faq-faq)
22. [Module Équipe (TEAM)](#22-module-équipe-team)
23. [Module Témoignages, partenaires, chiffres (CONT)](#23-module-témoignages-partenaires-chiffres-cont)
24. [Module Médiathèque (MED)](#24-module-médiathèque-med)
25. [Module Adhésions et membres (MBR)](#25-module-adhésions-et-membres-mbr)
26. [Module Dons (DON)](#26-module-dons-don)
27. [Module Messages de contact (MSG)](#27-module-messages-de-contact-msg)
28. [Module Newsletter (NL)](#28-module-newsletter-nl)
29. [Module Pages légales, consentement et cookies (LEG)](#29-module-pages-légales-consentement-et-cookies-leg)
30. [Module SEO (SEO)](#30-module-seo-seo)
31. [Module Utilisateurs et rôles (USR)](#31-module-utilisateurs-et-rôles-usr)
32. [Module Journal d'activité (LOG)](#32-module-journal-dactivité-log)
33. [Module Paramètres (SET)](#33-module-paramètres-set)
34. [Compte personnel : profil et sécurité (ME)](#34-compte-personnel--profil-et-sécurité-me)
35. [Matrice de traçabilité](#35-matrice-de-traçabilité)

---

# PARTIE 1 : SITE PUBLIC

## 1. Règles communes du site public

### 1.1 Principes

| ID | Règle | Critère d'acceptation |
|---|---|---|
| FR-PUB-001 | Le rendu est identique à `besyp-refonte` aux largeurs 1440, 1024, 768 et 390 px (mise en page, couleurs, typographie, ombres, vagues et bandes arc-en-ciel, boutons pilule, animations d'apparition) | TP-PAR vert sur chaque page |
| FR-PUB-002 | Tout texte visible provient de la base (champ éditable) ou d'un paramètre, hors libellés techniques d'interface | Revue : aucun texte de contenu dans les vues Blade |
| FR-PUB-003 | La navigation interne se fait sans rechargement complet (`wire:navigate`), avec préchargement au survol ; l'en-tête, le bandeau de cookies et les toasts persistent | Test navigateur : pas de rechargement de document ; scripts non dupliqués |
| FR-PUB-004 | Le site est utilisable sans JavaScript : contenu, menus (repli en liste), FAQ (`details`), formulaires (soumission classique) | Test avec JavaScript désactivé |
| FR-PUB-005 | Une seule langue, `lang="fr"`, typographie française (espaces insécables avant `: ; ? !`) | Test de rendu |
| FR-PUB-006 | Chaque page a exactement un `h1`, une hiérarchie de titres sans saut, un titre de page, une description, une canonique, des balises sociales et du JSON-LD (voir SRS §8) | Audit SEO automatisé |
| FR-PUB-007 | Chaque image informative porte `alt` et `title`, dimensions et `srcset` | Audit |
| FR-PUB-008 | Lien d'évitement « Aller au contenu » en première position, `main id="contenu"` | Test clavier |
| FR-PUB-009 | Le contenu « à venir » ou sans date n'affiche pas de date inventée | Revue |
| FR-PUB-010 | Les liens externes (forum, alerte, réseaux) ouvrent dans le même onglet avec `rel="noopener"` comme l'existant, sauf choix éditorial ; les boutons « Signaler un cas » restent en rouge | Parité |

### 1.2 Contenus récurrents (blocs partagés)

Ces blocs sont saisis une fois et réutilisés (RG-11).

| Bloc | Pages | Source |
|---|---|---|
| Soutenez notre combat (3 cartes + 2 boutons) | Accueil, Qui sommes-nous, pages d'événements | Section `support` (paramètres de bloc) |
| Contactez BESYP (siège, téléphones, e-mail, réseaux) | Qui sommes-nous, Actions, événements, Devenir membre, Faire un don | Paramètres `org.*` + `social_links` |
| Chiffres clés | Accueil, Qui sommes-nous | Table `stats` |
| FAQ | Accueil | Table `faq_items` (groupe `home`) |
| Notre administration (équipe) | Accueil, Qui sommes-nous | Table `team_members` |
| Galerie « Nos Ateliers en Images » + miniatures du pied de page | Accueil, pied de page | Médias de collection `gallery` |

### 1.3 Liste fermée des écarts acceptés avec `besyp-refonte`

Tout autre écart est un défaut.

| ID | Écart | Justification |
|---|---|---|
| EC-01 | Adresses sans `.html` (`/qui-sommes-nous`), événements sous `/evenements/{slug}` | SEO, URL propres ; 301 depuis les anciennes (BR-017) |
| EC-02 | Titres du pied de page en `h2` au lieu de `h3` (classes et rendu identiques) | Hiérarchie stricte (SRS-SEO-13) |
| EC-03 | Attribut `title` ajouté aux images ; texte alternatif revu si vide à tort | Exigence client |
| EC-04 | Avis sous les formulaires (consentement, durée, politique) remplacé ; champs de consentement ajoutés | Formulaires enregistrés (BR-018) |
| EC-05 | Champs leurres de l'antispam (invisibles) | Antispam |
| EC-06 | Page Contact, page Actualités et pages d'erreur 403/419/429/500/503 ajoutées (nouvelles, au design du site) | Besoin client |
| EC-07 | Liens des réseaux sociaux du pied de page = vrais profils si le client les confirme (Q-06) | Anomalie AN-03 |
| EC-08 | Attributs `style` inline déplacés en classes CSS | CSP ; aucun effet visuel |
| EC-09 | Année du droit d'auteur calculée au rendu (comme `build.py` à la date de génération) | Équivalent |
| EC-10 | Doublon technique de balises de citation des témoignages supprimé si le rendu est identique | AN-09 |
| EC-11 | Entrées « Actualités » et « Contact » ajoutées au menu de l'en-tête et au menu mobile ; menu resserré dès 1440 px et menu déroulant de 1024 à 1439 px (ADR-45 remplacé, ADR-19 amendé) | Demande du client (phase 6) ; l'allongement du menu ne tient plus dans l'en-tête de la maquette |
| EC-12 | Zone des formulaires (Devenir membre, Faire un don, Contact) : assistant d'adhésion en 3 étapes, montants en XOF, consentement et notes (EC-04), leurres (EC-05) ; pied de page : champ de lettre d'information identique, consentement par double opt-in | Formulaires enregistrés (phase 6, D-05, D-06) |
| EC-13 | Cartes d'événements de l'accueil : libellés et casse de la fiche d'administration (« Plaidoyer et droits », « 1er mars : Journée mondiale… ») au lieu de la maquette (« Plaidoyer & Droits », « 1er Mars : Journée Mondiale… ») ; image de la fiche (640 px) au lieu du fichier 480 px ; l'accueil affiche les événements publiés **mis en avant** (3 au maximum, par ordre de position) | Les fiches pilotent l'affichage public ; une seule source de texte |
| EC-14 | « Qui sommes-nous » : les portraits de l'équipe viennent de la photo de la fiche (fichiers `adm-N`, même image que les fichiers jumeaux `equipe-N`) ; le texte lu par les lecteurs d'écran du lien « Lire la suite » des cartes d'événements est déduit du titre de la fiche | Une fiche = une photo ; texte `sr-only` non visible |
| EC-15 | Programmes, équipe, partenaires, témoignages et événements : fiche masquée, supprimée, ajoutée ou réordonnée = reflétée sur le site ; si toutes les fiches d'une rubrique sont masquées, la section disparaît de la page ; si aucune fiche n'a jamais existé, le HTML importé est servi | Pilotage par l'administration (phase 8) |

## 2. Gabarit : en-tête, pied de page, bandeau cookies

### 2.1 En-tête (repris de `besyp-site`, `chrome.css`)

| ID | Exigence |
|---|---|
| FR-PUB-NAV-01 | Logo BESYP (lien vers l'accueil, nom accessible « BESYP, accueil »), menu principal : Qui sommes-nous ?, Actions et programmes, Événements, Actualités, Devenir membre, Contact (EC-11) ; boutons d'action (don, forum GANXÔ, signalement) comme l'existant. Libellés et ordre = table `navigation_items` (menu `header`). |
| FR-PUB-NAV-02 | Menu mobile : bouton `menu-btn` (`aria-expanded`, `aria-controls="menu"`), fermeture par Échap avec retour du focus, par clic sur un lien, par changement de page. |
| FR-PUB-NAV-03 | Lien actif signalé (`aria-current="page"`) ; en-tête fixe ou non comme l'existant. |
| FR-PUB-NAV-04 | Barre de progression de navigation, discrète. |
| FR-PUB-NAV-05 | (Phase 7, ADR-56) Les entrées du menu, le bouton d'action, la liste « Nos actions » et les liens légaux du pied de page sont lus dans `navigation_items` et modifiables dans l'administration (Navigation et pied de page) ; la phrase de présentation, l'adresse, l'e-mail et la mention de droits du pied de page sont lus dans les réglages. Le balisage reste identique (parité visuelle). |

### 2.2 Pied de page

Quatre colonnes comme l'existant : (1) logo, texte de présentation, bouton « FORUM GANXÔ », réseaux sociaux ; (2) « Nos Actions » (6 liens ancrés vers Actions et programmes) ; (3) « Nos contacts » (emplacement, appel, e-mail) ; (4) « Rejoignez-nous » (inscription newsletter, voir FR-FORM-NL) et « Galleries » (4 miniatures). Ligne de droits « Tous droits réservés © {année} BESYP BENIN » et navigation légale : Mentions légales, Politique de confidentialité, Politique de cookies, bouton « Gérer les cookies ». Source : paramètres et `navigation_items` (menus `footer_actions`, `footer_legal`).

### 2.3 Bandeau de cookies

| ID | Exigence |
|---|---|
| FR-PUB-CK-01 | Dialogue accessible (`role="dialog"`, `aria-labelledby`, `aria-live="polite"`), titre « Vos cookies, votre choix », texte et deux boutons « Tout accepter » / « Refuser les optionnels », comme l'existant ; textes éditables (FR-ADM-LEG, FR-ADM-SET). |
| FR-PUB-CK-02 | Choix mémorisé dans le stockage local `besyp-cookies` (JSON `{c, t}`), valable 12 mois ; réaffichage à l'expiration ; réouverture par tout élément `data-cookie-settings`. |
| FR-PUB-CK-03 | Échap = choix « refuser les optionnels » et fermeture ; focus sur le bouton principal à l'ouverture ; le bandeau ne gêne pas la lecture (position basse, comme l'existant). |
| FR-PUB-CK-04 | Aucun traceur optionnel n'existe aujourd'hui : « tout accepter » et « refuser » n'ont pas d'effet technique, mais le mécanisme est prêt (événement navigateur `besyp:consent`) ; le bandeau reste affiché une seule fois par navigation sans rechargement (persisté). |

## 3. Accueil

Route `/`, gabarit famille « refonte » (classes `band`, `hero`, `pghero`…). Titre : « BESYP, réseau LGBTIQ du Bénin : santé et droits ». Les sections sont dans cet ordre (champ `position` des `page_sections`) ; chacune est éditable par FR-ADM-PAGE.

| # | Section (type) | Contenu repris | Source de données |
|---|---|---|---|
| 1 | Hero à diapositives (`hero_slider`) : 4 messages ; le premier porte le `h1` (« Face à la Violence, Nous Sommes à Vos Côtés. »), les trois autres un `h2` ; pour chacun : image de fond (4 visuels), titre, texte, 2 boutons (« Signaler un cas » rouge, « Forum GANHO » ; « Découvrir nos actions », « Soutenir la cause » ; « Découvrir notre mission », « Devenir Membre » ; « Faire un don », « Découvrir nos actions ») | `page_sections.data.slides[]` |
| 2 | À propos (`about`) : « A propos », sous-titre, présentation (création octobre 2010, numéros d'enregistrement, parution au journal officiel), réseau national (50 associations, 18 952 membres), bouton « En savoir plus sur BESYP », image | `data` + `stats` |
| 3 | Nos domaines d'interventions (`domains`) : 3 cartes (Droits et plaidoyer, Lutte contre les VBG, Santé et VIH/SIDA), image, texte, bouton « En savoir plus » | `programs` (kind `domain`) |
| 4 | Bandeau d'alerte (`alert_band`) : « Victime de violence, de rejet familial ou de discrimination ? », appel à témoigner anonymement, boutons (Mon témoignage, Signaler un cas, S'informer avec GANHO) | `data` |
| 5 | BESYP en chiffres (`counters`) : 4 valeurs (membres, associations, années d'actions, partenaires) avec texte d'introduction ; la valeur finale est dans le HTML, l'animation ne joue que si `prefers-reduced-motion` n'est pas activé | `stats` (portée `home`) |
| 6 | Une mission : un monde sans différence (`mission_grid`) : 6 cartes (Prévention IST/VIH et santé sexuelle, Lutte contre les VBG et sécurité, Plaidoyer et droits humains, Accompagnement communautaire, Prise en charge médicale, Autonomisation et formation) | `programs` (kind `mission`) |
| 7 | GANHO Alerte VBG (`ganho_alert`) : texte, 4 puces, bouton « Signaler un cas en ligne », visuel | `data` |
| 8 | Événements à venir (`events_cards`, `id="evenements"`) : 3 cartes (Plaidoyer et droits, Événement culturel, Santé et prévention) avec image, étiquette, titre, bouton « En savoir plus » | `events` (à la une) |
| 9 | Notre administration (`team`, `id="administration"`) : défilement horizontal de 7 portraits + carte « L'équipe en un coup d'œil » + boutons d'organigramme ; flèches précédent/suivant désactivées en bout de course | `team_members` + média de document |
| 10 | Ils/Elles témoignent (`testimonials`) : 3 témoignages anonymes | `testimonials` |
| 11 | Nos Ateliers en Images (`gallery`) : galerie de 9 visuels | médias `gallery` |
| 12 | Vos questions sur BESYP (`faq`) : 6 questions en `details`, JSON-LD `FAQPage`, lien « Contactez-nous » | `faq_items` |
| 13 | Soutenez notre combat (`support`) | bloc partagé |

Critères d'acceptation : FR-PUB-HOME-01 slider : autoplay 6,5 s, pause au survol et au focus, points et flèches, `aria-roledescription="carrousel"`, une seule diapositive exposée aux technologies d'assistance, aucun défilement automatique si `prefers-reduced-motion` ; FR-PUB-HOME-02 la première image est l'image LCP (`fetchpriority="high"`, préchargée) ; FR-PUB-HOME-03 les 3 autres diapositives sont en chargement différé ; FR-PUB-HOME-04 sections `reveal` apparaissent au défilement, visibles sans JavaScript ; FR-PUB-HOME-05 JSON-LD : Organisation, WebSite, FAQPage.

## 4. Qui sommes-nous

Route `/qui-sommes-nous` (famille « besyp-site »). H1 « Qui sommes-nous ? ». Sections : héros de page avec fil d'Ariane ; **Notre histoire** (« Un réseau d'associations identitaires » : création, enregistrement, parution, 50 associations et 18 952 membres ; cartes « Références administratives » et « Siège social ») ; **BESYP en chiffres** (« Un réseau présent sur tout le territoire béninois » : membres, associations, partenaires, année de création) ; **Mission, vision et valeurs** (cartes Notre mission, Notre vision, Nos valeurs : 12 valeurs en liste) ; **Notre engagement** (« Un réseau national engagé… » : 4 axes, bouton « Découvrir nos actions et programmes ») ; **Notre administration** (bloc partagé) ; **Ils nous accompagnent** (« Nos partenaires techniques et financiers » : logos et liste de partenaires) ; **Soutenez notre combat** ; **Contactez BESYP** (siège, téléphone et WhatsApp, e-mail, réseaux sociaux avec les vrais profils). Acceptation : FR-PUB-QSN-01 parité ; FR-PUB-QSN-02 JSON-LD BreadcrumbList ; FR-PUB-QSN-03 les 7 logos de partenaires portent alt et title.

## 5. Actions et programmes

Route `/actions-programmes`. H1 « Nos actions et programmes ». Sections : **Quatre axes d'intervention** (4 cartes ancrées `#sante`, `#droits`, `#inclusion`, `#autonomisation`) ; **Programme phare : Right Here Right Now 2 (RHRN 2)** (présentation, 4 piliers, ancre `#programme`) ; **Trois outils pour agir au quotidien** (GANHO Alerte VBG, Forum GANHO, BESYP Observatoire, chacun avec visuel et bouton) ; **Soutenir, financer, rejoindre** (3 cartes avec boutons Faire un don, Devenir partenaire, Devenir membre) ; **Nos affiches et campagnes** (lien vers `/actualites` et aperçu d'affiches) ; **Contactez BESYP**. Les ancres du pied de page (« Nos Actions ») doivent atterrir sur les bonnes sections (test de liens). Acceptation : parité ; ancres valides ; JSON-LD BreadcrumbList.

## 6. Événements et pages d'événement

### 6.1 Liste `/evenements`

H1 « Événements ». Section « Journées et événements » (« Agenda de la fierté ») : 3 cartes (étiquette, image, texte, bouton « Lire la suite sur … »). Données : table `events`, tri par `position`. Filtre par année et événements passés/à venir (Could). Si une date est renseignée, elle s'affiche sur la carte ; sinon aucune date.

### 6.2 Détail `/evenements/{slug}`

Trois événements initiaux : « 1er mars : Journée mondiale Zéro Discrimination » (`1er-mars-zero-discrimination`), « Festival des Identités et Cultures MSG » (`festival-identites-cultures`), « 1er décembre : Journée internationale de lutte contre le VIH/SIDA » (`1er-decembre-vih-sida`). Structure : héros de page + fil d'Ariane (Accueil, Événements, événement) ; présentation (H2) ; « Au programme » (liste) ; citation de fin ; « Aller plus loin » (3 boutons dont Devenir membre et Faire un don) ; « Découvrir aussi » (les deux autres événements) ; Soutenez notre combat ; Contactez BESYP. JSON-LD `Event` seulement avec date de début (SRS-SEO-08). Acceptation : parité des 3 pages ; 301 depuis `/1er-mars-zero-discrimination.html` etc. et depuis les anciennes URL WordPress `/event/...`.

## 7. Devenir membre

Route `/devenir-membre`. H1 « Devenir membre de BESYP ». Texte d'accroche, bloc « Préférez-vous nous parler ? » (téléphone, WhatsApp, e-mail), titre « Formulaire d'adhésion » avec le formulaire FR-FORM-ADH, « Soutenez notre combat », « Contactez BESYP ». Acceptation : parité du formulaire (champs, ordre, libellés, astérisques `*`), message de succès accessible.

## 8. Faire un don

Route `/faire-un-don`. H1 « Faire un don ». Sections : « Votre don fait la différence » (texte, mention du reçu fiscal et de la non-divulgation) ; « À quoi servent les dons ? » ; « Comment payer votre don ? » (4 modes, texte expliquant que les coordonnées sont communiquées personnellement) avec boutons WhatsApp, Appeler, E-mail ; formulaire « Formulaire de don » FR-FORM-DON ; « Autres façons d'aider » (« Donnez de votre temps et de votre voix » : Rejoindre le mouvement, Devenir partenaire) ; Contactez BESYP. Aucune donnée bancaire n'est demandée.

## 9. Contact

Route `/contact` (nouvelle). H1 « Contactez BESYP ». Reprend le bloc « Contactez BESYP » du site (siège, téléphones, WhatsApp, e-mail, réseaux) et ajoute le formulaire FR-FORM-CONTACT. Lié depuis l'en-tête (menu secondaire ou pied de page), le bloc de contact, les pages légales (« Contact ») et le lien « Contactez-nous » de la FAQ. JSON-LD `ContactPage`. Acceptation : conçue avec les classes existantes (aucun nouveau composant visuel) ; revue de design du client.

## 10. Actualités et affiches

Route `/actualites` (nouvelle ; corrige le lien mort). H1 « Actualités et campagnes ». Grille des **14 affiches** de campagnes (images `affiche-01` à `affiche-14`), chacune avec titre, alt et title, ouverture en grand (boîte de dialogue accessible avec focus piégé et Échap) ; articles (si activés, Q-02) sous forme de cartes `card` du site (étiquettes, date, titre, bouton « En savoir plus »). Détail `/actualites/{slug}` pour les articles. Les 3 cartes d'actualité d'origine (Leaders religieux, Droits humains et VIH, Dîner de plaidoyer et Téléthon 2024) restent des **brouillons sans corps** tant que les textes ne sont pas fournis (AN-02) : non publiés.

## 11. Pages légales

Routes `/mentions-legales`, `/politique-de-confidentialite`, `/politique-de-cookies`. Rendu : héros de page, contenu mis en forme (titres H2, listes, tableau des cookies `ck-table`), mention « Dernière mise à jour : {date} » issue de la version publiée, bouton « Gérer mes cookies » dans la politique de cookies. Contenu = dernière version publiée de `legal_document_versions`. Textes validés repris (éditeur, TrueHost, tribunal de première instance de Cotonou, durées 3 ans / durée d'adhésion + 3 ans / 12 mois) ; **confidentialité et cookies mis à jour** pour l'enregistrement en base, les destinataires internes, le cookie de session et le jeton CSRF des formulaires, les droits et le délai de réponse, avant toute mise en ligne (BR-018, Q-14). Les passages `<mark>[À compléter…]</mark>` de la source ne doivent plus exister en production (contrôle bloquant à la publication).

## 12. Pages d'erreur, sitemap, robots, manifeste

| Élément | Exigence |
|---|---|
| 404 | Page « Page introuvable » (existante) avec navigation, recherche de liens utiles, `noindex`, vrai code HTTP 404 |
| 403, 419, 429, 500, 503 | Même gabarit ; messages utiles et sobres ; 419 : « Votre session a expiré, rechargez la page » avec bouton ; 429 : message avec coordonnées de repli ; 503 : maintenance avec date de retour éventuelle ; aucune trace de pile |
| `/sitemap.xml` | SRS-SEO-10 |
| `/robots.txt` | SRS-SEO-11 |
| `/manifest.webmanifest` | SRS-SEO-18 |

---

# PARTIE 2 : FORMULAIRES

## 13. Formulaires publics

Règles communes (FR-FORM-COM) : consentement obligatoire par case non précochée avec lien vers la politique ; antispam SRS §11 ; erreurs en français, reliées aux champs (`aria-describedby`, `aria-invalid`), résumé d'erreurs en tête, focus sur le premier champ en erreur ; saisie conservée en cas d'erreur ; bouton désactivé pendant l'envoi ; message de succès dans une région `aria-live` avec référence ; aucun champ ne bloque le copier-coller ; `autocomplete` adapté (`given-name`, `family-name`, `email`, `tel`, `street-address`, `address-level2`, `organization-title`).

### FR-FORM-ADH : Adhésion

| Champ (libellé existant) | Clé | Type | Règle |
|---|---|---|---|
| Prénom * | `first_name` | texte | requis, max 120 |
| Nom * | `last_name` | texte | requis, max 120 |
| E-mail * | `email` | e-mail | requis |
| Téléphone | `phone` | tel | facultatif, normalisé |
| Profession | `profession` | texte | facultatif |
| Adresse | `address` | texte | facultatif |
| Ville | `city` | texte | facultatif |
| Centres d'intérêt | `interests[]` | cases | 4 valeurs : Santé, bien-être et prévention VIH ; Plaidoyer et droits humains ; Protection et lutte contre les VBG ; Leadership, formation et autonomisation |
| Compétences particulières | `skills` | zone | facultatif, max 2000 |
| Motivations pour rejoindre l'association * | `motivations` | zone | requis, max 3000 |
| Expérience associative antérieure | `experience` | zone | facultatif, max 2000 |
| Consentement | `consent` | case | requis |
| Inscription aux informations | `newsletter_optin` | case | facultatif, non précochée |

Résultat : fiche `membership_applications` (statut `new`), référence `ADH-AAAA-NNNNNN`, consentement, notification interne. Acceptation : FR-FORM-ADH-01 données chiffrées en base (vérifié par test) ; ADH-02 doublon d'e-mail ouvert signalé au personnel, pas à la personne ; ADH-03 limites et antispam ; ADH-04 repli sans JavaScript.

### FR-FORM-DON : Intention de don

| Champ | Clé | Règle |
|---|---|---|
| Prénom *, Nom *, Adresse e-mail * | `first_name`, `last_name`, `email` | requis |
| Comment souhaitez-vous payer votre don ? * | `payment_method` | radio : Mobile Money, Virement bancaire, PayPal, Espèces (cash) |
| Montant du don * | `amount_choice` | radio : 20 $, 30 $, 50 $, 70 $, 100 $, Autre |
| Montant personnalisé (affiché si « Autre ») | `amount_custom` | décimal > 0, plafond de saisie 100 000 |
| Comment avez-vous connu l'association ? | `how_heard` | facultatif |
| Consentement | `consent` | requis |

Résultat : fiche `donation_intents` (statut `new`), référence `DON-AAAA-NNNNNN`, message précisant que BESYP répondra avec les coordonnées de paiement. La devise est le dollar US comme l'existant (paramètre).

### FR-FORM-CONTACT : Message

| Champ | Clé | Règle |
|---|---|---|
| Nom * | `name` | requis |
| E-mail * | `email` | requis |
| Téléphone | `phone` | facultatif |
| Motif | `subject` | liste : Question générale, Témoignage, Partenariat, Presse, Don, Adhésion, Autre (éditable en paramètres) |
| Message * | `message` | requis, 10 à 5000 |
| Consentement | `consent` | requis |

Un encart rappelle que le site n'est pas un service d'urgence et renvoie vers l'alerte GANXÔ. Référence `MSG-AAAA-NNNNNN`.

### FR-FORM-NL : Inscription aux informations (pied de page)

Champ e-mail (libellé masqué « Adresse e-mail », `placeholder="Adresse e-mail..."`) et bouton d'envoi (icône, nom accessible « Envoyer »). Même apparence que l'existant. Mention de consentement en infobulle accessible ou ligne sous le champ (à intégrer sans changer la mise en page, à valider avec le client). Processus : e-mail de confirmation (lien signé 48 h), puis statut `confirmed`. Le message de succès dit toujours « Si cette adresse est valide, vous recevrez un e-mail de confirmation » (pas d'énumération).

---

# PARTIE 3 : TABLEAU DE BORD

## 14. Règles communes de l'administration

### 14.1 Gabarit et conventions (voir LAYOUT_INSTRUCTION et UI_UX_DESIGN_SYSTEM)

- Barre latérale par groupes : **Pilotage** (Tableau de bord) ; **Contenu** (Pages et sections, Navigation, Événements, Programmes et actions, Actualités et affiches, FAQ, Équipe, Témoignages-partenaires-chiffres, Médiathèque) ; **Relations** (Adhésions et membres, Dons, Messages, Newsletter) ; **Conformité** (Pages légales et cookies, Droits des personnes) ; **Référencement** (SEO) ; **Administration** (Utilisateurs et rôles, Journal d'activité, Paramètres). Les entrées sont affichées selon les permissions.
- Barre du haut : recherche globale (permission-aware), cloche de notifications, aperçu du site, menu du compte.
- Navigation entre écrans en `wire:navigate` ; titre de page `h1` ; fil d'Ariane.
- Toutes les listes sont des tables réactives (FR-ADM-COM-TBL) ; tous les formulaires suivent FR-ADM-COM-FRM ; toutes les suppressions et actions destructives passent par une confirmation SweetAlert2 ; tous les retours (succès, erreur, information) par un toast (TOAST_INSTRUCTION).

### 14.2 Table réactive (FR-ADM-COM-TBL)

| ID | Exigence |
|---|---|
| COM-TBL-01 | Recherche instantanée (anti-rebond 300 ms) sur colonnes non chiffrées ; recherche exacte par e-mail via empreinte pour les données personnelles |
| COM-TBL-02 | Tri sur colonnes marquées triables ; flèche et `aria-sort` |
| COM-TBL-03 | Filtres (statut, dates, catégories) conservés dans l'URL (partageable, retour navigateur) |
| COM-TBL-04 | Pagination (15, 30, 50 par page), compteur « x à y sur z », total |
| COM-TBL-05 | Sélection multiple et actions groupées (selon permission) avec confirmation |
| COM-TBL-06 | États : chargement (squelette), vide (message et action utile), erreur |
| COM-TBL-07 | Colonnes affichables/masquables (mémorisé par utilisateur) ; sur mobile, la table devient une liste de cartes |
| COM-TBL-08 | Accessibilité : `caption` masquée, `th scope="col"`, cibles ≥ 44 px, résultats annoncés (`aria-live`) |
| COM-TBL-09 | Export CSV des lignes filtrées (permission `*.export`), neutralisation des formules, journalisé |
| COM-TBL-10 | Aucune donnée personnelle n'est chargée dans la page tant que l'utilisateur n'a pas la permission ; les valeurs sensibles masquées par défaut (e-mail partiel) et dévoilées à la demande (journalisé) |

### 14.3 Formulaires (FR-ADM-COM-FRM)

Labels visibles liés, aide contextuelle, compteurs de caractères, validation à la saisie (`wire:model.blur`) et à l'envoi, résumé d'erreurs, enregistrement avec indicateur, avertissement de quitter avec modifications non enregistrées, brouillon automatique (contenus longs), raccourci d'enregistrement, états « enregistré à HH:MM ». Boutons : Enregistrer (brouillon), Publier, Aperçu, Annuler.

### 14.4 Cycle de publication

États : `brouillon`, `programmé` (date de publication future), `publié`, `archivé`. Sauvegarde = brouillon ; publication par rôle habilité (`*.publish`). Chaque publication invalide le cache (SRS-CACHE-01) et alimente le journal. Révisions conservées (FR-ADM-PAGE-REV).

### 14.5 Exigences transverses

| ID | Exigence |
|---|---|
| FR-ADM-COM-01 | Toute route est protégée par authentification, 2FA confirmée et permission ; accès refusé = page 403 stylée et événement de sécurité |
| FR-ADM-COM-02 | Suppression logique par défaut pour le contenu ; suppression définitive réservée à la corbeille avec confirmation de mot de passe |
| FR-ADM-COM-03 | Chaque module a une corbeille (restauration) |
| FR-ADM-COM-04 | Chaque écran liste ses permissions requises (voir ROLES_ET_PERMISSIONS) ; les contrôles non autorisés sont absents, pas seulement désactivés |
| FR-ADM-COM-05 | Les messages d'erreur et libellés sont en français, concis, sans jargon |
| FR-ADM-COM-06 | L'interface d'administration est responsive (tablette et mobile) et accessible WCAG 2.2 AA |
| FR-ADM-COM-07 | Le contenu riche est édité dans un éditeur limité (gras, italique, liens, listes, titres h2-h4, citation) produisant du HTML assaini ; pas de HTML brut libre, pas de script, pas d'iframe |
| FR-ADM-COM-08 | Les liens saisis sont validés (https, interne ou externe) ; un lien externe reçoit `rel="noopener"` automatiquement |

Légende des permissions ci-dessous : `module.view`, `.create`, `.update`, `.delete`, `.publish`, `.export` ; la matrice définitive est dans ROLES_ET_PERMISSIONS.

## 15. Module Tableau de bord (DASH)

Route `/admin`. Permission : `dashboard.view` (le contenu s'adapte aux autres permissions).

### Écran DASH-1 : Vue d'ensemble

| Zone | Contenu | Règle |
|---|---|---|
| Bandeau de bienvenue | « Bonjour {prénom} », date, dernière connexion, raccourcis (nouvelle page, nouvel événement, voir le site) | selon permissions |
| KPI cliquables (6 à 8 cartes) | Nouvelles adhésions (mois en cours, variation vs mois précédent) ; demandes en attente de traitement ; intentions de don (mois) et montant déclaré ; messages non lus ; inscrits newsletter confirmés ; contenus en brouillon ; alertes qualité (images sans alt, pages sans description) ; comptes sans 2FA (doit être 0) | chaque carte ouvre la liste filtrée correspondante ; les cartes de données personnelles n'apparaissent qu'avec la permission du module |
| À traiter | file des 10 dernières demandes ouvertes (adhésions, dons, messages) avec ancienneté colorée (> 5 jours en alerte) | permission par type |
| Graphique d'activité | demandes par semaine sur 12 semaines (courbe accessible : tableau alternatif et résumé textuel) | |
| Échéances | demandes de droits proches de l'échéance (1 mois), purges à venir (compteurs) | permission `privacy.view` |
| Santé du site | état de la file, dernière exécution du planificateur, dernière sauvegarde, version, espace disque | `platform.health` |
| Activité récente | 10 dernières entrées du journal (sans données personnelles) | `logs.view` |
| Qualité SEO | score global de l'audit, pages à corriger | `seo.view` |

Critères : DASH-AC-01 les chiffres du tableau de bord égalent ceux des listes avec les mêmes filtres ; DASH-AC-02 chargement < 1,5 s avec 10 000 demandes (requêtes agrégées, cache 5 min) ; DASH-AC-03 aucune donnée personnelle visible dans les KPI ; DASH-AC-04 rôle éditeur : ne voit que contenu et qualité.

### Écran DASH-2 : Santé et maintenance (super-administrateur)

Onglets : **Système** (versions PHP/Laravel, extensions, mémoire, disque) ; **Tâches** (file, tâches échouées avec relance, planificateur) ; **Caches** (vider cache de contenu, de sitemap, de vues ; mode maintenance avec message) ; **Sauvegardes** (liste, dernière réussie, lancement manuel, téléchargement chiffré à usage unique).

## 16. Module Pages et sections (PAGE)

Permissions : `pages.view/create/update/delete/publish`.

### Écran PAGE-1 : Liste des pages

Table : Titre, Adresse, Gabarit, Statut, Dernière modification (par qui), Indexable, Score SEO. Filtres : statut, gabarit, indexable. Actions : Modifier, Aperçu, Voir en ligne, Dupliquer, Archiver ; actions groupées : publier, archiver. Les pages système (accueil, légales liées, erreurs) ne peuvent pas être supprimées ; leur adresse est verrouillée (redirections si modifiée par un super-administrateur).

### Écran PAGE-2 : Édition d'une page (onglets)

| Onglet | Contenu | Validation |
|---|---|---|
| **Contenu** | Titre (h1), chapeau, titre de fil d'Ariane, image de héros, liste ordonnée de **sections** (voir PAGE-3) avec glisser-déposer et boutons monter/descendre (alternative clavier), ajouter une section (choix du type), masquer, dupliquer, supprimer | h1 requis, 3 à 120 caractères ; une page ne peut avoir qu'un h1 |
| **Référencement** | Titre SEO (compteur 30-60), description (70-160), adresse canonique (lecture seule sauf super-administrateur), robots (indexer ou non), priorité du sitemap (0,0 à 1,0), fréquence, image sociale (1200×630, choix dans la médiathèque), titre et description sociaux (facultatifs), aperçu Google/Facebook/Twitter | description unique (avertissement de doublon) |
| **Publication** | Statut, date de publication programmée, auteur, notes internes | |
| **Révisions** | Liste des versions (date, auteur, résumé), comparaison, restauration | `pages.update` |
| **Aperçu** | Rendu à trois largeurs (390, 768, 1440) dans un cadre isolé via lien signé temporaire | |

Boutons : Enregistrer le brouillon, Aperçu, Publier ; indicateur « Modifications non publiées ».

### Écran PAGE-3 : Éditeur de section

Chaque **type de section** a un formulaire à champs étiquetés (jamais de HTML libre) et une validation par schéma. Types (liste fermée, un composant Blade chacun) :

| Type | Champs principaux | Contraintes |
|---|---|---|
| `page_hero` | Titre h1, sous-titre, fil d'Ariane (automatique) | |
| `hero_slider` | 1 à 6 diapositives : image (médiathèque), titre, texte, 0 à 2 boutons (libellé, lien, style), niveau de titre automatique (h1 pour la première seulement) | première image LCP ; alt et title requis |
| `about` | Titre, sous-titre, paragraphes (texte riche limité), bouton, image | |
| `domains` | Titre, 1 à 6 cartes (ou sélection depuis Programmes et actions) | |
| `alert_band` | Titre, texte, 1 à 3 boutons (dont style rouge) | rouge réservé aux alertes (RG-09) |
| `counters` | Texte d'intro, sélection de chiffres (référentiel) | |
| `mission_grid` | Titre, texte, cartes (sélection depuis Programmes et actions) | |
| `ganho_alert` | Titre, texte, puces, bouton, visuel | |
| `events_cards` | Titre, choix manuel ou automatique (3 prochains), lien | |
| `team` | Titre, sous-titre, sélection des membres et ordre, boutons d'organigramme | |
| `testimonials` | Titre, sélection | |
| `gallery` | Titre, choix d'images (ordre), nombre affiché | alt et title requis pour chaque image |
| `faq` | Titre, texte, sélection du groupe de questions, lien contact | JSON-LD `FAQPage` automatique |
| `support` | Titre, texte, 2 boutons, 3 cartes | |
| `contact_band` | Titre, texte | données issues des paramètres |
| `text_columns` | Titre (h2), colonnes de texte riche limité | |
| `cards_grid` | Titre, cartes (titre h3, texte, icône, lien) | |
| `cta` | Titre, texte, boutons | |
| `partners` | Titre, texte, partenaires (sélection), liste textuelle | |
| `values_list` | Titre, liste de valeurs | |
| `pillars` | Titre, texte, 4 piliers numérotés | |
| `form_embed` | Choix du formulaire (adhésion, don, contact), texte d'introduction | formulaires seulement via ce type |
| `rich_text` | Un bloc de texte riche limité (h2 à h4) | pour les nouvelles pages |

Acceptation : PAGE-AC-01 impossible d'enregistrer une section invalide ; PAGE-AC-02 après publication, la page publique reflète le changement en moins de 5 s (cache invalidé) ; PAGE-AC-03 aucune section ne peut produire un second h1 ni sauter un niveau de titre (le niveau est calculé) ; PAGE-AC-04 le rendu d'une section seedée est identique à l'original (TP-PAR).

## 17. Module Navigation et pied de page (NAV)

Permission : `navigation.update` (+ `.view`). Écran unique à onglets : **En-tête** (liens ordonnés, sous-menus, cible, libellé, lien vers une page interne ou URL, `aria-current` automatique) ; **Pied de page : actions** (6 liens ancrés) ; **Pied de page : légal** (3 liens + bouton cookies) ; **Réseaux sociaux** (réseau, libellé accessible, URL, ordre) ; **Boutons d'action** (don, forum, alerte : libellé, lien, style). Validation : liens vers pages existantes proposés par liste ; avertissement si une page liée est dépubliée. Acceptation : un lien vers une page supprimée est signalé dans le tableau de bord.

## 18. Module Événements (EVT)

Permissions : `events.*`.

### Écran EVT-1 : Liste

Table : Titre, Catégorie (Plaidoyer et droits, Événement culturel, Santé et prévention), Date (ou « non publiée »), Statut, À la une sur l'accueil, Modifié. Filtres : statut, catégorie, année. Actions : modifier, aperçu, dupliquer, archiver, supprimer (corbeille). Tri par défaut : position (réordonnable par glisser-déposer ou boutons).

### Écran EVT-2 : Édition (onglets)

| Onglet | Champs |
|---|---|
| **Général** | Titre (h1), adresse (slug, auto), catégorie, étiquette de carte, résumé court (carte), chapeau |
| **Contenu** | Texte principal (riche limité), liste « Au programme » (éléments ordonnés), citation de fin, boutons « Aller plus loin » (3 max) |
| **Date et lieu** | Date de début et de fin (facultatives), précision (aucune, année, jour), lieu, récurrence annuelle, statut calculé (à venir, passé). Le JSON-LD `Event` n'est produit que si une date de début existe |
| **Médias** | Image de carte, image de héros, affiche ; alt et title |
| **Référencement** | comme PAGE-2 |
| **Publication** | statut, date programmée, mise à la une sur l'accueil, position |

Acceptation : EVT-AC-01 un événement sans date n'affiche aucune date ni JSON-LD `Event` ; EVT-AC-02 supprimer un événement crée une redirection proposée vers `/evenements` ; EVT-AC-03 les 3 événements seedés sont identiques à l'existant.

## 19. Module Programmes et actions (PRG)

Permissions : `programs.*`. Les « programmes » regroupent les contenus de type : **axes d'intervention** (4), **programme phare** RHRN 2 (avec 4 piliers), **outils** (GANHO Alerte VBG, Forum GANHO, BESYP Observatoire), **domaines d'intervention** (3 cartes de l'accueil), **missions** (6 cartes de l'accueil).

Écran PRG-1 : liste filtrable par type, ordonnable. Écran PRG-2 : édition en onglets **Général** (type, titre, résumé, ancre, icône), **Contenu** (texte riche limité ; piliers pour le programme phare : 1 à 6 éléments ordonnés), **Appel à l'action** (libellé, lien interne/externe, style), **Médias**, **Référencement** (si le programme a sa propre page : option), **Publication**. Acceptation : les ancres `#sante`, `#droits`, `#inclusion`, `#autonomisation`, `#programme` sont préservées ; un axe ne peut pas être supprimé s'il est lié depuis le pied de page (message explicite).

## 20. Module Actualités et affiches (NEWS)

Permissions : `news.*`. Onglets du module : **Affiches** (liste et édition : titre, année, image, alt, title, lien, ordre, visible), **Articles** (liste, édition : titre, chapeau, corps riche limité, image de couverture, étiquettes, date, auteur, statut, SEO), **Réglages** (titre de la page, texte d'introduction, nombre par page). Import initial : 14 affiches. Acceptation : une affiche sans alt et title ne peut pas être publiée ; les articles du statique sans corps restent en brouillon.

## 21. Module FAQ (FAQ)

Permissions : `faq.*`. Écran FAQ-1 : table (Question, Groupe, Visible, Position, Modifié) avec ordonnancement par glisser-déposer et boutons. Écran FAQ-2 : fenêtre de saisie en deux onglets **Contenu** (question 5-200, réponse riche limitée, groupe, visibilité) et **Affichage** (pages où elle apparaît : accueil par défaut). Acceptation : le JSON-LD `FAQPage` reprend exactement les questions visibles ; texte brut du JSON-LD dérivé de la réponse sans balises ; 6 questions seedées.

## 22. Module Équipe (TEAM)

Permissions : `team.*`. Écran TEAM-1 : liste (Portrait, Nom affiché ou « Poste à renseigner », Fonction, Visible, Position). Écran TEAM-2 : édition : nom (facultatif), fonction (requis), photo (image avec alt « Portrait de … » et title), biographie courte (facultative), légende visible (si la légende est dans l'image, option « légende incluse dans l'image » avec texte alternatif complet), visibilité, position, ligne basse (décalage visuel `low` des cartes en alternance). Réglages (onglet) : lien et média de l'organigramme PDF, texte de la carte « L'équipe en un coup d'œil », libellés des boutons. Contrainte de confidentialité : photo et nom publiés avec l'accord de la personne (case « accord obtenu le » avec date obligatoire pour publier). Acceptation : 7 portraits seedés ; l'ordre et le décalage visuel sont conservés.

## 23. Module Témoignages, partenaires, chiffres (CONT)

Trois onglets dans un même écran.

| Onglet | Écran | Champs et règles |
|---|---|---|
| **Témoignages** | liste + édition | texte (citation, 50-800), signature (« Anonyme » par défaut), contexte, visible, position ; avertissement si le texte contient un nom, un numéro ou une adresse e-mail (détection simple) ; mention « accord obtenu » |
| **Partenaires** | liste + édition | nom, catégorie (technique, financier, institutionnel), logo (alt + title) ou texte seul, lien, visible, position ; la liste textuelle de la page Qui sommes-nous est générée depuis ce référentiel |
| **Chiffres clés** | liste + édition | clé, libellé, valeur entière, suffixe (`+`), icône, portée (accueil, Qui sommes-nous), position ; avertissement de **cohérence** si deux portées affichent des valeurs différentes pour un même libellé (AN-01) |

## 24. Module Médiathèque (MED)

Permissions : `media.view/create/update/delete`.

### Écran MED-1 : Bibliothèque

Vue grille et vue liste ; filtres : collection (héros, équipe, galerie, affiche, partenaire, événement, programme, document, autre), type (image, PDF), licence (vérifiée, à vérifier, droits réservés), utilisé ou non, alt/title manquants ; recherche par nom, alt, légende. Envoi par glisser-déposer ou sélecteur (plusieurs fichiers, barre de progression, rejet motivé).

### Écran MED-2 : Détail d'un média (onglets)

| Onglet | Contenu |
|---|---|
| **Informations** | Texte alternatif (requis), titre (requis), légende, crédit, note de licence, statut de licence, collection |
| **Variantes** | Largeurs générées, poids, régénération, remplacement du fichier en conservant l'identifiant |
| **Utilisation** | Pages, sections, événements, équipe, etc. qui utilisent ce média (liens) |
| **Fichier** | Dimensions, poids, type, empreinte, date, auteur ; téléchargement de l'original |

Un sélecteur de médiathèque (fenêtre) est utilisé par tous les modules. Acceptation : MED-AC-01 impossible d'utiliser publiquement une image sans alt et title ; MED-AC-02 suppression d'un média utilisé refusée avec la liste des usages ; MED-AC-03 EXIF supprimé ; MED-AC-04 110 fichiers existants importés, rendu `srcset` identique.

## 25. Module Adhésions et membres (MBR)

Permissions : `members.view`, `members.update`, `members.decide`, `members.export`, `members.delete`. Données chiffrées (SRS-SEC-21). Lecture d'une fiche = événement journalisé.

### Écran MBR-1 : Demandes d'adhésion

Table : Référence, Date, Nom (masqué partiellement), Ville, Centres d'intérêt, Statut (Nouvelle, En cours d'examen, Acceptée, Refusée, Archivée), Affectée à, Ancienneté. Filtres : statut, dates, ville, centre d'intérêt, affectation, « à traiter depuis plus de 5 jours ». Recherche : référence, e-mail exact. Actions groupées : affecter, archiver, exporter. Indicateurs en tête de liste : nouvelles, en cours, âgées.

### Écran MBR-2 : Fiche d'une demande (onglets)

| Onglet | Contenu |
|---|---|
| **Demande** | Toutes les informations saisies (affichage avec bouton « Afficher les coordonnées » journalisé), statut, boutons Prendre en charge, Accepter, Refuser (motif obligatoire), Archiver |
| **Échanges** | Réponse par e-mail depuis la fiche (modèles de réponse), historique des e-mails envoyés (objet, date, auteur ; corps non conservé si option de minimisation) |
| **Notes internes** | Notes horodatées par utilisateur (privées au personnel habilité) |
| **Consentement** | Version de la politique acceptée, date, case newsletter ; échéance de conservation ; bouton « Effacer les données de cette personne » (mot de passe) |
| **Historique** | Journal des actions sur la fiche (sans valeurs) |

### Écran MBR-3 : Membres

Table : Numéro de membre, Nom, Ville, Statut (Actif, Suspendu, Terminé), Date d'adhésion, Date de fin, Échéance de conservation. Création automatique à l'acceptation d'une demande ; création manuelle autorisée (`members.create`). Fiche membre en onglets : **Identité et contact**, **Adhésion** (dates, statut, motif de fin), **Notes**, **Consentement et conservation**. Passage à « Terminé » : fixe la date de fin et recalcule l'échéance (+ 3 ans).

### Écran MBR-4 : Export

Export CSV choisi par colonnes, filtré, avec confirmation de mot de passe et journal (qui, quand, combien de lignes, filtres). Fichier à usage unique, URL signée de 10 minutes.

Acceptation : MBR-AC-01 transitions d'état valides seulement (machine à états testée) ; MBR-AC-02 refus avec motif ; MBR-AC-03 un éditeur reçoit 403 sur toute route `members` ; MBR-AC-04 aucune valeur de donnée personnelle dans le journal ; MBR-AC-05 purge à l'échéance.

## 26. Module Dons (DON)

Permissions : `donations.view/update/confirm/export/delete`.

### Écran DON-1 : Intentions de don

Table : Référence, Date, Donateur (masqué), Mode de paiement, Montant déclaré, Statut (Nouvelle, Contactée, Don confirmé, Annulée, Archivée). Filtres : statut, mode, montant, période. Indicateurs : nombre, montant déclaré, montant confirmé par mois et par mode.

### Écran DON-2 : Fiche (onglets)

**Demande** (informations, statut, boutons Marquer contactée, Confirmer le don, Annuler) ; **Confirmation** (montant confirmé, devise, date de réception, mode réel, numéro de reçu attribué automatiquement, génération du reçu PDF si modèle validé (Q-04), envoi du reçu) ; **Échanges** ; **Notes internes** ; **Consentement et conservation**. Aucune donnée bancaire n'est saisie ni stockée : la référence de transaction éventuelle est un champ libre court et non sensible (avertissement affiché).

### Écran DON-3 : Rapport

Synthèse par période (nombre, montants confirmés, répartition par mode), export CSV (permission), sans coordonnées des donateurs par défaut.

## 27. Module Messages de contact (MSG)

Permissions : `messages.view/reply/update/export/delete`.

### Écran MSG-1 : Boîte de réception

Table : Référence, Date, Expéditeur (masqué), Motif, Extrait (80 caractères, masqué au survol sur demande), Statut (Nouveau, Lu, Répondu, Spam, Archivé), Affecté à. Filtres : statut, motif, période, non répondus depuis plus de 5 jours. Actions groupées : marquer lu, spam, archiver.

### Écran MSG-2 : Message (onglets)

**Message** (contenu intégral, avertissement « peut contenir des informations sensibles », boutons Répondre, Marquer comme spam, Archiver) ; **Réponse** (éditeur limité, modèles, envoi, copie dans l'historique) ; **Notes** ; **Conservation** (échéance = dernier échange + 3 ans, effacement). Le motif « Témoignage » rappelle de ne pas diffuser sans accord.

## 28. Module Newsletter (NL)

Permissions : `newsletter.view/export/update/send`.

Onglets : **Inscrits** (table : e-mail masqué, statut Non confirmé / Confirmé / Désinscrit / Rejeté, date, source ; actions : renvoyer la confirmation, désinscrire, supprimer ; export des confirmés) ; **Campagnes** (Could : liste, édition en trois étapes Contenu, Destinataires, Envoi ; aperçu ; test ; envoi par lots de 25 ; plafond ; statistiques de remise ; lien de désinscription obligatoire dans chaque envoi) ; **Réglages** (expéditeur, texte de l'e-mail de confirmation, délai d'expiration, purge des non confirmés après 7 jours). Acceptation : un non confirmé n'est jamais inclus dans un envoi ; désinscription sans connexion.

## 29. Module Pages légales, consentement et cookies (LEG)

Permissions : `legal.view/update/publish`, `privacy.*`.

Onglets du module :

| Onglet | Contenu |
|---|---|
| **Documents** | 3 documents (mentions légales, confidentialité, cookies) : version publiée, brouillon en cours, date d'effet ; boutons Modifier, Comparer, Publier (mot de passe), Historique |
| **Éditeur de version** | Texte riche limité (h2, listes, tableaux simples, liens), note de modification, date d'effet, « validé par » et date de validation (champ de preuve), contrôle bloquant s'il reste un passage `[À compléter…]`, aperçu |
| **Cookies** | Inventaire éditable (nom, finalité, type cookie/stockage local, catégorie nécessaire/optionnel, durée, fournisseur) qui alimente le tableau de la politique de cookies ; état initial : `besyp-cookies` (stockage local, 12 mois), cookie de session et jeton CSRF (nécessaires, formulaires uniquement) ; test de cohérence avec ce que le site dépose réellement |
| **Bandeau** | Textes du bandeau (titre, paragraphe, libellés des deux boutons), durée de mémorisation (12 mois, lecture seule sauf super-administrateur), aperçu |
| **Consentements** | Journal agrégé des consentements (par version, par finalité, retraits) sans identité ; recherche par e-mail exact pour répondre à une demande |
| **Droits des personnes** | Registre des demandes d'accès, rectification, suppression, opposition : référence, type, date de réception, échéance (+ 1 mois), statut (Reçue, En cours, Clôturée), responsable, résultat ; alertes à J-7 ; création depuis un message de contact ; clôture avec trace |
| **Conservation** | Tableau des durées par catégorie de données (lecture), prochaines purges, derniers rapports de purge, exécution à blanc |

Acceptation : LEG-AC-01 une nouvelle version publiée n'efface pas la précédente ; LEG-AC-02 les durées affichées dans la politique publiée égalent celles de la configuration ; LEG-AC-03 la politique de cookies liste tous les cookies et stockages réellement posés (test navigateur) ; LEG-AC-04 la publication d'un texte légal exige confirmation de mot de passe.

## 30. Module SEO (SEO)

Permissions : `seo.view/update`.

Onglets : **Valeurs par défaut** (suffixe de titre « | BESYP », description par défaut, image sociale par défaut, logo, compte Twitter/X, données de l'organisation pour JSON-LD : nom, nom alternatif, e-mail, téléphone, adresse, `sameAs`) ; **Redirections** (table : de, vers, code 301/302, actif, compteur de visites, dernière visite ; création, import CSV, détection de boucle, test d'une adresse ; 19 règles initiales) ; **Sitemap** (aperçu du XML, nombre d'URL, dernière génération, pages exclues, bouton vider le cache) ; **Robots** (contenu généré en lecture seule + lignes complémentaires) ; **Audit** (Could : exécution et résultats : titres manquants ou trop longs, descriptions dupliquées, images sans alt/title, liens internes cassés, pages orphelines, hiérarchie de titres, JSON-LD invalide ; export) ; **Vérification** (aperçu des balises de chaque page publiée). Acceptation : une règle créant une boucle est refusée ; l'audit n'affiche aucune donnée personnelle.

## 31. Module Utilisateurs et rôles (USR)

Permissions : `users.view/create/update/delete`, `roles.*` (super-administrateur).

### Écran USR-1 : Utilisateurs

Table : Nom, E-mail, Rôle(s), Statut (Invité, Actif, Suspendu), 2FA (oui/non), Dernière connexion, Créé. Actions : inviter, modifier le rôle, suspendre/réactiver, réinitialiser la 2FA (mot de passe + journal), révoquer les sessions, supprimer (logique). Garde-fous : impossible de supprimer ou rétrograder le dernier super-administrateur ; impossible de s'auto-supprimer ; au moins 2 super-administrateurs recommandé (alerte du tableau de bord).

### Écran USR-2 : Invitation

Formulaire : nom, e-mail, rôle. Envoi d'un lien d'activation signé (expiration 48 h, usage unique) ; l'invité définit son mot de passe (politique de mot de passe) puis **doit** configurer la 2FA avant tout accès. Liste des invitations en attente avec renvoi et annulation.

### Écran USR-3 : Rôles et permissions (onglets)

**Rôles** (liste : super-administrateur, administrateur, éditeur, gestionnaire d'adhésions et dons, lecture seule/audit) ; **Matrice** (cases module × action, par rôle ; rôle système non modifiable) ; **Utilisateurs du rôle**. Toute modification de matrice est journalisée et demande la confirmation du mot de passe. Détail : ROLES_ET_PERMISSIONS.

## 32. Module Journal d'activité (LOG)

Permissions : `logs.view`, `logs.export`.

Onglets : **Activité** (table : date, utilisateur, action, objet, résumé des champs modifiés (clés, pas de valeurs pour les données personnelles), adresse IP masquée ; filtres : utilisateur, module, action, période ; détail en panneau latéral avec avant/après pour le contenu) ; **Sécurité** (connexions, échecs, 2FA, changements de rôle, exports, purges, lectures de fiches personnelles) ; **Purges** (rapports : date, tables, compteurs) ; **Export** (CSV filtré, journalisé). Le journal est en lecture seule ; aucune suppression manuelle ; nettoyage automatique selon la durée de conservation. Acceptation : LOG-AC-01 aucune entrée ne contient d'e-mail, de message ou de motivation (test) ; LOG-AC-02 toute modification de contenu produit une entrée.

## 33. Module Paramètres (SET)

Permissions : `settings.view/update` (certains groupes réservés au super-administrateur).

Onglets : **Organisation** (nom, nom court, date de création, numéros d'enregistrement, siège, téléphones et WhatsApp, e-mail de contact, texte de présentation du pied de page) ; **Réseaux et liens** (forum, alerte GANXÔ, observatoire, réseaux sociaux) ; **E-mails** (expéditeur, adresse de réponse, destinataires des notifications par type, accusé de réception activé, modèles de réponse) ; **Formulaires** (motifs de contact, montants proposés, devise, modes de paiement, seuils d'antispam, limites) ; **Conservation** (durées, lecture seule hors super-administrateur) ; **Apparence** (logo, favicons, couleur de thème, image sociale par défaut ; les tokens graphiques ne sont pas modifiables ici) ; **Sécurité** (durée de session, politique de mot de passe, 2FA obligatoire (non désactivable), liste d'adresses IP autorisées pour l'administration (facultative)) ; **Maintenance** (mode maintenance, message). Chaque modification est journalisée ; les secrets (clés SMTP) ne sont pas en base mais en variables d'environnement. Acceptation : SET-AC-01 les paramètres alimentent le JSON-LD, le pied de page et les pages de contact ; SET-AC-02 aucun secret n'est visible à l'écran.

## 34. Compte personnel : profil et sécurité (ME)

Menu du compte : **Profil** (nom, e-mail avec re-vérification, avatar, langue de l'interface fixe) ; **Mot de passe** (changement avec mot de passe actuel, jauge, vérification de compromission) ; **Double authentification** (activer, QR code, confirmation par code, codes de récupération à télécharger et régénérer) ; **Sessions** (liste des appareils, déconnexion d'un appareil ou de tous) ; **Notifications** (préférences d'alertes e-mail). Acceptation : un utilisateur ne peut jamais désactiver sa 2FA sans mot de passe ; les codes de récupération ne sont affichés qu'une fois.

## 35. Matrice de traçabilité

| Exigence métier | Écrans / exigences fonctionnelles |
|---|---|
| BR-001 | FR-PUB-001, §3 à §12, EC-01 à EC-12 |
| BR-002 | §3 à §12 (sources de données), BASE_DE_DONNEES §7 |
| BR-003 | §16 à §23, §33 |
| BR-004, BR-005 | §13, FR-FORM-ADH/DON/CONTACT/NL |
| BR-006 | §25 (Consentement), §29 (Conservation) |
| BR-007, BR-008 | §25, §27 |
| BR-009 | §26 |
| BR-010 | §28, FR-FORM-NL |
| BR-011 | §15 |
| BR-012 | §31, §34, SRS §9 |
| BR-013 | §32 |
| BR-014, BR-017 | §30, SRS §8 |
| BR-018, BR-020 | §11, §29 |
| BR-019 | §24 |
| BR-021 | §12 |
| BR-024 | §10, §20 |
| BR-025 | §29 (Droits des personnes) |
| BR-026 | §16 (Révisions, Aperçu) |
| BR-027, BR-028 | §30 (Audit), §28 (Campagnes) |

## Décisions du 2026-12-07 (voir DECISIONS.md)
**Écarts §1.3 : chiffres.** Le statique contient « 50+ associations » / « 14+ années d'actions » (accueil) et « 20 associations » / « création 2010 » (`qui-sommes-nous`). Décision D-10 : les DEUX chiffres sont des **réglages éditables** (`stats.associations_count`, `stats.founded_year`, `stats.members_count`, `stats.partners_count`) ; les années = année courante − `stats.founded_year`. Valeurs officielles **validées par le client le 2026-12-08** : **50 associations** et **création en 2010** (donc « 16+ années » en 2026) ; les textes sont corrigés partout, l'incohérence d'origine est résolue (Q-CHIFFRES close).
**Nouveau module « Espace membre » (D-05)** : connexion commune, profil, cotisation/adhésion, historique de dons et reçus (attestations, voir PROPOSITION_RECU_DON.md), préférences et consentements, export des données (portabilité) et demande de suppression ; inscription membre en 3 étapes sur le site public ; rôle `membre`.
**Dons (D-06)** : XOF ; sans passerelle ; e-mail donateur + e-mail administrateur ; page d'administration « Fonds de donation » (suivi, statuts, rapprochement, exports) ; interface de passerelle (KKiaPay, FedaPay, PayPal, enregistrement en base) ; aucune coordonnée de paiement publiée.
**Actualités (D-11)** : ce sont des articles (titre, chapô, corps, catégorie, image, SEO, JSON-LD `Article`, statut brouillon/publié) ; les affiches restent une section.
**Antispam (D-02)** : honeypot + limitation + 2 s, pas de Turnstile.
