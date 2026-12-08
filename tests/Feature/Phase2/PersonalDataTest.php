<?php

declare(strict_types=1);

namespace Tests\Feature\Phase2;

use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Support\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PersonalDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_les_champs_personnels_sont_chiffres_en_base_brute(): void
    {
        $app = MembershipApplication::factory()->create(['email' => 'secret.personne@example.invalid', 'first_name' => 'Prenomsecret', 'motivations' => 'Motivation confidentielle']);
        $raw = (array) DB::table('membership_applications')->where('id', $app->id)->first();

        foreach (['email', 'first_name', 'motivations'] as $column) {
            $this->assertStringNotContainsString('secret', (string) $raw[$column]);
            $this->assertStringNotContainsString('Motivation', (string) $raw[$column]);
        }
        $this->assertSame('secret.personne@example.invalid', $app->fresh()->email);
    }

    public function test_un_vidage_de_la_base_ne_contient_ni_email_ni_message_en_clair(): void
    {
        Donation::factory()->create(['email' => 'don.secret@example.invalid']);
        Member::factory()->create(['email' => 'membre.secret@example.invalid']);
        ContactMessage::factory()->create(['email' => 'msg.secret@example.invalid', 'message' => 'Message privé très confidentiel']);
        NewsletterSubscriber::factory()->create(['email' => 'news.secret@example.invalid']);
        DataRequest::factory()->create(['requester_email' => 'droit.secret@example.invalid']);
        MembershipApplication::factory()->create(['email' => 'adh.secret@example.invalid']);

        foreach (['donations', 'members', 'contact_messages', 'newsletter_subscribers', 'data_requests', 'membership_applications'] as $table) {
            $dump = json_encode(DB::table($table)->get(), JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString('secret@example.invalid', (string) $dump, $table);
            $this->assertStringNotContainsString('très confidentiel', (string) $dump, $table);
        }
    }

    public function test_l_empreinte_d_email_permet_la_recherche_exacte(): void
    {
        $app = MembershipApplication::factory()->create(['email' => 'Cherche.Moi@Example.invalid']);
        MembershipApplication::factory()->create();

        $this->assertSame(Hash::email('cherche.moi@example.invalid'), $app->email_hash);
        $this->assertSame([$app->id], MembershipApplication::query()->forEmail(' CHERCHE.moi@example.invalid ')->pluck('id')->all());
    }

    public function test_la_reference_publique_est_generee_et_opaque(): void
    {
        $don = Donation::factory()->make(['reference' => null]);
        $don->save();
        $this->assertMatchesRegularExpression('/^DON-\d{4}-\d{6}$/', $don->reference);

        $app = MembershipApplication::factory()->make(['reference' => null]);
        $app->save();
        $this->assertMatchesRegularExpression('/^ADH-\d{4}-\d{6}$/', $app->reference);
        $msg = ContactMessage::factory()->make(['reference' => null]);
        $msg->save();
        $this->assertMatchesRegularExpression('/^MSG-\d{4}-\d{6}$/', $msg->reference);
    }

    public function test_conservation_illimitee_par_defaut_puis_calculee_si_configuree(): void
    {
        $msg = ContactMessage::factory()->create();
        $msg->refreshRetention();
        $this->assertNull($msg->retention_until);

        config(['besyp.retention.messages_archived_months' => 36]);
        $msg->refreshRetention(now()->setDate(2026, 1, 15));
        $this->assertSame('2029-01-15', $msg->retention_until?->toDateString());
    }

    public function test_l_anonymisation_vide_les_champs_et_conserve_le_statut(): void
    {
        $app = MembershipApplication::factory()->create(['phone' => '+22900000000', 'interests' => ['health']]);
        $status = $app->status;
        $app->anonymize();
        $app = $app->fresh();

        $this->assertTrue($app->isAnonymized());
        $this->assertNull($app->phone);
        $this->assertSame('[anonymisé]', $app->first_name);
        $this->assertStringEndsWith('@anonymise.invalid', $app->email);
        $this->assertSame($status, $app->status);
        $this->assertSame(['health'], $app->interests);
        $this->assertSame(Hash::email($app->email), $app->email_hash);
    }

    public function test_le_journal_d_activite_ne_garde_aucune_donnee_personnelle(): void
    {
        $app = MembershipApplication::factory()->create(['email' => 'journal.secret@example.invalid']);
        $app->update(['first_name' => 'Nouveau prénom confidentiel']);
        $app->update(['status' => 'in_review']);

        $logs = json_encode(DB::table('activity_log')->get(), JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('journal.secret', (string) $logs);
        $this->assertStringNotContainsString('confidentiel', (string) $logs);
        $this->assertStringContainsString('in_review', (string) $logs);
    }
}
