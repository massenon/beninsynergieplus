<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Notification de sécurité aux super-administrateurs : un rôle a été attribué ou changé (RP-09). Obligatoire, non désactivable. */
class RoleChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $targetLabel, public string $from, public string $to, public string $byLabel) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'security',
            'title' => 'Changement de rôle',
            'body' => "{$this->byLabel} a changé le rôle de {$this->targetLabel} : {$this->from} → {$this->to}.",
            'url' => route('admin.users.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sécurité BESYP : un rôle a été modifié')
            ->greeting('Bonjour,')
            ->line("{$this->byLabel} a changé le rôle de {$this->targetLabel} : {$this->from} → {$this->to}.")
            ->action('Voir les utilisateurs', route('admin.users.index'))
            ->salutation('L\'équipe BESYP');
    }
}
