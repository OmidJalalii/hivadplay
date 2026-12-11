<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('xp_profiles',function(Blueprint $t){
   $t->foreignId('user_id')->primary()->constrained();$t->unsignedBigInteger('points');
   $t->unsignedTinyInteger('frame')->default(1);$t->timestamps();
  });
  Schema::create('xp_rules',function(Blueprint $t){
   $t->id();$t->json('weights');$t->json('thresholds');$t->timestamps();
  });
 }
 public function down():void {
  Schema::dropIfExists('xp_rules'); Schema::dropIfExists('xp_profiles');
 }
};
