<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Actions\Forms\EmailLimiter;
use App\Enums\ConsentPurpose;
use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentMethod;
use App\Models\Donation;
use App\Models\DonationFund;
use App\Models\DonationLedgerEntry;
use App\Models\User;
use App\Notifications\Forms\DonationReceivedNotification;
use App\Services\Forms\AdminNotifier;
use App\Services\Forms\ConsentRecorder;
use App\Services\Forms\FormGate;
use App\Support\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Cycle de vie d'un don (phase 6, D-06) : enregistrement par défaut (`record_only`), e-mails donateur et administrateur,
 * confirmation / échec / annulation / remboursement / rapprochement par le personnel, journal en ajout seul.
 * L'état ne change jamais sur la foi du navigateur : seulement par une action autorisée de l'administration ou un webhook signé.
 */
final class DonationService
{
    public function __construct(
        private GatewayManager $gateways,
        private ConsentRecorder $consents,
        private AdminNotifier $notifier,
    ) {}

    /**
     * Enregistre un don (statut « en attente ») puis démarre la passerelle active. Un échec de passerelle ou d'e-mail
     * ne perd JAMAIS le don.
     *
     * @param  array{first_name: string, last_name: string, email: string, payment_method: string, amount: int, how_heard?: ?string}  $data
     * @return array{0: Donation, 1: ?string} le don et l'adresse de paiement externe éventuelle
     */
    public function record(array $data, ?DonationFund $fund, ?string $ip): array
    {
        if (! EmailLimiter::hit('donation', $data['email'])) {
            throw new TooManyRequestsHttpException(3600, 'Trop de dons enregistrés avec cette adresse aujourd’hui.');
        }

        $gateway = $this->gateways->default();
        $fund ??= DonationFund::query()->where('is_default', true)->where('is_active', true)->first();

        $donation = DB::transaction(function () use ($data, $fund, $gateway, $ip): Donation {
            $donation = new Donation([
                'donation_fund_id' => $fund?->id, 'status' => DonationStatus::Pending->value, 'gateway' => $gateway->key()->value,
                'payment_method' => $data['payment_method'], 'amount' => $data['amount'], 'currency' => PaymentGateway::CURRENCY,
                'first_name' => $data['first_name'], 'last_name' => $data['last_name'], 'email' => $data['email'], 'how_heard' => $data['how_heard'] ?? null,
            ]);
            $donation->ip_hash = Hash::ip($ip);
            $donation->refreshRetention();
            $donation->save();
            $this->consents->grant($donation, ConsentPurpose::Processing, $ip);

            return $donation;
        });

        $redirect = null;
        try {
            $result = $gateway->initiate($donation);
            $redirect = $result->redirectUrl;
            if ($result->externalReference !== null || $result->meta !== [] || $result->status !== DonationStatus::Pending) {
                $donation->external_reference = $result->externalReference;
                $donation->gateway_meta = $result->meta;
                $donation->status = $result->status;
                $donation->save();
            }
        } catch (Throwable $e) {
            Log::warning('Passerelle de dons : échec à l’initialisation', ['gateway' => $gateway->key()->value, 'exception' => $e::class]);
        }

        $this->notifier->mail($data['email'], new DonationReceivedNotification(
            $donation->reference, $donation->formattedAmount(), PaymentMethod::from($data['payment_method'])->label(), FormGate::replyDays(),
        ));
        $this->notifier->notify('donations.view', 'Nouvelle intention de don', "Référence {$donation->reference} : {$donation->formattedAmount()}.", route('admin.donations.index'));

        return [$donation, $redirect];
    }

    public function confirm(Donation $donation, ?User $by, ?string $note = null): Donation
    {
        $this->assertStatus($donation, [DonationStatus::Pending], 'Seul un don en attente peut être confirmé.');

        return DB::transaction(function () use ($donation, $by, $note): Donation {
            $donation->status = DonationStatus::Confirmed;
            $donation->confirmed_at = now();
            $donation->confirmed_by = $by?->id;
            $donation->transaction_note = $note !== null ? mb_substr($note, 0, 120) : $donation->transaction_note;
            $donation->save();
            $this->ledger($donation, LedgerEntryType::Confirmed, (int) $donation->amount, $by, $note);

            return $donation;
        });
    }

