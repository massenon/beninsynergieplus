<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Enums\DataRequestStatus;
use App\Livewire\Admin\Legal\Consents;
use App\Livewire\Admin\Legal\DataRequests;
use App\Livewire\Admin\Legal\DataRequestShow;
use App\Livewire\Admin\Legal\Retention;
use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Donation;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM : conservation et purge à échéance simulée, droits des personnes, consentements, journal sans donnée personnelle. */
class PrivacyTest extends Phase8TestCase
{
    public function test_unlimited_retention_purges_nothing(): void
    {
        $a = MembershipApplication::factory()->create(['email' => 'garde.test@example.invalid']);
        $this->assertNull($a->retention_until);
        $this->artisan('besyp:purge-expired')->assertExitCode(0);
        $this->assertFalse($a->fresh()->isAnonymized());
    }

    public function test_expired_records_are_anonymised_and_a_dry_run_changes_nothing(): void
    {
        $due = now()->subDay()->toDateString();
        $future = now()->addMonth()->toDateString();
        $app = MembershipApplication::factory()->create(['email' => 'echue.test@example.invalid', 'retention_until' => $due]);
        $keep = MembershipApplication::factory()->create(['email' => 'future.test@example.invalid', 'retention_until' => $future]);
        $msg = ContactMessage::factory()->create(['retention_until' => $due]);
        $member = Member::factory()->create(['retention_until' => $due]);
        $donation = Donation::factory()->create(['retention_until' => $due, 'amount' => 5000]);
        $pending = NewsletterSubscriber::factory()->create(['status' => 'pending', 'retention_until' => $due]);
        $confirmed = NewsletterSubscriber::factory()->create(['status' => 'confirmed', 'retention_until' => $due]);

        $this->artisan('besyp:purge-expired --dry-run')->expectsOutputToContain('Purge à blanc : 5 fiche(s)')->assertExitCode(0);
        $this->assertFalse($app->fresh()->isAnonymized());
        $this->assertNotNull(NewsletterSubscriber::query()->find($pending->id));

        $this->artisan('besyp:purge-expired')->assertExitCode(0);
        $this->assertTrue($app->fresh()->isAnonymized());
        $this->assertTrue($msg->fresh()->isAnonymized());
        $this->assertTrue($member->fresh()->isAnonymized());
        $this->assertTrue($donation->fresh()->isAnonymized());
        $this->assertSame(5000, $donation->fresh()->amount, 'Le montant reste au registre');
        $this->assertFalse($keep->fresh()->isAnonymized());
        $this->assertNull(NewsletterSubscriber::query()->find($pending->id), 'Un abonné jamais confirmé est supprimé');
        $this->assertNotNull(NewsletterSubscriber::query()->find($confirmed->id), 'Un abonné confirmé n’est jamais purgé par l’échéance des non confirmés');
        $log = Activity::query()->where('log_name', 'purge')->where('event', 'purged')->first();
        $this->assertSame(5, $log->properties['total'] ?? null);
        $this->assertStringNotContainsString('example.invalid', json_encode($log->properties));
        // Idempotent
        $this->artisan('besyp:purge-expired')->expectsOutputToContain('0 fiche(s)')->assertExitCode(0);
    }

    public function test_the_monthly_report_and_the_deadline_notifications_contain_no_personal_data(): void
    {
        $manager = $this->admin();
        DataRequest::factory()->create(['due_at' => now()->addDays(3)->toDateString(), 'requester_email' => 'echeance.test@example.invalid']);
        MembershipApplication::factory()->create(['submitted_at' => now()->subDays(9)]);
        $this->artisan('besyp:notify-deadlines')->assertExitCode(0);
        $this->artisan('besyp:privacy-report')->assertExitCode(0);
        $titles = $manager->notifications()->get()->map(fn ($n) => json_encode($n->data))->implode(' ');
        $this->assertStringContainsString('Droits des personnes', $titles);
        $this->assertStringContainsString('Rapport mensuel', $titles);
        $this->assertStringNotContainsString('example.invalid', $titles);
        // Une seule notification d'échéance par jour
        $before = $manager->notifications()->count();
        $this->artisan('besyp:notify-deadlines')->assertExitCode(0);
        $this->assertSame($before, $manager->notifications()->count());
    }

