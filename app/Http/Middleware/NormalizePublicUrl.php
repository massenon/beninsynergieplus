<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Seo\RedirectResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Une seule adresse par contenu (SRS-SEO-19) : `/contact/`, `/Contact`, `/contact.html` sont redirigées en 301 vers
 * `/contact`, quand la route existe déjà. Les adresses introuvables passent par le même résolveur (bootstrap/app.php).
 */
class NormalizePublicUrl
{
    public function __construct(private readonly RedirectResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            $target = $this->resolver->resolve($request);
            if ($target !== null && $target['to'] !== null) {
                return redirect($target['to'], $target['status']);
            }
            if ($target !== null) {
                return response()->view('errors.410', [], 410);
            }
        }

        return $next($request);
    }
}
