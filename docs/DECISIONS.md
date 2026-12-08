# DECISIONS : décisions du client et ADR

Projet **besyp-laravel**. Dernière mise à jour : 8 décembre 2026 (phase 1).
Deux familles : **D-xx** = décisions du client (définitives, datées 2026-12-07) ; **ADR-xx** = décisions techniques prises en phase 0, **à valider** par le client/responsable technique.

## 1. Décisions du client (2026-12-07)

| ID | Décision | Reportée dans |
|---|---|---|
| D-01 | **Pas de mode sombre** pour l'administration. | UI_UX_DESIGN_SYSTEM, LAYOUT_INSTRUCTION |
| D-02 | **Pas de Cloudflare Turnstile** : antispam = honeypot + limitation de débit + temps minimal (2 s). | SECURITE_LOGIN §7, SRS §11 |
| D-03 | **« Se souvenir de moi » : OUI** (connexion). La 2FA reste obligatoire ; cookie court : **7 jours** (`BESYP_REMEMBER_DAYS`). Une session restaurée par le cookie démarre **verrouillée** et exige mot de passe **et** code 2FA (ADR-08). | SECURITE_LOGIN §4, THREESTEP |
| D-04 | **Mesure d'audience : OUI**, sans cookie tiers, auto-hébergeable, chargée **seulement après « Tout accepter »** du bandeau `besyp-cookies` (ADR-09). | SECURITE_LOGIN SL-55, SRS §10 |
| D-05 | **Espace membre connecté : OUI** (nouveau module, après la phase 0) : profil, cotisation/adhésion, historique de dons et reçus, préférences et consentements, portabilité/suppression. Rôle `membre` distinct des rôles d'administration ; inscription membre en 3 étapes sur le site public. Le socle prévoit déjà : rôle `membre` (permissions `member_area.*`), garde par rôle (`admin.only` refuse le rôle membre), `SessionPolicy` paramétrable (`admin` / `member`), comptes `users` communs. | SRS, FRS, BASE_DE_DONNEES, PLAN_IMPLEMENTATION, ROLES_ET_PERMISSIONS, CARTOGRAPHIE |
| D-06 | **Dons** : devise **XOF** ; **aucune passerelle pour le moment** : enregistrement en base + e-mail au donateur ET e-mail à l'administrateur ; interface de passerelle prévue (adaptateurs KKiaPay, FedaPay, PayPal + adaptateur par défaut « enregistrement en base » toujours actif) ; page d'administration dédiée à la **gestion des fonds de donation** (suivi, statuts, rapprochement, exports) ; coordonnées de paiement **non publiées**. Non implémenté en phase 0 (permissions `donations.reconcile` et `donations.gateways` déjà créées). | SRS, FRS, BASE_DE_DONNEES, PLAN_IMPLEMENTATION |
| D-07 | **Reçu fiscal** : il n'y en a pas ; le client demande une **proposition** de reçu/attestation non fiscal : voir [PROPOSITION_RECU_DON](PROPOSITION_RECU_DON.md). | PROPOSITION_RECU_DON |
| D-08 | **Durées de conservation ILLIMITÉES**. Rendues configurables (`config/besyp.php` → `retention.*`, `null` = illimité, défaut), **aucune purge automatique active**. **RISQUE LÉGAL** : la limitation de la conservation est un principe de la protection des données (loi n° 2017-20 du Bénin portant Code du numérique, contrôle de l'APDP ; RGPD pour les résidents européens). Une conservation indéfinie de données de santé-adjacentes (adhésion à une association LGBTIQ) aggrave l'impact d'une fuite. Parades prévues : chiffrement des champs, minimisation, droit d'effacement sur demande (`person:erase`), politique de confidentialité qui l'énonce honnêtement. **À faire valider par un juriste** (texte de confidentialité mis à jour dans le même esprit). | SECURITE_LOGIN SL-52, SRS §10, texte de confidentialité |
| D-09 | **Sessions** : administration verrouillage ~~10 min~~ **15 min** (D-17, 2026-12-08) / expiration **30 min** ; membre verrouillage **15 min** / expiration **60 min** ; le visiteur du site public n'a **aucune session** (aucun cookie). | THREESTEP §E, SECURITE_LOGIN §4 |
| D-10 | **Chiffres officiels : LES DEUX** (nombre d'associations ET années d'existence), éditables dans le tableau de bord (modèle `Setting`). L'**année de création** pilote le calcul des années. Le statique se contredit : accueil « 50+ associations » / « 14+ années » ; `qui-sommes-nous` « 20 associations » / création **2010**. **Remplacé par D-13 (2026-12-08) : 50 associations, création 2010.** | FRS §1.3, BASE_DE_DONNEES |
| D-11 | **Actualités** = des **articles** à rédiger (les affiches restent une section). Un autre agent rédige les textes ; module prévu : articles, catégories, SEO, JSON-LD `Article`. | SRS, FRS, BASE_DE_DONNEES |
| D-12 | **Hébergement** : cPanel mutualisé TrueHost : pas de démon (files par cron `schedule:run` + `queue:work --stop-when-empty`), pas de Node en production (assets compilés et versionnés par `npm run build` en local/CI), `public/` adapté à `public_html` (voir [DEPLOIEMENT_CPANEL](DEPLOIEMENT_CPANEL.md)). | SRS §15 |

## 1 bis. Décisions du client (2026-12-08, phase 1)

| ID | Décision | Reportée dans |
|---|---|---|
| D-13 | **Chiffres officiels du site : 50 associations, création en 2010** (les « années d'actions » sont calculées : 16 en 2026). **Remplace D-10** (la question Q-CHIFFRES est close ; la valeur 2012 et les « 20 associations » n'existent plus). Corrigé dans la configuration, le seeder, une migration de données (n'écrase pas une valeur modifiée à la main), le tableau de bord et les documents (BRS, FRS, README, BASE_DE_DONNEES, PLAN). | config/besyp.php, SettingsSeeder, migration 100300 |
| D-14 | **Dons en XOF sans passerelle** : enregistrement en base ; hors phase 1, rien d'implémenté (confirme D-06). | PLAN (phases 6 et 8) |
| D-15 | **Pas de mode sombre admin** (confirme D-01) ; **pas de Turnstile** (confirme D-02). | |
| D-16 | **« Se souvenir de moi » 7 jours** avec session restaurée **verrouillée** (mot de passe + 2FA) (confirme D-03 / ADR-08, testé : cookie ~7 jours, `needs_2fa_unlock`). | LoginFlowTest |
| D-17 | **Verrouillage de session : 15 min** pour l'administration (**remplace les 10 min de D-09** ; expiration inchangée à 30 min ; membre 15 / 60 min). Avertissement 60 s avant, « Rester connecté » (`POST /administration/ping`), synchronisation des onglets (`BroadcastChannel`). | config/besyp.php, resources/js/idle.js |
| D-18 | **2FA obligatoire pour les administrateurs** ; un compte ne peut pas désactiver lui-même sa 2FA (route Fortify `DELETE /compte/2fa` refusée, 403) ; réinitialisation par un super-administrateur (mot de passe + phrase « REINITIALISER ») ou par `besyp:reset-2fa`. | ForbidSelfTwoFactorDisable |
| D-19 | **Membre = rôle `membre`** (espace membre, phase 8 bis). **Inscription ouverte à prévoir** selon le plan : aucune route d'inscription n'est créée en phase 1 (un test l'interdit) ; elle reposera sur l'assistant d'adhésion en 3 étapes (phase 6) et sur le rôle `membre`. L'assistant en 3 étapes livré en phase 1 est celui de l'**activation d'un compte invité** (même mécanique : étapes, focus, validation par étape). | PLAN §Phase 1 / 8 bis |
| D-20 | **Mesure d'audience : abstraction seulement.** `App\Support\Analytics` (fournisseurs `none`, `matomo`, `plausible`, `umami`), **Matomo auto-hébergé unique recommandé** ; aucun outil actif par défaut ; script **jamais** rendu dans le HTML, chargé par le bandeau après « Tout accepter » ; HTTPS imposé ; origine ajoutée à la CSP seulement si configurée. Choix de l'hébergement de Matomo (cPanel mutualisé : PHP/MySQL suffisent, contrairement à Plausible/Umami) à confirmer. | App\Support\Analytics |

### Choix techniques de la phase 1 (à valider)
- **ADR-13** Livewire en mode `csp_safe` (`config/livewire.php`) : la CSP n'autorise pas `unsafe-eval`. Conséquences : pas d'objet littéral dans `wire:click`, modales/confirmations en JS vanille (`modals.js`, `confirm.js`), SweetAlert2 chargé à la demande.
- **ADR-14** Les requêtes Livewire rejouent `SessionPolicy`, `EnsureAdministrator`, `EnsureTwoFactor` (`Livewire::addPersistentMiddleware`) : sans cela une session verrouillée pourrait encore exécuter des actions. Vérifié en navigateur (423 -> écran de verrouillage).
- **ADR-15** Actions sensibles : l'horodatage `auth.password_confirmed_at` (15 min, `auth.password_timeout`) est la seule autorité ; la modale `admin.confirm-password` ne fait que le renseigner puis relancer une méthode d'une liste blanche du composant (appel par le conteneur, services injectés). Une confirmation absente ou expirée n'exécute rien, même si l'événement est forgé.
- **ADR-16** Historique des mots de passe : table `password_histories` (empreintes), alimentée par les événements `created`/`updated` du modèle `User`, 5 derniers conservés ; un simple rehachage (`saveQuietly`) n'en crée pas. Un changement/réinitialisation ferme les autres sessions et prévient le titulaire.
- **ADR-17** Attribution des rôles : `users.create` seul permet d'inviter un éditeur, gestionnaire ou lecteur ; les rôles Administrateur et Super administrateur exigent `roles.assign` (super-administrateur) **et** la confirmation du mot de passe. Un administrateur ne gère jamais un super-administrateur ; personne ne modifie son propre rôle ; le dernier super-administrateur actif est protégé (désactivation, suppression, rétrogradation). La page Rôles est en lecture seule (matrice verrouillée, ADR-11).
- **ADR-18** Notifications de sécurité : nouvelle connexion (nouvel appareil seulement, empreinte navigateur + système, IP tronquée), mot de passe changé, 2FA réinitialisée (titulaire) ; changement de rôle, 10 échecs en 10 minutes (super-administrateurs, base + e-mail, non désactivables). Tout est en file (`ShouldQueue`), sujets sans donnée personnelle.
- **ADR-19** Correctifs de présentation publique (feuille `site.css`, sans toucher aux feuilles de la maquette) : colonnes du pied de page autorisées à rétrécir (le formulaire de newsletter n'est plus rogné à 768 px) ; en-tête resserré entre 1024 et 1199 px (le logo était écrasé et le bouton « Faire un don » coupé à 1024 px, défaut déjà présent dans la maquette). Ces deux écarts **ne sont pas inscrits dans la liste fermée EC** : ils corrigent un défaut sans changer le style aux autres largeurs.

## 2. Questions ouvertes

| ID | Question | Qui tranche |
|---|---|---|
| ~~Q-CHIFFRES~~ | **Close le 2026-12-08** : 50 associations, création en 2010 (D-13). | Client |
| Q-CONSERV | Valider le risque de la conservation illimitée (D-08) et le texte de confidentialité. | Client / juriste |
| Q-ANALYTICS | Hébergement de Matomo (recommandé, D-20) à confirmer ; l'abstraction est prête. | Client / technique |
| Q-BOOST | Le `CLAUDE.md` du projet demande d'installer Laravel Boost (`composer require laravel/boost --dev` puis `boost:install`). Non fait en phase 0 : l'installateur est interactif et **réécrit `CLAUDE.md` et `AGENTS.md`**. À décider. | Équipe technique |

## 3. ADR techniques (phase 0)

### ADR-01 : Versions installées (relevées dans `vendor/`, pas de mémoire)
PHP 8.3.30 ; Laravel **13.45.0** ; Livewire **4.4.11** ; PHPUnit 12.5.47 ; Vite **8.4.1** (Rolldown) ; Tailwind **4** (`@tailwindcss/vite`) ; Node 24.

### ADR-02 : Livewire 4.4 : écarts avec Livewire 3 (lus dans `vendor/livewire/livewire`)
- Injection automatique des assets (`inject_assets=true`) ; le nonce CSP vient de **`Vite::cspNonce()`** (donc `Vite::useCspNonce()` dans le middleware) : pas d'option dédiée à Livewire. Le mode `livewire.csp_safe` (Alpine « CSP build ») existe (`dist/livewire.csp.*`) ; non activé en phase 0 car aucun `x-data` inline n'est utilisé (JS vanilla délégué) ; à activer dès le premier composant Alpine.
- **Ne pas importer Livewire/Alpine par Vite** : Livewire embarque Alpine, injecte son script avec le nonce, et émet `livewire:navigated` / `livewire:navigating`. `alpine:init` pour `Alpine.data()` reste valable.
- Le point d'entrée des requêtes n'est plus `/livewire/update` mais `/livewire-{hash}/update` (hash dérivé de `APP_KEY`, `EndpointResolver`).
- Layout par défaut des composants pleine page : `config('livewire.component_layout')` = `layouts::app` (espace de noms `layouts` = `resources/views/layouts`) ; ce projet utilise `components/layouts/*` (composants anonymes `<x-layouts.admin>`), donc `#[Layout('components.layouts.admin')]`.
- `@livewireScriptConfig` : requis seulement si les assets ne sont pas injectés ; sans session (site public) `data-csrf` est simplement vide (`app()->has('session.store')`), ce qui permet le groupe `public` **sans session** (D-09).
- Corrections de la documentation : voir §4.

### ADR-03 : Paquets installés
| Paquet | Version | Raison | Compatibilité Laravel 13 |
|---|---|---|---|
| laravel/fortify | 1.44.0 | connexion, 2FA, reset, vérification e-mail | OK (utilise `laravel/passkeys` 0.3.0 en dépendance ; **fonction passkeys désactivée** et migration passkeys supprimée : hors périmètre) |
| spatie/laravel-permission | 8.6.0 | rôles et permissions | OK |
| spatie/laravel-activitylog | 4.12.3 | journal d'activité | OK ; **le chemin des classes est `Spatie\Activitylog\Traits\LogsActivity` et `Spatie\Activitylog\LogOptions`** |
| spatie/laravel-honeypot | 4.7.3 | antispam (D-02) | OK ; temps minimal fixé à 2 s ; actif sur les formulaires publics (phase 6) |
| intervention/image-laravel | 4.1.1 (image 4.4.3) | médias | OK (GD présent) |
| sweetalert2 (npm) | 11.26.26 | toasts | import de `dist/sweetalert2.esm.js` **sans injection de CSS** (la feuille est importée par Vite) pour respecter `style-src` sans `unsafe-inline` |

Extensions PHP vérifiées : gd, intl, mbstring, pdo_mysql, sodium, zip. Pest, Larastan : voir ADR-10.

### ADR-04 : Site public sans session
Groupe de routes `public` = `SecurityHeaders` seulement (ni cookie, ni CSRF). Test : aucun cookie sur `/`. Conséquence : les formulaires publics (phase 6) ne pourront pas s'appuyer sur la session/CSRF classique ; ils utiliseront un jeton signé court (HMAC) émis par la page + honeypot, ou un groupe dédié `public-forms` avec session limitée à ces routes. **À arbitrer au début de la phase 6.**

### ADR-05 : Connexion et URL en français, commune aux administrateurs et aux membres
Chemins Fortify via `config/fortify.php` → `paths` : `/connexion`, `/deconnexion`, `/mot-de-passe/oublie`, `/mot-de-passe/reinitialiser/{token}`, `/verification-2fa`, `/confirmation-mot-de-passe`, `/compte/2fa/*`. Administration sous `/administration` (noms `admin.*`). Pas d'inscription Fortify (`Features::registration()` retiré).

### ADR-06 : CSP
`script-src 'self' 'nonce-…'`, `style-src 'self' 'nonce-…'` (aucun `unsafe-inline`, aucun `unsafe-eval`). Les attributs `style=""` du statique ont été remplacés par des classes (pied de page). Le serveur de développement Vite (`public/hot`) n'est pas couvert : vérifier avec `npm run build`.

### ADR-07 : Politique de session (D-09)
Middleware `SessionPolicy` (`session.policy:admin|member`). Verrouillage = drapeau `locked` en session (mot de passe redemandé sur `/verrouille`, requêtes Livewire/JSON : HTTP 423) ; expiration = déconnexion complète. L'activité est comptée à chaque requête sauf pendant le verrouillage. Identifiant de session régénéré au déverrouillage.

### ADR-08 : « Se souvenir de moi » + 2FA (D-03)
Le cookie de Laravel (« recaller ») ré-authentifierait sans 2FA. Parade : un événement `Login` avec `viaRemember()` verrouille la session et exige mot de passe **et** code TOTP (ou code de récupération) pour la reprendre. Durée du cookie : `auth.guards.web.remember` = 7 jours × 1440 min.

### ADR-09 : Mesure d'audience (D-04)
Le bandeau charge un script **uniquement** après « Tout accepter » (`besyp-cookies` = `all`), via `BESYP_ANALYTICS_*` ; l'origine est ajoutée à la CSP seulement si configurée. Outils proposés (sans cookie, RGPD) : **Plausible Community Edition auto-hébergé** ou **Umami** auto-hébergé ; sur cPanel mutualisé, un auto-hébergement Node/Docker n'est pas possible : option réaliste = **Plausible Cloud (UE)** ou un second hébergement. Aucune valeur n'est configurée tant que le client n'a pas choisi. Le texte du bandeau change selon la configuration.

### ADR-10 : Qualité
PHPUnit 12.5 (déjà présent) avec MySQL `besyp_laravel_test` ; Pint ; **Larastan 3.16 / PHPStan 2.4 installés** (`phpstan.neon`, niveau 5 sur `app`, `routes`, `bootstrap/app.php` : 0 erreur ; compatible Laravel 13). **Pest non installé** : les tests sont écrits en PHPUnit (équivalent fonctionnel, aucune perte) ; l'installation de Pest 4 reste possible sans réécriture (il exécute les classes PHPUnit). `composer audit` et `npm audit --omit=dev` : 0 vulnérabilité au 2026-12-07. Les tests de sécurité s'exécutent en environnement `testing` (bcrypt coût 4, `uncompromised()` désactivé).
Piège relevé : l'attribut `#[AsCommand]` de Laravel n'existe pas en 13.45 (`Illuminate\Console\Attributes\AsCommand`) ; les commandes utilisent `$signature` / `$description`.

### ADR-11 : Verrouillage de la matrice
`RolesAndPermissionsSeeder::MATRIX` est comparée par test à `docs/instructions/ROLES_ET_PERMISSIONS.md`. Ajouts de la phase 0 : `members.view_pii`, `donations.reconcile`, `donations.gateways` (D-06), `system.force_delete` (forme technique de `*.force_delete`) et le rôle `membre` (`member_area.access`, `member_area.profile`).

### ADR-12 : Mots de passe
Bcrypt coût 12 ; 12 caractères, casse mixte, chiffre, `uncompromised()` en production, refus du nom/e-mail. Historique des 5 derniers mots de passe : fait en phase 1 (ADR-16).

## 5. Constats de la phase 0 (vérifications en navigateur réel et tests)
- **Parité d'origine** : sur `besyp-refonte`, à 768 px le formulaire newsletter du pied de page dépasse du viewport (bord droit à 901 px, coupé par `overflow-x:hidden` du `body`) ; le rendu Laravel est **identique** (feuilles reprises telles quelles). Aucune barre de défilement horizontale n'apparaît, mais le champ est partiellement masqué à 768 px : correction à décider en phase 4 (écart assumé de la liste fermée §1.3 du FRS si le client l'accepte).
- Un `public/robots.txt` statique (squelette Laravel) masquerait la route dynamique : supprimé, avec un test qui interdit tout `robots.txt` / `sitemap.xml` statique.
- Le paramètre `web:` de `withRouting()` applique automatiquement le groupe `web` (session, cookies) : les routes publiques sont donc enregistrées dans `then:` avec le seul groupe `public` (test « aucun cookie sur / »).
- L'événement `Illuminate\Auth\Events\Login` porte le **nom** de la garde (chaîne), pas l'objet : `Auth::guard($event->guard)->viaRemember()`.
- Serveur de développement : `php artisan serve` n'a pas démarré de façon fiable sous cette session Windows ; vérifications faites avec `php -S 127.0.0.1:8102` et le routeur de Laravel (équivalent). La machine était très chargée (pages à 4-6 s en mode debug sans OPcache).

## 6. Phase 2 : schéma et contenu (8 décembre 2026)

Décisions techniques **à valider** par le client / responsable technique (aucune décision du client nouvelle).

- **ADR-20** Dépendance ajoutée : `symfony/yaml ^7.4` (installé v7.4.25), pour lire le frontmatter YAML des 10 articles Markdown (analyseur maison jugé plus risqué). Déjà dans l'écosystème Symfony de Laravel ; aucun autre paquet ajouté.
- **ADR-21** Adresses publiques propres, fixées par l'extraction (modifiables en base) : pages `/{slug}` (accueil `/`), événements `/evenements/{slug}`, documents légaux `/{slug}`, articles `/actualites/{slug}`. Les anciennes adresses `.html` et les 7 règles WordPress du `.htaccess` deviennent **21 redirections 301** (18 reprises du statique, hors variantes à barre finale identiques à leur cible, + 3 pour les slugs WordPress des articles perdus). Les pages « contact » et « actualités » n'existent pas dans le statique : leurs lignes `pages` seront créées en phases 4 et 7.
- **ADR-22** Sections de page importées en **source** : chaque `<section>` de `<main>` devient une `page_sections` avec un type reconnu (liste fermée FRS §16), l'ancre, la variante `band-*` et `data` = `{heading, text, html, images[], links[]}` (+ `slides[]` pour le diaporama). `html` est le balisage du statique, conservé tel quel pour la parité (phase 4) ; il sera remplacé par des champs structurés par type au fil des phases 4 et 7. Un test vérifie qu'aucun texte du statique n'est perdu (concaténation des sections = texte de `<main>`).
- **ADR-23** Articles : les **10** articles sont importés en **brouillon** (`published_at` vide) : les 3 « perdus » (marqueurs `[À compléter par BESYP : …]`, couverture `actu-1..3`) mais aussi les 7 autres, qui portent chacun au moins un marqueur, une date `2026-12-xx` et une relecture santé/juridique à faire. `status` n'est jamais forcé à « publié » par l'import.
- **ADR-24** Écarts de schéma par rapport à BASE_DE_DONNEES §3 (le §11 des décisions de 2026-12-07 prime) : `donations` (et non `donation_intents`) + `donation_funds`, `donation_certificates`, `donation_ledger_entries` (journal en ajout seul : mises à jour et suppressions refusées par le modèle et les policies) ; `article_categories`, `tags`, `article_tag` ; `member_profiles`, `membership_subscriptions`, `member_associations` (liste des 50 associations : table prête, **aucune donnée** car les noms ne sont pas dans le statique). Montants en XOF, entiers. `partners.category` et `team_members.display_name` sont **nullables** (aucune catégorie ni nom inventé). `media` gagne `directory` (chemin sous le disque public) ; `programs` gagne `subtitle` et `items` (puces) ; `stats` gagne `computed_from` ; `events.agenda_items` est un objet `{title, items[]}` ; `posters` gagne `label`.
- **ADR-25** Chiffres officiels : `StatsSeeder` ne stocke jamais « 20 associations » ni « 14 années » : associations = `stats.associations_count` (50), années = calculées depuis `stats.founded_year` (2010). Les **textes** du statique qui contiennent encore « 20 associations » (9 occurrences, 7 pages) sont importés tels quels et signalés (avertissement AN-01) : à corriger par l'éditeur ou en phase 4.
- **ADR-26** Portraits de l'équipe : importés **visibles** pour garder la parité avec le site déjà public ; le consentement (`consent_obtained_at`) n'est pas enregistré et `TeamMember::canBePublished()` le signale (avertissement d'import). Le poste « responsable plaidoyer » reste **sans nom** (AN-05).
- **ADR-27** Réseaux sociaux : les trois adresses du statique sont celles des pages d'accueil de Facebook, LinkedIn et X (pas celles de BESYP) : importées **masquées** (`is_visible = 0`) en attendant Q-06. Montants de don : `forms.donation_suggested_amounts` vide et marqué question ouverte (le statique propose 20 à 100 USD, la décision D-06 impose le XOF) ; les montants USD sont gardés pour mémoire (`forms.donation_static_amounts_usd`).
- **ADR-28** Import : clés `source_key` stables (`home.section.03`, `faq.home.2`…), empreinte `source_hash` calculée sur la ligne JSON ; `edited_at` posé par l'observateur de `HasSource` à la première modification manuelle d'une fiche importée ; l'import (`HasSource::importing()`) ne le pose jamais. Fiche éditée = ignorée et signalée ; `--force` l'écrase (interdit en production sans `--i-know-what-i-do`). Les réglages (`settings`) sont créés s'ils manquent et **jamais** écrasés. Les suppressions du statique ne suppriment rien (rapport « orphelins »). L'import n'écrit aucun compte ni donnée personnelle.
- **ADR-29** Conformité : `HasPersonalData` calcule l'empreinte d'e-mail (HMAC, clé `BESYP_HASH_KEY`), la référence publique aléatoire (`DON-AAAA-NNNNNN`, `ADH-`, `MSG-`, `DRT-`), l'échéance de conservation (NULL tant que `besyp.retention.*` vaut `null`, décision D-08) et l'anonymisation (statut, intérêts et dates conservés, e-mail remplacé par `anonymise-xxxx@anonymise.invalid`). `LogsChanges` limite le journal d'activité aux clés non personnelles pour les modèles de données personnelles. Policies : une par modèle, branchées sur les permissions existantes (le seeder de rôles n'a pas été modifié : pas de permission `newsletter.update` ni `pages.create`, les actions d'écriture réutilisent `newsletter.view` / `pages.update`, à affiner en phase 7/8).
- **ADR-30** Passerelles de paiement : l'interface et l'enregistrement en base par défaut (`record_only`) sont décrits au schéma (`donations.gateway`, `external_reference`, `gateway_meta`, unicité par passerelle) ; **les adaptateurs KKiaPay, FedaPay et PayPal ne sont pas encore écrits** (voir « non fait » dans PLAN_IMPLEMENTATION).

## 7. Phase 3 : import des contenus (8 décembre 2026)

- **ADR-31** Les chiffres officiels (D-13) sont appliqués **à l'import**, pas dans les JSON versionnés (`OfficialFigures`, appelé par `ContentImporter::upsert()` avant l'empreinte). Raison : les JSON restent le reflet fidèle du statique, donc `besyp:extract-static --check` et la comparaison de texte restent valides ; la correction est rejouable et respecte `edited_at` (une fiche éditée garde son texte et est signalée « ignorée »). Remplace la mention « importés tels quels et signalés » de l'ADR-25 : l'avertissement AN-01 de l'extraction subsiste (il décrit le statique), mais la base ne contient plus « 20 associations ». Corrections : « 20 associations » devient « 50 associations » ; « 14+ » devant « Années d'actions » devient le nombre d'années calculé depuis `stats.founded_year` (valeur figée à l'import, rejouée si l'année change et que la fiche n'est pas éditée). Non touchés : « 1er août 2012 » (parution au journal officiel, fait historique distinct de la création en 2010) et « 18 952 membres » (pas de chiffre officiel fourni).
- Montants de don XOF : toujours à fournir par BESYP (ADR-27) ; aucun montant inventé.
- Permissions `newsletter.update` / `pages.create` : toujours absentes (ADR-29), à traiter en phase 7/8 avec la mise à jour conjointe de ROLES_ET_PERMISSIONS.md.
