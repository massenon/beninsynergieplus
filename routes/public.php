<?php

use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;

/*
| Routes PUBLIQUES : groupe « public » (bootstrap/app.php) = en-têtes de sécurité seulement, SANS session ni cookie.
| Adresses propres sans .html (EC-01, ADR-21) ; les anciennes adresses sont redirigées par la route de repli (301).
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/manifest.webmanifest', [SeoController::class, 'manifest'])->name('manifest');

Route::get('/contact', ContactController::class)->name('contact');
Route::get('/actualites', [NewsController::class, 'index'])->name('news.index');
Route::get('/actualites/{slug}', [NewsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('news.show');
Route::get('/evenements/{slug}', [EventController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('events.show');

// Pages de contenu et documents légaux : /{slug}. Les adresses réservées (zones privées) ne sont jamais captées.
$reserved = implode('|', array_map('preg_quote', config('besyp.reserved_slugs')));
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '(?!(?:'.$reserved.')$)[a-z0-9-]+')->name('page');

// Anciennes adresses (.html, WordPress) : table `redirects`, appliquée au rendu d'une 404 (bootstrap/app.php), sinon 404.
