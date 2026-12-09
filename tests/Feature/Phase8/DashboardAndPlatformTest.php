<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Livewire\Admin\Inbox\Messages;
use App\Livewire\Admin\Members\Applications;
use App\Livewire\Admin\Platform\Health;
use App\Livewire\Admin\Seo\Audit;
use App\Livewire\Admin\Seo\Defaults;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Page;
use App\Models\Setting;
use App\Services\Content\DashboardData;
use App\Services\Seo\SeoBuilder;
use App\Services\Site\ContentReader;
use Database\Seeders\ContentSeeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM : tableau de bord complet (KPI par rôle, mêmes chiffres que les listes, aucune donnée personnelle), santé, SEO. */
class DashboardAndPlatformTest extends Phase8TestCase
{
    public function test_kpis_match_the_filtered_lists_and_hold_no_personal_data(): void
    {
        MembershipApplication::factory()->count(2)->create(['first_name' => 'Secret', 'last_name' => 'Personne', 'email' => 'kpi.test@example.invalid']);
        MembershipApplication::factory()->create(['status' => 'accepted']);
        ContactMessage::factory()->count(3)->create(['name' => 'Expediteur Prive']);
        NewsletterSubscriber::factory()->create(['status' => 'confirmed', 'confirmed_at' => now()]);
        Donation::factory()->create(['amount' => 10000]);
        $user = $this->manager();
        $kpis = app(DashboardData::class)->kpis($user);
        $this->assertSame(2, $kpis['applications_open']['value']);
        $this->assertSame(3, $kpis['applications_month']['value']);
        $this->assertSame(3, $kpis['messages_new']['value']);
        $this->assertSame(1, $kpis['subscribers']['value']);
        $this->assertSame(Applications::newQuery(['status' => 'new'], '')->count(), $kpis['applications_open']['value'], 'DASH-AC-01 : même nombre que la liste filtrée');
        $this->assertSame(Messages::newQuery(['status' => 'new'], '')->count(), $kpis['messages_new']['value']);

        $html = (string) $this->actingAs($user)->get('/administration')->assertOk()->getContent();
        foreach (['kpi.test@example.invalid', 'Secret', 'Personne', 'Expediteur Prive'] as $secret) {
            $this->assertStringNotContainsString($secret, $html, 'DASH-AC-03');
        }
        $this->assertStringContainsString('Demandes à traiter', $html);
    }

    public function test_each_role_only_sees_the_cards_of_its_modules(): void
    {
        MembershipApplication::factory()->create();
        $editor = (string) $this->actingAs($this->account('editor'))->get('/administration')->assertOk()->getContent();
        $this->assertStringNotContainsString('Demandes à traiter', $editor, 'DASH-AC-04 : un éditeur ne voit que contenu et qualité');
        $this->assertStringNotContainsString('Messages non lus', $editor);
        $this->assertStringContainsString('Contenus', $editor);
        $manager = (string) $this->actingAs($this->manager())->get('/administration')->getContent();
        $this->assertStringNotContainsString('Santé du site', $manager);
        $this->assertStringNotContainsString('Échéances de conformité', $manager);
        $super = (string) $this->actingAs($this->superAdmin())->get('/administration')->getContent();
        $this->assertStringContainsString('Santé du site', $super);
        $this->assertStringContainsString('Échéances de conformité', $super);
    }

    public function test_donation_amounts_need_the_finance_permission(): void
    {
        Donation::factory()->create(['amount' => 7500]);
        $manager = app(DashboardData::class)->kpis($this->manager());
        $this->assertStringContainsString('7', $manager['donations_month']['hint']);
        $viewerKpis = app(DashboardData::class)->kpis($this->viewer());
        $this->assertSame('', $viewerKpis['donations_month']['hint']);
    }

    public function test_the_queue_is_ordered_by_age_flags_late_items_and_shows_no_identity(): void
    {
        $old = MembershipApplication::factory()->create(['submitted_at' => now()->subDays(8), 'first_name' => 'Ancien', 'last_name' => 'Demandeur']);
        MembershipApplication::factory()->create();
        $queue = app(DashboardData::class)->queue($this->manager());
        $this->assertSame($old->reference, $queue[0]['reference']);
        $this->assertTrue($queue[0]['late']);
        $this->assertFalse($queue[1]['late']);
        $this->assertStringNotContainsString('Ancien', json_encode($queue));
        $this->assertSame([], app(DashboardData::class)->queue($this->account('editor')));
    }

    public function test_the_weekly_chart_has_twelve_weeks_a_text_summary_and_a_table(): void
    {
        MembershipApplication::factory()->count(2)->create();
        $weekly = app(DashboardData::class)->weekly($this->manager());
        $this->assertCount(12, $weekly['weeks']);
        $this->assertSame(2, array_sum(array_column($weekly['weeks'], 'total')));
        $this->assertStringContainsString('2 demande(s)', $weekly['summary']);
        $html = (string) $this->actingAs($this->manager())->get('/administration')->getContent();
        $this->assertStringContainsString('Voir le tableau des valeurs', $html);
        $this->assertNull(app(DashboardData::class)->weekly($this->account('editor')));
    }

