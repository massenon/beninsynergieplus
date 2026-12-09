<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Enums\DonationGateway;
use App\Models\Donation;

/**
 * Interface de passerelle de paiement (décisions D-06 / D-14, ADR-30 et ADR-33).
 *
 * Contrat commun aux adaptateurs : « enregistrement seul » (`record_only`, défaut, toujours actif),
 * KKiaPay, FedaPay et PayPal. Les adaptateurs sont écrits en phase 8 (plan §8.2) : seule l'interface est livrée ici.
 *
 * Règles pour tout adaptateur :
 *  - montants en XOF, entiers (aucun décimal, aucune autre devise) ;
 *  - aucune donnée de carte ou de compte ne transite ni n'est stockée par l'application ;
 *  - l'état d'un don ne change qu'après confirmation vérifiée côté serveur (signature du fournisseur), jamais sur la foi du navigateur ;
 *  - une passerelle externe n'est active que si elle est configurée ET activée (`besyp.donations.enabled_gateways`) ;
 *  - un échec de passerelle ou d'e-mail ne perd jamais l'enregistrement du don.
 */
interface PaymentGateway
{
    public const CURRENCY = 'XOF';

    public function key(): DonationGateway;

    /** Vrai si la passerelle peut recevoir des dons (configurée et activée). `record_only` renvoie toujours vrai. */
    public function isEnabled(): bool;

    /** Démarre le paiement d'un don déjà enregistré (statut « en attente »). */
    public function initiate(Donation $donation): GatewayResult;

    /**
     * Traite la notification du fournisseur (webhook) après vérification de sa signature.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    public function handleNotification(array $payload, array $headers): GatewayResult;
}
