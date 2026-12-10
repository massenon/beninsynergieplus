#!/usr/bin/env python3
"""
Tests de parité visuelle (TP-PAR) : site Laravel contre le site statique de référence `besyp-refonte`.

Pour chaque page et chaque largeur (1440, 1024, 768, 390 px) : capture pleine page dans Chrome réel
(Playwright, channel « chrome »), mouvement réduit, bandeau de cookies déjà accepté, images chargées ;
puis comparaison pixel à pixel. Échec si plus de 0,3 % des pixels diffèrent (seuil du plan, §4.8), si les
hauteurs diffèrent de plus de 8 px, si le texte de <main> diffère (hors écarts acceptés EC-*), si un lien
interne diffère après correspondance .html -> adresse propre, ou si la console contient une erreur.

Prérequis : voir README.md. Usage :
    python tests/Parity/parity.py [--laravel http://127.0.0.1:8147] [--static http://127.0.0.1:8148] [--only qui-sommes-nous] [--widths 1440,390]
"""
from __future__ import annotations

import argparse
import datetime
import html
import io
import json
import re
import sys
from pathlib import Path

import numpy as np
from PIL import Image
from playwright.sync_api import sync_playwright

THRESHOLD = 0.003  # 0,3 % des pixels (plan 4.8)
PIXEL_TOLERANCE = 12  # écart de canal toléré (anticrénelage)
HEIGHT_TOLERANCE = 8
WIDTHS = [1440, 1024, 768, 390]

# (identifiant, page statique, page Laravel)
PAGES = [
    ('accueil', 'index.html', '/'),
    ('qui-sommes-nous', 'qui-sommes-nous.html', '/qui-sommes-nous'),
    ('actions-programmes', 'actions-programmes.html', '/actions-programmes'),
    ('evenements', 'evenements.html', '/evenements'),
    ('devenir-membre', 'devenir-membre.html', '/devenir-membre'),
    ('faire-un-don', 'faire-un-don.html', '/faire-un-don'),
    ('mentions-legales', 'mentions-legales.html', '/mentions-legales'),
    ('politique-de-confidentialite', 'politique-de-confidentialite.html', '/politique-de-confidentialite'),
    ('politique-de-cookies', 'politique-de-cookies.html', '/politique-de-cookies'),
    ('evenement-mars', '1er-mars-zero-discrimination.html', '/evenements/1er-mars-zero-discrimination'),
    ('evenement-festival', 'festival-identites-cultures.html', '/evenements/festival-identites-cultures'),
    ('evenement-vih', '1er-decembre-vih-sida.html', '/evenements/1er-decembre-vih-sida'),
]

STATIC_TO_CLEAN = {
    'index.html': '/',
    '1er-mars-zero-discrimination.html': '/evenements/1er-mars-zero-discrimination',
    'festival-identites-cultures.html': '/evenements/festival-identites-cultures',
    '1er-decembre-vih-sida.html': '/evenements/1er-decembre-vih-sida',
}

OUT = Path(__file__).parent / 'output'

# Insère « Actualités » (après Événements) et « Contact » (après Devenir membre) dans le menu de la référence statique.
MENU_INJECTION = """() => {
    const ul = document.querySelector('header nav ul'); if (!ul) return;
    const find = (frag) => [...ul.querySelectorAll('li')].find((li) => (li.querySelector('a')?.getAttribute('href') || '').includes(frag));
    const make = (after, href, label) => { if (!after) return; const li = after.cloneNode(true); const a = li.querySelector('a');
        a.setAttribute('href', href); a.removeAttribute('aria-current'); a.textContent = label; after.after(li); };
    make(find('evenements'), 'actualites', 'Actualités');
    make(find('devenir-membre'), 'contact', 'Contact');
}"""


def norm_text(s: str) -> str:
    s = html.unescape(re.sub(r'<[^>]+>', ' ', s))  # balisage retiré, une espace à la place de chaque balise
    s = s.replace(' ', ' ').replace(' ', ' ')
    s = re.sub(r'\s+', ' ', s).strip()
    # Écarts acceptés : chiffres officiels (D-13) et espace avant ponctuation
    s = re.sub(r'\b20 associations\b', '50 associations', s)
    s = re.sub(r'(associations affiliées) 20(?!\d)', r'\1 50', s)
    s = re.sub(r'(?<!\d)14\+ (Années)', lambda m: f'{datetime.date.today().year - 2010}+ ' + m.group(1), s)
    # EC-13 : les cartes d'événements de l'accueil lisent les fiches (libellés et casse de la fiche, comme la page Événements)
    for pattern, repl in EC13_EVENT_TEXTS:
        s = re.sub(pattern, repl, s, flags=re.I)
    return s


