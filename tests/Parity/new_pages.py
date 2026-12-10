#!/usr/bin/env python3
"""
Pages sans équivalent statique (EC-06) et navigation Livewire : Chrome réel, 4 largeurs.
Vérifie : pas de débordement horizontal, console propre, un seul h1, images avec alt, et la navigation
`wire:navigate` (titre mis à jour, focus sur <main>, menu refermé, pas de script dupliqué, console propre).
Usage : python tests/Parity/new_pages.py [--laravel http://127.0.0.1:8147]
"""
from __future__ import annotations

import argparse
import sys

from playwright.sync_api import sync_playwright

PAGES = ['/contact', '/actualites', '/inconnu-404']
WIDTHS = [1440, 1024, 768, 390]


def main() -> int:
    ap = argparse.ArgumentParser()
    ap.add_argument('--laravel', default='http://127.0.0.1:8147')
    base = ap.parse_args().laravel
    problems: list[str] = []
    with sync_playwright() as p:
        browser = p.chromium.launch(channel='chrome')
        for width in WIDTHS:
            ctx = browser.new_context(viewport={'width': width, 'height': 900}, reduced_motion='reduce', locale='fr-FR')
            ctx.add_init_script("try{localStorage.setItem('besyp-cookies',JSON.stringify({c:'none',t:Date.now()}))}catch(e){}")
            page = ctx.new_page()
            console: list[str] = []
            page.on('console', lambda m: console.append(m.text) if m.type in ('error', 'warning') and 'favicon' not in m.text and '404' not in m.text else None)
            page.on('pageerror', lambda e: console.append(str(e)))
            for path in PAGES:
                page.goto(base + path, wait_until='networkidle')
                info = page.evaluate("""() => ({
                    over: document.documentElement.scrollWidth - document.documentElement.clientWidth,
                    h1: document.querySelectorAll('h1').length,
                    noalt: [...document.images].filter(i => !i.hasAttribute('alt')).length,
                    lang: document.documentElement.lang })""")
                tag = f'{path} @{width}'
                if info['over'] > 0: problems.append(f"{tag} : débordement {info['over']} px")
                if info['h1'] != 1: problems.append(f"{tag} : {info['h1']} h1")
                if info['noalt']: problems.append(f"{tag} : {info['noalt']} image(s) sans attribut alt")
                if info['lang'] != 'fr': problems.append(f'{tag} : lang={info["lang"]}')
            # Navigation Livewire : accueil -> Qui sommes-nous -> Contact
            page.goto(base + '/', wait_until='networkidle')
            page.evaluate("window.__marker = 'garde'")
            # Livewire est chargé à la demande (phase 9, ADR-75) : un signe d'activité du visiteur le déclenche ; avant, les liens
            # sont de simples liens. Le test joue donc un déplacement de souris et attend Livewire avant de cliquer.
            page.mouse.move(200, 200); page.mouse.move(220, 230)
            for _ in range(150):  # wait_for_function évalue du texte : refusé par la CSP ; on interroge par evaluate
                if page.evaluate('window.Livewire !== undefined'):
                    break
                page.wait_for_timeout(100)
            if width < 1440:
                page.click('#menu-btn')
            page.click('#menu a[href$="/qui-sommes-nous"]')
            page.wait_for_url('**/qui-sommes-nous', timeout=15000)
            page.wait_for_function("document.title.startsWith('Qui sommes-nous')", timeout=15000)
            if page.evaluate('window.__marker') != 'garde': problems.append(f'@{width} : la navigation a rechargé la page (wire:navigate inactif)')
            if page.evaluate("document.activeElement && document.activeElement.id") != 'contenu': problems.append(f'@{width} : focus non placé sur <main> après navigation')
            if page.evaluate("document.querySelectorAll('script[src*=\"build/assets/public\"]').length") > 1: problems.append(f'@{width} : script public dupliqué')
            if width < 1440 and page.evaluate("document.getElementById('menu').classList.contains('open')"): problems.append(f'@{width} : menu non refermé')
            page.go_back()
            page.wait_for_function("document.title.startsWith('BESYP')", timeout=15000)
            if console: problems.append(f'@{width} : console : ' + console[0][:140])
            ctx.close()
        browser.close()
    for pb in problems:
        print('ECHEC', pb)
    print('OK : pages nouvelles et navigation conformes' if not problems else f'{len(problems)} problème(s)')
    return 1 if problems else 0


if __name__ == '__main__':
    sys.exit(main())
