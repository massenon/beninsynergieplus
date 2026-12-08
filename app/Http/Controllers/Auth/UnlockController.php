<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;

/**
 * Verrouillage d'écran : la session reste ouverte mais le mot de passe est redemandé.
 * Après restauration par le cookie « se souvenir de moi », un code 2FA est aussi exigé.
 */
class UnlockController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if (! $request->session()->get('locked')) {
            return redirect()->intended(route('admin.dashboard'));
        }

        return view('auth.unlock', ['needs2fa' => (bool) $request->session()->get('needs_2fa_unlock')]);
    }

    public function store(Request $request, TwoFactorAuthenticationProvider $twoFactor): RedirectResponse
    {
        $user = $request->user();
        $kind = $user->isAdministrator() ? 'admin' : 'member';
        $idle = now()->getTimestamp() - (int) $request->session()->get('last_activity_at', now()->getTimestamp());

        // Expiration atteinte pendant le verrouillage : déconnexion complète
        if ($idle >= config("besyp.session.$kind.expire_after") * 60) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Votre session a expiré par inactivité. Reconnectez-vous.');
        }

        $request->validate(['password' => ['required', 'string']]);

        if (! Hash::check($request->input('password'), $user->password)) {
            activity('security')->causedBy($user)->event('unlock_failed')->log('Échec de déverrouillage');
            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }

        if ($request->session()->get('needs_2fa_unlock') && $user->hasTwoFactorEnabled()) {
            $code = (string) $request->input('code');
            $recovery = (string) $request->input('recovery_code');
            $ok = false;
            if ($code !== '') {
                $ok = $twoFactor->verify(decrypt($user->two_factor_secret), $code);
            } elseif ($recovery !== '') {
                $ok = collect($user->recoveryCodes())->contains(fn ($c) => hash_equals($c, $recovery));
                if ($ok) {
                    $user->replaceRecoveryCode($recovery);
                }
            }
            if (! $ok) {
                throw ValidationException::withMessages(['code' => 'Code de vérification invalide.']);
            }
        }

        // SL-20 : régénération de l'identifiant de session au déverrouillage
        $request->session()->regenerate();
        $request->session()->forget(['locked', 'needs_2fa_unlock']);
        $request->session()->put('last_activity_at', now()->getTimestamp());
        $request->session()->put('auth.password_confirmed_at', now()->getTimestamp());

        activity('security')->causedBy($user)->event('unlock')->log('Session déverrouillée');

        return redirect()->intended(route('admin.dashboard'));
    }
}
