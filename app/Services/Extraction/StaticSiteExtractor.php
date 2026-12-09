<?php

declare(strict_types=1);

namespace App\Services\Extraction;

use App\Services\Import\ArticleImporter;
use DOMElement;
use RuntimeException;

/**
 * Lit le site statique `besyp-refonte` (pages générées, `build.py`, `tools/`, `.htaccess`, assets) et produit des
 * données structurées (JSON versionnés dans database/seeders/data). Aucune dépendance : DOMDocument/DOMXPath.
 *
 * Source de vérité : les PAGES GÉNÉRÉES (le rendu), pas le Python, sauf pour les 14 affiches (liste `AFF` de
 * build.py, la page actualités n'étant pas générée). Sortie déterministe : aucune date, aucun chemin absolu.
 */
final class StaticSiteExtractor
{
    /** Pages du site (fichier => [clé, slug, nature]). `page` = table pages ; `event`/`legal` = entités propres. */
    private const FILES = [
        'index.html' => ['home', '', 'page'],
        'qui-sommes-nous.html' => ['about', 'qui-sommes-nous', 'page'],
        'actions-programmes.html' => ['programs', 'actions-programmes', 'page'],
        'evenements.html' => ['events', 'evenements', 'page'],
        'devenir-membre.html' => ['membership', 'devenir-membre', 'page'],
        'faire-un-don.html' => ['donate', 'faire-un-don', 'page'],
        '404.html' => ['not_found', '404', 'page'],
        '1er-mars-zero-discrimination.html' => ['event.1er-mars-zero-discrimination', '1er-mars-zero-discrimination', 'event'],
        'festival-identites-cultures.html' => ['event.festival-identites-cultures', 'festival-identites-cultures', 'event'],
        '1er-decembre-vih-sida.html' => ['event.1er-decembre-vih-sida', '1er-decembre-vih-sida', 'event'],
        'mentions-legales.html' => ['legal_notice', 'mentions-legales', 'legal'],
        'politique-de-confidentialite.html' => ['privacy', 'politique-de-confidentialite', 'legal'],
        'politique-de-cookies.html' => ['cookies', 'politique-de-cookies', 'legal'],
    ];

    /** Rôle de chaque identifiant `aria-labelledby` ou ancre : type de section. */
    private const SECTION_BY_LABEL = [
        'titre-page' => 'page_hero', 't-apropos' => 'about', 't-dom' => 'domains', 't-chiffres' => 'counters', 'chiffres' => 'counters',
        't-alerte' => 'ganho_alert', 't-temo' => 'testimonials', 't-ateliers' => 'gallery', 'titre-faq' => 'faq', 'titre-soutien' => 'support',
        'titre-admin' => 'team', 'titre-partenaires' => 'partners', 'titre-evenements' => 'events_cards', 'titre-autres-evenements' => 'events_cards',
        'titre-histoire' => 'text_columns', 'titre-convictions' => 'cards_grid', 'titre-axes' => 'cards_grid', 'titre-domaines' => 'cards_grid',
        'titre-outils' => 'cards_grid', 'titre-soutenir' => 'cards_grid', 'titre-autres' => 'cards_grid', 'titre-rhrn2' => 'pillars',
        'titre-don' => 'form_embed', 'titre-adhesion' => 'form_embed', 'titre-membre' => 'form_embed', 'titre-formulaire' => 'form_embed',
    ];

    private const MEDIA_COLLECTIONS = [
        'adm' => 'team', 'equipe' => 'team', 'atelier' => 'gallery', 'affiche' => 'poster', 'part' => 'partner', 'event' => 'event',
        'domaine' => 'program', 'mission' => 'program', 'slide' => 'hero', 'hero' => 'hero', 'logo' => 'logo', 'og' => 'og',
        'actu' => 'misc', 'apropos' => 'misc', 'rhrn' => 'misc', 'fierte' => 'misc', 'drapeau' => 'misc',
    ];

    private const MONTHS = ['janvier' => 1, 'février' => 2, 'mars' => 3, 'avril' => 4, 'mai' => 5, 'juin' => 6, 'juillet' => 7, 'août' => 8,
        'septembre' => 9, 'octobre' => 10, 'novembre' => 11, 'décembre' => 12];

    /** @var array<string, Page> */
    private array $pages = [];

    /** @var list<string> */
    private array $warnings = [];

    /** @var array<string, array{alt: ?string, title: ?string}> */
    private array $mediaText = [];

    public function __construct(private readonly string $source)
    {
        if (! is_file($this->source.'/index.html')) {
            throw new RuntimeException("Source introuvable ou incomplète : {$this->source} (index.html absent).");
        }
    }

    /** @return array{files: array<string, mixed>, warnings: list<string>} */
    public function extract(): array
    {
        $this->warnings = [];
        foreach (array_keys(self::FILES) as $file) {
            $this->pages[$file] = Page::fromFile($this->source.'/'.$file);
        }

        $this->scanMediaText();
        $sections = [];
        foreach (self::FILES as $file => [$key, , $kind]) {
            if ($kind === 'page') {
                $sections[$key] = $this->sections($this->pages[$file], $key);
            }
        }

        $files = [
            'pages.json' => $this->pageRecords(),
            'sections.json' => $sections,
            'media.json' => $this->media(),
            'events.json' => $this->events(),
            'programs.json' => $this->programs(),
            'faq.json' => $this->faq(),
            'team.json' => $this->team(),
            'partners.json' => $this->partners(),
            'testimonials.json' => $this->testimonials(),
            'stats.json' => $this->stats(),
            'posters.json' => $this->posters(),
            'navigation.json' => $this->navigation(),
            'legal.json' => $this->legal(),
            'cookies.json' => $this->cookies(),
            'redirects.json' => $this->redirects(),
            'settings.json' => $this->settings(),
            'social.json' => $this->social(),
        ];

        $this->scanFigureWarnings();
        $warnings = array_values(array_unique($this->warnings));
        $files['warnings.json'] = $warnings;

        return ['files' => $files, 'warnings' => $warnings];
    }

    // ------------------------------------------------------------------ utilitaires

    private function build(): string
    {
        return (string) file_get_contents($this->source.'/build.py');
    }

