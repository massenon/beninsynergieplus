# Comportement responsive

## 1. Points de contrôle
| Nom | Largeur | Équivalent Tailwind | Remarques |
|---|---|---|---|
| Desktop | 1440 px | `xl`/au-dessus | conteneur 1200 px centré (public), 1440 px max (admin) |
| Laptop | 1024 px | `lg` | bascule burger -> nav horizontale ; sidebar admin fixe |
| Tablette | 768 px | `md` | 2 colonnes ; sidebar admin en tiroir |
| Mobile | 390 px | base | 1 colonne, gouttière 16 px |
Breakpoints du projet : `sm` 640 px (40rem), `md` 768 px, `lg` 1024 px, `xl` 1280 px. En plus : seuil 760 px de `refonte.css` pour les grilles 3 colonnes (événements, actualités) et 700 px pour le défilement d'équipe : conservés tels quels pour la fidélité. Mobile-first : styles de base = mobile, `min-width` pour élargir.

## 2. Règles
- RB-01 Aucun défilement horizontal de la page à 320, 390, 768, 1024, 1440 px (`scrollWidth <= innerWidth`). Seuls les `.scroller` (équipe, tableaux défilants explicites) défilent horizontalement, dans leur propre conteneur.
- RB-02 Zoom jusqu'à 200 % et texte agrandi à 200 % sans perte de contenu (WCAG 1.4.4, 1.4.10 reflow à 320 px).
- RB-03 Cibles tactiles >= 48 px (boutons `.btn`), >= 44 px (`btn-sm`, liens de menu, pagination), espace >= 8 px entre cibles.
- RB-04 Typographie fluide par `clamp()` (jetons du design system) ; jamais de taille de police < 14 px pour du texte courant ; tableaux admin >= 14 px.
- RB-05 Images : `max-width:100%; height:auto` + `width`/`height` pour réserver l'espace ; `sizes` cohérents avec la mise en page (ex. cartes 3 colonnes : `(min-width:760px) 33vw, 100vw`).
- RB-06 Orientation libre (pas de verrouillage).
- RB-07 `100dvh` (pas `100vh`) pour plein écran mobile ; `env(safe-area-inset-*)` pour la bannière cookies et la barre fixe.
- RB-08 Pas de survol comme seul moyen d'accès (menus, info-bulles) ; `@media (hover:hover)` pour les effets.

## 3. Comportements par composant

### 3.1 Header et burger
| Largeur | Comportement |
|---|---|
| < 1024 | logo 110 px à gauche, burger 48x48 à droite ; panneau `#menu` vertical sous le header, pleine largeur, liens 48 px de haut, CTA « Faire un don » en bas du panneau ; ouverture : `aria-expanded=true`, icône croix, focus piégé non requis (menu non modal) mais Tab sort vers le contenu = fermeture facultative ; Échap ferme et rend le focus ; navigation ferme le menu |
| >= 1024 | nav horizontale, burger masqué (`lg:hidden`), CTA à droite avec `ml-3` |
Le header reste collant (`sticky top-0`) ; `scroll-padding-top: 90px` pour les ancres ; le focus clavier ne doit pas passer sous le header (WCAG 2.4.11).

### 3.2 Slider d'accueil
Texte lisible sur image à tous les points (voile `night`), hauteur min 560 px bureau / 520 px mobile, boutons de commande >= 44 px, `swipe` tactile (seuil 40 px), pas d'autoplay en réduit-mouvement ni au focus, bouton pause visible.

### 3.3 Grilles
- Événements, actualités : 1 colonne < 760 px, 3 colonnes >= 760 px (conservé) ; ajouter 2 colonnes à 768 px si les cartes < 300 px.
- Domaines/missions : 1 -> 2 (>= 640) -> 3 (>= 1024).
- Équipe `.scroller` : défilement accroché ; flèches `.team-nav` masquées < 700 px, doigt/trackpad suffisent ; chaque élément reste atteignable au clavier (conteneur `tabindex=0` avec `role="region"` et `aria-label`).
- Pied de page : 1 colonne < 768 ; 2 colonnes 768-1023 ; 4 colonnes >= 1024.

