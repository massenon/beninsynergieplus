<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legal_documents', function (Blueprint $table) {
            $table->id();
            $table->string('key', 40)->unique();
            $table->string('slug', 120)->unique();
            $table->string('title', 190);
            $table->string('h1', 190);
            $table->string('description', 320)->nullable();
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
        });

        Schema::create('legal_document_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('legal_document_id')->constrained('legal_documents')->cascadeOnDelete();
            $table->unsignedSmallInteger('version');
            $table->mediumText('body');
            $table->string('status', 20)->default('draft');
            $table->date('effective_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->string('change_note', 255)->nullable();
            $table->string('validated_by_label', 120)->nullable();
            $table->date('validated_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->unique(['legal_document_id', 'version']);
        });

        Schema::table('legal_documents', function (Blueprint $table) {
            $table->foreign('published_version_id')->references('id')->on('legal_document_versions')->nullOnDelete();
        });

        Schema::create('cookie_definitions', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('purpose', 255);
            $table->string('storage_type', 20)->default('cookie');
            $table->string('category', 20)->default('necessary');
            $table->string('duration', 60);
            $table->string('provider', 120)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropForeign(['published_version_id']);
        });
        Schema::dropIfExists('cookie_definitions');
        Schema::dropIfExists('legal_document_versions');
        Schema::dropIfExists('legal_documents');
    }
};
