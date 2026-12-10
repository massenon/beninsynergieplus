// Point d'entrée UNIQUE des toasts (TOAST_INSTRUCTION TI-01). SweetAlert2 est chargé à la demande.
import '../css/toast.css';

let Swal;
const seen = new Map();
const load = async () => (Swal ??= (await import('sweetalert2/dist/sweetalert2.esm.js')).default);
const TIMER = { success: 4000, info: 5000, warning: 7000, error: 0 };

export async function toast({ type = 'info', title = '', message = '', position } = {}) {
    if (!title) return;
    const key = type + title + message;
    const now = Date.now();
    if (now - (seen.get(key) ?? 0) < 2000) return; // dédoublonnage (TI-08)
    seen.set(key, now);

    const S = await load();
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const mobile = matchMedia('(max-width: 767px)').matches;
    const base = TIMER[type] ?? 0;
    const modal = document.querySelector('dialog[open]');

    S.fire({
        toast: true,
        icon: ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info',
        title,
        text: message || undefined,
        target: modal ?? 'body',
        position: mobile ? 'top' : (position ?? (document.body.dataset.zone === 'admin' ? 'top-end' : 'top')),
        timer: base ? base + Math.floor((title + message).length / 20) * 1000 : undefined,
        timerProgressBar: !reduce && !!base,
        showConfirmButton: false,
        showCloseButton: true,
        closeButtonHtml: '<span aria-hidden="true">×</span>',
        // focusConfirm / returnFocus : inutiles (et signalés par SweetAlert2) pour un toast, qui ne prend jamais le focus
        didOpen: (el) => {
            el.setAttribute('role', type === 'error' || type === 'warning' ? 'alert' : 'status');
            el.setAttribute('aria-live', type === 'error' || type === 'warning' ? 'assertive' : 'polite');
            el.querySelector('.swal2-close')?.setAttribute('aria-label', 'Fermer la notification');
            el.addEventListener('mouseenter', S.stopTimer);
            el.addEventListener('mouseleave', S.resumeTimer);
        },
        customClass: { popup: `bsy-toast bsy-toast--${type}` },
        showClass: reduce ? { popup: '' } : undefined,
        hideClass: reduce ? { popup: '' } : undefined,
    });
}

window.toast = toast;
// Événement Livewire : $this->dispatch('toast', type: 'success', title: '…')
// Un seul écouteur pour éviter les doublons (document survit à wire:navigate).
if (!window.__toastBound) {
    window.__toastBound = true;
    window.addEventListener('toast', (e) => {
        const d = e.detail;
        toast(Array.isArray(d) ? d[0] : d);
    });
}
