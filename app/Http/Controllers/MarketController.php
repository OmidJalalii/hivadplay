<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,GameInvestment,MarketSeason};
use App\Services\MarketService;
use Illuminate\Http\Request;

class MarketController {
    public function index(Request $r,MarketService $s){
        $u=$r->user();abort_unless($u->role==='member',403);
        $canParticipate=$s->access($u);
        $d=$r->validate(['season_id'=>'nullable|integer|min:1']);
        $q=GameProject::where('code','not like',\App\Services\BuildWorkshopService::RUN_PREFIX.'%')->where('published',true)->whereHas('season',fn($q)=>$q->where('published',true))->with('season')
            ->withSum(['investments as funded_total'=>fn($q)=>$q->where('status','committed')],'amount')->latest('opens_at');
        if(!empty($d['season_id']))$q->where('season_id',$d['season_id']);
        return response()->json(['market_access'=>$canParticipate,'demo'=>$s->demo(),'server_time'=>now()->toIso8601String(),'balances'=>$canParticipate?$s->balances($u):null,
            'seasons'=>MarketSeason::where('published',true)->latest('opens_at')->get(),'projects'=>$q->paginate(24)->through(fn($p)=>$s->data($p,$canParticipate?$u:null))]);
    }
    public function readiness(Request $r,int $project,MarketService $market,\App\Services\StageService $stages){
        $market->requireAccess($r->user());
        $game=GameProject::where('published',true)->whereHas('season',fn($q)=>$q->where('published',true))->findOrFail($project);
        return $stages->launchReadiness($game);
    }
    public function invest(Request $r,int $project,MarketService $s){
        $d=$r->validate(['amount'=>'required|integer|min:1|max:1000000000','request_key'=>'required|uuid','terms_version'=>'required|string|size:64','confirm'=>'accepted']);
        $i=$s->invest($r->user(),$project,(int)$d['amount'],$d['request_key'],$d['terms_version']);
        return response()->json(['investment'=>$i,'balances'=>$s->balances($r->user())]);
    }
    public function topup(Request $r,MarketService $s){
        $d=$r->validate(['amount'=>'required|integer|min:100000|max:100000000','request_key'=>'required|uuid','confirm'=>'accepted']);
        $e=$s->topup($r->user(),(int)$d['amount'],$d['request_key']);
        return response()->json(['entry'=>$e,'balances'=>$s->balances($r->user())]);
    }
    public function portfolio(Request $r,MarketService $s){
        $u=$r->user();abort_unless($u->role==='member',403);
        $rows=GameInvestment::where('user_id',$u->id)->with('project.season')->latest('id')->get();
        return response()->json(['demo'=>$s->demo(),'total'=>(int)$rows->where('status','committed')->sum('amount'),'projects'=>$rows->groupBy('game_project_id')->map(function($items)use($s,$u){$first=$items->sortBy('id')->first();$data=$first->makeHidden('project')->toArray();$data['amount']=(int)$items->sum('amount');$data['gift_used']=(int)$items->sum('gift_used');$data['cash_used']=(int)$items->sum('cash_used');return ['investment'=>$data,'project'=>$s->data($first->project,$u)];})->values()]);
    }
}
