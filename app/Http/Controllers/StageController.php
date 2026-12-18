<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,GameInvestment,ProjectStage};
use App\Services\{StageService,MarketService,CouncilService,ProductionReportService,ProductionEstimate,BuildWorkshopService};
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
class StageController {
 public function index(Request $r,StageService $s,MarketService $market,CouncilService $council,ProductionReportService $reports){
  $u=$r->user();abort_unless($u->role==='member',403);
  $ids=GameInvestment::where('user_id',$u->id)->where('status','committed')->where('amount','>',0)->select('game_project_id');
  $projects=GameProject::whereIn('id',$ids)->with('season')->get();$access=$market->access($u);
  return response()->json(['projects'=>$projects->map(function($p)use($s,$u,$market,$council,$access,$reports){
   $stages=ProjectStage::where('game_project_id',$p->id)->where('status','!=','draft')->orderBy('position')->get();
   $current=$stages->first(fn($x)=>!in_array($x->status,['scheduled','completed'],true));
   $latestReport=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('state','published')->orderByDesc('published_at')->orderByDesc('id')->value('id');
   $coverage=$reports->coverage($p);
   $decisions=$access?$stages->filter(fn($x)=>$x->rules['decision']&&(!empty($x->result['winner'])||(!empty($x->result['questions'])&&!empty($x->result['locked_at'])))&&in_array($x->status,['completed','awaiting_delivery'],true))->map(function($x)use($u,$council){$c=$council->view($u,$x->id)['council'];if(!$c||$c['status']!=='completed')return null;$options=$x->options()->where('approved',true)->pluck('title','id');if(!empty($c['result']['questions']))return ['stage_id'=>$x->id,'title'=>$x->title,'winner'=>implode('؛ ',collect($c['result']['questions'])->map(fn($q)=>$q['title'].': '.implode('، ',array_map(fn($oid)=>$options[$oid]??'—',$q['winner_ids'])))->all()),'winner_id'=>null,'locked_at'=>$c['result']['locked_at'],'own_choice'=>null,'own_weight'=>null,'scores'=>[],'questions'=>$c['questions']];return ['stage_id'=>$x->id,'title'=>$x->title,'winner'=>$options[$c['result']['winner']]??'','winner_id'=>$c['result']['winner'],'locked_at'=>$c['result']['locked_at']??null,'own_choice'=>$options[$c['own_vote']]??null,'own_choice_id'=>$c['own_vote'],'own_weight'=>$c['own_vote']?round($c['own_weight'],2):null,'scores'=>collect($c['result']['scores']??[])->map(fn($r,$id)=>['title'=>$options[$id]??'','score'=>round($r['score'],2),'votes'=>(int)$r['equal']])->values()];})->filter()->values():collect();
   $mission=$current&&in_array($current->status,['voting','awaiting_delivery','blocked'],true)&&$access?$council->memberMission($u,$current):null;
   $amount=$market->personal($p,$u);$total=$market->committed($p);
   return ['id'=>$p->id,'title'=>$p->title,'description'=>$p->description,'cover_url'=>$p->cover_url,'roadmap'=>$p->roadmap,
    'production_estimate'=>app(ProductionEstimate::class)->forProject($p),
    'stages'=>$stages->map(fn($stage)=>$s->stageData($stage,$u)),
    'journey'=>['workshop_run'=>str_starts_with($p->code,BuildWorkshopService::RUN_PREFIX),'paused'=>$p->paused,'member_access'=>$access,'demo'=>$market->demo(),'solo_demo'=>\App\Services\DemoLabService::visible($u)&&$p->code===\App\Services\DemoLabService::GAME,'player_level'=>2+(int)DB::table('stage_memberships as m')->join('project_stages as s','s.id','=','m.project_stage_id')->where('m.user_id',$u->id)->where('m.status','active')->where('s.game_project_id',$p->id)->where('s.status','completed')->count(),'own_amount'=>$amount,'own_ratio'=>$total>0?round(100*$amount/$total,4):0,
     'released_at'=>$p->released_at?->toIso8601String(),'decisions'=>$decisions,'launch'=>$stages->isEmpty()?$s->launchReadiness($p):null,
     'council'=>$mission,
     'sections'=>['latest_report_id'=>$latestReport?(int)$latestReport:null,'missing_reports'=>$coverage['missing_count'],'completed_stages'=>$stages->where('status','completed')->count()]]];
  })])->header('Cache-Control','private, no-store');
 }
 public function join(Request $r,int $stage,StageService $s){$d=$r->validate(['amount'=>'required|integer|min:0|max:1000000000','request_key'=>'required|uuid','confirm'=>'accepted']);return response()->json(['membership'=>$s->join($r->user(),$stage,(int)$d['amount'],$d['request_key'])]);}
}
