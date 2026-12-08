<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Http\Responses\NeutralPasswordResetResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(TwoFactorLoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
        // Réinitialisation : réponse identique que le compte existe ou non (pas d'énumération, SL-04)
        $this->app->singleton(FailedPasswordResetLinkRequestResponse::class, NeutralPasswordResetResponse::class);
    }

    public function boot(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::verifyEmailView(fn () => view('auth.verify-email'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));

        // Réponses neutres : même message que le compte existe, soit inactif, soit absent.
        Fortify::authenticateUsing(function (Request $request) {
            $user = User::query()->where('email', Str::lower((string) $request->input('email')))->first();

            // Hachage factice si le compte n'existe pas : temps de réponse comparable
            if (! $user) {
                Hash::check((string) $request->input('password'), self::dummyHash());

                return null;
            }

            if (Hash::check((string) $request->input('password'), $user->password) && $user->is_active) {
                if (Hash::needsRehash($user->password)) {
                    // saveQuietly : un simple rehachage ne compte pas comme un nouveau mot de passe (historique)
                    $user->forceFill(['password' => $request->input('password')])->saveQuietly();
                }

                return $user;
            }

            return null;
        });

        // Limitation : 5 tentatives / minute puis 20 / 15 min (SECURITE_LOGIN §3)
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('email')).'|'.$request->ip();

            return [
                Limit::perMinute(5)->by('login-m:'.$key),
                Limit::perMinutes(15, 20)->by('login-q:'.$key),
            ];
        });

        RateLimiter::for('two-factor', fn (Request $request) => Limit::perMinute(5)->by($request->session()->get('login.id', $request->ip())));
    }

    /** Hachage valide factice (calculé une fois) pour égaliser le temps de réponse d'un compte inconnu. */
    private static function dummyHash(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(Str::random(32));
    }
}
