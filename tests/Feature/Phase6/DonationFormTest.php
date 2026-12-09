<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationFund;
use App\Models\Setting;
use App\Notifications\Forms\AdminInboxNotification;
use App\Notifications\Forms\DonationReceivedNotification;
use App\Services\Forms\FormToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;

/** TP-FORM-02/05/13 : formulaire de don en XOF, enregistrement par défaut (`record_only`), e-mails donateur et administrateur. */
class DonationFormTest extends FormsTestCase
{
    public function test_default_page_has_free_amount_only_and_no_invented_suggestions(): void
    {
        $html = $this->get('/faire-un-don')->assertOk()->getContent();
        $this->assertStringContainsString('name="amount_custom"', $html);
        $this->assertStringNotContainsString('name="amount_choice"', $html);
        $this->assertStringNotContainsString('20 $', $html);
        $this->assertStringContainsString('XOF', $html);
        foreach (['Mobile Money', 'Virement bancaire', 'PayPal', 'Espèces'] as $m) {
            $this->assertStringContainsString($m, $html);
        }
        // Aucune coordonnée de paiement publiée, aucun champ bancaire
        $this->assertDoesNotMatchRegularExpression('/(IBAN|RIB|cvv)|card-number/i', $html);
    }

    public function test_valid_donation_is_recorded_as_pending_record_only_with_emails(): void
    {
        $admin = $this->account('admin');
        $this->submit('/faire-un-don', 'donation', $this->donationData())->assertRedirect();
        $d = Donation::query()->first();
        $this->assertSame(DonationStatus::Pending, $d->status);
        $this->assertSame(DonationGateway::RecordOnly, $d->gateway);
        $this->assertSame(10000, $d->amount);
        $this->assertSame('XOF', $d->currency);
        $this->assertMatchesRegularExpression('/^DON-\d{4}-\d{6}$/', $d->reference);
        $this->assertSame('general', $d->fund?->slug);
        $this->assertStringNotContainsString('Koffi', (string) DB::table('donations')->value('first_name'));
        $this->assertSame(1, DB::table('consents')->count());
        Notification::assertSentOnDemand(DonationReceivedNotification::class, fn ($n) => str_contains($n->amount, '10') && $n->reference === $d->reference);
        Notification::assertSentTo($admin, AdminInboxNotification::class, fn ($n) => str_contains($n->body, $d->reference) && ! str_contains($n->body, 'Koffi'));
        $this->assertSame(0, DB::table('donation_ledger_entries')->count(), 'rien au journal avant confirmation');
    }

    public function test_admin_notify_address_receives_a_mail_without_personal_data(): void
    {
        config(['besyp.admin_notify_email' => 'equipe@example.invalid']);
        $this->submit('/faire-un-don', 'donation', $this->donationData())->assertRedirect();
        Notification::assertSentOnDemand(AdminInboxNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'equipe@example.invalid' && ! str_contains($n->body, 'koffi'));
    }

    /** @return array<string, array{0: string, 1: bool}> */
    public static function amounts(): array
    {
        return ['entier avec espaces' => ['25 000', true], 'insécable' => ["25\u{202F}000", true], 'minimum' => ['500', true], 'décimal' => ['1000.50', false], 'décimal virgule' => ['1000,5', false],
            'négatif' => ['-1000', false], 'zéro' => ['0', false], 'texte' => ['beaucoup', false], 'trop petit' => ['499', false], 'au-delà du plafond' => ['50000001', false], 'vide' => ['', false], 'formule' => ['=1+1', false]];
    }

    #[DataProvider('amounts')]
    public function test_amount_rules_are_integer_xof_within_bounds(string $amount, bool $valid): void
    {
        $r = $this->submit('/faire-un-don', 'donation', $this->donationData(['amount_custom' => $amount]));
        if ($valid) {
            $r->assertRedirect();
            $this->assertSame(1, Donation::query()->count());
        } else {
            $r->assertStatus(422)->assertSee('aria-invalid="true"', false);
            $this->assertSame(0, Donation::query()->count());
        }
    }

