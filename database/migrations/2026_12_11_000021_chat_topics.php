<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('stage_messages',function(Blueprint $t){
   $t->unsignedBigInteger('topic_id')->nullable();
   $t->boolean('pinned')->default(false);
   $t->index(['project_stage_id','topic_id','id']);
  });
 }
 public function down():void {
  Schema::table('stage_messages',function(Blueprint $t){
   $t->dropIndex(['project_stage_id','topic_id','id']);
   $t->dropColumn(['topic_id','pinned']);
  });
 }
};
