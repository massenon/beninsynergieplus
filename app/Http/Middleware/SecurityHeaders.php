<?php

namespace App\Http\Middleware;

use App\Support\Analytics;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * En-têtes de sécurité sur toutes les réponses (SRS §9.4, SECURITE_LOGIN §5).
 * Le nonce CSP est partagé avec Vite et Livewire via Vite::useCspNonce().
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $headers = $response->headers;
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', $this->isSensitive($request) ? 'no-referrer' : 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Content-Security-Policy', $this->csp($nonce));

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    private function csp(string $nonce): string
    {
        // Mesure d'audience éventuelle : l'origine du script n'est autorisée que si un outil est configuré (App\Support\Analytics).
        $origin = Analytics::origin();
        $analytics = $origin !== '' ? ' '.$origin : '';

        return implode('; ', [
            "default-src 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            "style-src 'self' 'nonce-{$nonce}'",
            "script-src 'self' 'nonce-{$nonce}'{$analytics}",
            "connect-src 'self'{$analytics}",
            "form-action 'self'",
            "base-uri 'self'",
            "frame-ancestors 'none'",
            "object-src 'none'",
        ]);
    }

    private function isSensitive(Request $request): bool
    {
        return $request->is(config('besyp.admin_prefix').'/mot-de-passe/*', 'mot-de-passe/*');
    }
}
