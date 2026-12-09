<div>
    <p class="mb-5 max-w-[72ch] text-muted">Une fiche arrivée à échéance est <strong>anonymisée</strong> (jamais supprimée : les statistiques restent). Tant qu’une durée est « illimitée », aucune purge n’a lieu : c’est le choix actuel, en attente de la validation des durées par BESYP. La purge réelle est la tâche planifiée <code>besyp:purge-expired</code>.</p>
    <div class="card mb-6 overflow-x-auto p-0">
        <table class="tbl"><caption class="sr-only">Durées de conservation par catégorie</caption>
            <thead><tr><th scope="col">Catégorie</th><th scope="col">Durée configurée</th><th scope="col" class="text-right">Échues</th><th scope="col" class="text-right">À venir (30 j)</th></tr></thead>
            <tbody>@foreach ($rows as $r)<tr><th scope="row">{{ $r['label'] }}</th><td data-label="Durée">{{ $r['duration'] === null ? 'Illimitée' : $r['duration'].' '.$r['unit'] }}</td><td class="text-right" data-label="Échues">{{ $r['due'] }}</td><td class="text-right" data-label="À venir">{{ $r['upcoming'] }}</td></tr>@endforeach</tbody>
        </table>
    </div>
    @if ($canRun)
        <div class="mb-6 flex flex-wrap items-center gap-3"><button type="button" class="btn btn-line" wire:click="dryRun" wire:loading.attr="disabled" wire:target="dryRun">Lancer une exécution à blanc</button>
            @if ($dry !== null)<p class="text-sm" aria-live="polite">À blanc : {{ array_sum($dry) }} fiche(s) seraient purgées @if (array_sum($dry) > 0)({{ collect($dry)->filter()->map(fn ($n, $t) => $t.' : '.$n)->implode(', ') }})@endif.</p>@endif</div>
    @endif
    <h2 class="mb-3 text-lg font-extrabold">Derniers rapports</h2>
    <div class="card overflow-x-auto p-0">
        <table class="tbl"><caption class="sr-only">Rapports de purge</caption>
            <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Résultat</th></tr></thead>
            <tbody>@forelse ($reports as $a)<tr><td data-label="Date">{{ $a->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td><td data-label="Type">{{ $a->description }}</td><td data-label="Résultat">{{ isset($a->properties['total']) ? $a->properties['total'].' fiche(s)' : collect($a->properties)->map(fn ($v, $k) => $k.' : '.$v)->implode(' · ') }}</td></tr>@empty<tr><td colspan="3" class="p-8 text-center text-muted">Aucune purge enregistrée.</td></tr>@endforelse</tbody>
        </table>
    </div>
</div>
