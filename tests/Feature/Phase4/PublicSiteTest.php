<?php

declare(strict_types=1);

namespace Tests\Feature\Phase4;

use App\Models\Article;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** TP-PUB : pages publiques rendues par Laravel à partir de la base importée (phase 4). */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    private const PAGES = [
        '/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don',
        '/mentions-legales', '/politique-de-confidentialite', '/politique-de-cookies',
        '/evenements/1er-mars-zero-discrimination', '/evenements/festival-identites-cultures', '/evenements/1er-decembre-vih-sida',
        '/contact', '/actualites',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContentSeeder::class);
    }

    public function test_toutes_les_pages_repondent_avec_un_seul_h1_et_sans_cookie(): void
    {
        foreach (self::PAGES as $url) {
            $response = $this->get($url)->assertOk();
            $html = $response->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), "{$url} : un seul h1 attendu");
            $this->assertStringContainsString('<html lang="fr">', $html);
            $this->assertSame([], array_keys($response->headers->getCookies()), "{$url} : aucun cookie pour le visiteur");
        }
    }

    public function test_aucun_style_inline_ni_lien_html_ni_media_du_statique(): void
    {
        foreach (self::PAGES as $url) {
            $html = (string) $this->get($url)->getContent();
            $main = substr($html, (int) strpos($html, '<main'), (int) strpos($html, '</main>') - (int) strpos($html, '<main'));
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $main, "{$url} : style inline (CSP)");
            $this->assertDoesNotMatchRegularExpression('/href="[^"#]*\.html(#[^"]*)?"/', $main, "{$url} : lien .html du statique");
            $this->assertStringNotContainsString('src="assets/', $main, "{$url} : média du statique non réécrit");
        }
    }

    public function test_chiffres_officiels_lus_dans_stat_et_setting(): void
    {
        $years = (int) now()->year - 2010;
        $home = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('<strong>50+</strong><span>Associations Affili', $home);
        $this->assertStringContainsString("<strong>{$years}+</strong>", $home);

        $about = (string) $this->get('/qui-sommes-nous')->getContent();
        $this->assertStringContainsString('<span data-count="50">50</span>', $about);
        $this->assertStringContainsString('>2010</dd>', $about);
        $this->assertStringNotContainsString('20 associations', $about);

        // Modifier le réglage met le site à jour (cache de contenu invalidé)
        Setting::put('stats.associations_count', 53);
        $this->assertStringContainsString('<span data-count="53">53</span>', (string) $this->get('/qui-sommes-nous')->getContent());
        $this->assertStringContainsString('<strong>53+</strong>', (string) $this->get('/')->getContent());
    }

    public function test_images_avec_title_et_adresses_propres(): void
    {
        $html = (string) $this->get('/qui-sommes-nous')->getContent();
        $this->assertMatchesRegularExpression('~<img src="[^"]*/storage/media/site/img/[^"]+"~', $html);
        $this->assertMatchesRegularExpression('~<a class="btn[^>]*href="/(devenir-membre|faire-un-don)"[^>]* wire:navigate~', $html);
    }

    public function test_anciennes_adresses_redirigees_en_301(): void
    {
        $this->get('/qui-sommes-nous.html')->assertStatus(301)->assertRedirect('/qui-sommes-nous');
        $this->get('/index.html')->assertStatus(301)->assertRedirect('/');
        $this->get('/event/1er-mars-journee-mondiale-zero-discrimination')->assertStatus(301)->assertRedirect('/evenements/1er-mars-zero-discrimination');
        $this->get('/leaders-religieux-et-sante-ensemble-contre-la-stigmatisation')->assertStatus(301);
        $this->get('/page-inconnue.html')->assertNotFound();
        $this->get('/404')->assertNotFound();
    }

    public function test_adresses_reservees_non_captees_par_le_slug(): void
    {
        $this->get('/connexion')->assertOk();
        $this->get('/administration')->assertRedirect();
        $this->get('/up')->assertOk();
    }

    public function test_detail_evenement(): void
    {
        $html = (string) $this->get('/evenements/1er-mars-zero-discrimination')->assertOk()->getContent();
        $this->assertStringContainsString('1er mars&nbsp;: Journ', $html, 'typographie française dans le titre');
        $this->assertStringContainsString('aria-current="page" class="font-bold text-white">1er mars<', $html);
        $this->assertStringContainsString('Une mobilisation sur tous les fronts', $html);
        $this->assertStringContainsString('Découvrir aussi', $html);
        $this->assertStringContainsString('id="contact"', $html, 'bloc contact partagé');
        $this->assertStringContainsString('title="', (string) preg_replace('/^.*<main/s', '<main', $html));
        $this->get('/evenements/inconnu')->assertNotFound();
    }

    public function test_actualites_affiches_et_articles_publies_seulement(): void
    {
        $html = (string) $this->get('/actualites')->assertOk()->getContent();
        $this->assertStringContainsString('Les affiches de nos activités', $html);
        $this->assertStringNotContainsString('id="titre-articles"', $html, 'les 10 articles importés sont des brouillons (ADR-23)');

        $draft = Article::query()->firstOrFail();
        $this->get('/actualites/'.$draft->slug)->assertNotFound();

        $article = Article::factory()->create(['slug' => 'article-publie', 'title' => 'Article publié', 'excerpt' => 'Résumé', 'body' => "## Intertitre\n\nTexte **gras**.\n\n<script>alert(1)</script>", 'status' => 'published', 'published_at' => now()->subDay()]);
        $page = (string) $this->get('/actualites/'.$article->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<h2>Intertitre</h2>', $page);
        $this->assertStringNotContainsString('<script>alert', $page);
        $this->assertStringContainsString('id="titre-articles"', (string) $this->get('/actualites')->getContent());
    }

    public function test_sitemap_liste_les_pages_et_exclut_la_404(): void
    {
        $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
        foreach (['/qui-sommes-nous', '/evenements/festival-identites-cultures', '/mentions-legales', '/actualites', '/contact'] as $path) {
            $this->assertStringContainsString($path.'</loc>', $xml);
        }
        $this->assertStringNotContainsString('/404</loc>', $xml);
    }
}
