<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Pages;

use App\Livewire\Concerns\WithToasts;
use App\Models\Page;
use App\Models\PageSection;
use App\Services\Content\PageRevisions;
use App\Support\Html\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Éditeur de sections d'une page (plan 7.3) : ordre, visibilité, ancre, contenu HTML assaini (profil « section »),
 * révisions (restauration), aperçu signé de 30 minutes. Droits : `pages.update` ; publication : `pages.publish`.
 */
#[Layout('components.layouts.admin')]
class Sections extends Component
{
    use WithToasts;

    #[Locked]
    public int $pageId = 0;

    #[Locked]
    public ?int $editingId = null;

    public string $anchor = '';

    public string $variant = '';

    public string $html = '';

    public bool $visible = true;

    public int $openToken = 0;

    public function mount(Page $page): void
    {
        Gate::authorize('view', $page);
        $this->pageId = $page->id;
    }

    private function page(): Page
    {
        return Page::query()->findOrFail($this->pageId);
    }

    private function section(int $id): PageSection
    {
        return $this->page()->sections()->findOrFail($id);
    }

    public function edit(int $id): void
    {
        $s = $this->section($id);
        Gate::authorize('update', $this->page());
        $this->editingId = $s->id;
        $this->anchor = (string) $s->anchor;
        $this->variant = (string) $s->variant;
        $this->html = (string) ($s->data['html'] ?? '');
        $this->visible = $s->is_visible;
        $this->openToken++;
        $this->resetValidation();
        $this->dispatch('open-modal', name: 'section-form');
    }

    public function save(): void
    {
        $page = $this->page();
        Gate::authorize('update', $page);
        $section = $this->section((int) $this->editingId);
        $this->validate([
            'anchor' => ['nullable', 'regex:/^[a-z0-9-]*$/', 'max:60'],
            'variant' => ['nullable', 'string', 'max:40'],
            'html' => ['nullable', 'string', 'max:200000'],
        ], ['anchor.regex' => 'L’ancre ne contient que des minuscules, chiffres et tirets.'], ['anchor' => 'ancre', 'variant' => 'variante', 'html' => 'contenu']);

        $data = $section->data;
        if (array_key_exists('html', $data) || trim($this->html) !== '') {
            $data['html'] = HtmlSanitizer::section($this->html);
        }
        $section->fill(['anchor' => $this->anchor ?: null, 'variant' => $this->variant ?: null, 'is_visible' => $this->visible, 'data' => $data])->save();
        app(PageRevisions::class)->snapshot($page, 'Section « '.$section->type->label().' » modifiée', Auth::id());
        $this->dispatch('close-modal', name: 'section-form');
        $this->success('Section enregistrée.', 'Le site public est à jour.');
    }

    public function toggle(int $id): void
    {
        $page = $this->page();
        Gate::authorize('update', $page);
        $s = $this->section($id);
        $s->forceFill(['is_visible' => ! $s->is_visible])->save();
        app(PageRevisions::class)->snapshot($page, 'Section « '.$s->type->label().' » '.($s->is_visible ? 'affichée' : 'masquée'), Auth::id());
        $this->success($s->is_visible ? 'Section affichée.' : 'Section masquée.');
    }

    public function move(int $id, string $direction): void
    {
        $page = $this->page();
        Gate::authorize('update', $page);
        $rows = $page->sections()->orderBy('position')->get();
        $i = $rows->search(fn ($r) => $r->id === $id);
        $j = $direction === 'up' ? $i - 1 : $i + 1;
        if ($i === false || ! isset($rows[$j])) {
            return;
        }
        $a = $rows[$i];
        $b = $rows[$j];
        [$pa, $pb] = [$a->position, $b->position];
        $a->forceFill(['position' => 60000])->save(); // libère la position (unicité page + position)
        $b->forceFill(['position' => $pa])->save();
        $a->forceFill(['position' => $pb])->save();
        app(PageRevisions::class)->snapshot($page, 'Ordre des sections modifié', Auth::id());
        $this->success('Ordre modifié.');
    }

    public function restore(int $revisionId, PageRevisions $revisions): void
    {
        $page = $this->page();
        Gate::authorize('update', $page);
        $revision = $page->revisions()->findOrFail($revisionId);
        $revisions->snapshot($page, 'Avant le retour à la révision n° '.$revision->id, Auth::id());
        $revisions->restore($revision);
        $this->success('Révision restaurée.', 'La page a retrouvé son état du '.$revision->created_at?->timezone(config('app.timezone'))->format('d/m/Y à H:i').'.');
    }

    public function render(): View
    {
        $page = $this->page();

        return view('livewire.admin.pages.sections', [
            'page' => $page,
            'sections' => $page->sections()->orderBy('position')->get(),
            'revisions' => $page->revisions()->with('author')->orderByDesc('id')->limit(10)->get(),
            'canEdit' => Gate::allows('update', $page),
            'previewUrl' => Gate::allows('view', $page) ? URL::temporarySignedRoute('pages.preview', now()->addMinutes(30), ['page' => $page->id]) : null,
        ])->layout('components.layouts.admin', ['title' => 'Sections : '.$page->title, 'heading' => 'Sections de « '.$page->title.' »']);
    }
}
