<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ExperienceService {
 public const WEIGHTS=['lesson'=>10,'exam'=>50,'vote'=>30,'peer'=>15,'test'=>40];
 public const LEVELS=[0,40,100,180,300,450,650,900];
 public function __construct(private ClubService $club){}
 public function rules():array{
  $r=DB::table('xp_rules')->find(1);
  return ['weights'=>$r?json_decode($r->weights,true):self::WEIGHTS,
          'thresholds'=>$r?json_decode($r->thresholds,true):self::LEVELS];
 }
 // Count a lesson, qualification, council, distinct helpful peer or reviewed build only once.
 private function sources():array{
  return [
   'lesson'=>[DB::table('academy_progress'),'user_id','lesson_id','completed_at'],
   'exam'=>[DB::table('academy_attempts')->where('status','approved')->whereNotNull('reviewed_at'),'user_id','user_id','reviewed_at'],
   'vote'=>[DB::query()->fromSub(DB::table('council_ballots')->select('user_id','council_id')->union(DB::table('question_ballots')->select('user_id','council_id')),'b')->join('stage_councils as c','c.id','=','b.council_id')
    ->join('project_stages as s','s.id','=','c.project_stage_id')->where('c.status','completed')->where('s.status','completed'),
    'b.user_id','b.council_id','s.updated_at'],
   'peer'=>[$this->club->peers(),'m.user_id','r.user_id','s.updated_at'],
   'test'=>[DB::table('play_feedback')->whereIn('state',['accepted','fixed']),'user_id','build_id','created_at']
  ];
 }
 public static function grade(int $total,array $steps):int{
  return count(array_filter($steps,fn($minimum)=>$minimum<=$total));
 }
 public function profile(User $u,?int $frame=null):array{
  return DB::transaction(function()use($u,$frame){
   $user=User::whereKey($u->id)->lockForUpdate()->firstOrFail();
   abort_unless($user->active&&$user->role==='member',403);
   $rules=$this->rules();$counts=[];$total=0;
   foreach($this->sources() as $key=>[$q,$uid,$unit]){
    $counts[$key]=$q->where($uid,$u->id)->distinct()->count($unit);
    $total+=$counts[$key]*$rules['weights'][$key];
   }
   $grade=self::grade($total,$rules['thresholds']);
   $old=DB::table('xp_profiles')->where('user_id',$u->id)->first();
   if($frame!==null)abort_if($frame>$grade,422,'این قاب هنوز باز نشده است.');
   $frame=$frame??min($grade,$old->frame??1);
   if(!$old||$old->points!=$total||$old->frame!=$frame){
    DB::table('xp_profiles')->updateOrInsert(['user_id'=>$u->id],['points'=>$total,'frame'=>$frame,'updated_at'=>now(),'created_at'=>$old?->created_at??now()]);
   }
   return $rules+compact('grade','total','counts','frame')+['training'=>(bool)(DB::table('membership_orders')->where('user_id',$user->id)->where('snapshot->training',true)->exists()),'market'=>$user->membership_level==2];
  });
 }
 public function season():array{
  $from=now()->startOfQuarter();$until=$from->copy()->addQuarter();
  $weights=$this->rules()['weights'];$scores=null;
  foreach($this->sources() as $key=>[$q,$uid,$unit,$date]){
   $first=$q->selectRaw("$uid as xp_user, MIN($date) as earned")->groupBy(...array_unique([$uid,$unit]));
   $points=DB::query()->fromSub($first,'activity')->where('earned','>=',$from)->where('earned','<',$until)
    ->selectRaw('xp_user, COUNT(*) * ? as points',[(int)$weights[$key]])->groupBy('xp_user');
   if($scores)$scores->unionAll($points);else $scores=$points;
  }
  $rows=DB::query()->fromSub($scores,'xp')->join('club_profiles as cp','cp.user_id','=','xp.xp_user')
   ->join('users as u','u.id','=','xp.xp_user')->where('cp.visible',true)->whereNotNull('cp.alias')
   ->where('u.active',true)->where('u.role','member')->where('u.membership_level',2)
   ->selectRaw('cp.alias, SUM(xp.points) as total')->groupBy('cp.alias')->havingRaw('SUM(xp.points)>0')
   ->orderByDesc('total')->orderBy('cp.alias')->limit(30)->get();
  return ['from'=>$from->toIso8601String(),'until'=>$until->subSecond()->toIso8601String(),'rows'=>$rows];
 }
}
