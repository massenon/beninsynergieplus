<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Livewire\Concerns\ConfirmsPassword;
use App\Livewire\Concerns\WithDataTable;
use App\Livewire\Concerns\WithToasts;
use App\Services\Admin\ExportTokens;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Liste de la relation (adhésions, membres, messages, abonnés, demandes de droits) : table réactive commune (FR-ADM-COM-TBL) avec
 * recherche (référence ou e-mail EXACT par empreinte, COM-TBL-01), tri, filtres dans l'URL, pagination, sélection et actions groupées,
 * indicateurs en tête et export CSV sécurisé. La même requête alimente la liste et l'export (COM-TBL-09, DASH-AC-01).
 * Chaque action revérifie la permission côté serveur ; les identifiants envoyés par le navigateur sont recoupés avec la requête filtrée.
 */
#[Layout('components.layouts.admin')]
abstract class RelationList extends Component
{
    use ConfirmsPassword;
    use WithDataTable;
    use WithToasts;

    /** Clé d'export (ExportRegistry). */
    abstract public static function kind(): string;

    /**
     * @param  array<string, string>  $filters
     * @return Builder<Model>
     */
    abstract public static function newQuery(array $filters, string $search): Builder;

    abstract protected function title(): string;

    abstract protected function viewPermission(): string;

    /** @return array<string, array{label: string, sort?: string, value?: callable, badge?: callable}> */
    abstract protected function columns(): array;

    /** @return list<string> */
    abstract public static function exportHeaders(): array;

    /** @return list<mixed> */
    abstract public static function exportRow(Model $model, bool $pii): array;

    /**
     * Requête de l'EXPORT (par défaut celle de la liste ; une liste peut la restreindre, ex. inscrits confirmés seulement).
     *
     * @param  array<string, string>  $filters
     * @return Builder<Model>
     */
    public static function exportQuery(array $filters, string $search): Builder
    {
        return static::newQuery($filters, $search);
    }

    protected function intro(): string
    {
        return '';
    }

    /** @return array<string, array{label: string, options: array<string, string>}> */
    protected function filterDefs(): array
    {
        return [];
    }

    /** @return list<array{label: string, value: int|string, filter?: array<string, string>}> */
    protected function indicators(): array
    {
        return [];
    }

    /** @return array<string, array{label: string, permission: string, confirm?: string}> méthode `bulk<Clé>` => définition */
    protected function bulkActions(): array
    {
        return [];
    }

    protected function exportPermission(): ?string
    {
        return null;
    }

    /**
     * Actions par ligne : clé => [libellé, permission, confirmation (facultative), niveau 2 = destructif]. Méthode `row<Clé>(Model)`.
     *
     * @return array<string, array{label: string, permission: string, confirm?: string, danger?: bool}>
     */
    protected function rowActions(): array
    {
        return [];
    }

    protected function rowActionVisible(string $key, Model $model): bool
    {
        return true;
    }

    public function rowAction(string $key, int $id): void
    {
        $def = $this->rowActions()[$key] ?? null;
        abort_unless($def !== null && Gate::allows($def['permission']), 403);
        $model = $this->filtered()->whereKey($id)->firstOrFail();
        abort_unless($this->rowActionVisible($key, $model), 403);
        $this->{'row'.ucfirst($key)}($model);
    }

    protected function rowUrl(Model $model): ?string
    {
        return null;
    }

    protected function createUrl(): ?string
    {
        return null;
    }

    protected function createLabel(): string
    {
        return 'Ajouter';
    }

    protected function createPermission(): ?string
    {
        return null;
    }

    public function sortable(): array
    {
        return array_values(array_filter(array_map(fn (array $c): ?string => $c['sort'] ?? null, $this->columns())));
    }

    public function mount(): void
    {
        Gate::authorize($this->viewPermission());
    }

    public function hydrate(): void
    {
        Gate::authorize($this->viewPermission());
    }

    /** @return Builder<Model> */
    protected function filtered(): Builder
    {
        return static::newQuery($this->filters, $this->search);
    }

    /** @return Builder<Model> */
    protected function listQuery(): Builder
    {
        $query = $this->filtered();
        $column = in_array($this->sortBy, $this->sortable(), true) ? $this->sortBy : $this->defaultSort();
        $dir = $this->sortBy !== '' && in_array($this->sortBy, $this->sortable(), true) ? ($this->sortDir === 'desc' ? 'desc' : 'asc') : $this->defaultSortDir();

        return $query->orderBy($column, $dir)->orderBy('id', 'desc');
    }

    /** Export CSV : permission, mot de passe récent, puis adresse signée à usage unique. */
    public function exportCsv(): void
    {
        $permission = $this->exportPermission();
        abort_unless($permission !== null && Gate::allows($permission), 403);
        if (! $this->requirePassword('exportCsv')) {
            return;
        }
        $url = app(ExportTokens::class)->issue(auth()->user(), static::kind(), ['filters' => $this->filters, 'search' => $this->search]);
        $this->success('Export prêt', 'Le téléchargement démarre ; le lien n’est valable que 10 minutes et une seule fois.');
        $this->redirect($url);
    }

    /** @return list<string> */
    protected function sensitiveActions(): array
    {
        return ['exportCsv'];
    }

    public function bulk(string $key): void
    {
        $def = $this->bulkActions()[$key] ?? null;
        abort_unless($def !== null && Gate::allows($def['permission']), 403);
        $ids = array_values(array_filter(array_map('intval', $this->selected)));
        if ($ids === []) {
            return;
        }
        // Recoupement : seuls les éléments de la requête filtrée (donc autorisés) sont touchés.
        $models = $this->filtered()->whereKey($ids)->get();
        $method = 'bulk'.ucfirst($key);
        $done = $this->{$method}($models);
        $this->selected = [];
        $this->success($done.' élément(s) traité(s)');
    }

    public function render(): View
    {
        $pii = Gate::allows('members.view_pii');
        $rows = $this->listQuery()->paginate($this->perPage);

        return view('livewire.admin.lists.relation-list', [
            'rows' => $rows, 'columns' => $this->columns(), 'filterDefs' => $this->filterDefs(), 'indicators' => $this->indicators(),
            'bulkActions' => collect($this->bulkActions())->filter(fn ($d) => Gate::allows($d['permission']))->all(),
            'canExport' => $this->exportPermission() !== null && Gate::allows($this->exportPermission()),
            'intro' => $this->intro(), 'pageTitle' => $this->title(), 'pii' => $pii,
            'createUrl' => $this->createPermission() !== null && Gate::allows($this->createPermission()) ? $this->createUrl() : null,
            'createLabel' => $this->createLabel(),
            'urlFor' => fn (Model $m): ?string => $this->rowUrl($m),
            'rowActions' => collect($this->rowActions())->filter(fn ($d) => Gate::allows($d['permission']))->all(),
            'visibleFor' => fn (string $key, Model $m): bool => $this->rowActionVisible($key, $m),
        ])->title($this->title());
    }
}
