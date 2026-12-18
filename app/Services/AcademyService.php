<?php
namespace App\Services;
use App\Models\{User,MembershipOrder,MembershipPackage,AcademyAttempt,AcademyLesson,AcademyProgress,AcademyQuestion,WalletEntry,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AcademyService {
    public function demo():bool {return (app()->environment(['local','testing'])&&config('hivad.demo_mode'))||TeamPilot::enabled();}
    public function fail(string $message):never {throw ValidationException::withMessages(['academy'=>$message]);}
    public function assertMember(User $u):void {abort_unless($u->role==='member'&&$u->active,403,'این بخش مختص اعضای فعال است.');}
    public function order(User $u):?MembershipOrder {return MembershipOrder::where('user_id',$u->id)->first();}
    public function approved(User $u):bool {return AcademyAttempt::where('user_id',$u->id)->where('status','approved')->exists();}
    public function marketAccess(User $u):bool {
        return $u->role==='member'&&$u->active&&$u->membership_level===2&&($this->order($u)?->snapshot['market']??false)&&$this->approved($u);
    }
    public function giftBalance(User $u):int {return (int)WalletEntry::where('user_id',$u->id)->whereIn('kind',['gift','investment_gift','council_hold_gift','council_release_gift'])->sum('amount');}
    public function purchase(User $user, int $packageId,int $expectedPrice):MembershipOrder {
        abort_unless($this->demo(),403,'پرداخت صوری فقط در محیط آزمایشی فعال است.');
        return DB::transaction(function()use($user,$packageId,$expectedPrice){
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->assertMember($u);
            $previous=$this->order($u);
            if($previous){
                if($previous->package_id===$packageId&&(int)$previous->snapshot['price']===$expectedPrice)return $previous;
                $this->fail('یک پکیج برای حساب شما ثبت شده است. سیاست ارتقا هنوز فعال نیست.');
            }
            $p=MembershipPackage::whereKey($packageId)->where('active',true)->lockForUpdate()->first();
            if(!$p||$p->price!==$expectedPrice)$this->fail('قیمت یا وضعیت پکیج تغییر کرده است. صفحه را به‌روزرسانی کنید.');
            $order=MembershipOrder::create(['user_id'=>$u->id,'package_id'=>$p->id,'reference'=>(string)Str::uuid(),'snapshot'=>$p->only(['code','title','price','gift','training','market']),'payment_mode'=>'demo','paid_at'=>now()]);
            $u->update(['membership_level'=>1]);
            AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'academy.purchase_demo','metadata'=>['order_id'=>$order->id,'price'=>$p->price]]);
            return $order;
        });
    }
    public function complete(User $u,int $lessonId):bool {
        $this->assertMember($u);$order=$this->order($u);
        abort_unless($order&&$order->snapshot['training'],403,'این پکیج دسترسی آموزشی ندارد.');
        $lesson=AcademyLesson::whereKey($lessonId)->where('published',true)->firstOrFail();
        return AcademyProgress::firstOrCreate(['user_id'=>$u->id,'lesson_id'=>$lesson->id],['completed_at'=>now()])->wasRecentlyCreated;
    }
    public function progress(User $u):array {
        $total=AcademyLesson::where('published',true)->count();
        $completed=AcademyProgress::where('user_id',$u->id)->whereIn('lesson_id',AcademyLesson::where('published',true)->select('id'))->count();
        return ['total'=>$total,'completed'=>$completed,'percent'=>$total?(int)floor(100*$completed/$total):0];
    }
    public function start(User $user,bool $ack):AcademyAttempt {
        return DB::transaction(function()use($user,$ack){
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->assertMember($u);
            $order=$this->order($u);if(!$order)$this->fail('ابتدا یک پکیج تهیه کنید.');
            if(!$ack)$this->fail('تأیید آشنایی با قواعد و ریسک‌ها الزامی است.');
            if($this->approved($u)||AcademyAttempt::where('user_id',$u->id)->where('status','pending')->exists())$this->fail('ارزیابی تأیید شده یا در انتظار بررسی است.');
            $current=AcademyAttempt::where('user_id',$u->id)->where('status','in_progress')->latest('id')->first();
            if($current&&$current->expires_at->isFuture())return $current;
            if($current)$current->update(['status'=>'expired']);
            if($order->snapshot['training']){
                $progress=$this->progress($u);
                if(!$progress['total']||$progress['completed']!==$progress['total'])$this->fail('ابتدا همه درس‌های منتشرشده را تکمیل کنید.');
            }
            $questions=AcademyQuestion::where('published',true)->get();
            if($questions->count()<3)$this->fail('آزمون هنوز آماده نیست.');
            $last = AcademyAttempt::where('user_id',$u->id)->latest('id')->first();
            $snapshot = AcademyDraw::make(
                $questions->map(fn($q) => $q->only(['id','code','prompt','options','correct_index']))->all(),
                $last?->snapshot ?? []
            );
            return AcademyAttempt::create(['user_id'=>$u->id,'order_id'=>$order->id,'status'=>'in_progress','snapshot'=>$snapshot,'pass_mark'=>70,'expires_at'=>now()->addMinutes(30)]);
        });
    }
    public function canSkipDemo():bool {return $this->demo()&&!TeamPilot::enabled();}
    public function skipDemo(User $user, int $id):AcademyAttempt {
        abort_unless($this->canSkipDemo(),403);
        return DB::transaction(function() use ($user,$id) {
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $this->assertMember($u);
            $a=AcademyAttempt::where('user_id',$u->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless(MembershipOrder::whereKey($a->order_id)->where('user_id',$u->id)->where('payment_mode','demo')->exists(),403);
            if ($a->status!=='in_progress' || !$a->expires_at->isFuture()) {
                $this->fail('فقط آزمون فعال را می‌توان رد کرد.');
            }
            $a->update(['score'=>80,'status'=>80 >= $a->pass_mark ? 'pending':'failed','submitted_at'=>now(),'answers'=>[]]);
            AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'academy.demo_skipped',
                'metadata'=>['attempt_id'=>$a->id,'score'=>80]]);
            return $a;
        });
    }
    public function submit(User $user,int $id,array $answers):AcademyAttempt {
        return DB::transaction(function()use($user,$id,$answers){
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->assertMember($u);
            $a=AcademyAttempt::where('user_id',$u->id)->whereKey($id)->lockForUpdate()->firstOrFail();
            if(in_array($a->status,['pending','failed','approved','rejected'],true))return $a;
            if($a->status!=='in_progress'||!$a->expires_at->isFuture())$this->fail('مهلت آزمون پایان یافته است. آزمون جدید آغاز کنید.');
            $correct=0;$snapshot=$a->snapshot;
            if(count($answers)!==count($snapshot))$this->fail('به همه سؤال‌ها پاسخ دهید.');
            foreach($snapshot as $q){
                $key=(string)$q['id'];
                if(!array_key_exists($key,$answers)||!is_int($answers[$key])||$answers[$key]<0||$answers[$key]>=count($q['options']))$this->fail('پاسخ آزمون نامعتبر است.');
                if($answers[$key]===$q['correct_index'])$correct++;
            }
            $score=(int)floor(100*$correct/count($snapshot));
            $a->update(['answers'=>$answers,'score'=>$score,'status'=>$score>=$a->pass_mark?'pending':'failed','submitted_at'=>now()]);
            AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'academy.submitted','metadata'=>['attempt_id'=>$a->id,'score'=>$score]]);
            return $a;
        });
    }
    public function review(User $admin,int $id,string $decision,?string $note):AcademyAttempt {
        abort_unless($admin->isAdmin()&&$admin->active,403);
        return DB::transaction(function()use($admin,$id,$decision,$note){
            $initial=AcademyAttempt::findOrFail($id);
            $u=User::whereKey($initial->user_id)->lockForUpdate()->firstOrFail();
            $a=AcademyAttempt::whereKey($id)->lockForUpdate()->firstOrFail();
            if($a->status!=='pending')$this->fail('این درخواست قبلاً تعیین تکلیف شده است.');
            $this->assertMember($u);
            $order=MembershipOrder::whereKey($a->order_id)->where('user_id',$u->id)->firstOrFail();
            if($decision==='approve'){
                if($a->score<$a->pass_mark)$this->fail('نمره قبولی کسب نشده است.');
                if($order->snapshot['market']){
                    // All amounts are simulated and denominated in integer toman.
                    abort_unless($this->demo()&&$order->payment_mode==='demo',403,'فعال‌سازی اعتبار واقعی در این فاز مجاز نیست.');
                    $u->update(['membership_level'=>2]);
                    $gift=(int)$order->snapshot['gift'];
                    if($gift>0)WalletEntry::firstOrCreate(['reference'=>'membership-gift:'.$order->id],['user_id'=>$u->id,'order_id'=>$order->id,'kind'=>'gift','amount'=>$gift,'metadata'=>['demo'=>true]]);
                }
            }
            $a->update(['status'=>$decision==='approve'?'approved':'rejected','reviewed_at'=>now(),'reviewer_id'=>$admin->id,'review_note'=>$note]);
            AuditLog::create(['actor_id'=>$admin->id,'subject_id'=>$u->id,'action'=>'academy.'.$a->status,'metadata'=>['attempt_id'=>$id,'order_id'=>$order->id]]);
            return $a;
        });
    }
    public function attemptData(AcademyAttempt $a,bool $includeQuestions=false):array {
        $out=$a->only(['id','status','score','pass_mark','expires_at','submitted_at','reviewed_at','review_note']);
        if($a->status==='in_progress'&&!$a->expires_at->isFuture())$out['status']='expired';
        if($includeQuestions&&$a->status==='in_progress'&&$a->expires_at->isFuture())$out['questions']=array_map(fn($q)=>['id'=>$q['id'],'prompt'=>$q['prompt'],'options'=>$q['options']],$a->snapshot);
        return $out;
    }
}
