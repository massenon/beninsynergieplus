<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $description = "Crée un compte d'administration (mot de passe saisi ou généré, jamais stocké en clair)";

    protected $signature = 'besyp:create-admin
        {--name= : Nom complet}
        {--email= : Adresse e-mail}
        {--role=super-admin : Rôle (super-admin, admin, editor, member-manager, viewer)}
        {--generate : Générer un mot de passe aléatoire affiché une seule fois (sinon saisie interactive)}';

    public function handle(): int
    {
        $role = (string) $this->option('role');
        if (! in_array($role, config('besyp.admin_roles'), true) || ! Role::where('name', $role)->exists()) {
            $this->components->error("Rôle inconnu : « {$role} ». Lancez d'abord : php artisan db:seed --class=RolesAndPermissionsSeeder");

            return self::FAILURE;
        }

        $name = $this->option('name') ?: text('Nom complet', required: true);
        $email = Str::lower((string) ($this->option('email') ?: text('Adresse e-mail', required: true)));

        $v = Validator::make(['name' => $name, 'email' => $email], [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->components->error($e);
            }

            return self::FAILURE;
        }

        $generated = (bool) $this->option('generate');
        $plain = $generated
            ? Str::password(24, symbols: false)
            : password('Mot de passe (12 caractères minimum, majuscules, minuscules, chiffres)', required: true);

        $pv = Validator::make(['password' => $plain], ['password' => [Password::min(12)->mixedCase()->numbers()]]);
        if ($pv->fails()) {
            $this->components->error($pv->errors()->first());

            return self::FAILURE;
        }

        $user = User::create(['name' => $name, 'email' => $email, 'password' => $plain]);
        $user->forceFill(['email_verified_at' => now(), 'password_changed_at' => now()])->save();
        $user->assignRole($role);

        activity('security')->performedOn($user)->event('admin_created')->log('Compte d\'administration créé en ligne de commande');

        $this->components->info("Compte « {$role} » créé : {$email}");
        if ($generated) {
            $this->components->warn('Mot de passe généré (affiché UNE SEULE FOIS, non récupérable) : '.$plain);
        }
        $this->line('La double authentification devra être configurée à la première connexion.');

        return self::SUCCESS;
    }
}
