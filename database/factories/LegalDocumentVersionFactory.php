<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LegalVersionStatus;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalDocumentVersion>
 */
class LegalDocumentVersionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'legal_document_id' => LegalDocument::factory(),
            'version' => 1,
            'body' => '<p>'.fake()->paragraph().'</p>',
            'status' => LegalVersionStatus::Draft,
        ];
    }
}
