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
// Durée de mémorisation du choix : réglage `cookies.memory_months` (12 mois par défaut), transmis par le bandeau
const keepMs = () => {
    const months = Number(d.getElementById('ck-banner')?.dataset.months);
    return months > 0 ? months * (YEAR / 12) : YEAR;
};
const read = () => {
    try {
        const v = JSON.parse(localStorage.getItem(KEY));
        if (v && v.t && Date.now() - v.t < keepMs()) return v;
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

/* ---------- Formulaires enregistrés (phase 6) : améliorations progressives, le formulaire fonctionne sans JavaScript ---------- */
d.addEventListener('change', (e) => {
    const f = e.target.closest('form[data-fm]');
    if (!f) return;
    const other = f.querySelector('[data-other]');
    const field = f.querySelector('[data-other-field]');
    if (other && field && e.target.name === 'amount_choice') field.hidden = !other.checked;
});
d.addEventListener('submit', (e) => {
    const f = e.target.closest('form[data-fm]');
    if (!f) return;
    if (f.dataset.sent === '1') { e.preventDefault(); return; }
    // Assistant : tant qu'on n'est pas à la dernière étape, Entrée avance au lieu d'envoyer
    if (f.hasAttribute('data-wizard') && f.dataset.wstep && f.dataset.wstep !== '3') { e.preventDefault(); wizardGo(f, +f.dataset.wstep + 1); return; }
    f.dataset.sent = '1';
    f.querySelectorAll('[data-fm-submit]').forEach((b) => { b.setAttribute('aria-disabled', 'true'); b.classList.add('is-sending'); });
});
function stepFields(f, n) { return [...f.querySelectorAll(`fieldset[data-step="${n}"] input, fieldset[data-step="${n}"] textarea, fieldset[data-step="${n}"] select`)]; }
function wizardGo(f, n, force) {
    const cur = +f.dataset.wstep || 1;
    if (n > cur && !force) {
        const bad = stepFields(f, cur).find((el) => !el.checkValidity());
        if (bad) { bad.reportValidity(); return; }
    }
    n = Math.max(1, Math.min(3, n));
    f.dataset.wstep = String(n);
    f.querySelectorAll('fieldset[data-step]').forEach((fs) => { fs.hidden = +fs.dataset.step !== n; });
    f.querySelectorAll('[data-step-label]').forEach((li) => { li.toggleAttribute('aria-current', +li.dataset.stepLabel === n); if (+li.dataset.stepLabel === n) li.setAttribute('aria-current', 'step'); li.classList.toggle('is-done', +li.dataset.stepLabel < n); });
    f.querySelector('[data-prev]').hidden = n === 1;
    f.querySelector('[data-next]').hidden = n === 3;
    f.querySelector('[data-final]').hidden = n !== 3;
    const info = f.querySelector('[data-stepinfo]');
    const title = f.querySelector(`fieldset[data-step="${n}"] legend`);
    if (info) info.textContent = title ? title.textContent : '';
    if (n === 3) recap(f);
    if (title && !force) { title.focus({ preventScroll: true }); f.scrollIntoView({ behavior: reduce() ? 'auto' : 'smooth', block: 'start' }); }
}
function recap(f) {
    const box = f.querySelector('[data-recap]');
    if (!box) return;
    const v = (n) => (f.elements[n]?.value || '').trim();
    const rows = [['Nom', `${v('first_name')} ${v('last_name')}`.trim()], ['E-mail', v('email')], ['Téléphone', v('phone')], ['Ville', v('city')]].filter((r) => r[1]);
    box.replaceChildren();
    const h = d.createElement('p'); h.className = 'font-bold'; h.textContent = 'Récapitulatif'; box.append(h);
    const dl = d.createElement('dl'); dl.className = 'fm-recap__list';
    rows.forEach(([k, val]) => { const dt = d.createElement('dt'); dt.textContent = k; const dd = d.createElement('dd'); dd.textContent = val; dl.append(dt, dd); });
    box.append(dl); box.hidden = false;
}
function initForms() {
    d.querySelectorAll('form[data-wizard]').forEach((f) => {
        f.querySelector('[data-steps]').hidden = false;
        f.querySelector('[data-stepinfo]').hidden = false;
        f.querySelector('[data-final]').hidden = true;
        wizardGo(f, +f.dataset.openStep || 1, true);
        if (!f.dataset.bound) {
            f.dataset.bound = '1';
            f.addEventListener('click', (e) => {
                if (e.target.closest('[data-next]')) wizardGo(f, +f.dataset.wstep + 1);
                if (e.target.closest('[data-prev]')) wizardGo(f, +f.dataset.wstep - 1);
            });
        }
    });
    d.querySelectorAll('form[data-fm]').forEach((f) => { f.dataset.sent = ''; f.querySelectorAll('[data-fm-submit]').forEach((b) => { b.removeAttribute('aria-disabled'); b.classList.remove('is-sending'); }); });
    // Erreurs : le résumé reçoit le focus (3.3.1) ; en cas d'erreur d'assistant, l'étape concernée est déjà ouverte
    const errs = d.querySelector('[data-fm-errors]');
    if (errs) errs.focus({ preventScroll: false });
}

/* ---------- Composants de page (slider, administration, apparition, compteurs) : initialisés à chaque page, nettoyés avant la suivante ---------- */
const reduce = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
let cleanups = [];

function initSlider() {
    const hero = d.querySelector('[data-slider]');
    if (!hero) return;
    const slides = [...hero.querySelectorAll('.slide')];
    const dots = [...hero.querySelectorAll('.dot')];
    let i = 0;
    let timer = null;
    const show = (n) => {
        i = (n + slides.length) % slides.length;
        slides.forEach((s, k) => {
            s.classList.toggle('on', k === i);
            s.setAttribute('aria-hidden', k === i ? 'false' : 'true');
            s.querySelectorAll('a').forEach((a) => { a.tabIndex = k === i ? 0 : -1; });
        });
        dots.forEach((x, k) => x.setAttribute('aria-current', k === i ? 'true' : 'false'));
    };
    const stop = () => { if (timer) { clearInterval(timer); timer = null; } };
    const play = () => { if (reduce() || timer) return; timer = setInterval(() => show(i + 1), 6500); };
    dots.forEach((x, k) => x.addEventListener('click', () => { show(k); stop(); }));
    hero.querySelector('[data-prev]')?.addEventListener('click', () => { show(i - 1); stop(); });
    hero.querySelector('[data-next]')?.addEventListener('click', () => { show(i + 1); stop(); });
    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('focusin', stop);
    hero.addEventListener('mouseleave', play);
    show(0);
    play();
    cleanups.push(stop);
}

function initTeam() {
    d.querySelectorAll('[data-team]').forEach((w) => {
        const sc = w.querySelector('.scroller');
        const p = w.querySelector('[data-tprev]');
        const n = w.querySelector('[data-tnext]');
        if (!sc || !p || !n) return;
        const upd = () => { p.disabled = sc.scrollLeft < 8; n.disabled = sc.scrollLeft + sc.clientWidth >= sc.scrollWidth - 8; };
        const behavior = () => (reduce() ? 'auto' : 'smooth');
        p.addEventListener('click', () => sc.scrollBy({ left: -sc.clientWidth * 0.8, behavior: behavior() }));
        n.addEventListener('click', () => sc.scrollBy({ left: sc.clientWidth * 0.8, behavior: behavior() }));
        sc.addEventListener('scroll', upd, { passive: true });
        window.addEventListener('resize', upd);
        cleanups.push(() => window.removeEventListener('resize', upd));
        upd();
    });
}

function initReveal() {
    const els = [...d.querySelectorAll('.reveal:not(.in)')];
    const counters = [...d.querySelectorAll('[data-count]')];
    if (!els.length && !counters.length) return;
    if (reduce() || !('IntersectionObserver' in window)) {
        els.forEach((e) => e.classList.add('in'));
        return;
    }
    const run = (el) => {
        const end = parseInt(el.getAttribute('data-count'), 10);
        const suffix = el.getAttribute('data-suffix') || '';
        let t0 = null;
        const step = (t) => {
            if (t0 === null) t0 = t;
            const p = Math.min((t - t0) / 1400, 1);
            el.textContent = Math.round(end * (1 - Math.pow(1 - p, 3))).toLocaleString('fr-FR') + (p === 1 ? suffix : '');
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => {
            if (!en.isIntersecting) return;
            en.target.classList.add('in');
            if (en.target.hasAttribute('data-count')) run(en.target);
            io.unobserve(en.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    els.forEach((e) => io.observe(e));
    counters.forEach((e) => io.observe(e));
    cleanups.push(() => io.disconnect());
}

d.addEventListener('livewire:navigating', () => {
    cleanups.forEach((fn) => fn());
    cleanups = [];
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
    initSlider();
    initTeam();
    initReveal();
    if (!read()) openBanner(); else loadAnalytics();
    flushFlashToasts();
    if (!first) {
        // Annonce de la nouvelle page aux lecteurs d'écran et focus sur <main> (LY-33)
        const ann = d.getElementById('route-announcer');
        if (ann && d.title) ann.textContent = d.title;
        d.getElementById('contenu')?.focus({ preventScroll: true });
    }
    first = false;
    initForms();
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
