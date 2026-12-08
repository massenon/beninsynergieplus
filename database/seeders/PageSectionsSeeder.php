<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;

class PageSectionsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $keys = [];
        foreach ($this->data('sections.json') as $pageKey => $sections) {
            $page = Page::query()->where('key', $pageKey)->first();
            if ($page === null) {
                $this->importer()->report->warn("Page {$pageKey} introuvable : sections ignorées (lancer PagesSeeder).");

                continue;
            }
            foreach ($sections as $row) {
                $keys[] = $row['source_key'];
                $this->importer()->upsert(PageSection::class, $row, ['page_id' => $page->id] + $this->only($row, ['type', 'anchor', 'variant', 'position', 'is_visible', 'data']));
            }
        }
        $this->importer()->orphans(PageSection::class, $keys);
    }
}