    /** Clé de média (« img/adm-6 », « site/equipe-1 ») d'une source d'image, ou null. */
    private function mediaKey(string $src): ?string
    {
        if (! preg_match('~^(?:\./)?assets/(site/)?img/(.+)\.(?:webp|jpe?g|png|gif)$~i', $src, $m)) {
            return null;
        }
        $family = $m[1] !== '' ? 'site' : 'img';

        return $family.'/'.preg_replace('/-\d+$/', '', $m[2]);
    }

    /** Adresse propre d'un lien du site statique (« x.html#a » -> « /x#a »). */
    private function cleanUrl(string $href): string
    {
        if (preg_match('~^(https?:|mailto:|tel:|#)~', $href)) {
            return $href;
        }
        if (! preg_match('~^([a-z0-9-]+)\.html(#.*)?$~i', $href, $m)) {
            return $href;
        }

        return $this->pathOf($m[1].'.html').($m[2] ?? '');
    }

    private function pathOf(string $file): string
    {
        if (! isset(self::FILES[$file])) {
            return '/'.preg_replace('/\.html$/', '', $file);
        }
        [$key, $slug, $kind] = self::FILES[$file];

        return match ($kind) {
            'event' => '/evenements/'.$slug,
            default => '/'.$slug,
        };
    }

    private function kindOf(string $label): string
    {
        $label = mb_strtolower($label);

        return match (true) {
            str_contains($label, 'plaidoyer') => 'advocacy',
            str_contains($label, 'culturel') || str_contains($label, 'culture') => 'culture',
            str_contains($label, 'santé') => 'health',
            default => 'advocacy',
        };
    }

    // ------------------------------------------------------------------ médias

    /** Première occurrence non vide de alt/title par image (règle du plan : « première occurrence non vide »). */
    private function scanMediaText(): void
    {
        $this->mediaText = [];
        foreach ($this->pages as $page) {
            foreach ($page->all('//img') as $img) {
                $key = $this->mediaKey($img->getAttribute('src'));
                if ($key === null) {
                    continue;
                }
                $alt = Page::normalize($img->getAttribute('alt'));
                $title = Page::normalize($img->getAttribute('title'));
                $this->mediaText[$key] ??= ['alt' => null, 'title' => null];
                if ($this->mediaText[$key]['alt'] === null && $alt !== '') {
                    $this->mediaText[$key]['alt'] = $alt;
                }
                if ($this->mediaText[$key]['title'] === null && $title !== '') {
                    $this->mediaText[$key]['title'] = $title;
                }
            }
        }
        foreach ($this->posterTuples() as $i => [, $alt]) {
            $key = sprintf('img/affiche-%02d', $i + 1);
            $this->mediaText[$key] ??= ['alt' => null, 'title' => null];
            $this->mediaText[$key]['alt'] ??= $alt;
        }
        $chrome = json_decode((string) @file_get_contents($this->source.'/tools/chrome.json'), true);
        if (is_array($chrome) && isset($chrome['header'])) {
            $header = new Page('chrome.json', (string) $chrome['header']);
            foreach ($header->all('//img') as $img) {
                $key = $this->mediaKey($img->getAttribute('src'));
                if ($key !== null) {
                    $this->mediaText[$key] ??= ['alt' => null, 'title' => null];
                    $this->mediaText[$key]['alt'] ??= Page::normalize($img->getAttribute('alt')) ?: null;
                    $this->mediaText[$key]['title'] ??= Page::normalize($img->getAttribute('title')) ?: null;
                }
            }
        }
    }

    /** @return list<array<string, mixed>> */
    private function media(): array
    {
        $groups = [];
        foreach (['img' => 'assets/img', 'site' => 'assets/site/img'] as $family => $dir) {
            foreach (glob($this->source.'/'.$dir.'/*') ?: [] as $path) {
                if (! preg_match('/^(.+?)(?:-(\d+))?\.(webp|jpe?g|png|gif)$/i', basename($path), $m)) {
                    continue;
                }
                $groups["{$family}/{$m[1]}"]['dir'] = $dir;
                $groups["{$family}/{$m[1]}"]['ext'] = strtolower($m[3]);
                $groups["{$family}/{$m[1]}"]['files'][(int) $m[2]] = $path;
            }
        }
        ksort($groups);

        $out = [];
        foreach ($groups as $key => $g) {
            $files = $g['files'];
            ksort($files);
            $widths = array_values(array_filter(array_keys($files), fn ($w) => $w > 0));
            if ($widths !== [] && isset($files[0])) {
                $this->warnings[] = "Média {$key} : variantes avec et sans largeur mélangées.";
            }
            $reference = end($files);
            [$w, $h] = @getimagesize($reference) ?: [null, null];
            $base = substr($key, strpos($key, '/') + 1);
            $prefix = explode('-', $base)[0];
            $text = $this->mediaText[$key] ?? ['alt' => null, 'title' => null];
            $alt = $text['alt'];
            if ($alt === null) {
                $this->warnings[] = "Média {$key} : aucun texte alternatif trouvé dans les pages (à renseigner avant usage public).";
            }
            $ext = $g['ext'];
            $out[] = [
                'source_key' => $key,
                'collection' => self::MEDIA_COLLECTIONS[$prefix] ?? 'misc',
                'disk' => 'public',
                'directory' => 'media/'.(str_starts_with($key, 'site/') ? 'site/img' : 'img'),
                'base_name' => $base,
                'extension' => $ext,
                'widths' => $widths,
                'width' => $w,
                'height' => $h,
                'mime' => match ($ext) {
                    'jpg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', default => 'image/webp',
                },
                'size' => (int) filesize($reference),
                'checksum' => hash_file('sha256', $reference),
                'alt' => $alt,
                'title' => $text['title'] ?? $this->proposeTitle($alt),
                'license_status' => 'to_check',
            ];
        }

        return $out;
    }

    /** Titre proposé (à relire) : début du texte alternatif, jusqu'au premier « : » ou « , », 90 caractères au plus. */
    private function proposeTitle(?string $alt): ?string
    {
        if ($alt === null || $alt === '') {
            return null;
        }
        $head = preg_split('/\s*[:,]\s*/u', $alt, 2)[0] ?? $alt;
        $head = mb_strlen($head) > 90 ? rtrim(mb_substr($head, 0, 87)).'…' : $head;

        return $head;
    }

    // ------------------------------------------------------------------ pages et sections

