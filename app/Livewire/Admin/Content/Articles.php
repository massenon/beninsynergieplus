<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Enums\PublicationStatus;
use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Actualités : articles (catégories, image, SEO, FAQ, sources). */
class Articles extends ResourceManager
{
    protected function model(): string
    {
        return Article::class;
    }

    protected function title(): string
    {
        return 'Actualités : articles';
    }

    protected function singular(): string
    {
        return 'article';
    }

    protected function intro(): string
    {
        return 'Articles de la page Actualités. Le titre de référencement et la description (JSON-LD « Article » inclus) se règlent aussi dans Référencement.';
    }

    protected function searchable(): array
    {
        return ['title', 'slug', 'excerpt', 'author_name'];
    }

    protected function filterDefs(): array
    {
        return [
            'status' => ['label' => 'Statut', 'options' => collect(PublicationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all(), 'apply' => fn ($q, $v) => $q->where('status', $v)],
            'category' => ['label' => 'Catégorie', 'options' => ArticleCategory::query()->orderBy('position')->pluck('name', 'id')->map(fn ($n) => (string) $n)->all(), 'apply' => fn ($q, $v) => $q->where('category_id', (int) $v)],
        ];
    }

    protected function columns(): array
    {
        return [
            'title' => ['label' => 'Titre', 'sort' => 'title', 'value' => fn (Article $a) => $a->title],
            'category' => ['label' => 'Catégorie', 'value' => fn (Article $a) => $a->category?->name ?? '—'],
            'published_at' => ['label' => 'Publication', 'sort' => 'published_at', 'value' => fn (Article $a) => $a->published_at?->timezone(config('app.timezone'))->format('d/m/Y') ?? '—'],
            'status' => ['label' => 'Statut', 'sort' => 'status', 'badge' => fn (Article $a) => [$a->status->label(), match ($a->status) {
                PublicationStatus::Published => 'badge-ok', PublicationStatus::Scheduled => 'badge-info', PublicationStatus::Draft => 'badge-warn', default => 'badge-neutral'
            }]],
        ];
    }

    protected function defaultSort(): string
    {
        return 'published_at';
    }

    protected function fields(): array
    {
        return [
            'title' => ['label' => 'Titre', 'type' => 'text', 'required' => true, 'max' => 190],
            'slug' => ['label' => 'Adresse (slug)', 'type' => 'text', 'max' => 190, 'help' => 'Laissez vide pour la créer à partir du titre.'],
            'category_id' => ['label' => 'Catégorie', 'type' => 'select', 'cast_int' => true, 'options' => fn () => ArticleCategory::query()->orderBy('position')->pluck('name', 'id')->map(fn ($n) => (string) $n)->all(), 'rules' => ['nullable']],
            'excerpt' => ['label' => 'Chapeau', 'type' => 'textarea', 'rows' => 3, 'max' => 600],
            'body' => ['label' => 'Texte', 'type' => 'rich', 'max' => 120000],
            'author_name' => ['label' => 'Auteur', 'type' => 'text', 'max' => 120],
            'reading_time' => ['label' => 'Temps de lecture', 'type' => 'text', 'max' => 20],
            'cover_media_id' => ['label' => 'Image principale', 'type' => 'media'],
            'image_alt' => ['label' => 'Texte alternatif de l’image (si différent du média)', 'type' => 'text', 'max' => 255],
            'meta_title' => ['label' => 'Titre de référencement', 'type' => 'text', 'max' => 190],
            'meta_description' => ['label' => 'Description de référencement', 'type' => 'textarea', 'rows' => 2, 'max' => 320],
            'faq' => ['label' => 'Questions fréquentes (question sur une ligne, réponse sous elle, ligne vide entre deux)', 'type' => 'faq', 'rows' => 6],
            'sources' => ['label' => 'Sources (une par ligne)', 'type' => 'lines', 'rows' => 3],
            'status' => ['label' => 'Statut', 'type' => 'select', 'required' => true, 'options' => ['draft' => 'Brouillon', 'scheduled' => 'Programmé', 'published' => 'Publié', 'archived' => 'Archivé']],
            'published_at' => ['label' => 'Date de publication', 'type' => 'datetime', 'help' => 'Pour « Programmé » : l’article apparaît à cette date.'],
        ];
    }

    protected function defaults(): array
    {
        return ['status' => 'draft'];
    }

    protected function extraRules(?Model $model): array
    {
        return ['form.slug' => ['nullable', 'regex:/^[a-z0-9-]+$/', Rule::unique('articles', 'slug')->ignore($model?->getKey())]];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['slug'] = $attrs['slug'] ?: Str::slug((string) $attrs['title']);

        return $attrs;
    }

    /** Un article importé est en Markdown : l'éditeur le reçoit converti en HTML (il sera enregistré en HTML). */
    protected function toForm(Model $model): array
    {
        $form = parent::toForm($model);
        $body = (string) $model->body;
        if ($body !== '' && preg_match('~<(p|h[2-4]|ul|ol|blockquote)\b~i', $body) !== 1) {
            $form['body'] = Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
        }

        return $form;
    }
}
