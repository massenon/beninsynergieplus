<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Redirect;

class RedirectsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('redirects.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(Redirect::class, $row, $this->only($row, ['from_path', 'to_path', 'status_code', 'is_active']));
        }
        $this->importer()->orphans(Redirect::class, array_column($rows, 'source_key'));
    }
}
