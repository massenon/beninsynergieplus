# SRS : Software Requirements Specification

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026 · Architecture et exigences techniques.
Voir [BRS](BRS.md), [PRD](PRD.md), [FRS](FRS.md), [NFRS](NFRS.md), [BASE_DE_DONNEES](BASE_DE_DONNEES.md).

## Sommaire

1. [Contexte technique](#1-contexte-technique)
2. [Choix techniques justifiés](#2-choix-techniques-justifiés)
3. [Architecture](#3-architecture)
4. [Structure du projet](#4-structure-du-projet)
5. [Routage et rendu](#5-routage-et-rendu)
6. [Livewire, Alpine et navigation sans rechargement](#6-livewire-alpine-et-navigation-sans-rechargement)
7. [Front-end : parité visuelle et assets](#7-front-end--parité-visuelle-et-assets)
8. [SEO dynamique](#8-seo-dynamique)
9. [Sécurité](#9-sécurité)
10. [Données personnelles, consentement, conservation](#10-données-personnelles-consentement-conservation)
11. [Formulaires et antispam](#11-formulaires-et-antispam)
12. [Médias](#12-médias)
13. [Cache, files d'attente, tâches planifiées, e-mails](#13-cache-files-dattente-tâches-planifiées-e-mails)
14. [Journalisation et observabilité](#14-journalisation-et-observabilité)
15. [Environnements, déploiement, sauvegardes](#15-environnements-déploiement-sauvegardes)
16. [Décisions d'architecture (ADR)](#16-décisions-darchitecture-adr)
17. [Exigences techniques tracées](#17-exigences-techniques-tracées)
18. [Risques techniques](#18-risques-techniques)

---

## 1. Contexte technique

État du dépôt `besyp-laravel` (squelette) : `laravel/framework ^13.17`, `php ^8.3`, `phpunit ^12.5`, `laravel/pint`, Vite 8, Tailwind CSS 4 (`@tailwindcss/vite`), `laravel/tinker`. Aucun paquet métier n'est encore installé (Livewire, Fortify, spatie/*, SweetAlert2 : à installer en phase 0 ou 1, voir PLAN_IMPLEMENTATION).

Source de design à reproduire : `besyp-refonte` (CSS : `refonte.css` 26 Ko, `chrome.css` 10 Ko, `footer.css` 4 Ko, `cookies.css` 2 Ko, plus la feuille Tailwind compilée de `besyp-site` sous `assets/site/css/`, polices Montserrat WOFF2 auto-hébergées, JS maison de 7 Ko sans dépendance). Aucun service tiers.

## 2. Choix techniques justifiés

| Domaine | Choix | Justification | Alternative écartée |
|---|---|---|---|
| Langage | PHP 8.3 | Imposé ; typage, enums, readonly, attributs | PHP 8.1 (fin de support) |
| Framework | Laravel 13 (version du squelette) | Imposé ; écosystème Fortify, Livewire, spatie | Autre framework |
| Interface dynamique | **Livewire 4** (4.4 installé dans le squelette ; le brief initial disait Livewire 3, corrigé) | Imposé ; pas d'API JSON à maintenir, `wire:navigate` | Inertia/Vue (autre pile) |
| Interactions légères | **Alpine.js** (livré par Livewire, ne pas le charger deux fois ; à vérifier sur la version installée) | Imposé ; slider, menu, FAQ, bandeau | JS maison (acceptable en repli pour les parties publiques statiques) |
| Style public | CSS du dépôt `besyp-refonte` repris **tel quel** (feuilles par page, classes inchangées), traité par Vite | Parité stricte ; pas de réécriture risquée | Réécrire en utilitaires Tailwind 4 (risque d'écart visuel) |
| Style administration | Tailwind CSS 4 + tokens du design system (voir `UI_UX_DESIGN_SYSTEM`) | Le tableau de bord n'a pas de rendu à reproduire ; productivité | Bootstrap |
| Build | Vite 8 + `laravel-vite-plugin` | Déjà dans le squelette ; hash de fichiers, préchargement | Mix |
| Base de données | MySQL 8, InnoDB, utf8mb4 | Imposé ; supporté par l'hébergement mutualisé | SQLite (insuffisant en production) |
| Authentification admin | **Laravel Fortify** (sans vues Fortify, vues Livewire maison) + 2FA TOTP | Imposé ; mot de passe oublié sûr, 2FA, limitation de débit | Breeze/Jetstream (imposent leur interface) |
| Autorisation | spatie/laravel-permission + Policies | Imposé ; rôles administrables | Gates seules |
| Journal | spatie/laravel-activitylog | Imposé | Tables d'audit maison |
| Notifications visuelles | **SweetAlert2** (toasts, confirmations) via événements navigateur Livewire | Imposé ; voir `TOAST_INSTRUCTION` | Toasts maison |
| Tables | Composants Livewire de table maison (trait `WithDataTable`) | Imposé « tables réactives Livewire » ; contrôle du chiffrement et des permissions | Paquets de tables tiers (ex. PowerGrid, Rappasoft) : acceptables si audités, mais gèrent mal les champs chiffrés |
| Médias | Table `media` maison + Intervention Image (GD ou Imagick) | Les variantes existantes (`nom-360.webp`, `nom-640.webp`) sont importées telles quelles ; registre de licences ; peu de dépendances | spatie/laravel-medialibrary (conventions de noms différentes, plus lourd) |
| Chiffrement champs | Casts Eloquent `encrypted` + empreinte HMAC pour recherche | Natif Laravel ; recherche exacte sur e-mail | Chiffrement de base entière |
| Tests | Pest 4 (sur PHPUnit 12 déjà présent) + Playwright (parité, a11y, perf) | Imposé « Pest/PHPUnit » | PHPUnit seul |
| Qualité | Laravel Pint, Larastan (niveau 6 minimum), Rector optionnel | Standards | |
| Cache | Pilote `file` ou `database` (pas de Redis supposé) | Hébergement mutualisé | Redis si disponible |
| Files d'attente | Pilote `database` + cron | Idem | `sync` (bloque l'utilisateur) |

## 3. Architecture

### 3.1 Principe

**Monolithe modulaire en couches** (Clean Architecture adaptée à Laravel, sans sur-ingénierie) : les dépendances vont de l'extérieur vers l'intérieur.

```mermaid
flowchart LR
  subgraph Presentation
    R[Routes / Controllers]
    LW[Composants Livewire public et admin]
    BL[Vues Blade + composants]
    FR[Form Requests / Rules]
  end
  subgraph Application
    AC[Actions : un cas d'usage = une classe]
    DTO[DTO et Data Objects]
    SVC[Services : Seo, Cache, Retention, Import]
  end
  subgraph Domaine
    MD[Modèles Eloquent + Scopes]
    EN[Enums et Value Objects]
    EV[Événements de domaine]
    PO[Policies]
  end
  subgraph Infrastructure
    DB[(MySQL)]
    ST[Stockage fichiers]
    ML[Mail SMTP]
    QU[File d'attente database]
    IM[Intervention Image]
  end
  R --> AC
  LW --> AC
  LW --> BL
  FR --> AC
  AC --> MD
  AC --> SVC
  SVC --> MD
  MD --> DB
  AC --> ST
  AC --> ML
  AC --> QU
  SVC --> IM
  PO --> MD
  EV --> AC
```

### 3.2 Règles de dépendance

| Règle | Détail |
|---|---|
| SRS-ARC-01 | Les contrôleurs et composants Livewire ne contiennent pas de logique métier : ils valident (Form Request ou `Form` Livewire), autorisent (Policy), appellent **une Action**, renvoient une vue ou un événement navigateur. |
| SRS-ARC-02 | Une **Action** (`app/Actions/<Domaine>/<Verbe><Objet>.php`) est une classe `final` à méthode `__invoke`/`handle`, transactionnelle quand elle écrit plusieurs tables, qui émet des événements et ne dépend pas de `Request`. |
| SRS-ARC-03 | Les modèles portent relations, scopes, casts, accesseurs ; pas de logique multi-modèles. |
| SRS-ARC-04 | Pas de couche « Repository » générique : Eloquent est le dépôt ; une requête complexe devient un scope ou une classe `Query` nommée. |
| SRS-ARC-05 | Les composants de rendu public lisent des **objets de lecture** (`PageView`, `SectionView`) construits par un `ContentReader` mis en cache, pas des modèles bruts éditables. |
| SRS-ARC-06 | Les effets de bord différés (e-mails, variantes d'images, purge) passent par des jobs en file. |
| SRS-ARC-07 | Les valeurs métier fermées sont des **Enums** PHP (statuts, types de sections, modes de paiement). |

### 3.3 Contextes (modules logiques)

| Contexte | Contenu | Exposé en administration |
|---|---|---|
| Contenu | pages, sections, événements, programmes, articles, affiches, FAQ, équipe, témoignages, partenaires, chiffres, navigation, médias | oui |
| Relation | adhésions, membres, dons, contacts, newsletter, demandes de droits, notes | oui |
| Conformité | documents légaux et versions, consentements, cookies, rétention | oui |
| Identité et accès | utilisateurs, rôles, invitations, 2FA | oui |
| Référencement | métadonnées, redirections, sitemap, robots | oui |
| Plateforme | paramètres, journal, santé, caches | oui |

## 4. Structure du projet

```
app/
  Actions/{Content,Relation,Compliance,Identity,Seo,Platform}/
  Console/Commands/            besyp:extract-static, besyp:import-content, besyp:purge-expired, besyp:audit-seo, besyp:prune-logs
  Data/                        DTO (spatie/laravel-data facultatif, sinon classes readonly)
  Enums/
  Events/ Listeners/
  Http/
    Controllers/Public/        pages publiques (Blade), sitemap, robots, manifest
    Controllers/Newsletter/    confirmation, désinscription (liens signés)
    Middleware/                SecurityHeaders, EnsureTwoFactor, NoIndexAdmin, PublicCache
    Requests/{Public,Admin}/
  Livewire/
    Public/                    MembershipForm, DonationForm, ContactForm, NewsletterForm, Slider (si Alpine insuffisant)
    Admin/<Module>/            Index, Form, Show ; Concerns/WithDataTable, WithBulkActions
  Models/
  Policies/
  Providers/
  Services/{Seo,Content,Media,Retention,Mail,Import}/
  Support/                     Helpers de présentation (nbsp français, typographie), Html sanitizer
  View/Components/             <x-picture>, <x-seo>, <x-breadcrumb>, <x-section.*>, <x-band>
config/ besyp.php              (budgets, durées de conservation, limites, domaine canonique)
database/{migrations,seeders,seeders/data,factories}/
resources/
  css/{site/,admin/}           feuilles reprises de besyp-refonte, par page
  js/{site.js,admin.js}
  views/{layouts,public,admin,components,emails,errors}/
  fonts/                       Montserrat latin et latin-ext
routes/{web.php,admin.php,public.php,console.php}
tests/{Unit,Feature,Browser,Parity}/ ; tests/Support/
docs/
```

Conventions détaillées : [STANDARDS_DEVELOPPEMENT](STANDARDS_DEVELOPPEMENT.md).

## 5. Routage et rendu

### 5.1 Routes publiques (français, sans extension)

| Route | Contrôleur / vue | Remarques |
|---|---|---|
| `/` | `HomeController` | `pages.key = home` |
| `/qui-sommes-nous` | `PageController@show` | |
| `/actions-programmes` | `PageController@show` | |
| `/evenements` | `EventController@index` | |
| `/evenements/{slug}` | `EventController@show` | 3 événements initiaux |
| `/devenir-membre` | `PageController@show` + composant `MembershipForm` | |
| `/faire-un-don` | `PageController@show` + composant `DonationForm` | |
| `/contact` | `PageController@show` + `ContactForm` | nouvelle page |
| `/actualites`, `/actualites/{slug}` | `NewsController` | lien mort corrigé |
| `/mentions-legales`, `/politique-de-confidentialite`, `/politique-de-cookies` | `LegalController@show` | version publiée |
| `/newsletter/confirmer/{token}`, `/newsletter/desinscription/{token}` | `Newsletter\*` | liens signés, jeton haché en base |
| `/sitemap.xml`, `/robots.txt`, `/manifest.webmanifest` | contrôleurs dédiés | dynamiques, mis en cache |
| `/{legacy}` | `RedirectMiddleware` | table `redirects` consultée sur 404 uniquement |
| Pages d'erreur | `errors/{403,404,419,429,500,503}.blade.php` | design du site |

Les pages « contenu » sont servies par un contrôleur Blade (HTML complet côté serveur) et non par des composants Livewire pleine page : c'est plus rapide, plus simple à mettre en cache et sûr pour le SEO. Livewire n'intervient que pour les îlots interactifs (formulaires) et pour la navigation (`wire:navigate`).

### 5.2 Routes d'administration

Préfixe `/admin`, groupe `middleware(['auth', 'verified.admin', 'two-factor.enforced', 'noindex'])`. Chaque écran est un composant Livewire pleine page. Aucune route d'écriture n'est accessible sans authentification, aucune suppression par `GET`, chaque modèle est lié par route model binding et autorisé par Policy (leçon C1/C4 de l'audit besypo, voir §9.1). Détail des écrans : [FRS](FRS.md).

## 6. Livewire, Alpine et navigation sans rechargement

| ID | Exigence |
|---|---|
| SRS-LW-01 | Tous les liens internes publics portent `wire:navigate` (ajouté par un composant `<x-link>` et un filtre sur les liens issus de contenus), avec préchargement `wire:navigate.hover`. Les liens externes, `mailto:`, `tel:` et téléchargements n'en portent pas. |
| SRS-LW-02 | L'en-tête, le bandeau de cookies et le conteneur de toasts sont dans `@persist` pour ne pas être recréés. |
| SRS-LW-03 | Les scripts de page sont des composants Alpine (`x-data`) et non des scripts inline rejoués : slider, menu, FAQ, galerie, révélation au défilement (IntersectionObserver), compteurs. Aucun `DOMContentLoaded` : utiliser `Alpine.data`, `x-init`, ou `livewire:navigated`. |
| SRS-LW-04 | Le titre, les balises `<head>` (canonical, description, Open Graph, JSON-LD) sont fusionnés à chaque navigation (comportement natif de `wire:navigate` sur `<head>`). Test : après navigation, `document.title` et le `link[rel=canonical]` correspondent à la page cible. |
| SRS-LW-05 | Focus et annonce : après navigation, le focus est placé sur le `h1`/`main` et l'annonce est faite par une région `aria-live="polite"`. |
| SRS-LW-06 | Barre de progression de navigation de Livewire stylée aux tokens du site (couleur du spectre), désactivée si `prefers-reduced-motion`. |
| SRS-LW-07 | Composants Livewire publics : propriétés sensibles verrouillées (`#[Locked]`), validation à chaque action, limitation de débit explicite, pas d'identifiant de modèle modifiable côté client. |
| SRS-LW-08 | Composants d'administration : `authorize()` dans chaque action publique (pas seulement au `mount`), car toute méthode publique est appelable depuis le navigateur. |
| SRS-LW-09 | Chargement différé (`lazy`) des composants hors écran ; les formulaires publics sont rendus en HTML complet dès le premier octet (pas de squelette) pour fonctionner sans JavaScript (soumission HTML classique de repli, voir §11). |
| SRS-LW-10 | Alpine est utilisé via la version intégrée à Livewire ; la politique CSP (§9.4) doit tenir compte de ses exigences (construction CSP d'Alpine si disponible). |

## 7. Front-end : parité visuelle et assets

| ID | Exigence |
|---|---|
| SRS-FE-01 | Les feuilles de `besyp-refonte` sont copiées dans `resources/css/site/` **sans modification des sélecteurs ni des valeurs** : `refonte.css`, `chrome.css`, `footer.css`, `cookies.css`, et la feuille compilée de `besyp-site` (`assets/site/css/site.css`) tant que les pages importées l'utilisent. Les tokens (`--night`, `--ink`, `--violet`, `--indigo`, `--sky`, `--teal`, `--leaf`, `--sun`, `--flame`, `--red`, `--spectrum`, `--radius:28px`, `--container:1200px`…) restent des variables CSS d'origine. |
| SRS-FE-02 | Chaque composant Blade de section (`<x-section.hero-slider>`, `about`, `domains`, `alert-band`, `counters`, `mission`, `ganho-alert`, `events`, `team`, `testimonials`, `gallery`, `faq`, `support`, `contact-band`, `page-hero`, `text-columns`, `cta`…) émet **le même balisage et les mêmes classes** que `build.py`/`besyp-site`. La source de vérité de l'extraction est la page générée, pas le Python. |
| SRS-FE-03 | Deux familles de pages coexistent aujourd'hui (pages `build.py` : classes `band`, `pghero`…, et pages importées de `besyp-site` : utilitaires Tailwind du type `bg-night pb-28 pt-12`). Les deux feuilles sont chargées selon le gabarit de la page (`template` dans `pages`) pour ne charger que le nécessaire. Une unification est une évolution ultérieure, hors parité. |
| SRS-FE-04 | Polices Montserrat auto-hébergées, `latin` préchargée, `latin-ext` chargée à la demande (`unicode-range`), `font-display: swap`. |
| SRS-FE-05 | Pas de jQuery, pas de bibliothèque d'icônes : icônes SVG en ligne via un composant `<x-icon name="">` reprenant le jeu de `build.py` (`ext, heart, users, close, arrow, chev-*, menu, send, facebook, linkedin, x`). |
| SRS-FE-06 | Le JS maison actuel (menu, slider, défilement de l'équipe, révélation, mailto) est remplacé par des composants Alpine au comportement identique : même durée d'autoplay (6,5 s), pause au survol et au focus, `aria-hidden` et `tabindex` des diapositives, flèches désactivées en bout de défilement, respect de `prefers-reduced-motion`. |
| SRS-FE-07 | Les images sont rendues par `<x-picture>` : `src`, `srcset`, `sizes`, `width`, `height`, `alt` **et** `title`, `decoding="async"`, `loading="lazy"` sauf image LCP (`fetchpriority="high"` + préchargement dans `<head>`). |
| SRS-FE-08 | Le rendu typographique français (espaces insécables avant `: ; ? !`, `nbsp()` de `build.py`) est reproduit par un helper appliqué au rendu des textes, pas stocké dans les données. |
| SRS-FE-09 | Aucune requête vers un domaine tiers au chargement (hors liens cliqués). |

## 8. SEO dynamique

### 8.1 Composant unique `Seo`

Un service `SeoBuilder` produit un objet `SeoData` à partir de l'entité affichée (page, événement, article, document légal) et des valeurs par défaut des paramètres ; la vue `<x-seo :data="$seo" />` émet toutes les balises. Aucune vue n'écrit ses propres balises `<title>` ou `<meta>`.

| ID | Exigence |
|---|---|
| SRS-SEO-01 | `<title>` = `seo_title` de l'entité, sinon `titre + « | BESYP »` ; longueur 30 à 60 caractères contrôlée à l'enregistrement (avertissement, pas blocage). Valeurs initiales = celles de `besyp-refonte`. |
| SRS-SEO-02 | `<meta name="description">` 70 à 160 caractères, unique par page (contrôle d'unicité à l'enregistrement). |
| SRS-SEO-03 | `<link rel="canonical">` absolu, construit depuis `config('app.url')` + chemin canonique ; jamais de paramètre de requête, jamais de double barre (défaut constaté sur besypo). |
| SRS-SEO-04 | `<meta name="robots">` : `index,follow,max-image-preview:large` par défaut ; `noindex,follow` sur 404, pages de confirmation, aperçu ; `noindex,nofollow` + en-tête `X-Robots-Tag` sur toute l'administration, les liens de newsletter, les pages d'erreur. |
| SRS-SEO-05 | Open Graph : `og:type`, `og:locale=fr_FR`, `og:site_name`, `og:title`, `og:description`, `og:url`, `og:image` **en URL absolue 1200×630**, `og:image:width/height/alt`. Événement : `og:type=website` (ou `article` pour une actualité avec `article:published_time`). |
| SRS-SEO-06 | Twitter : `twitter:card=summary_large_image`, `title`, `description`, `image`, `image:alt`. |
| SRS-SEO-07 | Image sociale : celle de l'entité, sinon image par défaut ; génération optionnelle d'une carte 1200×630 à partir du titre si aucune image (Could). |
| SRS-SEO-08 | JSON-LD en `@graph` : `NGO/Organization` (nom, logo, e-mail, téléphone, adresse, `sameAs` = réseaux et forum), `WebSite` (`inLanguage: fr-FR`) sur toutes les pages ; `BreadcrumbList` sur toutes les pages hors accueil ; `FAQPage` quand une FAQ est présente ; `Event` pour un événement **uniquement si une date de début est renseignée** ; `Article`/`NewsArticle` pour une actualité ; `ContactPage` sur `/contact` ; `ImageObject` pour les affiches (Could). JSON-LD généré avec échappement strict (`JSON_HEX_TAG`). |
| SRS-SEO-09 | Fil d'Ariane visible (`nav aria-label="Fil d'Ariane"`) et JSON-LD générés par le **même** objet de données, donc toujours identiques. |
| SRS-SEO-10 | `sitemap.xml` dynamique : pages publiées indexables, événements, articles, documents légaux ; `lastmod` = date de dernière modification réelle ; `priority` et `changefreq` issus des champs de la page ; exclut `noindex`, brouillons, pages programmées futures. Mis en cache, invalidé à la publication. Sitemap d'images (Could). |
| SRS-SEO-11 | `robots.txt` dynamique : `Allow: /`, `Disallow: /admin`, `Disallow: /livewire`, `Disallow: /newsletter`, ligne `Sitemap:` absolue ; contenu complémentaire éditable dans le module SEO. L'environnement non production renvoie `Disallow: /`. |
| SRS-SEO-12 | Redirections : middleware sur 404 qui consulte `redirects` (cache), répond 301/302, incrémente un compteur ; chemins de départ normalisés (sans barre finale, insensibles à la casse) ; protection contre les boucles (validation à l'enregistrement). Initialement : 7 règles WordPress et les 12 pages `.html` du statique. |
| SRS-SEO-13 | Hiérarchie de titres : exactement un `h1` par page ; pas de saut de niveau (h1 vers h2 vers h3 vers h4) ; les titres du pied de page sont des `h2` (visuellement identiques, classe existante conservée). Un test automatisé parcourt toutes les pages rendues. |
| SRS-SEO-14 | Images : `alt` **et** `title` non vides sur toute image de contenu (images décoratives : `alt=""` + `role="presentation"`, `title` non requis mais exigence client appliquée aux images informatives ; règle précisée en NFRS-SEO-06). Validation bloquante à l'envoi et à la publication dans la médiathèque. |
| SRS-SEO-15 | Maillage interne : liens contextuels vers pages pairs (« Aller plus loin », « Découvrir aussi », bandeau Soutenir, bloc Contact) pilotés par données ; chaque page indexable reçoit au moins 3 liens entrants (test de graphe de liens) ; texte d'ancre descriptif (pas de « cliquez ici »). |
| SRS-SEO-16 | `lang="fr"` sur `<html>`, `<meta name="viewport" content="width=device-width,initial-scale=1">` sans blocage du zoom. |
| SRS-SEO-17 | Données structurées validées par test (schéma JSON valide, URLs absolues, pas de champ vide). |
| SRS-SEO-18 | Manifeste d'application web dynamique : `name`, `short_name`, icônes 192/512/maskable existantes, `theme_color #0B0B14`. |
| SRS-SEO-19 | Aucun contenu dupliqué : URLs avec et sans barre finale, `.html`, `index.php`, majuscules sont redirigées en 301 vers la forme canonique. |
| SRS-SEO-20 | Pagination (actualités) : `rel` non requis, canonique propre à chaque page, `noindex` si page > 1 sans contenu distinct (à décider). |

## 9. Sécurité

### 9.1 Leçons de l'audit du projet frère besypo (à ne pas reproduire)

| Constat besypo | Contre-mesure dans besyp-laravel | ID |
|---|---|---|
| C1 : scripts de suppression/écriture sans authentification, injection SQL | Aucune route d'écriture hors groupe `auth` ; Eloquent/Query Builder paramétrés ; suppressions en `DELETE` via Livewire avec Policy ; `SoftDeletes` ; journal ; test automatique « toute route `/admin` répond 302/401 sans session » | SRS-SEC-01 |
| C2 : mot de passe oublié donnant un jeton à l'anonyme ; jeton statique | Fortify `Password::sendResetLink`, jeton aléatoire haché, 60 min, usage unique, réponse identique que le compte existe ou non, limitation de débit | SRS-SEC-02 |
| C3 : inscription publique donnant accès à l'administration ; confusion authentification/autorisation | Aucune route d'inscription ; création de compte par invitation d'un super-administrateur ; rôles via spatie ; middleware par permission | SRS-SEC-03 |
| C4/E4 : IDOR, données lisibles par tous les profils | Policies sur chaque modèle de données personnelles, `authorize` à chaque action, requêtes scopées, aucun identifiant séquentiel exposé publiquement (références opaques `ADH-AAAA-NNNNNN`, ULID), journal des lectures de fiches personnelles | SRS-SEC-04 |
| C5 : `error_log`, `.sql`, configuration, `.apk` servis par le web | Racine web = `public/` seul ; `.env` hors racine ; règles `.htaccess` de refus ; journaux dans `storage/logs` ; aucune sauvegarde ni dump dans `public/` ; `APP_DEBUG=false` ; contrôle de déploiement qui échoue si un fichier interdit est dans `public/` | SRS-SEC-05 |
| E1 : injections SQL par concaténation | Aucune requête brute avec entrée utilisateur ; règle Larastan/grep dans la CI interdisant `DB::raw`/`whereRaw` non paramétrés | SRS-SEC-06 |
| E2 : aucune protection CSRF | Jeton CSRF sur toutes les requêtes d'état (Livewire l'inclut) ; cookies `SameSite=Lax` | SRS-SEC-07 |
| E3 : sessions faibles, pas de limitation, pas de 2FA | `session()->regenerate()` à la connexion, cookies `Secure`/`HttpOnly`/`SameSite=Lax`, `SESSION_LIFETIME` court pour l'admin (60 min, inactivité), limitation 5 tentatives/min par (e-mail + IP), 2FA TOTP obligatoire, mot de passe ≥ 12 caractères et non compromis, messages d'erreur génériques | SRS-SEC-08 |
| E5 : téléversements vérifiés par l'extension seule, stockés dans le web | Validation par contenu (`mimetypes`, `dimensions`), nom généré, ré-encodage des images, disque privé pour tout fichier non public, SVG refusé, aucun téléversement côté public | SRS-SEC-09 |
| E6 : XSS stockées et réfléchies | Blade `{{ }}` partout ; HTML riche uniquement via un assainisseur à liste blanche (`HTMLPurifier` ou équivalent) à l'enregistrement ET au rendu ; CSP ; cookies `HttpOnly` | SRS-SEC-10 |
| E7 : aucun en-tête de sécurité, erreurs affichées | Middleware `SecurityHeaders` (voir §9.4), `APP_DEBUG=false`, pages d'erreur sobres | SRS-SEC-11 |
| Éléments faibles : XSS dans messages, `autocomplete="off"` sur mots de passe | `autocomplete` correct (`current-password`, `new-password`, `one-time-code`) | SRS-SEC-12 |

### 9.2 Authentification et 2FA

- Fortify : connexion, déconnexion, mot de passe oublié/réinitialisation, confirmation de mot de passe, 2FA (TOTP + 8 codes de récupération). Vues Livewire maison au design du tableau de bord ; aucune route d'inscription (`Features::registration()` désactivé).
- Middleware `two-factor.enforced` : un utilisateur connecté sans 2FA confirmée n'accède qu'à l'écran « Configurer la double authentification » et à la déconnexion.
- Nouvelles connexions : notification par e-mail (« connexion depuis un nouvel appareil »), liste et révocation des sessions actives dans le profil.
- Verrouillage progressif après échecs répétés ; événement journalisé ; pas de divulgation de l'existence du compte.
- Actions sensibles (changer rôle, supprimer utilisateur, exporter données personnelles, modifier textes légaux publiés, purge) : confirmation de mot de passe récente (`password.confirm`, 10 min).
- Détails et paramètres : `docs/instructions/SECURITE_LOGIN`.

### 9.3 Autorisation

- Permissions nommées `module.action` (ex. `members.view`, `members.export`, `pages.publish`), assignées à des rôles ; vérifiées par Policies (`authorize`) et par `@can`. Les composants d'interface ne servent que de confort : la vérification serveur est la règle.
- Principe du moindre privilège : l'éditeur n'a **aucun** accès aux données personnelles (`members.*`, `donations.*`, `messages.*`, `newsletter.*`).
- Détail : `docs/instructions/ROLES_ET_PERMISSIONS`.

### 9.4 En-têtes et CSP

Middleware `SecurityHeaders` sur toutes les réponses :

| En-tête | Valeur |
|---|---|
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` (production) |
| `X-Content-Type-Options` | `nosniff` |
| `Referrer-Policy` | `strict-origin-when-cross-origin` |
| `X-Frame-Options` / `frame-ancestors` | `DENY` / `'none'` |
| `Permissions-Policy` | `camera=(), microphone=(), geolocation=(), payment=()` |
| `Cross-Origin-Opener-Policy` | `same-origin` |
| `Content-Security-Policy` | `default-src 'self'; img-src 'self' data:; font-src 'self'; style-src 'self'; script-src 'self' 'nonce-…'; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'; object-src 'none'` |

Réserve : Alpine standard (livré avec Livewire) évalue des expressions et peut exiger `'unsafe-eval'`. Parade : version CSP d'Alpine si fournie par la version de Livewire retenue ; à défaut, `'unsafe-eval'` limité aux routes d'administration et public sans expressions dynamiques inline (voir risque RT-02). Les styles inline de `besyp-refonte` (attributs `style="margin-top:16px"`) sont déplacés dans des classes pour permettre `style-src 'self'` sans `'unsafe-inline'`, sans changement de rendu.

### 9.5 Autres exigences

| ID | Exigence |
|---|---|
| SRS-SEC-20 | `APP_KEY` unique par environnement, rotation documentée ; `.env` jamais versionné, `.env.example` sans secret. |
| SRS-SEC-21 | Chiffrement au repos des champs personnels (casts `encrypted`) ; empreinte HMAC (clé distincte `BESYP_HASH_KEY`) de l'e-mail pour dédoublonnage et recherche exacte. |
| SRS-SEC-22 | Adresses IP : jamais stockées en clair dans les tables métier ; empreinte HMAC tronquée avec sel journalier pour limitation et détection d'abus ; les journaux applicatifs masquent le dernier octet. |
| SRS-SEC-23 | Dépendances : `composer audit` et `npm audit` bloquants en CI ; mises à jour de sécurité mensuelles ; verrouillage des versions. |
| SRS-SEC-24 | Pas de secret dans le dépôt, les seeders, les journaux ni les documents ; le compte super-administrateur initial est créé par commande interactive (`besyp:create-admin`) avec mot de passe saisi, jamais par seeder avec valeur fixe. |
| SRS-SEC-25 | Journal de sécurité : connexions, échecs, 2FA activée/désactivée, changement de rôle, export, purge, lecture de fiche personnelle. |
| SRS-SEC-26 | Les exports CSV neutralisent l'injection de formules (préfixe apostrophe pour `= + - @`). |
| SRS-SEC-27 | Téléchargement de documents privés par URL signée temporaire. |
| SRS-SEC-28 | Les e-mails sortants n'incluent jamais de données sensibles ; liens signés à durée limitée. |
| SRS-SEC-29 | Modèle de menace documenté et revu à chaque phase majeure (acteurs : robot, visiteur malveillant, compte d'éditeur compromis, administrateur compromis, hébergeur). |

## 10. Données personnelles, consentement, conservation

| ID | Exigence |
|---|---|
| SRS-PRIV-01 | Chaque formulaire public crée un enregistrement `consents` lié à la **version** du document de confidentialité (`legal_document_versions.id`), avec horodatage et empreinte d'IP tronquée. |
| SRS-PRIV-02 | Chaque table de données personnelles porte `retention_until` calculé : contact et demandes = `dernier échange + 3 ans` ; adhésion = `fin d'adhésion + 3 ans` (recalculé à chaque changement de statut) ; journaux techniques 12 mois. Les durées sont dans `config/besyp.php` et dans les paramètres (lecture seule pour les non super-administrateurs) afin de rester alignées sur la politique publiée. |
| SRS-PRIV-03 | Commande planifiée quotidienne `besyp:purge-expired` : supprime ou anonymise (au choix par table : suppression pour messages et dons non confirmés ; anonymisation des statistiques pour adhésions et dons confirmés), journalise des **compteurs** uniquement, produit un rapport mensuel. Mode `--dry-run` testé. |
| SRS-PRIV-04 | Droit à l'effacement : action « Effacer les données de cette personne » (confirmation de mot de passe) qui efface ou anonymise toutes les tables liées à l'empreinte d'e-mail, y compris la newsletter, et trace l'opération sans reprendre les données. |
| SRS-PRIV-05 | Minimisation : champs obligatoires limités (adhésion : prénom, nom, e-mail, motivations ; don : prénom, nom, e-mail, mode, montant ; contact : nom, e-mail, message). Les autres champs de l'adhésion actuelle restent facultatifs. |
| SRS-PRIV-06 | Registre des traitements exportable depuis l'administration (finalité, base, durée, destinataires) à partir de la configuration. |
| SRS-PRIV-07 | Les textes légaux publiés sont versionnés ; une nouvelle version n'écrase jamais l'ancienne (RG-12). |
| SRS-PRIV-08 | Cookies : le site public ne dépose **aucun cookie** tant qu'aucun formulaire n'est utilisé (pages publiques servies sans session) ; lors de l'envoi d'un formulaire, un cookie de session et un jeton CSRF strictement nécessaires sont posés, inventoriés dans la politique de cookies. Le choix du bandeau reste dans le stockage local `besyp-cookies` (12 mois) comme aujourd'hui. |
| SRS-PRIV-09 | Données sensibles : si le texte libre peut contenir de telles informations, l'écran de lecture avertit, les journaux ne les reprennent jamais et l'accès est restreint aux rôles habilités. |

## 11. Formulaires et antispam

| ID | Exigence |
|---|---|
| SRS-FORM-01 | Un formulaire = un composant Livewire public + une **Form Request** partagée de règles (validation côté serveur indépendante du composant) + une Action d'enregistrement. |
| SRS-FORM-02 | Honeypot : champ leurre hors écran, non focalisable, sans libellé exploitable (nom aléatoire par session) ; s'il est rempli, la soumission est acceptée en apparence (message de succès générique) mais **non enregistrée**. |
| SRS-FORM-03 | Temporisation : horodatage signé posé à l'affichage ; une soumission en moins de 3 secondes est traitée comme robot (comme le honeypot). |
| SRS-FORM-04 | Limitation de débit : par empreinte d'IP et par empreinte d'e-mail ; ex. 5 soumissions par heure et par IP tous formulaires confondus, 3 par jour par e-mail et par formulaire ; réponse 429 conviviale avec message de repli (téléphone, WhatsApp). |
| SRS-FORM-05 | Aucun captcha tiers. Option de repli si l'abus devient réel : défi de preuve de travail local (Cloudflare Turnstile **écarté** par le client le 2026-12-07, D-02) ; client (hors v1). |
| SRS-FORM-06 | Validation : tailles maximales (message 5000 caractères, champs courts 120), listes fermées pour montant, mode de paiement et centres d'intérêt (Enums), e-mail `rfc,dns` non bloquant en cas d'indisponibilité DNS, téléphone normalisé, rejet des URL en nombre dans les messages (indice de spam). |
| SRS-FORM-07 | Réponse : accusé affiché sur la page (région `aria-live`), numéro de référence ; e-mail d'accusé de réception facultatif (paramètre) ; e-mail de notification interne aux destinataires configurés, **sans reprendre le contenu** du message (lien vers la fiche). |
| SRS-FORM-08 | Repli sans JavaScript : les formulaires sont des `<form method="post">` complets ; Livewire intercepte quand il est actif. |
| SRS-FORM-09 | Idempotence : un jeton de soumission unique empêche le doublon en cas de double clic ou de rechargement. |
| SRS-FORM-10 | Le formulaire de don **n'enregistre aucune donnée de paiement** ; le montant est une intention. |
| SRS-FORM-11 | Newsletter : double opt-in (e-mail de confirmation avec lien signé, expiration 48 h) ; désinscription en un clic sans connexion ; un inscrit non confirmé est purgé après 7 jours. |
| SRS-FORM-12 | Les textes d'avis sous formulaires (aujourd'hui « Ce formulaire n'enregistre rien… ») sont **remplacés** par une mention conforme (finalité, durée, lien vers la politique), validée par le client (BR-018). |

## 12. Médias

| ID | Exigence |
|---|---|
| SRS-MED-01 | Import initial : les 110 fichiers de `besyp-refonte/assets/img` sont enregistrés tels quels (variantes déjà générées) ; la table `media` mémorise le nom de base et les largeurs disponibles ; le rendu `srcset` est identique à l'existant. |
| SRS-MED-02 | Envoi d'un nouveau visuel : formats JPEG, PNG, WebP ; 8 Mo maximum ; génération en file de variantes WebP (360, 640, 1080 ou 1200, 1440 pour les héros) et d'une image sociale 1200×630 ; nom généré ; métadonnées EXIF supprimées (confidentialité). |
| SRS-MED-03 | `alt` et `title` obligatoires avant utilisation publique ; `caption`, `credit`, note de licence facultatifs ; statut de licence (`vérifiée`, `à vérifier`, `droits réservés`) visible et filtrable. |
| SRS-MED-04 | Les documents (PDF d'organigramme) sont stockés sur le disque public si publics, privé sinon, avec taille et type vérifiés. |
| SRS-MED-05 | Suppression d'un média utilisé : refusée avec liste des usages ; remplacement possible en conservant l'identifiant. |
| SRS-MED-06 | Dimensions `width`/`height` toujours renseignées pour éviter le décalage de mise en page (CLS). |

## 13. Cache, files d'attente, tâches planifiées, e-mails

| ID | Exigence |
|---|---|
| SRS-CACHE-01 | Lecture publique : `ContentReader` met en cache par page (clé versionnée `content:v{n}:{key}`) ; toute sauvegarde admin publie un événement `ContentChanged` qui incrémente `content_version`. |
| SRS-CACHE-02 | Cache HTTP : réponses publiques `Cache-Control: public, max-age=60, stale-while-revalidate=300` avec `ETag` ; pages avec formulaire exclues du cache partagé si un jeton personnalisé est requis (jeton CSRF injecté côté client par Livewire). |
| SRS-CACHE-03 | Assets Vite avec empreinte, `Cache-Control: public, max-age=31536000, immutable` (règle serveur) ; images 1 an ; HTML 10 minutes comme dans l'`.htaccess` actuel au plus. |
| SRS-CACHE-04 | Compression Brotli/gzip activée côté serveur (vérifier ; sinon middleware gzip). |
| SRS-QUEUE-01 | `QUEUE_CONNECTION=database` ; cron cPanel toutes les minutes : `php artisan schedule:run` ; `queue:work --stop-when-empty --max-time=50` lancé par le planificateur. |
| SRS-SCHED-01 | Tâches : `besyp:purge-expired` (quotidien, nuit), `besyp:prune-logs` (quotidien), `queue:prune-failed`, `activitylog:clean` (rétention 12 mois du journal technique, plus longue pour le journal de sécurité : à décider), `besyp:purge-unconfirmed-newsletter` (quotidien), sauvegarde base (quotidien), rappel d'échéance des demandes de droits (quotidien). |
| SRS-MAIL-01 | E-mails transactionnels (Mailable en file) : confirmation de newsletter, accusé de réception (option), notification interne, invitation d'un utilisateur, réinitialisation, alerte de nouvelle connexion. Gabarit unique aux couleurs du site (nuit, bande spectre, carte blanche, bouton) en HTML + texte brut. |
| SRS-MAIL-02 | Expéditeur et adresses de réponse en paramètres ; SPF/DKIM/DMARC configurés (PLAN_IMPLEMENTATION phase 12). |

## 14. Journalisation et observabilité

| ID | Exigence |
|---|---|
| SRS-LOG-01 | Journal d'activité (spatie) : modèles de contenu et de configuration journalisés avec champs modifiés (avant/après). Pour les modèles de données personnelles, seules les **clés** des champs modifiés et le statut sont journalisés, jamais les valeurs. |
| SRS-LOG-02 | Journaux applicatifs : canal `daily`, 14 jours, niveau `warning` en production, aucun corps de requête, aucune donnée personnelle ; contexte = identifiant de requête. |
| SRS-LOG-03 | Page « Santé » dans le tableau de bord : version applicative, état de la file, tâches échouées, dernière exécution du planificateur, espace disque, expiration du certificat (si lisible), dernière sauvegarde. |
| SRS-LOG-04 | Route `/up` (santé Laravel) accessible, sans détail. |
| SRS-LOG-05 | Alerte e-mail aux super-administrateurs sur exception 500 répétée (limitée à 1 par heure et par type). |

## 15. Environnements, déploiement, sauvegardes

| Environnement | Usage | Particularités |
|---|---|---|
| local | développement | `.env` local, base de développement, `APP_DEBUG=true` |
| ci | tests | base MySQL 8 éphémère, `APP_ENV=testing` |
| recette | démonstration au client | données seedées, `robots` en `Disallow`, accès protégé |
| production | public | `APP_DEBUG=false`, HTTPS, caches optimisés |

| ID | Exigence |
|---|---|
| SRS-DEP-01 | Racine web du domaine = `public/` ; si l'hébergeur impose `public_html`, le contenu de `public/` y est placé et le reste du projet hors de la racine web. |
| SRS-DEP-02 | Déploiement scripté et réversible : `composer install --no-dev -o`, `npm ci && npm run build` (en CI, artefact envoyé), `php artisan migrate --force`, `config:cache`, `route:cache`, `view:cache`, `event:cache`, `storage:link`. Mode maintenance pendant la migration. |
| SRS-DEP-03 | Tests de fumée après déploiement (accueil 200, `/admin` redirige, sitemap valide, en-têtes présents). |
| SRS-DEP-04 | Sauvegarde quotidienne chiffrée de la base et des médias, conservée hors du serveur, rotation 30 jours ; restauration testée à chaque jalon. |
| SRS-DEP-05 | Retour arrière : conservation de la version N-1 des fichiers et d'une sauvegarde d'avant migration ; migrations réversibles sauf mention. |
| SRS-DEP-06 | Connexion MySQL avec tentatives de reprise (limite d'utilisateur de l'hébergeur déjà rencontrée sur les projets Ganho) ; peu de requêtes par page grâce au cache (budget : ≤ 15 requêtes SQL pour une page publique non cachée, 0 si cachée). |
| SRS-DEP-07 | Variables d'environnement documentées dans `.env.example` sans valeur secrète. |

## 16. Décisions d'architecture (ADR)

| ID | Décision | Statut | Conséquences |
|---|---|---|---|
| ADR-01 | Pages publiques en Blade côté serveur + îlots Livewire, pas de pages Livewire pleines | Proposée | SEO et performance maximaux ; cache simple ; `wire:navigate` fonctionne quand même |
| ADR-02 | Livewire 4.4 (installé) retenu à la place de Livewire 3 ; toute fonction citée dans ces documents (`@persist`, `#[Locked]`, `lazy`, `wire:navigate.hover`, événements navigateur, option CSP d'Alpine) est à vérifier dans la documentation et le code de la version installée avant usage, et l'écart consigné | À confirmer phase 0 | Évite d'appliquer des comportements propres à Livewire 3 |
| ADR-03 | CSS public repris tel quel, non réécrit en Tailwind | Proposée | Parité garantie ; dette (deux familles de feuilles) assumée et documentée |
| ADR-04 | Contenu de page structuré en **sections typées** (`type` + `data` JSON validé par schéma) plutôt que HTML libre | Proposée | Éditeur ne peut pas casser le design ; parité par composants ; HTML riche limité aux champs de texte longs, assaini |
| ADR-05 | Entités propres pour les contenus répétés (événements, FAQ, équipe, partenaires, témoignages, chiffres) | Proposée | Réutilisation entre pages, ex. FAQ de l'accueil ; requêtes simples |
| ADR-06 | Médiathèque maison plutôt que spatie/medialibrary | Proposée | Import des variantes existantes sans régénération ; moins de dépendances |
| ADR-07 | Chiffrement applicatif des champs personnels + empreinte HMAC | Proposée | Recherche exacte seulement sur e-mail ; pas de recherche plein texte sur ces champs |
| ADR-08 | File d'attente et cache en base/fichier, cron pour tout | Proposée | Compatible mutualisé ; latence de quelques secondes sur les envois |
| ADR-09 | Un composant d'interface par module d'administration (liste, formulaire, détail) + trait de table | Proposée | Cohérence, tests |
| ADR-10 | Administration sous `/admin`, noindex, 2FA obligatoire | Proposée | |
| ADR-11 | URLs publiques sans `.html`, 301 depuis les anciennes | Proposée | Écart accepté avec le statique (adresse, pas rendu) |
| ADR-12 | Pas de statistiques d'audience tierces ; mesure éventuelle auto-hébergée et agrégée | Proposée | Cohérent avec la politique de cookies validée |

## 17. Exigences techniques tracées

Les exigences portent leurs identifiants dans les sections ci-dessus (SRS-ARC, SRS-LW, SRS-FE, SRS-SEO, SRS-SEC, SRS-PRIV, SRS-FORM, SRS-MED, SRS-CACHE, SRS-QUEUE, SRS-SCHED, SRS-MAIL, SRS-LOG, SRS-DEP).

| Exigence métier | Réalisée par |
|---|---|
| BR-001 | SRS-FE-01 à FE-08, SRS-LW-03 |
| BR-002 | BASE_DE_DONNEES §7 (seeders), SRS-MED-01 |
| BR-004, BR-005 | SRS-FORM-01 à FORM-12 |
| BR-006, BR-018, BR-020 | SRS-PRIV-01 à PRIV-08 |
| BR-012, BR-013 | SRS-SEC-01 à SEC-29, SRS-LOG-01 |
| BR-014, BR-017 | SRS-SEO-01 à SEO-20 |
| BR-015 | SRS-LW-01, SRS-CACHE-*, NFRS-PERF |
| BR-019 | SRS-MED-*, SRS-SEO-14 |
| BR-022, BR-023 | SRS-DEP-* |

## 18. Risques techniques

| ID | Risque | Parade |
|---|---|---|
| RT-01 | Différences de comportement entre Livewire 3 (souvent documenté) et Livewire 4 (installé) | ADR-02 : vérification fonction par fonction en phase 0 |
| RT-02 | CSP stricte vs évaluation d'expressions Alpine | Construction CSP d'Alpine si disponible ; sinon dérogation limitée et documentée ; tests de console JS |
| RT-03 | `wire:navigate` et scripts inline : comportements non rejoués | Tout en composants Alpine (SRS-LW-03) ; test de navigation sur chaque page |
| RT-04 | Poids de Livewire+Alpine face à un budget JS serré | Budget JS public ≤ 90 Ko gzip total ; pas d'autre bibliothèque ; chargement différé de SweetAlert2 hors pages publiques |
| RT-05 | Deux familles de CSS : conflits dans une même page | Gabarit par famille ; pas de mélange ; test de parité |
| RT-06 | Hébergement sans Imagick/intl, ou limites de mémoire | Vérification Q-10 en phase 0 ; GD par défaut ; variantes générées en file |
| RT-07 | Extraction depuis HTML générés : fragilité | Commande d'extraction testée, sorties JSON versionnées et relues, mode `--check` en CI |
| RT-08 | Sessions et cache de page incompatibles | Pages publiques sans session ; jeton CSRF fourni par Livewire à l'usage |

## 19. Décisions du client du 2026-12-07 (voir DECISIONS.md)
- **Espace membre connecté (D-05)** : nouveau contexte « Membre » (profil, cotisation/adhésion, historique de dons et reçus, préférences et consentements, portabilité/suppression), rôle `membre`, routes `/espace-membre/*` (noms `member.*`), `SessionPolicy:member` (verrouillage 15 min, expiration 60 min), inscription membre en 3 étapes sur le site public. Réalisé après la phase 0 ; le socle (rôles, garde `admin.only`, `users` communs, connexion commune `/connexion`) le prévoit déjà.
- **Dons (D-06)** : devise XOF ; interface `DonationGateway` avec adaptateurs `RecordOnlyGateway` (par défaut, toujours actif), `KkiapayGateway`, `FedapayGateway`, `PaypalGateway` ; e-mails donateur + administrateur ; page d'administration « Fonds de donation » (suivi, statuts, rapprochement, exports) ; coordonnées de paiement non publiées ; proposition d'attestation : PROPOSITION_RECU_DON.md.
- **Conservation illimitée (D-08)** ; **mesure d'audience (D-04)** ; **sessions (D-09)** ; **Actualités = articles (D-11)** ; **chiffres éditables (D-10)** ; **cPanel (D-12)** : voir DECISIONS.md et DEPLOIEMENT_CPANEL.md.
- Site public **sans session** (ADR-04) ; CSP sans `unsafe-inline` ni `unsafe-eval` (ADR-06).
