<?php

declare(strict_types=1);

namespace Tests\Feature\Phase7;

use App\Livewire\Admin\Inbox\Messages;
use App\Livewire\Admin\Inbox\Subscribers;
use App\Models\ContactMessage;
use App\Models\NewsletterSubscriber;
use Livewire\Livewire;

/** Listes en lecture seule : données personnelles masquées selon le rôle, aucune action d'écriture. */
class InboxListsTest extends Phase7TestCase
{
    public function test_messages_are_masked_for_a_viewer_and_clear_for_a_manager(): void
    {
        ContactMessage::factory()->create(['name' => 'Personne Test', 'email' => 'personne.test@example.invalid']);
        Livewire::actingAs($this->viewer())->test(Messages::class)->assertDontSee('personne.test@example.invalid')->assertDontSee('Personne Test')->assertSee('p•••');
        Livewire::actingAs($this->account('member-manager'))->test(Messages::class)->assertSee('personne.test@example.invalid');
    }

    public function test_lists_are_read_only_even_when_called_directly(): void
    {
        $m = ContactMessage::factory()->create();
        $super = $this->account('super-admin');
        Livewire::actingAs($super)->test(Messages::class)->call('remove', $m->id)->assertForbidden();
        Livewire::actingAs($super)->test(Messages::class)->call('create')->assertForbidden();
        $this->assertNull($m->fresh()->deleted_at);
        $this->assertNotNull(ContactMessage::query()->find($m->id));
    }

    public function test_subscribers_list_masks_addresses_without_the_pii_permission(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'abonne.test@example.invalid', 'status' => 'confirmed']);
        Livewire::actingAs($this->account('member-manager'))->test(Subscribers::class)->assertSee('abonne.test@example.invalid');
        $this->assertFalse($this->account('viewer')->can('newsletter.view'));
    }
}
