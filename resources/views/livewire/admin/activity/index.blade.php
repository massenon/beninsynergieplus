<div>
    <p class="mb-4 max-w-[70ch] text-muted">Toute modification de contenu, de paramètre ou de compte est consignée : qui, quand, quoi. Le journal indique les <strong>champs</strong> modifiés, jamais leur contenu, et ne contient aucune donnée personnelle.</p>
    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div><label class="field-label" for="a-q">Rechercher</label><input class="field-input" id="a-q" type="search" wire:model.live.debounce.400ms="q" autocomplete="off"></div>
        <div><label class="field-label" for="a-log">Journal</label><select class="field-input" id="a-log" wire:model.live="log"><option value="">Tous</option>@foreach ($logs as $l)<option value="{{ $l }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="field-label" for="a-ev">Événement</label><select class="field-input" id="a-ev" wire:model.live="event"><option value="">Tous</option>@foreach ($events as $e)<option value="{{ $e }}">{{ $e }}</option>@endforeach</select></div>
        <div><label class="field-label" for="a-from">Du</label><input class="field-input" id="a-from" type="date" wire:model.live="from"></div>
        <div><label class="field-label" for="a-to">Au</label><input class="field-input" id="a-to" type="date" wire:model.live="to"></div>
        @if ($exportQuery !== [])<button type="button" class="btn btn-sm btn-line" wire:click="reset_">Effacer les filtres</button>@endif
        @if ($canExport)<a class="btn btn-line ml-auto" href="{{ route('admin.activity.export', $exportQuery) }}">Exporter en CSV</a>@endif
    </div>
    <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
        <table class="tbl">
            <caption class="sr-only">Journal d’activité</caption>
            <thead><tr><th scope="col">Date</th><th scope="col">Action</th><th scope="col">Élément</th><th scope="col">Utilisateur</th><th scope="col">Champs</th></tr></thead>
            <tbody>
            @forelse ($rows as $a)
                <tr wire:key="act-{{ $a->id }}">
                    <td data-label="Date" class="whitespace-nowrap">{{ $a->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td data-label="Action"><div class="break-words text-right min-[1100px]:text-left">{{ $a->description }}<br><span class="badge badge-neutral">{{ $a->log_name }}{{ $a->event ? ' · '.$a->event : '' }}</span></div></td>
                    <td data-label="Élément">{{ \App\Services\Content\ActivityQuery::subject($a) }}</td>
                    <td data-label="Utilisateur">{{ $a->causer?->name ?? 'système' }}</td>
                    <td data-label="Champs"><div class="break-words text-right text-sm min-[1100px]:text-left">{{ implode(', ', \App\Services\Content\ActivityQuery::fields($a)) ?: '—' }}</div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="p-8 text-center text-muted">Aucune entrée pour ces critères.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <x-admin.pager :paginator="$rows" />
</div>
