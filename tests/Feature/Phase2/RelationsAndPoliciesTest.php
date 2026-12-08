<?php

declare(strict_types=1);

namespace Tests\Feature\Phase2;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\Donation;
use App\Models\DonationLedgerEntry;
use App\Models\Event;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Models\Media;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Program;
use App\Models\ProgramPillar;
use App\Models\Stat;
use App\Models\Tag;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\CreatesAccounts;
use Tests\TestCase;

class RelationsAndPoliciesTest extends TestCase
{
    use CreatesAccounts, RefreshDatabase;

    public function test_une_page_a_ses_sections_ordonnees_et_son_media(): void
    {
        $page = Page::factory()->create(['hero_media_id' => Media::factory()->create()->id]);
        PageSection::factory()->create(['page_id' => $page->id, 'position' => 2]);
        PageSection::factory()->create(['page_id' => $page->id, 'position' => 1]);

        $this->assertSame([1, 2], $page->sections->pluck('position')->all());
        $this->assertNotNull($page->heroMedia);
        $this->assertTrue($page->sections->first()->page->is($page));
    }

    public function test_supprimer_une_page_supprime_ses_sections(): void
    {
        $page = Page::factory()->create();
        PageSection::factory()->create(['page_id' => $page->id]);
        $page->forceDelete();
        $this->assertSame(0, PageSection::query()->count());
    }

    public function test_un_article_a_des_etiquettes_et_le_scope_published_filtre(): void
    {
        $article = Article::factory()->create(['status' => PublicationStatus::Published, 'published_at' => now()->subDay()]);
        Article::factory()->create(['status' => PublicationStatus::Draft]);
        Article::factory()->create(['status' => PublicationStatus::Published, 'published_at' => now()->addDay()]);
        $article->tags()->attach(Tag::factory()->count(2)->create());

        $this->assertCount(2, $article->tags);
        $this->assertSame([$article->id], Article::query()->published()->pluck('id')->all());
    }

    public function test_un_programme_a_ses_piliers_et_la_faq_ses_questions(): void
    {
        $program = Program::factory()->create();
        ProgramPillar::factory()->count(3)->create(['program_id' => $program->id]);
        $group = FaqGroup::factory()->create();
        FaqItem::factory()->count(2)->create(['faq_group_id' => $group->id]);

        $this->assertCount(3, $program->pillars);
        $this->assertCount(2, $group->items);
    }

    public function test_un_don_a_son_journal_et_ses_donnees_sont_en_francs_cfa(): void
    {
        $donation = Donation::factory()->create(['amount' => 25000]);
        DonationLedgerEntry::factory()->create(['donation_id' => $donation->id, 'amount' => 25000]);

        $this->assertCount(1, $donation->ledgerEntries);
        $this->assertSame('XOF', $donation->fresh()->currency);
        $this->assertStringContainsString('XOF', $donation->formattedAmount());
    }

    public function test_le_journal_des_dons_est_en_ajout_seul(): void
    {
        $entry = DonationLedgerEntry::factory()->create();
        $entry->update(['amount' => 1]);
        $this->assertNotSame(1, $entry->fresh()->amount);
        $entry->delete();
        $this->assertNotNull(DonationLedgerEntry::query()->find($entry->id));
    }

    public function test_une_adhesion_devient_un_membre(): void
    {
        $application = MembershipApplication::factory()->create();
        $member = Member::factory()->create(['application_id' => $application->id]);

        $this->assertTrue($application->member->is($member));
        $this->assertTrue($member->application->is($application));
    }

    public function test_une_statistique_liee_a_un_reglage_affiche_la_valeur_officielle(): void
    {
        $this->seed(SettingsSeeder::class);
        $years = Stat::factory()->make(['key' => 'years', 'computed_from' => 'stats.founded_year', 'value' => 14]);
        $assoc = Stat::factory()->make(['key' => 'associations', 'computed_from' => 'stats.associations_count', 'value' => 20]);

        $this->assertSame((int) now()->year - 2010, $years->displayValue());
        $this->assertSame(50, $assoc->displayValue());
    }

    public function test_les_policies_suivent_la_matrice_des_roles(): void
    {
        $this->seedRoles();
        $editor = $this->account('editor');
        $viewer = $this->account('viewer');
        $manager = $this->account('member-manager');
        $super = $this->account('super-admin');

        $event = Event::factory()->create();
        $page = Page::factory()->create();
        $system = Page::factory()->create(['is_system' => true]);
        $donation = Donation::factory()->create();
        $application = MembershipApplication::factory()->create();

        $this->assertTrue(Gate::forUser($editor)->allows('update', $event));
        $this->assertTrue(Gate::forUser($editor)->allows('publish', $event));
        $this->assertFalse(Gate::forUser($editor)->allows('delete', $event));
        $this->assertFalse(Gate::forUser($editor)->allows('view', $donation));
        $this->assertFalse(Gate::forUser($editor)->allows('publish', $page));

        $this->assertTrue(Gate::forUser($viewer)->allows('view', $event));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $event));
        $this->assertTrue(Gate::forUser($viewer)->allows('view', $donation));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $donation));

        $this->assertTrue(Gate::forUser($manager)->allows('update', $donation));
        $this->assertTrue(Gate::forUser($manager)->allows('review', $application) || Gate::forUser($manager)->allows('update', $application));
        $this->assertFalse(Gate::forUser($manager)->allows('update', $event));

        $this->assertTrue(Gate::forUser($super)->allows('delete', $page));
        $this->assertFalse(Gate::forUser($this->account('admin'))->allows('delete', $system));
    }

    public function test_les_ecritures_du_journal_des_dons_ne_sont_jamais_autorisees(): void
    {
        $this->seedRoles();
        $admin = $this->account('admin');
        $entry = DonationLedgerEntry::factory()->create();

        $this->assertFalse(Gate::forUser($admin)->allows('update', $entry));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $entry));
    }
}
