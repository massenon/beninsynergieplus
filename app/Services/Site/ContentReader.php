<?php

declare(strict_types=1);

namespace App\Services\Site;

use App\Models\Article;
use App\Models\CookieDefinition;
use App\Models\DonationFund;
use App\Models\Event;
use App\Models\FaqItem;
use App\Models\LegalDocument;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Poster;
use App\Models\Redirect;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Models\Stat;
use App\Support\Figures;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Lecture du contenu public (SRS : objets de lecture, cache versionné).
 * Les résultats sont des tableaux simples (sérialisables) ; le cache est invalidé en bloc par `flush()`,
 * appelé à chaque enregistrement d'un modèle de contenu (voir AppServiceProvider).
 */
final class ContentReader
{
    private const VERSION_KEY = 'content.version';

    /** Forme des tableaux mis en cache : à incrémenter quand elle change (évite de relire un cache d'un déploiement précédent). */
    private const SHAPE = 5;

    /** Blocs partagés par les pages détail d'événement (même balisage que sur « Qui sommes-nous »). */
    private const SHARED_SECTIONS = ['about.section.08', 'about.section.09'];

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 1) + 1);
    }

    public static function version(): int
    {
        return (int) Cache::get(self::VERSION_KEY, 1);
    }

    /**
     * Valeur mise en cache sous la version courante du contenu. Le résultat est enveloppé : `Cache::remember` ne retient pas
     * `null`, or « page introuvable » est un résultat fréquent (chaque lecture refaisait alors sa requête SQL, phase 9).
     */
    public function cached(string $key, callable $resolver): mixed
    {
        $version = (int) Cache::get(self::VERSION_KEY, 1);
        $full = 'content.s'.self::SHAPE.".v{$version}.{$key}";
        $hit = Cache::get($full);
        if (is_array($hit) && array_key_exists('v', $hit) && count($hit) === 1) {
            return $hit['v'];
        }
        $value = $resolver();
        Cache::put($full, ['v' => $value], 3600);

        return $value;
    }

    private function remember(string $key, callable $resolver): mixed
    {
        return $this->cached($key, $resolver);
    }

    /** Adresses des réseaux sociaux visibles (JSON-LD `sameAs`). @return list<string> */
    public function socialUrls(): array
    {
        return $this->cached('social.urls', fn (): array => SocialLink::query()->where('is_visible', true)->orderBy('position')->pluck('url')->map(fn ($u): string => (string) $u)->all());
    }

    /** @var array<int, array<string, mixed>>|null index des médias (attributs bruts) pour la durée de la requête */
    private ?array $mediaIndex = null;

    /**
     * Tous les médias non supprimés, indexés par identifiant (une seule requête, mise en cache) : évite une requête par image
     * affichée (N+1, phase 9). Attributs bruts seulement : `cache.serializable_classes` interdit de relire un modèle sérialisé.
     *
     * @return array<int, array<string, mixed>>
     */
    private function mediaIndex(): array
    {
        return $this->mediaIndex ??= $this->cached('media.index', fn (): array => Media::query()->get()->mapWithKeys(fn (Media $m): array => [(int) $m->id => $m->getAttributes()])->all());
    }

    /** Média par identifiant (image sociale, SEO). */
    public function media(?int $id): ?Media
    {
        $attributes = $id === null ? null : ($this->mediaIndex()[$id] ?? null);

        return $attributes === null ? null : (new Media)->newFromBuilder($attributes);
    }

    /** Fonds de don actifs, dans l'ordre d'affichage du formulaire. @return Collection<int, DonationFund> */
    public function donationFunds(): Collection
    {
        return DonationFund::hydrate($this->cached('donation.funds', fn (): array => DonationFund::query()->where('is_active', true)->orderBy('position')->get()->map(fn (DonationFund $f): array => $f->getAttributes())->all()));
    }

    /** Inventaire des cookies actifs (tableau de la politique de cookies). @return list<CookieDefinition> */
    public function cookieDefinitions(): array
    {
        return CookieDefinition::hydrate($this->cached('cookie.definitions', fn (): array => CookieDefinition::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get()->map(fn (CookieDefinition $c): array => $c->getAttributes())->all()))->all();
    }

    /** Redirections actives, indexées par chemin de départ : [id, statut, destination]. @return array<string, array{id: int, status: int, to: string}> */
    public function redirectRules(): array
    {
        return $this->cached('redirects', fn (): array => Redirect::query()->where('is_active', true)->get(['id', 'from_path', 'to_path', 'status_code'])
            ->mapWithKeys(fn (Redirect $r): array => [(string) $r->from_path => ['id' => (int) $r->id, 'status' => (int) $r->status_code, 'to' => (string) $r->to_path]])->all());
    }

    public function rewriter(): HtmlRewriter
    {
        /** @var array{media: array<string, array{alt: ?string, title: ?string}>, events: array<string, string>} $maps */
        $maps = $this->remember('maps', function (): array {
            $media = [];
            foreach ($this->mediaIndex() as $m) {
                $media[$m['directory'].'/'.$m['base_name']] = ['alt' => $m['alt'], 'title' => $m['title']];
            }
            $events = Event::query()->published()->pluck('slug', 'slug')->all();

            return ['media' => $media, 'events' => $events];
        });

        // Adresses relatives (« /storage ») : le contenu mis en cache ne doit jamais contenir l'hôte de la requête qui l'a produit
        return new HtmlRewriter($maps['media'], $maps['events'], '/storage');
    }

    /**
     * Page de contenu publiée.
     *
     * @return array<string, mixed>|null
     */
    public function page(string $slug): ?array
    {
        return $this->remember("page.{$slug}", function () use ($slug): ?array {
            $page = Page::query()->published()->where('slug', $slug)->first();

            return $page === null ? null : $this->buildPage($page);
        });
    }

    /** Aperçu d'une page quel que soit son statut (lien signé de l'administration) : jamais mis en cache. @return array<string, mixed>|null */
    public function previewPage(int $id): ?array
    {
        $page = Page::query()->find($id);

        return $page === null ? null : $this->buildPage($page);
    }

    /** @return array<string, mixed> */
    private function buildPage(Page $page): array
    {
        return [
            'slug' => $page->slug,
            'name' => (string) Figures::inject($page->breadcrumb_label ?: $page->title),
            'title' => (string) Figures::inject($page->seo_title ?: $page->title),
            'has_seo_title' => filled($page->seo_title),
            'description' => (string) Figures::inject((string) $page->seo_description),
            'og_title' => (string) Figures::inject((string) $page->og_title),
            'og_description' => (string) Figures::inject((string) $page->og_description),
            'og_media_id' => $page->og_image_media_id ?? $page->hero_media_id,
            'canonical_path' => $page->canonical_path,
            'updated_at' => $page->updated_at?->toIso8601String(),
            'robots' => $page->robots ?: 'index,follow,max-image-preview:large',
            'family' => $page->template === 'site' ? 'site' : 'refonte',
            'faq' => $page->slug === '' ? $this->faq('home') : [],
            'h1' => $page->h1,
            'sections' => $this->sections($page->sections()->where('is_visible', true)->get()->all()),
        ];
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
            $stored = (string) ($data['html'] ?? '');
            // Sections pilotées par les fiches (programmes, équipe, partenaires, témoignages, événements) : bloc répétitif régénéré
            $generated = app(DynamicSections::class)->apply($section->source_key, $stored);
            if ($generated === null) {
                continue;
            }
            $html = (string) Figures::inject($generated);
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
                'seo_title' => (string) Figures::inject($e->seo_title ?: $e->title.' | BESYP'),
                'seo_description' => (string) Figures::inject((string) ($e->seo_description ?: $e->summary)),
                'og_title' => (string) Figures::inject((string) $e->og_title),
                'og_description' => (string) Figures::inject((string) $e->og_description),
                'og_media_id' => $e->og_image_media_id ?? $e->hero_media_id ?? $e->poster_media_id,
                'starts_at' => $e->starts_at?->toIso8601String(),
                'ends_at' => $e->ends_at?->toIso8601String(),
                'location' => $e->location,
                'updated_at' => $e->updated_at?->toIso8601String(),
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
        $m = $this->media($mediaId);
        if ($m === null) {
            return null;
        }

        return [
            'base' => '/storage/'.$m->directory.'/'.$m->base_name,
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

    /**
     * Questions fréquentes visibles d'un groupe (affichées dans la page ET reprises par le JSON-LD FAQPage).
     *
     * @return list<array{question: string, answer: string}>
     */
    public function faq(string $group): array
    {
        return $this->remember("faq.{$group}", fn (): array => FaqItem::query()
            ->whereHas('group', fn ($q) => $q->where('key', $group))
            ->where('is_visible', true)->orderBy('position')->get()
            ->map(fn (FaqItem $i): array => ['question' => (string) Figures::inject($i->question), 'answer' => (string) Figures::inject($i->answer)])->all());
    }

    /** @return array{key: string, title: string, h1: string, description: string, body: string, effective_at: ?string, updated_at: ?string}|null */
    public function legal(string $slug): ?array
    {
        return $this->remember("legal.{$slug}", function () use ($slug): ?array {
            $doc = LegalDocument::query()->with('publishedVersion')->where('slug', $slug)->first();
            $version = $doc?->publishedVersion;
            if ($doc === null || $version === null) {
                return null;
            }

            return [
                'key' => (string) $doc->key,
                'title' => (string) Figures::inject($doc->title), 'h1' => (string) Figures::inject((string) ($doc->h1 ?: $doc->title)), 'description' => (string) Figures::inject((string) $doc->description),
                'body' => $this->rewriter()->rewrite((string) Figures::inject((string) $version->body)),
                'effective_at' => $version->effective_at?->toDateString(),
                'updated_at' => ($version->published_at ?? $doc->updated_at)?->toIso8601String(),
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

    /** Valeur d'un réglage public (cache de la requête suffisant : les réglages sont peu nombreux). */
    /**
     * Liens d'un menu (en-tête, bouton d'action, pied de page) lus dans `navigation_items`, en ordre, masqués exclus.
     *
     * @return list<array{label: string, href: string, path: string, external: bool}>
     */
    public function navigation(string $menu): array
    {
        $all = $this->cached('nav.all', function (): array {
            $menus = [];
            foreach (NavigationItem::query()->where('is_visible', true)->orderBy('position')->orderBy('id')->get() as $n) {
                $url = (string) $n->url;
                $external = (bool) preg_match('~^https?://~i', $url);
                $menu = $n->getAttribute('menu');
                $menus[$menu instanceof \BackedEnum ? (string) $menu->value : (string) $menu][] = ['label' => $n->label, 'href' => $url.($n->anchor ? '#'.$n->anchor : ''), 'path' => $external ? '' : $url, 'external' => $external];
            }

            return $menus;
        });

        return $all[$menu] ?? [];
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}
