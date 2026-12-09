<?php

declare(strict_types=1);

namespace Tests\Feature\Phase2;

use App\Services\Extraction\Page;
use App\Services\Extraction\StaticSiteExtractor;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExtractionTest extends TestCase
{
    private string $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->source = (string) config('besyp.static_source');
        if (! is_file($this->source.'/index.html')) {
            $this->markTestSkipped('Site statique besyp-refonte absent.');
        }
    }

    /** @return array<string, mixed> */
    private function extract(): array
    {
        return (new StaticSiteExtractor($this->source))->extract()['files'];
    }

    public function test_les_comptages_correspondent_au_site_statique(): void
    {
        $f = $this->extract();

        $this->assertCount(7, $f['pages.json']);
        $this->assertCount(3, $f['events.json']);
        $this->assertCount(7, $f['team.json']);
        $this->assertCount(7, $f['partners.json']);
        $this->assertCount(3, $f['testimonials.json']);
        $this->assertCount(6, $f['faq.json']['items']);
        $this->assertCount(14, $f['posters.json']);
        // 4 liens du statique + « Actualités » et « Contact » (EC-11, ajoutés à l'extraction en phase 7)
        $this->assertCount(6, array_filter($f['navigation.json'], fn ($n) => $n['menu'] === 'header' && ! str_starts_with($n['url'], 'http')));
        $this->assertCount(3, $f['legal.json']);
        $this->assertCount(4, array_filter($f['programs.json'], fn ($p) => $p['kind'] === 'axis'));
        $this->assertCount(3, array_filter($f['programs.json'], fn ($p) => $p['kind'] === 'domain'));
        $this->assertCount(6, array_filter($f['programs.json'], fn ($p) => $p['kind'] === 'mission'));
        $this->assertCount(3, array_filter($f['programs.json'], fn ($p) => $p['kind'] === 'tool'));
        $this->assertGreaterThanOrEqual(110, count($f['media.json']));
    }

    public function test_aucun_texte_du_statique_n_est_perdu_dans_les_sections(): void
    {
        $files = ['index.html' => 'home', 'qui-sommes-nous.html' => 'about', 'actions-programmes.html' => 'programs', 'evenements.html' => 'events',
            'devenir-membre.html' => 'membership', 'faire-un-don.html' => 'donate', '404.html' => 'not_found'];
        $sections = $this->extract()['sections.json'];

        foreach ($files as $file => $key) {
            $strip = fn (string $t): string => (string) preg_replace('/\s+/u', '', Page::normalize($t));
            $main = $strip(Page::text(Page::fromFile($this->source.'/'.$file)->first('//main')));
            $joined = $strip(implode(' ', array_column(array_column($sections[$key], 'data'), 'text')));
            $this->assertSame($main, $joined, "Texte de {$file} différent de la concaténation des sections");
        }
    }

    public function test_le_texte_des_evenements_est_conserve(): void
    {
        foreach ($this->extract()['events.json'] as $event) {
            $page = Page::fromFile($this->source.'/'.$event['slug'].'.html');
            $strip = fn (string $t): string => (string) preg_replace('/\s+/u', '', Page::normalize($t));
            $text = $strip(strip_tags($event['body'].' '.($event['agenda_items']['title'] ?? '').' '.implode(' ', $event['agenda_items']['items'] ?? []).' '.($event['closing_quote'] ?? '')));
            $source = Page::text($page->first('//section[@aria-labelledby="titre-evenement"]//div[contains(@class,"reveal")]'));
            foreach (preg_split('/(?<=[.!?:])\s+/u', $source) ?: [] as $sentence) {
                $this->assertStringContainsString($strip($sentence), $text, $event['slug']);
            }
        }
    }

    public function test_les_chiffres_officiels_et_les_ecarts_sont_signales(): void
    {
        $result = (new StaticSiteExtractor($this->source))->extract();
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'AN-01') && str_contains($w, '20 associations')));
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'AN-05')));
        $this->assertTrue(collect($result['warnings'])->contains(fn ($w) => str_contains($w, 'Q-06')));
    }

    public function test_le_responsable_plaidoyer_n_a_pas_de_nom_invente(): void
    {
        $team = collect($this->extract()['team.json']);
        $this->assertSame('Tossou Fidèl', $team->first()['display_name']);
        $this->assertNull($team->firstWhere('photo_media', 'img/adm-1')['display_name']);
    }

    public function test_les_redirections_sont_propres(): void
    {
        $r = collect($this->extract()['redirects.json']);
        $this->assertCount(21, $r);
        $this->assertSame(0, $r->filter(fn ($x) => $x['from_path'] === $x['to_path'])->count());
        $this->assertSame('/evenements/festival-identites-cultures', $r->firstWhere('from_path', '/festival-identites-cultures.html')['to_path']);
        $this->assertNotNull($r->firstWhere('from_path', '/diner-de-plaidoyer-telethon-2024-un-elan-national'));
    }

    public function test_l_extraction_est_deterministe_et_identique_aux_json_versionnes(): void
    {
        $this->assertSame($this->extract(), $this->extract());

        $this->assertSame(0, Artisan::call('besyp:extract-static', ['--check' => true]), Artisan::output());
    }

    public function test_le_mode_check_detecte_un_ecart(): void
    {
        $out = sys_get_temp_dir().'/besyp-extract-'.uniqid();
        $this->assertSame(0, Artisan::call('besyp:extract-static', ['--out' => $out]));
        $this->assertSame(0, Artisan::call('besyp:extract-static', ['--out' => $out, '--check' => true]));

        file_put_contents($out.'/faq.json', '{"groups":[],"items":[]}');
        $this->assertSame(1, Artisan::call('besyp:extract-static', ['--out' => $out, '--check' => true]));
        File::deleteDirectory($out);
    }
}
