<?php
namespace Tests\Feature;
use App\Models\{GameInvestment,WalletEntry,GameProject};
use Database\Seeders\{DemoSeeder,DemoPresentationSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class DemoPresentationTest extends TestCase {
 use RefreshDatabase;
 public function test_optional_demo_draft_preserves_financial_and_project_state():void{
  $this->seed(DemoSeeder::class);
  $p=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $wallet=WalletEntry::count();$investments=GameInvestment::count();$before=$p->toArray();
  $this->seed(DemoPresentationSeeder::class);
  $this->seed(DemoPresentationSeeder::class);
  $this->assertDatabaseCount('project_weekly_reports',1);
  $this->assertDatabaseHas('project_weekly_reports',['game_project_id'=>$p->id,'state'=>'draft','published_at'=>null,'downloads'=>0,'sales_units'=>0]);
  $this->assertSame($before,$p->fresh()->toArray());
  $this->assertSame($wallet,WalletEntry::count());$this->assertSame($investments,GameInvestment::count());
  $this->assertDatabaseCount('project_finance_entries',0);
 }
}
