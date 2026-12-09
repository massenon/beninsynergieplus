<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\Event;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Seo\SitemapBuilder;

/** TP-SEO : sitemap.xml, robots.txt et manifeste dynamiques (SRS-SEO-10, 11, 18). */
class SitemapRobotsManifestTest extends Phase5TestCase
{
    /** @return list<string> */
    private function locs(): array
    {
        $xml = (string) $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'XML valide');

        $locs = [];
        foreach ($doc->url as $u) {
            $locs[] = (string) $u->loc;
        }

        return $locs;
    }

    public function test_sitemap_contient_les_pages_indexables_et_exclut_le_reste(): void
    {
        $locs = $this->locs();
        foreach (['/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don', '/mentions-legales', '/politique-de-confidentialite', '/politique-de-cookies', '/evenements/1er-mars-zero-discrimination', '/evenements/festival-identites-cultures', '/evenements/1er-decembre-vih-sida', '/contact', '/actualites'] as $path) {
            $this->assertContains(self::BASE.($path === '/' ? '/' : $path), $locs, $path);
        }
        $this->assertNotContains(self::BASE.'/404', $locs, 'la page 404 (noindex) est exclue');
        $this->assertSame(array_unique($locs), $locs, 'aucun doublon');
        foreach ($locs as $loc) {
            $this->assertStringStartsWith(self::BASE, $loc);
            $this->assertStringNotContainsString('?', $loc);
        }
    }

    public function test_noindex_brouillon_et_programme_futur_sont_exclus(): void
    {
        $this->publishedArticle(['slug' => 'article-visible']);
        Article::factory()->create(['slug' => 'article-brouillon', 'status' => PublicationStatus::Draft]);
        Article::factory()->create(['slug' => 'article-programme', 'status' => PublicationStatus::Published, 'published_at' => now()->addWeek()]);
        Event::query()->where('slug', 'festival-identites-cultures')->update(['status' => PublicationStatus::Draft->value]);
        Page::query()->where('slug', 'devenir-membre')->update(['robots' => 'noindex,follow']);

        $locs = $this->locs();
        $this->assertContains(self::BASE.'/actualites/article-visible', $locs);
        $this->assertNotContains(self::BASE.'/actualites/article-brouillon', $locs);
        $this->assertNotContains(self::BASE.'/actualites/article-programme', $locs);
        $this->assertNotContains(self::BASE.'/evenements/festival-identites-cultures', $locs, 'événement en brouillon');
        $this->assertNotContains(self::BASE.'/devenir-membre', $locs, 'page noindex');
    }

    public function test_lastmod_reel_priorite_et_frequence_viennent_des_champs(): void
    {
        $page = Page::query()->where('slug', 'faire-un-don')->first();
        $page->forceFill(['sitemap_priority' => '0.9', 'sitemap_changefreq' => 'daily'])->save();
        $this->travelTo(now()->addDays(3));
        Page::query()->where('slug', 'faire-un-don')->first()->forceFill(['seo_description' => 'Une description modifiée qui fait bien plus de soixante-dix caractères pour le test du sitemap.'])->save();
        $xml = (string) $this->get('/sitemap.xml')->getContent();
        preg_match('~<url><loc>'.preg_quote(self::BASE, '~').'/faire-un-don</loc><lastmod>([^<]+)</lastmod><changefreq>([^<]+)</changefreq><priority>([^<]+)</priority>~', $xml, $m);
        $this->assertSame(now()->toDateString(), $m[1], 'lastmod = dernière modification réelle');
        $this->assertSame('daily', $m[2]);
        $this->assertSame('0.9', $m[3]);
    }

    public function test_cache_invalide_a_la_publication(): void
    {
        $this->assertNotContains(self::BASE.'/actualites/article-visible', $this->locs());
        $this->locs();
        $this->publishedArticle(['slug' => 'article-visible']);
        $this->assertContains(self::BASE.'/actualites/article-visible', $this->locs(), 'la publication invalide le cache du sitemap');
    }

    public function test_sitemap_images(): void
    {
        $xml = (string) $this->get('/sitemap.xml')->getContent();
        $this->assertStringContainsString('xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"', $xml);
        $this->assertMatchesRegularExpression('~<image:loc>https://besyp\.test/storage/media/[^<]+</image:loc>~', $xml);
        $this->assertSame(0, preg_match('~<image:loc>(?!https://besyp\.test)~', $xml));
    }

    public function test_sitemap_builder_est_deterministe(): void
    {
        $a = app(SitemapBuilder::class)->entries();
        $this->assertSame($a, app(SitemapBuilder::class)->entries());
        $this->assertSame('1.0', $a[0]['priority']);
    }

    public function test_robots_hors_production_interdit_tout(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:');
    }

    public function test_robots_en_production(): void
    {
        $this->app['env'] = 'production';
        Setting::put('seo.robots_extra', "Disallow: /prive\nUser-agent: Bot\nDisallow: /autre\nAllow: /public");
        $body = (string) $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();
        foreach (['User-agent: *', 'Allow: /', 'Disallow: /administration', 'Disallow: /livewire', 'Disallow: /newsletter', 'Sitemap: '.self::BASE.'/sitemap.xml', 'Disallow: /prive', 'Disallow: /autre', 'Allow: /public'] as $line) {
            $this->assertStringContainsString($line, $body);
        }
        $this->assertStringNotContainsString('User-agent: Bot', $body, 'seules les lignes Allow/Disallow sont acceptées');
        $this->assertSame(0, preg_match('~^Disallow: /$~m', $body), 'jamais « Disallow: / » en production');
    }

    public function test_manifeste(): void
    {
        $m = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();
        $this->assertSame('#0B0B14', $m['theme_color']);
        $this->assertSame('BESYP', $m['short_name']);
        $this->assertSame('fr', $m['lang']);
        $sizes = collect($m['icons'])->pluck('sizes')->all();
        $this->assertContains('192x192', $sizes);
        $this->assertContains('512x512', $sizes);
        $this->assertContains('maskable', collect($m['icons'])->pluck('purpose')->all());
        foreach ($m['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }

    public function test_pas_de_cookie_sur_les_fichiers_seo(): void
    {
        foreach (['/sitemap.xml', '/robots.txt', '/manifest.webmanifest'] as $url) {
            $this->assertSame([], array_keys($this->get($url)->headers->getCookies()), $url);
        }
    }
}
