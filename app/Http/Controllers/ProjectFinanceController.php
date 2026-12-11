<?php
namespace App\Http\Controllers;
use App\Models\GameProject;
use App\Services\ProjectFinanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectFinanceController {
 public function member(Request $r,int $project,ProjectFinanceService $s){return response()->json($s->ownerSummary($r->user(),GameProject::findOrFail($project)));}
 public function projects(Request $r,ProjectFinanceService $s){$s->requireStaff($r->user());return response()->json(['projects'=>GameProject::orderBy('title')->get(['id','title']),'can_post'=>$r->user()->isAdmin(),'demo'=>app(\App\Services\MarketService::class)->demo()]);}
 public function detail(Request $r,int $project,ProjectFinanceService $s){
  $s->requireStaff($r->user());$p=GameProject::findOrFail($project);$d=$r->validate(['state'=>'nullable|in:draft,posted,rejected','exit_state'=>'nullable|in:submitted,under_review,declined,withdrawn']);
  $q=DB::table('project_finance_entries as e')->join('users as u','u.id','=','e.created_by')->leftJoin('users as reviewer','reviewer.id','=','e.reviewed_by')->where('e.game_project_id',$p->id)->select('e.*','u.name as creator','reviewer.name as reviewer')->selectSub(DB::table('project_finance_entries as rev')->select('rev.id')->whereColumn('rev.reverses_id','e.id')->limit(1),'reversed_by_id');if(!empty($d['state']))$q->where('e.state',$d['state']);
  $x=DB::table('project_exit_requests as x')->join('users as u','u.id','=','x.user_id')->where('x.game_project_id',$p->id)->select('x.*','u.name');if(!empty($d['exit_state']))$x->where('x.state',$d['exit_state']);
  return response()->json(['project'=>['id'=>$p->id,'title'=>$p->title],'totals'=>$s->totals($p),'entries'=>$q->orderByDesc('e.id')->paginate(20),'exits'=>$x->orderByDesc('x.id')->paginate(20,['*'],'exit_page'),'categories'=>ProjectFinanceService::CATEGORIES,'can_post'=>$r->user()->isAdmin(),'settlement_enabled'=>false]);
 }
 public function scenario(Request $r,int $project,ProjectFinanceService $s){
  $s->requireStaff($r->user());$d=$r->validate(['reserve_bps'=>'required|integer|min:0|max:10000','hivad_bps'=>'required|integer|min:0|max:10000']);
  return response()->json($s->locked($project,function($p)use($d,$s){
   $stakes=$p->investments()->where('status','committed')->selectRaw('user_id,SUM(amount) AS stake')->groupBy('user_id')->pluck('stake','user_id')->map(fn($n)=>(int)$n)->all();
   $scenario=\App\Services\FinanceScenario::calculate($s->totals($p)['operating_result'],$stakes,(int)$d['reserve_bps'],(int)$d['hivad_bps']);$names=\App\Models\User::whereIn('id',array_keys($stakes))->pluck('name','id');$scenario['allocations']=collect($scenario['allocations'])->map(fn($n,$id)=>['user_id'=>$id,'name'=>$names[$id]??'عضو','contribution'=>$stakes[$id],'amount'=>$n])->values();return $scenario;
  }));
 }
 public function draft(Request $r,int $project,ProjectFinanceService $s){$d=$r->validate(['kind'=>'required|in:revenue,expense','category'=>'required|string|max:32','amount'=>'required|integer|min:1|max:1000000000000','occurred_on'=>'required|date_format:Y-m-d|before_or_equal:today','reference'=>'required|string|max:100','description'=>'required|string|max:500','request_key'=>'required|uuid']);return response()->json(['id'=>$s->draft($r->user(),$project,$d)],201);}
 public function review(Request $r,int $project,int $entry,ProjectFinanceService $s){$d=$r->validate(['action'=>'required|in:post,reject','reason'=>'required|string|max:500']);$s->review($r->user(),$project,$entry,$d['action'],$d['reason']);return response()->json(['ok'=>true]);}
 public function reverse(Request $r,int $project,int $entry,ProjectFinanceService $s){$d=$r->validate(['reason'=>'required|string|max:500','request_key'=>'required|uuid']);return response()->json(['id'=>$s->reverse($r->user(),$project,$entry,$d['reason'],$d['request_key'])],201);}
 public function exitRequest(Request $r,int $project,ProjectFinanceService $s){$d=$r->validate(['requested_amount'=>'required|integer|min:1|max:1000000000000','reason'=>'nullable|string|max:500','request_key'=>'required|uuid','confirm'=>'accepted']);unset($d['confirm']);return response()->json(['id'=>$s->requestExit($r->user(),$project,$d)],201);}
 public function cancelExit(Request $r,int $project,int $exit,ProjectFinanceService $s){$s->cancelExit($r->user(),$project,$exit);return response()->json(['ok'=>true]);}
 public function reviewExit(Request $r,int $project,int $exit,ProjectFinanceService $s){$d=$r->validate(['state'=>'required|in:under_review,declined','reason'=>'required|string|max:500']);$s->reviewExit($r->user(),$project,$exit,$d['state'],$d['reason']);return response()->json(['ok'=>true]);}
}
