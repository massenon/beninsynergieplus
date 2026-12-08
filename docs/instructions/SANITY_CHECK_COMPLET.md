# Sanity check complet

À exécuter depuis `C:\Projects\ganho\besyp-laravel` (Git Bash ; adapter en PowerShell au besoin). Chaque ligne a un **attendu**. Une case non verte bloque la livraison. Les outils non installés (larastan, pest, pint, lighthouse, pa11y) sont ceux prévus par `STANDARDS_DEVELOPPEMENT.md` et `PLAN_DE_TESTS.md` ; ne les installer qu'à l'étape d'implémentation.

## 1. Environnement et dépendances
```bash
php -v                         # 8.3.x
composer validate --strict     # "is valid"
composer audit                 # 0 advisory
node -v && npm -v              # Node >= 20
npm audit --omit=dev           # 0 high / critical
php artisan about              # Environment, Debug mode: OFF en production
```

## 2. Qualité du code
```bash
vendor/bin/pint --test                 # 0 fichier à corriger
vendor/bin/phpstan analyse --level=6   # 0 erreur (larastan)
php artisan test --parallel            # tous verts
php artisan test --coverage --min=80   # couverture >= 80 % (Actions, Policies, Livewire)
```

## 3. Sécurité statique (recherches qui doivent ne RIEN renvoyer)
```bash
grep -RInE "DB::raw|whereRaw|selectRaw|orderByRaw" app --include=*.php | grep -v "?"   # sans liaison
grep -RInE "\{!!" resources/views | grep -v "sanitized\|@js\|schema"                    # HTML brut non assaini
grep -RIn "Route::get" routes/admin.php | grep -iE "delete|destroy|store|update"        # écriture en GET
grep -RInE "user-scalable|maximum-scale" resources                                       # zoom bloqué
grep -RInE "(password|secret|api_key)\s*=\s*['\"][^'\"]+['\"]" app config resources      # secret en dur
grep -RInE "https?://(cdn|ajax|fonts)\." resources                                       # ressource tierce
test -z "$(git ls-files 2>/dev/null | grep -E '^\.env$')" && echo ".env non versionné"
```
```bash
php artisan route:list --json > /tmp/routes.json
php artisan test --filter=RoutesRequireAuthTest   # chaque route /administration* sans session = 302 /connexion ou 401
php artisan test --filter=PermissionMatrixTest    # matrice == seeder == document
```

## 4. Base de données et architecture
```bash
php artisan migrate:status                  # tout "Ran"
php artisan migrate:fresh --seed --env=testing   # (jamais sur une base réelle)
php artisan db:seed --class=RolesAndPermissionsSeeder   # rejouable deux fois sans erreur
php artisan test --filter=ArchitectureTest  # pas de dépendance circulaire entre modules (Pest arch)
php artisan model:show Member               # relations, casts, fillable
```
- N+1 : `Model::preventLazyLoading(! app()->isProduction())` activé ; aucun test ne le déclenche.
- Chaque table a clés étrangères indexées et `softDeletes` quand prévu (revue de `BASE_DE_DONNEES.md`).

## 5. Build et performance
```bash
npm ci && npm run build            # 0 avertissement ; taille des assets affichée
ls -l public/build/assets          # CSS public <= 60 Ko gzip, JS d'entrée <= 90 Ko gzip (voir PERFORMANCE_LOAD_FAST)
php artisan optimize               # config, route, view, event en cache
php artisan view:cache && php artisan route:cache
# Lighthouse mobile et bureau, 5 pages (accueil, devenir-membre, faire-un-don, evenements, 1 article)
npx lighthouse http://127.0.0.1:8000/ --preset=perf --form-factor=mobile --output=json --output-path=./lh-home.json --chrome-flags="--headless"
node -e "const r=require('./lh-home.json');for(const k of ['performance','accessibility','best-practices','seo'])console.log(k,Math.round(r.categories[k].score*100))"   # >= 90 (public : perf >= 90, a11y/SEO/BP >= 95)
```

