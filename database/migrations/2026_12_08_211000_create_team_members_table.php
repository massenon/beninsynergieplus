<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $table->string('display_name', 120)->nullable();
            $table->string('role_title', 255);
            $table->foreignId('photo_media_id')->nullable()->constrained('media')->nullOnDelete();
            $table->text('bio')->nullable();
            $table->boolean('caption_in_image')->default(false);
            $table->date('consent_obtained_at')->nullable();
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('is_low')->default(false);
            $table->boolean('is_visible')->default(true);
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('team_members');
    }
};
