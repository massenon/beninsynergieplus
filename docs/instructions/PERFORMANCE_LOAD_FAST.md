# Performance : charger vite (< 2 s, Lighthouse > 90)

## 1. Budgets (mesurés en émulation mobile 4G, CPU x4, sur page froide)
| Mesure | Public | Admin |
|---|---|---|
| Lighthouse Performance (mobile) | >= 90 (cible 95) | >= 90 |
| Accessibilité / Bonnes pratiques / SEO | >= 95 / >= 95 / 100 | >= 95 / >= 95 / n.a. (noindex) |
| TTFB | <= 400 ms | <= 600 ms |
| FCP / LCP | <= 1,2 s / <= 2,0 s | <= 1,5 s / <= 2,2 s |
| CLS | <= 0,05 | <= 0,1 |
| TBT / INP | <= 150 ms / <= 200 ms | <= 200 ms / <= 200 ms |
| Page complète chargée (réseau idle) | < 2 s | < 2,5 s |
| Poids HTML | <= 60 Ko gzip | — |
| CSS (entrée) | <= 60 Ko gzip | <= 90 Ko gzip |
| JS (entrée, Livewire 4 + Alpine inclus) | <= 110 Ko gzip | <= 160 Ko gzip |
| Images au-dessus de la ligne de flottaison | <= 150 Ko | — |
| Requêtes HTTP | <= 25 | <= 35 |
| Requêtes SQL par page | <= 15 | <= 30 |
| Navigation `wire:navigate` (page suivante) | < 300 ms perçue | < 500 ms |
Les valeurs sont des seuils de recette (AUDIT §4) ; un dépassement bloque la livraison.

## 2. Règles serveur
- PL-01 Production : `APP_DEBUG=false`, `php artisan optimize` (config, route, view, event), OPcache actif (`opcache.validate_timestamps=0`, JIT facultatif), `composer install --no-dev --optimize-autoloader --classmap-authoritative`.
- PL-02 Compression Brotli sinon gzip (HTML, CSS, JS, SVG, JSON) ; HTTP/2 ou 3 ; `Keep-Alive`.
- PL-03 Cache HTTP : `/build/assets/*` (noms hachés Vite) `Cache-Control: public, max-age=31536000, immutable` ; images et polices 1 an immutable ; HTML public `Cache-Control: public, max-age=0, s-maxage=300, stale-while-revalidate=60` avec `ETag` (middleware `ETag` ou cache de réponse) ; HTML admin `no-store`.
- PL-04 **Cache de pages publiques** : `spatie/laravel-responsecache` (ou équivalent) pour les GET publics sans session (A1, A2, A3, A6 liste/fiche, A7, A10), invalidé par les événements `ContentChanged` (publication, édition, ordre des sections). Les pages avec formulaire Livewire contiennent un jeton CSRF : exclure du cache HTML complet, OU mettre en cache le HTML et charger le jeton via `/csrf` (décision d'implémentation consignée dans l'ADR) ; mesure obligatoire des deux.
- PL-05 Cache applicatif : `settings`, menus, sections de l'accueil, KPIs (60 s) en cache (`database` en v1, `redis` si disponible). Session `database` ou `redis`.
- PL-06 Base : index sur colonnes filtrées/triées (statut + date, e-mail, slug unique), `select` de colonnes, `chunkById` pour exports, pagination serveur, `Model::preventLazyLoading()` hors production, `preventAccessingMissingAttributes`.
- PL-07 Files d'attente pour e-mails, exports volumineux, génération d'images ; jamais de SMTP dans la requête.
- PL-08 Pas de jobs ni d'appels HTTP externes dans le rendu d'une page publique.

