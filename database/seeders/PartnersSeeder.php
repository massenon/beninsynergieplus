<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Partner;

class PartnersSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('partners.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(Partner::class, $row, $this->only($row, ['name', 'category', 'position', 'is_visible']) + $this->mediaColumns($row, ['logo_media' => 'logo_media_id']));
        }
        $this->importer()->orphans(Partner::class, array_column($rows, 'source_key'));
    }
}
