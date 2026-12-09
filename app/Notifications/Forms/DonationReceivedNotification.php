<?php

declare(strict_types=1);

namespace App\Notifications\Forms;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail au donateur (D-06). Aucune coordonnée de paiement n'est publiée ni envoyée automatiquement :
 * BESYP répond personnellement avec les coordonnées correspondant au mode choisi (record_only).
 */
class DonationReceivedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $reference, public string $amount, public string $method, public int $replyDays) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('BESYP : merci, votre intention de don est enregistrée')
            ->greeting('Bonjour,')
            ->line("Merci pour votre générosité. Votre intention de don de **{$this->amount}** ({$this->method}) est enregistrée sous la référence **{$this->reference}**.")
            ->line("Aucun paiement n’a été prélevé. Notre équipe vous écrit personnellement, en principe sous {$this->replyDays} jours, avec les coordonnées correspondant au mode de paiement choisi.")
            ->line('Pour votre sécurité, n’envoyez jamais de numéro de carte ni de code secret par e-mail : BESYP ne vous les demandera pas.')
            ->line('Une attestation de don (document non fiscal) pourra vous être remise une fois le don reçu.')
            ->salutation('L’équipe BESYP');
    }
}
