<div>
    @if ($intro !== '')<p class="mb-4 max-w-[70ch] text-muted">{{ $intro }}</p>@endif

    @if ($indicators !== [])
        <dl class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($indicators as $i)
                <div class="card !p-4">
                    <dt class="text-sm text-muted">{{ $i['label'] }}</dt>
                    <dd class="flex items-center justify-between gap-2"><span class="text-2xl font-extrabold">{{ $i['value'] }}</span>
                        @isset($i['filter'])<button type="button" class="text-sm font-bold text-indigo underline" wire:click="$set('filters', {{ json_encode($i['filter']) }})">Voir<span class="sr-only"> : {{ $i['label'] }}</span></button>@endisset
                    </dd>
                </div>
            @endforeach
        </dl>
    @endif

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1 sm:max-w-sm">
            <label class="field-label" for="rl-search">Rechercher</label>
            <input class="field-input" id="rl-search" type="search" wire:model.live.debounce.400ms="search" autocomplete="off" placeholder="Référence ou e-mail exact">
        </div>
        @foreach ($filterDefs as $key => $def)
            <div>
                <label class="field-label" for="rl-f-{{ $key }}">{{ $def['label'] }}</label>
                <select class="field-input" id="rl-f-{{ $key }}" wire:model.live="filters.{{ $key }}">
                    <option value="">Tous</option>
                    @foreach ($def['options'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
            </div>
        @endforeach
        <div>
            <label class="field-label" for="rl-per">Par page</label>
            <select class="field-input" id="rl-per" wire:model.live="perPage">@foreach ([15, 30, 50] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select>
        </div>
        @if ($this->hasActiveFilters())<button type="button" class="btn btn-sm btn-line" wire:click="resetFilters">Effacer les filtres</button>@endif
        <div class="ml-auto flex flex-wrap gap-2">
            @if ($canExport)<button type="button" class="btn btn-line" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv">Exporter en CSV</button>@endif
            @if ($createUrl)<a class="btn btn-violet" href="{{ $createUrl }}" wire:navigate>{{ $createLabel }}</a>@endif
        </div>
    </div>

    @if (count($selected) > 0 && $bulkActions !== [])
        <div class="alert-box alert-info mb-3 flex flex-wrap items-center gap-3" role="region" aria-label="Actions groupées">
            <span aria-live="polite">{{ count($selected) }} sélectionné(s)</span>
            @foreach ($bulkActions as $key => $def)
                <button type="button" class="btn btn-sm btn-line" data-confirm data-call="bulk" data-args='@json([$key])' data-confirm-title="{{ $def['label'] }} ?" data-confirm-text="{{ $def['confirm'] ?? 'L’action s’applique aux éléments sélectionnés.' }}" data-confirm-button="{{ $def['label'] }}">{{ $def['label'] }}</button>
            @endforeach
        </div>
    @endif

    <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
        <table class="tbl">
            <caption class="sr-only">{{ $pageTitle }} : liste</caption>
            <thead>
            <tr>
                @if ($bulkActions !== [])<th scope="col" class="w-10"><span class="sr-only">Sélection</span></th>@endif
                @foreach ($columns as $col)
                    @php($sorted = ($col['sort'] ?? null) && $sortBy === $col['sort'])
                    <th scope="col" @if ($sorted) aria-sort="{{ $sortDir === 'desc' ? 'descending' : 'ascending' }}" @endif>
                        @if (! empty($col['sort']))<button type="button" class="font-extrabold uppercase" wire:click="sort('{{ $col['sort'] }}')">{{ $col['label'] }}<span aria-hidden="true">{{ $sorted ? ($sortDir === 'desc' ? ' ↓' : ' ↑') : '' }}</span><span class="sr-only"> : trier</span></button>
                        @else{{ $col['label'] }}@endif
                    </th>
                @endforeach
                <th scope="col"><span class="sr-only">Actions</span></th>
            </tr>
            </thead>
            <tbody>
            @forelse ($rows as $row)
                <tr wire:key="row-{{ $row->getKey() }}">
                    @if ($bulkActions !== [])<td data-label="Sélection"><input type="checkbox" class="h-5 w-5" value="{{ $row->getKey() }}" wire:model.live="selected" aria-label="Sélectionner la ligne {{ $row->getKey() }}"></td>@endif
                    @foreach ($columns as $col)
                        <td data-label="{{ $col['label'] }}"><div class="min-w-0 break-words text-right min-[1100px]:text-left">
                            @if (isset($col['badge']))
                                @php([$text, $class] = $col['badge']($row))
                                <span class="badge {{ $class }}">{{ $text }}</span>
                            @else
                                {{ $col['value']($row, $pii) }}
                            @endif
                        </div></td>
                    @endforeach
                    <td data-label="Actions"><div class="row-actions">
                        @foreach ($rowActions as $key => $def)
                            @if ($visibleFor($key, $row))<button type="button" class="btn btn-sm {{ ($def['danger'] ?? false) ? 'btn-red' : 'btn-line' }}" @if (isset($def['confirm'])) data-confirm data-call="rowAction" data-args='@json([$key, $row->getKey()])' data-confirm-level="{{ ($def['danger'] ?? false) ? 2 : 1 }}" data-confirm-title="{{ $def['label'] }} ?" data-confirm-text="{{ $def['confirm'] }}" data-confirm-button="{{ $def['label'] }}" @else wire:click="rowAction('{{ $key }}', {{ $row->getKey() }})" @endif>{{ $def['label'] }}<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endif
                        @endforeach
                        @if ($url = $urlFor($row))<a class="btn btn-sm btn-line" href="{{ $url }}" wire:navigate>Ouvrir<span class="sr-only"> la fiche {{ $row->getKey() }}</span></a>@endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) + 2 }}" class="p-8 text-center text-muted">
                    @if ($this->hasActiveFilters())Aucun résultat pour ces critères. <button type="button" class="font-bold text-indigo underline" wire:click="resetFilters">Effacer les filtres</button>
                    @else Rien à afficher pour le moment.@endif
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-admin.pager :paginator="$rows" />
</div>
