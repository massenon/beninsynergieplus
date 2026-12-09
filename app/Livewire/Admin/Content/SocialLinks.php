<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\SocialLink;

/** Réseaux sociaux du pied de page (Paramètres : liens). */
class SocialLinks extends ResourceManager
{
    protected function model(): string
    {
        return SocialLink::class;
    }

    protected function title(): string
    {
        return 'Réseaux sociaux';
    }

    protected function singular(): string
    {
        return 'réseau social';
    }

    protected function searchable(): array
    {
        return ['network', 'label', 'url'];
    }

    protected function columns(): array
    {
        return [
            'label' => ['label' => 'Libellé', 'sort' => 'label', 'value' => fn (SocialLink $s) => $s->label],
            'network' => ['label' => 'Réseau', 'sort' => 'network', 'value' => fn (SocialLink $s) => $s->network],
            'url' => ['label' => 'Adresse', 'value' => fn (SocialLink $s) => $s->url],
            'visible' => ['label' => 'Affichage', 'badge' => fn (SocialLink $s) => $s->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'network' => ['label' => 'Réseau', 'type' => 'select', 'required' => true, 'options' => ['facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'x' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp']],
            'label' => ['label' => 'Libellé (lecteurs d’écran)', 'type' => 'text', 'required' => true, 'max' => 120],
            'url' => ['label' => 'Adresse', 'type' => 'text', 'required' => true, 'max' => 255, 'rules' => ['url:https,http']],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true, 'network' => 'facebook'];
    }
}
