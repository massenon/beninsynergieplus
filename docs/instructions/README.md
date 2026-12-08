# Instructions de conception — besyp-laravel

Conversion du site statique BESYP (`besyp-refonte`, généré par `build.py`, pages importées de `besyp-site`) en application **Laravel 13 (PHP 8.3) + Livewire 4 (4.4 installé) + Alpine.js + Tailwind 4 (Vite)**, avec un tableau de bord d'administration complet. Ces documents sont des **instructions d'exécution** : chaque règle est numérotée, vérifiable et traçable.

## Ordre de lecture

| # | Document | Sert à |
|---|---|---|
| 1 | [ARCHITECTURE_DES_PROCESSUS_METIER_DE_CHAQUE_PAGE](ARCHITECTURE_DES_PROCESSUS_METIER_DE_CHAQUE_PAGE.md) | Processus, règles, états, composant cible de chaque page et écran |
| 2 | [CARTOGRAPHIE_DES_MODULES](CARTOGRAPHIE_DES_MODULES.md) | Découpage en modules, dossiers, dépendances |
| 3 | [ROLES_ET_PERMISSIONS](ROLES_ET_PERMISSIONS.md) | 5 rôles, matrice permissions |
| 4 | [UI_UX_DESIGN_SYSTEM](UI_UX_DESIGN_SYSTEM.md) | Tokens réels, composants publics et admin |
| 5 | [THREESTEP_INSCRIPTION_LOGIN_DECONNEXION_VERROUILLAGE_SESSION_USER_INSTRUCTION](THREESTEP_INSCRIPTION_LOGIN_DECONNEXION_VERROUILLAGE_SESSION_USER_INSTRUCTION.md) | Adhésion en 3 étapes, connexion admin, 2FA, session, verrouillage |
| 6 | [SECURITE_LOGIN](SECURITE_LOGIN.md) | Durcissement de l'authentification et leçons de besypo |
| 7 | [NOTIFICATIONS_SYSTEMS_INSTRUCTION](NOTIFICATIONS_SYSTEMS_INSTRUCTION.md) | Notifications admin et e-mails transactionnels |
| 8 | [TOAST_INSTRUCTION](TOAST_INSTRUCTION.md) | Toasts SweetAlert2 |
| 9 | [LAYOUT_INSTRUCTION](LAYOUT_INSTRUCTION.md) | Gabarits public, auth, admin, `wire:navigate` |
| 10 | [PAGES_KPIS_UX_INSTRUCTIONS](PAGES_KPIS_UX_INSTRUCTIONS.md) | KPIs et UX de chaque écran admin |
| 11 | [SANITY_CHECK_COMPLET](SANITY_CHECK_COMPLET.md) | Commandes de vérification |
| 12 | [STRICT_RESPECT_PAGE_STRUCTURE_INSTRUCTION](STRICT_RESPECT_PAGE_STRUCTURE_INSTRUCTION.md) | Structure obligatoire des pages |
| 13 | [PERFORMANCE_LOAD_FAST](PERFORMANCE_LOAD_FAST.md) | Budgets et techniques de performance |
| 14 | [RESPONSIVE_BEHAVIOR_INSTRUCTION](RESPONSIVE_BEHAVIOR_INSTRUCTION.md) | 1440 / 1024 / 768 / 390 |
| 15 | [MODAL_FORMULAIRE_CRUD_INSTRUCTION](MODAL_FORMULAIRE_CRUD_INSTRUCTION.md) | Modales, offcanvas et formulaires CRUD |
| 16 | [MODAL_DELETE_POPUP_WARNING](MODAL_DELETE_POPUP_WARNING.md) | Suppression et avertissements |
| 17 | [AUDIT_DE_CONCEPTION_ET_DE_STRUCTURE](AUDIT_DE_CONCEPTION_ET_DE_STRUCTURE.md) | Seuils mesurables de recette |
| 18 | [GLOSSAIRE](GLOSSAIRE.md) | Termes |

## Documents voisins (dossier `docs/`, rédigés par un autre agent, non recopiés ici)
`BRS`, `PRD`, `SRS`, `FRS`, `NFRS`, `BASE_DE_DONNEES`, `PLAN_IMPLEMENTATION`, `PLAN_DE_TESTS`, `STANDARDS_DEVELOPPEMENT`. En cas de contradiction : le BRS/PRD l'emporte sur le fond métier ; ces instructions l'emportent sur l'interface, la sécurité et la structure des pages. Toute divergence est consignée dans `AUDIT_DE_CONCEPTION_ET_DE_STRUCTURE.md` §7.

## Décisions fondatrices (client)
1. Fidélité visuelle STRICTE du site public à `besyp-refonte` (mêmes sections, même ordre, mêmes textes, mêmes jetons).
2. Tableau de bord complet, même design system.
3. Livewire 4 + `wire:navigate`, Alpine, Tailwind + tokens existants, SweetAlert2, tables réactives Livewire, Fortify + 2FA, spatie/permission, spatie/activitylog.
4. Zone admin `noindex` ; site public SEO parfait ; WCAG 2.2 AA ; Lighthouse > 90 ; chargement < 2 s ; `alt` ET `title` sur chaque image ; H1 à H4 stricts ; 4 points de contrôle responsive.

## Constats de départ à connaître
- Versions installées : **Laravel 13.45, PHP ^8.3, Livewire 4.4** (pas Livewire 3). Les API citées (`wire:navigate`, `@persist`, `#[Url]`, `#[Locked]`, `#[Layout]`, `dispatch`, Form Objects, `wire:poll`) existent en 3 et en 4 ; avant d'utiliser une autre API, la vérifier dans `vendor/livewire/livewire` ou la documentation de la v4.
- Le projet `besyp-laravel` est en **Laravel 13 / PHP 8.3 / Tailwind 4 / Vite 8** : les jetons vont dans un bloc `@theme` CSS, il n'y a pas de `tailwind.config.js` (celui de `besyp-site` n'est qu'une source de valeurs).
- `besyp-refonte/README.md` cite `actualites.html` ; ce fichier n'existe pas dans le dossier. La page Actualités est donc spécifiée d'après la section « Actualités » de l'accueil et la liste des 14 affiches (voir questions ouvertes du document 1).
- Les formulaires du site statique n'ont aucun serveur (ouverture d'un e-mail `mailto:`) : ils deviennent de vrais formulaires Livewire avec stockage en base.
- Aucun secret ni donnée personnelle réelle n'apparaît dans ces documents ; les exemples utilisent `exemple.invalid` et des noms fictifs.
