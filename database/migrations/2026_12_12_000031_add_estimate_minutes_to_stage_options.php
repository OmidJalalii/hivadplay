<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stage_options', fn(Blueprint $table) => $table->unsignedInteger('estimate_minutes')->nullable());
        DB::table('stage_options')->whereNotNull('estimate_days')
            ->update(['estimate_minutes' => DB::raw('estimate_days * 1440')]);
    }

    public function down(): void
    {
        Schema::table('stage_options', fn(Blueprint $table) => $table->dropColumn('estimate_minutes'));
    }
};
