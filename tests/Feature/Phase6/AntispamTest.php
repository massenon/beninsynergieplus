<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Models\ContactMessage;
use App\Services\Forms\FormToken;
use Spatie\Honeypot\EncryptedTime;

/** TP-FORM-06/07/08 : antispam sans service tiers (honeypot, délai, limitation, jeton). */
class AntispamTest extends FormsTestCase
{
    private function honeypotOn(): void
    {
        config(['honeypot.enabled' => true, 'honeypot.randomize_name_field_name' => false]);
    }

    public function test_filled_honeypot_is_accepted_in_appearance_and_nothing_is_stored(): void
    {
        $this->honeypotOn();
        $r = $this->submit('/contact', 'contact', $this->contactData(['my_name' => 'robot', 'valid_from' => (string) EncryptedTime::create(now()->subMinute())]));
        $r->assertRedirect(route('forms.received'));
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_too_fast_submission_is_not_stored(): void
    {
        $this->honeypotOn();
        $r = $this->submit('/contact', 'contact', $this->contactData(['my_name' => '', 'valid_from' => (string) EncryptedTime::create(now()->addSeconds(30))]));
        $r->assertRedirect(route('forms.received'));
        $this->assertSame(0, ContactMessage::query()->count());
    }

    public function test_slow_enough_human_submission_is_stored(): void
    {
        $this->honeypotOn();
        $r = $this->submit('/contact', 'contact', $this->contactData(['my_name' => '', 'valid_from' => (string) EncryptedTime::create(now()->subSeconds(10))]));
        $this->assertNotSame(route('forms.received'), $r->headers->get('Location'));
        $this->assertSame(1, ContactMessage::query()->count());
    }

    public function test_page_renders_hidden_honeypot_fields_without_inline_style(): void
    {
        $this->honeypotOn();
        $html = $this->get('/contact')->getContent();
        $this->assertMatchesRegularExpression('/<div id="my_name_wrap" class="fm-hp" hidden aria-hidden="true">/', $html);
        $this->assertStringNotContainsString('#my_name_wrap', $html);
    }

    public function test_sixth_submission_from_same_ip_in_an_hour_gets_429(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->submit('/contact', 'contact', $this->contactData(['email' => "u{$i}@example.invalid"]))->assertStatus(302);
        }
        $this->submit('/contact', 'contact', $this->contactData(['email' => 'u6@example.invalid']))->assertStatus(429);
        $this->assertSame(5, ContactMessage::query()->count());
    }

    public function test_fourth_submission_per_day_with_same_email_gets_429(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->submit('/contact', 'contact', $this->contactData())->assertStatus(302);
        }
        $this->submit('/contact', 'contact', $this->contactData())->assertStatus(429);
        $this->assertSame(3, ContactMessage::query()->count());
    }

    public function test_missing_forged_wrong_form_and_expired_tokens_are_refused_with_input_kept(): void
    {
        $this->post('/contact', $this->contactData())->assertStatus(422)->assertSee('Le formulaire n’est plus valide');
        $this->submit('/contact', 'contact', $this->contactData(), 'contact.1.abc.deadbeef')->assertStatus(422);
        $this->submit('/contact', 'contact', $this->contactData(), FormToken::issue('donation'))->assertStatus(422);
        $this->travel(7)->hours();
        $this->submit('/contact', 'contact', $this->contactData(), FormToken::issue('contact'))->assertRedirect();
        $old = FormToken::issue('contact');
        $this->travel(7)->hours();
        $this->submit('/contact', 'contact', $this->contactData(), $old)->assertStatus(422)->assertSee('resté ouvert trop longtemps')->assertSee('awa@example.invalid');
    }
}
