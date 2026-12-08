<?php

namespace App\Notifications\Security;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Alerte aux super-administrateurs : 10 échecs de connexion en 10 minutes (SL-60). Aucune adresse n'est citée. */
class RepeatedLoginFailuresNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $failures) {}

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
            'title' => 'Échecs de connexion répétés',
            'body' => "{$this->failures} échecs de connexion en moins de 10 minutes sur un même compte. Consultez le journal de sécurité.",
            'url' => route('admin.notifications.index'),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Sécurité BESYP : échecs de connexion répétés')
            ->greeting('Bonjour,')
            ->line("{$this->failures} échecs de connexion ont été enregistrés en moins de 10 minutes sur un même compte d'administration.")
            ->line('Les limiteurs de débit protègent le compte ; vérifiez toutefois qu\'il ne s\'agit pas d\'une attaque ciblée.')
            ->action('Ouvrir l\'administration', route('admin.dashboard'))
            ->salutation('L\'équipe BESYP');
    }
}
