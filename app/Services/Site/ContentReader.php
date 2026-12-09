<?php

declare(strict_types=1);

namespace App\Services\Site;

use App\Models\Article;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Poster;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\Stat;
use App\Support\Figures;
use Illuminate\Support\Facades\Cache;

/**
 * Lecture du contenu public (SRS : objets de lecture, cache versionné).
 * Les résultats sont des tableaux simples (sérialisables) ; le cache est invalidé en bloc par `flush()`,
 * appelé à chaque enregistrement d'un modèle de contenu (voir AppServiceProvider).
 */
final class ContentReader
{
    private const VERSION_KEY = 'content.version';

    /** Blocs partagés par les pages détail d'événement (même balisage que sur « Qui sommes-nous »). */
    private const SHARED_SECTIONS = ['about.section.08', 'about.section.09'];

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }

    private function remember(string $key, callable $resolver): mixed
    {
        $version = (int) Cache::get(self::VERSION_KEY, 1);

        return Cache::remember("content.v{$version}.{$key}", 3600, $resolver);
    }

    public function rewriter(): HtmlRewriter
    {
        /** @var array{media: array<string, array{alt: ?string, title: ?string}>, events: array<string, string>} $maps */
        $maps = $this->remember('maps', function (): array {
            $media = [];
            foreach (Media::query()->get(['directory', 'base_name', 'alt', 'title']) as $m) {
                $media[$m->directory.'/'.$m->base_name] = ['alt' => $m->alt, 'title' => $m->title];
            }
            $events = Event::query()->published()->pluck('slug', 'slug')->all();

            return ['media' => $media, 'events' => $events];
        });

        return new HtmlRewriter($maps['media'], $maps['events'], rtrim(asset('storage'), '/'));
    }

    /**
     * Page de contenu publiée.
     *
     * @return array{title: string, description: string, robots: string, family: string, h1: ?string, sections: list<array{tag: string, html: string}>}|null
     */
    public function page(string $slug): ?array
    {
        return $this->remember("page.{$slug}", function () use ($slug): ?array {
            $page = Page::query()->published()->where('slug', $slug)->first();

            return $page === null ? null : [
                'title' => (string) Figures::inject($page->seo_title ?: $page->title),
                'description' => (string) Figures::inject((string) $page->seo_description),
                'robots' => $page->robots ?: 'index,follow,max-image-preview:large',
                'family' => $page->template === 'site' ? 'site' : 'refonte',
                'h1' => $page->h1,
                'sections' => $this->sections($page->sections()->where('is_visible', true)->get()->all()),
            ];
        });
    }

    /**
     * @param  list<PageSection>  $sections
     * @return list<array{tag: string, html: string}>
     */
    private function sections(array $sections): array
    {
        $rewriter = $this->rewriter();
        $out = [];
        foreach ($sections as $section) {
            $data = $section->data;
            $html = (string) Figures::inject((string) ($data['html'] ?? ''));
            if ($section->type->value === 'counters') {
                $html = $this->counters($html, str_starts_with((string) $section->source_key, 'home.') ? 'home' : 'about');
            }
            $attrs = (array) ($data['wrapper']['attrs'] ?? []);
            if ($section->anchor) {
                $attrs = ['id' => $section->anchor] + $attrs;
            }
            $tag = '<section';
            if (($data['wrapper']['class'] ?? '') !== '') {
                $tag .= ' class="'.e($data['wrapper']['class']).'"';
            }
            foreach ($attrs as $name => $value) {
                $tag .= ' '.e($name).($value === '' ? '' : '="'.e($value).'"');
            }
            $out[] = ['tag' => $tag.'>', 'html' => $rewriter->rewrite($html)];
        }

        return $out;
    }

    /** Chiffres officiels lus dans Stat/Setting (50 associations, 2010, années calculées). */
    private function counters(string $html, string $scope): string
    {
        $stats = Stat::query()->visible()->where('scope', $scope)->orderBy('position')->get();
        if ($stats->isEmpty()) {
            return $html;
        }
        if ($scope === 'home') {
            $items = '';
            foreach ($stats as $stat) {
                $items .= '<div><strong>'.number_format($stat->displayValue(), 0, '.', ',').e((string) $stat->suffix).'</strong><span>'.e($stat->label).'</span></div>';
            }

            return (string) preg_replace('~(<div class="counters reveal">).*?(</div></div>)$~s', '$1'.addcslashes($items, '\\$').'$2', $html);
        }
        // Page « Qui sommes-nous » : une boîte <dd> par statistique, dans l'ordre de `position`.
        $i = 0;

        return (string) preg_replace_callback('~(<dd\b[^>]*>)(.*?)(</dd>)~s', function (array $m) use ($stats, &$i): string {
            $stat = $stats[$i++] ?? null;
            if ($stat === null) {
                return $m[0];
            }
            $value = $stat->displayValue();
            if ($stat->key === 'founded') {
                return $m[1].$value.$m[3];
            }
            $suffix = (string) $stat->suffix;
            $attr = $suffix !== '' ? ' data-suffix="'.e($suffix).'"' : '';
            $text = $stat->key === 'members' ? number_format($value, 0, ',', "\u{202F}") : (string) $value;

            return $m[1].'<span data-count="'.$value.'"'.$attr.'>'.$text.e($suffix).'</span>'.$m[3];
        }, $html);
    }

    /**
     * Blocs partagés (appel à soutenir + contact) repris des pages existantes.
     *
     * @return list<array{tag: string, html: string}>
     */
    public function sharedSections(): array
    {
        return $this->remember('shared', fn (): array => $this->sections(PageSection::query()->whereIn('source_key', self::SHARED_SECTIONS)->orderBy('source_key')->get()->all()));
    }

    /** @return list<array<string, mixed>> */
    public function events(): array
    {
        return $this->remember('events', fn (): array => Event::query()->published()->orderBy('position')->get()->map(fn (Event $e): array => $this->eventCard($e))->all());
    }

    /** @return array<string, mixed>|null */
    public function event(string $slug): ?array
    {
        return $this->remember("event.{$slug}", function () use ($slug): ?array {
            $e = Event::query()->published()->where('slug', $slug)->first();
            if ($e === null) {
                return null;
            }
            $rewriter = $this->rewriter();
            $body = str_replace('<!--agenda-->', $this->agenda($e), (string) Figures::inject((string) $e->body));

            return $this->eventCard($e) + [
                'lead' => Figures::inject($e->lead),
                'body' => $rewriter->rewrite($body),
                'closing_quote' => Figures::inject($e->closing_quote),
                'cta' => collect((array) $e->cta)->map(fn (array $c): array => [
                    'label' => (string) $c['label'], 'url' => (string) $c['url'], 'style' => (string) ($c['style'] ?? 'ink'),
                ])->all(),
                'seo_title' => (string) Figures::inject($e->seo_title ?: $e->title),
                'seo_description' => (string) Figures::inject((string) ($e->seo_description ?: $e->summary)),
                'poster' => $this->image($e->poster_media_id ?? $e->hero_media_id),
            ];
        });
    }

    /** @return array<string, mixed> */
    private function eventCard(Event $e): array
    {
        return [
            'slug' => $e->slug,
            'title' => (string) Figures::inject($e->title),
            'tag_label' => $e->tag_label,
            'summary' => Figures::inject($e->summary),
            'card' => $this->image($e->card_media_id),
            'category' => $e->category->value,
        ];
    }

    private function agenda(Event $e): string
    {
        $agenda = (array) $e->agenda_items;
        if (empty($agenda['items'])) {
            return '';
        }
        $li = collect($agenda['items'])->map(fn ($i): string => '<li>'.e((string) $i).'</li>')->implode('');

        return '<h3 class="mt-8">'.e((string) ($agenda['title'] ?? '')).'</h3><ul class="tick mt-4 grid gap-3 text-lg text-muted">'.$li.'</ul>';
    }

    /** @return array{base: string, ext: string, widths: list<int>, width: ?int, height: ?int, alt: string, title: string}|null */
    public function image(?int $mediaId): ?array
    {
        $m = $mediaId === null ? null : Media::query()->find($mediaId);
        if ($m === null) {
            return null;
        }

        return [
            'base' => rtrim(asset('storage'), '/').'/'.$m->directory.'/'.$m->base_name,
            'ext' => $m->extension,
            'widths' => array_map('intval', (array) $m->widths),
            'width' => $m->width, 'height' => $m->height,
            'alt' => (string) $m->alt, 'title' => (string) $m->title,
        ];
    }

    /** @return list<array<string, mixed>> */
    public function posters(): array
    {
        return $this->remember('posters', fn (): array => Poster::query()->visible()->orderBy('position')->get()->map(fn (Poster $p): array => [
            'title' => $p->title, 'label' => $p->label, 'year' => $p->year, 'link_url' => $p->link_url, 'image' => $this->image($p->media_id),
        ])->all());
    }

    /** @return array{title: string, h1: string, description: string, body: string, effective_at: ?string}|null */
    public function legal(string $slug): ?array
    {
        return $this->remember("legal.{$slug}", function () use ($slug): ?array {
            $doc = LegalDocument::query()->with('publishedVersion')->where('slug', $slug)->first();
            $version = $doc?->publishedVersion;
            if ($doc === null || $version === null) {
                return null;
            }

            return [
                'title' => (string) Figures::inject($doc->title), 'h1' => (string) Figures::inject((string) ($doc->h1 ?: $doc->title)), 'description' => (string) Figures::inject((string) $doc->description),
                'body' => $this->rewriter()->rewrite((string) Figures::inject((string) $version->body)),
                'effective_at' => $version->effective_at?->toDateString(),
            ];
        });
    }

    /** @return list<array<string, mixed>> */
    public function articles(): array
    {
        return $this->remember('articles', fn (): array => Article::query()->published()->orderByDesc('published_at')->get()->map(fn (Article $a): array => [
            'slug' => $a->slug, 'title' => $a->title, 'excerpt' => $a->excerpt, 'published_at' => $a->published_at?->toDateString(), 'cover' => $this->image($a->cover_media_id),
        ])->all());
    }

    public function redirectFor(string $path): ?Redirect
    {
        return Redirect::query()->where('is_active', true)->where('from_path', '/'.trim($path, '/'))->first();
    }

    /** Valeur d'un réglage public (cache de la requête suffisant : les réglages sont peu nombreux). */
    public function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}
