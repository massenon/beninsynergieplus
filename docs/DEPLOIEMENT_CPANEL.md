# Déploiement sur cPanel mutualisé (TrueHost)

Contraintes (D-12) : pas de démon, pas de Node en production, `public_html` comme racine web.

## 1. Disposition des fichiers
Recommandé : l'application hors du dossier web.
```
/home/<compte>/besyp/            ← tout le dépôt (app, bootstrap, config, vendor, storage, .env…)
/home/<compte>/public_html/      ← contenu de besyp/public/ (index.php, build/, assets/, icons/, .htaccess, favicon.ico)
```
Dans `public_html/index.php`, remplacer les chemins : `__DIR__.'/../besyp/vendor/autoload.php'`, `__DIR__.'/../besyp/bootstrap/app.php'` et la ligne `maintenance.php` (`../besyp/storage/framework/maintenance.php`). Alternative sans modification : lien symbolique `public_html -> besyp/public` si TrueHost l'autorise.

## 2. Construction (en local ou en CI, jamais sur le serveur)
`composer install --no-dev --optimize-autoloader` et `npm ci && npm run build` ; envoyer `vendor/` et `public/build/` (le dossier `public/build` est ignoré par git : il est produit à chaque livraison).

## 3. Configuration
`.env` créé **sur le serveur** (jamais versionné) : `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, base MySQL de l'hébergeur, `SESSION_SECURE_COOKIE=true`, `MAIL_*` réels, `BESYP_HASH_KEY` (64 hex, généré **une fois**, à sauvegarder à part : le perdre invalide les empreintes), `QUEUE_CONNECTION=database`, `CACHE_STORE=file`. Puis : `php artisan key:generate --force`, `php artisan migrate --force`, `php artisan db:seed --class=RolesAndPermissionsSeeder --force`, `php artisan db:seed --class=SettingsSeeder --force`, `php artisan besyp:create-admin` (mot de passe saisi, 2FA à la première connexion), `php artisan config:cache route:cache view:cache event:cache`, `php artisan permission:cache-reset`. **Jamais** `migrate:fresh` ni `DemoUsersSeeder` (refusé hors `local`).

## 4. Tâches planifiées (cron cPanel)
```
* * * * * /usr/local/bin/php /home/<compte>/besyp/artisan schedule:run >> /dev/null 2>&1
* * * * * /usr/local/bin/php /home/<compte>/besyp/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```
(chemin de PHP : celui de la version 8.3 choisie dans « Sélectionner la version de PHP »).

## 5. Vérifications
Extensions : gd, intl, mbstring, pdo_mysql, sodium, zip, fileinfo, OPcache actif. HTTPS forcé (HSTS envoyé par l'application). `storage/` et `bootstrap/cache/` inscriptibles, **non** accessibles par le web (hors `public_html`). `curl -I https://…/administration/` : `X-Robots-Tag`, CSP, `Cache-Control: no-store`. `/.env` doit répondre 404.

## 6. Mise à jour
Mode maintenance (`php artisan down --secret=…`), envoi des fichiers, migrations, `permission:cache-reset`, caches, `php artisan up`. Retour arrière : sauvegarde de base avant chaque migration.
