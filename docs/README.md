# Documentation du projet besyp-laravel

Conversion du site de l'association **Bénin Synergies PLUS (BESYP)** en application **Laravel 13 + Livewire 4 + Alpine** avec un tableau de bord d'administration complet, à partir du site statique `besyp-refonte` (généré par `build.py`, pages importées de `besyp-site`).

Version 1.0 du 7 décembre 2026 · Statut : cadrage, à valider par le client.

## Décisions de cadrage (client)

- Nouvelle base de données optimale ; contenus du statique migrés par **seeders** (extraction automatisée, idempotence, parité de rendu).
- **Fidélité visuelle stricte** au design de `besyp-refonte`.
- Dépôts GitHub (`massenon/beninsynergieplus`, `massenon/besypo`) traités **à la fin**, après une implémentation 100 % fonctionnelle.
- Exigences : Lighthouse > 90, chargement < 2 s, WCAG 2.2 AA, SEO complet, formulaires (adhésion, don, contact) enregistrés en base avec antispam, consentement ; durées de conservation **illimitées** (décision du client du 2026-12-07, configurables ; risque légal : voir DECISIONS.md D-08).
- Versions réelles du squelette : Laravel 13.45, PHP 8.3, Livewire 4.4 (le brief initial disait Livewire 3 ; `wire:navigate` reste valable), Vite 8, Tailwind 4, PHPUnit 12.

## Documents de cadrage (ce dossier)

| Document | Contenu | Lire en priorité si vous êtes… |
|---|---|---|
| [BRS.md](BRS.md) | Besoin métier, objectifs, règles de gestion, exigences BR-xxx, anomalies des sources, questions ouvertes | direction, client |
| [PRD.md](PRD.md) | Vision, personas (visiteur, membre/donateur, éditeur, administrateur), parcours, fonctionnalités MoSCoW, KPI | direction, produit |
| [SRS.md](SRS.md) | Architecture (Clean Architecture/Laravel), choix techniques justifiés, SEO dynamique, sécurité, ADR | développement, architecture |
| [FRS.md](FRS.md) | Site public page par page, formulaires, tableau de bord module par module, écran par écran, onglet par onglet | développement, recette |
| [NFRS.md](NFRS.md) | Performance, accessibilité, SEO, sécurité, protection des données, fiabilité, parité (mesurables) | développement, recette |
| [BASE_DE_DONNEES.md](BASE_DE_DONNEES.md) | ERD Mermaid, dictionnaire de données, migrations ordonnées, seeders issus de besyp-refonte, mapping statique vers tables | développement |
| [PLAN_IMPLEMENTATION.md](PLAN_IMPLEMENTATION.md) | Plan de A à Z en 14 phases, livrables, definition of done, risques | gestion de projet |
| [PLAN_DE_TESTS.md](PLAN_DE_TESTS.md) | Stratégie, parité visuelle 1440/1024/768/390, liens, console, Lighthouse, a11y, sécurité, vie privée | qualité, recette |
| [DECISIONS.md](DECISIONS.md) | Décisions du client du 2026-12-07 (D-xx), questions ouvertes, ADR de la phase 0 | tout le monde |
| [PROPOSITION_RECU_DON.md](PROPOSITION_RECU_DON.md) | Proposition d'attestation de don non fiscale | client, comptable |
| [DEPLOIEMENT_CPANEL.md](DEPLOIEMENT_CPANEL.md) | Déploiement sur cPanel mutualisé (TrueHost) | exploitation |
| [STANDARDS_DEVELOPPEMENT.md](STANDARDS_DEVELOPPEMENT.md) | Règles de code, sécurité, accessibilité, SEO, Git, tests, interdits | développement |

## Documents d'instructions (dossier `instructions/`, rédigés séparément)

Référencés par nom depuis les documents ci-dessus :

