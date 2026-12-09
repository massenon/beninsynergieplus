<div>
    <p class="mb-5 max-w-[68ch] text-muted">Titre, description, image de partage et indexation de chaque contenu public. Les longueurs recommandées (titre 30 à 60 caractères, description 70 à 160) sont des conseils : elles n’empêchent jamais d’enregistrer. Les jetons <code>[[associations]]</code> et <code>[[years]]</code> sont remplacés par les chiffres des Paramètres.</p>

    <div role="tablist" aria-label="Contenus à référencer" class="tabs mb-4">
        @foreach (['pages' => 'Pages', 'events' => 'Événements', 'articles' => 'Articles', 'legal' => 'Documents légaux', 'robots' => 'robots.txt'] as $key => $label)
            <button type="button" role="tab" id="tab-seo-{{ $key }}" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" aria-controls="panel-seo" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    <section id="panel-seo" role="tabpanel" aria-labelledby="tab-seo-{{ $tab }}">
        @if ($tab === 'robots')
            <div class="card max-w-2xl">
                <h2 class="mb-2 text-lg font-extrabold">Directives complémentaires de robots.txt</h2>
                <p class="mb-4 text-sm text-muted">Le fichier public contient déjà l’interdiction de l’administration, des formulaires techniques et le lien vers le sitemap. Ajoutez ici, une par ligne, des lignes <code>Disallow: /chemin</code> ou <code>Allow: /chemin</code>. En dehors de la production, le fichier interdit toute exploration.</p>
                <form wire:submit="saveRobots" novalidate>
                    <label class="field-label" for="robots-extra">Directives</label>
                    <textarea id="robots-extra" class="field-input font-mono" rows="5" wire:model="robotsExtra" @disabled(! $canRobots) @error('robotsExtra') aria-invalid="true" aria-describedby="robots-extra-error" @enderror></textarea>
                    @error('robotsExtra')<p class="field-error" id="robots-extra-error" role="alert">{{ $message }}</p>@enderror
                    @if ($canRobots)
                        <button type="submit" class="btn btn-violet mt-4" wire:loading.attr="disabled" wire:target="saveRobots">Enregistrer</button>
                    @else
                        <p class="mt-3 text-sm text-muted">Votre rôle permet de consulter ces directives, pas de les modifier.</p>
                    @endif
                </form>
            </div>
        @else
            <div class="card !p-0 overflow-hidden" wire:loading.class="opacity-60">
                <table class="tbl">
                    <caption class="sr-only">Réglages SEO par contenu</caption>
                    <thead><tr><th scope="col">Contenu</th><th scope="col">Titre</th><th scope="col">Description</th><th scope="col">Contrôles</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                    @foreach ($rows as $row)
                        <tr wire:key="seo-{{ $type }}-{{ $row['id'] }}">
                            <td data-label="Contenu"><div class="min-w-0 break-words text-right min-[1100px]:text-left"><strong>{{ $row['name'] }}</strong><br><span class="text-sm text-muted">{{ $row['path'] }}</span>
                                @if ($row['noindex'])<span class="badge badge-neutral">non indexée</span>@endif
                                @if ($row['status'] !== 'published')<span class="badge badge-warn">{{ $row['status'] === 'draft' ? 'brouillon' : $row['status'] }}</span>@endif</div></td>
                            <td data-label="Titre"><div class="break-words text-right min-[1100px]:text-left">{{ $row['title'] }}<br><span class="text-sm text-muted">{{ mb_strlen($row['title']) }} car.</span></div></td>
                            <td data-label="Description"><div class="break-words text-right min-[1100px]:text-left">{{ \Illuminate\Support\Str::limit($row['description'], 90) }}<br><span class="text-sm text-muted">{{ mb_strlen($row['description']) }} car.</span></div></td>
                            <td data-label="Contrôles">@if ($row['warnings'] === [])<span class="badge badge-ok">Conforme</span>@else<span class="badge badge-warn">{{ count($row['warnings']) }} avertissement{{ count($row['warnings']) > 1 ? 's' : '' }}</span>@endif</td>
                            <td data-label="Actions"><div class="row-actions">
                                @if ($canEdit)<button type="button" class="btn btn-sm btn-line" wire:click="edit('{{ $type }}', {{ $row['id'] }})">Modifier<span class="sr-only"> le SEO de {{ $row['name'] }}</span></button>@endif
                            </div></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @unless ($canEdit)<p class="mt-3 text-sm text-muted">Votre rôle permet de consulter ces réglages, pas de les modifier.</p>@endunless
        @endif
    </section>

    <x-admin.modal name="seo-edit" title="Réglages SEO" size="lg">
        <form wire:submit="save" id="seo-form" novalidate>
            @php($titleLen = mb_strlen($form['seo_title']))
            @php($descLen = mb_strlen($form['seo_description']))
            <div class="mb-4">
                <label class="field-label" for="seo-title">Titre de la page (balise title)</label>
                <input class="field-input" id="seo-title" type="text" wire:model.live.debounce.300ms="form.seo_title" data-autofocus aria-describedby="seo-title-help @error('form.seo_title') seo-title-error @enderror" @error('form.seo_title') aria-invalid="true" @enderror>
                <p class="field-help" id="seo-title-help"><span>{{ $titleLen }} caractères</span>@if ($titleLen > 0 && ($titleLen < 30 || $titleLen > 60)) <span class="font-bold text-alert">(recommandé : 30 à 60)</span>@endif. Vide : le titre de la page suivi de « | BESYP » est utilisé.</p>
                @error('form.seo_title')<p class="field-error" id="seo-title-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="mb-4">
                <label class="field-label" for="seo-desc">Description (balise meta description)</label>
                <textarea class="field-input" id="seo-desc" rows="3" wire:model.live.debounce.300ms="form.seo_description" aria-describedby="seo-desc-help @error('form.seo_description') seo-desc-error @enderror" @error('form.seo_description') aria-invalid="true" @enderror></textarea>
                <p class="field-help" id="seo-desc-help"><span>{{ $descLen }} caractères</span>@if ($descLen > 0 && ($descLen < 70 || $descLen > 160)) <span class="font-bold text-alert">(recommandé : 70 à 160)</span>@endif. Unique par page.</p>
                @error('form.seo_description')<p class="field-error" id="seo-desc-error" role="alert">{{ $message }}</p>@enderror
            </div>
            @if (in_array($editingType, ['page', 'event'], true))
                <div class="mb-4">
                    <label class="field-label" for="og-title">Titre pour le partage (Open Graph, facultatif)</label>
                    <input class="field-input" id="og-title" type="text" wire:model="form.og_title" @error('form.og_title') aria-invalid="true" aria-describedby="og-title-error" @enderror>
                    @error('form.og_title')<p class="field-error" id="og-title-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div class="mb-4">
                    <label class="field-label" for="og-desc">Description pour le partage (facultatif)</label>
                    <textarea class="field-input" id="og-desc" rows="2" wire:model="form.og_description" @error('form.og_description') aria-invalid="true" aria-describedby="og-desc-error" @enderror></textarea>
                    @error('form.og_description')<p class="field-error" id="og-desc-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif
            @if ($editingType === 'page')
                <div class="mb-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="field-label" for="seo-robots">Indexation</label>
                        <select class="field-input" id="seo-robots" wire:model="form.robots"><option value="index">Indexer la page</option><option value="noindex">Ne pas indexer</option></select>
                    </div>
                    <div>
                        <label class="field-label" for="seo-prio">Priorité du sitemap (0 à 1)</label>
                        <input class="field-input" id="seo-prio" type="text" inputmode="decimal" wire:model="form.sitemap_priority" @error('form.sitemap_priority') aria-invalid="true" aria-describedby="seo-prio-error" @enderror>
                        @error('form.sitemap_priority')<p class="field-error" id="seo-prio-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="field-label" for="seo-freq">Fréquence du sitemap</label>
                        <select class="field-input" id="seo-freq" wire:model="form.sitemap_changefreq"><option value="">Par défaut</option>@foreach (\App\Livewire\Admin\Seo\Index::CHANGEFREQ as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="field-label" for="seo-canon">Adresse canonique (facultatif)</label>
                    <input class="field-input" id="seo-canon" type="text" wire:model="form.canonical_path" placeholder="/exemple" @error('form.canonical_path') aria-invalid="true" aria-describedby="seo-canon-error" @enderror>
                    <p class="field-help">Vide : l’adresse de la page. Jamais de paramètre ni de barre finale.</p>
                    @error('form.canonical_path')<p class="field-error" id="seo-canon-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endif
        </form>
        <x-slot:footer>
            <button type="button" class="btn btn-line" data-close-modal>Annuler</button>
            @if ($canSaveEditing)<button type="submit" form="seo-form" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>@endif
        </x-slot:footer>
    </x-admin.modal>
</div>
