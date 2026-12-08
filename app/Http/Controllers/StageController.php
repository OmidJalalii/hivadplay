<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,GameInvestment,ProjectStage};
use App\Services\{StageService,MarketService,CouncilService};
use Illuminate\Http\Request;
class StageController {
 public function index(Request $r,StageService $s,MarketService $market,CouncilService $council){
  $u=$r->user();abort_unless($u->role==='member',403);
  $ids=GameInvestment::where('user_id',$u->id)->where('status','committed')->where('amount','>',0)->select('game_project_id');
  $projects=GameProject::whereIn('id',$ids)->with('season')->get();$access=$market->access($u);
  return response()->json(['projects'=>$projects->map(function($p)use($s,$u,$market,$council,$access){
   $stages=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->get();
   $current=$stages->first(fn($x)=>!in_array($x->status,['scheduled','completed'],true));
   return ['id'=>$p->id,'title'=>$p->title,'roadmap'=>$p->roadmap,
    'stages'=>$stages->map(fn($stage)=>$s->stageData($stage,$u)),
    'journey'=>['paused'=>$p->paused,'member_access'=>$access,'demo'=>$market->demo(),'own_amount'=>$market->personal($p,$u),
     'launch'=>$stages->isEmpty()?$s->launchReadiness($p):null,
     'council'=>$current&&$current->status==='voting'&&$access?$council->memberMission($u,$current):null]];
  })]);
 }
 public function join(Request $r,int $stage,StageService $s){$d=$r->validate(['amount'=>'required|integer|min:0|max:1000000000','request_key'=>'required|uuid','confirm'=>'accepted']);return response()->json(['membership'=>$s->join($r->user(),$stage,(int)$d['amount'],$d['request_key'])]);}
}
