{{-- Modale native <dialog> (MODAL_FORMULAIRE_CRUD). Ouverte par l'événement navigateur « open-modal » ({name}) ; JS : resources/js/modals.js.
     wire:ignore.self : Livewire ne doit pas retirer l'attribut `open` à chaque rendu. --}}
@props(['name', 'title', 'size' => 'md'])
<dialog wire:ignore.self data-modal="{{ $name }}" aria-labelledby="{{ $name }}-title" class="dlg dlg--{{ $size }}">
    <div class="dlg__panel">
        <header class="dlg__head">
            <h2 id="{{ $name }}-title" class="text-xl font-extrabold">{{ $title }}</h2>
            <button type="button" class="dlg__x" data-close-modal aria-label="Fermer">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </header>
        <div class="dlg__body">{{ $slot }}</div>
        @isset($footer)<footer class="dlg__foot">{{ $footer }}</footer>@endisset
    </div>
</dialog>
