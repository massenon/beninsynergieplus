<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * La double authentification est obligatoire : un compte ne peut pas la désactiver lui-même (TS-23).
 * Seul un super-administrateur la réinitialise (page Utilisateurs) ou la commande besyp:reset-2fa.
 */
class ForbidSelfTwoFactorDisable
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->routeIs('two-factor.disable'), 403, 'La double authentification est obligatoire.');

        return $next($request);
    }
}
