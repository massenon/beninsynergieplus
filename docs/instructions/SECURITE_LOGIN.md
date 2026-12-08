# Sécurité de la connexion et de l'application

Complète THREESTEP_... (parcours) par les exigences de durcissement. Elles intègrent les leçons du projet frère **besypo** (audit sécurité : `audit_besypo_securite.md`, audit front/SEO : `audit_besypo_front_seo.md`), qui doivent toutes être rendues IMPOSSIBLES ici.

## 1. Leçons de besypo -> garde-fous
| Défaut constaté dans besypo | Règle ici | Test |
|---|---|---|
| Scripts de suppression/écriture appelables SANS authentification (`delete_victime.php`, `change_pair.php`) | SL-01 Aucune écriture par GET. Toute route d'écriture est `POST/PUT/PATCH/DELETE`, derrière `auth` + `can:` ; les actions admin sont des méthodes Livewire autorisées | test « toutes les routes admin renvoient 302/401 sans session » généré depuis `route:list` |
| Injection SQL (identifiants concaténés) | SL-02 Eloquent / Query Builder avec liaisons uniquement ; `DB::raw`/`whereRaw` interdits sans liaison (règle PHPStan + grep) | grep SANITY §3 |
| Escalade de privilèges (passer un compte en admin) | SL-03 Changement de rôle = `roles.assign` + mot de passe confirmé + journal + notification | test |
| Réinitialisation de mot de passe qui permettait de prendre un compte | SL-04 Broker Laravel, jeton haché usage unique 60 min, mêmes réponses | test |
| Pas de CSRF | SL-05 CSRF actif partout (Livewire inclus) ; aucune exclusion dans `ValidateCsrfToken` hors webhooks signés | revue |
| Données de victimes lisibles par n'importe qui | SL-06 Principe du moindre droit (ROLES_ET_PERMISSIONS), masquage des données personnelles pour le lecteur | test |
| `display_errors = On`, traces visibles | SL-07 `APP_DEBUG=false` en production, pages d'erreur génériques, journaux sans données personnelles | sanity |
| `lang="en"`, `user-scalable=0`, pas de `<main>`, `robots.txt`/`sitemap.xml` absents, canonical écrasé, GA obsolète | voir PERFORMANCE_LOAD_FAST et STRICT_RESPECT_PAGE_STRUCTURE (`lang="fr"`, zoom autorisé, `<main>`, robots/sitemap dynamiques, canonical par page, aucun traceur) | audit |

## 2. Mots de passe
- SL-10 Hachage `bcrypt` coût >= 12 (ou `argon2id`), `BCRYPT_ROUNDS=12` minimum ; `Hash::needsRehash` à la connexion.
- SL-11 Politique : 12 caractères mini, casse mixte + chiffre, `uncompromised()`, interdit : contient l'e-mail ou le nom, 5 derniers mots de passe. Pas d'expiration périodique forcée (NIST 800-63B), mais changement obligatoire après suspicion.
- SL-12 Le champ autorise le collage et les gestionnaires de mots de passe.

## 3. Limitation de débit (rate limiting)
Définie dans `AppServiceProvider` (`RateLimiter::for`) :
| Limiteur | Clé | Seuil |
|---|---|---|
| `login` | e-mail normalisé + IP | 5 / minute, puis blocage progressif 1, 5, 15 min |
| `two-factor` | session | 5 / minute |
| `password-reset` | e-mail ; IP | 3 / heure ; 5 / heure |
| `membership` | IP ; e-mail | 5 / heure ; 2 / heure |
| `donation` | IP | 10 / heure |
| `contact` | IP | 5 / heure |
| `newsletter` | IP | 5 / heure |
| `consent` | IP | 30 / heure |
| `admin-api` (Livewire update) | utilisateur | 240 / minute |
Dépassement : 429 + `Retry-After`, message « Trop de tentatives, réessayez dans N secondes » (toast pour Livewire). Les IP derrière proxy : `TrustProxies` configuré sur l'hébergeur (jamais `*` en production non maîtrisée).

