<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::create('stage_option_media',function(Blueprint $t){$t->id();$t->foreignId('stage_option_id')->constrained('stage_options')->restrictOnDelete();$t->foreignId('created_by')->constrained('users')->restrictOnDelete();$t->string('path',255);$t->string('name',180);$t->string('mime',100);$t->string('kind',12);$t->unsignedBigInteger('bytes');$t->timestamps();});}
 public function down():void{Schema::dropIfExists('stage_option_media');}
};
