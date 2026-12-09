<?php

declare(strict_types=1);

namespace Tests\Feature\Phase8;

use App\Actions\Forms\SubscribeToNewsletter;
use App\Livewire\Admin\Members\Applications;
use App\Livewire\Admin\Newsletter\Index as NewsletterIndex;
use App\Livewire\Admin\Newsletter\Settings as NewsletterSettings;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Forms\NewsletterConfirmNotification;
use App\Services\Admin\ExportTokens;
use App\Support\Csv;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Plan 8.9 et 8.4 : exports CSV sécurisés (mot de passe, lien signé à usage unique, formules neutralisées, journal) et lettre d'information. */
class ExportsAndNewsletterTest extends Phase8TestCase
{
    private function download(User $user, string $kind = 'applications'): TestResponse
    {
        $url = app(ExportTokens::class)->issue($user, $kind, ['filters' => [], 'search' => '']);

        return $this->actingAs($user)->get($url);
    }

    public function test_the_export_asks_for_the_password_and_then_redirects_to_a_signed_link(): void
    {
        MembershipApplication::factory()->create();
        $manager = $this->manager();
        Livewire::actingAs($manager)->test(Applications::class)->call('exportCsv')->assertDispatched('confirm-password-required');
        $this->confirmed();
        $c = Livewire::actingAs($manager)->test(Applications::class)->call('exportCsv');
        $c->assertRedirectContains('/administration/exports/');
        $this->assertStringContainsString('signature=', (string) $c->effects['redirect']);
        // Sans la permission d'export : refusé, même mot de passe confirmé
        Livewire::actingAs($this->viewer())->test(Applications::class)->call('exportCsv')->assertForbidden();
    }

    public function test_the_signed_link_works_once_and_only_for_its_owner(): void
    {
        MembershipApplication::factory()->create(['first_name' => 'Export', 'last_name' => 'Test']);
        $manager = $this->manager();
        $url = app(ExportTokens::class)->issue($manager, 'applications', ['filters' => [], 'search' => '']);
        $this->actingAs($this->admin())->get($url)->assertStatus(410);   // un autre utilisateur n'obtient rien (et brûle le jeton)
        $this->actingAs($manager)->get($url)->assertStatus(410);          // jeton déjà consommé

        $url = app(ExportTokens::class)->issue($manager, 'applications', ['filters' => [], 'search' => '']);
        $response = $this->actingAs($manager)->get($url)->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->actingAs($manager)->get($url)->assertStatus(410);         // usage unique
    }

    public function test_a_tampered_or_expired_link_is_refused(): void
    {
        $manager = $this->manager();
        $url = app(ExportTokens::class)->issue($manager, 'applications', []);
        $this->actingAs($manager)->get($url.'x')->assertForbidden();
        $this->travel(11)->minutes();
        $this->actingAs($manager)->get($url)->assertForbidden();
    }

    public function test_the_unsigned_route_is_refused(): void
    {
        $this->actingAs($this->manager())->get('/administration/exports/'.str_repeat('a', 40))->assertForbidden();
    }

    public function test_formulas_are_neutralised_and_personal_data_stays_masked_for_a_role_without_the_permission(): void
    {
        $this->assertSame("'=cmd|' /C calc'!A0", Csv::cell("=cmd|' /C calc'!A0"));
        $this->assertSame("'@SUM(1)", Csv::cell('@SUM(1)'));
        $this->assertSame("'-1+1", Csv::cell('-1+1'));
        $this->assertSame('normal', Csv::cell('normal'));
        MembershipApplication::factory()->create(['first_name' => '=HYPERLINK("http://x")', 'last_name' => 'Piege', 'email' => 'formule.test@example.invalid']);
        $body = $this->download($this->manager())->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $body);
        $this->assertStringContainsString('formule.test@example.invalid', $body);
    }

    public function test_the_export_is_logged_without_personal_data(): void
    {
        MembershipApplication::factory()->count(3)->create(['email' => 'trace.test@example.invalid']);
        $manager = $this->manager();
        $this->download($manager)->streamedContent();
        $log = Activity::query()->where('log_name', 'export')->first();
        $this->assertSame(3, $log->properties['lignes']);
        $this->assertSame($manager->id, $log->causer_id);
        $this->assertStringNotContainsString('trace.test@example.invalid', json_encode($log->properties));
    }

    public function test_the_newsletter_export_never_contains_unconfirmed_subscribers(): void
    {
        NewsletterSubscriber::factory()->create(['email' => 'confirme.test@example.invalid', 'status' => 'confirmed', 'confirmed_at' => now()]);
        NewsletterSubscriber::factory()->create(['email' => 'attente.test@example.invalid', 'status' => 'pending']);
        NewsletterSubscriber::factory()->create(['email' => 'parti.test@example.invalid', 'status' => 'unsubscribed']);
        $body = $this->download($this->manager(), 'subscribers')->streamedContent();
        $this->assertStringContainsString('confirme.test@example.invalid', $body);
        $this->assertStringNotContainsString('attente.test@example.invalid', $body);
        $this->assertStringNotContainsString('parti.test@example.invalid', $body);
    }

    public function test_subscribers_can_be_unsubscribed_resent_and_removed_by_the_manager_only(): void
    {
        Notification::fake();
        $pending = NewsletterSubscriber::factory()->create(['email' => 'renvoi.test@example.invalid', 'status' => 'pending']);
        $confirmed = NewsletterSubscriber::factory()->create(['status' => 'confirmed', 'confirmed_at' => now()]);
        $manager = $this->manager();
        $c = Livewire::actingAs($manager)->test(NewsletterIndex::class);
        $c->call('rowAction', 'resend', $pending->id);
        Notification::assertSentOnDemand(NewsletterConfirmNotification::class);
        $c->call('rowAction', 'unsubscribe', $confirmed->id);
        $this->assertSame('unsubscribed', $confirmed->fresh()->status->value);
        $c->call('rowAction', 'remove', $pending->id);
        $this->assertNull(NewsletterSubscriber::query()->find($pending->id));
        Livewire::actingAs($manager)->test(NewsletterIndex::class)->call('rowAction', 'resend', $confirmed->id)->assertForbidden();   // un abonné non en attente n'a rien à renvoyer
        Livewire::actingAs($this->account('editor'))->test(NewsletterIndex::class)->assertForbidden();
    }

    public function test_newsletter_settings_are_saved_validated_and_applied(): void
    {
        $manager = $this->manager();
        Livewire::actingAs($manager)->test(NewsletterSettings::class)->set('values.newsletter__expiry_hours', '500')->call('save')->assertHasErrors('values.newsletter__expiry_hours');
        Livewire::actingAs($manager)->test(NewsletterSettings::class)->set('values.newsletter__expiry_hours', '24')->set('values.newsletter__sender_name', 'BESYP Info')->call('save')->assertHasNoErrors();
        $this->assertSame(24, SubscribeToNewsletter::hours());
        $this->assertSame('BESYP Info', Setting::get('newsletter.sender_name'));
        Livewire::actingAs($this->viewer())->test(NewsletterSettings::class)->assertForbidden();
    }
}
