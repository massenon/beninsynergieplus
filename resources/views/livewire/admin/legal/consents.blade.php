<div>
    <p class="mb-5 max-w-[70ch] text-muted">Journal agrégé : nombre de consentements recueillis par version du texte et par finalité, retraits compris. Aucune identité n’apparaît ici.</p>
    <div class="card mb-6 overflow-x-auto p-0">
        <table class="tbl"><caption class="sr-only">Consentements par version et par finalité</caption>
            <thead><tr><th scope="col">Texte</th><th scope="col">Finalité</th><th scope="col" class="text-right">Accordés</th><th scope="col" class="text-right">Retirés</th></tr></thead>
            <tbody>@forelse ($rows as $r)<tr><th scope="row">{{ $r['version'] }}</th><td data-label="Finalité">{{ $r['purpose'] }}</td><td class="text-right" data-label="Accordés">{{ $r['granted'] }}</td><td class="text-right" data-label="Retirés">{{ $r['withdrawn'] }}</td></tr>@empty<tr><td colspan="4" class="p-8 text-center text-muted">Aucun consentement enregistré pour le moment.</td></tr>@endforelse</tbody>
        </table>
    </div>

    <section aria-labelledby="lookup-h" class="card max-w-2xl">
        <h2 id="lookup-h" class="mb-2 text-lg font-extrabold">Répondre à une demande : recherche par e-mail exact</h2>
        <p class="mb-3 text-sm text-muted">La recherche est enregistrée dans le journal (sans l’adresse). Elle n’affiche que les consentements, jamais l’identité.</p>
        <form wire:submit="search" novalidate class="flex flex-wrap items-end gap-3">
            <div class="min-w-[260px] flex-1"><label class="field-label" for="cs-email">Adresse e-mail</label><input class="field-input" id="cs-email" type="email" autocomplete="off" wire:model="email" @error('email') aria-invalid="true" aria-describedby="cs-err" @enderror>@error('email')<p class="field-error" id="cs-err" role="alert">{{ $message }}</p>@enderror</div>
            <button type="submit" class="btn btn-violet">Rechercher</button>
        </form>
        @if ($searched)
            <ul class="mt-4 divide-y divide-ink/10" aria-live="polite">
                @forelse ($found as $f)<li class="py-2 text-sm"><strong>{{ $f['record'] }}</strong> · {{ $f['purpose'] }} · accordé le {{ $f['granted_at'] }} · {{ $f['version'] }}@if ($f['withdrawn_at']) · <span class="badge badge-warn">retiré le {{ $f['withdrawn_at'] }}</span>@endif</li>@empty<li class="py-2 text-muted">Aucun consentement trouvé pour cette adresse.</li>@endforelse
            </ul>
        @endif
    </section>
</div>