    /** @return list<array<string, mixed>> */
    private function pageRecords(): array
    {
        $sitemap = $this->sitemapPriorities();
        $out = [];
        foreach (self::FILES as $file => [$key, $slug, $kind]) {
            if ($kind !== 'page') {
                continue;
            }
            $page = $this->pages[$file];
            $title = Page::text($page->first('//title'));
            $desc = $this->meta($page, 'name', 'description');
            $og = [
                'og_title' => $this->meta($page, 'property', 'og:title'),
                'og_description' => $this->meta($page, 'property', 'og:description'),
            ];
            $hero = $page->first('//main/section[1]');
            $h1 = Page::text($page->first('//main//h1'));
            $lead = null;
            if ($hero !== null && $key !== 'home') {
                $lead = Page::text($page->first('.//h1/following::p[1]', $hero)) ?: null;
            }
            $crumb = null;
            $last = $page->all('//nav[contains(@aria-label,"Ariane")]//li[last()]');
            if ($last !== []) {
                $crumb = Page::text($last[0]);
            }
            $href = '';
            foreach ($page->all('//link[@rel="stylesheet"]') as $l) {
                $href .= $l->getAttribute('href');
            }
            $out[] = [
                'source_key' => 'page.'.$key,
                'key' => $key,
                'slug' => $slug,
                'template' => str_contains($href, 'assets/site/') ? 'site' : 'refonte',
                'title' => $title,
                'h1' => $h1 ?: null,
                'lead' => $lead,
                'breadcrumb_label' => $crumb,
                'status' => 'published',
                'hero_media' => $this->firstMedia($hero),
                'seo_title' => $title,
                'seo_description' => $desc,
                'og_title' => $og['og_title'] !== $title ? $og['og_title'] : null,
                'og_description' => $og['og_description'] !== $desc ? $og['og_description'] : null,
                'robots' => $this->meta($page, 'name', 'robots') ?? 'index,follow',
                'sitemap_priority' => $sitemap[$key === 'home' ? '/' : '/'.$slug.'.html'] ?? null,
                'is_system' => in_array($key, ['home', 'not_found'], true),
            ];
        }

        return $out;
    }

    private function meta(Page $page, string $attr, string $name): ?string
    {
        $el = $page->first("//meta[@{$attr}='{$name}']");

        return $el === null ? null : Page::normalize($el->getAttribute('content'));
    }

    /** @return array<string, float> */
    private function sitemapPriorities(): array
    {
        $xml = (string) @file_get_contents($this->source.'/sitemap.xml');
        $out = [];
        if (preg_match_all('~<loc>https?://[^/]+(/[^<]*)</loc>.*?<priority>([\d.]+)</priority>~s', $xml, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $out[$row[1]] = (float) $row[2];
            }
        }

        return $out;
    }

    private function firstMedia(?DOMElement $scope): ?string
    {
        if ($scope === null) {
            return null;
        }
        $page = $this->pageOf($scope);
        foreach ($page->all('.//img', $scope) as $img) {
            $key = $this->mediaKey($img->getAttribute('src'));
            if ($key !== null) {
                return $key;
            }
        }

        return null;
    }

    private function pageOf(DOMElement $el): Page
    {
        foreach ($this->pages as $page) {
            if ($el->ownerDocument === $page->dom) {
                return $page;
            }
        }
        throw new RuntimeException('Élément hors des pages chargées.');
    }

    /** @return list<array<string, mixed>> */
    private function sections(Page $page, string $pageKey): array
    {
        $out = [];
        foreach ($page->all('//main/section') as $i => $el) {
            $n = $i + 1;
            $type = $this->classify($page, $el);
            $label = $el->getAttribute('aria-labelledby');
            if ($type === null) {
                $type = 'rich_text';
                if ($pageKey !== 'not_found') {
                    $this->warnings[] = "Section {$pageKey}.section.".sprintf('%02d', $n)." sans type reconnu (aria-labelledby=\"{$label}\") : importée en texte riche.";
                }
            }
            $heading = $page->first('.//h1|.//h2', $el);
            $images = [];
            foreach ($page->all('.//img', $el) as $img) {
                $key = $this->mediaKey($img->getAttribute('src'));
                if ($key !== null) {
                    $images[] = ['media' => $key, 'alt' => Page::normalize($img->getAttribute('alt'))];
                }
            }
            $links = [];
            foreach ($page->all('.//a[@href]', $el) as $a) {
                $links[] = ['label' => Page::text($a), 'href' => $a->getAttribute('href')];
            }
            $data = [
                'heading' => Page::text($heading),
                'text' => Page::text($el),
                'html' => $page->innerHtml($el),
                'images' => $images,
                'links' => $links,
            ];
            // Balise <section> d'origine (classes et attributs), sans quoi le rendu public ne pourrait pas la reconstituer.
            $data['wrapper'] = $this->wrapper($el);
            if ($type === 'hero_slider') {
                $data['slides'] = $this->slides($page, $el);
            }
            $classes = array_values(array_filter(preg_split('/\s+/', $el->getAttribute('class')) ?: [], fn ($c) => str_starts_with($c, 'band-')));
            $out[] = [
                'source_key' => sprintf('%s.section.%02d', $pageKey, $n),
                'type' => $type,
                'anchor' => $el->getAttribute('id') ?: null,
                'variant' => $classes[0] ?? null,
                'position' => $n,
                'is_visible' => true,
                'data' => $data,
            ];
        }

        return $out;
    }

    /**
     * Classes et attributs de la balise <section> (hors `id`, déjà dans `anchor`).
     *
     * @return array{class: string, attrs: array<string, string>}
     */
    private function wrapper(DOMElement $el): array
    {
        $attrs = [];
        foreach ($el->attributes as $attr) {
            if (! in_array($attr->name, ['class', 'id'], true)) {
                $attrs[$attr->name] = $attr->value;
            }
        }

        return ['class' => Page::normalize($el->getAttribute('class')), 'attrs' => $attrs];
    }

