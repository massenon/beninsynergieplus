<?php

declare(strict_types=1);

namespace Tests\Feature\Phase9;

/** TP-PERF-01 et TP-PERF-04 : en-têtes de cache, compression (règles Apache), budgets des fichiers construits, JS et CSS du site public. */
class HttpAndAssetsTest extends Phase9TestCase
{
    public function test_htaccess_declare_compression_et_cache_immuable_des_fichiers_empreints(): void
    {
        $rules = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('BROTLI_COMPRESS', $rules);
        $this->assertStringContainsString('DEFLATE', $rules);
        foreach (['text/html', 'text/css', 'application/javascript', 'image/svg+xml'] as $type) {
            $this->assertStringContainsString($type, $rules);
        }
        $this->assertMatchesRegularExpression('~\^/build/assets/#">\s*Header set Cache-Control "public, max-age=31536000, immutable"~', $rules);
        $this->assertStringContainsString('max-age=2592000', $rules, 'images : un mois');
        // Chaque bloc est protégé : sans le module, la règle est ignorée au lieu de casser le site (500)
        foreach (['mod_brotli.c', 'mod_deflate.c', 'mod_headers.c', 'mod_expires.c', 'mod_filter.c'] as $module) {
            $this->assertStringContainsString("<IfModule {$module}>", $rules);
        }
        // Les formats déjà compressés ne sont jamais recompressés
        $this->assertMatchesRegularExpression('~SetEnvIfNoCase Request_URI .*webp.*woff2?.* no-gzip~', $rules);
    }

    public function test_pages_html_ne_sont_jamais_mises_en_cache_partagee_et_les_flux_le_sont(): void
    {
        // Chaque page porte un jeton de formulaire signé et un nonce CSP propres à la requête : pas de cache HTML (ADR-72)
        $cache = (string) $this->get('/')->headers->get('Cache-Control');
        $this->assertStringContainsString('no-cache', $cache);
        $this->assertStringNotContainsString('public', $cache);
        foreach (['/sitemap.xml', '/manifest.webmanifest'] as $url) {
            $this->assertStringContainsString('max-age=3600', (string) $this->get($url)->headers->get('Cache-Control'), $url);
        }
        $this->assertSame(0, \count($this->get('/')->headers->getCookies()), 'aucun cookie sur le site public (D-09)');
    }

    public function test_budget_des_feuilles_et_scripts_construits(): void
    {
        $manifest = $this->manifest();
        if ($manifest === null) {
            $this->markTestSkipped('public/build absent : lancer `npm run build`.');
        }
        foreach (['resources/css/public-refonte.css', 'resources/css/public-site.css'] as $css) {
            $this->assertArrayHasKey($css, $manifest);
            $size = $this->gz(public_path('build/'.$manifest[$css]['file']));
            $this->assertLessThanOrEqual(25 * 1024, $size, "{$css} : {$size} octets compressés (NFR-PERF-08 : 25 Ko)");
        }
        // JS public au chargement : entrée + imports STATIQUES (Livewire est à la demande, SweetAlert2 absent)
        $entry = $manifest['resources/js/public.js'];
        $files = [$entry['file']];
        foreach ($entry['imports'] ?? [] as $key) {
            $files[] = $manifest[$key]['file'];
        }
        $total = array_sum(array_map(fn (string $f): int => $this->gz(public_path('build/'.$f)), $files));
        $this->assertLessThanOrEqual(10 * 1024, $total, "JS public au chargement : {$total} octets compressés");
        foreach ($files as $f) {
            $this->assertStringNotContainsString('sweetalert', strtolower($f), 'SweetAlert2 ne doit pas être dans le chemin critique du site public');
            $this->assertStringNotContainsString('swal2', (string) file_get_contents(public_path('build/'.$f)));
        }
        // Le CSS de SweetAlert2 ne doit pas être attaché à l'entrée publique (il l'était via toast.js avant la phase 9)
        $this->assertSame([], $entry['css'] ?? []);
        // Police latine préchargée : un seul fichier ≈ 37 Ko
        $font = collect($manifest)->first(fn (array $m, string $k): bool => str_contains($k, 'Montserrat-latin-normal'));
        $this->assertLessThanOrEqual(40 * 1024, filesize(public_path('build/'.$font['file'])));
    }

    public function test_les_pages_publiques_ne_chargent_ni_sweetalert_ni_feuille_de_toast_et_une_seule_feuille(): void
    {
        foreach (['/', '/qui-sommes-nous', '/contact', '/actualites', '/devenir-membre'] as $url) {
            $html = (string) $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('sweetalert', strtolower($html), $url);
            $this->assertStringNotContainsString('toast-', $html, $url);
            $this->assertSame(1, preg_match_all('~<link rel="stylesheet"~', $html), "{$url} : une seule feuille de style (NFR-PERF-09)");
        }
    }

    public function test_livewire_est_ecrit_inerte_sur_le_site_public(): void
    {
        $html = (string) $this->get('/')->getContent();
        $this->assertSame(1, preg_match_all('~<script type="text/plain" data-lw-lazy[^>]*src="[^"]*livewire[^"]*"[^>]*data-csrf~', $html), 'balise Livewire inerte, avec ses attributs');
        $this->assertSame(0, preg_match_all('~<script(?![^>]*type="text/plain")[^>]*livewire[^>]*src|<script(?![^>]*type="text/plain")[^>]*src="[^"]*livewire~', $html), 'aucune balise Livewire active');
        $this->assertStringContainsString('wire:navigate', $html, 'les liens gardent leur attribut : navigation fluide dès que Livewire est chargé');
    }

    public function test_la_page_d_erreur_et_la_page_de_saturation_sont_autonomes(): void
    {
        $html = (string) view('errors.busy')->render();
        $this->assertStringContainsString('très sollicité', $html);
        $this->assertStringNotContainsString('<footer', $html, 'aucune lecture de base dans la page de saturation');
    }

    public function test_l_image_du_lcp_est_prechargee_avec_le_meme_srcset(): void
    {
        $html = (string) $this->get('/')->getContent();
        $this->assertSame(1, preg_match('~<link rel="preload" as="image" fetchpriority="high" href="([^"]+)" imagesrcset="([^"]+)" imagesizes="([^"]+)">~', $html, $m), 'préchargement du LCP');
        $this->assertSame(1, preg_match('~<img[^>]*src="'.preg_quote($m[1], '~').'"[^>]*srcset="'.preg_quote($m[2], '~').'"[^>]*sizes="'.preg_quote($m[3], '~').'"[^>]*fetchpriority="high"~', $html), 'même fichier, même srcset que l’image affichée');
        // Une page sans image prioritaire n'émet rien
        $this->assertStringNotContainsString('rel="preload" as="image"', (string) $this->get('/mentions-legales')->getContent());
    }

    public function test_poids_des_images_du_site(): void
    {
        $files = array_merge(glob(public_path('assets/img/*.webp')) ?: [], glob(storage_path('app/public/media/**/*.webp')) ?: [], glob(storage_path('app/public/media/*/*.webp')) ?: []);
        if ($files === []) {
            $this->markTestSkipped('aucune image locale.');
        }
        foreach ($files as $file) {
            $kb = filesize($file) / 1024;
            preg_match('~-(\d+)\.webp$~', $file, $m);
            $width = (int) ($m[1] ?? 0);
            $max = $width > 0 && $width <= 640 ? 150 : 250; // NFR-PERF-11
            $this->assertLessThanOrEqual($max, $kb, basename($file).' : '.round($kb).' Ko');
        }
    }
}
