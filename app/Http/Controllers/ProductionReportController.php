<?php
namespace App\Http\Controllers;
use App\Models\GameProject;
use App\Services\ProductionReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductionReportController {
 public function projects(Request $r,ProductionReportService $s){
  $s->requireStaff($r->user());return response()->json(['projects'=>GameProject::orderBy('title')->get(['id','title'])]);
 }
 public function staff(Request $r,int $project,ProductionReportService $s){return response()->json($s->list($r->user(),GameProject::findOrFail($project),true));}
 public function member(Request $r,int $project,ProductionReportService $s){return response()->json($s->list($r->user(),GameProject::findOrFail($project),false));}
 private function fields(Request $r):array{return $r->validate(['is_update'=>'sometimes|boolean','week_start'=>'required|date_format:Y-m-d','progress'=>'required|integer|min:0|max:100','completed_work'=>'required|string|max:6000','blockers'=>'required|string|max:3000','next_plan'=>'required|string|max:3000','downloads'=>'required|integer|min:0|max:1000000000','installs'=>'nullable|integer|min:0|max:1000000000','sales_units'=>'required|integer|min:0|max:1000000000','metrics_source'=>'required|string|max:250','revision_reason'=>'nullable|string|max:1000']);}
 public function create(Request $r,int $project,ProductionReportService $s){return response()->json(['id'=>$s->save($r->user(),$project,null,$this->fields($r))],201);}
 public function update(Request $r,int $project,int $report,ProductionReportService $s){return response()->json(['id'=>$s->save($r->user(),$project,$report,$this->fields($r))]);}
 public function publish(Request $r,int $project,int $report,ProductionReportService $s){$s->publish($r->user(),$project,$report);return response()->json(['ok'=>true]);}
 public function upload(Request $r,int $project,int $report,ProductionReportService $s){
  $d=$r->validate(['image'=>'required_without:external_url|prohibits:external_url|image|mimes:jpg,jpeg,png,webp|max:5120|dimensions:max_width=6000,max_height=6000','external_url'=>'nullable|required_without:image|url:https|max:2000','caption'=>'nullable|string|max:250']);
  return response()->json(['id'=>$s->media($r->user(),$project,$report,$d['image']??$d['external_url'],$d['caption']??null)],201);
 }
 public function deleteMedia(Request $r,int $project,int $report,int $media,ProductionReportService $s){$s->deleteMedia($r->user(),$project,$report,$media);return response()->json(['ok'=>true]);}
 public function image(Request $r,int $project,int $report,int $media,ProductionReportService $s){
  [$path,$mime]=$s->readMedia($r->user(),GameProject::findOrFail($project),$report,$media);
  return Storage::disk('local')->response($path,null,['Content-Type'=>$mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff'],'inline');
 }
}
