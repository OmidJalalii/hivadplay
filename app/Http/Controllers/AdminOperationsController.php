<?php
namespace App\Http\Controllers;
use App\Models\{User,GameProject,GameInvestment,MembershipOrder,AcademyAttempt};
use App\Services\{AcademyService,MarketService,CouncilService,ProductionReportService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class AdminOperationsController {
 private function task(string $key,string $title,int $count,string $route,string $note,array $items=[]):array{
  return compact('key','title','count','route','note','items');
 }
 public function index(Request $r,MarketService $market,CouncilService $council,ProductionReportService $production){
  $projects=GameProject::with('season')->withSum(['investments as funded_total'=>fn($q)=>$q->where('status','committed')],'amount')->orderBy('id')->get();
  $status=[];foreach($projects as $p){$k=$market->status($p,(int)$p->funded_total);$status[$k]=($status[$k]??0)+1;}
  $pending=DB::table('academy_attempts as a')->join('users as u','u.id','=','a.user_id')->where('a.status','pending')->where('u.active',true)->where('u.role','member');
  $financial=DB::table('project_finance_entries as e')->join('game_projects as p','p.id','=','e.game_project_id')->where('e.state','draft');
  $exits=DB::table('project_exit_requests as e')->join('game_projects as p','p.id','=','e.game_project_id')->whereIn('e.state',['submitted','under_review']);
  $reports=DB::table('project_weekly_reports as e')->join('game_projects as p','p.id','=','e.game_project_id')->where('e.state','draft')->where(fn($q)=>$q->where('e.is_update',true)->orWhere('e.week_end','<',now()->toDateString()));
  $chat=DB::table('stage_message_reports')->whereNull('resolved_at');
  $stageTasks=[];$stageCount=0;$blockedCount=0;$blocked=[];
  $stages=DB::table('project_stages as s')->join('game_projects as p','p.id','=','s.game_project_id')->leftJoin('stage_councils as c','c.project_stage_id','=','s.id')->whereIn('s.status',['admission','awaiting_vote','voting','awaiting_delivery','blocked'])->select('s.id','s.game_project_id','s.title','s.status as stage_status','s.gate_close_at','p.title as project_title','p.paused','c.id as council_id','c.project_stage_id','c.flow_mode','c.status','c.starts_at','c.ends_at','c.runoff_ends_at','c.settled_rounds','c.window_overrides')->orderBy('s.id')->cursor();
  $phaseLabels=['settle1'=>'تعیین تکلیف افزایش سرمایه اول','settle2'=>'تعیین تکلیف افزایش سرمایه دوم','final_due'=>'ثبت نتیجه شورا','runoff_due'=>'ثبت نتیجه دور دوم','tie_break'=>'رفع تساوی'];
  foreach($stages as $s){
   $label=null;
   if($s->stage_status==='blocked'){$blockedCount++;if(count($blocked)<5)$blocked[]=['label'=>$s->project_title.' · '.$s->title,'detail'=>'حد نصاب یا تمرکز مشارکت','project_id'=>$s->game_project_id,'stage_id'=>$s->id];continue;}
   if($s->paused)continue;
   if($s->stage_status==='admission'&&$s->gate_close_at&&now()->gte(Carbon::parse($s->gate_close_at)))$label='پایان مهلت ورود';
   if($s->stage_status==='awaiting_vote')$label='آغاز شورا';
   if($s->stage_status==='awaiting_delivery')$label='بررسی تحویل مرحله';
   if($s->stage_status==='voting'&&$s->status){
    $phase=$council->phase((object)array_replace((array)$s,['id'=>$s->council_id]));
    $label=$phaseLabels[$phase]??(CouncilService::isSettlement($phase)?'تعیین تکلیف افزایش مشارکت':null);
   }
   if($label){$stageCount++;if(count($stageTasks)<5)$stageTasks[]=['label'=>$s->project_title.' · '.$s->title,'detail'=>$label,'project_id'=>$s->game_project_id,'stage_id'=>$s->id];}
  }
  $preview=fn($q)=>(clone $q)->select('p.title as label','e.created_at as date','e.game_project_id as project_id')->oldest('e.id')->limit(5)->get()->toArray();
  $missing=0;$missingItems=[];
  foreach($projects as $p){if(!$p->funded_total)continue;$c=$production->coverage($p);$missing+=$c['missing_count'];if($c['missing_count']&&count($missingItems)<5)$missingItems[]=['label'=>$p->title,'detail'=>$c['missing_count'].' هفته کامل','project_id'=>$p->id];}
  $tasks=[
   $this->task('academy','ارزیابی اعضا',(clone $pending)->count(),'admin-academy','درخواست‌های بررسی صلاحیت اعضای فعال',(clone $pending)->select('u.name as label','a.created_at as date')->oldest('a.id')->limit(5)->get()->toArray()),
   $this->task('stages','اقدامات مرحله و شورا',$stageCount,'admin-stages','موعد رسیده یا آماده تصمیم مدیر؛ اجرای خودکار ندارد.',$stageTasks),
   $this->task('blocked','مراحل مسدود',$blockedCount,'admin-stages','نیازمند بررسی علت؛ بدون دور زدن حد نصاب.',$blocked),
   $this->task('finance','اسناد مالی در انتظار',(clone $financial)->count(),'finance','پیش‌نویس‌های قطعی‌نشده',$preview($financial)),
   $this->task('reports','گزارش آماده بررسی',(clone $reports)->count(),'production','پیش‌نویس‌های ساخت و گزارش هفته‌های پایان‌یافته',$preview($reports)),
   $this->task('missing','هفته‌های بدون گزارش',$missing,'production','تعداد هفته-بازی، نه تعداد پروژه. ممکن است پیش‌نویس همان هفته موجود باشد.',$missingItems),
   $this->task('exits','درخواست خروج باز',(clone $exits)->count(),'finance','صرفاً بررسی؛ پرداخت و بازخرید فعال نیست.',$preview($exits)),
   $this->task('chat','گزارش تخلف باز',$chat->count(),'admin-chat','تعداد گزارش‌ها، نه تعداد پیام‌های گزارش‌شده.')
  ];
  $members=User::where('role','member')->selectRaw('COUNT(*) as total, SUM(CASE WHEN active=1 THEN 1 ELSE 0 END) as active')->first();
  $orders=MembershipOrder::where('payment_mode','demo')->get(['snapshot']);
  $funded=GameInvestment::where('status','committed')->selectRaw('COALESCE(SUM(amount),0) as total,COALESCE(SUM(gift_used),0) as gift,COALESCE(SUM(cash_used),0) as cash')->first();
  return response()->json(['as_of'=>now()->toIso8601String(),'demo'=>$market->demo(),'demo_reset'=>\App\Services\DemoLabService::enabled()&&$r->user()->mobile==='09120000001','tasks'=>$tasks,'metrics'=>['members'=>(int)$members->total,'active_members'=>(int)$members->active,'demo_orders'=>$orders->count(),'demo_order_value'=>(int)$orders->sum(fn($o)=>(int)($o->snapshot['price']??0)),'participants'=>GameInvestment::where('status','committed')->distinct()->count('user_id'),'committed'=>(int)$funded->total,'gift'=>(int)$funded->gift,'cash'=>(int)$funded->cash,'projects'=>$projects->count(),'market_status'=>$status]]);
 }
 public function member(Request $r,int $id,AcademyService $academy,MarketService $market){
  $u=User::where('role','member')->findOrFail($id);$o=$academy->order($u);
  $attempt=AcademyAttempt::where('user_id',$u->id)->latest('id')->first(['status','score','submitted_at','reviewed_at']);
  $positions=DB::table('game_investments as i')->join('game_projects as p','p.id','=','i.game_project_id')->where('i.user_id',$id)->where('i.status','committed');
  $total=(int)(clone $positions)->sum('i.amount');
  $games=$positions->select('p.id','p.title')->selectRaw('SUM(i.amount) as amount,SUM(i.gift_used) as gift,SUM(i.cash_used) as cash')->groupBy('p.id','p.title')->orderBy('p.id')->paginate(15);
  return response()->json(['member'=>$u->publicData(),'market_access'=>$market->access($u),'order'=>$o?['title'=>$o->snapshot['title']??'','price'=>$o->snapshot['price']??0,'payment_mode'=>$o->payment_mode,'paid_at'=>$o->paid_at]:null,'attempt'=>$attempt,'balance'=>$market->balances($u),'committed'=>$total,'games'=>$games,'open_exits'=>DB::table('project_exit_requests')->where('user_id',$id)->whereIn('state',['submitted','under_review'])->count()]);
 }
}
