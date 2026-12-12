<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage,MembershipPackage,AcademyLesson,GameInvestment};
use App\Services\{AcademyService,MarketService,StageService,CouncilService,DemoLabService,QuestionCouncil};
use Database\Seeders\{DemoSeeder,SoloDemoSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SoloDemoTest extends TestCase {
 use RefreshDatabase;
 public function test_one_member_can_walk_the_entire_demo_without_automatic_personal_votes():void{
  $this->seed(DemoSeeder::class);$this->seed(SoloDemoSeeder::class);$this->seed(SoloDemoSeeder::class);
  $u=User::where('mobile',DemoLabService::MEMBER)->firstOrFail();
  $other=User::where('mobile','09120000005')->firstOrFail();
  $admin=User::where('mobile','09120000001')->firstOrFail();
  $p=GameProject::where('code',DemoLabService::GAME)->firstOrFail();
  $existing=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $otherAmount=$existing->investments()->sum('amount');
  $this->assertSame(1,$u->membership_level);
  $this->assertDatabaseMissing('membership_orders',['user_id'=>$u->id]);
  $this->assertDatabaseMissing('game_investments',['game_project_id'=>$p->id]);
  $this->actingAs($other)->postJson('/api/v1/demo-lab/approve')->assertForbidden();
  $this->actingAs($other)->postJson('/api/v1/demo-lab/advance')->assertForbidden();
  $this->actingAs($u)->postJson('/api/v1/demo-lab/approve')->assertUnprocessable();
  $academy=app(AcademyService::class);$market=app(MarketService::class);$stages=app(StageService::class);$council=app(CouncilService::class);$lab=app(DemoLabService::class);
  $pack=MembershipPackage::where('code','complete')->firstOrFail();$academy->purchase($u,$pack->id,$pack->price);
  foreach(AcademyLesson::where('published',true)->pluck('id') as $id)$academy->complete($u,$id);
  $attempt=$academy->start($u,true);$answers=[];foreach($attempt->snapshot as $q)$answers[$q['id']]=$q['correct_index'];
  $academy->submit($u,$attempt->id,$answers);$lab->approve($u);
  $u->refresh();$this->assertTrue($market->access($u));
  $market->invest($u,$p->id,2000000,(string)Str::uuid(),$market->data($p)['terms_version']);
  $this->actingAs($other)->postJson('/api/v1/demo-lab/begin',['project_id'=>$p->id])->assertForbidden();
  $this->actingAs($u)->postJson('/api/v1/demo-lab/begin',['project_id'=>$existing->id])->assertNotFound();
  $this->postJson('/api/v1/demo-lab/begin',['project_id'=>$p->id])->assertOk();
  $this->postJson('/api/v1/demo-lab/begin',['project_id'=>$p->id])->assertOk();
  $this->assertDatabaseHas('project_stages',['game_project_id'=>$p->id,'position'=>3,'status'=>'voting']);
  $this->assertSame(8,$p->investments()->where('status','committed')->distinct()->count('user_id'));
  $this->assertDatabaseCount('project_stages',7); // three baseline stages + four solo stages
  $this->assertSame(2000000,$market->personal($p,$u));
  $first=ProjectStage::where('game_project_id',$p->id)->where('position',3)->firstOrFail();$this->assertDatabaseHas('stage_memberships',['project_stage_id'=>$first->id,'user_id'=>$u->id,'status'=>'active','entry_amount'=>0]);$this->assertDatabaseMissing('council_ballots',['user_id'=>$u->id]);
  $this->assertCount(3,QuestionCouncil::questions($first)->get());
  $multi=QuestionCouncil::questions($first)->where('max_choices',2)->first();
  $current=DB::table('stage_councils')->where('project_stage_id',$first->id)->first();
  $votes=DB::table('question_ballots')->where('council_id',$current->id)->where('stage_question_id',$multi->id)->where('round',1);
  $this->assertSame(7,(clone $votes)->count());
  $this->assertTrue((clone $votes)->pluck('option_ids')->contains(fn($ids)=>count(json_decode($ids,true))===2));
  $this->assertDatabaseMissing('question_ballots',['user_id'=>$u->id]);
  $choices=QuestionCouncil::optionIds($first,$multi->id);
  $council->voteQuestion($u,$first->id,$multi->id,array_slice($choices,0,2));
  $replacement=array_slice($choices,1,2);
  $council->voteQuestion($u,$first->id,$multi->id,$replacement);
  $this->assertSame($replacement,QuestionCouncil::ballot($current,$multi->id,$u->id,1));
  $this->getJson('/api/v1/stages/'.$first->id.'/council')
   ->assertJsonPath('council.questions.1.vote_public',true)
   ->assertJsonPath('council.questions.2.vote_public',false);
  $capitalTested=false;
  for($i=0;$i<30;$i++){
   $s=ProjectStage::where('game_project_id',$p->id)->whereNotIn('status',['scheduled','completed'])->orderBy('position')->first();
   if(!$s)break;
   if($s->status==='admission'){
    $q=$stages->entryQuote($s,$u);$stages->join($u,$s->id,$q['required'],(string)Str::uuid());
   }
   if($s->status==='voting'){
    $c=DB::table('stage_councils')->where('project_stage_id',$s->id)->first();$phase=$council->phase($c);
    if($council->canVotePhase($c,$phase)){
     $round=$phase==='runoff'?2:1;
     foreach(QuestionCouncil::questions($s)->get() as $question){
      $options=QuestionCouncil::allowed($c,$s,$question->id,$round);
      if($options)$council->voteQuestion($u,$s->id,$question->id,array_slice($options,0,$round===1?$question->max_choices:1));
     }
     if(!$capitalTested&&$phase==='discussion1'&&$council->compact($c)){$council->request($u,$s->id,200000,(string)Str::uuid());$capitalTested=true;}
    }
   }
   $lab->advance($u);
  }
  $this->assertTrue($capitalTested);
  $this->assertSame(2,DB::table('stage_messages')->whereIn('project_stage_id',ProjectStage::where('game_project_id',$p->id)->select('id'))->where('body','like','[پیام آزمایشی ربات]%')->count());
  $this->assertDatabaseMissing('stage_messages',['user_id'=>$u->id]);
  $this->assertSame(4,ProjectStage::where('game_project_id',$p->id)->where('status','completed')->count());
  $this->assertSame(5,DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('state','published')->count());
  $this->assertSame(5,DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->count());
  $this->assertSame($otherAmount,$existing->investments()->sum('amount'));
  $this->assertNotNull($p->fresh()->released_at);
  $this->actingAs($u)->getJson('/api/v1/projects/'.$p->id.'/release')->assertOk()->assertJsonPath('released',true)->assertJsonPath('profile.simulation',true)->assertJsonPath('metrics.weeks',3)->assertJsonPath('metrics.downloads',2380)->assertJsonPath('metrics.installs',2010)->assertJsonPath('totals.revenue',7950000);
  $lab->advance($u);$this->assertSame(5,DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->count());
  // Old completed solo projects missing the release marker also recover on advance.
  $p->update(['released_at'=>null,'release_draft'=>null,'release_profile'=>null]);$lab->advance($u);
  $this->assertNotNull($p->fresh()->released_at);$this->assertSame(5,DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('state','published')->count());
  $this->assertSame(5,DB::table('project_finance_entries')->where('game_project_id',$p->id)->where('state','posted')->count());
  $this->actingAs($u)->postJson('/api/v1/admin/demo-lab/reset',['confirmation'=>'RESET'])->assertForbidden();
  // CI uses a separate DB; even an admin cannot invoke the destructive reset there.
  $this->actingAs($admin)->postJson('/api/v1/admin/demo-lab/reset',['confirmation'=>'RESET'])->assertForbidden();
  $this->assertSame(4,ProjectStage::where('game_project_id',$p->id)->where('status','completed')->count());
 }
}
