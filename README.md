# BESYP, site public et administration

[![BESYP : Plaidoyer, santé et droits au Bénin](docs/social-preview.png)](docs/social-preview.png)

**Le site public et l'espace d'administration de Bénin Synergies PLUS (BESYP), association béninoise de plaidoyer, de prévention VIH/IST et de défense des droits des personnes LGBTQ. Un site rendu à l'identique de la maquette statique, piloté par un tableau de bord complet, sans cookie pour les visiteurs.**

Projet personnel, réalisé au Bénin. Statut : en cours de recette (voir « Le projet »).

## Le projet

BESYP disposait d'un site statique, la refonte `besyp-refonte`, généré par un script et validé visuellement. Ce dépôt porte cette refonte sous **Laravel** : les pages gardent exactement le même rendu, mais leurs contenus vivent désormais en base de données et se modifient depuis une administration sécurisée. Les formulaires (contact, adhésion, don, lettre d'information) enregistrent leurs données, chiffrées, avec consentement et journal.

Chiffres relevés dans le dépôt au dernier commit :

| Mesure | Valeur | Source |
|---|---|---|
| Tests automatisés | 495 tests PHPUnit, 54 classes de test, répartis par phase (socle, schéma, site public, SEO, formulaires, administration, conformité, performance, sécurité) | `tests/`, CI locale complète verte (commit 5dbdc38) |
| Tables | 62 en base (migrations : 39 fichiers, dont les tables de permissions et du journal d'activité) | base locale après migration |
| Pages importées du site statique | 7 pages, 3 fiches d'événement, 21 redirections 301 des anciennes adresses (`.html` et WordPress) | `database/seeders/data/` |
| Pages comparées à la maquette | 12 pages aux 4 largeurs (1440, 1024, 768, 390 px) : 48 comparaisons sous le seuil de 0,3 % | `tests/Parity`, dernier passage |
| Phases | 14 phases au plan (0 à 13) ; les phases 0 à 9 sont réalisées en local, plus un passage qualité (accessibilité, HTML, audit) | `docs/PLAN_IMPLEMENTATION.md` |
| Écarts de parité assumés | 15, de EC-01 à EC-15, chacun justifié et consigné (adresses sans `.html`, formulaires enregistrés, menu élargi, pages Contact et Actualités ajoutées, etc.) | `docs/FRS.md` |
| Décisions techniques | 83 ADR et 20 décisions du client | `docs/DECISIONS.md` |
| Rôles d'administration | 5 rôles (super-administrateur, administrateur, éditeur, gestionnaire des membres, lecteur), 66 permissions de la matrice | `database/seeders/RolesAndPermissionsSeeder.php` |

Le projet est **en cours de recette**. Rien n'est encore en production. À ce stade : les contenus restent à valider par l'association, les textes légaux (durées de conservation incluses) sont à faire relire, et certaines images de l'ancien site, issues de banques d'images, n'ont pas de licence vérifiée et doivent être remplacées avant la mise en ligne.

## Fonctionnalités

### Site public

- Pages à l'identique de la maquette : Qui sommes-nous, Actions et programmes, Événements (et leurs fiches), Actualités, Devenir membre, Faire un don, Contact, mentions légales, confidentialité, cookies.
- Navigation fluide entre les pages, sans rechargement complet, et repli normal sans JavaScript.
- Pages d'erreur (403, 419, 429, 500, 503) au design du site.
- SEO complet : titres et descriptions, adresses canoniques, Open Graph, données structurées JSON-LD, sitemap, `robots.txt`, redirections 301 des anciennes URL.
- Accessibilité visée WCAG 2.2 AA : un seul titre de niveau 1 par page, hiérarchie stricte, navigation au clavier, textes alternatifs revus.

### Administration et gestion

- Connexion avec double authentification obligatoire, verrouillage de session, invitation des utilisateurs, mot de passe à historique.
- Tableau de bord, journal d'activité, notifications, santé de la plateforme.
- Contenus : pages et sections (révisions avec retour arrière, aperçu signé, publication programmée), navigation, événements, actualités et catégories, affiches, FAQ, programmes, équipe, partenaires, témoignages, chiffres, réseaux sociaux, redirections.
- Médiathèque : envoi, conversion WebP, suppression des métadonnées EXIF, revue des textes alternatifs, suivi des licences.
- SEO : valeurs par défaut, audit exportable. Paramètres de l'organisation.
- Rôles et permissions par module, vérifiés par un test sur chaque route.

### Relation et conformité

- Adhésions : assistant en trois étapes, instruction des demandes, fiches membres.
- Dons en francs CFA (XOF) : enregistrement en base et courriels au donateur et à l'administrateur, attestation de don non fiscale. Les passerelles de paiement (KKiaPay, FedaPay, PayPal) sont prévues par une interface mais **inactives**.
- Messages de contact avec boîte de traitement.
- Lettre d'information : double consentement, confirmation par lien, désinscription, export des abonnés confirmés (l'envoi de campagnes n'est pas encore proposé).
- Droits des personnes : accès, rectification, effacement, opposition, suivis dans l'administration.
- Consentements, bandeau et définitions de cookies, versions des documents légaux, durées de conservation configurables.

### Sécurité et exploitation

- Données personnelles chiffrées en base, recherche par empreinte, journal d'activité sans donnée personnelle.
- Antispam sans service tiers : champs leurres, délai minimal, limitation de débit.
- En-têtes de sécurité et politique CSP sans script ni style en ligne non autorisé.
- Reprise automatique de la connexion MySQL et page 503 lisible quand l'hébergeur plafonne les connexions.
- Cache de contenu, compression, cache HTTP, médias optimisés.
- Déploiement prévu sur hébergement cPanel mutualisé, sans démon ni Node en production.

## Technologies

| Couche | Choix |
|---|---|
| Langage et framework | PHP 8.3, Laravel 13 |
| Interface d'administration | Livewire 4, Alpine, Tailwind CSS 4, Vite 8 |
| Site public | Gabarits Blade, feuilles CSS reprises de la maquette |
| Base de données | MySQL 8 |
| Authentification | Laravel Fortify, double authentification |
| Droits | spatie/laravel-permission |
| Journal | spatie/laravel-activitylog |
| Antispam | spatie/laravel-honeypot |
| Images | Intervention Image |
| Documents PDF | dompdf |
| Qualité | PHPUnit 12, Larastan, Laravel Pint, Playwright (parité), Lighthouse |

## Qualité mesurée

Mesures faites en local sur un Apache avec PHP 8.3 et OPcache (Lighthouse 12.8.2, émulation mobile, médiane de trois exécutions pour les pages relancées au passage qualité).

| Page | Mode | Performance | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|---|
| Accueil | mobile | 93 | 100 | 100 | 100 * |
| Autres pages publiques (11) | mobile | 97 à 100 | 100 | 100 (96 sur Actualités) | 100 * |
| Événements | mobile | 100 | 100 | 100 | 100 * |
| Faire un don | mobile | 98 | 100 | 100 | 100 * |
| Mentions légales | mobile | 99 | 100 | 100 | 100 * |
| Confidentialité | mobile | 100 | 100 | 100 | 100 * |
| Pages publiques mesurées (8 sur 12 en phase 9, puis les 4 autres au passage qualité) | bureau | 99 à 100 | 100 | 100 | 100 * |

\* **Note honnête sur le SEO.** Hors production, le `robots.txt` interdit volontairement toute indexation. Lighthouse affiche donc 69 en brut, à cause des deux seuls audits « page explorable » et « robots.txt valide ». Tous les autres audits SEO réussissent, ce qui donne 100 une fois ces deux audits écartés (mesuré sur 10 pages en phase 5). La note réelle sera à remesurer sur le site en ligne, en HTTPS, avec le `robots.txt` de production.

Limites assumées, consignées dans le plan : sur l'accueil mobile, le temps de chargement du plus grand élément (LCP) et le temps de blocage total ne tiennent pas de façon stable sous les budgets visés (médiane : LCP 2,79 s, TBT 178 ms, avec des exécutions isolées de 70 à 99 de performance selon la charge de la machine, qui servait aussi aux mesures). Le test de charge à 50 utilisateurs n'a eu aucune erreur 5xx mais un p95 de 2,1 s sur cette machine saturée : à refaire sur l'hébergement de recette.

Autres vérifications : parité visuelle 48 comparaisons sur 48 sous 0,3 %, axe-core WCAG 2.2 AA sur 16 pages publiques et 46 écrans d'administration, aucun lien cassé sur le crawl interne (48 liens publics, 76 liens d'administration), HTML5 validé, aucune vulnérabilité signalée par les audits des dépendances.