# Libellés des cartes d'événements de l'accueil : référence statique (« & », majuscules) -> fiche d'administration
EC13_EVENT_TEXTS = [
    (r'Plaidoyer (?:&|et) Droits', 'Plaidoyer et droits'),
    (r'Événement Culturel', 'Événement culturel'),
    (r'Santé (?:&|et) Prévention', 'Santé et prévention'),
    (r'1er Mars : Journée Mondiale Zéro Discrimination', '1er mars : Journée mondiale Zéro Discrimination'),
    (r'1er Décembre : Journée Internationale de Lutte contre le VIH/SIDA', '1er décembre : Journée internationale de lutte contre le VIH/SIDA'),
]


EC13_DOM_PAIRS = [
    ('Plaidoyer & Droits', 'Plaidoyer et droits'), ('Plaidoyer et Droits', 'Plaidoyer et droits'),
    ('Événement Culturel', 'Événement culturel'),
    ('Santé & Prévention', 'Santé et prévention'), ('Santé et Prévention', 'Santé et prévention'),
    ('1er Mars : Journée Mondiale Zéro Discrimination', '1er mars : Journée mondiale Zéro Discrimination'),
    ('1er Décembre : Journée Internationale de Lutte contre le VIH/SIDA', '1er décembre : Journée internationale de lutte contre le VIH/SIDA'),
]
EC13_DOM = """(pairs) => { const w = document.createTreeWalker(document.querySelector('main') || document.body, NodeFilter.SHOW_TEXT);
    const nodes = []; while (w.nextNode()) nodes.push(w.currentNode);
    nodes.forEach((n) => { let t = n.nodeValue; pairs.forEach(([a, b]) => { t = t.split(a).join(b); }); if (t !== n.nodeValue) n.nodeValue = t; }); }"""


def clean_href(href: str) -> str:
    href = re.sub(r'^https?://[^/]+', lambda m: '' if 'ganho' not in m.group(0) and 'besyp' not in m.group(0) else m.group(0), href)
    if href == 'index.html#contact':  # la page Contact remplace l'ancre absente de l'accueil (EC-06)
        return 'contact'
    base, _, frag = href.partition('#')
    base = base.lstrip('/')
    if base in STATIC_TO_CLEAN:
        base = STATIC_TO_CLEAN[base].lstrip('/')
    elif base.endswith('.html'):
        base = base[:-5]
    return base.rstrip('/') + (('#' + frag) if frag else '')


SUPPLEMENT = Path(__file__).resolve().parents[2] / 'resources' / 'css' / 'site.css'


def prepare(page, url: str, width: int, console: list[str], reference: bool = False):
    page.set_viewport_size({'width': width, 'height': 900})
    page.on('console', lambda m: console.append(m.text) if m.type in ('error', 'warning') else None)
    page.on('pageerror', lambda e: console.append(str(e)))
    page.goto(url, wait_until='networkidle')
    if reference:
        # Correctifs de présentation ADR-19 (pied de page à 768 px, en-tête à 1024 px) appliqués aussi à la référence : écarts voulus.
        page.add_style_tag(path=str(SUPPLEMENT))
        page.evaluate("document.querySelector('header')?.setAttribute('data-site-chrome', '')")
        # EC-11 : la référence reçoit aussi les entrées de menu « Actualités » et « Contact » (même balisage que Laravel)
        page.evaluate(MENU_INJECTION)
        # EC-13 : les libellés des cartes d'événements de l'accueil viennent des fiches ; la référence reçoit les mêmes (écart décidé),
        # pour que la comparaison de pixels ne mesure que de vraies régressions.
        page.evaluate(EC13_DOM, [[a, b] for a, b in EC13_DOM_PAIRS])
    page.add_style_tag(content='*{animation:none!important;transition:none!important;scroll-behavior:auto!important}')
    # EC-11 : la zone du menu (navigation de l'en-tête et bouton du menu mobile) est décidée comme écart : exclue de la comparaison de pixels.
    page.add_style_tag(content='header nav{visibility:hidden!important}')
    # EC-12 : la zone du formulaire (assistant en 3 étapes, XOF, consentement, leurres) est décidée comme écart : remplacée de part et d'autre
    # par un bloc de hauteur fixe ; le texte et les liens du formulaire sortent aussi de la comparaison (le reste de la page reste soumis au seuil).
    page.evaluate("""() => document.querySelectorAll('main form[data-mailto], main form[data-fm]').forEach((f) => {
        const b = document.createElement('div'); b.className = 'parity-form'; b.style.cssText = 'height:640px;background:#ddd'; f.replaceWith(b); })""")
    page.evaluate("""() => { document.querySelectorAll('img[loading=lazy]').forEach(i => i.loading = 'eager');
        document.querySelectorAll('.reveal').forEach(e => e.classList.add('in')); }""")
    page.evaluate("() => Promise.all([...document.images].map(i => i.decode().catch(() => null)))")
    page.wait_for_function("() => [...document.images].every(i => i.complete && i.naturalWidth > 0)", timeout=20000)
    page.evaluate('document.fonts.ready')
    page.wait_for_timeout(250)


