<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Colonnes de compte propres à BESYP (administration et espace membre). */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('password');
            $table->timestamp('password_changed_at')->nullable()->after('is_active');
            $table->timestamp('last_login_at')->nullable()->after('password_changed_at');
            // Empreinte HMAC tronquée de l'IP (jamais l'IP en clair, SRS-SEC-22)
            $table->string('last_login_ip_hash', 32)->nullable()->after('last_login_at');
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn(['is_active', 'password_changed_at', 'last_login_at', 'last_login_ip_hash']);
        });
    }
};
