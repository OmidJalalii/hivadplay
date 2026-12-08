<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,WalletEntry,GameInvestment};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseSevenTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array {
  $this->seed(DemoSeeder::class);
  return [User::where('mobile','09120000001')->firstOrFail(),User::where('mobile','09120000003')->firstOrFail(),User::where('mobile','09120000021')->firstOrFail(),User::where('mobile','09120000005')->firstOrFail(),GameProject::where('code','demo-stage-lab')->firstOrFail(),GameProject::where('code','!=','demo-stage-lab')->firstOrFail()];
 }
 private function staff(GameProject $p):string{return '/api/v1/finance/projects/'.$p->id;}
 private function member(GameProject $p):string{return '/api/v1/projects/'.$p->id.'/finance';}
 private function doc(array $over=[]):array{return $over+['kind'=>'revenue','category'=>'game_sales','amount'=>3000000,'occurred_on'=>now()->toDateString(),'reference'=>'DEMO-INV-1','description'=>'فروش آزمایشی','request_key'=>(string)Str::uuid()];}
 private function postEntry(User $admin,GameProject $p,int $id):void{$this->actingAs($admin)->postJson($this->staff($p).'/entries/'.$id.'/review',['action'=>'post','reason'=>'مدرک بررسی شد'])->assertOk();}
 public function test_draft_post_and_project_isolation():void{
  [$a,$f,$u,$outsider,$p,$other]=$this->fixture();$url=$this->staff($p);$doc=$this->doc();
  $id=$this->actingAs($f)->postJson($url.'/entries',$doc)->assertCreated()->json('id');
  $this->postJson($url.'/entries',$doc)->assertCreated()->assertJsonPath('id',$id);
  $this->postJson($url.'/entries',array_replace($doc,['amount'=>1]))->assertUnprocessable();
  $this->postJson($url.'/entries/'.$id.'/review',['action'=>'post','reason'=>'بررسی'])->assertForbidden();
  $this->actingAs($u)->getJson($this->member($p))->assertOk()->assertJsonPath('totals.revenue',0)->assertJsonPath('totals.committed',16000000)->assertJsonPath('personal.amount',2000000)->assertJsonCount(0,'entries.data');
  $this->postEntry($a,$p,$id);
  $this->getJson($this->staff($other))->assertJsonPath('totals.revenue',0);
  $this->postJson($this->staff($other).'/entries/'.$id.'/review',['action'=>'post','reason'=>'بررسی'])->assertNotFound();
  $this->actingAs($u)->getJson($this->member($p))->assertJsonPath('totals.revenue',3000000)->assertJsonCount(1,'entries.data')->assertJsonMissingPath('entries.data.0.reference')->assertJsonMissingPath('totals.draft_count');
  $this->actingAs($outsider)->getJson($this->member($p))->assertForbidden();
  $this->getJson($url)->assertForbidden();
 }
 public function test_posted_document_reversal_preserves_history_and_is_idempotent():void{
  [$a,$f,$u,$outsider,$p]=$this->fixture();$url=$this->staff($p);
  $id=$this->actingAs($f)->postJson($url.'/entries',$this->doc(['kind'=>'expense','category'=>'production','amount'=>500000]))->assertCreated()->json('id');$this->postEntry($a,$p,$id);
  $this->getJson($url)->assertJsonPath('totals.expense',500000)->assertJsonPath('totals.operating_result',-500000);
  $d=['request_key'=>(string)Str::uuid(),'reason'=>'اصلاح سند'];
  $rev=$this->postJson($url.'/entries/'.$id.'/reverse',$d)->assertCreated()->json('id');
  $this->postJson($url.'/entries/'.$id.'/reverse',$d)->assertCreated()->assertJsonPath('id',$rev);
  $this->postJson($url.'/entries/'.$id.'/reverse',array_replace($d,['request_key'=>(string)Str::uuid()]))->assertUnprocessable();
  $this->getJson($url)->assertJsonPath('totals.expense',0)->assertJsonPath('totals.posted_count',2);
  $this->assertDatabaseHas('project_finance_entries',['id'=>$id,'state'=>'posted']);
  $this->assertDatabaseHas('project_finance_entries',['id'=>$rev,'reverses_id'=>$id,'state'=>'posted']);
 }
 public function test_rejected_and_invalid_entries_not_counted():void{
  [$a,$f,$u,$outsider,$p]=$this->fixture();$url=$this->staff($p);
  $this->actingAs($f)->postJson($url.'/entries',$this->doc(['category'=>'production']))->assertUnprocessable();
  $id=$this->postJson($url.'/entries',$this->doc())->assertCreated()->json('id');
  $this->actingAs($a)->postJson($url.'/entries/'.$id.'/review',['action'=>'reject','reason'=>'مدرک ناقص'])->assertOk();
  $this->postJson($url.'/entries/'.$id.'/review',['action'=>'post','reason'=>'دوباره'])->assertUnprocessable();
  $this->getJson($url)->assertJsonPath('totals.revenue',0);
 }
 public function test_exit_is_request_not_a_payment_and_only_owner_can_cancel():void{
  [$a,$f,$u,$outsider,$p]=$this->fixture();$url=$this->member($p);$before=WalletEntry::count();$investments=GameInvestment::count();
  $d=['request_key'=>(string)Str::uuid(),'requested_amount'=>1000000,'reason'=>'نیاز به بررسی خروج','confirm'=>true];
  $this->actingAs($u)->postJson($url.'/exit',array_replace($d,['requested_amount'=>3000000]))->assertUnprocessable();
  $id=$this->postJson($url.'/exit',$d)->assertCreated()->json('id');
  $this->postJson($url.'/exit',$d)->assertCreated()->assertJsonPath('id',$id);
  $this->postJson($url.'/exit',array_replace($d,['request_key'=>(string)Str::uuid()]))->assertUnprocessable();
  $this->actingAs($outsider)->postJson($url.'/exit/'.$id.'/cancel')->assertForbidden();
  $this->actingAs($f)->postJson($this->staff($p).'/exits/'.$id.'/review',['state'=>'under_review','reason'=>'در حال بررسی'])->assertOk();
  $this->postJson($this->staff($p).'/exits/'.$id.'/review',['state'=>'paid','reason'=>'پرداخت'])->assertUnprocessable();
  $this->actingAs($u)->getJson($url)->assertJsonPath('exits.0.state','under_review')->assertJsonPath('settlement_enabled',false)->assertJsonPath('personal.amount',2000000);
  $this->postJson($url.'/exit/'.$id.'/cancel')->assertOk();
  $this->getJson($url)->assertJsonPath('exits.0.state','withdrawn')->assertJsonPath('can_request',true);
  $this->assertSame($before,WalletEntry::count());$this->assertSame($investments,GameInvestment::count());
 }
 public function test_scenario_is_private_and_does_not_create_payments():void{
  [$a,$f,$u,$outsider,$p]=$this->fixture();$url=$this->staff($p);$before=WalletEntry::count();
  $id=$this->actingAs($a)->postJson($url.'/entries',$this->doc(['amount'=>1000000]))->assertCreated()->json('id');$this->postEntry($a,$p,$id);
  $this->actingAs($f)->postJson($url.'/scenario',['reserve_bps'=>2000,'hivad_bps'=>200])->assertOk()->assertJsonPath('reserve',200000)->assertJsonPath('hivad',16000)->assertJsonPath('member_pool',784000)->assertJsonPath('allocated',784000)->assertJsonPath('illustrative_only',true)->assertJsonCount(8,'allocations');
  $this->actingAs($u)->postJson($url.'/scenario',['reserve_bps'=>2000,'hivad_bps'=>200])->assertForbidden();
  $this->assertSame($before,WalletEntry::count());$this->assertDatabaseCount('project_finance_entries',1);
 }
}
