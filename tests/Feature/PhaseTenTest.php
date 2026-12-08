<?php
namespace Tests\Feature;
use App\Models\User;
use App\Services\ReleaseReadiness;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class PhaseTenTest extends TestCase {
 use RefreshDatabase;
 public function test_private_headers_on_success_and_denied_access():void{
  $this->getJson('/api/v1/config')->assertOk()->assertHeader('X-Content-Type-Options','nosniff')->assertHeader('X-Frame-Options','DENY')->assertHeader('Referrer-Policy','no-referrer');
  $this->seed(DemoSeeder::class);
  $u=User::where('mobile','09120000021')->firstOrFail();
  $r=$this->actingAs($u)->getJson('/api/v1/club')->assertOk();
  $this->assertStringContainsString('no-store',$r->headers->get('Cache-Control'));
  $this->getJson('/api/v1/admin/club')->assertForbidden();
 }
 public function test_release_is_closed_by_default_and_no_secret_in_check_output():void{
  $this->app->detectEnvironment(fn()=>'production');
  config(['hivad.release_enabled'=>false,'hivad.sms_token'=>'secret-example']);
  $r=app(ReleaseReadiness::class);
  $this->assertFalse($r->enabled());$this->assertFalse($r->checks()['release_explicitly_enabled']);
  $this->assertStringNotContainsString('secret-example',json_encode($r->checks()));
  $this->getJson('/api/v1/config')->assertStatus(503)->assertJsonMissingPath('demo');
 }
 public function test_even_enabled_release_rejects_demo_configuration():void{
  $this->app->detectEnvironment(fn()=>'production');
  config(['hivad.release_enabled'=>true,'hivad.demo_mode'=>true]);
  $this->assertFalse(app(ReleaseReadiness::class)->enabled());
  $this->getJson('/up')->assertStatus(503);
 }
 public function test_local_demo_blocks_non_loopback_requests():void{
  $this->app->detectEnvironment(fn()=>'local');
  config(['hivad.demo_mode'=>true]);
  $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.10'])->getJson('/api/v1/config')->assertForbidden();
 }
 public function test_financial_and_production_writes_fail_when_demo_disabled():void{
  $this->seed(DemoSeeder::class);$a=User::where('mobile','09120000001')->firstOrFail();
  $p=\App\Models\GameProject::where('code','demo-stage-lab')->firstOrFail();
  config(['hivad.demo_mode'=>false]);
  $this->actingAs($a)->postJson('/api/v1/finance/projects/'.$p->id.'/entries',['kind'=>'revenue','category'=>'game_sales','amount'=>1,'occurred_on'=>now()->toDateString(),'reference'=>'TEST','description'=>'TEST','request_key'=>(string)\Illuminate\Support\Str::uuid()])->assertForbidden();
  $this->assertDatabaseCount('project_finance_entries',0);
 }
}
