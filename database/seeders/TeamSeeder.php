<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\TeamMember;

class TeamSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('team.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(TeamMember::class, $row, $this->only($row, ['display_name', 'role_title', 'caption_in_image', 'position', 'is_low', 'is_visible']) + $this->mediaColumns($row, ['photo_media' => 'photo_media_id']));
        }
        $this->importer()->orphans(TeamMember::class, array_column($rows, 'source_key'));
    }
}
