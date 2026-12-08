<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\CookieDefinition;

class CookieDefinitionsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('cookies.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(CookieDefinition::class, $row, $this->only($row, ['name', 'purpose', 'storage_type', 'category', 'duration', 'is_active', 'position']));
        }
        $this->importer()->orphans(CookieDefinition::class, array_column($rows, 'source_key'));
    }
}
