<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,AuditLog};
use App\Services\{ProjectFinanceService,ProductionReportService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};

class PlaytestController {
 public function __construct(private ProductionReportService $team,private ProjectFinanceService $finance){}
 private function access(Request $r,int $project,bool $staffOnly=false):bool{
  $game=GameProject::findOrFail($project);
  if($staffOnly)$this->team->requireStaff($r->user());
  if($this->team->staff($r->user()))return true;
  $this->finance->requireOwner($r->user(),$game);
  return false;
 }
 private function builds(int $project){return DB::table('play_builds')->where('project_id',$project);}
 private function entries(int $project){
  return DB::table('play_feedback')->whereIn('build_id',$this->builds($project)->select('id'));
 }
 private function log(Request $r,string $action,int $id){
  AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'playtest.'.$action,'metadata'=>['id'=>$id]]);
 }
 public function index(Request $r,int $project){
  $staff=$this->access($r,$project);
  $builds=$this->builds($project)->latest('id')->get();
  if(!$staff)foreach($builds as $b)if(!$b->active)$b->url=null;
  $items=$this->entries($project)->when(!$staff,fn($q)=>$q->where('user_id',$r->user()->id))
   ->select('id','build_id','kind','body','state','reply','ratings','created_at')->selectRaw('image IS NOT NULL as attached')
   ->latest('id')->simplePaginate(15);
  return ['builds'=>$builds,'items'=>$items];
 }
 public function publish(Request $r,int $project){
  $this->access($r,$project,true);
  $fields=$r->validate(['version'=>'required|string|max:60','url'=>'required|url:https|max:2000','notes'=>'required|string|max:1500']);
  return DB::transaction(function()use($project,$fields,$r){
   GameProject::lockForUpdate()->findOrFail($project);
   abort_if($this->builds($project)->where('version',$fields['version'])->exists(),422,'این نسخه قبلاً ثبت شده است.');
   $id=DB::table('play_builds')->insertGetId($fields+['project_id'=>$project,'created_at'=>now(),'updated_at'=>now()]);
   $this->log($r,'publish',$id);
   return ['id'=>$id];
  });
 }
 public function close(Request $r,int $project,int $id){
  $this->access($r,$project,true);
  return DB::transaction(function()use($project,$id,$r){
   abort_unless($this->builds($project)->where('id',$id)->where('active',true)->update(['active'=>false,'updated_at'=>now()]),404);
   $this->log($r,'close',$id);
   return ['ok'=>true];
  });
 }
 public function send(Request $r,int $project){
  abort_if($this->access($r,$project),403);
  $d=$r->validate(['build_id'=>'required|integer','kind'=>'required|in:bug,rating','body'=>'required|string|min:8|max:2000',
   'ratings'=>'required_if:kind,rating|array|size:4|list','ratings.*'=>'integer|min:1|max:5','image'=>'nullable|file|image|mimes:jpeg,png,webp|max:3072']);
  $path=null;
  try{
   return DB::transaction(function()use($r,$d,$project,&$path){
    $b=$this->builds($project)->where('id',$d['build_id'])->lockForUpdate()->firstOrFail();
    abort_unless($b->active,422,'تست این نسخه پایان یافته است.');
    $q=$this->entries($project)->where('build_id',$b->id)->where('user_id',$r->user()->id)->where('kind',$d['kind']);
    abort_if(($d['kind']==='rating'?$q:$q->where('body',$d['body']))->exists(),422,'این بازخورد قبلاً ثبت شده است.');
    if($r->hasFile('image')){
     $path=$r->file('image')->store('playtest','local');
     abort_unless($path,500);
    }
    $id=DB::table('play_feedback')->insertGetId(['build_id'=>$b->id,'user_id'=>$r->user()->id,'kind'=>$d['kind'],'body'=>$d['body'],
     'image'=>$path,'ratings'=>$d['kind']==='rating'?json_encode(array_map('intval',$d['ratings'])):null,'created_at'=>now(),'updated_at'=>now()]);
    return ['id'=>$id];
   });
  }catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}
 }
 public function review(Request $r,int $project,int $id){
  $this->access($r,$project,true);
  $d=$r->validate(['state'=>'required|in:reviewing,accepted,fixed,rejected','reply'=>'required|string|max:1200']);
  return DB::transaction(function()use($project,$id,$d,$r){
   $q=$this->entries($project)->where('id',$id);
   abort_unless((clone $q)->lockForUpdate()->first(),404);
   $q->update($d+['updated_at'=>now()]);
   $this->log($r,'review',$id);
   return ['ok'=>true];
  });
 }
 public function image(Request $r,int $project,int $id){
  $staff=$this->access($r,$project);
  $path=$this->entries($project)->where('id',$id)->when(!$staff,fn($q)=>$q->where('user_id',$r->user()->id))->value('image');
  abort_unless($path&&Storage::disk('local')->exists($path),404);
  return response()->file(Storage::disk('local')->path($path),['Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
}