## 6. Accessibilité et structure HTML
```bash
npx pa11y-ci --config .pa11yci.json           # 0 erreur WCAG2AA sur les URLs listées (public + admin connecté)
npx @axe-core/cli http://127.0.0.1:8000/ --exit   # 0 violation serious/critical
# alt ET title sur chaque image
curl -s http://127.0.0.1:8000/ | python - <<'E'
import re,sys
h=sys.stdin.read()
imgs=re.findall(r'<img\b[^>]*>',h)
bad=[i for i in imgs if 'alt=' not in i or ('alt=""' not in i and 'title=' not in i) or 'width=' not in i or 'height=' not in i]
print(len(imgs),'images',len(bad),'non conformes'); [print(b[:140]) for b in bad]
E
# Hiérarchie des titres : 1 seul H1, pas de saut
curl -s http://127.0.0.1:8000/ | python -c "import re,sys;h=re.findall(r'<h([1-6])',sys.stdin.read());print(h.count('1'),'h1',h)"
grep -RInE "#[0-9A-Fa-f]{6}\b" resources/views | grep -v "svg\|@theme"   # couleur hors tokens
```
Attendus : 0 image non conforme ; exactement 1 H1 ; niveaux sans saut (1,2,3,4 dans l'ordre d'apparition) ; `lang="fr"`.

## 7. SEO et en-têtes (public)
```bash
for u in / /qui-sommes-nous /actions-programmes /devenir-membre /faire-un-don /evenements /actualites /mentions-legales; do
  echo "== $u"; curl -s -o /dev/null -w "%{http_code} %{size_download}o %{time_total}s\n" http://127.0.0.1:8000$u
  curl -s http://127.0.0.1:8000$u | grep -oE '<title>[^<]+|<meta name="description" content="[^"]{20,}|<link rel="canonical" href="[^"]+|application/ld\+json' | head -4
done
curl -s http://127.0.0.1:8000/robots.txt           # Disallow /administration /connexion /livewire ; Sitemap:
curl -s http://127.0.0.1:8000/sitemap.xml | head   # urls publiques seulement
curl -sI http://127.0.0.1:8000/administration | grep -iE "x-robots-tag|cache-control|location"   # noindex, no-store, 302 /connexion
curl -sI http://127.0.0.1:8000/page-inconnue | head -1                                           # HTTP 404 (vrai code)
curl -sI https://<domaine>/ | grep -iE "strict-transport|content-security|x-content-type|referrer-policy|permissions-policy"
```
Attendus : titre et description uniques par page (comparer les sorties), canonical absolu et distinct, JSON-LD présent (Organization, FAQPage sur l'accueil, Event sur événements), aucune page admin dans le sitemap, aucune URL du sitemap en 3xx/4xx.

## 8. Responsive (4 points de contrôle)
Pour chaque page publique et chaque écran admin, aux largeurs 1440, 1024, 768, 390 : pas de défilement horizontal, burger < 1024 px, cibles >= 44 px.
```bash
npx playwright test tests/e2e/responsive.spec.ts   # vérifie document.scrollingElement.scrollWidth <= innerWidth aux 4 largeurs ; burger visible < 1024 ; capture d'écran
```

## 9. Fonctionnel (parcours)
```bash
php artisan test --filter="MembershipWizardTest|DonationFormTest|ContactFormTest|NewsletterFormTest|CookieConsentTest|LoginTest|TwoFactorTest|LockScreenTest|PasswordResetTest"
npx playwright test tests/e2e/journeys.spec.ts   # adhésion complète -> confirmation -> notification admin -> acceptation ; don ; contact ; navigation wire:navigate x 5 + Retour ; FAQ ; burger ; verrouillage après inactivité simulée
```
Contrôles de contenu : aucune occurrence de `[À compléter]` dans les pages légales publiées : `php artisan tinker --execute="echo App\Domain\Pages\LegalPage::where('is_published',true)->where('body','like','%[À compléter]%')->count();"` doit afficher 0 en production.

## 10. Journaux et files
```bash
php artisan queue:failed                  # liste vide
php artisan schedule:list                 # retention:purge, prune notifications, sitemap
tail -n 50 storage/logs/laravel.log       # aucune erreur ni donnée personnelle
php artisan test --filter=ActivityLogDoesNotLeakTest   # pas de mot de passe/jeton/code dans activity_log
```

## 11. Gate de livraison
Livrable seulement si : §1-§10 tous conformes ; Lighthouse >= 90 (mobile) sur 5 pages publiques et 3 pages admin ; 0 violation axe serious/critical ; 0 `queue:failed` ; AUDIT_DE_CONCEPTION_ET_DE_STRUCTURE complété sans seuil rouge.
