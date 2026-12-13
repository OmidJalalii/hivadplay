<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,ProjectStage,StageOption,AuditLog};
use App\Services\{StageChatService,MarketService,StageService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class OptionMediaController {
 private function staff($u):bool{return $u->active&&in_array($u->role,['admin','production'],true);}
 private function edit(Request $r,int $stage,int $option,callable $fn,bool $deletingOption=false){
  abort_unless($this->staff($r->user()),403);
  return DB::transaction(function()use($r,$stage,$option,$fn,$deletingOption){
   $initial=ProjectStage::findOrFail($stage);$p=GameProject::whereKey($initial->game_project_id)->lockForUpdate()->firstOrFail();
   $s=ProjectStage::whereKey($stage)->lockForUpdate()->firstOrFail();$o=$s->options()->whereKey($option)->firstOrFail();
   abort_unless($s->status==='draft'||app(MarketService::class)->demo(),403);
   $admin=$r->user()->isAdmin();
   $draft=StageService::contentDraft($s);
   abort_unless($s->rules['decision']&&($draft||!$deletingOption)&&($admin||($draft&&!$p->paused&&!$o->approved)),409,'ویرایش این محتوا در وضعیت فعلی مجاز نیست.');
   if(!$draft&&!$r->boolean('confirm_live_edit'))throw ValidationException::withMessages(['files'=>'هشدار ویرایش پس از باز شدن ورود را تأیید کنید.']);
   return $fn($o,$s);
  });
 }
 public function upload(Request $r,int $stage,int $option){
  abort_unless($this->staff($r->user()),403);
  $d=$r->validate(['files'=>'required|array|min:1|max:8','files.*'=>'required|file|max:51200|mimes:jpg,jpeg,png,webp,mp4,webm,pdf']);
  $paths=[];
  try{return $this->edit($r,$stage,$option,function($o,$s)use($r,$d,&$paths){
   $existing=DB::table('stage_option_media')->where('stage_option_id',$o->id);
   if($existing->count()+count($d['files'])>16||$existing->sum('bytes')+collect($d['files'])->sum(fn($f)=>$f->getSize())>200*1024*1024)throw ValidationException::withMessages(['files'=>'سقف هر گزینه ۱۶ فایل و ۲۰۰ مگابایت است.']);
   $ids=[];
   foreach($d['files'] as $f){
    $mime=$f->getMimeType();$allowed=['image/jpeg'=>'image','image/png'=>'image','image/webp'=>'image','video/mp4'=>'video','video/webm'=>'video','application/pdf'=>'file'];
    if(!isset($allowed[$mime]))throw ValidationException::withMessages(['files'=>'نوع فایل پشتیبانی نمی‌شود.']);
    $kind=$allowed[$mime];if($kind==='image'&&$f->getSize()>10*1024*1024)throw ValidationException::withMessages(['files'=>'تصویر حداکثر ۱۰ مگابایت است.']);
    $path='stage-options/'.Str::uuid().'.'.$f->guessExtension();$paths[]=$path;
    if(!Storage::disk('local')->putFileAs('stage-options',$f,basename($path)))throw new \RuntimeException('ذخیره فایل ناموفق بود.');
    $name=mb_substr(basename(str_replace('\\','/',$f->getClientOriginalName())),0,180);
    $ids[]=DB::table('stage_option_media')->insertGetId(['stage_option_id'=>$o->id,'created_by'=>$r->user()->id,'path'=>$path,'name'=>$name,'mime'=>$mime,'kind'=>$kind,'bytes'=>$f->getSize(),'created_at'=>now(),'updated_at'=>now()]);
   }
   AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'stage.option_media_uploaded','metadata'=>['stage_id'=>$s->id,'option_id'=>$o->id,'media_ids'=>$ids]]);
   return response()->json(['ids'=>$ids],201);
  });}catch(\Throwable $e){foreach($paths as $path)Storage::disk('local')->delete($path);throw $e;}
 }
 public function delete(Request $r,int $stage,int $option,int $media){
  $path=$this->edit($r,$stage,$option,function($o,$s)use($r,$media){
   $m=DB::table('stage_option_media')->where('stage_option_id',$o->id)->where('id',$media)->first();abort_unless($m,404);
   DB::table('stage_option_media')->where('id',$media)->delete();
   AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'stage.option_media_deleted','metadata'=>['stage_id'=>$s->id,'option_id'=>$o->id,'media_id'=>$media]]);
   return $m->path;
  });Storage::disk('local')->delete($path);return response()->json(['ok'=>true]);
 }
 public function destroyOption(Request $r,int $stage,int $option){
  $paths=$this->edit($r,$stage,$option,function($o,$s)use($r){
   $media=DB::table('stage_option_media')->where('stage_option_id',$o->id);
   $paths=$media->pluck('path')->all();
   $media->delete();
   $o->delete();
   AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'stage.option_deleted','metadata'=>[
    'stage_id'=>$s->id,'project_id'=>$s->game_project_id,'option_id'=>$o->id,
   ]]);
   return $paths;
  },true);
  if($paths)Storage::disk('local')->delete($paths);
  return response()->json(['ok'=>true]);
 }
 public function show(Request $r,int $stage,int $option,int $media){
  $s=ProjectStage::findOrFail($stage);$o=$s->options()->whereKey($option)->firstOrFail();
  if(!$this->staff($r->user())){
   abort_unless($o->approved&&in_array($s->status,['admission','awaiting_vote','voting','awaiting_delivery','completed','blocked'],true),403);
   app(StageChatService::class)->read($r->user(),$s);
  }
  $m=DB::table('stage_option_media')->where('stage_option_id',$o->id)->where('id',$media)->first();
  abort_unless($m&&Storage::disk('local')->exists($m->path),404);
  return response()->file(Storage::disk('local')->path($m->path),['Content-Type'=>$m->mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"])->setContentDisposition($m->kind==='file'?'attachment':'inline','option-'.$m->id.'.'.pathinfo($m->path,PATHINFO_EXTENSION));
 }
}
