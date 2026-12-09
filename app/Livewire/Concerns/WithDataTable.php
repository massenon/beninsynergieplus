<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Liste d'administration commune (plan 7.1) : recherche, tri, filtres dans l'URL, pagination, sélection.
 * Le composant fournit `searchable()` (colonnes interrogées), `sortable()` (colonnes triables, liste blanche)
 * et appelle `applyTable($query)` ; la vue affiche les états vide / chargement.
 */
trait WithDataTable
{
    use WithPagination;

    #[Url(as: 'q', history: false)]
    public string $search = '';

    #[Url(as: 'tri', history: false)]
    public string $sortBy = '';

    #[Url(as: 'sens', history: false)]
    public string $sortDir = 'asc';

    /** @var array<string, string> */
    #[Url(as: 'f', history: false)]
    public array $filters = [];

    public int $perPage = 15;

    /** @var list<int|string> */
    public array $selected = [];

    /** @return list<string> */
    protected function searchable(): array
    {
        return [];
    }

    /** @return list<string> */
    protected function sortable(): array
    {
        return [];
    }

    protected function defaultSort(): string
    {
        return 'id';
    }

    protected function defaultSortDir(): string
    {
        return 'desc';
    }

    public function sort(string $column): void
    {
        if (! in_array($column, $this->sortable(), true)) {
            return;
        }
        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = 'asc';
        }
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    public function updatedFilters(): void
    {
        $this->resetPage();
        $this->selected = [];
    }

    public function updatedPerPage(): void
    {
        $this->perPage = in_array($this->perPage, [10, 15, 25, 50], true) ? $this->perPage : 15;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->filters = [];
        $this->resetPage();
        $this->selected = [];
    }

    /**
     * @param  Builder<Model>  $query
     * @return Builder<Model>
     */
    protected function applyTable(Builder $query): Builder
    {
        $term = trim($this->search);
        if ($term !== '' && $this->searchable() !== []) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $query->where(function (Builder $q) use ($like): void {
                foreach ($this->searchable() as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }
        $column = in_array($this->sortBy, $this->sortable(), true) ? $this->sortBy : $this->defaultSort();
        $dir = $this->sortBy !== '' && in_array($this->sortBy, $this->sortable(), true)
            ? ($this->sortDir === 'desc' ? 'desc' : 'asc')
            : $this->defaultSortDir();

        return $query->orderBy($column, $dir)->orderBy('id');
    }

    public function hasActiveFilters(): bool
    {
        return trim($this->search) !== '' || array_filter($this->filters, fn ($v) => $v !== '' && $v !== null) !== [];
    }
}
