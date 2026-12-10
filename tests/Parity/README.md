# Tests de parité visuelle (TP-PAR)

Comparent chaque page publique du site Laravel au site statique de référence `besyp-refonte` (lecture seule), dans **Chrome réel** (Playwright, `channel="chrome"`), aux largeurs **1440, 1024, 768 et 390 px**.

## Ce qui est vérifié (par page et par largeur)

| Contrôle | Seuil |
|---|---|
| Pixels différents (capture pleine page, tolérance de 12 par canal) | **0,3 %** (plan §4.8) |
| Hauteur de page | 8 px |
| Texte de `<main>` (espaces insécables normalisés ; « 20 associations » du statique lu « 50 », D-13) | identique |
| Liens de `<main>` (après correspondance `x.html` vers adresse propre, EC-01) | identiques |
| Débordement horizontal du site Laravel | 0 px |
| Console du site Laravel (erreurs et avertissements) | aucune |

Conditions de capture : mouvement réduit, bandeau de cookies déjà accepté (clé `besyp-cookies`), images chargées (le `loading="lazy"` est levé), animations coupées, `bypass_csp` (pour injecter la feuille d'animation).

**Correctifs ADR-19 (en-tête à 1024 px, pied de page à 768 px)** : ils corrigent un défaut déjà présent dans la maquette. La feuille `resources/css/site.css` est donc injectée aussi dans la référence statique ; sans cela le test échouerait à ces deux largeurs sur un écart voulu et documenté.

## Pages comparées

Accueil, Qui sommes-nous, Actions et programmes, Événements, Devenir membre, Faire un don, 3 pages légales, 3 détails d'événement. **Non comparées** (pages nouvelles, EC-06, sans équivalent dans le statique) : Contact, Actualités, pages d'erreur ; elles sont couvertes par `tests/Feature/Phase4` et par le contrôle de débordement ci-dessous.

## Pages nouvelles et navigation

`python tests/Parity/new_pages.py` : Contact, Actualités et 404 aux 4 largeurs (débordement, console, un seul h1, alt) et navigation `wire:navigate` (pas de rechargement, titre, focus sur `<main>`, menu refermé, script non dupliqué).

## Prérequis

- Python 3.10+, `pip install playwright pillow numpy` (le navigateur utilisé est le Chrome installé : pas de `playwright install` nécessaire).
- Base locale `besyp_laravel` importée : `php artisan migrate && php artisan besyp:import-content`, puis `php artisan storage:link`, `npm run build`.
- Deux serveurs (le serveur intégré de PHP est mono-processus : lancer chaque commande dans un terminal) :

```bash
# Site Laravel (routeur qui sert d'abord les fichiers de public/, puis index.php)
php -S 127.0.0.1:8147 -t public tests/Parity/router.php
# Site statique de référence
python -m http.server 8148 --bind 127.0.0.1 --directory ../besyp-refonte
```

## Lancer

```bash
python tests/Parity/parity.py                       # tout (12 pages x 4 largeurs, environ 10 minutes)
python tests/Parity/parity.py --only qui-sommes-nous --widths 1440,390
python tests/Parity/parity.py --laravel http://127.0.0.1:8147 --static http://127.0.0.1:8148
```

Sortie : une ligne `OK` / `ECHEC` par comparaison, `tests/Parity/output/rapport.json` (écart en %, tailles, boîte englobante de l'écart) et, pour chaque échec, les deux captures `<page>-<largeur>-static.png` / `-laravel.png` (dossier `output/` ignoré par git). Code de sortie 1 si une comparaison échoue.

## Zones décidées comme écarts (exclues de la comparaison de pixels)

- **Menu de l'en-tête** (EC-11) : la navigation et le bouton du menu mobile sont masqués (`visibility:hidden`) des deux côtés ; la référence statique reçoit les entrées « Actualités » et « Contact » (même balisage) et la feuille `site.css`.
- **Formulaires** (EC-12) : sur Devenir membre et Faire un don, le formulaire est remplacé des deux côtés par un bloc de 640 px ; son texte et ses liens sortent de la comparaison. Le reste des pages reste soumis aux seuils (0,3 %, hauteur, texte, liens).

## EC-13 : libellés des cartes d'événements (passage qualité, décembre 2026)

Les libellés des cartes d'événements de l'accueil viennent des fiches (casse et « et » au lieu de « & »). Le test normalisait déjà le **texte** ; il applique maintenant la même correspondance au **DOM de la référence statique** avant la capture (`EC13_DOM_PAIRS`), pour que la comparaison de pixels ne mesure que de vraies régressions. Effet mesuré : accueil à 390 px de 0,313 % à 0,269 %, 48 comparaisons sur 48 sous 0,3 % en une seule passe. L'écart d'image (fiche en 640 px, statique en 480 px) subsiste : il explique le reste.

## Rubriques pilotées par les fiches (phase 8)

Les sections Programmes, Équipe, Partenaires, Témoignages et cartes d'événements sont régénérées depuis les fiches (`App\Services\Site\DynamicSections`) ; avec les données importées le balisage est identique (test `tests/Feature/Phase7/DynamicSectionsTest.php`). Écarts inévitables : EC-13 (libellés des cartes de l'accueil, normalisés dans `norm_text` par `EC13_EVENT_TEXTS`) et EC-14 (photo de la fiche, texte `sr-only`).

## Écarts connus et acceptés

Voir FRS §1.3 (EC-01 à EC-12) et `docs/PLAN_IMPLEMENTATION.md` (avancement de la phase 4). Un écart nouveau doit être soit corrigé, soit ajouté à cette liste avec l'accord du client : ne jamais relever le seuil.

## Pourquoi Python et pas Node ?

Aucune dépendance npm de plus (règle « ne pas installer de paquet sans le consigner », ADR-34) : Playwright et Pillow sont déjà présents sur le poste ; le dépôt npm reste celui du site.
