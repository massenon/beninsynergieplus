<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Event;

class EventsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('events.json');
        foreach ($rows as $row) {
            $attributes = $this->only($row, ['slug', 'title', 'category', 'tag_label', 'summary', 'lead', 'body', 'agenda_items', 'closing_quote', 'cta', 'date_precision', 'is_featured', 'position', 'status', 'seo_title', 'seo_description'])
                + $this->mediaColumns($row, ['card_media' => 'card_media_id', 'hero_media' => 'hero_media_id', 'poster_media' => 'poster_media_id', 'og_image_media' => 'og_image_media_id']);
            $attributes['published_at'] = null;
            $this->importer()->upsert(Event::class, $row, $attributes);
        }
        $this->importer()->orphans(Event::class, array_column($rows, 'source_key'));
    }
}
