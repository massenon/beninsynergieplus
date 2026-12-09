<div>
    <p class="mb-4 max-w-[70ch] text-muted">Toutes les images du site. Le <strong>texte alternatif</strong> et le <strong>titre</strong> sont obligatoires ; un média utilisé ne peut pas être supprimé. Les métadonnées des photos (dont la position GPS) sont supprimées à l’envoi.</p>

    <div class="mb-4 flex flex-wrap items-end gap-3">
        <div class="min-w-[220px] flex-1 sm:max-w-sm"><label class="field-label" for="ml-q">Rechercher</label><input class="field-input" id="ml-q" type="search" wire:model.live.debounce.400ms="search" autocomplete="off"></div>
        <div><label class="field-label" for="ml-c">Collection</label><select class="field-input" id="ml-c" wire:model.live="filters.collection"><option value="">Toutes</option>@foreach ($collections as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="field-label" for="ml-l">Licence</label><select class="field-input" id="ml-l" wire:model.live="filters.license"><option value="">Toutes</option>@foreach ($licenses as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div><label class="field-label" for="ml-r">Texte alternatif</label><select class="field-input" id="ml-r" wire:model.live="filters.ready"><option value="">Tous</option><option value="no">Manquant</option></select></div>
        <div><label class="field-label" for="ml-t">Affichage</label><select class="field-input" id="ml-t" wire:model.live="filters.trashed"><option value="">Actifs</option><option value="trashed">Supprimés</option></select></div>
        @if ($this->hasActiveFilters())<button type="button" class="btn btn-sm btn-line" wire:click="resetFilters">Effacer les filtres</button>@endif
        @if ($canCreate)<button type="button" class="btn btn-violet ml-auto" wire:click="openUpload">Ajouter un média</button>@endif
    </div>

    <ul class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-4" wire:loading.class="opacity-60">
        @forelse ($items as $m)
            <li wire:key="m-{{ $m->id }}" class="card flex flex-col gap-2 !p-3">
                <img src="{{ $m->publicUrl() }}" alt="{{ $m->alt }}" class="aspect-[4/3] w-full rounded-2xl object-cover" loading="lazy" width="320" height="240">
                <p class="break-words font-bold">{{ $m->title ?: 'Sans titre' }}</p>
                <p class="flex flex-wrap gap-1 text-xs">
                    <span class="badge badge-neutral">{{ $collections[$m->collection] ?? $m->collection }}</span>
                    @if (! $m->isReadyForPublic())<span class="badge badge-warn">Alt manquant</span>@endif
                    <span class="badge {{ $m->license_status->value === 'verified' ? 'badge-ok' : 'badge-warn' }}">{{ $m->license_status->label() }}</span>
                </p>
                <div class="row-actions mt-auto">
                    @if ($m->trashed())
                        @can('restore', $m)<button type="button" class="btn btn-sm btn-line" wire:click="restore({{ $m->id }})">Restaurer<span class="sr-only"> {{ $m->title }}</span></button>@endcan
                    @else
                        @can('update', $m)<button type="button" class="btn btn-sm btn-line" wire:click="edit({{ $m->id }})">Modifier<span class="sr-only"> {{ $m->title }}</span></button>@endcan
                        @can('delete', $m)<button type="button" class="btn btn-sm btn-red" data-confirm data-call="remove" data-args="[{{ $m->id }}]" data-confirm-level="2" data-confirm-title="Supprimer ce média ?" data-confirm-text="Il sera retiré de la médiathèque (restauration possible). Un média utilisé est refusé." data-confirm-button="Supprimer">Supprimer<span class="sr-only"> {{ $m->title }}</span></button>@endcan
                    @endif
                </div>
            </li>
        @empty
            <li class="col-span-full p-8 text-center text-muted">Aucun média pour ces critères.</li>
        @endforelse
    </ul>
    <x-admin.pager :paginator="$items" />

    <x-admin.modal name="media-form" :title="$editingId ? 'Modifier le média' : 'Ajouter un média'" size="lg">
        <form wire:submit="save" id="media-form-el" novalidate>
            @unless ($editingId)
                <div class="mb-4">
                    <label class="field-label" for="mf-file">Image (JPEG, PNG ou WebP, 8 Mo maximum) <span class="font-normal text-muted">(obligatoire)</span></label>
                    <input class="field-input" id="mf-file" type="file" accept="image/jpeg,image/png,image/webp" wire:model="upload" @error('upload') aria-invalid="true" aria-describedby="mf-file-error" @enderror>
                    <p class="field-help" wire:loading wire:target="upload">Envoi en cours…</p>
                    @error('upload')<p class="field-error" id="mf-file-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endunless
            @foreach ([['alt', 'Texte alternatif', true, 'Décrit l’image à une personne qui ne la voit pas.'], ['title', 'Titre', true, null], ['caption', 'Légende', false, null], ['credit', 'Crédit photo', false, null]] as [$k, $label, $req, $help])
                <div class="mb-4">
                    <label class="field-label" for="mf-{{ $k }}">{{ $label }}@if ($req) <span class="font-normal text-muted">(obligatoire)</span>@endif</label>
                    <input class="field-input" id="mf-{{ $k }}" type="text" wire:model="form.{{ $k }}" @error('form.'.$k) aria-invalid="true" aria-describedby="mf-{{ $k }}-error" @enderror>
                    @if ($help)<p class="field-help">{{ $help }}</p>@endif
                    @error('form.'.$k)<p class="field-error" id="mf-{{ $k }}-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="mb-4 grid gap-4 sm:grid-cols-2">
                <div><label class="field-label" for="mf-collection">Collection</label><select class="field-input" id="mf-collection" wire:model="form.collection">@foreach ($collections as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div><label class="field-label" for="mf-license">Licence</label><select class="field-input" id="mf-license" wire:model="form.license_status">@foreach ($licenses as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
            </div>
            <div class="mb-4"><label class="field-label" for="mf-note">Note de licence</label><textarea class="field-input" id="mf-note" rows="2" wire:model="form.license_note"></textarea></div>
            @if ($editing)
                <section aria-labelledby="mf-usages" class="mb-2">
                    <h3 id="mf-usages" class="mb-1 font-extrabold">Usages</h3>
                    @if ($usages === [])<p class="text-sm text-muted">Ce média n’est utilisé nulle part : il peut être supprimé.</p>
                    @else<ul class="list-disc pl-5 text-sm">@foreach ($usages as $u)<li>{{ $u['type'] }} : {{ $u['label'] }}</li>@endforeach</ul>@endif
                </section>
            @endif
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="media-form-el" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save,upload">Enregistrer</button>
        </x-slot:footer>
    </x-admin.modal>
</div>
