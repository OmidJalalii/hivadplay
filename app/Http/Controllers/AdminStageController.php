<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,ProjectStage};
use App\Services\{StageService,ProductionEstimate,QuestionCouncil,MarketService,BuildWorkshopService};
use Illuminate\Validation\ValidationException;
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
   'id'=>$p->id,'season_id'=>$p->season_id,'workshop'=>$r->user()->isAdmin()&&BuildWorkshopService::enabled(),'title'=>$p->title,'paused'=>$p->paused,'roadmap'=>$p->roadmap,
   'production_estimate'=>app(ProductionEstimate::class)->forProject($p),
   'stages'=>ProjectStage::where('game_project_id',$p->id)->orderBy('position')->get()->map(fn($stage)=>$s->stageData($stage)),
  ])]);
 }

 public function roadmap(Request $r,int $project,StageService $service,MarketService $market){
  $user=$r->user();
  abort_unless($user->active&&in_array($user->role,['admin','production'],true),403);
  $game=GameProject::with('season')->findOrFail($project);
  abort_unless($user->isAdmin()||$game->published,404);
  $stages=$game->stages()->orderBy('position')->get();
  $levels=$stages->map(function(ProjectStage $stage){
   $problem=null;
   if(($stage->rules['decision']??false)&&in_array($stage->status,['draft','scheduled','preparation'],true)){
    if($stage->options()->where('approved',true)->count()<2){
     $problem='حداقل دو گزینهٔ تأییدشده لازم است.';
    }else{
     try{QuestionCouncil::validateReady($stage);}
     catch(ValidationException $error){$problem=$error->errors()['questions'][0];}
    }
   }
   return ['position'=>$stage->position,'title'=>$stage->title,'description'=>$stage->description,'status'=>$stage->status,
    'decision'=>(bool)($stage->rules['decision']??false),'option_problem'=>$problem];
  });
  return response()->json([
   'levels'=>$levels,'season_id'=>$game->season_id,'workshop'=>$user->isAdmin()&&BuildWorkshopService::enabled(),'plan_count'=>count($game->roadmap??[]),'paused'=>$game->paused,
   'launch'=>array_intersect_key($service->launchReadiness($game),['checks'=>true,'ready'=>true]),'demo'=>$market->demo(),
   'release_prepared'=>!empty($game->release_draft['title'])&&!empty($game->release_draft['links']),
   'released_at'=>$game->released_at?->toIso8601String(),
  ]);
 }

 public function workshopRun(Request $r,int $project,BuildWorkshopService $workshop){
  if($r->isMethod('POST'))$workshop->startClean($r->user(),$project);
  return response()->json($workshop->state($r->user(),$project));
 }

 public function testStep(Request $r,int $project,BuildWorkshopService $workshop){
  $d=$r->validate(['position'=>'sometimes|integer|min:3|max:32']);
  return response()->json(['message'=>$workshop->advance($r->user(),$project,isset($d['position'])?(int)$d['position']:null)]);
 }

 public function prepareDrafts(Request $r,int $project,StageService $s){
  $s->prepareDrafts($r->user(),$project);
  return response()->json(['ok'=>true]);
 }
 public function initialize(Request $r,int $project,StageService $s){return response()->json(['stage'=>$s->initialize($r->user(),$project)]);}
 public function option(Request $r,int $stage,StageService $s,?int $option=null){$d=$r->validate(['stage_question_id'=>'nullable|integer|min:1','advantages'=>'nullable|string|max:600','drawbacks'=>'nullable|string|max:600',
  'difficulty'=>'nullable|in:low,medium,high','estimate_days'=>'nullable|integer|min:1|max:3650','estimate_minutes'=>'nullable|integer|min:1|max:5256000','title'=>'required|string|max:150','description'=>'required|string|max:5000','image_url'=>['nullable','string','max:500',function($attribute,$value,$fail){
   if(preg_match('~^/play-art/teh-jadeh/(fruit-delivery|night-drive|race|realistic|cartoon|tehran-1360)\.webp$~D',$value))return;
   if(!filter_var($value,FILTER_VALIDATE_URL)||parse_url($value,PHP_URL_SCHEME)!=='https')$fail('نشانی تصویر باید HTTPS باشد.');
  }],'video_url'=>'nullable|url:https|max:500','cost'=>'required|integer|min:0|max:100000000000','approved'=>'required|boolean']);return response()->json(['option'=>$s->saveOption($r->user(),$stage,$option,$d,$r->boolean('confirm_live_edit'))]);}
 public function question(Request $r,int $stage,?int $question=null){
  $data=$r->isMethod('DELETE')?null:$r->validate(['title'=>'required|string|max:150','description'=>'nullable|string|max:2000','max_choices'=>'required|integer|min:1|max:20','winner_count'=>'required|integer|min:1|max:20','position'=>'required|integer|min:1|max:100','visibility'=>'required|in:public,secret','default_option_ids'=>'sometimes|array|max:20','default_option_ids.*'=>'integer|min:1|distinct']);
  \App\Services\QuestionCouncil::save($r->user(),$stage,$question,$data,$r->boolean('confirm_live_edit'));return response()->json(['ok'=>true]);
 }
 public function open(Request $r,int $stage,StageService $s){$d=$r->validate(['early'=>'sometimes|boolean']);return response()->json(['stage'=>$s->open($r->user(),$stage,(bool)($d['early']??false))]);}
 public function close(Request $r,int $stage,StageService $s){
  $d=$r->validate(['early'=>'sometimes|boolean','confirm_current_members'=>'sometimes|boolean']);
  return response()->json(['stage'=>$s->close($r->user(),$stage,(bool)($d['early']??false),(bool)($d['confirm_current_members']??false))]);
 }
 public function reopenAdmission(Request $r,int $stage,StageService $s){
  $d=$r->validate(['minutes'=>'required|integer|min:1|max:43200']);
  return response()->json(['stage'=>$s->reopenAdmission($r->user(),$stage,(int)$d['minutes'])]);
 }
 public function deliver(Request $r,int $stage,StageService $s){$d=$r->validate(['report'=>'required|string|max:10000']);return response()->json(['stage'=>$s->deliver($r->user(),$stage,$d['report'])]);}
}
