<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void{Schema::table('interest_leads',function(Blueprint $t){$t->string('crm_status',20)->default('demo');$t->timestamp('crm_sent_at')->nullable();});}
 public function down():void{Schema::table('interest_leads',fn(Blueprint $t)=>$t->dropColumn(['crm_status','crm_sent_at']));}
};
