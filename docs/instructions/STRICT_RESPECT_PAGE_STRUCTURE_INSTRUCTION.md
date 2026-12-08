# Respect strict de la structure des pages

Objectif : le site public Laravel reproduit **à l'identique** la structure de `besyp-refonte` (mêmes sections, même ordre, mêmes textes, mêmes classes de bandes) ; chaque écran admin suit un squelette unique.

## 1. Règles
- SP-01 La source de référence est le HTML généré de `besyp-refonte/*.html`. Avant de coder une page, extraire son plan : `grep -oE '<(section|h[1-4]|details|form)[^>]*>' page.html`. Le plan Blade doit donner la même suite (comparée au §5).
- SP-02 Les textes sont repris tels quels (y compris espaces insécables avant `: ; ? !`) ; ils vivent en base (module Contenus) ou dans `lang/fr/pages/*.php`, pas dispersés dans les vues. Les corriger est une demande de contenu, pas une décision de développeur.
- SP-03 Les classes (`band band-white nowt nowb pad-sm`, `on-dark`, `container`…) et les `id` d'ancre (`#evenements`, `#administration`, `#contact`, `#sante`…) sont conservés : les liens internes et le pied de page en dépendent.
- SP-04 Hiérarchie des titres : 1 H1 par page, H2 pour chaque bande, H3 pour chaque carte ou sous-bloc, H4 seulement sous un H3 ; AUCUN saut de niveau, aucun titre choisi pour sa taille (la taille se règle par classe). Chaque `section` a `aria-labelledby` pointant son H2.
- SP-05 Chaque page publique définit `<title>` (<= 60 car., format « {Page} | BESYP, Bénin Synergies PLUS »), description (120-160 car.), canonical absolu, Open Graph/Twitter, JSON-LD adapté.
- SP-06 Chaque `<img>` : `alt` ET `title`, `width`/`height`, `<picture>` WebP avec repli, `srcset`/`sizes`, `loading="lazy"` sauf l'image LCP (`fetchpriority="high"`, sans lazy). Texte du `title` : légende utile (`alt="Atelier de formation à Abomey-Calavi" title="Atelier de formation de l'équipe BESYP à Abomey-Calavi"`). Décoratif : `alt=""` `role="presentation"`.
- SP-07 La structure d'une page admin n'est pas une suggestion : voir §4.
- SP-08 Interdit : ajouter, retirer, fusionner ou réordonner une section publique sans validation écrite du client.

## 2. Squelette commun public
```
<header data-site-chrome>        (composant unique)
<main id="contenu">
  [héros nuit]  H1
  [bandes]      H2 → H3…
  [bande Soutenez notre combat]  (selon page)
  [bande Contact #contact]       (selon page)
</main>
<footer class="site-footer">     (composant unique)
```

## 3. Structure de chaque page publique (ordre obligatoire)

