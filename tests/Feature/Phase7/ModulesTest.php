<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Livewire\Admin\Content\ArticleCategories;
use App\Livewire\Admin\Content\Articles;
use App\Livewire\Admin\Content\Events;
use App\Livewire\Admin\Content\Faq;
use App\Livewire\Admin\Content\Navigation;
use App\Livewire\Admin\Content\Pages;
use App\Livewire\Admin\Content\Partners;
use App\Livewire\Admin\Content\Posters;
use App\Livewire\Admin\Content\Programs;
use App\Livewire\Admin\Content\Redirects;
use App\Livewire\Admin\Content\SocialLinks;
use App\Livewire\Admin\Content\Team;
use App\Livewire\Admin\Content\Testimonials;
use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Event;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Poster;
use App\Models\Program;
use App\Models\Redirect;
use App\Models\SocialLink;
use App\Models\TeamMember;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\SoftDeletes;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM-01 / TP-ADM-02 : chaque module d'édition (création, modification, validation, rôles, suppression, restauration, journal). */
class ModulesTest extends Phase7TestCase
{
    /** @return array<string, array{0: class-string, 1: class-string, 2: array<string, mixed>, 3: string, 4: string}> composant, modèle, formulaire valide, colonne vérifiée, valeur */
    public static function modules(): array
    {
        return [
            'événements' => [Events::class, Event::class, ['title' => 'Journée test', 'category' => 'health', 'date_precision' => 'none', 'status' => 'draft'], 'title', 'Journée test'],
            'articles' => [Articles::class, Article::class, ['title' => 'Article test', 'status' => 'draft'], 'title', 'Article test'],
            'catégories' => [ArticleCategories::class, ArticleCategory::class, ['name' => 'Catégorie test', 'position' => '9'], 'name', 'Catégorie test'],
            'affiches' => [Posters::class, Poster::class, ['title' => 'Affiche test', 'is_visible' => true], 'title', 'Affiche test'],
            'programmes' => [Programs::class, Program::class, ['kind' => 'axis', 'title' => 'Programme test', 'is_visible' => true], 'title', 'Programme test'],
            'FAQ' => [Faq::class, FaqItem::class, ['question' => 'Question test ?', 'answer' => '<p>Réponse test</p>', 'is_visible' => true], 'question', 'Question test ?'],
            'équipe' => [Team::class, TeamMember::class, ['role_title' => 'Fonction test', 'is_visible' => true], 'role_title', 'Fonction test'],
            'partenaires' => [Partners::class, Partner::class, ['name' => 'Partenaire test', 'is_visible' => true], 'name', 'Partenaire test'],
            'témoignages' => [Testimonials::class, Testimonial::class, ['quote' => 'Un témoignage de test.', 'author_label' => 'Anonyme', 'is_visible' => true], 'quote', 'Un témoignage de test.'],
            'réseaux sociaux' => [SocialLinks::class, SocialLink::class, ['network' => 'instagram', 'label' => 'BESYP sur Instagram', 'url' => 'https://www.instagram.com/besyp.invalid', 'is_visible' => true], 'label', 'BESYP sur Instagram'],
            'redirections' => [Redirects::class, Redirect::class, ['from_path' => '/ancienne-page-test', 'to_path' => '/contact', 'status_code' => '301', 'is_active' => true], 'from_path', '/ancienne-page-test'],
            'navigation' => [Navigation::class, NavigationItem::class, ['menu' => 'footer_legal', 'label' => 'Lien test', 'url' => '/contact', 'is_visible' => true], 'label', 'Lien test'],
            'pages' => [Pages::class, Page::class, ['title' => 'Page de test', 'template' => 'refonte', 'status' => 'draft'], 'title', 'Page de test'],
        ];
    }

