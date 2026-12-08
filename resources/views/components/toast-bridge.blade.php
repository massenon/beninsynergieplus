{{-- Pont session -> toast : le message survit à wire:navigate car ce bloc est rendu à chaque page (TOAST_INSTRUCTION §3). --}}
@if (session('toast'))
    <div data-toast='@json(session('toast'))' hidden></div>
@endif
@if (session('status') && ! session('toast'))
    <div data-toast='@json(['type' => 'info', 'title' => (string) session('status')])' hidden></div>
@endif
