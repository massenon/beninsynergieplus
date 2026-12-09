<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Revue des textes alternatifs PROPOSÉS (phase 5, ADR-39) : une ligne par média. Rien n'atteint `media.alt` (donc le site public)
     * tant qu'une personne habilitée n'a pas validé la ligne ; le statut « proposed » est le statut initial.
     */
    public function up(): void
    {
        Schema::create('media_alt_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('media_id')->unique()->constrained('media')->cascadeOnDelete();
            $table->string('source_key', 120)->index();
            $table->string('proposed_alt', 255);
            $table->string('proposed_title', 255);
            $table->text('note')->nullable();
            $table->string('status', 12)->default('proposed')->index();
            $table->string('final_alt', 255)->nullable();
            $table->string('final_title', 255)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `media_alt_reviews` ADD CONSTRAINT `chk_media_alt_reviews_status` CHECK (`status` IN ('proposed', 'validated', 'rejected'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_alt_reviews');
    }
};
