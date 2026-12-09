<?php

declare(strict_types=1);

namespace App\Services\Donations;

use App\Enums\DonationGateway;
use App\Models\Donation;

/**
 * Interface de passerelle de paiement (décisions D-06 / D-14, ADR-30, ADR-33 et ADR-47).
 *
 * Contrat commun aux adaptateurs : « enregistrement seul » (`record_only`, défaut, toujours actif),
 * KKiaPay, FedaPay et PayPal (squelettes NON actifs, phase 6).
 *
 * Règles pour tout adaptateur :
 *  - montants en XOF, entiers (aucun décimal, aucune autre devise) ;
 *  - aucune donnée de carte ou de compte ne transite ni n'est stockée par l'application ;
 *  - l'état d'un don ne change qu'après confirmation vérifiée côté serveur (signature du fournisseur), jamais sur la foi du navigateur ;
 *  - une passerelle externe n'est active que si elle est configurée ET activée (`besyp.donations.enabled_gateways`) ;
 *  - un échec de passerelle ou d'e-mail ne perd jamais l'enregistrement du don ;
 *  - aucun secret en dur : les clés viennent de `config('besyp.donations.gateways.*')` (.env).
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
     * Vérifie la signature d'un webhook sur le CORPS BRUT reçu (HMAC ou appel de vérification selon le fournisseur).
     *
     * @param  array<string, string>  $headers  en-têtes en minuscules
     */
    public function verifySignature(string $rawBody, array $headers): bool;

    /**
     * Traite la notification du fournisseur (webhook) APRÈS vérification de sa signature.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $headers
     */
    public function handleNotification(array $payload, array $headers): GatewayResult;
}
