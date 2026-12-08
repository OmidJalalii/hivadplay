<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  Schema::create('project_weekly_reports',function(Blueprint $t){
   $t->id();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();
   $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('published_by')->nullable()->constrained('users')->restrictOnDelete();
   $t->date('week_start');$t->date('week_end');$t->unsignedSmallInteger('revision')->default(1);
   $t->string('state',16)->default('draft');$t->unsignedTinyInteger('progress');
   $t->text('completed_work');$t->text('blockers');$t->text('next_plan');
   $t->unsignedBigInteger('downloads')->default(0);$t->unsignedBigInteger('sales_units')->default(0);
   $t->string('metrics_source',250);$t->text('revision_reason')->nullable();
   $t->json('snapshot')->nullable();$t->timestamp('published_at')->nullable();$t->timestamps();
   $t->unique(['game_project_id','week_start','revision']);$t->index(['game_project_id','state','week_start']);
  });
  Schema::create('project_report_media',function(Blueprint $t){
   $t->id();$t->foreignId('project_weekly_report_id')->constrained()->restrictOnDelete();
   $t->string('path',200)->unique();$t->string('mime',50);$t->unsignedBigInteger('bytes');$t->string('caption',250)->nullable();$t->timestamps();
  });
 }
 public function down():void{Schema::dropIfExists('project_report_media');Schema::dropIfExists('project_weekly_reports');}
};
