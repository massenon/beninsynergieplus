# besyp-laravel

Site de **Bénin Synergies PLUS (BESYP)** : Laravel 13, Livewire 4, Vite 8, Tailwind 4 (administration). Documentation : `docs/` (commencer par `docs/README.md`, `docs/DECISIONS.md`, `docs/PLAN_IMPLEMENTATION.md`).

## Démarrage local (Laragon, MySQL 8, PHP 8.3)
```
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate     # puis renseigner BESYP_HASH_KEY (64 hex)
mysql -uroot -e "CREATE DATABASE besyp_laravel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate && php artisan db:seed           # comptes de démonstration : seulement si APP_ENV=local, mots de passe affichés une fois
php artisan besyp:create-admin                       # super-administrateur (mot de passe saisi ou --generate)
php artisan serve --port=8102
```
Tests : base `besyp_laravel_test` (MySQL) puis `php artisan test`. Qualité : `vendor/bin/pint`, `composer audit`.
Déploiement cPanel : `docs/DEPLOIEMENT_CPANEL.md`. Secours 2FA : `php artisan besyp:reset-2fa <email>`.
