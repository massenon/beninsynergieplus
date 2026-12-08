# Audit de conception et de structure (seuils mesurables)

Utilisation : à chaque jalon et avant livraison, remplir la colonne « Mesuré ». Statut : VERT (conforme), ORANGE (écart toléré, plan daté), ROUGE (bloquant). Les commandes sont dans SANITY_CHECK_COMPLET.md.

## 1. Architecture et code
| # | Critère | Seuil | Mesure |
|---|---|---|---|
| AC-01 | Composants Livewire sans requête métier directe | 100 % passent par une Action | revue + grep `::where(` dans `app/Livewire` hors `render()`/`Computed` |
| AC-02 | Taille d'une classe Livewire | <= 250 lignes | `wc -l` |
| AC-03 | Taille d'une méthode | <= 40 lignes, complexité cyclomatique <= 10 | phpmd / phpstan |
| AC-04 | Dépendances circulaires entre modules | 0 | test d'architecture |
| AC-05 | PHPStan (larastan) | niveau >= 6, 0 erreur | CI |
| AC-06 | Pint | 0 écart | CI |
| AC-07 | Couverture des Actions, Policies, Form Objects | >= 85 % ; global >= 80 % | `--coverage` |
| AC-08 | Propriétés publiques Livewire sensibles `#[Locked]` | 100 % (id, statut, rôle) | revue/grep |
| AC-09 | Écritures par GET | 0 | `route:list` |
| AC-10 | Routes admin sans middleware `auth` + `can`/policy | 0 | test généré |
| AC-11 | `DB::raw` sans liaison, `{!! !!}` non assaini, secret en dur | 0 | grep |
| AC-12 | Requêtes N+1 | 0 (`preventLazyLoading`) | tests |

## 2. Données et sécurité
| # | Critère | Seuil |
|---|---|---|
| AD-01 | Mots de passe | bcrypt >= 12 ; politique 12 caractères + `uncompromised` |
| AD-02 | 2FA | 100 % des comptes actifs enrôlés avant l'accès au tableau de bord |
| AD-03 | Throttle | 6e tentative de connexion/min = 429 |
| AD-04 | En-têtes | HSTS, CSP avec nonce, nosniff, frame-ancestors, referrer, permissions ; note securityheaders >= A |
| AD-05 | Session | cookie HttpOnly + Secure + SameSite=Lax ; verrouillage 15 min ; durée absolue 8 h |
| AD-06 | Journal | 100 % des actions d'écriture et de sécurité tracées ; 0 secret dans `activity_log` |
| AD-07 | Dépendances | `composer audit` et `npm audit --omit=dev` : 0 high/critical |
| AD-08 | Données personnelles | rétention appliquée (commande testée) ; export/effacement d'une personne fonctionne |
| AD-09 | Fichiers envoyés | liste blanche de types, poids <= 5 Mo, aucun exécutable |
| AD-10 | Matrice de permissions | seeder = document = tests (diff vide) |

## 3. Interface et fidélité
| # | Critère | Seuil |
|---|---|---|
| AU-01 | Plan des pages publiques vs `besyp-refonte` | diff de plan vide (hors écarts documentés) |
| AU-02 | Écart visuel aux 4 largeurs (captures) | <= 1 % de pixels sur les zones statiques |
| AU-03 | Tokens | 8 couleurs du spectre + 14 couleurs de base présents ; 0 hex hors tokens dans les vues |
| AU-04 | Police | Montserrat auto-hébergée, 0 requête vers un domaine de polices tiers |
| AU-05 | Images | 100 % avec `alt` ET `title` (hors décoratives `alt=""`), `width`/`height`, WebP/AVIF |
| AU-06 | Titres | 1 H1 par page, 0 saut de niveau, H1–H4 uniquement |
| AU-07 | Header/footer | 1 seule définition chacun |
| AU-08 | Boutons | 100 % >= 44 px de haut, `.btn` 48 px |
| AU-09 | Composants identiques public/admin | mêmes classes `.btn`, `.input`, `.choice`, `.card` (aucune variante dupliquée) |
| AU-10 | Textes | 100 % en français ; 0 chaîne anglaise visible ; 0 `lorem`, 0 `[À compléter]` en production |

