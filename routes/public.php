<?php

use App\Http\Controllers\Public\AttestationController;
use App\Http\Controllers\Public\ContactController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Public\DonationWebhookController;
use App\Http\Controllers\Public\EventController;
use App\Http\Controllers\Public\FormThanksController;
use App\Http\Controllers\Public\MembershipController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\NewsletterController;
use App\Http\Controllers\Public\PageController;
use App\Http\Controllers\Public\PagePreviewController;
use App\Http\Controllers\Public\SeoController;
use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

/*
| Routes PUBLIQUES : groupe « public » (bootstrap/app.php) = en-têtes de sécurité seulement, SANS session ni cookie.
| Adresses propres sans .html (EC-01, ADR-21) ; les anciennes adresses sont redirigées par la route de repli (301).
*/
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/manifest.webmanifest', [SeoController::class, 'manifest'])->name('manifest');

Route::get('/contact', ContactController::class)->name('contact');

/*
| Formulaires publics enregistrés en base (phase 6). SANS session : jeton signé à usage unique (`form:<clé>`), leurre et délai
| minimal (honeypot), limitation de débit par IP (`throttle:<limiteur>`) puis par adresse e-mail (dans les actions). ADR-46.
*/
Route::post('/contact', [ContactController::class, 'store'])->middleware(['throttle:contact', 'form:contact', ProtectAgainstSpam::class])->name('contact.store');
Route::post('/devenir-membre', [MembershipController::class, 'store'])->middleware(['throttle:membership', 'form:membership', ProtectAgainstSpam::class])->name('membership.store');
Route::post('/faire-un-don', [DonationController::class, 'store'])->middleware(['throttle:donation', 'form:donation', ProtectAgainstSpam::class])->name('donation.store');
Route::get('/formulaire/recu', [FormThanksController::class, 'received'])->name('forms.received');
Route::get('/formulaire/{form}/merci', [FormThanksController::class, 'thanks'])->middleware('signed')->where('form', 'contact|membership|donation')->name('forms.thanks');

// Lettre d'information : double opt-in (lien signé 48 h, usage unique) et désinscription (lien signé de chaque message)
Route::get('/newsletter', [NewsletterController::class, 'show'])->name('newsletter.show');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware(['throttle:newsletter', 'form:newsletter', ProtectAgainstSpam::class])->name('newsletter.store');
Route::get('/newsletter/merci', [NewsletterController::class, 'thanks'])->name('newsletter.thanks');
Route::get('/newsletter/confirmation/{subscriber}', [NewsletterController::class, 'confirm'])->middleware(['signed', 'throttle:consent'])->whereNumber('subscriber')->name('newsletter.confirm');
Route::get('/newsletter/desinscription/{subscriber}', [NewsletterController::class, 'unsubscribeForm'])->middleware('signed')->whereNumber('subscriber')->name('newsletter.unsubscribe');
Route::post('/newsletter/desinscription/{subscriber}', [NewsletterController::class, 'unsubscribe'])->middleware(['signed', 'throttle:consent'])->whereNumber('subscriber')->name('newsletter.unsubscribe.store');

// Dons : webhooks des passerelles (squelettes, 404 tant qu'une passerelle n'est pas activée) et vérification publique d'une attestation
Route::post('/dons/webhooks/{gateway}', DonationWebhookController::class)->middleware('throttle:consent')->name('donations.webhook');
Route::get('/dons/attestation/{code}', AttestationController::class)->middleware('throttle:consent')->where('code', '[a-z0-9]{12}')->name('donations.attestation');
// Aperçu signé d'une page de l'administration (30 min, sans session)
Route::get('/apercu/page/{page}', PagePreviewController::class)->middleware('signed')->whereNumber('page')->name('pages.preview');

Route::get('/actualites', [NewsController::class, 'index'])->name('news.index');
Route::get('/actualites/{slug}', [NewsController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('news.show');
Route::get('/evenements/{slug}', [EventController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('events.show');

// Pages de contenu et documents légaux : /{slug}. Les adresses réservées (zones privées) ne sont jamais captées.
$reserved = implode('|', array_map('preg_quote', config('besyp.reserved_slugs')));
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '(?!(?:'.$reserved.')$)[a-z0-9-]+')->name('page');

// Anciennes adresses (.html, WordPress) : table `redirects`, appliquée au rendu d'une 404 (bootstrap/app.php), sinon 404.
