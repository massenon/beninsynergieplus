<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limiteurs des routes Fortify qui n'en ont pas : demande de réinitialisation de mot de passe
 * (3 par heure et par e-mail, 5 par heure et par IP, SECURITE_LOGIN §3).
 */
class ThrottleAuthRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('password.email') && $request->isMethod('post')) {
            $email = 'pwreset-e:'.Str::lower((string) $request->input('email'));
            $ip = 'pwreset-ip:'.$request->ip();

            foreach ([[$email, 3], [$ip, 5]] as [$key, $max]) {
                if (RateLimiter::tooManyAttempts($key, $max)) {
                    abort(429, 'Trop de tentatives.', ['Retry-After' => RateLimiter::availableIn($key)]);
                }
                RateLimiter::hit($key, 3600);
            }
        }

        return $next($request);
    }
}
