# STANDARDS_DEVELOPPEMENT

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026
Règles obligatoires pour tout le code du dépôt. Elles sont vérifiées par la CI chaque fois que c'est possible. Références : [SRS](SRS.md), [NFRS](NFRS.md), [PLAN_DE_TESTS](PLAN_DE_TESTS.md) ; instructions : `docs/instructions/` (UI_UX_DESIGN_SYSTEM, LAYOUT_INSTRUCTION, TOAST_INSTRUCTION, SECURITE_LOGIN, ROLES_ET_PERMISSIONS).

## Sommaire

1. [Principes](#1-principes)
2. [PHP et Laravel](#2-php-et-laravel)
3. [Architecture et organisation](#3-architecture-et-organisation)
4. [Base de données et Eloquent](#4-base-de-données-et-eloquent)
5. [Livewire et Alpine](#5-livewire-et-alpine)
6. [Blade, CSS et JavaScript](#6-blade-css-et-javascript)
7. [Sécurité](#7-sécurité)
8. [Données personnelles](#8-données-personnelles)
9. [Accessibilité](#9-accessibilité)
10. [SEO et contenu](#10-seo-et-contenu)
11. [Tests](#11-tests)
12. [Git, revue et intégration continue](#12-git-revue-et-intégration-continue)
13. [Dépendances](#13-dépendances)
14. [Journalisation et erreurs](#14-journalisation-et-erreurs)
15. [Documentation et nommage de la langue](#15-documentation-et-nommage-de-la-langue)
16. [Interdits](#16-interdits)
17. [Liste de contrôle de revue](#17-liste-de-contrôle-de-revue)

---

## 1. Principes

1. **Lisible avant astucieux** ; **simple avant générique** ; pas d'abstraction sans deux usages réels.
2. **Sécurisé par défaut** : refuser par défaut, autoriser explicitement.
3. **Parité** : le rendu public est un contrat (voir PLAN_DE_TESTS TP-PAR) ; on ne « nettoie » pas le CSS ou le balisage hérité sans accord.
4. **Moins de données** : ne collecter, journaliser, afficher que le nécessaire.
5. **Tout est testable** : si ce n'est pas testable, la conception est à revoir.
6. **Vérifier avant d'utiliser** : toute API de bibliothèque est lue dans la **version installée** (Livewire 4.4, Fortify, spatie) ; ne pas appliquer des exemples d'une autre version majeure sans contrôle.

## 2. PHP et Laravel

| Règle | Détail |
|---|---|
| Version | PHP 8.3 ; `declare(strict_types=1);` dans tous les fichiers PHP applicatifs |
| Style | PSR-12 via **Laravel Pint** (préréglage `laravel`), exécuté en CI (échec si écart) |
| Analyse statique | Larastan niveau ≥ 6 (viser 8) ; aucune erreur ; base de référence interdite pour du nouveau code |
| Types | Types de paramètres et de retour partout ; propriétés typées ; `readonly` pour les DTO ; Enums pour les valeurs fermées ; pas de `mixed` sans commentaire |
| Classes | `final` par défaut (Actions, Services, Requests, DTO) ; héritage seulement quand justifié |
| Injection | Injection par constructeur ; pas de facade dans le domaine ; helpers globaux limités à `route()`, `config()`, `__()`, `now()` |
| Configuration | `config()` dans le code ; `env()` **uniquement** dans les fichiers `config/` ; valeurs métier dans `config/besyp.php` |
| Fuseau et langue | Base en UTC, affichage `Africa/Porto-Novo`, `app.locale = fr` |
| Retours | Pas d'`exit`/`die` ; exceptions typées pour les erreurs métier (`DomainException` spécialisées) ; pas de `catch` vide |
| Nombres et dates | `Carbon`/`CarbonImmutable` ; jamais de calcul de date à la main ; montants en `decimal`/entiers, jamais en flottants |
| Chaînes | Messages visibles dans `lang/fr/*.php` ; jamais de texte d'interface en dur dans les classes |

## 3. Architecture et organisation

Voir SRS §3 et §4.

- **Une Action = un cas d'usage** : `app/Actions/<Contexte>/<VerbeObjet>.php`, méthode `handle()`, transaction explicite si plusieurs écritures, événements émis après validation de la transaction (`afterCommit`).
- **Contrôleurs et composants Livewire minces** : valider, autoriser, appeler une Action, répondre. Pas de requête SQL, pas de logique de règle métier.
- **Form Requests** pour toute validation d'entrée HTTP ; règles de formulaire partagées entre un composant Livewire et une Request via une classe de règles.
- **Policies** pour toute autorisation de modèle ; `Gate::authorize` ou `$this->authorize` dans **chaque** action publique d'un composant.
- **Pas de Repository générique** ; une requête complexe = scope Eloquent ou classe `Query` nommée.
- **DTO** `readonly` pour les données qui traversent les couches (ex. `SeoData`, `FormSubmission`).
- **Événements** pour les effets de bord découplés (`ContentChanged`, `ApplicationSubmitted`) ; les listeners lourds sont en file.
- **Tests d'architecture** (Pest `arch()`) : contrôleurs sans `DB::`, Actions sans `Request`, modèles sans appels HTTP, aucun `dd`, `dump`, `var_dump`, `ray`.
- Un fichier = une classe ; < 300 lignes pour une classe, < 400 pour un composant Livewire ; une méthode < 40 lignes.

## 4. Base de données et Eloquent

| Règle | Détail |
|---|---|
| Migrations | Une migration par changement ; jamais d'édition d'une migration déjà appliquée hors local ; `down()` fonctionnel ; pas de données de contenu dans les migrations |
| Contraintes | Clés étrangères avec action explicite ; index sur toute colonne filtrée ou triée ; `CHECK` pour les statuts fermés |
| Requêtes | Eloquent/Query Builder paramétrés ; `whereRaw`/`DB::raw` interdits avec entrée utilisateur ; `with()` pour éviter les N+1 ; `Model::preventLazyLoading(! app()->isProduction())` activé ; `select` des colonnes utiles pour les listes |
| Mass assignment | `$fillable` explicite ; jamais `$guarded = []` ; jamais `$request->all()` pour remplir un modèle (utiliser `validated()`) |
| Casts | `encrypted` pour les champs personnels ; Enums pour les statuts ; `array`/`json` validés |
| Suppression | `SoftDeletes` pour contenu et fiches ; suppression définitive uniquement par la purge ou la corbeille avec confirmation |
| Transactions | Toute écriture sur plusieurs tables est dans `DB::transaction` |
| Données personnelles | Champs chiffrés via le trait `HasPersonalData` ; recherche par `*_hash` ; jamais de `LIKE` sur un champ chiffré |
| Seeders | Idempotents (`source_key`), non destructifs, sans donnée personnelle, sans secret ; voir BASE_DE_DONNEES §7 |
| Factories | Une factory par modèle, données factices `@example.invalid` |
| Nommage | Tables au pluriel `snake_case`, colonnes en anglais, `*_id` pour les clés, `*_at` horodatages, `is_*`/`has_*` booléens |

## 5. Livewire et Alpine

| Règle | Détail |
|---|---|
| Version | Livewire 4.4 : vérifier chaque attribut/événement/directive dans la documentation et le code de la version installée |
| Composants | Un composant par écran ou par îlot ; sous-composants pour les parties répétées ; tables via le trait `WithDataTable` |
| Propriétés | Types stricts ; **propriétés publiques verrouillées** (`#[Locked]`) pour tout identifiant, rôle, état de sécurité ; pas de modèle Eloquent exposé en propriété publique modifiable pour les données personnelles (utiliser un identifiant verrouillé et recharger) |
| Autorisation | `$this->authorize()` dans **chaque** méthode publique appelable depuis le navigateur ; autorisation au `mount` insuffisante |
| Validation | Règles dans une classe de formulaire ou une Request partagée ; messages en français ; validation à la saisie (`blur`) et à l'envoi |
| Performance | Éviter les propriétés volumineuses ; `lazy` pour les blocs hors écran ; pas de requête dans `render()` sans cache si répétée ; `wire:model.live` seulement avec anti-rebond |
| Navigation | `wire:navigate` sur les liens internes (composant `<x-link>`) ; `@persist` pour en-tête, bandeau, toasts ; aucun script inline qui dépend de `DOMContentLoaded` |
| Alpine | Composants via `Alpine.data` dans `resources/js` ; pas de logique complexe dans les attributs ; pas de seconde instance d'Alpine ; accessibilité intégrée (rôles, `aria-*`, gestion du focus) |
| Événements navigateur | Noms préfixés `besyp:` ; contrat documenté dans TOAST_INSTRUCTION |
| Données sensibles | Jamais dans les propriétés publiques rendues côté client sans nécessité ; jamais dans l'URL |
| Tests | `Livewire::test` pour chaque composant : rendu, validation, autorisation (rôle autorisé/refusé), action principale |

## 6. Blade, CSS et JavaScript

### 6.1 Blade

- `{{ }}` (échappé) par défaut ; `{!! !!}` **interdit** sauf pour du HTML déjà assaini par l'assainisseur central ou du JSON-LD produit par `SeoBuilder` avec `JSON_HEX_TAG`.
- Composants anonymes pour le balisage répété ; un composant par type de section ; pas de logique métier dans les vues.
- Le balisage et les classes des composants publics **reproduisent** ceux de `besyp-refonte` ; toute modification passe par la liste d'écarts (FRS §1.3).
- Pas de style inline (CSP) ; pas de script inline sans nonce.
- Les textes de contenu viennent des données, les libellés d'interface de `lang/fr`.

### 6.2 CSS

- **Public** : feuilles de `besyp-refonte` reprises telles quelles, une par famille de gabarit ; **ne pas renommer ni réécrire** les sélecteurs ; tokens en variables CSS d'origine ; nouveaux composants = nouvelles classes préfixées `bx-` dans une feuille dédiée, en utilisant les tokens.
- **Administration** : Tailwind CSS 4, tokens du design system (UI_UX_DESIGN_SYSTEM) ; pas de valeurs de couleur en dur hors tokens ; états `hover`, `focus-visible`, `disabled`, `aria-invalid` toujours stylés ; `prefers-reduced-motion` respecté.
- Cibles tactiles ≥ 44 px ; focus visible ≥ 2 px contrasté ; pas de `outline: none` sans remplacement.
- Pas de `!important` hors correctif commenté.

### 6.3 JavaScript

- JavaScript minimal : Alpine, SweetAlert2 (administration seulement), code maison dans `resources/js` ; aucune bibliothèque additionnelle sans ADR ; pas de jQuery.
- ES modules, pas de variable globale, pas de `eval`, pas de `innerHTML` avec donnée non assainie.
- Amélioration progressive : tout parcours public fonctionne sans JavaScript.
- Budget : voir NFR-PERF-07 ; mesure en CI.

## 7. Sécurité

Voir SRS §9, NFRS §5 et SECURITE_LOGIN. Règles de code :

1. Aucune route d'écriture sans `auth` + permission ; **pas de suppression ni d'écriture par `GET`** ; `Route::resource` limité aux actions utilisées.
2. Route model binding **scopé** ; jamais d'identifiant séquentiel dans une URL publique ; références opaques pour les fiches de relation.
3. Toute requête SQL paramétrée ; aucune concaténation d'entrée.
4. Toute sortie échappée ; HTML riche uniquement après assainissement à l'enregistrement et au rendu.
5. Téléversements : validation par contenu (`mimetypes`, `image`, `dimensions`, `max`), nom généré, ré-encodage, disque adapté ; aucun envoi côté public ; SVG refusé.
6. Secrets uniquement dans l'environnement ; jamais dans le dépôt, les journaux, les messages d'erreur ; `.env.example` sans valeur sensible.
7. Messages d'erreur d'authentification génériques ; pas d'énumération de comptes ou d'adresses ; limitation de débit sur connexion, mot de passe oublié, formulaires, exports.
8. Actions sensibles (rôles, suppression d'utilisateur, publication légale, export, purge) : `password.confirm`.
9. Redirections : jamais vers une URL fournie par l'utilisateur sans liste blanche.
10. Pas de récupération d'URL fournie par l'utilisateur (SSRF).
11. Mots de passe : Argon2id/bcrypt via `Hash`, politique `Password::min(12)->uncompromised()`.
12. Contrôle systématique des fichiers dans `public/` avant déploiement.
13. `APP_DEBUG=false` hors local ; aucune pile exposée.

## 8. Données personnelles

1. Minimisation : ne demander que les champs prévus (FRS §13) ; tout nouveau champ personnel exige une justification (finalité, durée) dans le registre.
2. Champs personnels : cast `encrypted` + `*_hash` ; jamais en clair en base, journaux, e-mails, URL, messages d'erreur, analytics.
3. Journal d'activité : pour un modèle de données personnelles, **clés modifiées seulement**, jamais les valeurs.
4. Chaque fiche : consentement lié à la version légale, `retention_until`, purge couverte par test.
5. IP : jamais en clair en base ; empreinte salée tronquée.
6. Lecture d'une fiche personnelle et export : journalisés.
7. Aucune donnée personnelle réelle dans le dépôt, les seeders, les tests, les captures, les tickets, les documents.
8. Aucun tiers : pas de CDN de polices, d'analytics, de captcha, de cartes intégrées.
9. Les données sensibles (orientation, identité, santé) ne sont jamais demandées ; les champs libres affichent un avertissement de lecture.

## 9. Accessibilité

Conforme WCAG 2.2 AA (NFRS §3). Règles de code :

- HTML sémantique d'abord (`button`, `a`, `nav`, `main`, `details`, `dialog`) ; ARIA seulement pour compléter.
- Chaque champ : `label` lié, `autocomplete`, erreur reliée (`aria-describedby`), `aria-invalid`.
- Un `h1` par page ; niveaux sans saut ; le niveau de titre est **calculé** par les composants de section.
- Images : `alt` pertinent et `title` ; décoratives `alt=""`.
- Composants interactifs (menu, dialogue, onglets, tables) : rôles, états, clavier, focus géré, Échap.
- Couleur jamais seule porteuse d'information ; contrastes conformes ; cibles ≥ 44 px.
- Mouvement : respecter `prefers-reduced-motion` ; pas de clignotement ; contrôle de pause pour tout contenu qui défile.
- Messages dynamiques dans une région `aria-live` ; toasts `role="status"`/`alert`.
- Test axe sur chaque nouvel écran (TP-A11Y).

## 10. SEO et contenu

- Aucune vue n'écrit `<title>`, `<meta>` ou JSON-LD : tout passe par `<x-seo>` / `SeoBuilder`.
- Tout contenu indexable : titre (30-60), description (70-160, unique), canonical, JSON-LD cohérent, présence au sitemap.
- Images : `alt` ET `title`, `width`/`height`, `srcset`, `loading="lazy"` sauf LCP.
- Liens internes : texte d'ancre descriptif, `wire:navigate`, pas de lien cassé ; liens externes `rel="noopener"`.
- Hiérarchie H1 à H4 stricte ; pas de titre pour la mise en forme.
- URL : minuscules, tirets, sans accent, sans extension ; toute modification d'URL crée une redirection.
- Typographie française : espaces insécables via le helper de rendu.

## 11. Tests

| Règle | Détail |
|---|---|
| Outil | Pest 4 sur PHPUnit 12 ; Playwright pour navigateur |
| Nommage | `it('<ID exigence> <comportement>')` ; un fichier de test par classe ou par fonctionnalité |
| Couverture | ≥ 80 % lignes sur Actions, Policies, Requests, Services ; 100 % des parcours critiques (auth, formulaires, publication, purge, export) |
| Base | MySQL 8 de test ; `RefreshDatabase` ; transactions ; factories ; pas de SQLite |
| Isolation | Aucun appel réseau ; `Mail::fake()`, `Queue::fake()`, `Storage::fake()` ; horloge figée avec `travelTo` |
| Données | Jamais de donnée personnelle réelle |
| Sécurité | Tout contrôle d'accès a un test positif et un test négatif par rôle |
| Non-régression | Tout défaut corrigé reçoit un test |
| Parité | Les tests TP-PAR tournent à chaque demande de fusion touchant vues, CSS, JS ou contenus |
| Stabilité | Pas de test instable toléré : corrigé ou supprimé sous 48 h |

## 12. Git, revue et intégration continue

- Branche principale protégée et toujours déployable en recette ; branches courtes `feature/<ID>-<résumé>`, `fix/…`, `chore/…`.
- Commits atomiques, message à l'impératif en français : `Ajoute le formulaire d'adhésion (FR-FORM-ADH)` ; référence à l'exigence.
- Demande de fusion : description, exigences couvertes, captures (admin), résultat des tests, impact base de données, impact sécurité/données ; au moins une revue par un pair ; la CI doit être verte.
- CI obligatoire : Pint, Larastan, Pest (+ architecture), build Vite, `composer audit`, `npm audit`, scan de secrets, `besyp:extract-static --check`, sous-ensemble Playwright (parité, console, a11y).
- Versionnement sémantique des livraisons ; journal des changements tenu à jour.
- Jamais de secret, de dump, de fichier `.env`, de donnée personnelle dans l'historique.
- Les dépôts GitHub distants (`massenon/beninsynergieplus`, `massenon/besypo`) sont traités en phase 13 ; aucune publication avant.

## 13. Dépendances

- Ajout d'un paquet = ADR court (nom, version, raison, alternatives, licence, maintenance) ; préférer le framework et les paquets déjà retenus.
- Versions verrouillées (`composer.lock`, `package-lock.json`) ; mises à jour de sécurité mensuelles, majeures planifiées.
- `composer audit` et `npm audit` bloquants (hautes et critiques).
- Paquets abandonnés ou sans mise à jour depuis plus de 12 mois : refusés sauf dérogation.
- Aucune dépendance de runtime vers un CDN.

## 14. Journalisation et erreurs

- Journal applicatif : niveau `warning` en production ; contexte (identifiant de requête, utilisateur) sans donnée personnelle ; jamais de corps de requête.
- Journal d'activité : uniquement via spatie/activitylog, selon SRS-LOG.
- Exceptions : métier = message clair à l'utilisateur ; technique = page d'erreur sobre + journal ; pas de `report()` de données personnelles.
- Pages d'erreur au design du site (403, 404, 419, 429, 500, 503) sans fuite technique.

## 15. Documentation et nommage de la langue

- Code, noms de classes, de colonnes, de routes internes et commentaires techniques en **anglais** ; textes visibles, URL publiques, messages et documents en **français**.
- URL publiques en français sans accent (`/devenir-membre`) ; noms de routes en anglais (`public.membership`).
- Commentaires : expliquer le **pourquoi**, pas le quoi ; pas de code commenté.
- Chaque décision structurante : ADR court dans `docs/` ; chaque exigence : identifiant dans le code de test.
- README à jour : installation, commandes, variables d'environnement (sans secret), déploiement, restauration.

## 16. Interdits

| Interdit | Raison |
|---|---|
| `{!! $variable !!}` hors cas assaini | XSS |
| `DB::raw`/`whereRaw` avec entrée utilisateur | injection SQL |
| `$guarded = []`, `$request->all()` vers un modèle | affectation de masse |
| Route d'écriture ou de suppression en `GET` ; route sans `auth` dans `/admin` | C1 (besypo) |
| Route d'inscription publique | C3 (besypo) |
| Identifiant séquentiel exposé publiquement | IDOR |
| Fichier sensible ou sauvegarde dans `public/` | C5 (besypo) |
| `APP_DEBUG=true` hors local | divulgation |
| `unsafe-inline` dans la CSP | XSS |
| Donnée personnelle dans journal, e-mail de notification, URL | confidentialité |
| Secret dans le dépôt ou un seeder | fuite |
| Captcha, analytics, police, carte ou script de tiers | vie privée, performance |
| `autocomplete="off"` sur mots de passe ; `user-scalable=no` | accessibilité |
| `outline: none` sans remplacement | accessibilité |
| Texte d'interface en dur dans une classe PHP | maintenabilité |
| `migrate:fresh`, seeders destructifs en production | perte de données |
| Éditer une migration déjà appliquée | dérive de schéma |
| Modifier `besyp-refonte`, `besyp-site` (sources de référence en lecture seule) | parité |
| Réécrire ou renommer le CSS hérité sans accord | parité |
| Test ignoré sans ticket, `dd`/`dump` en code livré | qualité |

## 17. Liste de contrôle de revue

- [ ] Exigence(s) couverte(s) identifiée(s) et testée(s)
- [ ] Pint et Larastan verts ; pas de code mort
- [ ] Logique dans une Action ; contrôleur/composant mince
- [ ] Validation par Form Request ; messages en français
- [ ] Policy + `authorize` dans chaque action ; test d'accès par rôle
- [ ] Aucun SQL brut avec entrée ; pas de N+1
- [ ] Sorties échappées ; HTML riche assaini
- [ ] Données personnelles chiffrées, non journalisées, consentement et rétention gérés
- [ ] Propriétés Livewire sensibles verrouillées
- [ ] Accessibilité : clavier, labels, focus, contrastes, axe vert
- [ ] SEO : `<x-seo>`, titres, alt + title, JSON-LD
- [ ] Parité : test vert ou écart consigné (FRS §1.3)
- [ ] Performance : budgets respectés
- [ ] Migration réversible ; seeder idempotent
- [ ] Documentation et exigences à jour
- [ ] Aucun secret, aucune donnée réelle
