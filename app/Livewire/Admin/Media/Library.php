<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Media;

use App\Enums\LicenseStatus;
use App\Livewire\Concerns\WithDataTable;
use App\Livewire\Concerns\WithToasts;
use App\Models\Media;
use App\Services\Media\MediaLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

/** Médiathèque (plan 7.2) : envoi, texte alternatif et titre obligatoires, licence, usages, suppression refusée si utilisé. */
#[Layout('components.layouts.admin', ['title' => 'Médiathèque'])]
class Library extends Component
{
    use WithDataTable, WithFileUploads, WithToasts;

    /** @var mixed */
    public $upload = null;

    /** @var array<string, mixed> */
    public array $form = ['collection' => 'misc', 'alt' => '', 'title' => '', 'caption' => '', 'credit' => '', 'license_status' => 'to_check', 'license_note' => ''];

    #[Locked]
    public ?int $editingId = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', Media::class);
        $this->perPage = 24;
        $this->filters = array_intersect_key($this->filters, ['collection' => 1, 'license' => 1, 'trashed' => 1, 'ready' => 1]);
    }

    protected function searchable(): array
    {
        return ['title', 'alt', 'base_name', 'credit'];
    }

    protected function sortable(): array
    {
        return ['title', 'created_at', 'size'];
    }

    public function openUpload(): void
    {
        Gate::authorize('create', Media::class);
        $this->editingId = null;
        $this->upload = null;
        $this->form = ['collection' => 'misc', 'alt' => '', 'title' => '', 'caption' => '', 'credit' => '', 'license_status' => 'to_check', 'license_note' => ''];
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'media-form');
    }

    public function edit(int $id): void
    {
        $media = Media::withTrashed()->findOrFail($id);
        Gate::authorize('update', $media);
        $this->editingId = $media->id;
        $this->upload = null;
        $this->form = ['collection' => $media->collection, 'alt' => (string) $media->alt, 'title' => (string) $media->title, 'caption' => (string) $media->caption, 'credit' => (string) $media->credit, 'license_status' => $media->license_status->value, 'license_note' => (string) $media->license_note];
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'media-form');
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'form.alt' => ['required', 'string', 'max:255'],
            'form.title' => ['required', 'string', 'max:255'],
            'form.caption' => ['nullable', 'string', 'max:255'],
            'form.credit' => ['nullable', 'string', 'max:255'],
            'form.collection' => ['required', 'in:'.implode(',', array_keys(MediaLibrary::COLLECTIONS))],
            'form.license_status' => ['required', 'in:'.implode(',', LicenseStatus::values())],
            'form.license_note' => ['nullable', 'string', 'max:1000'],
            'upload' => [$this->editingId ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.(MediaLibrary::MAX_BYTES / 1024)],
        ];
    }

    public function save(MediaLibrary $library): void
    {
        $media = $this->editingId ? Media::withTrashed()->findOrFail($this->editingId) : null;
        $media === null ? Gate::authorize('create', Media::class) : Gate::authorize('update', $media);
        $this->validate($this->rules(), [
            'form.alt.required' => 'Le texte alternatif est obligatoire : il décrit l’image aux personnes qui ne la voient pas.',
            'form.title.required' => 'Le titre est obligatoire.',
            'upload.required' => 'Choisissez une image.',
        ], ['form.alt' => 'texte alternatif', 'form.title' => 'titre', 'upload' => 'image']);

        $meta = ['alt' => $this->form['alt'], 'title' => $this->form['title'], 'caption' => $this->nullIfBlank('caption'), 'credit' => $this->nullIfBlank('credit'), 'license_status' => $this->form['license_status'], 'license_note' => $this->nullIfBlank('license_note')];

        if ($media === null) {
            try {
                $library->store($this->upload, $this->form['collection'], $meta, Auth::id());
            } catch (Throwable) {
                $this->addError('upload', 'Ce fichier n’est pas une image lisible.');

                return;
            }
            $this->success('Média ajouté.', 'Les tailles adaptées sont préparées en arrière-plan.');
        } else {
            $media->fill($meta + ['collection' => $this->form['collection']])->save();
            $this->success('Média enregistré.');
        }
        $this->upload = null;
        $this->editingId = null;
        $this->dispatch('close-modal', name: 'media-form');
    }

    private function nullIfBlank(string $key): ?string
    {
        $v = trim((string) ($this->form[$key] ?? ''));

        return $v === '' ? null : $v;
    }

    public function remove(int $id, MediaLibrary $library): void
    {
        $media = Media::findOrFail($id);
        Gate::authorize('delete', $media);
        if ($library->isUsed($media)) {
            $this->failure('Suppression impossible.', 'Ce média est utilisé : retirez-le d’abord des contenus indiqués dans « Usages ».');

            return;
        }
        $media->delete();
        $this->success('Média supprimé.', 'Il peut être restauré depuis le filtre « Supprimés ».');
    }

    public function restore(int $id): void
    {
        $media = Media::withTrashed()->findOrFail($id);
        Gate::authorize('restore', $media);
        $media->restore();
        $this->success('Média restauré.');
    }

    public function render(MediaLibrary $library): View
    {
        $query = Media::query();
        ($this->filters['trashed'] ?? '') === 'trashed' ? $query->onlyTrashed() : $query->withoutTrashed();
        if (($c = $this->filters['collection'] ?? '') !== '' && array_key_exists($c, MediaLibrary::COLLECTIONS)) {
            $query->where('collection', $c);
        }
        if (($l = $this->filters['license'] ?? '') !== '' && in_array($l, LicenseStatus::values(), true)) {
            $query->where('license_status', $l);
        }
        if (($this->filters['ready'] ?? '') === 'no') {
            $query->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', '')->orWhereNull('title')->orWhere('title', ''));
        }
        $items = $this->applyTable($query)->paginate($this->perPage);
        $editing = $this->editingId ? Media::withTrashed()->find($this->editingId) : null;

        return view('livewire.admin.media.library', [
            'items' => $items,
            'collections' => MediaLibrary::COLLECTIONS,
            'licenses' => collect(LicenseStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(),
            'usages' => $editing ? $library->usages($editing) : [],
            'editing' => $editing,
            'canCreate' => Gate::allows('create', Media::class),
        ]);
    }
}
