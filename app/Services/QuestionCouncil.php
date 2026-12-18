<?php
namespace App\Services;
use App\Models\{GameProject,ProjectStage,User,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class QuestionCouncil {
 private static function fail(string $message):never{throw ValidationException::withMessages(['questions'=>$message]);}
 public static function questions(ProjectStage $s){return DB::table('stage_questions')->where('project_stage_id',$s->id)->orderBy('position')->orderBy('id');}
 public static function has(ProjectStage $s):bool{return self::questions($s)->exists();}
 public static function save(User $u,int $stage,?int $id,?array $data,bool $confirmed=false):void{
  abort_unless($u->active&&$u->isAdmin(),403);
  DB::transaction(function()use($u,$stage,$id,$data,$confirmed){
   $initial=ProjectStage::findOrFail($stage);$p=GameProject::whereKey($initial->game_project_id)->lockForUpdate()->firstOrFail();$s=ProjectStage::whereKey($stage)->lockForUpdate()->firstOrFail();
   $reviewed=StageService::contentReviewed($s);
   if(!$s->rules['decision'])self::fail('این سطح سؤال رأی‌گیری ندارد.');
   if($reviewed&&!$confirmed)self::fail('هشدار ویرایش پس از باز شدن ورود را تأیید کنید.');
   if($reviewed&&$data===null)self::fail('پس از باز شدن ورود، حذف سؤال مجاز نیست.');
   if(StageService::ballotStarted($s)){
    if(!$id)self::fail('پس از شروع شورا نمی‌توان سؤال جدید اضافه کرد.');
    $data=array_intersect_key($data,array_flip(['title','description']));
   }
   if($id&&!self::questions($s)->where('id',$id)->exists())abort(404);
   if(is_array($data)&&array_key_exists('default_option_ids',$data)){
    $defaults=array_map('intval',$data['default_option_ids']);
    if($defaults&&(!$id||count($defaults)!==(int)$data['winner_count']||array_diff($defaults,self::optionIds($s,$id)))){
     self::fail('به تعداد برنده‌ها، از گزینه‌های تأییدشدهٔ همین سؤال پیش‌فرض تعیین کنید.');
    }
    $data['default_option_ids']=$defaults?json_encode($defaults,JSON_THROW_ON_ERROR):null;
   }
   if($data===null){if($s->options()->where('stage_question_id',$id)->exists())self::fail('ابتدا گزینه‌های این سؤال را منتقل یا حذف کنید.');self::questions($s)->where('id',$id)->delete();}
   elseif($id){self::questions($s)->where('id',$id)->update($data+['updated_at'=>now()]);}
   else{if(self::questions($s)->count()>=20)self::fail('حداکثر ۲۰ سؤال مجاز است.');$id=DB::table('stage_questions')->insertGetId($data+['project_stage_id'=>$stage,'created_at'=>now(),'updated_at'=>now()]);}
   AuditLog::create(['actor_id'=>$u->id,'action'=>'council.question_changed','metadata'=>['stage_id'=>$stage,'question_id'=>$id,'deleted'=>$data===null,'confirmed_live_edit'=>$reviewed]]);
  },3);
 }
 public static function maximumOptionCost($questions,$options):int{
  $approved=$options->where('approved',true);
  if($questions->isEmpty())return (int)$approved->max('cost');
  $byQuestion=$approved->groupBy('stage_question_id');
  return (int)$questions->sum(fn($question)=>$byQuestion->get($question->id,collect())
   ->sortByDesc('cost')->take($question->winner_count)->sum('cost'));
 }
 public static function validateProjectBudget(GameProject $p):void{
    $budget=$p->stages()->with('options')->get()->sum(fn($level)=>$level->rules['decision']
     ? QuestionCouncil::maximumOptionCost(QuestionCouncil::questions($level)->get(),$level->options) : 0);
    if($budget>$p->capacity)self::fail('جمع بیشترین هزینهٔ ممکن گزینه‌های برنده در سطح‌ها از ظرفیت کل بازی بیشتر است.');
 }
 public static function validateReady(ProjectStage $s):void{
  $questions=self::questions($s)->get();
  if($questions->isEmpty()){
   $count=$s->options()->where('approved',true)->count();
   if($count<2)self::fail('این سطح '.$count.' گزینهٔ تأییدشده دارد. در «سؤال‌ها و گزینه‌ها» دست‌کم ۲ گزینه را تأیید کنید.');
   return;
  }
  if($s->options()->where('approved',true)->whereNull('stage_question_id')->exists())self::fail('تمام گزینه‌های تأییدشده باید به یک سؤال تعلق داشته باشند.');
  foreach($questions as $q){$options=$s->options()->where('stage_question_id',$q->id)->where('approved',true);$count=(clone $options)->count();
   $defaults=self::decode($q->default_option_ids??null);
   if($defaults&&(count($defaults)!==(int)$q->winner_count||array_diff($defaults,self::optionIds($s,(int)$q->id))))self::fail('گزینه‌های پیش‌فرض سؤال «'.$q->title.'» را دوباره تعیین کنید.');
   $required=max(2,$q->winner_count,$q->max_choices);
   if($count<$required)self::fail('سؤال «'.$q->title.'» '.$count.' گزینهٔ تأییدشده دارد و دست‌کم '.$required.' گزینه لازم است. در «سؤال‌ها و گزینه‌ها ← مدیریت گزینه‌ها» گزینه‌های همین سؤال را تأیید کنید.');
  }
 }
 public static function optionIds(ProjectStage $s,int $qid):array{return $s->options()->where('stage_question_id',$qid)->where('approved',true)->orderBy('id')->pluck('id')->map(fn($v)=>(int)$v)->all();}
 public static function decode($v):array{return $v?json_decode($v,true,512,JSON_THROW_ON_ERROR):[];}
 public static function prior($c):array{return self::decode($c->result)['questions']??[];}
 public static function allowed($c,ProjectStage $s,int $qid,int $round):array{
  if($round===2)return self::prior($c)[$qid]['runoff_ids']??[];
  return self::optionIds($s,$qid);
 }
 public static function ballot($c,int $qid,int $uid,int $round):array{return self::decode(DB::table('question_ballots')->where(['council_id'=>$c->id,'stage_question_id'=>$qid,'user_id'=>$uid,'round'=>$round])->value('option_ids'));}
 public static function cast($c,ProjectStage $s,User $u,int $qid,array $ids,int $round):void{
  $q=self::questions($s)->where('id',$qid)->first();if(!$q)self::fail('سؤال معتبر نیست.');
  $allowed=self::allowed($c,$s,$qid,$round);$ids=array_map('intval',$ids);
  if(!$allowed||count($ids)>$q->max_choices||count($ids)!==count(array_unique($ids))||array_diff($ids,$allowed))self::fail('تعداد یا گزینه‌های انتخاب‌شده معتبر نیستند.');
  $where=['council_id'=>$c->id,'stage_question_id'=>$qid,'user_id'=>$u->id,'round'=>$round];
  if(!$ids){DB::table('question_ballots')->where($where)->delete();return;}
  DB::table('question_ballots')->updateOrInsert($where,['option_ids'=>json_encode(array_values($ids),JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
 }
 public static function tally($c,ProjectStage $s,int $qid,int $round,array $stakes):array{
  $ids=self::allowed($c,$s,$qid,$round);$votes=DB::table('question_ballots')->where(['council_id'=>$c->id,'stage_question_id'=>$qid,'round'=>$round])->pluck('option_ids','user_id');
  $scores=CouncilMath::multiScores($stakes,$votes->map(fn($v)=>self::decode($v))->all(),$ids);
  return ['scores'=>$scores,'voters'=>$votes->keys()->filter(fn($uid)=>isset($stakes[$uid]))->count()];
 }
 public static function lowTurnoutWinners(array $scores,int $need,array $defaults):array{
  $keys=array_keys($scores);$cut=$scores[$keys[$need-1]]['score'];
  $next=$scores[$keys[$need]]['score']??null;
  if($cut>0&&($next===null||$cut-$next>1e-9))return [array_slice($keys,0,$need),'leading_votes'];
  $clear=array_values(array_filter($keys,fn($key)=>$scores[$key]['score']>$cut+1e-9));
  $remaining=array_values(array_diff(array_intersect($defaults,$keys),$clear));
  $ordered=array_values(array_unique(array_merge($remaining,array_diff($keys,$clear))));
  $selected=array_slice($ordered,0,$need-count($clear));
  return [array_merge($clear,$selected),count($remaining)<count($selected)?'approved_order':($cut>0?'default_tie':'default_no_votes')];
 }
 public static function results($c,ProjectStage $s,int $round,array $stakes):array{
  $rows=$round===2?self::prior($c):[];
  $required=TeamPilot::quorum($s->project);
  foreach(self::questions($s)->get() as $q){
   $qid=(int)$q->id;$prev=$rows[$qid]??[];
   if($round===2&&empty($prev['runoff_ids']))continue;
   $t=self::tally($c,$s,$qid,$round,$stakes);$scores=$t['scores'];$keys=array_keys($scores);
   $need=$round===2?(int)$prev['needed']:(int)$q->winner_count;
   $fixed=$round===2?$prev['winner_ids']:[];
   $row=['question_id'=>$qid,'title'=>$q->title,'round'=>$round,'scores'=>$scores,'voters'=>$t['voters'],'winner_ids'=>$fixed,'winner_rounds'=>$prev['winner_rounds']??[]];
   if($round===2)$row['round1_scores']=$prev['scores'];
   if($t['voters']<$required&&count($keys)>=$need){
    $defaults=self::decode($q->default_option_ids??null);
    [$selected,$reason]=self::lowTurnoutWinners($scores,$need,$defaults);
    if(count($selected)===$need){
     $row['winner_ids']=array_merge($fixed,$selected);
     foreach($selected as $oid)$row['winner_rounds'][$oid]=$round;
     $row['fallback_reason']=$t['voters']>0&&$reason==='default_no_votes'?'default_unfilled':$reason;
     $rows[$qid]=$row;continue;
    }
   }
   if($t['voters']<$required||count($keys)<$need){$row['blocked']=true;$rows[$qid]=$row;continue;}
   $cut=$scores[$keys[$need-1]]['score'];$next=$scores[$keys[$need]]['score']??null;
   $gap=$next===null?INF:$cut-$next;
   if(($round===1&&$gap<2)||($round===2&&abs($gap)<1e-9)){
    $clear=array_values(array_filter(array_slice($keys,0,$need),fn($k)=>$scores[$k]['score']>$cut+($round===1?2-1e-9:1e-9)));
    foreach($clear as $k)$row['winner_rounds'][$k]=$round;
    $row['winner_ids']=array_merge($fixed,$clear);$row['needed']=$need-count($clear);
    $row[$round===1?'runoff_ids':'tie_ids']=array_values(array_filter($keys,fn($k)=>!in_array($k,$clear,true)&&($round===1?($scores[$k]['score']>=$cut-2+1e-9):abs($scores[$k]['score']-$cut)<1e-9)));
   }else{foreach(array_slice($keys,0,$need) as $k){$row['winner_ids'][]=$k;$row['winner_rounds'][$k]=$round;}}
   $rows[$qid]=$row;
  }
  return $rows;
 }
 public static function namedVoters(array $choices):array{
  if(!$choices)return [];
  $names=User::whereIn('id',array_keys($choices))->orderBy('name')->orderBy('id')->pluck('name','id');
  $voters=[];
  foreach($names as $id=>$name){
   foreach($choices[$id] as $option)$voters[$option][]=['id'=>(int)$id,'name'=>$name];
  }
  return $voters;
 }
 public static function view($c,ProjectStage $s,User $u,string $phase,?int $supportRound,array $stakes,int $round):array{
  $prior=self::prior($c);$completed=$c->status==='completed';
  // Custom turns use rounds 3 and up, followed by the final (1) and runoff (2).
  $order=fn(int $number):int=>match($number){1=>PHP_INT_MAX-1,2=>PHP_INT_MAX,default=>$number};
  $ownBallots=DB::table('question_ballots')->where('council_id',$c->id)->where('user_id',$u->id)
   ->get(['stage_question_id','round','option_ids'])->groupBy('stage_question_id');
  return self::questions($s)->get()->map(function($q)use($c,$s,$phase,$supportRound,$stakes,$round,$prior,$completed,$ownBallots,$order){
   $qid=(int)$q->id;$row=$prior[$qid]??[];$r=$completed||$phase==='tie_break'||$c->status==='blocked'?(int)($row['round']??1):$round;
   if($round===2&&in_array($phase,['runoff','runoff_due'],true)&&empty($row['runoff_ids']))$r=1;
   $allowed=self::allowed($c,$s,$qid,$r);if($completed||$phase==='tie_break'||$c->status==='blocked')$allowed=self::optionIds($s,$qid);
   $visible=$supportRound!==null&&$q->visibility==='public'&&($phase!=='runoff'||!empty($row['runoff_ids']));
   $scores=[];$rank=[];$voters=[];
   if($visible){
    $choices=DB::table('question_ballots')->where(['council_id'=>$c->id,'stage_question_id'=>$qid,'round'=>$supportRound])
     ->whereIn('user_id',array_keys($stakes))->pluck('option_ids','user_id');
    $voters=self::namedVoters($choices->map(fn($ids)=>self::decode($ids))->all());
    foreach(self::tally($c,$s,$qid,$supportRound,$stakes)['scores'] as $oid=>$score){$rank[]=(int)$oid;$scores[$oid]=$score['score'];}
   }
   $ballots=$ownBallots->get($qid,collect());
   $own=self::decode($ballots->firstWhere('round',$r)?->option_ids);
   $previous=$completed?null:$ballots->filter(fn($ballot)=>$order((int)$ballot->round)<$order($r))
    ->sortByDesc(fn($ballot)=>$order((int)$ballot->round))->first();
   return array_replace((array)$q,['default_option_ids'=>self::decode($q->default_option_ids??null)])+['own_choices'=>$own,'previous_choices'=>self::decode($previous?->option_ids),'allowed_ids'=>$allowed,'public_support'=>$scores,'public_voters'=>$voters,'rank_order'=>$rank,'vote_public'=>$visible,'can_answer'=>$phase!=='runoff'||!empty($row['runoff_ids']),'result'=>in_array($c->status,['completed','blocked','tie_break'],true)?$row:null];
  })->values()->all();
 }
 public static function answered($c,ProjectStage $s,int $uid,int $round):bool{
  foreach(self::questions($s)->get() as $q){if($round===2&&!self::allowed($c,$s,$q->id,2))continue;if(!self::ballot($c,$q->id,$uid,$round))return false;}return true;
 }
}
