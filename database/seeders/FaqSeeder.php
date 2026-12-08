<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\FaqGroup;
use App\Models\FaqItem;

class FaqSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $data = $this->data('faq.json');
        $groups = [];
        foreach ($data['groups'] as $group) {
            $groups[$group['key']] = FaqGroup::query()->firstOrCreate(['key' => $group['key']], ['label' => $group['label']]);
        }
        foreach ($data['items'] as $row) {
            $this->importer()->upsert(FaqItem::class, $row, ['faq_group_id' => $groups[$row['group']]->id] + $this->only($row, ['question', 'answer', 'position', 'is_visible']));
        }
        $this->importer()->orphans(FaqItem::class, array_column($data['items'], 'source_key'));
    }
}
