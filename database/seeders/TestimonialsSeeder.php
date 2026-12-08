<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Testimonial;

class TestimonialsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('testimonials.json');
        foreach ($rows as $row) {
            $this->importer()->upsert(Testimonial::class, $row, $this->only($row, ['quote', 'author_label', 'position', 'is_visible']));
        }
        $this->importer()->orphans(Testimonial::class, array_column($rows, 'source_key'));
    }
}
