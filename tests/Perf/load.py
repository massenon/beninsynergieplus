"""TP-CHARGE : charge sur pages publiques (et rafale de formulaires pour les limiteurs).

Usage :  python tests/Perf/load.py --base http://127.0.0.1:8150 --users 50 --seconds 60 [--admin-users 0] [--burst]
Chaque « utilisateur » est un fil qui parcourt les pages publiques avec une pause de 0,3 à 1,2 s (comportement de lecture).
Rapport : nombre de requêtes, erreurs 5xx, p50/p95/p99, débit. Seuils du plan (NFR-PERF-16) : 0 erreur 5xx, p95 <= 1,5 s.
--burst : 12 envois rapides vers /newsletter (limiteur `newsletter`) : doit renvoyer des 429 au-delà du seuil. Les envois
portent une adresse `@example.invalid` SANS jeton valide : rien n'est enregistré.
Limite : la mesure dépend de la machine qui l'exécute (voir PLAN_IMPLEMENTATION, phase 9). Sur la machine de développement,
le client et le serveur se partagent les mêmes cœurs : les temps sont pessimistes.
"""
import argparse, random, statistics, threading, time, urllib.request, urllib.error, urllib.parse, json, sys

PAGES = ['/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don', '/mentions-legales',
         '/politique-de-confidentialite', '/contact', '/actualites', '/evenements/1er-mars-zero-discrimination']


def fetch(url, data=None):
    t0 = time.perf_counter()
    try:
        req = urllib.request.Request(url, data=data, headers={'Accept-Encoding': 'identity', 'User-Agent': 'besyp-load/1'})
        with urllib.request.urlopen(req, timeout=30) as r:
            r.read(); status = r.status
    except urllib.error.HTTPError as e:
        status = e.code
    except Exception:
        status = 0
    return status, time.perf_counter() - t0


def worker(base, stop, results):
    while time.time() < stop:
        s, dt = fetch(base + random.choice(PAGES))
        results.append((s, dt))
        time.sleep(random.uniform(0.3, 1.2))


def pct(values, p):
    values = sorted(values)
    return values[min(len(values) - 1, int(len(values) * p))] if values else 0


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--base', default='http://127.0.0.1:8150')
    ap.add_argument('--users', type=int, default=50)
    ap.add_argument('--seconds', type=int, default=60)
    ap.add_argument('--burst', action='store_true')
    a = ap.parse_args()
    for p in PAGES:  # chauffe le cache de contenu
        fetch(a.base + p)
    results, threads = [], []
    stop = time.time() + a.seconds
    for _ in range(a.users):
        t = threading.Thread(target=worker, args=(a.base, stop, results)); t.start(); threads.append(t)
    for t in threads:
        t.join()
    times = [d for s, d in results]
    errors = sum(1 for s, _ in results if s == 0 or s >= 500)
    print(f'{a.users} utilisateurs, {a.seconds} s : {len(results)} requêtes ({len(results)/a.seconds:.1f}/s), {errors} erreur(s) 5xx/réseau')
    print(f'p50 {pct(times,.5)*1000:.0f} ms  p95 {pct(times,.95)*1000:.0f} ms  p99 {pct(times,.99)*1000:.0f} ms  max {max(times)*1000:.0f} ms')
    ok = errors == 0 and pct(times, .95) <= 1.5
    if a.burst:
        codes = [fetch(a.base + '/newsletter', urllib.parse.urlencode({'email': f'rafale{i}@example.invalid'}).encode())[0] for i in range(12)]
        print('rafale /newsletter :', codes)
        ok = ok and 429 in codes and codes[0] != 429
    print('OK' if ok else 'ECHEC')
    sys.exit(0 if ok else 1)


if __name__ == '__main__':
    main()
