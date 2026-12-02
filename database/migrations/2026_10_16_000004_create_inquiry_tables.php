<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('investor_profiles', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('investor_type', ['individual', 'company', 'fund']); $table->decimal('ticket_min', 15, 0)->nullable();
            $table->decimal('ticket_max', 15, 0); $table->string('currency', 8)->default('IRR');
            $table->json('genres')->nullable(); $table->json('platforms')->nullable(); $table->json('stages')->nullable(); $table->text('bio')->nullable();
            $table->enum('visibility', ['private', 'matched_only', 'public_summary'])->default('matched_only');
            $table->enum('verification_status', ['unverified', 'pending', 'verified', 'rejected'])->default('unverified')->index(); $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['ad', 'investment_intro', 'customization', 'campaign'])->index();
            $table->string('name'); $table->string('company')->nullable(); $table->string('phone', 24); $table->string('email');
            $table->decimal('budget_min', 15, 0)->nullable(); $table->decimal('budget_max', 15, 0)->nullable(); $table->date('desired_start_at')->nullable();
            $table->text('message')->nullable(); $table->json('payload')->nullable();
            $table->enum('status', ['new', 'reviewing', 'needs_info', 'qualified', 'introduced', 'negotiation', 'quoted', 'contracted', 'in_progress', 'delivered', 'closed', 'cancelled'])->default('new')->index();
            $table->timestamps();
        });

        Schema::create('introductions', function (Blueprint $table) {
            $table->id(); $table->foreignId('inquiry_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('investor_profile_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('requester_approved')->default(false); $table->boolean('recipient_approved')->default(false);
            $table->enum('fee_status', ['not_required', 'pending', 'paid', 'refunded'])->default('pending');
            $table->timestamp('contact_unlocked_at')->nullable(); $table->timestamp('meeting_at')->nullable(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('introductions'); Schema::dropIfExists('inquiries'); Schema::dropIfExists('investor_profiles'); }
};

