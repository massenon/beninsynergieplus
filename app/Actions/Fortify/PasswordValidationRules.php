<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Rules\NotDerivedFromIdentity;
use App\Rules\NotInPasswordHistory;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Politique de mot de passe (SECURITE_LOGIN SL-11) : 12 caractères, casse mixte, chiffre,
     * non compromis (hors tests), ne contient ni l'e-mail ni le nom, différent des 5 derniers.
     *
     * @return array<int, mixed>
     */
    protected function passwordRules(?User $user = null, ?string $email = null, ?string $name = null): array
    {
        return [
            'required', 'string', Password::default(), 'confirmed',
            new NotDerivedFromIdentity($email ?? $user?->email, $name ?? $user?->name),
            new NotInPasswordHistory($user),
        ];
    }
}
