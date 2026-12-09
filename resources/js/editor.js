// Éditeur de texte riche limité (plan 7.1) : zone contenteditable + barre d'outils, synchronisée avec un textarea lié à Livewire.
// Tout est délégué sur `document`. Le serveur assainit toujours le HTML (App\Support\Html\HtmlSanitizer) : ce code n'est qu'une aide à la saisie.
const d = document;

function sync(root) {
    const area = root.querySelector('.rich__area');
    const input = root.querySelector('[data-rich-input]');
    if (!area || !input) return;
    input.value = area.innerHTML;
    input.dispatchEvent(new Event('input', { bubbles: true }));
}

d.addEventListener('mousedown', (e) => {
    if (e.target.closest('.rich__bar button')) e.preventDefault(); // garde la sélection dans la zone
});

d.addEventListener('click', (e) => {
    const btn = e.target.closest('.rich__bar button');
    if (!btn) return;
    const root = btn.closest('[data-rich]');
    const area = root.querySelector('.rich__area');
    area.focus();
    if (btn.hasAttribute('data-link')) {
        const url = window.prompt('Adresse du lien (https://…, mailto:… ou /page)');
        if (url) d.execCommand('createLink', false, url.trim());
    } else {
        d.execCommand(btn.dataset.cmd, false, btn.dataset.arg || null);
    }
    sync(root);
});

d.addEventListener('input', (e) => {
    const area = e.target.closest?.('.rich__area');
    if (area) sync(area.closest('[data-rich]'));
});

// Collage : texte brut seulement (pas de styles venus de Word ou d'un site)
d.addEventListener('paste', (e) => {
    const area = e.target.closest?.('.rich__area');
    if (!area) return;
    e.preventDefault();
    const text = (e.clipboardData || window.clipboardData).getData('text/plain');
    d.execCommand('insertText', false, text);
});
