<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class PhaseOneTest extends TestCase {
    use RefreshDatabase;
    private function account(array $overrides=[]):User{return User::create(array_merge(['name'=>'کاربر تست','mobile'=>'09120000991','role'=>'member','membership_level'=>1,'active'=>true],$overrides));}
    public function test_demo_otp_and_persian_number_login():void{
        $u=$this->account();
        $this->postJson('/api/v1/auth/request',['mobile'=>'۰۹۱۲۰۰۰۰۹۹۱'])->assertOk()->assertJsonPath('demo',true);
        $this->postJson('/api/v1/auth/verify',['code'=>'۱۲۳۴۵'])->assertOk()->assertJsonPath('user.id',$u->id);
        $this->assertAuthenticatedAs($u);
        $this->getJson('/api/v1/me')->assertOk()->assertJsonPath('user.role','member');
        $this->assertNotNull($u->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs',['actor_id'=>$u->id,'action'=>'auth.login']);
    }
    public function test_unknown_number_and_direct_verification_rejected():void{
        $this->postJson('/api/v1/auth/request',['mobile'=>'09120000999'])->assertUnprocessable();
        $this->postJson('/api/v1/auth/verify',['code'=>'12345'])->assertUnprocessable();
        $this->assertGuest();
    }
    public function test_inactive_number_rejected():void{
        $this->account(['active'=>false]);
        $this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertUnprocessable();
    }
    public function test_wrong_code_and_attempt_limit():void{
        $this->account();$this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk();
        for($i=0;$i<5;$i++)$this->postJson('/api/v1/auth/verify',['code'=>'99999'])->assertUnprocessable();
        $this->postJson('/api/v1/auth/verify',['code'=>'12345'])->assertUnprocessable();$this->assertGuest();
    }
    public function test_expired_code_rejected():void{
        $this->account();$this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk();
        $this->travel(4)->minutes();$this->postJson('/api/v1/auth/verify',['code'=>'12345'])->assertUnprocessable();$this->assertGuest();
    }
    public function test_retry_in_same_session_reuses_sent_code_until_resend_is_available():void{
        $this->travelTo(now()->startOfSecond());
        $this->account();$this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk();
        $this->travel(20)->seconds();
        $this->postJson('/api/v1/auth/request',['mobile'=>'+989120000991'])->assertOk()
            ->assertJsonPath('reused',true)->assertJsonPath('resend_in',40)->assertJsonPath('expires_in',160);
        $this->travel(41)->seconds();
        $this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk()->assertJsonPath('expires_in',180);
    }
    public function test_resend_from_another_session_returns_remaining_wait():void{
        $this->travelTo(now()->startOfSecond());
        $this->account();$this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk();
        $this->travel(20)->seconds();
        $this->withSession(['hivad_otp'=>null])->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])
            ->assertStatus(429)->assertHeader('Retry-After','40')->assertJsonPath('retry_after',40)
            ->assertJsonPath('retry_scope','mobile');
    }
    public function test_failed_sms_has_short_retry_and_does_not_create_a_code():void{
        $this->account();config(['hivad.demo_mode'=>false,'hivad.otp_driver'=>'webhook','hivad.sms_endpoint'=>'https://sms.example.invalid/send','hivad.sms_token'=>'test-token']);
        Http::fake(['sms.example.invalid/*'=>Http::sequence()->push([],503)->push([],200)]);
        $request=['mobile'=>'09120000991'];
        $this->postJson('/api/v1/auth/request',$request)->assertStatus(503)->assertHeader('Retry-After','15')->assertSessionMissing('hivad_otp');
        $this->travel(16)->seconds();
        $this->postJson('/api/v1/auth/request',$request)->assertOk()->assertJsonPath('resend_in',60);
        $this->postJson('/api/v1/auth/request',$request)->assertOk()->assertJsonPath('reused',true);
        Http::assertSentCount(2);
    }
    public function test_member_cannot_access_admin_routes():void{
        $this->actingAs($this->account());$this->getJson('/api/v1/admin/users')->assertForbidden();
        $this->postJson('/api/v1/admin/users',['name'=>'x'])->assertForbidden();
    }
    public function test_admin_creates_and_updates_allowed_user():void{
        $admin=$this->account(['role'=>'admin']);$this->actingAs($admin);
        $payload=['name'=>'عضو جدید','mobile'=>'+989120000992','role'=>'member','membership_level'=>1,'active'=>true];
        $id=$this->postJson('/api/v1/admin/users',$payload)->assertCreated()->assertJsonPath('user.mobile','09120000992')->json('user.id');
        $this->postJson('/api/v1/admin/users',$payload)->assertUnprocessable();
        $payload['active']=false;
        $this->putJson('/api/v1/admin/users/'.$id,$payload)->assertOk()->assertJsonPath('user.active',false);
        $this->getJson('/api/v1/admin/users?active=0')->assertOk()->assertJsonPath('total',1);
        $this->getJson('/api/v1/admin/dashboard')->assertOk()->assertJsonPath('counts.total',2)->assertJsonPath('counts.active',1);
        $this->assertDatabaseHas('audit_logs',['actor_id'=>$admin->id,'subject_id'=>$id,'action'=>'user.updated']);
    }
    public function test_admin_cannot_disable_self():void{
        $a=$this->account(['role'=>'admin']);
        $this->actingAs($a)->putJson('/api/v1/admin/users/'.$a->id,['name'=>$a->name,'mobile'=>$a->mobile,'role'=>'admin','membership_level'=>1,'active'=>false])->assertUnprocessable();
        $this->assertTrue($a->fresh()->active);
    }
    public function test_deactivated_session_is_denied():void{
        $u=$this->account();$this->actingAs($u);$u->update(['active'=>false]);
        $this->getJson('/api/v1/me')->assertForbidden();$this->assertGuest();
    }
    public function test_logout_invalidates_authentication():void{
        $this->actingAs($this->account());$this->postJson('/api/v1/auth/logout')->assertOk();$this->assertGuest();
    }
    public function test_fixed_otp_is_disabled_without_demo_flag():void{
        $this->account();config(['hivad.demo_mode'=>false]);
        $this->getJson('/api/v1/config')->assertJsonPath('demo',false);
        $this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertStatus(503);
    }
    public function test_webhook_adapter_uses_generated_code_and_bearer_auth():void{
        $this->account();config(['hivad.demo_mode'=>false,'hivad.otp_driver'=>'webhook','hivad.sms_endpoint'=>'https://sms.example.invalid/send','hivad.sms_token'=>'test-token']);
        Http::fake(['sms.example.invalid/*'=>Http::response([],200)]);
        $this->postJson('/api/v1/auth/request',['mobile'=>'09120000991'])->assertOk()->assertJsonPath('demo',false);
        $sent=Http::recorded()->first()[0];
        $this->assertSame('09120000991',$sent['mobile']);$this->assertMatchesRegularExpression('/^[0-9]{5}$/D',$sent['code']);
        $this->assertTrue($sent->hasHeader('Authorization','Bearer test-token'));
        $this->postJson('/api/v1/auth/verify',['code'=>$sent['code']])->assertOk();
    }
}