    public function fail(Donation $donation, ?User $by, ?string $note = null): Donation
    {
        $this->assertStatus($donation, [DonationStatus::Pending], 'Seul un don en attente peut être marqué échoué.');
        $donation->status = DonationStatus::Failed;
        $donation->transaction_note = $note !== null ? mb_substr($note, 0, 120) : $donation->transaction_note;
        $donation->save();

        return $donation;
    }

    public function void(Donation $donation, ?User $by, string $reason): Donation
    {
        $this->assertStatus($donation, [DonationStatus::Pending, DonationStatus::Failed], 'Un don confirmé ne s’annule pas : remboursez-le ou corrigez-le par une écriture.');

        $donation->status = DonationStatus::Voided;
        $donation->transaction_note = mb_substr($reason, 0, 120);
        $donation->save();

        return $donation;
    }

    public function refund(Donation $donation, ?User $by, string $reason): Donation
    {
        $this->assertStatus($donation, [DonationStatus::Confirmed], 'Seul un don confirmé peut être remboursé.');

        return DB::transaction(function () use ($donation, $by, $reason): Donation {
            $donation->status = DonationStatus::Refunded;
            $donation->transaction_note = mb_substr($reason, 0, 120);
            $donation->save();
            $this->ledger($donation, LedgerEntryType::Refund, -1 * (int) $donation->amount, $by, $reason);
            $donation->certificates()->whereNull('voided_at')->update(['voided_at' => now(), 'void_reason' => 'Don remboursé']);

            return $donation;
        });
    }

    /** Rapprochement manuel : le personnel confirme que l'argent figure sur le relevé (mobile money, banque, caisse). */
    public function reconcile(Donation $donation, User $by, ?string $note = null): Donation
    {
        $this->assertStatus($donation, [DonationStatus::Confirmed], 'Seul un don confirmé peut être rapproché.');
        if ($donation->reconciled_at !== null) {
            throw ValidationException::withMessages(['donation' => 'Ce don est déjà rapproché.']);
        }
        $donation->reconciled_at = now();
        $donation->reconciled_by = $by->id;
        if ($note !== null && $note !== '') {
            $donation->transaction_note = mb_substr($note, 0, 120);
        }
        $donation->save();

        return $donation;
    }

    /** Applique un résultat de passerelle VÉRIFIÉ (webhook signé). Idempotent : un statut déjà atteint ne change rien. */
    public function applyGatewayResult(DonationGateway $gateway, GatewayResult $result): ?Donation
    {
        if ($result->externalReference === null) {
            return null;
        }
        $donation = Donation::query()->where('gateway', $gateway->value)->where('external_reference', $result->externalReference)->first();
        if ($donation === null || $donation->status === $result->status) {
            return $donation;
        }

        return match ($result->status) {
            DonationStatus::Confirmed => $donation->status === DonationStatus::Pending ? $this->confirm($donation, null, 'Confirmé par la passerelle') : $donation,
            DonationStatus::Failed => $donation->status === DonationStatus::Pending ? $this->fail($donation, null, 'Échec signalé par la passerelle') : $donation,
            DonationStatus::Refunded => $donation->status === DonationStatus::Confirmed ? $this->refund($donation, null, 'Remboursé selon la passerelle') : $donation,
            default => $donation,
        };
    }

    private function ledger(Donation $donation, LedgerEntryType $type, int $amount, ?User $by, ?string $note): void
    {
        DonationLedgerEntry::query()->create([
            'donation_id' => $donation->id, 'type' => $type->value, 'amount' => $amount, 'currency' => $donation->currency,
            'occurred_at' => now(), 'note' => $note !== null ? mb_substr($note, 0, 255) : null, 'created_by' => $by?->id,
        ]);
    }

    /** @param  list<DonationStatus>  $allowed */
    private function assertStatus(Donation $donation, array $allowed, string $message): void
    {
        if (! in_array($donation->status, $allowed, true)) {
            throw ValidationException::withMessages(['donation' => $message]);
        }
    }
}
