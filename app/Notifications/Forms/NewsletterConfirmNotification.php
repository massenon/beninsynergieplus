<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Confirmation de la lettre d'information (double opt-in) : lien signé valable 48 h, à usage unique ; lien de désinscription. */
class NewsletterConfirmNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $confirmUrl, public string $unsubscribeUrl, public int $hours = 48) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('BESYP : confirmez votre inscription aux informations')
            ->greeting('Bonjour,')
            ->line((string) (Setting::get('newsletter.confirm_intro') ?: 'Quelqu’un (vous, nous l’espérons) a demandé à recevoir les informations de BESYP à cette adresse.'))
            ->line('En confirmant, vous acceptez de recevoir les actualités de l’association par e-mail. Vos données sont traitées selon notre politique de confidentialité et vous pouvez vous désinscrire à tout moment.')
            ->action('Confirmer mon inscription', $this->confirmUrl)
            ->line("Ce lien est personnel, ne sert qu’une fois et expire dans {$this->hours} heures. Sans confirmation, vous ne recevrez rien.")
            ->line("Vous n’êtes pas à l’origine de cette demande ? Ignorez ce message, ou [désinscrivez cette adresse]({$this->unsubscribeUrl}).")
            ->salutation('L’équipe BESYP');
        if (filled(Setting::get('newsletter.sender_address'))) {
            $mail->from((string) Setting::get('newsletter.sender_address'), (string) (Setting::get('newsletter.sender_name') ?: config('mail.from.name')));
        }

        return $mail;
    }
}
