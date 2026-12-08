<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\NavigationItem;
use App\Models\Page;

class NavigationSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('navigation.json');
        $pages = Page::query()->pluck('id', 'slug');
        foreach ($rows as $row) {
            $slug = ltrim((string) $row['url'], '/');
            $pageId = str_starts_with((string) $row['url'], '/') ? ($pages[$slug] ?? null) : null;
            $this->importer()->upsert(NavigationItem::class, $row, ['page_id' => $pageId] + $this->only($row, ['menu', 'label', 'url', 'anchor', 'style', 'opens_new_tab', 'position', 'is_visible']));
        }
        $this->importer()->orphans(NavigationItem::class, array_column($rows, 'source_key'));
    }
}
