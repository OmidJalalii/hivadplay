<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('stage_messages',function(Blueprint $t){
   $t->id();$t->foreignId('project_stage_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();
   $t->foreignId('reply_to_id')->nullable()->constrained('stage_messages')->restrictOnDelete();
   $t->uuid('request_key');$t->text('body');$t->timestamp('hidden_at')->nullable();$t->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();$t->string('hidden_reason',500)->nullable();$t->timestamps();
   $t->unique(['user_id','request_key']);$t->index(['project_stage_id','id']);
  });
  Schema::create('stage_message_reactions',function(Blueprint $t){
   $t->id();$t->foreignId('stage_message_id')->constrained()->cascadeOnDelete();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('reaction',10);$t->timestamps();$t->unique(['stage_message_id','user_id']);
  });
  Schema::create('stage_message_reports',function(Blueprint $t){
   $t->id();$t->foreignId('stage_message_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->string('reason',500);$t->timestamp('resolved_at')->nullable();$t->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamps();$t->unique(['stage_message_id','user_id']);
  });
  Schema::create('stage_circles',function(Blueprint $t){
   $t->id();$t->foreignId('project_stage_id')->constrained()->restrictOnDelete();$t->foreignId('stage_option_id')->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->timestamps();$t->unique(['project_stage_id','user_id']);$t->index(['project_stage_id','stage_option_id']);
  });
 }
 public function down():void{Schema::dropIfExists('stage_circles');Schema::dropIfExists('stage_message_reports');Schema::dropIfExists('stage_message_reactions');Schema::dropIfExists('stage_messages');}
};
