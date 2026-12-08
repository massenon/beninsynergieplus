<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('navigation_items', function (Blueprint $table) {
            $table->id();
            $table->string('menu', 30);
            $table->foreignId('parent_id')->nullable()->constrained('navigation_items')->cascadeOnDelete();
            $table->string('label', 120);
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('url', 255)->nullable();
            $table->string('anchor', 60)->nullable();
            $table->string('style', 20)->nullable();
            $table->boolean('opens_new_tab')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->index(['menu', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('navigation_items');
    }
};
