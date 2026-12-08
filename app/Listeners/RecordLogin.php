<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\Security\NewLoginNotification;
use App\Support\Device;
use App\Support\Hash;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Auth;

/**
 * Enregistre la connexion (sans IP en clair), signale une connexion depuis un nouvel appareil (SL-60)
 * et verrouille une session restaurée par le cookie « se souvenir de moi » (ADR-08).
 */
class RecordLogin
{
    public function handle(Login $event): void
    {
        /** @var User $user */
        $user = $event->user;
        $request = request();
        // $event->guard est le NOM de la garde (chaîne), pas l'objet
        $viaRemember = Auth::guard($event->guard)->viaRemember();

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip_hash' => Hash::ip($request->ip()),
        ])->saveQuietly();

        // Restauration par cookie : la session démarre verrouillée ; le déverrouillage exige mot de passe + code 2FA.
        if ($viaRemember && $request->hasSession()) {
            $request->session()->put(['locked' => true, 'needs_2fa_unlock' => true]);
        } elseif ($request->hasSession()) {
            $request->session()->put('last_activity_at', now()->getTimestamp());
            $request->session()->forget(['locked', 'needs_2fa_unlock']);
        }

        $this->trackDevice($user, $request->userAgent(), (string) $request->ip());

        activity('security')->causedBy($user)->event('login')
            ->withProperties(['via_remember' => $viaRemember, 'ip_hash' => Hash::ip($request->ip())])
            ->log('Connexion');
    }

    /** Mémorise l'appareil ; prévient le titulaire seulement si le compte avait déjà au moins un autre appareil connu. */
    private function trackDevice(User $user, ?string $userAgent, string $ip): void
    {
        $fingerprint = Device::fingerprint($user->getKey(), $userAgent);
        $device = $user->knownDevices()->where('fingerprint', $fingerprint)->first();

        if ($device) {
            $device->forceFill(['last_seen_at' => now()])->save();

            return;
        }

        $user->knownDevices()->create([
            'fingerprint' => $fingerprint,
            'label' => Device::label($userAgent),
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        if ($user->knownDevices()->count() > 1) {
            $user->notify(new NewLoginNotification(
                Device::label($userAgent),
                Device::maskIp($ip),
                now()->timezone(config('app.timezone'))->translatedFormat('d/m/Y à H\hi'),
            ));
        }
    }
}