def collect(page):
    return page.evaluate("""() => {
        const main = document.querySelector('main');
        return {
            text: main ? (() => { const c = main.cloneNode(true); c.querySelectorAll('.sr-only').forEach(e => e.remove()); return c.innerHTML; })() : '',
            links: main ? [...main.querySelectorAll('a[href]')].map(a => a.getAttribute('href')) : [],
            overflow: document.documentElement.scrollWidth - document.documentElement.clientWidth,
        };
    }""")


def diff_ratio(a: Image.Image, b: Image.Image) -> tuple[float, tuple[int, int, int, int] | None]:
    h = max(a.height, b.height)
    w = max(a.width, b.width)
    pa = np.full((h, w, 3), 255, dtype=np.int16)
    pb = np.full((h, w, 3), 255, dtype=np.int16)
    pa[: a.height, : a.width] = np.asarray(a.convert('RGB'))
    pb[: b.height, : b.width] = np.asarray(b.convert('RGB'))
    mask = (np.abs(pa - pb) > PIXEL_TOLERANCE).any(axis=2)
    if not mask.any():
        return 0.0, None
    ys, xs = np.where(mask)
    return float(mask.sum()) / mask.size, (int(xs.min()), int(ys.min()), int(xs.max()), int(ys.max()))


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument('--laravel', default='http://127.0.0.1:8147')
    ap.add_argument('--static', dest='static', default='http://127.0.0.1:8148')
    ap.add_argument('--only', default='')
    ap.add_argument('--widths', default=','.join(map(str, WIDTHS)))
    ap.add_argument('--threshold', type=float, default=THRESHOLD)
    args = ap.parse_args()
    widths = [int(x) for x in args.widths.split(',')]
    OUT.mkdir(exist_ok=True)
    report: list[dict] = []
    failures = 0

    with sync_playwright() as p:
        browser = p.chromium.launch(channel='chrome')
        for pid, static_path, laravel_path in PAGES:
            if args.only and args.only != pid:
                continue
            for width in widths:
                row = {'page': pid, 'width': width, 'problems': []}
                shots, infos = {}, {}
                for side, url in (('static', f"{args.static}/{static_path}"), ('laravel', f"{args.laravel}{laravel_path}")):
                    ctx = browser.new_context(reduced_motion='reduce', locale='fr-FR', device_scale_factor=1, bypass_csp=True)
                    ctx.add_init_script("try{localStorage.setItem('besyp-cookies',JSON.stringify({c:'none',t:Date.now()}))}catch(e){}")
                    page = ctx.new_page()
                    console: list[str] = []
                    prepare(page, url, width, console, reference=(side == 'static'))
                    shots[side] = Image.open(io.BytesIO(page.screenshot(full_page=True)))
                    infos[side] = collect(page)
                    infos[side]['console'] = console
                    ctx.close()
                ratio, box = diff_ratio(shots['static'], shots['laravel'])
                row.update(ratio=round(ratio * 100, 3), size_static=shots['static'].size, size_laravel=shots['laravel'].size, box=box)
                if ratio > args.threshold:
                    row['problems'].append(f"écart de pixels {ratio * 100:.3f} % > {args.threshold * 100:.1f} %")
                if abs(shots['static'].height - shots['laravel'].height) > HEIGHT_TOLERANCE:
                    row['problems'].append(f"hauteurs {shots['static'].height} / {shots['laravel'].height}")
                if norm_text(infos['static']['text']) != norm_text(infos['laravel']['text']):
                    row['problems'].append('texte de <main> différent')
                ls = [clean_href(h) for h in infos['static']['links']]
                ll = [clean_href(h) for h in infos['laravel']['links']]
                if ls != ll:
                    row['problems'].append('liens différents : ' + str([x for x in zip(ls, ll) if x[0] != x[1]][:3]))
                if infos['laravel']['overflow'] > 0:
                    row['problems'].append(f"débordement horizontal de {infos['laravel']['overflow']} px")
                bad = [c for c in infos['laravel']['console'] if 'favicon' not in c]
                if bad:
                    row['problems'].append('console : ' + bad[0][:120])
                if row['problems']:
                    failures += 1
                    stem = f"{pid}-{width}"
                    shots['static'].save(OUT / f"{stem}-static.png")
                    shots['laravel'].save(OUT / f"{stem}-laravel.png")
                print(('ECHEC ' if row['problems'] else 'OK    ') + f"{pid:30s} {width:5d}  {row['ratio']:.3f} %  " + '; '.join(row['problems']))
                report.append(row)
        browser.close()

    (OUT / 'rapport.json').write_text(json.dumps(report, indent=1, ensure_ascii=False, default=str), encoding='utf-8')
    print(f"\n{len(report) - failures}/{len(report)} comparaisons conformes ; rapport : {OUT / 'rapport.json'}")
    return 1 if failures else 0


if __name__ == '__main__':
    sys.exit(main())
