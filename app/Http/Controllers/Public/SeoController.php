<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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
        // Seule l'accueil existe en phase 0 ; les pages publiques sont ajoutées en phase 4.
        $urls = [['loc' => $base.'/', 'lastmod' => now()->toDateString()]];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml .= '<url><loc>'.e($u['loc']).'</loc><lastmod>'.$u['lastmod'].'</lastmod></url>';
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
