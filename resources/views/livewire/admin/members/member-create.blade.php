<div class="max-w-2xl">
    <p class="mb-3"><a class="font-bold text-indigo underline" href="{{ route('admin.members.index') }}" wire:navigate>← Tous les membres</a></p>
    <form wire:submit="save" novalidate class="card grid gap-4 sm:grid-cols-2">
        @foreach (['first_name' => ['Prénom', 'text', 'given-name'], 'last_name' => ['Nom', 'text', 'family-name'], 'email' => ['E-mail', 'email', 'off'], 'phone' => ['Téléphone (facultatif)', 'tel', 'off'], 'city' => ['Ville (facultatif)', 'text', 'off']] as $f => [$l, $type, $ac])
            <div><label class="field-label" for="mc-{{ $f }}">{{ $l }}</label><input class="field-input" id="mc-{{ $f }}" type="{{ $type }}" autocomplete="{{ $ac }}" wire:model.blur="{{ $f }}" @error($f) aria-invalid="true" aria-describedby="mc-{{ $f }}-err" @enderror>@error($f)<p class="field-error" id="mc-{{ $f }}-err" role="alert">{{ $message }}</p>@enderror</div>
        @endforeach
        <div><label class="field-label" for="mc-joined">Date d’adhésion</label><input class="field-input" id="mc-joined" type="date" wire:model="joined_at">@error('joined_at')<p class="field-error" role="alert">{{ $message }}</p>@enderror</div>
        <div class="sm:col-span-2"><button type="submit" class="btn btn-violet" wire:loading.attr="disabled">Enregistrer le membre</button></div>
    </form>
</div>
