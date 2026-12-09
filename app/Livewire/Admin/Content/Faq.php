<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\FaqGroup;
use App\Models\FaqItem;
use App\Support\Html\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

/** Questions fréquentes (FAQ de l'accueil et JSON-LD FAQPage). */
class Faq extends ResourceManager
{
    protected function model(): string
    {
        return FaqItem::class;
    }

    protected function title(): string
    {
        return 'Questions fréquentes';
    }

    protected function singular(): string
    {
        return 'question';
    }

    protected function searchable(): array
    {
        return ['question', 'answer'];
    }

    protected function orderScope(): array
    {
        return ['faq_group_id'];
    }

    protected function filterDefs(): array
    {
        return ['group' => ['label' => 'Groupe', 'options' => FaqGroup::query()->orderBy('label')->pluck('label', 'id')->map(fn ($l) => (string) $l)->all(), 'apply' => fn ($q, $v) => $q->where('faq_group_id', (int) $v)]];
    }

    protected function columns(): array
    {
        return [
            'question' => ['label' => 'Question', 'sort' => 'question', 'value' => fn (FaqItem $i) => $i->question],
            'group' => ['label' => 'Groupe', 'value' => fn (FaqItem $i) => $i->group?->label ?? '—'],
            'position' => ['label' => 'Ordre', 'sort' => 'position', 'value' => fn (FaqItem $i) => (string) $i->position],
            'visible' => ['label' => 'Affichage', 'badge' => fn (FaqItem $i) => $i->is_visible ? ['Affichée', 'badge-ok'] : ['Masquée', 'badge-neutral']],
        ];
    }

    protected function fields(): array
    {
        return [
            'faq_group_id' => ['label' => 'Groupe', 'type' => 'select', 'required' => true, 'cast_int' => true, 'options' => fn () => FaqGroup::query()->orderBy('label')->pluck('label', 'id')->map(fn ($l) => (string) $l)->all()],
            'question' => ['label' => 'Question', 'type' => 'text', 'required' => true],
            'answer' => ['label' => 'Réponse', 'type' => 'rich', 'required' => true, 'max' => 5000],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
            'is_visible' => ['label' => 'Affichée', 'type' => 'bool', 'default' => true],
        ];
    }

    protected function defaults(): array
    {
        return ['is_visible' => true, 'faq_group_id' => (string) (FaqGroup::query()->orderBy('id')->value('id') ?? '')];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['answer'] = HtmlSanitizer::rich((string) $attrs['answer']);

        return $attrs;
    }
}
