<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte au titulaire : connexion depuis un appareil jamais vu (SL-60). Pas de lieu précis, pas d'IP complète. */
class NewLoginNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $deviceLabel, public string $ipMasked, public string $when) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Nouvelle connexion à votre compte BESYP')
            ->greeting('Bonjour,')
            ->line("Votre compte d'administration vient d'être utilisé depuis un appareil que nous ne connaissions pas.")
            ->line("Appareil : {$this->deviceLabel}")
            ->line("Adresse IP (partielle) : {$this->ipMasked}")
            ->line("Date : {$this->when}")
            ->line("Si c'était vous, aucune action n'est nécessaire.")
            ->line("Si ce n'était pas vous, changez immédiatement votre mot de passe : toutes vos autres sessions seront alors fermées.")
            ->action('Changer mon mot de passe', route('password.request'))
            ->salutation('L\'équipe BESYP');
    }
}
