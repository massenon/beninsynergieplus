# UI/UX design system

Source de vérité : `besyp-refonte/assets/css/refonte.css`, `chrome.css`, `footer.css`, `cookies.css` et `besyp-site/DESIGN.md`. Aucune valeur n'est inventée : en cas de doute, la valeur de `refonte.css` gagne.

## 1. Tokens (Tailwind 4 : bloc `@theme` dans `resources/css/app.css`)

### 1.1 Couleurs
| Token | Hex | Usage |
|---|---|---|
| `night` | `#0B0B14` | en-tête, héros, pied de page, bannière cookies |
| `ink` | `#17132B` | texte principal, cartes sur nuit |
| `muted` | `#55506B` | texte secondaire (7,6:1 sur blanc) |
| `muted-night` | `#B9B4D0` | texte secondaire sur nuit (9,8:1) |
| `paper` | `#FFFFFF` | fond |
| `soft` / `lilac` | `#F8F1FF` | bande douce |
| `violet` | `#5B2BB8` | principal, bande services |
| `indigo` | `#2B33C9` | liens, anneau de focus (clair) |
| `sky` | `#0A66E8` | bande chiffres |
| `teal` / `mint` | `#0F8B6D` | bande teal, succès |
| `leaf` | `#2E7A12` | bouton `btn-leaf`, étiquettes |
| `sun` | `#FFBE05` | CTA, focus sur fond sombre |
| `flame` / `orange` | `#D24E08` | bouton `btn-flame` |
| `red` | `#C8200E` | RÉSERVÉ aux alertes (« Signaler un cas », « Besoin d'aide ? ») et aux actions destructrices admin |
| `mint-2` | `#7FE3B8` | bande soutien (texte `night`) |
| `rose-50` | `#FFE3F1` | bande contact |

Spectre (ordre fixe) : `#5B2BB8, #2B33C9, #0A66E8, #0F8B6D, #3F9A1A, #FFBE05, #F66100, #E8381A` (variable `--spectrum` en `linear-gradient(90deg,…)`). Texte en dégradé : uniquement sur fond nuit, >= 24 px.

### 1.2 Typographie
Montserrat variable, WOFF2 auto-hébergé (`/fonts/Montserrat-latin-normal.woff2`, `-latin-ext-normal.woff2`), `font-display: swap`, pile `Montserrat,"Segoe UI",Roboto,Arial,sans-serif`. Corps 1 rem / 1,65. Titres poids 800, interligne 1,12, `letter-spacing:-.01em`.
- H1 `clamp(2.25rem, 1.5rem + 3.6vw, 4rem)` (refonte) ; H2 `clamp(1.875rem, 1.4rem + 2vw, 3rem)` ; H3 `clamp(1.25rem, 1.1rem + .8vw, 1.6rem)` ; H4 1.125 rem.
- Espaces insécables avant `: ; ? !` (helper `Typo::fr()` ou Blade `@fr`), mesure max 68 ch.

### 1.3 Forme, ombre, mise en page
`--radius: 28px` ; carte large 32 px ; boutons pilule `999px` ; arche `999px 999px 32px 32px` ; `--shadow: 0 14px 40px rgba(23,19,43,.14)` ; `--container: 1200px` avec `width:min(100% - 32px, var(--container))` ; gouttières 16/24/32. `scroll-padding-top: 90px`.
Bandes `.band` : aplats à coins supérieurs arrondis (40 px mobile, 96 px bureau) chevauchant la section précédente ; variantes `white, soft, lilac, lilac2, teal, orange, night (dégradé 160deg #17132B -> #3B1F85), mint, mint2, rose, sky, violet`.

```css
@import "tailwindcss";
@theme {
  --color-night:#0B0B14; --color-ink:#17132B; --color-muted:#55506B;
  --color-violet:#5B2BB8; --color-indigo:#2B33C9; --color-sky:#0A66E8;
  --color-teal:#0F8B6D; --color-leaf:#2E7A12; --color-sun:#FFBE05;
  --color-flame:#D24E08; --color-alert:#C8200E; --color-soft:#F8F1FF;
  --font-sans: Montserrat, "Segoe UI", Roboto, Arial, sans-serif;
  --radius-card: 28px; --radius-card-lg: 32px;
  --shadow-soft: 0 14px 40px rgb(23 19 43 / .14);
  --breakpoint-sm: 40rem; --breakpoint-lg: 64rem;
}
```
Les classes sémantiques (`.btn`, `.band`, `.card`, `.input`, `.choice`, `details.faq`…) sont écrites en `@layer components` avec `@apply` ou CSS direct, en reprenant le CSS de `refonte.css`. Ne pas dupliquer `chrome.css` (Tailwind 3 compilé) : le recompiler via Tailwind 4.

## 2. Accessibilité de base
- DS-01 Focus visible : `:focus-visible{outline:3px solid var(--indigo);outline-offset:3px}` ; sur fond sombre (`.on-dark`) `outline-color: var(--sun)`.
- DS-02 Cible tactile >= 48 px (`.btn`), >= 44 px pour `.btn-sm` ; WCAG 2.2 : 2.5.8 (24 px minimum respecté), 2.4.11 focus non masqué par l'en-tête collant (`scroll-padding-top`), 3.3.7 pas de ressaisie d'information déjà fournie (assistant d'adhésion), 3.3.8 authentification accessible (pas de test cognitif, collage du mot de passe autorisé).
- DS-03 Contraste texte >= 4,5:1, grand texte et composants >= 3:1. Les couples du tableau §1 sont validés ; tout nouveau couple est calculé avant usage.
- DS-04 Information jamais portée par la couleur seule (statuts = pastille + texte).
- DS-05 `prefers-reduced-motion: reduce` : plus d'animation de compteur, de translation au survol, de défilement fluide, ni de slider automatique.
- DS-06 Lien d'évitement `.skip-link` vers `#contenu` ; un seul `<main id="contenu">`.
- DS-07 Chaque `<img>` : `alt` ET `title`, `width`/`height`, `decoding="async"`, `loading="lazy"` sauf LCP. Image décorative : `alt=""` ET `title` omis ; décoratif explicite documenté (arabesques, traits). `alt` et `title` ne doivent pas être identiques mot pour mot lorsque la légende apporte un complément.
- DS-08 Icônes : SVG « ligne » en ligne (`stroke="currentColor"`, `aria-hidden="true"`, `focusable="false"`), jamais d'emoji, via composant `<x-icon name="…">`.

## 3. Composants publics

| Composant | Classe / balisage | Règles |
|---|---|---|
| Bouton | `.btn` + `btn-leaf|flame|indigo|red|sun|line|line-w` ; `.btn-sm` | `min-height:48px; padding:.65rem 1.5rem; border-radius:999px; border:2px solid transparent; font-weight:700; .95rem`, survol `translateY(-2px)` (sauf réduit-mouvement) |
| Brush | `.brush` | trait spectre 132x14 px sous les titres centrés |
| Header | `header[data-site-chrome].sx.on-dark.sticky.top-0.z-50.bg-night` | logo dans carte blanche `rounded-2xl p-1.5`, 110 px (132 px dès `sm`) ; nav `aria-label="Navigation principale"`, `#menu`, bouton burger `#menu-btn` 48x48 rond `border-2 border-white/40` visible < 1024 px, `aria-expanded`/`aria-controls`, icônes ouvrir/fermer ; CTA `btn btn-sun` « Faire un don » ; lien externe « Forum GANXÔ » avec icône et `rel="noopener"` |
| Héros slider | `section.hero.on-dark[data-slider]` | `aria-roledescription="carrousel"`, points `.dot[aria-current]`, précédent/suivant, pause, Échap, liens hors slide courante `tabindex=-1` |
| Héros de page | `section.on-dark.bg-night` + H1 `max-w-[18ch] sm:max-w-[22ch]` | `pb-28 pt-12 sm:pb-36 sm:pt-16` |
| Bande | `.band .band-*` + `.pad-sm`, `.nowt`, `.nowb` | voir §1.3 |
| Carte | `.card` (28 px, ombre) | aucune bordure colorée gauche/droite |
| Événement | `.event` en arche, image ronde 210 px | titre H3 |
| Équipe | `.team .scroller` + `.team-nav` | défilement horizontal accrochant, masqué < 700 px (swipe) |
| FAQ | `details.faq` > `summary` | accordéon natif ; Alpine ajoute seulement l'animation et « un seul ouvert » optionnel ; `summary` focusable, marqueur visible |
| Champ | `.input`, `.choice` (cases, radios, montants) | `<label for>` visible, `autocomplete` correct, `aria-describedby` vers l'aide et l'erreur, `aria-invalid` |
| Newsletter | `form.nl` | label `.sr-only`, champ e-mail, bouton |
| Pied de page | `footer.site-footer` | 4 colonnes : identité/forum/réseaux ; Nos Actions ; Nos contacts ; Rejoignez-nous (newsletter) + Galleries |
| Bandeau cookies | `.ck-banner[role=dialog]` | fixe, `bottom:16px`, max 720 px, fond `#0B0B14`, rayon 24 px ; `.ck-btn` 46 px pilule bordure blanche ; `.ck-main` fond `#FFBE05` texte `#17132B` ; `z-index:300` |

## 4. Composants du tableau de bord (même langage)
Le tableau de bord réutilise TOUS les tokens ci-dessus ; il n'introduit aucune couleur nouvelle.

| Composant | Spécification |
|---|---|
| Coque | Barre latérale `night` (largeur 264 px, 72 px réduite), barre haute blanche 64 px collante, contenu sur fond `soft` `#F8F1FF`, conteneur max 1440 px |
| Titre de page | H1 800, `clamp(1.5rem,1.2rem + 1.2vw,2rem)` (échelle admin plus compacte que le public), fil d'Ariane au-dessus, actions à droite |
| Carte KPI | `.card` 28 px, étiquette 0,85 rem `muted`, valeur 2 rem 800 `ink`, variation (flèche + texte), mini-courbe SVG `aria-hidden` avec résumé texte ; trait spectre de 4 px en haut de la carte ; lien « Voir » englobant |
| Bouton d'accès rapide | `.btn btn-line` carré arrondi 28 px avec icône 24 px et libellé (grille 2 -> 4 colonnes) |
| Table | Livewire, en-têtes `th scope="col"` triables (`aria-sort`), lignes 56 px, survol `soft`, zèbre interdit, pagination 15, sélection multiple avec barre d'actions collante ; < 768 px la table devient liste de cartes (`data-label`) |
| Badge de statut | pilule 28 px, pastille + texte ; couleurs : neutre `muted`, info `sky`, succès `teal`, attention `sun` (texte `ink`), danger `alert`, violet pour « en étude » ; tous >= 4,5:1 |
| Modale (`<dialog>`) | largeur 560/720 px, rayon 28 px, titre H2, pied : « Annuler » `btn-line` + action principale ; voir MODAL_FORMULAIRE_CRUD_INSTRUCTION |
| Offcanvas | `<dialog>` ancré à droite, 480 px (plein écran < 768 px), pour les fiches détail |
| Formulaires | mêmes `.input`/`.choice` ; erreurs sous le champ `color:var(--red)` + icône + texte, résumé d'erreurs en tête (`role="alert"`) |
| Toasts | SweetAlert2 thème BESYP (TOAST_INSTRUCTION) |
| Onglets | `role="tablist"`, flèches clavier, onglet actif souligné `sun` 4 px |
| Vide | illustration SVG simple, phrase, bouton primaire |
| Squelettes | `wire:loading` + bloc `animate-pulse` désactivé en réduit-mouvement |
| Mode sombre | **Aucun** pour l'administration (décision du client D-01, 2026-12-07) ; le public reste clair avec zones nuit |

## 5. Exemple Blade (bouton + carte KPI)
```blade
{{-- resources/views/components/ui/button.blade.php --}}
@props(['variant' => 'indigo', 'size' => null, 'href' => null])
@php($cls = trim("btn btn-$variant ".($size ? "btn-$size" : '')))
@if($href)
  <a href="{{ $href }}" {{ $attributes->class($cls) }} wire:navigate>{{ $slot }}</a>
@else
  <button type="button" {{ $attributes->class($cls) }}>{{ $slot }}</button>
@endif

{{-- components/admin/kpi.blade.php --}}
@props(['label','value','delta'=>null,'href'=>null])
<article class="card kpi" aria-labelledby="{{ $id = 'k'.Str::random(6) }}">
  <h3 id="{{ $id }}" class="kpi__label">{{ $label }}</h3>
  <p class="kpi__value">{{ $value }}</p>
  @if($delta)<p class="kpi__delta">{{ $delta }}</p>@endif
  @if($href)<a href="{{ $href }}" wire:navigate class="kpi__link">Voir le détail<span class="sr-only"> : {{ $label }}</span></a>@endif
</article>
```
Hiérarchie des titres : dans l'admin le H1 est le titre de page, les cartes KPI utilisent H2 (pas H3 si aucun H2 parent) ; pas de saut de niveau.

## 6. Critères d'acceptation
- Les valeurs de §1 sont présentes dans `@theme` ; `grep -c` des 8 couleurs du spectre dans `app.css` = 8.
- Aucune couleur hex hors tokens dans `resources/views` (grep SANITY_CHECK §6).
- Rendu public comparé à `besyp-refonte` à 1440/1024/768/390 : écart visuel mesuré < 1 % (voir AUDIT §3).
- Tous contrôles d'accessibilité DS-01 à DS-08 passent `axe` sans violation « serious » ou « critical ».
