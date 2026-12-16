<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,ProjectStage,AuditLog};
use App\Services\{ProductionReportService,ProjectFinanceService,MarketService};
use Illuminate\Http\Request;
use Illuminate\Support\{Str,Carbon};
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Validation\ValidationException;

class GameReleaseController {
 public function credits(Request $r,int $project,ProjectFinanceService $finance,\App\Services\ClubService $club){
  $u=$r->user();
  $p=GameProject::findOrFail($project);
  $finance->requireOwner($u,$p);
  abort_unless($p->released_at,404);
  $all=DB::table('release_credits')->where('project_id',$project);
  $mine=(clone $all)->where('user_id',$u->id);
  if($r->isMethod('put')){
   $visible=$r->validate(['visible'=>'required|boolean'])['visible'];
   if(!$visible)$mine->delete();
   else{
    $alias=$r->validate(['confirm'=>'required|accepted','alias'=>['required','string','max:40','regex:/\A[\p{L}][\p{L}\p{N} _-]{2,39}\z/u','not_regex:/\d{5,}/u']])['alias'];
    DB::transaction(function()use($project,$u,$alias,$all){
     GameProject::lockForUpdate()->findOrFail($project);
     abort_if((clone $all)->where('user_id','!=',$u->id)->where('alias',$alias)->exists(),422,'این نام در بازی استفاده شده است.');
     DB::table('release_credits')->updateOrInsert(['project_id'=>$project,'user_id'=>$u->id],['alias'=>$alias,'created_at'=>now(),'updated_at'=>now()]);
    });
   }
  }
  $stats=$club->project($u,$p)['stats'];
  $stats['tests']=DB::table('play_feedback as f')->join('play_builds as b','b.id','=','f.build_id')->where('b.project_id',$project)->where('f.user_id',$u->id)->distinct()->count('b.id');
  return ['stats'=>$stats,'alias'=>$mine->value('alias'),'names'=>$all->whereIn('user_id',$p->investments()->where('status','committed')->where('amount','>',0)->select('user_id'))->orderBy('alias')->pluck('alias')];
 }
 private function ready(GameProject $p):bool {
  $q=ProjectStage::where('game_project_id',$p->id);
  return (clone $q)->count()>0&&!(clone $q)->where('status','!=','completed')->exists()&&!$p->paused;
 }
 private function fail(string $message):never{throw ValidationException::withMessages(['release'=>$message]);}
 private function data(GameProject $p,?array $profile):?array{
  if($profile===null)return null;
  $profile['media']=collect($profile['media']??[])->map(fn($m)=>['id'=>$m['id'],'kind'=>$m['kind'],'caption'=>$m['caption']??null,'url'=>$m['external_url']??('/api/v1/projects/'.$p->id.'/release/media/'.$m['id'])])->values();
  return $profile;
 }
 private function audit(Request $r,GameProject $p,string $action):void{AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'release.'.$action,'metadata'=>['game_project_id'=>$p->id]]);}
 private function writable(Request $r,ProductionReportService $reports,MarketService $market):void{$reports->requireStaff($r->user());abort_unless($market->demo(),403);}
 public function staff(Request $r,int $project,ProductionReportService $reports,MarketService $market){
  $reports->requireStaff($r->user());$p=GameProject::findOrFail($project);
  return response()->json(['draft'=>$this->data($p,$p->release_draft??$p->release_profile),'released_at'=>$p->released_at?->toIso8601String(),'public_url'=>$p->public_released_at?route('games.release',$p):null,'ready'=>$this->ready($p),'can_publish'=>$r->user()->isAdmin(),'demo'=>$market->demo()]);
 }
 public function save(Request $r,int $project,ProductionReportService $reports,MarketService $market,ProjectFinanceService $finance){
  $this->writable($r,$reports,$market);
  $d=$r->validate(['title'=>'required|string|max:150','description'=>'required|string|max:6000','version'=>'nullable|string|max:40','links'=>'required|array|min:1|max:8','links.*.label'=>'required|string|max:60','links.*.url'=>'required|url:https|max:2000']);
  $d['links']=array_map(fn($l)=>['label'=>$l['label'],'url'=>$l['url']],$d['links']);
  $finance->locked($project,function($p)use($d,$r){$profile=$p->release_draft??$p->release_profile??[];$p->update(['release_draft'=>$d+['media'=>$profile['media']??[]]]);$this->audit($r,$p,'draft_saved');});
  return response()->json(['ok'=>true]);
 }
 public function upload(Request $r,int $project,ProductionReportService $reports,MarketService $market,ProjectFinanceService $finance){
  $this->writable($r,$reports,$market);
  $d=$r->validate([
   'file'=>'required_without:external_url|prohibits:external_url|file|mimes:jpg,jpeg,png,webp,mp4,webm|max:51200',
   'external_url'=>'nullable|required_without:file|url:https|max:2000',
   'kind'=>'required_with:external_url|in:image,video',
   'caption'=>'nullable|string|max:250',
  ]);
  $file=$d['file']??null;
  $id=(string)Str::uuid();
  $entry=['id'=>$id,'caption'=>$d['caption']??null];
  if($file){
   $mime=$file->getMimeType();
   $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','video/mp4'=>'mp4','video/webm'=>'webm'][$mime]??null;
   if(!$ext)$this->fail('فرمت رسانه مجاز نیست.');
   $kind=str_starts_with($mime,'image/')?'image':'video';
   if($kind==='image'&&$file->getSize()>5*1024*1024)$this->fail('تصویر حداکثر ۵ مگابایت باشد.');
   $entry+=['path'=>'game-release/'.$id.'.'.$ext,'mime'=>$mime,'kind'=>$kind];
  }else{
   $entry+=['external_url'=>$d['external_url'],'kind'=>$d['kind']];
  }
  try{
   $finance->locked($project,function($p)use($file,$entry,$r){
    $profile=$p->release_draft??$p->release_profile;
    if(!$profile)$this->fail('ابتدا مشخصات بازی را ذخیره کنید.');
    $media=$profile['media']??[];
    if(count($media)>=10||($entry['kind']==='video'&&collect($media)->where('kind','video')->count()>=2))$this->fail('حداکثر ۱۰ رسانه شامل دو تیزر مجاز است.');
    if($file&&!Storage::disk('local')->putFileAs('game-release',$file,basename($entry['path'])))$this->fail('ذخیره رسانه ناموفق بود.');
    $media[]=$entry;
    $profile['media']=$media;
    $p->update(['release_draft'=>$profile]);
    $this->audit($r,$p,'media_added');
   });
  }catch(\Throwable $error){
   if($file)Storage::disk('local')->delete($entry['path']);
   throw $error;
  }
  return response()->json(['id'=>$id],201);
 }
 public function remove(Request $r,int $project,string $media,ProductionReportService $reports,MarketService $market,ProjectFinanceService $finance){
  $this->writable($r,$reports,$market);
  $path=$finance->locked($project,function($p)use($r,$media){$profile=$p->release_draft??$p->release_profile??[];$items=collect($profile['media']??[]);$m=$items->firstWhere('id',$media);abort_unless($m,404);$profile['media']=$items->reject(fn($x)=>$x['id']===$media)->values()->all();$p->update(['release_draft'=>$profile]);$this->audit($r,$p,'media_removed');return collect($p->release_profile['media']??[])->contains('id',$media)?null:($m['path']??null);});
  if($path)Storage::disk('local')->delete($path);return response()->json(['ok'=>true]);
 }
 public function publish(Request $r,int $project,ProductionReportService $reports,MarketService $market,ProjectFinanceService $finance){
  $this->writable($r,$reports,$market);abort_unless($r->user()->isAdmin(),403);
  $obsolete=$finance->locked($project,function($p)use($r){abort_if(str_starts_with($p->code,\App\Services\BuildWorkshopService::RUN_PREFIX),403,'نسخه آزمایشی فقط در کارگاه قابل مشاهده است.');if(!$this->ready($p))$this->fail('همه مراحل باید تکمیل شده باشند.');$draft=$p->release_draft;if(!$draft||empty($draft['links'])||empty($draft['title']))$this->fail('مشخصات و لینک بازی لازم است.');$old=collect($p->release_profile['media']??[]);$ids=collect($draft['media']??[])->pluck('id');$p->update(['release_profile'=>$draft,'released_at'=>$p->released_at??now(),'public_released_at'=>$p->public_released_at??now()]);$this->audit($r,$p,'published');return $old->reject(fn($m)=>$ids->contains($m['id']))->pluck('path')->filter()->all();});
  if($obsolete)Storage::disk('local')->delete($obsolete);return response()->json(['ok'=>true]);
 }
 public function media(Request $r,int $project,string $media,ProductionReportService $reports,ProjectFinanceService $finance){
  $p=GameProject::findOrFail($project);$staff=$reports->staff($r->user());
  if(!$staff){$finance->requireOwner($r->user(),$p);abort_unless($p->released_at,404);}
  $items=collect($p->release_profile['media']??[]);if($staff)$items=$items->merge($p->release_draft['media']??[]);
  $m=$items->firstWhere('id',$media);abort_unless(!empty($m['path'])&&Storage::disk('local')->exists($m['path']),404);
  $file=Storage::disk('local')->path($m['path']);
  return response()->file($file,['Content-Type'=>$m['mime'],'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
 }
 public function publicIndex(){
  $games=GameProject::query()->whereNotNull('public_released_at')->whereNotNull('release_profile')
   ->orderByDesc('public_released_at')->orderByDesc('id')->paginate(24);
  return view('released-game',['games'=>$games]);
 }
 public function publicPage(int $project){
  $p=$this->publicRelease($project);
  return view('released-game',['profile'=>$p->release_profile,'project'=>$p]);
 }
 public function publicMedia(int $project,string $media){
  $p=$this->publicRelease($project);
  $item=collect($p->release_profile['media']??[])->firstWhere('id',$media);
  abort_unless(!empty($item['path'])&&Storage::disk('local')->exists($item['path']),404);
  return response()->file(Storage::disk('local')->path($item['path']),['Content-Type'=>$item['mime'],'Cache-Control'=>'no-store','X-Content-Type-Options'=>'nosniff']);
 }
 private function publicRelease(int $project):GameProject{
  $p=GameProject::query()->whereNotNull('public_released_at')->findOrFail($project);
  abort_unless($p->release_profile,404);
  return $p;
 }
 public function member(Request $r,int $project,ProjectFinanceService $finance,ProductionReportService $reports){
  $p=GameProject::findOrFail($project);$finance->requireOwner($r->user(),$p);
  $released=$p->released_at&&$p->release_profile;
  if(!$released)return response()->json(['released'=>false,'ready'=>$this->ready($p)]);
  $start=$p->released_at->copy()->startOfWeek(Carbon::SATURDAY)->toDateString();
  $q=DB::table('project_weekly_reports as r')->where('r.game_project_id',$p->id)->where('r.state','published')->where('r.is_update',false)->where('r.week_start','>=',$start)->whereNotExists(fn($sub)=>$sub->selectRaw('1')->from('project_weekly_reports as newer')->whereColumn('newer.game_project_id','r.game_project_id')->whereColumn('newer.week_start','r.week_start')->where('newer.state','published')->where('newer.is_update',false)->whereColumn('newer.revision','>','r.revision'));
  $rows=$q->orderBy('r.week_start')->get(['r.week_start','r.week_end','r.downloads','r.installs','r.sales_units','r.metrics_source','r.snapshot']);
  $series=$rows->map(function($row){$s=json_decode($row->snapshot??'{}',true)?:[];return ['week'=>$row->week_start,'week_end'=>$row->week_end,'downloads'=>(int)$row->downloads,'installs'=>$row->installs===null?null:(int)$row->installs,'sales'=>(int)$row->sales_units,'source'=>$row->metrics_source,'revenue'=>$s['revenue']??null,'expense'=>$s['expense']??null];});
  $f=$finance->ownerSummary($r->user(),$p);$known=$series->whereNotNull('installs')->count();
  return response()->json(['released'=>true,'released_at'=>$p->released_at->toIso8601String(),'profile'=>$this->data($p,$p->release_profile),'demo'=>$f['demo'],'totals'=>$f['totals'],'personal'=>$f['personal'],'settlement_enabled'=>$f['settlement_enabled'],'metrics'=>['weeks'=>$series->count(),'downloads'=>$series->count()?$series->sum('downloads'):null,'installs'=>$known?$series->sum('installs'):null,'install_weeks'=>$known,'sales'=>$series->count()?$series->sum('sales'):null,'series'=>$series->take(-26)->values()]]);
 }
}
