// Verrouillage automatique (THREESTEP TS-41/TS-44) : avertissement 60 s avant, « Rester connecté », synchro des onglets.
const d = document;
const body = d.body;

function initIdle() {
    if (body.dataset.zone !== 'admin' || window.__idleBound) return;
    window.__idleBound = true;

    const lockAfter = Number(body.dataset.lockAfter || 900) * 1000;
    const warnBefore = Number(body.dataset.warnBefore || 60) * 1000;
    const unlockUrl = body.dataset.unlockUrl;
    const loginUrl = body.dataset.loginUrl;
    const csrf = () => d.querySelector('meta[name=csrf-token]')?.content ?? d.querySelector('input[name=_token]')?.value ?? '';
    const channel = 'BroadcastChannel' in window ? new BroadcastChannel('besyp-auth') : null;

    let last = Date.now();
    let lastPing = Date.now();
    let active = false;
    let locked = false;

    const touch = () => {
        const now = Date.now();
        if (now - last < 1000) return;
        last = now;
        active = true;
    };
    ['pointerdown', 'keydown', 'scroll', 'touchstart', 'mousemove'].forEach((ev) => addEventListener(ev, touch, { passive: true, capture: true }));

    async function ping() {
        lastPing = Date.now();
        active = false;
        try {
            await fetch(body.dataset.pingUrl, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' } });
            channel?.postMessage({ type: 'activity' });
        } catch { /* hors ligne : le verrouillage reste côté serveur */ }
    }

    const lock = () => {
        if (locked) return;
        locked = true;
        channel?.postMessage({ type: 'lock' });
        location.assign(unlockUrl);
    };

    const dialog = d.getElementById('idle-dialog');
    const secs = dialog?.querySelector('[data-idle-seconds]');

    dialog?.addEventListener('cancel', (e) => e.preventDefault());
    d.addEventListener('click', (e) => {
        if (!e.target.closest('[data-idle-stay]')) return;
        last = Date.now();
        dialog?.close();
        ping();
    });

    setInterval(() => {
        const idle = Date.now() - last;
        const remaining = lockAfter - idle;
        if (remaining <= 0) { lock(); return; }
        if (remaining <= warnBefore) {
            if (dialog && !dialog.open) { dialog.showModal(); dialog.querySelector('[data-idle-stay]')?.focus(); }
            if (secs) secs.textContent = String(Math.ceil(remaining / 1000));
        } else if (dialog?.open) {
            dialog.close();
        }
        // Activité réelle de l'utilisateur sans requête : on prévient le serveur pour qu'il ne verrouille pas à tort
        if (active && Date.now() - lastPing > lockAfter / 3) ping();
    }, 1000);

    channel?.addEventListener('message', (e) => {
        if (e.data?.type === 'lock') location.assign(unlockUrl);
        if (e.data?.type === 'logout') location.assign(loginUrl);
        if (e.data?.type === 'activity') last = Date.now();
    });
    d.addEventListener('submit', (e) => { if (e.target.matches?.('[data-logout]')) channel?.postMessage({ type: 'logout' }); });

    // Cloche : le compteur est interrogé toutes les 60 s, onglet visible ; X-Poll => ne compte pas comme activité
    const refreshBell = async () => {
        if (d.visibilityState !== 'visible' || !body.dataset.countUrl) return;
        try {
            const r = await fetch(body.dataset.countUrl, { credentials: 'same-origin', headers: { 'X-Poll': '1', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            if (!r.ok) return;
            const { unread } = await r.json();
            const badge = d.querySelector('[data-bell-count]');
            const label = d.querySelector('[data-bell-label]');
            if (badge) { badge.textContent = unread > 99 ? '99+' : String(unread); badge.hidden = unread === 0; }
            if (label) label.textContent = `${unread} ${unread > 1 ? 'notifications non lues' : 'notification non lue'}`;
        } catch { /* ignoré */ }
    };
    setInterval(refreshBell, 60000);
}

// Requêtes Livewire : 423 = session verrouillée, 419 = jeton expiré
d.addEventListener('livewire:init', () => {
    window.Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 423) { preventDefault(); location.assign(body.dataset.unlockUrl || '/verrouille'); }
            if (status === 419) { preventDefault(); window.toast?.({ type: 'warning', title: 'Session expirée', message: 'Reconnexion en cours…' }); setTimeout(() => location.assign(body.dataset.loginUrl || '/connexion'), 1200); }
        });
    });
    // Après un envoi invalide : le focus va sur le premier champ en erreur (MC-07)
    window.Livewire.hook('commit', ({ succeed }) => {
        succeed(() => queueMicrotask(() => d.querySelector('dialog[open] [aria-invalid="true"]')?.focus()));
    });
});

if (d.readyState === 'loading') d.addEventListener('DOMContentLoaded', initIdle); else initIdle();
