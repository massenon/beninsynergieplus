<div>
    <p class="mb-4 flex flex-wrap items-center gap-3">
        <a class="btn btn-sm btn-line" href="{{ route('admin.pages.index') }}" wire:navigate>← Toutes les pages</a>
        <span class="badge {{ $page->status->value === 'published' ? 'badge-ok' : 'badge-warn' }}">{{ $page->status->label() }}</span>
        @if ($previewUrl)<a class="btn btn-sm btn-violet" href="{{ $previewUrl }}" target="_blank" rel="noopener">Aperçu (lien valable 30 min)<span class="sr-only"> : s’ouvre dans un nouvel onglet</span></a>@endif
    </p>
    <p class="mb-4 max-w-[70ch] text-muted">Chaque section est un bloc de la page. Modifiez son contenu, masquez-la ou changez l’ordre. Chaque enregistrement crée une <strong>révision</strong> : vous pouvez revenir en arrière ci-dessous.</p>

    <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
        <table class="tbl">
            <caption class="sr-only">Sections de la page</caption>
            <thead><tr><th scope="col">#</th><th scope="col">Type</th><th scope="col">Aperçu du texte</th><th scope="col">État</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($sections as $s)
                <tr wire:key="sec-{{ $s->id }}">
                    <td data-label="Position">{{ $s->position }}</td>
                    <td data-label="Type"><div class="text-right min-[1100px]:text-left"><strong>{{ $s->type->label() }}</strong>@if ($s->anchor)<br><span class="text-sm text-muted">#{{ $s->anchor }}</span>@endif</div></td>
                    <td data-label="Texte"><div class="break-words text-right min-[1100px]:text-left">{{ \Illuminate\Support\Str::limit(\App\Support\Html\HtmlSanitizer::text((string) ($s->data['html'] ?? '')), 110) }}</div></td>
                    <td data-label="État"><span class="badge {{ $s->is_visible ? 'badge-ok' : 'badge-neutral' }}">{{ $s->is_visible ? 'Affichée' : 'Masquée' }}</span></td>
                    <td data-label="Actions"><div class="row-actions">
                        @if ($canEdit)
                            <button type="button" class="btn btn-sm btn-line" wire:click="edit({{ $s->id }})">Modifier<span class="sr-only"> la section {{ $s->position }}</span></button>
                            <button type="button" class="btn btn-sm btn-line" wire:click="toggle({{ $s->id }})" aria-pressed="{{ $s->is_visible ? 'true' : 'false' }}">{{ $s->is_visible ? 'Masquer' : 'Afficher' }}<span class="sr-only"> la section {{ $s->position }}</span></button>
                            <button type="button" class="btn btn-sm btn-line" wire:click="move({{ $s->id }}, 'up')" aria-label="Monter la section {{ $s->position }}">↑</button>
                            <button type="button" class="btn btn-sm btn-line" wire:click="move({{ $s->id }}, 'down')" aria-label="Descendre la section {{ $s->position }}">↓</button>
                        @endif
                    </div></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <section aria-labelledby="rev-h" class="mt-8">
        <h2 id="rev-h" class="mb-3 text-lg font-extrabold">Révisions récentes</h2>
        <ul class="card !p-0 divide-y divide-ink/10">
            @forelse ($revisions as $r)
                <li class="flex flex-wrap items-center justify-between gap-3 p-4" wire:key="rev-{{ $r->id }}">
                    <span><strong>{{ $r->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</strong> · {{ $r->summary }} <span class="text-sm text-muted">({{ $r->author?->name ?? 'système' }})</span></span>
                    @if ($canEdit)<button type="button" class="btn btn-sm btn-line" data-confirm data-call="restore" data-args="[{{ $r->id }}]" data-confirm-level="2" data-confirm-title="Revenir à cette révision ?" data-confirm-text="La page reprendra l’état de cette révision. L’état actuel est d’abord enregistré dans une nouvelle révision." data-confirm-button="Restaurer">Restaurer<span class="sr-only"> la révision du {{ $r->created_at?->format('d/m/Y H:i') }}</span></button>@endif
                </li>
            @empty
                <li class="p-4 text-muted">Aucune révision pour le moment.</li>
            @endforelse
        </ul>
    </section>

    <x-admin.modal name="section-form" title="Modifier la section" size="lg">
        <form wire:submit="save" id="section-form-el" novalidate wire:key="sf-{{ $openToken }}">
            <div class="mb-4 grid gap-4 sm:grid-cols-2">
                <div><label class="field-label" for="sf-anchor">Ancre (lien interne)</label><input class="field-input" id="sf-anchor" wire:model="anchor" @error('anchor') aria-invalid="true" aria-describedby="sf-anchor-error" @enderror>@error('anchor')<p class="field-error" id="sf-anchor-error" role="alert">{{ $message }}</p>@enderror</div>
                <div><label class="field-label" for="sf-variant">Variante</label><input class="field-input" id="sf-variant" wire:model="variant"></div>
            </div>
            <label class="mb-4 inline-flex min-h-12 items-center gap-3 font-bold" for="sf-visible"><input type="checkbox" id="sf-visible" class="h-5 w-5" wire:model="visible">Section affichée</label>
            <div class="mb-2">
                <label class="field-label" for="sf-html">Contenu (HTML de la section)</label>
                <textarea class="field-input font-mono text-sm" id="sf-html" rows="14" wire:model="html" spellcheck="false" @error('html') aria-invalid="true" @enderror></textarea>
                <p class="field-help">Le contenu est assaini à l’enregistrement : scripts, styles en ligne et formulaires sont retirés. Conservez les classes existantes pour garder la mise en page.</p>
                @error('html')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            <button type="submit" form="section-form-el" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>
        </x-slot:footer>
    </x-admin.modal>
</div>
