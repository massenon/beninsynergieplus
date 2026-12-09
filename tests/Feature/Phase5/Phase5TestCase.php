<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Enums\PublicationStatus;
use App\Models\Article;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Socle des tests TP-SEO : base importée, domaine canonique fixe, helpers d'analyse du HTML. */
abstract class Phase5TestCase extends TestCase
{
    use RefreshDatabase;

    protected const BASE = 'https://besyp.test';

    protected const PAGES = [
        '/', '/qui-sommes-nous', '/actions-programmes', '/evenements', '/devenir-membre', '/faire-un-don',
        '/mentions-legales', '/politique-de-confidentialite', '/politique-de-cookies',
        '/evenements/1er-mars-zero-discrimination', '/evenements/festival-identites-cultures', '/evenements/1er-decembre-vih-sida',
        '/contact', '/actualites',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        config(['besyp.canonical_url' => self::BASE]);
        $this->seed(ContentSeeder::class);
    }

    protected function publishedArticle(array $attributes = []): Article
    {
        return Article::factory()->create($attributes + ['status' => PublicationStatus::Published, 'published_at' => now()->subDay(), 'slug' => 'article-seo', 'title' => 'Un article pour le référencement']);
    }

    /** @return array<string, mixed> */
    protected function jsonLd(string $html): array
    {
        $this->assertSame(1, preg_match('~<script type="application/ld\+json"[^>]*>(.*?)</script>~s', $html, $m), 'un bloc JSON-LD attendu');

        return json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return list<string> types présents dans le @graph */
    protected function types(string $html): array
    {
        $types = [];
        foreach ($this->jsonLd($html)['@graph'] as $node) {
            foreach ((array) $node['@type'] as $t) {
                $types[] = $t;
            }
        }

        return $types;
    }

    protected function meta(string $html, string $attr, string $name): ?string
    {
        return preg_match('~<meta '.$attr.'="'.preg_quote($name, '~').'" content="([^"]*)"~', $html, $m) === 1 ? html_entity_decode($m[1]) : null;
    }
}
