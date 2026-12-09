<div>
    <p class="mb-5 max-w-[68ch] text-muted">Ces chiffres s’affichent sur le site public (accueil, « Qui sommes-nous ? », textes de présentation). Les années d’action sont calculées à partir de l’année de création : elles se mettent à jour toutes seules chaque 1er janvier.</p>
    <section class="card max-w-xl" aria-labelledby="chiffres-h">
        <h2 id="chiffres-h" class="mb-4 text-lg font-extrabold">Chiffres officiels du réseau</h2>
        <form wire:submit="save" novalidate>
            @foreach (\App\Livewire\Admin\Settings\OfficialFigures::FIELDS as [$property, $label])
                <div class="mb-4">
                    <label class="field-label" for="{{ $property }}">{{ $label }}</label>
                    <input class="field-input" id="{{ $property }}" name="{{ $property }}" type="text" inputmode="numeric" wire:model="{{ $property }}" @disabled(! $canUpdate) required
                        @error($property) aria-invalid="true" aria-describedby="{{ $property }}-error" @enderror>
                    @error($property)<p class="field-error" id="{{ $property }}-error" role="alert">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <p class="mb-4 text-sm"><span class="field-label !mb-0">Années d’action (calculées)</span>{{ $years }} {{ $years > 1 ? 'ans' : 'an' }}</p>
            @if ($canUpdate)
                <button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>
            @else
                <p class="text-sm text-muted">Votre rôle permet de consulter ces chiffres, pas de les modifier.</p>
            @endif
        </form>
    </section>
</div>
