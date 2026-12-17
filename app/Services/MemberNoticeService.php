<?php
namespace App\Services;
use App\Models\{User,GameProject,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class MemberNoticeService {
 public function __construct(private AcademyService $academy,private MarketService $market,private CouncilService $council){}
 public function member(User $u):void{abort_unless($u->active&&$u->role==='member',403);}
 public function admin(User $u):void{abort_unless($u->active&&$u->isAdmin(),403);}
 public function prefs(User $u):array{$this->member($u);$p=DB::table('member_notice_preferences')->where('user_id',$u->id)->first();return ['reminders'=>(bool)($p->reminders??true),'reports'=>(bool)($p->reports??true)];}
 public function updatePrefs(User $u,array $p):array{$this->member($u);DB::transaction(function()use($u,$p){User::whereKey($u->id)->lockForUpdate()->firstOrFail();DB::table('member_notice_preferences')->updateOrInsert(['user_id'=>$u->id],$p+['updated_at'=>now(),'created_at'=>now()]);});return $this->prefs($u);}
 private function notice(int $uid,string $key,string $category,string $title,string $body,?string $link,$at,$expiry=null):array{return ['user_id'=>$uid,'event_key'=>$key,'category'=>$category,'title'=>$title,'body'=>$body,'link'=>$link,'event_at'=>$at,'expires_at'=>$expiry,'created_at'=>now(),'updated_at'=>now()];}
 private function visible(User $u){$this->member($u);$p=$this->prefs($u);$q=DB::table('member_notices')->where('user_id',$u->id)->where(fn($q)=>$q->whereNull('expires_at')->orWhere('expires_at','>',now()));if(!$p['reminders'])$q->where('category','!=','reminder');if(!$p['reports'])$q->where('category','!=','report');return $q;}
 public function inbox(User $u):array{$q=$this->visible($u);return ['unread'=>(clone $q)->whereNull('read_at')->count(),'notices'=>$q->orderByDesc('event_at')->orderByDesc('id')->paginate(20,['id','category','title','body','link','event_at','expires_at','read_at'])->through(function($n){foreach(['event_at','expires_at','read_at'] as $k)if($n->$k)$n->$k=Carbon::parse($n->$k)->toIso8601String();return $n;}),'preferences'=>$this->prefs($u)];}
 public function read(User $u,?int $id):void{$q=$this->visible($u);if($id!==null){$q->where('id',$id);abort_unless((clone $q)->exists(),404);}$q->whereNull('read_at')->update(['read_at'=>now(),'updated_at'=>now()]);}
 // On-demand projection, only events belonging to this member. No mail, push, scheduler or payment.
 public function sync(User $u):int{
  $this->member($u);$p=$this->prefs($u);$cutoff=now()->subDays(30);$rows=[];$uid=$u->id;
  $positions=DB::table('game_investments')->where('user_id',$uid)->where('status','committed')->where('amount','>',0)->select('game_project_id')->selectRaw('MIN(created_at) AS joined_at')->groupBy('game_project_id');
  $attempt=DB::table('academy_attempts')->where('user_id',$uid)->where('status','approved')->where('reviewed_at','>=',$cutoff)->latest('id')->first();
  if($attempt)$rows[]=$this->notice($uid,'academy:'.$attempt->id,'account','ارزیابی شما تأیید شد','نتیجه ارزیابی در آکادمی قابل مشاهده است.','#/academy',$attempt->reviewed_at);
  $gift=DB::table('wallet_entries')->where('user_id',$uid)->where('kind','gift')->where('amount','>',0)
   ->where('created_at','>=',$cutoff)->latest('id')->first(['id','amount','created_at']);
  if($gift){
   $amount=strtr(number_format((int)$gift->amount),array_combine(str_split('0123456789,'),preg_split('//u','۰۱۲۳۴۵۶۷۸۹٬',-1,PREG_SPLIT_NO_EMPTY)));
   $rows[]=$this->notice($uid,'wallet-gift:'.$gift->id,'account','هدیهٔ عضویت به کیف پولت اضافه شد',
    $amount.' تومان اعتبار هدیه برایت ثبت شد.','#/wallet',$gift->created_at);
  }
  $stages=DB::table('project_stages as s')->joinSub(clone $positions,'own',fn($j)=>$j->on('own.game_project_id','=','s.game_project_id'))->join('game_projects as g','g.id','=','s.game_project_id')->whereNotNull('s.gate_open_at')->where('s.gate_open_at','>=',$cutoff)->whereColumn('s.gate_open_at','>=','own.joined_at')->orderByDesc('s.gate_open_at')->limit(50)->get(['s.id','s.title','s.game_project_id','s.gate_open_at','g.title as game']);
  foreach($stages as $s)$rows[]=$this->notice($uid,'stage:'.$s->id.':open','project','مرحله جدید بازی آغاز شد',$s->game.' · '.$s->title.'؛ جزئیات را در مسیر بازی ببینید.','#/stages?project='.$s->game_project_id,$s->gate_open_at);
  $councils=DB::table('stage_councils as c')->join('project_stages as s','s.id','=','c.project_stage_id')->joinSub(clone $positions,'own',fn($j)=>$j->on('own.game_project_id','=','s.game_project_id'))->join('game_projects as g','g.id','=','s.game_project_id')->where('c.updated_at','>=',$cutoff)->select('c.*','s.game_project_id','s.status as stage_status','g.title as game','g.paused','own.joined_at')->orderByDesc('c.updated_at')->limit(50)->get();
  $eligible=$p['reminders']&&$this->market->access($u);
  $seats=$eligible?DB::table('council_seats')->where('user_id',$uid)->whereIn('council_id',$councils->pluck('id'))->pluck('council_id')->map(fn($id)=>(int)$id)->all():[];
  foreach($councils as $c){$link='#/stages?project='.$c->game_project_id;
   if(Carbon::parse($c->starts_at)->gte($cutoff)&&Carbon::parse($c->starts_at)->gte(Carbon::parse($c->joined_at)))$rows[]=$this->notice($uid,'council:'.$c->id.':start','project','شورای بازی آغاز شد',$c->game.'؛ وضعیت شورا در مسیر بازی در دسترس است.',$link,$c->starts_at);
   if($c->status==='completed'&&Carbon::parse($c->updated_at)->gte(Carbon::parse($c->joined_at)))$rows[]=$this->notice($uid,'council:'.$c->id.':result','project','نتیجه شورا ثبت شد',$c->game.'؛ نتیجه ثبت‌شده را مشاهده کنید.',$link,$c->updated_at);
   if(!$eligible||$c->paused||$c->stage_status!=='voting'||!in_array((int)$c->id,$seats,true))continue;
   $phase=$this->council->phase($c);if(!in_array($phase,['final_vote','runoff'],true))continue;
   $key='council:'.$c->id.':'.$phase.':reminder';
   $stage=\App\Models\ProjectStage::findOrFail($c->project_stage_id);if(QuestionCouncil::has($stage)?QuestionCouncil::answered($c,$stage,$uid,$phase==='runoff'?2:1):DB::table('council_ballots')->where(['council_id'=>$c->id,'user_id'=>$uid,'round'=>$phase==='runoff'?2:1])->exists()){
    DB::table('member_notices')->where(['user_id'=>$uid,'event_key'=>$key])->where('expires_at','>',now())->update(['expires_at'=>now()]);
    continue;
   }
   $end=Carbon::parse($phase==='runoff'?$c->runoff_ends_at:$c->ends_at);
   if($end->gt(now())&&$end->lte(now()->addHours(12)))$rows[]=$this->notice($uid,$key,'reminder','مهلت رأی‌گیری نزدیک است',$c->game.'؛ هنوز در این دور رأی نداده‌اید. افزایش سرمایه لازم نیست.',$link,now(),$end);
  }
  if($p['reports']){
   $reports=DB::table('project_weekly_reports as r')->joinSub(clone $positions,'own',fn($j)=>$j->on('own.game_project_id','=','r.game_project_id'))->join('game_projects as g','g.id','=','r.game_project_id')->where('r.state','published')->where('r.published_at','>=',$cutoff)->whereColumn('r.published_at','>=','own.joined_at')->orderByDesc('r.published_at')->limit(50)->get(['r.id','r.game_project_id','r.published_at','r.revision','r.is_update','g.title as game']);
   foreach($reports as $r)$rows[]=$this->notice($uid,'report:'.$r->id,'report',$r->is_update?'گزارش ساخت منتشر شد':($r->revision>1?'گزارش اصلاحی منتشر شد':'گزارش هفتگی منتشر شد'),$r->game.'؛ دفترچه ساخت بازی به‌روز شد.','#/stages?project='.$r->game_project_id,$r->published_at);
  }
  return $rows?DB::table('member_notices')->insertOrIgnore($rows):0;
 }
 private function audience(string $type,int $id){$q=User::where('role','member')->where('active',true);if($type==='member')return $q->whereKey($id);GameProject::findOrFail($id);return $q->whereIn('id',DB::table('game_investments')->where('game_project_id',$id)->where('status','committed')->where('amount','>',0)->select('user_id'));}
 public function preview(User $u,string $type,int $id):int{$this->admin($u);return $this->audience($type,$id)->count();}
 public function send(User $u,array $d):array{
  $this->admin($u);abort_unless($this->market->demo(),403,'ارسال پیام مدیریتی در این نسخه فقط آزمایشی است.');
  $title=trim($d['title']);$body=trim($d['body']);if(!$title||!$body)throw ValidationException::withMessages(['body'=>'عنوان و متن لازم است.']);
  return DB::transaction(function()use($u,$d,$title,$body){
   $actor=User::whereKey($u->id)->lockForUpdate()->firstOrFail();$this->admin($actor);
   $old=DB::table('admin_member_messages')->where('actor_id',$u->id)->where('request_key',$d['request_key'])->first();
   if($old){if($old->audience!==$d['audience']||(int)$old->target_id!==(int)$d['target_id']||$old->title!==$title||$old->body!==$body||(int)$old->recipient_count!==(int)$d['expected_count'])throw ValidationException::withMessages(['request_key'=>'شناسه قبلاً استفاده شده است.']);return ['id'=>$old->id,'recipient_count'=>$old->recipient_count];}
   $ids=$this->audience($d['audience'],(int)$d['target_id'])->orderBy('id')->limit(501)->pluck('id');$count=$ids->count();
   if(!$count||$count>500||$count!==(int)$d['expected_count'])throw ValidationException::withMessages(['expected_count'=>'تعداد گیرندگان تغییر کرده یا خارج از محدوده ۱ تا ۵۰۰ است؛ دوباره بررسی کنید.']);
   $id=DB::table('admin_member_messages')->insertGetId(['actor_id'=>$u->id,'request_key'=>$d['request_key'],'audience'=>$d['audience'],'target_id'=>$d['target_id'],'title'=>$title,'body'=>$body,'recipient_count'=>$count,'created_at'=>now(),'updated_at'=>now()]);
   foreach($ids->chunk(100) as $chunk)DB::table('member_notices')->insert($chunk->map(fn($uid)=>$this->notice((int)$uid,'admin:'.$id,'management',$title,$body,null,now()))->all());
   AuditLog::create(['actor_id'=>$u->id,'action'=>'notice.sent','metadata'=>['message_id'=>$id,'recipient_count'=>$count]]);
   return ['id'=>$id,'recipient_count'=>$count];
  },3);
 }
}
