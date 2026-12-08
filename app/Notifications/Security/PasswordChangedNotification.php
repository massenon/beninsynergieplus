<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte au titulaire : le mot de passe a été modifié (SL-60, TS-54). */
class PasswordChangedNotification extends Notification implements ShouldQueue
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
            ->subject('Votre mot de passe BESYP a été modifié')
            ->greeting('Bonjour,')
            ->line("Le mot de passe de votre compte d'administration vient d'être modifié. Vos autres sessions ont été fermées.")
            ->line("Si ce n'était pas vous, demandez tout de suite un nouveau mot de passe et prévenez un super-administrateur.")
            ->action('Ce n\'était pas moi', route('password.request'))
            ->salutation('L\'équipe BESYP');
    }
}
