<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Réserve l'administration aux comptes actifs ayant un rôle d'administration (le rôle « membre » est exclu). */
class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active && $user->isAdministrator(), 403);

        return $next($request);
    }
}
