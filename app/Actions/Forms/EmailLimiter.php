<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Support\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Plafond par adresse e-mail et par jour (TP-FORM-08), sur l'empreinte de l'adresse : l'adresse n'est jamais stockée dans le cache. */
final class EmailLimiter
{
    /** Enregistre une tentative ; faux si le plafond du jour est atteint. */
    public static function hit(string $form, string $email): bool
    {
        $key = 'form-email:'.$form.':'.Hash::email($email);
        if (RateLimiter::tooManyAttempts($key, (int) config('besyp.forms.limits.email_per_day'))) {
            return false;
        }
        RateLimiter::hit($key, 86400);

        return true;
    }
}
