<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,GameInvestment,WalletEntry,ProjectStage};
use App\Services\StageService;
use Database\Seeders\{DemoSeeder,DemoPresentationSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseThirteenTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array{
  $this->seed(DemoSeeder::class);
  return [User::where('mobile','09120000001')->firstOrFail(),User::where('mobile','09120000003')->firstOrFail(),User::where('mobile','09120000021')->firstOrFail(),GameProject::where('code','demo-stage-lab')->firstOrFail()];
 }
 private function queue():array{return collect($this->getJson('/api/v1/admin/operations')->assertOk()->json('tasks'))->keyBy('key')->all();}
 public function test_operations_access_and_read_only_member_profile():void{
  [$a,$f,$u,$p]=$this->fixture();
  foreach([$f,$u] as $actor){$this->actingAs($actor)->getJson('/api/v1/admin/operations')->assertForbidden();$this->getJson('/api/v1/admin/members/'.$u->id)->assertForbidden();}
  $wallet=WalletEntry::count();$positions=GameInvestment::count();
  $this->actingAs($a)->getJson('/api/v1/admin/members/'.$u->id)->assertOk()->assertJsonPath('member.id',$u->id)->assertJsonPath('market_access',true)->assertJsonPath('committed',2000000)->assertJsonPath('games.data.0.id',$p->id)->assertJsonMissingPath('attempt.answers')->assertJsonMissingPath('order.snapshot');
  $this->getJson('/api/v1/admin/members/'.$a->id)->assertNotFound();
  $this->assertSame($wallet,WalletEntry::count());$this->assertSame($positions,GameInvestment::count());
 }
 public function test_counts_change_after_real_workflow_actions():void{
  [$a,$f,$u,$p]=$this->fixture();
  $this->actingAs($a);$q=$this->queue();$base=$q['finance']['count'];$reports=$q['reports']['count'];
  $url='/api/v1/finance/projects/'.$p->id.'/entries';
  $id=$this->actingAs($f)->postJson($url,['kind'=>'revenue','category'=>'game_sales','amount'=>3000000,'occurred_on'=>now()->toDateString(),'reference'=>'OPS-DEMO','description'=>'نمونه','request_key'=>(string)Str::uuid()])->assertCreated()->json('id');
  $this->actingAs($u)->postJson('/api/v1/projects/'.$p->id.'/finance/exit',['requested_amount'=>1000000,'request_key'=>(string)Str::uuid(),'confirm'=>true])->assertCreated();
  $this->seed(DemoPresentationSeeder::class);
  $this->actingAs($a);$q=$this->queue();
  $this->assertSame($base+1,$q['finance']['count']);$this->assertSame($reports+1,$q['reports']['count']);$this->assertSame(1,$q['exits']['count']);
  $this->assertSame($p->id,$q['finance']['items'][0]['project_id']);
  $this->postJson($url.'/'.$id.'/review',['action'=>'post','reason'=>'بررسی نمونه'])->assertOk();
  $q=$this->queue();$this->assertSame($base,$q['finance']['count']);
  $this->getJson('/api/v1/admin/operations')->assertJsonPath('metrics.committed',16000000)->assertJsonPath('metrics.participants',8)->assertJsonMissingPath('metrics.real_revenue');
 }
 public function test_stage_queue_waits_for_due_gate_and_never_changes_it():void{
  [$a,$f,$u,$p]=$this->fixture();
  $s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();app(StageService::class)->open($a,$s->id);
  $this->actingAs($a);$before=$this->queue()['stages']['count'];
  $this->travel(49)->hours();$q=$this->queue();
  $this->assertSame($before+1,$q['stages']['count']);
  $this->assertTrue(collect($q['stages']['items'])->contains(fn($item)=>$item['project_id']===$p->id&&$item['stage_id']===$s->id));
  $this->assertSame('admission',$s->fresh()->status);
 }
}
