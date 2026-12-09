<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Enums\LegalVersionStatus;
use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\WithToasts;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Services\Legal\LegalPublisher;
use App\Support\Html\HtmlSanitizer;
use App\Support\TextDiff;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * LEG « Documents » : versions des textes légaux (brouillon, comparaison, publication, historique).
 * Lecture `pages.view` ; nouvelle version `pages.create` ; édition du brouillon `pages.update` ; publication `pages.publish` + mot de passe
 * (LEG-AC-04). Le corps est assaini (profil « section ») à l'enregistrement. Une version publiée n'est jamais modifiée ni supprimée.
 */
#[Layout('components.layouts.admin')]
class Documents extends Component
{
    use ConfirmsPassword;
    use WithToasts;

    #[Url(as: 'doc')]
    public int $docId = 0;

    #[Locked]
    public int $editingId = 0;

    /** @var array{body: string, change_note: string, effective_at: string, validated_by_label: string, validated_at: string} */
    public array $form = ['body' => '', 'change_note' => '', 'effective_at' => '', 'validated_by_label' => '', 'validated_at' => ''];

    public int $compareFrom = 0;

    public int $compareTo = 0;

    public function mount(): void
    {
        Gate::authorize('pages.view');
        $this->docId = $this->docId ?: (int) LegalDocument::query()->orderBy('id')->value('id');
    }

    public function hydrate(): void
    {
        Gate::authorize('pages.view');
    }

    protected function sensitiveActions(): array
    {
        return ['publish'];
    }

    public function select(int $id): void
    {
        if (LegalDocument::query()->whereKey($id)->exists()) {
            $this->docId = $id;
            $this->editingId = 0;
            $this->compareFrom = $this->compareTo = 0;
        }
    }

    private function document(): LegalDocument
    {
        return LegalDocument::query()->findOrFail($this->docId);
    }

    public function newDraft(LegalPublisher $publisher): void
    {
        Gate::authorize('pages.create');
        $draft = $publisher->newDraft($this->document(), auth()->user());
        $this->success('Brouillon prêt', 'Version '.$draft->version.'.');
        $this->edit($draft->id);
    }

    public function edit(int $versionId): void
    {
        Gate::authorize('pages.update');
        $v = LegalDocumentVersion::query()->where('legal_document_id', $this->docId)->findOrFail($versionId);
        abort_unless($v->status === LegalVersionStatus::Draft, 403);
        $this->editingId = $v->id;
        $this->form = ['body' => (string) $v->body, 'change_note' => (string) $v->change_note, 'effective_at' => $v->effective_at?->toDateString() ?? '', 'validated_by_label' => (string) $v->validated_by_label, 'validated_at' => $v->validated_at?->toDateString() ?? ''];
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingId = 0;
    }

    public function save(): void
    {
        Gate::authorize('pages.update');
        $v = LegalDocumentVersion::query()->where('legal_document_id', $this->docId)->findOrFail($this->editingId);
        abort_unless($v->status === LegalVersionStatus::Draft, 403);
        $this->validate([
            'form.body' => ['required', 'string', 'max:200000'], 'form.change_note' => ['nullable', 'string', 'max:255'], 'form.effective_at' => ['nullable', 'date'],
            'form.validated_by_label' => ['nullable', 'string', 'max:120'], 'form.validated_at' => ['nullable', 'date', 'before_or_equal:today'],
        ], [], ['form.body' => 'texte', 'form.change_note' => 'note de modification', 'form.effective_at' => 'date d’effet', 'form.validated_by_label' => '« validé par »', 'form.validated_at' => 'date de validation']);
        $v->forceFill([
            'body' => HtmlSanitizer::section($this->form['body']), 'change_note' => $this->form['change_note'] ?: null, 'effective_at' => $this->form['effective_at'] ?: null,
            'validated_by_label' => $this->form['validated_by_label'] ?: null, 'validated_at' => $this->form['validated_at'] ?: null,
        ])->save();
        $this->success('Brouillon enregistré');
    }

    public function publish(int $versionId, LegalPublisher $publisher): void
    {
        Gate::authorize('pages.publish');
        if (! $this->requirePassword('publish', [$versionId])) {
            return;
        }
        $v = LegalDocumentVersion::query()->where('legal_document_id', $this->docId)->findOrFail($versionId);
        try {
            $publisher->publish($v, auth()->user());
        } catch (ValidationException $e) {
            $this->failure('Publication refusée', (string) collect($e->errors())->flatten()->first());

            return;
        }
        $this->editingId = 0;
        $this->success('Version publiée', 'La version précédente est conservée dans l’historique.');
    }

    public function render(LegalPublisher $publisher): View
    {
        $doc = $this->document();
        $versions = $doc->versions()->orderByDesc('version')->get();
        $draft = $versions->firstWhere('status', LegalVersionStatus::Draft);
        $diff = [];
        if ($this->compareFrom > 0 && $this->compareTo > 0) {
            $a = $versions->firstWhere('id', $this->compareFrom);
            $b = $versions->firstWhere('id', $this->compareTo);
            $diff = $a && $b ? TextDiff::diff((string) $a->body, (string) $b->body) : [];
        }

        return view('livewire.admin.legal.documents', [
            'docs' => LegalDocument::query()->with('publishedVersion')->orderBy('id')->get(), 'doc' => $doc, 'versions' => $versions, 'draft' => $draft,
            'diff' => $diff, 'blockers' => $draft ? $publisher->blockers($draft) : [],
            'can' => ['create' => Gate::allows('pages.create'), 'update' => Gate::allows('pages.update'), 'publish' => Gate::allows('pages.publish')],
        ])->title('Pages légales');
    }
}
