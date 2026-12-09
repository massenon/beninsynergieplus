<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Livewire\Admin\Content\Articles;
use App\Livewire\Admin\Content\Events;
use App\Livewire\Admin\Content\Faq;
use App\Livewire\Admin\Content\Navigation;
use App\Livewire\Admin\Content\Posters;
use App\Livewire\Admin\Content\Redirects;
use App\Livewire\Admin\Pages\Sections;
use App\Livewire\Admin\Settings\Site;
use App\Models\Article;
use App\Models\Event;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Poster;
use Livewire\Livewire;

/** Plan 7.9 : chaque modification de contenu apparaît sur le site public ; un brouillon n'y apparaît pas (TP-ADM-03). */
class PublicReflectionTest extends Phase7TestCase
{
    public function test_a_draft_event_is_invisible_then_published_visible_then_unpublished_gone_again(): void
    {
        $editor = $this->editor();
        $t = Livewire::actingAs($editor)->test(Events::class)->call('create')
            ->set('form.title', 'Rencontre de la reflection')->set('form.slug', 'rencontre-reflection')->set('form.category', 'culture')->set('form.status', 'draft')->call('save')->assertHasNoErrors();
        $this->get('/evenements/rencontre-reflection')->assertNotFound();

        $event = Event::query()->where('slug', 'rencontre-reflection')->firstOrFail();
        $t->call('publish', $event->id);
        $this->get('/evenements/rencontre-reflection')->assertOk()->assertSee('Rencontre de la reflection');
        // La fiche pilote la carte de la page « Événements » (phase 8) et figure au plan du site
        $this->get('/evenements')->assertSee('href="/evenements/rencontre-reflection"', false)->assertSee('Rencontre de la reflection');
        $this->assertStringContainsString('/evenements/rencontre-reflection', (string) $this->get('/sitemap.xml')->getContent());

        $t->call('publish', $event->id);
        $this->get('/evenements/rencontre-reflection')->assertNotFound();
        $this->get('/evenements')->assertDontSee('/evenements/rencontre-reflection', false);
    }

    public function test_article_text_is_sanitized_and_appears_on_the_public_page(): void
    {
        $editor = $this->editor();
        Livewire::actingAs($editor)->test(Articles::class)->call('create')
            ->set('form.title', 'Article vu en public')->set('form.slug', 'article-vu')->set('form.excerpt', 'Chapeau public')
            ->set('form.body', '<p>Texte <strong>visible</strong><script>alert(1)</script></p>')->set('form.status', 'published')->call('save')->assertHasNoErrors();
        $article = Article::query()->where('slug', 'article-vu')->firstOrFail();
        $this->assertStringNotContainsString('<script', (string) $article->body);
        $html = (string) $this->get('/actualites/article-vu')->assertOk()->getContent();
        $this->assertStringContainsString('Article vu en public', $html);
        $this->assertStringContainsString('<strong>visible</strong>', $html);
        $this->assertStringNotContainsString('alert(1)', $html);
        $this->assertStringContainsString('Article vu en public', (string) $this->get('/actualites')->getContent());
    }

    public function test_scheduled_content_appears_only_after_the_command_runs_at_the_date(): void
    {
        $event = Event::factory()->create(['slug' => 'programme-demain', 'title' => 'Evenement programme', 'status' => 'scheduled', 'published_at' => now()->addHour()]);
        $this->get('/evenements/programme-demain')->assertNotFound();
        $this->artisan('besyp:publish-scheduled')->assertSuccessful();
        $this->assertSame('scheduled', $event->fresh()->status->value);

        $this->travel(2)->hours();
        $this->artisan('besyp:publish-scheduled')->expectsOutputToContain('1 contenu(s) publié(s)')->assertSuccessful();
        $this->get('/evenements/programme-demain')->assertOk();
    }

    public function test_faq_change_reaches_the_home_page_and_its_structured_data(): void
    {
        $group = FaqGroup::query()->where('key', 'home')->firstOrFail();
        $t = Livewire::actingAs($this->editor())->test(Faq::class)->call('create')
            ->set('form.faq_group_id', (string) $group->id)->set('form.question', 'Une question de test ?')->set('form.answer', '<p>Une réponse de test.</p>')->call('save')->assertHasNoErrors();
        $html = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('Une question de test ?', $html);
        $item = FaqItem::query()->where('question', 'Une question de test ?')->firstOrFail();
        $t->call('toggleVisible', $item->id);
        $this->assertStringNotContainsString('Une question de test ?', (string) $this->get('/')->getContent());
    }