## 4. Sessions et cookies
- Voir THREESTEP §E. `SESSION_SECURE_COOKIE=true`, `SESSION_SAME_SITE=lax`, `SESSION_HTTP_ONLY=true`, `SESSION_DOMAIN` explicite.
- SL-20 Régénération de l'identifiant à la connexion, au déverrouillage et à la confirmation 2FA.
- SL-21 Une session = un utilisateur ; changement de mot de passe ou de rôle invalide les autres sessions.
- SL-22 Aucune donnée sensible en `localStorage`/cookie lisible.

## 5. En-têtes de sécurité (middleware `SecurityHeaders`)
```
Strict-Transport-Security: max-age=31536000; includeSubDomains
X-Content-Type-Options: nosniff
X-Frame-Options: DENY          (aussi frame-ancestors 'none')
Referrer-Policy: strict-origin-when-cross-origin   (no-referrer sur reset password)
Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()
Content-Security-Policy: default-src 'self'; img-src 'self' data:; font-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-{nonce}'; connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'
```
- SL-30 Aucun script/CSS/police tiers : tout est auto-hébergé via Vite (SweetAlert2, Alpine, Livewire inclus dans le bundle). CSP avec **nonce** (Livewire 4 fournit aussi un build compatible CSP, `config('livewire.csp_safe')` et `dist/livewire.csp.esm.js` : en mode `csp_safe`, Alpine n'évalue plus d'expressions arbitraires, donc préférer `Alpine.data()` aux expressions inline ; à vérifier au premier composant, voir Q10).
- SL-31 Zone admin : `X-Robots-Tag: noindex, nofollow, noarchive` + `Cache-Control: no-store` (pas de page admin dans le cache du navigateur après déconnexion).
- SL-32 `wire:navigate` : l'en-tête `Cache-Control: no-store` empêche le bouton Retour de ré-afficher une page admin après déconnexion ; la déconnexion est un rechargement complet.

## 6. Entrées, sorties, fichiers
- SL-40 Validation serveur systématique (Form Objects) ; `$fillable` explicite ; jamais `$request->all()` vers `create()`.
- SL-41 Sortie échappée (`{{ }}`) ; `{!! !!}` uniquement pour du HTML assaini par `Sanitizer` (HTMLPurifier, liste blanche de balises) à l'enregistrement ET au rendu.
- SL-42 Propriétés Livewire : `#[Locked]` sur les identifiants, rôles, statuts ; jamais d'objet Eloquent sensible public ; l'identifiant reçu du client est rechargé et autorisé à chaque action.
- SL-43 Envois de fichiers : liste blanche d'extensions ET de types MIME (jpg, jpeg, png, webp, avif, pdf), 5 Mo max images, renommage aléatoire, stockage hors `public` puis lien symbolique ou disque `public` dédié, jamais d'exécution PHP dans `storage` (`.htaccess`/serveur), SVG interdit en envoi (ou assaini strictement).
- SL-44 Liens externes sortants : `rel="noopener"`.
- SL-45 Redirections : uniquement vers des chemins internes validés (`url()->isValidUrl` + hôte local).

## 7. Anti-spam des formulaires publics
Honeypot + durée minimale 2 s (spatie/laravel-honeypot), limites §3, champ `consent` requis, aucune CAPTCHA tierce ; **Turnstile écarté par le client (D-02, 2026-12-07)**. Rejet honnête : message français « Votre envoi n'a pas pu être validé, réessayez » (la saisie est conservée).

