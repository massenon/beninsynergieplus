<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('membership_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->string('status', 20)->default('new');
            $table->text('first_name');
            $table->text('last_name');
            $table->text('email');
            $table->char('email_hash', 64)->index();
            $table->text('phone')->nullable();
            $table->text('profession')->nullable();
            $table->text('address')->nullable();
            $table->text('city')->nullable();
            $table->json('interests')->nullable();
            $table->text('skills')->nullable();
            $table->text('motivations')->nullable();
            $table->text('experience')->nullable();
            $table->text('decision_reason')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at');
            $table->timestamp('decided_at')->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_contact_at')->nullable();
            $table->date('retention_until')->nullable()->index();
            $table->timestamp('anonymized_at')->nullable();
            $table->char('ip_hash', 32)->nullable();
            $table->softDeletes();
            $table->timestamps();
            $table->index(['status', 'submitted_at']);
        });

        Schema::create('members', function (Blueprint $table) {
            $table->id();
            $table->string('member_number', 20)->unique();
            $table->foreignId('application_id')->nullable()->unique()->constrained('membership_applications')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->text('first_name');
            $table->text('last_name');
            $table->text('email');
            $table->char('email_hash', 64)->index();
            $table->text('phone')->nullable();
            $table->text('city')->nullable();
            $table->string('status', 20)->default('active');
            $table->date('joined_at');
            $table->date('left_at')->nullable();
            $table->text('end_reason')->nullable();
            $table->date('retention_until')->nullable()->index();
            $table->timestamp('anonymized_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('member_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->text('phone')->nullable();
            $table->text('city')->nullable();
            $table->json('interests')->nullable();
            $table->boolean('newsletter_opt_in')->default(false);
            $table->timestamps();
        });

        Schema::create('membership_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedBigInteger('amount')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('donation_id')->nullable()->constrained('donations')->nullOnDelete();
            $table->string('note', 255)->nullable();
            $table->timestamps();
            $table->index(['member_id', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_subscriptions');
        Schema::dropIfExists('member_profiles');
        Schema::dropIfExists('members');
        Schema::dropIfExists('membership_applications');
    }
};
