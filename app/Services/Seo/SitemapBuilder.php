<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Poster;
use App\Models\Setting;
use App\Services\Site\ContentReader;
use Illuminate\Support\Facades\Cache;

/**
 * sitemap.xml (SRS-SEO-10, plan 5.3) : pages indexables publiées, événements, articles, documents légaux, avec `lastmod`
 * réel, `priority` et `changefreq` issus des champs de la page, et sitemap d'images. Mis en cache, invalidé avec le contenu
 * (ContentReader::flush) : brouillons, pages noindex et publications programmées futures sont exclus.
 */
final class SitemapBuilder
{
    public function __construct(private readonly SeoBuilder $seo) {}

    public function xml(): string
    {
        return Cache::remember('sitemap.xml.v'.ContentReader::version(), 3600, fn (): string => $this->render($this->entries()));
    }

    /** @return list<array{loc: string, lastmod: ?string, priority: string, changefreq: string, images: list<string>}> */
    public function entries(): array
    {
        $entries = [];
        $media = $this->mediaIndex();
        $sectionDates = PageSection::query()->selectRaw('page_id, max(updated_at) as last')->groupBy('page_id')->pluck('last', 'page_id');

        foreach (Page::query()->published()->where('robots', 'like', 'index%')->where('slug', '!=', '404')->orderBy('id')->get() as $page) {
            $path = $page->canonical_path ?: $page->path();
            $last = max((string) $page->updated_at, (string) ($sectionDates[$page->id] ?? ''));
            $images = $this->imagesOf($page, $media);
            $entries[$this->seo->canonical($path)] = $this->entry($path, $last, $page->sitemap_priority !== null ? (string) $page->sitemap_priority : ($page->slug === '' ? '1.0' : '0.8'), $page->sitemap_changefreq ?: ($page->slug === '' ? 'weekly' : 'monthly'), $images);
        }
        foreach (Event::query()->published()->orderBy('position')->get() as $event) {
            $image = $this->mediaUrl($media, $event->og_image_media_id ?? $event->hero_media_id ?? $event->poster_media_id);
            $entries[$this->seo->canonical('/evenements/'.$event->slug)] = $this->entry('/evenements/'.$event->slug, (string) $event->updated_at, '0.6', 'monthly', $image === null ? [] : [$image]);
        }
        $articles = Article::query()->published()->orderByDesc('published_at')->get();
        foreach ($articles as $article) {
            $image = $this->mediaUrl($media, $article->og_image_media_id ?? $article->cover_media_id);
            $entries[$this->seo->canonical('/actualites/'.$article->slug)] = $this->entry('/actualites/'.$article->slug, (string) $article->updated_at, '0.6', 'monthly', $image === null ? [] : [$image]);
        }
        foreach (LegalDocument::query()->with('publishedVersion')->whereNotNull('published_version_id')->get() as $doc) {
            $entries[$this->seo->canonical('/'.$doc->slug)] = $this->entry('/'.$doc->slug, (string) ($doc->publishedVersion->published_at ?? $doc->updated_at), '0.3', 'yearly', []);
        }
        // Pages dédiées (vues Blade) : `lastmod` seulement s'il est connu, jamais une date fictive.
        $news = max((string) $articles->max('updated_at'), (string) Poster::query()->max('updated_at'));
        $entries[$this->seo->canonical('/actualites')] ??= $this->entry('/actualites', $news, '0.7', 'weekly', []);
        $entries[$this->seo->canonical('/contact')] ??= $this->entry('/contact', (string) Setting::query()->where('key', 'like', 'contact.%')->max('updated_at'), '0.5', 'yearly', []);

        return array_values($entries);
    }

    /**
     * @param  list<string>  $images
     * @return array{loc: string, lastmod: ?string, priority: string, changefreq: string, images: list<string>}
     */
    private function entry(string $path, string $last, string $priority, string $changefreq, array $images): array
    {
        return [
            'loc' => $this->seo->canonical($path),
            'lastmod' => $last !== '' ? date('Y-m-d', (int) strtotime($last)) : null,
            'priority' => number_format((float) $priority, 1, '.', ''),
            'changefreq' => $changefreq,
            'images' => $images,
        ];
    }

    /**
     * @param  list<array{loc: string, lastmod: ?string, priority: string, changefreq: string, images: list<string>}>  $entries
     */
    private function render(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach ($entries as $u) {
            $xml .= '<url><loc>'.e($u['loc']).'</loc>';
            if ($u['lastmod'] !== null) {
                $xml .= '<lastmod>'.$u['lastmod'].'</lastmod>';
            }
            $xml .= '<changefreq>'.$u['changefreq'].'</changefreq><priority>'.$u['priority'].'</priority>';
            foreach (array_slice($u['images'], 0, 50) as $image) {
                $xml .= '<image:image><image:loc>'.e($image).'</image:loc></image:image>';
            }
            $xml .= '</url>'."\n";
        }

        return $xml.'</urlset>'."\n";
    }

    /** @return array<int|string, Media> */
    private function mediaIndex(): array
    {
        $index = [];
        foreach (Media::query()->readyForPublic()->get() as $m) {
            $index[$m->id] = $m;
            $index[$m->directory.'/'.$m->base_name] = $m;
        }

        return $index;
    }

    /** @param  array<int|string, Media>  $media */
    private function mediaUrl(array $media, ?int $id): ?string
    {
        $m = $id === null ? null : ($media[$id] ?? null);
        if ($m === null) {
            return null;
        }
        $widths = array_map('intval', (array) $m->widths);

        return $this->seo->url('storage/'.$m->path($widths === [] ? null : max($widths)));
    }

    /**
     * Images d'une page : celles des sections (balisage conservé), limitées aux médias dont l'alt est validé.
     *
     * @param  array<int|string, Media>  $media
     * @return list<string>
     */
    private function imagesOf(Page $page, array $media): array
    {
        $urls = [];
        foreach ($page->sections()->where('is_visible', true)->get() as $section) {
            $html = (string) (($section->data['html'] ?? ''));
            preg_match_all('~<img\b[^>]*\ssrc="(?:\.?/)?assets/(site/)?img/([^"/?]+?)(?:-\d+)?\.[a-z0-9]+"~i', $html, $m, PREG_SET_ORDER);
            foreach ($m as $hit) {
                $row = $media['media/'.($hit[1] !== '' ? 'site/' : '').'img/'.$hit[2]] ?? null;
                if ($row !== null) {
                    $urls[] = $this->mediaUrl($media, $row->id);
                }
            }
        }

        return array_values(array_unique(array_filter($urls)));
    }
}
