<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Accusé de réception d'une demande d'adhésion. */
class MembershipReceivedNotification extends Notification implements ShouldQueue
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
            ->subject('BESYP : votre demande d’adhésion est enregistrée')
            ->greeting('Bonjour,')
            ->line("Merci de votre intérêt pour BESYP. Votre demande est enregistrée sous la référence **{$this->reference}**.")
            ->line("L’équipe l’examine et vous répond en principe sous {$this->replyDays} jours.")
            ->line('Vous pouvez demander la suppression de vos informations à tout moment en écrivant à contact@beninsynergieplus.org.')
            ->salutation('L’équipe BESYP');
    }
}
