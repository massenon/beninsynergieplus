<div class="max-w-3xl">
    @if ($intro !== '')<p class="mb-5 text-muted">{{ $intro }}</p>@endif
    <form wire:submit="save" novalidate class="card">
        @foreach ($fields as $id => $f)
            <div class="mb-4">
                @if ($f['type'] === 'bool')
                    <label class="flex items-center gap-2 font-bold"><input type="checkbox" wire:model="values.{{ $id }}" @disabled(! $f['editable'])> {{ $f['label'] }}</label>
                @else
                    <label class="field-label" for="sf-{{ $id }}">{{ $f['label'] }}</label>
                    @if ($f['type'] === 'textarea')<textarea class="field-input min-h-28" id="sf-{{ $id }}" wire:model="values.{{ $id }}" @disabled(! $f['editable']) @error('values.'.$id) aria-invalid="true" aria-describedby="sf-{{ $id }}-err" @enderror></textarea>
                    @else<input class="field-input" id="sf-{{ $id }}" type="{{ $f['type'] === 'number' ? 'text' : 'text' }}" @if ($f['type'] === 'number') inputmode="numeric" @endif wire:model="values.{{ $id }}" @disabled(! $f['editable']) @error('values.'.$id) aria-invalid="true" aria-describedby="sf-{{ $id }}-err" @enderror>@endif
                @endif
                @isset($f['help'])<p class="field-help">{{ $f['help'] }}</p>@endisset
                @error('values.'.$id)<p class="field-error" id="sf-{{ $id }}-err" role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
        @if ($canUpdate)<button type="submit" class="btn btn-violet" wire:loading.attr="disabled" wire:target="save">Enregistrer</button>@else<p class="text-sm text-muted">Lecture seule : vous n’avez pas le droit de modifier ces réglages.</p>@endif
    </form>
</div>
