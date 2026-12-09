<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\AltReviewStatus;
use App\Models\Media;
use App\Models\MediaAltReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Revue des textes alternatifs proposés (phase 5, ADR-39). RÈGLE : un texte proposé n'est jamais publié. Seule la validation
 * explicite d'une ligne par une personne habilitée écrit `media.alt` et `media.title` (donc le site public). Charger les
 * propositions ne touche que `media_alt_reviews`.
 */
final class AltReview
{
    public const ALT_MAX = 255;

    /**
     * Charge les propositions du fichier versionné pour les médias encore sans alt. Idempotent : n'écrase jamais une décision.
     *
     * @return array{created: int, existing: int, ignored: int}
     */
    public function load(): array
    {
        $data = json_decode((string) file_get_contents(database_path('seeders/data/alt_proposals.json')), true, 512, JSON_THROW_ON_ERROR);
        $count = ['created' => 0, 'existing' => 0, 'ignored' => 0];
        foreach ($data['items'] as $item) {
            $media = Media::query()->where('source_key', $item['source_key'])->first();
            if ($media === null || filled($media->alt)) {
                $count['ignored']++;

                continue;
            }
            $review = MediaAltReview::query()->firstOrCreate(
                ['media_id' => $media->id],
                ['source_key' => $item['source_key'], 'proposed_alt' => (string) $item['alt'], 'proposed_title' => (string) $item['title'], 'note' => $item['note'] ?? null, 'status' => AltReviewStatus::Proposed],
            );
            $review->wasRecentlyCreated ? $count['created']++ : $count['existing']++;
        }

        return $count;
    }

    /** Valide : écrit alt et titre du média (publication). Les valeurs finales peuvent corriger la proposition. */
    public function validate(MediaAltReview $review, string $alt, string $title, User $by): void
    {
        $alt = trim($alt);
        $title = trim($title);
        $errors = [];
        if (mb_strlen($alt) < 5 || mb_strlen($alt) > self::ALT_MAX) {
            $errors['alt'] = 'Le texte alternatif doit comporter entre 5 et '.self::ALT_MAX.' caractères.';
        } elseif (preg_match('~^(image|photo|photographie|picture)\b~iu', $alt) === 1) {
            $errors['alt'] = 'Ne commencez pas par « image » ou « photo » : les lecteurs d’écran l’annoncent déjà.';
        }
        if ($title === '' || mb_strlen($title) > 255) {
            $errors['title'] = 'Le titre est obligatoire (255 caractères au plus).';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        DB::transaction(function () use ($review, $alt, $title, $by): void {
            $media = Media::query()->lockForUpdate()->findOrFail($review->media_id);
            if (filled($media->alt)) {
                throw ValidationException::withMessages(['alt' => 'Ce média a déjà un texte alternatif : la proposition est ignorée.']);
            }
            $media->forceFill(['alt' => $alt, 'title' => $title])->save();
            $review->forceFill(['status' => AltReviewStatus::Validated, 'final_alt' => $alt, 'final_title' => $title, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
            activity('media')->performedOn($media)->causedBy($by)->event('alt_validated')->withProperties(['source_key' => $review->source_key, 'proposition_corrigee' => $alt !== $review->proposed_alt])->log('Texte alternatif validé et publié');
        });
    }

    public function reject(MediaAltReview $review, User $by): void
    {
        $review->forceFill(['status' => AltReviewStatus::Rejected, 'reviewed_by' => $by->id, 'reviewed_at' => now()])->save();
        activity('media')->causedBy($by)->event('alt_rejected')->withProperties(['source_key' => $review->source_key])->log('Proposition de texte alternatif rejetée');
    }

    /** Un rejet peut être annulé tant que rien n'a été publié. */
    public function reopen(MediaAltReview $review): void
    {
        if ($review->status === AltReviewStatus::Rejected) {
            $review->forceFill(['status' => AltReviewStatus::Proposed, 'reviewed_by' => null, 'reviewed_at' => null])->save();
        }
    }

    /**
     * Lignes CSV de relecture (hors du navigateur) : propositions, décisions et textes finaux.
     *
     * @return list<list<string>>
     */
    public function csvRows(): array
    {
        $rows = [['source_key', 'image', 'statut', 'alt_propose', 'titre_propose', 'alt_final', 'titre_final', 'decision_editeur (valider/corriger/rejeter)']];
        foreach (MediaAltReview::query()->with('media')->orderBy('source_key')->get() as $r) {
            $widths = array_map('intval', (array) $r->media?->widths);
            $rows[] = [$r->source_key, $r->media ? '/storage/'.$r->media->path($widths === [] ? null : max($widths)) : '', $r->status->label(), $r->proposed_alt, $r->proposed_title, (string) $r->final_alt, (string) $r->final_title, ''];
        }

        return $rows;
    }
}
