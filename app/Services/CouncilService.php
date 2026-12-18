<?php
namespace App\Services;
use App\Models\{User,GameProject,GameInvestment,ProjectStage,StageOption,WalletEntry,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
final class CouncilService {
 public function __construct(private MarketService $market){}
 private function fail(string $s):never{throw ValidationException::withMessages(['council'=>$s]);}
 private function t(string $table){return DB::table($table);}
 private function council(int $id){return $this->t('stage_councils')->where('project_stage_id',$id)->first();}
 private function update($c,array $d){$this->t('stage_councils')->where('id',$c->id)->update($d+['updated_at'=>now()]);}
 private function decode($v):array{return $v?json_decode($v,true,512,JSON_THROW_ON_ERROR):[];}
 private function audit(?User $u,string $action,ProjectStage $s,array $extra=[]){AuditLog::create(['actor_id'=>$u?->id,'action'=>'council.'.$action,'metadata'=>['stage_id'=>$s->id]+$extra]);}
 private function seats($c):array{return $this->t('council_seats')->where('council_id',$c->id)->orderBy('user_id')->pluck('stake','user_id')->map(fn($n)=>(int)$n)->all();}
 private function withStage(int $id,callable $fn){return DB::transaction(function()use($id,$fn){$initial=ProjectStage::findOrFail($id);$p=GameProject::whereKey($initial->game_project_id)->lockForUpdate()->firstOrFail();$s=ProjectStage::whereKey($id)->lockForUpdate()->firstOrFail();$c=$this->t('stage_councils')->where('project_stage_id',$id)->lockForUpdate()->first();return $fn($p,$s,$c);},5);}
 private function admin(User $u){abort_unless($u->active&&$u->isAdmin()&&$this->market->demo(),403);}
 private function seat(User $u,$c):int{$this->market->requireAccess($u);$n=$this->seats($c)[$u->id]??0;abort_unless($n>0,403,'فقط عضو فعال شورا مجاز است.');return $n;}
 public function compact($c):bool{return ($c->flow_mode??'legacy')==='compact';}
 private array $rulesCache=[];
 private function councilRules($c):array{
  $id=(int)$c->project_stage_id;
  return $this->rulesCache[$id]??=ProjectStage::findOrFail($id)->rules;
 }
 public function customSteps($c):array{return $this->councilRules($c)['decision_steps']??[];}
 private function flexibleSteps($c):array{return !empty($this->councilRules($c)['flexible_flow'])?$this->customSteps($c):[];}
 private array $flowCache=[];
 private function flow($c):array{
  $steps=$this->flexibleSteps($c);
  if(!$steps)return [];
  $version=hash('sha256',$c->starts_at.'|'.$c->ends_at.'|'.($c->window_overrides??''));
  if(($this->flowCache[$c->id]['version']??null)===$version)return $this->flowCache[$c->id]['steps'];
  $override=$this->decode($c->window_overrides);
  $start=Carbon::parse($c->starts_at);
  $duration=$start->diffInSeconds(Carbon::parse($c->ends_at));
  $total=self::decisionMinutes($steps);
  $elapsed=$capital=0;
  foreach($steps as $i=>&$step){
   $elapsed+=self::decisionMinutes([$step]);
   $step['key']=$i===count($steps)-1?'final_vote':'step'.($i+1);
   $step['capital_round']=!empty($step['capital_open'])?++$capital:0;
   $step['end']=$override[$i]??$start->copy()->addSeconds((int)floor($duration*$elapsed/$total))->toIso8601String();
  }
  unset($step);
  $this->flowCache[$c->id]=compact('version','steps');
  return $steps;
 }
 public function flowStep($c,string $phase):?array{
  foreach($this->flow($c) as $step)if($step['key']===$phase)return $step;
  return null;
 }
 public function canVotePhase($c,string $phase):bool{
  if($this->flexibleSteps($c))return $phase==='runoff'||!empty($this->flowStep($c,$phase)['vote_open']);
  return in_array($phase,$this->customSteps($c)?['final_vote','runoff']:['discussion1','capital1','discussion2','capital2','locked_discussion','final_vote','runoff'],true);
 }
 public function canChatPhase($c,string $phase):bool{
  return $this->flexibleSteps($c)?!empty($this->flowStep($c,$phase)['chat_open']):in_array($phase,['discussion1','discussion2','locked_discussion'],true);
 }
 public function chatIsOpen(ProjectStage $s):bool{
  $c=$this->council($s->id);
  return $c&&$this->canChatPhase($c,$this->phase($c));
 }
 public function ballotRound($c,string $phase):int{
  if(in_array($phase,['runoff','runoff_due','tie_break'],true))return 2;
  return $this->flexibleSteps($c)&&preg_match('/^step(\\d+)$/D',$phase,$match)?(int)$match[1]+2:1;
 }
 public function capitalRound($c,string $phase):int{
  if($this->flexibleSteps($c))return $this->flowStep($c,$phase)['capital_round']??0;
  if($phase==='capital2')return 2;
  return $phase==='capital1'||($this->compact($c)&&!$this->customSteps($c)&&$phase==='discussion1')?1:0;
 }
 public static function isSettlement(string $phase):bool{return preg_match('/^settle[1-9]\\d*$/D',$phase)===1;}
 private function publicPhase($c,string $phase):bool{
  if($this->flexibleSteps($c))return $this->canVotePhase($c,$phase)&&($this->flowStep($c,$phase)['visibility']??'secret')==='public';
  $steps=$this->customSteps($c);
  if($steps)return in_array($phase,['final_vote','runoff'],true)&&($steps[count($steps)-1]['visibility']??'secret')==='public';
  return in_array($phase,['discussion1','capital1','discussion2','capital2','locked_discussion'],true);
 }
 private function publicSupportRound($c,string $phase):?int{
  if($this->canVotePhase($c,$phase)){
   return $this->publicPhase($c,$phase)?$this->ballotRound($c,$phase):null;
  }
  if($c->status!=='running'||$phase==='final_due')return null;
  if($flow=$this->flow($c)){
   $lastPublic=0;
   foreach($flow as $step){
    if($step['key']===$phase)return $lastPublic;
    if($this->publicPhase($c,$step['key']))$lastPublic=$this->ballotRound($c,$step['key']);
    if($step['capital_round']&&$phase==='settle'.$step['capital_round'])return $lastPublic;
   }
   return null;
  }
  return $this->customSteps($c)?0:1;
 }

 private function publicSnapshotStillCurrent(int $stageId,string $phase,?int $round):bool{
  $current=$this->council($stageId);
  return $current&&$this->phase($current)===$phase&&$this->publicSupportRound($current,$phase)===$round;
 }

 public function phaseDeadline($c,string $phase):?Carbon{
  if($step=$this->flowStep($c,$phase))return Carbon::parse($step['end']);
  $i=self::TIMED_PHASES[$phase]??null;
  return $phase==='runoff'?Carbon::parse($c->runoff_ends_at):($i!==null?$this->dates($c)[$i]:null);
 }
 public static function decisionMinutes(array $steps):int{
  return array_sum(array_map(fn($step)=>(int)($step['minutes']??$step['hours']*60),$steps));
 }
 private const TIMED_PHASES=['discussion1'=>0,'capital1'=>1,'discussion2'=>2,'capital2'=>3,'locked_discussion'=>4,'final_vote'=>5];
 private function dates($c):array{
  if(!empty($c->window_overrides))return array_map(fn($date)=>Carbon::parse($date),$this->decode($c->window_overrides));
  $start=Carbon::parse($c->starts_at);$seconds=(int)$start->diffInSeconds(Carbon::parse($c->ends_at));$steps=$this->customSteps($c);
  if($steps){$minutes=self::decisionMinutes($steps);$elapsed=0;$ends=[];foreach($steps as $step){$elapsed+=self::decisionMinutes([$step]);$ends[$step['kind']]=$start->copy()->addSeconds((int)floor($seconds*$elapsed/$minutes));}$a=$ends['discussion']??$start;$b=$ends['capital']??$a;return [$a,$b,$b,$b,$b,Carbon::parse($c->ends_at)];}
  return array_map(fn($h)=>$start->copy()->addSeconds((int)floor($seconds*$h/96)),$this->compact($c)?[48,48,48,48,48,96]:[24,36,48,60,84,96]);}
 public function phase($c):string{
  if($c->status==='runoff')return now()->lt(Carbon::parse($c->runoff_ends_at))?'runoff':'runoff_due';
  if($c->status!=='running')return $c->status;
  if($flow=$this->flow($c)){
   foreach($flow as $step){
    if(now()->lt(Carbon::parse($step['end'])))return $step['key'];
    if($step['capital_round']>(int)$c->settled_rounds)return 'settle'.$step['capital_round'];
   }
   return 'final_due';
  }
  [$a,$b,$d,$e,$f,$g]=$this->dates($c);
  if($steps=$this->customSteps($c)){if(now()->lt($a))return 'discussion1';$capital=in_array('capital',array_column($steps,'kind'),true);if($capital&&now()->lt($b))return 'capital1';if($capital&&$c->settled_rounds<1)return 'settle1';return now()->lt($g)?'final_vote':'final_due';}
  if($this->compact($c)){if(now()->lt($a))return 'discussion1';if($c->settled_rounds<1)return 'settle1';if(now()->lt($g))return 'final_vote';return 'final_due';}
  if(now()->lt($a))return 'discussion1';if(now()->lt($b))return 'capital1';if($c->settled_rounds<1)return 'settle1';if(now()->lt($d))return 'discussion2';if(now()->lt($e))return 'capital2';if($c->settled_rounds<2)return 'settle2';if(now()->lt($f))return 'locked_discussion';if(now()->lt($g))return 'final_vote';return 'final_due';
 }
 public function advance(User $admin,int $id,string $expectedPhase):void{
  $this->admin($admin);
  $this->withStage($id,function($project,$stage,$c)use($admin,$expectedPhase){
   if(!$c||$project->paused||$this->phase($c)!==$expectedPhase)$this->fail('وضعیت شورا تغییر کرده است. صفحه را به‌روز کنید.');
   $flow=$this->flow($c);
   if($c->status!=='running'&&$expectedPhase!=='runoff')$this->fail('شورا در نوبت زمان‌دار نیست.');
   $position=$flow?array_search($expectedPhase,array_column($flow,'key'),true):self::TIMED_PHASES[$expectedPhase]??null;
   if($position===false)$position=null;
   if($position===null&&$expectedPhase!=='runoff')$this->fail('این نوبت مهلت قابل پایان ندارد.');
   $now=now()->startOfSecond();
   if($expectedPhase==='runoff'){
    $end=$now;
    $this->update($c,['runoff_ends_at'=>$end]);
   }else{
    $windows=$flow?array_map(fn($step)=>Carbon::parse($step['end']),$flow):$this->dates($c);
    $oldEnd=$windows[$position];
    foreach($windows as $index=>$deadline){
     if($index>=$position)$windows[$index]=$now->copy()->addSeconds((int)$oldEnd->diffInSeconds($deadline));
    }
    $end=end($windows);
    $this->update($c,['ends_at'=>$end,'window_overrides'=>json_encode(array_map(fn($date)=>$date->toIso8601String(),$windows),JSON_THROW_ON_ERROR)]);
   }
   $stage->update(['council_close_at'=>$end]);
   $this->audit($admin,'phase_ended_early',$stage,['phase'=>$expectedPhase]);
   if(in_array($expectedPhase,['final_vote','runoff'],true)){
    $this->resolveExpiredBallot($admin,$project,$stage,$c,$expectedPhase==='runoff'?2:1,false);
   }
  });
 }

 private function votingAttendance($c,ProjectStage $stage,int $round):array{
  $seats=$this->seats($c);
  $eligible=User::whereIn('id',array_keys($seats))->get()
   ->filter(fn($user)=>$this->market->access($user))->pluck('id');
  $questions=QuestionCouncil::questions($stage)->get();
  $ballots=[];
  if($questions->isEmpty()){
   $ballots[]=['title'=>$stage->title,'voters'=>$this->t('council_ballots')->where(['council_id'=>$c->id,'round'=>$round])->whereIn('user_id',$eligible)->count()];
  }else{
   foreach($questions as $question){
    if($round===2&&!QuestionCouncil::allowed($c,$stage,$question->id,$round))continue;
    $ballots[]=['title'=>$question->title,'voters'=>$this->t('question_ballots')->where([
     'council_id'=>$c->id,'stage_question_id'=>$question->id,'round'=>$round,
    ])->whereIn('user_id',$eligible)->count()];
   }
  }
  return ['eligible'=>$eligible->count(),'seats'=>count($seats),'required'=>7,'ballots'=>$ballots];
 }

 private function recoverBlockedBallot($c,ProjectStage $stage):array{
  $previous=$this->decode($c->result);
  $round=(int)($previous['round']??1);
  if($round===2&&QuestionCouncil::has($stage)){
   $previous=['round'=>1,'questions'=>QuestionCouncil::results($c,$stage,1,$this->seats($c))];
   $c=clone $c;
   $c->result=json_encode($previous,JSON_THROW_ON_ERROR);
  }
  return [$round,$c];
 }

 public function reopenVote(User $admin,int $id,int $minutes):void{
  $this->admin($admin);
  $this->withStage($id,function($project,$stage,$c)use($admin,$minutes){
   if(!$c||$c->status!=='blocked'||$stage->status!=='blocked'||$project->paused){
    $this->fail('فقط رأی‌گیری متوقف‌شده قابل بازگشایی است.');
   }
   [$round,$restored]=$this->recoverBlockedBallot($c,$stage);
   $attendance=$this->votingAttendance($restored,$stage,$round);
   if($attendance['eligible']<TeamPilot::quorum($project)||$attendance['eligible']!==$attendance['seats']){
    $this->fail('ابتدا دسترسی و شرایط اعضای ثبت‌شدهٔ شورا را بررسی کنید.');
   }
   $end=now()->addMinutes($minutes);
   if($round===2){
    $this->update($c,['status'=>'runoff','runoff_ends_at'=>$end,'result'=>QuestionCouncil::has($stage)?$restored->result:null]);
   }else{
    $flow=$this->flow($c);
    $windows=$flow?array_map(fn($step)=>Carbon::parse($step['end']),$flow):$this->dates($c);
    $windows[array_key_last($windows)]=$end;
    $this->update($c,['status'=>'running','ends_at'=>$end,'result'=>null,
     'window_overrides'=>json_encode(array_map(fn($date)=>$date->toIso8601String(),$windows),JSON_THROW_ON_ERROR)]);
   }
   $stage->update(['status'=>'voting','council_close_at'=>$end]);
   $this->audit($admin,'vote_reopened',$stage,['round'=>$round,'minutes'=>$minutes,'attendance'=>$attendance]);
  });
 }

 private function consensusAllowed($c,string $phase):bool{
  return $c->status==='running'
   &&($this->phaseDeadline($c,$phase)||$phase==='final_due')
   &&!$this->t('council_capital_requests')->where('council_id',$c->id)->whereNull('settled_at')->exists()
   &&!$this->t('council_ballots')->where('council_id',$c->id)->whereIn('round',[1,2])->exists()
   &&!$this->t('question_ballots')->where('council_id',$c->id)->whereIn('round',[1,2])->exists();
 }

 public function consensus(User $admin,int $id,string $expectedPhase,string $reason,array $choices,?int $option):void{
  $this->admin($admin);
  if(trim($reason)==='')$this->fail('دلیل ثبت توافق را بنویسید.');
  $this->withStage($id,function($project,$stage,$c)use($admin,$expectedPhase,$reason,$choices,$option){
   if(!$c||$project->paused||$this->phase($c)!==$expectedPhase||!$this->consensusAllowed($c,$expectedPhase)){
    $this->fail('ثبت توافق فقط پیش از ثبت رأی و پس از رسیدگی به درخواست‌های مشارکت مجاز است.');
   }
   $seats=$this->seats($c);
   $eligible=User::whereIn('id',array_keys($seats))->get()->filter(fn($user)=>$this->market->access($user));
   if($eligible->count()<TeamPilot::quorum($project)||$eligible->count()!==count($seats))$this->fail('شرایط اعضای شورا برای ثبت نتیجه برقرار نیست.');
   $result=['method'=>'consensus','consensus_reason'=>$reason,'round'=>1];
   $questions=QuestionCouncil::questions($stage)->get();
   if($questions->isNotEmpty()){
    if(count($choices)!==$questions->count()||$option!==null)$this->fail('نتیجهٔ همهٔ سؤال‌ها را مشخص کنید.');
    QuestionCouncil::validateReady($stage);
    foreach($questions as $question){
     $ids=array_map('intval',$choices[$question->id]??[]);
     if(count($ids)!==(int)$question->winner_count||count(array_unique($ids))!==count($ids)||array_diff($ids,QuestionCouncil::optionIds($stage,$question->id))){
      $this->fail('تعداد برنده‌ها و گزینه‌های تأییدشدهٔ هر سؤال را بررسی کنید.');
     }
     $result['questions'][$question->id]=['question_id'=>$question->id,'title'=>$question->title,'round'=>1,'winner_ids'=>$ids,'winner_rounds'=>[],'scores'=>[],'voters'=>0];
    }
    $this->audit($admin,'consensus_recorded',$stage,['reason'=>$reason,'phase'=>$expectedPhase,'choices'=>$choices]);
    $this->completeQuestions($c,$stage,$admin,$result);
    return;
   }
   if($choices||!$option||!$stage->options()->where('approved',true)->whereKey($option)->exists())$this->fail('یک گزینهٔ تأییدشده انتخاب کنید.');
   $this->audit($admin,'consensus_recorded',$stage,['reason'=>$reason,'phase'=>$expectedPhase,'winner'=>$option]);
   $this->complete($c,$stage,$admin,$result,$option);
  });
 }

 public function start(User $u,int $id){$this->admin($u);return $this->withStage($id,function($p,$s,$c)use($u){
  if($c)return $c->id;if($p->paused||$s->status!=='awaiting_vote'||!$s->rules['decision'])$this->fail('مرحله برای آغاز شورا آماده نیست.');
  $ids=$s->memberships()->where('status','active')->lockForUpdate()->get(['user_id'])->pluck('user_id');$stakes=$p->investments()->where('status','committed')->lockForUpdate()->get()->groupBy('user_id')->map(fn($r)=>(int)$r->sum('amount'));
  $eligible=User::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->filter(fn($x)=>$this->market->access($x));$weights=$stakes->only($eligible->pluck('id')->all())->filter(fn($n)=>$n>0);
  if($weights->isEmpty())$this->fail('هیچ عضو واجد شرایطی برای آغاز شورا وجود ندارد.');
  QuestionCouncil::validateReady($s);
  QuestionCouncil::validateProjectBudget($p);
  $steps=$s->rules['decision_steps']??[];
  $minutes=$steps?self::decisionMinutes($steps):(int)$s->rules['council_hours']*60;
  $start=now();$end=$p->code===DemoLabService::GAME&&DemoLabService::enabled(true)?$start->copy()->addMinutes(8):$start->copy()->addMinutes($minutes);$cid=$this->t('stage_councils')->insertGetId(['project_stage_id'=>$s->id,'starts_at'=>$start,'ends_at'=>$end,'status'=>'running','flow_mode'=>($s->rules['flow_mode']??'legacy')==='compact'?'compact':'legacy','created_at'=>$start,'updated_at'=>$start]);
  foreach($weights as $uid=>$n)$this->t('council_seats')->insert(['council_id'=>$cid,'user_id'=>$uid,'stake'=>$n]);$s->update(['status'=>'voting','council_close_at'=>$end]);$this->audit($u,'started',$s);return $cid;
 });}
 public function vote(User $u,int $id,int $option,?string $expectedPhase=null){abort_unless($this->market->demo(),403);return $this->withStage($id,function($p,$s,$c)use($u,$option,$expectedPhase){
  if(!$c||$p->paused)$this->fail('شورا فعال نیست.');$this->seat($u,$c);$phase=$this->phase($c);if($expectedPhase!==null&&$expectedPhase!==$phase)$this->fail('نوبت شورا تغییر کرده است. صفحه را به‌روز کنید.');if(!$this->canVotePhase($c,$phase))$this->fail('بازه رأی بسته است.');
  if(QuestionCouncil::has($s))$this->fail('برای این سطح، رأی را در سؤال مربوط ثبت کنید.');
  if(!$s->options()->whereKey($option)->where('approved',true)->exists()||($phase==='runoff'&&!in_array($option,$this->decode($c->runoff_options),true)))$this->fail('گزینه معتبر نیست.');
  $this->t('council_ballots')->updateOrInsert(['council_id'=>$c->id,'user_id'=>$u->id,'round'=>$this->ballotRound($c,$phase)],['stage_option_id'=>$option,'updated_at'=>now(),'created_at'=>now()]);return true;
 });}
 public function voteQuestion(User $u,int $id,int $qid,array $ids,?string $expectedPhase=null){abort_unless($this->market->demo(),403);return $this->withStage($id,function($p,$s,$c)use($u,$qid,$ids,$expectedPhase){
  if(!$c||$p->paused)$this->fail('شورا فعال نیست.');$this->seat($u,$c);$phase=$this->phase($c);if($expectedPhase!==null&&$expectedPhase!==$phase)$this->fail('نوبت شورا تغییر کرده است. صفحه را به‌روز کنید.');
  if(!$this->canVotePhase($c,$phase))$this->fail('بازه رأی بسته است.');
  QuestionCouncil::cast($c,$s,$u,$qid,$ids,$this->ballotRound($c,$phase));return true;
 });}
 private function capitalLimits(GameProject $p,$c,User $user,int $round,array $stakes,bool $lock=false):array{
  $uid=$user->id;
  $query=$p->investments()->where('status','committed');
  $requests=$this->t('council_capital_requests')->where('council_id',$c->id)->where('round',$round);
  if($lock){$query->lockForUpdate();$requests->lockForUpdate();}
  $investments=$query->get(['user_id','amount']);
  $rows=$requests->get(['user_id','amount','accepted','settled_at']);
  $mine=$rows->where('user_id',$uid);
  $added=(int)$mine->sum('accepted');
  $pending=(int)$mine->whereNull('settled_at')->sum('amount');
  $total=(int)$investments->sum('amount');
  $own=(int)$investments->where('user_id',$uid)->sum('amount');
  $stake=$stakes[$uid]??0;
  $roundLimit=max(0,intdiv($stake-$added,2)-$added-$pending);
  $accepted=(int)$rows->sum('accepted');
  $percent=(int)$p->max_percent;
  $shareLimit=min(
   intdiv((array_sum($stakes)-$accepted)*$percent,100)-$stake-$pending,
   intdiv(($total-$accepted)*$percent,100)-$own-$pending,
   intdiv($p->capacity*$percent,100)-$own-$pending,
  );
  $capacity=$p->capacity-$total-(int)$rows->whereNull('settled_at')->sum('amount');
  $balance=$this->market->balances($user,$lock);
  $credit=$balance['gift_balance']<0||$balance['cash_balance']<0?0:max(0,$balance['available_balance']);
  return [
   'round'=>$roundLimit,
   'own_share'=>$total>0?round(100*$own/$total,4):0,
   'available'=>max(0,min($roundLimit,$shareLimit,$capacity,$credit)),
   'block_reason'=>$capacity<=0?'capacity':($shareLimit<=0?'share':($roundLimit<=0?'round':($credit<=0?'wallet':null))),
   'gift_balance'=>$balance['gift_balance'],
  ];
 }

 public function request(User $user,int $id,int $amount,string $key,?string $expectedPhase=null){
  abort_unless($this->market->demo(),403);
  return $this->withStage($id,function($p,$s,$c)use($user,$amount,$key,$expectedPhase){
   if(!$c||$p->paused)$this->fail('شورا فعال نیست.');
   $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
   $this->seat($u,$c);
   $old=$this->t('council_capital_requests')->where('council_id',$c->id)->where('user_id',$u->id)->where('request_key',$key)->first();
   if($old){if((int)$old->amount!==$amount)$this->fail('شناسه درخواست تکراری است.');return $old;}
   $phase=$this->phase($c);
   if($expectedPhase!==null&&$expectedPhase!==$phase)$this->fail('نوبت شورا تغییر کرده است. صفحه را به‌روز کنید.');
   $round=$this->capitalRound($c,$phase);
   if(!$round)$this->fail('پنجره افزایش مشارکت بسته است.');
   $limits=$this->capitalLimits($p,$c,$u,$round,$this->seats($c),true);
   if($amount<1||$amount>$limits['round'])$this->fail('مجموع افزایش‌های این نوبت نمی‌تواند از نصف مشارکت در آغاز نوبت بیشتر شود.');
   $accepted=min($amount,$limits['available']);
   if(!$accepted)$this->fail(match($limits['block_reason']){
    'wallet'=>'اعتبار قابل استفادهٔ کیف پول شما کافی نیست.',
    'capacity'=>'ظرفیت مشارکت بازی پر شده است.',
    'share'=>'سهم شما به سقف مجاز رسیده است.',
    default=>'سقف افزایش مشارکت این نوبت تکمیل شده است.',
   });
   $gift=min($accepted,$limits['gift_balance']);
   $requestId=$this->t('council_capital_requests')->insertGetId([
    'council_id'=>$c->id,'user_id'=>$u->id,'round'=>$round,'request_key'=>$key,'amount'=>$amount,
    'gift_held'=>0,'cash_held'=>0,'accepted'=>$accepted,'settled_at'=>now(),'created_at'=>now(),'updated_at'=>now(),
   ]);
   $this->commitCapital($p,$s,$c,$u->id,$round,$requestId,$accepted,$gift);
   $this->audit($u,'capital_committed',$s,['round'=>$round,'request_id'=>$requestId,'accepted'=>$accepted]);
   return $this->t('council_capital_requests')->where('id',$requestId)->first();
  });
 }

 private function commitCapital(GameProject $p,ProjectStage $s,$c,int $uid,int $round,int $requestId,int $amount,int $gift):void{
  $cash=$amount-$gift;
  $investment=GameInvestment::create([
   'user_id'=>$uid,'game_project_id'=>$p->id,'project_stage_id'=>$s->id,'purpose'=>'stage_increase',
   'request_key'=>(string)Str::uuid(),'amount'=>$amount,'gift_used'=>$gift,'cash_used'=>$cash,'status'=>'committed',
   'terms_snapshot'=>$this->market->terms($p)+['demo'=>true,'council_id'=>$c->id,'round'=>$round,'request_id'=>$requestId],
  ]);
  foreach(['gift'=>$gift,'cash'=>$cash]as $kind=>$value){
   if($value)$this->ledger($uid,'investment_'.$kind,-$value,'investment_'.$kind.':'.$investment->id,$s,$investment->id);
  }
  $this->t('council_seats')->where('council_id',$c->id)->where('user_id',$uid)->increment('stake',$amount);
 }

 private function ledger(int $uid,string $kind,int $amount,string $ref,ProjectStage $s,?int $iid=null){WalletEntry::create(['user_id'=>$uid,'investment_id'=>$iid,'kind'=>$kind,'amount'=>$amount,'reference'=>$ref,'metadata'=>['demo'=>true,'stage_id'=>$s->id,'game_project_id'=>$s->game_project_id,'title'=>$s->title]]);}
 public function settle(User $u,int $id,bool $automatic=false){$this->admin($u);return $this->withStage($id,function($p,$s,$c)use($u,$automatic){
  if(!$c||$p->paused||!self::isSettlement($this->phase($c)))$this->fail('هیچ پنجره پایان‌یافته‌ای برای تسویه وجود ندارد.');
  $this->settleRound($u,$p,$s,$c,$automatic);
  return true;
 });}

 private function syncExpiredCapital(ProjectStage $stage,$c){
  if(!$c||!$this->market->demo()||!self::isSettlement($this->phase($c)))return $c;
  return $this->withStage($stage->id,function($project,$stage,$c){
   while($c&&$stage->status==='voting'&&!$project->paused&&self::isSettlement($this->phase($c))){
    $this->settleRound(null,$project,$stage,$c,true);
    $c=$this->council($stage->id);
   }
   return $c;
  });
 }

 private function settleRound(?User $u,GameProject $p,ProjectStage $s,$c,bool $automatic):void{
  $round=(int)$c->settled_rounds+1;
  $req=$this->t('council_capital_requests')->where('council_id',$c->id)->where('round',$round)->whereNull('settled_at')->orderBy('user_id')->orderBy('id')->lockForUpdate()->get();
  $users=User::whereIn('id',$req->pluck('user_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');$stakes=$this->seats($c);$all=$p->investments()->where('status','committed')->lockForUpdate()->get();$total=(int)$all->sum('amount');$activeTotal=array_sum($stakes);$own=$all->groupBy('user_id')->map(fn($r)=>(int)$r->sum('amount'));$limits=[];
  // Conservative caps based on pre-round totals; any accepted set remains within both actual and target caps.
  foreach($req->groupBy('user_id') as $uid=>$rows){$n=(int)($stakes[$uid]??0);$limit=min((int)$rows->sum('amount'),intdiv($n,2),intdiv($activeTotal*$p->max_percent,100)-$n,intdiv($total*$p->max_percent,100)-(int)$own->get($uid,0),intdiv($p->capacity*$p->max_percent,100)-(int)$own->get($uid,0));$limits[$uid]=$users->has($uid)&&$this->market->access($users[$uid])?max(0,$limit):0;}
  $allocation=CouncilMath::allocate($limits,$p->capacity-$total);$remaining=$allocation;
  foreach($req as $r){$n=min((int)$r->amount,$remaining[$r->user_id]??0);$remaining[$r->user_id]-=$n;foreach(['gift'=>(int)$r->gift_held,'cash'=>(int)$r->cash_held]as $kind=>$held)if($held)$this->ledger($r->user_id,'council_release_'.$kind,$held,'council-release-'.$kind.':'.$r->id,$s);
   if($n)$this->commitCapital($p,$s,$c,(int)$r->user_id,$round,(int)$r->id,$n,min($n,(int)$r->gift_held));
   $this->t('council_capital_requests')->where('id',$r->id)->update(['accepted'=>$n,'settled_at'=>now(),'updated_at'=>now()]);
  }
  $changes=['settled_rounds'=>$round];
  if($flow=$this->flow($c)){
   $windows=array_map(fn($step)=>Carbon::parse($step['end']),$flow);
   $index=array_search($round,array_column($flow,'capital_round'),true);
   $delay=max(0,(int)$windows[$index]->diffInSeconds(now(),false));
   foreach($windows as $i=>$deadline)if($i>$index)$deadline->addSeconds($delay);
   $changes+=['window_overrides'=>json_encode(array_map(fn($date)=>$date->toIso8601String(),$windows),JSON_THROW_ON_ERROR),'ends_at'=>end($windows)];
   $s->update(['council_close_at'=>$changes['ends_at']]);
  }
  $this->update($c,$changes);$this->audit($u,'round_settled',$s,['round'=>$round,'accepted'=>array_sum($allocation),'automatic'=>$automatic]);
 }
 private function tally($c,ProjectStage $s,int $round):array{$stakes=$this->seats($c);$votes=$this->t('council_ballots')->where('council_id',$c->id)->where('round',$round)->pluck('stage_option_id','user_id')->map(fn($v)=>(int)$v)->all();$options=$round===2?$this->decode($c->runoff_options):$s->options()->where('approved',true)->pluck('id')->map(fn($v)=>(int)$v)->all();return ['scores'=>CouncilMath::scores($stakes,$votes,$options),'voters'=>count(array_intersect_key($votes,$stakes))];}
 private function complete($c,ProjectStage $s,User $u,array $result,int $winner,bool $tie=false){$result['winner']=$winner;$result['hivad_tie_break']=$tie;$result['locked_at']=now()->toIso8601String();$this->update($c,['status'=>'completed','result'=>json_encode($result,JSON_THROW_ON_ERROR)]);$s->update(['status'=>'awaiting_delivery','result'=>$result]);$this->audit($u,'result_locked',$s,['winner'=>$winner,'tie_break'=>$tie,'automatic'=>$result['automatic']??false,'fallback_reason'=>$result['fallback_reason']??null]);if(($s->position===3||$this->compact($c))&&$s->rules['decision'])app(StageService::class)->deliver($u,$s->id,'نتیجه قطعی تصمیم اعضا ثبت شد؛ این گزارش تکمیل تولید نیست.');}
 public function finalize(User $u,int $id,bool $automatic=false){$this->admin($u);return $this->withStage($id,function($p,$s,$c)use($u,$automatic){
  if(!$c||$p->paused||!in_array($phase=$this->phase($c),['final_due','runoff_due'],true))$this->fail('زمان تثبیت نتیجه نرسیده است.');
  return $this->resolveExpiredBallot($u,$p,$s,$c,$phase==='runoff_due'?2:1,$automatic);
 });}
 public function resumeBlockedVote(User $admin,int $id):bool{
  $this->admin($admin);
  return $this->withStage($id,function($p,$s,$c)use($admin){
   if(!$c||$p->paused||$c->status!=='blocked'||$s->status!=='blocked')return false;
   [$round,$restored]=$this->recoverBlockedBallot($c,$s);
   $attendance=$this->votingAttendance($restored,$s,$round);
   if($attendance['eligible']!==$attendance['seats']||$attendance['eligible']<TeamPilot::quorum($p)
      ||!collect($attendance['ballots'])->contains(fn($row)=>$row['voters']<TeamPilot::quorum($p)))return false;
   return $this->resolveExpiredBallot($admin,$p,$s,$restored,$round,true);
  });
 }
 private function resolveExpiredBallot(User $u,GameProject $p,ProjectStage $s,$c,int $round,bool $automatic):bool{
  $seats=$this->seats($c);
  $qualified=User::whereIn('id',array_keys($seats))->get()->filter(fn($x)=>$this->market->access($x));
  if(QuestionCouncil::has($s))return $this->finalizeQuestions($u,$p,$s,$c,$round,$seats,$qualified->count()===count($seats),$automatic);
  $result=$this->tally($c,$s,$round);$result['round']=$round;$result['automatic']=$automatic;if($qualified->count()!==count($seats)||!$result['scores']){$result['reason']='quorum_or_eligibility';$this->update($c,['status'=>'blocked','result'=>json_encode($result)]);$s->update(['status'=>'blocked']);$this->audit($u,'blocked',$s);return true;}
  $scores=$result['scores'];$keys=array_keys($scores);$first=$scores[$keys[0]]['score'];$second=$scores[$keys[1]]['score']??0;$gap=$first-$second;
  if($result['voters']<TeamPilot::quorum($p)){
   [$selected,$reason]=QuestionCouncil::lowTurnoutWinners($scores,1,[]);
   $result['fallback_reason']=$reason;
   $this->complete($c,$s,$u,$result,(int)$selected[0]);return true;
  }
  if($round===1&&$gap<2){$near=array_values(array_filter($keys,fn($k)=>$first-$scores[$k]['score']<2));$end=$p->code===DemoLabService::GAME&&DemoLabService::enabled(true)?now()->addMinutes(2):now()->addHours(12);$this->update($c,['status'=>'runoff','runoff_options'=>json_encode($near),'runoff_ends_at'=>$end,'result'=>json_encode($result)]);$s->update(['status'=>'voting','council_close_at'=>$end]);$this->audit($u,'runoff',$s);return true;}
  if($round===2&&abs($gap)<1e-9){$result['tie_options']=array_values(array_filter($keys,fn($k)=>abs($first-$scores[$k]['score'])<1e-9));$this->update($c,['status'=>'tie_break','result'=>json_encode($result)]);return true;}
  $this->complete($c,$s,$u,$result,(int)$keys[0]);return true;
 }
 private function completeQuestions($c,ProjectStage $s,User $u,array $result):bool{
  $result['locked_at']=now()->toIso8601String();$this->update($c,['status'=>'completed','result'=>json_encode($result,JSON_THROW_ON_ERROR)]);
  $s->update(['status'=>'awaiting_delivery','result'=>$result]);$this->audit($u,'question_results_locked',$s,['automatic'=>$result['automatic']??false,'fallbacks'=>array_filter(array_column($result['questions'],'fallback_reason','question_id'))]);
  if(($s->position===3||$this->compact($c))&&$s->rules['decision'])app(StageService::class)->deliver($u,$s->id,'نتایج قطعی سؤال‌های اعضا ثبت شد؛ این گزارش تکمیل تولید نیست.');
  return true;
 }
 private function finalizeQuestions(User $u,GameProject $p,ProjectStage $s,$c,int $round,array $stakes,bool $qualified,bool $automatic):bool{
  $rows=QuestionCouncil::results($c,$s,$round,$stakes);$result=['questions'=>$rows,'round'=>$round,'automatic'=>$automatic];
  if(!$qualified||collect($rows)->contains(fn($q)=>!empty($q['blocked']))){$result['reason']='quorum_or_eligibility';$this->update($c,['status'=>'blocked','result'=>json_encode($result,JSON_THROW_ON_ERROR)]);$s->update(['status'=>'blocked']);$this->audit($u,'blocked',$s);return true;}
  if($round===1&&collect($rows)->contains(fn($q)=>!empty($q['runoff_ids']))){
   $end=$p->code===DemoLabService::GAME&&DemoLabService::enabled(true)?now()->addMinutes(2):now()->addHours(12);
   $this->update($c,['status'=>'runoff','runoff_options'=>json_encode([]),'runoff_ends_at'=>$end,'result'=>json_encode($result,JSON_THROW_ON_ERROR)]);$s->update(['status'=>'voting','council_close_at'=>$end]);$this->audit($u,'question_runoff',$s);return true;
  }
  if(collect($rows)->contains(fn($q)=>!empty($q['tie_ids']))){$this->update($c,['status'=>'tie_break','result'=>json_encode($result,JSON_THROW_ON_ERROR)]);$s->update(['status'=>'voting']);return true;}
  return $this->completeQuestions($c,$s,$u,$result);
 }
 public function tieQuestion(User $u,int $id,int $qid,array $ids,string $reason){$this->admin($u);return $this->withStage($id,function($p,$s,$c)use($u,$qid,$ids,$reason){
  if(!$c||$p->paused||$c->status!=='tie_break')$this->fail('حق رفع تساوی فعال نیست.');$result=$this->decode($c->result);$row=$result['questions'][$qid]??null;$ids=array_map('intval',$ids);
  if(!$row||empty($row['tie_ids'])||count($ids)!==$row['needed']||count($ids)!==count(array_unique($ids))||array_diff($ids,$row['tie_ids']))$this->fail('فقط تعداد لازم از گزینه‌های مساوی را انتخاب کنید.');
  foreach($ids as $oid){$row['winner_ids'][]=$oid;$row['winner_rounds'][$oid]=2;}$row['tie_reason']=$reason;$row['hivad_reserved_points']=5;unset($row['tie_ids'],$row['needed']);$result['questions'][$qid]=$row;$this->audit($u,'question_tie',$s,['question_id'=>$qid,'option_ids'=>$ids,'reason'=>$reason]);
  if(collect($result['questions'])->contains(fn($q)=>!empty($q['tie_ids']))){$this->update($c,['result'=>json_encode($result,JSON_THROW_ON_ERROR)]);return true;}
  return $this->completeQuestions($c,$s,$u,$result);
 });}
 public function tie(User $u,int $id,int $option,string $reason){$this->admin($u);return $this->withStage($id,function($p,$s,$c)use($u,$option,$reason){if(!$c||$p->paused||$c->status!=='tie_break')$this->fail('حق رفع تساوی فعال نیست.');$result=$this->decode($c->result);if(!in_array($option,$result['tie_options']??[],true))$this->fail('تنها گزینه‌های مساوی مجازند.');$result['tie_reason']=$reason;$result['hivad_reserved_points']=5;$this->complete($c,$s,$u,$result,$option,true);return true;});}
 // Owner-facing mission summary: no other members' ballots or capital requests.
 public function memberMission(User $u,ProjectStage $s):?array{
  $c=$this->syncExpiredCapital($s,$this->council($s->id));if(!$c)return null;
  $phase=$this->phase($c);$round=$this->ballotRound($c,$phase);
  $blockedReason=null;
  if($c->status==='blocked'){
   $required=TeamPilot::quorum($s->project);
   $result=$this->decode($c->result);
   $missingVotes=isset($result['voters'])&&(int)$result['voters']<$required;
   $missingVotes=$missingVotes||collect($result['questions']??[])->contains(fn($question)=>!empty($question['blocked'])&&isset($question['voters'])&&(int)$question['voters']<$required);
   $blockedReason=$missingVotes?'missing_votes':'conditions';
  }
  $deadline=$this->phaseDeadline($c,$phase);
  $capitalRound=$this->capitalRound($c,$phase);
  $stakes=$this->seats($c);
  $hasSeat=($stakes[$u->id]??0)>0;
  $capital=$hasSeat&&$capitalRound&&!$s->project->paused
   ?$this->capitalLimits($s->project,$c,$u,$capitalRound,$stakes):null;
  return ['flow_mode'=>$this->compact($c)?'compact':'legacy','phase'=>$phase,'blocked_reason'=>$blockedReason,'flow'=>$this->flow($c),'current_step'=>$this->flowStep($c,$phase),'capital_round'=>$capitalRound,'capital_available'=>$capital['available']??0,'capital_block_reason'=>$capital['block_reason']??null,'can_chat'=>$this->canChatPhase($c,$phase),'decision_steps'=>$this->customSteps($c),'vote_public'=>$this->publicPhase($c,$phase),'can_vote_now'=>$this->canVotePhase($c,$phase),'deadline'=>$deadline?->toIso8601String(),'has_seat'=>$hasSeat,'voted'=>QuestionCouncil::has($s)?QuestionCouncil::answered($c,$s,$u->id,$round):$this->t('council_ballots')->where('council_id',$c->id)->where('user_id',$u->id)->where('round',$round)->exists()];
 }
 // Only public discussion phases expose named current selections in the private game room.
 public function rosterStats(ProjectStage $s,array $ids):array{
  $c=$this->council($s->id);$stakes=$c?$this->seats($c):[];$total=array_sum($stakes);$count=count($stakes);
  $active=$s->memberships()->where('status','active')->pluck('user_id')->flip();
  $out=[];
  foreach($ids as $uid){$stake=$stakes[$uid]??0;$eligible=$stake>0&&$active->has($uid);$out[$uid]=['status'=>$c?($eligible?'voter':'observer'):'waiting','influence'=>$c?($eligible&&$total>0&&$count>0?round(65*$stake/$total+30/$count,2):0):null,'wins'=>0];}
  // Only locked, completed decisions count; never read or expose a pending ballot.
  $completed=$this->t('stage_councils')->join('project_stages as s','s.id','=','stage_councils.project_stage_id')->where('s.game_project_id',$s->game_project_id)->where('s.position','<=',$s->position)->where('stage_councils.status','completed')->get(['stage_councils.id','stage_councils.result']);
  foreach($completed as $done){$result=$this->decode($done->result);if(!empty($result['questions'])&&!empty($result['locked_at'])){foreach($result['questions'] as $q){foreach($q['winner_ids'] as $oid){$r=$q['winner_rounds'][$oid]??$q['round'];$ballots=$this->t('question_ballots')->where(['council_id'=>$done->id,'stage_question_id'=>$q['question_id'],'round'=>$r])->whereIn('user_id',$ids)->pluck('option_ids','user_id');foreach($ballots as $uid=>$choices)if(in_array($oid,$this->decode($choices),true))$out[$uid]['wins']++;}}continue;}if(empty($result['winner'])||empty($result['locked_at']))continue;
   $winners=$this->t('council_ballots')->join('council_seats as seat',function($join){$join->on('seat.council_id','=','council_ballots.council_id')->on('seat.user_id','=','council_ballots.user_id');})->where('council_ballots.council_id',$done->id)->where('council_ballots.round',(int)($result['round']??1))->where('council_ballots.stage_option_id',(int)$result['winner'])->where('seat.stake','>',0)->whereIn('council_ballots.user_id',$ids)->distinct()->pluck('council_ballots.user_id');
   foreach($winners as $uid)$out[$uid]['wins']++;
  }
  return $out;
 }
 public function chatProfiles(ProjectStage $s,array $authors):array{
  $c=$this->council($s->id);$out=[];if(!$c){foreach($authors as $uid)$out[$uid]=['status'=>'waiting','option'=>null,'influence'=>null];return $out;}
  $stakes=$this->seats($c);$total=array_sum($stakes);$count=count($stakes);
  $phase=$this->phase($c);$round=$this->publicSupportRound($c,$phase);$public=$round!==null;
  if(QuestionCouncil::has($s)){$titles=[];if($public){foreach(QuestionCouncil::questions($s)->where('visibility','public')->get() as $q){$names=$s->options()->where('stage_question_id',$q->id)->pluck('title','id');foreach($authors as $uid){$ids=QuestionCouncil::ballot($c,$q->id,$uid,$round);foreach($ids as $oid)if(isset($names[$oid]))$titles[$uid][]=$q->title.': '.$names[$oid];}}}$public=$public&&$this->publicSnapshotStillCurrent($s->id,$phase,$round);foreach($authors as $uid){$stake=$stakes[$uid]??0;$out[$uid]=['status'=>!$stake?'not_eligible':(!$public?'private':(!empty($titles[$uid])?'selected':'waiting')),'option'=>$public&&!empty($titles[$uid])?implode('؛ ',$titles[$uid]):null,'influence'=>$stake>0&&$total>0&&$count>0?round(65*$stake/$total+30/$count,2):0];}return $out;}
  $choices=$public?$this->t('council_ballots')->where('council_id',$c->id)->where('round',$round)->whereIn('user_id',$authors)->pluck('stage_option_id','user_id'):collect();
  $titles=$public?$s->options()->where('approved',true)->pluck('title','id'):collect();
  // Recheck the deadline before exposing selections if a window ended during the reads.
  $public=$public&&$this->publicSnapshotStillCurrent($s->id,$phase,$round);
  foreach($authors as $uid){
   $stake=$stakes[$uid]??0;$weight=$stake>0&&$total>0&&$count>0?round(65*$stake/$total+30/$count,2):0;
   $title=$public?$titles->get($choices->get($uid)):null;
   $out[$uid]=['status'=>!$stake?'not_eligible':(!$public?($this->customSteps($c)&&!$this->canVotePhase($c,$phase)?'waiting':'private'):($title!==null?'selected':'unselected')),'option'=>$title,'influence'=>$weight];
  }
  return $out;
 }
 public function view(User $u,int $id,bool $syncExpiredCapital=false):array{
  $s=ProjectStage::findOrFail($id);$c=$this->council($id);$admin=$u->isAdmin();if(!$admin){$this->market->requireAccess($u);abort_unless(GameInvestment::where('game_project_id',$s->game_project_id)->where('user_id',$u->id)->where('status','committed')->exists(),403);}
  if($syncExpiredCapital&&$u->active)$c=$this->syncExpiredCapital($s,$c);
  if(!$c)return ['council'=>null,'stage_status'=>$s->status];$stakes=$this->seats($c);$phase=$this->phase($c);$round=$this->ballotRound($c,$phase);if($c->status==='completed')$round=(int)($this->decode($c->result)['round']??1);$own=$stakes[$u->id]??0;$ballot=$this->t('council_ballots')->where('council_id',$c->id)->where('user_id',$u->id)->where('round',$round)->value('stage_option_id');
  $req=$this->t('council_capital_requests')->where('council_id',$c->id)->where('user_id',$u->id)->orderBy('id')->get(['id','round','amount','accepted','settled_at']);$public=[];$peers=null;$voters=[];
  $multi=QuestionCouncil::has($s);
  $supportRound=$this->publicSupportRound($c,$phase);
  if(!$multi&&$supportRound!==null){
   $choices=$this->t('council_ballots')->where('council_id',$c->id)->where('round',$supportRound)
    ->whereIn('user_id',array_keys($stakes))->pluck('stage_option_id','user_id');
   foreach($this->tally($c,$s,$supportRound)['scores']as $oid=>$row)$public[$oid]=$row['score'];
   $voters=QuestionCouncil::namedVoters($choices->map(fn($option)=>[(int)$option])->all());
   if(!$admin&&$own&&$ballot&&$round===$supportRound)$peers=max(0,count($voters[$ballot]??[])-1);
  }
  $questions=$multi?QuestionCouncil::view($c,$s,$u,$phase,$supportRound,$stakes,$round):[];
  // Never include a preceding window's public snapshot across a phase boundary.
  if($supportRound!==null&&!$this->publicSnapshotStillCurrent($id,$phase,$supportRound)){
   $supportRound=null;$public=[];$peers=null;$voters=[];
   foreach($questions as &$q){$q['public_support']=[];$q['public_voters']=[];$q['rank_order']=[];$q['vote_public']=false;}
   unset($q);
  }
  $recovery=null;
  if($admin&&$c->status==='blocked'&&$s->status==='blocked'){
   [$blockedRound,$restored]=$this->recoverBlockedBallot($c,$s);
   $recovery=$this->votingAttendance($restored,$s,$blockedRound);
   $recovery['can_reopen']=!$s->project->paused&&$this->market->demo()&&$recovery['eligible']>=TeamPilot::quorum($s->project)&&$recovery['eligible']===$recovery['seats'];
  }
  if(!$admin&&$c->status==='blocked'){
   foreach($questions as &$question){
    if($question['result'])$question['result']=array_intersect_key($question['result'],['blocked'=>true]);
   }
   unset($question);
  }
  $capitalRound=$this->capitalRound($c,$phase);
  $capital=$own&&$capitalRound&&!$s->project->paused
   ?$this->capitalLimits($s->project,$c,$u,$capitalRound,$stakes):null;
  return ['council'=>['questions'=>$questions,'recovery'=>$recovery,
    'own_influence_rank'=>$own>0?1+count(array_filter($stakes,fn($stake)=>$stake>$own)):null,
    'can_advance'=>$admin&&!$s->project->paused&&$this->market->demo()&&$this->phaseDeadline($c,$phase)!==null,
    'can_record_consensus'=>$admin&&!$s->project->paused&&$this->market->demo()&&$this->consensusAllowed($c,$phase),
    'flow_mode'=>$this->compact($c)?'compact':'legacy','phase'=>$phase,'flow'=>$this->flow($c),'current_step'=>$this->flowStep($c,$phase),'capital_round'=>$capitalRound,'capital_available'=>$capital['available']??0,'capital_block_reason'=>$capital['block_reason']??null,'capital_own_share'=>$capital['own_share']??null,'can_chat'=>$this->canChatPhase($c,$phase),'decision_steps'=>$this->customSteps($c),'vote_public'=>$this->publicPhase($c,$phase),'can_vote_now'=>$this->canVotePhase($c,$phase),'status'=>$c->status,'starts_at'=>Carbon::parse($c->starts_at)->toIso8601String(),'server_now'=>now()->toIso8601String(),'ends_at'=>Carbon::parse($c->ends_at)->toIso8601String(),'windows'=>array_map(fn($d)=>$d->toIso8601String(),$this->dates($c)),'runoff_ends_at'=>$c->runoff_ends_at?Carbon::parse($c->runoff_ends_at)->toIso8601String():null,'runoff_options'=>$this->decode($c->runoff_options),'seat_count'=>count($stakes),'own_stake'=>$own,'own_weight'=>$own?65*$own/array_sum($stakes)+30/count($stakes):0,'own_vote'=>$ballot?(int)$ballot:null,'own_requests'=>$req,'public_support'=>$public,'public_voters'=>$voters,'show_support'=>$supportRound!==null,'support_from_previous'=>$supportRound!==null&&$supportRound>0&&$supportRound!==$round,'agreeing_peers'=>$peers,'result'=>in_array($c->status,['completed','tie_break'],true)||($admin&&$c->status==='blocked')?$this->decode($c->result):null,'paused'=>$s->project->paused,'demo'=>$this->market->demo()]];
 }
}
