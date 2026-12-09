<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Livewire\Admin\Activity\Index;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Event;
use App\Models\Media;
use App\Services\Content\ContentKpis;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM-10 et TP-ADM-11 : journal lisible, filtrable, exportable, sans donnée personnelle ; tableau de bord cohérent avec les listes. */
class DashboardActivityTest extends Phase7TestCase
{
    public function test_dashboard_numbers_equal_the_filtered_lists(): void
    {
        Article::factory()->count(2)->create(['status' => 'draft']);
        Article::factory()->create(['status' => 'scheduled', 'published_at' => now()->addDay()]);
        Event::factory()->create(['status' => 'draft']);
        Media::factory()->create(['alt' => null, 'title' => 'sans alt']);
        $r = $this->actingAs($this->editor())->get('/administration')->assertOk();
        $kpis = app(ContentKpis::class);
        $this->assertSame(Article::query()->where('status', 'draft')->count(), $kpis->counts()['articles']['draft']);
        $this->assertSame(Article::query()->where('status', 'scheduled')->count(), $kpis->counts()['articles']['scheduled']);
        $this->assertSame(Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', ''))->count() >= 1, $kpis->quality()['media_missing_alt'] >= 1);
        $r->assertSee('Modifications non publiées')->assertSee('Qualité du contenu')->assertSee('Médias sans texte alternatif');
    }

    public function test_dashboard_for_viewer_shows_no_activity_or_personal_data(): void
    {
        ContactMessage::factory()->create(['name' => 'Personne Secrète', 'email' => 'secret@example.invalid']);
        $r = $this->actingAs($this->viewer())->get('/administration')->assertOk();
        $r->assertDontSee('Personne Secrète')->assertDontSee('secret@example.invalid')->assertDontSee('Dernières actions');
    }

    public function test_activity_log_lists_filters_and_hides_values(): void
    {
        $admin = $this->account('admin');
        $event = Event::factory()->create(['title' => 'Titre confidentiel de test']);
        activity('content')->causedBy($admin)->performedOn($event)->event('updated')->withProperties(['attributes' => ['title' => 'Titre confidentiel de test']])->log('Événement modifié');
        $t = Livewire::actingAs($admin)->test(Index::class)->assertSee('Événement modifié')->assertSee('title')->assertDontSee('Titre confidentiel de test');
        $t->set('log', 'content')->assertSee('Événement modifié');
        $t->set('log', 'inexistant')->assertSee('Aucune entrée');
        $t->set('log', '')->set('q', 'Événement modifié')->assertSee('Événement modifié');
        $t->set('q', '')->set('from', now()->addDay()->format('Y-m-d'))->assertSee('Aucune entrée');
    }

    public function test_activity_screen_and_export_permissions_per_role(): void
    {
        $this->actingAs($this->editor())->get('/administration/journal')->assertForbidden();
        $this->actingAs($this->account('admin'))->get('/administration/journal')->assertOk();
        $this->actingAs($this->account('admin'))->get('/administration/journal/export')->assertForbidden();
        $this->actingAs($this->account('super-admin'))->get('/administration/journal/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_csv_export_neutralizes_formulas_and_contains_no_field_values(): void
    {
        $super = $this->account('super-admin');
        activity('content')->causedBy($super)->event('updated')->withProperties(['attributes' => ['title' => 'VALEUR-SECRETE']])->log('=HYPERLINK("http://evil.invalid")');
        $csv = $this->actingAs($super)->get('/administration/journal/export')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString('VALEUR-SECRETE', $csv);
        $this->assertTrue(Activity::query()->where('description', 'Journal d’activité exporté')->exists(), 'l’export est lui-même journalisé');
    }
}
