# PLAN_DE_TESTS

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026
Références : [NFRS](NFRS.md), [FRS](FRS.md), [SRS](SRS.md), [PLAN_IMPLEMENTATION](PLAN_IMPLEMENTATION.md).

## Sommaire

1. [Stratégie](#1-stratégie)
2. [Environnements et outils](#2-environnements-et-outils)
3. [Données de test](#3-données-de-test)
4. [Tests unitaires et de fonctionnalité (Pest)](#4-tests-unitaires-et-de-fonctionnalité-pest)
5. [TP-PAR : parité visuelle avec besyp-refonte](#5-tp-par--parité-visuelle-avec-besyp-refonte)
6. [TP-IMPORT : import des contenus](#6-tp-import--import-des-contenus)
7. [TP-LINKS : liens cassés et redirections](#7-tp-links--liens-cassés-et-redirections)
8. [TP-CONSOLE : console JavaScript et navigation](#8-tp-console--console-javascript-et-navigation)
9. [TP-LH et TP-PERF : Lighthouse et performance](#9-tp-lh-et-tp-perf--lighthouse-et-performance)
10. [TP-A11Y : accessibilité](#10-tp-a11y--accessibilité)
11. [TP-SEO : référencement](#11-tp-seo--référencement)
12. [TP-FORM : formulaires et antispam](#12-tp-form--formulaires-et-antispam)
13. [TP-SEC : sécurité](#13-tp-sec--sécurité)
14. [TP-PRIV : données personnelles](#14-tp-priv--données-personnelles)
15. [TP-ADM : tableau de bord](#15-tp-adm--tableau-de-bord)
16. [Tests d'exploitation](#16-tests-dexploitation)
17. [Critères de sortie et gestion des défauts](#17-critères-de-sortie-et-gestion-des-défauts)
18. [Matrice exigences / tests](#18-matrice-exigences--tests)

---

## 1. Stratégie

| Niveau | Outils | Portée | Quand |
|---|---|---|---|
| Statique | Pint, Larastan (≥ niveau 6), règles d'architecture Pest, scan de secrets, `composer audit`, `npm audit` | tout le code | chaque commit (CI) |
| Unitaire | Pest | Actions, services, enums, helpers (SEO, rétention, empreintes, nbsp) | chaque commit |
| Fonctionnalité (HTTP + Livewire) | Pest + `Livewire::test` | routes, formulaires, Policies, composants admin | chaque commit |
| Navigateur | Playwright (Chromium, Firefox, WebKit) | parité, navigation, a11y, console, parcours | à chaque demande de fusion (sous-ensemble) et nocturne (complet) |
| Performance | Lighthouse CI, scripts de mesure, charge (k6 ou équivalent) | pages publiques et admin | nocturne, avant jalon |
| Sécurité | tests Pest dédiés, OWASP ZAP, revue manuelle | tout | nocturne (ZAP passif), avant mise en production (actif) |
| Recette | scénarios métier avec le client | tout | phase 11 |

Principes : un test porte l'identifiant de l'exigence qu'il couvre (ex. `it('FR-FORM-ADH-01 chiffre les données')`) ; les tests ne reposent sur aucune donnée personnelle réelle ; un défaut corrigé reçoit un test de non-régression.

## 2. Environnements et outils

| Élément | Choix |
|---|---|
| Base de test | MySQL 8 dédiée (pas SQLite : chiffrement, JSON, CHECK, collation) |
| Serveur de référence statique | `besyp-refonte` servi en lecture seule (serveur HTTP statique local) sur un port fixe ; **aucune modification** de ce dossier |
| Serveur Laravel | recette ou `php artisan serve` pour les tests de fonctionnalité ; la mesure de performance se fait sur recette équivalente à la production |
| Navigateurs | Chromium (référence de parité), Firefox, WebKit |
| Mesures | Lighthouse (mobile et bureau), axe-core, validateur HTML (`vnu`), validateur JSON-LD (schéma), en-têtes de sécurité |

## 3. Données de test

- Seeders de contenu (import réel depuis `besyp-refonte`) pour la parité et le SEO.
- Factories pour les fiches de relation : noms et e-mails générés (`@example.invalid`), aucune donnée réelle.
- Comptes de test par rôle créés par `DemoUsersSeeder` (local/recette seulement), secrets aléatoires.
- Jeu de charges malicieuses (XSS, SQL, formules de tableur `=cmd`, Unicode, très longues chaînes) pour les champs de saisie.
- Images de test légères (JPEG, PNG, WebP valides, faux fichiers `.jpg` contenant du PHP, SVG, très grandes dimensions).

## 4. Tests unitaires et de fonctionnalité (Pest)

| ID | Cible | Cas principaux |
|---|---|---|
| TP-UNIT-01 | `SeoBuilder` | titre/description par défaut et surcharge, canonical absolue sans double barre, robots, JSON-LD par type, Event seulement si date, échappement |
| TP-UNIT-02 | Rétention | calcul `retention_until` (contact, adhésion, fin d'adhésion), purge à échéance simulée (`travelTo`), `--dry-run` |
| TP-UNIT-03 | Empreintes et chiffrement | `email_hash` stable et normalisé, valeurs chiffrées en base brute, rotation de clé documentée |
| TP-UNIT-04 | Machines à états | adhésion, don, message, abonné newsletter : transitions valides et refus |
| TP-UNIT-05 | Assainisseur HTML | liste blanche, retrait de scripts, `javascript:`, attributs `on*`, iframes ; texte brut pour JSON-LD |
| TP-UNIT-06 | Typographie | `nbsp` français |
| TP-UNIT-07 | Redirections | normalisation, boucles refusées, code HTTP, compteur |
| TP-UNIT-08 | Médias | rendu `srcset`, alt/title exigés, refus de suppression d'un média utilisé |
| TP-UNIT-09 | Antispam | temporisation signée, honeypot, limiteurs (IP et e-mail) |
| TP-FUNC-01 | Routes publiques | statut 200, `Content-Type`, présence du `h1`, cache HTTP |
| TP-FUNC-02 | Policies | matrice rôle × action × ressource pour chaque modèle |
| TP-FUNC-03 | Composants Livewire d'administration | création, édition, validation, suppression/restauration, filtres, tri, pagination, autorisation par action |
| TP-FUNC-04 | Journal | modification de contenu journalisée ; aucune valeur personnelle dans les propriétés |
| TP-FUNC-05 | Publication | un contenu publié apparaît sur le site public ; brouillon et programmé n'apparaissent pas ; cache invalidé |
| TP-ARCH-01 | Architecture (Pest arch) | contrôleurs sans `DB::`/logique ; Actions sans `Request` ; modèles sans appel HTTP ; pas de `dd`/`dump` ; pas de `DB::raw` non paramétré |

## 5. TP-PAR : parité visuelle avec besyp-refonte

**Objectif** : prouver que le site Laravel est visuellement identique à `besyp-refonte` (NFR-PAR, BR-001).

### 5.1 Méthode

1. **Référence** : pour chaque page de `besyp-refonte` (13 pages : index, qui-sommes-nous, actions-programmes, evenements, 3 événements, devenir-membre, faire-un-don, mentions-legales, politique-de-confidentialite, politique-de-cookies, 404), capturer avec Playwright (Chromium) une capture pleine page aux largeurs **1440, 1024, 768 et 390 px**. Les références sont versionnées (images) et régénérées uniquement par décision documentée.
2. **Candidat** : mêmes captures sur les URL Laravel équivalentes (table de correspondance FRS §1.3, EC-01).
3. **Normalisation avant capture** (identique des deux côtés) : `prefers-reduced-motion: reduce` (désactive animations, autoplay du slider, compteurs animés), classes `reveal` forcées visibles, polices chargées (`document.fonts.ready`), images chargées (défilement jusqu'en bas puis retour), curseur et focus neutralisés, bandeau de cookies : un jeu de captures « avec bandeau » (stockage vide) et un « sans bandeau » (choix pré-enregistré), slider figé sur la 1re diapositive.
4. **Masques** : année du pied de page (EC-09), champs de consentement ajoutés (EC-04), champs leurres (invisibles), toute zone listée dans FRS §1.3 ; chaque masque est déclaré dans un fichier de configuration relu.
5. **Comparaison** : `pixelmatch` (seuil de tolérance de couleur 0,1) ; échec si plus de **0,3 %** de pixels diffèrent par capture ; images de différence archivées par la CI.
6. **Comparaison structurelle** (complément, plus parlante que les pixels) :
   - texte visible normalisé (espaces, casse conservée) : égal mot à mot hors écarts acceptés (NFR-PAR-03) ;
   - styles calculés de 40 éléments repères par page (couleur, `font-family`, `font-size`, `font-weight`, `line-height`, marges, rayon, ombre, fond) : égaux ;
   - liste des liens (texte + cible normalisée) : égale hors EC-01 ;
   - ordre et nombre des sections, des titres (niveaux ajustés selon EC-02) : égaux ;
   - dimensions `width`/`height` des images : égales.
7. **États interactifs** (captures dédiées, 1440 et 390) : survol d'un bouton et d'une carte, focus clavier sur lien et bouton, menu mobile ouvert, FAQ ouverte, bandeau de cookies, diapositives 2 à 4 du slider, formulaire d'adhésion avec erreurs, défilement de l'équipe en bout de course, page 404.
8. **Largeurs intermédiaires** : sondage aux points de rupture (639/640, 699/700, 759/760, 899/900, 1023/1024, 1039/1040, 1059/1060, 1199/1200, 1279/1280) sur l'accueil et une page de chaque famille pour détecter des écarts de media queries.
9. **Navigateurs** : parité stricte sur Chromium ; Firefox et WebKit : comparaison structurelle + captures avec seuil de 1 % (anti-crénelage).

### 5.2 Cas de test

| ID | Cas | Critère |
|---|---|---|
| TP-PAR-01 | 13 pages × 4 largeurs, bandeau fermé | écart ≤ 0,3 % |
| TP-PAR-02 | 13 pages × 2 largeurs (1440, 390), bandeau ouvert | écart ≤ 0,3 % |
| TP-PAR-03 | États interactifs listés (§5.1-7) | écart ≤ 0,3 % |
| TP-PAR-04 | Texte visible | 0 différence hors écarts |
| TP-PAR-05 | Styles calculés | 0 différence |
| TP-PAR-06 | Liens | 0 différence hors EC-01 |
| TP-PAR-07 | Points de rupture | aucun saut de mise en page par rapport à la référence |
| TP-PAR-08 | Impression (émulation `print`) accueil et une page légale | écart ≤ 1 % |
| TP-PAR-09 | Famille « besyp-site » et famille « refonte » sur une même page (ex. accueil et Qui sommes-nous) : pas de fuite de style entre feuilles | écart ≤ 0,3 % |
| TP-PAR-10 | Après navigation `wire:navigate` d'une page à une autre, le rendu égale celui d'un chargement direct | écart ≤ 0,3 % |
| TP-PAR-11 | Les nouvelles pages (Contact, Actualités, erreurs 403/419/429/500/503) utilisent uniquement des classes existantes ; revue visuelle par le client | validation client |
| TP-PAR-12 | Données modifiées depuis l'administration (texte plus long, image remplacée) : pas de débordement ni de décalage inattendu (tests de limites : titre de 190 caractères, 12 FAQ, 12 portraits) | pas de défaut visuel |

Les captures de parité n'intègrent aucune donnée personnelle (pages publiques uniquement).

## 6. TP-IMPORT : import des contenus

| ID | Cas | Critère |
|---|---|---|
| TP-IMPORT-01 | `besyp:extract-static --check` | aucun écart avec les JSON versionnés |
| TP-IMPORT-02 | Exécution des seeders deux fois | 0 insertion et 0 modification à la 2e exécution |
| TP-IMPORT-03 | Enregistrement modifié manuellement puis seeder rejoué | modification préservée, signalée « ignoré (édité) » |
| TP-IMPORT-04 | Comptage | 13 pages, sections attendues par page, 3 événements, 6 questions FAQ, 7 portraits, 3 témoignages, 14 affiches, 110 médias, 19 redirections, 3 documents légaux |
| TP-IMPORT-05 | Comparaison du texte | texte de chaque page rendue = texte de la page source (parité TP-PAR-04) |
| TP-IMPORT-06 | Aucun passage `[À compléter…]` dans la version publiée ; détection bloquante | OK |
| TP-IMPORT-07 | Aucun utilisateur ni donnée personnelle créé par l'import | OK |
| TP-IMPORT-08 | Rapport d'import : avertissements (alt vide, valeurs divergentes AN-01) listés | revue |

## 7. TP-LINKS : liens cassés et redirections

| ID | Cas | Critère |
|---|---|---|
| TP-LINKS-01 | Exploration (crawl) de toutes les pages depuis `/` et le sitemap : liens internes, ancres (`#sante`…), images, scripts, feuilles | 0 réponse 4xx/5xx ; 0 ancre orpheline |
| TP-LINKS-02 | Liens externes (forum, alerte, réseaux, WhatsApp) | réponse valide (vérification non bloquante en CI, bloquante avant production) |
| TP-LINKS-03 | Anciennes URL : 7 règles WordPress + 12 pages `.html` | 301 en un saut vers la bonne page ; pas de chaîne |
| TP-LINKS-04 | `/actualites` existe (ancien lien mort) | 200 |
| TP-LINKS-05 | Graphe de liens : ≥ 3 entrants et ≥ 3 sortants internes par page indexable ; aucune orpheline | OK |
| TP-LINKS-06 | Formes d'adresse : barre finale, majuscules, `index.php`, `.html` | redirigées vers la forme canonique |
| TP-LINKS-07 | Liens de l'administration : tous les liens de menu répondent, 403 correct selon rôle | OK |
| TP-LINKS-08 | Liens signés (newsletter, invitation) : valides, puis expirés/consommés | comportement attendu |

## 8. TP-CONSOLE : console JavaScript et navigation

| ID | Cas | Critère |
|---|---|---|
| TP-CONSOLE-01 | Chargement de chaque page publique et écran admin : erreurs, avertissements, requêtes en échec, violations CSP | 0 |
| TP-CONSOLE-02 | Parcours enchaîné de toutes les pages en `wire:navigate` (aller-retour avec le bouton Précédent) | 0 erreur ; aucun écouteur dupliqué (mesure du nombre d'écouteurs et des instances Alpine) ; slider unique (une seule minuterie) |
| TP-CONSOLE-03 | Après navigation : `document.title`, `link[rel=canonical]`, `meta[name=description]`, `og:*`, JSON-LD correspondent à la page cible | OK |
| TP-CONSOLE-04 | Focus déplacé sur le contenu, annonce `aria-live`, position de défilement | OK |
| TP-CONSOLE-05 | Navigation avec JavaScript désactivé | liens classiques fonctionnels |
| TP-CONSOLE-06 | Livewire indisponible (fichier bloqué) | contenu et liens fonctionnent ; formulaires soumis en HTML |
| TP-CONSOLE-07 | Aucune requête vers un domaine tiers | 0 |
| TP-CONSOLE-08 | Bandeau de cookies persiste pendant la navigation, ne réapparaît pas après choix | OK |

## 9. TP-LH et TP-PERF : Lighthouse et performance

| ID | Cas | Critère |
|---|---|---|
| TP-LH-01 | Lighthouse mobile, toutes les pages publiques (3 exécutions, médiane) | Performance ≥ 90, Accessibilité ≥ 95, Bonnes pratiques ≥ 95, SEO = 100 |
| TP-LH-02 | Lighthouse bureau, idem | idem |
| TP-LH-03 | Lighthouse sur 6 écrans d'administration (connecté) | Performance ≥ 85, Accessibilité ≥ 95, Bonnes pratiques ≥ 95 |
| TP-LH-04 | Core Web Vitals en laboratoire | LCP ≤ 2,0 s (mobile) ; CLS ≤ 0,05 ; INP ≤ 200 ms |
| TP-PERF-01 | Poids et requêtes de l'accueil (NFR-PERF-06 à 09) | dans les budgets |
| TP-PERF-02 | Requêtes SQL par page, N+1 | ≤ 15 non cachée, 0 cachée ; aucun N+1 (`preventLazyLoading` en test) |
| TP-PERF-03 | TTFB | ≤ 200 ms cachée, ≤ 600 ms non cachée |
| TP-PERF-04 | En-têtes de cache et compression des assets | `immutable`, Brotli/gzip |
| TP-PERF-05 | Profil réseau limité (3G rapide) | accueil lisible en ≤ 4 s |
| TP-PERF-06 | Mesure `load` ≤ 2,0 s (interprétation validée Q-NF-01) sur 13 pages × bureau et mobile Fast 4G | OK |
| TP-NAV-01 | Navigation interne perçue | ≤ 500 ms (préchargement), sans rechargement de CSS/JS |
| TP-CHARGE-01 | 50 utilisateurs simultanés sur pages publiques, 10 sur l'administration, 10 minutes | 0 erreur 5xx ; p95 ≤ 1,5 s ; pas de saturation des connexions MySQL |
| TP-CHARGE-02 | Rafale de soumissions de formulaires (limiteurs) | 429 au-delà du seuil, aucune perte au-dessous |
| TP-PERF-07 | Tableau de 10 000 lignes (adhésions factices) | liste ≤ 1,5 s, recherche ≤ 800 ms, export en file ≤ 60 s |

## 10. TP-A11Y : accessibilité

| ID | Cas | Critère |
|---|---|---|
| TP-A11Y-01 | axe-core (WCAG 2.2 A et AA) sur toutes les pages publiques et tous les écrans admin, états ouverts inclus (menu, FAQ, dialogues, bandeau, toasts, erreurs de formulaire) | 0 violation critique/sérieuse |
| TP-A11Y-02 | Parcours clavier : Tab/Maj+Tab, Entrée, Espace, Échap, flèches ; ordre logique ; focus visible (≥ 2 px, contraste ≥ 3:1) ; pas de piège | OK |
| TP-A11Y-03 | Lien d'évitement et repères | OK |
| TP-A11Y-04 | Contrastes mesurés des couples texte/fond de la charte ; non-régression des valeurs de `besyp-refonte` | ≥ 4,5:1 (texte), ≥ 3:1 (grands textes, composants) |
| TP-A11Y-05 | Zoom 200 % et 400 %, largeur 320 px (reflow), espacement de texte WCAG 1.4.12 | pas de perte ni défilement horizontal |
| TP-A11Y-06 | Formulaires : labels, `autocomplete`, erreurs reliées, résumé d'erreurs, focus sur erreur | OK |
| TP-A11Y-07 | Slider : pause, commandes, `prefers-reduced-motion`, une seule diapositive exposée | OK |
| TP-A11Y-08 | Toasts et dialogues SweetAlert2 : `role`, annonce, Échap, restitution du focus | OK |
| TP-A11Y-09 | Cibles tactiles ≥ 44 px (≥ 24 px minimum) | OK |
| TP-A11Y-10 | Mouvement réduit (aucune animation parasite) | OK |
| TP-A11Y-11 | Tables d'administration : `caption`, `scope`, tri annoncé, mode « cartes » mobile | OK |
| TP-A11Y-12 | Hiérarchie de titres stricte ; `lang="fr"` | OK |
| TP-A11Y-MAN-01 | Revue NVDA + Firefox : accueil, adhésion, don, contact | rapport signé |
| TP-A11Y-MAN-02 | Revue VoiceOver + Safari (macOS/iOS) : mêmes parcours | rapport signé |
| TP-A11Y-MAN-03 | Revue lecteur d'écran de l'administration : connexion + 2FA, publier une page, traiter une demande | rapport signé |

## 11. TP-SEO : référencement

| ID | Cas | Critère |
|---|---|---|
| TP-SEO-01 | Titre et description : présence, unicité, longueurs (30-60 / 70-160) | OK sur toutes les pages |
| TP-SEO-02 | Canonical absolue, identique à `og:url`, sans paramètre ni double barre ; présente dans le sitemap | OK |
| TP-SEO-03 | Open Graph et Twitter : balises complètes, image 1200×630 en URL absolue répondant 200, dimensions et alt | OK |
| TP-SEO-04 | JSON-LD : extraction, validité syntaxique et sémantique (schéma), URLs absolues, pas de champ vide ; Event absent sans date, présent avec date ; FAQPage = FAQ visible | OK |
| TP-SEO-05 | BreadcrumbList = fil d'Ariane visible | OK |
| TP-SEO-06 | Hiérarchie H1 à H4 : un seul h1, pas de saut, pas de titre vide, pied de page en h2 | OK sur toutes les pages |
| TP-SEO-07 | Images : `alt` ET `title` non vides sur toute image informative ; `alt=""` sur décorative ; `width`/`height` présents | 0 exception |
| TP-SEO-08 | `sitemap.xml` : validité XSD, URLs 200 indexables, `lastmod` réels, pas de brouillon ; `robots.txt` cohérent (Disallow en non-production) | OK |
| TP-SEO-09 | `noindex` + `X-Robots-Tag` sur admin, confirmations, aperçu, erreurs | OK |
| TP-SEO-10 | Codes HTTP : 404 réel, 301 des anciennes URL, pas de soft 404 | OK |
| TP-SEO-11 | Maillage interne (TP-LINKS-05), ancres descriptives (pas de « cliquez ici ») | OK |
| TP-SEO-12 | Validation HTML (`vnu`) | 0 erreur |
| TP-SEO-13 | Redirection HTTP vers HTTPS, www/apex en un saut | OK |
| TP-SEO-14 | Une modification de titre/description depuis l'administration se reflète dans `<title>`, `og:*`, sitemap (`lastmod`) | OK |

## 12. TP-FORM : formulaires et antispam

| ID | Cas | Critère |
|---|---|---|
| TP-FORM-01 | Adhésion valide | fiche créée (statut `new`), référence, consentement lié à la version légale, notification interne sans contenu, champs chiffrés en base brute |
| TP-FORM-02 | Don valide (chaque mode et montant, « Autre » avec montant personnalisé) | fiche créée, pas de donnée de paiement |
| TP-FORM-03 | Contact valide | fiche créée, motif, référence |
| TP-FORM-04 | Newsletter : inscription, e-mail de confirmation, confirmation, désinscription ; lien expiré ou déjà utilisé ; réponse identique pour adresse existante ou non | OK |
| TP-FORM-05 | Validation : champs requis, longueurs, e-mail invalide, montant négatif ou nul, valeur hors liste, consentement absent | messages en français, accessibles, saisie conservée |
| TP-FORM-06 | Honeypot rempli | acceptation apparente, rien enregistré |
| TP-FORM-07 | Soumission en moins de 3 s | rien enregistré |
| TP-FORM-08 | Limitation : 6e soumission en 1 h depuis la même IP ; 4e par jour avec le même e-mail | 429 convivial avec repli |
| TP-FORM-09 | Double clic, rechargement après envoi | 1 seule fiche |
| TP-FORM-10 | Sans JavaScript | soumission HTML fonctionnelle |
| TP-FORM-11 | Panne SMTP simulée | fiche créée, e-mail en file avec reprise, aucun message d'erreur technique pour la personne |
| TP-FORM-12 | Charges malicieuses (XSS, SQL, formules `=`) dans tous les champs | stockées inertes, échappées à l'affichage, neutralisées à l'export |
| TP-FORM-13 | Champ « Autre montant » : affichage conditionnel accessible (`aria-expanded`/`hidden`) | OK |
| TP-FORM-14 | Interrupteur « formulaires désactivés » (paramètre) | message de repli (téléphone, WhatsApp, e-mail) |
| TP-FORM-15 | Données reçues au-delà des tailles maximales | refus 422, pas d'erreur 500 |

## 13. TP-SEC : sécurité

Chaque test correspond à une leçon de l'audit besypo (C1 à E7) ou à une exigence NFR-SEC.

| ID | Leçon / exigence | Test |
|---|---|---|
| TP-SEC-01 | C1, NFR-SEC-01 | Parcourir **toutes** les routes enregistrées (`route:list`) et vérifier que toute route non publique répond 302/401/403 sans session ; aucune route de suppression en `GET` |
| TP-SEC-02 | C2 | Mot de passe oublié : réponse identique pour compte existant ou non ; jeton aléatoire, haché, 60 min, usage unique ; limitation de débit ; aucun jeton dans la réponse |
| TP-SEC-03 | C3 | Aucune route d'inscription ; un compte créé par invitation sans 2FA ne peut accéder qu'à la configuration ; invitation expirée refusée |
| TP-SEC-04 | C4, E4, NFR-SEC-02 | Matrice rôle × route × résultat ; un éditeur reçoit 403 sur `members.*`, `donations.*`, `messages.*`, `newsletter.*` ; références opaques ; énumération d'identifiants impossible ; lecture de fiche personnelle journalisée |
| TP-SEC-05 | C5, NFR-SEC-10 | Requêtes sur `/.env`, `/.git/config`, `/storage/logs/laravel.log`, `/vendor/autoload.php`, `/composer.json`, `/database/*.sqlite`, `/error_log`, `/backup.sql`, `/.user.ini`, `/public/../` : 403/404 ; contrôle de déploiement : aucun fichier interdit dans la racine web |
| TP-SEC-06 | E1 | Analyse statique : aucun `DB::raw`, `whereRaw`, `selectRaw` ni `orderByRaw` avec entrée utilisateur ; tests d'injection sur recherche, tri, filtres, URL |
| TP-SEC-07 | E2 | Écriture sans jeton CSRF : 419 ; requêtes Livewire sans jeton refusées |
| TP-SEC-08 | E3 | Régénération d'identifiant de session à la connexion ; attributs du cookie (`Secure`, `HttpOnly`, `SameSite`) ; expiration d'inactivité ; 5 échecs par minute → blocage ; message d'erreur générique ; déconnexion invalide la session ; changement de mot de passe invalide les autres sessions |
| TP-SEC-09 | E5, NFR-SEC-11 | Envoi de faux JPEG contenant du PHP, SVG, fichier trop grand, double extension, type MIME falsifié : refus ; fichier accepté ré-encodé, nom généré, hors de toute exécution ; aucun envoi côté public |
| TP-SEC-10 | E6, NFR-SEC-07 | Charges XSS dans tous les champs (formulaires publics et admin, paramètres, texte riche) : jamais exécutées dans l'administration ni côté public ; texte riche assaini |
| TP-SEC-11 | E7, NFR-SEC-09 | En-têtes présents (HSTS, nosniff, Referrer-Policy, Permissions-Policy, frame-ancestors, COOP, CSP) ; `APP_DEBUG=false` : une erreur 500 forcée ne montre ni pile ni chemin ni requête ; note A au test d'en-têtes |
| TP-SEC-12 | NFR-SEC-03 | Désactivation de la 2FA impossible sans mot de passe ; codes de récupération à usage unique |
| TP-SEC-13 | Livewire | Altération des propriétés publiques côté client (identifiant de modèle, rôle) : refusée (`#[Locked]`, autorisation dans chaque action) ; appel direct d'une méthode publique non autorisée : 403 |
| TP-SEC-14 | Élévation de privilèges | Un utilisateur ne peut pas se donner un rôle, ni modifier un super-administrateur ; dernier super-administrateur protégé |
| TP-SEC-15 | Exports | Formules de tableur neutralisées ; export exige permission et mot de passe récent ; lien signé expirant |
| TP-SEC-16 | Dépendances | `composer audit` et `npm audit` sans vulnérabilité haute/critique |
| TP-SEC-17 | Secrets | Scan du dépôt et de l'historique : aucun secret ; `.env.example` sans valeur sensible |
| TP-SEC-18 | ZAP | Analyse passive en nocturne ; analyse active avant production sur la recette : 0 alerte haute/critique |
| TP-SEC-19 | TLS | TLS 1.2+ seulement, certificat valide, HSTS |
| TP-SEC-20 | Redirections ouvertes | paramètres `redirect`/`next` refusent les domaines externes |
| TP-SEC-21 | SSRF/téléversement distant | aucune fonction ne récupère une URL fournie par l'utilisateur |
| TP-SEC-22 | Clickjacking | l'administration ne peut pas être affichée dans un cadre |
| TP-SEC-23 | Revue manuelle | revue de code des Policies, des composants Livewire, des Actions de conformité, avant production |

## 14. TP-PRIV : données personnelles

| ID | Cas | Critère |
|---|---|---|
| TP-PRIV-01 | Dump de la base de test après création de fiches | aucun e-mail, nom ou message en clair dans les tables de relation |
| TP-PRIV-02 | Journaux d'activité et applicatifs, e-mails de notification, URL, pages d'erreur | aucune donnée personnelle |
| TP-PRIV-03 | Consentement présent et lié à la version légale pour 100 % des fiches ; retrait de consentement newsletter | OK |
| TP-PRIV-04 | Purge : avancer le temps (3 ans après le dernier échange ; fin d'adhésion + 3 ans ; 12 mois) | supprimé ou anonymisé comme prévu ; compteurs journalisés seuls |
| TP-PRIV-05 | Effacement individuel : toutes les tables liées à l'empreinte d'e-mail, newsletter comprise | 0 reste, trace sans donnée |
| TP-PRIV-06 | Site public : aucun cookie sans formulaire soumis ; après soumission : cookie de session + jeton CSRF seulement ; aucune requête vers un tiers | OK |
| TP-PRIV-07 | Cohérence cookies publiés / réels : la politique liste exactement les cookies et stockages observés | OK |
| TP-PRIV-08 | Adresse IP : jamais en clair en base métier ; empreinte salée | OK |
| TP-PRIV-09 | Dépôt, seeders, fixtures, captures : aucune donnée personnelle réelle (scan de motifs d'e-mails/téléphones hors domaines factices) | OK |
| TP-PRIV-10 | Registre des droits : échéance à 1 mois, alerte à J-7 | OK |
| TP-PRIV-11 | Exports : journalisés, permissions, durée de vie du fichier | OK |

## 15. TP-ADM : tableau de bord

| ID | Cas | Critère |
|---|---|---|
| TP-ADM-01 | Chaque module (FRS §15 à §34) : création, lecture, modification, suppression logique, restauration, recherche, tri, filtre, pagination | conforme aux critères d'acceptation du module |
| TP-ADM-02 | Permissions par rôle : pour chaque rôle, les entrées de menu et actions visibles correspondent à la matrice ; accès direct par URL refusé | 403 |
| TP-ADM-03 | Publication : brouillon invisible, publication visible en < 5 s, programmation, dépublication, retour à une révision | OK |
| TP-ADM-04 | Médiathèque : refus sans alt/title, refus de suppression d'un média utilisé, variantes générées, EXIF supprimé | OK |
| TP-ADM-05 | Adhésions : cycle nouvelle → en cours → acceptée → membre ; refus avec motif ; fin d'adhésion recalcule l'échéance | OK |
| TP-ADM-06 | Dons : cycle nouvelle → contactée → confirmée ; reçu ; rapport cohérent avec la liste | OK |
| TP-ADM-07 | Messages : lecture, réponse par e-mail, spam, archivage | OK |
| TP-ADM-08 | Légal : nouvelle version, ancienne conservée, publication avec mot de passe, blocage si `[À compléter…]` | OK |
| TP-ADM-09 | Utilisateurs : invitation, activation, 2FA, suspension, dernier super-administrateur protégé | OK |
| TP-ADM-10 | Journal : toute action sensible visible, filtrable, exportable ; aucune donnée personnelle | OK |
| TP-ADM-11 | Tableau de bord : chiffres égaux aux listes filtrées ; rôle éditeur sans KPI de données personnelles | OK |
| TP-ADM-12 | Toasts et confirmations SweetAlert2 : chaque action destructive demande confirmation ; chaque succès/erreur affiche un toast accessible | OK |
| TP-ADM-13 | Responsive : écrans principaux à 390, 768, 1440 px, tables en cartes sur mobile | OK |
| TP-ADM-14 | Expiration de session pendant une édition : brouillon récupéré après reconnexion ; pas de perte | OK |
| TP-ADM-15 | Utilisabilité : 3 éditeurs sans formation préalable (30 min) réalisent 6 tâches types | ≥ 90 % de réussite |

## 16. Tests d'exploitation

| ID | Cas | Critère |
|---|---|---|
| TP-OPS-01 | Déploiement scripté sur recette, puis retour arrière | OK |
| TP-OPS-02 | Sauvegarde quotidienne et **restauration complète** sur un environnement vierge | données et médias identiques ; durée ≤ RTO |
| TP-OPS-03 | Planificateur : purge, nettoyage des journaux, file d'attente | exécutés, visibles dans « Santé » |
| TP-OPS-04 | Échec de tâche : visible et relançable ; alerte e-mail | OK |
| TP-OPS-05 | Mode maintenance et page 503 | OK |
| TP-OPS-06 | Limite de connexions MySQL simulée | reprise puis 503 sobre |
| TP-OPS-07 | Tests de fumée post-déploiement (SRS-DEP-03) | OK |
| TP-OPS-08 | Rotation de clé (hash) et procédure de création/suppression d'administrateur | procédures vérifiées |

## 17. Critères de sortie et gestion des défauts

| Gravité | Définition | Règle |
|---|---|---|
| Bloquant | Perte ou fuite de données, contournement d'authentification, site inutilisable | Corrigé avant toute poursuite |
| Majeur | Fonction principale inutilisable, écart de parité > seuil, violation a11y critique, budget de performance dépassé | Corrigé avant recette client |
| Mineur | Défaut contournable, écart cosmétique hors parité | Corrigé ou planifié avec accord |
| Amélioration | Hors exigences | Backlog |

Sortie de recette : 0 bloquant, 0 majeur ouvert ; tous les TP verts ; Lighthouse > 90 partout ; TP-PAR vert ; rapport de tests signé par le client ; reliquat de défauts mineurs consigné.

## 18. Matrice exigences / tests

| Exigence | Tests |
|---|---|
| BR-001, NFR-PAR | TP-PAR-01 à 12 |
| BR-002 | TP-IMPORT-01 à 08 |
| BR-004, BR-005 | TP-FORM-01 à 15, TP-SEC-15 |
| BR-006, BR-025 | TP-PRIV-03 à 05, 10 ; TP-UNIT-02 ; TP-ADM-08 |
| BR-007 à BR-010 | TP-ADM-05 à 07, TP-FORM-04 |
| BR-011 | TP-ADM-11 |
| BR-012, BR-013 | TP-SEC-01 à 04, 08, 12, 14 ; TP-ADM-09, 10 |
| BR-014, BR-017 | TP-SEO-01 à 14, TP-LINKS-03, 06 |
| BR-015, NFR-PERF | TP-LH, TP-PERF, TP-NAV, TP-CHARGE |
| BR-016, NFR-A11Y | TP-A11Y-01 à 12, TP-A11Y-MAN |
| BR-018, BR-020 | TP-PRIV-06, 07 ; TP-ADM-08 ; TP-IMPORT-06 |
| BR-019 | TP-ADM-04, TP-SEO-07, TP-UNIT-08 |
| BR-021 | TP-SEC-11, TP-FUNC-01 |
| BR-022, BR-023 | TP-OPS-01 à 08 |
| NFR-SEC | TP-SEC-01 à 23 |
| NFR-PRIV | TP-PRIV-01 à 11 |