## Structure du dépôt

```
besyp-laravel/
├── app/                 Code applicatif : actions, contrôleurs, composants Livewire d'administration,
│                        modèles, politiques d'accès, services (contenu, SEO, médias, conformité)
├── config/              Configuration, dont les réglages métier (conservation, passerelles)
├── database/            Migrations, seeders et données extraites du site statique (JSON)
├── docs/                Cadrage, spécifications, décisions, plans de test et de déploiement
├── lang/                Textes de l'interface
├── public/              Point d'entrée web, images, icônes, règles .htaccess
├── resources/           Vues Blade et Livewire, feuilles CSS, scripts, polices
├── routes/              Routes publiques, d'administration et d'authentification
├── scripts/             Script de la CI locale
└── tests/               Tests PHPUnit par phase, parité Playwright, mesures de performance
```

## Décisions du projet

| Sujet | Décision |
|---|---|
| Rendu public | Parité avec le site statique : le design n'est pas retouché, tout écart est numéroté et justifié |
| Cookies | Aucun cookie ni session sur le site public ; aucune mesure d'audience active (une abstraction est prévue, chargée seulement après consentement) |
| Dons | Devise XOF, enregistrement seul ; passerelles de paiement prévues mais inactives ; pas de reçu fiscal, une attestation non fiscale proposée |
| Anti-robot | Pas de service tiers : champs leurres, délai minimal, limitation de débit |
| Données personnelles | Chiffrées en base, jamais écrites dans le journal d'activité |
| Conservation | Durées illimitées sur décision du client, configurables, aucune purge automatique active ; risque juridique consigné pour validation |
| Administration | Double authentification obligatoire, pas de mode sombre, cinq rôles |
| Formulaires publics | Blade et validations côté serveur plutôt que Livewire, pour rester sans session ni cookie |
| Hébergement cible | cPanel mutualisé, sans processus permanent ni Node en production |
| Vocabulaire | « LGBTQ » dans tous les textes |

