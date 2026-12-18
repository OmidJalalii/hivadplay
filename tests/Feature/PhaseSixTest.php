<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage};
use App\Services\StageService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\TestCase;

class PhaseSixTest extends TestCase {
 use RefreshDatabase;
 private function room(int $active=8):array {
  $this->seed(DemoSeeder::class);
  $admin=User::where('mobile','09120000001')->firstOrFail();
  $project=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $stage=ProjectStage::where('game_project_id',$project->id)->orderBy('position')->firstOrFail();
  $users=User::whereIn('mobile',array_map(fn($n)=>'091200000'.$n,range(21,28)))->orderBy('mobile')->get();
  $svc=app(StageService::class);$svc->open($admin,$stage->id);if($active<8){$first=$stage;$first->update(['status'=>'completed']);$stage=ProjectStage::where('game_project_id',$project->id)->where('position',4)->firstOrFail();$stage->update(['status'=>'preparation','rest_until'=>null,'rules'=>$first->rules]);if($stage->options()->where('approved',true)->count()<2){foreach($first->options()->get() as $option){$copy=$option->replicate();$copy->project_stage_id=$stage->id;$copy->save();}}$svc->open($admin,$stage->id);}
  foreach($users->take($active) as $u)$svc->join($u,$stage->id,0,(string)Str::uuid());
  $this->travel(49)->hours();$svc->close($admin,$stage->id);
  $this->actingAs($admin)->postJson('/api/v1/admin/stages/'.$stage->id.'/council/start')->assertOk();
  return [$admin,$project,$stage,$users];
 }
 private function url(ProjectStage $s):string{return '/api/v1/stages/'.$s->id.'/chat';}
 private function send(User $u,ProjectStage $s,array $d=[]){return $this->actingAs($u)->postJson($this->url($s),$d+['body'=>'پیشنهاد برای طراحی','request_key'=>(string)Str::uuid()]);}
 public function test_staff_can_post_a_private_image_and_hide_it_from_the_room():void{
  [$admin,$project,$stage,$users]=$this->room();
  $url=$this->url($stage);$key=(string)Str::uuid();Storage::fake('local');
  $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jR4kAAAAASUVORK5CYII=');
  $upload=fn()=>UploadedFile::fake()->createWithContent('photo.png',$png);
  $this->travel(25)->hours();
  $this->actingAs($users[0])->post($url,['image'=>$upload(),'request_key'=>$key],['Accept'=>'application/json'])->assertForbidden();
  $this->actingAs($admin)->getJson($url)->assertJsonPath('can_write',true);
  $id=$this->post($url,['image'=>$upload(),'request_key'=>$key],['Accept'=>'application/json'])->assertCreated()->json('id');
  $this->post($url,['image'=>$upload(),'request_key'=>$key],['Accept'=>'application/json'])->assertCreated()->assertJsonPath('id',$id);
  $this->assertCount(1,Storage::disk('local')->allFiles('stage-chat'));
  $image=$url.'/'.$id.'/image';
  $this->actingAs($users[0])->getJson($url)->assertJsonPath('messages.0.image_url',$image)->assertJsonPath('messages.0.staff',true);
  $this->get($image)->assertOk()->assertHeader('Content-Type','image/png');
  $outsider=User::where('mobile','09120000005')->firstOrFail();
  $this->actingAs($outsider)->get($image)->assertForbidden();
  $this->actingAs($admin)->postJson('/api/v1/admin/chat/'.$stage->id.'/'.$id,['action'=>'hide','reason'=>'بررسی عکس'])->assertOk();
  $this->actingAs($users[0])->getJson($url)->assertJsonPath('messages.0.image_url',null);
  $this->get($image)->assertNotFound();
 }
 public function test_room_is_private_and_observers_can_only_read():void{
  [$a,$p,$s,$users]=$this->room(7);$url=$this->url($s);
  $id=$this->send($users[0],$s)->assertCreated()->json('id');
  $this->actingAs($users[7])->getJson($url)->assertOk()->assertJsonPath('can_write',false)->assertJsonPath('messages.0.id',$id);
  $this->send($users[7],$s)->assertForbidden();
  $this->actingAs($users[7])->postJson($url.'/'.$id.'/reaction',['reaction'=>'helpful'])->assertForbidden();
  $outsider=User::where('mobile','09120000005')->firstOrFail();
  $this->actingAs($outsider)->getJson($url)->assertForbidden();
  $this->send($outsider,$s)->assertForbidden();
 }
 public function test_idempotent_messages_replies_and_reaction_replacement():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);$key=(string)Str::uuid();
  $id=$this->send($users[0],$s,['request_key'=>$key])->assertCreated()->json('id');
  $this->send($users[0],$s,['request_key'=>$key])->assertCreated()->assertJsonPath('id',$id);
  $this->send($users[0],$s,['request_key'=>$key,'body'=>'متن متفاوت'])->assertUnprocessable();
  $this->send($users[1],$s,['reply_to_id'=>$id,'body'=>'پاسخ'])->assertCreated();
  $this->actingAs($users[0])->postJson($url.'/'.$id.'/reaction',['reaction'=>'helpful'])->assertUnprocessable();
  $this->actingAs($users[1])->postJson($url.'/'.$id.'/reaction',['reaction'=>'helpful'])->assertOk();
  $this->postJson($url.'/'.$id.'/reaction',['reaction'=>'disagree'])->assertOk();
  $this->getJson($url)->assertJsonCount(2,'messages')->assertJsonPath('messages.0.helpful',0)->assertJsonPath('messages.0.disagree',1)->assertJsonPath('messages.1.reply.id',$id);
  $this->postJson($url.'/'.$id.'/reaction',['reaction'=>'none'])->assertOk();
  $this->assertDatabaseCount('stage_message_reactions',0);
 }
 public function test_reactions_remain_available_to_seated_members_outside_discussion():void{
  [$admin,$project,$stage,$users]=$this->room();
  $url=$this->url($stage);
  $id=$this->send($users[0],$stage)->assertCreated()->json('id');
  $this->travel(25)->hours();
  $this->actingAs($users[1])->getJson($url)->assertOk()
   ->assertJsonPath('can_write',false)->assertJsonPath('can_react',true)->assertJsonPath('investor_count',8);
  $this->postJson($url.'/'.$id.'/reaction',['reaction'=>'helpful'])->assertOk();
  $this->getJson($url)->assertJsonPath('messages.0.my_reaction','helpful');
 }
 public function test_cross_stage_reply_and_reaction_are_rejected():void{
  [$a,$p,$s,$users]=$this->room();$other=ProjectStage::where('game_project_id',$p->id)->where('id','!=',$s->id)->firstOrFail();
  $id=DB::table('stage_messages')->insertGetId(['project_stage_id'=>$other->id,'user_id'=>$users[0]->id,'body'=>'اتاق دیگر','request_key'=>(string)Str::uuid(),'created_at'=>now(),'updated_at'=>now()]);
  $this->send($users[1],$s,['reply_to_id'=>$id])->assertNotFound();
  $this->actingAs($users[1])->postJson($this->url($s).'/'.$id.'/reaction',['reaction'=>'helpful'])->assertNotFound();
 }
 public function test_reports_and_moderation_hide_content_and_replies():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);
  $id=$this->send($users[0],$s)->assertCreated()->json('id');
  $this->send($users[1],$s,['reply_to_id'=>$id])->assertCreated();
  $this->actingAs($users[1])->postJson($url.'/'.$id.'/report',['reason'=>'گزارش آزمایشی'])->assertOk();
  $this->postJson('/api/v1/admin/chat/'.$s->id.'/'.$id,['action'=>'hide','reason'=>'بررسی'])->assertForbidden();
  $this->actingAs($a)->getJson('/api/v1/admin/chat?reported=1')->assertJsonPath('pending_reports',1);
  $this->postJson('/api/v1/admin/chat/'.$s->id.'/'.$id,['action'=>'hide','reason'=>'بررسی'])->assertOk();
  $this->actingAs($users[1])->getJson($url)->assertJsonPath('messages.0.hidden',true)->assertJsonPath('messages.0.body',null)->assertJsonPath('messages.1.reply.excerpt','پیام در دسترس نیست');
  $this->actingAs($a)->postJson('/api/v1/admin/chat/'.$s->id.'/'.$id,['action'=>'restore','reason'=>'رفع مشکل'])->assertOk();
  $this->actingAs($users[1])->getJson($url)->assertJsonPath('messages.0.hidden',false);
  $this->assertDatabaseHas('audit_logs',['action'=>'chat.moderated']);
 }
 public function test_circles_are_opt_in_and_hidden_during_sealed_period():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);$option=$s->options()->firstOrFail()->id;
  $this->actingAs($users[0])->postJson($url.'/circle',['option_id'=>$option])->assertOk();
  $this->getJson($url)->assertJsonPath('my_circle',$option);
  $this->postJson($url.'/circle',['option_id'=>null])->assertOk();
  $this->assertDatabaseCount('stage_circles',0);
  $this->postJson($url.'/circle',['option_id'=>$option])->assertOk();
  $this->travel(25)->hours();
  $this->getJson($url)->assertJsonPath('can_write',false)->assertJsonCount(0,'circles')->assertJsonPath('my_circle',null);
  $this->send($users[0],$s)->assertForbidden();
  $this->assertDatabaseCount('council_ballots',0);
 }
 public function test_pause_and_final_vote_disable_discussion():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);
  $p->update(['paused'=>true]);$this->send($users[0],$s)->assertForbidden();$p->update(['paused'=>false]);
  $this->travel(61)->hours();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/council/settle')->assertOk();
  $this->postJson('/api/v1/admin/stages/'.$s->id.'/council/settle')->assertOk();$this->travel(24)->hours();
  $this->actingAs($users[0])->getJson($url)->assertJsonPath('phase','final_vote')->assertJsonPath('can_write',false);
  $this->send($users[0],$s)->assertForbidden();
 }
 public function test_chat_profiles_show_current_public_choice_and_weight_but_never_sealed_ballots():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);
  $options=$s->options()->where('approved',true)->orderBy('id')->get();
  $this->send($users[0],$s)->assertCreated();$this->send($users[1],$s)->assertCreated();
  $this->actingAs($users[0])->postJson('/api/v1/stages/'.$s->id.'/council/vote',['option_id'=>$options[0]->id])->assertOk();
  $this->actingAs($users[1])->getJson($url)->assertOk()
   ->assertJsonPath('messages.0.vote_profile.status','selected')
   ->assertJsonPath('messages.0.vote_profile.option',$options[0]->title)
   ->assertJsonPath('messages.0.vote_profile.influence',11.88)
   ->assertJsonPath('messages.1.vote_profile.status','unselected');
  $this->actingAs($users[0])->postJson('/api/v1/stages/'.$s->id.'/council/vote',['option_id'=>$options[1]->id])->assertOk();
  $this->actingAs($users[1])->getJson($url)->assertJsonPath('messages.0.vote_profile.option',$options[1]->title);
  $this->travel(61)->hours();$this->actingAs($a)->postJson('/api/v1/admin/stages/'.$s->id.'/council/settle')->assertOk();
  $this->postJson('/api/v1/admin/stages/'.$s->id.'/council/settle')->assertOk();$this->travel(24)->hours();
  $this->actingAs($users[0])->postJson('/api/v1/stages/'.$s->id.'/council/vote',['option_id'=>$options[0]->id])->assertOk();
  foreach([$users[1],$a] as $viewer)$this->actingAs($viewer)->getJson($url)->assertOk()
   ->assertJsonPath('messages.0.vote_profile.status','private')->assertJsonPath('messages.0.vote_profile.option',null)
   ->assertJsonPath('messages.1.vote_profile.status','private')->assertJsonPath('messages.1.vote_profile.option',null);
 }


 public function test_chat_avatars_are_room_scoped_and_hidden_messages_do_not_expose_them():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s);
  $disk=\Illuminate\Support\Facades\Storage::fake('local');
  $file=\Illuminate\Http\UploadedFile::fake()->image('avatar.jpg',512,512);
  $path=$disk->putFileAs('avatars',$file,'room-avatar.jpg');
  $users[0]->forceFill(['avatar_path'=>$path])->save();
  $id=$this->send($users[0],$s)->assertCreated()->json('id');
  $avatar=$this->actingAs($users[1])->getJson($url)->assertOk()->json('messages.0.avatar_url');
  $this->assertStringStartsWith($url.'/avatars/'.$users[0]->id.'?v=',$avatar);
  $this->get($avatar)->assertOk()->assertHeader('Content-Type','image/jpeg');
  $this->getJson('/api/v1/users/'.$users[0]->id.'/avatar')->assertForbidden();
  $this->getJson($url.'/avatars/'.$users[2]->id)->assertNotFound();
  $outsider=User::where('mobile','09120000005')->firstOrFail();
  $this->actingAs($outsider)->getJson($avatar)->assertForbidden();
  $this->actingAs($a)->postJson('/api/v1/admin/chat/'.$s->id.'/'.$id,['action'=>'hide','reason'=>'بررسی'])->assertOk();
  $this->actingAs($users[1])->getJson($url)->assertJsonPath('messages.0.avatar_url',null);
  $this->getJson($avatar)->assertNotFound();
 }

 public function test_investor_roster_includes_silent_observers_and_limits_avatar_access():void{
  [$a,$p,$s,$users]=$this->room(7);$url=$this->url($s).'/investors';
  $disk=\Illuminate\Support\Facades\Storage::fake('local');
  $path=$disk->putFileAs('avatars',\Illuminate\Http\UploadedFile::fake()->image('roster.jpg',512,512),'roster.jpg');
  $users[7]->forceFill(['avatar_path'=>$path])->save();
  $rows=$this->actingAs($users[0])->getJson($url)->assertOk()->assertJsonCount(8,'investors')->json('investors');
  $rows=collect($rows)->keyBy('id');
  $this->assertSame('voter',$rows[$users[0]->id]['status']);
  $this->assertGreaterThan(0,$rows[$users[0]->id]['influence']);
  $this->assertSame('observer',$rows[$users[7]->id]['status']);
  $this->assertEquals(0,$rows[$users[7]->id]['influence']);
  $this->assertArrayNotHasKey('amount',$rows[$users[0]->id]);$this->assertArrayNotHasKey('option',$rows[$users[0]->id]);
  $avatar=$rows[$users[7]->id]['avatar_url'];$this->get($avatar)->assertOk()->assertHeader('Content-Type','image/jpeg');
  $outsider=User::where('mobile','09120000005')->firstOrFail();
  $this->getJson($url.'/'.$outsider->id.'/avatar')->assertNotFound();
  $this->actingAs($outsider)->getJson($url)->assertForbidden();$this->getJson($avatar)->assertForbidden();
 }
 public function test_roster_wins_count_only_locked_final_decisions():void{
  [$a,$p,$s,$users]=$this->room();$url=$this->url($s).'/investors';$council='/api/v1/stages/'.$s->id.'/council';$admin='/api/v1/admin/stages/'.$s->id.'/council';
  $options=$s->options()->where('approved',true)->orderBy('id')->get();
  foreach($users as $i=>$u)$this->actingAs($u)->postJson($council.'/vote',['option_id'=>$options[$i===7?1:0]->id])->assertOk();
  $this->travel(61)->hours();$this->actingAs($a)->postJson($admin.'/settle')->assertOk();$this->postJson($admin.'/settle')->assertOk();$this->travel(24)->hours();
  $this->actingAs($users[0])->postJson($council.'/vote',['option_id'=>$options[0]->id])->assertOk();
  $before=$this->actingAs($users[1])->getJson($url)->assertOk()->json('investors');
  $this->assertSame(0,collect($before)->sum('wins'));
  $this->travel(12)->hours();$this->actingAs($a)->postJson($admin.'/finalize')->assertOk()->assertJsonPath('council.result.winner',$options[0]->id);
  $after=collect($this->actingAs($users[1])->getJson($url)->assertOk()->json('investors'))->keyBy('id');
  $this->assertSame(1,$after[$users[0]->id]['wins']);$this->assertSame(0,$after[$users[7]->id]['wins']);
  $this->assertSame(7,$after->sum('wins'));
 }
}
