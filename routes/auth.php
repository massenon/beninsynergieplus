<?php

use App\Http\Controllers\Auth\UnlockController;
use App\Http\Controllers\Public\MemberActivationController;
use App\Livewire\Auth\ActivateAccount;
use Illuminate\Support\Facades\Route;

/*
| Écrans d'authentification complémentaires (les routes Fortify sont déclarées par le paquet,
| avec les chemins français de config/fortify.php). Verrouillage d'écran : mot de passe redemandé.
*/
Route::middleware(['auth', 'noindex'])->group(function () {
    Route::get('/verrouille', [UnlockController::class, 'show'])->name('screen.unlock');
    Route::post('/verrouille', [UnlockController::class, 'store'])->middleware('throttle:5,1')->name('screen.unlock.store');
});

// Activation d'un compte invité : lien signé et à durée limitée ; le jeton est revérifié à chaque action du composant.
Route::get('/invitation/{invitation}', ActivateAccount::class)
    ->middleware(['guest', 'noindex', 'signed', 'throttle:invitation'])
    ->name('invitation.show');

// Activation d'un compte membre créé par l'assistant d'adhésion : lien signé (48 h) lié à l'empreinte du mot de passe, donc à usage unique.
Route::middleware(['web', 'guest', 'noindex', 'signed', 'throttle:invitation'])->group(function () {
    Route::get('/espace-membre/activation/{user}', [MemberActivationController::class, 'show'])->name('member.activation');
    Route::post('/espace-membre/activation/{user}', [MemberActivationController::class, 'store'])->name('member.activation.store');
});
