<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Enums\ApplicationStatus;
use App\Livewire\Admin\Members\Applications;
use App\Livewire\Admin\Members\ApplicationShow;
use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\InternalNote;
use App\Models\Member;
use App\Models\MembershipApplication;
use App\Models\OutboundEmail;
use App\Models\Setting;
use App\Services\Members\ApplicationWorkflow;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM : machine à états des adhésions, fiche en onglets, notes, réponses, effacement, actions groupées, journal sans donnée personnelle. */
class ApplicationsTest extends Phase8TestCase
{
    public function test_state_machine_allows_only_the_documented_transitions(): void
    {
        $normal = [
            'new' => ['in_review', 'accepted', 'rejected', 'archived'], 'in_review' => ['accepted', 'rejected', 'archived'],
            'accepted' => ['archived'], 'rejected' => ['archived'], 'archived' => [],
        ];
        foreach (ApplicationStatus::cases() as $from) {
            foreach (ApplicationStatus::cases() as $to) {
                $this->assertSame(in_array($to->value, $normal[$from->value], true), $from->canMoveTo($to), "{$from->value} vers {$to->value}");
            }
        }
        // Avec la permission de dérogation : rouvrir une décision (jamais une demande encore ouverte)
        $this->assertTrue(ApplicationStatus::Accepted->canMoveTo(ApplicationStatus::InReview, true));
        $this->assertTrue(ApplicationStatus::Archived->canMoveTo(ApplicationStatus::InReview, true));
        $this->assertFalse(ApplicationStatus::New->canMoveTo(ApplicationStatus::New, true));
    }

    public function test_workflow_refuses_an_invalid_transition_and_a_reject_without_reason(): void
    {
        $user = $this->manager();
        $workflow = app(ApplicationWorkflow::class);
        $archived = MembershipApplication::factory()->create(['status' => ApplicationStatus::Archived]);
        try {
            $workflow->accept($archived, $user);
            $this->fail('Une demande archivée ne peut pas être acceptée.');
        } catch (ValidationException) {
            $this->assertSame(ApplicationStatus::Archived, $archived->fresh()->status);
        }
        $new = MembershipApplication::factory()->create();
        $this->expectException(ValidationException::class);
        $workflow->reject($new, $user, '  ');
    }

    public function test_accepting_creates_one_member_and_rejecting_keeps_the_reason(): void
    {
        $manager = $this->manager();
        $a = MembershipApplication::factory()->create(['first_name' => 'Test', 'last_name' => 'Personne']);
        Livewire::actingAs($manager)->test(ApplicationShow::class, ['application' => $a])->call('takeCharge')->call('accept');
        $this->assertSame(ApplicationStatus::Accepted, $a->fresh()->status);
        $this->assertSame(1, Member::query()->where('application_id', $a->id)->count());
        $this->assertSame('BESYP-00001', Member::query()->where('application_id', $a->id)->value('member_number'));

        $b = MembershipApplication::factory()->create();
        Livewire::actingAs($manager)->test(ApplicationShow::class, ['application' => $b])->set('reason', '')->call('reject')->assertHasErrors('reason');
        $this->assertSame(ApplicationStatus::New, $b->fresh()->status);
        Livewire::actingAs($manager)->test(ApplicationShow::class, ['application' => $b])->set('reason', 'Hors du périmètre de l’association')->call('reject');
        $this->assertSame(ApplicationStatus::Rejected, $b->fresh()->status);
        $this->assertSame('Hors du périmètre de l’association', $b->fresh()->decision_reason);
        $this->assertSame(0, Member::query()->where('application_id', $b->id)->count());
    }

    public function test_only_roles_with_the_permission_can_decide_or_reopen(): void
    {
        $a = MembershipApplication::factory()->create();
        Livewire::actingAs($this->viewer())->test(ApplicationShow::class, ['application' => $a])->call('accept')->assertForbidden();
        Livewire::actingAs($this->viewer())->test(ApplicationShow::class, ['application' => $a])->call('addNote')->assertForbidden();
        $this->assertSame(ApplicationStatus::New, $a->fresh()->status);
        $this->actingAs($this->account('editor'))->get('/administration/adhesions/'.$a->id)->assertForbidden();

        // Rouvrir une décision : administrateur seulement (applications.override), pas le gestionnaire
        $decided = MembershipApplication::factory()->create(['status' => ApplicationStatus::Rejected]);
        Livewire::actingAs($this->manager())->test(ApplicationShow::class, ['application' => $decided])->call('reopen')->assertForbidden();
        Livewire::actingAs($this->admin())->test(ApplicationShow::class, ['application' => $decided])->call('reopen');
        $this->assertSame(ApplicationStatus::InReview, $decided->fresh()->status);
    }

    public function test_contact_details_are_hidden_until_revealed_and_the_reveal_is_logged(): void
    {
        $a = MembershipApplication::factory()->create(['first_name' => 'Prenom', 'last_name' => 'Nomtest', 'email' => 'cachee.test@example.invalid', 'motivations' => 'Texte libre confidentiel']);
        $component = Livewire::actingAs($this->manager())->test(ApplicationShow::class, ['application' => $a]);
        $component->assertDontSee('cachee.test@example.invalid')->assertDontSee('Texte libre confidentiel')->assertDontSee('Nomtest');
        $component->call('reveal')->assertSee('cachee.test@example.invalid')->assertSee('Texte libre confidentiel');
        $this->assertTrue(Activity::query()->where('log_name', 'personal-data')->where('event', 'revealed')->where('subject_id', $a->id)->exists());
        // Un lecteur ne peut jamais dévoiler
        Livewire::actingAs($this->viewer())->test(ApplicationShow::class, ['application' => $a])->call('reveal')->assertForbidden();
    }

