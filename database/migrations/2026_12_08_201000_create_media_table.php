<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 26)->unique();
            $table->string('collection', 30)->index();
            $table->string('disk', 20)->default('public');
            $table->string('directory', 60)->default('');
            $table->string('base_name', 190)->index();
            $table->string('extension', 8);
            $table->json('widths')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('mime', 100);
            $table->unsignedInteger('size')->default(0);
            $table->char('checksum', 64)->nullable();
            $table->string('alt', 255)->nullable();
            $table->string('title', 255)->nullable();
            $table->string('caption', 255)->nullable();
            $table->string('credit', 255)->nullable();
            $table->string('license_status', 20)->default('to_check')->index();
            $table->text('license_note')->nullable();
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
