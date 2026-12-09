<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Enums\DonationStatus;
use App\Livewire\Admin\Donations\Index;
use App\Livewire\Admin\Settings\Forms as SettingsForms;
use App\Models\Donation;
use App\Models\DonationCertificate;
use App\Models\DonationFund;
use App\Models\Setting;
use App\Services\Donations\CertificateService;
use App\Services\Donations\DonationService;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Gestion des fonds de donation : statuts, rapprochement, journal en ajout seul, attestations, export, droits, réglages. */
class DonationAdminTest extends FormsTestCase
{
    private function pending(array $over = []): Donation
    {
        return Donation::factory()->create($over + ['status' => 'pending', 'amount' => 10000, 'currency' => 'XOF', 'confirmed_at' => null, 'reconciled_at' => null]);
    }

    public function test_page_requires_login_and_permission(): void
    {
        $this->get('/administration/dons')->assertRedirect();
        $member = $this->account('membre', false);
        $this->actingAs($member)->get('/administration/dons')->assertForbidden();
        $this->actingAs($this->account('viewer'))->get('/administration/dons')->assertOk()->assertSee('Fonds de donation');
    }

    public function test_viewer_sees_but_cannot_act(): void
    {
        $d = $this->pending();
        Livewire::actingAs($this->account('viewer'))->test(Index::class)->assertSee($d->reference)->assertDontSee('Confirmer la réception')
            ->call('confirmDonation', $d->id)->assertForbidden();
        $this->assertSame(DonationStatus::Pending, $d->fresh()->status);
    }

    public function test_confirm_writes_ledger_then_reconcile_then_refund_adds_inverse_entry(): void
    {
        $admin = $this->account('admin');
        $d = $this->pending();
        $c = Livewire::actingAs($admin)->test(Index::class);
        $c->call('confirmDonation', $d->id)->assertHasNoErrors();
        $d->refresh();
        $this->assertSame(DonationStatus::Confirmed, $d->status);
        $this->assertSame($admin->id, $d->confirmed_by);
        $this->assertSame([10000], $d->ledgerEntries()->pluck('amount')->all());

        $c->call('reconcileDonation', $d->id);
        $this->assertNotNull($d->fresh()->reconciled_at);
        $c->call('reconcileDonation', $d->id); // déjà rapproché : refusé, rien ne change
        $this->assertSame(1, $d->ledgerEntries()->count());

        $c->call('askReason', 'refund', $d->id)->set('reason', 'Erreur de saisie')->call('submitReason');
        $this->assertSame(DonationStatus::Refunded, $d->fresh()->status);
        $this->assertSame([10000, -10000], $d->ledgerEntries()->pluck('amount')->map(fn ($v) => (int) $v)->all());
    }

    public function test_status_transitions_are_guarded(): void
    {
        $svc = app(DonationService::class);
        $d = $this->pending();
        $this->expectException(ValidationException::class);
        $svc->reconcile($d, $this->account('admin'));
    }

    public function test_ledger_is_append_only(): void
    {
        $d = $this->pending();
        app(DonationService::class)->confirm($d, $this->account('admin'));
        $entry = $d->ledgerEntries()->first();
        $entry->amount = 1;
        $this->assertFalse($entry->save());
        $this->assertFalse((bool) $entry->delete());
        $this->assertSame(10000, (int) $d->ledgerEntries()->first()->amount);
    }

    public function test_void_requires_a_reason_and_only_for_unconfirmed(): void
    {
        $admin = $this->account('admin');
        $d = $this->pending();
        Livewire::actingAs($admin)->test(Index::class)->call('askReason', 'void', $d->id)->set('reason', '')->call('submitReason')->assertHasErrors('reason');
        $this->assertSame(DonationStatus::Pending, $d->fresh()->status);
        Livewire::actingAs($admin)->test(Index::class)->call('askReason', 'void', $d->id)->set('reason', 'Doublon')->call('submitReason')->assertHasNoErrors();
        $this->assertSame(DonationStatus::Voided, $d->fresh()->status);
    }

