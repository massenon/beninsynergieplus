<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Enums\LegalVersionStatus;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Models\User;
use App\Services\Site\ContentReader;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Versions des documents légales (plan 8.5). Une nouvelle version publiée REMPLACE la version en ligne sans jamais effacer la précédente
 * (statut « remplacée », LEG-AC-01). La publication est bloquée tant qu'il reste un passage « [À compléter… » ou qu'aucune preuve de
 * validation (« validé par » + date) n'est renseignée. L'appelant vérifie la permission `pages.publish` et le mot de passe (LEG-AC-04).
 */
final class LegalPublisher
{
    /** Crée un brouillon à partir de la dernière version (ou renvoie le brouillon existant). */
    public function newDraft(LegalDocument $doc, User $by): LegalDocumentVersion
    {
        $existing = $doc->versions()->where('status', LegalVersionStatus::Draft->value)->orderByDesc('version')->first();
        if ($existing !== null) {
            return $existing;
        }
        $last = $doc->versions()->orderByDesc('version')->first();
        $draft = new LegalDocumentVersion;
        $draft->forceFill([
            'legal_document_id' => $doc->id, 'version' => ((int) $last?->version) + 1, 'body' => (string) ($last?->body ?? ''),
            'status' => LegalVersionStatus::Draft, 'created_by' => $by->id, 'change_note' => null,
        ])->save();

        return $draft;
    }

    /** @return list<string> motifs qui empêchent la publication */
    public function blockers(LegalDocumentVersion $v): array
    {
        $out = [];
        if (preg_match('/\[\s*À compléter/iu', (string) $v->body) === 1) {
            $out[] = 'Le texte contient encore un passage « [À compléter… ] ».';
        }
        if (blank($v->validated_by_label) || $v->validated_at === null) {
            $out[] = 'Renseignez « validé par » et la date de validation (preuve de relecture).';
        }
        if (trim(strip_tags((string) $v->body)) === '') {
            $out[] = 'Le texte est vide.';
        }

        return $out;
    }

    public function publish(LegalDocumentVersion $v, User $by): void
    {
        if ($v->status !== LegalVersionStatus::Draft) {
            throw ValidationException::withMessages(['version' => 'Seul un brouillon peut être publié.']);
        }
        if (($blockers = $this->blockers($v)) !== []) {
            throw ValidationException::withMessages(['version' => $blockers[0]]);
        }
        DB::transaction(function () use ($v): void {
            $doc = $v->document;
            LegalDocumentVersion::query()->where('legal_document_id', $doc->id)->where('status', LegalVersionStatus::Published->value)->get()
                ->each(fn (LegalDocumentVersion $old) => $old->forceFill(['status' => LegalVersionStatus::Superseded])->save());
            $v->forceFill(['status' => LegalVersionStatus::Published, 'published_at' => now(), 'effective_at' => $v->effective_at ?? now()->toDateString()])->save();
            $doc->forceFill(['published_version_id' => $v->id])->save();
        });
        ContentReader::flush();
        activity('legal')->causedBy($by)->performedOn($v->document)->event('published')->withProperties(['version' => $v->version])->log('Version légale publiée');
    }
}
