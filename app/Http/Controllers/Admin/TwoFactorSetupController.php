<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class TwoFactorSetupController extends Controller
{
    /**
     * Écran « Configurer la double authentification ». Les actions (activer, confirmer, régénérer, désactiver)
     * sont les routes Fortify (POST/DELETE, mot de passe confirmé) ; cette page ne fait que les présenter.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        return view('admin.two-factor-setup', [
            'user' => $user,
            'pending' => $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null,
            'enabled' => $user->hasTwoFactorEnabled(),
            'qrSvg' => $user->two_factor_secret && ! $user->two_factor_confirmed_at ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $user->two_factor_secret && ! $user->two_factor_confirmed_at ? decrypt($user->two_factor_secret) : null,
            // Codes de récupération affichés seulement juste après activation / régénération
            'recoveryCodes' => $request->session()->get('status') === 'two-factor-authentication-confirmed' || $request->session()->get('status') === 'recovery-codes-generated'
                ? $user->recoveryCodes() : [],
        ]);
    }
}
