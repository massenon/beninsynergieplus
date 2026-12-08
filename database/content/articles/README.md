# Articles d'actualité BESYP : méthode et conventions

Contenu éditorial de la page Actualités du futur site Laravel de Bénin Synergies PLUS (BESYP). Un fichier Markdown par article, frontmatter YAML puis corps (H1 = titre, H2/H3, listes, FAQ en frontmatter).

## Frontmatter

`slug`, `title`, `meta_title` (≤ 60 car.), `meta_description` (≤ 155 car.), `category`, `tags`, `excerpt`, `reading_time`, `published_at` (placeholder `2026-12-xx`, à fixer par l'éditeur), `image_alt`, `image_title`, `image_brief` (illustration à fournir), `faq` (2 à 3 questions), `sources`, `to_verify`.

## Méthode

- Sources : textes des pages BESYP (`besyp-refonte`, `besyp-site`), ancien site (`besyp`), ton cohérent avec les articles de l'application Ganho (`ganhovbg/database/seeders/data/news_part*.php`, aucun doublon de sujet, aucun texte repris).
- Aucun fait inventé : dates, lieux, noms, partenaires, chiffres et résultats absents des sources sont remplacés par des placeholders `[À compléter par BESYP : …]` dans le corps et listés dans `to_verify`.
- Chiffres officiels contradictoires (nombre d'associations, années d'existence, nombre de membres) : jamais cités.
- Santé : uniquement des repères généraux (OMS, ONUSIDA), formulés avec prudence, marqués « à vérifier avant publication » et listés dans `sources` ; aucun conseil médical individuel ; relecture par un professionnel de santé requise.
- Droit : formulations prudentes, passages marqués « à faire valider par un juriste ».
- Ton : inclusif, jamais stigmatisant ; « LGBTQ » ; l'alerte n'est jamais présentée comme un service de secours.
- Les placeholders `[À compléter …]` doivent tous être traités (ou supprimés) avant publication. Rechercher `[À compléter` et `2026-12-xx`.

## Articles perdus : ce qui a été retrouvé

Les trois articles de l'ancien site n'ont jamais été sauvegardés (voir `besyp-site/README.md`). Seuls ont été retrouvés :

| Titre d'origine | Slug d'origine (ancien site) | Autres indices |
|---|---|---|
| Leaders Religieux : Ensemble contre la stigmatisation | `leaders-religieux-et-sante-ensemble-contre-la-stigmatisation` | Étiquettes « Atelier » et « Formation » ; description d'image : rencontre entre leaders religieux et BESYP |
| Droits Humains et VIH : Former pour mieux protéger | `droits-humains-et-vih-former-pour-mieux-proteger` | Étiquette « Plaidoyer » ; image : atelier de formation avec participantes et participants |
| Dîner de Plaidoyer & Téléthon 2024 : Un élan national | `diner-de-plaidoyer-telethon-2024-un-elan-national` | Image : groupe en tenues de fête |

Le contenu des textes n'a pas pu être retrouvé : ni dates, ni lieux, ni participants, ni résultats. Les trois articles ont donc été réécrits à partir du seul titre et de l'intention visible, en restant sur des explications générales (intérêt du dialogue, de la formation, du dîner de plaidoyer et du téléthon). Les faits propres à chaque événement sont des placeholders à compléter par BESYP. Les slugs d'origine sont conservés pour pouvoir rediriger les anciennes URL WordPress (`https://beninsynergieplus.org/<slug>/`).

## Récapitulatif

| # | Slug | Catégorie | Sujet / intention | Mots (≈) | Statut |
|---|---|---|---|---|---|
| 1 | `leaders-religieux-et-sante-ensemble-contre-la-stigmatisation` | Plaidoyer et droits | Dialogue avec les leaders religieux | 700 | Réécrit (perdu) |
| 2 | `droits-humains-et-vih-former-pour-mieux-proteger` | Plaidoyer et droits | Formation droits humains et VIH | 650 | Réécrit (perdu) |
| 3 | `diner-de-plaidoyer-telethon-2024-un-elan-national` | Vie du réseau | Dîner de plaidoyer et téléthon | 620 | Réécrit (perdu) |
| 4 | `1er-mars-journee-zero-discrimination` | Plaidoyer et droits | Journée Zéro Discrimination | 650 | Nouveau |
| 5 | `1er-decembre-journee-mondiale-vih-sida` | Santé et prévention | Journée VIH/SIDA, dépistage | 620 | Nouveau |
| 6 | `festival-des-identites-et-cultures-msg` | Événements | Festival FIC-MSG | 610 | Nouveau |
| 7 | `pairs-educateurs-soutien-communautaire` | Vie du réseau | Rôle du pair-éducateur | 630 | Nouveau |
| 8 | `depistage-prevention-vih-reperes-pour-se-proteger` | Santé et prévention | Dépistage, prévention, santé sexuelle | 650 | Nouveau |
| 9 | `alerte-vbg-et-forum-ganxo-pour-les-victimes` | Protection et VBG | Application d'alerte GANHO et forum GANXÔ | 660 | Nouveau |
| 10 | `devenir-membre-ou-soutenir-besyp` | Vie du réseau | Adhérer, donner, relayer | 650 | Nouveau |

Les longueurs réelles sont proches de 600 à 700 mots hors frontmatter ; les passages à compléter par BESYP les allongeront.

## Maillage interne

Pages du site visées (chemins à ajuster aux routes Laravel) : `/qui-sommes-nous`, `/actions-programmes`, `/evenements`, `/devenir-membre`, `/faire-un-don`, forum GANXÔ `https://forum.ganho.app`, application d'alerte GANHO `https://ganho.app`. Articles : `/actualites/<slug>`.

| Article | Liens vers articles | Pages du site |
|---|---|---|
| 1 | 4, 2 | Actions, Devenir membre, Don, Forum, Alerte |
| 2 | 5, 7 | Actions, Devenir membre, Don, Forum, Alerte |
| 3 | 6 | Événements, Actions, Devenir membre, Don, Forum, Alerte |
| 4 | 2, 1 | Événements, Qui sommes-nous, Devenir membre, Don, Forum, Alerte |
| 5 | 8, 7 | Événements, Actions, Devenir membre, Don, Forum, Alerte |
| 6 | 4, 5 | Événements, Qui sommes-nous, Actions, Don, Forum, Alerte |
| 7 | 5 | Qui sommes-nous, Actions, Devenir membre, Don, Forum, Alerte |
| 8 | 5, 7 | Actions, Devenir membre, Don, Forum, Alerte |
| 9 | 2 | Qui sommes-nous, Actions, Devenir membre, Don, Forum, Alerte |
| 10 | 7, 4, 5 | Qui sommes-nous, Actions, Événements, Devenir membre, Don, Forum, Alerte |

Les liens relatifs sont à adapter ou à convertir en liens par slug dans le gabarit. Les articles d'origine non traités (aucun) n'ont pas de redirection à prévoir hors des trois slugs d'origine.

## Points à valider avant publication (synthèse)

1. Tous les faits d'événements (articles 1, 2, 3, 4, 5, 6) : dates, lieux, participants, partenaires, résultats.
2. Relecture médicale des articles 5, 7 et 8 (repères VIH, dépistage, prévention, traitements).
3. Relecture juridique des passages sur les droits au Bénin (articles 1, 2, 4, 9, 10) et sur le reçu de don (article 10).
4. Fonctionnement réel de l'alerte et du forum (article 9) : adresses, délais, anonymat, protection des données, nom de l'application (GANHO, GANXÔ, EYA coexistent sur l'ancien site).
5. Images : originaux des affiches, droits et consentement des personnes visibles.
6. Contacts repris du site (téléphone, WhatsApp, e-mail) : à vérifier.
7. Dates de publication (`2026-12-xx`) et suppression de tous les placeholders.
