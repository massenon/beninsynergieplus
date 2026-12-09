<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationCertificate;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Attestation de don NON FISCALE (D-07, docs/PROPOSITION_RECU_DON.md : brouillon à valider par un comptable ou un juriste béninois).
 * Numéro `ATT-AAAA-NNNNNN` : séquence continue par année, sous verrou transactionnel (ni trou ni doublon). Une attestation émise
 * n'est jamais modifiée : correction = annulation motivée (`voided_at`) puis nouvelle attestation.
 */
final class CertificateService
{
    public function issue(Donation $donation, User $by): DonationCertificate
    {
        if ($donation->status !== DonationStatus::Confirmed) {
            throw ValidationException::withMessages(['donation' => 'Une attestation ne peut être émise que pour un don confirmé.']);
        }

        return DB::transaction(function () use ($donation, $by): DonationCertificate {
            Donation::query()->whereKey($donation->id)->lockForUpdate()->first();
            if ($donation->certificates()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['donation' => 'Ce don a déjà une attestation valide ; annulez-la avant d’en émettre une autre.']);
            }
            $year = now()->year;
            $last = DonationCertificate::query()->where('number', 'like', "ATT-{$year}-%")->lockForUpdate()->orderByDesc('number')->value('number');
            $next = $last === null ? 1 : ((int) substr((string) $last, -6)) + 1;

            return DonationCertificate::query()->create([
                'donation_id' => $donation->id, 'number' => sprintf('ATT-%d-%06d', $year, $next), 'verification_code' => $this->code(),
                'issued_at' => now(), 'issued_by' => $by->id,
            ]);
        });
    }

    public function void(DonationCertificate $certificate, string $reason): DonationCertificate
    {
        if ($certificate->voided_at !== null) {
            return $certificate;
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Le motif d’annulation est obligatoire.']);
        }
        $certificate->voided_at = now();
        $certificate->void_reason = mb_substr(trim($reason), 0, 255);
        $certificate->save();

        return $certificate;
    }

    /** Montant en lettres (français) pour l'attestation. */
    public static function amountInWords(int $amount): string
    {
        $f = new \NumberFormatter('fr_FR', \NumberFormatter::SPELLOUT);

        return trim((string) $f->format($amount)).' francs CFA';
    }

    private function code(): string
    {
        do {
            $code = Str::lower(Str::random(12));
        } while (DonationCertificate::query()->where('verification_code', $code)->exists());

        return $code;
    }
}
