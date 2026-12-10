# PLAN_IMPLEMENTATION : plan de A à Z

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026
Références : [BRS](BRS.md), [PRD](PRD.md), [SRS](SRS.md), [FRS](FRS.md), [NFRS](NFRS.md), [BASE_DE_DONNEES](BASE_DE_DONNEES.md), [PLAN_DE_TESTS](PLAN_DE_TESTS.md), [STANDARDS_DEVELOPPEMENT](STANDARDS_DEVELOPPEMENT.md).

## Sommaire

1. [Principes d'exécution](#1-principes-dexécution)
2. [Vue d'ensemble des phases](#2-vue-densemble-des-phases)
3. [Phase 0 : Socle](#phase-0--socle-et-environnement)
4. [Phase 1 : Authentification d'administration](#phase-1--authentification-dadministration)
5. [Phase 2 : Modèles et migrations](#phase-2--modèles-et-migrations)
6. [Phase 3 : Import des contenus](#phase-3--import-des-contenus)
7. [Phase 4 : Site public à l'identique](#phase-4--site-public-à-lidentique)
8. [Phase 5 : SEO](#phase-5--seo)
9. [Phase 6 : Formulaires publics](#phase-6--formulaires-publics)
10. [Phase 7 : Tableau de bord, socle et modules de contenu](#phase-7--tableau-de-bord-socle-et-modules-de-contenu)
11. [Phase 8 : Tableau de bord, modules de relation et conformité](#phase-8--tableau-de-bord-modules-de-relation-et-conformité)
12. [Phase 9 : Performance](#phase-9--performance)
13. [Phase 10 : Accessibilité](#phase-10--accessibilité)
14. [Phase 11 : Recette](#phase-11--recette)
15. [Phase 12 : Durcissement et mise en production](#phase-12--durcissement-et-mise-en-production)
16. [Phase 13 : Dépôts GitHub (à la fin)](#phase-13--dépôts-github-à-la-fin)
17. [Definition of Done](#17-definition-of-done)
18. [Risques et parades](#18-risques-et-parades)
19. [Dépendances client et calendrier indicatif](#19-dépendances-client-et-calendrier-indicatif)
20. [Table de correspondance phases / exigences](#20-table-de-correspondance-phases--exigences)

---

## 1. Principes d'exécution

1. **Parité d'abord, fonctionnalités ensuite** : le rendu public est verrouillé par des tests automatiques dès la phase 4 ; toute évolution ultérieure ne doit pas les casser.
2. **Tranches verticales testées** : chaque phase se termine par un livrable démontrable et des tests verts.
3. **Sécurité et données personnelles dès le début** : chiffrement, Policies, journal, 2FA ne sont pas des « ajouts de fin de projet ».
4. **Ne pas installer de paquet sans le consigner** : chaque dépendance ajoutée est notée dans un ADR court (nom, version, raison).
5. **Vérifier avant d'utiliser** : les API de Livewire 4 (installé), Fortify, spatie sont lues dans la version installée avant usage (ADR-02).
6. **Une branche courte par fonctionnalité, intégration continue obligatoire** ; la branche principale est toujours déployable en recette.
7. **Les dépôts GitHub sont traités en phase 13** : rien n'est à préparer avant (décision du client).
8. **Jamais de `migrate:fresh` ni de seeder destructif en production.**

Durées : estimations en jours-personne pour une équipe de 2 développeurs (un plutôt front/Livewire, un plutôt back/sécurité) ; elles supposent les réponses du client aux questions bloquantes (§19).

## 2. Vue d'ensemble des phases

| Phase | Intitulé | Durée | Dépend de | Jalon |
|---|---|---|---|---|
| 0 | Socle et environnement | 4 j | | J1 |
| 1 | Authentification d'administration | 6 j | 0 | J1 |
| 2 | Modèles et migrations | 6 j | 0 | J2 |
| 3 | Import des contenus | 7 j | 2 | J2 |
| 4 | Site public à l'identique | 14 j | 3 | J2 |
| 5 | SEO | 6 j | 4 | J3 |
| 6 | Formulaires publics | 8 j | 2, 4 | J3 |
| 7 | Tableau de bord : socle et contenu | 16 j | 1, 2 | J4 |
| 8 | Tableau de bord : relation et conformité | 14 j | 6, 7 | J4 |
| 9 | Performance | 5 j | 4 à 8 | J5 |
| 10 | Accessibilité | 6 j | 4 à 8 | J5 |
| 11 | Recette | 8 j | 9, 10 | J5 |
| 12 | Durcissement et mise en production | 6 j | 11 | J6 |
| 13 | Dépôts GitHub | 3 j | 12 | fin |
| | **Total indicatif** | **≈ 109 j-p (≈ 12 à 14 semaines à 2 personnes avec parallélisme)** | | |

Parallélisme possible : phases 1 et 2 ; 4 et 7 (après 2 et 3) ; 9 et 10.

---

## Phase 0 : Socle et environnement

**Objectif** : un projet qui démarre, des outils de qualité et une CI, avec les dépendances installées et vérifiées.

| Tâche | Détail |
|---|---|
| 0.1 | Vérifier le squelette (Laravel 13.45, PHP 8.3, Livewire 4.4, Vite 8, Tailwind 4, PHPUnit 12) ; consigner les versions dans un ADR |
| 0.2 | Relever la documentation de la version installée de Livewire 4 : `wire:navigate`, `@persist`, attributs (`#[Locked]`, `#[Url]`, `#[Lazy]`), événements navigateur, options CSP d'Alpine, rechargement des scripts ; consigner les écarts avec Livewire 3 (ADR-02) |
| 0.3 | Installer et configurer : Fortify, spatie/laravel-permission, spatie/laravel-activitylog, Intervention Image, Pest 4 (+ plugin Laravel), Larastan, SweetAlert2 (npm) ; `composer audit` ; ADR par paquet |
| 0.4 | Configuration : `config/besyp.php`, fuseau, locale `fr`, `APP_URL`, session base de données, cache fichier, file base de données, journaux `daily`, Pint |
| 0.5 | Structure de dossiers (SRS §4), règles d'architecture Pest (`arch()`), base de tests MySQL, `.env.example` sans secret |
| 0.6 | CI (Pint, Larastan, Pest, `composer audit`, `npm audit`, build Vite, scan de secrets) |
| 0.7 | Environnement de recette équivalent à la production (réponses Q-10) ; vérification des extensions PHP (gd/imagick, intl, sodium) |
| 0.8 | Jeu d'outils de parité : projet Playwright (`tests/Parity`), serveur statique de `besyp-refonte` en lecture seule pour les références |
| 0.9 | Gabarit de base : layout public vide avec Vite, polices, composant `<x-seo>` minimal ; layout admin vide |

**Livrables** : dépôt qui construit, CI verte, ADR des versions et paquets, environnement de recette.
**Définition de fin** : `composer install && npm ci && npm run build` sans erreur ; `php artisan test` vert (tests d'architecture inclus) ; la page `/up` répond.
**Risques** : API de Livewire 4 différente des exemples en circulation (lecture de la version installée) ; extensions manquantes à l'hébergement (Q-10).

## Phase 1 : Authentification d'administration

**Objectif** : l'administration est inaccessible sans compte, 2FA et rôle ; aucun chemin d'inscription publique.

| Tâche | Détail |
|---|---|
| 1.1 | Fortify : connexion, déconnexion, mot de passe oublié/réinitialisation, confirmation de mot de passe, 2FA (TOTP + codes de récupération) ; **inscription désactivée** ; vues Livewire au design admin |
| 1.2 | Middleware : `two-factor.enforced`, `noindex` (X-Robots-Tag), `SecurityHeaders` (CSP en mode « report-only » d'abord), limitation de connexion, nouvelle connexion notifiée |
| 1.3 | Modèle `User`, invitations (`user_invitations`), commande `besyp:create-admin` (interactive, aucun secret en dur), écran d'activation par lien signé |
| 1.4 | spatie/permission : seeder des rôles et permissions (ROLES_ET_PERMISSIONS), Policies de base, middleware de permission |
| 1.5 | Sessions en base, liste et révocation des sessions (écran ME) |
| 1.6 | Journal : activitylog configuré, journal de sécurité (connexions, échecs, 2FA) |
| 1.7 | Layout admin (LAYOUT_INSTRUCTION), toasts SweetAlert2 (TOAST_INSTRUCTION), page 403/419 |
| 1.8 | Tests : Pest (routes admin protégées, 2FA obligatoire, limitation, invitation, mot de passe oublié sans énumération, session) |

**Livrables** : connexion + 2FA fonctionnelle, invitation d'un utilisateur, layout admin vide, matrice rôle × route testée.
**Définition de fin** : TP-SEC-AUTH vert ; aucun compte sans 2FA ne dépasse l'écran de configuration ; revue sécurité du flux d'authentification.
**Risques** : verrouillage de tous les administrateurs (parade : 2 super-administrateurs, codes de récupération, commande de réinitialisation 2FA en ligne de commande).

## Phase 2 : Modèles et migrations

**Objectif** : le schéma complet de [BASE_DE_DONNEES](BASE_DE_DONNEES.md), modèles, enums, factories, relations.

| Tâche | Détail |
|---|---|
| 2.1 | Migrations 01 à 30 dans l'ordre (BASE_DE_DONNEES §6), contraintes CHECK, index |
| 2.2 | Modèles Eloquent avec casts (`encrypted`, enums, `array`), scopes `published()`, `visible()`, relations, `SoftDeletes` |
| 2.3 | Enums (statuts, catégories, types de sections, modes de paiement, centres d'intérêt) |
| 2.4 | Trait `HasSource` (colonnes `source_key`, `source_hash`, `edited_at`) et observateur qui renseigne `edited_at` à la première modification manuelle |
| 2.5 | Trait `HasPersonalData` (empreinte d'e-mail, calcul de `retention_until`, anonymisation) |
| 2.6 | Factories et seeders de démonstration (données factices, `@example.invalid`) |
| 2.7 | Policies pour tous les modèles ; configuration de l'activitylog par modèle (clés seules pour les données personnelles) |
| 2.8 | Tests : migrations montantes et descendantes, chiffrement vérifié en base brute, contraintes, relations, Policies |

**Définition de fin** : `migrate:fresh --seed` (local) vert ; test « un dump de base ne contient aucun e-mail ni message en clair » vert.

## Phase 3 : Import des contenus

**Objectif** : tous les contenus du statique en base, de façon automatique, rejouable, sans doublon.

| Tâche | Détail |
|---|---|
| 3.1 | Commande `besyp:extract-static` (PHP, `DOMDocument`) : découpage des 13 pages en sections, extraction des entités (événements, FAQ, équipe, partenaires, témoignages, chiffres, affiches, navigation, légal, redirections, paramètres, médias) vers `database/seeders/data/*.json` |
| 3.2 | Mode `--check` (CI) comparant l'extraction courante aux JSON versionnés |
| 3.3 | Seeders de BASE_DE_DONNEES §7.3, avec règles d'idempotence (`source_key`, `source_hash`, `edited_at`), rapport final |
| 3.4 | Import des médias (110 fichiers, copie sans transformation, `alt` extrait, `title` proposé, licences `to_check`) |
| 3.5 | Relecture humaine des JSON par l'éditeur du client (alt, titres d'images, textes, valeurs divergentes AN-01) et consignation des décisions |
| 3.6 | Version 1 des documents légaux (texte validé) ; brouillon de version 2 |
| 3.7 | Tests : seeder exécuté 2 fois = aucun changement ; modification manuelle préservée ; comptage par table ; texte importé identique au texte source (comparaison normalisée) |

**Livrables** : base alimentée, JSON versionnés, rapport d'import, liste des avertissements.
**Définition de fin** : TP-IMPORT vert ; 0 contenu du statique manquant (comparaison automatique des textes) ; liste des écarts d'import traitée ou consignée.
**Risques** : extraction fragile (sections irrégulières) : écrire d'abord les tests sur les 13 pages ; deux familles de balisage (`build.py` / `besyp-site`) : tests séparés.

## Phase 4 : Site public à l'identique

**Objectif** : toutes les pages publiques rendues par Laravel, parité visuelle validée aux 4 largeurs.

| Tâche | Détail |
|---|---|
| 4.1 | Copie **sans modification** des feuilles de `besyp-refonte` et de la feuille Tailwind compilée de `besyp-site` ; polices ; intégration Vite par gabarit |
| 4.2 | Composants Blade de section (SRS-FE-02), `<x-picture>`, `<x-icon>`, `<x-link>` (`wire:navigate`), `<x-breadcrumb>`, `<x-band>` |
| 4.3 | En-tête, pied de page, bandeau de cookies (composants Alpine, `@persist`), toasts, barre de progression |
| 4.4 | Composants Alpine : slider (6,5 s, pause, accessibilité), menu mobile, défilement de l'équipe, révélation au défilement, FAQ (`details`), boîte de dialogue d'affiche |
| 4.5 | Contrôleurs publics, `ContentReader` (objets de lecture, cache versionné), routes (SRS §5) ; pages accueil, Qui sommes-nous, Actions, Événements + 3 détails, Devenir membre et Faire un don (sans enregistrement : formulaires de la phase 6), pages légales, 404 |
| 4.6 | Pages nouvelles : Contact (squelette), Actualités et affiches ; pages d'erreur 403/419/429/500/503 |
| 4.7 | Typographie française (`nbsp`), liste des écarts acceptés (FRS §1.3) |
| 4.8 | Tests de parité Playwright (TP-PAR) sur toutes les pages × 4 largeurs, états interactifs (menu, FAQ, bandeau, slider), comparaison de texte, de styles calculés, de liens ; test de navigation `wire:navigate` (titre, focus, scripts non dupliqués, console propre) |
| 4.9 | Redirections `.html` et anciennes URL WordPress (en préparation de la phase 5) |

**Livrables** : site public navigable, rapport de parité par page.
**Définition de fin** : TP-PAR vert (écart ≤ 0,3 % par page et largeur) ; console JS sans erreur ni avertissement ; 0 lien cassé ; revue visuelle par le client sur recette.
**Risques** : écarts de rendu (sous-pixel, polices) : seuils et masques documentés ; scripts rejoués par la navigation (composants Alpine) ; deux familles de CSS : un gabarit par famille.

## Phase 5 : SEO

**Objectif** : SEO technique complet et dynamique (SRS §8).

| Tâche | Détail |
|---|---|
| 5.1 | `SeoBuilder`, `SeoData`, composant `<x-seo>` : title, description, canonical, robots, Open Graph, Twitter, JSON-LD (Organisation/NGO, WebSite, BreadcrumbList, FAQPage, Event conditionnel, ContactPage, Article) |
| 5.2 | Image sociale 1200×630 par défaut et par entité ; validation d'URL absolue |
| 5.3 | `sitemap.xml` et `robots.txt` dynamiques, cache et invalidation ; sitemap d'images (Could) |
| 5.4 | Middleware de redirections (`redirects`), normalisation des URL (barre finale, `.html`, majuscules), 410 si besoin |
| 5.5 | Hiérarchie de titres stricte (écart EC-02), alt et title sur toutes les images, maillage interne (liens entrants/sortants) |
| 5.6 | `lang`, viewport, manifeste dynamique, icônes |
| 5.7 | Tests : TP-SEO (balises, JSON-LD valide, hiérarchie, alt/title, sitemap, robots, canoniques, liens internes, redirections) ; Lighthouse SEO |

**Définition de fin** : TP-SEO vert ; Lighthouse SEO = 100 sur toutes les pages indexables ; validateur de données structurées sans erreur ; 0 page orpheline.

## Phase 6 : Formulaires publics

**Objectif** : adhésion, don, contact, newsletter enregistrés en base avec antispam, consentement, conservation.

| Tâche | Détail |
|---|---|
| 6.1 | Composants Livewire `MembershipForm`, `DonationForm`, `ContactForm`, `NewsletterForm` ; Form Requests ; Actions d'enregistrement ; références ; accusé de réception |
| 6.2 | Antispam : honeypot, temporisation signée, limitation de débit, jeton d'unicité, repli HTML sans JavaScript |
| 6.3 | Consentement (`consents`, lié à la version légale), calcul de `retention_until` |
| 6.4 | E-mails : notification interne (sans contenu), accusé (option), confirmation de newsletter (double opt-in, lien signé), gabarit de marque |
| 6.5 | Pages de confirmation/désinscription de newsletter |
| 6.6 | Mise à jour des textes d'avis sous les formulaires (EC-04) et **révision des documents légaux** (version 2) : à valider par le client/juriste (Q-14) avant publication |
| 6.7 | Tests : TP-FORM (validation, chiffrement, antispam, limites, doublon, accessibilité des erreurs, repli sans JavaScript, e-mail en échec sans perte) |

**Définition de fin** : toutes les soumissions de test créent la bonne fiche ; un robot est rejeté sans trace ; version 2 des textes légaux validée ou formulaires désactivés par un interrupteur (paramètre) tant qu'elle ne l'est pas.
**Risque** : mise en ligne avec un texte légal devenu faux (RK-03) : l'interrupteur de formulaires est la parade.

## Phase 7 : Tableau de bord, socle et modules de contenu

**Objectif** : composants communs et tous les modules d'édition.

| Tâche | Détail |
|---|---|
| 7.1 | Composants communs : trait `WithDataTable` (recherche, tri, filtres dans l'URL, pagination, sélection, états vides/chargement), formulaires, sélecteur de médias, éditeur de texte riche limité + assainisseur, confirmations SweetAlert2, toasts, onglets accessibles, fenêtres modales |
| 7.2 | Médiathèque (envoi, variantes en file, alt/title obligatoires, usages, licences) |
| 7.3 | Pages et sections : liste, édition en onglets, éditeur de chaque type de section (schéma + formulaire + composant de rendu), révisions, aperçu signé, publication programmée |
| 7.4 | Navigation et pied de page ; Paramètres (organisation, liens, e-mails, formulaires, apparence) |
| 7.5 | Événements ; Programmes et actions ; Actualités et affiches ; FAQ ; Équipe ; Témoignages-partenaires-chiffres |
| 7.6 | Invalidation de cache à chaque publication ; indicateur « modifications non publiées » |
| 7.7 | Tableau de bord : KPI de contenu et qualité |
| 7.8 | Utilisateurs et rôles ; journal d'activité (lecture, filtres, export) |
| 7.9 | Tests Livewire par module (création, édition, validation, autorisation par rôle, suppression/restauration, journal) ; test « chaque modification de contenu apparaît sur le site public » |

**Définition de fin** : chaque module recetté par scénario ; l'éditeur publie sans développeur ; TP-ADM vert pour ces modules.

## Phase 8 : Tableau de bord, modules de relation et conformité

**Objectif** : traiter les demandes, piloter, prouver la conformité.

| Tâche | Détail |
|---|---|
| 8.1 | Adhésions et membres (liste, fiche en onglets, machine à états, notes, réponses e-mail, export, effacement) |
| 8.2 | Dons (liste, fiche, confirmation, reçu, rapport) |
| 8.3 | Messages de contact (boîte de réception, réponse, spam) |
| 8.4 | Newsletter (inscrits, réglages ; campagnes en Could) |
| 8.5 | Pages légales : versions, publication avec mot de passe, comparaison ; cookies (inventaire, bandeau) ; consentements ; droits des personnes ; conservation et purge |
| 8.6 | Commande `besyp:purge-expired` (+ `--dry-run`), planification, rapports mensuels |
| 8.7 | Tableau de bord complet (KPI, files, échéances, santé) ; notifications internes |
| 8.8 | SEO : valeurs par défaut, redirections, sitemap, robots, audit (Could) ; Santé et maintenance |
| 8.9 | Exports CSV sécurisés (formules neutralisées, permission, journal, lien signé) |
| 8.10 | Tests : TP-ADM (machine à états, IDOR, permissions par rôle sur chaque route, journal sans données personnelles, purge à échéance simulée) |

**Définition de fin** : parcours PJ-03 à PJ-10 réalisés de bout en bout ; 0 donnée personnelle dans les journaux ; purge testée.

## Phase 9 : Performance

| Tâche | Détail |
|---|---|
| 9.1 | Mesures de base (Lighthouse CI mobile et bureau, WebPageTest) ; budgets NFR-PERF |
| 9.2 | Cache de contenu et HTTP, compression, en-têtes de cache, assets `immutable` |
| 9.3 | Images : LCP préchargée, tailles, `fetchpriority`, lazy, formats ; polices : préchargement, `latin-ext` à la demande |
| 9.4 | JS : taille de Livewire/Alpine, fractionnement, SweetAlert2 hors site public, `defer` |
| 9.5 | Requêtes SQL : chargement anticipé, index, test N+1 ; connexion avec reprise |
| 9.6 | Test de charge (TP-CHARGE) ; test réseau limité |
| 9.7 | Navigation : préchargement au survol, mesure du temps perçu |

**Définition de fin** : TP-LH et TP-PERF verts (Lighthouse > 90 partout, LCP ≤ 2,0 s, chargement < 2 s selon l'interprétation validée).

## Phase 10 : Accessibilité

| Tâche | Détail |
|---|---|
| 10.1 | Audit axe-core automatisé de toutes les pages et écrans |
| 10.2 | Revue clavier complète, focus visible, ordre, pièges, dialogues et toasts |
| 10.3 | Revue lecteur d'écran (NVDA, VoiceOver) des parcours clés |
| 10.4 | Contrastes, cibles tactiles, zoom 200/400 %, reflow 320 px, mouvement réduit |
| 10.5 | Formulaires : erreurs, autocomplete, aide, absence de test cognitif |
| 10.6 | Déclaration d'accessibilité (Should) |

**Définition de fin** : TP-A11Y vert ; 0 violation critique ou sérieuse ; revue manuelle consignée.

## Phase 11 : Recette

| Tâche | Détail |
|---|---|
| 11.1 | Exécution du PLAN_DE_TESTS complet sur la recette ; correction des défauts |
| 11.2 | Recette client : scénarios métier (publier, traiter une adhésion, répondre à un message, exporter, exercer un droit) |
| 11.3 | Test d'utilisabilité éditeur (3 personnes, 30 minutes de formation) |
| 11.4 | Test de sécurité : ZAP actif, revue manuelle (SRS §9), tentative de contournement des Policies |
| 11.5 | Test de restauration de sauvegarde |
| 11.6 | Validation finale des textes légaux, des contenus importés et des alt/title |
| 11.7 | Documentation d'exploitation et guide de l'éditeur |

**Définition de fin** : procès-verbal de recette signé ; 0 défaut bloquant ou majeur ouvert.

## Phase 12 : Durcissement et mise en production

| Tâche | Détail |
|---|---|
| 12.1 | Configuration de production : `APP_DEBUG=false`, clés nouvelles (`APP_KEY`, `BESYP_HASH_KEY`), HTTPS, HSTS, CSP en mode bloquant, cookies sécurisés, SMTP, SPF/DKIM/DMARC |
| 12.2 | Racine web = `public/`, contrôle des fichiers interdits, règles de refus, permissions de fichiers |
| 12.3 | Cron (`schedule:run` chaque minute), file d'attente, sauvegardes quotidiennes hors serveur |
| 12.4 | Import des contenus en production par les seeders (sauvegarde préalable, jamais `migrate:fresh`) ; création des administrateurs par commande ; vérification de la 2FA |
| 12.5 | Redirections 301 vérifiées sur toutes les anciennes URL ; soumission du sitemap aux moteurs ; vérification de l'indexation |
| 12.6 | Tests de fumée post-déploiement (SRS-DEP-03), surveillance externe, alertes |
| 12.7 | Plan de retour arrière répété ; gel des modifications 48 h après mise en ligne |
| 12.8 | Passation : formation des équipes, remise des codes de récupération, liste des procédures |

**Définition de fin** : site en ligne, 0 erreur dans les journaux pendant 48 h, sauvegarde et restauration vérifiées, passation signée.

## Phase 13 : Dépôts GitHub (à la fin)

Après l'implémentation 100 % fonctionnelle et la mise en production : traitement des dépôts `massenon/beninsynergieplus` et `massenon/besypo` (publication du code, archivage ou remplacement, protection des branches, secrets, README, licences). Aucun travail préalable n'est prévu avant cette phase. Points de vigilance : ne jamais publier `.env`, dumps, données personnelles, ni l'historique contenant des secrets (analyse de l'historique avant publication).

---

## 17. Definition of Done

Une tâche est terminée quand **tous** les points suivants sont vrais.

**Code** : conforme à STANDARDS_DEVELOPPEMENT ; Pint et Larastan sans erreur ; revue par un pair ; aucune logique métier dans contrôleur/composant ; aucune requête brute avec entrée utilisateur.
**Tests** : tests unitaires et de fonctionnalité écrits (Pest), avec identifiant d'exigence ; la CI est verte ; pas de test ignoré sans ticket.
**Sécurité** : Policy et test d'accès par rôle ; entrées validées par Form Request ; sorties échappées ; aucune donnée personnelle dans journaux ni e-mails ; pas de secret dans le code.
**Accessibilité** : composant utilisable au clavier, nommé, contrasté ; axe sans violation sur l'écran.
**SEO (public)** : balises, hiérarchie de titres, alt/title, JSON-LD, présent au sitemap si indexable.
**Parité (public)** : test de parité vert ou écart consigné dans FRS §1.3 avec accord du client.
**Performance** : budgets respectés (poids, requêtes SQL).
**Données** : migration réversible, seeder idempotent, factory à jour.
**Documentation** : exigences, écrans et dictionnaire de données à jour ; note d'exploitation si impact.
**Démonstration** : fonctionnalité montrée sur la recette.

## 18. Risques et parades

| ID | Risque | Probabilité | Impact | Parade | Phase |
|---|---|---|---|---|---|
| R-01 | Livewire 4 diffère des pratiques Livewire 3 (nommage, attributs, scripts) | Moyenne | Moyen | Lecture de la version installée, ADR-02, tests de navigation | 0, 4 |
| R-02 | Écarts visuels de parité | Moyenne | Élevé | CSS repris tel quel, tests dès la phase 4, seuils et masques | 4 |
| R-03 | Extraction automatisée incomplète | Moyenne | Moyen | Tests sur 13 pages, relecture humaine, `--check` en CI | 3 |
| R-04 | CSP stricte vs Alpine | Moyenne | Moyen | CSP en report-only puis bloquante ; construction CSP d'Alpine si disponible | 1, 12 |
| R-05 | Hébergement mutualisé : limite de connexions MySQL, pas de SSH | Moyenne | Élevé | Reprise de connexion, cache, recette équivalente, validation Q-10 dès la phase 0 | 0, 9 |
| R-06 | Texte légal faux à l'ouverture des formulaires | Moyenne | Élevé | Interrupteur de formulaires, révision v2 validée | 6, 11 |
| R-07 | Fuite de données personnelles | Faible | Très élevé | Chiffrement, Policies, 2FA, journal, tests IDOR, ZAP, revue | toutes |
| R-08 | Indisponibilité des contenus du client (alt, titres, textes manquants) | Élevée | Moyen | Liste des dépendances (§19), valeurs provisoires signalées | 3, 11 |
| R-09 | Images de banque d'images sans licence | Moyenne | Moyen | Registre de licences, remplacement avant production | 3, 11 |
| R-10 | Perte de référencement au changement d'URL | Moyenne | Élevé | Redirections 301 testées, sitemap, suivi de l'indexation | 5, 12 |
| R-11 | Dépassement de portée (modules Could) | Moyenne | Moyen | MoSCoW respecté ; Could seulement après recette des Must | 7, 8 |
| R-12 | Verrouillage des comptes administrateurs | Faible | Élevé | 2 super-administrateurs, codes de récupération, commande de secours | 1, 12 |
| R-13 | Budget JS dépassé | Moyenne | Moyen | Mesure dès la phase 4, aucune bibliothèque additionnelle | 4, 9 |
| R-14 | Envoi d'e-mails refusé ou classé en spam | Moyenne | Moyen | SPF/DKIM/DMARC, expéditeur dédié, test de délivrabilité | 6, 12 |

## 19. Dépendances client et calendrier indicatif

À obtenir, avec échéance avant la phase indiquée :

| Élément | Avant la phase | Question |
|---|---|---|
| Hébergement (accès, extensions PHP, cron, SMTP) | 0 | Q-10, Q-11 |
| Chiffres officiels (reçus le 2026-12-08 : 50 associations, création 2010) | 3 | Q-01 (close) |
| Décision actualités : articles ou affiches seules | 4 | Q-02 |
| Adresses des réseaux sociaux | 4 | Q-06 |
| Organigramme PDF, originaux d'images | 4 | Q-07 |
| Destinataires des notifications, délais de réponse | 6 | Q-08, Q-09 |
| Validation des textes légaux v2 | 6 | Q-14 |
| Modèle de reçu fiscal | 8 | Q-04 |
| Coordonnées de paiement (publier ou non) | 4 | Q-03 |
| Seconde personne administratrice de secours | 1 | Q-13 |

Calendrier indicatif (semaines à partir du démarrage, 2 développeurs) : phases 0-2 : semaines 1-3 ; phase 3 : semaine 3-4 ; phase 4 : semaines 4-7 ; phase 5 : semaine 7-8 ; phase 6 : semaines 8-9 ; phases 7-8 : semaines 6-12 en parallèle partiel ; phases 9-10 : semaines 12-13 ; phase 11 : semaine 13-14 ; phase 12 : semaine 14-15 ; phase 13 : après la mise en production.

## 20. Table de correspondance phases / exigences

| Phase | Exigences principales |
|---|---|
| 0 | BR-023, NFR-MAINT-01/06, SRS-ARC |
| 1 | BR-012, BR-013 (socle), SRS-SEC-01 à 12, NFR-SEC-01/03/04/05 |
| 2 | BR-006 (structure), SRS-SEC-21/22, NFR-PRIV-01 |
| 3 | BR-002, BR-017 (données), BR-018 (v1), BASE_DE_DONNEES §7 |
| 4 | BR-001, BR-015 (partie), NFR-PAR |
| 5 | BR-014, BR-017, NFR-SEO |
| 6 | BR-004, BR-005, BR-006, BR-010, BR-018, SRS-FORM |
| 7 | BR-003, BR-019, BR-026, FRS §14 à §24, §31 à §33 |
| 8 | BR-007 à BR-011, BR-020, BR-025, BR-027, BR-028, FRS §25 à §29 |
| 9 | BR-015, NFR-PERF |
| 10 | BR-016, NFR-A11Y |
| 11 | tous |
| 12 | BR-021, BR-022, BR-023, NFR-SEC-09/10/18/19, NFR-REL |
| 13 | décision du client (GitHub à la fin) |

## Mise à jour du 7 décembre 2026 (décisions du client, voir DECISIONS.md)
**État de la phase 0** : réalisée (voir le rapport de phase 0). Écarts : Pest et Larastan : voir DECISIONS ADR-10 ; Laravel Boost non installé (Q-BOOST) ; CI et environnement de recette non traités (hors périmètre de cette passe) ; `tests/Parity` non créé.
**Nouvelle phase 8 bis : Espace membre** (après la phase 8 ; dépend des phases 1, 2, 6) : profil, cotisation/adhésion, historique de dons et reçus, préférences et consentements, portabilité/suppression, inscription membre en 3 étapes ; rôle `membre`, `session.policy:member`. Estimation : 10 j-p. Le socle de la phase 0 fournit déjà le rôle, la garde, la connexion commune et la politique de session.
**Phase 8 (dons)** : interface de passerelle + adaptateurs KKiaPay, FedaPay, PayPal + adaptateur « enregistrement en base » toujours actif ; page « Fonds de donation » ; e-mails donateur et administrateur ; attestation de don non fiscale (PROPOSITION_RECU_DON.md) après validation. **Phase 7** : module Actualités = articles (catégories, SEO, JSON-LD `Article`). **Phase 6** : arbitrer ADR-04 (formulaires publics sans session). **Phase 12** : DEPLOIEMENT_CPANEL.md. **Phase 5** : mesure d'audience (ADR-09). **Phase 1** : historique des mots de passe, notifications de connexion, sessions actives (ADR-12).

## Mise à jour du 8 décembre 2026 : avancement de la phase 1
**Phase 1 : réalisée** (décisions D-13 à D-20 et ADR-13 à ADR-19 dans DECISIONS.md).

| Tâche | État | Détail |
|---|---|---|
| 1.1 Fortify | Fait | Connexion, déconnexion en POST (toast), mot de passe oublié/réinitialisation neutres, confirmation de mot de passe, 2FA TOTP + codes de secours, inscription absente. Vues Blade pour les écrans Fortify, Livewire pour les écrans d'administration |
| 1.2 Middlewares | Fait | `two-factor.enforced`, noindex/no-store, `SecurityHeaders` (CSP à nonce, sans `unsafe-eval` ; mode bloquant dès maintenant), limiteurs, notification de nouvelle connexion, interdiction de désactiver sa 2FA. **CSP en mode bloquant et non « report-only »** : aucune violation relevée en navigateur |
| 1.3 Invitations | Fait | Table `user_invitations`, lien signé 72 h à usage unique (jeton haché), assistant d'activation en 3 étapes, commande `besyp:create-admin` conservée |
| 1.4 Rôles et permissions | Fait | Seeder verrouillé par test ; page Utilisateurs (liste, filtres, invitation, modification, désactivation, suppression restaurable, réinitialisation 2FA) et page Rôles (matrice en lecture seule) ; règles : soi-même, dernier super-administrateur, administrateur vs super-administrateur |
| 1.5 Sessions | Fait | Liste (appareil, IP tronquée, activité), fermeture d'une session, fermeture de toutes les autres (mot de passe) ; verrouillage 15 min, avertissement 60 s, synchronisation des onglets |
| 1.6 Journal | Fait | Journal de sécurité (connexions, échecs, 2FA, rôles, sessions, confirmations) sans donnée personnelle ; **écran de lecture du journal : phase 7.8** |
| 1.7 Layout, toasts, modales | Fait | Layout admin (cloche de notifications, menu compte), toasts SweetAlert2 (visibles au-dessus d'une modale), modales `<dialog>`, confirmations par niveaux (phrase de confirmation), pages 403/410/419 |
| 1.8 Tests | Fait | Voir le rapport de phase 1 (feature + sécurité) ; Pint et Larastan propres |
| Reportés de la phase 0 | Fait | Historique des 5 mots de passe, notifications de nouvelle connexion / mot de passe / 2FA / rôle / échecs répétés, liste des sessions, confirmation de mot de passe pour les actions sensibles, centre de notifications |
| Chiffres officiels | Fait | 50 associations, création 2010 (D-13) |
| Mesure d'audience | Abstraction | `App\Support\Analytics`, aucun outil actif |
| Responsive | Fait | 1440 / 1024 / 768 / 390 px sans débordement ; pied de page (newsletter à 768 px) et en-tête public à 1024 px corrigés dans `site.css` (ADR-19) |

**Non fait en phase 1 (reste au plan)** : inscription ouverte des membres et assistant d'adhésion en 3 étapes (phase 6, nécessite le schéma de la phase 2) ; espace membre (phase 8 bis) ; lecture du journal d'activité (phase 7.8) ; CI et environnement de recette (hors périmètre, comme en phase 0) ; passage de « 2 super-administrateurs » en production (Q-13) ; test Playwright automatisé dans le dépôt (`tests/Parity`, phase 4 : les vérifications navigateur de la phase 1 ont été jouées par script hors dépôt).

## Mise à jour du 8 décembre 2026 : avancement de la phase 2 (schéma et contenu)

**Phase 2 : réalisée** (décisions ADR-20 à ADR-30 dans DECISIONS.md). Elle couvre le schéma (2.1 à 2.8) et l'extraction du statique avec les seeders (une grande partie de la phase 3).

| Tâche | État | Détail |
|---|---|---|
| 2.1 Migrations | Fait | 21 migrations (42 tables, dont les 15 de contenu et les 10 de relation/dons/conformité), clés étrangères explicites, index, contraintes CHECK MySQL (migration dédiée, ignorées hors MySQL), `down()` testé (rollback complet puis remontée) |
| 2.2 Modèles | Fait | 40 modèles, casts (`encrypted`, enums, `array`), scopes `published()` / `visible()` / `readyForPublic()` / `forEmail()`, `SoftDeletes` ; `#[Fillable]` explicite |
| 2.3 Enums | Fait | 26 enums (statuts, types de section, modes de paiement, centres d'intérêt…) |
| 2.4 `HasSource` | Fait | Colonnes d'import et observateur `edited_at` |
| 2.5 `HasPersonalData` | Fait | Empreinte d'e-mail, référence, échéance (NULL par défaut), anonymisation |
| 2.6 Factories | Fait | Une par modèle (`@example.invalid`). Seeder de démonstration des fiches de relation : **non fait** (non nécessaire avant la phase 6) |
| 2.7 Policies et journal | Fait | 40 policies sur les permissions existantes ; journal d'activité limité aux clés non personnelles |
| 2.8 Tests | Fait | `tests/Feature/Phase2` : schéma, relations, policies, données personnelles (chiffrement en base brute, vidage sans clair), extraction, import |
| 3.1 `besyp:extract-static` | Fait | PHP/DOMDocument, 18 JSON dans `database/seeders/data/`, mode `--check` (déterministe) |
| 3.3 Seeders et rapport | Fait | 19 seeders, `besyp:import-content` (rapport créés/mis à jour/inchangés/ignorés/orphelins/avertissements) |
| 3.4 Médias | Fait (partiel) | 123 médias (variantes regroupées) lus dans `assets/img` et `assets/site/img`, copiés sans transformation et sans écraser ; `alt` extrait (50 médias n'en ont pas : liste dans `warnings.json`), `title` proposé, licence `to_check` |
| Articles | Fait | 10 articles Markdown importés en brouillon (SEO, FAQ, étiquettes, catégorie) |

**Non fait / reporté** : adaptateurs de passerelle KKiaPay, FedaPay et PayPal (le schéma et l'enregistrement en base sont prêts ; aucune interface PHP ni squelette d'adaptateur n'a été écrit, à faire en phase 8) ; liste des 50 associations (table `member_associations` vide, noms à fournir) ; seeder de démonstration des fiches de relation ; relecture humaine des JSON (3.5) ; validation des textes légaux v2 (3.6 : la v2 est un brouillon copie de la v1) ; test de parité Playwright (phase 4).

## Mise à jour du 8 décembre 2026 : avancement de la phase 3 (import des contenus)

**Phase 3 : réalisée dans son périmètre automatisable** (l'essentiel avait été livré avec la phase 2 : 3.1, 3.2, 3.3, 3.4, 3.6 partiel). Cette passe ajoute la correction des chiffres officiels à l'import et complète les tests TP-IMPORT.

| Tâche | État | Détail |
|---|---|---|
| 3.1 `besyp:extract-static` | Fait (phase 2) | JSON fidèles au statique, jamais corrigés à la main |
| 3.2 `--check` | Fait (phase 2) | Test « extraction identique aux JSON versionnés » ; l'ajout à une CI reste à faire (hors périmètre) |
| 3.3 Seeders, idempotence, rapport | Fait | **Nouveau** : `App\Services\Import\OfficialFigures`, appliqué par `ContentImporter::upsert()` avant le calcul de l'empreinte : « 20 associations » devient « 50 associations » et « 14+ » devant « Années d'actions » devient les années calculées (16 en 2026) dans sections, événements, FAQ, programmes, SEO des pages. Dates historiques (« 1er août 2012 ») et « 18 952 membres » non touchées. Une fiche déjà éditée (`edited_at`) garde son texte ; une base importée avant la correction est mise à jour sauf fiches éditées |
| 3.4 Médias | Fait (partiel, phase 2) | 123 médias ; 50 sans `alt` listés dans `warnings.json` |
| 3.5 Relecture humaine | Non fait | Dépend de l'éditeur du client (alt, titres d'images, textes, valeurs AN-01) |
| 3.6 Documents légaux | Partiel | v1 publiée importée, v2 = brouillon copie de v1 ; validation par le client/juriste attendue (Q-14, phase 6.6) |
| 3.7 Tests | Fait | TP-IMPORT-01 à 08 couverts (voir ci-dessous) |

TP-IMPORT : 01 extraction identique ; 02 double exécution sans changement ; 03 fiche éditée préservée et signalée ; 04 comptages (écarts assumés avec le plan : 7 pages et non 13 car le statique n'a que 7 pages HTML de premier niveau + 3 détails d'événements, 21 redirections et non 19, 123 médias regroupant les variantes) ; 05 texte du statique conservé (au niveau des sections et des événements, avant correction des chiffres) ; 06 aucun « À compléter » dans les contenus publiés (les articles en contiennent et restent en brouillon) ; 07 aucun compte ni donnée personnelle ; 08 avertissements listés au rapport.

**Consigné, non traité (hors périmètre de la phase 3)** : montants de don en XOF (le statique propose 20 à 100 USD, texte importé tel quel ; les montants XOF sont à fournir par BESYP, phase 6) ; permissions `newsletter.update` et `pages.create` (le seeder de rôles et la matrice verrouillée par test avec ROLES_ET_PERMISSIONS n'ont pas été modifiés : aucune action de cette phase n'en a besoin, à ajouter en phase 7/8 en même temps que la matrice du document) ; parité visuelle et responsive : la phase 3 ne produit aucune page (phase 4) ; liste des 50 associations (noms à fournir).

## Mise à jour du 9 décembre 2026 : avancement de la phase 4 (site public à l'identique)

**Phase 4 : réalisée dans son périmètre local** (décisions ADR-32 à ADR-37 et amendement ADR-31 dans DECISIONS.md).

| Tâche | État | Détail |
|---|---|---|
| 4.1 Feuilles et polices | Fait | Les 4 feuilles « refonte » et la feuille Tailwind compilée « site » (`resources/css/besyp-site.css`, octet pour octet) ; un gabarit par famille (`<x-layouts.public family="site\|refonte">`) ; polices locales |
| 4.2 Composants Blade | Fait (partiel) | `<x-site.sections>` (balise `<section>` reconstituée), `<x-picture>`, `<x-site.hero>` ; liens internes en `wire:navigate.hover` (réécriture `HtmlRewriter`). Pas de `<x-icon>`/`<x-band>` séparés : le balisage des sections est lu en base (ADR-22) |
| 4.3 En-tête, pied, cookies | Fait | Déjà posés en phase 0 ; en-tête sans `sx` pour la famille « site » |
| 4.4 Composants interactifs | Fait | Slider (6,5 s, pause, mouvement réduit), défilement de l'équipe, révélation et compteurs, FAQ (`details` natif), formulaires de repli e-mail : JS vanille délégué, nettoyé avant chaque navigation (`livewire:navigating`). La boîte de dialogue d'affiche n'existe pas dans le statique : non faite |
| 4.5 Contrôleurs et routes | Fait | `ContentReader` (cache versionné), accueil, 5 pages, 3 détails d'événement, 3 documents légaux, 404 ; chiffres lus dans `Stat`/`Setting` |
| 4.6 Pages nouvelles | Fait | Contact (squelette : coordonnées, formulaire en phase 6), Actualités (affiches + articles publiés), détail d'article ; pages d'erreur existantes |
| 4.7 Typographie | Fait | `Typography::fr` (titres d'événement) ; espaces insécables du statique désormais conservés à l'extraction |
| 4.8 Parité Playwright | Fait, voir ci-dessous | `tests/Parity` (script Python, README) |
| 4.9 Redirections | Fait | 21 redirections 301 (`.html`, WordPress) par la route de repli |
| Paramètres admin | Fait | Chiffres officiels modifiables (ADR-31 amendé) |

**Mission B** : permissions `newsletter.update`/`pages.create` (ADR-32) ; interface de passerelle (ADR-33, adaptateurs en phase 8) ; 50 propositions d'alt (`database/seeders/data/alt_proposals.json`, statut « proposed », `php artisan besyp:alt-proposals [--csv=...]`, rien écrit en base) ; CI locale `bash scripts/ci-local.sh` ; parité.

**Non fait / à valider** : relecture humaine des 50 alt proposés (3.5) ; montants de don XOF et adaptateurs de passerelle (phase 8) ; formulaires enregistrés (phase 6) ; JSON-LD, Open Graph par entité, image sociale (phase 5) ; revue visuelle par le client sur recette ; images sans licence (R-09) ; la dialogue d'affiche n'est pas reproduite (absente du statique) ; `besyp-site/` (famille Tailwind) n'a pas de page de contact ni d'actualités à comparer.

## Mise à jour du 9 décembre 2026 : avancement de la phase 5 (SEO)

**Phase 5 : réalisée dans son périmètre local** (décisions ADR-38 à ADR-45 dans DECISIONS.md).

| Tâche | État | Détail |
|---|---|---|
| 5.1 `SeoBuilder`, `SeoData`, `<x-seo>` | Fait | Titre, description, canonique, robots, Open Graph, Twitter, icônes, manifeste ; JSON-LD `@graph` : Organisation `NGO`, `WebSite`, `BreadcrumbList` (même liste que le fil d'Ariane visible), `WebPage`, `FAQPage` (FAQ de l'accueil), `Event` (seulement avec date de début), `Article`, `ContactPage` ; échappement strict, aucun champ vide |
| 5.2 Image sociale | Fait | `og-default.jpg` 1200×630 ; image d'entité recadrée en 1200×630 (Intervention, fichier généré une fois) ; URL validée absolue ; `og:image:width/height/alt`, `twitter:image(:alt)` |
| 5.3 `sitemap.xml`, `robots.txt` | Fait | Dynamiques, cache invalidé avec le contenu, `lastmod` réel, `priority`/`changefreq` des pages, sitemap d'images ; robots : `Disallow: /` hors production, directives éditables en production |
| 5.4 Redirections et normalisation | Fait | `NormalizePublicUrl` + `RedirectResolver` : barre finale, `.html`, majuscules, `//` en 301 ; table `redirects` (301/302/307/308/410), chaînes, compteur, refus des boucles à l'enregistrement. Pas d'écran de gestion des redirections (phase 7) |
| 5.5 Titres, images, maillage | Fait | Pied de page en `h2` (apparence identique) ; test de hiérarchie sur 15 pages ; `alt` + `title` sur toute image informative, `alt=""` + `role="presentation"` sinon ; liens « En savoir plus » nommés ; maillage : 0 page orpheline, au moins 3 liens entrants par page (Contact et Actualités via les titres du pied de page, ADR-45) |
| 5.6 `lang`, viewport, manifeste, icônes | Fait | Manifeste dynamique ; icônes 16/32/180/192/512/maskable liées |
| 5.7 Tests | Fait | `tests/Feature/Phase5` (7 classes : balises, JSON-LD, sitemap/robots/manifeste, redirections, structure, revue des alt, éditeur SEO, image sociale) ; parité Playwright **48/48** (seuil 0,3 % inchangé) et pages nouvelles conformes ; Lighthouse SEO **100** sur 10 pages (Lighthouse 12, mobile, en local : audits `is-crawlable` et `robots-txt` écartés car `robots.txt` hors production interdit tout, voir ADR-41) |
| Éditeur SEO d'administration | Fait | `/administration/seo` : pages, événements, articles, documents légaux, directives robots.txt ; avertissements de longueur et d'unicité non bloquants |
| Revue des textes alternatifs | Fait | `/administration/medias/textes-alternatifs` : file de revue (table `media_alt_reviews`), relire, corriger, valider (publie) ou rejeter ; export CSV ; commande `besyp:alt-proposals --load` ; **aucune proposition n'est publiée sans validation** |

**Non fait / à valider** : validation des 50 alt par BESYP (les images restent décoratives en attendant) ; écran d'administration des redirections et des médias (phase 7) ; mesure d'audience (ADR-09, abstraction seulement) ; titres des pages « Mentions légales » (24 caractères) et « Politique de cookies » (28) sous la recommandation de 30 : valeurs du statique, modifiables dans l'administration ; données structurées non validées par l'outil Google (hors ligne : contrôle par tests syntaxiques et sémantiques) ; Lighthouse SEO sur le site en ligne et validateur Schema.org à refaire en recette (HTTPS, domaine réel, `robots.txt` de production) ; images sociales par entité : aucune entité n'a encore d'image dédiée (valeur par défaut partout) ; menu public sans entrée « Actualités » / « Contact » (liens dans les titres du pied de page, ADR-45) ; Paramètres vérifié dans Chrome réel (connexion + 2FA par script, 4 largeurs sans débordement, enregistrement puis restauration) : conforme ; SEO et Textes alternatifs vérifiés de même (modale d'édition à 1440 et 390 px).

## Mise à jour du 9 décembre 2026 : avancement de la phase 6 (formulaires publics) et tâche 0 (menu, EC-11)

**Phase 6 : réalisée dans son périmètre local** (décisions ADR-46 à ADR-51, EC-11 et EC-12 dans DECISIONS.md et FRS §1.3).

| Tâche | État | Détail |
|---|---|---|
| Tâche 0 : menu | Fait | « Actualités » et « Contact » dans l'en-tête et le menu mobile ; menu resserré dès 1440 px, déroulant de 1024 à 1439 px (aucun débordement de 1024 à 1920 px) ; parité Playwright **48/48** (menu exclu, référence adaptée) |
| 6.1 Formulaires | Fait, avec écart | Contact, adhésion (assistant en 3 étapes), don XOF, lettre d'information : **Blade + Form Requests + Actions** et non Livewire (ADR-47 : Livewire exige session et CSRF, contraire à D-09) ; références `MSG/ADH/DON`, page de remerciement signée, accusés |
| 6.2 Antispam | Fait | Honeypot + délai 2 s (D-02), jeton signé à usage unique (ADR-46), limitation par IP (5/h) et par adresse (3/jour), repli HTML sans JavaScript ; pas de Turnstile |
| 6.3 Consentement | Fait | `consents` lié à la version de la politique ; `retention_until` (illimitée par défaut, D-08) ; IP seulement sous forme d'empreinte salée |
| 6.4 E-mails | Fait | Accusés (contact en option), notification interne sans contenu (cloche + e-mail si `BESYP_ADMIN_NOTIFY_EMAIL`), confirmation de lettre d'information (lien signé 48 h), activation de compte membre, e-mail au donateur ; gabarit de marque ; mailer `log` en local |
| 6.5 Pages | Fait | Résultat, confirmation, lien expiré, désinscription (POST sur lien signé), repli `/newsletter` |
| 6.6 Textes légaux v2 | Partiel | Brouillons v2 (confidentialité, cookies) jamais publiés, points ouverts en `<mark>` ; **interrupteur des formulaires** (administration > Formulaires publics) ; validation par le client/juriste : **Q-14 toujours ouverte** |
| 6.7 Tests TP-FORM | Fait | `tests/Feature/Phase6` (voir DECISIONS et rapport) |
| Inscription ouverte des membres | Fait | Rôle `membre`, e-mail vérifié par lien signé à usage unique, mot de passe choisi à l'activation (ADR-49) ; l'espace membre reste la phase 8 bis |
| Dons (D-06, déplacé de la phase 8 pour sa part « enregistrement ») | Fait | `record_only`, journal en ajout seul, statuts, rapprochement manuel, export CSV, fonds (CRUD), attestation PDF non fiscale (dompdf), vérification publique, montants XOF entiers paramétrables (vides par défaut), coordonnées de paiement non publiées |
| Passerelles | Squelettes | KKiaPay, FedaPay, PayPal NON actives, testées avec `Http::fake`, webhooks signés, clés par `.env`, aucun secret en dépôt ; PayPal ne gère pas le XOF |

**Non fait / à valider** : validation des textes légaux v2 et durées de conservation (Q-14, D-08) avant ouverture des formulaires en production ; mentions de l'attestation (comptable) et réglages `legal.*` (enregistrement, représentant, signataire) ; montants XOF suggérés (BESYP) ; activation réelle et vérification des API des passerelles avec comptes réels (PayPal : décision de conversion) ; listes d'administration des messages, adhésions et abonnés (phases 7 et 8), validation d'une adhésion et création de la fiche `members` ; espace membre (phase 8 bis) ; envoi réel d'e-mails (SMTP de recette) ; mention « reçu fiscal » du texte importé de la page Faire un don (D-07) ; test automatisé axe-core non installé : accessibilité contrôlée par tests de balisage et en navigateur ; envoi des campagnes de lettre d'information (phase 8).

## Mise à jour du 9 décembre 2026 : avancement de la phase 7 (tableau de bord, socle et modules de contenu)

**Phase 7 : réalisée dans son périmètre local** (décisions ADR-52 à ADR-58 dans DECISIONS.md §11).

| Tâche | État | Détail |
|---|---|---|
| 7.1 Composants communs | Fait | Trait `WithDataTable` (recherche, tri en liste blanche, filtres dans l'URL, pagination, sélection, états vide), composant générique `ResourceManager` (fenêtre de saisie pilotée par la définition des champs, actions groupées, ordre, publication, suppression logique/restauration), sélecteur de médias, éditeur de texte riche limité sans dépendance + `HtmlSanitizer` (profils `rich` et `section`), confirmations SweetAlert2 et toasts existants |
| 7.2 Médiathèque | Fait | Envoi JPEG/PNG/WebP, WebP 1600 px, EXIF supprimé, variantes en file, alt et titre obligatoires, licence, usages, suppression refusée si utilisé, restauration |
| 7.3 Pages et sections | Fait, avec écart | Liste, informations générales, **éditeur de sections** (contenu HTML assaini, ancre, variante, visibilité, ordre), révisions (30) avec retour arrière, aperçu signé 30 min, publication programmée (`besyp:publish-scheduled`). **Écart** : pas de formulaire par type de section (le contenu importé est du HTML) |
| 7.4 Navigation, pied de page, Paramètres | Fait, avec écart | En-tête, bouton, « Nos actions », liens légaux, phrase de présentation, adresse, e-mail, droits lus en base ; écran Paramètres (organisation, pied de page, liens) ; réseaux sociaux ; redirections. **Restent dans le gabarit** : téléphones cliquables, icônes sociales, galerie |
| 7.5 Modules | Fait, avec écart | Événements, Actualités (articles, catégories, affiches), FAQ, Programmes, Équipe, Partenaires, Témoignages, Chiffres. **Écart** : programmes, équipe, partenaires, témoignages ne pilotent pas encore l'affichage public (sections HTML) ; les cartes de la page Événements et de l'accueil sont du HTML de section : un nouvel événement a sa fiche, son plan de site et sa place dans « autres événements », pas sa carte de liste |
| 7.6 Cache et « non publié » | Fait | Invalidation à chaque enregistrement (dont navigation) ; indicateur = brouillons et programmés (tableau de bord) |
| 7.7 Tableau de bord | Fait | Chiffres du site, contenus par statut, modifications non publiées, qualité (alt manquants, licences, SEO, images), dernières actions (droit `activity.view`) |
| 7.8 Utilisateurs, rôles, journal | Fait | Utilisateurs et rôles (phase 1), **journal d'activité** : filtres, champs sans valeurs, export CSV (`activity.export`), journalisé |
| 7.9 Tests | Fait | `tests/Feature/Phase7` : assainisseur, modules (création, édition, validation, rôles, suppression, restauration, journal), reflets sur le site public, médiathèque, révisions et aperçu, tableau de bord et journal, matrice des routes par rôle, listes en lecture seule |
| Reliquats des phases 5 et 6 | Fait | Écran de redirections ; listes d'administration (lecture seule) des messages de contact, adhésions et abonnés, données masquées selon le rôle |

**Non fait / à valider** : ~~relier Programmes, Équipe, Partenaires, Témoignages et les cartes d'événements à l'affichage public~~ (fait en phase 8, ADR-71) ; formulaires par type de section ; téléphones cliquables et icônes sociales du pied de page ; `queue:work` et `schedule:run` à planifier en production (variantes d'images, publication programmée) ; traitement des messages, adhésions, abonnés (phase 8) ; éditeur riche à tester avec lecteurs d'écran (phase 10).

## Mise à jour du 10 décembre 2026 : avancement de la phase 8 (tableau de bord, relations et conformité)

**Phase 8 : réalisée dans son périmètre local** (décisions ADR-59 à ADR-71 dans DECISIONS.md §12). Décisions du client appliquées en plus du plan : site public relié aux fiches (ADR-71, EC-13 à EC-15) ; exceptions Larastan maintenues (dette notée pour la phase 10).

| Tâche | État | Détail |
|---|---|---|
| 8.1 Adhésions et membres | Fait | Liste (indicateurs, filtres, actions groupées, export), fiche en 5 onglets (demande, échanges, notes, consentement, historique), machine à états testée, refus avec motif, création automatique de la fiche membre, réponses par e-mail avec modèles, membres (création manuelle, fin d'adhésion, effacement) |
| 8.2 Dons | Fait | Fiche du don (5 onglets), onglet **Rapport** par période (nombre, montants confirmés, modes, mois) et export CSV des agrégats ; confirmation, reçu et rapprochement existaient (phase 6) |
| 8.3 Messages | Fait | Boîte de réception (filtres, indicateurs, lu / indésirable / archivé groupés), fiche (message, réponse, notes, conservation), demande de droits depuis un message |
| 8.4 Newsletter | Fait, sans campagnes | Inscrits (renvoi de confirmation, désinscription, suppression, export des confirmés), réglages (expéditeur, introduction, validité du lien). **Campagnes (Could) non faites** |
| 8.5 Conformité | Fait | Versions des textes légaux (brouillon, comparaison, publication avec mot de passe et contrôles bloquants), inventaire des cookies qui alimente la politique, bandeau (textes, durée), consentements agrégés + recherche par e-mail, registre des droits, conservation (durées, échéances, exécution à blanc) |
| 8.6 Purge | Fait | `besyp:purge-expired [--dry-run]`, planification quotidienne, rapport mensuel, notifications d'échéance ; sans effet tant que les durées restent illimitées (D-08) |
| 8.7 Tableau de bord | Fait | KPI par rôle, file à traiter, courbe à 12 semaines, échéances, santé, alerte « un seul super-administrateur », cache 5 minutes |
| 8.8 SEO et santé | Fait, avec écarts | Valeurs par défaut, sitemap, audit exportable ; santé (système, tâches, caches). **Non faits** : sauvegardes, mode maintenance, image sociale par défaut modifiable |
| 8.9 Exports | Fait | Mot de passe, lien signé 10 minutes à usage unique, formules neutralisées, journal sans donnée personnelle |
| 8.10 Tests | Fait | `tests/Feature/Phase8` (machine à états, IDOR, matrice des rôles sur chaque route, journal sans donnée personnelle, purge à échéance simulée, exports, textes légaux, tableau de bord) |
| Site relié aux fiches | Fait | Programmes, Équipe, Partenaires, Témoignages, cartes d'événements : `DynamicSections` ; parité Playwright 0,3 % conservée ; bandeaux d'avertissement retirés |

**Non fait / à valider** : campagnes de lettre d'information ; sauvegardes et mode maintenance ; durées de conservation (D-08 : aucune purge réelle avant validation) et leur édition depuis l'écran ; validation des textes légaux v2 (Q-14) avant de publier ; modèles de réponse e-mail à faire relire par BESYP ; consentement de portrait non exigé à l'affichage de l'équipe ; espace membre (phase 8 bis) ; envoi réel d'e-mails (SMTP de recette) ; `schedule:run` à planifier chaque minute en production (purge, échéances, rapport) ; revue lecteur d'écran (phase 10).

**Résultats réels (10 décembre 2026)** : `bash scripts/ci-local.sh` en entier après le dernier correctif : Pint, Larastan (0 erreur), extraction du statique `--check`, PHPUnit **475 tests, 6 336 assertions, tous verts**, composer audit et npm audit (0 vulnérabilité), build Vite : tout vert. Vérification Chrome réel (Playwright, `channel=chrome`) de 21 écrans de la phase 8 à 1440, 1024, 768 et 390 px : aucun débordement horizontal (un débordement à 1024 px de l'écran Santé a été corrigé), un seul `h1` par page, aucune erreur de console. Parité Playwright du site relié aux fiches : 47 comparaisons sur 48 sous 0,3 % au premier passage (accueil à 390 px à 0,313 % sous charge), puis 4 largeurs de l'accueil toutes conformes (0,006 à 0,011 %). Correctifs trouvés par la CI : filtre de dates du journal d'activité (bornes comparées en UTC alors que les dates sont stockées dans le fuseau de l'application, visible entre 23 h et minuit) ; colonne `contact_messages.anonymized_at` manquante.

## Mise à jour du 10 décembre 2026 : avancement de la phase 9 (performance)

**Phase 9 : réalisée dans son périmètre local** (décisions ADR-72 à ADR-80 dans DECISIONS.md §13). Mesures faites sur un Apache 2.4 réel (Laragon) avec PHP 8.3, OPcache et configuration en cache, pas sur le serveur intégré de PHP ; machine partagée avec d'autres traitements (voir « limites »).

| Tâche | État | Détail |
|---|---|---|
| 9.1 Mesures de base | Fait, avec écart | Lighthouse 12.8.2 mobile et bureau (`tests/Perf/lighthouse.py`). **Avant** (accueil mobile, sans compression ni cache) : Performance 66, LCP 3,1 s, TBT 940 ms, 804 Ko, 26 requêtes. WebPageTest **non utilisé** (service externe, ADR-80) : remplacé par un profil de réseau limité émulé (`tests/Perf/nav.py`) |
| 9.2 Cache et compression | Fait | `.htaccess` : Brotli/Deflate, `immutable` un an sur `/build/assets`, un mois sur images ; cache de contenu : `null` retenu, redirections, médias (index), menus, réseaux sociaux, fonds, cookies lus dans le cache. **Écart** : pas de validation ETag de l'HTML (ADR-72) |
| 9.3 Images et polices | Fait | LCP préchargé (`LcpPreload`), images déjà en WebP/`srcset`/`sizes`/`lazy` (contrôle automatique des poids : 150 Ko ≤ 640 px, 250 Ko au-delà) ; police latine préchargée, `latin-ext` par `unicode-range` |
| 9.4 JavaScript | Fait, avec écart | 3,2 Ko gzip au chargement ; SweetAlert2 (JS et CSS) retiré du site public ; **Livewire à la demande** (ADR-75) : Livewire CSP seul = 100 Ko gzip, budget de 90 Ko inatteignable en totalité ; une feuille CSS par famille (6 requêtes en moins) |
| 9.5 SQL et connexion | Fait | Accueil à froid 15 requêtes (43 avant : N+1 sur les médias supprimé), pages à chaud 0 (article : 2) ; test `preventLazyLoading` ; connecteur à reprise + page 503 `Retry-After` |
| 9.6 Charge et réseau limité | Fait, résultat partiel | Voir résultats : 0 erreur 5xx, 429 au-delà du seuil, **p95 au-dessus du seuil sur la machine de mesure** |
| 9.7 Navigation | Fait | `wire:navigate.hover` conservé (Livewire chargé à la première activité) ; mesure : médiane 116 ms |

**Résultats réels (10 décembre 2026)**

- Lighthouse mobile (émulation Lighthouse, 4x CPU, Slow 4G), médiane de 3 exécutions pour l'accueil, 1 exécution pour les autres pages : accueil **Performance 93, LCP 2,79 s, TBT 178 ms** (les exécutions isolées vont de 70 à 99 et de LCP 2,0 à 2,9 s selon la charge de la machine : **LCP ≤ 2,0 s et TBT ≤ 150 ms non tenus de façon stable sur l'accueil**) ; les 11 autres pages : Performance 97 à 100, LCP 1,67 à 1,97 s, TBT 14 à 177 ms (contact 154 ms, actions 177 ms : au-dessus de 150 ms), Accessibilité 100, Bonnes pratiques 100 (96 sur Actualités), CLS 0. Poids de l'accueil : 387 Ko transférés, 19 requêtes.
- Lighthouse bureau : Performance 99 à 100, LCP 0,41 à 0,71 s, CLS 0 à 0,033, sur **8 pages sur 12** (accueil, Qui sommes-nous, Actions, Devenir membre, Cookies, Événement, Contact, Actualités mesurées ; Événements, Faire un don, Mentions légales, Confidentialité : l'exécution n'a pas rendu de mesure valable sur la machine saturée, **non mesurées**).
- SEO : 69 à cause de `is-crawlable` et `robots.txt` hors production (voir ADR-41) ; sans ces deux audits, tous les autres audits SEO sont verts.
- `tests/Perf/nav.py` : navigation interne 76 à 225 ms (médiane 116 ms ; une mesure isolée à 3,2 s a été vue une fois et ne s'est pas reproduite), même document, aucune feuille ni script nouveau (la feuille de l'autre famille est chargée une fois au premier passage) ; réseau limité 3G rapide : titre visible en 1,1 s ; `load` bureau 230 à 410 ms, mobile Fast 4G 555 à 650 ms sur les 12 pages.
- `tests/Perf/load.py` 50 utilisateurs, 45 s : 1 777 requêtes, **0 erreur 5xx**, p50 199 ms, **p95 2 082 ms (seuil 1 500 ms non tenu sur cette machine)**, p99 2 718 ms ; rafale vers le formulaire de lettre d'information : 5 acceptés puis 429. Le client et le serveur partageaient les cœurs avec d'autres traitements : à refaire sur la recette (TP-CHARGE-01 reste ouvert ; l'administration (10 utilisateurs) et le test de 10 minutes n'ont pas été joués).
- Parité Playwright sur le commit final : **47 comparaisons sur 48 sous 0,3 %** au premier passage (accueil à 390 px à 0,313 %, comme en phase 8) puis les 4 largeurs de l'accueil conformes au second passage (0,138 / 0,172 / 0,190 / 0,289 %). Les écarts restants de l'accueil viennent des libellés des cartes d'événements (EC-13), pas de la phase 9. `new_pages.py` : conforme (le test joue maintenant un mouvement de souris avant de cliquer, Livewire étant à la demande).

**Essayé et retiré** : `content-visibility:auto` sur les sections hors écran (TBT de l'accueil ≈ 100 ms) : fait échouer la parité sur 3 pages (hauteur de page 4 465 px au lieu de 4 426 px), ADR-76.

**Non fait / à valider** : LCP et TBT de l'accueil mobile à confirmer sur la recette (hébergement réel, machine non saturée) ; p95 de TP-CHARGE-01 et essais de l'administration ; WebPageTest (remplacé) ; HTML validable (ADR-72) ; budget de 90 Ko de NFR-PERF-07 compris comme « JS au chargement » (ADR-75) : **à valider par le client / l'équipe technique** ; `OPcache` à vérifier chez l'hébergeur ; mesure Brotli (extension absente de l'hébergeur : Deflate prend le relais) ; tests de la phase 8 sur l'administration : le gabarit d'administration n'a pas été modifié, la série d'écrans n'a donc pas été rejouée dans Chrome ; alt du portrait 1 de l'équipe (EC-14, « Portrait de le responsable… » : en attente du nom de la personne, client) non traité car hors plan de la phase 9.

**CI locale (10 décembre 2026, `bash scripts/ci-local.sh` en entier après le dernier correctif de code)** : Pint, Larastan (0 erreur), extraction du statique `--check`, build Vite (désormais **avant** PHPUnit, les tests de budget lisent le manifeste), PHPUnit **494 tests, 7 011 assertions, tous verts** (dont `tests/Feature/Phase9` : budget de requêtes SQL et N+1, `.htaccess`, budgets des fichiers construits, Livewire inerte, LCP préchargé, reprise de connexion, cache de contenu), composer audit et npm audit : tout vert. Une première exécution avait échoué sur un test de la phase 8 (le tableau de cookies est maintenant lu dans le cache : le test faisait une mise à jour SQL en masse sans passer par le modèle ; corrigé en vidant le cache comme le fait l'écran d'administration) et sur un démarrage de Larastan non reproductible (réussi seul puis en CI). La durée de PHPUnit (65 min) vient d'une machine saturée par d'autres traitements. Les modifications de documentation de cette section ont été écrites après cette exécution. Navigateur : parité, pages nouvelles et navigation joués dans Chrome réel sur le code final (aucun débordement horizontal à 1440, 1024, 768 et 390 px sur les 12 pages comparées et les pages nouvelles).

**Processus parasites** : PID 2936 (`php -S 8102`), 43532 et 47324 signalés au départ, non touchés ; d'autres sessions lançaient en même temps Lighthouse, Pest et des serveurs PHP sur la machine, ce qui explique la dispersion des mesures.

## Mise à jour du 10 décembre 2026 : passage qualité avant publication

Décisions : DECISIONS.md §14 (validations de l'utilisateur : ADR-75, ADR-72, ADR-76) et §15 (ADR-81 à ADR-83).

**Vérifié en Chrome réel (Playwright, axe-core WCAG 2.2 AA + bonnes pratiques)** : 16 pages publiques aux 4 largeurs (1440, 1024, 768, 390) et 46 écrans d'administration à 1440 et 390 px, avec un compte jetable `*.invalid` supprimé ensuite : aucun débordement horizontal, un seul h1 et aucun saut de niveau de titre, aucune image sans `alt`, canonical et Open Graph présents, console sans erreur, aucun cookie posé sur le site public (formulaires compris), menu burger, FAQ, validation des formulaires et indicateur de focus (25 tabulations à 390 et 1440 px) conformes. Crawl interne : 48 liens publics et 76 liens d'administration distincts, **aucun lien cassé, aucune redirection parasite**. HTML5 : html-validate 9 sur 13 pages.

**Corrigé** : nom accessible du bouton du menu du compte (mobile), identifiant en double, zones défilantes inaccessibles au clavier, landmark sans nom propre, avertissements SweetAlert2, cibles des petits boutons, `</source>` et `<th>` sans `scope` du contenu importé, jeton `autocomplete` invalide du leurre. Test de parité : EC-13 inscrit dans le test (voir `tests/Parity/README.md`).

**Mesures relancées** : parité Playwright **48 comparaisons sur 48 sous 0,3 % en une seule passe** sur le code final (accueil 0,128 / 0,159 / 0,176 / **0,269 %** à 390 px) ; pages nouvelles et navigation conformes ; Lighthouse 12.8.2 sous Apache + OPcache (médiane de 3) : Événements mobile 100/100/100, LCP 1,92 s, TBT 0 ms ; Faire un don 98/100/100, LCP 1,67 s, TBT 128 ms ; Mentions légales 99/100/100, LCP 1,89 s ; Confidentialité 100/100/100, LCP 1,69 s ; bureau 100 partout, CLS <= 0,010. Historique git complet (9 commits) : aucun secret ; `composer audit` et `npm audit` : 0 vulnérabilité.

**CI locale (`bash scripts/ci-local.sh` en entier après le dernier correctif)** : Pint, Larastan (0 erreur), extraction `--check`, build Vite, PHPUnit **495 tests, 7 014 assertions, tous verts**, composer audit, npm audit : tout vert.

**Restes** : voir le rapport de la passe (cibles de 24 px des liens téléphone/WhatsApp empilés, TBT de l'accueil mobile, dette Larastan, TP-CHARGE-01 sur la recette, décisions du client).
