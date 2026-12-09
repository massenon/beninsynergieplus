<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** `ContactMessage` déclare une anonymisation datée (HasPersonalData::hasAnonymizedAt) : la colonne manquait au schéma de la phase 2 (découvert par le test d'effacement de la phase 8). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->timestamp('anonymized_at')->nullable()->after('retention_until');
        });
    }

    public function down(): void
    {
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropColumn('anonymized_at');
        });
    }
};
