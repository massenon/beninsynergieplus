<?php

namespace App\Actions\Security;

use App\Models\User;
use App\Notifications\Security\TwoFactorResetNotification;
use Illuminate\Support\Facades\DB;

/** Réinitialise la 2FA d'un compte (perte d'appareil, TS-24) : sessions fermées, titulaire prévenu, journal. */
class ResetTwoFactor
{
    public function handle(User $target, ?User $by = null): void
    {
        $target->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        DB::table(config('session.table', 'sessions'))->where('user_id', $target->getKey())->delete();

        activity('security')->causedBy($by)->performedOn($target)->event('two_factor_reset')
            ->log($by ? 'Double authentification réinitialisée par un super-administrateur' : 'Double authentification réinitialisée');

        $target->notify(new TwoFactorResetNotification);
    }
}
