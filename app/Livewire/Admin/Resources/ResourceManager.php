<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Resources;

use App\Livewire\Concerns\PicksMedia;
use App\Livewire\Concerns\WithDataTable;
use App\Livewire\Concerns\WithToasts;
use App\Models\Media;
use App\Services\Site\ContentReader;
use App\Support\Html\HtmlSanitizer;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Module d'édition générique (plan 7.1 et 7.5) : liste (recherche, tri, filtres, pagination, sélection), fenêtre de création / modification
 * pilotée par la définition des champs, publication, ordre, suppression logique et restauration, actions groupées.
 * Chaque module est une sous-classe qui décrit son modèle, ses colonnes et ses champs ; les droits viennent des politiques
 * (donc de ROLES_ET_PERMISSIONS) et sont revérifiés à chaque action. Les modifications sont journalisées par le modèle (LogsChanges).
 *
 * Types de champs : text, textarea, rich, select, bool, date, datetime, number, media, lines, faq, cta, agenda.
 */
abstract class ResourceManager extends Component
{
    use PicksMedia, WithDataTable, WithToasts;

    /** @var array<string, mixed> */
    public array $form = [];

    #[Locked]
    public ?int $editingId = null;

    /** Change à chaque ouverture : recrée les éditeurs de texte riche. */
    public int $openToken = 0;

    /** @return class-string<Model> */
    abstract protected function model(): string;

    abstract protected function title(): string;

    /** @return array<string, array<string, mixed>> */
    abstract protected function fields(): array;

    /** @return array<string, array<string, mixed>> clé => [label, sort?, value (Closure), badge? (Closure → [texte, classe])] */
    abstract protected function columns(): array;

    protected function intro(): string
    {
        return '';
    }

    /** Message affiché en tête lorsque l'écran ne pilote pas encore l'affichage public. */
    protected function notice(): string
    {
        return '';
    }

    protected function singular(): string
    {
        return 'élément';
    }

    protected function visibleColumn(): ?string
    {
        return $this->hasField('is_visible') ? 'is_visible' : null;
    }

    protected function positionColumn(): ?string
    {
        return $this->hasField('position') ? 'position' : null;
    }

    /** Colonnes qui délimitent l'ordre (ex. `menu`, `kind`). @return list<string> */
    protected function orderScope(): array
    {
        return [];
    }

    /** @return array<string, array{label: string, options: array<string, string>, apply: \Closure}> */
    protected function filterDefs(): array
    {
        return [];
    }

    /** @param  Builder<Model>  $query */
    protected function scopeQuery(Builder $query): void {}

    /** @param  array<string, mixed>  $attrs @return array<string, mixed> */
    protected function prepare(array $attrs, ?Model $model): array
    {
        return $attrs;
    }

    protected function afterSave(Model $model): void {}

    /** Liens supplémentaires par ligne. @return list<array{0: string, 1: string}> [libellé, adresse] */
    protected function rowLinks(Model $model): array
    {
        return [];
    }

    /** @return array<string, mixed> règles supplémentaires (unicité…) */
    protected function extraRules(?Model $model): array
    {
        return [];
    }

    /** Motif de refus de suppression, ou null. */
    protected function deletionBlock(Model $model): ?string
    {
        return null;
    }

    protected function defaults(): array
    {
        return [];
    }

    /** Liste en lecture seule (messages, adhésions, abonnés : leur traitement est la phase 8). */
    protected function readOnly(): bool
    {
        return false;
    }