    public function test_poster_is_listed_then_masked(): void
    {
        $media = Media::factory()->create(['alt' => 'Affiche de test', 'title' => 'Affiche de test']);
        $t = Livewire::actingAs($this->editor())->test(Posters::class)->call('create')
            ->set('form.title', 'Affiche reflet')->set('form.media_id', $media->id)->set('form.is_visible', true)->call('save')->assertHasNoErrors();
        $this->assertStringContainsString('Affiche reflet', (string) $this->get('/actualites')->getContent());
        $poster = Poster::query()->where('title', 'Affiche reflet')->firstOrFail();
        $t->call('toggleVisible', $poster->id);
        $this->assertStringNotContainsString('Affiche reflet', (string) $this->get('/actualites')->getContent());
    }

    public function test_header_menu_and_footer_links_are_read_from_navigation(): void
    {
        $html = (string) $this->get('/')->getContent();
        foreach (['Qui sommes-nous ?', 'Actions et programmes', 'Événements', 'Actualités', 'Devenir membre', 'Contact', 'Forum GANXÔ', 'Faire un don'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        $item = NavigationItem::query()->where('menu', 'header')->where('label', 'Actualités')->firstOrFail();
        Livewire::actingAs($this->account('admin'))->test(Navigation::class)->call('edit', $item->id)->set('form.label', 'Nos nouvelles')->call('save')->assertHasNoErrors();
        $html = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('Nos nouvelles', $html);
        $this->assertStringNotContainsString('>Actualités</a></li>', $html);

        Livewire::actingAs($this->account('admin'))->test(Navigation::class)->call('toggleVisible', $item->id);
        $this->assertStringNotContainsString('Nos nouvelles', (string) $this->get('/')->getContent());

        Livewire::actingAs($this->account('admin'))->test(Navigation::class)->call('create')->set('form.menu', 'footer_legal')->set('form.label', 'Accessibilité')->set('form.url', '/contact')->call('save')->assertHasNoErrors();
        $this->assertStringContainsString('Accessibilité', (string) $this->get('/')->getContent());
    }

    public function test_footer_settings_are_read_from_the_settings_screen(): void
    {
        Livewire::actingAs($this->account('admin'))->test(Site::class)->set('group', 'pied')
            ->set('values.footer__tagline', 'Un réseau pour la santé et les droits.')->set('values.footer__copyright', 'Droits réservés {year} BESYP')->call('save')->assertHasNoErrors();
        $html = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('Un réseau pour la santé et les droits.', $html);
        $this->assertStringContainsString('Droits réservés '.now()->year.' BESYP', $html);

        Livewire::actingAs($this->account('admin'))->test(Site::class)->set('group', 'pied')->set('values.footer__copyright', 'Sans année')->call('save')->assertHasErrors('values.footer__copyright');
    }

    public function test_a_page_section_edit_is_sanitized_and_visible_and_hiding_removes_it(): void
    {
        $page = Page::query()->where('slug', 'qui-sommes-nous')->firstOrFail();
        $section = $page->sections()->where('type', 'rich_text')->first() ?? $page->sections()->orderBy('position')->skip(1)->firstOrFail();
        $user = $this->editor();
        $t = Livewire::actingAs($user)->test(Sections::class, ['page' => $page])->call('edit', $section->id)
            ->set('html', '<div class="container"><p onclick="x()">Phrase unique de test 7.9</p><script>alert(1)</script></div>')->call('save')->assertHasNoErrors();
        $html = (string) $this->get('/qui-sommes-nous')->getContent();
        $this->assertStringContainsString('Phrase unique de test 7.9', $html);
        $this->assertStringNotContainsString('onclick="x()"', $html);
        $this->assertStringNotContainsString('alert(1)', $html);

        $t->call('toggle', $section->id);
        $this->assertStringNotContainsString('Phrase unique de test 7.9', (string) $this->get('/qui-sommes-nous')->getContent());
        $this->assertGreaterThan(0, PageSection::query()->count());
    }

    public function test_redirect_created_in_admin_works_on_the_public_site(): void
    {
        Livewire::actingAs($this->account('admin'))->test(Redirects::class)->call('create')
            ->set('form.from_path', '/vieille-adresse')->set('form.to_path', '/contact')->set('form.status_code', '301')->set('form.is_active', true)->call('save')->assertHasNoErrors();
        $this->get('/vieille-adresse')->assertRedirect('/contact')->assertStatus(301);
    }
}
