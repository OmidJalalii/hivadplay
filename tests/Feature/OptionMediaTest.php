<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,ProjectStage};
use App\Services\StageService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
class OptionMediaTest extends TestCase {
 use RefreshDatabase;
 public function test_production_can_add_draft_media_and_only_published_options_are_readable_by_owners():void{
  $this->seed(DemoSeeder::class);Storage::fake('local');
  $a=User::where('mobile','09120000001')->firstOrFail();
  $staff=User::where('role','production')->firstOrFail();
  $member=User::where('mobile','09120000021')->firstOrFail();
  $outsider=User::where('mobile','09120000005')->firstOrFail();
  $p=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $s=ProjectStage::where('game_project_id',$p->id)->orderBy('position')->firstOrFail();
  $fields=['title'=>'رسانه آزمایشی','description'=>'نمونه','cost'=>0,'approved'=>true];
  $o=$this->actingAs($staff)->postJson('/api/v1/production/stages/'.$s->id.'/options',$fields)->assertOk()->assertJsonPath('option.approved',false)->json('option.id');
  $url='/api/v1/stages/'.$s->id.'/options/'.$o.'/media';
  $png=fn()=>UploadedFile::fake()->createWithContent('sample.png',base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII='));
  $ids=$this->actingAs($staff)->post($url,['files'=>[$png(),$png()]],['Accept'=>'application/json'])->assertCreated()->json('ids');
  $this->assertCount(2,$ids);
  $this->actingAs($member)->get($url.'/'.$ids[0])->assertForbidden();
  $this->actingAs($a)->putJson('/api/v1/admin/stages/'.$s->id.'/options/'.$o,$fields)->assertOk();
  $this->actingAs($staff)->deleteJson($url.'/'.$ids[0])->assertStatus(409);
  app(StageService::class)->open($a,$s->id);
  $this->actingAs($member)->get($url.'/'.$ids[0])->assertOk();
  $this->actingAs($outsider)->get($url.'/'.$ids[0])->assertForbidden();
  $this->actingAs($member)->post($url,['files'=>[$png()]],['Accept'=>'application/json'])->assertForbidden();
  $this->actingAs($a)->deleteJson($url.'/'.$ids[0])->assertStatus(409);
 }
}
