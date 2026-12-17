<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog,GameProject,ProjectStage};
use App\Services\{BuildWorkshopService,CouncilService,MarketService,StageService};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class AdminGameDashboardController {
    private const EVENTS = [
        'stage.initialized'=>'مسیر ساخت شروع شد',
        'stage.gate_opened'=>'ورود به سطح باز شد',
        'stage.gate_reopened'=>'ورود دوباره باز شد',
        'stage.gate_closed'=>'ورود به سطح پایان یافت',
        'stage.gate_blocked'=>'شرایط ورود کامل نشد',
        'stage.gate_resumed'=>'ورود ادامه پیدا کرد',
        'stage.delivered'=>'خروجی سطح ثبت شد',
        'council.started'=>'شورا شروع شد',
        'council.phase_ended_early'=>'نوبت زودتر پایان یافت',
        'council.round_settled'=>'تسویهٔ نوبت مشارکت انجام شد',
        'council.vote_reopened'=>'رأی‌گیری بازگشایی شد',
        'council.runoff'=>'دور دوم رأی‌گیری شروع شد',
        'council.question_runoff'=>'دور دوم رأی‌گیری شروع شد',
        'council.blocked'=>'شورا نیاز به بررسی دارد',
        'council.result_locked'=>'نتیجهٔ رأی‌گیری ثبت شد',
        'council.question_results_locked'=>'نتیجهٔ رأی‌گیری ثبت شد',
    ];

    public function __invoke(Request $request,int $project,MarketService $market,StageService $stages,CouncilService $councils,BuildWorkshopService $workshop){
        $params=$request->validate(['member_page'=>'sometimes|integer|min:1|max:100000']);
        $game=GameProject::with('season')->findOrFail($project);
        $isRun=preg_match('/^'.BuildWorkshopService::RUN_PREFIX.'(\d+)-/',$game->code,$source);
        $levels=$game->stages()->orderBy('position')->get();
        $byId=$levels->keyBy('id');
        $current=$levels->first(fn($level)=>!in_array($level->status,['draft','scheduled','completed'],true));
        $committed=$game->investments()->where('status','committed')->toBase();
        $funding=(clone $committed)->selectRaw("COALESCE(SUM(amount),0) AS total, COALESCE(SUM(CASE WHEN purpose = 'stage_increase' THEN amount ELSE 0 END),0) AS increases, COUNT(DISTINCT user_id) AS investors")->first();

        $council=$current?DB::table('stage_councils')->where('project_stage_id',$current->id)->first():null;
        $overview=$council?$this->councilOverview($council,$councils):null;
        $deadline=match($current?->status){
            'preparation'=>$current->rest_until,
            'admission'=>$current->gate_close_at,
            'voting'=>$overview['deadline']??null,
            default=>null,
        };
        $admission=$current&&in_array($current->status,['admission','awaiting_vote','blocked'],true)&&!$council
            ?$stages->admissionProgress($game,$current):null;
        $members=$current?DB::table('stage_memberships as m')->join('users as u','u.id','=','m.user_id')
            ->where('m.project_stage_id',$current->id):null;
        $memberCounts=$members?(clone $members)->selectRaw('m.status, COUNT(*) AS total')->groupBy('m.status')->pluck('total','status'):[];
        $roster=$members?$members->orderByDesc('m.joined_at')->orderByDesc('m.id')->paginate(12,
            ['u.id','u.name','m.status','m.entry_amount','m.joined_at'],'member_page',$params['member_page']??1):null;
        $roster?->through(fn($row)=>array_replace((array)$row,['joined_at'=>$row->joined_at?Carbon::parse($row->joined_at)->toIso8601String():null]));
        $events=$this->activity($game,$byId,$committed);

        return response()->json([
            'server_now'=>now()->toIso8601String(),
            'workshop'=>[
                'source_id'=>$isRun?(int)$source[1]:null,
                'latest_run_id'=>!$isRun&&BuildWorkshopService::enabled()?$workshop->latestRun($project)?->id:null,
            ],
            'paused'=>$game->paused,
            'market_status'=>$market->status($game,(int)$funding->total),
            'released_at'=>$game->released_at?->toIso8601String(),
            'funding'=>['total'=>(int)$funding->total,'increases'=>(int)$funding->increases,'investors'=>(int)$funding->investors,'floor'=>$game->funding_floor,'capacity'=>$game->capacity],
            'levels'=>$levels->map(fn($level)=>$level->only('position','title','status')),
            'current'=>$current?$current->only('position','title','status')+[
                'deadline'=>$game->paused?null:$deadline?->toIso8601String(),
                'admission'=>$admission,'council'=>$overview?array_diff_key($overview,['deadline'=>true]):null,
                'active'=>(int)($memberCounts['active']??0),'observers'=>(int)($memberCounts['observer']??0),
            ]:null,
            'members'=>$roster,
            'events'=>$events,
        ])->header('Cache-Control','private, no-store');
    }

    private function councilOverview($council,CouncilService $service):array{
        $phase=$service->phase($council);
        $round=$service->ballotRound($council,$phase);
        // Aggregate turnout only. This endpoint never returns ballot options or voter identities.
        $participants=fn($table)=>DB::table($table)->where('council_id',$council->id)->where('round',$round)->select('user_id');
        $voters=DB::query()->fromSub($participants('council_ballots')->union($participants('question_ballots')),'turnout')->count();
        return [
            'phase'=>$phase,'title'=>$service->flowStep($council,$phase)['title']??null,
            'deadline'=>$service->phaseDeadline($council,$phase),
            'chat_open'=>$service->canChatPhase($council,$phase),'vote_open'=>$service->canVotePhase($council,$phase),
            'capital_open'=>$service->capitalRound($council,$phase)>0,'voters'=>$voters,
            'seats'=>DB::table('council_seats')->where('council_id',$council->id)->count(),
        ];
    }

    private function activity(GameProject $game,$levels,$committed):array{
        $ids=$levels->keys();
        $event=function(string $id,string $type,string $title,$at,?string $actor=null,$stageId=null,$amount=null)use($levels){
            return ['id'=>$id,'type'=>$type,'title'=>$title,'at'=>Carbon::parse($at)->toIso8601String(),'actor'=>$actor,
                'level'=>$levels->get((int)$stageId)?->title,'amount'=>$amount===null?null:(int)$amount];
        };
        $entries=(clone $committed)->join('users as u','u.id','=','game_investments.user_id')
            ->whereIn('purpose',['initial','stage_increase'])->latest('game_investments.id')->limit(30)
            ->get(['game_investments.id','project_stage_id','purpose','amount','game_investments.created_at','u.name'])
            ->map(fn($row)=>$event('investment-'.$row->id,'funding',$row->purpose==='initial'?'مشارکت در بازی ثبت شد':'مشارکت افزایش یافت',
                $row->created_at,$row->name,$row->project_stage_id,$row->amount));
        $joins=DB::table('stage_memberships as m')->join('users as u','u.id','=','m.user_id')
            ->whereIn('m.project_stage_id',$ids)->whereNotNull('m.joined_at')->latest('m.joined_at')->latest('m.id')->limit(30)
            ->get(['m.id','m.joined_at','m.project_stage_id','m.entry_amount','u.name'])
            ->map(fn($row)=>$event('join-'.$row->id,'admission','عضو وارد سطح شد',$row->joined_at,$row->name,$row->project_stage_id,$row->entry_amount));
        $transitions=AuditLog::query()->leftJoin('users as u','u.id','=','audit_logs.actor_id')
            ->whereIn('action',array_keys(self::EVENTS))->whereIn('metadata->stage_id',$ids)
            ->latest('audit_logs.id')->limit(30)->get(['audit_logs.id','action','metadata','audit_logs.created_at','u.name'])
            ->map(fn($row)=>$event('audit-'.$row->id,'stage',self::EVENTS[$row->action],$row->created_at,$row->name,$row->metadata['stage_id']??null));
        $reports=DB::table('project_weekly_reports as r')->leftJoin('users as u','u.id','=','r.published_by')
            ->where('r.game_project_id',$game->id)->where('r.state','published')->whereNotNull('r.published_at')->latest('r.published_at')->latest('r.id')->limit(30)
            ->get(['r.id','r.published_at','u.name'])
            ->map(fn($row)=>$event('report-'.$row->id,'production','گزارش تولید منتشر شد',$row->published_at,$row->name));
        $chat=DB::table('stage_messages as m')->join('users as u','u.id','=','m.user_id')
            ->whereIn('m.project_stage_id',$ids)->whereNull('m.hidden_at')->latest('m.id')->limit(6)
            ->get(['m.id','m.created_at','m.project_stage_id','u.name'])
            ->map(fn($row)=>$event('chat-'.$row->id,'chat','پیام در گفتگوی سطح ثبت شد',$row->created_at,$row->name,$row->project_stage_id));
        $events=$entries->concat($joins)->concat($transitions)->concat($reports)->concat($chat);
        if($game->released_at)$events->push($event('release','production','بازی منتشر شد',$game->released_at));
        return $events->sortByDesc('at')->take(40)->values()->all();
    }
}