## Documentation

Le dossier [docs](docs/README.md) rassemble tout le cadrage.

| Document | Contenu |
|---|---|
| [BRS](docs/BRS.md) | Besoin métier, règles de gestion, anomalies des sources |
| [PRD](docs/PRD.md) | Vision, parcours, fonctionnalités, indicateurs |
| [SRS](docs/SRS.md) | Architecture et choix techniques |
| [FRS](docs/FRS.md) | Site public et administration, écran par écran, écarts de parité |
| [NFRS](docs/NFRS.md) | Performance, accessibilité, SEO, sécurité, protection des données |
| [Base de données](docs/BASE_DE_DONNEES.md) | Schéma, dictionnaire de données, seeders |
| [Plan d'implémentation](docs/PLAN_IMPLEMENTATION.md) | Phases, livrables, rapports de phase et mesures |
| [Plan de tests](docs/PLAN_DE_TESTS.md) | Stratégie de test et de recette |
| [Décisions](docs/DECISIONS.md) | Décisions du client et ADR |
| [Standards de développement](docs/STANDARDS_DEVELOPPEMENT.md) | Règles de code, de sécurité et d'accessibilité |
| [Déploiement cPanel](docs/DEPLOIEMENT_CPANEL.md) | Mise en ligne sur hébergement mutualisé |
| [Proposition de reçu de don](docs/PROPOSITION_RECU_DON.md) | Attestation non fiscale proposée |

---

Projet personnel, réalisé au Bénin, pour Bénin Synergies PLUS.
