<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Enums\ContactStatus;
use App\Enums\MemberStatus;
use App\Livewire\Admin\Inbox\Messages;
use App\Livewire\Admin\Inbox\MessageShow;
use App\Livewire\Admin\Members\Index as MembersIndex;
use App\Livewire\Admin\Members\MemberCreate;
use App\Livewire\Admin\Members\MemberShow;
use App\Models\ContactMessage;
use App\Models\DataRequest;
use App\Models\Member;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** TP-ADM : membres (création, fin d'adhésion, effacement) et boîte de réception des messages (lu, réponse, indésirable, archivage, droits). */
class MembersAndMessagesTest extends Phase8TestCase
{
    public function test_a_member_can_be_created_by_hand_and_numbers_are_sequential(): void
    {
        $manager = $this->manager();
        $make = fn () => Livewire::actingAs($manager)->test(MemberCreate::class)->set('first_name', 'Test')->set('last_name', 'Membre')->set('email', 'membre.test@example.invalid')->call('save')->assertHasNoErrors();
        $make();
        $make();
        $this->assertSame(['BESYP-00001', 'BESYP-00002'], Member::query()->orderBy('id')->pluck('member_number')->all());
        Livewire::actingAs($manager)->test(MemberCreate::class)->set('email', 'pas-un-email')->call('save')->assertHasErrors(['first_name', 'last_name', 'email']);
        $this->actingAs($this->viewer())->get('/administration/membres/nouveau')->assertForbidden();
        $this->actingAs($this->account('editor'))->get('/administration/membres')->assertForbidden();
    }

    public function test_ending_a_membership_fixes_the_end_date_and_recomputes_the_retention_deadline(): void
    {
        config(['besyp.retention.members_months' => 36]);
        $member = Member::factory()->create();
        $component = Livewire::actingAs($this->manager())->test(MemberShow::class, ['member' => $member]);
        $component->set('endDate', '2026-06-01')->set('endReason', 'Départ volontaire')->call('endMembership')->assertHasNoErrors();
        $fresh = $member->fresh();
        $this->assertSame(MemberStatus::Ended, $fresh->status);
        $this->assertSame('2026-06-01', $fresh->left_at->toDateString());
        $this->assertSame('2029-06-01', $fresh->retention_until->toDateString(), 'Fin + 3 ans');
        $component->call('reactivate');
        $this->assertNull($member->fresh()->retention_until);
        $component->set('endDate', now()->addDay()->toDateString())->call('endMembership')->assertHasErrors('endDate');
    }

    public function test_identity_edit_requires_the_reveal_and_the_permission(): void
    {
        $member = Member::factory()->create(['email' => 'avant.test@example.invalid']);
        Livewire::actingAs($this->manager())->test(MemberShow::class, ['member' => $member])->call('saveIdentity')->assertForbidden();
        $c = Livewire::actingAs($this->manager())->test(MemberShow::class, ['member' => $member]);
        $c->call('edit')->set('identity.first_name', 'Nouveau')->set('identity.last_name', 'Nom')->set('identity.email', 'apres.test@example.invalid')->call('saveIdentity')->assertHasNoErrors();
        $this->assertSame('apres.test@example.invalid', $member->fresh()->email);
        Livewire::actingAs($this->viewer())->test(MemberShow::class, ['member' => $member])->call('edit')->assertForbidden();
        $logs = Activity::query()->get()->map(fn ($l) => json_encode($l->properties))->implode(' ');
        $this->assertStringNotContainsString('apres.test@example.invalid', $logs);
    }

    public function test_members_list_masks_names_for_a_viewer_and_exports_nothing_for_them(): void
    {
        Member::factory()->create(['first_name' => 'Visible', 'last_name' => 'Dupont']);
        Livewire::actingAs($this->viewer())->test(MembersIndex::class)->assertDontSee('Dupont')->assertDontSee('Visible Dupont')->call('exportCsv')->assertForbidden();
        Livewire::actingAs($this->manager())->test(MembersIndex::class)->assertSee('Visible Dupont');
    }

    public function test_opening_a_new_message_marks_it_read_and_logs_the_reading(): void
    {
        $m = ContactMessage::factory()->create();
        Livewire::actingAs($this->manager())->test(MessageShow::class, ['message' => $m]);
        $this->assertSame(ContactStatus::Read, $m->fresh()->status);
        $this->assertTrue(Activity::query()->where('log_name', 'personal-data')->where('event', 'viewed')->where('subject_id', $m->id)->exists());
        // Un lecteur consulte sans modifier le statut
        $other = ContactMessage::factory()->create();
        Livewire::actingAs($this->viewer())->test(MessageShow::class, ['message' => $other]);
        $this->assertSame(ContactStatus::New, $other->fresh()->status);
    }

    public function test_replying_marks_the_message_replied(): void
    {
        Mail::fake();
        $m = ContactMessage::factory()->create(['email' => 'ecrit.test@example.invalid']);
        Livewire::actingAs($this->manager())->test(MessageShow::class, ['message' => $m])->set('replyTemplate', 'message_thanks')->call('applyTemplate')->call('sendReply')->assertHasNoErrors();
        Mail::assertSentCount(1);
        $fresh = $m->fresh();
        $this->assertSame(ContactStatus::Replied, $fresh->status);
        $this->assertNotNull($fresh->replied_at);
    }

    public function test_spam_archive_and_reopen_update_the_status_and_the_retention_deadline(): void
    {
        config(['besyp.retention.messages_archived_months' => 24]);
        $m = ContactMessage::factory()->create();
        $c = Livewire::actingAs($this->manager())->test(MessageShow::class, ['message' => $m]);
        $c->call('archive');
        $this->assertSame(ContactStatus::Archived, $m->fresh()->status);
        $this->assertSame(now()->addMonths(24)->toDateString(), $m->fresh()->retention_until->toDateString());
        $c->call('reopen');
        $this->assertNull($m->fresh()->retention_until);
        $c->call('markSpam');
        $this->assertSame(ContactStatus::Spam, $m->fresh()->status);
        Livewire::actingAs($this->viewer())->test(MessageShow::class, ['message' => $m])->call('archive')->assertForbidden();
    }

    public function test_a_rights_request_can_be_created_from_a_message_with_a_one_month_deadline(): void
    {
        $m = ContactMessage::factory()->create(['email' => 'droits.test@example.invalid']);
        Livewire::actingAs($this->manager())->test(MessageShow::class, ['message' => $m])->set('requestType', 'erasure')->call('createRequest')->assertForbidden();
        Livewire::actingAs($this->admin())->test(MessageShow::class, ['message' => $m])->set('requestType', 'erasure')->call('createRequest');
        $r = DataRequest::query()->first();
        $this->assertSame('erasure', $r->type->value);
        $this->assertSame($m->id, $r->contact_message_id);
        $this->assertSame(now()->addMonth()->toDateString(), $r->due_at->toDateString());
    }

    public function test_messages_list_filters_bulk_actions_and_masks(): void
    {
        $old = ContactMessage::factory()->create(['created_at' => now()->subDays(8), 'name' => 'Ancien Expediteur', 'email' => 'vieux.test@example.invalid']);
        $new = ContactMessage::factory()->create(['name' => 'Recent Expediteur']);
        Livewire::actingAs($this->viewer())->test(Messages::class)->assertDontSee('Ancien Expediteur')->assertDontSee('vieux.test@example.invalid');
        $c = Livewire::actingAs($this->manager())->test(Messages::class)->set('filters.aged', '1');
        $c->assertSee('Ancien Expediteur')->assertDontSee('Recent Expediteur');
        Livewire::actingAs($this->manager())->test(Messages::class)->set('selected', [$old->id, $new->id])->call('bulk', 'spam');
        $this->assertSame(ContactStatus::Spam, $old->fresh()->status);
        Livewire::actingAs($this->viewer())->test(Messages::class)->set('selected', [$new->id])->call('bulk', 'read')->assertForbidden();
        $this->assertSame(ContactStatus::Spam, $new->fresh()->status);
    }
}
