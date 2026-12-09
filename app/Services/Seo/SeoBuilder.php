<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Media;
use App\Models\Setting;
use App\Models\SocialLink;
use App\Services\Site\ContentReader;
use Illuminate\Support\Str;

/**
 * Produit l'objet SeoData de chaque entité publique (page, événement, article, document légal, pages dédiées) : titre,
 * description, canonical, robots, Open Graph, Twitter, JSON-LD (SRS §8.1). Aucune vue n'écrit ses propres balises.
 */
final class SeoBuilder
{
    public const ROBOTS_INDEX = 'index,follow,max-image-preview:large';

    public const ROBOTS_NOINDEX = 'noindex,follow';

    public const SUFFIX = ' | BESYP';

    /** Suffixe de titre (réglage `seo.title_suffix`, « | BESYP » par défaut). */
    public static function suffix(): string
    {
        $v = Setting::get('seo.title_suffix');

        return is_string($v) && trim($v) !== '' ? ' '.ltrim($v) : self::SUFFIX;
    }

    public function __construct(private readonly ContentReader $reader, private readonly SocialImage $images) {}

    public static function base(): string
    {
        return rtrim((string) config('besyp.canonical_url'), '/');
    }

    public function url(string $path): string
    {
        return self::base().'/'.ltrim($path, '/');
    }

