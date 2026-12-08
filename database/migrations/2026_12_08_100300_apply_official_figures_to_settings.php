<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Chiffres officiels validés le 2026-12-08 : 50 associations, création en 2010.
     * Ne remplace que les anciennes valeurs par défaut (une modification manuelle ultérieure est conservée).
     */
    public function up(): void
    {
        $rows = DB::table('settings')->whereIn('key', ['stats.founded_year', 'stats.associations_count'])->get()->keyBy('key');

        if ($row = $rows->get('stats.founded_year')) {
            $update = ['is_open_question' => false, 'label' => 'Année de création du réseau (officielle : 2010 ; pilote les années d\'actions)'];
            if ((int) json_decode((string) $row->value) === 2012) {
                $update['value'] = json_encode(2010);
            }
            DB::table('settings')->where('id', $row->id)->update($update);
        }

        if ($row = $rows->get('stats.associations_count')) {
            $update = ['is_open_question' => false, 'label' => 'Associations affiliées (chiffre officiel : 50)'];
            if ((int) json_decode((string) $row->value) === 20) {
                $update['value'] = json_encode(50);
            }
            DB::table('settings')->where('id', $row->id)->update($update);
        }
    }

    public function down(): void
    {
        // Données : pas de retour arrière (les anciennes valeurs étaient des hypothèses).
    }
};
