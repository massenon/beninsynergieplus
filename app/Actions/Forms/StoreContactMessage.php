<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Enums\ConsentPurpose;
use App\Enums\ContactStatus;
use App\Models\ContactMessage;
use App\Notifications\Forms\ContactReceivedNotification;
use App\Services\Forms\AdminNotifier;
use App\Services\Forms\ConsentRecorder;
use App\Services\Forms\FormGate;
use App\Support\Hash;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/** Enregistre un message de contact (FR-FORM-CONTACT) : fiche chiffrée, consentement, notification interne sans contenu, accusé en option. */
final class StoreContactMessage
{
    public function __construct(private ConsentRecorder $consents, private AdminNotifier $notifier) {}

    /** @param  array{name: string, email: string, phone?: ?string, subject: string, message: string}  $data */
    public function handle(array $data, ?string $ip): ContactMessage
    {
        if (! EmailLimiter::hit('contact', $data['email'])) {
            throw new TooManyRequestsHttpException(3600, 'Trop de messages avec cette adresse aujourd’hui.');
        }

        $message = DB::transaction(function () use ($data, $ip): ContactMessage {
            $message = new ContactMessage([
                'status' => ContactStatus::New->value,
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
                'subject' => $data['subject'], 'message' => $data['message'], 'source_page' => 'contact',
            ]);
            $message->ip_hash = Hash::ip($ip);
            $message->refreshRetention();
            $message->save();
            $this->consents->grant($message, ConsentPurpose::Processing, $ip);

            return $message;
        });

        $this->notifier->notify('messages.view', 'Nouveau message de contact', "Référence {$message->reference}.", route('admin.dashboard'));
        if (FormGate::contactAck()) {
            $this->notifier->mail($data['email'], new ContactReceivedNotification($message->reference, FormGate::replyDays()));
        }

        return $message;
    }
}
