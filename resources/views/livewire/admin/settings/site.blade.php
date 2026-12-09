<div>
    <p class="mb-4 max-w-[70ch] text-muted">Informations de l’organisation utilisées sur le site public. Les chiffres officiels, les formulaires et les réseaux sociaux ont leurs propres écrans.</p>
    <nav aria-label="Autres paramètres" class="mb-4 flex flex-wrap gap-2 text-sm">
        <a class="pill" href="{{ route('admin.settings.index') }}" wire:navigate>Chiffres officiels</a>
        <a class="pill" href="{{ route('admin.settings.forms') }}" wire:navigate>Formulaires publics</a>
        <a class="pill" href="{{ route('admin.social.index') }}" wire:navigate>Réseaux sociaux</a>
    </nav>
    <div role="tablist" aria-label="Groupes de paramètres" class="tabs mb-4">
        @foreach ($groups as $key => [$label])
            <button type="button" role="tab" id="tab-s-{{ $key }}" aria-selected="{{ $group === $key ? 'true' : 'false' }}" aria-controls="panel-s" wire:click="$set('group', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>
    <section id="panel-s" role="tabpanel" aria-labelledby="tab-s-{{ $group }}" class="card max-w-3xl">
        <form wire:submit="save" novalidate>
            @foreach ($groups[$group][1] as $key => [$name, $type, , $help])
                @php($p = \App\Livewire\Admin\Settings\Site::prop($key))
                <div class="mb-4" wire:key="s-{{ $key }}">
                    <label class="field-label" for="st-{{ $p }}">{{ $name }}</label>
                    @if ($type === 'textarea')
                        <textarea class="field-input" id="st-{{ $p }}" rows="3" wire:model="values.{{ $p }}" @disabled(! $canEdit) @error('values.'.$p) aria-invalid="true" aria-describedby="st-{{ $p }}-error" @enderror></textarea>
                    @else
                        <input class="field-input" id="st-{{ $p }}" type="{{ $type }}" wire:model="values.{{ $p }}" @disabled(! $canEdit) @error('values.'.$p) aria-invalid="true" aria-describedby="st-{{ $p }}-error" @enderror>
                    @endif
                    @if ($help)<p class="field-help">{{ $help }}</p>@endif
                    @error('values.'.$p)<p class="field-error" id="st-{{ $p }}-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
            @if ($canEdit)<button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>
            @else<p class="text-sm text-muted">Votre rôle permet de consulter ces paramètres, pas de les modifier.</p>@endif
        </form>
    </section>
</div>
