<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Actions\Forms\CreateMemberAccount;
use App\Enums\ApplicationStatus;
use App\Models\InternalNote;
use App\Models\MembershipApplication;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\Forms\AdminInboxNotification;
use App\Notifications\Forms\MemberAccountExistsNotification;
use App\Notifications\Forms\MemberActivationNotification;
use App\Notifications\Forms\MembershipReceivedNotification;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/** TP-FORM-01, ADH-01 à ADH-04 : adhésion en 3 étapes, inscription ouverte du membre (rôle `membre`, e-mail vérifié par lien). */
class MembershipTest extends FormsTestCase
{
    public function test_valid_application_is_stored_encrypted_with_reference_and_internal_notification(): void
    {
        $admin = $this->account('admin');
        $this->submit('/devenir-membre', 'membership', $this->membershipData())->assertRedirect();
        $a = MembershipApplication::query()->first();
        $this->assertSame(ApplicationStatus::New, $a->status);
        $this->assertMatchesRegularExpression('/^ADH-\d{4}-\d{6}$/', $a->reference);
        $this->assertSame(['health', 'advocacy'], $a->interests);
        $raw = (array) DB::table('membership_applications')->first();
        foreach (['first_name', 'last_name', 'email', 'profession', 'address', 'city', 'skills', 'motivations'] as $c) {
            $this->assertStringNotContainsString('Cotonou', (string) $raw[$c]);
            $this->assertStringNotContainsString('Infirmière', (string) $raw[$c]);
            $this->assertStringNotContainsString('example.invalid', (string) $raw[$c]);
        }
        Notification::assertSentTo($admin, AdminInboxNotification::class, fn ($n) => ! str_contains($n->body, 'Awa') && str_contains($n->body, $a->reference));
        Notification::assertSentOnDemand(MembershipReceivedNotification::class);
        $this->assertSame(0, User::query()->where('email', 'awa@example.invalid')->count(), 'aucun compte sans demande explicite');
    }

    public function test_page_renders_the_three_step_wizard_without_javascript_fallback(): void
    {
        $html = $this->get('/devenir-membre')->assertOk()->getContent();
        foreach (['data-wizard', 'data-step="1"', 'data-step="2"', 'data-step="3"', 'aria-label="Étapes de l’adhésion"', 'name="interests[]"', 'name="consent"'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString('data-mailto', $html);
        $this->assertStringNotContainsString('mailto:contact@beninsynergieplus.org" method', $html);
        $this->assertStringContainsString('Formulaire d’adhésion', html_entity_decode($html));
    }

    public function test_errors_reopen_the_step_with_the_first_error(): void
    {
        $r = $this->submit('/devenir-membre', 'membership', $this->membershipData(['motivations' => 'trop court']));
        $r->assertStatus(422)->assertSee('data-open-step="3"', false)->assertSee('20 caractères au moins');
        $r = $this->submit('/devenir-membre', 'membership', $this->membershipData(['email' => 'x', 'interests' => ['hack']]));
        $r->assertStatus(422)->assertSee('data-open-step="1"', false);
        $this->assertSame(0, MembershipApplication::query()->count());
    }

    public function test_duplicate_open_application_is_flagged_to_staff_only(): void
    {
        $first = $this->submit('/devenir-membre', 'membership', $this->membershipData());
        $second = $this->submit('/devenir-membre', 'membership', $this->membershipData());
        $this->assertSame(2, MembershipApplication::query()->count());
        $this->assertSame(2, InternalNote::query()->count());
        $this->assertSame(preg_replace('/ref=[^&]+&?/', '', parse_url($first->headers->get('Location'), PHP_URL_PATH)), preg_replace('/ref=[^&]+&?/', '', parse_url($second->headers->get('Location'), PHP_URL_PATH)));
        $this->get($second->headers->get('Location'))->assertDontSee('doublon');
    }

    public function test_optional_newsletter_optin_starts_double_opt_in_not_a_subscription(): void
    {
        $this->submit('/devenir-membre', 'membership', $this->membershipData(['newsletter_optin' => '1']))->assertRedirect();
        $this->assertSame('pending', NewsletterSubscriber::query()->first()->status->value);
    }

    public function test_account_creation_makes_unverified_member_and_activation_link_sets_password_once(): void
    {
        $this->submit('/devenir-membre', 'membership', $this->membershipData(['create_account' => '1']))->assertRedirect();
        $u = User::query()->where('email', 'awa@example.invalid')->firstOrFail();
        $this->assertTrue($u->hasRole('membre'));
        $this->assertFalse($u->isAdministrator());
        $this->assertNull($u->email_verified_at);
        $link = null;
        Notification::assertSentOnDemand(MemberActivationNotification::class, function ($n) use (&$link) {
            $link = $n->link;

            return true;
        });
        $this->get($link)->assertOk()->assertSee('Choisir mon mot de passe');
        $this->post($link, ['password' => 'faible', 'password_confirmation' => 'faible'])->assertSessionHasErrors('password');
        $this->post($link, ['password' => 'Zx9!kQ7mPw2Lr', 'password_confirmation' => 'Zx9!kQ7mPw2Lr'])->assertRedirect(route('login'));
        $u->refresh();
        $this->assertNotNull($u->email_verified_at);
        $this->assertTrue(Hash::check('Zx9!kQ7mPw2Lr', $u->password));
        $this->get($link)->assertStatus(410);
    }

    public function test_activation_link_is_signed_and_not_valid_for_admins(): void
    {
        $this->submit('/devenir-membre', 'membership', $this->membershipData(['create_account' => '1']));
        $u = User::query()->where('email', 'awa@example.invalid')->first();
        $this->get(route('member.activation', ['user' => $u->id, 'h' => 'x']))->assertStatus(403);
        $admin = $this->account('admin');
        $admin->forceFill(['email_verified_at' => null])->save();
        $this->get(CreateMemberAccount::link($admin))->assertStatus(410);
    }

    public function test_existing_account_gets_an_exists_mail_and_same_response_no_enumeration(): void
    {
        $this->account('admin', false, 'Déjà', 'awa@example.invalid');
        $r = $this->submit('/devenir-membre', 'membership', $this->membershipData(['create_account' => '1']));
        $r->assertRedirect();
        Notification::assertSentOnDemand(MemberAccountExistsNotification::class);
        Notification::assertNotSentTo(new AnonymousNotifiable, MemberActivationNotification::class);
        $this->assertSame(1, User::query()->where('email', 'awa@example.invalid')->count());
        $this->get($r->headers->get('Location'))->assertOk()->assertSee('ADH-');
    }

    public function test_membership_ip_limit_returns_429(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->submit('/devenir-membre', 'membership', $this->membershipData(['email' => "m{$i}@example.invalid"]))->assertStatus(302);
        }
        $this->submit('/devenir-membre', 'membership', $this->membershipData(['email' => 'm6@example.invalid']))->assertStatus(429);
    }
}
