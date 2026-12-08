<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('project_finance_entries',function(Blueprint $t){
   $t->id();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();
   $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
   $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
   $t->foreignId('reverses_id')->nullable()->unique()->constrained('project_finance_entries')->restrictOnDelete();
   $t->uuid('request_key');$t->string('kind',12);$t->string('category',32);$t->unsignedBigInteger('amount');$t->date('occurred_on');
   $t->string('reference',100);$t->string('description',500);$t->string('state',16)->default('draft');$t->string('review_note',500)->nullable();$t->timestamp('posted_at')->nullable();$t->timestamps();
   $t->unique(['created_by','request_key']);$t->index(['game_project_id','state','occurred_on']);
  });
  Schema::create('project_exit_requests',function(Blueprint $t){
   $t->id();$t->foreignId('game_project_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();
   $t->uuid('request_key');$t->unsignedBigInteger('requested_amount');$t->unsignedBigInteger('contribution_snapshot');$t->string('reason',500)->nullable();$t->string('state',24)->default('submitted');$t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();$t->string('review_note',500)->nullable();$t->timestamp('reviewed_at')->nullable();$t->timestamps();
   $t->unique(['user_id','request_key']);$t->index(['game_project_id','user_id','state']);
  });
 }
 public function down():void {Schema::dropIfExists('project_exit_requests');Schema::dropIfExists('project_finance_entries');}
};
