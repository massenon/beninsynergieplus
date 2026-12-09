<?php

declare(strict_types=1);

namespace App\Services\Content;

use App\Enums\PublicationStatus;
use App\Models\Article;
use App\Models\Event;
use App\Models\Media;
use App\Models\Page;
use App\Models\Redirect;

/**
 * Indicateurs de contenu et de qualité du tableau de bord (plan 7.7) et « modifications non publiées » (plan 7.6).
 * Aucune donnée personnelle : seulement des comptages et des titres de contenus. Les chiffres sont ceux des listes filtrées correspondantes.
 */
final class ContentKpis
{
    /** @return array<string, array<string, int>> */
    public function counts(): array
    {
        $status = fn (string $model): array => [
            'published' => $model::query()->where('status', PublicationStatus::Published->value)->count(),
            'draft' => $model::query()->where('status', PublicationStatus::Draft->value)->count(),
            'scheduled' => $model::query()->where('status', PublicationStatus::Scheduled->value)->count(),
        ];

        return ['pages' => $status(Page::class), 'articles' => $status(Article::class), 'events' => $status(Event::class)];
    }

    /** @return array<string, int> */
    public function quality(): array
    {
        return [
            'media_missing_alt' => Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', '')->orWhereNull('title')->orWhere('title', ''))->count(),
            'media_to_check' => Media::query()->where('license_status', 'to_check')->count(),
            'pages_no_description' => Page::query()->where('status', 'published')->where(fn ($q) => $q->whereNull('seo_description')->orWhere('seo_description', ''))->count(),
            'articles_no_description' => Article::query()->where('status', 'published')->where(fn ($q) => $q->whereNull('meta_description')->orWhere('meta_description', ''))->count(),
            'events_no_image' => Event::query()->where('status', 'published')->whereNull('card_media_id')->count(),
            'redirects_active' => Redirect::query()->where('is_active', true)->count(),
        ];
    }

    /**
     * Contenus pas encore en ligne : brouillons et publications programmées (avec leur date).
     *
     * @return list<array{type: string, title: string, status: string, at: ?string, url: string}>
     */
    public function unpublished(int $limit = 12): array
    {
        $out = [];
        foreach ([[Page::class, 'Page', 'admin.pages.index'], [Article::class, 'Article', 'admin.articles.index'], [Event::class, 'Événement', 'admin.events.index']] as [$model, $type, $route]) {
            foreach ($model::query()->whereIn('status', ['draft', 'scheduled'])->orderByDesc('updated_at')->limit($limit)->get() as $row) {
                $out[] = ['type' => $type, 'title' => (string) $row->title, 'status' => $row->status->value, 'at' => $row->published_at?->timezone(config('app.timezone'))->format('d/m/Y H:i'), 'url' => route($route, ['q' => $row->title])];
            }
        }

        return array_slice($out, 0, $limit);
    }
}