    public function test_member_manager_cannot_refund_or_manage_funds_but_can_confirm(): void
    {
        $g = $this->account('member-manager');
        $d = $this->pending();
        Livewire::actingAs($g)->test(Index::class)->call('confirmDonation', $d->id)->assertHasNoErrors();
        Livewire::actingAs($g)->test(Index::class)->call('askReason', 'refund', $d->id)->assertForbidden();
        Livewire::actingAs($g)->test(Index::class)->call('newFund')->assertForbidden();
    }

    public function test_fund_crud_and_default_switch_and_delete_rules(): void
    {
        $admin = $this->account('admin');
        $c = Livewire::actingAs($admin)->test(Index::class)->call('newFund')->set('fundName', 'Urgence santé')->set('fundTarget', '1500000')->set('fundDefault', true)->call('saveFund')->assertHasNoErrors();
        $fund = DonationFund::query()->where('slug', 'urgence-sante')->firstOrFail();
        $this->assertSame(1500000, $fund->target_amount);
        $this->assertTrue($fund->is_default);
        $this->assertSame(1, DonationFund::query()->where('is_default', true)->count());
        $c->call('newFund')->set('fundName', 'x')->set('fundTarget', '12,5')->call('saveFund')->assertHasErrors(['fundTarget']);
        Donation::factory()->create(['donation_fund_id' => $fund->id]);
        $c->call('deleteFund', $fund->id);
        $this->assertNotNull($fund->fresh());
        $empty = DonationFund::query()->create(['slug' => 'vide', 'name' => 'Vide', 'is_active' => true, 'position' => 9, 'currency' => 'XOF']);
        $c->call('deleteFund', $empty->id);
        $this->assertNull(DonationFund::query()->find($empty->id));
    }

    public function test_personal_data_masked_without_view_pii_but_visible_with(): void
    {
        $d = $this->pending(['first_name' => 'Koffi', 'last_name' => 'Mensah', 'email' => 'koffi.mensah@example.invalid']);
        Livewire::actingAs($this->account('viewer'))->test(Index::class)->assertDontSee('Koffi')->assertDontSee('koffi.mensah@example.invalid')->assertSee('K•••');
        Livewire::actingAs($this->account('admin'))->test(Index::class)->assertSee('Koffi')->assertSee('koffi.mensah@example.invalid');
        $this->assertNotNull($d);
    }

