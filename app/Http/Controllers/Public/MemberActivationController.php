<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\NotDerivedFromIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Activation d'un compte membre créé par l'assistant d'adhésion (D-05, D-19) : lien SIGNÉ (48 h) lié à l'empreinte du mot de passe
 * actuel, donc à usage unique. Vérifie l'e-mail et fixe le mot de passe. Aucune connexion automatique.
 * Cette route est dans le groupe `web` (session + CSRF) : elle appartient déjà à la zone des comptes, pas au site public sans session.
 */
class MemberActivationController extends Controller
{
    public function show(Request $request, User $user): View
    {
        $this->authorizeActivation($request, $user);

        return view('auth.member-activation', ['account' => $user]);
    }

    public function store(Request $request, User $user): RedirectResponse
    {
        $this->authorizeActivation($request, $user);

        $data = Validator::make($request->only(['password', 'password_confirmation']), [
            'password' => ['required', 'string', Password::default(), 'confirmed', new NotDerivedFromIdentity($user->email, $user->name)],
        ], [
            'password.required' => 'Choisissez un mot de passe.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ])->validate();

        $user->forceFill(['password' => $data['password'], 'email_verified_at' => now(), 'password_changed_at' => now()])->save();

        return redirect()->route('login')->with('toast', ['type' => 'success', 'title' => 'Compte activé', 'message' => 'Votre e-mail est vérifié. Vous pouvez vous connecter.']);
    }

    private function authorizeActivation(Request $request, User $user): void
    {
        $fresh = $user->email_verified_at === null && $user->is_active && $user->hasRole((string) config('besyp.member_role'))
            && hash_equals(substr(sha1((string) $user->password), 0, 12), (string) $request->query('h'));
        abort_unless($fresh, 410);
    }
}
