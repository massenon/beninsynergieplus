<?php

namespace App\Actions\Security;

use App\Models\User;
use App\Notifications\Security\PasswordChangedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Changement ou réinitialisation de mot de passe : met à jour l'empreinte (l'historique est tenu par le modèle),
 * invalide le cookie « se souvenir de moi » et les autres sessions (SL-21), prévient le titulaire (SL-60), journalise.
 */
class ChangePassword
{
    public function handle(User $user, string $newPassword, ?string $keepSessionId = null, string $event = 'password_changed'): void
    {
        $user->forceFill([
            'password' => Hash::make($newPassword),
            'password_changed_at' => now(),
            'remember_token' => Str::random(60),
        ])->save();

        $sessions = DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey());
        if ($keepSessionId) {
            $sessions->where('id', '!=', $keepSessionId);
        }
        $sessions->delete();

        activity('security')->causedBy($user)->performedOn($user)->event($event)->log('Mot de passe modifié');
        $user->notify(new PasswordChangedNotification);
    }
}
