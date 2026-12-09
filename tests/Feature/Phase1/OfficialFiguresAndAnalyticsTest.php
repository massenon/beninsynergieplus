<?php

namespace Tests\Feature\Phase1;

use App\Models\Setting;
use App\Support\Analytics;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class OfficialFiguresAndAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_chiffres_officiels_50_associations_et_creation_2010(): void
    {
        $this->seed(SettingsSeeder::class);
        $this->assertSame(50, (int) Setting::get('stats.associations_count'));
        $this->assertSame(2010, (int) Setting::get('stats.founded_year'));
        $this->assertSame((int) now()->year - 2010, Setting::yearsOfExistence());
        $this->assertFalse((bool) Setting::where('key', 'stats.founded_year')->value('is_open_question'));
        $this->assertFalse((bool) Setting::where('key', 'stats.associations_count')->value('is_open_question'));
    }

    public function test_la_migration_corrige_les_anciennes_valeurs_sans_ecraser_une_valeur_modifiee(): void
    {
        $this->seed(SettingsSeeder::class);
        Setting::put('stats.founded_year', 2012);
        Setting::put('stats.associations_count', 20);
        $migration = require base_path('database/migrations/2026_12_08_100300_apply_official_figures_to_settings.php');
        $migration->up();
        Setting::forgetCache();
        $this->assertSame(2010, (int) Setting::get('stats.founded_year'));
        $this->assertSame(50, (int) Setting::get('stats.associations_count'));

        Setting::put('stats.associations_count', 55); // modification manuelle ultérieure
        $migration->up();
        Setting::forgetCache();
        $this->assertSame(55, (int) Setting::get('stats.associations_count'));
        DB::table('settings')->truncate();
    }

    public function test_le_tableau_de_bord_ne_parle_plus_de_questions_ouvertes(): void
    {
        $this->assertStringNotContainsString('questions ouvertes', File::get(resource_path('views/admin/dashboard.blade.php')));
    }

    public function test_aucune_ancienne_valeur_dans_le_code_ni_les_documents_de_reference(): void
    {
        $files = [base_path('config/besyp.php'), base_path('database/seeders/SettingsSeeder.php'), resource_path('views/admin/dashboard.blade.php')];
        foreach ($files as $f) {
            $this->assertDoesNotMatchRegularExpression('/20 associations|2012|Question ouverte/', File::get($f), $f);
        }
        foreach (['docs/BRS.md', 'docs/FRS.md', 'docs/PRD.md', 'docs/DECISIONS.md'] as $doc) {
            $this->assertStringNotContainsString('QUESTION OUVERTE Q-CHIFFRES', File::get(base_path($doc)), $doc);
        }
    }

    // ---------- mesure d'audience (abstraction) ----------

    public function test_aucun_outil_par_defaut_et_pas_de_script(): void
    {
        $this->assertSame('none', Analytics::provider());
        $this->assertFalse(Analytics::enabled());
        $this->assertNull(Analytics::scriptUrl());
        $this->assertSame('', Analytics::origin());
    }

    public function test_matomo_auto_heberge_en_https_seulement(): void
    {
        config(['besyp.analytics' => ['provider' => 'matomo', 'enabled' => true, 'base_url' => 'https://stats.exemple.org/', 'script_url' => null, 'site_id' => '3']]);
        $this->assertTrue(Analytics::enabled());
        $this->assertSame('https://stats.exemple.org/matomo.js', Analytics::scriptUrl());
        $this->assertSame('https://stats.exemple.org', Analytics::origin());
        $this->assertSame('3', Analytics::siteId());

        config(['besyp.analytics.base_url' => 'http://stats.exemple.org']);
        $this->assertNull(Analytics::scriptUrl(), 'le HTTP en clair est refusé');
        $this->assertFalse(Analytics::enabled());
    }

    public function test_un_fournisseur_inconnu_est_ignore(): void
    {
        config(['besyp.analytics.provider' => 'pixel-espion', 'besyp.analytics.enabled' => true, 'besyp.analytics.base_url' => 'https://x.example']);
        $this->assertSame('none', Analytics::provider());
        $this->assertFalse(Analytics::enabled());
    }

    public function test_le_script_n_est_jamais_dans_le_html_et_la_csp_n_autorise_que_l_origine_configuree(): void
    {
        config(['besyp.analytics' => ['provider' => 'matomo', 'enabled' => true, 'base_url' => 'https://stats.exemple.org', 'script_url' => null, 'site_id' => '3']]);
        $r = $this->get('/contact')->assertOk();
        $this->assertStringNotContainsString('matomo.js', preg_replace('/data-analytics-src="[^"]*"/', '', $r->getContent()));
        $this->assertStringContainsString('https://stats.exemple.org', $r->headers->get('Content-Security-Policy'));
        $this->assertFalse($this->app->make('session')->isStarted(), 'aucun cookie pour le visiteur');
    }

    public function test_csp_sans_outil_n_ouvre_aucune_origine_tierce(): void
    {
        $csp = $this->get('/')->headers->get('Content-Security-Policy');
        $this->assertStringNotContainsString('https://', $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);
        $this->assertStringNotContainsString('unsafe-inline', $csp);
    }
}
