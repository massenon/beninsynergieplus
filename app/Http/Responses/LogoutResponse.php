<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/** Après déconnexion : retour à la connexion avec un message (TS-31). */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        return redirect()->route('login')->with('toast', ['type' => 'success', 'title' => 'Vous êtes déconnecté·e.']);
    }
}
