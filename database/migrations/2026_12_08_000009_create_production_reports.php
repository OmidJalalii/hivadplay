<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  if(!Schema::hasTable('project_weekly_reports'))Schema::create('project_weekly_reports',function(Blueprint $t){
   $t->id();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();
   $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
   $t->date('week_start');$t->date('week_end');$t->unsignedSmallInteger('revision')->default(1);
   $t->string('state',16)->default('draft');$t->unsignedTinyInteger('progress');
   $t->text('completed_work');$t->text('blockers');$t->text('next_plan');
   $t->unsignedBigInteger('downloads')->default(0);$t->unsignedBigInteger('sales_units')->default(0);
   $t->string('metrics_source',250);$t->text('revision_reason')->nullable();
   $t->json('snapshot')->nullable();$t->timestamp('published_at')->nullable();$t->timestamps();
   $t->unique(['game_project_id','week_start','revision'],'pwr_project_week_rev_uq');$t->index(['game_project_id','state','week_start'],'pwr_project_state_week_idx');
  });
  // Resume a partially applied MySQL migration without deleting data.
  if(!Schema::hasIndex('project_weekly_reports',['game_project_id','week_start','revision'],'unique'))Schema::table('project_weekly_reports',fn(Blueprint $t)=>$t->unique(['game_project_id','week_start','revision'],'pwr_project_week_rev_uq'));
  if(!Schema::hasIndex('project_weekly_reports',['game_project_id','state','week_start']))Schema::table('project_weekly_reports',fn(Blueprint $t)=>$t->index(['game_project_id','state','week_start'],'pwr_project_state_week_idx'));
  $existing=collect(Schema::getForeignKeys('project_weekly_reports'))->pluck('columns')->map(fn($c)=>implode(',',$c));
  foreach(['game_project_id'=>'game_projects','created_by'=>'users','published_by'=>'users'] as $column=>$target){if(!$existing->contains($column))Schema::table('project_weekly_reports',fn(Blueprint $t)=>$t->foreign($column,'pwr_'.$column.'_fk')->references('id')->on($target)->restrictOnDelete());}
  if(!Schema::hasTable('project_report_media'))Schema::create('project_report_media',function(Blueprint $t){
   $t->id();$t->foreignId('project_weekly_report_id')->constrained()->restrictOnDelete();
   $t->string('path',200)->unique();$t->string('mime',50);$t->unsignedBigInteger('bytes');$t->string('caption',250)->nullable();$t->timestamps();
  });
 }
 public function down():void{Schema::dropIfExists('project_report_media');Schema::dropIfExists('project_weekly_reports');}
};
