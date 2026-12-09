<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Enums\ConsentPurpose;
use App\Enums\NewsletterStatus;
use App\Models\Consent;
use App\Models\NewsletterSubscriber;
use App\Notifications\Forms\NewsletterConfirmNotification;
use App\Support\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/** TP-FORM-04 : lettre d'information en double opt-in, désinscription, aucune énumération. */
class NewsletterTest extends FormsTestCase
{
    private function subscribe(string $email = 'lea@example.invalid'): TestResponse
    {
        return $this->submit('/newsletter', 'newsletter', ['email' => $email]);
    }

    /** @return array{0: string, 1: string} liens de confirmation et de désinscription envoyés */
    private function sentLinks(): array
    {
        $links = [];
        Notification::assertSentOnDemand(NewsletterConfirmNotification::class, function (NewsletterConfirmNotification $n) use (&$links) {
            $links = [$n->confirmUrl, $n->unsubscribeUrl];

            return true;
        });

        return $links;
    }

    public function test_subscription_is_pending_until_confirmed_and_response_is_neutral(): void
    {
        $r = $this->subscribe();
        $r->assertRedirect(route('newsletter.thanks'));
        $s = NewsletterSubscriber::query()->first();
        $this->assertSame(NewsletterStatus::Pending, $s->status);
        $this->assertStringNotContainsString('example.invalid', (string) \DB::table('newsletter_subscribers')->value('email'));
        $this->assertSame(0, Consent::query()->count(), 'aucun consentement avant confirmation');
        $this->get(route('newsletter.thanks'))->assertSee('Si cette adresse est valide, vous recevrez un e-mail de confirmation');

        [$confirm] = $this->sentLinks();
        $this->assertStringContainsString('signature=', $confirm);
        $this->get($confirm)->assertOk()->assertSee('Inscription confirmée');
        $s->refresh();
        $this->assertSame(NewsletterStatus::Confirmed, $s->status);
        $this->assertNull($s->token_hash);
        $this->assertSame(ConsentPurpose::Newsletter, Consent::query()->first()->purpose);
    }

    public function test_confirmation_link_is_single_use_signed_and_expires(): void
    {
        $this->subscribe();
        [$confirm] = $this->sentLinks();
        $this->get($confirm)->assertSee('Inscription confirmée');
        $this->get($confirm)->assertSee('Lien invalide ou expiré');
        $this->get(preg_replace('/signature=[^&]+/', 'signature=forgee', $confirm))->assertStatus(403);

        Notification::fake();
        $this->subscribe('paul@example.invalid');
        [$link] = $this->sentLinks();
        $this->travel(49)->hours();
        $this->get($link)->assertStatus(403);
    }

    public function test_response_is_identical_for_existing_confirmed_and_new_addresses_and_no_mail_for_confirmed(): void
    {
        $this->subscribe();
        [$confirm] = $this->sentLinks();
        $this->get($confirm);
        Notification::fake();
        $again = $this->subscribe();
        $again->assertRedirect(route('newsletter.thanks'));
        Notification::assertNothingSent();
        $this->assertSame(1, NewsletterSubscriber::query()->forEmail('lea@example.invalid')->count());
    }

    public function test_unsubscribe_and_resubscribe_requires_new_confirmation(): void
    {
        $this->subscribe();
        [$confirm, $unsub] = $this->sentLinks();
        $this->get($confirm);
        $this->get($unsub)->assertOk()->assertSee('Oui, me désinscrire');
        $this->post($unsub)->assertOk()->assertSee('désinscrit');
        $s = NewsletterSubscriber::query()->first();
        $this->assertSame(NewsletterStatus::Unsubscribed, $s->status);
        $this->assertNotNull(Consent::query()->first()->withdrawn_at);
        $this->post($unsub)->assertOk();

        Notification::fake();
        $this->subscribe();
        $this->assertSame(NewsletterStatus::Pending, $s->fresh()->status);
        Notification::assertSentOnDemand(NewsletterConfirmNotification::class);
    }

    public function test_invalid_email_reshows_the_form_with_french_error(): void
    {
        $this->subscribe('pas-un-mail')->assertStatus(422)->assertSee('Saisissez une adresse e-mail valide');
        $this->assertSame(0, NewsletterSubscriber::query()->count());
    }

    public function test_per_address_daily_cap_sends_no_more_mail_without_revealing_it(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $this->subscribe();
        }
        Notification::fake();
        $this->subscribe()->assertRedirect(route('newsletter.thanks'));
        Notification::assertNothingSent();
        $this->assertSame(Hash::email('lea@example.invalid'), NewsletterSubscriber::query()->value('email_hash'));
    }

    public function test_footer_form_is_a_real_form_on_every_public_page(): void
    {
        foreach (['/', '/qui-sommes-nous', '/contact'] as $uri) {
            $this->get($uri)->assertSee('action="'.route('newsletter.store').'"', false)->assertSee('placeholder="Adresse e-mail..."', false);
        }
    }
}