## 4. Performance (voir PERFORMANCE_LOAD_FAST §1)
| # | Critère | Seuil |
|---|---|---|
| AP-01 | Lighthouse mobile public | >= 90 (accueil, adhésion, don, événements, article) |
| AP-02 | Lighthouse mobile admin | >= 90 (tableau de bord, adhésions, formulaire article) |
| AP-03 | LCP / CLS / TBT public | <= 2,0 s / <= 0,05 / <= 150 ms |
| AP-04 | Chargement complet | < 2 s public, < 2,5 s admin |
| AP-05 | JS d'entrée | <= 110 Ko gzip public, <= 160 Ko admin |
| AP-06 | CSS d'entrée | <= 60 Ko gzip public, <= 90 Ko admin |
| AP-07 | Requêtes SQL | <= 15 public, <= 30 admin |
| AP-08 | Requêtes tierces | 0 |
| AP-09 | `wire:navigate` | page suivante < 300 ms perçue public |

## 5. Accessibilité et SEO
| # | Critère | Seuil |
|---|---|---|
| AA-01 | axe-core | 0 violation serious/critical (public + admin) |
| AA-02 | pa11y WCAG2AA | 0 erreur |
| AA-03 | Navigation clavier | tous les parcours (adhésion, don, contact, FAQ, burger, modales) sans souris ; focus visible |
| AA-04 | Contrastes | >= 4,5:1 texte, >= 3:1 composants |
| AA-05 | WCAG 2.2 | 2.4.11, 2.5.8, 3.3.7, 3.3.8 vérifiés |
| AA-06 | `prefers-reduced-motion` | 0 animation, 0 autoplay |
| AA-07 | SEO public | title unique <= 60, description 120-160, canonical absolu, JSON-LD valide (Rich Results), 1 H1, `lang="fr"` |
| AA-08 | robots / sitemap | présents, sitemap = URL publiques en 200 uniquement, admin exclu |
| AA-09 | Zone admin | `noindex` en balise ET en-tête ; `no-store` |
| AA-10 | Erreurs | vrai 404/500, pages stylées, `noindex` |

## 6. Responsive
| # | Critère | Seuil |
|---|---|---|
| AR-01 | Défilement horizontal 1440/1024/768/390 (14 pages + 20 écrans) | 0 |
| AR-02 | Burger | visible < 1024, absent >= 1024, fonctionnel (ouvrir, Échap, lien) |
| AR-03 | Tables admin à 390 px | cartes, 0 débordement |
| AR-04 | Cibles tactiles | >= 44 px |
| AR-05 | Zoom 200 % / reflow 320 px | aucun contenu perdu |

## 7. Registre des écarts avec les documents voisins
Compléter à chaque divergence constatée entre ces instructions et `BRS`, `PRD`, `SRS`, `FRS`, `NFRS`, `BASE_DE_DONNEES`, `PLAN_IMPLEMENTATION`, `PLAN_DE_TESTS`, `STANDARDS_DEVELOPPEMENT` :
| Date | Document | Écart | Décision | Responsable |
|---|---|---|---|---|
| (vide au démarrage) | | | | |

## 8. Revue de structure (checklist de relecture)
1. Chaque page de ARCHITECTURE_DES_PROCESSUS a son composant et sa route.
2. Chaque permission de ROLES_ET_PERMISSIONS est utilisée au moins une fois (Policy/route/Blade) : `grep` des 60 clés.
3. Chaque module de CARTOGRAPHIE a son README et ses tests.
4. Aucune règle numérotée (PM, TS, SL, NS, TI, LY, PK, PL, RB, MC, MD, SP, DS) sans test, commande ou critère associé.
5. Aucune donnée personnelle réelle dans le dépôt (jeux d'essai : `exemple.invalid`).

## 9. Décision
Livraison autorisée si 0 ROUGE et <= 3 ORANGE assortis d'un plan daté et validé.
