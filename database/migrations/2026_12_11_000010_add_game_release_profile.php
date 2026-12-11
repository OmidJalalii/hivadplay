<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  foreach(['release_draft','release_profile'] as $column)if(!Schema::hasColumn('game_projects',$column))Schema::table('game_projects',fn(Blueprint $t)=>$t->json($column)->nullable());
  if(!Schema::hasColumn('game_projects','released_at'))Schema::table('game_projects',fn(Blueprint $t)=>$t->timestamp('released_at')->nullable());
  if(!Schema::hasColumn('project_weekly_reports','installs'))Schema::table('project_weekly_reports',fn(Blueprint $t)=>$t->unsignedBigInteger('installs')->nullable());
 }
 public function down():void{
  Schema::table('project_weekly_reports',fn(Blueprint $t)=>$t->dropColumn('installs'));
  Schema::table('game_projects',fn(Blueprint $t)=>$t->dropColumn(['release_draft','release_profile','released_at']));
 }
};
