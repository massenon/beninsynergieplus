<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use Illuminate\Support\Carbon;

/**
 * Documents légaux : version 1 = texte du site statique (publiée) ; version 2 = BROUILLON de mise à jour pour
 * l'enregistrement en base (à compléter et à valider par le client/juriste, Q-14). Aucun nom de validateur inventé.
 */
class LegalDocumentsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('legal.json');
        $drafts = require rtrim((string) config('besyp.content_data_path'), '/').'/legal_v2.php';
        foreach ($rows as $row) {
            [, $doc] = $this->importer()->upsert(LegalDocument::class, $row, $this->only($row, ['key', 'slug', 'title', 'h1', 'description']));
            $date = $row['effective_at'];

            $v1 = ['source_key' => $row['source_key'].'.v1', 'version' => 1, 'status' => 'published', 'effective_at' => $date, 'body' => $row['body'],
                'change_note' => 'Import initial du texte du site statique'];
            [, $first] = $this->importer()->upsert(LegalDocumentVersion::class, $v1, ['legal_document_id' => $doc->id]
                + $this->only($v1, ['version', 'status', 'effective_at', 'body', 'change_note'])
                + ['published_at' => $date === null ? null : Carbon::parse($date)->startOfDay()]);

            $v2 = ['source_key' => $row['source_key'].'.v2', 'version' => 2, 'status' => 'draft', 'effective_at' => null, 'body' => $drafts[$row['key']] ?? $row['body'],
                'change_note' => 'Brouillon : à compléter avec les traitements réels (adhésions, dons, messages, lettre d\'information) puis à faire valider (Q-14)'];
            $this->importer()->upsert(LegalDocumentVersion::class, $v2, ['legal_document_id' => $doc->id] + $this->only($v2, ['version', 'status', 'effective_at', 'body', 'change_note']));

            if ($doc->published_version_id === null) {
                LegalDocument::query()->whereKey($doc->id)->update(['published_version_id' => $first->id]);
            }
        }
        $this->importer()->orphans(LegalDocument::class, array_column($rows, 'source_key'));
    }
}
