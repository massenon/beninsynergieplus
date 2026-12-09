<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Testimonial;
use Illuminate\Support\Str;

/** Témoignages : publiés seulement avec un consentement daté, signature anonyme par défaut. */
class Testimonials extends ResourceManager
{
    protected function model(): string
    {
        return Testimonial::class;
    }

    protected function title(): string
    {
        return 'Témoignages';
    }

    protected function singular(): string
    {
        return 'témoignage';
    }

    protected function notice(): string
    {
        return 'Ces fiches structurées sont conservées en base ; l’affichage public de cette rubrique reste le contenu des sections de page (Pages et sections, ADR-52).';
    }

    protected function searchable(): array
    {
        return ['quote', 'author_label', 'context'];
    }

    protected function columns(): array
    {
        return [
            'quote' => ['label' => 'Témoignage', 'value' => fn (Testimonial $t) => Str::limit($t->quote, 90)],
            'author_label' => ['label' => 'Signature', 'sort' => 'author_label', 'value' => fn (Testimonial $t) => $t->author_label],
            'consent' => ['label' => 'Consentement', 'badge' => fn (Testimonial $t) => $t->consent_confirmed_at ? ['Confirmé', 'badge-ok'] : ['À confirmer', 'badge-warn']],
            'visible' => ['label' => 'Affichage', 'badge' => fn (Testimonial $t) => $t->is_visible ? ['Affiché', 'badge-ok'] : ['Masqué', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'quote' => ['label' => 'Témoignage', 'type' => 'textarea', 'required' => true, 'rows' => 5, 'max' => 1500],
            'author_label' => ['label' => 'Signature', 'type' => 'text', 'required' => true, 'max' => 80, 'help' => 'Par défaut « Anonyme » : n’indiquez jamais d’information identifiante.'],
            'context' => ['label' => 'Contexte', 'type' => 'text', 'max' => 190],
            'consent_confirmed_at' => ['label' => 'Date du consentement', 'type' => 'date'],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affiché', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true, 'author_label' => 'Anonyme'];
    }
}
