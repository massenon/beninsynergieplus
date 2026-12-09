<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Enums\PaymentMethod;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsChanges;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modèle Donation (voir docs/BASE_DE_DONNEES.md).
 *
 * @property DonationStatus $status
 * @property DonationGateway $gateway
 * @property PaymentMethod|null $payment_method
 * @property int|null $amount
 * @property array<string, mixed>|null $gateway_meta
 * @property Carbon|null $confirmed_at
 * @property Carbon|null $reconciled_at
 * @property Carbon|null $created_at
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string $reference
 * @property string $currency
 * @property string|null $external_reference
 * @property DonationFund|null $fund
 */
#[Fillable(['reference', 'donation_fund_id', 'user_id', 'status', 'gateway', 'payment_method', 'amount', 'currency', 'first_name', 'last_name', 'email', 'how_heard', 'external_reference', 'gateway_meta', 'transaction_note', 'assigned_to', 'last_contact_at'])]
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory, HasPersonalData, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => DonationStatus::class,
            'gateway' => DonationGateway::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'integer',
            'gateway_meta' => 'array',
            'confirmed_at' => 'datetime',
            'reconciled_at' => 'datetime',
            'last_contact_at' => 'datetime',
            'retention_until' => 'date',
            'anonymized_at' => 'datetime',
            'first_name' => 'encrypted',
            'last_name' => 'encrypted',
            'email' => 'encrypted',
            'how_heard' => 'encrypted',
        ];
    }

    /** Les dons sont en francs CFA : montants entiers, sans décimale. */
    public function formattedAmount(): string
    {
        return $this->amount === null ? '' : number_format($this->amount, 0, ',', "\u{202F}").' '.($this->currency ?: 'XOF');
    }

    protected function personalColumns(): array
    {
        return ['first_name', 'last_name', 'email', 'how_heard'];
    }

    protected function emailColumn(): string
    {
        return 'email';
    }

    protected function emailHashColumn(): string
    {
        return 'email_hash';
    }

    protected function referencePrefix(): ?string
    {
        return 'DON';
    }

    protected function retentionKey(): ?string
    {
        return 'donations_months';
    }

    protected function hasAnonymizedAt(): bool
    {
        return true;
    }

    /** Journal : clés non personnelles seulement (SRS-PRIV, NFR-PRIV-01). */
    protected function loggedColumns(): array
    {
        return ['status', 'gateway', 'payment_method', 'amount', 'currency', 'assigned_to', 'confirmed_at', 'reconciled_at'];
    }

    /** @return BelongsTo<DonationFund, $this> */
    public function fund(): BelongsTo
    {
        return $this->belongsTo(DonationFund::class, 'donation_fund_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /** @return HasMany<DonationCertificate, $this> */
    public function certificates(): HasMany
    {
        return $this->hasMany(DonationCertificate::class, 'donation_id');
    }

    /** @return HasMany<DonationLedgerEntry, $this> */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(DonationLedgerEntry::class, 'donation_id')->orderBy('occurred_at');
    }

    public function notes(): MorphMany
    {
        return $this->morphMany(InternalNote::class, 'notable');
    }
}
