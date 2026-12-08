<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consents', function (Blueprint $table) {
            $table->id();
            $table->morphs('consentable');
            $table->string('purpose', 20);
            $table->foreignId('legal_document_version_id')->nullable()->constrained('legal_document_versions')->restrictOnDelete();
            $table->timestamp('granted_at');
            $table->timestamp('withdrawn_at')->nullable();
            $table->char('ip_hash', 32)->nullable();
            $table->timestamps();
            $table->index(['purpose', 'granted_at']);
        });

        Schema::create('data_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('type', 20);
            $table->char('requester_email_hash', 64)->index();
            $table->text('requester_email');
            $table->string('status', 20)->default('received');
            $table->timestamp('received_at');
            $table->date('due_at');
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('outcome', 255)->nullable();
            $table->foreignId('contact_message_id')->nullable()->constrained('contact_messages')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('internal_notes', function (Blueprint $table) {
            $table->id();
            $table->morphs('notable');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('outbound_emails', function (Blueprint $table) {
            $table->id();
            $table->morphs('mailable');
            $table->string('subject', 190);
            $table->text('body')->nullable();
            $table->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 20)->default('queued');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbound_emails');
        Schema::dropIfExists('internal_notes');
        Schema::dropIfExists('data_requests');
        Schema::dropIfExists('consents');
    }
};
