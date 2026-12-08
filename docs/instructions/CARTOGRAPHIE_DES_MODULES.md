# Cartographie des modules

## 1. Principes
- CM-01 Application monolithique modulaire par **dossiers de domaine** (pas de paquet `nwidart/laravel-modules`) : `app/Domain/<Module>/{Models,Actions,Policies,Events,Notifications,Enums}` ; l'interface vit dans `app/Livewire/{Public,Admin,Auth}/<Module>/`.
- CM-02 Un module n'accède à un autre que par son `Action` ou son `Event` publics, jamais par ses modèles internes (sauf lecture via relation déclarée).
- CM-03 Chaque module déclare : permissions, routes, composants, tables, notifications, KPIs.
- CM-04 Les tables et colonnes sont définies dans `docs/BASE_DE_DONNEES.md` (autre agent) ; ce document donne seulement les noms de tables attendus.

## 2. Liste des modules

| Code | Module | Rôle | Tables | Public | Admin |
|---|---|---|---|---|---|
| M01 | Vitrine | Pages publiques, rendu SEO | `pages_seo` | A1-A3, A12, A13 | — |
| M02 | Adhésions | Demandes d'adhésion 3 étapes | `membership_applications`, `application_notes` | A4 | B6 |
| M03 | Membres | Fiches membres | `members` | — | B7 |
| M04 | Dons | Intentions et réceptions | `donations`, `donation_receipts` | A5 | B8 |
| M05 | Messages | Contact entrant, réponses | `contact_messages`, `message_replies` | A8 | B9 |
| M06 | Newsletter | Abonnements double opt-in | `newsletter_subscribers` | A9 | B10 |
| M07 | Événements | Agenda | `events` | A6 | B11 |
| M08 | Actualités | Articles, catégories | `articles`, `article_categories` | A7 | B12 |
| M09 | Contenus | Sections éditables de l'accueil | `slides`, `domains`, `stats`, `team_members`, `testimonials`, `faqs`, `support_blocks` | A1-A3 | B13 |
| M10 | Pages légales | Contenu juridique versionné | `legal_pages`, `legal_page_versions` | A10 | B14 |
| M11 | Médias | Fichiers, `alt`/`title` | `media` (spatie/laravel-medialibrary recommandé) | images | B15 |
| M12 | Consentement | Bannière, journal agrégé | `cookie_consents` | A11 | B19 (stats) |
| M13 | Authentification | Fortify, 2FA, verrouillage, sessions | `users`, `sessions`, `password_reset_tokens` | — | B1-B4, B20 |
| M14 | Accès | Rôles et permissions (spatie/permission) | `roles`, `permissions`, pivots | — | B16, B17 |
| M15 | Notifications | Base de données + e-mail | `notifications`, `failed_jobs`, `jobs` | — | B21 |
| M16 | Journal | spatie/activitylog | `activity_log` | — | B18 |
| M17 | Paramètres | Clés typées | `settings` | lecture | B19 |
| M18 | Tableau de bord | KPIs, accès rapides, recherche | (agrégats en cache) | — | B5, B22 |

## 3. Dépendances (sens = « utilise »)
```mermaid
flowchart LR
  M02-->M03
  M02-->M15
  M04-->M15
  M05-->M15
  M06-->M15
  M07-->M11
  M08-->M11
  M09-->M11
  M01-->M09
  M01-->M07
  M01-->M08
  M01-->M10
  M01-->M17
  M18-->M02 & M03 & M04 & M05 & M06 & M07 & M08
  M13-->M14
  M13-->M16
  M02 & M03 & M04 & M05 & M07 & M08 & M09 & M10 & M14 & M17-->M16
```
Règle CM-05 : aucune dépendance circulaire (vérifié par `deptrac` ou test d'architecture Pest `arch()`, SANITY_CHECK §4).

## 4. Arborescence cible
```
app/
  Actions/<Module>/CreateX.php        // 1 classe = 1 intention, méthode handle()
  Domain/<Module>/{Models,Enums,Policies,Events,Notifications}
  Livewire/
    Public/{MembershipWizard,DonationForm,ContactForm,NewsletterForm,EventList,ArticleList}.php
    Admin/<Module>/{Index,Form,Show}.php
    Auth/{Login,TwoFactorChallenge,ForgotPassword,ResetPassword,LockScreen}.php
    Forms/<Module>Form.php
    Concerns/{WithDataTable,WithBulkActions,WithModalForm,WithToasts}.php
  Http/Middleware/{LockAfterIdle,SecurityHeaders,SetNoindexAdmin}.php
  Support/{Toast,Settings,Sanitizer}.php
resources/
  views/{layouts,components/{ui,sections,admin},livewire,pages,emails,errors}/
  css/app.css (public) , css/admin.css
  js/{app.js,admin.js,alpine/*.js}
routes/{web.php,admin.php,auth.php}
```

## 5. Contrat de chaque module (modèle à remplir)
```
Module : M02 Adhésions
Permissions : applications.view|review|accept|reject|export|delete|override
Routes : GET /devenir-membre ; GET /administration/adhesions
Événements émis : ApplicationSubmitted, ApplicationConfirmed, ApplicationAccepted, ApplicationRejected
Notifications : NewApplicationAdmin (database+mail), ApplicationReceived (mail), WelcomeMember (mail)
KPIs : adhésions 30 j, en attente, taux d'acceptation, délai moyen de décision
Tests : feature (parcours 3 étapes, doublon, expiration), Livewire (validation par étape), policy
```
Chaque module complète ce bloc dans son README de dossier (`app/Domain/<Module>/README.md`).

## 6. Critères d'acceptation
- 18 modules présents, chacun avec bloc §5 rempli.
- Aucun modèle importé hors de son module (hors relations) : test d'architecture vert.
- Chaque route admin est couverte par une permission déclarée dans ROLES_ET_PERMISSIONS.

## 7. Module ajouté le 2026-12-07 : M19 Espace membre (D-05)
```
Module : M19 Espace membre
Permissions : member_area.access, member_area.profile (rôle `membre`, distinct des rôles d'administration)
Routes : GET /espace-membre, /espace-membre/profil, /espace-membre/cotisation, /espace-membre/dons, /espace-membre/preferences, /espace-membre/donnees ; inscription publique en 3 étapes : /devenir-membre
Événements émis : MemberRegistered, ConsentChanged, DataExportRequested, DataErasureRequested
Notifications : WelcomeMember (mail), DataExportReady (mail signé)
KPIs : membres actifs, cotisations à jour, demandes d'export/suppression ouvertes
Tests : parcours d'inscription 3 étapes, isolation des données (un membre ne voit que les siennes), session 15/60 min, 403 sur /administration
```
Modules complétés : **M-Dons** (passerelles et fonds de donation, D-06), **M-Actualités** (articles, D-11), **M-Réglages** (chiffres officiels éditables, D-10). Le total passe à 19 modules.
