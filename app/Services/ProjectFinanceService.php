<?php
namespace App\Services;
use App\Models\{GameProject,GameInvestment,User,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectFinanceService {
 public const CATEGORIES=['revenue'=>['game_sales','advertising','in_app','licensing','other_revenue'],'expense'=>['production','marketing','hosting','platform_fee','tax','other_expense']];
 public function __construct(private MarketService $market){}
 public function staff(User $u):bool{return $u->active&&in_array($u->role,['admin','finance'],true);}
 public function requireStaff(User $u):void{abort_unless($this->staff($u),403);}
 public function demo():void{abort_unless($this->market->demo(),403,'ثبت مالی فقط در نسخه آزمایشی مجاز است.');}
 public function owns(User $u,GameProject $p):bool{return $u->active&&$u->role==='member'&&$p->investments()->where('user_id',$u->id)->where('status','committed')->where('amount','>',0)->exists();}
 public function requireOwner(User $u,GameProject $p):void{abort_unless($this->owns($u,$p),403,'اطلاعات مالی فقط برای اعضای همان بازی است.');}
 public function fail(string $m):never{throw ValidationException::withMessages(['finance'=>$m]);}
 public function locked(int $id,callable $fn):mixed{return DB::transaction(fn()=>$fn(GameProject::whereKey($id)->lockForUpdate()->firstOrFail()),3);}
 private function audit(User $u,GameProject $p,string $action,array $metadata=[]):void{AuditLog::create(['actor_id'=>$u->id,'action'=>'finance.'.$action,'metadata'=>['game_project_id'=>$p->id]+$metadata]);}
 private function entry(GameProject $p,int $id):object{$e=DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('id',$id)->lockForUpdate()->first();abort_unless($e,404);return $e;}
 private function exitRow(GameProject $p,int $id):object{$e=DB::table('project_exit_requests')->where('game_project_id',$p->id)->where('id',$id)->lockForUpdate()->first();abort_unless($e,404);return $e;}
 public function totals(GameProject $p):array{
  $invest=$p->investments()->where('status','committed')->selectRaw('COALESCE(SUM(amount),0) AS total,COALESCE(SUM(gift_used),0) AS gift,COALESCE(SUM(cash_used),0) AS cash')->first();
  $rows=DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->selectRaw('kind, SUM(CASE WHEN reverses_id IS NULL THEN amount ELSE -CAST(amount AS SIGNED) END) AS total')->groupBy('kind')->pluck('total','kind');
  $income=(int)($rows['revenue']??0);$expense=(int)($rows['expense']??0);
  return ['committed'=>(int)$invest->total,'gift_committed'=>(int)$invest->gift,'cash_committed'=>(int)$invest->cash,'revenue'=>$income,'expense'=>$expense,'operating_result'=>$income-$expense,'posted_count'=>DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->count(),'draft_count'=>DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','draft')->count()];
 }
 public function draft(User $actor,int $project,array $d):int{
  $this->demo();$this->requireStaff($actor);
  if(!in_array($d['category'],self::CATEGORIES[$d['kind']]??[],true))$this->fail('دسته مالی با نوع سند سازگار نیست.');
  return $this->locked($project,function($p)use($actor,$d){
   $u=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();$this->requireStaff($u);
   $old=DB::table('project_finance_entries')->where('created_by',$u->id)->where('request_key',$d['request_key'])->first();
   if($old){if((int)$old->game_project_id!==$p->id||$old->reverses_id||$old->kind!==$d['kind']||$old->category!==$d['category']||(int)$old->amount!==(int)$d['amount']||$old->occurred_on!==$d['occurred_on']||$old->reference!==$d['reference']||$old->description!==$d['description'])$this->fail('شناسه درخواست قبلاً استفاده شده است.');return (int)$old->id;}
   $id=DB::table('project_finance_entries')->insertGetId(['game_project_id'=>$p->id,'created_by'=>$u->id,'state'=>'draft','created_at'=>now(),'updated_at'=>now()]+$d);
   $this->audit($u,$p,'draft_created',['entry_id'=>$id]);return $id;
  });
 }
 public function review(User $actor,int $project,int $id,string $action,string $note):void{
  $this->demo();abort_unless($actor->active&&$actor->isAdmin(),403);
  $this->locked($project,function($p)use($actor,$id,$action,$note){
   $e=$this->entry($p,$id);if($e->state!=='draft')$this->fail('فقط سند پیش‌نویس قابل بررسی است.');
   DB::table('project_finance_entries')->where('id',$id)->update(['state'=>$action==='post'?'posted':'rejected','reviewed_by'=>$actor->id,'review_note'=>$note,'posted_at'=>$action==='post'?now():null,'updated_at'=>now()]);
   $this->audit($actor,$p,'entry_'.$action,['entry_id'=>$id,'reason'=>$note]);
  });
 }
 public function reverse(User $actor,int $project,int $id,string $note,string $key):int{
  $this->demo();abort_unless($actor->active&&$actor->isAdmin(),403);
  return $this->locked($project,function($p)use($actor,$id,$note,$key){
   $e=$this->entry($p,$id);if($e->state!=='posted'||$e->reverses_id)$this->fail('فقط سند اصلی قطعی قابل برگشت است.');
   $old=DB::table('project_finance_entries')->where('created_by',$actor->id)->where('request_key',$key)->first();
   if($old){if((int)$old->game_project_id!==$p->id||(int)$old->reverses_id!==$id||$old->review_note!==$note)$this->fail('شناسه درخواست قبلاً استفاده شده است.');return (int)$old->id;}
   if(DB::table('project_finance_entries')->where('reverses_id',$id)->exists())$this->fail('سند قبلاً برگشت داده شده است.');
   $new=DB::table('project_finance_entries')->insertGetId(['game_project_id'=>$p->id,'created_by'=>$actor->id,'reviewed_by'=>$actor->id,'reverses_id'=>$id,'request_key'=>$key,'kind'=>$e->kind,'category'=>$e->category,'amount'=>$e->amount,'occurred_on'=>now()->toDateString(),'reference'=>'REV-'.$id,'description'=>'برگشت سند '.$id,'state'=>'posted','review_note'=>$note,'posted_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
   $this->audit($actor,$p,'entry_reversed',['entry_id'=>$id,'reversal_id'=>$new,'reason'=>$note]);return $new;
  });
 }
 public function ownerSummary(User $u,GameProject $p):array {
  $this->requireOwner($u,$p);$totals=$this->totals($p);unset($totals['draft_count']);
  $rows=$p->investments()->where('user_id',$u->id)->where('status','committed');
  $amount=(int)(clone $rows)->sum('amount');$first=(clone $rows)->min('created_at');
  $exits=DB::table('project_exit_requests')->where('game_project_id',$p->id)->where('user_id',$u->id)->latest('id')->limit(20)->get(['id','requested_amount','state','reason','review_note','created_at','reviewed_at']);
  $entries=DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->orderByDesc('occurred_on')->orderByDesc('id')->paginate(20,['id','kind','category','amount','occurred_on','description','reverses_id']);
  return ['project'=>['id'=>$p->id,'title'=>$p->title],'totals'=>$totals,'personal'=>['amount'=>$amount,'gift_used'=>(int)(clone $rows)->sum('gift_used'),'cash_used'=>(int)(clone $rows)->sum('cash_used'),'ratio'=>$totals['committed']?round(100*$amount/$totals['committed'],4):0,'first_joined_at'=>$first],'entries'=>$entries,'exits'=>$exits,'can_request'=>$this->market->demo()&&!DB::table('project_exit_requests')->where('game_project_id',$p->id)->where('user_id',$u->id)->whereIn('state',['submitted','under_review'])->exists(),'demo'=>$this->market->demo(),'settlement_enabled'=>false];
 }
 public function requestExit(User $actor,int $project,array $d):int{
  $this->demo();
  return $this->locked($project,function($p)use($actor,$d){
   $u=User::whereKey($actor->id)->lockForUpdate()->firstOrFail();$this->requireOwner($u,$p);
   $old=DB::table('project_exit_requests')->where('user_id',$u->id)->where('request_key',$d['request_key'])->first();
   if($old){if((int)$old->game_project_id!==$p->id||(int)$old->requested_amount!==(int)$d['requested_amount']||$old->reason!==($d['reason']??null))$this->fail('شناسه درخواست قبلاً استفاده شده است.');return (int)$old->id;}
   $amount=$this->market->personal($p,$u);if((int)$d['requested_amount']>$amount)$this->fail('مبلغ درخواست از مشارکت ثبت‌شده بیشتر است.');
   if(DB::table('project_exit_requests')->where('game_project_id',$p->id)->where('user_id',$u->id)->whereIn('state',['submitted','under_review'])->exists())$this->fail('درخواست باز دیگری برای این بازی دارید.');
   $id=DB::table('project_exit_requests')->insertGetId(['game_project_id'=>$p->id,'user_id'=>$u->id,'contribution_snapshot'=>$amount,'state'=>'submitted','created_at'=>now(),'updated_at'=>now()]+$d);
   $this->audit($u,$p,'exit_requested',['exit_id'=>$id]);return $id;
  });
 }
 public function cancelExit(User $u,int $project,int $id):void{
  $this->demo();$this->locked($project,function($p)use($u,$id){$this->requireOwner($u,$p);$e=$this->exitRow($p,$id);abort_unless((int)$e->user_id===$u->id,404);if(!in_array($e->state,['submitted','under_review'],true))$this->fail('درخواست بسته شده است.');DB::table('project_exit_requests')->where('id',$id)->update(['state'=>'withdrawn','updated_at'=>now()]);$this->audit($u,$p,'exit_withdrawn',['exit_id'=>$id]);});
 }
 public function reviewExit(User $u,int $project,int $id,string $state,string $note):void{
  $this->demo();$this->requireStaff($u);
  $this->locked($project,function($p)use($u,$id,$state,$note){$e=$this->exitRow($p,$id);if(!in_array($e->state,['submitted','under_review'],true))$this->fail('درخواست بسته شده است.');DB::table('project_exit_requests')->where('id',$id)->update(['state'=>$state,'reviewed_by'=>$u->id,'review_note'=>$note,'reviewed_at'=>now(),'updated_at'=>now()]);$this->audit($u,$p,'exit_reviewed',['exit_id'=>$id,'state'=>$state]);});
 }
}
