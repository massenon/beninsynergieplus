<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonationCertificateController;
use App\Http\Controllers\Admin\DonationExportController;
use App\Http\Controllers\Admin\MediaAltExportController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PingController;
use App\Http\Controllers\Admin\TwoFactorSetupController;
use App\Livewire\Admin\Account\Profile;
use App\Livewire\Admin\Account\Sessions;
use App\Livewire\Admin\Donations\Index as DonationsIndex;
use App\Livewire\Admin\Media\AltReview as MediaAltReview;
use App\Livewire\Admin\Notifications\Index as NotificationsIndex;
use App\Livewire\Admin\Roles\Index as RolesIndex;
use App\Livewire\Admin\Seo\Index as SeoIndex;
use App\Livewire\Admin\Settings\Forms as SettingsForms;
use App\Livewire\Admin\Settings\OfficialFigures as SettingsOfficialFigures;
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
