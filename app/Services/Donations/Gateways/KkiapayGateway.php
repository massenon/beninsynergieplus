<?php

declare(strict_types=1);

namespace App\Services\Donations\Gateways;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Donations\GatewayResult;
use Illuminate\Support\Facades\Http;

/**
 * KKiaPay : SQUELETTE NON ACTIF (phase 6). KKiaPay fonctionne par widget côté navigateur : le serveur ne fait que
 * (1) exposer la clé PUBLIQUE et le montant au widget, (2) VÉRIFIER la transaction par appel serveur à serveur, (3) recevoir le webhook.
 * Les adresses et noms de champs ci-dessous suivent la documentation publique mais sont à re-vérifier avec le compte réel avant
 * activation (recette). Webhook : l'en-tête `x-kkiapay-secret` doit être égal au secret du compte.
 */
final class KkiapayGateway extends AbstractGateway
{
    public function key(): DonationGateway
    {
        return DonationGateway::Kkiapay;
    }

    protected function requiredKeys(): array
    {
        return ['public_key', 'private_key', 'secret'];
    }

    public function initiate(Donation $donation): GatewayResult
    {
        return new GatewayResult(DonationStatus::Pending, null, null, [
            'widget' => 'kkiapay', 'public_key' => (string) $this->config('public_key'), 'amount' => (int) $donation->amount, 'sandbox' => (bool) $this->config('sandbox'),
        ]);
    }

    /** Vérifie une transaction annoncée par le widget (jamais crue sur parole). */
    public function verifyTransaction(string $transactionId): GatewayResult
    {
        $response = Http::withHeaders(['x-private-key' => (string) $this->config('private_key'), 'x-api-key' => (string) $this->config('public_key')])
            ->acceptJson()->timeout(10)->post($this->baseUrl().'/api/v1/transactions/status', ['transactionId' => $transactionId]);

        return $this->toResult($transactionId, $response->successful() ? (array) $response->json() : []);
    }

    public function verifySignature(string $rawBody, array $headers): bool
    {
        $secret = (string) $this->config('secret');

        return $secret !== '' && hash_equals($secret, (string) ($headers['x-kkiapay-secret'] ?? ''));
    }

    public function handleNotification(array $payload, array $headers): GatewayResult
    {
        return $this->toResult((string) ($payload['transactionId'] ?? ''), $payload);
    }

    /** @param  array<string, mixed>  $data */
    private function toResult(string $transactionId, array $data): GatewayResult
    {
        $status = match (strtoupper((string) ($data['status'] ?? $data['state'] ?? ''))) {
            'SUCCESS' => DonationStatus::Confirmed,
            'FAILED' => DonationStatus::Failed,
            default => (($data['isPaymentSucces'] ?? false) === true) ? DonationStatus::Confirmed : DonationStatus::Pending,
        };

        return new GatewayResult($status, $transactionId !== '' ? $transactionId : null, null, ['provider_status' => (string) ($data['status'] ?? $data['state'] ?? '')]);
    }
}
