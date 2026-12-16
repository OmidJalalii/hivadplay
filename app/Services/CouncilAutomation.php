<?php
namespace App\Services;
use App\Models\{User,ProjectStage,GameProject};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
final class CouncilAutomation {
 public function run():int{
  $labEnabled=DemoLabService::enabled();
  $workshop=app()->environment('local')&&BuildWorkshopService::enabled();
  if(!$labEnabled&&!$workshop)return 0;
  if($labEnabled)DemoLabService::assertDatabase();
  elseif(DB::connection()->getDriverName()!=='mysql'||DB::selectOne('SELECT DATABASE() AS db')->db!==config('database.connections.mysql.database'))return 0;
  $admin=User::where('mobile','09120000001')->where('role','admin')->where('active',true)->first();
  if(!$admin)return 0;
  return DemoLabService::exclusive(function()use($admin,$labEnabled){
   $count=0;$svc=app(CouncilService::class);$stages=app(StageService::class);$lab=app(DemoLabService::class);
   $due=GameProject::where('published',true)->where('paused',false)
    ->whereHas('season',fn($query)=>$query->where('published',true))
    ->whereHas('investments',fn($query)=>$query->where('status','committed'))
    ->whereDoesntHave('stages',fn($query)=>$query->where('status','!=','draft'))
    ->where('code','!=',DemoLabService::GAME)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%');
   $due->eachById(function($project)use($stages,$admin,&$count){
    try{
     if($stages->launchReadiness($project)['ready']){$stages->initialize($admin,$project->id);$count++;}
    }catch(\Throwable $e){Log::warning('Automatic game launch deferred',['project_id'=>$project->id,'error'=>$e->getMessage()]);}
   });
   ProjectStage::where('status','blocked')->whereHas('project',fn($q)=>$q->where('paused',false)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%'))
    ->whereNotExists(fn($q)=>$q->selectRaw('1')->from('stage_councils')->whereColumn('stage_councils.project_stage_id','project_stages.id'))
    ->eachById(function($stage)use($stages,$admin,&$count){
     try{if($stages->resumeBlockedAdmission($admin,$stage->id))$count++;}
     catch(\Throwable $e){Log::warning('Automatic admission recovery deferred',['stage_id'=>$stage->id,'error'=>$e->getMessage()]);}
    });
   foreach(ProjectStage::whereIn('status',['preparation','admission','awaiting_vote'])->whereHas('project',fn($q)=>$q->where('paused',false)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%'))->orderBy('id')->get() as $s){
    try{
     if($s->status==='preparation'&&(!$s->rest_until||!$s->rest_until->isFuture())&&$s->project->code===DemoLabService::GAME)$lab->prepareDemoOptions($admin,$s,$stages);
     if($s->status==='preparation'&&(!$s->rest_until||!$s->rest_until->isFuture())&&(!$s->rules['decision']||$s->options()->where('approved',true)->count()>=2)){$s=$stages->open($admin,$s->id);$count++;}
     if($s->status==='admission'){
      $stages->autoEnrollFirst($admin,$s->id);
      if($s->project->code===DemoLabService::GAME)$lab->autoJoinDemoBots($s);
      $s=$s->gate_close_at?->isFuture()?$stages->closeReadyGate($admin,$s->id):$stages->close($admin,$s->id);
      if($s->status!=='admission')$count++;
     }
     if($s->status==='awaiting_vote'){if($s->project->code===DemoLabService::GAME)$lab->startDemoCouncil($admin,$s,$svc);else $svc->start($admin,$s->id);$count++;}
    }catch(\Throwable $e){Log::warning('Automatic stage transition deferred',['stage_id'=>$s->id,'error'=>$e->getMessage()]);}
   }
   ProjectStage::where('status','blocked')->whereHas('project',fn($q)=>$q->where('paused',false)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%'))
    ->whereExists(fn($q)=>$q->selectRaw('1')->from('stage_councils')->whereColumn('stage_councils.project_stage_id','project_stages.id')->where('status','blocked'))
    ->eachById(function($stage)use($svc,$admin,&$count){
     try{if($svc->resumeBlockedVote($admin,$stage->id))$count++;}
     catch(\Throwable $e){Log::warning('Automatic ballot recovery deferred',['stage_id'=>$stage->id,'error'=>$e->getMessage()]);}
    });
   foreach(ProjectStage::where('status','voting')->whereHas('project',fn($q)=>$q->where('paused',false)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%'))->pluck('id') as $id){
    try{
     for($i=0;$i<3;$i++){
      $c=DB::table('stage_councils')->where('project_stage_id',$id)->first();if(!$c)break;$phase=$svc->phase($c);
      if(CouncilService::isSettlement($phase))$svc->settle($admin,$id,true);
      elseif(in_array($phase,['final_due','runoff_due'],true))$svc->finalize($admin,$id,true);
      elseif($phase==='runoff'){ $stage=ProjectStage::findOrFail($id);if($stage->project->code===DemoLabService::GAME)$lab->autoRunoffBots($stage,$svc);break;}
      else break;
      $count++;
     }
    }catch(\Throwable $e){Log::warning('Automatic council transition deferred',['stage_id'=>$id,'error'=>$e->getMessage()]);}
   }
   // Recover previously locked scenario decisions, without fabricating a production report.
   if($labEnabled)foreach(ProjectStage::where('position',3)->where('status','awaiting_delivery')->whereHas('project',fn($q)=>$q->where('paused',false)->where('code','not like',BuildWorkshopService::RUN_PREFIX.'%'))->get() as $s){try{if($s->rules['decision']&&(!empty($s->result['winner'])||(!empty($s->result['questions'])&&!empty($s->result['locked_at'])))){$stages->deliver($admin,$s->id,'نتیجه قطعی انتخاب سناریو ثبت شد؛ این گزارش تکمیل تولید نیست.');$count++;}}catch(\Throwable $e){Log::warning('Scenario completion deferred',['stage_id'=>$s->id,'error'=>$e->getMessage()]);}}
   return $count;
  });
 }
}
