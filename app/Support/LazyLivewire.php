<?php

declare(strict_types=1);

namespace App\Support;

use Livewire\Mechanisms\FrontendAssets\FrontendAssets;

/**
 * Livewire « à la demande » pour le site public (phase 9, NFR-PERF-07, ADR-72).
 *
 * Livewire embarque Alpine (≈ 300 Ko, ≈ 100 Ko compressés) et ne sert, côté public, qu'à `wire:navigate`. La balise officielle
 * est donc écrite inerte (`type="text/plain"`) : le navigateur ne la télécharge pas et ne l'exécute pas. `resources/js/public.js`
 * la rend active au premier signe d'activité du visiteur, ou après un moment d'inactivité (voir `armLivewire`).
 * Les attributs (`data-csrf`, `data-update-uri`, `data-module-url`, nonce) sont ceux que Livewire produit lui-même.
 */
final class LazyLivewire
{
    public static function scripts(): string
    {
        $html = FrontendAssets::scripts();

        return (string) preg_replace('/<script\b/', '<script type="text/plain" data-lw-lazy', $html, 1);
    }
}
