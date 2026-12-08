<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('stage_councils',function(Blueprint $t){$t->id();$t->foreignId('project_stage_id')->unique()->constrained()->restrictOnDelete();$t->timestamp('starts_at');$t->timestamp('ends_at');$t->unsignedTinyInteger('settled_rounds')->default(0);$t->string('status',24)->default('running');$t->timestamp('runoff_ends_at')->nullable();$t->json('runoff_options')->nullable();$t->json('result')->nullable();$t->timestamps();});
  Schema::create('council_seats',function(Blueprint $t){$t->id();$t->foreignId('council_id')->constrained('stage_councils')->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->unsignedBigInteger('stake');$t->unique(['council_id','user_id']);});
  Schema::create('council_ballots',function(Blueprint $t){$t->id();$t->foreignId('council_id')->constrained('stage_councils')->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('stage_option_id')->constrained()->restrictOnDelete();$t->unsignedTinyInteger('round')->default(1);$t->timestamps();$t->unique(['council_id','user_id','round']);});
  Schema::create('council_capital_requests',function(Blueprint $t){$t->id();$t->foreignId('council_id')->constrained('stage_councils')->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->unsignedTinyInteger('round');$t->uuid('request_key');$t->unsignedBigInteger('amount');$t->unsignedBigInteger('gift_held');$t->unsignedBigInteger('cash_held');$t->unsignedBigInteger('accepted')->nullable();$t->timestamp('settled_at')->nullable();$t->timestamps();$t->unique(['council_id','user_id','round']);});
 }
 public function down():void{foreach(['council_capital_requests','council_ballots','council_seats','stage_councils']as $t)Schema::dropIfExists($t);}
};