    /** @param  array<string, mixed>  $page  sortie de ContentReader::page() */
    public function page(array $page): SeoData
    {
        $slug = (string) $page['slug'];
        $path = $page['canonical_path'] ?: ($slug === '' ? '/' : '/'.$slug);
        $trail = $slug === '' ? [] : [['label' => (string) $page['name'], 'path' => $path]];
        $title = $page['has_seo_title'] ? (string) $page['title'] : $page['title'].self::suffix();
        $description = (string) $page['description'];
        $image = $this->images->forMedia($this->media($page['og_media_id'] ?? null), $title);
        $robots = $this->robots((string) $page['robots']);
        $extra = [];
        if ($page['faq'] !== []) {
            $extra[] = JsonLd::faq($page['faq']);
        }

        return $this->make(
            title: $title, description: $description, path: $path, robots: $robots, ogType: 'website',
            ogTitle: $page['og_title'] ?: $title, ogDescription: $page['og_description'] ?: $description, image: $image,
            trail: $trail, nodes: [JsonLd::webPage(self::base(), $this->url($path), $title, $description), ...$extra],
            modified: $page['updated_at'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $e  sortie de ContentReader::event()
     * @return array{0: SeoData, 1: list<array{label: string, path: string}>}
     */
    public function event(array $e): array
    {
        $path = '/evenements/'.$e['slug'];
        $trail = [['label' => 'Événements', 'path' => '/evenements'], ['label' => (string) $e['breadcrumb'], 'path' => $path]];
        $title = (string) $e['seo_title'];
        $description = (string) $e['seo_description'];
        $image = $this->images->forMedia($this->media($e['og_media_id'] ?? null), $title);
        $event = JsonLd::event(self::base(), [
            'url' => $this->url($path), 'name' => (string) $e['title'], 'description' => $description,
            'start' => $e['starts_at'] ?? null, 'end' => $e['ends_at'] ?? null, 'location' => $e['location'] ?? null, 'image' => $image['url'],
        ]);

        return [$this->make(
            title: $title, description: $description, path: $path, robots: self::ROBOTS_INDEX, ogType: 'website',
            ogTitle: $e['og_title'] ?: $title, ogDescription: $e['og_description'] ?: $description, image: $image,
            trail: $trail, nodes: [JsonLd::webPage(self::base(), $this->url($path), $title, $description), $event],
            modified: $e['updated_at'] ?? null,
        ), $trail];
    }

    /** @return array{0: SeoData, 1: list<array{label: string, path: string}>} */
    public function article(Article $article): array
    {
        $path = '/actualites/'.$article->slug;
        $trail = [['label' => 'Actualités', 'path' => '/actualites'], ['label' => Str::limit($article->title, 48), 'path' => $path]];
        $title = (string) ($article->meta_title ?: $article->title.self::suffix());
        $description = (string) ($article->meta_description ?: $article->excerpt);
        $media = $this->media($article->og_image_media_id ?? $article->cover_media_id);
        $image = $this->images->forMedia($media, $article->title);
        $faq = [];
        foreach ((array) $article->faq as $item) {
            $faq[] = ['question' => (string) ($item['question'] ?? ''), 'answer' => (string) ($item['answer'] ?? '')];
        }
        $article->loadMissing('category', 'tags');
        $nodes = [JsonLd::article(self::base(), [
            'url' => $this->url($path), 'headline' => $article->title, 'description' => $description, 'image' => $image['url'],
            'published' => $article->published_at?->toIso8601String(), 'modified' => $article->updated_at?->toIso8601String(),
            'author' => $article->author_name, 'section' => $article->category?->name, 'keywords' => $article->tags->pluck('name')->implode(', '),
        ])];
        if ($faqNode = JsonLd::faq($faq)) {
            $nodes[] = $faqNode;
        }

        return [$this->make(
            title: $title, description: $description, path: $path, robots: self::ROBOTS_INDEX, ogType: 'article',
            ogTitle: $title, ogDescription: $description, image: $image, trail: $trail, nodes: $nodes,
            published: $article->published_at?->toIso8601String(), modified: $article->updated_at?->toIso8601String(),
        ), $trail];
    }

    /**
     * @param  array<string, mixed>  $doc  sortie de ContentReader::legal()
     * @return array{0: SeoData, 1: list<array{label: string, path: string}>}
     */
    public function legal(array $doc, string $slug): array
    {
        $path = '/'.$slug;
        $trail = [['label' => (string) $doc['h1'], 'path' => $path]];
        $title = (string) $doc['title'];
        $description = (string) $doc['description'];

        return [$this->make(
            title: $title, description: $description, path: $path, robots: self::ROBOTS_INDEX, ogType: 'website',
            ogTitle: $title, ogDescription: $description, image: $this->images->default(), trail: $trail,
            nodes: [JsonLd::webPage(self::base(), $this->url($path), $title, $description)], modified: $doc['updated_at'] ?? null,
        ), $trail];
    }

    public function contact(): SeoData
    {
        $title = 'Contact BESYP : adresse, téléphone, e-mail et WhatsApp';
        $description = 'Écrire ou appeler BESYP : adresse du siège, téléphone, WhatsApp et e-mail.';

        return $this->make(
            title: $title, description: $description, path: '/contact', robots: self::ROBOTS_INDEX, ogType: 'website',
            ogTitle: $title, ogDescription: $description, image: $this->images->default(),
            trail: [['label' => 'Contact', 'path' => '/contact']], nodes: [JsonLd::contactPage(self::base(), $this->url('/contact'), 'Contact')],
        );
    }

    public function news(): SeoData
    {
        $title = 'Actualités de BESYP : articles et affiches des actions';
        $description = 'Actualités du réseau BESYP : articles et affiches des activités, formations et campagnes.';

        return $this->make(
            title: $title, description: $description, path: '/actualites', robots: self::ROBOTS_INDEX, ogType: 'website',
            ogTitle: $title, ogDescription: $description, image: $this->images->default(),
            trail: [['label' => 'Actualités', 'path' => '/actualites']], nodes: [JsonLd::webPage(self::base(), $this->url('/actualites'), 'Actualités', $description)],
        );
    }

    /** @param  list<array{label: string, path: string}>  $trail */
    public function make(string $title, string $description, string $path, string $robots, string $ogType, string $ogTitle, string $ogDescription, array $image, array $trail, array $nodes, ?string $published = null, ?string $modified = null): SeoData
    {
        if (trim($description) === '' && is_string($fallback = Setting::get('seo.default_description')) && $fallback !== '') {
            $description = $fallback;
            $ogDescription = $ogDescription !== '' ? $ogDescription : $fallback;
        }
        $base = self::base();
        $graph = [JsonLd::organization($this->organization()), JsonLd::website($base, 'BESYP')];
        if ($trail !== []) {
            $graph[] = JsonLd::breadcrumbs($base, $trail);
        }
        foreach ($nodes as $node) {
            if ($node !== null) {
                $graph[] = JsonLd::clean($node);
            }
        }

        return new SeoData(
            title: $title, description: $description, canonical: $this->canonical($path), robots: $robots, ogType: $ogType,
            ogTitle: $ogTitle, ogDescription: $ogDescription, image: $image['url'], imageWidth: $image['width'], imageHeight: $image['height'],
            imageAlt: $image['alt'], breadcrumbs: $trail, graph: $graph, publishedTime: $published, modifiedTime: $modified,
        );
    }

    /** Page non indexable (authentification, erreurs) : mêmes balises, aucune donnée structurée. */
    public function noindex(string $title, string $description = '', ?string $path = null): SeoData
    {
        $path ??= '/'.ltrim((string) request()->path(), '/');
        $image = $this->images->default();

        return new SeoData($title, $description, $this->canonical($path), 'noindex,nofollow,noarchive', 'website', $title, $description, $image['url'], $image['width'], $image['height'], $image['alt']);
    }

    /** Canonique absolue : jamais de paramètre de requête ni de double barre (SRS-SEO-03). */
    public function canonical(string $path): string
    {
        $path = '/'.trim((string) preg_replace('~[?#].*$~', '', $path), '/');

        return self::base().($path === '/' ? '/' : $path);
    }

    /** Normalise la directive robots : une page indexable reçoit toujours `max-image-preview:large`. */
    public function robots(string $robots): string
    {
        $robots = trim($robots) === '' ? self::ROBOTS_INDEX : preg_replace('~\s+~', '', $robots);
        if (str_starts_with((string) $robots, 'index') && ! str_contains((string) $robots, 'max-image-preview')) {
            $robots .= ',max-image-preview:large';
        }

        return (string) $robots;
    }

    /** @return array{name: string, alternate: string, url: string, logo: string, email: ?string, phone: ?string, address: ?string, same_as: list<string>} */
    public function organization(): array
    {
        $sameAs = [];
        foreach (SocialLink::query()->where('is_visible', true)->orderBy('position')->pluck('url') as $url) {
            // Une adresse de réseau sans chemin (« https://www.facebook.com/ ») n'identifie aucun profil : non émise.
            if (SocialImage::isAbsolute((string) $url) && trim((string) parse_url((string) $url, PHP_URL_PATH), '/') !== '') {
                $sameAs[] = (string) $url;
            }
        }
        foreach (['site.forum_url', 'site.alert_url'] as $key) {
            $url = (string) $this->reader->setting($key);
            if (SocialImage::isAbsolute($url)) {
                $sameAs[] = $url;
            }
        }

        return [
            'name' => (string) config('besyp.name'), 'alternate' => (string) config('besyp.short_name'), 'url' => self::base(),
            'logo' => self::base().'/icons/icon-512.png',
            'email' => (string) $this->reader->setting('contact.email'), 'phone' => (string) $this->reader->setting('contact.phone_1'),
            'address' => (string) $this->reader->setting('contact.address'), 'same_as' => array_values(array_unique($sameAs)),
        ];
    }

    private function media(mixed $id): ?Media
    {
        return is_int($id) ? Media::query()->find($id) : null;
    }
}
