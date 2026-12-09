<?php

declare(strict_types=1);

namespace Tests\Feature\Phase5;

use App\Livewire\Admin\Seo\Index;
use App\Models\Article;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Seo\SeoAudit;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Tests\Concerns\CreatesAccounts;

/** Éditeur SEO par entité dans l'administration : droits, validation, avertissements non bloquants, effet public. */
class SeoAdminTest extends Phase5TestCase
{
    use CreatesAccounts;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_la_page_liste_les_contenus_et_les_avertissements(): void
    {
        Livewire::actingAs($this->account('editor'))->test(Index::class)->assertSee('/qui-sommes-nous')->assertSee('Modifier')
            ->set('tab', 'events')->assertSee('/evenements/1er-mars-zero-discrimination')
            ->set('tab', 'articles')->assertSee('Réglages SEO par contenu');
    }

    public function test_modifier_le_seo_d_une_page_met_a_jour_le_site_et_le_journal(): void
    {
        $page = Page::query()->where('slug', 'faire-un-don')->firstOrFail();
        $user = $this->account('editor');
        Livewire::actingAs($user)->test(Index::class)->call('edit', 'page', $page->id)
            ->assertSet('form.seo_title', (string) $page->seo_title)
            ->set('form.seo_title', 'Faire un don | BESYP, soutenez nos actions')
            ->set('form.seo_description', 'Soutenez les actions de BESYP par un don : assistance, dépistage et plaidoyer pour les personnes LGBTIQ du Bénin.')
            ->set('form.og_title', 'Partagez la solidarité')->set('form.sitemap_priority', '0.9')->set('form.sitemap_changefreq', 'weekly')
            ->call('save')->assertHasNoErrors();

        $html = (string) $this->get('/faire-un-don')->getContent();
        $this->assertStringContainsString('<title>Faire un don | BESYP, soutenez nos actions</title>', $html);
        $this->assertSame('Partagez la solidarité', $this->meta($html, 'property', 'og:title'));
        $this->assertStringContainsString('<priority>0.9</priority>', (string) $this->get('/sitemap.xml')->getContent());
        $this->assertDatabaseHas('activity_log', ['subject_type' => Page::class, 'subject_id' => $page->id, 'causer_id' => $user->id]);
    }

    public function test_noindex_retire_la_page_du_sitemap(): void
    {
        $page = Page::query()->where('slug', 'devenir-membre')->firstOrFail();
        Livewire::actingAs($this->account('admin'))->test(Index::class)->call('edit', 'page', $page->id)->set('form.robots', 'noindex')->call('save')->assertHasNoErrors();
        $this->assertStringContainsString('noindex,follow', (string) $this->meta((string) $this->get('/devenir-membre')->getContent(), 'name', 'robots'));
        $this->assertStringNotContainsString('/devenir-membre<', (string) $this->get('/sitemap.xml')->getContent());
    }

    public function test_validation_des_champs(): void
    {
        $page = Page::query()->where('slug', 'faire-un-don')->firstOrFail();
        Livewire::actingAs($this->account('editor'))->test(Index::class)->call('edit', 'page', $page->id)
            ->set('form.seo_title', str_repeat('a', 191))->set('form.sitemap_priority', '2')->set('form.sitemap_changefreq', 'souvent')->set('form.canonical_path', 'https://x.org/?a=1')
            ->call('save')->assertHasErrors(['form.seo_title', 'form.sitemap_priority', 'form.sitemap_changefreq', 'form.canonical_path']);
    }

    public function test_les_longueurs_hors_recommandation_n_empechent_pas_d_enregistrer(): void
    {
        $page = Page::query()->where('slug', 'faire-un-don')->firstOrFail();
        Livewire::actingAs($this->account('editor'))->test(Index::class)->call('edit', 'page', $page->id)
            ->set('form.seo_title', 'Court')->set('form.seo_description', 'Trop courte')->call('save')->assertHasNoErrors();
        $this->assertSame('Court', $page->fresh()->seo_title);
        $this->assertNotEmpty(SeoAudit::warnings('Court', 'Trop courte'));
    }

    public function test_evenement_et_article(): void
    {
        $user = $this->account('editor');
        $event = Event::query()->where('slug', 'festival-identites-cultures')->firstOrFail();
        Livewire::actingAs($user)->test(Index::class)->call('edit', 'event', $event->id)->set('form.seo_title', 'Festival des Identités et Cultures MSG | BESYP')->call('save')->assertHasNoErrors();
        $this->assertSame($user->id, $event->fresh()->updated_by);
        $article = $this->publishedArticle();
        Livewire::actingAs($user)->test(Index::class)->call('edit', 'article', $article->id)->set('form.seo_title', 'Titre d’article pour le référencement naturel')->call('save')->assertHasNoErrors();
        $this->assertSame('Titre d’article pour le référencement naturel', Article::query()->find($article->id)->meta_title);
    }

    public function test_document_legal(): void
    {
        $doc = LegalDocument::query()->where('slug', 'mentions-legales')->firstOrFail();
        $component = Livewire::actingAs($this->account('admin'))->test(Index::class)->set('tab', 'legal')->assertSee('/mentions-legales')->call('edit', 'legal', $doc->id);
        $component->set('form.seo_title', '')->call('save')->assertHasErrors('form.seo_title');
        $component->set('form.seo_title', 'Mentions légales de BESYP | Éditeur, hébergeur')->call('save')->assertHasNoErrors();
        $this->assertStringContainsString('<title>Mentions légales de BESYP | Éditeur, hébergeur</title>', (string) $this->get('/mentions-legales')->getContent());
    }

    public function test_lecture_seule_sans_droit_de_modification(): void
    {
        $page = Page::query()->where('slug', 'faire-un-don')->firstOrFail();
        $viewer = $this->account('viewer');
        $this->assertTrue($viewer->can('content.view'));
        Livewire::actingAs($viewer)->test(Index::class)->assertDontSee('Modifier')->call('edit', 'page', $page->id)->assertForbidden();
        Livewire::actingAs($this->account('member-manager'))->test(Index::class)->assertForbidden();
    }

    public function test_directives_robots(): void
    {
        $admin = $this->account('admin');
        Livewire::actingAs($admin)->test(Index::class)->set('robotsExtra', "Disallow: /test\nUser-agent: X")->call('saveRobots')->assertHasErrors('robotsExtra');
        Livewire::actingAs($admin)->test(Index::class)->set('robotsExtra', "Disallow: /test\n\nAllow: /public")->call('saveRobots')->assertHasNoErrors();
        $this->assertSame("Disallow: /test\nAllow: /public", Setting::get('seo.robots_extra'));
        Livewire::actingAs($this->account('editor'))->test(Index::class)->set('robotsExtra', 'Disallow: /x')->call('saveRobots')->assertForbidden();
    }

    public function test_acces_http(): void
    {
        $this->get(route('admin.seo.index'))->assertRedirect();
        $this->actingAs($this->account('editor'))->get(route('admin.seo.index'))->assertOk()->assertSee('Référencement');
    }

    public function test_controles_editoriaux(): void
    {
        $this->assertSame([], SeoAudit::warnings(str_repeat('t', 40), str_repeat('d', 100)));
        $this->assertCount(2, SeoAudit::warnings('court', 'court'));
        $this->assertCount(1, SeoAudit::warnings(str_repeat('t', 40), ''), 'description absente');
        $this->assertStringContainsString('identique', implode(' ', SeoAudit::warnings(str_repeat('t', 40), str_repeat('d', 100), [str_repeat('D', 100)])));
    }
}
