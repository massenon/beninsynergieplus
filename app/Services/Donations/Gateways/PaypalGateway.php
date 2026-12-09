<?php

declare(strict_types=1);

namespace App\Services\Donations\Gateways;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Donations\GatewayResult;
use Illuminate\Support\Facades\Http;

/**
 * PayPal : SQUELETTE NON ACTIF (phase 6). ATTENTION : PayPal ne gère PAS le franc CFA (XOF). Une conversion vers une devise
 * acceptée (EUR ou USD) est une décision du client avant toute activation : tant qu'elle n'est pas prise (`paypal.convert_to`
 * absent), `initiate()` refuse (échec) plutôt que d'inventer un taux. Webhook : vérification par l'API PayPal
 * (`/v1/notifications/verify-webhook-signature`) avec l'identifiant de webhook ; les en-têtes `paypal-*` sont ceux reçus.
 */
final class PaypalGateway extends AbstractGateway
{
    public function key(): DonationGateway
    {
        return DonationGateway::Paypal;
    }

    protected function requiredKeys(): array
    {
        return ['client_id', 'client_secret', 'webhook_id'];
    }

    public function initiate(Donation $donation): GatewayResult
    {
        if (! filled($this->config('convert_to'))) {
            return new GatewayResult(DonationStatus::Failed, null, null, ['error' => 'xof_not_supported']);
        }

        return new GatewayResult(DonationStatus::Failed, null, null, ['error' => 'not_implemented']);
    }

    public function verifySignature(string $rawBody, array $headers): bool
    {
        $token = $this->accessToken();
        $event = json_decode($rawBody, true);
        if ($token === null || ! is_array($event)) {
            return false;
        }
        $response = Http::withToken($token)->acceptJson()->timeout(10)->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
            'auth_algo' => (string) ($headers['paypal-auth-algo'] ?? ''),
            'cert_url' => (string) ($headers['paypal-cert-url'] ?? ''),
            'transmission_id' => (string) ($headers['paypal-transmission-id'] ?? ''),
            'transmission_sig' => (string) ($headers['paypal-transmission-sig'] ?? ''),
            'transmission_time' => (string) ($headers['paypal-transmission-time'] ?? ''),
            'webhook_id' => (string) $this->config('webhook_id'),
            'webhook_event' => $event,
        ]);

        return $response->successful() && $response->json('verification_status') === 'SUCCESS';
    }

    public function handleNotification(array $payload, array $headers): GatewayResult
    {
        $status = match ((string) ($payload['event_type'] ?? '')) {
            'PAYMENT.CAPTURE.COMPLETED' => DonationStatus::Confirmed,
            'PAYMENT.CAPTURE.DENIED', 'PAYMENT.CAPTURE.DECLINED' => DonationStatus::Failed,
            'PAYMENT.CAPTURE.REFUNDED' => DonationStatus::Refunded,
            default => DonationStatus::Pending,
        };
        $id = (string) ($payload['resource']['id'] ?? '');

        return new GatewayResult($status, $id !== '' ? $id : null, null, ['event' => (string) ($payload['event_type'] ?? '')]);
    }

    private function accessToken(): ?string
    {
        $response = Http::asForm()->withBasicAuth((string) $this->config('client_id'), (string) $this->config('client_secret'))
            ->acceptJson()->timeout(10)->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        return $response->successful() ? (string) $response->json('access_token') : null;
    }
}
