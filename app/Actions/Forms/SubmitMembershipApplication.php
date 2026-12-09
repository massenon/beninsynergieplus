<?php

declare(strict_types=1);

namespace App\Actions\Forms;

use App\Enums\ApplicationStatus;
use App\Enums\ConsentPurpose;
use App\Models\InternalNote;
use App\Models\MembershipApplication;
use App\Notifications\Forms\MembershipReceivedNotification;
use App\Services\Forms\AdminNotifier;
use App\Services\Forms\ConsentRecorder;
use App\Services\Forms\FormGate;
use App\Support\Hash;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

/**
 * Enregistre une demande d'adhésion (FR-FORM-ADH). Un doublon d'e-mail ouvert est signalé au PERSONNEL (note interne sur les
 * deux fiches), jamais à la personne : la réponse affichée est identique (ADH-02).
 */
final class SubmitMembershipApplication
{
    public function __construct(
        private ConsentRecorder $consents,
        private AdminNotifier $notifier,
        private SubscribeToNewsletter $newsletter,
        private CreateMemberAccount $accounts,
    ) {}

    /**
     * @param  array<string, mixed>  $data  champs validés de MembershipRequest
     */
    public function handle(array $data, ?string $ip): MembershipApplication
    {
        $email = (string) $data['email'];
        if (! EmailLimiter::hit('membership', $email)) {
            throw new TooManyRequestsHttpException(3600, 'Trop de demandes avec cette adresse aujourd’hui.');
        }

        $duplicate = false;
        $application = DB::transaction(function () use ($data, $ip, $email, &$duplicate): MembershipApplication {
            $open = MembershipApplication::query()->where('email_hash', Hash::email($email))
                ->whereIn('status', [ApplicationStatus::New->value, ApplicationStatus::InReview->value])->latest('id')->first();

            $application = new MembershipApplication([
                'status' => ApplicationStatus::New->value,
                'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $email,
                'phone' => $data['phone'] ?? null, 'profession' => $data['profession'] ?? null, 'address' => $data['address'] ?? null,
                'city' => $data['city'] ?? null, 'interests' => array_values((array) ($data['interests'] ?? [])),
                'skills' => $data['skills'] ?? null, 'motivations' => $data['motivations'], 'experience' => $data['experience'] ?? null,
                'submitted_at' => now(),
            ]);
            $application->ip_hash = Hash::ip($ip);
            $application->refreshRetention();
            $application->save();
            $this->consents->grant($application, ConsentPurpose::Processing, $ip);

            if ($open !== null) {
                $duplicate = true;
                foreach ([[$open, $application->reference], [$application, $open->reference]] as [$target, $other]) {
                    InternalNote::query()->create(['notable_type' => $target->getMorphClass(), 'notable_id' => $target->getKey(), 'user_id' => null,
                        'body' => "Doublon possible : une autre demande ouverte existe avec la même adresse e-mail ({$other}). À vérifier avant de répondre."]);
                }
            }

            return $application;
        });

        if (filter_var($data['newsletter_optin'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $this->newsletter->handle($email, 'adhesion', $ip);
        }
        if (filter_var($data['create_account'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $this->accounts->handle((string) $data['first_name'], (string) $data['last_name'], $email);
        }

        $this->notifier->notify('applications.view', 'Nouvelle demande d’adhésion'.($duplicate ? ' (doublon possible)' : ''), "Référence {$application->reference}.", route('admin.dashboard'));
        $this->notifier->mail($email, new MembershipReceivedNotification($application->reference, FormGate::replyDays()));

        return $application;
    }
}
