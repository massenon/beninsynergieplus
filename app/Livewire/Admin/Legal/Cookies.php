<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Legal;

use App\Enums\CookieCategory;
use App\Enums\StorageType;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\CookieDefinition;

/**
 * LEG « Cookies » : inventaire des cookies et stockages posés par le site. Il ALIMENTE le tableau de la politique de cookies publiée
 * (App\Services\Legal\LegalBody). Lecture `settings.view`, écriture `settings.update`. État initial : `besyp-cookies` (stockage local, 12 mois).
 */
class Cookies extends ResourceManager
{
    protected function model(): string
    {
        return CookieDefinition::class;
    }

    protected function title(): string
    {
        return 'Cookies et stockages';
    }

    protected function singular(): string
    {
        return 'cookie ou stockage';
    }

    protected function intro(): string
    {
        return 'Ces lignes alimentent le tableau de la politique de cookies publiée. Le site public ne dépose aucun cookie : seul le choix du bandeau est mémorisé sur l’appareil. Ajoutez une ligne avant d’ajouter tout nouveau traceur.';
    }

    protected function visibleColumn(): ?string
    {
        return 'is_active';
    }

    protected function searchable(): array
    {
        return ['name', 'purpose'];
    }

    protected function useSoftDeletes(): bool
    {
        return false;
    }

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Nom', 'sort' => 'name', 'value' => fn (CookieDefinition $c) => $c->name],
            'purpose' => ['label' => 'Finalité', 'value' => fn (CookieDefinition $c) => $c->purpose],
            'type' => ['label' => 'Type', 'value' => fn (CookieDefinition $c) => $c->storage_type->label()],
            'category' => ['label' => 'Catégorie', 'badge' => fn (CookieDefinition $c) => [$c->category->label(), $c->category === CookieCategory::Necessary ? 'badge-ok' : 'badge-warn']],
            'duration' => ['label' => 'Durée', 'value' => fn (CookieDefinition $c) => $c->duration],
            'active' => ['label' => 'Politique', 'badge' => fn (CookieDefinition $c) => $c->is_active ? ['Listé', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'max' => 120],
            'purpose' => ['label' => 'Finalité', 'type' => 'text', 'required' => true, 'max' => 255],
            'storage_type' => ['label' => 'Type', 'type' => 'select', 'options' => collect(StorageType::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
            'category' => ['label' => 'Catégorie', 'type' => 'select', 'options' => collect(CookieCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
            'duration' => ['label' => 'Durée', 'type' => 'text', 'required' => true, 'max' => 60],
            'provider' => ['label' => 'Fournisseur', 'type' => 'text', 'max' => 120],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_active' => ['label' => 'Listé dans la politique', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_active' => true, 'storage_type' => 'cookie', 'category' => 'necessary'];
    }
}
