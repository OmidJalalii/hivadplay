<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage,StageMembership,StageOption,WalletEntry,GameInvestment};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseFourTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array {$this->seed(DemoSeeder::class);$admin=User::where('mobile','09120000001')->firstOrFail();$p=GameProject::where('code','demo-stage-lab')->firstOrFail();$s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();$u=User::where('mobile','09120000021')->firstOrFail();return [$admin,$p,$s,$u];}
 public function test_stage_initialization_is_idempotent_and_roadmap_ordered():void {[$a,$p,$s]=$this->fixture();$this->actingAs($a)->postJson('/api/v1/admin/stages/projects/'.$p->id.'/initialize')->assertOk()->assertJsonPath('stage.id',$s->id);$this->assertDatabaseCount('project_stages',3);$this->assertSame(3,$s->position);}
 public function test_draft_options_are_hidden_and_only_owner_sees_project():void {[$a,$p,$s,$u]=$this->fixture();$this->actingAs($u)->getJson('/api/v1/stages')->assertOk()->assertJsonCount(0,'projects.0.stages.0.options');$this->actingAs(User::where('mobile','09120000005')->firstOrFail())->getJson('/api/v1/stages')->assertJsonCount(0,'projects');}
 public function test_open_gate_and_join_preserves_gift_and_is_idempotent():void {[$a,$p,$s,$u]=$this->fixture();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertOk()->assertJsonPath('stage.status','admission');$this->actingAs($u)->getJson('/api/v1/stages')->assertJsonCount(3,'projects.0.stages.0.options')->assertJsonPath('projects.0.stages.0.membership.status','active');$d=['amount'=>0,'request_key'=>(string)Str::uuid(),'confirm'=>true];$this->postJson('/api/v1/stages/'.$s->id.'/join',$d)->assertOk()->assertJsonPath('membership.status','active');$this->postJson('/api/v1/stages/'.$s->id.'/join',$d)->assertOk();$this->getJson('/api/v1/wallet')->assertJsonPath('gift_balance',3000000);$this->assertDatabaseCount('game_investments',8);}
 public function test_option_estimates_accept_exact_minutes_and_legacy_days():void {
  [$admin,,$stage]=$this->fixture();
  $url='/api/v1/admin/stages/'.$stage->id.'/options';
  $option=['title'=>'گزینه زمان‌دار','description'=>'شرح','cost'=>0,'approved'=>false];
  $id=$this->actingAs($admin)->postJson($url,$option+['estimate_minutes'=>25])
   ->assertOk()->assertJsonPath('option.estimate_minutes',25)->json('option.id');
  $this->assertDatabaseHas('stage_options',['id'=>$id,'estimate_minutes'=>25]);
  $this->putJson($url.'/'.$id,$option+['estimate_minutes'=>null])
   ->assertOk()->assertJsonPath('option.estimate_minutes',null);
  $this->putJson($url.'/'.$id,$option+['estimate_days'=>2])
   ->assertOk()->assertJsonPath('option.estimate_minutes',2880);
  $this->putJson($url.'/'.$id,$option+['estimate_minutes'=>0])->assertUnprocessable();
 }
 public function test_option_budget_and_immutability():void {[$a,$p,$s,$u]=$this->fixture();$d=['title'=>'گزینه','description'=>'شرح','cost'=>3000001,'approved'=>true];$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/options',$d)->assertUnprocessable();$this->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertOk();$d['cost']=100000;$this->postJson('/api/v1/admin/stages/'.$s->id.'/options',$d)->assertUnprocessable();}
 public function test_gate_deadline_and_quorum_block():void {[$a,$p,$s,$u]=$this->fixture();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertOk();$this->postJson('/api/v1/admin/stages/'.$s->id.'/close')->assertUnprocessable();User::whereIn('mobile',['09120000027','09120000028'])->update(['active'=>false]);$this->travel(49)->hours();$this->postJson('/api/v1/admin/stages/'.$s->id.'/close')->assertOk()->assertJsonPath('stage.status','blocked');$this->actingAs($u)->postJson('/api/v1/stages/'.$s->id.'/join',['amount'=>0,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertOk()->assertJsonPath('membership.status','active');$this->assertDatabaseHas('stage_memberships',['project_stage_id'=>$s->id,'user_id'=>$u->id,'status'=>'active']);$this->assertDatabaseCount('game_investments',8);}
 public function test_seven_active_members_unlock_vote_not_manual_result():void {[$a,$p,$s]=$this->fixture();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertOk();$this->assertSame(8,$s->memberships()->where('status','active')->count());$this->travel(49)->hours();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/close')->assertOk()->assertJsonPath('stage.status','awaiting_vote');$this->postJson('/api/v1/admin/stages/'.$s->id.'/deliver',['report'=>'نتیجه جعلی'])->assertUnprocessable();$this->assertDatabaseHas('project_stages',['game_project_id'=>$p->id,'position'=>4,'status'=>'scheduled']);}
 public function test_non_admin_and_non_owner_cannot_join_or_manage():void {[$a,$p,$s,$u]=$this->fixture();$this->actingAs($u)->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertForbidden();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/open')->assertOk();$other=User::where('mobile','09120000005')->firstOrFail();$this->actingAs($other)->postJson('/api/v1/stages/'.$s->id.'/join',['amount'=>0,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertNotFound();}

 public function test_owner_mission_readiness_uses_real_conditions_and_is_private():void {
  [$a,$p,$s,$u]=$this->fixture();
  $this->actingAs($u)->getJson('/api/v1/stages')->assertOk()->assertJsonPath('projects.0.journey.own_amount',2000000)->assertJsonPath('projects.0.journey.own_ratio',12.5)->assertJsonPath('projects.0.journey.member_access',true)->assertJsonPath('projects.0.journey.launch',null);
  StageOption::whereIn('project_stage_id',ProjectStage::where('game_project_id',$p->id)->select('id'))->delete();
  ProjectStage::where('game_project_id',$p->id)->delete();
  $r=$this->getJson('/api/v1/stages')->assertOk()->assertJsonPath('projects.0.journey.launch.checks.members',true)->assertJsonPath('projects.0.journey.launch.checks.funding',true)->assertJsonPath('projects.0.journey.launch.ready',true);
  $p->update(['paused'=>true]);
  $this->getJson('/api/v1/stages')->assertOk()->assertJsonPath('projects.0.journey.paused',true)->assertJsonPath('projects.0.journey.launch.ready',false);
  $this->actingAs(User::where('mobile','09120000005')->firstOrFail())->getJson('/api/v1/stages')->assertJsonCount(0,'projects');
 }
}
