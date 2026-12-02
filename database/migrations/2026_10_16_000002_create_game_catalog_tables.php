<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('studios', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name'); $table->string('legal_name')->nullable();
            $table->text('bio_fa')->nullable(); $table->text('bio_en')->nullable();
            $table->string('website')->nullable(); $table->string('country')->nullable(); $table->string('city')->nullable();
            $table->enum('verification_status', ['unverified', 'pending', 'verified', 'rejected'])->default('unverified')->index();
            $table->timestamps();
        });

        Schema::create('games', function (Blueprint $table) {
            $table->id(); $table->foreignId('studio_id')->constrained()->cascadeOnDelete(); $table->string('slug')->unique();
            $table->string('title_fa'); $table->string('title_en')->nullable();
            $table->string('short_description_fa', 320); $table->string('short_description_en', 320)->nullable();
            $table->longText('description_fa')->nullable(); $table->longText('description_en')->nullable();
            $table->string('genre')->index(); $table->json('platforms');
            $table->enum('release_status', ['concept', 'prototype', 'early_access', 'released'])->default('released')->index();
            $table->string('audience')->nullable(); $table->string('cover_path')->nullable();
            $table->string('trailer_url')->nullable(); $table->string('play_url')->nullable();
            $table->unsignedBigInteger('declared_players')->nullable();
            $table->boolean('is_featured')->default(false)->index(); $table->boolean('is_demo')->default(false);
            $table->boolean('allows_ads')->default(false)->index(); $table->boolean('allows_investment')->default(false)->index();
            $table->boolean('allows_customization')->default(false)->index(); $table->boolean('allows_campaigns')->default(false)->index();
            $table->enum('status', ['draft', 'submitted', 'reviewing', 'changes_requested', 'approved', 'published', 'suspended', 'rejected'])->default('draft')->index();
            $table->timestamp('published_at')->nullable(); $table->timestamps();
        });

        Schema::create('game_media', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['cover', 'screenshot', 'trailer', 'gameplay']); $table->string('path');
            $table->string('alt_fa')->nullable(); $table->string('alt_en')->nullable(); $table->unsignedSmallInteger('sort_order')->default(0); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('game_media'); Schema::dropIfExists('games'); Schema::dropIfExists('studios'); }
};

