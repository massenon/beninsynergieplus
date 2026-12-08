<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Invitation à créer un compte d'administration : lien signé, usage unique (TS-55). Envoyée à une adresse, pas à un utilisateur. */
class AccountInvitationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $link, public string $roleLabel, public int $hours) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation à rejoindre l\'administration BESYP')
            ->greeting('Bonjour,')
            ->line("Vous êtes invité·e à créer un compte sur l'administration de BESYP avec le rôle « {$this->roleLabel} ».")
            ->line("Ce lien est personnel, ne sert qu'une fois et expire dans {$this->hours} heures.")
            ->action('Créer mon compte', $this->link)
            ->line('Vous devrez ensuite configurer la double authentification (obligatoire).')
            ->line('Si vous ne vous y attendiez pas, ignorez simplement ce message.')
            ->salutation('L\'équipe BESYP');
    }
}
