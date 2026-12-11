<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Services\{ExperienceService,MarketService};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

final class ExperienceController {
 public function show(Request $r,ExperienceService $s){return $s->profile($r->user());}
 public function frame(Request $r,ExperienceService $s){
  $d=$r->validate(['frame'=>'required|integer|between:1,8']);
  return $s->profile($r->user(),(int)$d['frame']);
 }
 public function season(Request $r,MarketService $market,ExperienceService $s){
  $market->requireAccess($r->user());
  return $s->season();
 }
 public function settings(Request $r,ExperienceService $s){
  abort_unless($r->user()->isAdmin(),403);
  if($r->isMethod('put')){
   $keys=implode(',',array_keys(ExperienceService::WEIGHTS));
   $d=$r->validate(['weights'=>"required|array:$keys|required_array_keys:$keys",'weights.*'=>'integer|between:0,500',
    'thresholds'=>'required|array|list|size:8','thresholds.*'=>'integer|between:0,100000']);
   $levels=array_map('intval',$d['thresholds']);
   abort_unless($levels[0]===0,422);
   for($i=1;$i<8;$i++)abort_if($levels[$i]<=$levels[$i-1],422,'حد هر درجه باید از قبلی بیشتر باشد.');
   DB::transaction(function()use($r,$levels,$d){
    DB::table('xp_rules')->upsert([['id'=>1,'weights'=>json_encode(array_map('intval',$d['weights'])),
     'thresholds'=>json_encode($levels),'created_at'=>now(),'updated_at'=>now()]],['id'],['weights','thresholds','updated_at']);
    AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'xp.rules','metadata'=>$d]);
   });
  }
  return $s->rules();
 }
}
