<?php
namespace App\Http\Controllers;
use App\Models\{GameProject,GameInvestment,ProjectStage};
use App\Services\StageService;
use Illuminate\Http\Request;
class StageController {
 public function index(Request $r,StageService $s){$u=$r->user();abort_unless($u->role==='member',403);$ids=GameInvestment::where('user_id',$u->id)->where('status','committed')->select('game_project_id');$projects=GameProject::whereIn('id',$ids)->get();return response()->json(['projects'=>$projects->map(fn($p)=>['id'=>$p->id,'title'=>$p->title,'roadmap'=>$p->roadmap,'stages'=>ProjectStage::where('game_project_id',$p->id)->orderBy('position')->get()->map(fn($stage)=>$s->stageData($stage,$u))])]);}
 public function join(Request $r,int $stage,StageService $s){$d=$r->validate(['amount'=>'required|integer|min:0|max:1000000000','request_key'=>'required|uuid','confirm'=>'accepted']);return response()->json(['membership'=>$s->join($r->user(),$stage,(int)$d['amount'],$d['request_key'])]);}
}
