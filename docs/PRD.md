# PRD : Product Requirements Document

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026 · Voir [BRS](BRS.md) pour le besoin métier.

## Sommaire

1. [Vision](#1-vision)
2. [Problème et opportunité](#2-problème-et-opportunité)
3. [Personas](#3-personas)
4. [Parcours clés](#4-parcours-clés)
5. [Fonctionnalités et priorités MoSCoW](#5-fonctionnalités-et-priorités-moscow)
6. [Principes produit](#6-principes-produit)
7. [Indicateurs de succès (KPI)](#7-indicateurs-de-succès-kpi)
8. [Jalons de livraison](#8-jalons-de-livraison)
9. [Hors périmètre](#9-hors-périmètre)
10. [Questions ouvertes](#10-questions-ouvertes)

---

## 1. Vision

> Un site vitrine rapide, beau et sûr, que l'équipe de BESYP fait vivre seule, et qui transforme chaque visite en lien durable (adhésion, don, message, inscription) sans jamais exposer les personnes qui nous écrivent.

Le public voit exactement le site validé (`besyp-refonte`). Derrière, le personnel dispose d'un tableau de bord pour publier, répondre et piloter, avec la sécurité attendue pour des données sensibles.

## 2. Problème et opportunité

| Problème actuel | Conséquence | Réponse du produit |
|---|---|---|
| Contenu figé dans du HTML | Dépendance à un développeur pour une faute de frappe | Édition des pages, sections, événements, FAQ, équipe depuis l'administration |
| Formulaires par `mailto:` | Demandes perdues, aucun suivi, abandon si pas de messagerie configurée | Formulaires enregistrés en base, accusé de réception, statuts |
| Aucun pilotage | Pas de chiffres sur les adhésions, dons, messages | Tableau de bord d'indicateurs |
| Textes légaux « rien n'est enregistré » | Faux dès qu'on enregistre | Versionnage légal, consentement tracé, purge automatique |
| Lien mort vers les actualités, chiffres contradictoires | Crédibilité | Page Actualités, référentiel unique de chiffres |
| Lenteur et rechargements | Abandon sur mobile à débit limité | Navigation sans rechargement, images adaptatives, cache |

## 3. Personas

### 3.1 Visiteur (public)

- **Qui** : personne curieuse, étudiante, journaliste, partenaire potentiel, mais aussi personne LGBTIQ cherchant de l'aide ; majoritairement sur mobile, réseau limité, parfois sur appareil partagé.
- **Besoins** : comprendre qui est BESYP, trouver l'alerte GANXÔ ou une aide, savoir où et comment contacter, être rassurée sur la confidentialité.
- **Peurs** : être tracée, fichée, exposée ; pages lentes ou lourdes.
- **Attentes produit** : pas de cookie publicitaire, pas de traceur tiers, contenu lisible, contact simple, aucune obligation de créer un compte.

### 3.2 Membre ou donateur (public, via formulaires)

- **Qui** : personne qui veut adhérer (profil, centres d'intérêt, motivations) ou soutenir (montant, mode de paiement).
- **Besoins** : formulaire court et clair, savoir ce qui sera fait de ses données, recevoir un accusé de réception et une réponse humaine.
- **Attentes produit** : champs minimaux, consentement compréhensible, référence de demande, possibilité de demander la suppression de ses données.

### 3.3 Éditeur (personnel : communication)

- **Qui** : responsable communication ou bénévole habilité, peu technique.
- **Besoins** : modifier un texte, remplacer une photo, publier un événement ou une affiche, corriger la FAQ ; voir un aperçu avant de publier.
- **Attentes produit** : écrans guidés, champs étiquetés en français, impossibilité de « casser » la mise en page (sections à champs, pas de HTML libre non filtré), confirmations et annulation, aide contextuelle.
- **Limites** : ne voit pas les données personnelles des demandeurs.

### 3.4 Administrateur (personnel : direction, gestion)

Deux profils : **administrateur de gestion** (adhésions, dons, messages, newsletter, paramètres) et **super-administrateur** (utilisateurs, rôles, journal, sécurité).

- **Besoins** : traiter chaque demande dans les délais, suivre les chiffres, gérer les accès du personnel, prouver la conformité, exporter.
- **Attentes produit** : tableau de bord, files de traitement, notifications, recherche et filtres, export, journal fiable, double authentification.
- **Risque assumé** : un compte administrateur volé est le pire scénario (RK-01) ; d'où 2FA obligatoire, sessions courtes, confirmation de mot de passe sur actions sensibles.

Rôles et permissions détaillés : `docs/instructions/ROLES_ET_PERMISSIONS`.

## 4. Parcours clés

| ID | Parcours | Étapes principales | Résultat |
|---|---|---|---|
| PJ-01 | Découvrir BESYP | Accueil, Qui sommes-nous, Actions et programmes, Événements ; navigation sans rechargement | Compréhension, confiance |
| PJ-02 | Demander de l'aide | Accueil (bandeau d'appel), bouton « Signaler un cas » (service Ganho, nouvel onglet), FAQ | Orientation vers le bon service |
| PJ-03 | Adhérer | Devenir membre, formulaire, consentement, accusé avec référence ; côté personnel : file « nouvelles demandes », traitement, acceptation | Fiche membre |
| PJ-04 | Donner | Faire un don, choix du mode et du montant, accusé ; côté personnel : contact, coordonnées de paiement, confirmation, reçu | Don confirmé |
| PJ-05 | Écrire | Page Contact, motif, message, accusé ; côté personnel : lecture, réponse | Réponse humaine |
| PJ-06 | S'informer | Inscription newsletter, e-mail de confirmation, confirmation | Inscrit confirmé |
| PJ-07 | Publier un contenu | Connexion + 2FA, module, brouillon, aperçu, publication | Contenu en ligne, cache invalidé |
| PJ-08 | Gérer un compte du personnel | Invitation, activation, 2FA, attribution de rôle ; retrait de l'accès | Accès maîtrisé |
| PJ-09 | Exercer ses droits | Demande par e-mail ou formulaire, enregistrement au registre, traitement avant 1 mois | Données corrigées ou supprimées |
| PJ-10 | Auditer | Journal d'activité filtré, export | Preuve de traçabilité |

## 5. Fonctionnalités et priorités MoSCoW

Les identifiants F-xxx renvoient aux exigences métier (BR) et aux écrans (FRS).

### 5.1 Must (indispensable à la mise en production)

| ID | Fonctionnalité | BR | FRS |
|---|---|---|---|
| F-001 | Site public à l'identique : accueil, Qui sommes-nous, Actions et programmes, Événements + 3 pages d'événement, Devenir membre, Faire un don, 3 pages légales, 404 | BR-001 | FRS-PUB |
| F-002 | Navigation `wire:navigate` sans rechargement, préchargement au survol, bandeau cookies et en-tête persistants | BR-015 | FRS-PUB-NAV |
| F-003 | Import des contenus par seeders (extraction automatisée) | BR-002 | BASE_DE_DONNEES §7 |
| F-004 | Page Contact et formulaire de contact en base | BR-004 | FRS-FORM-CONTACT |
| F-005 | Formulaire d'adhésion en base | BR-004, BR-008 | FRS-FORM-ADHESION |
| F-006 | Formulaire de don (intention) en base | BR-004, BR-009 | FRS-FORM-DON |
| F-007 | Antispam : honeypot, temps minimal, limitation, jeton | BR-005 | SRS-SEC |
| F-008 | Consentement, versions légales, purge automatique | BR-006, BR-018 | FRS-ADM-LEG |
| F-009 | Bandeau de cookies identique, inventaire éditable | BR-020 | FRS-ADM-LEG |
| F-010 | Authentification d'administration, 2FA obligatoire, invitations, rôles, permissions | BR-012 | FRS-ADM-USR |
| F-011 | Journal d'activité sans données personnelles | BR-013 | FRS-ADM-LOG |
| F-012 | Tableau de bord d'indicateurs | BR-011 | FRS-ADM-DASH |
| F-013 | Modules d'édition : pages et sections, événements, programmes et actions, FAQ, équipe, témoignages, partenaires, chiffres, navigation et pied de page | BR-003 | FRS-ADM-* |
| F-014 | Médiathèque avec variantes WebP, alt et titre obligatoires | BR-019 | FRS-ADM-MED |
| F-015 | Traitement des adhésions et membres | BR-007, BR-008 | FRS-ADM-MBR |
| F-016 | Traitement des messages de contact | BR-007 | FRS-ADM-MSG |
| F-017 | SEO dynamique : balises, Open Graph et Twitter, JSON-LD, fil d'Ariane, sitemap, robots, redirections 301 | BR-014, BR-017 | SRS-SEO, FRS-ADM-SEO |
| F-018 | Pages d'erreur au design du site | BR-021 | FRS-PUB-ERR |
| F-019 | Paramètres (coordonnées, e-mails de notification, rétention, textes du bandeau) | BR-003 | FRS-ADM-SET |
| F-020 | Sauvegarde et restauration documentées | BR-022 | PLAN_IMPLEMENTATION |
| F-021 | Performance et accessibilité atteintes (budgets, audits) | BR-015, BR-016 | NFRS |

### 5.2 Should (attendu pour la v1 si le temps le permet, sinon v1.1)

| ID | Fonctionnalité | BR |
|---|---|---|
| F-030 | Suivi des dons : statuts, montant confirmé, reçu | BR-009 |
| F-031 | Newsletter : double opt-in, désinscription, export | BR-010 |
| F-032 | Actualités et affiches : page publique, 14 affiches importées, articles | BR-024 |
| F-033 | Registre des demandes de droits avec échéance | BR-025 |
| F-034 | Aperçu avant publication et révisions de pages | BR-026 |
| F-035 | Notifications internes (cloche) et e-mails d'alerte aux responsables | BR-007 |
| F-036 | Notes internes, affectation, modèles de réponse | BR-007 |
| F-037 | Exports CSV (adhésions, dons, messages, inscrits) avec permission dédiée | BR-007 |
| F-038 | Manifeste d'application web (installable) dynamique | BR-015 |

### 5.3 Could (si le budget le permet)

| ID | Fonctionnalité | BR |
|---|---|---|
| F-050 | Audit SEO et qualité planifié dans l'administration | BR-027 |
| F-051 | Campagnes de newsletter depuis l'administration | BR-028 |
| F-052 | Sitemap d'images | BR-014 |
| F-053 | Statistiques d'audience respectueuses (sans cookie, auto-hébergées, agrégées) | OBJ-08 |
| F-054 | Calendrier visuel des événements, export iCal | BR-003 |
| F-055 | Filtrage des événements par année sur la page Événements | BR-003 |

### 5.4 Won't (cette version)

Paiement en ligne ; compte membre public ; application native ; multilingue ; commentaires publics ; moteur de recherche interne public ; stockage d'alertes de victimes.

## 6. Principes produit

1. **Fidélité d'abord** : aucune amélioration visuelle spontanée ; tout écart passe par la liste d'écarts acceptés.
2. **Moins de données, moins de risques** : ne collecter que ce qui sert ; chiffrer ; purger.
3. **Aucun traceur tiers** : pas d'analytics externe, pas de police externe, pas de captcha tiers.
4. **Accessible par conception** : clavier, contrastes, libellés, focus visibles, cibles tactiles (cf. `UI_UX_DESIGN_SYSTEM`).
5. **Sobriété** : peu de JavaScript, images adaptatives, cache serveur.
6. **Le contenu appartient à l'association** : tout texte visible est éditable ou paramétrable, rien de « codé en dur » sauf libellés d'interface techniques.
7. **Dégradation gracieuse** : le site public reste lisible et navigable sans JavaScript ; les formulaires ont une alternative (téléphone, WhatsApp, e-mail).

## 7. Indicateurs de succès (KPI)

### 7.1 Produit et métier (mesurés depuis la base, sans traceur)

| KPI | Cible indicative | Source |
|---|---|---|
| Demandes d'adhésion par mois | Référence à établir sur 3 mois, puis objectif fixé par la direction | `membership_applications` |
| Taux de traitement des demandes sous 5 jours ouvrés | ≥ 90 % | statuts et dates |
| Messages de contact sans réponse > 5 jours | 0 | `contact_messages` |
| Inscrits newsletter confirmés / inscriptions | ≥ 70 % | `newsletter_subscribers` |
| Intentions de don converties en dons confirmés | Suivi, cible à fixer | `donation_intents` |
| Contenus modifiés par l'équipe sans développeur | 100 % des modules | journal d'activité |

### 7.2 Qualité technique

| KPI | Cible | Méthode |
|---|---|---|
| Lighthouse (performance, accessibilité, bonnes pratiques, SEO) | > 90 chacun, cible 95+ ; SEO 100 | Lighthouse CI mobile et bureau |
| LCP / CLS / INP | ≤ 2,0 s / ≤ 0,05 / ≤ 200 ms | laboratoire + mesure réelle optionnelle |
| Chargement complet de page (réseau rapide 4G simulé) | < 2 s | PLAN_DE_TESTS |
| Parité visuelle | écart de pixels sous le seuil sur 4 largeurs × toutes les pages | tests Playwright |
| Violations d'accessibilité automatiques | 0 (critique ou sérieuse) | axe-core |
| Liens cassés | 0 | crawl |
| Couverture de tests | ≥ 80 % lignes sur Actions/Policies/Requests ; 100 % des parcours critiques | Pest/PHPUnit |
| Incidents de sécurité de la classe besypo (accès sans authentification, IDOR, XSS) | 0 | PLAN_DE_TESTS TP-SEC |

### 7.3 Conformité

| KPI | Cible |
|---|---|
| Soumissions avec consentement tracé | 100 % |
| Données purgées à l'échéance | 100 % (commande planifiée, rapport mensuel) |
| Comptes du personnel avec 2FA active | 100 % |
| Demandes de droits traitées sous 1 mois | 100 % |

## 8. Jalons de livraison

Détail dans [PLAN_IMPLEMENTATION](PLAN_IMPLEMENTATION.md).

| Jalon | Contenu | Critère de passage |
|---|---|---|
| J1 Socle et authentification | Phases 0 à 2 | Connexion + 2FA fonctionnelle, CI verte |
| J2 Contenus et site à l'identique | Phases 3 à 5 | Parité visuelle validée, seeders idempotents |
| J3 SEO et formulaires | Phases 6 et 7 | Audit SEO vert, formulaires en base testés |
| J4 Tableau de bord complet | Phase 8 | Tous les modules recettés |
| J5 Qualité | Phases 9 à 11 | Performance, accessibilité, recette client |
| J6 Mise en production | Phase 12 | Durcissement, sauvegarde, plan de retour arrière ; dépôts GitHub traités ensuite |

## 9. Hors périmètre

Voir BRS §4.2. Les services Ganho (alerte VBG, forum) restent distincts ; le site n'en reprend que des liens.

## 10. Questions ouvertes

Les questions Q-01 à Q-14 du [BRS §11](BRS.md#11-questions-ouvertes) restent ouvertes. Questions produit complémentaires :

| ID | Question | À trancher par |
|---|---|---|
| QP-01 | Faut-il un tableau de bord de statistiques d'audience (F-053), compte tenu de l'engagement « aucun outil de mesure » de la politique de cookies actuelle ? | Direction, juriste |
| QP-02 | Les éditeurs peuvent-ils publier seuls ou une relecture par un administrateur est-elle obligatoire (RG-06) ? | Direction |
| QP-03 | Souhaite-t-on un mode « urgence » de l'accueil (bandeau d'information temporaire, ex. campagne du 1er décembre) ? | Communication |
