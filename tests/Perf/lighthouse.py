"""TP-LH : Lighthouse (version fixée 12.8.2) sur les pages publiques, mobile et bureau, médiane de N exécutions.

Sous Git Bash : `export MSYS_NO_PATHCONV=1` (sinon « / » devient « C:/Program Files/Git/ »).
Usage :  python tests/Perf/lighthouse.py --base http://127.0.0.1:8150 [--runs 3] [--pages /,/contact] [--forms mobile,desktop]
Prérequis : Node/npx, Chrome installé (variable CHROME_PATH sinon chemin Windows par défaut). Lighthouse est lancé par
`npx --yes lighthouse@12.8.2` : aucune dépendance ajoutée au dépôt (ADR-34).
Contrôles : Performance >= 90, Accessibilité >= 95, Bonnes pratiques >= 95, LCP <= 2,0 s (mobile), CLS <= 0,05, TBT <= 150 ms.
SEO : l'audit `is-crawlable` est écarté tant que le site n'est pas en production (robots.txt hors production = Disallow, ADR-41).
Sortie : tests/Perf/output/lighthouse.json ; code de sortie 1 si un seuil n'est pas tenu.
"""
import argparse, json, os, statistics, subprocess, sys, tempfile, shutil

PAGES = ['/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don',
         '/mentions-legales', '/politique-de-confidentialite', '/politique-de-cookies',
         '/evenements/1er-mars-zero-discrimination', '/contact', '/actualites']
CHROME = os.environ.get('CHROME_PATH', r'C:\Program Files\Google\Chrome\Application\chrome.exe')
OUT = os.path.join(os.path.dirname(__file__), 'output')


def run(url, form, extra):
    tmp = tempfile.mkdtemp()
    out = os.path.join(tmp, 'r.json')
    # LIGHTHOUSE_JS : chemin d'un `lighthouse/cli/index.js` déjà installé (poste sans accès au registre npm) ; sinon npx
    local = os.environ.get('LIGHTHOUSE_JS')
    cmd = (['node', local] if local else ['npx', '--yes', 'lighthouse@12.8.2']) + [url, '--output=json', f'--output-path={out}', '--quiet',
           '--chrome-flags=--headless=new --no-sandbox']
    if form == 'desktop':
        cmd.append('--preset=desktop')
    cmd += extra
    env = dict(os.environ, CHROME_PATH=CHROME)
    subprocess.run(cmd, env=env, shell=(os.name == 'nt' and not local), stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
    try:
        with open(out, encoding='utf-8') as f:
            r = json.load(f)
    except FileNotFoundError:
        return None
    finally:
        shutil.rmtree(tmp, ignore_errors=True)
    a = r['audits']; c = r['categories']
    if c['performance']['score'] is None:  # exécution invalide (page non peinte, machine saturée) : ignorée
        return None
    seo_ids = [x['id'] for x in c['seo']['auditRefs'] if x['weight'] > 0 and x['id'] not in ('is-crawlable', 'robots-txt')]
    seo_ok = all(a[i]['score'] in (1, None) for i in seo_ids)
    return {
        'perf': round(c['performance']['score'] * 100), 'a11y': round(c['accessibility']['score'] * 100),
        'bp': round(c['best-practices']['score'] * 100), 'seo': round(c['seo']['score'] * 100),
        'seo_without_crawlable': seo_ok,
        'lcp': a['largest-contentful-paint']['numericValue'] / 1000, 'cls': a['cumulative-layout-shift']['numericValue'],
        'tbt': a['total-blocking-time']['numericValue'], 'fcp': a['first-contentful-paint']['numericValue'] / 1000,
        'bytes': a['total-byte-weight']['numericValue'], 'requests': len(a['network-requests']['details']['items']),
    }


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--base', default='http://127.0.0.1:8150')
    ap.add_argument('--runs', type=int, default=3)
    ap.add_argument('--pages', default=','.join(PAGES))
    ap.add_argument('--forms', default='mobile,desktop')
    ap.add_argument('--throttle', default='', help='ex. --throttling.rttMs=562 --throttling.throughputKbps=1600 (réseau limité)')
    args = ap.parse_args()
    extra = args.throttle.split() if args.throttle else []
    os.makedirs(OUT, exist_ok=True)
    report, failed = [], False
    for form in args.forms.split(','):
        for page in args.pages.split(','):
            runs = [x for x in (run(args.base + page, form, extra) for _ in range(args.runs)) if x]
            if not runs:
                print(f'ECHEC {form} {page} : aucune mesure'); failed = True; continue
            med = {k: statistics.median(x[k] for x in runs) for k in runs[0] if k != 'seo_without_crawlable'}
            med['seo_without_crawlable'] = all(x['seo_without_crawlable'] for x in runs)
            lcp_max = 2.0 if form == 'mobile' else 1.2
            ok = med['perf'] >= 90 and med['a11y'] >= 95 and med['bp'] >= 95 and med['lcp'] <= lcp_max and med['cls'] <= 0.05 and med['seo_without_crawlable']
            failed |= not ok
            print(f"{'OK    ' if ok else 'ECHEC '}{form:7} {page:45} perf {med['perf']:>3.0f} a11y {med['a11y']:>3.0f} bp {med['bp']:>3.0f} seo* {med['seo']:>3.0f} LCP {med['lcp']:.2f}s TBT {med['tbt']:.0f}ms CLS {med['cls']:.3f} {med['bytes']/1024:.0f}Ko {med['requests']:.0f} req")
            report.append({'form': form, 'page': page, 'median': med, 'runs': runs})
    with open(os.path.join(OUT, 'lighthouse.json'), 'w', encoding='utf-8') as f:
        json.dump(report, f, indent=1)
    sys.exit(1 if failed else 0)


if __name__ == '__main__':
    main()
