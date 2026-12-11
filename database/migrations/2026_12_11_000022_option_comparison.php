<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('stage_options',function(Blueprint $t){
   $t->text('advantages')->nullable();
   $t->text('drawbacks')->nullable();
   $t->unsignedSmallInteger('estimate_days')->nullable();
   $t->string('difficulty',16)->nullable();
  });
 }
 public function down():void {
  Schema::table('stage_options',fn(Blueprint $t)=>$t->dropColumn(['advantages','drawbacks','estimate_days','difficulty']));
 }
};
