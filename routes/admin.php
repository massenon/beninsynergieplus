<?php

use App\Http\Controllers\Admin\ActivityExportController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationCertificateController;
use App\Http\Controllers\Admin\DonationExportController;
use App\Http\Controllers\Admin\MediaAltExportController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PingController;
use App\Http\Controllers\Admin\TwoFactorSetupController;
use App\Livewire\Admin\Account\Profile;
use App\Livewire\Admin\Account\Sessions;
use App\Livewire\Admin\Activity\Index as ActivityIndex;
use App\Livewire\Admin\Content\ArticleCategories;
use App\Livewire\Admin\Content\Articles;
use App\Livewire\Admin\Content\Events;
use App\Livewire\Admin\Content\Faq;
use App\Livewire\Admin\Content\Navigation;
use App\Livewire\Admin\Content\Pages;
use App\Livewire\Admin\Content\Partners;
use App\Livewire\Admin\Content\Posters;
use App\Livewire\Admin\Content\Programs;
use App\Livewire\Admin\Content\Redirects;
use App\Livewire\Admin\Content\SocialLinks;
use App\Livewire\Admin\Content\Stats;
use App\Livewire\Admin\Content\Team;
use App\Livewire\Admin\Content\Testimonials;
use App\Livewire\Admin\Donations\Index as DonationsIndex;
use App\Livewire\Admin\Inbox\Applications;
use App\Livewire\Admin\Inbox\Messages;
use App\Livewire\Admin\Inbox\Subscribers;
use App\Livewire\Admin\Media\AltReview as MediaAltReview;
use App\Livewire\Admin\Media\Library as MediaLibraryPage;
use App\Livewire\Admin\Notifications\Index as NotificationsIndex;
use App\Livewire\Admin\Pages\Sections as PageSections;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Seo\Index as SeoIndex;
use App\Livewire\Admin\Settings\Forms as SettingsForms;
use App\Livewire\Admin\Settings\OfficialFigures as SettingsOfficialFigures;
use App\Livewire\Admin\Settings\Site as SettingsSite;
use App\Livewire\Admin\Users\Index as UsersIndex;
use Illuminate\Support\Facades\Route;

/*
| Routes d'ADMINISTRATION. Groupe défini dans bootstrap/app.php :
| web + auth + admin.only + two-factor.enforced + session.policy:admin + noindex ; préfixe « administration », noms « admin.* ».
| Aucune écriture par GET : toute action d'écriture est POST/PUT/PATCH/DELETE (SL-01).
*/
Route::get('/', DashboardController::class)->name('dashboard');
Route::post('/ping', PingController::class)->name('ping');

// Mon compte
Route::get('/compte', Profile::class)->name('account.profile');
Route::get('/compte/sessions', Sessions::class)->name('account.sessions');
Route::get('/securite/2fa', [TwoFactorSetupController::class, 'show'])->middleware('password.confirm')->name('two-factor.setup');

// Notifications
Route::get('/notifications', NotificationsIndex::class)->name('notifications.index');
Route::get('/notifications/compteur', [NotificationController::class, 'count'])->name('notifications.count');
Route::post('/notifications/tout-lire', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::post('/notifications/{id}/ouvrir', [NotificationController::class, 'open'])->name('notifications.open');

// Utilisateurs et rôles
Route::get('/utilisateurs', UsersIndex::class)->middleware('can:users.view')->name('users.index');
Route::get('/roles', RolesIndex::class)->middleware('can:roles.view')->name('roles.index');

// Paramètres : chiffres officiels (lecture `settings.view`, modification `settings.update`)
Route::get('/parametres', SettingsOfficialFigures::class)->middleware('can:settings.view')->name('settings.index');

// SEO par entité (lecture `content.view`) ; revue des textes alternatifs proposés (lecture `media.view`, décisions `media.upload`)
Route::get('/seo', SeoIndex::class)->middleware('can:content.view')->name('seo.index');
Route::get('/medias/textes-alternatifs', MediaAltReview::class)->middleware('can:media.view')->name('media.alt');
Route::get('/medias/textes-alternatifs/export', MediaAltExportController::class)->middleware('can:media.view')->name('media.alt.export');

// Formulaires publics : réglages (interrupteur, montants suggérés en XOF)
Route::get('/parametres/formulaires', SettingsForms::class)->middleware('can:settings.view')->name('settings.forms');

// Fonds de donation : dons, statuts, rapprochement, fonds, journal, passerelles ; export CSV et attestation PDF
Route::get('/dons', DonationsIndex::class)->middleware('can:donations.view')->name('donations.index');
Route::get('/dons/export', DonationExportController::class)->middleware(['can:donations.export', 'throttle:6,1'])->name('donations.export');
Route::get('/dons/attestations/{certificate}', DonationCertificateController::class)->middleware('can:donations.confirm')->name('donations.certificate');

// Phase 7 : modules de contenu (lecture : droit de lecture du module ; écriture : politique du modèle, revérifiée à chaque action)
Route::get('/pages', Pages::class)->middleware('can:pages.view')->name('pages.index');
Route::get('/pages/{page}/sections', PageSections::class)->middleware('can:pages.view')->whereNumber('page')->name('pages.sections');
Route::get('/navigation', Navigation::class)->middleware('can:content.view')->name('navigation.index');
Route::get('/evenements', Events::class)->middleware('can:events.view')->name('events.index');
Route::get('/actualites', Articles::class)->middleware('can:articles.view')->name('articles.index');
Route::get('/actualites/categories', ArticleCategories::class)->middleware('can:articles.view')->name('articles.categories');
Route::get('/actualites/affiches', Posters::class)->middleware('can:content.view')->name('posters.index');
Route::get('/programmes', Programs::class)->middleware('can:content.view')->name('programs.index');
Route::get('/faq', Faq::class)->middleware('can:content.view')->name('faq.index');
Route::get('/equipe', Team::class)->middleware('can:content.view')->name('team.index');
Route::get('/partenaires', Partners::class)->middleware('can:content.view')->name('partners.index');
Route::get('/temoignages', Testimonials::class)->middleware('can:content.view')->name('testimonials.index');
Route::get('/chiffres', Stats::class)->middleware('can:content.view')->name('stats.index');
Route::get('/reseaux-sociaux', SocialLinks::class)->middleware('can:content.view')->name('social.index');
Route::get('/redirections', Redirects::class)->middleware('can:settings.view')->name('redirects.index');
Route::get('/medias', MediaLibraryPage::class)->middleware('can:media.view')->name('media.index');
Route::get('/parametres/organisation', SettingsSite::class)->middleware('can:settings.view')->name('settings.site');

// Journal d'activité (lecture `activity.view`, export `activity.export`)
Route::get('/journal', ActivityIndex::class)->middleware('can:activity.view')->name('activity.index');
Route::get('/journal/export', ActivityExportController::class)->middleware(['can:activity.export', 'throttle:6,1'])->name('activity.export');

// Listes en lecture seule (le traitement est la phase 8) : messages de contact, demandes d'adhésion, abonnés
Route::get('/messages', Messages::class)->middleware('can:messages.view')->name('messages.index');
Route::get('/adhesions', Applications::class)->middleware('can:applications.view')->name('applications.index');
Route::get('/abonnes', Subscribers::class)->middleware('can:newsletter.view')->name('subscribers.index');
