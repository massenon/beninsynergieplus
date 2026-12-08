<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;

/** Redirection après connexion selon le rôle : administration ou (plus tard) espace membre. */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        $user = $request->user();
        $default = $user?->isAdministrator() ? route('admin.dashboard') : url('/');

        // Redirection « intended » : uniquement un chemin interne (SL-45), jamais d'URL externe
        return redirect()->intended($default)->with('toast', ['type' => 'success', 'title' => 'Connexion réussie.']);
    }
}
