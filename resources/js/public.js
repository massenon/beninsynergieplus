// JS du site public : menu, bandeau de cookies, annonce de page. Aucune dépendance.
// Tout est délégué sur `document` (qui survit à wire:navigate) et initialisé à `livewire:navigated`.
import './toast';

const KEY = 'besyp-cookies'; // clé reprise de besyp-refonte
const YEAR = 365 * 24 * 3600 * 1000;
const d = document;

/* ---------- Menu mobile (spécification refonte.js) ---------- */
function setMenu(open) {
    const btn = d.getElementById('menu-btn');
    const panel = d.getElementById('menu');
    if (!btn || !panel) return;
    panel.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    const o = btn.querySelector('[data-open]');
    const c = btn.querySelector('[data-close]');
    if (o) o.hidden = open;
    if (c) c.hidden = !open;
}

d.addEventListener('click', (e) => {
    const btn = e.target.closest('#menu-btn');
    if (btn) {
        setMenu(btn.getAttribute('aria-expanded') !== 'true');
        return;
    }
    if (e.target.closest('#menu a')) setMenu(false);
});

d.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const btn = d.getElementById('menu-btn');
    if (btn && btn.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        btn.focus();
    }
});

/* ---------- Bandeau de cookies (clé besyp-cookies, 12 mois) ---------- */
const read = () => {
    try {
        const v = JSON.parse(localStorage.getItem(KEY));
        if (v && v.t && Date.now() - v.t < YEAR) return v;
    } catch (e) { /* stockage indisponible */ }
    return null;
};
const save = (c) => {
    try { localStorage.setItem(KEY, JSON.stringify({ c, t: Date.now() })); } catch (e) { /* ignoré */ }
};
const banner = () => d.getElementById('ck-banner');

function openBanner() {
    const b = banner();
    if (!b) return;
    b.hidden = false;
    b.querySelector('.ck-main')?.focus();
}

function closeBanner() {
    const b = banner();
    if (b) b.hidden = true;
}

// Mesure d'audience : chargée UNIQUEMENT après « Tout accepter », jamais avant (décision du 2026-12-07).
function loadAnalytics() {
    const b = banner();
    const src = b?.dataset.analyticsSrc;
    if (!src || window.__analyticsLoaded || read()?.c !== 'all') return;
    window.__analyticsLoaded = true;
    const s = d.createElement('script');
    s.src = src;
    s.defer = true;
    if (b.dataset.analyticsSite) s.dataset.site = b.dataset.analyticsSite;
    s.nonce = b.dataset.nonce || '';
    d.head.appendChild(s);
}

d.addEventListener('click', (e) => {
    const choice = e.target.closest('[data-ck]');
    if (choice) {
        save(choice.getAttribute('data-ck'));
        closeBanner();
        loadAnalytics();
        return;
    }
    if (e.target.closest('[data-cookie-settings]')) {
        e.preventDefault();
        openBanner();
    }
});

d.addEventListener('keydown', (e) => {
    const b = banner();
    if (e.key === 'Escape' && b && !b.hidden) {
        save('none');
        closeBanner();
    }
});

/* ---------- Formulaires provisoires (jusqu'à la phase 6) : l'envoi prépare un e-mail (mailto), comme refonte.js ---------- */
d.addEventListener('submit', (e) => {
    const f = e.target.closest('form[data-mailto]');
    if (!f) return;
    e.preventDefault();
    const lines = [];
    [...f.elements].forEach((el) => {
        if (!el.name || el.type === 'submit') return;
        if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
        if (el.value) lines.push(`${el.name} : ${el.value}`);
    });
    const subject = encodeURIComponent(f.getAttribute('data-subject') || 'Message depuis le site');
    location.href = `mailto:contact@beninsynergieplus.org?subject=${subject}&body=${encodeURIComponent(lines.join('\n'))}`;
});

/* ---------- Toasts issus de la session (survivent à wire:navigate) ---------- */
function flushFlashToasts() {
    d.querySelectorAll('[data-toast]').forEach((el) => {
        try { window.toast(JSON.parse(el.dataset.toast)); } catch (e) { /* ignoré */ }
        el.remove();
    });
}

/* ---------- Initialisation à chaque affichage de page ---------- */
let first = true;
function onPage() {
    setMenu(false);
    if (!read()) openBanner(); else loadAnalytics();
    flushFlashToasts();
    if (!first) {
        // Annonce de la nouvelle page aux lecteurs d'écran et focus sur <main> (LY-33)
        const ann = d.getElementById('route-announcer');
        if (ann && d.title) ann.textContent = d.title;
        d.getElementById('contenu')?.focus({ preventScroll: true });
    }
    first = false;
}

d.addEventListener('livewire:navigated', onPage);
if (d.readyState === 'loading') {
    d.addEventListener('DOMContentLoaded', () => {
        // livewire:navigated est aussi émis au premier chargement ; ce garde évite un double appel
        if (first) onPage();
    });
} else if (first) {
    onPage();
}
