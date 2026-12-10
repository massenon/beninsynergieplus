// JS de l'administration et des écrans d'authentification.
import './toast';
import './modals';
import './confirm';
import './idle';
import './editor';

const d = document;

/* Tiroir de navigation (< 1024 px) : burger, Échap, clic extérieur, navigation */
function drawer(open) {
    const side = d.getElementById('admin-sidebar');
    const btn = d.getElementById('admin-burger');
    const scrim = d.getElementById('admin-scrim');
    if (!side || !btn) return;
    side.dataset.open = open ? 'true' : 'false';
    scrim?.toggleAttribute('hidden', !open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) side.querySelector('a,button')?.focus();
}

d.addEventListener('click', (e) => {
    if (e.target.closest('#admin-burger')) {
        const btn = d.getElementById('admin-burger');
        drawer(btn.getAttribute('aria-expanded') !== 'true');
    } else if (e.target.closest('#admin-scrim') || e.target.closest('#admin-sidebar a')) {
        drawer(false);
    }
    // Cloche de notifications
    const bell = e.target.closest('[data-bell-toggle]');
    const bellPanel = d.getElementById('bell-panel');
    if (bell && bellPanel) {
        const open = bellPanel.hasAttribute('hidden');
        bellPanel.toggleAttribute('hidden', !open);
        bell.setAttribute('aria-expanded', open ? 'true' : 'false');
    } else if (bellPanel && !e.target.closest('#bell-panel')) {
        bellPanel.setAttribute('hidden', '');
        d.querySelector('[data-bell-toggle]')?.setAttribute('aria-expanded', 'false');
    }
    // Menu utilisateur
    const um = e.target.closest('[data-user-menu-toggle]');
    const panel = d.getElementById('user-menu');
    if (um && panel) {
        const open = panel.hasAttribute('hidden');
        panel.toggleAttribute('hidden', !open);
        um.setAttribute('aria-expanded', open ? 'true' : 'false');
    } else if (panel && !e.target.closest('#user-menu')) {
        panel.setAttribute('hidden', '');
        d.querySelector('[data-user-menu-toggle]')?.setAttribute('aria-expanded', 'false');
    }
});

d.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    const btn = d.getElementById('admin-burger');
    if (btn?.getAttribute('aria-expanded') === 'true') {
        drawer(false);
        btn.focus();
    }
    const bp = d.getElementById('bell-panel');
    if (bp && !bp.hasAttribute('hidden')) {
        bp.setAttribute('hidden', '');
        d.querySelector('[data-bell-toggle]')?.focus();
    }
    const panel = d.getElementById('user-menu');
    if (panel && !panel.hasAttribute('hidden')) {
        panel.setAttribute('hidden', '');
        d.querySelector('[data-user-menu-toggle]')?.focus();
    }
});

/* Toasts issus de la session */
function flushFlashToasts() {
    d.querySelectorAll('[data-toast]').forEach((el) => {
        try { window.toast(JSON.parse(el.dataset.toast)); } catch (e) { /* ignoré */ }
        el.remove();
    });
}

/* Confirmation d'action destructrice : SweetAlert2 est chargé via toast.js ; ici une simple garde « double envoi » */
d.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.once === undefined) return;
    if (form.dataset.sent) { e.preventDefault(); return; }
    form.dataset.sent = '1';
    form.querySelector('[type=submit]')?.setAttribute('aria-busy', 'true');
});

let first = true;
function onPage() {
    drawer(false);
    flushFlashToasts();
    if (!first) d.getElementById('contenu')?.focus({ preventScroll: true });
    first = false;
}
d.addEventListener('livewire:navigated', onPage);
if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', () => { if (first) onPage(); });
else if (first) onPage();

/* WCAG 2.1.1 : une zone qui défile horizontalement (tableaux larges) doit se parcourir au clavier. Le tabindex n'est posé que
   lorsque la zone défile réellement ; un observateur suit les rendus de Livewire et les changements de largeur. */
let scrollZonesQueued = false;
function focusScrollZones() {
    scrollZonesQueued = false;
    d.querySelectorAll('main .overflow-x-auto').forEach((z) => {
        const scrolls = z.scrollWidth > z.clientWidth + 1;
        if (scrolls && !z.hasAttribute('tabindex')) { z.setAttribute('tabindex', '0'); z.dataset.gnTab = '1'; }
        else if (!scrolls && z.dataset.gnTab === '1') { z.removeAttribute('tabindex'); delete z.dataset.gnTab; }
    });
}
function queueScrollZones() {
    if (scrollZonesQueued) return;
    scrollZonesQueued = true;
    requestAnimationFrame(focusScrollZones);
}
queueScrollZones();
addEventListener('resize', queueScrollZones);
d.addEventListener('livewire:navigated', queueScrollZones);
new MutationObserver(queueScrollZones).observe(d.documentElement, { childList: true, subtree: true });
