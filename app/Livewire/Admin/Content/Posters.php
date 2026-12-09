<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Poster;

/** Affiches de la page Actualités. */
class Posters extends ResourceManager
{
    protected function model(): string
    {
        return Poster::class;
    }

    protected function title(): string
    {
        return 'Actualités : affiches';
    }

    protected function singular(): string
    {
        return 'affiche';
    }

    protected function searchable(): array
    {
        return ['title', 'label'];
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Titre', 'sort' => 'title', 'value' => fn (Poster $p) => $p->title],
            'year' => ['label' => 'Année', 'sort' => 'year', 'value' => fn (Poster $p) => (string) ($p->year ?? '—')],
            'position' => ['label' => 'Ordre', 'sort' => 'position', 'value' => fn (Poster $p) => (string) $p->position],
            'visible' => ['label' => 'Affichage', 'badge' => fn (Poster $p) => $p->is_visible ? ['Affichée', 'badge-ok'] : ['Masquée', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Titre', 'type' => 'text', 'required' => true, 'max' => 190],
            'label' => ['label' => 'Étiquette', 'type' => 'text', 'max' => 60],
            'year' => ['label' => 'Année', 'type' => 'number', 'min' => 1990, 'maxvalue' => 2100],
            'media_id' => ['label' => 'Image', 'type' => 'media', 'required' => true],
            'link_url' => ['label' => 'Lien', 'type' => 'text', 'max' => 255],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affichée', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true];
    }
}
