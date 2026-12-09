<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Mail\StaffReply;
use App\Models\OutboundEmail;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Réponse par e-mail depuis une fiche (MBR-2 « Échanges », MSG-2 « Réponse »). L'historique (`outbound_emails`) garde l'objet, la date,
 * l'auteur et le statut ; le corps est chiffré, et NON conservé si l'option de minimisation (`privacy.minimize_outbound`) est active.
 * Un échec d'envoi est consigné sans donnée personnelle et ne lève pas d'exception.
 */
final class PersonMailer
{
    public function send(Model $mailable, string $to, string $subject, string $body, User $by): OutboundEmail
    {
        $record = new OutboundEmail;
        $record->mailable()->associate($mailable);
        $record->forceFill([
            'subject' => mb_substr($subject, 0, 190), 'body' => (bool) Setting::get('privacy.minimize_outbound', false) ? null : $body,
            'sent_by' => $by->id, 'status' => 'queued',
        ])->save();
        try {
            Mail::to($to)->send(new StaffReply($subject, $body));
            $record->forceFill(['status' => 'sent', 'sent_at' => now()])->save();
        } catch (Throwable $e) {
            Log::warning('Réponse de l’équipe non envoyée', ['exception' => $e::class]);
            $record->forceFill(['status' => 'failed'])->save();
        }

        return $record;
    }
}
