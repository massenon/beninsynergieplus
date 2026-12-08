// Modales natives <dialog> (MODAL_FORMULAIRE_CRUD MC-01..MC-04). Délégué sur `document` : survit à wire:navigate.
const d = document;
let trigger = null;

const find = (name) => d.querySelector(`dialog[data-modal="${CSS.escape(name)}"]`);
const nameOf = (e) => (e.detail && (e.detail.name ?? e.detail[0]?.name)) || null;

export function openModal(name) {
    const dlg = find(name);
    if (!dlg || dlg.open) return;
    trigger = d.activeElement instanceof HTMLElement ? d.activeElement : null;
    delete dlg.dataset.dirty;
    dlg.showModal();
    (dlg.querySelector('[data-autofocus]') ?? dlg.querySelector('input:not([type=hidden]),select,textarea') ?? dlg.querySelector('h2'))?.focus();
}

window.addEventListener('open-modal', (e) => { const n = nameOf(e); if (n) openModal(n); });
window.addEventListener('close-modal', (e) => { const n = nameOf(e); if (n) find(n)?.close(); });

d.addEventListener('click', (e) => {
    const x = e.target.closest('[data-close-modal]');
    if (x) {
        x.closest('dialog')?.dispatchEvent(new Event('cancel', { cancelable: true }));
        return;
    }
    // Clic sur le voile : ferme seulement si rien n'a été saisi (MC-03)
    if (e.target instanceof HTMLDialogElement && e.target.open && !e.target.dataset.dirty) e.target.close();
});

d.addEventListener('input', (e) => {
    const dlg = e.target.closest?.('dialog[data-modal]');
    if (dlg) dlg.dataset.dirty = '1';
});

// Échap ou « Annuler » : confirmation si le formulaire a été modifié
d.addEventListener('cancel', async (e) => {
    const dlg = e.target;
    if (!(dlg instanceof HTMLDialogElement) || !dlg.dataset.modal) return;
    e.preventDefault();
    if (dlg.dataset.dirty && window.confirmAction) {
        const ok = await window.confirmAction({
            title: 'Abandonner les modifications ?', text: 'Ce que vous avez saisi ne sera pas enregistré.',
            button: 'Quitter sans enregistrer', cancel: 'Rester', level: 1,
        });
        if (!ok) return;
    }
    dlg.close();
}, true);

// Retour du focus au déclencheur à la fermeture (MC-02)
d.addEventListener('close', (e) => {
    const dlg = e.target;
    if (!(dlg instanceof HTMLDialogElement) || !dlg.dataset.modal) return;
    delete dlg.dataset.dirty;
    if (trigger && d.contains(trigger)) trigger.focus();
    trigger = null;
}, true);
