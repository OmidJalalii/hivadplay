<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{if(!Schema::hasColumn('stage_councils','flow_mode'))Schema::table('stage_councils',fn(Blueprint $t)=>$t->string('flow_mode',16)->default('legacy'));}
 public function down():void{Schema::table('stage_councils',fn(Blueprint $t)=>$t->dropColumn('flow_mode'));}
};
