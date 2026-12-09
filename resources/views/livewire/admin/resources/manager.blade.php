<div>
    @if ($intro !== '')<p class="mb-4 max-w-[70ch] text-muted">{{ $intro }}</p>@endif
    @if ($notice !== '')<p class="alert-box alert-info mb-4 max-w-[78ch]" role="note">{{ $notice }}</p>@endif

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1 sm:max-w-sm">
            <label class="field-label" for="rm-search">Rechercher</label>
            <input class="field-input" id="rm-search" type="search" wire:model.live.debounce.400ms="search" autocomplete="off">
        </div>
        @foreach ($filterDefs as $key => $def)
            <div>
                <label class="field-label" for="rm-f-{{ $key }}">{{ $def['label'] }}</label>
                <select class="field-input" id="rm-f-{{ $key }}" wire:model.live="filters.{{ $key }}">
                    <option value="">Tous</option>
                    @foreach ($def['options'] as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
            </div>
        @endforeach
        @if ($softDeletes)
            <div>
                <label class="field-label" for="rm-f-trashed">Affichage</label>
                <select class="field-input" id="rm-f-trashed" wire:model.live="filters.trashed"><option value="">Actifs</option><option value="trashed">Supprimés</option></select>
            </div>
        @endif
        <div>
            <label class="field-label" for="rm-per">Par page</label>
            <select class="field-input" id="rm-per" wire:model.live="perPage">@foreach ([10, 15, 25, 50] as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach</select>
        </div>
        @if ($this->hasActiveFilters())<button type="button" class="btn btn-sm btn-line" wire:click="resetFilters">Effacer les filtres</button>@endif
        @if ($canCreate)<button type="button" class="btn btn-violet ml-auto" wire:click="create">Ajouter<span class="sr-only"> : {{ $singular }}</span></button>@endif
    </div>

    @if (count($selected) > 0)
        <div class="alert-box alert-info mb-3 flex flex-wrap items-center gap-3" role="region" aria-label="Actions groupées">
            <span aria-live="polite">{{ count($selected) }} sélectionné(s)</span>
            @if ($visibleCol)
                <button type="button" class="btn btn-sm btn-line" wire:click="bulkVisible(true)">Afficher</button>
                <button type="button" class="btn btn-sm btn-line" wire:click="bulkVisible(false)">Masquer</button>
            @endif
            <button type="button" class="btn btn-sm btn-red" data-confirm data-call="bulkRemove" data-confirm-level="2" data-confirm-title="Supprimer les éléments sélectionnés ?" data-confirm-text="Ils seront retirés du site. @if ($softDeletes)Vous pourrez les restaurer.@endif" data-confirm-button="Supprimer">Supprimer</button>
        </div>
    @endif

    <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
        <table class="tbl">
            <caption class="sr-only">{{ $singular }} : liste</caption>
            <thead>
            <tr>
                <th scope="col" class="w-10"><span class="sr-only">Sélection</span></th>
                @foreach ($columns as $key => $col)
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
                    <td data-label="Sélection">@unless ($readOnly)<input type="checkbox" class="h-5 w-5" value="{{ $row->getKey() }}" wire:model.live="selected" aria-label="Sélectionner la ligne {{ $row->getKey() }}">@endunless</td>
                    @foreach ($columns as $key => $col)
                        <td data-label="{{ $col['label'] }}"><div class="min-w-0 break-words text-right min-[1100px]:text-left">
                            @if (isset($col['badge']))
                                @php([$text, $class] = $col['badge']($row))
                                <span class="badge {{ $class }}">{{ $text }}</span>
                            @else
                                {{ $col['value']($row) }}
                            @endif
                        </div></td>
                    @endforeach
                    <td data-label="Actions"><div class="row-actions">
                        @if (! $readOnly)
                        @if (method_exists($row, 'trashed') && $row->trashed())
                            @can('restore', $row)<button type="button" class="btn btn-sm btn-line" wire:click="restore({{ $row->getKey() }})">Restaurer<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endcan
                        @else
                            @foreach ($links($row) as [$linkLabel, $linkUrl])<a class="btn btn-sm btn-line" href="{{ $linkUrl }}" wire:navigate>{{ $linkLabel }}<span class="sr-only"> la ligne {{ $row->getKey() }}</span></a>@endforeach
                            @can('update', $row)<button type="button" class="btn btn-sm btn-line" wire:click="edit({{ $row->getKey() }})">Modifier<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endcan
                            @if ($hasStatus)
                                @can('publish', $row)<button type="button" class="btn btn-sm btn-violet" wire:click="publish({{ $row->getKey() }})">{{ ($row->status?->value ?? $row->status) === 'published' ? 'Dépublier' : 'Publier' }}<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endcan
                            @endif
                            @if ($visibleCol)
                                @can('update', $row)<button type="button" class="btn btn-sm btn-line" wire:click="toggleVisible({{ $row->getKey() }})" aria-pressed="{{ $row->{$visibleCol} ? 'true' : 'false' }}">{{ $row->{$visibleCol} ? 'Masquer' : 'Afficher' }}<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endcan
                            @endif
                            @if ($positionCol && $sortBy === '')
                                @can('update', $row)
                                    <button type="button" class="btn btn-sm btn-line" wire:click="move({{ $row->getKey() }}, 'up')" aria-label="Monter la ligne {{ $row->getKey() }}">↑</button>
                                    <button type="button" class="btn btn-sm btn-line" wire:click="move({{ $row->getKey() }}, 'down')" aria-label="Descendre la ligne {{ $row->getKey() }}">↓</button>
                                @endcan
                            @endif
                            @can('delete', $row)<button type="button" class="btn btn-sm btn-red" data-confirm data-call="remove" data-args="[{{ $row->getKey() }}]" data-confirm-level="2" data-confirm-title="Supprimer cet élément ?" data-confirm-text="@if ($softDeletes)Il sera retiré du site et pourra être restauré.@else Cette action est définitive.@endif" data-confirm-button="Supprimer">Supprimer<span class="sr-only"> la ligne {{ $row->getKey() }}</span></button>@endcan
                        @endif
                        @endif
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

    {{-- Création / modification --}}
    <x-admin.modal name="resource-form" :title="($editingId ? 'Modifier : ' : 'Ajouter : ').$singular" size="lg">
        <form wire:submit="save" id="resource-form" novalidate wire:key="form-{{ $openToken }}">
            @foreach ($fieldDefs as $name => $def)
                @php($id = 'rf-'.$name)
                @php($err = $errors->has('form.'.$name))
                @php($help = $def['help'] ?? null)
                @php($desc = trim(($help ? "$id-help " : '').($err ? "$id-error" : '')))
                <div class="mb-4" wire:key="field-{{ $openToken }}-{{ $name }}">
                    @if ($def['type'] === 'bool')
                        <label class="inline-flex min-h-12 items-center gap-3 font-bold" for="{{ $id }}"><input type="checkbox" id="{{ $id }}" class="h-5 w-5" wire:model="form.{{ $name }}" @if ($desc !== '') aria-describedby="{{ $desc }}" @endif>{{ $def['label'] }}</label>
                    @else
                        <label class="field-label" for="{{ $id }}">{{ $def['label'] }}@if ($def['required'] ?? false) <span class="font-normal text-muted">(obligatoire)</span>@endif</label>
                        @switch($def['type'])
                            @case('textarea')
                            @case('lines')
                            @case('faq')
                            @case('cta')
                            @case('agenda')
                                <textarea class="field-input" id="{{ $id }}" rows="{{ $def['rows'] ?? 4 }}" wire:model="form.{{ $name }}" @if ($desc !== '') aria-describedby="{{ $desc }}" @endif @if ($err) aria-invalid="true" @endif></textarea>
                                @break
                            @case('rich')
                                <div class="rich" data-rich>
                                    <div class="rich__bar" role="toolbar" aria-label="Mise en forme de {{ $def['label'] }}">
                                        <button type="button" data-cmd="bold" aria-label="Gras"><strong>G</strong></button>
                                        <button type="button" data-cmd="italic" aria-label="Italique"><em>I</em></button>
                                        <button type="button" data-cmd="formatBlock" data-arg="h2" aria-label="Titre">T2</button>
                                        <button type="button" data-cmd="formatBlock" data-arg="h3" aria-label="Sous-titre">T3</button>
                                        <button type="button" data-cmd="formatBlock" data-arg="p" aria-label="Paragraphe">¶</button>
                                        <button type="button" data-cmd="insertUnorderedList" aria-label="Liste à puces">•</button>
                                        <button type="button" data-cmd="insertOrderedList" aria-label="Liste numérotée">1.</button>
                                        <button type="button" data-cmd="formatBlock" data-arg="blockquote" aria-label="Citation">“</button>
                                        <button type="button" data-link aria-label="Lien">Lien</button>
                                        <button type="button" data-cmd="removeFormat" aria-label="Effacer la mise en forme">✕</button>
                                    </div>
                                    <div class="rich__area field-input" id="{{ $id }}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $def['label'] }}" wire:ignore>{!! \App\Support\Html\HtmlSanitizer::rich((string) ($form[$name] ?? '')) !!}</div>
                                    <textarea class="sr-only" tabindex="-1" aria-hidden="true" data-rich-input wire:model="form.{{ $name }}"></textarea>
                                </div>
                                @break
                            @case('select')
                                <select class="field-input" id="{{ $id }}" wire:model="form.{{ $name }}" @if ($desc !== '') aria-describedby="{{ $desc }}" @endif @if ($err) aria-invalid="true" @endif>
                                    @unless ($def['required'] ?? false)<option value="">—</option>@endunless
                                    @foreach ($resolve($def) as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                </select>
                                @break
                            @case('media')
                                <div class="flex flex-wrap items-center gap-3">
                                    @if (($m = $selectedMedia[$name] ?? null))<img src="{{ $m->publicUrl() }}" alt="" class="h-16 w-16 rounded-xl object-cover" width="64" height="64"><span class="text-sm">{{ $m->title }}</span>@else<span class="text-sm text-muted">Aucun média</span>@endif
                                    <button type="button" class="btn btn-sm btn-line" wire:click="openPicker('{{ $name }}')" id="{{ $id }}">Choisir un média<span class="sr-only"> : {{ $def['label'] }}</span></button>
                                    @if (! empty($form[$name]))<button type="button" class="btn btn-sm btn-line" wire:click="clearMedia('{{ $name }}')">Retirer</button>@endif
                                </div>
                                @break
                            @default
                                @php($t = match ($def['type']) { 'number' => 'number', 'date' => 'date', 'datetime' => 'datetime-local', default => ($def['input'] ?? 'text') })
                                <input class="field-input" id="{{ $id }}" type="{{ $t }}" wire:model="form.{{ $name }}" @if ($desc !== '') aria-describedby="{{ $desc }}" @endif @if ($err) aria-invalid="true" @endif @if (isset($def['maxlength'])) maxlength="{{ $def['maxlength'] }}" @endif>
                        @endswitch
                    @endif
                    @if ($help)<p class="field-help" id="{{ $id }}-help">{{ $help }}</p>@endif
                    @error('form.'.$name)<p class="field-error" id="{{ $id }}-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="resource-form" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>
        </x-slot:footer>
    </x-admin.modal>

    {{-- Sélecteur de médias --}}
    <x-admin.modal name="media-picker" title="Choisir un média" size="lg">
        <label class="field-label" for="mp-search">Rechercher un média</label>
        <input class="field-input mb-4" id="mp-search" type="search" wire:model.live.debounce.400ms="pickerSearch">
        <ul class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse ($pickerItems as $m)
                <li wire:key="mp-{{ $m->id }}"><button type="button" class="block w-full rounded-2xl border-2 border-ink/20 p-2 text-left hover:border-violet" wire:click="pickMedia({{ $m->id }})">
                    <img src="{{ $m->publicUrl() }}" alt="" class="mb-2 aspect-[4/3] w-full rounded-xl object-cover" loading="lazy" width="160" height="120">
                    <span class="block break-words text-sm font-bold">{{ \Illuminate\Support\Str::limit($m->title, 40) }}</span></button></li>
            @empty
                <li class="col-span-full text-sm text-muted">Aucun média prêt (texte alternatif et titre requis).</li>
            @endforelse
        </ul>
    </x-admin.modal>
</div>
