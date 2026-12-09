<?php

declare(strict_types=1);

namespace Tests\Feature\Phase6;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Donations\GatewayManager;
use App\Services\Donations\Gateways\FedapayGateway;
use App\Services\Donations\Gateways\KkiapayGateway;
use App\Services\Donations\Gateways\PaypalGateway;
use Illuminate\Support\Facades\Http;

/** Squelettes de passerelles : NON actifs par défaut, testables par mocks, webhooks signés, aucun secret en dur. */
class GatewaysTest extends FormsTestCase
{
    private function enable(string $key, array $config): void
    {
        config(['besyp.donations.enabled_gateways' => ['record_only', $key], 'besyp.donations.gateways.'.$key => $config + config('besyp.donations.gateways.'.$key)]);
    }

    public function test_only_record_only_is_active_by_default_and_external_ones_are_not(): void
    {
        $m = new GatewayManager;
        $this->assertTrue($m->get(DonationGateway::RecordOnly)->isEnabled());
        foreach ([DonationGateway::Kkiapay, DonationGateway::Fedapay, DonationGateway::Paypal] as $k) {
            $this->assertFalse($m->get($k)->isEnabled(), $k->value);
            $this->assertFalse($m->get($k)->isConfigured());
        }
        $this->assertSame(DonationGateway::RecordOnly, $m->default()->key());
    }

    public function test_enabled_but_unconfigured_stays_inactive_and_default_falls_back(): void
    {
        config(['besyp.donations.enabled_gateways' => ['record_only', 'fedapay'], 'besyp.donations.default_gateway' => 'fedapay']);
        $this->assertFalse((new FedapayGateway)->isEnabled());
        $this->assertSame(DonationGateway::RecordOnly, (new GatewayManager)->default()->key());
    }

    public function test_no_secret_is_hardcoded_in_config_or_adapters(): void
    {
        foreach (config('besyp.donations.gateways') as $name => $values) {
            foreach (['public_key', 'private_key', 'secret', 'secret_key', 'webhook_secret', 'client_id', 'client_secret', 'webhook_id'] as $k) {
                $this->assertNull($values[$k] ?? null, "$name.$k doit venir de .env");
            }
        }
        $code = '';
        foreach (glob(app_path('Services/Donations/Gateways/*.php')) ?: [] as $f) {
            $code .= file_get_contents($f);
        }
        $this->assertDoesNotMatchRegularExpression('/(sk_|pk_|live_|Bearer [A-Za-z0-9]{12,})/', $code);
    }

    public function test_fedapay_initiate_with_mock_returns_redirect_and_signature_is_verified(): void
    {
        $this->enable('fedapay', ['secret_key' => 'sk_test_x', 'webhook_secret' => 'whsec_test', 'sandbox' => true]);
        Http::fake([
            '*/v1/transactions' => Http::response(['v1/transaction' => ['id' => 777]], 200),
            '*/v1/transactions/777/token' => Http::response(['token' => 't', 'url' => 'https://pay.example.invalid/t'], 200),
        ]);
        $donation = Donation::factory()->create(['amount' => 5000]);
        $result = (new FedapayGateway)->initiate($donation);
        $this->assertSame('777', $result->externalReference);
        $this->assertSame('https://pay.example.invalid/t', $result->redirectUrl);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization') && str_ends_with($r->url(), '/v1/transactions') && $r['currency']['iso'] === 'XOF' && $r['amount'] === 5000);

        $g = new FedapayGateway;
        $body = '{"name":"transaction.approved","entity":{"id":777,"status":"approved"}}';
        $t = (string) time();
        $good = ['x-fedapay-signature' => "t=$t,s=".hash_hmac('sha256', "$t.$body", 'whsec_test')];
        $this->assertTrue($g->verifySignature($body, $good));
        $this->assertFalse($g->verifySignature($body.' ', $good));
        $this->assertFalse($g->verifySignature($body, ['x-fedapay-signature' => "t=$t,s=bad"]));
        $old = (string) (time() - 4000);
        $this->assertFalse($g->verifySignature($body, ['x-fedapay-signature' => "t=$old,s=".hash_hmac('sha256', "$old.$body", 'whsec_test')]));
        $this->assertSame(DonationStatus::Confirmed, $g->handleNotification(json_decode($body, true), [])->status);
    }

