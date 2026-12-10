<?php

use App\Database\RetryMySqlConnector;
use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureFormSubmission;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\ForbidSelfTwoFactorDisable;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\NormalizePublicUrl;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionPolicy;
use App\Http\Middleware\ThrottleAuthRoutes;
use App\Services\Seo\RedirectResolver;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Site public : groupe « public » SEUL (le paramètre `web:` ajouterait session et cookies)
            Route::middleware('public')->group(base_path('routes/public.php'));
            // Zone privée : session, CSRF, authentification, 2FA, politique de session, noindex
            Route::middleware('web')->group(base_path('routes/auth.php'));
            Route::middleware([
                'web', 'auth', 'admin.only', 'two-factor.enforced', 'session.policy:admin', 'noindex',
            ])->prefix(config('besyp.admin_prefix'))->name('admin.')->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Site public : AUCUNE session ni cookie pour le visiteur (décision du 2026-12-07)
        $middleware->group('public', [NormalizePublicUrl::class, SecurityHeaders::class]);
        $middleware->web(append: [SecurityHeaders::class]);

        $middleware->alias([
            'noindex' => NoIndex::class,
            'form' => EnsureFormSubmission::class,
            'admin.only' => EnsureAdministrator::class,
            'two-factor.enforced' => EnsureTwoFactor::class,
            'session.policy' => SessionPolicy::class,
            'throttle.auth' => ThrottleAuthRoutes::class,
            'two-factor.no-disable' => ForbidSelfTwoFactorDisable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Anciennes adresses (.html, WordPress) du site public : 301 par la table `redirects` ; ailleurs, 404 normale.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->isMethod('GET') || $request->is(config('besyp.admin_prefix').'*', 'api/*', 'livewire*')) {
                return null;
            }
            $target = app(RedirectResolver::class)->resolve($request);
            if ($target === null) {
                return null;
            }

            return $target['to'] === null ? response()->view('errors.410', [], 410) : redirect($target['to'], $target['status']);
        });
        // Connexions MySQL de l'hébergeur épuisées (R-05) : après les reprises du connecteur, page 503 autonome et `Retry-After`.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! RetryMySqlConnector::isTransient($e) || ! ($e instanceof PDOException || $e->getPrevious() instanceof PDOException)) {
                return null;
            }
            report($e);
            $headers = ['Retry-After' => '15', 'Cache-Control' => 'no-store'];

            return $request->expectsJson()
                ? response()->json(['message' => 'Service momentanément saturé, réessayez dans quelques secondes.'], 503, $headers)
                : response()->view('errors.busy', [], 503, $headers);
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
