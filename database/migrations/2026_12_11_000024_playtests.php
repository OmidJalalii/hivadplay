<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('play_builds',function(Blueprint $t){
   $t->id();$t->foreignId('project_id')->constrained('game_projects');
   $t->string('version',60);$t->text('url');$t->text('notes');$t->boolean('active')->default(true);
   $t->timestamps();$t->unique(['project_id','version']);
  });
  Schema::create('play_feedback',function(Blueprint $t){
   $t->id();$t->foreignId('build_id')->constrained('play_builds');$t->foreignId('user_id')->constrained();
   $t->string('kind',12);$t->text('body');$t->json('ratings')->nullable();
   $t->string('image')->nullable();$t->string('state',16)->default('new');
   $t->text('reply')->nullable();$t->timestamps();$t->index(['user_id','build_id']);
  });
 }
 public function down():void {
  Schema::dropIfExists('play_feedback'); Schema::dropIfExists('play_builds');
 }
};
