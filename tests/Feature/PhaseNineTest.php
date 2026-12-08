<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage,StageMembership};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseNineTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array{
  $this->seed(DemoSeeder::class);
  $p=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();
  $users=User::whereIn('mobile',array_map(fn($n)=>'091200000'.$n,range(21,28)))->orderBy('mobile')->get();
  return [$p,$s,$users,User::where('mobile','09120000004')->firstOrFail(),User::where('mobile','09120000001')->firstOrFail(),User::where('mobile','09120000005')->firstOrFail()];
 }
 private function activeStage(ProjectStage $s,$users):void{
  foreach($users as $u)StageMembership::updateOrCreate(['project_stage_id'=>$s->id,'user_id'=>$u->id],['status'=>'active','entry_amount'=>0,'joined_at'=>now()]);
 }
 private function message(ProjectStage $s,User $u):int{return DB::table('stage_messages')->insertGetId(['project_stage_id'=>$s->id,'user_id'=>$u->id,'request_key'=>(string)Str::uuid(),'body'=>'پیشنهاد آزمایشی','created_at'=>now(),'updated_at'=>now()]);}
 private function helpful(int $msg,User $u):void{DB::table('stage_message_reactions')->insert(['stage_message_id'=>$msg,'user_id'=>$u->id,'reaction'=>'helpful','created_at'=>now(),'updated_at'=>now()]);}
 public function test_badges_are_private_and_not_earned_by_spending():void{
  [$p,$s,$users,$learner,$admin,$outsider]=$this->fixture();
  $this->actingAs($learner)->getJson('/api/v1/club')->assertOk()->assertJsonPath('badges.0.earned',false)->assertJsonPath('rank_enabled',false);
  $this->getJson('/api/v1/club/leaderboard')->assertForbidden();
  $this->actingAs($users[0])->getJson('/api/v1/club')->assertJsonPath('badges.0.earned',true)->assertJsonPath('badges.1.earned',true)->assertJsonPath('badges.2.earned',false)->assertJsonPath('badges.3.earned',false)->assertJsonPath('stats.distinct_helpful_peers',0);
  $this->getJson('/api/v1/projects/'.$p->id.'/club')->assertOk()->assertJsonPath('badges.0.earned',false);
  $this->actingAs($outsider)->getJson('/api/v1/projects/'.$p->id.'/club')->assertForbidden();
  $this->actingAs($admin)->getJson('/api/v1/admin/club')->assertOk()->assertJsonPath('rules.financial_weight',false);
 }
 public function test_completed_stages_count_and_votes_are_not_exposed_until_completion():void{
  [$p,$s,$users]=$this->fixture();$this->activeStage($s,$users);
  $s->update(['status'=>'voting']);
  $c=DB::table('stage_councils')->insertGetId(['project_stage_id'=>$s->id,'starts_at'=>now(),'ends_at'=>now()->addDays(4),'status'=>'running','created_at'=>now(),'updated_at'=>now()]);
  DB::table('council_ballots')->insert(['council_id'=>$c,'user_id'=>$users[0]->id,'stage_option_id'=>$s->options()->firstOrFail()->id,'round'=>1,'created_at'=>now(),'updated_at'=>now()]);
  $this->actingAs($users[0])->getJson('/api/v1/club')->assertJsonPath('stats.completed_councils',0)->assertJsonPath('stats.completed_stages',0);
  DB::table('stage_councils')->where('id',$c)->update(['status'=>'completed']);$s->update(['status'=>'completed']);
  $this->getJson('/api/v1/club')->assertJsonPath('stats.completed_councils',1)->assertJsonPath('stats.completed_stages',1)->assertJsonPath('badges.2.earned',true)->assertJsonPath('badges.3.earned',true);
 }
 public function test_ranking_opt_in_distinct_peers_and_moderation():void{
  [$p,$s,$users,$learner]=$this->fixture();$this->activeStage($s,$users);
  $m=$this->message($s,$users[0]);$m2=$this->message($s,$users[0]);
  foreach([1,2,3] as $i)$this->helpful($m,$users[$i]);$this->helpful($m2,$users[1]);
  $this->actingAs($users[0])->putJson('/api/v1/club/visibility',['visible'=>true,'alias'=>'سازنده اول'])->assertUnprocessable();
  $this->putJson('/api/v1/club/visibility',['visible'=>true,'alias'=>'سازنده اول','confirm'=>true])->assertOk();
  $this->getJson('/api/v1/club/leaderboard')->assertJsonCount(0,'entries');
  $s->update(['status'=>'completed']);
  $this->getJson('/api/v1/club')->assertJsonPath('stats.distinct_helpful_peers',3)->assertJsonPath('badges.4.earned',true);
  $this->actingAs($users[1])->getJson('/api/v1/club/leaderboard')->assertJsonCount(1,'entries')->assertJsonPath('entries.0.alias','سازنده اول')->assertJsonPath('entries.0.score',3)->assertJsonMissingPath('entries.0.user_id')->assertJsonMissingPath('entries.0.amount');
  $this->putJson('/api/v1/club/visibility',['visible'=>true,'alias'=>'سازنده اول','confirm'=>true])->assertUnprocessable();
  DB::table('stage_messages')->where('id',$m)->update(['hidden_at'=>now()]);
  $this->getJson('/api/v1/club/leaderboard')->assertJsonCount(0,'entries');
  DB::table('stage_messages')->where('id',$m)->update(['hidden_at'=>null]);
  $this->actingAs($users[0])->putJson('/api/v1/club/visibility',['visible'=>false])->assertOk()->assertJsonPath('visible',false);
  $this->actingAs($users[1])->getJson('/api/v1/club/leaderboard')->assertJsonCount(0,'entries');
  $this->actingAs($learner)->putJson('/api/v1/club/visibility',['visible'=>true,'alias'=>'نام دیگر','confirm'=>true])->assertForbidden();
 }
 public function test_inactive_or_nonmember_reviewers_do_not_count():void{
  [$p,$s,$users,$learner,$admin]=$this->fixture();$this->activeStage($s,$users);$s->update(['status'=>'completed']);
  $m=$this->message($s,$users[0]);$this->helpful($m,$users[1]);$this->helpful($m,$users[2]);$this->helpful($m,$users[3]);$this->helpful($m,$admin);$this->helpful($m,$users[0]);
  $users[3]->update(['active'=>false]);
  $this->actingAs($users[0])->getJson('/api/v1/club')->assertJsonPath('stats.distinct_helpful_peers',2)->assertJsonPath('badges.4.earned',false);
 }
}
