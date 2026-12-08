<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Politique de session par type de compte (décision du client, 2026-12-07) :
 *  - admin  : verrouillage après 15 min d'inactivité, expiration à 30 min ;
 *  - member : verrouillage après 15 min, expiration à 60 min.
 * Verrouillage = le mot de passe est redemandé, la session reste ouverte.
 * Expiration = déconnexion complète. Durées dans config/besyp.php.
 */
class SessionPolicy
{
    public function handle(Request $request, Closure $next, string $kind = 'admin'): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $policy = config("besyp.session.$kind");
        $now = now()->getTimestamp();
        $last = (int) $request->session()->get('last_activity_at', $now);
        $idle = $now - $last;

        if ($idle >= $policy['expire_after'] * 60) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Votre session a expiré par inactivité. Reconnectez-vous.');
        }

        if ($idle >= $policy['lock_after'] * 60 && ! $request->session()->get('locked')) {
            $request->session()->put('locked', true);
        }

        $locked = (bool) $request->session()->get('locked');

        if ($locked && ! $request->routeIs('screen.unlock', 'screen.unlock.store', 'logout')) {
            // Les requêtes Livewire / AJAX reçoivent 423 pour afficher l'écran de verrouillage.
            return $request->expectsJson() || $request->header('X-Livewire')
                ? response()->json(['message' => 'Session verrouillée.'], 423)
                : redirect()->guest(route('screen.unlock'));
        }

        // Une page de verrouillage ou une interrogation automatique (en-tête X-Poll) ne compte pas comme une activité (TS-41).
        if (! $locked && ! $request->hasHeader('X-Poll')) {
            $request->session()->put('last_activity_at', $now);
        }

        return $next($request);
    }
}
