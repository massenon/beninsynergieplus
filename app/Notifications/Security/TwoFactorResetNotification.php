<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte au titulaire : sa double authentification a été réinitialisée (TS-24, SL-60). */
class TwoFactorResetNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Votre double authentification BESYP a été réinitialisée')
            ->greeting('Bonjour,')
            ->line('Un super-administrateur a réinitialisé la double authentification de votre compte. Vos sessions ont été fermées.')
            ->line('À votre prochaine connexion, vous devrez configurer à nouveau votre application d\'authentification.')
            ->line('Si vous n\'avez pas demandé cette opération, prévenez immédiatement un super-administrateur.')
            ->action('Me connecter', route('login'))
            ->salutation('L\'équipe BESYP');
    }
}
