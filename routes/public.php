<?php

use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

/*
| Routes PUBLIQUES : groupe « public » (bootstrap/app.php) = en-têtes de sécurité seulement, SANS session ni cookie.
| Les pages de contenu arrivent en phase 4 ; ici : accueil provisoire, robots.txt, sitemap.xml.
*/
Route::get('/', HomeController::class)->name('home');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
