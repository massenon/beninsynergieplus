# BRS : Business Requirements Specification

Projet **besyp-laravel** : site public et tableau de bord d'administration de Bénin Synergies PLUS (BESYP)
Version 1.0 du 7 décembre 2026 · Statut : cadrage, à valider par le client

## Sommaire

1. [Objet et contexte](#1-objet-et-contexte)
2. [Parties prenantes](#2-parties-prenantes)
3. [Objectifs métier](#3-objectifs-métier)
4. [Périmètre](#4-périmètre)
5. [Règles de gestion](#5-règles-de-gestion)
6. [Exigences métier](#6-exigences-métier)
7. [Contraintes, hypothèses, dépendances](#7-contraintes-hypothèses-dépendances)
8. [Risques métier](#8-risques-métier)
9. [Anomalies relevées dans les sources](#9-anomalies-relevées-dans-les-sources)
10. [Décisions du client déjà actées](#10-décisions-du-client-déjà-actées)
11. [Questions ouvertes](#11-questions-ouvertes)
12. [Traçabilité](#12-traçabilité)

Documents liés : [PRD](PRD.md) · [SRS](SRS.md) · [FRS](FRS.md) · [NFRS](NFRS.md) · [BASE_DE_DONNEES](BASE_DE_DONNEES.md) · [PLAN_IMPLEMENTATION](PLAN_IMPLEMENTATION.md) · [PLAN_DE_TESTS](PLAN_DE_TESTS.md) · [STANDARDS_DEVELOPPEMENT](STANDARDS_DEVELOPPEMENT.md) ; documents d'instructions dans `docs/instructions/` (ROLES_ET_PERMISSIONS, UI_UX_DESIGN_SYSTEM, LAYOUT_INSTRUCTION, TOAST_INSTRUCTION, SECURITE_LOGIN, CARTOGRAPHIE_DES_MODULES, GLOSSAIRE).

---

## 1. Objet et contexte

**BESYP (Bénin Synergies PLUS)** est le premier réseau national des associations de personnes LGBTIQ au Bénin (créé en octobre 2010, enregistré le 11 novembre 2011, 50 associations affiliées, 18 952 membres déclarés). Il intervient sur la santé et la prévention VIH/IST, la lutte contre les violences basées sur le genre (VBG), le plaidoyer et les droits humains, l'autonomisation des jeunes.

Situation actuelle :

| Élément | État |
|---|---|
| Ancien site | WordPress/Elementor (dossier `besyp/`, lecture seule) |
| `besyp-site` | Refonte statique HTML + Tailwind 3.4 compilé (8 pages, source du design de base) |
| `besyp-refonte` | Refonte statique générée par `build.py` : habillage design system Ganho + arc-en-ciel LGBTQ, 13 pages (accueil, qui sommes-nous, actions et programmes, événements + 3 pages d'événement, devenir membre, faire un don, 3 pages légales, 404), sitemap, robots, bandeau de cookies |
| Formulaires | Aucun serveur : l'envoi ouvre un `mailto:` vers l'adresse de contact de l'association. Aucune donnée enregistrée, aucun suivi |
| Contenu | Figé dans des fichiers HTML ; toute modification passe par un développeur |

**Problème métier** : l'association ne peut pas faire évoluer son site seule, ne suit ni ses demandes d'adhésion, ni ses intentions de don, ni ses messages (ils se perdent dans une boîte e-mail), et ne peut pas démontrer sa conformité en matière de données personnelles pour des personnes dont l'appartenance à une minorité sexuelle est une donnée sensible.

**Réponse** : convertir le site en application **Laravel + Livewire + Alpine** avec un **tableau de bord d'administration complet**, conserver **à l'identique** le rendu public de `besyp-refonte`, enregistrer les formulaires en base avec antispam, consentement et durées de conservation, et migrer les contenus existants par seeders.

## 2. Parties prenantes

| Partie prenante | Rôle dans le projet | Intérêt principal |
|---|---|---|
| Direction exécutive de BESYP | Sponsor, valide le contenu et le périmètre | Visibilité, crédibilité, maîtrise du site |
| Responsable communication | Utilisateur principal du tableau de bord (rôle éditeur) | Publier sans développeur |
| Responsables adhésions / projets | Traitent adhésions, dons, messages | Suivi fiable, aucune demande perdue |
| Juriste / personne validant les textes légaux | Valide mentions, confidentialité, cookies | Conformité, durées de conservation |
| Visiteurs, membres potentiels, donateurs | Utilisateurs du site public | Information claire, confiance, sécurité |
| Personnes en danger ou en détresse | Visiteurs particuliers | Trouver rapidement l'alerte GANXÔ / aide, sans être tracées |
| Équipe Ganho (alerte VBG, forum) | Services liés | Liens et cohérence de marque |
| Hébergeur (TrueHost) | Hébergement mutualisé probable | Contraintes techniques (PHP, MySQL, cron) |
| Équipe de développement | Réalise | Périmètre clair, critères d'acceptation |

## 3. Objectifs métier

| ID | Objectif | Indicateur de réussite |
|---|---|---|
| OBJ-01 | Rendre l'association autonome pour publier et corriger tout contenu du site | 100 % des contenus du site public éditables sans développeur (cf. FRS) |
| OBJ-02 | Ne perdre aucune demande (adhésion, don, contact) | 100 % des soumissions valides enregistrées, accusé de réception affiché, notification interne |
| OBJ-03 | Protéger des données sensibles et prouver la conformité | Durées de conservation appliquées automatiquement, consentement tracé, aucun incident de sécurité de la classe relevée sur le projet frère besypo |
| OBJ-04 | Améliorer la visibilité (référencement) et la crédibilité | SEO technique sans défaut bloquant, Lighthouse > 90 sur les 4 catégories |
| OBJ-05 | Conserver l'identité visuelle validée | Parité visuelle stricte avec `besyp-refonte` aux largeurs 1440/1024/768/390 px |
| OBJ-06 | Offrir une expérience rapide, y compris sur mobile et réseau limité | Chargement perçu < 2 s, navigation sans rechargement complet |
| OBJ-07 | Accessible à toutes et tous | WCAG 2.2 niveau AA |
| OBJ-08 | Aider à piloter l'activité | Tableau de bord avec indicateurs (nouvelles adhésions, dons, messages, état des contenus) |

## 4. Périmètre

### 4.1 Inclus

- Site public (toutes les pages de `besyp-refonte`, plus la page Contact, la page Actualités et campagnes, les pages d'erreur) en français.
- Tableau de bord d'administration : tableau de bord, pages et sections, événements, programmes et actions, actualités et affiches, FAQ, équipe, témoignages/partenaires/chiffres, médiathèque, adhésions et membres, dons, messages de contact, newsletter, pages légales et consentement cookies, SEO, navigation, utilisateurs et rôles, journal d'activité, paramètres, profil et sécurité du compte.
- Formulaires adhésion, don, contact, newsletter, enregistrés en base.
- Migration des contenus existants par seeders alimentés par extraction automatisée depuis `besyp-refonte`.
- Authentification d'administration avec double authentification, rôles et permissions, journal d'activité.
- Redirections 301 des anciennes URL (WordPress et `.html` du statique).

### 4.2 Exclus (cette version)

| Hors périmètre | Raison / suite |
|---|---|
| Paiement en ligne des dons (carte, Mobile Money automatisé, PayPal) | L'association répond personnellement avec les coordonnées de paiement ; un module de paiement est une évolution à décider (voir question Q-03) |
| Application mobile native | Le site est installable (manifeste) ; pas d'application |
| Espace membre connecté côté public | Les membres n'ont pas de compte ; seul le personnel se connecte |
| Multilingue | Contenu en français ; la structure n'empêche pas une extension future |
| Alerte VBG et forum | Services Ganho distincts (liens sortants uniquement) ; ne jamais stocker de signalements de victimes sur ce site |
| Dépôts GitHub (`massenon/beninsynergieplus`, `massenon/besypo`) | Traités à la fin, après implémentation complète : rien à prévoir avant |
| Reprise des données de l'application besypo (victimes, cas) | Autre projet ; aucune donnée de ce type ne doit entrer ici |

## 5. Règles de gestion

| ID | Règle |
|---|---|
| RG-01 | Une personne qui soumet un formulaire doit donner un consentement explicite et horodaté, lié à la version de la politique de confidentialité en vigueur. |
| RG-02 | Durées de conservation validées : **demandes et messages 3 ans après le dernier échange** ; **adhésions : durée de l'adhésion + 3 ans** ; **journaux techniques 12 mois**. À l'échéance, les données personnelles sont supprimées ou anonymisées automatiquement. |
| RG-03 | Les données relatives à l'orientation sexuelle, à l'identité de genre ou à la santé ne sont jamais demandées ; si une personne en écrit dans un champ libre, elles sont protégées (chiffrement) et jamais publiées. |
| RG-04 | Un formulaire d'adhésion ou de don n'est pas un engagement : un don n'est confirmé qu'après contact de l'association ; aucun paiement n'est prélevé par le site. |
| RG-05 | Seul le personnel autorisé accède aux données personnelles, selon son rôle ; chaque accès en lecture à une fiche personnelle est tracé. |
| RG-06 | Tout contenu publié est relu : un éditeur peut préparer (brouillon), un rôle habilité publie. |
| RG-07 | Chaque image publiée porte un texte alternatif **et** un titre. |
| RG-08 | Le site n'est pas un service d'urgence médicale : la mention figure sur les pages concernées et dans les mentions légales. |
| RG-09 | Le rouge est réservé aux alertes (bouton « Signaler un cas », rubrique d'aide) ; la charte graphique reste celle de `besyp-refonte`. |
| RG-10 | Aucune donnée personnelle réelle ne figure dans le dépôt, les seeders de démonstration ou les journaux. |
| RG-11 | Les chiffres clés (membres, associations, partenaires, années) sont saisis une seule fois et réutilisés partout. |
| RG-12 | Toute modification d'un texte légal crée une nouvelle version ; l'ancienne reste consultable ; un consentement renvoie à la version acceptée. |

## 6. Exigences métier

Priorités : M = Must, S = Should, C = Could (détail MoSCoW dans le [PRD](PRD.md)). Chaque exigence a un critère d'acceptation vérifiable.

| ID | Exigence métier | Prio | Objectif | Critère d'acceptation |
|---|---|---|---|---|
| BR-001 | Le site public reproduit à l'identique le rendu de `besyp-refonte` (mise en page, composants, couleurs, typographie, animations, états) | M | OBJ-05 | Les tests de parité aux 4 largeurs passent avec un écart de pixels inférieur au seuil du PLAN_DE_TESTS (TP-PAR) ; liste fermée des écarts acceptés (FRS §1.3) |
| BR-002 | Tous les contenus du site statique sont repris dans la base sans ressaisie manuelle | M | OBJ-01 | Les seeders sont rejouables sans doublon ; une comparaison automatique texte à texte entre l'ancien et le nouveau rendu est à zéro écart (hors écarts acceptés) |
| BR-003 | Les contenus sont modifiables depuis le tableau de bord : pages et sections, événements, programmes, actualités et affiches, FAQ, équipe, témoignages, partenaires, chiffres, navigation, pied de page, pages légales | M | OBJ-01 | Pour chaque module, un scénario de modification, publication, aperçu et retour arrière réussit sans intervention technique |
| BR-004 | Les formulaires adhésion, don, contact et newsletter enregistrent les demandes en base et affichent un accusé de réception | M | OBJ-02 | Soumission valide : fiche créée, référence affichée, notification interne ; soumission invalide : erreurs accessibles, aucune perte de saisie |
| BR-005 | Les formulaires sont protégés contre le spam et l'abus (honeypot, temporisation, limitation de débit) sans captcha tiers | M | OBJ-03 | Un robot simple est rejeté sans message d'erreur exploitable ; au-delà du seuil, réponse 429 conviviale |
| BR-006 | Consentement et conservation : chaque demande porte son consentement ; l'échéance de conservation est calculée et appliquée | M | OBJ-03 | Fiche contenant version légale acceptée et date de purge ; commande planifiée testée sur données factices |
| BR-007 | Le personnel traite les demandes : statuts, affectation, notes internes, réponse par e-mail, export, historique | M | OBJ-02 | Cycle complet nouvelle demande vers clôture réalisable depuis l'écran, tracé au journal |
| BR-008 | Adhésions : de la demande à la fiche membre (acceptation, refus avec motif, fin d'adhésion) | M | OBJ-02 | Une demande acceptée crée un membre ; la date de fin d'adhésion fixe la purge à +3 ans |
| BR-009 | Dons : suivi des intentions de don, du contact à la confirmation, avec reçu | S | OBJ-02, OBJ-08 | Statuts, montant confirmé, numéro de reçu, export ; aucune donnée bancaire stockée |
| BR-010 | Newsletter : inscription avec double confirmation, désinscription en un clic, liste exportable | S | OBJ-02 | Un inscrit non confirmé n'est jamais contacté ; le lien de désinscription fonctionne sans connexion |
| BR-011 | Le tableau de bord présente les indicateurs d'activité et la santé du site | M | OBJ-08 | Indicateurs listés en FRS-ADM-DASH ; chiffres cohérents avec les modules |
| BR-012 | L'administration est réservée au personnel invité : pas d'inscription publique, double authentification obligatoire, rôles et permissions | M | OBJ-03 | Aucune route de création de compte publique ; un compte sans 2FA configurée ne peut rien faire d'autre que la configurer |
| BR-013 | Toute action sensible est tracée (qui, quoi, quand, avant/après) sans reproduire de données personnelles dans le journal | M | OBJ-03 | Journal consultable, filtrable, exportable ; vérifié par test (aucun e-mail ni message dans les propriétés loguées) |
| BR-014 | Référencement : balises, données structurées, fil d'Ariane, plan du site et robots dynamiques, maillage interne, hiérarchie de titres stricte | M | OBJ-04 | Audit SEO automatisé sans erreur ; Lighthouse SEO > 90 (cible 100) |
| BR-015 | Performance : navigation sans rechargement, chargement rapide, images adaptatives | M | OBJ-06 | Cibles NFRS-PERF atteintes en test de laboratoire |
| BR-016 | Accessibilité WCAG 2.2 AA sur le site public et sur le tableau de bord | M | OBJ-07 | Audit automatisé sans violation ; revue manuelle clavier et lecteur d'écran réussie |
| BR-017 | Redirections : anciennes adresses WordPress et pages `.html` du statique renvoient en 301 vers les nouvelles | M | OBJ-04 | Table de redirections seedée et testée ; aucun 404 sur la liste des anciennes URL |
| BR-018 | Pages légales validées reprises, versionnées, mises à jour pour refléter l'enregistrement en base des formulaires | M | OBJ-03 | Textes validés repris à l'identique pour mentions légales ; confidentialité et cookies révisés (RG-12) et re-validés avant mise en ligne |
| BR-019 | Médiathèque : images en variantes adaptatives (WebP), texte alternatif et titre obligatoires, documents PDF | M | OBJ-04, OBJ-07 | Impossible de publier une image sans alt et titre ; variantes générées |
| BR-020 | Cookies : bandeau de consentement identique à l'existant, inventaire des traceurs éditable, aucun traceur tiers | M | OBJ-03 | Bandeau et politique cohérents avec l'inventaire réel (test automatisé) |
| BR-021 | Messages d'erreur et pages d'erreur au design du site, sans fuite technique | M | OBJ-03, OBJ-05 | 403, 404, 419, 429, 500, 503 stylées ; aucune trace de pile en production |
| BR-022 | Sauvegarde et restauration de la base et des médias, documentées et testées | M | OBJ-03 | Procédure de restauration jouée avec succès |
| BR-023 | L'application tourne sur un hébergement mutualisé standard (PHP 8.3, MySQL 8, cron) | M | contraintes | Déploiement de recette sur un environnement équivalent |
| BR-024 | Actualités et affiches : page publique des affiches et campagnes, articles éditables | S | OBJ-01 | La page `/actualites` existe (lien mort corrigé) ; 14 affiches importées |
| BR-025 | Demandes d'exercice de droits (accès, rectification, suppression) suivies avec échéance d'un mois | S | OBJ-03 | Registre avec date limite et alerte avant échéance |
| BR-026 | Prévisualisation avant publication et retour à une version antérieure d'une page | S | OBJ-01 | Aperçu par lien signé temporaire ; restauration d'une révision |
| BR-027 | Audit SEO et contrôle qualité des contenus intégrés au tableau de bord (images sans alt, pages sans description, liens cassés) | C | OBJ-04 | Rapport planifié listant les défauts |
| BR-028 | Campagnes de newsletter envoyées depuis l'administration | C | OBJ-01 | Envoi par lots aux inscrits confirmés avec lien de désinscription |

## 7. Contraintes, hypothèses, dépendances

**Contraintes** : PHP 8.3, Laravel (squelette installé : 13.45), Livewire 4 (4.4 installé), Alpine.js, Tailwind/CSS tokens existants, Vite, MySQL 8, SweetAlert2, Fortify + 2FA, spatie/permission, spatie/activitylog, Policies, Form Requests, tests. Rendu public strictement identique à `besyp-refonte`. Contenu en français. Aucun secret ni donnée personnelle réelle dans le dépôt.

**Hypothèses** : hébergement mutualisé de type cPanel (TrueHost) avec cron, sans Redis ni supervision de processus ; domaine canonique `https://beninsynergieplus.org` ; envoi d'e-mails par SMTP de l'hébergeur ou d'un service transactionnel ; langue unique.

**Dépendances** : validation des textes légaux révisés ; fourniture des coordonnées de paiement, des dates d'événements, du nom du responsable plaidoyer, de l'organigramme PDF ; licences des images de banque d'images (drapeaux, « LGBT & Proud ») ; accès à l'hébergement.

## 8. Risques métier

| ID | Risque | Impact | Parade |
|---|---|---|---|
| RK-01 | Fuite de données de personnes LGBTIQ (adhésions, dons, messages) | Très élevé : danger physique et juridique pour les personnes | Chiffrement des champs, accès par rôle, journal, minimisation, durées de conservation, 2FA, durcissement (SECURITE_LOGIN) |
| RK-02 | Écart visuel avec `besyp-refonte` | Rejet de la recette | Parité automatisée dès la phase 5, CSS repris tel quel, liste d'écarts acceptés signée |
| RK-03 | Texte légal devenu faux (« rien n'est enregistré » alors que les formulaires enregistrent) | Non-conformité | Révision des textes (BR-018) avant ouverture des formulaires |
| RK-04 | Perte de référencement lors du changement d'adresses | Baisse de trafic | Redirections 301 (BR-017), sitemap, vérification en recette |
| RK-05 | Contenus incohérents repris tels quels (chiffres 50+ ou 20, témoignages dupliqués) | Perte de crédibilité | Arbitrage client rendu le 2026-12-08 (50 associations, création en 2010), un seul référentiel de chiffres (RG-11) |
| RK-06 | Contraintes de l'hébergement mutualisé (limite de connexions MySQL déjà rencontrée sur les projets Ganho) | Pannes | Connexion avec reprise, cache de pages, peu de requêtes par page, file d'attente en base |
| RK-07 | Compatibilité des versions (API Livewire 4 : certaines fonctions de Livewire 3 ont changé) | Retard | Vérifier chaque fonction dans la documentation et le code de la version installée (SRS ADR-02) |
| RK-08 | Images avec droits incertains | Litige | Registre de licences dans la médiathèque, remplacement avant production |
| RK-09 | Spam et abus des formulaires | Pollution, saturation | BR-005, file de modération « spam » |
| RK-10 | Dépendance à une seule personne pour l'administration | Blocage | Au moins 2 comptes super-administrateur, codes de récupération 2FA conservés hors ligne |

## 9. Anomalies relevées dans les sources

Conservées telles quelles et traitées comme décisions ou questions, jamais corrigées en silence.

| ID | Anomalie | Source | Traitement proposé |
|---|---|---|---|
| AN-01 | Compteur « 50+ associations affiliées » sur l'accueil contre « 20 associations » partout ailleurs (et page Qui sommes-nous) ; « 14+ années » sur l'accueil mais « 2010, année de création » sur Qui sommes-nous | `besyp-refonte/index.html`, `qui-sommes-nous.html`, README | Q-01 tranchée (2026-12-08) : 50 associations, création 2010 ; les textes du site sont alignés sur ces valeurs (écart d'origine corrigé, à consigner dans FRS §1.3) |
| AN-02 | Lien vers `actualites.html` (accueil, Qui sommes-nous, Actions) alors que la page n'existe pas dans `besyp-refonte` ; la fonction `news()` de `build.py` n'est jamais appelée ; textes de 3 articles non sauvegardés | `build.py`, README | Créer `/actualites` (BR-024) ; les 3 articles restent à fournir (Q-05) |
| AN-03 | Liens des réseaux sociaux du pied de page = racines génériques (`facebook.com/`, `linkedin.com/`, `x.com/`) alors que la page Qui sommes-nous porte les vrais profils | `build.py` footer vs `qui-sommes-nous.html` | Source unique `social_links` ; vrais profils par défaut (Q-06) |
| AN-04 | L'organigramme PDF pointe vers l'ancien domaine WordPress (`wp-content/uploads/2026/03/...`) | `build.py` | Rapatrier le PDF dans la médiathèque (Q-07) ; en attendant, URL conservée |
| AN-05 | Nom du responsable plaidoyer, inclusion, genre et politique absent (portrait sans nom) | README besyp-site | Champ nom facultatif, fiche « poste à renseigner » |
| AN-06 | Dates des trois événements non publiées | README besyp-site | Dates facultatives ; JSON-LD `Event` seulement si date connue |
| AN-07 | Moyens de paiement des dons non publiés (renvoi vers WhatsApp, téléphone, e-mail) | `faire-un-don.html` | Reproduit tel quel ; coordonnées éditables plus tard (Q-03) |
| AN-08 | Politique de confidentialité validée dit que l'envoi ouvre la messagerie et que rien n'est enregistré | `tools/legal.py` | Devient fausse avec l'enregistrement en base : révision obligatoire (BR-018) |
| AN-09 | Trois témoignages anonymes mentionnent « GANHO » ; le code génère 6 balises citation pour 3 témoignages (doublon de carrousel) | `index.html` | Une seule source de 3 témoignages ; le doublon technique est écarté si le rendu reste identique |
| AN-10 | Photos de banque d'images de l'ancien site (drapeaux, « LGBT & Proud ») : licence à vérifier | README refonte | Registre de licences (RK-08) |
| AN-11 | Les images portent un `alt` mais pratiquement aucun `title` (1 sur 39 sur l'accueil) ; les portraits d'équipe portent leurs légendes dans l'image | build, README site | Exigence alt ET title (BR-019) ; légende en texte à ajouter sans changer le rendu |
| AN-12 | Sur certaines pages (ex. Événements), les titres du pied de page sont des `h3` sans `h2` précédent | pages générées | Corrigé par la hiérarchie stricte (FRS §1.3, écart accepté sans effet visuel) |

## 10. Décisions du client déjà actées

1. Nouvelle base de données optimale ; contenus du site statique migrés par seeders avec extraction automatisée, idempotence et parité de rendu.
2. Fidélité visuelle stricte au design de `besyp-refonte`.
3. Dépôts GitHub traités à la fin ; implémentation 100 % fonctionnelle d'abord.
4. Pile : PHP 8.3, Laravel 13, Livewire 4 avec `wire:navigate` (le client avait écrit Livewire 3 ; le squelette installé embarque Livewire 4.4, `wire:navigate` reste valable), Alpine.js, Tailwind/tokens existants, Vite, MySQL 8, SweetAlert2, tables réactives Livewire, Fortify + 2FA, spatie/permission, spatie/activitylog, Policies, Form Requests, Pest/PHPUnit.
5. Exigences : Lighthouse > 90, chargement < 2 s, WCAG 2.2 AA, SEO complet, formulaires en base avec antispam, consentement et conservation.
6. Textes légaux validés : hébergeur TrueHost, juridiction du tribunal de première instance de Cotonou, durées 3 ans / durée d'adhésion + 3 ans / 12 mois.

## 11. Questions ouvertes

| ID | Question | À trancher par |
|---|---|---|
| Q-01 | **Tranchée le 2026-12-08** : chiffres officiels = 50 associations, création en 2010 (années d'existence calculées). Partenaires : 20+ conservé. | Direction exécutive |
| Q-02 | Pages Actualités : faut-il publier des articles (rédigés par qui, à quelle fréquence) ou seulement les 14 affiches et campagnes ? | Communication |
| Q-03 | Dons : garder le contact manuel, ou ajouter plus tard un paiement en ligne (Mobile Money, PayPal) ? Publier les coordonnées de paiement ? | Direction, trésorerie |
| Q-04 | Reçu fiscal : quel modèle, quel numérotage, quel signataire ? | Trésorerie, juriste |
| Q-05 | Les trois articles d'actualité non sauvegardés peuvent-ils être retrouvés ? | Communication |
| Q-06 | Adresses exactes des réseaux sociaux à afficher dans le pied de page | Communication |
| Q-07 | Peut-on récupérer le PDF de l'organigramme et les originaux des visuels (images agrandies depuis des captures) ? | Communication |
| Q-08 | Qui reçoit les notifications de nouvelles demandes (adresses, nombre de personnes) ? | Direction |
| Q-09 | Politique de réponse : délai annoncé, modèles de réponses, langue | Adhésions |
| Q-10 | Hébergement final (mutualisé TrueHost ou VPS) : accès SSH, version PHP, extensions (imagick/gd, intl), cron, limite de connexions MySQL | Direction, hébergeur |
| Q-11 | Domaine d'envoi des e-mails et fournisseur SMTP | Direction, hébergeur |
| Q-12 | Contact : affichage public de la page de contact et des motifs de message proposés | Communication |
| Q-13 | Faut-il un second administrateur « de secours » nommé dès le départ ? | Direction |
| Q-14 | Textes légaux révisés (enregistrement en base, cookies de session) : qui valide et quand ? | Juriste |

## 12. Traçabilité

| Objectif | Exigences métier | Documents de réponse |
|---|---|---|
| OBJ-01 | BR-002, BR-003, BR-024, BR-026, BR-028 | PRD F-CONT, FRS-ADM-* |
| OBJ-02 | BR-004, BR-007 à BR-010, BR-025 | FRS-FORM, FRS-ADM-MBR/DON/MSG/NL |
| OBJ-03 | BR-005, BR-006, BR-012, BR-013, BR-018, BR-020 à BR-022, BR-025 | SRS-SEC, NFRS-SEC/PRIV, SECURITE_LOGIN |
| OBJ-04 | BR-014, BR-017, BR-019, BR-027 | SRS-SEO, FRS-ADM-SEO |
| OBJ-05 | BR-001 | PLAN_DE_TESTS TP-PAR |
| OBJ-06 | BR-015 | NFRS-PERF |
| OBJ-07 | BR-016 | NFRS-A11Y |
| OBJ-08 | BR-011 | FRS-ADM-DASH |
