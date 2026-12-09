<div class="max-w-4xl">
    <dl class="mb-5 grid gap-4 sm:grid-cols-2">
        <div class="card"><dt class="text-sm text-muted">Adresses dans le sitemap</dt><dd class="text-3xl font-extrabold">{{ $count }}</dd></div>
        <div class="card"><dt class="text-sm text-muted">robots.txt</dt><dd class="font-bold">{{ $robotsIndexed ? 'Exploration autorisée (production)' : 'Exploration interdite (hors production)' }}</dd></div>
    </dl>
    <p class="mb-3 text-muted">Fichier public : <a class="font-bold text-indigo underline" href="{{ $url }}" rel="noopener" target="_blank">{{ $url }}<span class="sr-only"> (nouvel onglet)</span></a>. Les directives complémentaires de robots.txt s’éditent dans « Pages et contenus », onglet robots.txt.</p>
    @if ($canClear)<button type="button" class="btn btn-line mb-5" wire:click="clearCache" wire:loading.attr="disabled" wire:target="clearCache">Vider le cache du sitemap</button>@endif
    <h2 class="mb-2 text-lg font-extrabold">Aperçu du XML</h2>
    <pre class="card overflow-x-auto whitespace-pre-wrap break-all text-xs" tabindex="0" aria-label="Aperçu du sitemap">{{ $preview }}@if ($truncated)…@endif</pre>
</div>
