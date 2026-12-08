<?php

use App\Http\Middleware\EnsureAdministrator;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\ForbidSelfTwoFactorDisable;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SessionPolicy;
use App\Http\Middleware\ThrottleAuthRoutes;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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
        $middleware->group('public', [SecurityHeaders::class]);
        $middleware->web(append: [SecurityHeaders::class]);

        $middleware->alias([
            'noindex' => NoIndex::class,
            'admin.only' => EnsureAdministrator::class,
            'two-factor.enforced' => EnsureTwoFactor::class,
            'session.policy' => SessionPolicy::class,
            'throttle.auth' => ThrottleAuthRoutes::class,
            'two-factor.no-disable' => ForbidSelfTwoFactorDisable::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
