<?php

use App\Http\Controllers\Auth\UnlockController;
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
