<?php

declare(strict_types=1);

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Réponse écrite par un membre de l'équipe depuis une fiche (adhésion, message, don). Texte simple, sans suivi ni pixel. */
class StaffReply extends Mailable
{
    use Queueable;

    public function __construct(public readonly string $mailSubject, public readonly string $mailBody) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.staff-reply', with: ['body' => $this->mailBody]);
    }
}
