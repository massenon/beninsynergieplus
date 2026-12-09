<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Stat;

/** Chiffres des compteurs (accueil et « Qui sommes-nous »). Les valeurs calculées viennent des Paramètres (chiffres officiels). */
class Stats extends ResourceManager
{
    protected function model(): string
    {
        return Stat::class;
    }

    protected function title(): string
    {
        return 'Chiffres affichés';
    }

    protected function singular(): string
    {
        return 'chiffre';
    }

    protected function intro(): string
    {
        return 'Compteurs du site. Un chiffre lié à un réglage officiel (associations, membres, partenaires, années) se modifie dans Paramètres ; la valeur saisie ici sert de repli.';
    }

    protected function searchable(): array
    {
        return ['label', 'key'];
    }

    protected function orderScope(): array
    {
        return ['scope'];
    }

    protected function filterDefs(): array
    {
        return ['scope' => ['label' => 'Page', 'options' => ['home' => 'Accueil', 'about' => 'Qui sommes-nous'], 'apply' => fn ($q, $v) => $q->where('scope', $v)]];
    }

    protected function columns(): array
    {
        return [
            'label' => ['label' => 'Libellé', 'sort' => 'label', 'value' => fn (Stat $s) => $s->label],
            'scope' => ['label' => 'Page', 'value' => fn (Stat $s) => $s->scope === 'home' ? 'Accueil' : 'Qui sommes-nous'],
            'value' => ['label' => 'Valeur', 'sort' => 'value', 'value' => fn (Stat $s) => $s->computed_from ? $s->computed_from.' (réglage)' : (string) $s->value.$s->suffix],
            'visible' => ['label' => 'Affichage', 'badge' => fn (Stat $s) => $s->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'label' => ['label' => 'Libellé', 'type' => 'text', 'required' => true, 'max' => 120],
            'value' => ['label' => 'Valeur', 'type' => 'number', 'required' => true, 'null' => false, 'help' => 'Ignorée si le chiffre est lié à un réglage officiel.'],
            'suffix' => ['label' => 'Suffixe (ex. +)', 'type' => 'text', 'max' => 4],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    public function create(): void
    {
        $this->failure('Ajout impossible ici.', 'Les compteurs sont définis par le site ; modifiez leurs libellés et valeurs.');
    }
}