### 3.4 FAQ (accordéons)
`details.faq` natif, `summary` >= 48 px, pleine largeur, marqueur à droite, contenu en `padding` constant ; ouverture/fermeture animée en hauteur (Alpine ou `::details-content` si supporté) sans CLS notable, désactivée en réduit-mouvement ; par défaut tous fermés ; l'ancre `#faq-n` ouvre l'élément correspondant.

### 3.5 Formulaires (adhésion, don, contact, newsletter)
- 1 colonne < 768 ; 2 colonnes (prénom/nom) >= 768. Champs 48 px de haut, `font-size >= 16px` (évite le zoom iOS), `autocomplete` exact, `inputmode` (tel, numeric, decimal), clavier adapté.
- Montants de don : grille 3 colonnes mobile, 6 >= 768 ; `.choice` cibles >= 48 px.
- Assistant 3 étapes : indicateur compact (« Étape 2 sur 3 ») < 768 ; boutons « Précédent »/« Suivant » pleine largeur mobile, côte à côte >= 768 ; barre d'actions collante en bas sur mobile (hors clavier ouvert).
- Erreurs : sous chaque champ + résumé en tête ; défilement automatique vers le premier champ en erreur avec focus.
- Newsletter : champ + bouton empilés < 480 px.

### 3.6 Bannière cookies
Fixe en bas, marges 10 px < 480, 16 px sinon, max 720 px ; boutons empilés pleine largeur < 480 ; ne masque jamais le contenu ni un champ en saisie (hauteur <= 40 % de l'écran, défilement interne) ; ne bloque pas le focus clavier (dialogue non modal).

### 3.7 Toasts
`top` pleine largeur - 32 px < 768, `top-end` 360 px >= 768 (TOAST_INSTRUCTION TI-03).

### 3.8 Tableau de bord
| Élément | 1440 | 1024 | 768 | 390 |
|---|---|---|---|---|
| Sidebar | 264 px fixe (72 réduite) | 264 px fixe | tiroir ouvert par burger | tiroir plein écran |
| KPIs | 4 colonnes | 4 | 2 | 1 (ou 2 si valeurs courtes, défilement interdit) |
| Accès rapides | 6 | 4 | 3 | 2 |
| Tables | complète | complète sans scroll horizontal (colonnes secondaires masquées `hidden xl:table-cell`) | colonnes essentielles | **cartes** : chaque ligne devient une carte (`<td data-label>`), actions dans un menu « ⋯ » 48 px |
| Filtres | en ligne | en ligne | repliés dans un bouton « Filtres » | panneau offcanvas bas/plein écran |
| Modale | 560/720 px centrée | idem | 90 % largeur | plein écran (haut collant avec titre, pied collant avec boutons) |
| Offcanvas | 480 px à droite | 480 px | 420 px | plein écran |
| Formulaires | 2 colonnes | 2 | 1-2 | 1 |
| Barre haute | recherche visible | recherche visible | icône recherche -> panneau | icône recherche, cloche, avatar |
Sélection multiple : sur mobile la barre d'actions en masse est collante en bas.

## 4. Test responsive
```ts
// tests/e2e/responsive.spec.ts (Playwright)
for (const w of [1440, 1024, 768, 390]) {
  test(`pas de défilement horizontal à ${w}`, async ({ page }) => {
    await page.setViewportSize({ width: w, height: 900 });
    for (const url of URLS) {
      await page.goto(url);
      const over = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      expect(over, url).toBeLessThanOrEqual(0);
      const burger = page.locator('#menu-btn');
      w < 1024 ? await expect(burger).toBeVisible() : await expect(burger).toBeHidden();
    }
  });
}
```
Compléter par : capture d'écran de référence par page et largeur (`toHaveScreenshot` avec `maxDiffPixelRatio: 0.01`), test des cibles tactiles (`boundingBox >= 44`), zoom 200 %.

## 5. Critères d'acceptation
- 0 défilement horizontal sur 14 pages publiques et 20 écrans admin aux 4 largeurs.
- Burger fonctionnel (ouvrir, Échap, navigation) à 390 et 768 ; absent à 1024 et 1440.
- Chaque accordéon FAQ, chaque formulaire (adhésion, don, contact, newsletter) utilisable à 390 px au clavier tactile.
- Tables admin sans défilement horizontal aux 4 largeurs.
