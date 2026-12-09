<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Enums\DonationGateway;
use App\Services\Donations\Gateways\FedapayGateway;
use App\Services\Donations\Gateways\KkiapayGateway;
use App\Services\Donations\Gateways\PaypalGateway;
use App\Services\Donations\Gateways\RecordOnlyGateway;

/** Registre des adaptateurs. La passerelle par défaut retombe toujours sur « enregistrement seul » si celle choisie n'est pas active. */
final class GatewayManager
{
    public function get(DonationGateway $key): PaymentGateway
    {
        return match ($key) {
            DonationGateway::RecordOnly => new RecordOnlyGateway,
            DonationGateway::Kkiapay => new KkiapayGateway,
            DonationGateway::Fedapay => new FedapayGateway,
            DonationGateway::Paypal => new PaypalGateway,
        };
    }

    /** Passerelle utilisée pour un nouveau don : celle par défaut si active, sinon l'enregistrement seul. */
    public function default(): PaymentGateway
    {
        $key = DonationGateway::tryFrom((string) config('besyp.donations.default_gateway')) ?? DonationGateway::RecordOnly;
        $gateway = $this->get($key);

        return $gateway->isEnabled() ? $gateway : new RecordOnlyGateway;
    }

    /** @return list<PaymentGateway> */
    public function all(): array
    {
        return array_map(fn (DonationGateway $k): PaymentGateway => $this->get($k), DonationGateway::cases());
    }
}
