<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('type', 40);
            $table->string('anchor', 60)->nullable();
            $table->string('variant', 40)->nullable();
            $table->unsignedSmallInteger('position');
            $table->boolean('is_visible')->default(true);
            $table->json('data');
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->unique(['page_id', 'position']);
            $table->index(['page_id', 'is_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
