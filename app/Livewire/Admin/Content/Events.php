<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\EventCategory;
use App\Enums\PublicationStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Événements (FRS événements) : publication, programmation, médias, éléments de programme, appels à l'action. */
class Events extends ResourceManager
{
    protected function model(): string
    {
        return Event::class;
    }

    protected function title(): string
    {
        return 'Événements';
    }

    protected function singular(): string
    {
        return 'événement';
    }

    protected function intro(): string
    {
        return 'Journées, festivals et rencontres affichés sur la page Événements, sur l’accueil (cartes « mis en avant », trois au maximum) et sur leur page détail. Ces fiches pilotent l’affichage du site public.';
    }

    protected function searchable(): array
    {
        return ['title', 'slug', 'summary'];
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(PublicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)],
            'category' => ['label' => 'Catégorie', 'options' => collect(EventCategory::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('category', $v)],
        ];
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Titre', 'sort' => 'title', 'value' => fn (Event $e) => $e->title],
            'category' => ['label' => 'Catégorie', 'value' => fn (Event $e) => $e->category->label()],
            'starts_at' => ['label' => 'Date', 'sort' => 'starts_at', 'value' => fn (Event $e) => $e->starts_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? '—'],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (Event $e) => [$e->status->label(), match ($e->status) {
                PublicationStatus::Published => 'badge-ok', PublicationStatus::Scheduled => 'badge-info', PublicationStatus::Draft => 'badge-warn', default => 'badge-neutral'
            }]],
        ];
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Titre', 'type' => 'text', 'required' => true, 'max' => 190],
            'slug' => ['label' => 'Adresse (slug)', 'type' => 'text', 'max' => 120, 'help' => 'Laissez vide pour la créer à partir du titre. Elle ne doit pas changer une fois l’événement publié.'],
            'category' => ['label' => 'Catégorie', 'type' => 'select', 'required' => true, 'options' => collect(EventCategory::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'tag_label' => ['label' => 'Étiquette', 'type' => 'text', 'max' => 60],
            'summary' => ['label' => 'Résumé (carte)', 'type' => 'textarea', 'rows' => 3, 'max' => 400],
            'lead' => ['label' => 'Introduction', 'type' => 'textarea', 'rows' => 3, 'max' => 1000],
            'body' => ['label' => 'Texte', 'type' => 'rich', 'max' => 60000],
            'agenda_items' => ['label' => 'Programme (titre sur la 1re ligne, puis un point par ligne)', 'type' => 'agenda', 'rows' => 5],
            'closing_quote' => ['label' => 'Citation de fin', 'type' => 'text', 'max' => 255],
            'cta' => ['label' => 'Boutons (un par ligne : texte | adresse | style)', 'type' => 'cta', 'rows' => 3, 'help' => 'Styles : violet, ink, line-ink.'],
            'starts_at' => ['label' => 'Début', 'type' => 'datetime'],
            'ends_at' => ['label' => 'Fin', 'type' => 'datetime', 'rules' => ['after_or_equal:form.starts_at']],
            'date_precision' => ['label' => 'Précision de la date', 'type' => 'select', 'required' => true, 'options' => ['none' => 'Aucune', 'year' => 'Année', 'day' => 'Jour']],
            'location' => ['label' => 'Lieu', 'type' => 'text', 'max' => 190],
            'is_recurring' => ['label' => 'Événement récurrent', 'type' => 'bool'],
            'is_featured' => ['label' => 'Mis en avant', 'type' => 'bool'],
            'card_media_id' => ['label' => 'Image de la carte', 'type' => 'media'],
            'hero_media_id' => ['label' => 'Image d’en-tête', 'type' => 'media'],
            'poster_media_id' => ['label' => 'Affiche', 'type' => 'media'],
            'status' => ['label' => 'Statut', 'type' => 'select', 'required' => true, 'options' => ['draft' => 'Brouillon', 'scheduled' => 'Programmé', 'published' => 'Publié', 'archived' => 'Archivé']],
            'published_at' => ['label' => 'Date de publication', 'type' => 'datetime', 'help' => 'Pour « Programmé » : le contenu apparaît à cette date.'],
        ];
    }

    protected function defaults(): array
    {
        return ['category' => 'health', 'date_precision' => 'none', 'status' => 'draft'];
    }

    protected function extraRules(?Model $model): array
    {
        return ['form.slug' => ['nullable', 'regex:/^[a-z0-9-]+$/', Rule::unique('events', 'slug')->ignore($model?->getKey())]];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['slug'] = $attrs['slug'] ?: Str::slug((string) $attrs['title']);

        return $attrs;
    }
}