    private function classify(Page $page, DOMElement $el): ?string
    {
        $label = $el->getAttribute('aria-labelledby');
        $id = $el->getAttribute('id');

        return match (true) {
            $el->hasAttribute('data-slider') => 'hero_slider',
            $page->hasClass($el, 'pghero') => 'page_hero',
            isset(self::SECTION_BY_LABEL[$label]) => self::SECTION_BY_LABEL[$label],
            $page->hasClass($el, 'cta-band') => 'alert_band',
            $page->hasClass($el, 'adm') => 'team',
            $page->hasClass($el, 'soutien') => 'support',
            $id === 'contact' => 'contact_band',
            $id === 'evenements' => 'events_cards',
            $id === 'rhrn2' => 'pillars',
            $page->hasClass($el, 'band-teal') && $label === '' => 'mission_grid',
            $page->first('.//form', $el) !== null => 'form_embed',
            default => null,
        };
    }

    /** @return list<array<string, mixed>> */
    private function slides(Page $page, DOMElement $section): array
    {
        $out = [];
        foreach ($page->all('.//div[contains(concat(" ",normalize-space(@class)," ")," slide ")]', $section) as $i => $slide) {
            $img = $page->first('.//img', $slide);
            $buttons = [];
            foreach ($page->all('.//a[contains(@class,"btn")]', $slide) as $a) {
                $buttons[] = ['label' => Page::text($a), 'url' => $this->cleanUrl($a->getAttribute('href')), 'style' => $this->btnStyle($a)];
            }
            $out[] = [
                'position' => $i + 1,
                'media' => $img !== null ? $this->mediaKey($img->getAttribute('src')) : null,
                'heading' => Page::text($page->first('.//h1|.//h2', $slide)),
                'text' => Page::text($page->first('.//p', $slide)),
                'buttons' => $buttons,
            ];
        }

        return $out;
    }

    private function btnStyle(DOMElement $a): ?string
    {
        foreach (preg_split('/\s+/', $a->getAttribute('class')) ?: [] as $c) {
            if (str_starts_with($c, 'btn-')) {
                return substr($c, 4);
            }
        }

        return null;
    }

    // ------------------------------------------------------------------ événements

    /** @return list<array<string, mixed>> */
    private function events(): array
    {
        $list = $this->pages['evenements.html'];
        $cards = [];
        foreach ($list->all('//main//article') as $i => $art) {
            $a = $list->first('.//a[contains(@class,"btn")][@href]', $art);
            $file = $a !== null ? $a->getAttribute('href') : '';
            $img = $list->first('.//img', $art);
            $cards[$file] = [
                'position' => $i + 1,
                'tag' => Page::text($list->first('.//span[contains(@class,"chip")]', $art)),
                'title' => Page::text($list->first('.//h3', $art)),
                'summary' => Page::text($list->first('.//p', $art)),
                'media' => $img !== null ? $this->mediaKey($img->getAttribute('src')) : null,
            ];
        }

        $out = [];
        foreach (self::FILES as $file => [, $slug, $kind]) {
            if ($kind !== 'event') {
                continue;
            }
            $page = $this->pages[$file];
            $card = $cards[$file] ?? null;
            if ($card === null) {
                $this->warnings[] = "Événement {$slug} absent de la liste evenements.html.";
            }
            $hero = $page->first('//main/section[1]');
            $body = $page->first('//section[@aria-labelledby="titre-evenement"]//div[contains(@class,"reveal")]');
            $bodyHtml = '';
            $agenda = null;
            $quote = null;
            if ($body !== null) {
                $pendingTitle = null;
                foreach ($body->childNodes as $child) {
                    if (! $child instanceof DOMElement) {
                        continue;
                    }
                    $tag = strtolower($child->tagName);
                    if ($tag === 'h3' && $child->nextElementSibling !== null && strtolower($child->nextElementSibling->tagName) === 'ul') {
                        $pendingTitle = Page::text($child);

                        continue;
                    }
                    if ($tag === 'ul' && $agenda === null) {
                        $items = [];
                        foreach ($page->all('./li', $child) as $li) {
                            $items[] = Page::text($li);
                        }
                        $agenda = ['title' => $pendingTitle, 'items' => $items];
                        $bodyHtml .= '<!--agenda-->';

                        continue;
                    }
                    if ($tag === 'blockquote') {
                        $quote = Page::text($child);

                        continue;
                    }
                    $bodyHtml .= preg_replace('/\s+/u', ' ', $page->html($child));
                }
            }
            $cta = [];
            foreach ($page->all('//aside//a[@href]') as $a) {
                $cta[] = ['label' => Page::text($a), 'url' => $this->cleanUrl($a->getAttribute('href')), 'style' => $this->btnStyle($a)];
            }
            $og = $this->meta($page, 'property', 'og:image');
            $title = Page::text($page->first('//title'));
            $poster = $this->firstMedia($hero);
            $out[] = [
                'source_key' => 'event.'.$slug,
                'slug' => $slug,
                'title' => Page::text($page->first('//main//h1')),
                'category' => $this->kindOf($card['tag'] ?? ''),
                'tag_label' => $card['tag'] ?? null,
                'summary' => $card['summary'] ?? null,
                'lead' => Page::text($page->first('.//h1/following::p[1]', $hero)) ?: null,
                'body' => $bodyHtml,
                'agenda_items' => $agenda,
                'closing_quote' => $quote,
                'cta' => $cta,
                'date_precision' => 'none',
                'card_media' => $card['media'] ?? null,
                'hero_media' => $poster,
                'poster_media' => $poster,
                'is_featured' => true,
                'position' => $card['position'] ?? 99,
                'status' => 'published',
                'seo_title' => $title,
                'seo_description' => $this->meta($page, 'name', 'description'),
                'og_image_media' => $og === null ? null : $this->mediaKey(ltrim((string) parse_url($og, PHP_URL_PATH), '/')),
            ];
        }
        usort($out, fn ($a, $b) => $a['position'] <=> $b['position']);

        return $out;
    }

    // ------------------------------------------------------------------ programmes

