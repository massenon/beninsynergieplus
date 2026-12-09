<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\LogsChanges;
use Database\Factories\DonationCertificateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Modèle DonationCertificate (voir docs/BASE_DE_DONNEES.md).
 *
 * @property Carbon $issued_at
 * @property Carbon|null $voided_at
 * @property string|null $void_reason
 */
#[Fillable(['donation_id', 'number', 'verification_code', 'issued_at', 'issued_by', 'voided_at', 'void_reason'])]
class DonationCertificate extends Model
{
    /** @use HasFactory<DonationCertificateFactory> */
    use HasFactory, LogsChanges;

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Donation, $this> */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class, 'donation_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