## 3. Règles front
- PL-10 **Assets** : Vite, `build.manifest`, CSS Tailwind 4 purgé automatiquement ; aucun CSS inutilisé du tableau de bord sur le public (deux entrées : `app.css`, `admin.css`) ; `build.cssCodeSplit=true`, `build.target='es2022'`.
- PL-11 **JS** : entrée publique minimale = Livewire + Alpine + composants (`slider`, `menu`, `scroller`, `counter`, `cookieConsent`). Tout le reste en import dynamique : SweetAlert2 (au premier toast), éditeur riche (écran article seulement), graphiques, `chart`. Aucun jQuery, aucune bibliothèque d'icônes (SVG inline).
- PL-12 **Polices** : Montserrat variable WOFF2 auto-hébergé, sous-ensembles latin + latin-ext avec `unicode-range` (comme `refonte.css`), `font-display: swap`, `<link rel="preload" as="font" crossorigin>` du seul fichier latin. Ajustement `size-adjust` du repli pour limiter le CLS.
- PL-13 **Images** : générées en AVIF + WebP + repli JPEG à 3 largeurs (`srcset` 480/960/1440, `sizes` précis) par la médiathèque (`spatie/laravel-medialibrary` conversions, `queued`) ; `width`/`height` toujours ; `loading="lazy"` + `decoding="async"` sauf LCP ; LCP : `fetchpriority="high"` + `<link rel="preload" as="image" imagesrcset imagesizes>` ; poids maxi 150 Ko hors héros (200 Ko). Les logos sont déjà `logo-besyp-320/640.webp`.
- PL-14 **LCP** : accueil = image du slide 1 (ou texte du H1 si pas d'image) ; les slides 2-4 sont chargés en lazy ; aucun contenu au-dessus de la ligne de flottaison ne dépend de JS.
- PL-15 **CLS** : dimensions réservées (ratios CSS `aspect-ratio`) pour images, slider, bannière cookies (position fixe, hors flux), polices avec `size-adjust`.
- PL-16 **Critical CSS** : non requis si CSS <= 60 Ko gzip et en `<link rel="stylesheet">` bloquant unique ; sinon inliner le critique (héros + header) et charger le reste en `media="print" onload`. Décision par mesure.
- PL-17 **Scripts tiers** : AUCUN (pas de GA, pas de réseaux sociaux embarqués, pas de cartes iframe, pas de vidéo embarquée : lien ou `lite-embed` si requis après décision).
- PL-18 **Animations** : uniquement `transform` et `opacity`, désactivées en `prefers-reduced-motion`.

## 4. `wire:navigate` : performances
- PL-20 Précharger au survol (`wire:navigate.hover`) pour les liens du menu et CTA ; pas de précharge massive.
- PL-21 Les pages sont légères (HTML <= 60 Ko) pour que le remplacement du `<body>` soit rapide.
- PL-22 Éviter les gros `@persist` ; limiter les `wire:poll` (badges seulement, `.visible`, 60 s) ; `wire:model.live` toujours avec `.debounce.300ms`, sinon `wire:model.blur` ou `.defer` par défaut.
- PL-23 Composants Livewire : état public minimal (identifiants, filtres, pas de collections ni de modèles volumineux) ; listes hors état (calcul dans `render()` ou `#[Computed]`) ; `#[Lazy]` pour cartes KPI lourdes avec `placeholder()` à la taille exacte (pas de CLS) ; pagination au lieu du chargement total.
- PL-24 Les assets sont versionnés : `data-navigate-track` sur les liens CSS/JS provoque un rechargement complet si une nouvelle version est déployée.

## 5. Tableau de bord
- Chaque écran charge <= 30 requêtes SQL ; KPIs agrégés (PAGES_KPIS_UX PK-03) ; tables en pagination serveur ; export en file avec notification de fin ; recherche globale limitée à 5 résultats par groupe avec index (`LIKE 'x%'` ou `FULLTEXT`).
- Les modales sont rendues vides et remplies à l'ouverture (`@if($open)`), pas pré-rendues pour chaque ligne.

## 6. Méthode de mesure
```bash
npm run build && php artisan optimize
php artisan serve --no-reload &                # ou vhost local avec OPcache actif
npx lighthouse http://127.0.0.1:8000/ --form-factor=mobile --throttling-method=simulate --output=json --output-path=lh.json --chrome-flags="--headless"
npx lighthouse http://127.0.0.1:8000/ --preset=desktop --output=json --output-path=lh-d.json --chrome-flags="--headless"
ls -l public/build/assets && for f in public/build/assets/*.{css,js}; do printf "%s %s\n" "$(gzip -c "$f" | wc -c)" "$f"; done
curl -s -o /dev/null -w "ttfb=%{time_starttransfer}s total=%{time_total}s size=%{size_download}\n" http://127.0.0.1:8000/
```
Mesurer 3 fois, retenir la médiane. Le serveur de développement sans OPcache fausse les chiffres : mesurer avec OPcache ou en préproduction.

## 7. Critères d'acceptation
- Tous les seuils du §1 respectés sur : `/`, `/devenir-membre`, `/faire-un-don`, `/evenements`, une fiche article ; et sur admin : tableau de bord, liste adhésions, formulaire article.
- `npm run build` ne produit aucun chunk d'entrée > budget ; SweetAlert2 et l'éditeur sont des chunks séparés.
- Aucune requête vers un domaine tiers (onglet Réseau : 1 seule origine).
- `Model::preventLazyLoading` activé, 0 exception sur la suite de tests.
