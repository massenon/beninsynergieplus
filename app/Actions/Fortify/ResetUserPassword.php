<?php

namespace App\Actions\Fortify;

use App\Actions\Security\ChangePassword;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Réinitialise le mot de passe oublié. Le jeton (haché, usage unique, 60 min) est consommé par le
     * « broker » de Laravel ; ChangePassword invalide aussi toutes les sessions et le cookie « se souvenir de moi ».
     * La 2FA reste exigée à la connexion suivante (TS-54).
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules($user),
        ])->validate();

        app(ChangePassword::class)->handle($user, $input['password'], event: 'password_reset');
    }
}
