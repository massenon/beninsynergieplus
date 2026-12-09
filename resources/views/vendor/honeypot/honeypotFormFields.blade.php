@if($enabled)
    {{-- Leurre masqué par l'attribut `hidden` (règle `[hidden]{display:none}` de site.css) : aucun style en ligne, donc compatible avec la CSP
         même après une navigation wire:navigate (le nonce d'un <style> inséré changerait d'une page à l'autre). --}}
    <div id="{{ $nameFieldName }}_wrap" class="fm-hp" hidden aria-hidden="true">
        <input id="{{ $nameFieldName }}"
               name="{{ $nameFieldName }}"
               type="text"
               value=""
               @if ($livewireModel ?? false) wire:model.defer="{{ $livewireModel }}.{{ $unrandomizedNameFieldName }}" @endif
               autocomplete="nope"
               tabindex="-1">
        <input name="{{ $validFromFieldName }}"
               type="text"
               value="{{ $encryptedValidFrom }}"
               @if ($livewireModel ?? false) wire:model.defer="{{ $livewireModel }}.{{ $validFromFieldName }}" @endif
               autocomplete="off"
               tabindex="-1">
    </div>
@endif