    protected function useSoftDeletes(): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($this->model()), true);
    }

    protected function hasField(string $name): bool
    {
        return array_key_exists($name, $this->fields());
    }

    protected function defaultSort(): string
    {
        return $this->positionColumn() ?? 'id';
    }

    protected function defaultSortDir(): string
    {
        return $this->positionColumn() ? 'asc' : 'desc';
    }

    protected function sortable(): array
    {
        return array_values(array_filter(array_map(fn ($c) => $c['sort'] ?? null, $this->columns())));
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', $this->model());
        $this->filters = array_intersect_key($this->filters, $this->filterDefs() + ['trashed' => 1]);
    }

    /** @return Builder<Model> */
    protected function query(): Builder
    {
        $class = $this->model();
        /** @var Builder<Model> $query */
        $query = $class::query();
        $this->scopeQuery($query);
        if ($this->useSoftDeletes()) {
            ($this->filters['trashed'] ?? '') === 'trashed' ? $query->onlyTrashed() : $query->withoutTrashed();
        }
        foreach ($this->filterDefs() as $key => $def) {
            $value = $this->filters[$key] ?? '';
            if ($value !== '' && array_key_exists($value, $def['options'])) {
                ($def['apply'])($query, $value);
            }
        }

        return $this->applyTable($query);
    }

    // ---------------------------------------------------------------- formulaire

    protected function blank(): array
    {
        $form = [];
        foreach ($this->fields() as $name => $def) {
            $form[$name] = match ($def['type']) {
                'bool' => (bool) ($def['default'] ?? false),
                'media' => null,
                'number' => $def['default'] ?? '',
                default => $def['default'] ?? '',
            };
        }

        return array_replace($form, $this->defaults());
    }

    public function create(): void
    {
        $this->readOnly() && throw new AuthorizationException;
        Gate::authorize('create', $this->model());
        $this->editingId = null;
        $this->form = $this->blank();
        $this->openForm();
    }

    public function edit(int $id): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('update', $model);
        $this->editingId = $model->getKey();
        $this->form = $this->toForm($model);
        $this->openForm();
    }

    private function openForm(): void
    {
        $this->resetValidation();
        $this->openToken++;
        $this->dispatch('open-modal', name: 'resource-form');
    }

    protected function find(int $id): Model
    {
        $class = $this->model();
        $query = $class::query();
        if ($this->useSoftDeletes()) {
            $query->withTrashed();
        }

        return $query->findOrFail($id);
    }

    /** @return array<string, mixed> */
    protected function toForm(Model $model): array
    {
        $form = [];
        foreach ($this->fields() as $name => $def) {
            $value = $model->getAttribute($name);
            $form[$name] = match ($def['type']) {
                'bool' => (bool) $value,
                'select' => $value instanceof \BackedEnum ? $value->value : (string) ($value ?? ''),
                'date' => $value?->format('Y-m-d') ?? '',
                'datetime' => $value?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? '',
                'media' => $value ? (int) $value : null,
                'number' => $value === null ? '' : (string) $value,
                'lines' => implode("\n", array_map('strval', (array) $value)),
                'faq' => collect((array) $value)->map(fn ($q) => ($q['question'] ?? '')."\n".($q['answer'] ?? ''))->implode("\n\n"),
                'cta' => collect((array) $value)->map(fn ($c) => ($c['label'] ?? '').' | '.($c['url'] ?? '').' | '.($c['style'] ?? ''))->implode("\n"),
                'agenda' => $this->agendaToText((array) $value),
                default => (string) ($value ?? ''),
            };
        }

        return $form;
    }

    /** @param array<string, mixed> $v */
    private function agendaToText(array $v): string
    {
        if ($v === []) {
            return '';
        }

        return trim((string) ($v['title'] ?? ''))."\n".implode("\n", array_map('strval', (array) ($v['items'] ?? [])));
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $rules = [];
        foreach ($this->fields() as $name => $def) {
            $r = (array) ($def['rules'] ?? []);
            $required = (bool) ($def['required'] ?? false);
            $base = match ($def['type']) {
                'text' => ['string', 'max:'.($def['max'] ?? 255)],
                'textarea', 'rich', 'lines', 'faq', 'cta', 'agenda' => ['string', 'max:'.($def['max'] ?? 20000)],
                'bool' => ['boolean'],
                'date' => ['date'],
                'datetime' => ['date'],
                'number' => ['integer', 'min:'.($def['min'] ?? 0), 'max:'.($def['maxvalue'] ?? 4294967295)],
                'media' => ['integer', 'exists:media,id'],
                'select' => ['string', Rule::in(array_map('strval', array_keys($this->options($def))))],
                default => [],
            };
            $rules['form.'.$name] = array_merge([$required ? 'required' : 'nullable'], $base, $r);
        }

        return array_replace($rules, $this->extraRules($this->editingId ? $this->find($this->editingId) : null));
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $names = [];
        foreach ($this->fields() as $name => $def) {
            $names['form.'.$name] = mb_strtolower($def['label']);
        }

        return $names;
    }

    /** @param array<string, mixed> $def @return array<string, string> */
    protected function options(array $def): array
    {
        $o = $def['options'] ?? [];

        return $o instanceof \Closure ? $o() : $o;
    }

    public function save(): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->editingId ? $this->find($this->editingId) : null;
        $model === null ? Gate::authorize('create', $this->model()) : Gate::authorize('update', $model);

        $this->validate($this->rules(), [], $this->validationAttributes());

        $attrs = $this->fromForm();

        if (array_key_exists('status', $attrs)) {
            $probe = $model ?? new ($this->model());
            if (in_array($attrs['status'], ['published', 'scheduled'], true) && ! Gate::allows('publish', $probe)) {
                $this->addError('form.status', 'Votre rôle ne permet pas de publier : choisissez « Brouillon ».');

                return;
            }
            if ($attrs['status'] === 'scheduled' && (empty($attrs['published_at']) || $attrs['published_at']->isPast())) {
                $this->addError('form.published_at', 'Choisissez une date de publication future.');

                return;
            }
            if ($attrs['status'] === 'published' && empty($attrs['published_at'])) {
                $attrs['published_at'] = now();
            }
        }

        $attrs = $this->prepare($attrs, $model);
        $saved = $model ?? new ($this->model());
        $saved->fill($attrs);
        if ($model === null && $this->positionColumn() && (int) ($attrs['position'] ?? 0) === 0) {
            $saved->setAttribute('position', $this->nextPosition($attrs));
        }
        try {
            $saved->save();
        } catch (ValidationException $e) { // règles portées par le modèle (ex. redirections)
            foreach ($e->errors() as $key => $messages) {
                $this->addError('form.'.$key, $messages[0]);
            }

            return;
        }
        $this->afterSave($saved);

        $this->dispatch('close-modal', name: 'resource-form');
        $this->success($model === null ? ucfirst($this->singular()).' créé.' : ucfirst($this->singular()).' enregistré.');
        $this->editingId = null;
    }

    /** @return array<string, mixed> */
    protected function fromForm(): array
    {
        $attrs = [];
        foreach ($this->fields() as $name => $def) {
            $v = $this->form[$name] ?? null;
            $attrs[$name] = match ($def['type']) {
                'bool' => (bool) $v,
                'number' => $v === '' || $v === null ? ($def['null'] ?? true ? null : 0) : (int) $v,
                'media' => $v ? (int) $v : null,
                'select' => ($v === '' || $v === null) ? null : (isset($def['cast_int']) ? (int) $v : (string) $v),
                'date' => blank($v) ? null : $v,
                'datetime' => blank($v) ? null : Carbon::parse($v, config('app.timezone'))->utc(),
                'rich' => ($c = HtmlSanitizer::rich((string) $v)) === '' || HtmlSanitizer::text($c) === '' ? null : $c,
                'lines' => ($l = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $v) ?: []), fn ($x) => $x !== ''))) === [] ? null : $l,
                'faq' => $this->parseFaq((string) $v),
                'cta' => $this->parseCta((string) $v),
                'agenda' => $this->parseAgenda((string) $v),
                'text' => ($t = trim((string) $v)) === '' ? (($def['null'] ?? true) ? null : '') : $t,
                default => ($t = trim((string) $v)) === '' ? (($def['null'] ?? true) ? null : '') : $t,
            };
        }

        return $attrs;
    }

    /** @return list<array{question: string, answer: string}>|null */
    private function parseFaq(string $v): ?array
    {
        $out = [];
        foreach (preg_split('/\R{2,}/', trim($v)) ?: [] as $block) {
            $lines = preg_split('/\R/', trim($block)) ?: [];
            $q = trim((string) array_shift($lines));
            $a = trim(implode(' ', $lines));
            if ($q !== '' && $a !== '') {
                $out[] = ['question' => $q, 'answer' => $a];
            }
        }

        return $out === [] ? null : $out;
    }

    /** @return list<array{label: string, url: string, style: string}>|null */
    private function parseCta(string $v): ?array
    {
        $out = [];
        foreach (preg_split('/\R/', trim($v)) ?: [] as $line) {
            [$label, $url, $style] = array_pad(array_map('trim', explode('|', $line, 3)), 3, '');
            if ($label !== '' && $url !== '') {
                $out[] = ['label' => $label, 'url' => $url, 'style' => $style !== '' ? $style : 'violet'];
            }
        }

        return $out === [] ? null : $out;
    }

    /** @return array{title: string, items: list<string>}|null */
    private function parseAgenda(string $v): ?array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', trim($v)) ?: []), fn ($x) => $x !== ''));
        if ($lines === []) {
            return null;
        }
        $title = (string) array_shift($lines);

        return ['title' => $title, 'items' => $lines];
    }

    /** @param array<string, mixed> $attrs */
    private function nextPosition(array $attrs): int
    {
        $class = $this->model();
        $q = $class::query();
        foreach ($this->orderScope() as $col) {
            $q->where($col, $attrs[$col] ?? null);
        }

        return (int) $q->max($this->positionColumn()) + 1;
    }

    // ---------------------------------------------------------------- actions de ligne

    public function toggleVisible(int $id): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('update', $model);
        $col = $this->visibleColumn();
        if ($col === null) {
            return;
        }
        $model->forceFill([$col => ! $model->getAttribute($col)])->save();
        $this->success($model->getAttribute($col) ? 'Élément affiché.' : 'Élément masqué.');
    }

    public function publish(int $id): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('publish', $model);
        $status = $model->getAttribute('status');
        $current = $status instanceof \BackedEnum ? $status->value : (string) $status;
        if ($current === 'published') {
            $model->forceFill(['status' => 'draft'])->save();
            $this->success('Contenu dépublié.', 'Il n’est plus visible sur le site.');

            return;
        }
        $model->forceFill(['status' => 'published', 'published_at' => $model->getAttribute('published_at') && $model->getAttribute('published_at')->isPast() ? $model->getAttribute('published_at') : now()])->save();
        $this->success('Contenu publié.', 'Il est visible sur le site.');
    }

    public function move(int $id, string $direction): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('update', $model);
        $col = $this->positionColumn();
        if ($col === null || ! in_array($direction, ['up', 'down'], true)) {
            return;
        }
        $class = $this->model();
        $scope = fn () => tap($class::query(), function ($q) use ($model): void {
            foreach ($this->orderScope() as $c) {
                $q->where($c, $model->getAttribute($c) instanceof \BackedEnum ? $model->getAttribute($c)->value : $model->getAttribute($c));
            }
            if ($this->useSoftDeletes()) {
                $q->withoutTrashed();
            }
        });
        $rows = $scope()->orderBy($col)->orderBy('id')->get(['id', $col]);
        foreach ($rows->values() as $i => $r) { // renumérote pour lever les égalités
            if ((int) $r->{$col} !== $i + 1) {
                $class::query()->whereKey($r->id)->update([$col => $i + 1]);
                $r->{$col} = $i + 1;
            }
        }
        $index = $rows->search(fn ($r) => (int) $r->id === $model->getKey());
        $swap = $direction === 'up' ? $index - 1 : $index + 1;
        if ($index === false || ! isset($rows[$swap])) {
            return;
        }
        $a = $rows[$index];
        $b = $rows[$swap];
        $class::query()->whereKey($a->id)->update([$col => $b->{$col}]);
        $class::query()->whereKey($b->id)->update([$col => $a->{$col}]);
        // La mise à jour en masse ne déclenche pas les événements : on invalide le cache public et on journalise
        ContentReader::flush();
        activity('content')->causedBy(auth()->user())->performedOn($model)->event('updated')->log('Ordre modifié');
        $this->success('Ordre modifié.');
    }

    public function remove(int $id): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('delete', $model);
        if ($reason = $this->deletionBlock($model)) {
            $this->failure('Suppression impossible.', $reason);

            return;
        }
        $model->delete();
        $this->success(ucfirst($this->singular()).' supprimé.', $this->useSoftDeletes() ? 'Il peut être restauré depuis le filtre « Supprimés ».' : '');
    }

    public function restore(int $id): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $model = $this->find($id);
        Gate::authorize('restore', $model);
        $model->restore();
        $this->success(ucfirst($this->singular()).' restauré.');
    }

    // ---------------------------------------------------------------- actions groupées

    /** @return list<int> */
    private function selectedIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->selected)));
    }

    public function bulkRemove(): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $n = 0;
        foreach ($this->selectedIds() as $id) {
            $model = $this->find($id);
            if (! Gate::allows('delete', $model) || $this->deletionBlock($model) || (method_exists($model, 'trashed') && $model->trashed())) {
                continue;
            }
            $model->delete();
            $n++;
        }
        $this->selected = [];
        $n > 0 ? $this->success($n.' élément(s) supprimé(s).') : $this->failure('Rien n’a été supprimé.', 'Droits insuffisants ou éléments utilisés ailleurs.');
    }

    public function bulkVisible(bool $visible): void
    {
        $this->readOnly() && throw new AuthorizationException;
        $col = $this->visibleColumn();
        $n = 0;
        if ($col !== null) {
            foreach ($this->selectedIds() as $id) {
                $model = $this->find($id);
                if (Gate::allows('update', $model)) {
                    $model->forceFill([$col => $visible])->save();
                    $n++;
                }
            }
        }
        $this->selected = [];
        $this->success($n.' élément(s) '.($visible ? 'affiché(s)' : 'masqué(s)').'.');
    }

    public function render(): View
    {
        $rows = $this->query()->paginate($this->perPage);
        $media = [];
        foreach ($this->fields() as $name => $def) {
            if ($def['type'] === 'media' && ! empty($this->form[$name])) {
                $media[$name] = Media::query()->find($this->form[$name]);
            }
        }

        return view('livewire.admin.resources.manager', [
            'rows' => $rows,
            'columns' => $this->columns(),
            'fieldDefs' => $this->fields(),
            'filterDefs' => $this->filterDefs(),
            'selectedMedia' => $media,
            'pickerItems' => $this->pickerMedia(),
            'canCreate' => ! $this->readOnly() && Gate::allows('create', $this->model()),
            'readOnly' => $this->readOnly(),
            'softDeletes' => $this->useSoftDeletes(),
            'visibleCol' => $this->visibleColumn(),
            'positionCol' => $this->positionColumn(),
            'hasStatus' => $this->hasField('status'),
            'singular' => $this->singular(),
            'intro' => $this->intro(),
            'notice' => $this->notice(),
            'resolve' => fn (array $def) => $this->options($def),
            'links' => fn (Model $m) => $this->rowLinks($m),
        ])->layout('components.layouts.admin', ['title' => $this->title()]);
    }
}
