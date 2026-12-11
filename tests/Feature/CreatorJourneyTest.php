<?php
namespace Tests\Feature;
use App\Models\{GameProject,User};
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreatorJourneyTest extends TestCase {
 use RefreshDatabase;
 public function test_reviewed_build_scores_once_and_credits_require_consent():void{
  $this->seed(DemoSeeder::class);
  $prod=User::where('mobile','09120000002')->firstOrFail();
  $member=User::where('mobile','09120000021')->firstOrFail();
  $outside=User::where('mobile','09120000005')->firstOrFail();
  $project=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $base='/api/v1/projects/'.$project->id;
  $root=$base.'/playtest';
  $xp='/api/v1/experience';
  $this->actingAs($outside)->getJson($root)->assertForbidden();
  $fields=['version'=>'beta-1','url'=>'https://example.com/beta','notes'=>'آزمون ذخیره'];
  $this->actingAs($member)->postJson($root.'/versions',$fields)->assertForbidden();
  $id=$this->actingAs($prod)->postJson($root.'/versions',$fields)->assertOk()->json('id');
  $initial=$this->actingAs($member)->getJson($xp)->assertOk()->json('total');
  $this->getJson($xp.'/season')->assertOk();
  $this->putJson('/api/v1/admin/experience',[])->assertForbidden();
  $this->putJson($xp.'/frame',['frame'=>9])->assertUnprocessable();
  $report=['kind'=>'bug','build_id'=>$id,'body'=>'هنگام ذخیره مرحله بسته می‌شود'];
  $first=$this->postJson($root.'/feedback',$report)->assertOk()->json('id');
  $this->postJson($root.'/feedback',$report)->assertUnprocessable();
  $second=$this->postJson($root.'/feedback',array_merge($report,['body'=>'صدا در پایان قطع نمی‌شود']))->assertOk()->json('id');
  $this->getJson($xp)->assertJsonPath('total',$initial);
  foreach([$first,$second] as $ticket){
   $this->actingAs($prod)->postJson($root.'/feedback/'.$ticket,['reply'=>'رفع شد','state'=>'fixed'])->assertOk();
  }
  $this->actingAs($member)->getJson($xp)->assertJsonPath('total',$initial+40);
  $this->getJson($xp)->assertJsonPath('total',$initial+40);
  $this->getJson($base.'/credits')->assertNotFound();
  $project->update(['released_at'=>now()]);
  $this->putJson($base.'/credits',['visible'=>true,'alias'=>'هانا'])->assertUnprocessable();
  $this->putJson($base.'/credits',['visible'=>true,'alias'=>'هانا','confirm'=>true])->assertOk()->assertJsonPath('names.0','هانا');
  $this->putJson($base.'/credits',['visible'=>false])->assertOk()->assertJsonCount(0,'names');
  $this->actingAs($outside)->getJson($base.'/credits')->assertForbidden();
 }
}
