<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stage_messages', function (Blueprint $table) {
            $table->string('image_path')->nullable();
            $table->string('image_mime', 24)->nullable();
            $table->char('image_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stage_messages', fn (Blueprint $table) => $table->dropColumn(['image_path', 'image_mime', 'image_hash']));
    }
};
