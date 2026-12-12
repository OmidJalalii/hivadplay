<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('stage_questions',function(Blueprint $t){$t->id();$t->foreignId('project_stage_id')->constrained()->cascadeOnDelete();$t->string('title',150);$t->text('description')->nullable();$t->unsignedTinyInteger('max_choices');$t->unsignedTinyInteger('winner_count');$t->unsignedSmallInteger('position')->default(1);$t->string('visibility',10)->default('secret');$t->timestamps();});
  Schema::table('stage_options',function(Blueprint $t){$t->foreignId('stage_question_id')->nullable()->constrained()->restrictOnDelete();});
  Schema::create('question_ballots',function(Blueprint $t){$t->id();$t->foreignId('council_id')->constrained('stage_councils')->cascadeOnDelete();$t->foreignId('stage_question_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->unsignedTinyInteger('round')->default(1);$t->json('option_ids');$t->timestamps();$t->unique(['council_id','stage_question_id','user_id','round'],'question_ballot_unique');});
 }
 public function down():void {Schema::dropIfExists('question_ballots');Schema::table('stage_options',fn(Blueprint $t)=>$t->dropConstrainedForeignId('stage_question_id'));Schema::dropIfExists('stage_questions');}
};
