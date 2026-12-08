<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

/** Refuse un mot de passe déjà utilisé parmi les N derniers (SECURITE_LOGIN SL-11, THREESTEP TS-53). */
class NotInPasswordHistory implements ValidationRule
{
    public function __construct(private readonly ?User $user) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->user || ! is_string($value) || $value === '') {
            return;
        }

        $count = (int) config('besyp.security.password_history');
        $hashes = $this->user->passwordHistories()->latest('id')->limit($count)->pluck('password');

        foreach ($hashes as $hash) {
            if (Hash::check($value, $hash)) {
                $fail("Ce mot de passe a déjà été utilisé récemment. Choisissez-en un qui ne figure pas parmi vos {$count} derniers.");

                return;
            }
        }
    }
}
