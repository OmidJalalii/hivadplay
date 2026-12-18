<?php
namespace App\Http\Controllers;
use App\Models\{ProjectStage,User};
use App\Services\StageChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

class StageChatController {
 public function pin(Request $r,int $stage,int $message,StageChatService $s){
  abort_unless($r->user()->isAdmin(),403);
  $pin=$r->validate(['pinned'=>'required|boolean'])['pinned'];
  $s->locked($stage,function($p)use($r,$message,$s,$pin){
   $m=$s->message($p,$message,true);
   abort_if($m->hidden_at,422);
   if($pin)DB::table('stage_messages')->where('project_stage_id',$p->id)->where('pinned',true)->update(['pinned'=>false]);
   DB::table('stage_messages')->where('id',$message)->update(['pinned'=>$pin]);
   $s->audit($r->user(),$p,'pin',['message'=>$message,'pinned'=>$pin]);
  });
  $s->notify($stage);
  return ['ok'=>true];
 }
 public function investors(Request $r,int $stage,StageChatService $s){
  return response()->json(['investors'=>$s->investors(ProjectStage::findOrFail($stage),$r->user())])->header('Cache-Control','private, no-store');
 }
 public function investorAvatar(Request $r,int $stage,int $user,StageChatService $s){
  $p=ProjectStage::findOrFail($stage);$s->read($r->user(),$p);
  abort_unless(User::whereKey($user)->whereIn('id',$s->investorQuery($p))->exists(),404);
  $author=User::findOrFail($user);$disk=\Illuminate\Support\Facades\Storage::disk('local');
  abort_unless($author->avatar_path&&$disk->exists($author->avatar_path),404);
  return response()->file($disk->path($author->avatar_path),['Content-Type'=>'image/jpeg','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
 }
 public function avatar(Request $r,int $stage,int $user,StageChatService $s){
  $p=ProjectStage::findOrFail($stage);$s->read($r->user(),$p);
  abort_unless(DB::table('stage_messages')->where('project_stage_id',$p->id)->where('user_id',$user)->whereNull('hidden_at')->exists(),404);
  $author=User::findOrFail($user);$disk=\Illuminate\Support\Facades\Storage::disk('local');
  abort_unless($author->avatar_path&&$disk->exists($author->avatar_path),404);
  return response()->file($disk->path($author->avatar_path),['Content-Type'=>'image/jpeg','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
 }
 public function index(Request $r,int $stage,StageChatService $s){
  $d=$r->validate(['topic'=>'nullable|integer|min:1','before'=>'nullable|integer|min:1']);return response()->json($s->payload(ProjectStage::findOrFail($stage),$r->user(),isset($d['before'])?(int)$d['before']:null,$d['topic']??null));
 }
 public function send(Request $r,int $stage,StageChatService $s){
  $s->read($r->user(),ProjectStage::findOrFail($stage));
  $d=$r->validate(['topic'=>'nullable|integer|min:1','body'=>'nullable|string|max:2000','reply_to_id'=>'nullable|integer|min:1','request_key'=>'required|uuid','image'=>'nullable|file|mimetypes:image/jpeg,image/png,image/webp|dimensions:max_width=2048,max_height=2048|max:4096']);
  $body=trim($d['body']??'');$image=$d['image']??null;
  if($body===''&&!$image)$s->fail('متن یا عکس پیام را اضافه کنید.');
  $hash=$image?hash_file('sha256',$image->getRealPath()):null;
  $name=(string)Str::uuid();$stored=null;
  try{
  $id=$s->locked($stage,function($p)use($r,$s,$d,$body,$image,$hash,$name,&$stored){
   $u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();$s->read($u,$p);
   $old=DB::table('stage_messages')->where('user_id',$u->id)->where('request_key',$d['request_key'])->first();
   if($old){if($old->topic_id!=($d['topic']??null)||(int)$old->project_stage_id!==$p->id||$old->body!==$body||$old->image_hash!==$hash||($old->reply_to_id??null)!=($d['reply_to_id']??null))$s->fail('شناسه ارسال قبلاً استفاده شده است.');return (int)$old->id;}
   $s->write($u,$p);
   if(isset($d['topic']))abort_unless($p->options()->whereKey($d['topic'])->where('approved',true)->exists(),422);
   if(!empty($d['reply_to_id'])){$reply=$s->message($p,(int)$d['reply_to_id']);if($reply->hidden_at)$s->fail('پیام مورد پاسخ در دسترس نیست.');}
   if($image){$stored=Storage::disk('local')->putFileAs('stage-chat/'.$p->id,$image,$name);if(!$stored)$s->fail('ذخیرهٔ عکس انجام نشد.');}
   $id=DB::table('stage_messages')->insertGetId(['topic_id'=>$d['topic']??null,'project_stage_id'=>$p->id,'user_id'=>$u->id,'reply_to_id'=>$d['reply_to_id']??null,'request_key'=>$d['request_key'],'body'=>$body,'image_path'=>$stored,'image_hash'=>$hash,'image_mime'=>$image?->getMimeType(),'created_at'=>now(),'updated_at'=>now()]);
   if($u->isAdmin())$s->audit($u,$p,'staff_message',['message_id'=>$id]);
   return $id;
  });
  }catch(\Throwable $e){if($stored)Storage::disk('local')->delete($stored);throw $e;}
  if($stored&&!DB::table('stage_messages')->where('id',$id)->where('image_path',$stored)->exists())Storage::disk('local')->delete($stored);
  $s->notify($stage);return response()->json(['id'=>$id],201);
 }
 public function image(Request $r,int $stage,int $message,StageChatService $s){
  $p=ProjectStage::findOrFail($stage);$s->read($r->user(),$p);
  $m=$s->message($p,$message);$disk=Storage::disk('local');
  abort_unless(!$m->hidden_at&&$m->image_path&&$disk->exists($m->image_path),404);
  return response()->file($disk->path($m->image_path),['Content-Type'=>$m->image_mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Security-Policy'=>"default-src 'none'; sandbox"]);
 }
 public function react(Request $r,int $stage,int $message,StageChatService $s){
  $d=$r->validate(['reaction'=>'required|in:helpful,disagree,none']);
  $s->locked($stage,function($p)use($r,$s,$d,$message){$u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();abort_unless($s->canReact($u,$p),403,'واکنش فقط برای اعضای فعال شورا مجاز است.');$m=$s->message($p,$message,true);abort_if($m->hidden_at||$m->user_id==$u->id,422,'واکنش به این پیام مجاز نیست.');
   $q=DB::table('stage_message_reactions')->where('stage_message_id',$message)->where('user_id',$u->id);
   if($d['reaction']==='none')$q->delete();else DB::table('stage_message_reactions')->updateOrInsert(['stage_message_id'=>$message,'user_id'=>$u->id],['reaction'=>$d['reaction'],'created_at'=>now(),'updated_at'=>now()]);
  });$s->notify($stage);return response()->json(['ok'=>true]);
 }
 public function circle(Request $r,int $stage,StageChatService $s){
  $d=$r->validate(['option_id'=>'present|nullable|integer|min:1']);
  $s->locked($stage,function($p)use($r,$s,$d){$u=User::whereKey($r->user()->id)->lockForUpdate()->firstOrFail();$s->write($u,$p);abort_if($u->isAdmin(),403);$id=$d['option_id'];
   if($id===null)DB::table('stage_circles')->where('project_stage_id',$p->id)->where('user_id',$u->id)->delete();
   else{abort_unless($p->options()->whereKey($id)->where('approved',true)->exists(),422,'گزینه نامعتبر است.');DB::table('stage_circles')->updateOrInsert(['project_stage_id'=>$p->id,'user_id'=>$u->id],['stage_option_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);}
  });$s->notify($stage);return response()->json(['ok'=>true]);
 }
 public function report(Request $r,int $stage,int $message,StageChatService $s){
  $d=$r->validate(['reason'=>'required|string|max:500']);
  $s->locked($stage,function($p)use($r,$s,$d,$message){$u=$r->user();$s->read($u,$p);$m=$s->message($p,$message,true);abort_if($m->hidden_at||$m->user_id==$u->id,422);
   DB::table('stage_message_reports')->insertOrIgnore(['stage_message_id'=>$message,'user_id'=>$u->id,'reason'=>trim($d['reason']),'created_at'=>now(),'updated_at'=>now()]);
  });return response()->json(['ok'=>true]);
 }
 public function adminIndex(Request $r){
  $d=$r->validate(['project_id'=>'nullable|integer|min:1','stage_id'=>'nullable|integer|min:1','reported'=>'nullable|boolean']);
  $q=DB::table('stage_messages as m')->join('users as u','u.id','=','m.user_id')->join('project_stages as s','s.id','=','m.project_stage_id')->join('game_projects as p','p.id','=','s.game_project_id')->select('m.id','m.pinned','m.project_stage_id','m.body','m.image_path','m.created_at','m.hidden_at','m.hidden_reason','u.name','p.title as project_title','s.title as stage_title')
   ->selectSub(DB::table('stage_message_reports as r')->selectRaw('count(*)')->whereColumn('r.stage_message_id','m.id')->whereNull('r.resolved_at'),'pending_reports');
  if(!empty($d['project_id']))$q->where('s.game_project_id',$d['project_id']);
  if(!empty($d['stage_id']))$q->where('m.project_stage_id',$d['stage_id']);if(!empty($d['reported']))$q->whereExists(fn($r)=>$r->selectRaw('1')->from('stage_message_reports as r')->whereColumn('r.stage_message_id','m.id')->whereNull('r.resolved_at'));
  $rows=$q->orderByDesc('m.id')->paginate(30)->through(function($m){$m->image_url=!$m->hidden_at&&$m->image_path?'/api/v1/stages/'.$m->project_stage_id.'/chat/'.$m->id.'/image':null;unset($m->image_path);$m->reports=DB::table('stage_message_reports')->where('stage_message_id',$m->id)->whereNull('resolved_at')->get(['id','reason']);return $m;});
  $stages=DB::table('project_stages as s')->join('game_projects as p','p.id','=','s.game_project_id');
  $reports=DB::table('stage_message_reports as r')->whereNull('r.resolved_at');
  if(!empty($d['project_id'])){
   $stages->where('s.game_project_id',$d['project_id']);
   $reports->join('stage_messages as m','m.id','=','r.stage_message_id')
    ->join('project_stages as s','s.id','=','m.project_stage_id')->where('s.game_project_id',$d['project_id']);
  }
  return response()->json(['messages'=>$rows,'stages'=>$stages->select('s.id','s.title','p.title as project_title')->orderByDesc('s.id')->get(),'pending_reports'=>$reports->count()]);
 }
 public function moderate(Request $r,int $stage,int $message,StageChatService $s){
  $d=$r->validate(['action'=>'required|in:hide,restore,dismiss_reports','reason'=>'required|string|max:500']);
  $s->locked($stage,function($p)use($r,$s,$d,$message){$u=$r->user();$m=$s->message($p,$message,true);$changes=['updated_at'=>now()];
   if($d['action']==='hide')$changes+=['hidden_at'=>now(),'hidden_by'=>$u->id,'hidden_reason'=>$d['reason']];
   if($d['action']==='restore')$changes+=['hidden_at'=>null,'hidden_by'=>null,'hidden_reason'=>null];
   if($d['action']!=='dismiss_reports')DB::table('stage_messages')->where('id',$m->id)->update($changes);
   DB::table('stage_message_reports')->where('stage_message_id',$m->id)->whereNull('resolved_at')->update(['resolved_at'=>now(),'resolved_by'=>$u->id,'updated_at'=>now()]);
   $s->audit($u,$p,'moderated',['message_id'=>$m->id,'action'=>$d['action'],'reason'=>$d['reason']]);
  });$s->notify($stage);return response()->json(['ok'=>true]);
 }
}
