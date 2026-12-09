<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\TeamMember;

/** Équipe de direction : l'image d'une personne n'est publiée qu'avec son consentement daté. */
class Team extends ResourceManager
{
    protected function model(): string
    {
        return TeamMember::class;
    }

    protected function title(): string
    {
        return 'Équipe';
    }

    protected function singular(): string
    {
        return 'membre de l’équipe';
    }

    protected function notice(): string
    {
        return 'Ces fiches structurées sont conservées en base ; l’affichage public de cette rubrique reste le contenu des sections de page (Pages et sections, ADR-52).';
    }

    protected function searchable(): array
    {
        return ['display_name', 'role_title'];
    }

    protected function columns(): array
    {
        return [
            'role_title' => ['label' => 'Fonction', 'sort' => 'role_title', 'value' => fn (TeamMember $t) => $t->role_title],
            'display_name' => ['label' => 'Nom affiché', 'value' => fn (TeamMember $t) => $t->display_name ?? '—'],
            'consent' => ['label' => 'Consentement', 'badge' => fn (TeamMember $t) => $t->consent_obtained_at ? ['Daté', 'badge-ok'] : ['À obtenir', 'badge-warn']],
            'visible' => ['label' => 'Affichage', 'badge' => fn (TeamMember $t) => $t->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'role_title' => ['label' => 'Fonction', 'type' => 'text', 'required' => true],
            'display_name' => ['label' => 'Nom affiché', 'type' => 'text', 'max' => 120, 'help' => 'Laissez vide si la personne ne souhaite pas être nommée.'],
            'photo_media_id' => ['label' => 'Photo', 'type' => 'media'],
            'bio' => ['label' => 'Présentation', 'type' => 'textarea', 'rows' => 3, 'max' => 800],
            'consent_obtained_at' => ['label' => 'Date du consentement à la publication', 'type' => 'date'],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true];
    }
}