    public function test_csv_export_neutralizes_formulas_masks_pii_and_is_logged(): void
    {
        $this->pending(['first_name' => '=HYPERLINK("x")', 'last_name' => '+cmd', 'email' => 'a@example.invalid']);
        $csv = $this->actingAs($this->account('admin'))->get('/administration/dons/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringContainsString('XOF', $this->actingAs($this->account('admin'))->get('/administration/dons')->getContent());
        $this->actingAs($this->account('viewer'))->get('/administration/dons/export')->assertForbidden();
        $this->assertSame(1, Activity::query()->where('log_name', 'donations')->where('event', 'exported')->count());
        $viewer = $this->account('viewer');
        $viewer->givePermissionTo('donations.export');
        $masked = $this->actingAs($viewer)->get('/administration/dons/export')->streamedContent();
        $this->assertStringContainsString('a••@example.invalid', $masked);
    }

    public function test_certificate_numbering_is_continuous_unique_and_requires_confirmed_donation(): void
    {
        $admin = $this->account('admin');
        $svc = app(CertificateService::class);
        $pending = $this->pending();
        try {
            $svc->issue($pending, $admin);
            $this->fail('un don en attente ne reçoit pas d’attestation');
        } catch (ValidationException) {
            $this->assertTrue(true);
        }
        $year = now()->year;
        $numbers = [];
        foreach ([1, 2, 3] as $i) {
            $d = $this->pending();
            app(DonationService::class)->confirm($d, $admin);
            $numbers[] = $svc->issue($d, $admin)->number;
        }
        $this->assertSame(["ATT-$year-000001", "ATT-$year-000002", "ATT-$year-000003"], $numbers);
        $d = Donation::query()->latest('id')->first();
        $this->expectException(ValidationException::class);
        $svc->issue($d, $admin);
    }

    public function test_certificate_void_then_reissue_keeps_numbers_unique_and_pdf_downloads(): void
    {
        $admin = $this->account('admin');
        $svc = app(CertificateService::class);
        $d = $this->pending();
        app(DonationService::class)->confirm($d, $admin);
        $first = $svc->issue($d, $admin);
        $this->assertSame(12, strlen($first->verification_code));
        $pdf = $this->actingAs($admin)->get(route('admin.donations.certificate', $first))->assertOk();
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->actingAs($this->account('viewer'))->get(route('admin.donations.certificate', $first))->assertForbidden();
        $svc->void($first, 'Erreur de nom');
        $this->actingAs($admin)->get(route('admin.donations.certificate', $first))->assertStatus(410);
        $second = $svc->issue($d, $admin);
        $this->assertNotSame($first->number, $second->number);
        $this->assertSame(2, DonationCertificate::query()->count());
    }

    public function test_public_certificate_check_shows_no_personal_data(): void
    {
        $admin = $this->account('admin');
        $d = $this->pending(['first_name' => 'Koffi', 'last_name' => 'Secret', 'email' => 'secret@example.invalid']);
        app(DonationService::class)->confirm($d, $admin);
        $c = app(CertificateService::class)->issue($d, $admin);
        $r = $this->get('/dons/attestation/'.$c->verification_code)->assertOk()->assertSee('Attestation valide')->assertSee($c->number)->assertSee('n’est pas un reçu fiscal');
        $r->assertDontSee('Koffi')->assertDontSee('Secret')->assertDontSee('secret@example.invalid');
        $this->get('/dons/attestation/zzzzzzzzzzzz')->assertOk()->assertSee('Code inconnu');
        app(CertificateService::class)->void($c, 'test');
        $this->get('/dons/attestation/'.$c->verification_code)->assertSee('Attestation annulée');
    }

    public function test_amount_in_words_is_french(): void
    {
        $this->assertStringContainsString('dix mille', CertificateService::amountInWords(10000));
    }

    public function test_forms_settings_page_edits_switch_and_suggested_amounts_with_validation(): void
    {
        $admin = $this->account('admin');
        $c = Livewire::actingAs($admin)->test(SettingsForms::class);
        $c->set('amounts', '5000, 10000, 25000')->set('enabled', false)->call('save')->assertHasNoErrors();
        $this->assertSame([5000, 10000, 25000], Setting::get('forms.donation_suggested_amounts'));
        $this->assertFalse(Setting::get('forms.enabled'));
        $this->post('/contact', $this->contactData())->assertStatus(503);
        $c->set('amounts', '12 abc')->call('save')->assertHasErrors('amounts');
        $c->set('amounts', '100')->set('min', '500')->call('save')->assertHasErrors('amounts');
        $c->set('amounts', '')->set('enabled', true)->call('save')->assertHasNoErrors();
        $this->assertNull(Setting::get('forms.donation_suggested_amounts'));
        $this->actingAs($this->account('viewer'))->get('/administration/parametres/formulaires')->assertForbidden();
    }

    public function test_gateways_tab_shows_only_status_without_secrets(): void
    {
        config(['besyp.donations.gateways.kkiapay.secret' => 'TOPSECRETVALUE']);
        Livewire::actingAs($this->account('admin'))->test(Index::class)->call('setTab', 'passerelles')->assertSee('KKiaPay')->assertDontSee('TOPSECRETVALUE');
    }

    public function test_dashboard_navigation_lists_donations_for_permitted_roles(): void
    {
        $this->actingAs($this->account('admin'))->get('/administration')->assertSee('Fonds de donation')->assertSee('Formulaires publics');
    }
}
