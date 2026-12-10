# NFRS : Non-Functional Requirements Specification

Projet **besyp-laravel** · Version 1.0 du 7 décembre 2026
Chaque exigence est mesurable, avec sa méthode de vérification (renvoi vers [PLAN_DE_TESTS](PLAN_DE_TESTS.md)).

## Sommaire

1. [Conventions de mesure](#1-conventions-de-mesure)
2. [Performance](#2-performance)
3. [Accessibilité](#3-accessibilité)
4. [SEO technique](#4-seo-technique)
5. [Sécurité](#5-sécurité)
6. [Protection des données](#6-protection-des-données)
7. [Fiabilité et disponibilité](#7-fiabilité-et-disponibilité)
8. [Maintenabilité et qualité du code](#8-maintenabilité-et-qualité-du-code)
9. [Compatibilité](#9-compatibilité)
10. [Ergonomie et contenu](#10-ergonomie-et-contenu)
11. [Observabilité et exploitation](#11-observabilité-et-exploitation)
12. [Éco-conception et sobriété](#12-éco-conception-et-sobriété)
13. [Parité visuelle](#13-parité-visuelle)
14. [Questions ouvertes](#14-questions-ouvertes)

---

## 1. Conventions de mesure

| Terme | Définition |
|---|---|
| Profil mobile | Émulation d'un téléphone milieu de gamme 390×844, CPU ralenti ×4, réseau « Fast 4G » (Lighthouse mobile par défaut : 1,6 Mbit/s, 150 ms) |
| Profil bureau | 1440×900, sans ralentissement CPU, réseau haut débit |
| Profil réseau limité | 3G rapide (1,6 Mbit/s, 300 ms) pour les tests de robustesse, objectifs assouplis |
| Page publique non cachée | Premier accès après invalidation de cache |
| Page cachée | Accès suivant, contenu servi depuis le cache applicatif |
| « Chargement < 2 s » (exigence du client) | Interprétation proposée, à valider (Q-NF-01) : sur profil bureau et sur profil mobile « Fast 4G », LCP ≤ 2,0 s et événement `load` ≤ 2,0 s sur toutes les pages publiques, cache chaud côté serveur ; navigation interne (`wire:navigate`) perçue ≤ 500 ms |

Hébergement de référence pour les mesures : environnement de recette équivalent à la production (HTTP/2, compression, cache HTTP actifs). Les mesures sur serveur de développement ne comptent pas.

## 2. Performance

| ID | Exigence | Cible | Vérification |
|---|---|---|---|
| NFR-PERF-01 | Lighthouse Performance, pages publiques, mobile et bureau | ≥ 90 sur chaque page (objectif 95) | TP-LH |
| NFR-PERF-02 | LCP | ≤ 2,0 s (mobile Fast 4G), ≤ 1,2 s (bureau) | TP-LH |
| NFR-PERF-03 | CLS | ≤ 0,05 (objectif 0) : `width`/`height` partout, polices avec `size-adjust` ou `swap` sans saut | TP-LH |
| NFR-PERF-04 | INP / TBT | INP ≤ 200 ms ; TBT ≤ 150 ms | TP-LH |
| NFR-PERF-05 | TTFB serveur, page cachée / non cachée | ≤ 200 ms / ≤ 600 ms | TP-PERF |
| NFR-PERF-06 | Poids initial de l'accueil (HTML + CSS + JS + polices + image LCP), compressé | ≤ 300 Ko ; page complète après défilement ≤ 900 Ko | TP-PERF |
| NFR-PERF-07 | JavaScript public (Livewire + Alpine + code maison), compressé | ≤ 90 Ko (à confirmer sur la version installée) ; aucune autre bibliothèque ; SweetAlert2 non chargé sur le site public. **Confirmé en phase 9** : Livewire 4 CSP seul pèse ≈ 100 Ko gzip / 96 Ko Brotli, le budget n'est donc tenu que pour le JS **au chargement** (3,2 Ko) : Livewire est chargé à la demande (ADR-75) | TP-PERF |
| NFR-PERF-08 | CSS public par page, compressé | ≤ 25 Ko ; feuilles par famille de gabarit | TP-PERF |
| NFR-PERF-09 | Nombre de requêtes au chargement de l'accueil | ≤ 15 | TP-PERF |
| NFR-PERF-10 | Requêtes SQL par page publique non cachée / cachée | ≤ 15 / 0 ; pas de requête N+1 (test automatique) | TP-PERF |
| NFR-PERF-11 | Images : WebP, `srcset`/`sizes` justes, `loading="lazy"` hors LCP, ≤ 150 Ko par visuel de contenu ≤ 640 px, ≤ 250 Ko pour le héros 1440 px | | TP-PERF |
| NFR-PERF-12 | Polices : 1 fichier latin préchargé (≈ 37 Ko), `latin-ext` à la demande | | TP-PERF |
| NFR-PERF-13 | Cache HTTP : assets versionnés `immutable` 1 an ; HTML court avec validation ; compression Brotli ou gzip. **Phase 9** : validation de l'HTML non faite (nonce CSP et jeton de formulaire par requête, ADR-72) | | TP-PERF |
| NFR-PERF-14 | Navigation interne sans rechargement : changement de page perçu ≤ 500 ms (préchargement au survol/toucher), sans nouvelle requête de feuille de style ni de script | | TP-NAV |
| NFR-PERF-15 | Tableau de bord : liste de 10 000 lignes paginée, affichage ≤ 1,5 s ; recherche ≤ 800 ms ; export de 10 000 lignes en file ≤ 60 s | | TP-PERF |
| NFR-PERF-16 | Charge : 50 utilisateurs simultanés sur pages publiques et 10 sur l'administration sans erreur, p95 ≤ 1,5 s (hébergement de recette) | | TP-CHARGE |
| NFR-PERF-17 | Dégradation sur réseau limité : accueil utilisable (contenu lisible) en ≤ 4 s sur profil « réseau limité » | | TP-PERF |

## 3. Accessibilité

Référentiel : WCAG 2.2 niveau AA (site public et tableau de bord). Déclaration d'accessibilité publiée (Should).

| ID | Exigence | Vérification |
|---|---|---|
| NFR-A11Y-01 | 0 violation axe-core de gravité critique ou sérieuse sur toutes les pages publiques et tous les écrans d'administration (clair et, si prévu, sombre) | TP-A11Y |
| NFR-A11Y-02 | Lighthouse Accessibilité ≥ 95 | TP-LH |
| NFR-A11Y-03 | Contrastes : texte ≥ 4,5:1, grand texte et composants d'interface ≥ 3:1 ; les valeurs mesurées de `besyp-refonte` (plus bas : blanc sur bleu 5,15:1 ; bordures de champs 3,55:1) ne doivent pas régresser | TP-A11Y |
| NFR-A11Y-04 | Navigation 100 % clavier, ordre de tabulation logique, focus **toujours visible** (contour ≥ 2 px et contraste ≥ 3:1, WCAG 2.4.11/2.4.13), aucun piège de focus (hors boîtes de dialogue qui piègent et restituent) | TP-A11Y |
| NFR-A11Y-05 | Cibles tactiles ≥ 44×44 px (au minimum 24×24 px selon 2.5.8) ; boutons `.btn` ≥ 48 px comme la charte | TP-A11Y |
| NFR-A11Y-06 | Lien d'évitement, repères (`header`, `nav` nommées, `main`, `footer`), un `h1` par page, hiérarchie sans saut | TP-A11Y, TP-SEO |
| NFR-A11Y-07 | Formulaires : labels liés, `autocomplete` WCAG 1.3.5, erreurs identifiées et décrites (`aria-describedby`, `aria-invalid`), aide à la saisie, pas de dépendance à la couleur seule, authentification sans test cognitif (3.3.8 : pas de captcha de reconnaissance), saisie redondante évitée (3.3.7) | TP-A11Y |
| NFR-A11Y-08 | Carrousel : commandes précédent/suivant/pause accessibles, `aria-roledescription`, arrêt de la rotation au focus et au survol, pas de rotation si `prefers-reduced-motion` ; contrôle de pause visible (2.2.2) | TP-A11Y |
| NFR-A11Y-09 | Menus, dialogues, toasts SweetAlert2 : rôles ARIA corrects, annonce par `aria-live` (toasts `role="status"`, erreurs `role="alert"`), fermeture par Échap, restitution du focus | TP-A11Y |
| NFR-A11Y-10 | Navigation Livewire : après `wire:navigate`, titre mis à jour, focus déplacé, changement annoncé | TP-NAV |
| NFR-A11Y-11 | Texte redimensionnable à 200 % et zoom à 400 % sans perte de contenu ni défilement horizontal (reflow à 320 px) ; viewport sans blocage du zoom | TP-A11Y |
| NFR-A11Y-12 | `prefers-reduced-motion` respecté (animations d'apparition, slider, compteurs, barre de progression, transitions de page) | TP-A11Y |
| NFR-A11Y-13 | Images : alt pertinent ; décoratives `alt=""` ; contenus animés sans clignotement > 3 par seconde | TP-A11Y |
| NFR-A11Y-14 | Tableaux de données (administration) : `caption`, `scope`, ordre de lecture ; graphiques avec alternative textuelle ou tableau | TP-A11Y |
| NFR-A11Y-15 | Langue de la page `fr` ; changements de langue balisés (`lang`) pour tout passage dans une autre langue | TP-A11Y |
| NFR-A11Y-16 | Revue manuelle avec lecteur d'écran (NVDA + Firefox, VoiceOver + Safari) des parcours : accueil, adhésion, don, contact, connexion + 2FA, traitement d'une demande | TP-A11Y-MAN |

## 4. SEO technique

| ID | Exigence | Vérification |
|---|---|---|
| NFR-SEO-01 | Lighthouse SEO = 100 sur toutes les pages publiques indexables | TP-LH |
| NFR-SEO-02 | Une seule balise `<title>` (30-60 caractères) et une `meta description` (70-160) uniques par page | TP-SEO |
| NFR-SEO-03 | Canonical absolue, sans double barre ni paramètre ; cohérente avec `og:url` et le sitemap | TP-SEO |
| NFR-SEO-04 | Open Graph et Twitter Card complets, image absolue 1200×630 accessible (code 200) | TP-SEO |
| NFR-SEO-05 | JSON-LD valide (Organisation/NGO, WebSite, BreadcrumbList, FAQPage, Event si date, ContactPage) ; 0 erreur au validateur de données structurées | TP-SEO |
| NFR-SEO-06 | Toute image de contenu porte `alt` **et** `title` non vides ; image décorative : `alt=""` ; contrôle bloquant en administration et test sur les pages rendues | TP-SEO |
| NFR-SEO-07 | Hiérarchie H1 à H4 stricte : un `h1`, aucun niveau sauté, pas de titre vide, pas de titre utilisé pour la mise en forme | TP-SEO |
| NFR-SEO-08 | `sitemap.xml` valide au schéma, `lastmod` réels, uniquement des pages 200 indexables ; `robots.txt` cohérent | TP-SEO |
| NFR-SEO-09 | 0 lien interne cassé ; 0 chaîne de redirections > 1 ; anciennes URL redirigées en 301 en un saut | TP-LINKS |
| NFR-SEO-10 | Chaque page indexable reçoit ≥ 3 liens internes entrants et envoie ≥ 3 liens sortants internes ; aucune page orpheline ; ancres descriptives | TP-LINKS |
| NFR-SEO-11 | Vraies pages 404/410 avec bon code HTTP ; pas de « soft 404 » | TP-SEO |
| NFR-SEO-12 | Administration, confirmations, aperçu, erreurs : `noindex` + `X-Robots-Tag` | TP-SEO |
| NFR-SEO-13 | Core Web Vitals au vert (voir NFR-PERF) | TP-LH |
| NFR-SEO-14 | HTTPS partout, redirection HTTP vers HTTPS, redirection `www` vers apex (ou l'inverse) en un seul saut, HSTS | TP-SEC |
| NFR-SEO-15 | HTML valide (validateur W3C : 0 erreur) | TP-HTML |

## 5. Sécurité

Référentiel : OWASP ASVS niveau 2 pour l'administration, niveau 1 pour le site public ; leçons de l'audit besypo.

| ID | Exigence | Vérification |
|---|---|---|
| NFR-SEC-01 | Aucune route d'administration accessible sans authentification : test automatisé parcourant toutes les routes enregistrées | TP-SEC |
| NFR-SEC-02 | Toute action est autorisée par une Policy ; test d'accès par rôle (matrice rôle × route × résultat attendu) ; test IDOR (un utilisateur ne lit pas la fiche d'un autre périmètre ; références opaques) | TP-SEC |
| NFR-SEC-03 | 2FA obligatoire pour 100 % des comptes ; impossible de l'éviter | TP-SEC |
| NFR-SEC-04 | Mots de passe ≥ 12 caractères, non compromis (`Password::uncompromised`), hachage Argon2id ou bcrypt coût ≥ 12 ; limitation de la connexion (5 essais/min/e-mail+IP), verrouillage progressif | TP-SEC |
| NFR-SEC-05 | Sessions : régénération à la connexion, cookie `Secure`, `HttpOnly`, `SameSite=Lax`, expiration d'inactivité 60 min (administration), invalidation à la déconnexion et au changement de mot de passe | TP-SEC |
| NFR-SEC-06 | Aucune injection SQL : requêtes paramétrées uniquement ; analyse statique des appels bruts | TP-SEC |
| NFR-SEC-07 | Aucune XSS : échappement systématique ; HTML riche assaini (liste blanche) ; scans automatisés et tests de charges malicieuses dans tous les champs | TP-SEC |
| NFR-SEC-08 | CSRF actif sur toutes les écritures ; jeton absent ou invalide = 419 | TP-SEC |
| NFR-SEC-09 | En-têtes de sécurité (HSTS, nosniff, Referrer-Policy, Permissions-Policy, X-Frame-Options/frame-ancestors, COOP) et CSP stricte (sans `unsafe-inline` ; `unsafe-eval` seulement si la version d'Alpine l'impose, documenté) ; note A ou mieux au test d'en-têtes | TP-SEC |
| NFR-SEC-10 | Aucun fichier sensible servi : `.env`, `.git`, `storage`, `vendor`, `composer.*`, `*.sql`, `*.log`, `error_log`, sauvegardes, `.user.ini` répondent 403/404 ; la racine web ne contient que `public/` ; le test d'accès à une liste de chemins interdits passe | TP-SEC |
| NFR-SEC-11 | Téléversements : validation par contenu, taille, dimensions, nom généré, ré-encodage, aucun fichier exécutable stocké dans le web, SVG refusé | TP-SEC |
| NFR-SEC-12 | Aucune divulgation : `APP_DEBUG=false`, pas de pile, messages d'erreur génériques, pas de différence de réponse selon l'existence d'un compte ou d'une adresse | TP-SEC |
| NFR-SEC-13 | Dépendances : `composer audit` et `npm audit` sans vulnérabilité haute ou critique ; mises à jour mensuelles | TP-SEC |
| NFR-SEC-14 | Secrets uniquement en variables d'environnement ; aucune valeur secrète dans le dépôt (scan de secrets en CI) | TP-SEC |
| NFR-SEC-15 | Antispam : un robot sans JavaScript remplissant le leurre n'enregistre rien ; au-delà de 5 soumissions/heure/IP : 429 ; test de soumissions concurrentes | TP-SEC |
| NFR-SEC-16 | Exports : neutralisation des formules, permission dédiée, journalisation | TP-SEC |
| NFR-SEC-17 | Journal de sécurité complet et infalsifiable par l'interface (lecture seule) | TP-SEC |
| NFR-SEC-18 | Test d'intrusion (outil automatique type OWASP ZAP en mode actif sur recette) sans alerte haute/critique ; revue de sécurité manuelle avant production | TP-SEC |
| NFR-SEC-19 | TLS 1.2+ uniquement ; certificat valide ; renouvellement surveillé | TP-SEC |
| NFR-SEC-20 | Les liens signés (newsletter, invitation, aperçu, export) expirent et sont à usage unique ou limité | TP-SEC |

## 6. Protection des données

| ID | Exigence | Vérification |
|---|---|---|
| NFR-PRIV-01 | Champs personnels chiffrés au repos (vérification : dump de la base ne contient pas d'e-mails ni de messages en clair) | TP-PRIV |
| NFR-PRIV-02 | Aucune donnée personnelle dans journaux d'activité, journaux applicatifs, e-mails de notification, URL, messages d'erreur | TP-PRIV |
| NFR-PRIV-03 | Consentement enregistré pour 100 % des soumissions, lié à la version légale | TP-PRIV |
| NFR-PRIV-04 | Purge automatique aux échéances validées : 3 ans après le dernier échange (demandes et messages), durée d'adhésion + 3 ans (adhésions), 12 mois (journaux techniques) ; vérification sur données factices à échéance simulée | TP-PRIV |
| NFR-PRIV-05 | Effacement individuel complet en ≤ 1 minute, trace sans donnée | TP-PRIV |
| NFR-PRIV-06 | Aucun traceur ni requête vers un tiers sur le site public (pas d'analytics, de police, de CDN, de captcha) ; aucun cookie déposé en l'absence de formulaire soumis | TP-PRIV |
| NFR-PRIV-07 | Cohérence entre politique de cookies publiée et traceurs réels | TP-PRIV |
| NFR-PRIV-08 | Adresses IP non stockées en clair dans les tables métier ; empreintes salées à rotation | TP-PRIV |
| NFR-PRIV-09 | Aucune donnée personnelle réelle dans le dépôt, les seeders, les fixtures, les captures de parité, les jeux de test | TP-PRIV |
| NFR-PRIV-10 | Registre des demandes de droits traité dans le mois | TP-PRIV |

## 7. Fiabilité et disponibilité

| ID | Exigence | Cible |
|---|---|---|
| NFR-REL-01 | Disponibilité du site public | ≥ 99,5 % mensuelle (dépend de l'hébergeur) |
| NFR-REL-02 | Aucune perte de soumission : si l'enregistrement échoue, message clair et saisie conservée ; si l'envoi d'e-mail échoue, la fiche existe quand même | 0 perte |
| NFR-REL-03 | Reprise de connexion MySQL (3 essais) et page 503 sobre en cas de limite de connexions (problème déjà rencontré chez l'hébergeur) | |
| NFR-REL-04 | Sauvegarde quotidienne, conservation 30 jours, copie hors serveur, **RPO ≤ 24 h, RTO ≤ 4 h** ; restauration testée à chaque jalon | |
| NFR-REL-05 | Migrations réversibles sauf mention ; déploiement avec mode maintenance et retour arrière documenté | |
| NFR-REL-06 | Jobs idempotents, reprise sur échec (3 essais, backoff) ; tâches échouées visibles et relançables | |
| NFR-REL-07 | Dégradation gracieuse si Livewire ou JavaScript indisponible : contenu lisible, navigation par liens classiques, formulaires soumis en HTML | |
| NFR-REL-08 | Fuseau horaire UTC en base, affichage Africa/Porto-Novo | |

## 8. Maintenabilité et qualité du code

| ID | Exigence | Vérification |
|---|---|---|
| NFR-MAINT-01 | Standards du dépôt : [STANDARDS_DEVELOPPEMENT](STANDARDS_DEVELOPPEMENT.md) ; Pint sans écart ; analyse statique Larastan niveau ≥ 6 sans erreur | CI |
| NFR-MAINT-02 | Couverture de tests ≥ 80 % lignes (Actions, Policies, Requests, Services) et 100 % des parcours critiques ; mutation (Could) sur Actions de conformité | CI |
| NFR-MAINT-03 | Architecture respectée : pas de logique métier dans contrôleurs/composants (revue + règle d'architecture avec Pest arch) | CI |
| NFR-MAINT-04 | Documentation à jour : README, ce dossier `docs/`, variables d'environnement, procédures d'exploitation | revue |
| NFR-MAINT-05 | Seeders de contenu rejouables ; commande d'extraction versionnée ; parité vérifiée en CI | CI |
| NFR-MAINT-06 | CI sur chaque demande de fusion : Pint, Larastan, tests, audit des dépendances, build Vite, tests de liens/HTML sur un échantillon | CI |
| NFR-MAINT-07 | Conventions de commit et de versionnement documentées ; journal des changements | revue |
| NFR-MAINT-08 | Aucune dépendance abandonnée ; nombre de paquets justifié (ADR) | revue |
| NFR-MAINT-09 | Chaque écran d'administration < 400 lignes de composant ; sections et formulaires découpés en sous-composants | revue |
| NFR-MAINT-10 | Les exigences de ce dossier sont traçables jusqu'aux tests (identifiants dans les noms de tests) | revue |

## 9. Compatibilité

| ID | Exigence |
|---|---|
| NFR-COMP-01 | Navigateurs : Chrome/Edge (2 dernières versions majeures), Firefox (2 dernières + ESR), Safari 16+ (macOS et iOS), Chrome Android, Samsung Internet ; dégradation correcte sur navigateurs plus anciens (contenu lisible) |
| NFR-COMP-02 | Écrans : 320 à 2560 px de large ; points de rupture de `besyp-refonte` (640, 700, 760, 900, 1000, 1024, 1040, 1060, 1200, 1280 px) conservés tels quels |
| NFR-COMP-03 | Serveur : PHP 8.3 (extensions : mbstring, intl si disponible, gd ou imagick, pdo_mysql, openssl, zip, fileinfo, sodium), MySQL 8.0 ; Apache ou Nginx |
| NFR-COMP-04 | Lecteurs d'écran : NVDA, VoiceOver, TalkBack |
| NFR-COMP-05 | Impression : feuille d'impression de `chrome.css` conservée pour les pages publiques |
| NFR-COMP-06 | Modes : thème clair du site public identique à l'existant ; `prefers-color-scheme` non appliqué au site public (non prévu dans `besyp-refonte`) ; le tableau de bord peut proposer un mode sombre (UI_UX_DESIGN_SYSTEM) |

## 10. Ergonomie et contenu

| ID | Exigence |
|---|---|
| NFR-UX-01 | Textes d'interface et messages d'erreur en français correct, ton cohérent, tutoiement/vouvoiement : vouvoiement |
| NFR-UX-02 | Un éditeur formé 30 minutes publie une modification sans aide ; test avec 3 utilisateurs (taux de réussite ≥ 90 %) |
| NFR-UX-03 | Toute action destructive est confirmée ; toute action réussie est confirmée par toast ; erreur explicite avec solution |
| NFR-UX-04 | Aide contextuelle et textes d'exemple dans les formulaires d'administration |
| NFR-UX-05 | Le tableau de bord est utilisable sur tablette et mobile |
| NFR-UX-06 | Aucune perte de saisie en cas d'erreur de validation, d'expiration de session (419) ou de rechargement accidentel (brouillons automatiques) |

## 11. Observabilité et exploitation

| ID | Exigence |
|---|---|
| NFR-OPS-01 | Page de santé et route `/up` ; alertes e-mail sur échec répété |
| NFR-OPS-02 | Journaux applicatifs 14 jours, niveau warning, sans donnée personnelle |
| NFR-OPS-03 | Procédures documentées : déploiement, restauration, rotation des clés, création/suppression d'un administrateur, réponse à incident, purge |
| NFR-OPS-04 | Surveillance externe de disponibilité (service gratuit sans cookie) et de l'expiration du certificat (Should) |
| NFR-OPS-05 | Rapport mensuel automatique : purges effectuées (compteurs), tâches échouées, mises à jour de sécurité en attente |

## 12. Éco-conception et sobriété

| ID | Exigence |
|---|---|
| NFR-ECO-01 | Poids de page et nombre de requêtes bornés (NFR-PERF-06, 09) |
| NFR-ECO-02 | Pas d'animation vidéo en lecture automatique, pas de bibliothèque non utilisée, images dimensionnées à l'usage |
| NFR-ECO-03 | Cache HTTP et serveur pour limiter les calculs ; planification de tâches lourdes la nuit |

## 13. Parité visuelle

| ID | Exigence | Vérification |
|---|---|---|
| NFR-PAR-01 | Pour chaque page de `besyp-refonte` et chaque largeur 1440, 1024, 768, 390 px, l'écart de pixels entre capture de référence et capture Laravel ≤ 0,3 % de la surface (animations gelées, slider sur la 1re diapositive, `prefers-reduced-motion`, données du jour masquées) | TP-PAR |
| NFR-PAR-02 | Comparaison des styles calculés des éléments clés (couleur, taille, marge, police) : 0 différence hors liste d'écarts acceptés | TP-PAR |
| NFR-PAR-03 | Comparaison du texte visible mot à mot : 0 différence hors écarts acceptés (EC-01 à EC-12) | TP-PAR |
| NFR-PAR-04 | États interactifs identiques : survol, focus, menu mobile ouvert, FAQ ouverte, bandeau cookies, formulaire en erreur | TP-PAR |
| NFR-PAR-05 | Les écarts sont consignés dans FRS §1.3 ; toute nouvelle dérogation exige l'accord écrit du client | revue |

## 14. Questions ouvertes

| ID | Question | À trancher par |
|---|---|---|
| Q-NF-01 | Confirmer l'interprétation de « chargement < 2 s » (LCP et `load` à 2,0 s sur Fast 4G / bureau, cache chaud) | Client |
| Q-NF-02 | Niveau de service d'hébergement (disponibilité, sauvegardes fournies par l'hébergeur, accès SSH) | Hébergeur |
| Q-NF-03 | Mode sombre du tableau de bord : **tranché, non** (D-01, 2026-12-07) | Client |
| Q-NF-04 | Déclaration d'accessibilité publique : à publier ? | Client |
| Q-NF-05 | Journal de sécurité : durée de conservation (proposition : 12 mois comme les journaux techniques) | Client, juriste |
