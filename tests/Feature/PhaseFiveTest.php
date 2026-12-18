<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage,GameInvestment,WalletEntry};
use App\Services\{StageService,CouncilService};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseFiveTest extends TestCase {
 use RefreshDatabase;
 private function setupCouncil(int $count=8,bool $compact=false,?array $steps=null,bool $questions=false):array {
  $this->seed(DemoSeeder::class);$a=User::where('mobile','09120000001')->firstOrFail();$p=GameProject::where('code','demo-stage-lab')->firstOrFail();$s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();
  $users=User::whereIn('mobile',array_map(fn($n)=>'091200000'.$n,range(21,28)))->orderBy('mobile')->get();$stage=app(StageService::class);if($compact)$s->update(['rules'=>array_merge($s->rules,['flow_mode'=>'compact','council_hours'=>48])]);if($steps!==null)$s->update(['rules'=>array_merge($s->rules,['flow_mode'=>'compact','council_hours'=>(int)ceil(CouncilService::decisionMinutes($steps)/60),'decision_steps'=>$steps])]);if($questions){$q1=DB::table('stage_questions')->insertGetId(['project_stage_id'=>$s->id,'title'=>'ظاهر','max_choices'=>2,'winner_count'=>2,'position'=>1,'visibility'=>'public']);$q2=DB::table('stage_questions')->insertGetId(['project_stage_id'=>$s->id,'title'=>'امکانات','max_choices'=>1,'winner_count'=>1,'position'=>2,'visibility'=>'secret']);$s->options()->update(['stage_question_id'=>$q1,'cost'=>0]);foreach(['آنلاین','آفلاین'] as $title)$s->options()->create(['stage_question_id'=>$q2,'title'=>$title,'description'=>'شرح','cost'=>0,'approved'=>true]);}$stage->open($a,$s->id);if($count<8){$first=$s;$first->update(['status'=>'completed']);$s=ProjectStage::where('game_project_id',$p->id)->where('position',4)->firstOrFail();$s->update(['status'=>'preparation','rest_until'=>null,'rules'=>$first->rules]);if($s->options()->where('approved',true)->count()<2){foreach($first->options()->get() as $option){$copy=$option->replicate();$copy->project_stage_id=$s->id;$copy->save();}}$stage->open($a,$s->id);}
  foreach($users->take($count) as $u)$stage->join($u,$s->id,0,(string)Str::uuid());$this->travel(49)->hours();$stage->close($a,$s->id);$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/council/start')->assertOk()->assertJsonPath('council.phase',$steps&&$steps[0]['kind']==='vote'?'final_vote':'discussion1');
  return [$a,$p,$s,$users,$s->options()->orderBy('id')->pluck('id')];
 }
 private function postAs(User $u,ProjectStage $s,string $action,array $data=[]){return $this->actingAs($u)->postJson('/api/v1/'.($u->isAdmin()?'admin/':'').'stages/'.$s->id.'/council/'.$action,$data);}
 public function test_live_game_dashboard_shows_project_activity_and_aggregate_turnout_for_admins():void{
  [$admin,$project,$stage,$users,$options]=$this->setupCouncil();
  $member=$users[0];
  $this->travel(25)->hours();
  $this->postAs($member,$stage,'vote',['option_id'=>$options[0]])->assertOk();
  $this->postAs($member,$stage,'capital',['amount'=>100000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertOk();
  $url='/api/v1/admin/games/'.$project->id.'/live';
  $this->getJson($url)->assertForbidden();
  $this->actingAs($admin)->getJson($url)->assertOk()
   ->assertJsonPath('current.position',$stage->position)
   ->assertJsonPath('current.active',8)
   ->assertJsonPath('current.council.voters',1)
   ->assertJsonPath('current.council.seats',8)
   ->assertJsonPath('funding.increases',100000)
   ->assertJsonCount(8,'members.data')
   ->assertJsonFragment(['title'=>'عضو وارد سطح شد','actor'=>$member->name])
   ->assertJsonFragment(['title'=>'مشارکت افزایش یافت','actor'=>$member->name,'amount'=>100000])
   ->assertJsonFragment(['title'=>'شورا شروع شد'])
   ->assertJsonMissingPath('current.council.options');
 }
 public function test_workshop_dashboard_links_to_the_correct_run_and_keeps_rosters_separate():void{
  [$admin,$run]=$this->setupCouncil();
  config(['hivad.blank_workshop'=>true,'hivad.release_enabled'=>false]);
  $source=$run->replicate()->fill(['code'=>'dashboard-workshop-source']);
  $source->save();
  $run->update(['code'=>'workshop-run-'.$source->id.'-dashboard-test']);
  $this->actingAs($admin)->getJson('/api/v1/admin/games/'.$source->id.'/live')->assertOk()
   ->assertJsonPath('workshop.latest_run_id',$run->id)
   ->assertJsonPath('members',null);
  $this->getJson('/api/v1/admin/games/'.$run->id.'/live')->assertOk()
   ->assertJsonPath('workshop.source_id',$source->id)
   ->assertJsonPath('current.active',8)
   ->assertJsonCount(8,'members.data');
 }
 public function test_workshop_cleanup_deletes_all_runs_and_preserves_source_data():void{
  [$admin,$source]=$this->setupCouncil();
  config(['hivad.blank_workshop'=>true,'hivad.release_enabled'=>false]);
  $workshop=app(\App\Services\BuildWorkshopService::class);
  $originalInvestments=$source->investments()->count();
  $originalStages=$source->stages()->count();

  $workshop->startClean($admin,$source->id);
  $first=$workshop->latestRun($source->id);
  $workshop->advance($admin,$first->id);
  $investment=$first->investments()->firstOrFail();
  $walletEntry=WalletEntry::where('investment_id',$investment->id)->firstOrFail();
  $workshop->startClean($admin,$source->id);
  $second=$workshop->latestRun($source->id);

  $cleanup=app(\App\Services\WorkshopRunCleanup::class);
  $this->assertSame(2,$cleanup->clear());
  $this->assertDatabaseMissing('game_projects',['id'=>$first->id]);
  $this->assertDatabaseMissing('game_projects',['id'=>$second->id]);
  $this->assertSame($originalInvestments,$source->investments()->count());
  $this->assertSame($originalStages,$source->stages()->count());
  $this->assertDatabaseHas('wallet_entries',['id'=>$walletEntry->id,'investment_id'=>null,'amount'=>$walletEntry->amount]);
  $this->assertSame(0,$cleanup->clear());

  $workshop->startClean($admin,$source->id);
  $fresh=$workshop->latestRun($source->id);
  $this->assertFalse($fresh->investments()->exists());
  $this->assertSame('draft',$fresh->stages()->orderBy('position')->firstOrFail()->status);
 }
 public function test_a_fresh_workshop_run_starts_with_new_accounts_and_no_prior_stage_activity():void{
  [$admin,$source]=$this->setupCouncil();
  config(['hivad.blank_workshop'=>true,'hivad.release_enabled'=>false]);
  $workshop=app(\App\Services\BuildWorkshopService::class);
  $workshop->startClean($admin,$source->id);
  $first=$workshop->latestRun($source->id);
  $workshop->advance($admin,$first->id);
  $workshop->advance($admin,$first->id);
  $firstViewer=$workshop->state($admin,$source->id)['run']['viewer']['mobile'];
  $this->assertSame('admission',$first->stages()->orderBy('position')->firstOrFail()->status);

  $workshop->startClean($admin,$source->id);
  $second=$workshop->latestRun($source->id);
  $this->assertNotSame($first->id,$second->id);
  $this->assertFalse($second->investments()->exists());
  $this->assertSame('draft',$second->stages()->orderBy('position')->firstOrFail()->status);
  $workshop->advance($admin,$second->id);

  $secondState=$workshop->state($admin,$source->id)['run'];
  $this->assertNotSame($firstViewer,$secondState['viewer']['mobile']);
  $this->assertSame('preparation',$secondState['current']->status);
  $this->assertSame('admission',$first->stages()->orderBy('position')->firstOrFail()->status);
  $member=User::where('mobile',$secondState['viewer']['mobile'])->firstOrFail();
  $this->actingAs($member)->getJson('/api/v1/stages')->assertOk()
   ->assertJsonCount(1,'projects')->assertJsonPath('projects.0.id',$second->id);
 }
 public function test_capital_is_committed_immediately_and_is_private_and_idempotent():void {
  [$a,$p,$s,$users]=$this->setupCouncil();$u=$users[0];$this->travel(25)->hours();$d=['amount'=>500000,'request_key'=>(string)Str::uuid(),'confirm'=>true];$this->postAs($u,$s,'capital',$d)->assertOk()->assertJsonPath('council.own_requests.0.amount',500000)->assertJsonPath('council.own_requests.0.accepted',400000)->assertJsonPath('capital_receipt.accepted',400000)->assertJsonPath('council.own_stake',2400000);
  $this->postAs($u,$s,'capital',$d)->assertOk();$this->getJson('/api/v1/wallet')->assertJsonPath('gift_balance',2600000);$this->actingAs($users[1])->getJson('/api/v1/stages/'.$s->id.'/council')->assertJsonCount(0,'council.own_requests');$this->actingAs($a)->getJson('/api/v1/stages/'.$s->id.'/council')->assertJsonCount(0,'council.own_requests');
  $this->assertDatabaseHas('game_investments',['user_id'=>$u->id,'project_stage_id'=>$s->id,'purpose'=>'stage_increase','amount'=>400000]);$this->travel(12)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->postAs($a,$s,'settle')->assertUnprocessable();$this->actingAs($u)->getJson('/api/v1/wallet')->assertJsonPath('gift_balance',2600000);$this->assertDatabaseHas('game_investments',['user_id'=>$u->id,'project_stage_id'=>$s->id,'purpose'=>'stage_increase','amount'=>400000]);
 }
 public function test_observer_cannot_vote_and_foreign_option_is_rejected():void {
  [$a,$p,$s,$users,$options]=$this->setupCouncil(7);$this->postAs($users[7],$s,'vote',['option_id'=>$options[0]])->assertForbidden();$this->postAs($users[0],$s,'vote',['option_id'=>999999])->assertUnprocessable();$this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertOk();$this->postAs($users[0],$s,'vote',['option_id'=>$options[1]])->assertOk()->assertJsonPath('council.own_vote',$options[1]);
 }
 public function test_result_hidden_then_winner_and_delivery():void {
  [$a,$p,$s,$users,$options]=$this->setupCouncil();foreach($users as $u)$this->postAs($u,$s,'vote',['option_id'=>$options[0]])->assertOk();
  $this->travel(37)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->travel(24)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->travel(24)->hours();$this->actingAs($users[0])->getJson('/api/v1/stages/'.$s->id.'/council')->assertJsonPath('council.phase','final_vote')->assertJsonCount(0,'council.public_support')->assertJsonPath('council.result',null);
  $this->travel(12)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.result.winner',$options[0]);$this->assertSame('completed',$s->fresh()->status);$this->postAs($a,$s,'tie',['option_id'=>$options[1],'reason'=>'تغییر نتیجه'])->assertUnprocessable();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/deliver',['report'=>'اجرای تصمیم تکمیل شد.'])->assertUnprocessable();$this->assertSame($options[0],$s->fresh()->result['winner']);$this->assertDatabaseHas('project_stages',['game_project_id'=>$p->id,'position'=>4,'status'=>'preparation']);
 }
 public function test_runoff_then_exact_tie_only():void {
  [$a,$p,$s,$users,$options]=$this->setupCouncil();foreach($users as $i=>$u)$this->postAs($u,$s,'vote',['option_id'=>$options[$i%2]])->assertOk();$this->travel(61)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->postAs($a,$s,'settle')->assertOk();$this->travel(36)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.phase','runoff');
  $this->postAs($users[0],$s,'vote',['option_id'=>$options[2]])->assertUnprocessable();$this->postAs($users[0],$s,'capital',['amount'=>1,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertUnprocessable();foreach($users as $i=>$u)$this->postAs($u,$s,'vote',['option_id'=>$options[$i%2]])->assertOk();$this->travel(13)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.phase','tie_break');$this->postAs($a,$s,'tie',['option_id'=>$options[2],'reason'=>'خارج از تساوی'])->assertUnprocessable();$this->postAs($a,$s,'tie',['option_id'=>$options[1],'reason'=>'ملاحظات فنی'])->assertOk()->assertJsonPath('council.result.winner',$options[1])->assertJsonPath('council.result.hivad_tie_break',true);
 }
 public function test_low_vote_turnout_blocks_result():void {
  [$a,$p,$s,$users,$options]=$this->setupCouncil();$this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertOk();$this->travel(97)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->postAs($a,$s,'settle')->assertOk();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.phase','blocked');$this->assertSame('blocked',$s->fresh()->status);
 }
 public function test_member_can_revise_choice_repeatedly_in_open_windows_only():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil();$u=$users[0];
  foreach([0,1,2,0] as $i)$this->postAs($u,$s,'vote',['option_id'=>$options[$i]])->assertOk()->assertJsonPath('council.own_vote',$options[$i]);
  $this->assertDatabaseCount('council_ballots',1);
  $this->travel(25)->hours();$this->postAs($u,$s,'vote',['option_id'=>$options[1]])->assertOk();
  $this->travel(12)->hours();$this->postAs($u,$s,'vote',['option_id'=>$options[2]])->assertUnprocessable();
  $this->postAs($a,$s,'settle')->assertOk();$this->postAs($u,$s,'vote',['option_id'=>$options[2]])->assertOk();
  $this->travel(24)->hours();$this->postAs($a,$s,'settle')->assertOk();
  $this->travel(24)->hours();$this->postAs($u,$s,'vote',['option_id'=>$options[0]])->assertOk()->assertJsonPath('council.phase','final_vote');
  $this->postAs($u,$s,'vote',['option_id'=>$options[1]])->assertOk()->assertJsonPath('council.own_vote',$options[1]);
  $this->travel(12)->hours();$this->postAs($u,$s,'vote',['option_id'=>$options[2]])->assertUnprocessable();
  $this->assertDatabaseHas('council_ballots',['user_id'=>$u->id,'stage_option_id'=>$options[1],'round'=>1]);
 }

 public function test_multiple_capital_requests_share_one_user_cap_and_are_idempotent():void{
  [$a,$p,$s,$users]=$this->setupCouncil();$u=$users[0];$this->travel(25)->hours();
  $one=['amount'=>200000,'request_key'=>(string)Str::uuid(),'confirm'=>true];
  $two=['amount'=>300000,'request_key'=>(string)Str::uuid(),'confirm'=>true];
  $this->postAs($u,$s,'capital',$one)->assertOk();$this->postAs($u,$s,'capital',$one)->assertOk();
  $this->postAs($u,$s,'capital',$two)->assertOk()->assertJsonCount(2,'council.own_requests');
  $this->postAs($u,$s,'capital',['amount'=>500001,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertUnprocessable();
  $this->travel(12)->hours();$this->postAs($a,$s,'settle')->assertOk();
  $this->assertEquals(400000,DB::table('council_capital_requests')->where('user_id',$u->id)->sum('accepted'));
  $this->actingAs($u)->getJson('/api/v1/wallet')->assertJsonPath('gift_balance',2600000);
 }

 public function test_named_public_support_remains_visible_in_discussion_but_not_secret_voting():void{
  [$admin,$project,$stage,$users,$options]=$this->setupCouncil();
  $stage->update(['rules'=>array_merge($stage->rules,[
   'flexible_flow'=>true,'decision_steps'=>[
    ['kind'=>'vote','title'=>'رأی اولیه','hours'=>1,'vote_open'=>true,'visibility'=>'public'],
    ['kind'=>'discussion','title'=>'گفتگو','hours'=>1,'chat_open'=>true,'vote_open'=>false],
    ['kind'=>'vote','title'=>'رأی نهایی','hours'=>1,'vote_open'=>true,'visibility'=>'secret'],
   ],
  ])]);
  $path='/api/v1/stages/'.$stage->id.'/council';
  $voter=$users[0];
  $this->postAs($voter,$stage,'vote',['option_id'=>$options[0],'phase'=>'step1'])->assertOk()
   ->assertJsonPath('council.public_voters.'.$options[0].'.0.name',$voter->name);
  $this->postAs($admin,$stage,'advance',['phase'=>'step1'])->assertOk();
  $this->actingAs($users[1])->getJson($path)->assertOk()->assertJsonPath('council.phase','step2')
   ->assertJsonPath('council.support_from_previous',true)
   ->assertJsonPath('council.public_voters.'.$options[0].'.0.name',$voter->name);
  $this->postAs($admin,$stage,'advance',['phase'=>'step2'])->assertOk();
  $this->postAs($voter,$stage,'vote',['option_id'=>$options[1],'phase'=>'final_vote'])->assertOk();
  foreach([$admin,$users[1]] as $viewer){
   $this->actingAs($viewer)->getJson($path)->assertOk()
    ->assertJsonCount(0,'council.public_support')->assertJsonCount(0,'council.public_voters');
  }
 }

 public function test_public_peer_count_does_not_expose_sealed_votes():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil();$u=$users[0];
  $this->postAs($u,$s,'vote',['option_id'=>$options[0]])->assertOk()->assertJsonPath('council.agreeing_peers',0);
  $this->postAs($users[1],$s,'vote',['option_id'=>$options[0]])->assertOk()->assertJsonPath('council.agreeing_peers',1);
  $url='/api/v1/stages/'.$s->id.'/council';$this->actingAs($u)->getJson($url)->assertJsonPath('council.agreeing_peers',1);
  $this->postAs($users[1],$s,'vote',['option_id'=>$options[1]])->assertOk();
  $this->actingAs($u)->getJson($url)->assertJsonPath('council.agreeing_peers',0);
  $this->travel(37)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->travel(24)->hours();$this->postAs($a,$s,'settle')->assertOk();$this->travel(24)->hours();
  $this->actingAs($u)->getJson($url)->assertJsonPath('council.phase','final_vote')->assertJsonPath('council.agreeing_peers',null);
 }


 public function test_compact_council_has_one_optional_capital_window_and_sealed_final_vote():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil(8,true);$u=$users[0];
  foreach($users as $member)$this->postAs($member,$s,'vote',['option_id'=>$options[0]])->assertOk();
  $this->postAs($u,$s,'capital',['amount'=>200000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertOk()->assertJsonPath('council.flow_mode','compact');
  $this->travel(24)->hours();
  $this->actingAs($u)->getJson('/api/v1/stages/'.$s->id.'/council')->assertJsonPath('council.phase','final_vote');
  $this->postAs($a,$s,'settle')->assertUnprocessable();
  $this->postAs($u,$s,'capital',['amount'=>100000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertUnprocessable();
  $this->actingAs($u)->getJson('/api/v1/stages/'.$s->id.'/council')->assertJsonCount(0,'council.public_support')->assertJsonPath('council.agreeing_peers',null)->assertJsonPath('council.result',null);
  $this->travel(24)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.result.winner',$options[0]);
  $this->assertSame('completed',$s->fresh()->status);
  $this->assertSame(1,(int)DB::table('stage_councils')->where('project_stage_id',$s->id)->value('settled_rounds'));
 }

 public function test_a_delayed_flexible_capital_round_opens_voting_automatically_without_losing_time():void{
  [$admin,$project,$stage,$users]=$this->setupCouncil(8,true);
  $stage->update(['rules'=>array_merge($stage->rules,[
   'flexible_flow'=>true,'decision_steps'=>[
    ['kind'=>'capital','title'=>'افزایش مشارکت','hours'=>1,'capital_open'=>true],
    ['kind'=>'vote','title'=>'رأی نهایی','hours'=>1,'vote_open'=>true,'visibility'=>'secret'],
   ],
  ])]);
  $url='/api/v1/stages/'.$stage->id.'/council';
  $initial=$this->actingAs($users[0])->getJson($url)->assertOk()->assertJsonPath('council.phase','step1');
  $deadline=\Illuminate\Support\Carbon::parse($initial->json('council.flow.0.end'));
  $duration=$deadline->diffInSeconds(\Illuminate\Support\Carbon::parse($initial->json('council.flow.1.end')));
  $this->travelTo($deadline->copy()->addHours(30));
  $expectedEnd=now()->addSeconds($duration)->toIso8601String();

  $project->update(['paused'=>true]);
  $this->getJson($url)->assertJsonPath('council.phase','settle1');
  $project->update(['paused'=>false]);
  $this->getJson($url)->assertJsonPath('council.phase','final_vote')->assertJsonPath('council.ends_at',$expectedEnd);
  $this->getJson($url)->assertJsonPath('council.ends_at',$expectedEnd);
  $this->assertDatabaseCount('council_capital_requests',0);
  $this->assertSame(1,DB::table('audit_logs')->where('action','council.round_settled')->whereNull('actor_id')->count());
 }

 public function test_custom_discussion_then_public_vote_has_no_preliminary_vote_or_capital():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil(8,true,[['kind'=>'discussion','minutes'=>25],['kind'=>'vote','hours'=>5,'visibility'=>'public']]);
  $this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertUnprocessable();
  $this->postAs($users[0],$s,'capital',['amount'=>100000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertUnprocessable();
  $this->assertTrue(app(\App\Services\StageChatService::class)->canWrite($users[0],$s->fresh()));
  $this->travel(24)->minutes();
  $this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertUnprocessable();
  $this->travel(1)->minutes();$this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertOk()->assertJsonPath('council.phase','final_vote')->assertJsonPath('council.vote_public',true);
  $this->assertFalse(app(\App\Services\StageChatService::class)->canWrite($users[0],$s->fresh()));
  $this->assertNotNull(app(CouncilService::class)->chatProfiles($s->fresh(),[$users[0]->id])[$users[0]->id]['option']);
  foreach($users as $u)$this->postAs($u,$s,'vote',['option_id'=>$options[0]])->assertOk();
  $this->travel(5)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.result.winner',$options[0]);
 }
 public function test_custom_vote_only_is_secret_and_starts_without_discussion_or_settlement():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil(8,true,[['kind'=>'vote','hours'=>2,'visibility'=>'secret']]);
  $this->assertFalse(app(\App\Services\StageChatService::class)->canWrite($users[0],$s->fresh()));
  $this->postAs($users[0],$s,'vote',['option_id'=>$options[0]])->assertOk()->assertJsonPath('council.vote_public',false)->assertJsonCount(0,'council.public_support');
  $this->assertNull(app(CouncilService::class)->chatProfiles($s->fresh(),[$users[0]->id])[$users[0]->id]['option']);
  $this->postAs($a,$s,'settle')->assertUnprocessable();
 }

 public function test_multi_question_voting_replaces_choices_and_keeps_secret_support_hidden():void{
  [$a,$p,$s,$users,$options]=$this->setupCouncil(8,true,[['kind'=>'vote','hours'=>4,'visibility'=>'public']],true);
  $qs=DB::table('stage_questions')->where('project_stage_id',$s->id)->orderBy('position')->get();$q=$qs[0];$secret=$qs[1];
  $ids=$s->options()->where('stage_question_id',$q->id)->orderBy('id')->pluck('id')->all();$hidden=$s->options()->where('stage_question_id',$secret->id)->orderBy('id')->pluck('id')->all();
  foreach($ids as $i=>$id)$s->options()->whereKey($id)->update(['estimate_minutes'=>[8*1440+25,3*1440,15*1440][$i]??15*1440]);
  foreach($hidden as $i=>$id)$s->options()->whereKey($id)->update(['estimate_minutes'=>[20*1440,24*1440][$i]]);
  $estimate=app(\App\Services\ProductionEstimate::class);
  $this->assertSame(['min_minutes'=>31*1440+25,'max_minutes'=>47*1440+25,'uses_plan'=>false],$estimate->forProject($p)['levels'][$s->position]);
  $this->postAs($users[0],$s,'vote',['option_id'=>$ids[0]])->assertUnprocessable();
  $this->postAs($users[0],$s,'vote',['question_id'=>$q->id,'option_ids'=>[$hidden[0]]])->assertUnprocessable();
  $this->postAs($users[0],$s,'vote',['question_id'=>$q->id,'option_ids'=>[$ids[0],$ids[0]]])->assertUnprocessable();
  $this->postAs($users[0],$s,'vote',['question_id'=>$q->id,'option_ids'=>[$ids[2]]])->assertOk();
  foreach($users as $u){
   $this->postAs($u,$s,'vote',['question_id'=>$q->id,'option_ids'=>[$ids[0],$ids[1]]])->assertOk()->assertJsonPath('council.questions.0.own_choices',[$ids[0],$ids[1]]);
   $this->postAs($u,$s,'vote',['question_id'=>$secret->id,'option_ids'=>[$hidden[0]]])->assertOk()->assertJsonCount(0,'council.questions.1.public_support')->assertJsonCount(0,'council.questions.1.public_voters');
  }
  $this->actingAs($a)->getJson('/api/v1/stages/'.$s->id.'/council')->assertOk()->assertJsonCount(0,'council.questions.1.public_support')->assertJsonCount(0,'council.questions.1.own_choices');
  $this->travel(5)->hours();$this->postAs($a,$s,'finalize')->assertOk()->assertJsonPath('council.status','completed');
  $this->assertSame(['min_minutes'=>31*1440+25,'max_minutes'=>31*1440+25,'uses_plan'=>false],$estimate->forProject($p)['levels'][$s->position]);
  $result=$s->fresh()->result;$this->assertEqualsCanonicalizing([$ids[0],$ids[1]],$result['questions'][$q->id]['winner_ids']);$this->assertSame([$hidden[0]],$result['questions'][$secret->id]['winner_ids']);
 }
}
