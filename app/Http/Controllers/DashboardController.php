<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;
class DashboardController {
    public function admin(){
        $counts=['total'=>User::count(),'active'=>User::where('active',true)->count(),'inactive'=>User::where('active',false)->count(),'learners'=>User::where('role','member')->where('membership_level',1)->count(),'approved'=>User::where('role','member')->where('membership_level',2)->where('active',true)->count()];
        $roles=User::selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total','role');
        $activities=AuditLog::query()->leftJoin('users as actors','actors.id','=','audit_logs.actor_id')->leftJoin('users as subjects','subjects.id','=','audit_logs.subject_id')->select('audit_logs.id','audit_logs.action','audit_logs.created_at','actors.name as actor_name','subjects.name as subject_name')->orderByDesc('audit_logs.id')->limit(8)->get();
        return response()->json(compact('counts','roles','activities'));
    }
    public function member(Request $r){return response()->json(['user'=>$r->user()->publicData()]);}
}
