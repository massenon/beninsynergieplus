<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notification interne d'un envoi de formulaire (plan 6.4) : AUCUN contenu saisi, aucune donnée personnelle.
 * Elle donne seulement le type, la référence, un montant éventuel et le lien vers l'administration.
 */
class AdminInboxNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<string>  $channels */
    public function __construct(public string $title, public string $body, public string $url, public array $channels = ['database']) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return $this->channels;
    }

    /** @return array<string, string> */
    public function toDatabase(object $notifiable): array
    {
        return ['type' => 'form', 'title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BESYP : '.$this->title)
            ->greeting('Bonjour,')
            ->line($this->body)
            ->line('Pour des raisons de confidentialité, ce message ne contient aucune donnée personnelle : ouvrez l’administration pour consulter la fiche.')
            ->action('Ouvrir dans l’administration', $this->url)
            ->salutation('Le site BESYP');
    }
}
