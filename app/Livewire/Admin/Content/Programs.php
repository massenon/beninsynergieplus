<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\ProgramKind;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Program;

/** Programmes et actions (axes, domaines, missions, outils). */
class Programs extends ResourceManager
{
    protected function model(): string
    {
        return Program::class;
    }

    protected function title(): string
    {
        return 'Programmes et actions';
    }

    protected function singular(): string
    {
        return 'programme';
    }

    protected function notice(): string
    {
        return 'Ces fiches structurées sont conservées en base. L’affichage public des programmes reste le contenu des sections de la page « Actions et programmes » (Pages et sections) : modifiez le texte visible là-bas (ADR-52).';
    }

    protected function searchable(): array
    {
        return ['title', 'subtitle', 'summary'];
    }

    protected function orderScope(): array
    {
        return ['kind'];
    }

    protected function filterDefs(): array
    {
        return ['kind' => ['label' => 'Type', 'options' => collect(ProgramKind::cases())->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all(), 'apply' => fn ($q, $v) => $q->where('kind', $v)]];
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Titre', 'sort' => 'title', 'value' => fn (Program $p) => $p->title],
            'kind' => ['label' => 'Type', 'sort' => 'kind', 'value' => fn (Program $p) => $p->kind->label()],
            'position' => ['label' => 'Ordre', 'sort' => 'position', 'value' => fn (Program $p) => (string) $p->position],
            'visible' => ['label' => 'Affichage', 'badge' => fn (Program $p) => $p->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'kind' => ['label' => 'Type', 'type' => 'select', 'required' => true, 'options' => collect(ProgramKind::cases())->mapWithKeys(fn ($k) => [$k->value => $k->label()])->all()],
            'title' => ['label' => 'Titre', 'type' => 'text', 'required' => true, 'max' => 190],
            'subtitle' => ['label' => 'Sous-titre', 'type' => 'text', 'max' => 255],
            'anchor' => ['label' => 'Ancre', 'type' => 'text', 'max' => 60, 'rules' => ['regex:/^[a-z0-9-]*$/']],
            'summary' => ['label' => 'Résumé', 'type' => 'textarea', 'rows' => 3, 'max' => 800],
            'body' => ['label' => 'Texte', 'type' => 'rich', 'max' => 60000],
            'items' => ['label' => 'Points (un par ligne)', 'type' => 'lines', 'rows' => 4],
            'media_id' => ['label' => 'Image', 'type' => 'media'],
            'cta_label' => ['label' => 'Texte du bouton', 'type' => 'text', 'max' => 80],
            'cta_url' => ['label' => 'Adresse du bouton', 'type' => 'text', 'max' => 255],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['kind' => 'axis', 'is_visible' => true];
    }
}
