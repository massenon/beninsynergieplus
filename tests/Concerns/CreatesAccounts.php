<?php

namespace Tests\Concerns;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

trait CreatesAccounts
{
    public const PASSWORD = 'Zx9!kQ7mPw2Lr';

    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function account(string $role = 'admin', bool $twoFactor = true, string $name = 'Test Utilisateur', ?string $email = null): User
    {
        $u = User::create(['name' => $name, 'email' => $email ?? $role.'-'.uniqid().'@example.invalid', 'password' => self::PASSWORD]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($twoFactor) {
            $u->forceFill(['two_factor_secret' => encrypt('SECRET'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        }

        return $u;
    }

    /** Session « mot de passe confirmé il y a un instant » pour les actions sensibles. */
    protected function confirmed(): void
    {
        session(['auth.password_confirmed_at' => time()]);
    }
}
