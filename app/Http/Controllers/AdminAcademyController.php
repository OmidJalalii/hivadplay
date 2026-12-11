<?php
namespace App\Http\Controllers;
use App\Models\{MembershipPackage,AcademyLesson,AcademyQuestion,AcademyAttempt,MembershipOrder,WalletEntry,AuditLog};
use App\Services\AcademyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;

class AdminAcademyController {
    public function show(){
        $reviews=AcademyAttempt::query()->join('users','users.id','=','academy_attempts.user_id')->leftJoin('membership_orders','membership_orders.id','=','academy_attempts.order_id')
            ->selectRaw("CASE WHEN JSON_LENGTH(academy_attempts.answers) = 0 AND academy_attempts.score = 80 AND membership_orders.payment_mode = 'demo' THEN 1 ELSE 0 END AS demo_skipped")
            ->addSelect('academy_attempts.id','academy_attempts.status','academy_attempts.score','academy_attempts.pass_mark','academy_attempts.submitted_at','academy_attempts.review_note','users.name','users.mobile','membership_orders.snapshot as package_snapshot')
            ->whereIn('academy_attempts.status',['pending','approved','rejected','failed'])->orderByRaw("CASE WHEN academy_attempts.status='pending' THEN 0 ELSE 1 END")->orderByDesc('academy_attempts.id')->paginate(20,['*'],'review_page');
        $orders=MembershipOrder::query()->join('users','users.id','=','membership_orders.user_id')->select('membership_orders.id','membership_orders.reference','membership_orders.snapshot','membership_orders.paid_at','users.name','users.mobile')
            ->orderByDesc('membership_orders.id')->paginate(20,['*'],'order_page');
        $questions=AcademyQuestion::orderBy('id')->get()->makeVisible('correct_index');
        return response()->json(['packages'=>MembershipPackage::orderBy('price')->get(),'lessons'=>AcademyLesson::orderBy('position')->orderBy('id')->get(),'questions'=>$questions,'reviews'=>$reviews,'orders'=>$orders,'stats'=>[
            'orders'=>MembershipOrder::count(),'pending'=>AcademyAttempt::where('status','pending')->count(),'approved'=>AcademyAttempt::where('status','approved')->count(),'gift'=>(int)WalletEntry::where('kind','gift')->sum('amount')
        ]]);
    }
    private function save(Request $r,string $kind,?int $id,array $data,string $model){
        return DB::transaction(function()use($r,$kind,$id,$data,$model){
            if($id){$record=$model::whereKey($id)->lockForUpdate()->firstOrFail();$record->update($data);}
            else{$record=$model::create(array_merge($data,['code'=>$kind.'-'.Str::random(12)]));}
            AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'academy.admin_'.$kind,'metadata'=>['record_id'=>$record->id,'operation'=>$id?'update':'create']]);
            if($record instanceof AcademyQuestion)$record->makeVisible('correct_index');
            return response()->json(['record'=>$record],$id?200:201);
        });
    }
    public function package(Request $r,?int $id=null){
        $d=$r->validate(['title'=>'required|string|max:120','description'=>'required|string|max:3000','price'=>'required|integer|min:0|max:1000000000','gift'=>'required|integer|min:0|max:1000000000','training'=>'required|boolean','market'=>'required|boolean','active'=>'required|boolean','featured'=>'required|boolean']);
        if(!$d['training']&&!$d['market'])throw ValidationException::withMessages(['training'=>'حداقل یکی از خدمات باید فعال باشد.']);
        if(!$d['market']&&$d['gift']>0)throw ValidationException::withMessages(['gift'=>'پکیج فاقد بازار نمی‌تواند اعتبار سرمایه‌گذاری داشته باشد.']);
        return $this->save($r,'package',$id,$d,MembershipPackage::class);
    }
    public function lesson(Request $r,?int $id=null){
        $d=$r->validate(['title'=>'required|string|max:150','body'=>'required|string|max:30000','video_url'=>'nullable|url:https|max:500','minutes'=>'required|integer|min:1|max:600','position'=>'required|integer|min:0|max:1000','published'=>'required|boolean']);
        return $this->save($r,'lesson',$id,$d,AcademyLesson::class);
    }
    public function question(Request $r,?int $id=null){
        $d=$r->validate(['prompt'=>'required|string|max:3000','options'=>'required|array|size:4','options.*'=>'required|string|max:500|distinct','correct_index'=>'required|integer|min:0|max:3','published'=>'required|boolean']);
        if(array_keys($d['options'])!==[0,1,2,3])throw ValidationException::withMessages(['options'=>'گزینه‌ها باید به ترتیب تعریف شوند.']);
        return $this->save($r,'question',$id,$d,AcademyQuestion::class);
    }
    public function review(Request $r,int $attempt,AcademyService $s){
        $d=$r->validate(['decision'=>'required|in:approve,reject','note'=>'nullable|string|max:3000|required_if:decision,reject']);
        return response()->json(['attempt'=>$s->review($r->user(),$attempt,$d['decision'],$d['note']??null)]);
    }
}