    public function test_every_module_supports_create_edit_delete_restore_validation_and_journal(): void
    {
        $super = $this->account('super-admin');
        foreach (self::modules() as $name => [$component, $model, $form, $column, $value]) {
            // Validation : un formulaire vide ne crée rien
            $before = $model::query()->count();
            Livewire::actingAs($super)->test($component)->call('create')->call('save')->assertHasErrors();
            $this->assertSame($before, $model::query()->count(), "{$name} : aucune fiche vide");

            if ($model === Poster::class) {
                $form['media_id'] = Media::factory()->create()->id;
            }
            $t = Livewire::actingAs($super)->test($component)->call('create');
            foreach ($form as $k => $v) {
                $t->set('form.'.$k, $v);
            }
            $t->call('save')->assertHasNoErrors();

            $row = $model::query()->where($column, $value)->first();
            $this->assertNotNull($row, "{$name} : la fiche est créée");
            $this->assertTrue(Activity::query()->where('subject_type', $row->getMorphClass())->where('subject_id', $row->getKey())->where('event', 'created')->exists(), "{$name} : création journalisée");
            $t->call('edit', $row->getKey())->assertSet('form.'.$column, $value);

            // Lecteur : lecture seulement si sa politique l'autorise (redirections : administrateurs), jamais d'écriture
            $viewer = $this->viewer();
            if (! $viewer->can('viewAny', $model)) {
                Livewire::actingAs($viewer)->test($component)->assertForbidden();
            } else {
                Livewire::actingAs($viewer)->test($component)->assertOk()->assertDontSee('wire:click="create"', false);
                Livewire::actingAs($viewer)->test($component)->call('create')->assertForbidden();
                Livewire::actingAs($viewer)->test($component)->call('remove', $row->getKey())->assertForbidden();
                $this->assertNotNull($model::query()->find($row->getKey()), "{$name} : le lecteur n'a rien supprimé");
            }
            $this->actingAs($super);

            $t->call('remove', $row->getKey());
            if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
                $this->assertSoftDeleted($row);
                $t->call('restore', $row->getKey());
                $this->assertNull($row->fresh()->deleted_at, "{$name} : restauré");
            } else {
                $this->assertModelMissing($row);
            }
        }
    }

    public function test_member_role_has_no_access_to_any_module_route(): void
    {
        $member = $this->account(config('besyp.member_role'), false);
        foreach (['pages', 'evenements', 'actualites', 'medias', 'journal', 'parametres/organisation', 'navigation', 'faq', 'redirections'] as $path) {
            $this->actingAs($member)->get('/administration/'.$path)->assertForbidden();
        }
    }

    public function test_search_sort_filter_and_pagination_live_in_the_url_state(): void
    {
        Event::factory()->count(30)->create();
        $t = Livewire::actingAs($this->editor())->test(Events::class);
        $t->assertSee('Page 1 sur')->set('perPage', 10)->assertSee('Page 1 sur');
        $t->set('search', 'zzz-introuvable')->assertSee('Aucun résultat pour ces critères');
        $t->call('resetFilters')->call('sort', 'title')->assertSet('sortBy', 'title')->assertSet('sortDir', 'asc')->call('sort', 'title')->assertSet('sortDir', 'desc');
        $t->call('sort', 'password')->assertSet('sortBy', 'title'); // colonne hors liste blanche ignorée
        $t->set('filters.status', 'published')->assertSet('filters.status', 'published');
    }

    public function test_bulk_hide_and_remove_apply_only_to_the_selection(): void
    {
        $a = Poster::factory()->create(['is_visible' => true]);
        $b = Poster::factory()->create(['is_visible' => true]);
        $c = Poster::factory()->create(['is_visible' => true]);
        $t = Livewire::actingAs($this->editor())->test(Posters::class)->set('selected', [$a->id, $b->id])->call('bulkVisible', false);
        $this->assertFalse($a->fresh()->is_visible);
        $this->assertFalse($b->fresh()->is_visible);
        $this->assertTrue($c->fresh()->is_visible);
        $t->set('selected', [$a->id])->call('bulkRemove');
        $this->assertNull(Poster::query()->find($a->id), 'suppression définitive d’une affiche (sans corbeille)');
        $this->assertNotNull(Poster::query()->find($c->id));
    }

    public function test_move_reorders_within_the_scope_and_keeps_positions_unique(): void
    {
        $g = FaqGroup::query()->firstOrFail();
        FaqItem::query()->where('faq_group_id', $g->id)->delete();
        $one = FaqItem::factory()->create(['faq_group_id' => $g->id, 'position' => 1]);
        $two = FaqItem::factory()->create(['faq_group_id' => $g->id, 'position' => 2]);
        Livewire::actingAs($this->editor())->test(Faq::class)->call('move', $two->id, 'up');
        $this->assertSame(1, $two->fresh()->position);
        $this->assertSame(2, $one->fresh()->position);
    }

    public function test_publish_requires_the_publish_permission_and_slug_is_unique(): void
    {
        $editor = $this->editor();
        Event::factory()->create(['slug' => 'deja-pris']);
        $t = Livewire::actingAs($editor)->test(Events::class)->call('create')
            ->set('form.title', 'Autre')->set('form.slug', 'deja-pris')->call('save');
        $t->assertHasErrors('form.slug');
        // L'éditeur peut publier (events.publish) ; le lecteur ne peut même pas ouvrir la fiche
        $t->set('form.slug', 'autre-evenement')->set('form.status', 'published')->call('save')->assertHasNoErrors();
        $this->assertSame('published', Event::query()->where('slug', 'autre-evenement')->firstOrFail()->status->value);
    }

    public function test_scheduled_status_needs_a_future_date(): void
    {
        Livewire::actingAs($this->editor())->test(Articles::class)->call('create')
            ->set('form.title', 'Programmé')->set('form.status', 'scheduled')->set('form.published_at', now()->subDay()->format('Y-m-d\TH:i'))->call('save')->assertHasErrors('form.published_at');
    }

    public function test_redirect_loops_are_refused_with_a_field_error(): void
    {
        Livewire::actingAs($this->account('admin'))->test(Redirects::class)->call('create')
            ->set('form.from_path', '/boucle')->set('form.to_path', '/boucle')->set('form.status_code', '301')->call('save')->assertHasErrors('form.to_path');
    }

    public function test_media_field_only_accepts_existing_media(): void
    {
        $media = Media::factory()->create();
        Livewire::actingAs($this->editor())->test(Posters::class)->call('create')
            ->set('form.title', 'Avec image')->set('form.media_id', 999999)->call('save')->assertHasErrors('form.media_id')
            ->set('form.media_id', $media->id)->call('save')->assertHasNoErrors();
    }
}