| Document | Sujet |
|---|---|
| `instructions/ROLES_ET_PERMISSIONS` | Rôles, permissions `module.action`, matrice rôle × module |
| `instructions/UI_UX_DESIGN_SYSTEM` | Tokens, composants, règles de design (public identique, administration) |
| `instructions/LAYOUT_INSTRUCTION` | Gabarits public et administration |
| `instructions/TOAST_INSTRUCTION` | Toasts et confirmations SweetAlert2, événements navigateur |
| `instructions/SECURITE_LOGIN` | Connexion, 2FA, sessions, mots de passe, limitation |
| `instructions/CARTOGRAPHIE_DES_MODULES` | Carte des modules et dépendances |
| `instructions/GLOSSAIRE` | Termes métier et techniques |

En cas de divergence entre un document de ce dossier et un document d'instructions, ce sont les instructions qui précisent le « comment » (rôles exacts, composants, protocoles), et ces documents de cadrage qui fixent le « quoi » et les critères d'acceptation ; toute divergence est signalée dans le registre des décisions.

## Conventions

| Convention | Détail |
|---|---|
| Identifiants | BR-xxx (besoins métier), RG-xx (règles de gestion), F-xxx (fonctionnalités), FR-PUB-/FR-FORM-/FR-ADM- (exigences fonctionnelles), SRS-xxx (exigences techniques), NFR-xxx (non fonctionnelles), TP-xxx (tests), EC-xx (écarts de parité acceptés), AN-xx (anomalies des sources), Q-xx (questions ouvertes), RK-/RT-/R- (risques), ADR-xx (décisions d'architecture) |
| Priorités | MoSCoW : Must, Should, Could, Won't |
| Traçabilité | BRS vers PRD vers FRS/SRS vers BASE_DE_DONNEES vers PLAN_IMPLEMENTATION vers PLAN_DE_TESTS (matrices en fin de documents) |
| Langue | Documents en français ; code en anglais ; URL publiques en français sans accent |
| Données | Aucun secret, aucune donnée personnelle réelle dans ces documents |

## Sources de référence (lecture seule)

| Dossier | Rôle |
|---|---|
| `C:\Projects\ganho\besyp-refonte` | Site statique de référence du rendu (13 pages), `build.py`, `tools/*.py` (dont `legal.py`), `assets/css`, `assets/js`, `assets/img` (110 fichiers) |
| `C:\Projects\ganho\besyp-site` | Source des pages importées (Qui sommes-nous, Actions, Devenir membre, Faire un don, 3 événements), README, DESIGN |
| Audits du projet frère besypo | Leçons de sécurité, front et SEO : voir SRS §9.1 et PLAN_DE_TESTS §13 |

Ces dossiers ne doivent **pas** être modifiés par le projet Laravel.

## Questions ouvertes à trancher par le client (synthèse)

Détail et responsables dans [BRS §11](BRS.md#11-questions-ouvertes), [PRD §10](PRD.md#10-questions-ouvertes), [NFRS §14](NFRS.md#14-questions-ouvertes) et [BASE_DE_DONNEES §10](BASE_DE_DONNEES.md#10-questions-ouvertes).

1. Chiffres officiels : **tranchés le 2026-12-08** (50 associations, création en 2010) ; reste 20+ partenaires (Q-01).
2. Actualités : articles ou seulement les 14 affiches (Q-02) ; textes des 3 articles perdus (Q-05).
3. Dons : contact manuel seulement ou paiement en ligne plus tard ; publication des coordonnées de paiement ; modèle de reçu fiscal (Q-03, Q-04).
4. Validation des textes légaux révisés (enregistrement en base, cookies de session) avant ouverture des formulaires (Q-14).
5. Hébergement final, accès, extensions PHP, SMTP (Q-10, Q-11).
6. Interprétation de « chargement < 2 s » (Q-NF-01).
7. Réseaux sociaux à afficher, organigramme PDF, originaux d'images, licences des images de banque d'images (Q-06, Q-07).
8. Notifications internes et délais de réponse (Q-08, Q-09) ; administrateur de secours (Q-13).

## Étapes suivantes

1. Validation de ces documents par le client et réponse aux questions bloquantes.
2. Démarrage de la phase 0 du [PLAN_IMPLEMENTATION](PLAN_IMPLEMENTATION.md) (vérification des versions installées, installation et ADR des paquets).
3. Rédaction ou mise à jour des documents d'instructions et alignement avec ce dossier.
