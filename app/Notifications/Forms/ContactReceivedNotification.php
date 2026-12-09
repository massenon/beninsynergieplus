<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Accusé de réception d'un message de contact (option `forms.contact_ack`). */
class ContactReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $reference, public int $replyDays) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BESYP : nous avons bien reçu votre message')
            ->greeting('Bonjour,')
            ->line("Votre message est bien arrivé. Sa référence est **{$this->reference}**.")
            ->line("Nous vous répondons en principe sous {$this->replyDays} jours.")
            ->line('Ce site n’est pas un service d’urgence. En cas de danger immédiat, contactez les secours de votre pays ; pour une alerte de violence basée sur le genre, utilisez l’alerte GANXÔ.')
            ->salutation('L’équipe BESYP');
    }
}
