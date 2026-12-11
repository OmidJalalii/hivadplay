<?php
namespace App\Http\Controllers;
use App\Services\{DemoLabService,DemoResetService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class DemoLabController {
 public function approve(Request $r,DemoLabService $lab){$lab->approve($r->user());return response()->json(['message'=>'نتیجه آزمون به صورت آزمایشی تأیید شد.']);}
 public function begin(Request $r,DemoLabService $lab){$d=$r->validate(['project_id'=>'required|integer|min:1']);return response()->json(['message'=>$lab->advance($r->user(),(int)$d['project_id'])]);}
 public function advance(Request $r,DemoLabService $lab){return response()->json(['message'=>$lab->advance($r->user())]);}
 public function reset(Request $r,DemoResetService $reset){
  $r->validate(['confirmation'=>'required|string|in:RESET']);
  $reset->reset($r->user());
  Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
  return response()->json(['message'=>'داده‌های اولیه آزمایشی بازسازی شدند. دوباره وارد شوید.','csrf_token'=>csrf_token()]);
 }
}
