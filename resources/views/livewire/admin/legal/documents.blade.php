<div>
    <div class="mb-5 grid gap-4 md:grid-cols-3">
        @foreach ($docs as $d)
            <div class="card {{ $d->id === $doc->id ? 'ring-2 ring-violet' : '' }}">
                <h2 class="font-extrabold">{{ $d->title }}</h2>
                <p class="mt-1 text-sm text-muted">Version en ligne : {{ $d->publishedVersion ? 'v'.$d->publishedVersion->version.' · effet le '.($d->publishedVersion->effective_at?->format('d/m/Y') ?? '—') : 'aucune' }}</p>
                <p class="text-sm text-muted">Brouillon : {{ ($dv = $d->versions->firstWhere('status', \App\Enums\LegalVersionStatus::Draft)) ? 'v'.$dv->version : 'aucun' }}</p>
                <button type="button" class="btn btn-sm btn-line mt-3" wire:click="select({{ $d->id }})" @if ($d->id === $doc->id) aria-current="true" @endif>Ouvrir<span class="sr-only"> : {{ $d->title }}</span></button>
            </div>
        @endforeach
    </div>

    <section aria-labelledby="doc-h" class="mb-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
            <h2 id="doc-h" class="text-lg font-extrabold">{{ $doc->title }}</h2>
            @if ($can['create'] && ! $draft)<button type="button" class="btn btn-violet" wire:click="newDraft">Créer une nouvelle version</button>@endif
        </div>
        @if ($draft && $editingId !== $draft->id)
            <p class="alert-box alert-info mb-3">Un brouillon (version {{ $draft->version }}) existe. @if ($can['update'])<button type="button" class="font-bold underline" wire:click="edit({{ $draft->id }})">Modifier le brouillon</button>@endif</p>
        @endif

        @if ($editingId > 0)
            <form wire:submit="save" novalidate class="card mb-5">
                <h3 class="mb-3 text-lg font-extrabold">Éditeur de version</h3>
                @if ($blockers !== [])<ul class="alert-box alert-warn mb-4 list-disc pl-6" role="status">@foreach ($blockers as $b)<li>{{ $b }}</li>@endforeach</ul>@endif
                <div class="mb-4"><label class="field-label" for="lg-body">Texte (HTML limité : titres, paragraphes, listes, tableaux simples, liens)</label>
                    <textarea class="field-input min-h-72 font-mono text-sm" id="lg-body" wire:model="form.body" @error('form.body') aria-invalid="true" @enderror></textarea>@error('form.body')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                    <p class="field-help">Le HTML est assaini à l’enregistrement (scripts, styles et formulaires retirés).</p></div>
                <div class="mb-4 grid gap-4 sm:grid-cols-2">
                    <div><label class="field-label" for="lg-note">Note de modification</label><input class="field-input" id="lg-note" type="text" wire:model="form.change_note" maxlength="255"></div>
                    <div><label class="field-label" for="lg-eff">Date d’effet</label><input class="field-input" id="lg-eff" type="date" wire:model="form.effective_at">@error('form.effective_at')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                    <div><label class="field-label" for="lg-by">Validé par (preuve de relecture)</label><input class="field-input" id="lg-by" type="text" wire:model="form.validated_by_label" maxlength="120"></div>
                    <div><label class="field-label" for="lg-at">Date de validation</label><input class="field-input" id="lg-at" type="date" wire:model="form.validated_at">@error('form.validated_at')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer le brouillon</button>
                    <button type="button" class="btn btn-line" wire:click="cancelEdit">Fermer l’éditeur</button>
                    @if ($can['publish'])<button type="button" class="btn btn-red" data-confirm data-call="publish" data-args='@json([$editingId])' data-confirm-level="2" data-confirm-title="Publier cette version ?" data-confirm-text="Elle remplace la version en ligne ; l’ancienne reste dans l’historique. Mot de passe demandé." data-confirm-button="Publier">Publier</button>@endif
                </div>
            </form>
        @endif
    </section>

    <section aria-labelledby="hist-h" class="mb-6">
        <h2 id="hist-h" class="mb-3 text-lg font-extrabold">Historique des versions</h2>
        <div class="card overflow-x-auto p-0">
            <table class="tbl"><caption class="sr-only">Versions de {{ $doc->title }}</caption>
                <thead><tr><th scope="col">Version</th><th scope="col">Statut</th><th scope="col">Effet</th><th scope="col">Publiée le</th><th scope="col">Validée par</th><th scope="col">Note</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                @foreach ($versions as $v)
                    <tr wire:key="v-{{ $v->id }}">
                        <th scope="row">v{{ $v->version }}</th>
                        <td data-label="Statut"><span class="badge {{ match ($v->status->value) { 'published' => 'badge-ok', 'draft' => 'badge-warn', default => 'badge-neutral' } }}">{{ $v->status->label() }}</span></td>
                        <td data-label="Effet">{{ $v->effective_at?->format('d/m/Y') ?? '—' }}</td>
                        <td data-label="Publiée le">{{ $v->published_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? '—' }}</td>
                        <td data-label="Validée par">{{ $v->validated_by_label ? $v->validated_by_label.' ('.$v->validated_at?->format('d/m/Y').')' : '—' }}</td>
                        <td data-label="Note">{{ $v->change_note ?: '—' }}</td>
                        <td data-label="Actions"><div class="row-actions">
                            @if ($v->status->value === 'draft' && $can['update'])<button type="button" class="btn btn-sm btn-line" wire:click="edit({{ $v->id }})">Modifier<span class="sr-only"> v{{ $v->version }}</span></button>@endif
                            @if ($versions->count() > 1)<button type="button" class="btn btn-sm btn-line" wire:click="$set('compareTo', {{ $v->id }})">Comparer à…<span class="sr-only"> v{{ $v->version }}</span></button>@endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @if ($versions->count() > 1)
        <section aria-labelledby="cmp-h" class="mb-6">
            <h2 id="cmp-h" class="mb-3 text-lg font-extrabold">Comparer deux versions</h2>
            <div class="mb-3 flex flex-wrap items-end gap-3">
                <div><label class="field-label" for="cmp-a">Ancienne version</label><select class="field-input" id="cmp-a" wire:model.live="compareFrom"><option value="0">Choisir</option>@foreach ($versions as $v)<option value="{{ $v->id }}">v{{ $v->version }} ({{ $v->status->label() }})</option>@endforeach</select></div>
                <div><label class="field-label" for="cmp-b">Nouvelle version</label><select class="field-input" id="cmp-b" wire:model.live="compareTo"><option value="0">Choisir</option>@foreach ($versions as $v)<option value="{{ $v->id }}">v{{ $v->version }} ({{ $v->status->label() }})</option>@endforeach</select></div>
            </div>
            @if ($diff !== [])
                <div class="card" aria-live="polite">
                    @foreach ($diff as $line)
                        <p class="border-l-4 px-3 py-1 {{ match ($line['type']) { 'add' => 'border-[#0a5c47] bg-[#dff5ec]', 'del' => 'border-[#8a1508] bg-[#fde8e5] line-through', default => 'border-transparent' } }}">
                            <span class="sr-only">{{ match ($line['type']) { 'add' => 'Ajouté : ', 'del' => 'Supprimé : ', default => 'Inchangé : ' } }}</span>{{ $line['text'] }}</p>
                    @endforeach
                </div>
            @elseif ($compareFrom > 0 && $compareTo > 0)<p class="text-muted">Les deux versions sont identiques.</p>@endif
        </section>
    @endif
</div>
