<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('release_credits',function(Blueprint $t){
   $t->id();$t->foreignId('project_id')->constrained('game_projects');
   $t->foreignId('user_id')->constrained();$t->string('alias',40);$t->timestamps();
   $t->unique(['project_id','user_id']);$t->unique(['project_id','alias']);
  });
 }
 public function down():void {
  Schema::dropIfExists('release_credits');
 }
};
