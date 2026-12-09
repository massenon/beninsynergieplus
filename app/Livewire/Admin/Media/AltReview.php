<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Media;

use App\Enums\AltReviewStatus;
use App\Livewire\Concerns\WithToasts;
use App\Models\MediaAltReview;
use App\Services\Seo\AltReview as AltReviewService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Revue des textes alternatifs proposés (phase 5, ADR-39). Voir : `media.view`. Valider, corriger, rejeter : `media.upload`.
 * Un texte proposé n'est JAMAIS publié sans validation explicite d'une ligne (AltReview::validate).
 */
#[Layout('components.layouts.admin', ['title' => 'Textes alternatifs'])]
class AltReview extends Component
{
    use WithToasts;

    public string $filter = 'proposed';

    public ?int $editing = null;

    public string $alt = '';

    public string $title = '';

    public function mount(): void
    {
        Gate::authorize('media.view');
    }

    public function loadProposals(AltReviewService $service): void
    {
        Gate::authorize('media.upload');
        $count = $service->load();
        $this->success('Propositions chargées', "{$count['created']} nouvelle(s), {$count['existing']} déjà présente(s). Aucune n'est publiée.");
    }

    public function edit(int $id): void
    {
        Gate::authorize('media.upload');
        $review = MediaAltReview::query()->findOrFail($id);
        $this->editing = $review->id;
        $this->alt = $review->proposed_alt;
        $this->title = $review->proposed_title;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->editing = null;
        $this->resetErrorBag();
    }

    public function validateReview(AltReviewService $service): void
    {
        Gate::authorize('media.upload');
        $this->resetErrorBag();
        $review = MediaAltReview::query()->where('status', AltReviewStatus::Proposed->value)->findOrFail($this->editing);
        try {
            $service->validate($review, $this->alt, $this->title, Auth::user());
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }
        $this->editing = null;
        $this->success('Texte alternatif publié', 'Il apparaît maintenant sur le site public.');
    }

    public function reject(int $id, AltReviewService $service): void
    {
        Gate::authorize('media.upload');
        $service->reject(MediaAltReview::query()->where('status', AltReviewStatus::Proposed->value)->findOrFail($id), Auth::user());
        $this->editing = null;
        $this->success('Proposition rejetée', 'Le média reste sans texte alternatif publié.');
    }

    public function reopen(int $id, AltReviewService $service): void
    {
        Gate::authorize('media.upload');
        $service->reopen(MediaAltReview::query()->findOrFail($id));
    }

    public function render(): View
    {
        Gate::authorize('media.view');
        $all = MediaAltReview::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $reviews = MediaAltReview::query()->with('media')
            ->when($this->filter !== 'all', fn ($q) => $q->where('status', $this->filter))
            ->orderBy('source_key')->get();

        return view('livewire.admin.media.alt-review', [
            'reviews' => $reviews,
            'counts' => ['proposed' => (int) ($all['proposed'] ?? 0), 'validated' => (int) ($all['validated'] ?? 0), 'rejected' => (int) ($all['rejected'] ?? 0)],
            'canDecide' => Gate::allows('media.upload'),
        ]);
    }
}
