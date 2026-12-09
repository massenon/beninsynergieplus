<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Seo\SeoBuilder;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/** robots.txt, sitemap.xml et manifeste dynamiques (SRS-SEO-10, -11, -18). */
class SeoController extends Controller
{
    private const CACHE = 'public, max-age=3600';

    public function robots(): Response
    {
        $base = SeoBuilder::base();
        // Hors production : rien n'est exploré (SRS-SEO-11).
        if (! app()->isProduction()) {
            return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => 'no-cache']);
        }
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /'.config('besyp.admin_prefix'),
            'Disallow: /livewire',
            'Disallow: /newsletter',
            'Disallow: /connexion',
            'Disallow: /mot-de-passe/',
            'Disallow: /compte/',
            'Disallow: /espace-membre',
        ];
        // Directives complémentaires éditables (Administration > SEO) : lignes `Disallow:` / `Allow:` uniquement.
        foreach (preg_split('/\R/', (string) Setting::get('seo.robots_extra', '')) ?: [] as $line) {
            $line = trim($line);
            if (preg_match('~^(Disallow|Allow):\s*/\S*$~i', $line) === 1) {
                $lines[] = $line;
            }
        }
        $lines[] = '';
        $lines[] = "Sitemap: {$base}/sitemap.xml";

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8', 'Cache-Control' => self::CACHE]);
    }

    public function sitemap(SitemapBuilder $sitemap): Response
    {
        return response($sitemap->xml(), 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => self::CACHE]);
    }

    public function manifest(): JsonResponse
    {
        return response()->json([
            'name' => config('besyp.name'),
            'short_name' => config('besyp.short_name'),
            'description' => 'Réseau national des associations de personnes LGBTIQ au Bénin : santé, droits et lutte contre les violences.',
            'lang' => 'fr',
            'dir' => 'ltr',
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => '#FFFFFF',
            'theme_color' => '#0B0B14',
            'icons' => [
                ['src' => '/icons/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/icons/icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => self::CACHE], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
