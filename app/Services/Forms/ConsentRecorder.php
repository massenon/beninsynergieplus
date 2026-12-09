<?php

declare(strict_types=1);

namespace App\Services\Forms;

use App\Enums\ConsentPurpose;
use App\Models\Consent;
use App\Models\LegalDocument;
use App\Support\Hash;
use Illuminate\Database\Eloquent\Model;

/**
 * Consentement tracé (plan 6.3) : finalité, version de la politique de confidentialité en vigueur, date,
 * empreinte tronquée de l'IP (jamais l'IP). Aucun contenu saisi n'est copié ici.
 */
final class ConsentRecorder
{
    public function grant(Model $subject, ConsentPurpose $purpose, ?string $ip): Consent
    {
        return Consent::query()->create([
            'consentable_type' => $subject->getMorphClass(),
            'consentable_id' => $subject->getKey(),
            'purpose' => $purpose->value,
            'legal_document_version_id' => LegalDocument::query()->where('key', 'privacy')->value('published_version_id'),
            'granted_at' => now(),
            'ip_hash' => Hash::ip($ip),
        ]);
    }

    public function withdraw(Model $subject, ConsentPurpose $purpose): void
    {
        Consent::query()->where('consentable_type', $subject->getMorphClass())->where('consentable_id', $subject->getKey())
            ->where('purpose', $purpose->value)->whereNull('withdrawn_at')->update(['withdrawn_at' => now()]);
    }
}
