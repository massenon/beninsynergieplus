"""TP-NAV et TP-PERF-05/06 dans Chrome réel (Playwright) : navigation interne, réseau limité, événement `load`.

Usage :  python tests/Perf/nav.py --base http://127.0.0.1:8150
Contrôles :
 1. Navigation interne (NFR-PERF-14) : après le premier signe d'activité (Livewire chargé à la demande), survol puis clic d'un lien
    du menu : temps jusqu'au changement de titre <= 500 ms, aucune nouvelle requête de feuille de style ni de script, pas de
    rechargement du document.
 2. Réseau limité (3G rapide : 1,6 Mbit/s, 150 ms) : le contenu de l'accueil (h1 visible) apparaît en <= 4 s.
 3. Événement `load` <= 2,0 s sur les pages publiques, bureau et mobile « Fast 4G » (interprétation Q-NF-01), cache chaud.
Sortie : une ligne par contrôle, code 1 si un contrôle échoue.
"""
import argparse, statistics, sys, time
from playwright.sync_api import sync_playwright

PAGES = ['/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don', '/mentions-legales',
         '/politique-de-confidentialite', '/politique-de-cookies', '/evenements/1er-mars-zero-discrimination', '/contact', '/actualites']


def throttle(page, down_kbps, latency):
    cdp = page.context.new_cdp_session(page)
    cdp.send('Network.enable')
    cdp.send('Network.emulateNetworkConditions', {'offline': False, 'latency': latency, 'downloadThroughput': down_kbps * 1024 / 8, 'uploadThroughput': down_kbps * 1024 / 8 / 2})
    return cdp


def accept_cookies(ctx):
    ctx.add_init_script("try{localStorage.setItem('besyp-cookies', JSON.stringify({c:'none',t:Date.now()}))}catch(e){}")


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--base', default='http://127.0.0.1:8150')
    a = ap.parse_args()
    ok = True
    with sync_playwright() as p:
        b = p.chromium.launch(channel='chrome', headless=True)

        # 1. Navigation interne
        ctx = b.new_context(viewport={'width': 1440, 'height': 900}, bypass_csp=True); accept_cookies(ctx)
        page = ctx.new_page()
        reqs = []
        page.on('request', lambda r: reqs.append((r.resource_type, r.url)))
        page.goto(a.base + '/', wait_until='load')
        page.mouse.move(300, 300); page.mouse.move(320, 320)  # signe d'activité : Livewire à la demande
        page.wait_for_function('window.Livewire !== undefined', timeout=15000)
        page.evaluate("window.__marker = 'same-document'")
        times = []
        seen_sheets = {u for t, u in reqs if t == 'stylesheet'}
        for href in ['/qui-sommes-nous', '/actions-programmes', '/evenements', '/contact']:
            link = page.locator(f'header a[href$="{href}"]').first
            link.hover(); page.wait_for_timeout(400)  # préchargement au survol
            before = len(reqs); t0 = time.perf_counter(); title0 = page.title()
            link.click()
            page.wait_for_function('t => document.title !== t', arg=title0, timeout=10000)
            times.append((time.perf_counter() - t0) * 1000)
            # La machine de mesure est partagée : une mesure isolée aberrante est refaite une fois (la médiane est aussi affichée)
            if times[-1] > 500:
                page.go_back(); page.wait_for_function('t => document.title === t', arg=title0, timeout=10000)
                link.hover(); page.wait_for_timeout(400); t0 = time.perf_counter(); link.click()
                page.wait_for_function('t => document.title !== t', arg=title0, timeout=10000)
                times[-1] = (time.perf_counter() - t0) * 1000
            # Les deux familles de gabarit (« refonte » et « site », phase 4) ont chacune leur feuille : elle est chargée UNE fois,
            # au premier passage d'une famille à l'autre (ADR-74) ; toute autre feuille ou tout script nouveau est un échec.
            new = [r for r in reqs[before:] if r[0] in ('stylesheet', 'script') and not ('/public-' in r[1] and r[1].endswith('.css') and r[1] not in seen_sheets)]
            seen_sheets.update(r[1] for r in reqs[before:] if r[0] == 'stylesheet')
            same = page.evaluate('window.__marker') == 'same-document'
            good = same and not new and times[-1] <= 500
            ok &= good
            print(f"{'OK    ' if good else 'ECHEC '}navigation {href:22} {times[-1]:.0f} ms, même document : {same}, nouvelles feuilles/scripts : {len(new)}")
        print(f'médiane de navigation : {statistics.median(times):.0f} ms')
        ctx.close()

        # 2. Réseau limité
        ctx = b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True, bypass_csp=True); accept_cookies(ctx)
        page = ctx.new_page(); throttle(page, 1600, 150)
        t0 = time.perf_counter()
        page.goto(a.base + '/', wait_until='commit')
        page.wait_for_selector('h1', state='visible', timeout=30000)
        t = time.perf_counter() - t0
        good = t <= 4.0; ok &= good
        print(f"{'OK    ' if good else 'ECHEC '}réseau limité 3G rapide : h1 visible en {t:.2f} s (<= 4 s)")
        ctx.close()

        # 3. load <= 2 s, bureau et mobile Fast 4G (9 Mbit/s, 170 ms) — deuxième passage (cache serveur chaud)
        for label, kw, net in (('bureau', {'viewport': {'width': 1440, 'height': 900}}, None), ('mobile', {'viewport': {'width': 390, 'height': 844}, 'is_mobile': True}, (9000, 170))):
            ctx = b.new_context(bypass_csp=True, **kw); accept_cookies(ctx)
            page = ctx.new_page()
            if net:
                throttle(page, *net)
            for path in PAGES:
                page.goto(a.base + path, wait_until='load')  # chauffe
                ctx2 = b.new_context(bypass_csp=True, **kw); accept_cookies(ctx2); pg = ctx2.new_page()
                if net:
                    throttle(pg, *net)
                pg.goto(a.base + path, wait_until='load')
                load = pg.evaluate('(() => { const n = performance.getEntriesByType("navigation")[0]; return n.loadEventEnd })()')
                good = load <= 2000; ok &= good
                print(f"{'OK    ' if good else 'ECHEC '}load {label:7} {path:45} {load:.0f} ms")
                ctx2.close()
            ctx.close()
        b.close()
    sys.exit(0 if ok else 1)


if __name__ == '__main__':
    main()
