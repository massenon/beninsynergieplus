<?php

declare(strict_types=1);

namespace App\Services\Forms;

use App\Models\User;
use App\Notifications\Forms\AdminInboxNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Prévient l'équipe d'un nouvel envoi (plan 6.4) : cloche d'administration pour les comptes qui ont la permission,
 * e-mail à `BESYP_ADMIN_NOTIFY_EMAIL` si renseigné. Jamais de contenu saisi. Un échec d'envoi n'annule jamais l'enregistrement.
 */
final class AdminNotifier
{
    public function notify(string $permission, string $title, string $body, string $url): void
    {
        try {
            $users = User::permission($permission)->where('is_active', true)->get();
            if ($users->isNotEmpty()) {
                Notification::send($users, new AdminInboxNotification($title, $body, $url));
            }
            $address = config('besyp.admin_notify_email');
            if (filled($address)) {
                Notification::route('mail', $address)->notify(new AdminInboxNotification($title, $body, $url, ['mail']));
            }
        } catch (Throwable $e) {
            Log::warning('Notification interne non envoyée', ['exception' => $e::class]);
        }
    }

    /** Envoi à une personne (accusé, confirmation) : l'échec est journalisé SANS donnée personnelle et ne remonte pas. */
    public function mail(string $email, object $notification): void
    {
        try {
            Notification::route('mail', $email)->notify($notification);
        } catch (Throwable $e) {
            Log::warning('E-mail de formulaire non envoyé', ['notification' => $notification::class, 'exception' => $e::class]);
        }
    }
}
