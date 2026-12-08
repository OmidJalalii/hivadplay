<?php
namespace App\Http\Controllers;
use App\Models\GameProject;
use App\Services\ClubService;
use Illuminate\Http\Request;
class ClubController {
 public function personal(Request $r,ClubService $s){return response()->json($s->personal($r->user()));}
 public function project(Request $r,int $project,ClubService $s){return response()->json($s->project($r->user(),GameProject::findOrFail($project)));}
 public function visibility(Request $r,ClubService $s){$d=$r->validate(['visible'=>'required|boolean','alias'=>'nullable|required_if:visible,true|string|max:40','confirm'=>'sometimes|accepted']);if($d['visible'])$r->validate(['confirm'=>'required|accepted','alias'=>'required|string|min:3|max:40']);return response()->json($s->visibility($r->user(),(bool)$d['visible'],$d['alias']??null));}
 public function leaderboard(Request $r,ClubService $s){return response()->json($s->leaderboard($r->user()));}
 public function overview(Request $r,ClubService $s){return response()->json($s->overview($r->user()));}
}
