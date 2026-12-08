<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 2FA obligatoire pour l'administration : un administrateur sans 2FA confirmée
 * n'accède qu'à l'écran de configuration et à la déconnexion (SRS §9.2).
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasTwoFactorEnabled() && ! $request->routeIs('admin.two-factor.*', 'two-factor.*', 'logout', 'password.confirm', 'password.confirm.store', 'password.confirmation')) {
            return redirect()->route('admin.two-factor.setup');
        }

        return $next($request);
    }
}
