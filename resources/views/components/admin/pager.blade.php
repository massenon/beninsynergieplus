{{-- Pagination Livewire (WithPagination) : précédent / suivant avec texte, pas seulement des flèches. --}}
@props(['paginator'])
@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between gap-3" aria-label="Pagination">
        <button type="button" class="btn btn-sm btn-line" wire:click="previousPage" @disabled($paginator->onFirstPage())>Précédent</button>
        <p class="text-sm text-muted" aria-live="polite">Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }} · {{ $paginator->total() }} résultats</p>
        <button type="button" class="btn btn-sm btn-line" wire:click="nextPage" @disabled(! $paginator->hasMorePages())>Suivant</button>
    </nav>
@endif
