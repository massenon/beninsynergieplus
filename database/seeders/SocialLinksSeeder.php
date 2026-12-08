<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SocialLink;

class SocialLinksSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('social.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(SocialLink::class, $row, $this->only($row, ['network', 'label', 'url', 'position', 'is_visible']));
        }
        $this->importer()->orphans(SocialLink::class, array_column($rows, 'source_key'));
    }
}
