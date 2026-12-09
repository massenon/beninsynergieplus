<div>
    <div role="tablist" aria-label="Sections" class="tabs mb-4">
        @foreach (['systeme' => 'Système', 'taches' => 'Tâches', 'caches' => 'Caches'] as $key => $label)
            <button type="button" role="tab" id="tab-h-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-h" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>
    <section id="panel-h" role="tabpanel" aria-labelledby="tab-h-{{ $tab }}">
    @if ($tab === 'systeme')
        <dl class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([['PHP', $system['php']], ['Laravel', $system['laravel']], ['Application', 'v'.$system['version']], ['Environnement', $system['env'].($system['debug'] ? ' (débogage actif !)' : '')], ['Mémoire PHP', $system['memory']], ['Disque libre', $system['free'] === null ? 'inconnu' : $system['free'].' Go sur '.$system['total'].' Go'], ['OPcache', $system['opcache'] ? 'actif' : 'inactif']] as [$l, $v])
                <div class="card"><dt class="text-sm text-muted">{{ $l }}</dt><dd class="font-extrabold">{{ $v }}</dd></div>
            @endforeach
        </dl>
        <h2 class="mb-2 mt-6 text-lg font-extrabold">Extensions PHP requises</h2>
        <ul class="flex flex-wrap gap-2">@foreach ($system['extensions'] as $ext => $ok)<li><span class="badge {{ $ok ? 'badge-ok' : 'badge-danger' }}">{{ $ext }} : {{ $ok ? 'présente' : 'absente' }}</span></li>@endforeach</ul>
    @elseif ($tab === 'taches')
        <dl class="mb-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="card"><dt class="text-sm text-muted">Pilote de file</dt><dd class="font-extrabold">{{ $queue['driver'] }}</dd></div>
            <div class="card"><dt class="text-sm text-muted">Tâches en attente</dt><dd class="text-2xl font-extrabold">{{ $queue['pending'] }}</dd></div>
            <div class="card"><dt class="text-sm text-muted">Tâches échouées</dt><dd class="text-2xl font-extrabold">{{ $queue['failed'] }}</dd></div>
            <div class="card"><dt class="text-sm text-muted">Planificateur (dernier passage)</dt><dd class="font-extrabold">{{ $heartbeat ? $heartbeat->format('d/m/Y H:i') : 'jamais' }}</dd>@if (! $heartbeat || $heartbeat->lt(now()->subMinutes(5)))<dd class="mt-1 text-sm text-[#8a1508]">Le planificateur ne tourne pas : voir DEPLOIEMENT_CPANEL.md (cron chaque minute).</dd>@endif</div>
        </dl>
        <h2 class="mb-2 text-lg font-extrabold">Tâches échouées</h2>
        <div class="card overflow-x-auto p-0"><table class="tbl"><caption class="sr-only">Tâches échouées</caption>
            <thead><tr><th scope="col">Date</th><th scope="col">File</th><th scope="col">Erreur</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>@forelse ($failedJobs as $j)<tr wire:key="fj-{{ $j['uuid'] }}"><td data-label="Date">{{ $j['failed_at'] }}</td><td data-label="File">{{ $j['queue'] }}</td><td data-label="Erreur">{{ $j['error'] }}</td><td data-label="Actions"><div class="row-actions"><button type="button" class="btn btn-sm btn-line" wire:click="retry('{{ $j['uuid'] }}')">Relancer</button><button type="button" class="btn btn-sm btn-red" data-confirm data-call="forgetFailed" data-args='@json([$j['uuid']])' data-confirm-level="2" data-confirm-title="Supprimer cette tâche échouée ?" data-confirm-text="Elle ne pourra plus être relancée." data-confirm-button="Supprimer">Supprimer</button></div></td></tr>@empty<tr><td colspan="4" class="p-8 text-center text-muted">Aucune tâche échouée.</td></tr>@endforelse</tbody></table></div>
    @else
        <div class="grid gap-4 md:grid-cols-3">
            @foreach (['content' => ['Cache de contenu', 'Pages, événements, menus : relus en base à la prochaine visite.'], 'sitemap' => ['Cache du sitemap', 'Régénéré à la prochaine visite de /sitemap.xml.'], 'views' => ['Cache des vues', 'Gabarits recompilés à la demande.']] as $k => [$l, $d])
                <div class="card"><h2 class="font-extrabold">{{ $l }}</h2><p class="mb-3 mt-1 text-sm text-muted">{{ $d }}</p><button type="button" class="btn btn-line" wire:click="clearCache('{{ $k }}')">Vider<span class="sr-only"> : {{ $l }}</span></button></div>
            @endforeach
        </div>
        <p class="mt-5 max-w-[70ch] text-sm text-muted">Les sauvegardes et le mode maintenance dépendent de l’hébergeur : ils ne sont pas pilotés depuis cet écran.</p>
    @endif
    </section>
</div>
