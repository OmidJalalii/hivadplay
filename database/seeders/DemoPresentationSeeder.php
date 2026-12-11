<?php
namespace Database\Seeders;
use App\Models\{GameProject,User};
use App\Services\ProductionReportService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoPresentationSeeder extends Seeder {
 public function run():void{
  if(!app()->environment(['local','testing'])||!config('hivad.demo_mode'))throw new \RuntimeException('Presentation fixture is demo only.');
  $p=GameProject::where('code','demo-stage-lab')->firstOrFail();
  $u=User::where('mobile','09120000002')->where('role','production')->where('active',true)->firstOrFail();
  $s=app(ProductionReportService::class);
  $week=$s->lastCompleteWeek()->toDateString();
  // Explicit optional seed, not called by DatabaseSeeder or Easy Update.
  // Never overwrite an existing report or publish without administrator review.
  if(DB::table('project_weekly_reports')->where('game_project_id',$p->id)->where('week_start',$week)->exists()){
   $this->command?->info('A report already exists for this week; unchanged.');return;
  }
  $s->save($u,$p->id,null,[
   'week_start'=>$week,'progress'=>20,
   'completed_work'=>'سناریوی فرضی برای نمایش سامانه (نه گزارش تولید واقعی): طرح اولیه شهر نورانی و نمونه مکانیک نور و آینه در حال بررسی است. تیم در جلسه نمونه، سه مسیر داستانی را مقایسه می‌کند.',
   'blockers'=>'نمونه فرضی: بررسی عملکرد موبایل و انتخاب جهت هنری هنوز لازم است.',
   'next_plan'=>'نمونه فرضی: ارائه نمونه گیم‌پلی و بررسی بازخورد اعضا.',
   'downloads'=>0,'sales_units'=>0,'metrics_source'=>'داده نمایشی؛ بازی منتشر نشده است.','revision_reason'=>null
  ]);
  $this->command?->info('Illustrative draft created. Review it in Production; no report published and no money changed.');
 }
}
