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

/* ---------- Formulaires provisoires (jusqu'à la phase 6) : l'envoi prépare un e-mail (mailto), comme refonte.js / site.js ---------- */
const DEFAULT_MAIL = 'contact@beninsynergieplus.org';
d.addEventListener('change', (e) => {
    const f = e.target.closest('form[data-mailto]');
    const other = f?.querySelector('[data-other]');
    const field = f?.querySelector('[data-other-field]');
    if (other && field) field.hidden = !other.checked;
});
d.addEventListener('submit', (e) => {
    const f = e.target.closest('form[data-mailto]');
    if (!f) return;
    e.preventDefault();
    const status = f.querySelector('[data-status]');
    if (!f.checkValidity()) {
        f.reportValidity();
        if (status) status.textContent = 'Merci de compléter les champs obligatoires.';
        return;
    }
    const to = f.getAttribute('data-mailto') || DEFAULT_MAIL;
    const groups = {};
    const order = [];
    [...f.elements].forEach((el) => {
        if (!el.name || el.type === 'submit' || el.type === 'button') return;
        if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
        if (!String(el.value).trim()) return;
        if (!groups[el.name]) { groups[el.name] = []; order.push(el.name); }
        groups[el.name].push(el.value.trim());
    });
    const body = order.map((k) => `${k} : ${groups[k].join(', ')}`).join('\n');
    const subject = encodeURIComponent(f.getAttribute('data-subject') || 'Message depuis le site');
    if (status) status.textContent = `Votre application de messagerie s’ouvre avec le message prêt à envoyer. Si rien ne s’ouvre, écrivez-nous à ${to}.`;
    location.href = `mailto:${to}?subject=${subject}&body=${encodeURIComponent(body)}`;
});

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
