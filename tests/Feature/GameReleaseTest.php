<?php
namespace Tests\Feature;
use App\Models\{GameProject,ProjectStage,User};
use App\Services\ProductionReportService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;
class GameReleaseTest extends TestCase {
 use RefreshDatabase;
 public function test_release_is_approved_and_private_and_reports_do_not_double_count():void{
  Storage::fake('local');$this->seed(DemoSeeder::class);
  $a=User::where('mobile','09120000001')->firstOrFail();$prod=User::where('mobile','09120000002')->firstOrFail();$u=User::where('mobile','09120000021')->firstOrFail();$out=User::where('mobile','09120000005')->firstOrFail();$p=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $root='/api/v1/production/projects/'.$p->id.'/release';$member='/api/v1/projects/'.$p->id.'/release';
  $d=['title'=>'شهر نورانی','description'=>'معرفی نسخه نهایی','version'=>'1.0','links'=>[['label'=>'نسخه وب','url'=>'https://example.com/game']]];
  $this->actingAs($u)->putJson($root,$d)->assertForbidden();$this->actingAs($prod)->putJson($root,$d)->assertOk();
  $bad=$d;$bad['links'][0]['url']='javascript:alert(1)';$this->putJson($root,$bad)->assertUnprocessable();
  $id=$this->post($root.'/media',['file'=>UploadedFile::fake()->image('cover.png',320,180),'caption'=>'نمای بازی'],['Accept'=>'application/json'])->assertCreated()->json('id');
  $this->postJson($root.'/publish')->assertForbidden();$this->actingAs($a)->postJson($root.'/publish')->assertUnprocessable();
  $this->actingAs($u)->getJson($member)->assertOk()->assertJsonPath('released',false);$this->get($member.'/media/'.$id)->assertNotFound();
  ProjectStage::where('game_project_id',$p->id)->update(['status'=>'completed']);
  $this->actingAs($a)->postJson($root.'/publish')->assertOk();
  $p->refresh();$this->assertNotNull($p->released_at);$this->assertArrayNotHasKey('release_draft',$p->toArray());$this->assertArrayNotHasKey('release_profile',$p->toArray());
  $this->actingAs($out)->getJson($member)->assertForbidden();$this->get($member.'/media/'.$id)->assertForbidden();
  $this->actingAs($u)->getJson($member)->assertOk()->assertJsonPath('released',true)->assertJsonPath('profile.title','شهر نورانی')->assertJsonPath('metrics.installs',null)->assertJsonMissingPath('profile.media.0.path');
  $this->get($member.'/media/'.$id)->assertOk();
  $week=app(ProductionReportService::class)->lastCompleteWeek()->toDateString();$p->update(['released_at'=>$week.' 00:00:00']);
  $reports='/api/v1/production/projects/'.$p->id.'/reports';$fields=['week_start'=>$week,'progress'=>100,'completed_work'=>'انتشار','blockers'=>'ندارد','next_plan'=>'پایش','downloads'=>100,'installs'=>80,'sales_units'=>10,'metrics_source'=>'گزارش آزمایشی فروشگاه'];
  $r1=$this->actingAs($prod)->postJson($reports,$fields)->assertCreated()->json('id');$this->actingAs($a)->postJson($reports.'/'.$r1.'/publish')->assertOk();
  $fields['downloads']=120;$fields['installs']=95;$fields['revision_reason']='اصلاح آمار';$r2=$this->actingAs($prod)->postJson($reports,$fields)->assertCreated()->json('id');$this->actingAs($a)->postJson($reports.'/'.$r2.'/publish')->assertOk();
  $this->actingAs($u)->getJson($member)->assertOk()->assertJsonPath('metrics.weeks',1)->assertJsonPath('metrics.downloads',120)->assertJsonPath('metrics.installs',95)->assertJsonPath('metrics.sales',10)->assertJsonPath('settlement_enabled',false);
  $this->actingAs($prod)->deleteJson($root.'/media/'.$id)->assertOk();$this->actingAs($u)->get($member.'/media/'.$id)->assertOk(); // published snapshot unaffected
  $this->actingAs($a)->postJson($root.'/publish')->assertOk();$this->actingAs($u)->get($member.'/media/'.$id)->assertNotFound();
 }
}
