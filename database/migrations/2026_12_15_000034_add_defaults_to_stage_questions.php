<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stage_questions', function (Blueprint $table) {
            $table->json('default_option_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('stage_questions', function (Blueprint $table) {
            $table->dropColumn('default_option_ids');
        });
    }
};
