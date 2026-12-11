<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void{
  Schema::table('council_capital_requests',function(Blueprint $t){
   $t->index(['council_id','user_id','round'],'capital_round_lookup');
   $t->unique(['council_id','user_id','request_key'],'capital_request_idempotency');
  });
  Schema::table('council_capital_requests',fn(Blueprint $t)=>$t->dropUnique(['council_id','user_id','round']));
 }
 public function down():void{
  if(DB::table('council_capital_requests')->select('council_id','user_id','round')->groupBy('council_id','user_id','round')->havingRaw('COUNT(*) > 1')->exists())throw new \RuntimeException('Cannot roll back without losing multiple requests.');
  Schema::table('council_capital_requests',fn(Blueprint $t)=>$t->unique(['council_id','user_id','round']));
  Schema::table('council_capital_requests',function(Blueprint $t){$t->dropUnique('capital_request_idempotency');$t->dropIndex('capital_round_lookup');});
 }
};