    public function test_a_rights_request_is_created_handled_and_closed_with_a_trace(): void
    {
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(DataRequestShow::class)->set('email', 'demande.test@example.invalid')->set('type', 'access')->set('received', now()->subDays(2)->toDateString())->call('create')->assertHasNoErrors();
        $r = DataRequest::query()->first();
        $this->assertSame(now()->subDays(2)->addMonth()->toDateString(), $r->due_at->toDateString());
        $c = Livewire::actingAs($admin)->test(DataRequestShow::class, ['dataRequest' => $r]);
        $c->call('start');
        $this->assertSame(DataRequestStatus::InProgress, $r->fresh()->status);
        $c->set('outcome', '')->call('close')->assertHasErrors('outcome');
        $c->set('outcome', 'Copie des données transmise à la personne')->call('close')->assertHasNoErrors();
        $fresh = $r->fresh();
        $this->assertSame(DataRequestStatus::Closed, $fresh->status);
        $this->assertNotNull($fresh->closed_at);
        $this->assertSame($admin->id, $fresh->handled_by);
        $log = Activity::query()->where('subject_type', $r->getMorphClass())->get()->map(fn ($l) => json_encode($l->properties))->implode(' ');
        $this->assertStringNotContainsString('demande.test@example.invalid', $log);
    }

    public function test_rights_screens_are_for_privacy_roles_only(): void
    {
        foreach (['conformite/droits', 'conformite/droits/nouvelle', 'conformite/consentements', 'conformite/conservation'] as $path) {
            $this->actingAs($this->manager())->get('/administration/'.$path)->assertForbidden();
            $this->actingAs($this->viewer())->get('/administration/'.$path)->assertForbidden();
            $this->actingAs($this->account('editor'))->get('/administration/'.$path)->assertForbidden();
            $this->actingAs($this->admin())->get('/administration/'.$path)->assertOk();
        }
        $r = DataRequest::factory()->create();
        Livewire::actingAs($this->manager())->test(DataRequestShow::class, ['dataRequest' => $r])->assertForbidden();
    }

    public function test_an_erasure_request_erases_the_person_and_closes_with_the_result(): void
    {
        $email = 'oubli.test@example.invalid';
        $a = MembershipApplication::factory()->create(['email' => $email]);
        $r = DataRequest::factory()->create(['type' => 'erasure', 'requester_email' => $email]);
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(DataRequestShow::class, ['dataRequest' => $r])->call('erasePerson')->assertDispatched('confirm-password-required');
        $this->assertFalse($a->fresh()->isAnonymized());
        $this->confirmed();
        Livewire::actingAs($admin)->test(DataRequestShow::class, ['dataRequest' => $r])->call('erasePerson');
        $this->assertTrue($a->fresh()->isAnonymized());
        $this->assertSame(DataRequestStatus::Closed, $r->fresh()->status);
        $this->assertTrue($r->fresh()->isAnonymized(), 'L’adresse du demandeur est elle aussi remplacée');
    }

    public function test_the_requests_list_flags_late_requests_and_exports_without_the_address(): void
    {
        DataRequest::factory()->create(['due_at' => now()->subDays(2)->toDateString(), 'requester_email' => 'retard.test@example.invalid']);
        $c = Livewire::actingAs($this->admin())->test(DataRequests::class);
        $c->assertSee('en retard')->assertDontSee('retard.test@example.invalid');
        $this->assertNotContains('E-mail', DataRequests::exportHeaders());
    }

    public function test_consents_are_aggregated_and_the_lookup_is_logged_without_the_address(): void
    {
        $a = MembershipApplication::factory()->create(['email' => 'cherche.test@example.invalid']);
        Consent::factory()->create(['consentable_type' => $a->getMorphClass(), 'consentable_id' => $a->id, 'purpose' => 'processing']);
        $c = Livewire::actingAs($this->admin())->test(Consents::class)->assertSee('Traitement des données')->assertDontSee('cherche.test@example.invalid');
        $c->set('email', 'cherche.test@example.invalid')->call('search')->assertSee('Demande d’adhésion')->assertDontSee('cherche.test@example.invalid');
        $log = Activity::query()->where('event', 'consent_lookup')->first();
        $this->assertSame(1, $log->properties['resultats']);
        $this->assertStringNotContainsString('cherche.test', json_encode($log->properties));
    }

    public function test_retention_screen_shows_durations_and_runs_a_dry_run_only(): void
    {
        MembershipApplication::factory()->create(['retention_until' => now()->subDay()->toDateString()]);
        $c = Livewire::actingAs($this->admin())->test(Retention::class)->assertSee('Illimitée');
        $c->call('dryRun');
        $this->assertSame(1, $c->get('dry')['membership_applications']);
        $this->assertFalse(MembershipApplication::query()->first()->isAnonymized());
        Livewire::actingAs($this->admin())->test(Retention::class)->assertSee('Demandes d’adhésion');
    }
}
