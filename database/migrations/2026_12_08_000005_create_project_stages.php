<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('project_stages',function(Blueprint $t){$t->id();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();$t->unsignedSmallInteger('position');$t->string('title',150);$t->text('description');$t->json('rules');$t->string('status',24)->default('scheduled');$t->timestamp('rest_until')->nullable();$t->timestamp('gate_open_at')->nullable();$t->timestamp('gate_close_at')->nullable();$t->timestamp('council_close_at')->nullable();$t->json('result')->nullable();$t->timestamps();$t->unique(['game_project_id','position']);});
  Schema::create('stage_options',function(Blueprint $t){$t->id();$t->foreignId('project_stage_id')->constrained()->restrictOnDelete();$t->string('title',150);$t->text('description');$t->string('image_url',500)->nullable();$t->string('video_url',500)->nullable();$t->unsignedBigInteger('cost')->default(0);$t->boolean('approved')->default(false);$t->timestamps();});
  Schema::create('stage_memberships',function(Blueprint $t){$t->id();$t->foreignId('project_stage_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->string('status',20)->default('observer');$t->unsignedBigInteger('entry_amount')->default(0);$t->timestamp('joined_at')->nullable();$t->timestamps();$t->unique(['project_stage_id','user_id']);});
  Schema::table('game_investments',function(Blueprint $t){$t->foreignId('project_stage_id')->nullable()->constrained()->restrictOnDelete();$t->string('purpose',24)->default('initial');});
 }
 public function down():void {Schema::table('game_investments',function(Blueprint $t){$t->dropConstrainedForeignId('project_stage_id');$t->dropColumn('purpose');});Schema::dropIfExists('stage_memberships');Schema::dropIfExists('stage_options');Schema::dropIfExists('project_stages');}
};
