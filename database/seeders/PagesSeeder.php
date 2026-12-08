<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;

class PagesSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('pages.json');
        foreach ($rows as $row) {
            $attributes = $this->only($row, ['key', 'slug', 'template', 'title', 'h1', 'lead', 'breadcrumb_label', 'status', 'seo_title', 'seo_description', 'og_title', 'og_description', 'robots', 'sitemap_priority', 'is_system'])
                + $this->mediaColumns($row, ['hero_media' => 'hero_media_id']);
            $attributes['published_at'] = null;
            $this->importer()->upsert(Page::class, $row, $attributes);
        }
        $this->importer()->orphans(Page::class, array_column($rows, 'source_key'));
    }
}
