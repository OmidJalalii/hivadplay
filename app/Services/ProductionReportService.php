<?php
namespace App\Services;
use App\Models\{User,GameProject,ProjectStage,AuditLog};
use Illuminate\Support\{Carbon,Str};
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class ProductionReportService {
 public function __construct(private ProjectFinanceService $finance,private MarketService $market){}
 public function staff(User $u):bool{return $u->active&&in_array($u->role,['admin','production'],true);}
 public function requireStaff(User $u):void{abort_unless($this->staff($u),403);}
 private function demo():void{abort_unless($this->market->demo(),403,'این نسخه آزمایشی است.');}
 public function fail(string $s):never{throw ValidationException::withMessages(['report'=>$s]);}
 public function week(string $date):array{
  $start=Carbon::createFromFormat('!Y-m-d',$date,config('app.timezone'));
  if($start->dayOfWeek!==Carbon::SATURDAY)$this->fail('آغاز هفته باید شنبه باشد.');
  if($start->gt(now()->startOfDay()))$this->fail('هفته آینده هنوز قابل گزارش نیست.');
  return [$start->toDateString(),$start->copy()->addDays(6)->toDateString()];
 }
 public function lastCompleteWeek():Carbon{return now()->startOfWeek(Carbon::SATURDAY)->subWeek();}
 public function coverage(GameProject $p):array{
  $last=$this->lastCompleteWeek();$first=$p->investments()->where('status','committed')->min('created_at');
  $from=$first?Carbon::parse($first)->startOfWeek(Carbon::SATURDAY):null;
  $missing=[];$count=0;
  if($from&&$from->lte($last)){
   $reported=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('state','published')->where('is_update',false)->whereBetween('week_start',[$from->toDateString(),$last->toDateString()])->distinct()->pluck('week_start')->map(fn($d)=>(string)$d)->flip();
   for($w=$from->copy();$w->lte($last);$w->addWeek()){if(!$reported->has($w->toDateString())){$count++;if(count($missing)<12)$missing[]=$w->toDateString();}}
  }
  return ['last_complete_week'=>$last->toDateString(),'missing_count'=>$count,'missing_weeks'=>$missing];
 }
 private function audit(User $u,GameProject $p,string $action,array $data):void{AuditLog::create(['actor_id'=>$u->id,'action'=>'production.'.$action,'metadata'=>['game_project_id'=>$p->id]+$data]);}
 public function row(GameProject $p,int $id,bool $lock=false):object{
  $q=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('id',$id);if($lock)$q->lockForUpdate();$r=$q->first();abort_unless($r,404);return $r;
 }
 private function draftRow(GameProject $p,int $id):object{$r=$this->row($p,$id,true);if($r->state!=='draft')$this->fail('گزارش منتشرشده قابل تغییر نیست.');return $r;}
 public function save(User $u,int $project,?int $id,array $d):int{
  $this->demo();$this->requireStaff($u);[$start,$end]=$this->week($d['week_start']);
  $isUpdate=(bool)($d['is_update']??false);
  $d['is_update']=$isUpdate;
  if($isUpdate)$d['revision_reason']=null;
  return $this->finance->locked($project,function($p)use($u,$id,$d,$start,$end,$isUpdate){
   $latest=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('week_start',$start)->where('is_update',$isUpdate)->orderByDesc('revision')->lockForUpdate()->first();
   if($id){$r=$this->draftRow($p,$id);if($r->week_start!==$start||(bool)$r->is_update!==$isUpdate||(!$isUpdate&&$latest?->id!=$id))$this->fail('هفته گزارش یا نسخه آن قابل تغییر نیست.');
    DB::table('project_weekly_reports')->where('id',$id)->update($d+['updated_at'=>now()]);$this->audit($u,$p,'draft_updated',['report_id'=>$id]);return $id;}
   if(!$isUpdate&&$latest&&$latest->state==='draft')$this->fail('پیش‌نویس این هفته از قبل موجود است.');
   if(!$isUpdate&&$latest&&empty(trim((string)($d['revision_reason']??''))))$this->fail('برای اصلاح گزارش منتشرشده دلیل لازم است.');
   if(!$latest)$d['revision_reason']=null;
   $id=DB::table('project_weekly_reports')->insertGetId(['game_project_id'=>$p->id,'created_by'=>$u->id,'week_end'=>$end,'revision'=>$latest?(int)$latest->revision+1:1,'state'=>'draft','created_at'=>now(),'updated_at'=>now()]+$d);
   $this->audit($u,$p,'draft_created',['report_id'=>$id]);return $id;
  });
 }
 public function snapshot(GameProject $p,string $start,string $end):array{
  $q=DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->whereBetween('occurred_on',[$start,$end]);
  $sums=(clone $q)->selectRaw('kind,SUM(CASE WHEN reverses_id IS NULL THEN CAST(amount AS SIGNED) ELSE -CAST(amount AS SIGNED) END) AS total')->groupBy('kind')->pluck('total','kind');
  $income=(int)($sums['revenue']??0);$expense=(int)($sums['expense']??0);
  $stages=ProjectStage::where('game_project_id',$p->id)->where('status','!=','draft')->orderBy('position')->get();
  $completed=$stages->filter(fn($s)=>$s->status==='completed');
  return ['revenue'=>$income,'expense'=>$expense,'operating_result'=>$income-$expense,'finance_entry_count'=>(clone $q)->count(),'finance_as_of'=>now()->toIso8601String(),'completed_stages'=>$completed->count(),'total_stages'=>$stages->count()?:count($p->roadmap??[]),'stage_status_as_of'=>now()->toIso8601String()];
 }
 public function publish(User $u,int $project,int $id):void{
  $this->demo();abort_unless($u->active&&$u->isAdmin(),403);
  $this->finance->locked($project,function($p)use($u,$id){
   $r=$this->draftRow($p,$id);
   if(!$r->is_update&&$r->week_end>=now()->toDateString())$this->fail('انتشار گزارش پس از پایان هفته ممکن است.');
   if(!$r->is_update&&$r->revision>1&&empty(trim((string)$r->revision_reason)))$this->fail('دلیل اصلاح گزارش لازم است.');
   $snapshot=$r->is_update?null:$this->snapshot($p,$r->week_start,$r->week_end);
   DB::table('project_weekly_reports')->where('id',$id)->update(['state'=>'published','snapshot'=>json_encode($snapshot,JSON_THROW_ON_ERROR),'published_at'=>now(),'published_by'=>$u->id,'updated_at'=>now()]);
   $this->audit($u,$p,'published',['report_id'=>$id,'revision'=>$r->revision]);
  });
 }
 public function media(User $u,int $project,int $id,UploadedFile|string $file,?string $caption):int{
  $this->demo();$this->requireStaff($u);$path=null;
  try{return $this->finance->locked($project,function($p)use($u,$id,$file,$caption,&$path){
   $this->draftRow($p,$id);if(DB::table('project_report_media')->where('project_weekly_report_id',$id)->count()>=8)$this->fail('حداکثر هشت تصویر برای هر گزارش.');
   $source=['external_url'=>null];
   if($file instanceof UploadedFile){
    $mime=$file->getMimeType();
    $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
    if(!$ext)$this->fail('فرمت تصویر مجاز نیست.');
    $path='production-reports/'.Str::uuid().'.'.$ext;
    if(!Storage::disk('local')->putFileAs('production-reports',$file,basename($path)))$this->fail('ذخیره تصویر ناموفق بود.');
    $source+=['path'=>$path,'mime'=>$mime,'bytes'=>$file->getSize()];
   }else{
    $source=['external_url'=>$file,'path'=>'external/'.Str::uuid(),'mime'=>'','bytes'=>0];
   }
   $media=DB::table('project_report_media')->insertGetId($source+['project_weekly_report_id'=>$id,'caption'=>$caption,'created_at'=>now(),'updated_at'=>now()]);
   $this->audit($u,$p,'media_added',['report_id'=>$id,'media_id'=>$media]);return $media;
  });}catch(\Throwable $e){if($path)Storage::disk('local')->delete($path);throw $e;}
 }
 public function deleteMedia(User $u,int $project,int $id,int $media):void{
  $this->demo();$this->requireStaff($u);
  $path=$this->finance->locked($project,function($p)use($u,$id,$media){
   $this->draftRow($p,$id);$m=DB::table('project_report_media')->where('project_weekly_report_id',$id)->where('id',$media)->first();abort_unless($m,404);
   DB::table('project_report_media')->where('id',$media)->delete();$this->audit($u,$p,'media_removed',['report_id'=>$id,'media_id'=>$media]);return $m->external_url?null:$m->path;
  });if($path)Storage::disk('local')->delete($path);
 }
 public function readMedia(User $u,GameProject $p,int $id,int $media):array{
  $r=$this->row($p,$id);abort_unless($this->staff($u)||($r->state==='published'&&$this->finance->owns($u,$p)),403);
  $m=DB::table('project_report_media')->where('project_weekly_report_id',$id)->where('id',$media)->first();abort_unless($m&&!$m->external_url&&Storage::disk('local')->exists($m->path),404);
  return [$m->path,$m->mime];
 }
 public function data(GameProject $p,object $r,bool $staff):array{
  $out=(array)$r;$out['snapshot']=$r->snapshot?json_decode($r->snapshot,true,512,JSON_THROW_ON_ERROR):null;
  $out['media']=DB::table('project_report_media')->where('project_weekly_report_id',$r->id)->orderBy('id')->get(['id','caption','mime','bytes','external_url'])->map(fn($m)=>['id'=>$m->id,'caption'=>$m->caption,'url'=>$m->external_url??('/api/v1/projects/'.$p->id.'/reports/'.$r->id.'/media/'.$m->id)]);
  if(!$staff)unset($out['created_by'],$out['published_by']);
  return $out;
 }
 public function list(User $u,GameProject $p,bool $staff):array{
  if($staff)$this->requireStaff($u);else $this->finance->requireOwner($u,$p);
  $q=DB::table('project_weekly_reports as r')->where('r.game_project_id',$p->id);
  if(!$staff)$q->where('r.state','published')->where(fn($visible)=>$visible->where('r.is_update',true)->orWhereNotExists(fn($sub)=>$sub->selectRaw('1')->from('project_weekly_reports as newer')->whereColumn('newer.game_project_id','r.game_project_id')->whereColumn('newer.week_start','r.week_start')->where('newer.state','published')->where('newer.is_update',false)->whereColumn('newer.revision','>','r.revision')));
  return ['project'=>['id'=>$p->id,'title'=>$p->title],'coverage'=>$this->coverage($p),'reports'=>$q->orderByDesc('r.week_start')->orderByDesc('r.id')->paginate(10)->through(fn($r)=>$this->data($p,$r,$staff)),'demo'=>$this->market->demo(),'can_publish'=>$staff&&$u->isAdmin()];
 }
}
