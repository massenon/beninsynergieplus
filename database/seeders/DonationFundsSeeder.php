<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\DonationFund;

/** Fonds par défaut (structure seulement : aucun objectif chiffré n'est inventé, à définir par BESYP). */
class DonationFundsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $row = ['source_key' => 'fund.general', 'slug' => 'general', 'name' => 'Fonds général', 'is_default' => true, 'is_active' => true, 'position' => 1];
        $this->importer()->upsert(DonationFund::class, $row, $this->only($row, ['slug', 'name', 'is_default', 'is_active', 'position']) + ['currency' => 'XOF']);
    }
}