    public function test_suggested_amounts_from_settings_show_as_radios_with_other_conditional_field(): void
    {
        Setting::put('forms.donation_suggested_amounts', [5000, 10000, 25000]);
        $html = $this->get('/faire-un-don')->getContent();
        $this->assertStringContainsString('name="amount_choice" value="5000"', $html);
        $this->assertStringContainsString('value="other"', $html);
        $this->assertMatchesRegularExpression('/id="donation-other"[^>]*hidden/', $html);
        $this->assertStringContainsString('aria-controls="donation-other"', $html);

        $this->submit('/faire-un-don', 'donation', $this->donationData(['amount_choice' => '10000', 'amount_custom' => '']))->assertRedirect();
        $this->assertSame(10000, Donation::query()->first()->amount);
        $this->submit('/faire-un-don', 'donation', $this->donationData(['amount_choice' => 'other', 'amount_custom' => '7 500', 'email' => 'b@example.invalid']))->assertRedirect();
        $this->assertSame(7500, Donation::query()->latest('id')->first()->amount);
        $this->submit('/faire-un-don', 'donation', $this->donationData(['amount_choice' => '99', 'email' => 'c@example.invalid']))->assertStatus(422);
    }

    public function test_every_payment_method_is_accepted_and_unknown_one_refused_and_no_payment_data_stored(): void
    {
        foreach (['mobile_money', 'bank_transfer', 'paypal', 'cash'] as $i => $m) {
            $this->submit('/faire-un-don', 'donation', $this->donationData(['payment_method' => $m, 'email' => "d{$i}@example.invalid"]))->assertRedirect();
        }
        $this->assertSame(4, Donation::query()->count());
        $this->submit('/faire-un-don', 'donation', $this->donationData(['payment_method' => 'crypto', 'email' => 'z@example.invalid']))->assertStatus(422);
        $this->assertNull(Donation::query()->first()->gateway_meta);
        $this->assertSame([], array_intersect(['card_number', 'iban', 'cvv'], Schema::getColumnListing('donations')));
    }

    public function test_active_fund_choice_and_inactive_fund_refused(): void
    {
        $special = DonationFund::query()->create(['slug' => 'urgence', 'name' => 'Urgence', 'is_active' => true, 'position' => 2, 'currency' => 'XOF']);
        DonationFund::query()->create(['slug' => 'ferme', 'name' => 'Fermé', 'is_active' => false, 'position' => 3, 'currency' => 'XOF']);
        $this->get('/faire-un-don')->assertSee('name="fund"', false)->assertSee('Urgence')->assertDontSee('Fermé');
        $this->submit('/faire-un-don', 'donation', $this->donationData(['fund' => 'urgence']))->assertRedirect();
        $this->assertSame($special->id, Donation::query()->first()->donation_fund_id);
        $this->submit('/faire-un-don', 'donation', $this->donationData(['fund' => 'ferme', 'email' => 'f@example.invalid']))->assertStatus(422);
    }

    public function test_double_click_creates_one_donation_and_missing_consent_is_refused(): void
    {
        $token = FormToken::issue('donation');
        $this->submit('/faire-un-don', 'donation', $this->donationData(), $token);
        $this->submit('/faire-un-don', 'donation', $this->donationData(), $token);
        $this->assertSame(1, Donation::query()->count());
        $this->submit('/faire-un-don', 'donation', $this->donationData(['consent' => '', 'email' => 'n@example.invalid']))->assertStatus(422);
    }

    public function test_thanks_page_states_no_payment_was_taken(): void
    {
        $r = $this->submit('/faire-un-don', 'donation', $this->donationData());
        $this->get($r->headers->get('Location'))->assertOk()->assertSee('Aucun paiement n’a été prélevé')->assertSee(Donation::query()->first()->reference);
    }
}