    public function test_kkiapay_secret_header_and_status_mapping(): void
    {
        $this->enable('kkiapay', ['public_key' => 'pk', 'private_key' => 'prv', 'secret' => 'abc']);
        $g = new KkiapayGateway;
        $this->assertTrue($g->isEnabled());
        $this->assertTrue($g->verifySignature('{}', ['x-kkiapay-secret' => 'abc']));
        $this->assertFalse($g->verifySignature('{}', ['x-kkiapay-secret' => 'nope']));
        $this->assertFalse($g->verifySignature('{}', []));
        $this->assertSame(DonationStatus::Confirmed, $g->handleNotification(['transactionId' => 'T1', 'isPaymentSucces' => true], [])->status);
        Http::fake(['*/api/v1/transactions/status' => Http::response(['status' => 'FAILED'], 200)]);
        $this->assertSame(DonationStatus::Failed, $g->verifyTransaction('T2')->status);
        Http::assertSent(fn ($r) => $r->hasHeader('x-private-key'));
    }

    public function test_paypal_refuses_xof_without_conversion_and_verifies_webhook_through_api(): void
    {
        $this->enable('paypal', ['client_id' => 'id', 'client_secret' => 's', 'webhook_id' => 'WH']);
        $g = new PaypalGateway;
        $this->assertSame('xof_not_supported', $g->initiate(Donation::factory()->create())->meta['error']);
        Http::fake(['*/v1/oauth2/token' => Http::response(['access_token' => 'tok'], 200), '*/verify-webhook-signature' => Http::sequence()->push(['verification_status' => 'SUCCESS'])->push(['verification_status' => 'FAILURE'])]);
        $this->assertTrue($g->verifySignature('{"event_type":"PAYMENT.CAPTURE.COMPLETED"}', ['paypal-transmission-id' => '1']));
        $this->assertFalse($g->verifySignature('{"event_type":"X"}', []));
    }

    public function test_webhook_route_is_404_when_inactive_401_when_unsigned_and_confirms_when_signed(): void
    {
        $this->postJson('/dons/webhooks/fedapay', [])->assertStatus(404);
        $this->postJson('/dons/webhooks/record_only', [])->assertStatus(404);
        $this->postJson('/dons/webhooks/inconnue', [])->assertStatus(404);

        $this->enable('fedapay', ['secret_key' => 'sk', 'webhook_secret' => 'whsec_test']);
        $donation = Donation::factory()->create(['gateway' => 'fedapay', 'external_reference' => '777', 'status' => 'pending', 'amount' => 5000]);
        $body = json_encode(['name' => 'transaction.approved', 'entity' => ['id' => 777, 'status' => 'approved']]);
        $this->call('POST', '/dons/webhooks/fedapay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => 't='.time().',s=bad'], $body)->assertStatus(401);
        $this->assertSame(DonationStatus::Pending, $donation->fresh()->status);

        $t = (string) time();
        $sig = "t=$t,s=".hash_hmac('sha256', "$t.$body", 'whsec_test');
        $this->call('POST', '/dons/webhooks/fedapay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $sig], $body)->assertOk();
        $this->assertSame(DonationStatus::Confirmed, $donation->fresh()->status);
        $this->assertSame(1, $donation->ledgerEntries()->count());
        // Rejouer le même webhook ne duplique rien
        $this->call('POST', '/dons/webhooks/fedapay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_FEDAPAY_SIGNATURE' => $sig], $body)->assertOk();
        $this->assertSame(1, $donation->ledgerEntries()->count());
    }

    public function test_gateway_failure_at_initiation_never_loses_the_donation(): void
    {
        $this->enable('fedapay', ['secret_key' => 'sk', 'webhook_secret' => 'w']);
        config(['besyp.donations.default_gateway' => 'fedapay']);
        Http::fake(fn () => throw new \RuntimeException('réseau coupé'));
        $this->submit('/faire-un-don', 'donation', $this->donationData())->assertRedirect();
        $d = Donation::query()->first();
        $this->assertNotNull($d);
        $this->assertSame(DonationStatus::Pending, $d->status);
    }
}