## 8. Données personnelles (RGPD / loi béninoise)
- SL-50 Minimisation : ne collecter que les champs du formulaire. Aucune donnée « sensible » (orientation) n'est demandée ; le formulaire ne la demande pas, ne jamais l'ajouter sans décision écrite.
- SL-51 Chiffrement : base chiffrée au repos par l'hébergeur ; champs particulièrement sensibles via cast `encrypted` si ajoutés ; sauvegardes chiffrées.
- SL-52 **Durées ILLIMITÉES par décision du client (D-08, 2026-12-07)** : `config('besyp.retention.*')` = `null` par défaut, aucune purge active ; la commande `retention:purge` n'agit que sur une valeur non nulle. Risque légal (limitation de conservation, loi béninoise / APDP) consigné dans DECISIONS.md. Valeurs proposées initialement (à titre indicatif) : adhésions refusées/expirées purgées à 12 mois ; messages `archive`/`spam` à 12 mois ; abonnés non confirmés 30 jours (commande planifiée `retention:purge`). Valeurs à valider par le client (Q8).
- SL-53 Droits : procédure d'export/suppression d'un individu (commande `person:export {email}` et `person:erase {email}`), journalisée.
- SL-54 Le journal d'activité ne contient aucun mot de passe, jeton, code 2FA ni contenu de message (`logOnly`, `logExcept`).
- SL-55 Pas de traceur, pas de Google Analytics. **Mesure d'audience : OUI (D-04)**, solution sans cookie tiers, chargée seulement après « Tout accepter » du bandeau `besyp-cookies` (DECISIONS ADR-09).

## 9. Actions sensibles (confirmation du mot de passe)
Changement de rôle, création/suppression d'utilisateur, reset 2FA, export de données personnelles, suppression définitive, modification des paramètres de sécurité et des coordonnées de paiement. Mécanique : `RequirePasswordConfirmed` côté serveur + modale de confirmation (THREESTEP TS-45).

## 10. Journal et alertes
- Événements journalisés : connexion réussie/échouée, 2FA, verrouillage, déconnexion, reset, changement de rôle, export, suppression, modification de paramètre.
- SL-60 Notification e-mail au titulaire pour : nouvelle connexion depuis un nouvel appareil, changement de mot de passe, désactivation de 2FA ; aux super admins pour : 10 échecs de connexion en 10 min, changement de rôle.
- SL-61 Journal applicatif (`storage/logs`) rotatif 14 jours, niveau `warning` en production.

## 11. Chaîne d'approvisionnement
`composer audit` et `npm audit --omit=dev` dans la CI (échec si « high »), versions verrouillées (`composer.lock`, `package-lock.json`), Dependabot ou Renovate, aucun script CDN.

## 12. Critères d'acceptation
- Aucune route d'écriture accessible sans authentification (test généré).
- `curl -I https://…/administration` montre `X-Robots-Tag`, HSTS, CSP, `nosniff`.
- 6 connexions erronées en 1 minute -> 429.
- Test d'élévation de privilège (admin vers super admin) -> 403.
- Observatory/securityheaders.com : note A ou A+ (hébergement permettant).

## 13. Décisions du 2026-12-07 et état de la phase 0
- **Se souvenir de moi : OUI** (D-03) : cookie 7 jours (`BESYP_REMEMBER_DAYS`), 2FA toujours obligatoire ; une session restaurée par le cookie démarre verrouillée et exige mot de passe + code 2FA (ADR-08).
- **Sessions** (D-09) : admin verrouillage 10 min / expiration 30 min ; membre 15 / 60 min ; visiteur public sans session (`config/besyp.php`, middleware `session.policy`).
- Implémenté en phase 0 : Fortify (chemins français), 2FA obligatoire (`two-factor.enforced`), réponses neutres, limiteurs `login` (5/min puis 20/15 min) / `two-factor` / reset (3/h par e-mail, 5/h par IP), politique de mot de passe, en-têtes + CSP à nonce, noindex/no-store, commande `besyp:create-admin`, `besyp:reset-2fa`. Reste (phase 1) : historique des 5 derniers mots de passe, notifications de nouvelle connexion, liste/révocation des sessions, `RequirePasswordConfirmed` sur chaque action sensible.

- **Phase 1 (2026-12-08)** : verrouillage administrateur porté à **15 min** (D-17) ; historique des 5 mots de passe, notifications de nouvelle connexion / mot de passe / 2FA / rôle, liste et révocation des sessions, confirmation du mot de passe pour les actions sensibles : **faits** (voir DECISIONS ADR-13 à ADR-19).