    /** @return list<array<string, mixed>> */
    private function programs(): array
    {
        $home = $this->pages['index.html'];
        $act = $this->pages['actions-programmes.html'];
        $out = [];

        $pos = 0;
        foreach ($home->all('//section[@aria-labelledby="t-dom"]//div[contains(@class,"domain")]') as $i => $d) {
            $a = $home->first('.//a[@href]', $d);
            $out[] = [
                'source_key' => 'program.domain.'.($i + 1), 'kind' => 'domain', 'title' => Page::text($home->first('.//h3', $d)),
                'summary' => Page::text($home->first('.//p', $d)), 'media' => $this->firstMedia($d),
                'cta_label' => $a !== null ? Page::text($a) : null, 'cta_url' => $a !== null ? $this->cleanUrl($a->getAttribute('href')) : null,
                'cta_style' => $a !== null ? $this->btnStyle($a) : null, 'position' => ++$pos,
            ];
        }

        $pos = 0;
        $missionSection = $home->first('//section[contains(@class,"band-teal")][not(@id)]');
        foreach ($missionSection !== null ? $home->all('.//article', $missionSection) : [] as $i => $card) {
            $items = [];
            foreach ($home->all('.//li', $card) as $li) {
                $items[] = Page::text($li);
            }
            $out[] = [
                'source_key' => 'program.mission.'.($i + 1), 'kind' => 'mission', 'title' => Page::text($home->first('.//h3', $card)),
                'items' => $items, 'media' => $this->firstMedia($card), 'position' => ++$pos,
            ];
        }

        $pos = 0;
        foreach ($act->all('//main//article[@id]') as $art) {
            $items = [];
            foreach ($act->all('.//li', $art) as $li) {
                $items[] = Page::text($li);
            }
            $out[] = [
                'source_key' => 'program.axis.'.$art->getAttribute('id'), 'kind' => 'axis', 'anchor' => $art->getAttribute('id'),
                'title' => Page::text($act->first('.//h3', $art)), 'subtitle' => Page::text($act->first('.//h3/following-sibling::p[1]', $art)) ?: null,
                'items' => $items, 'media' => $this->firstMedia($art), 'position' => ++$pos,
            ];
        }

        $rh = $act->first('//section[@id="rhrn2"]');
        if ($rh !== null) {
            $paras = [];
            foreach ($act->all('.//p[not(contains(@class,"eyebrow"))]', $rh) as $p) {
                $paras[] = Page::text($p);
            }
            $pillars = [];
            foreach ($act->all('.//ol/li', $rh) as $i => $li) {
                $pillars[] = ['source_key' => 'program.flagship.rhrn2.pillar.'.($i + 1), 'position' => $i + 1, 'title' => ltrim(preg_replace('/^\d+\s*/u', '', Page::text($li)) ?? '')];
            }
            $out[] = [
                'source_key' => 'program.flagship.rhrn2', 'kind' => 'flagship', 'anchor' => 'rhrn2',
                'title' => Page::text($act->first('.//h2', $rh)), 'subtitle' => Page::text($act->first('.//p[contains(@class,"eyebrow")]', $rh)) ?: null,
                'summary' => implode("\n\n", $paras), 'position' => 1, 'pillars' => $pillars,
            ];
        }

        $pos = 0;
        foreach ($act->all('//section[@aria-labelledby="titre-outils"]//article') as $i => $art) {
            $a = $act->first('.//a[@href]', $art);
            $out[] = [
                'source_key' => 'program.tool.'.($i + 1), 'kind' => 'tool', 'title' => Page::text($act->first('.//h3', $art)),
                'summary' => Page::text($act->first('.//p', $art)),
                'cta_label' => $a !== null ? Page::text($a) : null, 'cta_url' => $a !== null ? $this->cleanUrl($a->getAttribute('href')) : null,
                'cta_style' => $a !== null ? $this->btnStyle($a) : null, 'position' => ++$pos,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------ FAQ, équipe, partenaires, témoignages

    /** @return array{groups: list<array<string, mixed>>, items: list<array<string, mixed>>} */
    private function faq(): array
    {
        $home = $this->pages['index.html'];
        $items = [];
        foreach ($home->all('//details[contains(@class,"faq")]') as $i => $d) {
            $summary = $home->first('./summary', $d);
            $answer = $home->first('.//div[contains(@class,"faq-a")]', $d);
            $items[] = [
                'source_key' => 'faq.home.'.($i + 1),
                'group' => 'home',
                'question' => Page::text($summary),
                'answer' => $answer !== null ? $home->innerHtml($answer) : '',
                'position' => $i + 1,
                'is_visible' => true,
            ];
        }

        return ['groups' => [['key' => 'home', 'label' => 'Accueil : vos questions sur BESYP']], 'items' => $items];
    }

    /** @return list<array<string, mixed>> */
    private function team(): array
    {
        $home = $this->pages['index.html'];
        $out = [];
        foreach ($home->all('//section[@id="administration"]//ul[contains(@class,"adm-list")]/li') as $i => $li) {
            $img = $home->first('.//img', $li);
            if ($img === null) {
                continue;
            }
            [$name, $role] = $this->parsePortrait(Page::normalize($img->getAttribute('alt')));
            $key = $this->mediaKey($img->getAttribute('src'));
            if ($name === null) {
                $this->warnings[] = "Équipe : nom absent pour « {$role} » (AN-05, à fournir par BESYP).";
            }
            $out[] = [
                'source_key' => 'team.'.substr((string) $key, strpos((string) $key, '/') + 1),
                'display_name' => $name,
                'role_title' => $role,
                'photo_media' => $key,
                'caption_in_image' => false,
                'position' => $i + 1,
                'is_low' => $home->hasClass($li, 'low'),
                'is_visible' => true,
            ];
        }
        if ($out !== []) {
            $this->warnings[] = 'Équipe : le consentement à la publication des portraits n\'est pas enregistré (consent_obtained_at vide) pour '.count($out).' personnes.';
        }

        return $out;
    }

    /** @return array{0: ?string, 1: string} [nom, fonction] d'après « Portrait de X, fonction de BESYP ». */
    private function parsePortrait(string $alt): array
    {
        $rest = preg_replace('/^Portrait\s+(?:de la |de l[’\']|de |du |d[’\'])\s*/u', '', $alt) ?? $alt;
        $rest = preg_replace('/^(?:le|la)\s+/u', '', $rest, 1, $stripped) ?? $rest;
        $parts = explode(',', $rest, 2);
        $head = trim($parts[0]);
        $nameless = $stripped > 0 || preg_match('/^\p{Ll}/u', $head) === 1;
        if ($nameless || ! isset($parts[1])) {
            $role = $rest;
            $name = null;
        } else {
            $name = $head;
            $role = trim($parts[1]);
        }
        $role = preg_replace('/\s+de BESYP$/u', '', $role) ?? $role;

        return [$name, mb_strtoupper(mb_substr($role, 0, 1)).mb_substr($role, 1)];
    }

    /** @return list<array<string, mixed>> */
    private function partners(): array
    {
        $page = $this->pages['qui-sommes-nous.html'];
        $out = [];
        foreach ($page->all('//section[@id="partenaires"]//ul/li') as $i => $li) {
            $img = $page->first('.//img', $li);
            if ($img === null) {
                continue;
            }
            $alt = Page::normalize($img->getAttribute('alt'));
            $name = preg_replace('/^Logos?\s+(?:de la |de l[’\']|des |du |de |d[’\'])\s*/u', '', $alt) ?? $alt;
            $key = $this->mediaKey($img->getAttribute('src'));
            $out[] = [
                'source_key' => 'partner.'.substr((string) $key, strpos((string) $key, '/') + 1),
                'name' => mb_strtoupper(mb_substr($name, 0, 1)).mb_substr($name, 1),
                'category' => null,
                'logo_media' => $key,
                'position' => $i + 1,
                'is_visible' => true,
            ];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function testimonials(): array
    {
        $home = $this->pages['index.html'];
        $out = [];
        foreach ($home->all('//section[@aria-labelledby="t-temo"]//figure') as $i => $fig) {
            $out[] = [
                'source_key' => 'testimonial.'.($i + 1),
                'quote' => Page::text($home->first('.//blockquote', $fig)),
                'author_label' => Page::text($home->first('.//cite', $fig)) ?: 'Anonyme',
                'position' => $i + 1,
                'is_visible' => true,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------ chiffres

    /** @return list<array<string, mixed>> */
    private function stats(): array
    {
        $out = [];
        $home = $this->pages['index.html'];
        foreach ($home->all('//div[contains(@class,"counters")]/div') as $i => $div) {
            $out[] = $this->statRow('home', $i + 1, Page::text($home->first('.//span', $div)), Page::text($home->first('.//strong', $div)));
        }
        $about = $this->pages['qui-sommes-nous.html'];
        foreach ($about->all('//section[@aria-labelledby="chiffres"]//dl/div') as $i => $div) {
            $out[] = $this->statRow('about', $i + 1, Page::text($about->first('.//dt', $div)), Page::text($about->first('.//dd', $div)));
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function statRow(string $scope, int $position, string $label, string $display): array
    {
        $l = mb_strtolower($label);
        $key = match (true) {
            str_contains($l, 'membre') => 'members',
            str_contains($l, 'association') => 'associations',
            str_contains($l, 'partenaire') => 'partners',
            str_contains($l, 'création') => 'founded',
            str_contains($l, 'année') || str_contains($l, 'ann') => 'years',
            default => 'stat_'.$position,
        };
        $value = (int) preg_replace('/\D/', '', $display);
        $suffix = str_contains($display, '+') ? '+' : null;

        return [
            'source_key' => "stat.{$scope}.{$key}",
            'key' => $key,
            'scope' => $scope,
            'label' => mb_strtoupper(mb_substr($label, 0, 1)).mb_substr($label, 1),
            'value' => $value,
            'suffix' => $suffix,
            'displayed' => $display,
            'position' => $position,
            'is_visible' => true,
        ];
    }

    // ------------------------------------------------------------------ affiches

    /** @return list<array{0: string, 1: string, 2: string}> */
    private function posterTuples(): array
    {
        $src = $this->build();
        if (! preg_match('/^AFF = \[(.*?)\]\s*\ndef /ms', $src, $block)) {
            return [];
        }
        preg_match_all('/\(\s*"((?:[^"\\\\]|\\\\.)*)"\s*,\s*"((?:[^"\\\\]|\\\\.)*)"\s*,\s*"((?:[^"\\\\]|\\\\.)*)"\s*\)/s', $block[1], $m, PREG_SET_ORDER);

        return array_map(fn ($r) => [stripcslashes($r[1]), stripcslashes($r[2]), stripcslashes($r[3])], $m);
    }

    /** @return list<array<string, mixed>> */
    private function posters(): array
    {
        $out = [];
        foreach ($this->posterTuples() as $i => [$title, , $label]) {
            $n = $i + 1;
            $out[] = [
                'source_key' => sprintf('poster.%02d', $n),
                'media' => sprintf('img/affiche-%02d', $n),
                'title' => $title,
                'label' => $label,
                'year' => null,
                'position' => $n,
                'is_visible' => true,
            ];
        }
        if ($out === []) {
            $this->warnings[] = 'Affiches : liste AFF introuvable dans build.py.';
        }

        return $out;
    }

    // ------------------------------------------------------------------ navigation, réseaux

    /** @return list<array<string, mixed>> */
    private function navigation(): array
    {
        $chrome = json_decode((string) @file_get_contents($this->source.'/tools/chrome.json'), true);
        $header = new Page('chrome.json', (string) ($chrome['header'] ?? ''));
        $footer = new Page('footer.html', (string) @file_get_contents($this->source.'/tools/footer.html'));
        $out = [];
        $add = function (string $menu, int $position, DOMElement $a, ?string $style = null) use (&$out): void {
            $href = $a->getAttribute('href');
            $clean = $this->cleanUrl($href);
            $anchor = null;
            if (str_contains($clean, '#') && ! preg_match('~^(https?:|mailto:|tel:)~', $clean)) {
                [$clean, $anchor] = explode('#', $clean, 2);
            }
            $external = (bool) preg_match('~^https?://~', $href);
            $out[] = [
                'source_key' => "nav.{$menu}.{$position}",
                'menu' => $menu,
                'label' => Page::text($a),
                'url' => $clean,
                'anchor' => $anchor,
                'style' => $style ?? $this->btnStyle($a),
                'opens_new_tab' => $external,
                'position' => $position,
                'is_visible' => true,
            ];
        };
        foreach ($header->all('//a[contains(@class,"nav-link")]') as $i => $a) {
            $add('header', $i + 1, $a, 'leaf');
        }
        foreach ($header->all('//nav//a[contains(@class,"btn")]') as $i => $a) {
            $add('header_actions', $i + 1, $a);
        }
        $col = $footer->first('//h3[normalize-space()="Nos Actions"]/following-sibling::ul[1]');
        foreach ($col !== null ? $footer->all('.//a', $col) : [] as $i => $a) {
            $add('footer_actions', $i + 1, $a, 'leaf');
        }
        foreach ($footer->all('//nav[contains(@class,"legal-links")]//a') as $i => $a) {
            $add('footer_legal', $i + 1, $a, 'leaf');
        }

        // EC-11 (phases 6 et 7) : le menu de l'en-tête public est lu en base ; « Actualités » et « Contact » (absents du statique)
        // y sont ajoutés, dans l'ordre du gabarit : Qui sommes-nous, Actions, Événements, Actualités, Devenir membre, Contact, Forum.
        $order = ['nav.header.1' => 1, 'nav.header.2' => 2, 'nav.header.3' => 3, 'nav.header.4' => 5, 'nav.header.5' => 7];
        foreach ($out as &$row) {
            if (isset($order[$row['source_key']])) {
                $row['position'] = $order[$row['source_key']];
            }
        }
        unset($row);
        $extra = fn (string $key, string $label, string $url, int $position): array => ['source_key' => $key, 'menu' => 'header', 'label' => $label, 'url' => $url, 'anchor' => null, 'style' => 'leaf', 'opens_new_tab' => false, 'position' => $position, 'is_visible' => true];
        array_splice($out, 5, 0, [$extra('nav.header.6', 'Actualités', '/actualites', 4), $extra('nav.header.7', 'Contact', '/contact', 6)]);

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function social(): array
    {
        $footer = new Page('footer.html', (string) @file_get_contents($this->source.'/tools/footer.html'));
        $out = [];
        foreach ($footer->all('//div[contains(@class,"social")]//a[@href]') as $i => $a) {
            $label = Page::normalize($a->getAttribute('aria-label'));
            $url = $a->getAttribute('href');
            $network = match (true) {
                str_contains(strtolower($label), 'facebook') => 'facebook',
                str_contains(strtolower($label), 'linkedin') => 'linkedin',
                str_contains(strtolower($label), ' x') => 'x',
                default => 'other',
            };
            $generic = (parse_url($url, PHP_URL_PATH) ?: '/') === '/';
            if ($generic) {
                $this->warnings[] = "Réseaux sociaux : l'adresse {$network} est celle de la page d'accueil du réseau, pas celle de BESYP (Q-06) : lien masqué.";
            }
            $out[] = [
                'source_key' => 'social.'.$network, 'network' => $network, 'label' => $label, 'url' => $url,
                'position' => $i + 1, 'is_visible' => ! $generic,
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------ légal, cookies, redirections

    /** @return list<array<string, mixed>> */
    private function legal(): array
    {
        $out = [];
        foreach (self::FILES as $file => [$key, $slug, $kind]) {
            if ($kind !== 'legal') {
                continue;
            }
            $page = $this->pages[$file];
            $prose = $page->first('//div[contains(@class,"prose")]');
            $body = $prose !== null ? $page->innerHtml($prose) : '';
            $effective = null;
            if (preg_match('/Dernière mise à jour\s*:\s*(\d{1,2})\s+(\p{L}+)\s+(\d{4})/u', Page::normalize($body === '' ? '' : strip_tags($body)), $m)) {
                $month = self::MONTHS[mb_strtolower($m[2])] ?? null;
                $effective = $month === null ? null : sprintf('%04d-%02d-%02d', (int) $m[3], $month, (int) $m[1]);
            }
            $marks = substr_count($body, '<mark');
            if ($marks > 0) {
                $this->warnings[] = "Légal {$key} : {$marks} passage(s) <mark> à compléter.";
            }
            $out[] = [
                'source_key' => 'legal.'.$key,
                'key' => $key,
                'slug' => $slug,
                'title' => Page::text($page->first('//title')),
                'h1' => Page::text($page->first('//main//h1')),
                'description' => $this->meta($page, 'name', 'description'),
                'effective_at' => $effective,
                'body' => $body,
            ];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function cookies(): array
    {
        $page = $this->pages['politique-de-cookies.html'];
        $out = [];
        foreach ($page->all('//table[contains(@class,"ck-table")]//tbody/tr') as $i => $tr) {
            $cells = $page->all('./td', $tr);
            if (count($cells) < 4) {
                continue;
            }
            $type = Page::text($cells[2]);
            $out[] = [
                'source_key' => 'cookie.'.Page::text($cells[0]),
                'name' => Page::text($cells[0]),
                'purpose' => Page::text($cells[1]),
                'storage_type' => stripos($type, 'local') !== false ? 'local_storage' : 'cookie',
                'category' => stripos($type, 'nécessaire') !== false ? 'necessary' : 'optional',
                'duration' => Page::text($cells[3]),
                'is_active' => true,
                'position' => $i + 1,
            ];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> */
    private function redirects(): array
    {
        $out = [];
        $htaccess = (string) @file_get_contents($this->source.'/.htaccess');
        if (preg_match_all('~^RedirectMatch\s+301\s+\^(/[^$\s]*?)/\?\$\s+(\S+)\s*$~m', $htaccess, $m, PREG_SET_ORDER)) {
            foreach ($m as $row) {
                $out[] = ['from' => $row[1], 'to' => $this->cleanUrl(ltrim($row[2], '/')), 'origin' => 'wordpress'];
            }
        }
        foreach (self::FILES as $file => [$key, $slug, $kind]) {
            if ($key === 'not_found') {
                continue;
            }
            $out[] = ['from' => '/'.$file, 'to' => $this->pathOf($file), 'origin' => 'html'];
        }
        $rows = [];
        foreach ($out as $r) {
            if ($r['from'] === $r['to']) {
                continue; // variante avec barre finale d'une adresse déjà propre : rien à rediriger
            }
            $rows[] = [
                'source_key' => 'redirect.'.$r['origin'].'.'.trim(str_replace(['/', '.'], '-', $r['from']), '-'),
                'from_path' => $r['from'],
                'to_path' => $r['to'],
                'status_code' => 301,
                'is_active' => true,
            ];
        }
        foreach (ArticleImporter::LOST as $slug => $cover) {
            $rows[] = [
                'source_key' => 'redirect.wordpress.article.'.$slug,
                'from_path' => '/'.$slug,
                'to_path' => '/actualites/'.$slug,
                'status_code' => 301,
                'is_active' => true,
            ];
        }

        return $rows;
    }

    // ------------------------------------------------------------------ paramètres

    /** @return list<array<string, mixed>> */
    private function settings(): array
    {
        $build = $this->build();
        $const = function (string $name) use ($build): ?string {
            return preg_match('/^'.$name.'\s*=\s*"([^"]*)"/m', $build, $m) ? $m[1] : null;
        };
        $home = $this->pages['index.html'];
        $footer = new Page('footer.html', (string) @file_get_contents($this->source.'/tools/footer.html'));
        $membership = $this->pages['devenir-membre.html'];
        $donate = $this->pages['faire-un-don.html'];

        $row = fn (string $key, mixed $value, string $label, string $type = 'string', bool $public = true, bool $open = false) => [
            'key' => $key, 'value' => $value, 'group' => explode('.', $key)[0], 'label' => $label, 'type' => $type, 'is_public' => $public, 'is_open_question' => $open,
        ];

        $out = [
            $row('site.name', 'Bénin Synergies PLUS', 'Nom du réseau'),
            $row('site.short_name', 'BESYP', 'Nom court'),
            $row('site.url', $const('SITE_URL'), 'Adresse du site public'),
            $row('site.forum_url', $const('FORUM_URL'), 'Adresse du forum GANXÔ'),
            $row('site.alert_url', $const('ALERT_URL'), 'Adresse de l\'application d\'alerte GANHO'),
            $row('team.org_chart_url', $const('ORGANIGRAMME'), 'Organigramme (PDF encore sur l\'ancien domaine)', 'string', true, true),
        ];

        $address = $footer->first('//strong[normalize-space()="Emplacement"]/following-sibling::p[1]');
        if ($address !== null) {
            $out[] = $row('contact.address', Page::text($address), 'Adresse du siège');
        }
        $tel = array_map(fn (DOMElement $a) => Page::text($a), $footer->all('//a[starts-with(@href,"tel:")]'));
        if (isset($tel[1]) && preg_match('/^0\d/', $tel[1])) {
            $tel[1] = '+229 '.$tel[1];
        }
        $out[] = $row('contact.whatsapp', $tel[1] ?? null, 'Numéro WhatsApp (le second numéro est indiqué « WhatsApp » sur le site)', 'string', true, true);

        foreach ($home->all('//section[@aria-labelledby="t-apropos"]//p') as $p) {
            if (str_contains(Page::text($p), 'enregistr')) {
                $out[] = $row('org.registration_text', Page::text($p), 'Texte de présentation : création et enregistrement');
            }
        }
        $tagline = $footer->first('//p[contains(@class,"small")]');
        if ($tagline !== null) {
            $out[] = $row('footer.tagline', Page::text($tagline), 'Phrase de présentation du pied de page');
        }
        $copy = $footer->first('//p[contains(@class,"copy-line")]');
        if ($copy !== null) {
            $out[] = $row('footer.copyright', preg_replace('/\d{4}/', '{year}', Page::text($copy)), 'Mention de droits ({year} = année courante)');
        }

        $interests = [];
        $keys = ['health', 'advocacy', 'protection', 'leadership'];
        foreach ($membership->all('//input[@name="Centres d’intérêt" or @type="checkbox"]/parent::label') as $i => $label) {
            $interests[] = ['key' => $keys[$i] ?? 'other_'.$i, 'label' => Page::text($label)];
        }
        $out[] = $row('forms.membership_interests', $interests, 'Centres d\'intérêt proposés (4 valeurs)', 'json', true);

        $methodKeys = ['mobile_money', 'bank_transfer', 'paypal', 'cash'];
        $methods = [];
        $amountsUsd = [];
        foreach ($donate->all('//form//input[@name="Mode de paiement"]/parent::label') as $i => $label) {
            $methods[] = ['key' => $methodKeys[$i] ?? 'other_'.$i, 'label' => Page::text($label)];
        }
        foreach ($donate->all('//form//input[@name="Montant"]/parent::label') as $label) {
            if (preg_match('/^(\d+)\s*\$/', Page::text($label), $m)) {
                $amountsUsd[] = (int) $m[1];
            }
        }
        $out[] = $row('forms.donation_methods', $methods, 'Modes de paiement proposés', 'json', true);
        $out[] = $row('forms.donation_static_amounts_usd', $amountsUsd, 'Montants du site statique (en USD, pour mémoire uniquement)', 'json', false, true);
        $out[] = $row('forms.donation_suggested_amounts', null, 'Montants suggérés en XOF (à définir par BESYP : le site statique propose des USD)', 'json', true, true);
        $out[] = $row('forms.donation_currency', 'XOF', 'Devise des dons (D-06)');

        $js = (string) @file_get_contents($this->source.'/assets/js/cookies.js');
        if (preg_match('/KEY = "([^"]+)"/', $js, $m)) {
            $out[] = $row('cookie.banner.key', $m[1], 'Clé de stockage du bandeau de cookies');
        }
        if (preg_match('~<h2 id="ck-t">([^<]+)</h2>~', $js, $m)) {
            $out[] = $row('cookie.banner.title', $m[1], 'Titre du bandeau de cookies');
        }
        if (preg_match('/data-ck="all">([^<]+)</', $js, $m)) {
            $out[] = $row('cookie.banner.accept_label', $m[1], 'Bouton « tout accepter »');
        }
        if (preg_match('/data-ck="none">([^<]+)</', $js, $m)) {
            $out[] = $row('cookie.banner.refuse_label', $m[1], 'Bouton « refuser »');
        }
        if (preg_match('/YEAR = (\d+) \* 24/', $js, $m)) {
            $out[] = $row('cookie.banner.duration_days', (int) $m[1], 'Durée de mémorisation du choix (jours)', 'integer');
        }

        return array_values(array_filter($out, fn ($r) => $r['value'] !== null || $r['is_open_question']));
    }

    // ------------------------------------------------------------------ contrôle des chiffres (AN-01)

    private function scanFigureWarnings(): void
    {
        foreach (self::FILES as $file => [$key]) {
            $text = Page::text($this->pages[$file]->first('//main'));
            if (preg_match_all('/\b(?:20|vingt) associations\b/iu', $text, $m) > 0) {
                $this->warnings[] = 'AN-01 : « 20 associations » apparaît '.count($m[0])." fois dans {$file} (chiffre officiel : 50, à corriger dans les textes).";
            }
            if (preg_match('/\b14\+?\s+années?\b/iu', $text)) {
                $this->warnings[] = "AN-01 : « 14 années » dans {$file} (officiel : création en 2010, années calculées).";
            }
        }
    }
}
