// Confirmations SweetAlert2 (MODAL_DELETE_POPUP_WARNING). Chargé à la demande, dans le même chunk que les toasts.
import '../css/toast.css';

let Swal;
const load = async () => (Swal ??= (await import('sweetalert2/dist/sweetalert2.esm.js')).default);

export async function confirmAction({ title, text = '', button = 'Confirmer', cancel = 'Annuler', level = 1, phrase = null }) {
    const S = await load();
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const res = await S.fire({
        icon: 'warning',
        title,
        text,
        showCancelButton: true,
        focusCancel: true,
        reverseButtons: true,
        confirmButtonText: button,
        cancelButtonText: cancel,
        buttonsStyling: false,
        returnFocus: true,
        allowOutsideClick: false,
        // MD-04 : le bouton le plus sûr (Annuler) garde le focus initial, même quand une phrase est à saisir
        didOpen: () => S.getCancelButton()?.focus(),
        target: d().querySelector('dialog[open]') ?? 'body',
        customClass: {
            popup: 'bsy-modal',
            confirmButton: level >= 2 ? 'btn btn-red' : 'btn btn-violet',
            cancelButton: 'btn btn-line',
        },
        showClass: reduce ? { popup: '' } : undefined,
        hideClass: reduce ? { popup: '' } : undefined,
        ...(phrase ? {
            input: 'text',
            inputLabel: `Pour confirmer, saisissez « ${phrase} »`,
            inputAttributes: { autocomplete: 'off', autocapitalize: 'characters', spellcheck: 'false' },
            preConfirm: (v) => (v ?? '').trim() === phrase || S.showValidationMessage(`Saisissez exactement « ${phrase} ».`),
        } : {}),
    });
    return res.isConfirmed;
}

const d = () => document;
window.confirmAction = confirmAction;

// Boutons [data-confirm] : demande confirmation, puis appelle la méthode Livewire du composant parent (le serveur reste l'autorité).
document.addEventListener('click', async (e) => {
    const b = e.target.closest('[data-confirm]');
    if (!b) return;
    e.preventDefault();
    e.stopPropagation();
    const ok = await confirmAction({
        title: b.dataset.confirmTitle, text: b.dataset.confirmText, button: b.dataset.confirmButton,
        level: Number(b.dataset.confirmLevel || 1), phrase: b.dataset.confirmPhrase || null,
    });
    if (!ok) return;
    const root = b.closest('[wire\\:id]');
    let args = [];
    try { args = JSON.parse(b.dataset.args || '[]'); } catch { args = []; }
    if (root && window.Livewire) window.Livewire.find(root.getAttribute('wire:id'))?.call(b.dataset.call, ...args);
}, true);
