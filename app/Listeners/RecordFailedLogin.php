<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\Security\RepeatedLoginFailuresNotification;
use App\Support\Hash;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Cache;

/**
 * Journal de sécurité : l'e-mail saisi n'est conservé que sous forme d'empreinte.
 * Au seuil (10 échecs en 10 minutes sur une même adresse), les super-administrateurs sont alertés (SL-60).
 */
class RecordFailedLogin
{
    public function handle(Failed $event): void
    {
        $email = (string) ($event->credentials['email'] ?? '');
        $emailHash = $email !== '' ? Hash::email($email) : null;

        activity('security')->event('login_failed')
            ->withProperties(['email_hash' => $emailHash, 'ip_hash' => Hash::ip(request()->ip())])
            ->log('Échec de connexion');

        if ($emailHash === null) {
            return;
        }

        $threshold = (int) config('besyp.security.failed_login_alert_threshold');
        $key = 'login-failures:'.$emailHash;
        Cache::add($key, 0, now()->addMinutes(10));
        $count = Cache::increment($key);

        if ($count === $threshold) {
            User::role('super-admin')->where('is_active', true)->get()
                ->each(fn (User $admin) => $admin->notify(new RepeatedLoginFailuresNotification($threshold)));
        }
    }
}
