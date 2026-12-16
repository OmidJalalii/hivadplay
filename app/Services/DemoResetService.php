<?php
namespace App\Services;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\DB;
final class DemoResetService {
 // Explicitly list this application's demo tables. Never delete an unknown table,
 // run migrate:fresh from a web request, or reuse old user IDs with TRUNCATE.
 private const DATA=['xp_rules','xp_profiles','release_credits','play_feedback','play_builds','users','audit_logs','jobs','failed_jobs','job_batches','membership_packages','membership_orders','academy_lessons','academy_progress','academy_questions','academy_attempts','wallet_entries','market_seasons','game_projects','game_investments','project_stages','stage_options','stage_questions','question_ballots','stage_option_media','stage_memberships','stage_councils','council_seats','council_ballots','council_capital_requests','stage_messages','stage_message_reactions','stage_message_reports','stage_circles','project_finance_entries','project_exit_requests','project_weekly_reports','project_report_media','club_profiles','member_notice_preferences','member_notices','admin_member_messages','interest_leads'];
 public function reset(User $actor):void{
  abort_unless($actor->active&&$actor->isAdmin()&&$actor->mobile==='09120000001',403);
  DemoLabService::assertDatabase(); // local hivadplay_v2_demo, never CI or production
  $this->replaceData('hivadplay_v2_demo_reset');
 }
 public function resetRoadWorkshop():void{
  $db=config('database.connections.mysql');
  abort_unless(app()->environment('local')&&BuildWorkshopService::enabled()&&DB::connection()->getDriverName()==='mysql'
   &&DB::selectOne('SELECT DATABASE() AS name')->name==='hivadplay_v2_workshop'
   &&empty($db['read'])&&empty($db['write']),403);
  foreach (['cover','fruit-delivery','night-drive','race','realistic','cartoon','tehran-1360'] as $asset) {
   if (!is_readable(public_path('play-art/teh-jadeh/'.$asset.'.webp'))) {
    throw new \RuntimeException('A required workshop image is missing: '.$asset);
   }
  }
  $this->replaceData('hivadplay_v2_workshop_reset',true);
 }
 private function replaceData(string $lockName,bool $road=false):void{
  $lock=DB::selectOne('SELECT GET_LOCK(?, 2) AS acquired',[$lockName]);
  abort_unless((int)$lock->acquired===1,409,'بازنشانی دیگری در حال اجراست.');
  try{
   $tables=collect(DB::select("SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE'"));
   $expected=collect([...self::DATA,'migrations','cache','cache_locks'])->sort()->values()->all();
   abort_unless($tables->pluck('name')->sort()->values()->all()===$expected&&$tables->every(fn($t)=>strtolower($t->engine??'')==='innodb'),409,'ساختار پایگاه با نسخه آزمایشی یکسان نیست؛ هیچ داده‌ای حذف نشد.');
   DB::transaction(function()use($road){
    DB::statement('SET FOREIGN_KEY_CHECKS=0');
    try{foreach(self::DATA as $table)DB::table($table)->delete();}
    finally{DB::statement('SET FOREIGN_KEY_CHECKS=1');}
    app(DemoSeeder::class)->run();
    if($road)app(\Database\Seeders\RoadWorkshopSeeder::class)->run();
   },1);
  }finally{DB::selectOne('SELECT RELEASE_LOCK(?)',[$lockName]);}
 }
}
