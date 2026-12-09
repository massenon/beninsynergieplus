<div>
    <p class="mb-5 max-w-[68ch] text-muted">Ces images n’avaient pas de texte alternatif dans l’ancien site. Les textes ci-dessous sont des <strong>propositions</strong> : aucun n’est publié tant que vous ne l’avez pas validé. Tant qu’une image n’a pas de texte validé, elle est déclarée « décorative » pour les lecteurs d’écran.</p>

    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div role="tablist" aria-label="Filtrer les propositions" class="tabs">
            @foreach (['proposed' => 'À valider', 'validated' => 'Validés', 'rejected' => 'Rejetés', 'all' => 'Toutes'] as $key => $label)
                <button type="button" role="tab" id="tab-alt-{{ $key }}" aria-selected="{{ $filter === $key ? 'true' : 'false' }}" aria-controls="panel-alt" wire:click="$set('filter', '{{ $key }}')">{{ $label }}@if ($key !== 'all') <span class="badge badge-neutral">{{ $counts[$key] }}</span>@endif</button>
            @endforeach
        </div>
        <div class="flex flex-wrap gap-2">
            <a class="btn btn-line" href="{{ route('admin.media.alt.export') }}">Exporter en CSV</a>
            @if ($canDecide)
                <button type="button" class="btn btn-violet" wire:click="loadProposals" wire:loading.attr="disabled" wire:target="loadProposals">Charger les propositions</button>
            @endif
        </div>
    </div>

    <section id="panel-alt" role="tabpanel" aria-labelledby="tab-alt-{{ $filter }}" class="grid gap-4" wire:loading.class="opacity-60">
        @forelse ($reviews as $r)
            @php($widths = array_map('intval', (array) $r->media?->widths))
            <article class="card grid gap-4 sm:grid-cols-[200px_1fr]" wire:key="alt-{{ $r->id }}" aria-labelledby="alt-h-{{ $r->id }}">
                <div>
                    @if ($r->media)
                        {{-- Aperçu seulement : l'image est décorative ici, le texte proposé est affiché à côté --}}
                        <img class="h-auto w-full rounded-xl bg-soft" src="{{ asset('storage/'.$r->media->path($widths === [] ? null : max($widths))) }}" alt="" width="{{ $r->media->width }}" height="{{ $r->media->height }}" loading="lazy">
                    @endif
                </div>
                <div class="min-w-0">
                    <h2 id="alt-h-{{ $r->id }}" class="mb-1 break-words text-base font-extrabold">{{ $r->source_key }}
                        <span class="badge {{ $r->status === \App\Enums\AltReviewStatus::Validated ? 'badge-ok' : ($r->status === \App\Enums\AltReviewStatus::Rejected ? 'badge-neutral' : 'badge-warn') }}">{{ $r->status->label() }}</span></h2>
                    @if ($editing === $r->id)
                        <form wire:submit="validateReview" novalidate>
                            <div class="mb-3">
                                <label class="field-label" for="alt-{{ $r->id }}">Texte alternatif (décrit l’image, 125 caractères recommandés)</label>
                                <textarea class="field-input" id="alt-{{ $r->id }}" rows="3" wire:model="alt" required @error('alt') aria-invalid="true" aria-describedby="alt-err-{{ $r->id }}" @enderror></textarea>
                                <p class="mt-1 text-xs text-muted">{{ mb_strlen($alt) }} caractères</p>
                                @error('alt')<p class="field-error" id="alt-err-{{ $r->id }}" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="mb-3">
                                <label class="field-label" for="title-{{ $r->id }}">Titre de l’image (infobulle)</label>
                                <input class="field-input" id="title-{{ $r->id }}" type="text" wire:model="title" required @error('title') aria-invalid="true" aria-describedby="title-err-{{ $r->id }}" @enderror>
                                @error('title')<p class="field-error" id="title-err-{{ $r->id }}" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="submit" class="btn btn-sm btn-violet" wire:loading.attr="disabled" wire:target="validateReview">Valider et publier</button>
                                <button type="button" class="btn btn-sm btn-line" wire:click="cancel">Annuler</button>
                            </div>
                        </form>
                    @else
                        <dl class="grid gap-2 text-sm">
                            <div><dt class="font-bold">Texte alternatif {{ $r->status === \App\Enums\AltReviewStatus::Validated ? 'publié' : 'proposé' }}</dt><dd class="break-words">{{ $r->final_alt ?: $r->proposed_alt }}</dd></div>
                            <div><dt class="font-bold">Titre {{ $r->status === \App\Enums\AltReviewStatus::Validated ? 'publié' : 'proposé' }}</dt><dd class="break-words">{{ $r->final_title ?: $r->proposed_title }}</dd></div>
                            @if ($r->reviewed_at)<div class="text-muted">Revu le {{ $r->reviewed_at->timezone(config('app.timezone'))->translatedFormat('d/m/Y H\hi') }} par {{ $r->reviewer?->name ?? 'un compte supprimé' }}</div>@endif
                        </dl>
                        @if ($canDecide)
                            <div class="row-actions mt-3">
                                @if ($r->status === \App\Enums\AltReviewStatus::Proposed)
                                    <button type="button" class="btn btn-sm btn-violet" wire:click="edit({{ $r->id }})">Relire et valider<span class="sr-only"> {{ $r->source_key }}</span></button>
                                    <button type="button" class="btn btn-sm btn-line" wire:click="reject({{ $r->id }})">Rejeter<span class="sr-only"> {{ $r->source_key }}</span></button>
                                @elseif ($r->status === \App\Enums\AltReviewStatus::Rejected)
                                    <button type="button" class="btn btn-sm btn-line" wire:click="reopen({{ $r->id }})">Remettre à valider<span class="sr-only"> {{ $r->source_key }}</span></button>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </article>
        @empty
            <p class="card p-8 text-center text-muted">@if ($counts['proposed'] + $counts['validated'] + $counts['rejected'] === 0) Aucune proposition chargée. @if ($canDecide) Utilisez « Charger les propositions ». @endif @else Aucune proposition dans cet état. @endif</p>
        @endforelse
    </section>
</div>