    public function test_notes_and_replies_are_recorded_without_leaking_into_the_journal(): void
    {
        Mail::fake();
        $a = MembershipApplication::factory()->create(['email' => 'repond.test@example.invalid']);
        $component = Livewire::actingAs($this->manager())->test(ApplicationShow::class, ['application' => $a]);
        $component->set('note', 'Note privée très confidentielle')->call('addNote');
        $this->assertSame(1, InternalNote::query()->count());
        $this->assertStringNotContainsString('confidentielle', (string) \DB::table('internal_notes')->value('body'), 'La note est chiffrée en base');

        $component->set('replySubject', 'Bienvenue')->set('replyBody', 'Bonjour, merci pour votre demande.')->call('sendReply')->assertHasNoErrors();
        Mail::assertSentCount(1);
        $mail = OutboundEmail::query()->first();
        $this->assertSame('sent', $mail->status);
        $this->assertSame('Bonjour, merci pour votre demande.', $mail->body);

        Setting::put('privacy.minimize_outbound', true);
        $component->set('replySubject', 'Suite')->set('replyBody', 'Deuxième message envoyé.')->call('sendReply');
        $this->assertNull(OutboundEmail::query()->latest('id')->first()->body, 'Corps non conservé avec l’option de minimisation');

        $journal = Activity::query()->get()->map(fn ($l) => $l->description.json_encode($l->properties))->implode(' ');
        foreach (['repond.test@example.invalid', 'confidentielle', 'Bonjour, merci'] as $secret) {
            $this->assertStringNotContainsString($secret, $journal, 'LOG-AC-01 : aucune donnée personnelle dans le journal');
        }
    }

    public function test_a_reply_to_an_anonymised_address_is_refused(): void
    {
        Mail::fake();
        $a = MembershipApplication::factory()->create(['email' => 'anonymise-abc@anonymise.invalid']);
        Livewire::actingAs($this->manager())->test(ApplicationShow::class, ['application' => $a])->set('replySubject', 'Objet')->set('replyBody', 'Un message assez long.')->call('sendReply');
        Mail::assertNothingSent();
    }

    public function test_erasing_a_person_needs_the_password_then_anonymises_every_record(): void
    {
        $email = 'efface.test@example.invalid';
        $a = MembershipApplication::factory()->create(['email' => $email, 'first_name' => 'Efface', 'last_name' => 'Moi']);
        $member = Member::factory()->create(['email' => $email, 'application_id' => $a->id]);
        $msg = ContactMessage::factory()->create(['email' => $email, 'message' => 'Un message à effacer']);
        $note = new InternalNote;
        $note->notable()->associate($a);
        $note->forceFill(['body' => 'note', 'created_at' => now()])->save();
        Consent::factory()->create(['consentable_type' => $a->getMorphClass(), 'consentable_id' => $a->id, 'ip_hash' => 'abc']);

        $manager = $this->manager();
        Livewire::actingAs($manager)->test(ApplicationShow::class, ['application' => $a])->call('erase')->assertForbidden();
        $admin = $this->admin();
        // Sans mot de passe récent : demande de confirmation, rien n'est effacé
        Livewire::actingAs($admin)->test(ApplicationShow::class, ['application' => $a])->call('erase')->assertDispatched('confirm-password-required');
        $this->assertFalse($a->fresh()->isAnonymized());

        $this->confirmed();
        Livewire::actingAs($admin)->test(ApplicationShow::class, ['application' => $a])->call('erase');
        $this->assertTrue($a->fresh()->isAnonymized());
        $this->assertTrue($member->fresh()->isAnonymized());
        $this->assertTrue($msg->fresh()->isAnonymized());
        $this->assertSame(0, InternalNote::query()->count());
        $this->assertNull(Consent::query()->first()->ip_hash);
        $log = Activity::query()->where('log_name', 'privacy')->where('event', 'erased')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString($email, json_encode($log->properties).$log->description);
    }

    public function test_the_list_filters_aged_requests_searches_by_exact_email_and_never_leaks_other_ids(): void
    {
        $old = MembershipApplication::factory()->create(['submitted_at' => now()->subDays(9), 'email' => 'ancienne.test@example.invalid']);
        $fresh = MembershipApplication::factory()->create();
        $manager = $this->manager();
        $c = Livewire::actingAs($manager)->test(Applications::class)->set('filters.aged', '1');
        $c->assertSee($old->reference)->assertDontSee($fresh->reference);
        Livewire::actingAs($manager)->test(Applications::class)->set('search', 'ancienne.test@example.invalid')->assertSee($old->reference)->assertDontSee($fresh->reference);
        Livewire::actingAs($manager)->test(Applications::class)->set('search', 'ancienne.test')->assertDontSee($old->reference);

        // Action groupée : un identifiant hors de la requête filtrée est ignoré (IDOR)
        Livewire::actingAs($manager)->test(Applications::class)->set('filters.aged', '1')->set('selected', [$old->id, $fresh->id])->call('bulk', 'assign');
        $this->assertSame($manager->id, $old->fresh()->assigned_to);
        $this->assertNull($fresh->fresh()->assigned_to);
        Livewire::actingAs($this->viewer())->test(Applications::class)->set('selected', [$fresh->id])->call('bulk', 'assign')->assertForbidden();
    }

    public function test_bulk_archive_only_moves_what_the_state_machine_allows(): void
    {
        $a = MembershipApplication::factory()->create();
        $already = MembershipApplication::factory()->create(['status' => ApplicationStatus::Archived]);
        Livewire::actingAs($this->manager())->test(Applications::class)->set('selected', [$a->id, $already->id])->call('bulk', 'archive');
        $this->assertSame(ApplicationStatus::Archived, $a->fresh()->status);
    }
}
