<?php
namespace App\Services;
use App\Models\{User,GameProject,ProjectStage};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClubService {
 public function __construct(private AcademyService $academy,private ProjectFinanceService $finance){}
 // Only visible messages from completed stages and distinct eligible peers count.
 // No financial amounts, vote choices, number of investments or spending enter rankings.
 public function peers(){
  return DB::table('stage_message_reactions as r')
   ->join('stage_messages as m','m.id','=','r.stage_message_id')
   ->join('project_stages as s','s.id','=','m.project_stage_id')
   ->join('users as reviewer','reviewer.id','=','r.user_id')
   ->join('stage_memberships as rm',function($j){$j->on('rm.project_stage_id','=','s.id')->on('rm.user_id','=','r.user_id');})
   ->join('stage_memberships as am',function($j){$j->on('am.project_stage_id','=','s.id')->on('am.user_id','=','m.user_id');})
   ->where('s.status','completed')->whereNull('m.hidden_at')->where('r.reaction','helpful')
   ->whereColumn('r.user_id','!=','m.user_id')->where('reviewer.active',true)->where('reviewer.role','member')
   ->where('reviewer.membership_level',2)->where('rm.status','active')->where('am.status','active')
   ->whereExists(fn($q)=>$q->selectRaw('1')->from('academy_attempts as aa')->whereColumn('aa.user_id','reviewer.id')->where('aa.status','approved'))
   ->whereExists(fn($q)=>$q->selectRaw('1')->from('membership_orders as mo')->whereColumn('mo.user_id','reviewer.id')->where('mo.snapshot->market',true));
 }
 private function stageCount(User $u,?int $project=null):int{
  $q=DB::table('stage_memberships as m')->join('project_stages as s','s.id','=','m.project_stage_id')->where('m.user_id',$u->id)->where('m.status','active')->where('s.status','completed');
  if($project!==null)$q->where('s.game_project_id',$project);return $q->count();
 }
 private function voteCount(User $u,?int $project=null):int{
  $q=DB::query()->fromSub(DB::table('council_ballots')->select('user_id','council_id')->union(DB::table('question_ballots')->select('user_id','council_id')),'b')->join('stage_councils as c','c.id','=','b.council_id')->join('project_stages as s','s.id','=','c.project_stage_id')->where('b.user_id',$u->id)->where('c.status','completed')->where('s.status','completed');
  if($project!==null)$q->where('s.game_project_id',$project);return $q->distinct()->count('b.council_id');
 }
 private function counts(User $u,?int $project=null):array{
  $q=$this->peers()->where('m.user_id',$u->id);if($project!==null)$q->where('s.game_project_id',$project);
  return ['completed_stages'=>$this->stageCount($u,$project),'completed_councils'=>$this->voteCount($u,$project),'distinct_helpful_peers'=>$q->distinct()->count('r.user_id')];
 }
 private function badge(string $code,string $title,string $description,bool $earned):array{return compact('code','title','description','earned');}
 public function personal(User $u):array{
  $this->academy->assertMember($u);$c=$this->counts($u);$approved=$this->academy->approved($u);$eligible=$this->academy->marketAccess($u);
  $profile=DB::table('club_profiles')->where('user_id',$u->id)->first();
  $badges=[
   $this->badge('qualified','نشان شایستگی','تأیید واقعی ارزیابی آکادمی',$approved),
   $this->badge('verified','سازنده تأییدشده','احراز صلاحیت ورود به جامعه سازندگان',$eligible),
   $this->badge('voice','صدای سازنده','مشارکت در رأی‌گیری یک شورای تکمیل‌شده',$c['completed_councils']>=1),
   $this->badge('milestone','همراه ساخت','همراهی فعال تا تکمیل یک مرحله بازی',$c['completed_stages']>=1),
   $this->badge('helpful','هم‌فکر ارزشمند','بازخورد مفید از دست‌کم سه عضو متمایز در مراحل تکمیل‌شده',$c['distinct_helpful_peers']>=3),
   $this->badge('experienced','سازنده باتجربه','همراهی فعال تا تکمیل سه مرحله بازی',$c['completed_stages']>=3)
  ];
  return ['eligible'=>$eligible,'badges'=>$badges,'stats'=>$c,'profile'=>['alias'=>$profile?->alias,'visible'=>(bool)($profile?->visible??false)],'rank_enabled'=>$eligible];
 }
 public function project(User $u,GameProject $p):array{
  $this->finance->requireOwner($u,$p);$c=$this->counts($u,$p->id);
  return ['stats'=>$c,'badges'=>[
   $this->badge('voice','صدای این بازی','رأی در یک شورای تکمیل‌شده این بازی',$c['completed_councils']>0),
   $this->badge('milestone','همراه این بازی','همراهی فعال تا تکمیل یک مرحله این بازی',$c['completed_stages']>0),
   $this->badge('helpful','هم‌فکر این بازی','بازخورد مفید سه عضو متمایز در مراحل تکمیل‌شده این بازی',$c['distinct_helpful_peers']>=3)
  ]];
 }
 public function visibility(User $u,bool $visible,?string $alias):array{
  $this->academy->assertMember($u);if($visible)abort_unless($this->academy->marketAccess($u),403);
  return DB::transaction(function()use($u,$visible,$alias){
   $fresh=User::whereKey($u->id)->lockForUpdate()->firstOrFail();$this->academy->assertMember($fresh);
   if($visible)abort_unless($this->academy->marketAccess($fresh),403);
   $old=DB::table('club_profiles')->where('user_id',$u->id)->first();
   if(!$visible){if($old)DB::table('club_profiles')->where('user_id',$u->id)->update(['visible'=>false,'alias'=>null,'updated_at'=>now()]);return ['alias'=>null,'visible'=>false];}
   $alias=trim((string)$alias);
   if(!preg_match('/\A[\p{L}][\p{L}\p{N} _-]{2,39}\z/u',$alias)||preg_match('/\d{5,}/u',$alias))throw ValidationException::withMessages(['alias'=>'نام نمایشی ۳ تا ۴۰ نویسه، بدون شماره تماس وارد کنید.']);
   if(DB::table('club_profiles')->where('alias',$alias)->where('user_id','!=',$u->id)->exists())throw ValidationException::withMessages(['alias'=>'این نام نمایشی در دسترس نیست.']);
   try{DB::table('club_profiles')->updateOrInsert(['user_id'=>$u->id],['alias'=>$alias,'visible'=>true,'updated_at'=>now(),'created_at'=>$old?->created_at??now()]);}
   catch(\Illuminate\Database\QueryException $e){if($e->getCode()==='23000')throw ValidationException::withMessages(['alias'=>'این نام نمایشی در دسترس نیست.']);throw $e;}
   return ['alias'=>$alias,'visible'=>true];
  });
 }
 public function leaderboard(User $u):array{
  abort_unless($this->academy->marketAccess($u),403);
  $scores=$this->peers()->selectRaw('m.user_id, COUNT(DISTINCT r.user_id) AS score')->groupBy('m.user_id');
  $rows=DB::table('club_profiles as cp')->join('users as u','u.id','=','cp.user_id')->joinSub($scores,'scores',fn($j)=>$j->on('scores.user_id','=','u.id'))
   ->where('cp.visible',true)->whereNotNull('cp.alias')->where('u.active',true)->where('u.role','member')->where('u.membership_level',2)
   ->whereExists(fn($q)=>$q->selectRaw('1')->from('academy_attempts as a')->whereColumn('a.user_id','u.id')->where('a.status','approved'))
   ->whereExists(fn($q)=>$q->selectRaw('1')->from('membership_orders as o')->whereColumn('o.user_id','u.id')->where('o.snapshot->market',true))
   ->where('scores.score','>=',3)->orderByDesc('scores.score')->orderBy('cp.alias')->limit(30)->get(['cp.alias','scores.score']);
  $rank=0;$previous=null;$position=0;
  return ['entries'=>$rows->map(function($r)use(&$rank,&$previous,&$position){$position++;$score=(int)$r->score;if($score!==$previous)$rank=$position;$previous=$score;return ['alias'=>$r->alias,'score'=>$score,'rank'=>$rank];}),'minimum_peers'=>3,'scope'=>'completed_stages'];
 }
 public function overview(User $u):array{
  abort_unless($u->active&&$u->isAdmin(),403);
  return ['opted_in'=>DB::table('club_profiles')->where('visible',true)->count(),'profiles'=>DB::table('club_profiles')->count(),'rules'=>['ranking'=>'distinct_helpful_peers','minimum_peers'=>3,'completed_only'=>true,'financial_weight'=>false]];
 }
}
