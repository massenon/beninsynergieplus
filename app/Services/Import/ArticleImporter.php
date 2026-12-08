<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Article;
use App\Models\ArticleCategory;
use App\Models\Media;
use App\Models\Tag;
use Illuminate\Support\Str;
use Symfony\Component\Yaml\Yaml;

/**
 * Importe les articles Markdown (frontmatter YAML : SEO, FAQ, sources). Les articles retrouvés « perdus » et ceux
 * qui contiennent un marqueur « [À compléter par BESYP : … ] » ou une date `2026-12-xx` restent en BROUILLON :
 * aucun fait n'est inventé et rien n'est publié sans décision de l'éditeur.
 */
final class ArticleImporter
{
    /** Articles de l'ancien site dont le texte n'a pas été sauvegardé : slug => clé du média de couverture. */
    public const LOST = [
        'leaders-religieux-et-sante-ensemble-contre-la-stigmatisation' => 'img/actu-1',
        'droits-humains-et-vih-former-pour-mieux-proteger' => 'img/actu-2',
        'diner-de-plaidoyer-telethon-2024-un-elan-national' => 'img/actu-3',
    ];

    public function __construct(private readonly ContentImporter $importer) {}

    /** @return list<array<string, mixed>> articles lus (frontmatter + corps) */
    public function read(string $dir): array
    {
        $out = [];
        $files = glob(rtrim($dir, '/\\').'/*.md') ?: [];
        sort($files);
        foreach ($files as $file) {
            if (strtolower(basename($file)) === 'readme.md') {
                continue;
            }
            $raw = str_replace("\r\n", "\n", (string) file_get_contents($file));
            if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $raw, $m)) {
                $this->importer->report->warn('Article '.basename($file).' : frontmatter introuvable, ignoré.');

                continue;
            }
            /** @var array<string, mixed> $meta */
            $meta = Yaml::parse($m[1]);
            $meta['body_markdown'] = trim($m[2]);
            $meta['slug'] ??= basename($file, '.md');
            $out[] = $meta;
        }

        return $out;
    }

    /** @return array{created: int, updated: int, unchanged: int, ignored: int} */
    public function import(string $dir): array
    {
        $totals = ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'ignored' => 0];
        $keys = [];
        foreach ($this->read($dir) as $meta) {
            $slug = (string) $meta['slug'];
            $keys[] = 'article.'.$slug;
            $body = (string) $meta['body_markdown'];
            $title = (string) $meta['title'];
            $body = (string) preg_replace('/\A#\s+.*\n+/', '', $body);
            $placeholders = substr_count($body, '[À compléter');
            $row = ['source_key' => 'article.'.$slug] + $meta;

            $cover = self::LOST[$slug] ?? null;
            $coverId = $cover === null ? null : Media::query()->where('source_key', $cover)->value('id');
            $category = isset($meta['category']) ? ArticleCategory::query()->firstOrCreate(
                ['slug' => Str::slug((string) $meta['category'])],
                ['name' => (string) $meta['category']],
            ) : null;

            $faq = [];
            foreach ((array) ($meta['faq'] ?? []) as $item) {
                $faq[] = ['question' => (string) ($item['q'] ?? ''), 'answer' => (string) ($item['a'] ?? '')];
            }

            [$outcome, $article] = $this->importer->upsert(Article::class, $row, [
                'slug' => $slug,
                'title' => $title,
                'excerpt' => $meta['excerpt'] ?? null,
                'body' => Str::markdown($body, ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                'category_id' => $category?->id,
                'cover_media_id' => $coverId,
                'image_alt' => $meta['image_alt'] ?? null,
                'image_title' => $meta['image_title'] ?? null,
                'image_brief' => $meta['image_brief'] ?? null,
                'reading_time' => $meta['reading_time'] ?? null,
                'status' => 'draft',
                'published_at' => null,
                'meta_title' => $meta['meta_title'] ?? null,
                'meta_description' => $meta['meta_description'] ?? null,
                'faq' => $faq,
                'sources' => array_values((array) ($meta['sources'] ?? [])),
                'to_verify' => array_values((array) ($meta['to_verify'] ?? [])),
            ]);
            $totals[$outcome]++;

            if ($article instanceof Article && in_array($outcome, ['created', 'updated'], true)) {
                $tagIds = [];
                foreach ((array) ($meta['tags'] ?? []) as $name) {
                    $tagIds[] = Tag::query()->firstOrCreate(['slug' => Str::slug((string) $name)], ['name' => (string) $name])->id;
                }
                $article->tags()->sync($tagIds);
            }

            if ($placeholders > 0) {
                $this->importer->report->warn("Article {$slug} : {$placeholders} marqueur(s) « À compléter » : reste en brouillon.");
            }
            if (isset(self::LOST[$slug])) {
                $this->importer->report->warn("Article {$slug} : article perdu de l'ancien site, texte réécrit sans faits : brouillon.");
            }
            if (str_contains((string) ($meta['published_at'] ?? ''), 'xx')) {
                $this->importer->report->warn("Article {$slug} : date de publication à fixer par l'éditeur (2026-12-xx).");
            }
        }
        $this->importer->orphans(Article::class, $keys);

        return $totals;
    }
}
