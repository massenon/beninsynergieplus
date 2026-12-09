<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Enums\DonationStatus;

/** Résultat d'un appel à une passerelle (valeur immuable). */
final readonly class GatewayResult
{
    /**
     * @param  string|null  $externalReference  identifiant de la transaction chez le fournisseur (unique par passerelle)
     * @param  string|null  $redirectUrl  adresse de paiement chez le fournisseur (null = aucune redirection)
     * @param  array<string, scalar|null>  $meta  informations non personnelles à conserver (`donations.gateway_meta`)
     */
    public function __construct(
        public DonationStatus $status,
        public ?string $externalReference = null,
        public ?string $redirectUrl = null,
        public array $meta = [],
    ) {}
}