    public function test_aggregates_are_cached_for_five_minutes(): void
    {
        MembershipApplication::factory()->create();
        $data = app(DashboardData::class);
        $this->assertSame(1, $data->kpis($this->manager())['applications_open']['value']);
        MembershipApplication::factory()->create();
        $this->assertSame(1, $data->kpis($this->manager())['applications_open']['value'], 'Valeur en cache');
        Cache::flush();
        $this->assertSame(2, $data->kpis($this->manager())['applications_open']['value']);
    }

    public function test_the_dashboard_stays_fast_with_many_requests(): void
    {
        $now = now()->toDateTimeString();
        $rows = [];
        for ($i = 0; $i < 2000; $i++) {
            $rows[] = ['reference' => 'ADH-9999-'.str_pad((string) $i, 6, '0', STR_PAD_LEFT), 'status' => 'new', 'first_name' => 'x', 'last_name' => 'y', 'email' => 'x', 'email_hash' => str_repeat('a', 64), 'submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('membership_applications')->insert($chunk);
        }
        $queries = 0;
        DB::listen(function () use (&$queries): void {
            $queries++;
        });
        $this->actingAs($this->manager())->get('/administration')->assertOk();
        $this->assertLessThan(60, $queries, 'Requêtes agrégées : pas de requête par demande');
    }

    public function test_a_single_active_super_admin_raises_an_alert(): void
    {
        $this->actingAs($this->superAdmin())->get('/administration')->assertSee('Un seul super-administrateur actif');
        $this->superAdmin();
        Cache::flush();
        $this->actingAs($this->superAdmin())->get('/administration')->assertDontSee('Un seul super-administrateur actif');
    }

    public function test_health_is_reserved_to_the_super_admin_and_can_retry_failed_jobs(): void
    {
        $this->actingAs($this->admin())->get('/administration/sante')->assertForbidden();
        $this->actingAs($this->manager())->get('/administration/sante')->assertForbidden();
        DB::table('failed_jobs')->insert(['uuid' => 'aaaaaaaa-0000-4000-8000-000000000001', 'connection' => 'database', 'queue' => 'default', 'payload' => json_encode(['displayName' => 'X', 'job' => 'X', 'data' => ['commandName' => 'X', 'command' => 'x']]), 'exception' => "Erreur de test\nTrace", 'failed_at' => now()]);
        $super = $this->superAdmin();
        Livewire::actingAs($super)->test(Health::class)->set('tab', 'taches')->assertSee('Erreur de test')->call('forgetFailed', 'aaaaaaaa-0000-4000-8000-000000000001');
        $this->assertSame(0, DB::table('failed_jobs')->count());
        Livewire::actingAs($super)->test(Health::class)->call('clearCache', 'content')->assertDispatched('toast');
        $this->assertTrue(Activity::query()->where('log_name', 'platform')->where('event', 'cache_cleared')->exists());
        Livewire::actingAs($this->admin())->test(Health::class)->assertForbidden();
    }

    public function test_seo_defaults_apply_to_the_public_titles_and_are_permission_checked(): void
    {
        $this->seed(ContentSeeder::class);
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(Defaults::class)->set('values.seo__title_suffix', '| Réseau BESYP')->set('values.seo__twitter_handle', 'sans-arobase')->call('save')->assertHasErrors('values.seo__twitter_handle');
        Livewire::actingAs($admin)->test(Defaults::class)->set('values.seo__title_suffix', '| Réseau BESYP')->set('values.seo__twitter_handle', '@besyp_test')->call('save')->assertHasNoErrors();
        $this->assertSame(' | Réseau BESYP', SeoBuilder::suffix());
        $page = Page::query()->where('slug', 'contact')->first() ?? Page::query()->where('slug', '!=', '')->whereNull('seo_title')->first();
        if ($page) {
            $page->forceFill(['seo_title' => null])->save();
            ContentReader::flush();
            $this->get('/'.$page->slug)->assertSee('| Réseau BESYP', false);
        }
        $this->get('/')->assertSee('twitter:site', false)->assertSee('@besyp_test', false);
        Livewire::actingAs($this->account('editor'))->test(Defaults::class)->set('values.seo__title_suffix', 'x')->call('save')->assertForbidden();
        $this->assertSame(' | Réseau BESYP', SeoBuilder::suffix());
    }

    public function test_the_seo_audit_finds_problems_and_shows_no_personal_data(): void
    {
        $this->seed(ContentSeeder::class);
        Page::query()->where('slug', 'contact')->exists();
        $page = Page::query()->where('slug', '!=', '')->where('slug', '!=', '404')->where('status', 'published')->first();
        $page->forceFill(['seo_description' => null])->save();
        MembershipApplication::factory()->create(['email' => 'audit.test@example.invalid']);
        $c = Livewire::actingAs($this->admin())->test(Audit::class)->call('run');
        $checks = collect($c->get('issues'))->pluck('check')->all();
        $this->assertContains('Description manquante', $checks);
        $this->assertStringNotContainsString('audit.test', json_encode($c->get('issues')));
        $this->actingAs($this->admin())->get('/administration/seo/audit/export')->assertOk();
        $this->actingAs($this->account('viewer'))->get('/administration/seo/audit')->assertOk();
        $this->assertSame(1, Setting::query()->where('key', 'seo.title_suffix')->count() + 1);
    }
}
