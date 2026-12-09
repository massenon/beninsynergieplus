<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Page;
use App\Services\Content\PageRevisions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Pages : liste, informations générales, publication programmée. Les sections se modifient dans l'éditeur de sections. */
class Pages extends ResourceManager
{
    protected function model(): string
    {
        return Page::class;
    }

    protected function title(): string
    {
        return 'Pages et sections';
    }

    protected function singular(): string
    {
        return 'page';
    }

    protected function intro(): string
    {
        return 'Pages du site. « Sections » ouvre l’éditeur du contenu, avec aperçu et révisions. Les pages système (accueil, 404) ne peuvent pas être supprimées.';
    }

    protected function searchable(): array
    {
        return ['title', 'slug', 'h1'];
    }

    protected function defaultSort(): string
    {
        return 'id';
    }

    protected function defaultSortDir(): string
    {
        return 'asc';
    }

    protected function filterDefs(): array
    {
        return ['status' => ['label' => 'Statut', 'options' => collect(PublicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)]];
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Titre', 'sort' => 'title', 'value' => fn (Page $p) => $p->title],
            'slug' => ['label' => 'Adresse', 'sort' => 'slug', 'value' => fn (Page $p) => '/'.$p->slug],
            'sections' => ['label' => 'Sections', 'value' => fn (Page $p) => (string) $p->sections()->count()],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (Page $p) => [$p->status->label(), match ($p->status) {
                PublicationStatus::Published => 'badge-ok', PublicationStatus::Scheduled => 'badge-info', PublicationStatus::Draft => 'badge-warn', default => 'badge-neutral'
            }]],
        ];
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Titre', 'type' => 'text', 'required' => true, 'max' => 160],
            'slug' => ['label' => 'Adresse (slug)', 'type' => 'text', 'max' => 120, 'help' => 'Laissez vide pour la créer à partir du titre. Sans effet sur une page système.'],
            'h1' => ['label' => 'Titre principal (H1)', 'type' => 'text', 'max' => 190],
            'lead' => ['label' => 'Introduction', 'type' => 'textarea', 'rows' => 3, 'max' => 1000],
            'breadcrumb_label' => ['label' => 'Libellé du fil d’Ariane', 'type' => 'text', 'max' => 120],
            'template' => ['label' => 'Gabarit', 'type' => 'select', 'required' => true, 'options' => ['refonte' => 'Refonte', 'site' => 'Site']],
            'hero_media_id' => ['label' => 'Image d’en-tête', 'type' => 'media'],
            'status' => ['label' => 'Statut', 'type' => 'select', 'required' => true, 'options' => ['draft' => 'Brouillon', 'scheduled' => 'Programmé', 'published' => 'Publié', 'archived' => 'Archivé']],
            'published_at' => ['label' => 'Date de publication', 'type' => 'datetime', 'help' => 'Pour « Programmé » : la page apparaît à cette date.'],
        ];
    }

    protected function defaults(): array
    {
        return ['template' => 'refonte', 'status' => 'draft'];
    }

    protected function extraRules(?Model $model): array
    {
        $reserved = implode(',', config('besyp.reserved_slugs'));

        return ['form.slug' => $model?->is_system ? ['nullable'] : ['nullable', 'regex:/^[a-z0-9-]+$/', 'not_in:'.$reserved, Rule::unique('pages', 'slug')->ignore($model?->getKey())]];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        if ($model?->is_system) {
            unset($attrs['slug']);
        } else {
            $attrs['slug'] = $attrs['slug'] ?: Str::slug((string) $attrs['title']);
            if ($model === null) {
                $attrs['key'] = $attrs['slug'];
            }
        }
        $attrs['updated_by'] = Auth::id();

        return $attrs;
    }

    protected function afterSave(Model $model): void
    {
        app(PageRevisions::class)->snapshot($model, 'Informations de la page enregistrées', Auth::id());
    }

    protected function rowLinks(Model $model): array
    {
        return [['Sections', route('admin.pages.sections', $model)]];
    }

    protected function deletionBlock(Model $model): ?string
    {
        return $model->is_system ? 'Une page système ne peut pas être supprimée.' : null;
    }
}