### A1 Accueil `/`
1. `section.hero.on-dark[data-slider]` : 4 slides (H1 « Face à la Violence, Nous Sommes à Vos Côtés. » ; H2 « BESYP, Un Espace Sûr pour Être Écouté. » ; H2 « BESYP, une famille pour un monde sans différence !!! » x2 selon source), points, précédent/suivant, pause.
2. `band-white` `#t-apropos` H2 « A propos » (H3 : « 1er Réseau National des Associations de Personnes LGBTIQ au Bénin pour la santé… »).
3. `band-white` `#t-dom` H2 « Nos Domaines d'interventions » : 3 H3 (Droits & Plaidoyer ; Lutte contre les VBG ; Santé & VIH/SIDA).
4. `band-night cta-band on-dark` H2 « Victime de violence, de rejet familial ou de discrimination ? » (bouton `btn-red`).
5. `band-white` `#t-chiffres` H2 « BESYP en Chiffres » (compteurs).
6. `band-teal on-dark` H2 « Une Mission : Un Monde sans Différence » : 6 H3 (Prévention IST/VIH & Santé Sexuelle ; Lutte contre les VBG & Sécurité ; Plaidoyer & Droits Humains ; Accompagnement Communautaire ; Prise en Charge Médicale ; Autonomisation & Formation).
7. `band-white` `#t-alerte` H2 « GANHO Alerte VBG » (H3 « Trouver une communauté de soutien et d'assistance », carte `.alert-card`).
8. `band-teal on-dark` `#evenements` H2 « Événements à venir » : 3 cartes `.event` (H3).
9. `band-lilac2 adm` `#administration` H2 « Notre administration » (H3 « L'équipe en un coup d'œil », `.team .scroller`, PDF organigramme).
10. `band-white` `#t-temo` H2 « Ils/Elles Témoignent ».
11. `band-white` `#t-ateliers` H2 « Nos Ateliers en Images ».
12. `band-lilac2` `#titre-faq` H2 « Vos questions sur BESYP » : 6 `details.faq`.
13. `band-mint2 soutien` `#titre-soutien` H2 « Soutenez notre combat » : 6 H3 selon source.
14. Footer.

### A2 `/qui-sommes-nous`
Héros H1 « Qui sommes-nous ? » → « Un réseau d'associations identitaires » → « Références administratives » → « Siège social » → « Un réseau présent sur tout le territoire béninois » → « Mission, vision et valeurs » (H3 Notre mission, Notre vision, Nos valeurs) → « Un réseau national engagé pour la santé et les droits de tous » (4 H3 : santé/VIH, droits/VBG, inclusion, autonomisation) → Soutenez notre combat → Contactez BESYP.

### A3 `/actions-programmes`
H1 « Nos actions et programmes » → « Un réseau national engagé… » (4 H3 avec ancres `#sante #droits #inclusion #autonomisation`) → « Right Here Right Now 2 (RHRN 2) » `#programme` → « Quatre piliers fondamentaux » → « Trois outils pour agir au quotidien » (GANHO Alerte VBG, Forum GANHO, BESYP Observatoire) → « Soutenir, financer, rejoindre » (3 H3) → Contactez BESYP.

### A4 `/devenir-membre`
Héros H1 « Devenir membre de BESYP » → `band-white` `#titre-adhesion` H2 « Devenez membre de la famille BESYP » (H3 « Préférez-vous nous parler ? » ; H3 « Formulaire d'adhésion » contenant l'assistant 3 étapes) → `band-mint` « Soutenez notre combat » (3 H3) → `band-rose` `#contact` H2 « Contactez BESYP » (H3 Siège, Téléphone, E-mail).

### A5 `/faire-un-don`
H1 → `band-white` `#titre-don` H2 (H3 dans le formulaire : mode de paiement, montant ; H3 sur fond nuit : coordonnées) → `band-lilac` `#titre-autres` H2 (2 H3) → `band-rose` `#contact`.

### A6 `/evenements` et fiches
Liste : H1 → `band-white` `#titre-evenements` H2 → 6 H3 (cartes) → footer. Fiche (ex. `1er-mars-zero-discrimination`) : H1 → « Un moment charnière pour le réseau BESYP » → « Une mobilisation sur tous les fronts » → « Aller plus loin » → « Découvrir aussi » (2 autres événements, H3) → Soutenez notre combat → Contactez BESYP. URL : `/evenements/{slug}` avec 301 depuis `/1er-mars-zero-discrimination` etc.

### A7 `/actualites`
Héros H1 « Actualités » → bande liste (H2 « Toutes les actualités », cartes `.news .card` H3, pagination) → Soutenez notre combat. Fiche article : H1 titre, métadonnées, corps (H2/H3 de l'éditeur, jamais H1).

### A10 Pages légales
H1 + H2 par rubrique : Mentions légales (Éditeur du site, Hébergement, Propriété intellectuelle, Responsabilité, Droit applicable, Contact) ; Confidentialité et Cookies : rubriques du contenu validé.

### A12 404 : H1 « Page introuvable », lien d'accueil.

### Pied de page (toutes pages)
H3 « Nos Actions », « Nos contacts », « Rejoignez-nous », H3 « Galleries » ; ce sont des H3 sans H2 parent dans le pied de page : **corriger** en H2 de niveau visuel identique (classe `h3`) pour respecter SP-04, sans changer l'apparence.

## 4. Structure obligatoire de chaque page admin
```
<main id="contenu">
  nav.fil-ariane  (aria-label="Fil d'Ariane")
  header.page-head : H1 + zone d'actions (bouton primaire à droite)
  section[aria-label="Indicateurs"]   (si KPIs)  → H2 sr-only « Indicateurs » + cartes
  section.filtres[role="search"]      (si liste)  → recherche + filtres + « Réinitialiser »
  section.contenu : table ou formulaire → <caption>/<legend>
  nav.pagination[aria-label="Pagination"]
</main>
+ modales/offcanvas en fin de body
```
Règles : H1 unique = nom de l'écran ; H2 = sections ; H3 = sous-blocs ; pas de H1 dans la barre latérale ou la barre haute ; chaque table a `<caption class="sr-only">` ; chaque formulaire `<fieldset><legend>` pour les groupes ; titres de modale = H2 (`aria-labelledby`).

## 5. Vérification automatisée de la fidélité
```bash
# extrait de plan de référence et de plan Laravel, comparés
python tools/plan.py ../besyp-refonte/index.html > ref.txt        # outil à écrire : liste tag+id+texte des h1-h4 et sections
curl -s http://127.0.0.1:8000/ | python tools/plan.py - > cur.txt
diff <(sed 's/[[:space:]]\+/ /g' ref.txt) <(sed 's/[[:space:]]\+/ /g' cur.txt)   # attendu : vide (hors correctifs SP-04 listés)
```
Écarts autorisés et documentés : niveaux de titres corrigés (pied de page), `alt`/`title` ajoutés, liens `.html` remplacés par URL propres, formulaires `mailto` remplacés par Livewire.

## 6. Critères d'acceptation
- `diff` du plan vide pour les 14 pages publiques (hors écarts listés).
- 1 H1 et 0 saut de niveau par page publique et admin (SANITY §6).
- Toutes les ancres du pied de page et des menus mènent à un `id` existant.
- Comparaison visuelle (captures à 1440/1024/768/390) : écart < 1 % de pixels sur les zones statiques.
