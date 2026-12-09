<?php

declare(strict_types=1);

namespace Tests\Feature\Phase4;

use App\Livewire\Admin\Settings\OfficialFigures;
use App\Models\Setting;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

/** Chiffres officiels modifiables dans Paramètres (ADR-31 amendé) : droits, validation, journal, cache, rendu public. */
class SettingsFiguresTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seed(ContentSeeder::class);
    }

    public function test_la_page_affiche_les_valeurs_courantes_et_les_annees_calculees(): void
    {
        $years = (int) now()->year - 2010;
        Livewire::actingAs($this->account('admin'))->test(OfficialFigures::class)
            ->assertSet('associations', '50')->assertSet('founded', '2010')
            ->assertSee("{$years} ans");
    }

    public function test_la_modification_met_a_jour_le_site_public_y_compris_les_textes(): void
    {
        $this->assertStringContainsString('50 associations', (string) $this->get('/qui-sommes-nous')->getContent());

        Livewire::actingAs($this->account('admin'))->test(OfficialFigures::class)
            ->set('associations', '57')->set('founded', '2011')->call('save')->assertHasNoErrors();

        $this->assertSame(57, Setting::get('stats.associations_count'));
        $about = (string) $this->get('/qui-sommes-nous')->getContent();
        $this->assertStringContainsString('57 associations', $about, 'le texte de présentation suit le réglage');
        $this->assertStringContainsString('<span data-count="57">57</span>', $about);
        $this->assertStringNotContainsString('50 associations', $about);
        $home = (string) $this->get('/')->getContent();
        $this->assertStringContainsString('<strong>57+</strong>', $home);
        $this->assertStringContainsString('<strong>'.((int) now()->year - 2011).'+</strong>', $home, 'les années sont recalculées depuis l\'année de création');
        $this->assertStringContainsString('57 associations', (string) $this->get('/evenements/1er-mars-zero-discrimination')->getContent());
    }

    public function test_validation(): void
    {
        $c = Livewire::actingAs($this->account('admin'))->test(OfficialFigures::class);
        $c->set('associations', '0')->call('save')->assertHasErrors(['associations']);
        $c->set('associations', 'abc')->call('save')->assertHasErrors(['associations']);
        $c->set('associations', '50')->set('founded', (string) (now()->year + 1))->call('save')->assertHasErrors(['founded']);
        $c->set('founded', '1800')->call('save')->assertHasErrors(['founded']);
        $c->set('founded', '2010')->set('members', '-3')->call('save')->assertHasErrors(['members']);
        $this->assertSame(50, Setting::get('stats.associations_count'));
    }

    public function test_permissions_par_role(): void
    {
        // Lecture : administrateur et super-administrateur ; modification : settings.update (idem) ; éditeur et lecteur : refusés
        Livewire::actingAs($this->account('editor'))->test(OfficialFigures::class)->assertForbidden();
        Livewire::actingAs($this->account('viewer'))->test(OfficialFigures::class)->assertForbidden();
        Livewire::actingAs($this->account('member-manager'))->test(OfficialFigures::class)->assertForbidden();
        Livewire::actingAs($this->account('admin'))->test(OfficialFigures::class)->assertOk();
        $this->actingAs($this->account('editor'))->get('/administration/parametres')->assertForbidden();
    }

    public function test_modification_journalisee_sans_donnee_personnelle(): void
    {
        $admin = $this->account('admin');
        Livewire::actingAs($admin)->test(OfficialFigures::class)->set('associations', '51')->call('save');

        $log = Activity::query()->where('log_name', 'settings')->latest('id')->firstOrFail();
        $this->assertSame($admin->getKey(), $log->causer_id);
        $this->assertEquals(['changements' => ['stats.associations_count' => ['avant' => 50, 'apres' => 51]]], $log->properties->toArray());
    }

    public function test_sans_changement_aucun_journal(): void
    {
        Livewire::actingAs($this->account('admin'))->test(OfficialFigures::class)->call('save');
        $this->assertSame(0, Activity::query()->where('log_name', 'settings')->count());
    }
}
