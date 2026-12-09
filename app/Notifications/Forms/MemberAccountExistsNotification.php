<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Envoyé à la place de l'activation si l'adresse a déjà un compte : la réponse affichée à la personne reste identique (pas d'énumération). */
class MemberAccountExistsNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $loginUrl, public string $resetUrl) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BESYP : vous avez déjà un compte')
            ->greeting('Bonjour,')
            ->line('Une demande de création de compte a été faite avec cette adresse, qui possède déjà un compte.')
            ->action('Me connecter', $this->loginUrl)
            ->line("Mot de passe oublié ? [Réinitialisez-le]({$this->resetUrl}).")
            ->salutation('L’équipe BESYP');
    }
}
