<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{
  Schema::create('interest_leads',function(Blueprint $t){
   $t->id();$t->string('mobile',11)->unique();$t->string('interest',24)->default('explore');$t->string('state',20)->default('new');
   $t->timestamp('consented_at');$t->string('consent_version',16);
   $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();$t->timestamp('reviewed_at')->nullable();$t->string('review_note',500)->nullable();$t->timestamps();
   $t->index(['state','id'],'lead_state_idx');
  });
 }
 public function down():void{Schema::dropIfExists('interest_leads');}
};
