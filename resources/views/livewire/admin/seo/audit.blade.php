<div>
    <p class="mb-4 max-w-[70ch] text-muted">Contrôle des contenus publiés : titres et descriptions, doublons, textes alternatifs, liens internes, pages orphelines, titres de niveau 1. L’audit ne modifie rien et n’affiche aucune donnée personnelle.</p>
    <div class="mb-5 flex flex-wrap gap-3">
        <button type="button" class="btn btn-violet" wire:click="run" wire:loading.attr="disabled" wire:target="run">Lancer l’audit</button>
        @if ($ran)<a class="btn btn-line" href="{{ route('admin.seo.audit.export') }}">Exporter en CSV</a>@endif
    </div>
    <div wire:loading wire:target="run" class="mb-4 text-muted" role="status">Audit en cours…</div>
    @if ($ran)
        <p class="mb-3 font-bold" aria-live="polite">{{ count($issues) === 0 ? 'Aucun problème détecté.' : count($issues).' point(s) à examiner.' }}</p>
        @if (count($issues) > 0)
            <ul class="mb-5 flex flex-wrap gap-2">@foreach ($byCheck as $check => $n)<li><span class="badge badge-neutral">{{ $check }} : {{ $n }}</span></li>@endforeach</ul>
            <div class="card overflow-x-auto p-0">
                <table class="tbl"><caption class="sr-only">Résultats de l’audit SEO</caption>
                    <thead><tr><th scope="col">Gravité</th><th scope="col">Contrôle</th><th scope="col">Contenu</th><th scope="col">Détail</th></tr></thead>
                    <tbody>@foreach ($issues as $i)<tr><td data-label="Gravité"><span class="badge {{ match ($i['severity']) { 'Critique', 'Sérieux' => 'badge-danger', 'Conseil' => 'badge-warn', default => 'badge-info' } }}">{{ $i['severity'] }}</span></td><td data-label="Contrôle">{{ $i['check'] }}</td><td data-label="Contenu">{{ $i['target'] }}</td><td data-label="Détail">{{ $i['detail'] }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        @endif
    @endif
</div>
