<?php
namespace Tests\Feature;
use App\Models\{User,GameProject,GameInvestment};
use App\Services\ProductionReportService;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\{Carbon,Str};
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PhaseEightTest extends TestCase {
 use RefreshDatabase;
 private function fixture():array{
  $this->seed(DemoSeeder::class);
  return [User::where('mobile','09120000001')->firstOrFail(),User::where('mobile','09120000002')->firstOrFail(),User::where('mobile','09120000021')->firstOrFail(),User::where('mobile','09120000005')->firstOrFail(),GameProject::where('code','demo-stage-lab')->firstOrFail(),GameProject::where('code','!=','demo-stage-lab')->firstOrFail()];
 }
 private function staffUrl(GameProject $p):string{return '/api/v1/production/projects/'.$p->id.'/reports';}
 private function memberUrl(GameProject $p):string{return '/api/v1/projects/'.$p->id.'/reports';}
 private function fields(array $extra=[]):array{return $extra+['week_start'=>app(ProductionReportService::class)->lastCompleteWeek()->toDateString(),'progress'=>25,'completed_work'=>'نمونه اولیه ساخته شد','blockers'=>'ندارد','next_plan'=>'تست گیم‌پلی','downloads'=>0,'sales_units'=>0,'metrics_source'=>'بازی هنوز منتشر نشده','revision_reason'=>null];}
 private function draftReport(User $u,GameProject $p,array $extra=[]):int{return $this->actingAs($u)->postJson($this->staffUrl($p),$this->fields($extra))->assertCreated()->json('id');}
 private function publishReport(User $u,GameProject $p,int $id):void{$this->actingAs($u)->postJson($this->staffUrl($p).'/'.$id.'/publish')->assertOk();}
 private function postFinance(User $u,GameProject $p,int $amount,string $kind,string $date):void{
  $url='/api/v1/finance/projects/'.$p->id.'/entries';
  $id=$this->actingAs($u)->postJson($url,['kind'=>$kind,'category'=>$kind==='revenue'?'game_sales':'production','amount'=>$amount,'occurred_on'=>$date,'reference'=>'TEST-'.Str::uuid(),'description'=>'آزمایشی','request_key'=>(string)Str::uuid()])->assertCreated()->json('id');
  $this->postJson($url.'/'.$id.'/review',['action'=>'post','reason'=>'تأیید آزمایشی'])->assertOk();
 }
 public function test_draft_and_published_reports_have_role_and_project_isolation():void{
  [$a,$prod,$u,$out,$p,$other]=$this->fixture();$id=$this->draftReport($prod,$p);
  $this->postJson($this->staffUrl($p).'/'.$id.'/publish')->assertForbidden();
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertOk()->assertJsonCount(0,'reports.data');
  $this->getJson('/api/v1/stages')->assertOk()->assertJsonPath('projects.0.journey.sections.latest_report_id',null)->assertJsonPath('projects.0.journey.sections.completed_stages',0);
  $this->getJson($this->staffUrl($p))->assertForbidden();
  $this->postJson($this->staffUrl($p),$this->fields())->assertForbidden();
  $this->actingAs($out)->getJson($this->memberUrl($p))->assertForbidden();
  $this->publishReport($a,$p,$id);
  $this->actingAs($u)->getJson('/api/v1/stages')->assertOk()->assertJsonPath('projects.0.journey.sections.latest_report_id',$id);
  $this->actingAs($a)->postJson($this->staffUrl($other).'/'.$id.'/publish')->assertNotFound();
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonCount(1,'reports.data')->assertJsonPath('reports.data.0.snapshot.revenue',0)->assertJsonPath('reports.data.0.snapshot.expense',0)->assertJsonPath('reports.data.0.downloads',0)->assertJsonMissingPath('reports.data.0.created_by');
 }
 public function test_week_validation_and_immutable_report_revision():void{
  [$a,$prod,$u,$out,$p]=$this->fixture();$url=$this->staffUrl($p);
  $this->actingAs($prod)->postJson($url,$this->fields(['week_start'=>app(ProductionReportService::class)->lastCompleteWeek()->addDay()->toDateString()]))->assertUnprocessable();
  $id=$this->draftReport($prod,$p);
  $this->postJson($url,$this->fields())->assertUnprocessable();
  $this->putJson($url.'/'.$id,$this->fields(['progress'=>40]))->assertOk();
  $this->publishReport($a,$p,$id);
  $this->putJson($url.'/'.$id,$this->fields(['progress'=>90]))->assertUnprocessable();
  $this->postJson($url,$this->fields())->assertUnprocessable();
  $rev=$this->draftReport($prod,$p,['progress'=>50,'revision_reason'=>'اصلاح برآورد تیم']);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonPath('reports.data.0.progress',40);
  $this->publishReport($a,$p,$rev);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonCount(1,'reports.data')->assertJsonPath('reports.data.0.revision',2)->assertJsonPath('reports.data.0.progress',50);
  $this->assertDatabaseHas('project_weekly_reports',['id'=>$id,'progress'=>40,'state'=>'published']);
  $current=now()->startOfWeek(Carbon::SATURDAY)->toDateString();
  $draft=$this->draftReport($prod,$p,['week_start'=>$current]);
  $this->actingAs($a)->postJson($url.'/'.$draft.'/publish')->assertUnprocessable();
 }
 public function test_financial_snapshot_uses_only_posted_entries_in_the_same_week_and_project():void{
  [$a,$prod,$u,$out,$p,$other]=$this->fixture();$start=app(ProductionReportService::class)->lastCompleteWeek()->toDateString();
  $this->postFinance($a,$p,3000000,'revenue',$start);$this->postFinance($a,$p,500000,'expense',$start);
  $this->postFinance($a,$other,9000000,'revenue',$start);$this->postFinance($a,$p,100000,'revenue',now()->toDateString());
  $id=$this->draftReport($prod,$p);$this->publishReport($a,$p,$id);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonPath('reports.data.0.snapshot.revenue',3000000)->assertJsonPath('reports.data.0.snapshot.expense',500000)->assertJsonPath('reports.data.0.snapshot.operating_result',2500000)->assertJsonPath('reports.data.0.snapshot.finance_entry_count',2);
  $this->postFinance($a,$p,2000000,'revenue',$start);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonPath('reports.data.0.snapshot.revenue',3000000);
 }
 public function test_private_image_requires_staff_or_published_report_owner():void{
  Storage::fake('local');[$a,$prod,$u,$out,$p,$other]=$this->fixture();$id=$this->draftReport($prod,$p);
  $bytes=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aBl8AAAAASUVORK5CYII=');
  $file=UploadedFile::fake()->createWithContent('proof.png',$bytes);
  $media=$this->post($this->staffUrl($p).'/'.$id.'/media',['image'=>$file,'caption'=>'تصویر نمونه'],['Accept'=>'application/json'])->assertCreated()->json('id');
  $url=$this->memberUrl($p).'/'.$id.'/media/'.$media;
  $this->actingAs($u)->get($url)->assertForbidden();
  $this->actingAs($prod)->get($url)->assertOk()->assertHeader('Content-Type','image/png');
  $this->publishReport($a,$p,$id);
  $this->actingAs($out)->get($url)->assertForbidden();
  $this->actingAs($u)->get($url)->assertOk()->assertHeader('X-Content-Type-Options','nosniff');
  $this->get($this->memberUrl($other).'/'.$id.'/media/'.$media)->assertNotFound();
  $this->actingAs($prod)->deleteJson($this->staffUrl($p).'/'.$id.'/media/'.$media)->assertUnprocessable();
 }
 public function test_missing_week_is_visible_even_with_no_sales():void{
  [$a,$prod,$u,$out,$p]=$this->fixture();$week=app(ProductionReportService::class)->lastCompleteWeek();
  GameInvestment::where('game_project_id',$p->id)->update(['created_at'=>$week->copy()->addDay()]);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonPath('coverage.missing_count',1);
  $id=$this->draftReport($prod,$p);$this->publishReport($a,$p,$id);
  $this->actingAs($u)->getJson($this->memberUrl($p))->assertJsonPath('coverage.missing_count',0)->assertJsonPath('reports.data.0.snapshot.revenue',0);
 }
}
