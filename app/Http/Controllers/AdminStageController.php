<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,ProjectStage};
use App\Services\{StageService,ProductionEstimate};
use Illuminate\Http\Request;
class AdminStageController {
 public function index(Request $r,StageService $s){
  abort_unless($r->user()->active&&in_array($r->user()->role,['admin','production'],true),403);
  $filter=$r->validate(['project_id'=>'nullable|integer|min:1']);
  $games=GameProject::query();
  if(!empty($filter['project_id']))$games->whereKey($filter['project_id']);
  else $games->where('published',true);
  if(!$r->user()->isAdmin())$games->where('published',true);
  return response()->json(['projects'=>$games->latest('id')->get()->map(fn($p)=>[
   'id'=>$p->id,'title'=>$p->title,'paused'=>$p->paused,'roadmap'=>$p->roadmap,
   'production_estimate'=>app(ProductionEstimate::class)->forProject($p),
   'stages'=>ProjectStage::where('game_project_id',$p->id)->orderBy('position')->get()->map(fn($stage)=>$s->stageData($stage)),
  ])]);
 }

 public function prepareDrafts(Request $r,int $project,StageService $s){
  $s->prepareDrafts($r->user(),$project);
  return response()->json(['ok'=>true]);
 }
 public function initialize(Request $r,int $project,StageService $s){return response()->json(['stage'=>$s->initialize($r->user(),$project)]);}
 public function option(Request $r,int $stage,StageService $s,?int $option=null){$d=$r->validate(['stage_question_id'=>'nullable|integer|min:1','advantages'=>'nullable|string|max:600','drawbacks'=>'nullable|string|max:600',
  'difficulty'=>'nullable|in:low,medium,high','estimate_days'=>'nullable|integer|min:1|max:3650','estimate_minutes'=>'nullable|integer|min:1|max:5256000','title'=>'required|string|max:150','description'=>'required|string|max:5000','image_url'=>'nullable|url:https|max:500','video_url'=>'nullable|url:https|max:500','cost'=>'required|integer|min:0|max:100000000000','approved'=>'required|boolean']);return response()->json(['option'=>$s->saveOption($r->user(),$stage,$option,$d)]);}
 public function question(Request $r,int $stage,?int $question=null){
  $data=$r->isMethod('DELETE')?null:$r->validate(['title'=>'required|string|max:150','description'=>'nullable|string|max:2000','max_choices'=>'required|integer|min:1|max:20','winner_count'=>'required|integer|min:1|max:20','position'=>'required|integer|min:1|max:100','visibility'=>'required|in:public,secret']);
  \App\Services\QuestionCouncil::save($r->user(),$stage,$question,$data);return response()->json(['ok'=>true]);
 }
 public function open(Request $r,int $stage,StageService $s){return response()->json(['stage'=>$s->open($r->user(),$stage)]);}
 public function close(Request $r,int $stage,StageService $s){return response()->json(['stage'=>$s->close($r->user(),$stage)]);}
 public function deliver(Request $r,int $stage,StageService $s){$d=$r->validate(['report'=>'required|string|max:10000']);return response()->json(['stage'=>$s->deliver($r->user(),$stage,$d['report'])]);}
}
