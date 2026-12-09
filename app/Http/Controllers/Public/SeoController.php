<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Page;
use Illuminate\Http\Response;

/** robots.txt et sitemap.xml dynamiques (minimaux en phase 0 ; enrichis en phase 5). */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $base = rtrim(config('besyp.canonical_url'), '/');
        $admin = '/'.config('besyp.admin_prefix');

        $body = implode("\n", [
            'User-agent: *',
            'Allow: /',
            "Disallow: {$admin}",
            'Disallow: /connexion',
            'Disallow: /mot-de-passe/',
            'Disallow: /compte/',
            'Disallow: /espace-membre',
            '',
            "Sitemap: {$base}/sitemap.xml",
            '',
        ]);

        return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $base = rtrim(config('besyp.canonical_url'), '/');
        $urls = [];
        foreach (Page::query()->published()->where('robots', 'like', 'index%')->orderBy('id')->get(['slug', 'updated_at']) as $p) {
            $urls[] = ['loc' => $base.$p->path(), 'lastmod' => $p->updated_at?->toDateString()];
        }
        foreach (Event::query()->published()->orderBy('position')->get(['slug', 'updated_at']) as $e) {
            $urls[] = ['loc' => $base.'/evenements/'.$e->slug, 'lastmod' => $e->updated_at?->toDateString()];
        }
        foreach (LegalDocument::query()->whereNotNull('published_version_id')->get(['slug', 'updated_at']) as $d) {
            $urls[] = ['loc' => $base.'/'.$d->slug, 'lastmod' => $d->updated_at?->toDateString()];
        }
        foreach (['/actualites', '/contact'] as $path) {
            $urls[] = ['loc' => $base.$path, 'lastmod' => now()->toDateString()];
        }
        $urls = array_values(array_filter($urls, fn (array $u): bool => ! str_ends_with($u['loc'], '/404')));

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '').'</url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
