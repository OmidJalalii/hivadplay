<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stage_councils', fn(Blueprint $table) => $table->unsignedInteger('settled_rounds')->default(0)->change());
        Schema::table('council_ballots', fn(Blueprint $table) => $table->unsignedInteger('round')->change());
        Schema::table('question_ballots', fn(Blueprint $table) => $table->unsignedInteger('round')->default(1)->change());
        Schema::table('council_capital_requests', fn(Blueprint $table) => $table->unsignedInteger('round')->change());
    }

    public function down(): void
    {
        // Keep widened round identifiers so previously recorded votes remain representable.
    }
};
