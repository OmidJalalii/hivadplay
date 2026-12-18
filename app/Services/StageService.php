<?php
namespace App\Services;
use App\Models\{User,GameProject,GameInvestment,ProjectStage,StageMembership,StageOption,MarketSeason,WalletEntry,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
final class StageService {
 public function __construct(private MarketService $market){}
 private function fail(string $message):never {throw ValidationException::withMessages(['stage'=>$message]);}
 private function audit(User $actor,string $action,ProjectStage $s,array $meta=[]):void {AuditLog::create(['actor_id'=>$actor->id,'action'=>'stage.'.$action,'metadata'=>['stage_id'=>$s->id,'project_id'=>$s->game_project_id]+$meta]);}
 public function rules(array $stage,int $index):array {
  $r=$stage['rules']??[];
  return ['rest_hours'=>(int)($r['rest_hours']??24),'gate_hours'=>(int)($r['gate_hours']??48),'council_hours'=>(int)($r['council_hours']??96),'entry_min'=>$index===0?0:(int)($r['entry_min']??0),'credit_previous'=>$index>0&&(bool)($r['credit_previous']??true),'late_return'=>$index>0&&(bool)($r['late_return']??false),'late_fee_per_stage'=>(int)($r['late_fee_per_stage']??0),'option_budget'=>(int)($r['option_budget']??0),'decision'=>(bool)($r['decision']??true)]+(isset($r['flow_mode'])?['flow_mode'=>$r['flow_mode']]:[])+(isset($r['decision_steps'])?['decision_steps'=>$r['decision_steps']]:[])+(!empty($r['flexible_flow'])?['flexible_flow'=>true]:[]);
 }
 private function positions(GameProject $p){return $p->investments()->where('status','committed')->lockForUpdate()->get();}
 private function owners($positions){return $positions->groupBy('user_id')->map(fn($rows)=>(int)$rows->sum('amount'))->filter(fn($n)=>$n>0);}
 private function activeOwners($owners){return User::whereIn('id',$owners->keys())->where('active',true)->where('role','member')->get()->filter(fn($u)=>$this->market->access($u))->pluck('id');}
 // Read-only launch checklist uses the same conditions as initialize().
 public function launchReadiness(GameProject $p):array {
  $owners=$this->owners($p->investments()->where('status','committed')->get(['user_id','amount']));
  $funded=(int)$owners->sum();$eligible=$this->activeOwners($owners)->count();$required=TeamPilot::quorum($p);
  $season=$p->season;$status=$this->market->status($p,$funded,$season);
  $checks=[
   'published'=>$p->published&&($season?->published??false),
   'market_finished'=>in_array($status,['closed','full'],true),
   'funding'=>$funded>=$p->funding_floor,
   'members'=>$eligible>=$required,
   'distribution'=>$funded>0&&$owners->max()*100<=$funded*$p->max_percent,
   'roadmap'=>!empty($p->roadmap)
  ];
  $deadline=$season&&$season->closes_at->lt($p->closes_at)?$season->closes_at:$p->closes_at;
  return ['market_status'=>$status,'funded'=>$funded,'funding_floor'=>$p->funding_floor,'eligible_members'=>$eligible,'required_members'=>$required,'checks'=>$checks,'ready'=>!$p->paused&&!in_array(false,$checks,true),'closes_at'=>$deadline?->toIso8601String()];
 }
 /** Prepare editable stage records without opening participation or starting any clocks. */
 public function updateUnopenedLevels(GameProject $project,array $roadmap):void {
  $levels=$project->stages()->orderBy('position')->lockForUpdate()->get();
  if($levels->every(fn($level)=>$level->status==='draft'))return;
  if(count($roadmap)!==count($project->roadmap))$this->fail('پس از ایجاد مسیر اجرا، تعداد سطح‌ها قابل تغییر نیست.');
  foreach($levels as $level){
   $index=$level->position-3;
   $plan=$roadmap[$index];
   if($plan==($project->roadmap[$index]??null))continue;
   if(!in_array($level->status,['draft','scheduled','preparation'],true))$this->fail('تنظیمات سطح پس از باز شدن ورود آن قفل است.');
   $rules=$this->rules($plan,$index);
   if(!$rules['decision']&&($level->options()->exists()||QuestionCouncil::has($level)))$this->fail('پیش از تبدیل سطح به گزارش، سؤال‌ها و گزینه‌های آن را حذف کنید.');
   $restUntil=$level->rest_until;
   if($level->status==='preparation'&&$restUntil){
    $restUntil=$restUntil->copy()->addHours($rules['rest_hours']-(int)$level->rules['rest_hours']);
   }
   $level->update(['title'=>$plan['title'],'description'=>$plan['description'],'rules'=>$rules,'rest_until'=>$restUntil]);
  }
 }

 public function syncDrafts(GameProject $project, ?int $removedPosition=null):void {
  $stages=ProjectStage::where('game_project_id',$project->id)->orderBy('position')->lockForUpdate()->get();
  if($stages->contains(fn($stage)=>$stage->status!=='draft'))return;
  if($removedPosition!==null){
   $removed=$stages->firstWhere('position',$removedPosition);
   if($removed){
    if($removed->options()->exists()||QuestionCouncil::has($removed)){
     $this->fail('برای حذف این سطح، ابتدا سؤال‌ها و گزینه‌های پیش‌نویس آن را حذف کنید.');
    }
    $removed->delete();
   }
   foreach($stages->where('position','>',$removedPosition) as $stage)$stage->decrement('position');
  }
  if(ProjectStage::where('game_project_id',$project->id)->where('position','>',count($project->roadmap)+2)->exists()){
   $this->fail('برای حذف سطح از دکمهٔ «حذف این سطح» در صفحهٔ همان سطح استفاده کنید.');
  }
  $drafts=ProjectStage::where('game_project_id',$project->id)->get()->keyBy('position');
  foreach($project->roadmap as $index=>$plan){
   $position=$index+3;
   $rules=$this->rules($plan,$index);
   $draft=$drafts->get($position);
   if(!$rules['decision']&&$draft&&($draft->options()->exists()||QuestionCouncil::has($draft))){
    $this->fail('پیش از تبدیل سطح به گزارش، سؤال‌ها و گزینه‌های آن را حذف کنید.');
   }
   ProjectStage::updateOrCreate(['game_project_id'=>$project->id,'position'=>$position],[
    'title'=>$plan['title'],'description'=>$plan['description'],'rules'=>$rules,'status'=>'draft',
   ]);
  }
 }
 public function prepareDrafts(User $admin,int $projectId):void {
  abort_unless($admin->active&&$admin->isAdmin(),403);
  DB::transaction(function()use($projectId){
   $project=GameProject::whereKey($projectId)->lockForUpdate()->firstOrFail();
   $this->syncDrafts($project);
  });
 }
 public function initialize(User $admin,int $projectId,bool $workshop=false):ProjectStage {
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);
  abort_if($workshop && !BuildWorkshopService::enabled(),403);
  return DB::transaction(function()use($admin,$projectId,$workshop){
   $initial=GameProject::findOrFail($projectId);$season=MarketSeason::whereKey($initial->season_id)->lockForUpdate()->firstOrFail();$p=GameProject::whereKey($projectId)->lockForUpdate()->firstOrFail();
   if($p->season_id!==$season->id)$this->fail('فصل تغییر کرده است.');
   $existing=ProjectStage::where('game_project_id',$p->id)->where('status','!=','draft')->orderBy('position')->first();if($existing)return $existing;
   $owners=$this->owners($this->positions($p));$funded=(int)$owners->sum();$eligible=$this->activeOwners($owners);
   if(!$p->published||!$season->published||$p->paused||(!$workshop&&!in_array($this->market->status($p,$funded,$season),['closed','full'],true)))$this->fail('ابتدا فرصت باید پایان یابد یا ظرفیت تکمیل شود.');
   $required=TeamPilot::quorum($p);
   if($funded<$p->funding_floor||$eligible->count()<$required)$this->fail('کف تأمین مالی و حداقل '.$required.' حساب تأییدشده لازم است.');
   if($owners->max()*100>$funded*$p->max_percent)$this->fail('تمرکز واقعی سرمایه از سقف پروژه بیشتر است.');
   if(!$p->roadmap)$this->fail('نقشه راه مشخص نشده است.');
   $first=null;
   foreach($p->roadmap as $i=>$plan){$rules=$this->rules($plan,$i);$s=ProjectStage::updateOrCreate(['game_project_id'=>$p->id,'position'=>$i+3],['title'=>$plan['title'],'description'=>$plan['description'],'rules'=>$rules,'status'=>$i===0?'preparation':'scheduled','rest_until'=>$i===0?now()->addHours($rules['rest_hours']):null]);$first??=$s;}
   $this->audit($admin,'initialized',$first,['funded'=>$funded,'eligible_accounts'=>$eligible->count()]);return $first;
  },3);
 }
 private function withStage(int $id,callable $fn){return DB::transaction(function()use($id,$fn){$initial=ProjectStage::findOrFail($id);$project=GameProject::whereKey($initial->game_project_id)->lockForUpdate()->firstOrFail();$stage=ProjectStage::whereKey($id)->lockForUpdate()->firstOrFail();return $fn($project,$stage);},3);}
 public static function contentDraft(ProjectStage $stage):bool {
  return in_array($stage->status,['draft','scheduled','preparation'],true);
 }
 public static function contentReviewed(ProjectStage $stage):bool {
  return !self::contentDraft($stage);
 }
 public static function ballotStarted(ProjectStage $stage):bool {
  return !in_array($stage->status,['draft','scheduled','preparation','admission','awaiting_vote'],true);
 }
 public function saveOption(User $admin,int $id,?int $option,array $data,bool $confirmed=false):StageOption {
  abort_unless($admin->active&&in_array($admin->role,['admin','production'],true),403);return $this->withStage($id,function($p,$s)use($admin,$option,$data,$confirmed){
   $reviewed=self::contentReviewed($s);
   if(!$s->rules['decision']||(!$admin->isAdmin()&&($p->paused||$reviewed)))$this->fail('ویرایش این گزینه فقط برای مدیر مجاز است.');
   if($reviewed&&!$confirmed)$this->fail('هشدار ویرایش پس از باز شدن ورود را تأیید کنید.');
   if(self::ballotStarted($s)){
    if(!$option)$this->fail('پس از شروع شورا نمی‌توان گزینهٔ جدید اضافه کرد.');
    $data=array_intersect_key($data,array_flip(['title','description','advantages','drawbacks','image_url','video_url']));
   }
   if(array_key_exists('estimate_minutes',$data)){
    $data['estimate_days']=$data['estimate_minutes']===null?null:(int)ceil($data['estimate_minutes']/1440);
   }elseif(array_key_exists('estimate_days',$data)){
    $data['estimate_minutes']=$data['estimate_days']===null?null:(int)$data['estimate_days']*1440;
   }
   $o=$option?$s->options()->whereKey($option)->firstOrFail():new StageOption(['project_stage_id'=>$s->id]);
   $qid=array_key_exists('stage_question_id',$data)?$data['stage_question_id']:$o->stage_question_id;if($qid&&!QuestionCouncil::questions($s)->where('id',$qid)->exists())$this->fail('سؤال متعلق به این سطح نیست.');if(!self::ballotStarted($s)&&QuestionCouncil::has($s)&&!$qid&&$data['approved'])$this->fail('ابتدا سؤال گزینه را مشخص کنید.');
   if(!$admin->isAdmin()){abort_unless(!$o->approved,403,'گزینه تاییدشده فقط توسط مدیر قابل ویرایش است.');$data['approved']=false;}$o->fill($data)->save();$this->audit($admin,'option_saved',$s,['option_id'=>$o->id,'approved'=>$o->approved,'confirmed_live_edit'=>$reviewed]);return $o;
  });
 }
 public function open(User $admin,int $id,bool $early=false):ProjectStage {
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);return $this->withStage($id,function($p,$s)use($admin,$early){
   if($p->paused||$s->status!=='preparation'||(!$early&&$s->rest_until?->isFuture()))$this->fail('مرحله هنوز آماده انتشار نیست.');
   if($s->rules['decision']){
    QuestionCouncil::validateReady($s);
    QuestionCouncil::validateProjectBudget($p);
   }
   $owners=$this->owners($this->positions($p));foreach($owners as $uid=>$amount)StageMembership::firstOrCreate(['project_stage_id'=>$s->id,'user_id'=>$uid],['status'=>'observer']);
   $s->update(['status'=>'admission','gate_open_at'=>now(),'gate_close_at'=>$p->code===DemoLabService::GAME&&DemoLabService::enabled(true)?now()->addMinutes(3):now()->addHours($s->rules['gate_hours'])]);$this->audit($admin,'gate_opened',$s,['early'=>$early]);$this->enrollFirst($admin,$p,$s);return $s;
  });
 }
 private function enrollFirst(User $admin,GameProject $p,ProjectStage $s):void{
  $compact=($s->rules['flow_mode']??'legacy')==='compact';
  if((!$compact&&($s->position!==3||(int)$s->rules['entry_min']!==0))||$s->status!=='admission'||$p->paused)return;
  $owners=$this->owners($this->positions($p));
  foreach($this->activeOwners($owners) as $uid){
   $m=$s->memberships()->where('user_id',$uid)->first();
   if($compact){$quote=$this->entryQuote($s,User::findOrFail($uid));if(!$quote['allowed']||$quote['required']!==0)continue;}
   if(!$m||$m->status!=='active'){$s->memberships()->updateOrCreate(['user_id'=>$uid],['status'=>'active','entry_amount'=>0,'joined_at'=>now()]);$this->audit($admin,$compact?'free_stage_auto_joined':'first_stage_auto_joined',$s,['user_id'=>$uid,'amount'=>0]);}
  }
 }
 public function autoEnrollFirst(User $admin,int $id):void{
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);
  $this->withStage($id,fn($p,$s)=>$this->enrollFirst($admin,$p,$s));
 }
 public function entryQuote(ProjectStage $s,User $u):array {
  $rules=$s->rules;$previous=ProjectStage::where('game_project_id',$s->game_project_id)->where('position','<',$s->position)->orderByDesc('position')->get();
  $missed=0;foreach($previous as $past){if($past->memberships()->where('user_id',$u->id)->where('status','active')->exists())break;$missed++;}
  $credit=0;if($rules['credit_previous']&&$previous->first())$credit=(int)GameInvestment::where('user_id',$u->id)->where('project_stage_id',$previous->first()->id)->where('purpose','stage_increase')->where('status','committed')->sum('amount');
  return ['allowed'=>$missed===0||$rules['late_return'],'missed'=>$missed,'previous_credit'=>$credit,'required'=>max(0,$rules['entry_min']-$credit)+$missed*$rules['late_fee_per_stage']];
 }
 public function join(User $user,int $id,int $expected,string $key):StageMembership {
  abort_unless($this->market->demo(),403);
  return DB::transaction(function()use($user,$id,$expected,$key){
   $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->market->requireAccess($u);
   return $this->withStage($id,function($p,$s)use($u,$expected,$key){
    $m=$s->memberships()->where('user_id',$u->id)->lockForUpdate()->firstOrFail();if($m->status==='active')return $m;
    if($p->paused||$s->status!=='admission'||!$s->gate_close_at?->isFuture())$this->fail('دروازه ورود بسته است.');
    $owners=$this->owners($this->positions($p));$own=(int)$owners->get($u->id,0);if(!$own)$this->fail('فقط مشارکت‌کنندگان همین بازی مجازند.');
    $quote=$this->entryQuote($s,$u);if(!$quote['allowed'])$this->fail('ورود دیرهنگام طبق شرایط این مرحله مجاز نیست.');
    $amount=$quote['required'];if($expected!==$amount)$this->fail('مبلغ ورود تغییر کرده است.');
    if($amount>0){
     if($amount>$p->capacity-$owners->sum()||$own+$amount>intdiv($p->capacity*$p->max_percent,100))$this->fail('ظرفیت یا سقف فردی کافی نیست.');
     $b=$this->market->balances($u,true);if($b['gift_balance']<0||$b['cash_balance']<0||$amount>$b['available_balance'])$this->fail('اعتبار کافی نیست.');
     if(GameInvestment::where('user_id',$u->id)->where('request_key',$key)->exists())$this->fail('شناسه درخواست تکراری است.');
     $gift=min($amount,$b['gift_balance']);$cash=$amount-$gift;
     $i=GameInvestment::create(['user_id'=>$u->id,'game_project_id'=>$p->id,'project_stage_id'=>$s->id,'purpose'=>'stage_entry','request_key'=>$key,'amount'=>$amount,'gift_used'=>$gift,'cash_used'=>$cash,'status'=>'committed','terms_snapshot'=>$this->market->terms($p)+['stage_rules'=>$s->rules,'stage_id'=>$s->id,'demo'=>true,'risk_acknowledged_at'=>now()->toIso8601String()]]);
     foreach(['investment_gift'=>$gift,'investment_cash'=>$cash]as $kind=>$n)if($n)WalletEntry::create(['user_id'=>$u->id,'investment_id'=>$i->id,'kind'=>$kind,'amount'=>-$n,'reference'=>$kind.':'.$i->id,'metadata'=>['demo'=>true,'game_project_id'=>$p->id,'title'=>$p->title,'stage_id'=>$s->id]]);
    }
    $m->update(['status'=>'active','entry_amount'=>$amount,'joined_at'=>now()]);$this->audit($u,'joined',$s,['amount'=>$amount]);return $m;
   });
  },3);
 }
 public function closeReadyGate(User $admin,int $id):ProjectStage {
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);return $this->withStage($id,function($p,$s)use($admin){
   if($s->status!=='admission'||$p->paused)return $s;
   $progress=$this->admissionProgress($p,$s);
   if($progress['qualified']>=$progress['required']&&$progress['distribution_ok'])return $this->close($admin,$s->id,true);
   return $s;
  });
 }
 public function admissionProgress(GameProject $p,ProjectStage $s):array {
  $owners=$this->owners($p->investments()->where('status','committed')->get(['user_id','amount']));
  $active=$s->memberships()->where('status','active')->pluck('user_id');
  $qualified=$this->activeOwners($owners)->intersect($active);
  $amounts=$owners->only($qualified->all());
  $total=$amounts->sum();
  $largest=(int)$amounts->max();
  return [
   'qualified'=>$qualified->count(),'required'=>TeamPilot::quorum($p),
   'distribution_ok'=>$total>0&&$largest*100<=$total*$p->max_percent,
   'largest_percent'=>$total>0?round($largest*100/$total,2):null,
   'minimum_cap'=>$total>0?intdiv($largest*100+$total-1,$total):null,
   'configured_cap'=>(int)$p->max_percent,
  ];
 }
 public function resumeBlockedAdmission(User $admin,int $id):bool {
  abort_unless($admin->active&&$admin->isAdmin()&&$this->market->demo(),403);
  return $this->withStage($id,function($p,$s)use($admin){
   if($s->status!=='blocked'||$p->paused||DB::table('stage_councils')->where('project_stage_id',$s->id)->exists())return false;
   $progress=$this->admissionProgress($p,$s);
   if($progress['qualified']<$progress['required']||!$progress['distribution_ok'])return false;
   $s->update(['status'=>$s->rules['decision']?'awaiting_vote':'awaiting_delivery']);
   $this->audit($admin,'gate_resumed',$s,['active'=>$progress['qualified']]);
   return true;
  });
 }
 public function reopenAdmission(User $admin,int $id,int $minutes):ProjectStage {
  abort_unless($admin->active&&$admin->isAdmin()&&$this->market->demo(),403);
  return $this->withStage($id,function($p,$s)use($admin,$minutes){
   if($s->status!=='blocked'||$p->paused||DB::table('stage_councils')->where('project_stage_id',$s->id)->exists()){
    $this->fail('فقط ورود سطح متوقف‌شده پیش از تشکیل شورا قابل بازگشایی است.');
   }
   $s->update(['status'=>'admission','gate_close_at'=>now()->addMinutes($minutes)]);
   $this->enrollFirst($admin,$p,$s);
   $this->audit($admin,'gate_reopened',$s,['minutes'=>$minutes]);
   return $s;
  });
 }
 public function close(User $admin,int $id,bool $early=false,bool $confirmCurrentMembers=false):ProjectStage {
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);return $this->withStage($id,function($p,$s)use($admin,$early,$confirmCurrentMembers){
   if($s->status!=='admission'||(!$early&&$s->gate_close_at?->isFuture())||$p->paused)$this->fail('مهلت ورود هنوز پایان نیافته یا پروژه متوقف است.');
   $this->enrollFirst($admin,$p,$s);
   $owners=$this->owners($this->positions($p));$active=$s->memberships()->where('status','active')->pluck('user_id');$qualified=$this->activeOwners($owners)->intersect($active);$amounts=$owners->only($qualified->all());
   if($early&&$qualified->isEmpty())$this->fail('هنوز هیچ عضو واجد شرایطی وارد نشده است. فرصت ورود را باز بگذارید تا دست‌کم یک عضو وارد شود.');
   if($early&&!$confirmCurrentMembers&&($qualified->count()<TeamPilot::quorum($p)||$amounts->max()*100>$amounts->sum()*$p->max_percent))$this->fail('شرایط بستن خودکار کامل نیست. می‌توانید منتظر بمانید یا ادامه با اعضای فعلی را تأیید کنید.');
   if($qualified->isEmpty()){$s->update(['status'=>'blocked']);$this->audit($admin,'gate_blocked',$s,['active'=>$qualified->count()]);return $s;}
   $s->update(['status'=>$s->rules['decision']?'awaiting_vote':'awaiting_delivery']+($early?['gate_close_at'=>now()]:[]));$this->audit($admin,'gate_closed',$s,['active'=>$qualified->count(),'early'=>$early,'confirmed_current_members'=>$early&&$confirmCurrentMembers]);return $s;
  });
 }
 // Only a later verified voting service may complete a decision stage; no admin override.
 public function deliver(User $admin,int $id,string $report):ProjectStage {
  abort_unless($admin->isAdmin()&&$this->market->demo(),403);return $this->withStage($id,function($p,$s)use($admin,$report){
   if($s->status!=='awaiting_delivery'||($s->rules['decision']&&empty($s->result['winner'])&&(empty($s->result['questions'])||empty($s->result['locked_at'])))||$p->paused)$this->fail('مرحله تصمیم‌گیری با گزارش دستی تکمیل نمی‌شود.');
   $s->update(['status'=>'completed','result'=>array_merge($s->result??[],['report'=>$report,'completed_at'=>now()->toIso8601String()])]);$this->audit($admin,'delivered',$s);$next=ProjectStage::where('game_project_id',$p->id)->where('position',$s->position+1)->lockForUpdate()->first();if($next&&$next->status==='scheduled')$next->update(['status'=>'preparation','rest_until'=>$p->code===DemoLabService::GAME&&DemoLabService::enabled(true)?now()->addMinutes(2):now()->addHours($next->rules['rest_hours'])]);return $s;
  });
 }
 public function stageData(ProjectStage $s,?User $u=null):array {
  $admin=$u===null;$m=$u?$s->memberships()->where('user_id',$u->id)->first():null;$out=$s->toArray();$out['options']=$admin?$s->options()->get():(in_array($s->status,['admission','awaiting_vote','awaiting_delivery','blocked','completed','voting'],true)?$s->options()->where('approved',true)->get():collect());
  $out['questions']=($admin||in_array($s->status,['admission','awaiting_vote','awaiting_delivery','blocked','completed','voting'],true))?QuestionCouncil::questions($s)->get():collect();
  $out['questions']->each(fn($question)=>$question->default_option_ids=QuestionCouncil::decode($question->default_option_ids??null));
  $out['rules']['option_budget']=QuestionCouncil::maximumOptionCost($out['questions'],$out['options']);
  $media=$out['options']->isEmpty()?collect():DB::table('stage_option_media')->whereIn('stage_option_id',$out['options']->pluck('id'))->orderBy('id')->get()->groupBy('stage_option_id');
  $out['options']=$out['options']->map(function($o)use($s,$media){$data=$o->toArray();$data['media']=$media->get($o->id,collect())->map(fn($m)=>['id'=>$m->id,'name'=>$m->name,'kind'=>$m->kind,'url'=>'/api/v1/stages/'.$s->id.'/options/'.$o->id.'/media/'.$m->id])->values();return $data;});
  if($admin){$out['active_count']=$s->memberships()->where('status','active')->count();$out['observer_count']=$s->memberships()->where('status','observer')->count();}
  else{$out['membership']=$m;$out['quote']=$m&&$s->status==='admission'?$this->entryQuote($s,$u):null;}
  $gateBlocked=$s->status==='blocked'&&!DB::table('stage_councils')->where('project_stage_id',$s->id)->exists();
  if($admin&&$gateBlocked)$out['can_reopen_admission']=!$s->project->paused&&$this->market->demo();
  if($gateBlocked||$s->status==='admission'||(!$admin&&$s->status==='awaiting_vote')){
   $progress=$this->admissionProgress($s->project,$s);
   $out['admission_progress']=$admin?$progress:array_intersect_key($progress,array_flip(['qualified','required','distribution_ok']));
  }
  return $out;
 }
}
