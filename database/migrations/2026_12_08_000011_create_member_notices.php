<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('member_notice_preferences',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();$t->boolean('reminders')->default(true);$t->boolean('reports')->default(true);$t->timestamps();
  });
  Schema::create('member_notices',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->constrained()->cascadeOnDelete();$t->string('event_key',100);$t->string('category',24);$t->string('title',150);$t->text('body');$t->string('link',200)->nullable();$t->timestamp('event_at');$t->timestamp('expires_at')->nullable();$t->timestamp('read_at')->nullable();$t->timestamps();
   $t->unique(['user_id','event_key'],'notice_user_event_uq');$t->index(['user_id','read_at','event_at'],'notice_user_read_idx');
  });
  Schema::create('admin_member_messages',function(Blueprint $t){
   $t->id();$t->foreignId('actor_id')->constrained('users')->restrictOnDelete();$t->uuid('request_key');$t->string('audience',12);$t->unsignedBigInteger('target_id');$t->string('title',150);$t->text('body');$t->unsignedInteger('recipient_count');$t->timestamps();$t->unique(['actor_id','request_key'],'admin_msg_request_uq');
  });
 }
 public function down():void{Schema::dropIfExists('admin_member_messages');Schema::dropIfExists('member_notices');Schema::dropIfExists('member_notice_preferences');}
};
