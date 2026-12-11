<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,GameInvestment,ProjectStage,WalletEntry};
use App\Services\StageService;
use Database\Seeders\{DemoSeeder,DemoPresentationSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;
class PhaseFourteenTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array{
  $this->seed(DemoSeeder::class);
  return [User::where('mobile','09120000001')->firstOrFail(),User::where('mobile','09120000003')->firstOrFail(),User::where('mobile','09120000021')->firstOrFail(),User::where('mobile','09120000005')->firstOrFail(),GameProject::where('code','demo-stage-lab')->firstOrFail()];
 }
 private function sendData(string $audience,int $target,int $count):array{return ['audience'=>$audience,'target_id'=>$target,'title'=>'پیام نمونه','body'=>'این پیام آزمایشی است.','expected_count'=>$count,'request_key'=>(string)Str::uuid(),'confirm'=>true];}
 public function test_targeted_message_is_private_idempotent_and_readable_only_by_owner():void{
  [$a,$f,$u,$out]=$this->fixture();$d=$this->sendData('member',$u->id,1);
  $this->actingAs($f)->postJson('/api/v1/admin/announcements',$d)->assertForbidden();
  $this->actingAs($u)->postJson('/api/v1/admin/announcements',$d)->assertForbidden();
  $this->actingAs($a)->postJson('/api/v1/admin/announcements/preview',['audience'=>'member','target_id'=>$u->id])->assertOk()->assertJsonPath('count',1);
  $this->postJson('/api/v1/admin/announcements',array_replace($d,['expected_count'=>2]))->assertUnprocessable();
  $id=$this->postJson('/api/v1/admin/announcements',$d)->assertCreated()->json('id');
  $this->postJson('/api/v1/admin/announcements',$d)->assertCreated()->assertJsonPath('id',$id);
  $this->assertDatabaseCount('admin_member_messages',1);$this->assertDatabaseCount('member_notices',1);
  $n=$this->actingAs($u)->getJson('/api/v1/notifications')->assertOk()->assertJsonPath('unread',1)->json('notices.data.0.id');
  $this->actingAs($out)->getJson('/api/v1/notifications')->assertJsonCount(0,'notices.data');
  $this->postJson('/api/v1/notifications/'.$n.'/read')->assertNotFound();
  $this->actingAs($u)->postJson('/api/v1/notifications/'.$n.'/read')->assertOk();
  $this->getJson('/api/v1/notifications')->assertJsonPath('unread',0);
 }
 public function test_project_message_recipients_and_finance_unchanged():void{
  [$a,$f,$u,$out,$p]=$this->fixture();$wallet=WalletEntry::count();$investments=GameInvestment::count();
  $count=GameInvestment::where('game_project_id',$p->id)->where('status','committed')->where('amount','>',0)->whereIn('user_id',User::where('active',true)->where('role','member')->select('id'))->distinct()->count('user_id');
  $this->actingAs($a)->postJson('/api/v1/admin/announcements',$this->sendData('project',$p->id,$count))->assertCreated()->assertJsonPath('recipient_count',$count);
  $this->assertDatabaseCount('member_notices',$count);
  $this->actingAs($out)->getJson('/api/v1/notifications')->assertJsonCount(0,'notices.data');
  $this->assertSame($wallet,WalletEntry::count());$this->assertSame($investments,GameInvestment::count());
 }
 public function test_project_events_are_deduplicated_and_report_preferences_respected():void{
  [$a,$f,$u,$out,$p]=$this->fixture();
  $s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();app(StageService::class)->open($a,$s->id);
  $this->seed(DemoPresentationSeeder::class);$r=DB::table('project_weekly_reports')->where('game_project_id',$p->id)->first();
  $this->actingAs($a)->postJson('/api/v1/production/projects/'.$p->id.'/reports/'.$r->id.'/publish')->assertOk();
  $this->actingAs($u)->putJson('/api/v1/notifications/preferences',['reminders'=>false,'reports'=>false])->assertOk();
  $this->postJson('/api/v1/notifications/sync')->assertOk();
  $this->assertDatabaseHas('member_notices',['user_id'=>$u->id,'event_key'=>'stage:'.$s->id.':open']);
  $this->assertDatabaseMissing('member_notices',['user_id'=>$u->id,'event_key'=>'report:'.$r->id]);
  $this->putJson('/api/v1/notifications/preferences',['reminders'=>true,'reports'=>true])->assertOk();
  $this->postJson('/api/v1/notifications/sync')->assertOk();$this->postJson('/api/v1/notifications/sync')->assertOk()->assertJsonPath('created',0);
  $this->assertDatabaseHas('member_notices',['user_id'=>$u->id,'event_key'=>'report:'.$r->id]);
  $this->assertSame(1,DB::table('member_notices')->where('user_id',$u->id)->where('event_key','report:'.$r->id)->count());
  $this->actingAs($out)->postJson('/api/v1/notifications/sync')->assertOk();
  $this->assertDatabaseMissing('member_notices',['user_id'=>$out->id,'event_key'=>'stage:'.$s->id.':open']);
  $this->assertDatabaseMissing('member_notices',['user_id'=>$out->id,'event_key'=>'report:'.$r->id]);
  $this->actingAs($f)->getJson('/api/v1/notifications')->assertForbidden();
 }
 public function test_reminder_only_for_eligible_seat_and_expires():void{
  [$a,$f,$u,$out,$p]=$this->fixture();
  $s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();
  $s->update(['status'=>'voting']);
  $cid=DB::table('stage_councils')->insertGetId(['project_stage_id'=>$s->id,'starts_at'=>now()->subHours(90),'ends_at'=>now()->addHours(6),'status'=>'running','settled_rounds'=>2,'created_at'=>now()->subHours(90),'updated_at'=>now()]);
  DB::table('council_seats')->insert(['council_id'=>$cid,'user_id'=>$u->id,'stake'=>2000000]);
  $observer=User::where('mobile','09120000022')->firstOrFail();
  $this->actingAs($observer)->postJson('/api/v1/notifications/sync')->assertOk();
  $this->assertDatabaseMissing('member_notices',['user_id'=>$observer->id,'category'=>'reminder']);
  $this->actingAs($u)->putJson('/api/v1/notifications/preferences',['reminders'=>false,'reports'=>true])->assertOk();
  $this->postJson('/api/v1/notifications/sync')->assertOk();
  $this->assertDatabaseMissing('member_notices',['user_id'=>$u->id,'category'=>'reminder']);
  $this->putJson('/api/v1/notifications/preferences',['reminders'=>true,'reports'=>true])->assertOk();
  $this->postJson('/api/v1/notifications/sync')->assertOk();
  $this->assertDatabaseHas('member_notices',['user_id'=>$u->id,'event_key'=>'council:'.$cid.':final_vote:reminder']);
  $this->travel(7)->hours();
  $r=$this->getJson('/api/v1/notifications')->assertOk()->json('notices.data');
  $this->assertFalse(collect($r)->contains(fn($n)=>$n['category']==='reminder'));
 }

}
