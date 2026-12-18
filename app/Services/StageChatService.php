<?php
namespace App\Services;
use App\Models\{User,ProjectStage,GameProject,GameInvestment,AuditLog};
use Illuminate\Support\Facades\{DB,Broadcast};
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;

class StageChatService {
 public function __construct(private MarketService $market,private CouncilService $council){}
 public function canRead(User $u,ProjectStage $s):bool {
  if(!$u->active)return false;
  if($u->isAdmin())return true;
  if($s->status==='draft')return false;
  return $this->market->access($u)&&GameInvestment::where('game_project_id',$s->game_project_id)->where('user_id',$u->id)->where('status','committed')->where('amount','>',0)->exists();
 }
 public function read(User $u,ProjectStage $s):void{abort_unless($this->canRead($u,$s),403,'این اتاق مختص اعضای همان بازی است.');}
 public function phase(ProjectStage $s):string {
  $c=DB::table('stage_councils')->where('project_stage_id',$s->id)->first();
  return $c?$this->council->phase($c):'waiting';
 }
 public function canReact(User $u,ProjectStage $stage):bool {
  if(!$this->canRead($u,$stage)||$stage->project->paused)return false;
  if($u->isAdmin())return true;
  return $stage->memberships()->where('user_id',$u->id)->where('status','active')->exists()
   && DB::table('council_seats')->join('stage_councils','stage_councils.id','=','council_seats.council_id')
      ->where('stage_councils.project_stage_id',$stage->id)->where('council_seats.user_id',$u->id)->exists();
 }
 public function canWrite(User $u,ProjectStage $s):bool {
  if(!$this->canRead($u,$s)||$s->project->paused)return false;
  if($u->isAdmin())return !in_array($s->status,['draft','scheduled'],true);
  if(!$s->rules['decision']&&in_array($s->status,['admission','awaiting_delivery'],true))
   return $s->memberships()->where('user_id',$u->id)->where('status','active')->exists();
  if(in_array($s->status,['admission','awaiting_vote'],true)){
   $first=$s->rules['decision_steps'][0]??null;
   $chatOpen=!empty($s->rules['flexible_flow'])?(bool)($first['chat_open']??false):($first===null||$first['kind']==='discussion');
   return $s->rules['decision']&&$chatOpen&&!$s->project->paused&&$this->canRead($u,$s)
    &&($u->isAdmin()||$s->memberships()->where('user_id',$u->id)->where('status','active')->exists());
  }
  return $s->status==='voting'&&$this->canReact($u,$s)
   &&$this->council->chatIsOpen($s);
 }
 public function write(User $u,ProjectStage $s):void{abort_unless($this->canWrite($u,$s),403,'ارسال پیام فقط برای اعضای فعال در بازه گفتگو مجاز است.');}
 public function locked(int $id,callable $callback):mixed {
  return DB::transaction(function()use($id,$callback){$initial=ProjectStage::findOrFail($id);$p=GameProject::whereKey($initial->game_project_id)->lockForUpdate()->firstOrFail();$s=ProjectStage::whereKey($id)->lockForUpdate()->firstOrFail();$s->setRelation('project',$p);return $callback($s);},3);
 }
 public function message(ProjectStage $s,int $id,bool $lock=false):object {
  $q=DB::table('stage_messages')->where('project_stage_id',$s->id)->where('id',$id);if($lock)$q->lockForUpdate();
  $m=$q->first();abort_unless($m,404);return $m;
 }
 public function investorQuery(ProjectStage $s){
  return GameInvestment::where('game_project_id',$s->game_project_id)->where('status','committed')->select('user_id')->groupBy('user_id')->havingRaw('SUM(amount) > 0');
 }
 public function investors(ProjectStage $s,User $u):array{
  $this->read($u,$s);
  $members=User::whereIn('id',$this->investorQuery($s))->orderBy('id')->get(['id','name','active','avatar_path']);
  $stats=$this->council->rosterStats($s,$members->pluck('id')->all());
  return $members->map(function($m)use($s,$u,$stats){
   $row=$stats[$m->id];$status=!$m->active?'inactive':$row['status'];
   return ['id'=>$m->id,'name'=>$m->name,'mine'=>$m->id===$u->id,'status'=>$status,'influence'=>$status==='inactive'?null:$row['influence'],'wins'=>$row['wins'],'avatar_url'=>$m->avatar_path?'/api/v1/stages/'.$s->id.'/chat/investors/'.$m->id.'/avatar?v='.substr(hash('sha256',$m->avatar_path),0,16):null];
  })->values()->all();
 }
 public function payload(ProjectStage $s,User $u,?int $before=null,?int $topic=null):array{
  $this->read($u,$s);
  $q=DB::table('stage_messages as m')->join('users as a','a.id','=','m.user_id')->leftJoin('stage_messages as reply','reply.id','=','m.reply_to_id')->leftJoin('users as ra','ra.id','=','reply.user_id')->where('m.project_stage_id',$s->id)
    ->select('m.id','m.topic_id','m.user_id','m.body','m.image_path','m.reply_to_id','m.hidden_at','m.created_at','a.name','a.role','a.avatar_path','reply.body as reply_body','reply.hidden_at as reply_hidden','ra.name as reply_name');
  $pin=DB::table('stage_messages')->where('project_stage_id',$s->id)->whereNull('hidden_at')->where('pinned',true)->value('body');
  if($topic)$q->where('m.topic_id',$topic);
  $highlights=(clone $q)->whereNull('m.hidden_at')->where('m.pinned',false)
   ->selectSub(fn($v)=>$v->from('stage_message_reactions')->whereColumn('stage_message_id','m.id')->where('reaction','helpful')->selectRaw('count(*)'),'likes')
   ->orderByDesc('likes')->orderByDesc('m.id')->limit(3)->get()->filter(fn($m)=>$m->likes>0)
   ->map(fn($m)=>['excerpt'=>\Illuminate\Support\Str::limit($m->body,150),'likes'=>$m->likes])->values();
  if($before)$q->where('m.id','<',$before);
  $rows=$q->orderByDesc('m.id')->limit(41)->get();$more=$rows->count()>40;$rows=$rows->take(40)->reverse()->values();
  $ids=$rows->pluck('id');$reactions=DB::table('stage_message_reactions')->whereIn('stage_message_id',$ids)->selectRaw('stage_message_id,reaction,count(*) as total')->groupBy('stage_message_id','reaction')->get()->groupBy('stage_message_id');
  $own=DB::table('stage_message_reactions')->whereIn('stage_message_id',$ids)->where('user_id',$u->id)->pluck('reaction','stage_message_id');
  $profiles=$this->council->chatProfiles($s,$rows->whereNull('hidden_at')->pluck('user_id')->unique()->values()->all());
  $messages=$rows->map(function($m)use($u,$s,$reactions,$own,$profiles){
   $hidden=(bool)$m->hidden_at;$r=$reactions->get($m->id,collect())->pluck('total','reaction');
   return ['topic'=>$hidden?null:$m->topic_id,'id'=>(int)$m->id,'author'=>$hidden?'':$m->name,'author_id'=>$hidden?null:(int)$m->user_id,'avatar_url'=>!$hidden&&$m->avatar_path?'/api/v1/stages/'.$s->id.'/chat/avatars/'.$m->user_id.'?v='.substr(hash('sha256',$m->avatar_path),0,16):null,'staff'=>!$hidden&&$m->role==='admin','image_url'=>!$hidden&&$m->image_path?'/api/v1/stages/'.$s->id.'/chat/'.$m->id.'/image':null,'mine'=>(int)$m->user_id===$u->id,'body'=>$hidden?null:$m->body,'hidden'=>$hidden,'created_at'=>\Illuminate\Support\Carbon::parse($m->created_at)->toIso8601String(),'reply'=>$m->reply_to_id&&!$hidden?['id'=>(int)$m->reply_to_id,'author'=>$m->reply_hidden?'':$m->reply_name,'excerpt'=>$m->reply_hidden?'پیام در دسترس نیست':mb_substr((string)$m->reply_body,0,100)]:null,'helpful'=>$hidden?0:(int)($r['helpful']??0),'disagree'=>$hidden?0:(int)($r['disagree']??0),'my_reaction'=>$hidden?null:($own[$m->id]??null),'vote_profile'=>$hidden?null:($profiles[$m->user_id]??null)];
  });
  $phase=$this->phase($s);$write=$this->canWrite($u,$s);$circles=[];
  // Interest groups are public, opt-in and nonbinding. Hide group counts during sealed phases.
  if(in_array($phase,['discussion1','discussion2','locked_discussion'],true)){
   $circles=$s->options()->where('approved',true)->orderBy('id')->get(['id','title'])->map(fn($o)=>['id'=>$o->id,'title'=>$o->title,'members'=>DB::table('stage_circles')->where('project_stage_id',$s->id)->where('stage_option_id',$o->id)->count()]);
  }
  $helpful=DB::table('stage_message_reactions as r')->join('stage_messages as m','m.id','=','r.stage_message_id')->where('m.project_stage_id',$s->id)->where('m.user_id',$u->id)->whereNull('m.hidden_at')->where('r.reaction','helpful')->count();
  $config=config('broadcasting.connections.reverb');$socket=null;
  if(config('broadcasting.default')==='reverb'&&!empty($config['key'])&&!empty($config['options']['host']))$socket=['key'=>$config['key'],'host'=>$config['options']['host'],'port'=>(int)($config['options']['port']??443),'secure'=>($config['options']['scheme']??'https')==='https','channel'=>'private-stage-chat.'.$s->id];
  return ['pin'=>$pin,'highlights'=>$highlights,'messages'=>$messages,'has_more'=>$more,'phase'=>$phase,'investor_count'=>User::whereIn('id',$this->investorQuery($s))->count(),'can_react'=>$this->canReact($u,$s),'can_write'=>$write,'can_circle'=>$write&&!$u->isAdmin(),'circles'=>$circles,'my_circle'=>!empty($circles)?DB::table('stage_circles')->where('project_stage_id',$s->id)->where('user_id',$u->id)->value('stage_option_id'):null,'helpful_received'=>$helpful,'socket'=>$socket];
 }
 public function notify(int $stage):void{
  if(config('broadcasting.default')!=='reverb')return;
  try{Broadcast::connection('reverb')->broadcast(['private-stage-chat.'.$stage],'stage.chat.changed',['stage_id'=>$stage]);}
  catch(\Throwable $e){\Illuminate\Support\Facades\Log::warning('Stage chat broadcast unavailable',['stage_id'=>$stage]);}
 }
 public function audit(User $u,ProjectStage $s,string $event,array $data=[]):void{AuditLog::create(['actor_id'=>$u->id,'action'=>'chat.'.$event,'metadata'=>['stage_id'=>$s->id]+$data]);}
 public function fail(string $message):never{throw ValidationException::withMessages(['chat'=>$message]);}
}
