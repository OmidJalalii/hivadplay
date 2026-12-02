<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('ad_slots', function (Blueprint $table) {
            $table->text('description_fa')->nullable()->after('title_en');
            $table->text('description_en')->nullable()->after('description_fa');
            $table->string('placement_scene_fa')->nullable()->after('placement');
            $table->string('placement_scene_en')->nullable()->after('placement_scene_fa');
            $table->unsignedSmallInteger('visibility_seconds')->nullable()->after('format');
            $table->string('view_frequency')->nullable()->after('visibility_seconds');
            $table->json('device_targets')->nullable()->after('view_frequency');
            $table->text('audience_note_fa')->nullable()->after('device_targets');
            $table->text('audience_note_en')->nullable()->after('audience_note_fa');
            $table->text('technical_requirements_fa')->nullable()->after('audience_note_en');
            $table->text('technical_requirements_en')->nullable()->after('technical_requirements_fa');
            $table->unsignedSmallInteger('asset_width')->nullable()->after('technical_requirements_en');
            $table->unsignedSmallInteger('asset_height')->nullable()->after('asset_width');
            $table->unsignedSmallInteger('video_max_seconds')->nullable()->after('asset_height');
            $table->date('starts_at')->nullable()->after('exclusive_category');
            $table->date('ends_at')->nullable()->after('starts_at');
        });

        Schema::create('ad_slot_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_slot_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['image', 'video']);
            $table->string('path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('caption_fa')->nullable();
            $table->string('caption_en')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_slot_media');
        Schema::table('ad_slots', function (Blueprint $table) {
            $table->dropColumn(['description_fa','description_en','placement_scene_fa','placement_scene_en','visibility_seconds','view_frequency','device_targets','audience_note_fa','audience_note_en','technical_requirements_fa','technical_requirements_en','asset_width','asset_height','video_max_seconds','starts_at','ends_at']);
        });
    }
};
