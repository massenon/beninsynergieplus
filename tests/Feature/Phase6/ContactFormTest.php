<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Models\Consent;
use App\Models\ContactMessage;
use App\Models\LegalDocument;
use App\Models\Setting;
use App\Notifications\Forms\AdminInboxNotification;
use App\Notifications\Forms\ContactReceivedNotification;
use App\Services\Forms\FormToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

/** TP-FORM-01/03/05/09/11/12/14/15 : formulaire de contact. */
class ContactFormTest extends FormsTestCase
{
    public function test_valid_message_creates_encrypted_record_consent_and_notifications(): void
    {
        $admin = $this->account('admin');
        $r = $this->submit('/contact', 'contact', $this->contactData());
        $r->assertRedirect();
        $this->assertSame(1, ContactMessage::query()->count());
        $m = ContactMessage::query()->first();
        $this->assertMatchesRegularExpression('/^MSG-\d{4}-\d{6}$/', $m->reference);

        // Chiffré en base brute : ni le nom, ni l'e-mail, ni le message ne sont lisibles
        $raw = (array) DB::table('contact_messages')->first();
        foreach (['name', 'email', 'phone', 'message'] as $col) {
            $this->assertStringNotContainsString('Awa', (string) $raw[$col]);
            $this->assertStringNotContainsString('example.invalid', (string) $raw[$col]);
        }
        // Consentement lié à la version de politique de confidentialité en vigueur
        $consent = Consent::query()->first();
        $this->assertSame($m->getKey(), $consent->consentable_id);
        $this->assertSame(LegalDocument::query()->where('key', 'privacy')->value('published_version_id'), $consent->legal_document_version_id);
        $this->assertSame(32, strlen((string) $consent->ip_hash));

        // Notification interne SANS contenu ; accusé au visiteur
        Notification::assertSentTo($admin, AdminInboxNotification::class, fn ($n) => ! str_contains($n->body, 'Awa') && str_contains($n->body, $m->reference));
        Notification::assertSentOnDemand(ContactReceivedNotification::class);
        // Page de résultat signée avec la référence
        $this->get($r->headers->get('Location'))->assertOk()->assertSee($m->reference);
    }

    public function test_validation_errors_are_french_linked_and_input_is_kept(): void
    {
        $r = $this->submit('/contact', 'contact', $this->contactData(['email' => 'pas-un-mail', 'message' => 'court', 'consent' => '', 'name' => 'Awa <b>X</b>']));
        $r->assertStatus(422)->assertSee('role="alert"', false)->assertSee('Saisissez une adresse e-mail valide')->assertSee('Vous devez cocher cette case');
        $r->assertSee('aria-invalid="true"', false)->assertSee('aria-describedby="contact-email-err"', false)->assertSee('href="#contact-email"', false);
        $r->assertSee('Awa &lt;b&gt;X&lt;/b&gt;', false)->assertDontSee('Awa <b>X</b>', false);
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_oversized_input_is_refused_without_error_500(): void
    {
        $this->submit('/contact', 'contact', $this->contactData(['message' => str_repeat('a', 6000)]))->assertStatus(422);
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_double_submission_and_reload_create_one_record(): void
    {
        $token = FormToken::issue('contact');
        $first = $this->submit('/contact', 'contact', $this->contactData(), $token);
        $second = $this->submit('/contact', 'contact', $this->contactData(), $token);
        $this->assertSame($first->headers->get('Location'), $second->headers->get('Location'));
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_malicious_payloads_are_stored_inert_and_escaped(): void
    {
        $this->submit('/contact', 'contact', $this->contactData(['name' => '=cmd|calc', 'message' => "<script>alert(1)</script> ' OR 1=1 -- ; DROP TABLE users;"]))->assertRedirect();
        $m = ContactMessage::query()->first();
        $this->assertSame('=cmd|calc', $m->name);
        $this->assertStringContainsString('<script>', $m->message);
        $this->assertTrue(Schema::hasTable('users'));
        // Rendu d'erreur : jamais de balise brute
        $r = $this->submit('/contact', 'contact', $this->contactData(['message' => '<script>alert(1)</script>', 'email' => 'x']));
        $r->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_mail_failure_never_loses_the_record_nor_shows_a_technical_error(): void
    {
        Notification::shouldReceive('route')->andThrow(new \RuntimeException('SMTP down'));
        Notification::shouldReceive('send')->andReturnNull();
        $r = $this->submit('/contact', 'contact', $this->contactData());
        $r->assertRedirect();
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_switch_off_shows_fallback_contacts_and_stores_nothing(): void
    {
        Setting::put('forms.enabled', false);
        $r = $this->submit('/contact', 'contact', $this->contactData());
        $r->assertStatus(503)->assertSee('+229 01 96 53 66 00')->assertSee('contact@beninsynergieplus.org');
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_contact_page_has_form_with_consent_not_prechecked(): void
    {
        $html = $this->get('/contact')->assertOk()->getContent();
        $this->assertStringContainsString('name="consent"', $html);
        $this->assertDoesNotMatchRegularExpression('/name="consent"[^>]*checked/', $html);
        $this->assertStringContainsString('name="_form_token"', $html);
        $this->assertStringContainsString('politique de confidentialité', $html);
        $this->assertStringContainsString('pas un service d’urgence', $html);
    }

    public function test_public_pages_still_set_no_cookie(): void
    {
        $this->get('/contact')->assertCookieMissing('besyp-session')->assertOk();
        $this->assertSame([], $this->get('/contact')->headers->getCookies());
        $this->assertSame([], $this->submit('/contact', 'contact', $this->contactData())->headers->getCookies());
    }
}
