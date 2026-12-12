<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stage_councils', fn(Blueprint $table) => $table->json('window_overrides')->nullable());
    }

    public function down(): void
    {
        Schema::table('stage_councils', fn(Blueprint $table) => $table->dropColumn('window_overrides'));
    }
};
