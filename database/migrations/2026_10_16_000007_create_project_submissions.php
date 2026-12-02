<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('game_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('status', 24)->default('draft')->index();
            $table->json('data');
            $table->json('files');
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('project_submissions'); }
};
