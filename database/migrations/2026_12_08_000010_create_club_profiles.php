<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  Schema::create('club_profiles',function(Blueprint $t){
   $t->id();$t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
   $t->string('alias',40)->nullable()->unique();$t->boolean('visible')->default(false);$t->timestamps();
  });
 }
 public function down():void{Schema::dropIfExists('club_profiles');}
};
