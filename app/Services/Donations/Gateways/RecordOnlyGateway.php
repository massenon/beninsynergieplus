<?php

declare(strict_types=1);

namespace App\Services\Donations\Gateways;

use App\Enums\DonationGateway;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Services\Donations\GatewayResult;
use App\Services\Donations\PaymentGateway;
use RuntimeException;

/** Passerelle par défaut et toujours active (D-06) : enregistre l'intention de don en base, ne prélève rien et ne contacte aucun service externe. */
final class RecordOnlyGateway implements PaymentGateway
{
    public function key(): DonationGateway
    {
        return DonationGateway::RecordOnly;
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function initiate(Donation $donation): GatewayResult
    {
        return new GatewayResult(DonationStatus::Pending);
    }

    public function verifySignature(string $rawBody, array $headers): bool
    {
        return false;
    }

    public function handleNotification(array $payload, array $headers): GatewayResult
    {
        throw new RuntimeException('Aucune notification pour l’enregistrement seul : la confirmation est manuelle.');
    }
}
