<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Création d'un compte membre : lien signé à usage unique qui vérifie l'e-mail et permet de choisir le mot de passe. */
class MemberActivationNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $link, public int $hours) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BESYP : activez votre compte membre')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé la création d’un compte membre sur le site de BESYP.')
            ->line('Ce lien vérifie votre adresse e-mail et vous permet de choisir votre mot de passe.')
            ->action('Activer mon compte', $this->link)
            ->line("Il est personnel, ne sert qu’une fois et expire dans {$this->hours} heures.")
            ->line('Vous ne l’avez pas demandé ? Ignorez ce message : aucun compte ne sera utilisable.')
            ->salutation('L’équipe BESYP');
    }
}
