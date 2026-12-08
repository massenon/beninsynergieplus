<?php

namespace App\Console\Commands;

use App\Actions\Security\ResetTwoFactor as ResetTwoFactorAction;
use App\Models\User;
use Illuminate\Console\Command;

class ResetTwoFactor extends Command
{
    protected $description = "Réinitialise la 2FA d'un compte (secours si tous les administrateurs sont verrouillés)";

    protected $signature = 'besyp:reset-2fa {email : Adresse e-mail du compte}';

    public function handle(): int
    {
        $user = User::where('email', mb_strtolower($this->argument('email')))->first();
        if (! $user) {
            $this->components->error('Compte introuvable.');

            return self::FAILURE;
        }
        app(ResetTwoFactorAction::class)->handle($user);
        $this->components->info('2FA réinitialisée : le compte devra la reconfigurer à la prochaine connexion.');

        return self::SUCCESS;
    }
}
