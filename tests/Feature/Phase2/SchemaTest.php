<?php

declare(strict_types=1);

namespace Tests\Feature\Phase2;

use App\Models\Event;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    private const TABLES = [
        'media', 'pages', 'page_sections', 'page_revisions', 'navigation_items', 'article_categories', 'tags', 'articles', 'article_tag',
        'events', 'programs', 'program_pillars', 'posters', 'faq_groups', 'faq_items', 'team_members', 'partners', 'member_associations',
        'testimonials', 'stats', 'social_links', 'redirects', 'settings', 'legal_documents', 'legal_document_versions', 'cookie_definitions',
        'donation_funds', 'donations', 'donation_certificates', 'donation_ledger_entries', 'membership_applications', 'members',
        'member_profiles', 'membership_subscriptions', 'contact_messages', 'newsletter_subscribers', 'newsletter_campaigns',
        'newsletter_deliveries', 'consents', 'data_requests', 'internal_notes', 'outbound_emails',
    ];

    public function test_migrations_montantes_puis_descendantes_puis_montantes(): void
    {
        Artisan::call('migrate:fresh', ['--force' => true]);
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }

        $this->assertSame(0, Artisan::call('migrate:rollback', ['--force' => true, '--step' => 40]));
        $this->assertFalse(Schema::hasTable('donations'));
        $this->assertFalse(Schema::hasTable('media'));

        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }

    public function test_le_reglage_phase_zero_gagne_ses_colonnes_phase_deux(): void
    {
        $this->assertTrue(Schema::hasColumns('settings', ['type', 'is_public', 'updated_by']));
    }

    public function test_les_tables_de_contenu_portent_les_colonnes_d_import(): void
    {
        foreach (['media', 'pages', 'page_sections', 'events', 'programs', 'faq_items', 'team_members', 'partners', 'stats', 'articles', 'redirects'] as $table) {
            $this->assertTrue(Schema::hasColumns($table, ['source_key', 'source_hash', 'edited_at']), $table);
        }
    }

    public function test_une_contrainte_check_refuse_un_statut_inconnu(): void
    {
        $this->expectException(QueryException::class);
        DB::table('events')->insert(['slug' => 'x', 'title' => 'x', 'category' => 'advocacy', 'status' => 'inconnu', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_une_contrainte_check_refuse_une_categorie_inconnue(): void
    {
        $this->expectException(QueryException::class);
        DB::table('events')->insert(['slug' => 'y', 'title' => 'y', 'category' => 'autre', 'status' => 'draft', 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_les_cles_uniques_sont_appliquees(): void
    {
        Page::factory()->create(['key' => 'dup', 'slug' => 'dup']);
        $this->expectException(QueryException::class);
        Page::factory()->create(['key' => 'dup', 'slug' => 'autre']);
    }

    public function test_supprimer_un_media_detache_les_fiches_qui_l_utilisent(): void
    {
        $media = Media::factory()->create();
        $event = Event::factory()->create(['card_media_id' => $media->id]);
        $media->forceDelete();
        $this->assertNull($event->fresh()->card_media_id);
    }

    public function test_le_devis_est_en_francs_cfa_entiers(): void
    {
        $this->assertSame('XOF', config('besyp.currency'));
        $type = collect(Schema::getColumns('donations'))->firstWhere('name', 'amount');
        $this->assertStringContainsString('bigint', $type['type']);
    }
}
