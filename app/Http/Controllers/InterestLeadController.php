<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Services\MarketService;
use App\Support\IranianMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class InterestLeadController {
 public function submit(Request $r,MarketService $market,\App\Services\ConsultationCrm $crm){
  $demo=$market->demo();abort_unless($demo||config('hivad.consultation_enabled'),403,'ثبت درخواست واقعی هنوز فعال نشده است.');
  $d=$r->validate(['mobile'=>'required|string|max:32','interest'=>'required|in:explore,learning,community','consent'=>'accepted']);
  $mobile=IranianMobile::normalize($d['mobile']);
  if(!preg_match('/^09[0-9]{9}$/D',$mobile))throw ValidationException::withMessages(['mobile'=>'شماره موبایل معتبر وارد کنید.']);
  // Never disclose whether this number already exists or belongs to a member.
  $inserted=DB::table('interest_leads')->insertOrIgnore(['mobile'=>$mobile,'interest'=>$d['interest'],'state'=>'new','consented_at'=>now(),'consent_version'=>$demo?'demo-v1':'consult-v1','crm_status'=>$demo?'demo':'pending','created_at'=>now(),'updated_at'=>now()]);
  if(!$demo&&$inserted){
   $sent=$crm->deliver($mobile,$d['interest']);
   DB::table('interest_leads')->where('mobile',$mobile)->update(['crm_status'=>$sent?'sent':'pending','crm_sent_at'=>$sent?now():null,'updated_at'=>now()]);
  }
  // Same public response for duplicates and delivery outcomes; local record is durable.
  return response()->json(['message'=>$demo?'درخواست نمایشی ثبت شد. این درخواست عضویت یا خرید نیست.':'درخواست مشاوره شما ثبت شد. تیم هیواد آن را برای پیگیری بررسی می‌کند.'],201);
 }
 private function admin(Request $r):void{abort_unless($r->user()?->active&&$r->user()->isAdmin(),403);}
 public function index(Request $r){
  $this->admin($r);$d=$r->validate(['state'=>'nullable|in:new,contacted,closed','search'=>'nullable|string|max:32']);
  $q=DB::table('interest_leads')->orderByDesc('id');
  if(!empty($d['state']))$q->where('state',$d['state']);
  if(!empty($d['search'])){$mobile=IranianMobile::normalize($d['search']);if(!preg_match('/^[0-9]{1,11}$/D',$mobile))throw ValidationException::withMessages(['search'=>'برای جست‌وجو بخشی از شماره را وارد کنید.']);$q->where('mobile','like','%'.$mobile.'%');}
  return response()->json(['leads'=>$q->paginate(20,['id','mobile','interest','state','consented_at','created_at','review_note','reviewed_at','crm_status','crm_sent_at']),'counts'=>DB::table('interest_leads')->selectRaw('state,COUNT(*) AS total')->groupBy('state')->pluck('total','state')]);
 }
 public function update(Request $r,int $lead,MarketService $market){
  $this->admin($r);abort_unless($market->demo()||config('hivad.consultation_enabled'),403);
  $d=$r->validate(['state'=>'required|in:contacted,closed','note'=>'required|string|max:500']);
  DB::transaction(function()use($r,$lead,$d){
   $row=DB::table('interest_leads')->where('id',$lead)->lockForUpdate()->first();abort_unless($row,404);
   if($row->state==='closed')throw ValidationException::withMessages(['state'=>'این درخواست بسته شده است.']);
   $note=trim($d['note']);if(!$note)throw ValidationException::withMessages(['note'=>'توضیح لازم است.']);
   DB::table('interest_leads')->where('id',$lead)->update(['state'=>$d['state'],'review_note'=>$note,'reviewed_by'=>$r->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);
   AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'lead.reviewed','metadata'=>['lead_id'=>$lead,'state'=>$d['state']]]);
  });
  return response()->json(['ok'=>true]);
 }
 public function destroy(Request $r,int $lead,MarketService $market){
  $this->admin($r);abort_unless($market->demo()||config('hivad.consultation_enabled'),403);
  $r->validate(['confirm'=>'accepted']);
  DB::transaction(function()use($r,$lead){$row=DB::table('interest_leads')->where('id',$lead)->lockForUpdate()->first();abort_unless($row,404);DB::table('interest_leads')->where('id',$lead)->delete();AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'lead.deleted','metadata'=>['lead_id'=>$lead]]);});
  return response()->json(['ok'=>true]);
 }
}
