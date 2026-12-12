<?php
namespace App\Services;
use App\Models\{User,AcademyAttempt,MembershipOrder,GameProject,ProjectStage,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
final class DemoLabService {
 public const MEMBER='09120000004';
 public const GAME='demo-solo-lab';
 public static function enabled(bool $test=false):bool{
  $d=config('database.connections.mysql');$local=app()->environment('local')&&($d['database']??null)==='hivadplay_v2_demo';
  $ci=$test&&app()->environment('testing')&&($d['database']??null)==='hivadplay_v2_test';
  return ($local||$ci)&&config('hivad.demo_mode')&&!config('hivad.release_enabled')&&config('database.default')==='mysql'&&in_array($d['host']??null,['127.0.0.1','localhost'],true)&&empty($d['url'])&&empty($d['unix_socket'])&&empty($d['prefix']);
 }
 public static function visible(User $u):bool{return self::enabled()&&$u->active&&$u->role==='member'&&$u->mobile===self::MEMBER;}
 public static function assertDatabase(bool $test=false):void{
  abort_unless(self::enabled($test)&&DB::connection()->getDriverName()==='mysql'&&DB::selectOne('SELECT DATABASE() AS db')->db===config('database.connections.mysql.database'),403,'این ابزار فقط در پایگاه محلی آزمایشی مجاز است.');
 }
 public static function exclusive(callable $fn):mixed{
  $lock=DB::selectOne("SELECT GET_LOCK('hivadplay_v2_demo_reset', 2) AS acquired");
  abort_unless((int)$lock->acquired===1,409,'عملیات آزمایشگاه دیگری در حال اجراست.');
  try{return $fn();}finally{DB::selectOne("SELECT RELEASE_LOCK('hivadplay_v2_demo_reset')");}
 }
 private function fail(string $m):never{throw ValidationException::withMessages(['demo'=>$m]);}
 private function check(User $u):void{self::assertDatabase(true);abort_unless($u->active&&$u->role==='member'&&$u->mobile===self::MEMBER,403);}
 private function admin():User{return User::where('mobile','09120000001')->where('role','admin')->where('active',true)->firstOrFail();}
 private function audit(User $u,string $event,?int $project=null):void{AuditLog::create(['actor_id'=>$u->id,'action'=>'demo_lab.'.$event,'metadata'=>['project_id'=>$project,'simulation'=>true]]);}
 private function bots(){
  $mobiles=array_map(fn($i)=>'091200000'.$i,range(31,37));
  $bots=User::whereIn('mobile',$mobiles)->where('role','member')->where('active',true)->orderBy('mobile')->get();
  if($bots->count()!==7||$bots->contains(fn($b)=>!(MembershipOrder::where('user_id',$b->id)->first()?->snapshot['solo_fixture']??false)))$this->fail('هفت ربات مخصوص این آزمایشگاه آماده نیستند.');
  return $bots;
 }
 public function approve(User $u):void{
  $this->check($u);
  self::exclusive(function()use($u){
   $a=AcademyAttempt::where('user_id',$u->id)->where('status','pending')->latest('id')->first();
   if(!$a)$this->fail('ابتدا آزمون را با نمره قبولی تمام کنید.');
   app(AcademyService::class)->review($this->admin(),$a->id,'approve','تأیید شبیه‌سازی‌شده در آزمایشگاه');
   $this->audit($u,'approved');
  });
 }
 private function credit(User $u,int $needed,MarketService $market):void{
  $balance=$market->balances($u)['available_balance'];if($balance<$needed)$market->topup($u,max(100000,$needed-$balance),(string)Str::uuid());
 }
 private function report(User $admin,GameProject $p,ProjectStage $s):void{
  $reports=app(ProductionReportService::class);$week=$reports->lastCompleteWeek()->toDateString();
  $finance=app(ProjectFinanceService::class);
  if(!DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('reference','solo-stage-'.$s->position)->exists()){
   $id=$finance->draft($admin,$p->id,['kind'=>'expense','category'=>'production','amount'=>250000,'occurred_on'=>$week,'reference'=>'solo-stage-'.$s->position,'description'=>'هزینه ساخت فرضی برای تست سطح '.$s->position,'request_key'=>(string)Str::uuid()]);
   $finance->review($admin,$p->id,$id,'post','ثبت آزمایشی');
  }
  $latest=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('week_start',$week)->orderByDesc('revision')->first();
  if($latest&&$latest->state==='draft')return;
  $id=$reports->save($admin,$p->id,null,['week_start'=>$week,'progress'=>(int)min(100,20*($s->position-2)),'completed_work'=>'گزارش فرضی: مرحله '.$s->title.' تکمیل شد.','blockers'=>'این گزارش فقط برای آزمایش است.','next_plan'=>'پیگیری مرحله بعد در نقشه راه.','downloads'=>0,'sales_units'=>0,'metrics_source'=>'داده شبیه‌سازی‌شده','revision_reason'=>$latest?'نمایش نتیجه مرحله جدید':null]);
  $reports->publish($admin,$p->id,$id);
 }
 // Explicitly synthetic release history, only through the guarded solo-lab transaction.
 private function releaseDemo(User $admin,GameProject $p):string{
  self::assertDatabase(true);abort_unless($p->code===self::GAME&&$admin->isAdmin(),403);
  $p->refresh();$stages=ProjectStage::where('game_project_id',$p->id);
  if($p->paused||!(clone $stages)->exists()||(clone $stages)->where('status','!=','completed')->exists())$this->fail('ابتدا تمام مراحل را تکمیل کنید.');
  if($p->released_at)return 'صفحه انتشار آزمایشی آماده است.';
  if($p->release_draft||$p->release_profile)$this->fail('پیش‌نویس انتشار توسط تیم ثبت شده است؛ مدیر باید آن را بررسی کند.');
  $reports=app(ProductionReportService::class);$finance=app(ProjectFinanceService::class);$last=$reports->lastCompleteWeek();
  foreach([[2,340,280,24,1200000],[1,780,650,51,2550000],[0,1260,1080,84,4200000]] as [$offset,$downloads,$installs,$sales,$revenue]){
   $week=$last->copy()->subWeeks($offset)->toDateString();
   $latest=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('week_start',$week)->orderByDesc('revision')->first();
   // Never revise manually entered reports or pending drafts.
   if($latest&&($latest->state!=='published'||$latest->metrics_source!=='داده شبیه‌سازی‌شده'))continue;
   $ref='solo-release-revenue-'.$week;
   if(!DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('reference',$ref)->exists()){
    $id=$finance->draft($admin,$p->id,['kind'=>'revenue','category'=>'game_sales','amount'=>$revenue,'occurred_on'=>$week,'reference'=>$ref,'description'=>'درآمد فرضی انتشار برای نمایش نمودار آزمایشی','request_key'=>(string)Str::uuid()]);
    $finance->review($admin,$p->id,$id,'post','ثبت صوری آزمایشگاه؛ بدون پرداخت واقعی');
   }
   $id=$reports->save($admin,$p->id,null,['week_start'=>$week,'progress'=>100,'completed_work'=>'نمونه گزارش عملکرد پس از انتشار فرضی بازی','blockers'=>'داده نمایشی؛ آمار واقعی مارکت نیست.','next_plan'=>'پیگیری نمونه آمار نصب و فروش','downloads'=>$downloads,'installs'=>$installs,'sales_units'=>$sales,'metrics_source'=>'شبیه‌سازی انتشار تک‌نفره (غیرواقعی)','revision_reason'=>$latest?'افزودن نمونه عملکرد پس از انتشار فرضی':null]);
   $reports->publish($admin,$p->id,$id);
  }
  $profile=['title'=>$p->title,'description'=>'این صفحه نمونه انتشار بازی در آزمایشگاه تک‌نفره است. آمار و درآمد فرضی هستند و بازی واقعی برای دانلود منتشر نشده است.','version'=>'1.0-demo','links'=>[],'media'=>[],'simulation'=>true];
  $p->update(['release_draft'=>$profile,'release_profile'=>$profile,'released_at'=>$last->copy()->subWeeks(2)]);
  $this->audit($admin,'release_simulated',$p->id);
  return 'صفحه انتشار آزمایشی و نمودارها آماده شدند؛ هیچ بازی یا درآمد واقعی منتشر نشده است.';
 }
 // Clearly labeled synthetic conversation in the isolated solo game only.
 private function sampleConversation(ProjectStage $stage,$bots):void{
  $chat=app(StageChatService::class);$stage=$stage->fresh();
  if(!$stage)return;
  $texts=['[پیام آزمایشی ربات] به نظرم گزینه‌ها را از نظر جذابیت بازی مقایسه کنیم. شما چه نظری دارید؟','[پیام آزمایشی ربات] من دوست دارم انتخابی داشته باشیم که ساخت آن برای تیم امکان‌پذیر باشد.'];
  $added=false;
  foreach($bots->take(2)->values() as $i=>$bot){
   if(!$chat->canWrite($bot,$stage))continue;
   if(DB::table('stage_messages')->where('project_stage_id',$stage->id)->where('user_id',$bot->id)->where('body',$texts[$i])->exists())continue;
   DB::table('stage_messages')->insert(['project_stage_id'=>$stage->id,'user_id'=>$bot->id,'request_key'=>(string)Str::uuid(),'body'=>$texts[$i],'created_at'=>now(),'updated_at'=>now()]);
   $added=true;
  }
  if($added)DB::afterCommit(fn()=>$chat->notify($stage->id));
 }
 private function botQuestionVotes(ProjectStage $s,$c,User $bot,int $i,CouncilService $council,int $round):void{
  foreach(QuestionCouncil::questions($s)->get() as $q){
   $ids=QuestionCouncil::allowed($c,$s,$q->id,$round);if(!$ids||QuestionCouncil::ballot($c,$q->id,$bot->id,$round))continue;
   $primary=$i<5?0:min(1,count($ids)-1);
   $choices=[$ids[$primary]];
   if($round===1&&$q->max_choices>1&&count($ids)>1&&$i!==6){
    $secondary=($primary+1+($i%2))%count($ids);
    if($secondary===$primary)$secondary=($primary+1)%count($ids);
    $choices[]=$ids[$secondary];
   }
   $council->voteQuestion($bot,$s->id,$q->id,$choices);
  }
 }
 public function startDemoCouncil(User $admin,ProjectStage $s,CouncilService $council):void{
  abort_unless(self::enabled(true)&&$s->project->code===self::GAME,403);
  $council->start($admin,$s->id);$bots=$this->bots();$this->sampleConversation($s,$bots);
  $options=$s->options()->where('approved',true)->orderBy('id')->pluck('id')->all();
  $c=DB::table('stage_councils')->where('project_stage_id',$s->id)->first();
  if($c&&$council->canVotePhase($c,$council->phase($c)))foreach($bots as $i=>$bot){
   if(QuestionCouncil::has($s)){if(DB::table('council_seats')->where('council_id',$c->id)->where('user_id',$bot->id)->exists())$this->botQuestionVotes($s,$c,$bot,$i,$council,1);continue;}
   if(DB::table('council_seats')->where('council_id',$c->id)->where('user_id',$bot->id)->exists()&&!DB::table('council_ballots')->where('council_id',$c->id)->where('user_id',$bot->id)->where('round',1)->exists())$council->vote($bot,$s->id,(int)$options[$i<5?0:1]);
  }
 }
 public function prepareDemoOptions(User $admin,ProjectStage $s,StageService $stages):void{
     abort_unless(self::enabled(true)&&$s->project->code===self::GAME&&$s->status==='preparation',403);
  if(!$s->rules['decision'])return;
  DB::transaction(function()use($admin,$s,$stages){
   $project=GameProject::whereKey($s->game_project_id)->lockForUpdate()->firstOrFail();
   $stage=ProjectStage::whereKey($s->id)->lockForUpdate()->firstOrFail();
   if($project->paused||$stage->status!=='preparation'||QuestionCouncil::has($stage)||$stage->options()->exists())return;

   $questions=$stage->position===3?[
    ['فضای داستان بازی کدام باشد؟','یک ایده را انتخاب کنید.',1,1,'public',[
     ['شهر نورانی','حل معما در محله‌های شهری با چراغ‌های جادویی.'],
     ['کتابخانه پنهان','کشف رازهای یک کتابخانه با اتاق‌های متحرک.'],
     ['جزیره مه‌آلود','پیدا کردن نشانه‌ها در جزیره‌ای با مسیرهای پنهان.'],
    ]],
    ['دو ویژگی برای نسخه اولیه','می‌توانید دو گزینه را بزنید و تا پایان مهلت انتخاب را عوض کنید.',2,2,'public',[
     ['معمای روزانه','هر روز یک معمای کوتاه با امتیاز جداگانه.'],
     ['همکاری دونفره','بازیکن‌ها با تقسیم نقش از مانع‌ها عبور می‌کنند.'],
     ['راهنمای مرحله','راهنماهای کوتاه برای بازیکن تازه‌وارد.'],
     ['مسابقه زمانی','مسیر کوتاه با ثبت بهترین زمان بازیکن.'],
    ]],
    ['پایان داستان چطور باشد؟','این سؤال محرمانه است.',1,1,'secret',[
     ['پایان باز','بازیکن برای ادامه داستان سرنخ دریافت می‌کند.'],
     ['پایان قطعی','سرنوشت شخصیت‌ها در همین نسخه روشن می‌شود.'],
    ]],
   ]:[
    ['طرح گرافیکی بازی','یک طرح برای نمونهٔ اولیه انتخاب کنید.',1,1,'secret',[
     ['نقاشی دوبعدی','پس‌زمینه‌های دستی و رنگ‌بندی گرم.'],
     ['سه‌بعدی ساده','شکل‌های ساده با نورپردازی رنگی.'],
     ['پیکسلی','ظاهر کم‌جزئیات با حرکت‌های خوانا.'],
    ]],
    ['اولویت‌های طراحی رابط','برای این سؤال تا دو انتخاب دارید و دو گزینه پذیرفته می‌شوند.',2,2,'secret',[
     ['اندازه قابل‌تنظیم متن','متن خوانا روی موبایل و رایانه.'],
     ['کنترل ساده','دکمه‌های بزرگ با راهنمای کوتاه.'],
     ['نقشهٔ کوچک','نمایش موقعیت بازیکن هنگام حل معما.'],
    ]],
   ];
   $winnerCount=array_sum(array_column($questions,3));
   $cost=min(250000,intdiv((int)$stage->rules['option_budget'],$winnerCount));
   foreach($questions as $index=>[$title,$description,$choices,$winners,$visibility,$options]){
    $position=$index+1;
    QuestionCouncil::save($admin,$stage->id,null,[
     'title'=>$title,'description'=>$description,'position'=>$position,
     'max_choices'=>$choices,'winner_count'=>$winners,'visibility'=>$visibility,
    ]);
    $questionId=QuestionCouncil::questions($stage)->where('position',$position)->value('id');
    foreach($options as [$option,$explanation]){
     $stages->saveOption($admin,$stage->id,null,[
      'title'=>$option,'description'=>$explanation,'cost'=>$cost,'approved'=>true,'stage_question_id'=>$questionId,
     ]);
    }
   }
  });
 }

 private function openDemoStage(User $admin,ProjectStage $s,StageService $stages):void{
     $this->prepareDemoOptions($admin,$s,$stages);
     $s->update(['rest_until'=>now()->subSecond()]);$stages->open($admin,$s->id);
 }
 public function autoJoinDemoBots(ProjectStage $s):void{
  abort_unless(self::enabled(true)&&$s->project->code===self::GAME,403);
  if($s->status!=='admission'||!$s->gate_close_at?->isFuture())return;
  $bots=$this->bots();$u=User::where('mobile',self::MEMBER)->firstOrFail();$allowed=$bots->pluck('id')->push($u->id)->all();
  if($s->project->investments()->where('status','committed')->whereNotIn('user_id',$allowed)->exists())return;
  $market=app(MarketService::class);$stages=app(StageService::class);
  foreach($bots as $b){
   if($s->memberships()->where('user_id',$b->id)->where('status','active')->exists())continue;
   $q=$stages->entryQuote($s,$b);if(!$q['allowed'])continue;
   $this->credit($b,$q['required'],$market);$stages->join($b,$s->id,$q['required'],(string)Str::uuid());
  }
 }
 public function autoRunoffBots(ProjectStage $s,CouncilService $council):void{
  abort_unless(self::enabled(true)&&$s->project->code===self::GAME,403);
  $c=DB::table('stage_councils')->where('project_stage_id',$s->id)->first();
  if(!$c||$council->phase($c)!=='runoff')return;
  $options=json_decode($c->runoff_options,true);
  foreach($this->bots() as $i=>$b){
   if(QuestionCouncil::has($s)){if(DB::table('council_seats')->where('council_id',$c->id)->where('user_id',$b->id)->exists())$this->botQuestionVotes($s,$c,$b,$i,$council,2);continue;}
   if(DB::table('council_seats')->where('council_id',$c->id)->where('user_id',$b->id)->exists()&&!DB::table('council_ballots')->where('council_id',$c->id)->where('user_id',$b->id)->where('round',2)->exists())$council->vote($b,$s->id,(int)$options[$i<5?0:1]);
  }
 }
 public function advance(User $u,?int $beginProject=null):string{
  $this->check($u);
  return self::exclusive(fn()=>DB::transaction(function()use($u,$beginProject){
   $admin=$this->admin();$bots=$this->bots();$market=app(MarketService::class);$market->requireAccess($u);
   $p=GameProject::where('code',self::GAME)->lockForUpdate()->firstOrFail();
   if($beginProject!==null)abort_unless((int)$p->id===$beginProject,404);
   $own=$market->personal($p,$u);if($own<=0)$this->fail('ابتدا خودتان در بازی تست تک‌نفره مشارکت کنید.');
   if($p->paused)$this->fail('بازی آزمایشی متوقف است.');
   $allowed=$bots->pluck('id')->push($u->id)->all();
   if($p->investments()->where('status','committed')->whereNotIn('user_id',$allowed)->exists())$this->fail('عضو دیگری در این بازی وجود دارد؛ شبیه‌سازی انجام نشد.');
   $stages=app(StageService::class);$council=app(CouncilService::class);
   if($beginProject!==null&&ProjectStage::where('game_project_id',$p->id)->exists())return 'مسیر ساخت قبلاً آماده شده است.';
   $s=ProjectStage::where('game_project_id',$p->id)->whereNotIn('status',['draft','scheduled','completed'])->orderBy('position')->lockForUpdate()->first();
   if(!$s){
    if(ProjectStage::where('game_project_id',$p->id)->exists())return $this->releaseDemo($admin,$p);
    if($own>6000000)$this->fail('برای آزمایش کامل، مبلغ مشارکت اولیه بین ۲ تا ۶ میلیون تومان باشد. با بازنشانی می‌توانید دوباره شروع کنید.');
    if($market->status($p,$market->committed($p))!=='open')$this->fail('مهلت بازی تست بسته است؛ برای شروع از بازنشانی استفاده کنید.');
    foreach($bots as $b){if($market->personal($p,$b)>0)continue;$this->credit($b,$own,$market);$market->invest($b,$p->id,$own,(string)Str::uuid(),$market->data($p)['terms_version']);}
    $p->update(['closes_at'=>now()->subSecond()]);$first=$stages->initialize($admin,$p->id);$event='initial_ready';$message='هفت ربات مشارکت کردند؛ مهلت ثبت مشارکت پایان یافت و اولین مرحله آماده شد.';
    if($beginProject!==null){$this->openDemoStage($admin,$first,$stages);$first->refresh();$first->update(['gate_close_at'=>now()->subSecond()]);$closed=$stages->close($admin,$first->id);if($closed->status==='awaiting_vote')$this->startDemoCouncil($admin,$closed,$council);$message='تیم آزمایشی آماده شد؛ به اولین تصمیم‌گیری خوش آمدید.';}
   }else switch($s->status){
    case 'preparation':
     $this->openDemoStage($admin,$s,$stages);$event='opened';$message='ورود به مرحله باز شد؛ حالا خودتان شرایط را ببینید و وارد شوید.';break;
    case 'admission':
     $stages->autoEnrollFirst($admin,$s->id);
     if(!$s->memberships()->where('user_id',$u->id)->where('status','active')->exists())$this->fail('اول خودتان با دکمه ورود به مرحله، شرکت در مرحله را ثبت کنید.');
     if(!$s->gate_close_at?->isFuture())$this->fail('مهلت ورود قبلاً تمام شده است؛ برای آزمایش دوباره بازنشانی کنید.');
     foreach($bots as $b){if($s->memberships()->where('user_id',$b->id)->where('status','active')->exists())continue;$q=$stages->entryQuote($s,$b);$this->credit($b,$q['required'],$market);$stages->join($b,$s->id,$q['required'],(string)Str::uuid());}
     $s->update(['gate_close_at'=>now()->subSecond()]);$closed=$stages->close($admin,$s->id);if($closed->status==='awaiting_vote')$this->startDemoCouncil($admin,$closed,$council);$event='gate_closed';$message=$closed->status==='blocked'?'شرایط واقعی مرحله برقرار نیست؛ مرحله متوقف شد.':'ربات‌ها وارد شدند و مهلت ورود پایان یافت.';break;
    case 'awaiting_vote':$this->startDemoCouncil($admin,$s,$council);$event='council_started';$message='رأی‌گیری باز شد؛ گزینه‌ها، چت و رأی خودتان را امتحان کنید.';break;
    case 'voting':
     $c=DB::table('stage_councils')->where('project_stage_id',$s->id)->lockForUpdate()->first();$phase=$council->phase($c);
     $this->sampleConversation($s,$bots);
     if(in_array($phase,['settle1','settle2'],true)){$council->settle($admin,$s->id,true);$message='درخواست‌های افزایش مشارکت بررسی شدند.';}
     elseif(in_array($phase,['final_due','runoff_due'],true)){$council->finalize($admin,$s->id,true);$message='نتیجه طبق قواعد واقعی شورا محاسبه شد.';}
     elseif($phase==='tie_break'){$result=json_decode($c->result,true);if(!empty($result['questions'])){foreach($result['questions'] as $q)if(!empty($q['tie_ids']))$council->tieQuestion($admin,$s->id,$q['question_id'],array_slice($q['tie_ids'],0,$q['needed']),'رفع تساوی فرضی برای تست');}else $council->tie($admin,$s->id,(int)$result['tie_options'][0],'رفع تساوی فرضی برای تست');$message='تساوی به صورت آزمایشی تعیین تکلیف شد.';}
     else{
      $round=$phase==='runoff'?2:1;$deadline=$council->phaseDeadline($c,$phase);
      if(!$deadline)$this->fail('این وضعیت شورا قابل جلو بردن نیست.');
      if(in_array($phase,['final_vote','runoff'],true)&&!(QuestionCouncil::has($s)?QuestionCouncil::answered($c,$s,$u->id,$round):DB::table('council_ballots')->where('council_id',$c->id)->where('user_id',$u->id)->where('round',$round)->exists()))$this->fail('قبل از پایان مهلت، پاسخ خود را ثبت کنید.');
      $options=$round===2?json_decode($c->runoff_options,true):$s->options()->where('approved',true)->orderBy('id')->pluck('id')->all();
      if($council->canVotePhase($c,$phase))foreach($bots as $i=>$b){if(DB::table('council_seats')->where('council_id',$c->id)->where('user_id',$b->id)->exists()){if(QuestionCouncil::has($s))$this->botQuestionVotes($s,$c,$b,$i,$council,$round);else $council->vote($b,$s->id,(int)$options[$i<5?0:1]);}}
      if($phase==='runoff'){$end=now()->subSecond();DB::table('stage_councils')->where('id',$c->id)->update(['runoff_ends_at'=>$end,'updated_at'=>now()]);}
      else{$start=Carbon::parse($c->starts_at);$end=Carbon::parse($c->ends_at);$duration=(int)$start->diffInSeconds($end);$offset=max(1,(int)now()->diffInSeconds($deadline,false)+2);$start->subSeconds($offset);$end->subSeconds($offset);DB::table('stage_councils')->where('id',$c->id)->update(['starts_at'=>$start,'ends_at'=>$end,'updated_at'=>now()]);}
      $s->update(['council_close_at'=>$end]);$message='زمان نوبت فعلی جلو رفت. وضعیت جدید را بررسی کنید.';if($council->compact($c)){$fresh=DB::table('stage_councils')->where('id',$c->id)->first();$next=$council->phase($fresh);if($next==='settle1')$council->settle($admin,$s->id,true);elseif(in_array($next,['final_due','runoff_due'],true))$council->finalize($admin,$s->id,true);}
     }
     $event='council_'.$phase;break;
    case 'awaiting_delivery':$stages->deliver($admin,$s->id,'گزارش فرضی پایان مرحله برای آزمایش تک‌نفره.');$this->report($admin,$p,$s);$event='delivered';$message='مرحله تکمیل شد؛ گزارش ساخت و هزینه آزمایشی ثبت شدند.';if(!ProjectStage::where('game_project_id',$p->id)->where('status','!=','completed')->exists()&&!$p->release_draft&&!$p->release_profile)$message=$this->releaseDemo($admin,$p);break;
    default:$this->fail('این مرحله متوقف شده است؛ برای شروع مجدد از بازنشانی استفاده کنید.');
   }
   $this->audit($u,$event,$p->id);return $message;
  },3));
 }
}
