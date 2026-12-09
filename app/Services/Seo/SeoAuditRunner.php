<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Article;
use App\Models\Event;
use App\Models\LegalDocument;
use App\Models\Media;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\Redirect;
use App\Services\Site\HtmlRewriter;
use Illuminate\Support\Str;

/**
 * Audit SEO du contenu public (FRS §30, plan 8.8) : titres et descriptions manquants, trop longs ou dupliqués, images sans texte
 * alternatif, liens internes cassés, pages orphelines, hiérarchie de titres (un seul h1). Lecture seule, aucune donnée personnelle :
 * seulement des titres de contenus et des adresses publiques.
 */
final class SeoAuditRunner
{
    /** @var list<array{severity: string, check: string, target: string, detail: string}> */
    private array $issues = [];

    /** @return list<array{severity: string, check: string, target: string, detail: string}> */
    public function run(): array
    {
        $this->issues = [];
        $descriptions = [];
        $known = $this->knownPaths();
        $linked = [];

        foreach (Page::query()->published()->where('slug', '!=', '404')->with('sections')->get() as $page) {
            $target = 'Page « '.$page->title.' »';
            $title = (string) ($page->seo_title ?: $page->title.SeoBuilder::suffix());
            $this->meta($target, $title, (string) $page->seo_description, $descriptions);
            $h1 = 0;
            foreach ($page->sections as $section) {
                $html = (string) ($section->data['html'] ?? '');
                $h1 += preg_match_all('~<h1\b~i', $html);
                $this->links($target, $html, $known, $linked);
            }
            if ($h1 > 1) {
                $this->add('Sérieux', 'Hiérarchie de titres', $target, "{$h1} titres de niveau 1 dans les sections (un seul attendu, le h1 de la page est ajouté par le gabarit).");
            }
        }
        foreach (Event::query()->published()->get() as $e) {
            $target = 'Événement « '.$e->title.' »';
            $this->meta($target, (string) ($e->seo_title ?: $e->title.SeoBuilder::suffix()), (string) ($e->seo_description ?: $e->summary), $descriptions);
            $this->links($target, (string) $e->body, $known, $linked);
        }
        foreach (Article::query()->published()->get() as $a) {
            $target = 'Article « '.$a->title.' »';
            $this->meta($target, (string) ($a->meta_title ?: $a->title.SeoBuilder::suffix()), (string) ($a->meta_description ?: $a->excerpt), $descriptions);
        }
        foreach (Media::query()->where(fn ($q) => $q->whereNull('alt')->orWhere('alt', '')->orWhereNull('title')->orWhere('title', ''))->limit(300)->get(['id', 'base_name']) as $m) {
            $this->add('Sérieux', 'Image sans texte alternatif ou titre', 'Média « '.$m->base_name.' »', 'À renseigner dans la médiathèque.');
        }
        foreach (NavigationItem::query()->where('is_visible', true)->pluck('url') as $url) {
            $linked[$this->normalize((string) $url)] = true;
        }
        foreach (Page::query()->published()->where('slug', '!=', '')->where('slug', '!=', '404')->where('robots', 'like', 'index%')->get() as $page) {
            if (! isset($linked['/'.$page->slug])) {
                $this->add('Information', 'Page orpheline', 'Page « '.$page->title.' »', 'Aucun menu ni autre page ne pointe vers elle.');
            }
        }

        return $this->issues;
    }

    /** @param  array<string, list<string>>  $descriptions */
    private function meta(string $target, string $title, string $description, array &$descriptions): void
    {
        $len = mb_strlen($title);
        if (trim($title) === '') {
            $this->add('Critique', 'Titre manquant', $target, 'Aucun titre.');
        } elseif ($len > SeoAudit::TITLE[1]) {
            $this->add('Conseil', 'Titre trop long', $target, "{$len} caractères (recommandé : ".SeoAudit::TITLE[0].' à '.SeoAudit::TITLE[1].').');
        }
        $d = mb_strlen($description);
        if ($d === 0) {
            $this->add('Sérieux', 'Description manquante', $target, 'Aucune description.');
        } else {
            if ($d > SeoAudit::DESCRIPTION[1]) {
                $this->add('Conseil', 'Description trop longue', $target, "{$d} caractères (recommandé : ".SeoAudit::DESCRIPTION[0].' à '.SeoAudit::DESCRIPTION[1].').');
            }
            $key = mb_strtolower(trim($description));
            if (isset($descriptions[$key])) {
                $this->add('Sérieux', 'Description dupliquée', $target, 'Identique à celle de : '.$descriptions[$key][0].'.');
            }
            $descriptions[$key][] = $target;
        }
    }

    /**
     * @param  array<string, true>  $known
     * @param  array<string, true>  $linked
     */
    private function links(string $target, string $html, array $known, array &$linked): void
    {
        $rewriter = new HtmlRewriter(eventSlugs: Event::query()->published()->pluck('slug', 'slug')->all());
        preg_match_all('~<a\b[^>]*\shref="([^"]*)"~i', $html, $m);
        foreach (array_unique($m[1]) as $href) {
            $href = html_entity_decode($href);
            if ($href === '' || preg_match('~^(https?:|mailto:|tel:|#|//)~i', $href) === 1) {
                continue;
            }
            $path = $this->normalize($rewriter->href($href) ?? $href);
            $linked[$path] = true;
            if (! isset($known[$path])) {
                $this->add('Sérieux', 'Lien interne cassé', $target, 'Lien vers '.Str::limit($href, 80).' : adresse inconnue.');
            }
        }
    }

    private function normalize(string $url): string
    {
        $path = '/'.trim((string) preg_replace('~[?#].*$~', '', $url), '/');

        return strtolower($path);
    }

    /** @return array<string, true> */
    private function knownPaths(): array
    {
        $paths = ['/' => true, '/contact' => true, '/actualites' => true, '/newsletter' => true];
        foreach (Page::query()->published()->pluck('slug') as $slug) {
            $paths['/'.$slug] = true;
        }
        foreach (Event::query()->published()->pluck('slug') as $slug) {
            $paths['/evenements/'.$slug] = true;
        }
        foreach (Article::query()->published()->pluck('slug') as $slug) {
            $paths['/actualites/'.$slug] = true;
        }
        foreach (LegalDocument::query()->pluck('slug') as $slug) {
            $paths['/'.$slug] = true;
        }
        foreach (Redirect::query()->where('is_active', true)->pluck('from_path') as $from) {
            $paths[$this->normalize((string) $from)] = true;
        }

        return $paths;
    }

    private function add(string $severity, string $check, string $target, string $detail): void
    {
        $this->issues[] = ['severity' => $severity, 'check' => $check, 'target' => $target, 'detail' => $detail];
    }
}
