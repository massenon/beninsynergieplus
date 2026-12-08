<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Services\Import\ArticleImporter;

/** Articles Markdown de database/content/articles (frontmatter -> SEO). Tous en brouillon : voir ArticleImporter. */
class ArticlesSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        (new ArticleImporter($this->importer()))->import((string) config('besyp.articles_path'));
    }
}
