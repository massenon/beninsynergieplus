<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Complète la table de la phase 0 (type, visibilité publique, auteur de la dernière modification). */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('type', 20)->default('string')->after('value');
            $table->boolean('is_public')->default(false)->after('type');
            $table->foreignId('updated_by')->nullable()->after('is_open_question')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn(['type', 'is_public']);
        });
    }
};
