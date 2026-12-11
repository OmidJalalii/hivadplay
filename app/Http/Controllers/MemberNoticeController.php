<?php
namespace App\Http\Controllers;
use App\Models\{User,GameProject};
use App\Services\MemberNoticeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class MemberNoticeController {
 public function index(Request $r,MemberNoticeService $s){return response()->json($s->inbox($r->user()));}
 public function sync(Request $r,MemberNoticeService $s){return response()->json(['created'=>$s->sync($r->user()),'unread'=>$s->inbox($r->user())['unread']]);}
 public function mark(Request $r,int $id,MemberNoticeService $s){$s->read($r->user(),$id);return response()->json(['ok'=>true]);}
 public function markAll(Request $r,MemberNoticeService $s){$s->read($r->user(),null);return response()->json(['ok'=>true]);}
 public function preferences(Request $r,MemberNoticeService $s){$d=$r->validate(['reminders'=>'required|boolean','reports'=>'required|boolean']);return response()->json($s->updatePrefs($r->user(),array_map(fn($v)=>(bool)$v,$d)));}
 public function targets(Request $r,MemberNoticeService $s){$s->admin($r->user());$d=$r->validate(['search'=>'nullable|string|max:80']);$q=User::where('role','member')->where('active',true);if(!empty($d['search']))$q->where(fn($q)=>$q->where('name','like','%'.$d['search'].'%')->orWhere('mobile','like','%'.$d['search'].'%'));return response()->json(['members'=>$q->orderBy('name')->limit(30)->get(['id','name','mobile']),'projects'=>GameProject::orderBy('title')->get(['id','title']),'history'=>DB::table('admin_member_messages')->latest('id')->limit(20)->get(['id','audience','target_id','title','recipient_count','created_at'])]);}
 public function preview(Request $r,MemberNoticeService $s){$d=$r->validate(['audience'=>'required|in:member,project','target_id'=>'required|integer|min:1']);return response()->json(['count'=>$s->preview($r->user(),$d['audience'],(int)$d['target_id'])]);}
 public function send(Request $r,MemberNoticeService $s){$d=$r->validate(['audience'=>'required|in:member,project','target_id'=>'required|integer|min:1','title'=>'required|string|max:150','body'=>'required|string|max:2000','expected_count'=>'required|integer|min:1|max:500','request_key'=>'required|uuid','confirm'=>'accepted']);return response()->json($s->send($r->user(),$d),201);}
}
