# Gabarits (layouts)

Trois gabarits Blade : `layouts/public`, `layouts/auth`, `layouts/admin`. Les composants de page Livewire utilisent `#[Layout('layouts.admin')]` ; les pages publiques statiques utilisent `<x-layouts.public>`.

## 1. Règles communes
- LY-01 `<html lang="fr">`, `<meta charset="utf-8">`, `<meta name="viewport" content="width=device-width, initial-scale=1">` (zoom JAMAIS bloqué : pas de `user-scalable=no` ni `maximum-scale`).
- LY-02 Header et footer **uniques** : un seul `components/site/header.blade.php` et un seul `components/site/footer.blade.php` (repris à l'identique de `besyp-refonte/tools/chrome.json` et `tools/footer.html`) ; aucun gabarit de page ne les recopie.
- LY-03 Ordre du `<body>` public : `skip-link` -> `header` -> `<main id="contenu" tabindex="-1">` -> `footer` -> bannière cookies (`@persist`) -> scripts.
- LY-04 Slots/sections : `$title`, `$description`, `$canonical`, `$ogImage`, `$schema` (JSON-LD), `$robots` ; défauts dans `Seo::for($page)`. Chaque page DÉFINIT son titre et sa description : jamais de valeur écrasée par le gabarit (défaut de besypo).
- LY-05 Un `@vite(['resources/css/app.css','resources/js/app.js'])` par gabarit ; `admin` charge `admin.css`/`admin.js` en plus.
- LY-06 `wire:navigate` sur tous les liens internes de la navigation principale, du pied de page et des CTA ; liens externes, téléchargements, `mailto:`, `tel:` et déconnexion : sans.
- LY-07 `@livewireStyles` dans `<head>` et `@livewireScripts` en fin de `<body>` ; `inject_assets` reste à `true` (Livewire 4.4 injecte son script avec le nonce de `Vite::cspNonce()`). **Ne pas** importer Livewire par Vite.

## 2. `layouts/public`
```blade
<!doctype html>
<html lang="fr" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <x-seo :title="$title" :description="$description" :canonical="$canonical ?? url()->current()" :robots="$robots ?? 'index,follow'" />
  <link rel="preload" href="{{ Vite::asset('resources/fonts/Montserrat-latin-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
  <link rel="icon" href="/favicon.ico" sizes="32x32"><link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
  @vite(['resources/css/app.css','resources/js/app.js'])
  @livewireStyles
  @stack('head')
</head>
<body data-zone="public" class="font-sans text-ink bg-white">
  <a href="#contenu" class="skip-link">Aller au contenu</a>
  <x-site.header />
  <main id="contenu" tabindex="-1">{{ $slot }}</main>
  <x-site.footer />
  @persist('cookies') <x-site.cookie-banner /> @endpersist
  <x-toast-bridge />
  @livewireScripts
  @stack('scripts')
</body>
</html>
```
- Le header ne se « persiste » pas (l'état actif du menu change) ; la bannière cookies oui.
- Menu principal, dans l'ordre : Qui sommes-nous ? / Actions et programmes / Événements / Devenir membre / Forum GANXÔ (externe) ; CTA `btn btn-sun` « Faire un don ». Le lien actif porte `aria-current="page"`.
- Burger : voir §5. Après chaque navigation, le menu mobile se ferme (`livewire:navigated`).
- Footer : 4 colonnes (identité + bouton « FORUM GANXÔ » + réseaux ; Nos Actions (6 liens vers les ancres de `/actions-programmes`) ; Nos contacts (adresse, 2 téléphones, e-mail) ; Rejoignez-nous (newsletter) + « Galleries ») puis barre légale : mentions légales, confidentialité, cookies, « Gérer mes cookies », copyright (année dynamique `now()->year`).

## 3. `layouts/auth`
Fond `night` plein écran, carte blanche centrée (max 440 px, rayon 28 px, ombre), logo en carte blanche au-dessus, H1 de la page, formulaire, pied minimal (« Retour au site »). `noindex,nofollow`, `Cache-Control: no-store`. Pas de header/footer public, pas de bannière cookies (aucun traceur), pas de `wire:navigate` vers le site public (rechargement complet).

## 4. `layouts/admin`
```
┌─────────────┬──────────────────────────────────────────────┐
│  Sidebar    │ Topbar : burger (<1024), recherche (/), cloche│
│  (night)    │        , menu utilisateur                     │
│  logo       ├──────────────────────────────────────────────┤
│  nav groupée│ <main id="contenu"> fil d'Ariane, H1 + actions│
│             │   contenu                                    │
│  version    │                                              │
└─────────────┴──────────────────────────────────────────────┘
```
- LY-20 Sidebar 264 px fixe dès 1024 px ; en dessous : tiroir (`<dialog>` ou `aside` avec piège de focus) ouvert par le burger de la barre haute, fermé par Échap, clic extérieur et navigation. Réduite (72 px) au choix de l'utilisateur sur ≥ 1280 px (préférence `localStorage`).
- LY-21 Groupes de navigation (libellés et ordre) : **Pilotage** (Tableau de bord), **Personnes** (Adhésions, Membres, Dons), **Échanges** (Messages, Newsletter), **Contenu** (Événements, Actualités, Contenus, Pages légales, Médiathèque), **Système** (Utilisateurs, Rôles, Journal, Paramètres). Chaque entrée visible seulement si la permission `*.view` est accordée ; entrée active `aria-current="page"` + fond `violet` à 16 %.
- LY-22 Barre haute : H1 absent (il est dans `<main>`), recherche globale (combobox ARIA, touche `/`), cloche, avatar (menu : Mon compte, Mes sessions, Déconnexion).
- LY-23 `<head>` : `<meta name="robots" content="noindex, nofollow, noarchive">` et en-tête HTTP équivalent ; `<title>` « {Écran} — Administration BESYP ».
- LY-24 Zone admin : `data-zone="admin"`, `Cache-Control: no-store`, bannière cookies absente.
- LY-25 Modales et offcanvas : `<dialog>` placés en fin de `<body>` via `<x-admin.modal-stack />` ; un composant Livewire de modale par module est monté sur la page (pas de modale globale unique couplée à tout).
- LY-26 Squelette de chargement : `wire:loading` sur le contenu principal pendant les navigations (barre de progression Livewire `navigate` = barre spectre 3 px, couleur `--spectrum`).
- LY-27 Pied de page admin : version de l'application, lien « Aide », statut de la file d'attente (pastille verte/rouge + texte).

## 5. `wire:navigate` : règles d'implémentation
- LY-30 Tout JavaScript d'initialisation s'exécute à `livewire:navigated` (et au premier chargement), jamais seulement `DOMContentLoaded`. Toute minuterie, observateur et écouteur global est nettoyé à `livewire:navigating` ou via `x-init`/`destroy` d'Alpine.
- LY-31 Composants Alpine : `Alpine.data('slider', …)` enregistré dans `alpine:init` ; pas d'état global hors `Alpine.store`.
- LY-32 Scripts de page : `@push('scripts')` avec `data-navigate-once` (exécutés une fois) ou `data-navigate-track` pour forcer le rechargement complet si la version des assets change (déploiement).
- LY-33 Scroll : `wire:navigate` restaure la position au retour ; sur une nouvelle page le focus va sur `<main tabindex="-1">` et un `aria-live` annonce le titre (`document.title`) : Alpine écoute `livewire:navigated`.
- LY-34 Préchargement : `wire:navigate.hover` sur les liens du menu et des CTA (précharge au survol) ; PAS de `wire:navigate` (ni hover) sur les liens longs et rares ; budget : <= 6 préchargements par page.
- LY-35 `@persist` uniquement pour : bannière cookies, lecteur de toast, barre de progression. Le `@persist` du header est interdit (état actif).
- LY-36 Erreurs : un `419` pendant `wire:navigate` -> rechargement complet par Livewire (`Livewire.hook('request')` affiche le toast « Session expirée » puis redirige vers `/connexion`).
- LY-37 Les pages d'authentification, les redirections vers l'extérieur et les erreurs 500 provoquent une navigation complète.

```js
// resources/js/public.js (réellement implémenté en phase 0)
// Livewire 4.4 est INJECTÉ par @livewireScripts (avec le nonce de Vite::cspNonce()) : on ne l'importe PAS par Vite.
// Tout est délégué sur `document` (qui survit à wire:navigate) et initialisé à `livewire:navigated`.
import './toast';
document.addEventListener('click', (e) => { /* menu #menu-btn, [data-ck], [data-cookie-settings] */ });
document.addEventListener('livewire:navigated', onPage); // ferme le menu, bandeau, annonce de page, focus <main>
// Composants Alpine futurs : document.addEventListener('alpine:init', () => Alpine.data('slider', …))
```
Corrections par rapport à la rédaction initiale (Livewire 3) : pas d'`import { Livewire, Alpine } from 'livewire.esm'` ni de `Livewire.start()` ; `inject_assets` reste à `true` ; `@livewireScriptConfig` n'est pas nécessaire ; le nonce CSP vient de `Vite::useCspNonce()` (middleware `SecurityHeaders`) ; le mode `config('livewire.csp_safe')` (Alpine « CSP build ») est à activer au premier composant utilisant `x-data` (voir DECISIONS ADR-02). Les composants de page utilisent `#[Layout('components.layouts.admin')]` (composants anonymes `components/layouts/{public,auth,admin}.blade.php`, balise `<x-layouts.public>`).

## 6. Burger (spécification reprise de `refonte.js`)
Bouton `#menu-btn` 48x48 rond, `aria-expanded`, `aria-controls="menu"`, icônes `[data-open]`/`[data-close]` ; Échap ferme et rend le focus au bouton ; clic sur un lien ferme ; sous 1024 px le panneau `#menu` est un bloc vertical `bg-night` sous le header (pleine largeur, `border-t border-white/10`), dès 1024 px il est horizontal et le bouton est masqué.
```blade
<div x-data="menu" @keydown.escape.window="close()" @livewire-navigated.window="close()">
  <button id="menu-btn" type="button" @click="toggle()" :aria-expanded="open.toString()" aria-controls="menu" …>
  <div id="menu" :class="{ 'open': open }" class="nav-panel …">…</div>
</div>
```

## 7. Critères d'acceptation
- Une seule définition du header et du footer dans le dépôt (`grep -R "data-site-chrome" resources` = 1 fichier).
- Chaque page : 1 seul `<main>`, 1 seul H1, `<title>` et description uniques, canonical absolu.
- Navigation interne sans rechargement complet (onglet Réseau : une requête XHR/`fetch`, pas de rechargement du document) ; le slider, le burger, les FAQ et les formulaires fonctionnent après 5 navigations successives et un Retour.
- Aucune minuterie orpheline : après quitter l'accueil, `performance` ne montre plus de `setInterval` du slider (test manuel et test Playwright via compteur exposé en `window.__timers`).
- `/administration/*` renvoie `X-Robots-Tag: noindex` et `Cache-Control: no-store`.

## 8. Décisions du 2026-12-07 (voir DECISIONS.md)
- Pas de mode sombre pour l'administration (D-01).
- Site public SANS session ni cookie pour le visiteur : le layout public n'émet aucun jeton CSRF (D-09, ADR-04).
- Implémenté : `components/layouts/{public,auth,admin}.blade.php`, `components/site/{header,footer,cookie-banner}.blade.php` (header et pied de page uniques repris de `besyp-refonte`), `components/toast-bridge.blade.php`, `components/seo.blade.php`.
