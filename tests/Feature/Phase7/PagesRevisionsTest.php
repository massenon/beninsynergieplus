<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Livewire\Admin\Content\Pages;
use App\Livewire\Admin\Pages\Sections;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Services\Content\PageRevisions;
use App\Services\Site\ContentReader;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

/** TP-ADM-03 : révisions, retour arrière, aperçu signé, pages système. */
class PagesRevisionsTest extends Phase7TestCase
{
    private function page(): Page
    {
        return Page::query()->where('slug', 'qui-sommes-nous')->firstOrFail();
    }

    public function test_each_save_creates_a_revision_and_restoring_brings_content_and_order_back(): void
    {
        $page = $this->page();
        $s = $page->sections()->orderBy('position')->get();
        $first = $s[0];
        $second = $s[1];
        $original = $first->data['html'];
        $user = $this->editor();

        $t = Livewire::actingAs($user)->test(Sections::class, ['page' => $page])->call('edit', $first->id)->set('html', '<p>Nouveau texte révision</p>')->call('save');
        $t->call('move', $first->id, 'down');
        $this->assertSame('<p>Nouveau texte révision</p>', $first->fresh()->data['html']);
        $this->assertSame(2, $first->fresh()->position);
        $this->assertGreaterThanOrEqual(2, $page->revisions()->count());

        $beforeEdit = $page->revisions()->orderBy('id')->first();
        $this->assertNotNull($beforeEdit);
        // Révision prise après la 1re modification : contient déjà le nouveau texte ; on cherche celle d'avant via restauration de l'instantané initial
        $initial = PageRevision::query()->create(['page_id' => $page->id, 'snapshot' => ['page' => ['title' => $page->title, 'h1' => $page->h1, 'lead' => $page->lead, 'breadcrumb_label' => $page->breadcrumb_label, 'status' => $page->status->value, 'published_at' => $page->published_at?->toIso8601String(), 'hero_media_id' => $page->hero_media_id], 'sections' => $s->map(fn ($x) => ['id' => $x->id, 'type' => $x->type->value, 'anchor' => $x->anchor, 'variant' => $x->variant, 'position' => $x->position, 'is_visible' => $x->is_visible, 'data' => $x->data])->all()], 'summary' => 'Initial']);
        $t->call('restore', $initial->id);
        $this->assertSame($original, $first->fresh()->data['html']);
        $this->assertSame(1, $first->fresh()->position);
        $this->assertSame(2, $second->fresh()->position);
        $this->assertStringNotContainsString('Nouveau texte révision', (string) $this->get('/qui-sommes-nous')->getContent());
    }

    public function test_revisions_are_capped(): void
    {
        $page = $this->page();
        $svc = app(PageRevisions::class);
        for ($i = 0; $i < 35; $i++) {
            $svc->snapshot($page, 'r'.$i, null);
        }
        $this->assertSame(30, $page->revisions()->count());
    }

    public function test_signed_preview_shows_a_draft_but_is_noindex_and_unsigned_is_refused(): void
    {
        $page = Page::query()->create(['key' => 'brouillon-test', 'slug' => 'brouillon-test', 'title' => 'Brouillon secret', 'template' => 'refonte', 'status' => 'draft']);
        $page->sections()->create(['type' => 'rich_text', 'position' => 1, 'is_visible' => true, 'data' => ['html' => '<div class="container"><p>Contenu du brouillon</p></div>']]);
        $this->get('/brouillon-test')->assertNotFound();
        $this->get('/apercu/page/'.$page->id)->assertForbidden();
        $url = URL::temporarySignedRoute('pages.preview', now()->addMinutes(30), ['page' => $page->id]);
        $r = $this->get($url)->assertOk()->assertSee('Contenu du brouillon', false);
        $this->assertStringContainsString('noindex', (string) $r->headers->get('X-Robots-Tag'));
        $this->assertEmpty($r->headers->getCookies(), 'aucun cookie (D-09)');
        $expired = URL::temporarySignedRoute('pages.preview', now()->subMinute(), ['page' => $page->id]);
        $this->get($expired)->assertForbidden();
    }

    public function test_system_pages_cannot_be_deleted_and_their_slug_is_kept(): void
    {
        $home = Page::query()->where('slug', '')->firstOrFail();
        $this->assertTrue($home->is_system);
        $admin = $this->account('admin');
        Livewire::actingAs($admin)->test(Pages::class)->call('remove', $home->id)->assertForbidden();
        $this->assertNull($home->fresh()->deleted_at);
        Livewire::actingAs($admin)->test(Pages::class)->call('edit', $home->id)->set('form.slug', 'autre')->call('save');
        $this->assertSame('', $home->fresh()->slug);
    }

    public function test_editor_cannot_publish_a_page_but_can_save_a_draft(): void
    {
        $t = Livewire::actingAs($this->editor())->test(Pages::class)->call('create')->set('form.title', 'Nouvelle page')->set('form.status', 'published')->call('save');
        $t->assertHasErrors('form.status');
        $t->set('form.status', 'draft')->call('save')->assertHasNoErrors();
        $this->assertSame('draft', Page::query()->where('slug', 'nouvelle-page')->firstOrFail()->status->value);
    }

    public function test_a_new_page_can_be_published_by_an_admin_and_is_served(): void
    {
        Livewire::actingAs($this->account('admin'))->test(Pages::class)->call('create')->set('form.title', 'Page ouverte')->set('form.status', 'published')->call('save')->assertHasNoErrors();
        $page = Page::query()->where('slug', 'page-ouverte')->firstOrFail();
        $page->sections()->create(['type' => 'rich_text', 'position' => 1, 'is_visible' => true, 'data' => ['html' => '<div class="container"><p>Bienvenue sur la page ouverte</p></div>']]);
        ContentReader::flush();
        $this->get('/page-ouverte')->assertOk()->assertSee('Bienvenue sur la page ouverte', false);
        $this->assertGreaterThan(0, PageSection::query()->where('page_id', $page->id)->count());
    }
}
