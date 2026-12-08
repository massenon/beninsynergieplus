<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Comptes de démonstration : UNIQUEMENT en APP_ENV=local. Mots de passe aléatoires, affichés une seule fois
 * dans la console, jamais stockés ni écrits dans un fichier. Domaine réservé @example.invalid.
 */
class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('DemoUsersSeeder ignoré : APP_ENV n\'est pas « local ».');

            return;
        }

        $rows = [];
        foreach ([
            'super-admin' => 'Démo Super-admin', 'admin' => 'Démo Administrateur', 'editor' => 'Démo Éditeur',
            'member-manager' => 'Démo Gestionnaire', 'viewer' => 'Démo Lecteur', 'membre' => 'Démo Membre',
        ] as $role => $name) {
            $email = "demo.{$role}@example.invalid";
            if (User::withTrashed()->where('email', $email)->exists()) {
                $rows[] = [$role, $email, '(déjà créé : mot de passe non réaffichable)'];

                continue;
            }
            $password = Str::password(20, symbols: false);
            $user = User::create(['name' => $name, 'email' => $email, 'password' => $password]);
            $user->forceFill(['email_verified_at' => now(), 'password_changed_at' => now()])->save();
            $user->assignRole($role);
            $rows[] = [$role, $email, $password];
        }

        $this->command?->warn('Comptes de démonstration (mots de passe affichés UNE SEULE FOIS, 2FA à configurer à la première connexion) :');
        $this->command?->table(['Rôle', 'E-mail', 'Mot de passe'], $rows);
    }
}
