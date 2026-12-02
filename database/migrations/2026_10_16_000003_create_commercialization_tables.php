<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('ad_slots', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('title_fa'); $table->string('title_en')->nullable(); $table->string('placement');
            $table->string('media_type'); $table->string('format')->nullable(); $table->unsignedSmallInteger('duration_days')->default(30);
            $table->unsignedBigInteger('estimated_views')->nullable(); $table->decimal('price', 15, 0)->nullable(); $table->string('currency', 8)->default('IRR');
            $table->string('preview_path')->nullable(); $table->boolean('exclusive_category')->default(false);
            $table->enum('status', ['available', 'reserved', 'sold', 'inactive'])->default('available')->index(); $table->timestamps();
        });

        Schema::create('customization_options', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->constrained()->cascadeOnDelete(); $table->string('key');
            $table->string('title_fa'); $table->string('title_en')->nullable(); $table->text('description_fa')->nullable(); $table->text('description_en')->nullable();
            $table->enum('complexity', ['simple', 'medium', 'advanced'])->default('simple'); $table->decimal('base_price', 15, 0)->nullable();
            $table->unsignedSmallInteger('delivery_days')->nullable(); $table->boolean('is_available')->default(true); $table->timestamps();
        });

        Schema::create('campaign_packages', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->string('title_fa'); $table->string('title_en')->nullable(); $table->string('occasion')->nullable();
            $table->unsignedSmallInteger('duration_days')->default(14); $table->unsignedInteger('capacity')->nullable(); $table->json('features');
            $table->decimal('base_price', 15, 0)->nullable(); $table->string('currency', 8)->default('IRR'); $table->boolean('is_active')->default(true); $table->timestamps();
        });

        Schema::create('investment_opportunities', function (Blueprint $table) {
            $table->id(); $table->foreignId('game_id')->unique()->constrained()->cascadeOnDelete();
            $table->enum('stage', ['prototype', 'production', 'published_growth', 'porting', 'marketing']);
            $table->decimal('amount_min', 15, 0)->nullable(); $table->decimal('amount_max', 15, 0); $table->string('currency', 8)->default('IRR');
            $table->text('use_of_funds_fa'); $table->text('use_of_funds_en')->nullable(); $table->json('collaboration_types');
            $table->enum('status', ['draft', 'open', 'paused', 'matched', 'closed'])->default('draft')->index(); $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('investment_opportunities'); Schema::dropIfExists('campaign_packages'); Schema::dropIfExists('customization_options'); Schema::dropIfExists('ad_slots'); }
};

