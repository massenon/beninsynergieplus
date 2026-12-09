<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\PartnerCategory;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Partner;

/** Partenaires techniques et financiers. */
class Partners extends ResourceManager
{
    protected function model(): string
    {
        return Partner::class;
    }

    protected function title(): string
    {
        return 'Partenaires';
    }

    protected function singular(): string
    {
        return 'partenaire';
    }

    protected function notice(): string
    {
        return 'Ces fiches structurées sont conservées en base ; l’affichage public de cette rubrique reste le contenu des sections de page (Pages et sections, ADR-52).';
    }

    protected function searchable(): array
    {
        return ['name', 'url'];
    }

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Nom', 'sort' => 'name', 'value' => fn (Partner $p) => $p->name],
            'category' => ['label' => 'Catégorie', 'value' => fn (Partner $p) => $p->category?->label() ?? '—'],
            'position' => ['label' => 'Ordre', 'sort' => 'position', 'value' => fn (Partner $p) => (string) $p->position],
            'visible' => ['label' => 'Affichage', 'badge' => fn (Partner $p) => $p->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'max' => 190],
            'category' => ['label' => 'Catégorie', 'type' => 'select', 'options' => collect(PartnerCategory::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all()],
            'logo_media_id' => ['label' => 'Logo', 'type' => 'media'],
            'url' => ['label' => 'Site web', 'type' => 'text', 'max' => 255, 'rules' => ['url:http,https']],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true];
    }
}
