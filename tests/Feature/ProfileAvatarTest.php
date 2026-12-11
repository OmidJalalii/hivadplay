<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class ProfileAvatarTest extends TestCase {
 use RefreshDatabase;
 private function account(string $role,string $mobile):User{return User::create(['name'=>'تصویر آزمایشی','mobile'=>$mobile,'role'=>$role,'membership_level'=>1,'active'=>true]);}
 public function test_all_roles_can_replace_and_remove_only_their_own_avatar():void{
  Storage::fake('local');
  $member=$this->account('member','09120000991');$admin=$this->account('admin','09120000992');$team=$this->account('production','09120000993');$finance=$this->account('finance','09120000994');
  foreach([$member,$admin,$team,$finance] as $user){
   $this->actingAs($user);
   $this->postJson('/api/v1/me/avatar',['image'=>UploadedFile::fake()->image('bad.jpg',320,240)])->assertUnprocessable();
   $url=$this->postJson('/api/v1/me/avatar',['image'=>UploadedFile::fake()->image('profile.jpg',512,512),'user_id'=>$member->id])->assertOk()->assertJsonPath('user.id',$user->id)->json('user.avatar_url');
   $this->assertNotNull($url);$old=$user->fresh()->avatar_path;Storage::disk('local')->assertExists($old);
   $this->get($url)->assertOk()->assertHeader('Content-Type','image/jpeg');
   $this->postJson('/api/v1/me/avatar',['image'=>UploadedFile::fake()->image('new.jpg',512,512)])->assertOk();
   Storage::disk('local')->assertMissing($old);$path=$user->fresh()->avatar_path;
   if($user->id!==$member->id){$this->actingAs($member)->getJson('/api/v1/users/'.$user->id.'/avatar')->assertForbidden();}
   $this->actingAs($admin)->get('/api/v1/users/'.$user->id.'/avatar')->assertOk();
   $this->actingAs($user)->deleteJson('/api/v1/me/avatar')->assertOk()->assertJsonPath('user.avatar_url',null);
   Storage::disk('local')->assertMissing($path);$this->assertNull($user->fresh()->avatar_path);
   $this->assertDatabaseHas('audit_logs',['actor_id'=>$user->id,'action'=>'profile.avatar_removed']);
  }
 }
}
