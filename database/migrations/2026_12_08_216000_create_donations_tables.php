<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_funds', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target_amount')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('source_key', 120)->nullable()->unique();
            $table->char('source_hash', 64)->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('donation_fund_id')->nullable()->constrained('donation_funds')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->string('gateway', 20)->default('record_only');
            $table->string('payment_method', 20)->nullable();
            $table->unsignedBigInteger('amount')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->text('first_name');
            $table->text('last_name');
            $table->text('email');
            $table->char('email_hash', 64)->index();
            $table->text('how_heard')->nullable();
            $table->string('external_reference', 120)->nullable();
            $table->json('gateway_meta')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reconciled_at')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('transaction_note', 120)->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_contact_at')->nullable();
            $table->date('retention_until')->nullable()->index();
            $table->timestamp('anonymized_at')->nullable();
            $table->char('ip_hash', 32)->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['status', 'created_at']);
            $table->unique(['gateway', 'external_reference']);
        });

        Schema::create('donation_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->restrictOnDelete();
            $table->string('number', 20)->unique();
            $table->string('verification_code', 16)->unique();
            $table->timestamp('issued_at');
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('donation_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donation_id')->constrained('donations')->restrictOnDelete();
            $table->string('type', 20);
            $table->bigInteger('amount');
            $table->char('currency', 3)->default('XOF');
            $table->timestamp('occurred_at');
            $table->timestamp('reconciled_at')->nullable();
            $table->foreignId('reconciled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['donation_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_ledger_entries');
        Schema::dropIfExists('donation_certificates');
        Schema::dropIfExists('donations');
        Schema::dropIfExists('donation_funds');
    }
};
