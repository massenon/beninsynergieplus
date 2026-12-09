<?php

declare(strict_types=1);

namespace App\Services\Donations\Gateways;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Donations\GatewayResult;
use Illuminate\Support\Facades\Http;

/**
 * FedaPay : SQUELETTE NON ACTIF (phase 6). Crée une transaction (`POST /v1/transactions`), demande son jeton de paiement
 * (`POST /v1/transactions/{id}/token`) et redirige le donateur vers la page de paiement de FedaPay. Webhook signé :
 * en-tête `x-fedapay-signature` = `t=<horodatage>,s=<HMAC-SHA256 de "t.corps" avec le secret de webhook>`.
 * À re-vérifier avec la documentation et un compte réel avant activation.
 */
final class FedapayGateway extends AbstractGateway
{
    private const TOLERANCE_SECONDS = 300;

    public function key(): DonationGateway
    {
        return DonationGateway::Fedapay;
    }

    protected function requiredKeys(): array
    {
        return ['secret_key', 'webhook_secret'];
    }

    public function initiate(Donation $donation): GatewayResult
    {
        $http = Http::withToken((string) $this->config('secret_key'))->acceptJson()->timeout(10);
        $created = $http->post($this->baseUrl().'/v1/transactions', [
            'description' => 'Don '.$donation->reference,
            'amount' => (int) $donation->amount,
            'currency' => ['iso' => self::CURRENCY],
            'callback_url' => route('home'),
            'custom_metadata' => ['reference' => $donation->reference],
        ]);
        $id = (string) ($created->json('v1/transaction.id') ?? $created->json('transaction.id') ?? '');
        if (! $created->successful() || $id === '') {
            return new GatewayResult(DonationStatus::Failed, null, null, ['error' => 'creation']);
        }
        $token = $http->post($this->baseUrl().'/v1/transactions/'.$id.'/token');
        $url = (string) ($token->json('url') ?? '');

        return new GatewayResult(DonationStatus::Pending, $id, $url !== '' ? $url : null);
    }

    public function verifySignature(string $rawBody, array $headers): bool
    {
        $secret = (string) $this->config('webhook_secret');
        $parts = [];
        foreach (explode(',', (string) ($headers['x-fedapay-signature'] ?? '')) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$k] = $v;
        }
        if ($secret === '' || ! isset($parts['t'], $parts['s']) || abs(time() - (int) $parts['t']) > self::TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $parts['t'].'.'.$rawBody, $secret), $parts['s']);
    }

    public function handleNotification(array $payload, array $headers): GatewayResult
    {
        $entity = (array) ($payload['entity'] ?? []);
        $status = match ((string) ($entity['status'] ?? '')) {
            'approved', 'transferred' => DonationStatus::Confirmed,
            'declined', 'canceled', 'cancelled' => DonationStatus::Failed,
            'refunded' => DonationStatus::Refunded,
            default => DonationStatus::Pending,
        };
        $id = (string) ($entity['id'] ?? '');

        return new GatewayResult($status, $id !== '' ? $id : null, null, ['event' => (string) ($payload['name'] ?? '')]);
    }
}
