# Mesures de performance (phase 9)

Scripts Python lancés à la main contre un serveur réel (jamais le serveur intégré de PHP pour une mesure : il est mono-processus,
sans compression ni OPcache). Aucune dépendance ajoutée au dépôt : Playwright et Pillow sont déjà sur le poste, Lighthouse est lancé
par `npx --yes lighthouse@12.8.2` (version fixée).

| Script | Test du plan | Ce qu'il mesure |
|---|---|---|
| `lighthouse.py` | TP-LH-01, -02, -04 | Lighthouse mobile et bureau, médiane de N exécutions : Performance >= 90, Accessibilité >= 95, Bonnes pratiques >= 95, SEO (hors `is-crawlable`), LCP, CLS, TBT |
| `nav.py` | TP-NAV, TP-PERF-05, -06 | Navigation interne (<= 500 ms, même document, aucune feuille ni script nouveau), réseau limité 3G rapide, `load` <= 2,0 s sur 12 pages, bureau et mobile Fast 4G |
| `load.py` | TP-CHARGE-01, -02 | N utilisateurs simultanés, 5xx, p50/p95/p99 ; rafale de formulaires (429) |

Les tests automatisés (PHPUnit, `tests/Feature/Phase9`) couvrent le reste : budget de requêtes SQL et N+1 (TP-PERF-02), règles de cache et
de compression (TP-PERF-04), poids des fichiers construits (TP-PERF-01), poids des images, reprise de connexion.

## Serveur de mesure (Windows, Laragon)

Un Apache 2.4 avec `mod_php` 8.3, OPcache actif (`validate_timestamps=0`), `AllowOverride All` sur `public/`, et les variables
`APP_ENV=staging`, `APP_DEBUG=false` (pas `production` : `URL::forceScheme('https')` casserait les adresses en `http://127.0.0.1`).
Mettre les caches de Laravel comme en production : `php artisan config:cache route:cache view:cache` avec les mêmes variables
d'environnement, puis **`php artisan optimize:clear` avant de relancer PHPUnit** (la configuration en cache ignore l'environnement de test).
Arrêter Apache par son PID (jamais en masse).

```bash
npm run build
python tests/Perf/lighthouse.py --base http://127.0.0.1:8150 --runs 3
python tests/Perf/nav.py --base http://127.0.0.1:8150
python tests/Perf/load.py --base http://127.0.0.1:8150 --users 50 --seconds 60 --burst
```

## Limites de ces mesures

La machine de mesure est aussi la machine de travail : le client de test et le serveur se partagent les cœurs, et Lighthouse signale
parfois un processeur plus lent que prévu. Les notes varient de plusieurs points d'une exécution à l'autre (d'où la médiane).
Ces chiffres ne remplacent pas une mesure sur l'hébergement de recette (TrueHost), à faire en phase 11.
Lighthouse SEO : l'audit `is-crawlable` est écarté (hors production, `robots.txt` interdit tout, ADR-41). WebPageTest n'est pas utilisé
(service externe, ADR-80).
