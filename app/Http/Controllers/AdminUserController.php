<?php
namespace App\Http\Controllers;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\IranianMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class AdminUserController {
    public function index(Request $r){
        $f=$r->validate(['q'=>'nullable|string|max:100','role'=>['nullable',Rule::in(User::ROLES)],'active'=>'nullable|in:0,1']);
        $q=User::query();
        if(!empty($f['q'])){$s=trim($f['q']);$q->where(fn($b)=>$b->where('name','like','%'.$s.'%')->orWhere('mobile','like','%'.IranianMobile::digits($s).'%'));}
        if(!empty($f['role']))$q->where('role',$f['role']);
        if(isset($f['active'])&&$f['active']!=='')$q->where('active',(bool)$f['active']);
        return response()->json($q->latest('id')->paginate(12)->through(fn(User $u)=>$u->publicData()));
    }
    private function validated(Request $r,?User $u=null):array{
        if(is_string($r->input('mobile')))$r->merge(['mobile'=>IranianMobile::normalize($r->input('mobile'))]);
        $d=$r->validate(['name'=>'required|string|max:100','mobile'=>['required','regex:/^09[0-9]{9}$/D',Rule::unique('users','mobile')->ignore($u?->id)],'role'=>['required',Rule::in(User::ROLES)],'membership_level'=>'required|integer|in:1,2','active'=>'required|boolean']);
        if($d['role']!=='member')$d['membership_level']=1;
        return $d;
    }
    public function store(Request $r){
        $d=$this->validated($r);
        $u=DB::transaction(function()use($d,$r){$u=User::create($d);AuditLog::create(['actor_id'=>$r->user()->id,'subject_id'=>$u->id,'action'=>'user.created','metadata'=>['role'=>$u->role,'active'=>$u->active]]);return $u;});
        return response()->json(['user'=>$u->publicData()],201);
    }
    public function update(Request $r,User $user){
        $d=$this->validated($r,$user);
        if($user->id===$r->user()->id&&(!$d['active']||$d['role']!=='admin'))throw ValidationException::withMessages(['role'=>'نمی‌توانید دسترسی مدیریتی حساب فعلی را حذف کنید.']);
        $u=DB::transaction(function()use($d,$r,$user){$u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$before=$u->only(['role','active','membership_level']);$u->update($d);AuditLog::create(['actor_id'=>$r->user()->id,'subject_id'=>$u->id,'action'=>'user.updated','metadata'=>['before'=>$before,'after'=>$u->only(['role','active','membership_level'])]]);return $u;});
        return response()->json(['user'=>$u->publicData()]);
    }
}
