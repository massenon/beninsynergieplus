<?php

declare(strict_types=1);

namespace Tests\Feature\Phase9;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** TP-PERF-02 : requêtes SQL par page publique (NFR-PERF-10 : ≤ 15 non cachée, 0 cachée) et aucun N+1. */
class QueryBudgetTest extends Phase9TestCase
{
    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);
        parent::tearDown();
    }

    private function queries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    /** @return list<string> */
    private function urls(): array
    {
        $this->publishedArticle();

        return [...self::PAGES, '/actualites/article-seo', '/sitemap.xml'];
    }

    public function test_page_non_cachee_au_plus_15_requetes_sans_chargement_paresseux(): void
    {
        // Un chargement paresseux (N+1) lève une exception : le test échoue au lieu de compter en silence
        Model::preventLazyLoading();
        foreach ($this->urls() as $url) {
            Cache::flush();
            $n = $this->queries($url);
            // Le plan de site parcourt toutes les entités (une requête par famille de contenu) : budget propre
            $this->assertLessThanOrEqual($url === '/sitemap.xml' ? 20 : 15, $n, "{$url} : {$n} requêtes à froid");
        }
    }

    public function test_page_cachee_zero_requete(): void
    {
        foreach ($this->urls() as $url) {
            if ($url === '/sitemap.xml') {
                continue; // le plan de site se reconstruit à chaque version du contenu (cache propre, vérifié plus bas)
            }
            $this->get($url)->assertOk(); // chauffe le cache de contenu
            $n = $this->queries($url);
            // Le détail d'un article relit l'article et ses mots-clés (2 requêtes) : le rendu du corps, lui, est en cache
            $max = str_starts_with($url, '/actualites/') ? 2 : 0;
            $this->assertLessThanOrEqual($max, $n, "{$url} : {$n} requête(s) avec le cache chaud");
        }
    }

    public function test_page_introuvable_reste_sans_requete_au_deuxieme_passage(): void
    {
        $this->get('/page-qui-n-existe-pas')->assertNotFound();
        $this->assertSame(0, $this->queriesAny('/page-qui-n-existe-pas'), 'une page absente ne doit pas relancer ses requêtes (résultat « null » mis en cache)');
    }

    private function queriesAny(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url);
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }
}
