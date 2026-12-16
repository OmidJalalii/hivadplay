<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
 public function up(): void {
  // MySQL can commit each schema change separately. Resume any partial migration.
  if (!Schema::hasColumn('game_projects','public_released_at')) {
   Schema::table('game_projects', fn (Blueprint $table) => $table->timestamp('public_released_at')->nullable());
  }
  if (!Schema::hasColumn('project_weekly_reports','is_update')) {
   Schema::table('project_weekly_reports', fn (Blueprint $table) => $table->boolean('is_update')->default(false));
  }
  if (!Schema::hasIndex('project_weekly_reports','pwr_project_week_kind_rev_uq','unique')) {
   Schema::table('project_weekly_reports', fn (Blueprint $table) =>
    $table->unique(['game_project_id','week_start','is_update','revision'],'pwr_project_week_kind_rev_uq'));
  }
  if (Schema::hasIndex('project_weekly_reports','pwr_project_week_rev_uq','unique')) {
   Schema::table('project_weekly_reports', fn (Blueprint $table) => $table->dropUnique('pwr_project_week_rev_uq'));
  }
 }

 public function down(): void {
  Schema::table('project_weekly_reports', function (Blueprint $table) {
   $table->unique(['game_project_id','week_start','revision'],'pwr_project_week_rev_uq');
   $table->dropUnique('pwr_project_week_kind_rev_uq');
   $table->dropColumn('is_update');
  });
  Schema::table('game_projects', fn (Blueprint $table) => $table->dropColumn('public_released_at'));
 }
};
