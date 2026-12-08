<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Program;
use App\Models\ProgramPillar;

class ProgramsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('programs.json');
        $pillarKeys = [];
        foreach ($rows as $row) {
            $pillars = $row['pillars'] ?? [];
            unset($row['pillars']);
            $attributes = $this->only($row, ['kind', 'anchor', 'title', 'subtitle', 'summary', 'items', 'cta_label', 'cta_url', 'cta_style', 'position'])
                + $this->mediaColumns($row, ['media' => 'media_id']);
            [, $program] = $this->importer()->upsert(Program::class, $row, $attributes);

            foreach ($pillars as $pillar) {
                $pillarKeys[] = $pillar['source_key'];
                $this->importer()->upsert(ProgramPillar::class, $pillar, ['program_id' => $program->id] + $this->only($pillar, ['position', 'title']));
            }
        }
        $this->importer()->orphans(Program::class, array_column($rows, 'source_key'));
        $this->importer()->orphans(ProgramPillar::class, $pillarKeys);
    }
}
