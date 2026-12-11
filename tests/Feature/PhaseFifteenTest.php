<?php
namespace Tests\Feature;
use App\Models\{User,WalletEntry,GameInvestment};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PhaseFifteenTest extends TestCase {
 use RefreshDatabase;
 private function lead(array $over=[]):array{return $over+['mobile'=>'09129999999','interest'=>'learning','consent'=>true];}
 public function test_landing_is_public_but_contains_no_internal_project_or_member_data():void{
  $this->seed(DemoSeeder::class);
  $this->withoutVite()->get('/')->assertOk()->assertSee('در خلقش سهیم باش.')->assertSee('ثبت علاقه‌مندی')->assertDontSee('09120000021')->assertDontSee('شهر نورانی');
  $this->withoutVite()->get('/login')->assertOk()->assertSee('id="app"',false);
  $this->getJson('/api/v1/market')->assertUnauthorized();
  $this->getJson('/api/v1/admin/leads')->assertUnauthorized();
 }
 public function test_consent_validation_normalization_and_deduplication_without_creating_members():void{
  $this->seed(DemoSeeder::class);$u=User::count();$w=WalletEntry::count();$i=GameInvestment::count();
  $this->postJson('/api/v1/public/interest',$this->lead(['consent'=>false]))->assertUnprocessable();
  $this->postJson('/api/v1/public/interest',$this->lead(['mobile'=>'123']))->assertUnprocessable();
  $r=$this->postJson('/api/v1/public/interest',$this->lead(['mobile'=>'۰۹۱۲۹۹۹۹۹۹۹']))->assertCreated()->json();
  $this->postJson('/api/v1/public/interest',$this->lead(['interest'=>'community']))->assertCreated()->assertExactJson($r);
  $this->assertDatabaseCount('interest_leads',1);$this->assertDatabaseHas('interest_leads',['mobile'=>'09129999999','interest'=>'learning','state'=>'new']);
  $this->assertSame($u,User::count());$this->assertSame($w,WalletEntry::count());$this->assertSame($i,GameInvestment::count());
 }
 public function test_admin_can_review_and_delete_but_members_and_staff_cannot():void{
  $this->seed(DemoSeeder::class);$this->postJson('/api/v1/public/interest',$this->lead())->assertCreated();$id=DB::table('interest_leads')->value('id');
  foreach(['09120000003','09120000021'] as $mobile){$this->actingAs(User::where('mobile',$mobile)->firstOrFail())->getJson('/api/v1/admin/leads')->assertForbidden();$this->putJson('/api/v1/admin/leads/'.$id,['state'=>'closed','note'=>'نمونه'])->assertForbidden();}
  $this->actingAs(User::where('mobile','09120000001')->firstOrFail())->getJson('/api/v1/admin/leads?state=new')->assertJsonPath('leads.data.0.mobile','09129999999')->assertJsonPath('counts.new',1);
  $this->putJson('/api/v1/admin/leads/'.$id,['state'=>'contacted','note'=>'پیگیری آزمایشی'])->assertOk();
  $this->putJson('/api/v1/admin/leads/'.$id,['state'=>'closed','note'=>'پایان بررسی'])->assertOk();
  $this->putJson('/api/v1/admin/leads/'.$id,['state'=>'contacted','note'=>'بازگشایی'])->assertUnprocessable();
  $this->deleteJson('/api/v1/admin/leads/'.$id,['confirm'=>false])->assertUnprocessable();
  $this->deleteJson('/api/v1/admin/leads/'.$id,['confirm'=>true])->assertOk();
  $this->assertDatabaseCount('interest_leads',0);
 }
 public function test_real_lead_collection_is_disabled_outside_demo():void{
  config(['hivad.demo_mode'=>false]);$this->postJson('/api/v1/public/interest',$this->lead())->assertForbidden();$this->assertDatabaseCount('interest_leads',0);
 }

 public function test_private_crm_configuration_and_fresh_consent_after_demo():void{
  $this->seed(DemoSeeder::class);
  \Illuminate\Support\Facades\Storage::fake('local');
  \Illuminate\Support\Facades\Http::fake(fn()=>\Illuminate\Support\Facades\Http::response(['success'=>false]));
  config(['hivad.consultation_enabled'=>false,'hivad.consultation_webhook_url'=>null]);
  $route='https://localhost/api/v1/admin/leads/crm';
  $payload=['webhook'=>'https://crm.hivadit.com/api/lead-capture/example-test-key'];
  $this->postJson('/api/v1/public/interest',$this->lead())->assertCreated();
  $admin=User::where('mobile','09120000001')->firstOrFail();
  $this->actingAs($admin)->putJson($route,$payload)->assertForbidden();
  config(['hivad.demo_mode'=>false]);
  $this->actingAs(User::where('mobile','09120000021')->firstOrFail())->putJson($route,$payload)->assertForbidden();
  $this->actingAs($admin)->putJson('http://localhost/api/v1/admin/leads/crm',$payload)->assertForbidden();
  $this->putJson($route,['webhook'=>$payload['webhook'].'?redirect=1'])->assertUnprocessable();
  $this->putJson($route,$payload)->assertExactJson(['enabled'=>true]);
  $this->assertStringNotContainsString('example-test-key',\Illuminate\Support\Facades\Storage::disk('local')->get('integrations/consultation.enc'));
  $this->getJson('https://localhost/api/v1/admin/leads')->assertJsonPath('crm.enabled',true)->assertDontSee('example-test-key');
  \Illuminate\Support\Facades\Http::assertNothingSent();
  $this->postJson('/api/v1/public/interest',$this->lead())->assertCreated();
  $this->assertDatabaseHas('interest_leads',['mobile'=>'09129999999','crm_status'=>'pending','consent_version'=>'consult-v1']);
  \Illuminate\Support\Facades\Http::assertSentCount(1);
  $this->deleteJson($route)->assertExactJson(['enabled'=>false]);
 }
 public function test_real_consultation_uses_server_webhook_once_and_keeps_failed_lead():void{
  config(['hivad.demo_mode'=>false,'hivad.consultation_enabled'=>true,'hivad.consultation_webhook_url'=>'https://crm.hivadit.com/api/lead-capture/example-test-key']);
  \Illuminate\Support\Facades\Http::preventStrayRequests();
  \Illuminate\Support\Facades\Http::fake(['https://crm.hivadit.com/*'=>\Illuminate\Support\Facades\Http::response(['ok'=>true],201)]);
  $this->postJson('/api/v1/public/interest',$this->lead())->assertCreated();
  $this->postJson('/api/v1/public/interest',$this->lead())->assertCreated();
  \Illuminate\Support\Facades\Http::assertSentCount(1);
  \Illuminate\Support\Facades\Http::assertSent(fn($r)=>$r['phone']==='09129999999'&&$r['name']==='مخاطب هیواد پلی');
  $this->assertDatabaseHas('interest_leads',['mobile'=>'09129999999','crm_status'=>'sent']);
  config(['hivad.consultation_webhook_url'=>'https://invalid.example/api/lead-capture/example-test-key']);
  $this->postJson('/api/v1/public/interest',$this->lead(['mobile'=>'09129999998']))->assertCreated();
  $this->assertDatabaseHas('interest_leads',['mobile'=>'09129999998','crm_status'=>'pending']);
  \Illuminate\Support\Facades\Http::assertSentCount(1);
 }
}
