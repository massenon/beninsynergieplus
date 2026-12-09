<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Phase 7 : le menu de l'en-tête public est lu dans `navigation_items`. Les entrées « Actualités » et « Contact » (EC-11, phase 6)
 * étaient seulement dans le gabarit : on les ajoute, avec l'ordre du gabarit. Idempotent ; ne touche pas aux lignes modifiées à la main.
 */
return new class extends Migration
{
    public function up(): void
    {
        $positions = ['nav.header.1' => 1, 'nav.header.2' => 2, 'nav.header.3' => 3, 'nav.header.4' => 5, 'nav.header.5' => 7];
        foreach ($positions as $key => $pos) {
            DB::table('navigation_items')->where('source_key', $key)->whereNull('edited_at')->update(['position' => $pos]);
        }
        foreach ([['nav.header.6', 'Actualités', '/actualites', 4, 'actualites'], ['nav.header.7', 'Contact', '/contact', 6, 'contact']] as [$key, $label, $url, $pos, $slug]) {
            if (DB::table('navigation_items')->where('source_key', $key)->exists()) {
                continue;
            }
            DB::table('navigation_items')->insert([
                'menu' => 'header', 'label' => $label, 'url' => $url, 'style' => 'leaf', 'opens_new_tab' => false, 'position' => $pos, 'is_visible' => true,
                'page_id' => DB::table('pages')->where('slug', $slug)->value('id'), 'source_key' => $key, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('navigation_items')->whereIn('source_key', ['nav.header.6', 'nav.header.7'])->delete();
    }
};
