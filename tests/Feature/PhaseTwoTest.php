<?php
namespace Tests\Feature;

use App\Models\{User,MembershipPackage,MembershipOrder,AcademyLesson,AcademyQuestion,AcademyAttempt,WalletEntry};
use App\Services\AcademyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoTest extends TestCase {
    use RefreshDatabase;
    private function member(string $mobile='09120000101',string $role='member'):User{
        return User::create(['name'=>'کاربر تست','mobile'=>$mobile,'role'=>$role,'membership_level'=>1,'active'=>true]);
    }
    private function package(bool $training=true,bool $market=true,int $gift=5000000):MembershipPackage{
        return MembershipPackage::create(['code'=>'p-'.MembershipPackage::count(),'title'=>'پکیج تست','description'=>'آزمایشی','price'=>5000000,'gift'=>$gift,'training'=>$training,'market'=>$market,'featured'=>true,'active'=>true]);
    }
    private function material():array{
        $lesson=AcademyLesson::create(['code'=>'l1','title'=>'درس','body'=>'محتوای نمونه','minutes'=>10,'position'=>1,'published'=>true]);
        for($i=0;$i<4;$i++)AcademyQuestion::create(['code'=>'q'.$i,'prompt'=>'سؤال '.$i,'options'=>['یک','دو','سه','چهار'],'correct_index'=>$i,'published'=>true]);
        return [$lesson,AcademyQuestion::orderBy('id')->get()];
    }
    private function buy(User $u,MembershipPackage $p):int{
        return $this->actingAs($u)->postJson('/api/v1/academy/purchase',['package_id'=>$p->id,'expected_price'=>$p->price,'confirm'=>true])->assertOk()->json('order.id');
    }
    private function exam(User $u,array $answers):int{
        $id=$this->actingAs($u)->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        foreach (AcademyAttempt::findOrFail($id)->snapshot as $q) {
            $source = AcademyQuestion::findOrFail($q['id']);
            $answers[$q['id']] = array_search($source->options[$answers[$q['id']]], $q['options'], true);
        }
        $this->postJson('/api/v1/academy/exam/'.$id.'/submit',['answers'=>$answers])->assertOk();
        return $id;
    }
    private function correctAnswers():array{
        return AcademyQuestion::orderBy('id')->get()->mapWithKeys(fn($q)=>[$q->id=>$q->correct_index])->all();
    }
    private function approve(int $id):void{
        $admin=$this->member('09120000981','admin');
        $this->actingAs($admin)->postJson('/api/v1/admin/academy/reviews/'.$id,['decision'=>'approve'])->assertOk()->assertJsonPath('attempt.status','approved');
    }
    public function test_combined_package_full_journey_and_one_time_gift():void{
        [$lesson]=$this->material();$u=$this->member();$p=$this->package();
        $order=$this->buy($u,$p);
        $this->getJson('/api/v1/academy')->assertOk()->assertJsonPath('gift_balance',0)->assertJsonPath('market_access',false);
        $this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertUnprocessable();
        $this->postJson('/api/v1/academy/lessons/'.$lesson->id.'/complete')->assertOk()->assertJsonPath('progress.percent',100)->assertJsonPath('newly_completed',true);
        $this->postJson('/api/v1/academy/lessons/'.$lesson->id.'/complete')->assertOk()->assertJsonPath('newly_completed',false);
        $id=$this->exam($u,$this->correctAnswers());
        $this->assertDatabaseHas('academy_attempts',['id'=>$id,'status'=>'pending','score'=>100]);
        $this->assertSame(1,$u->fresh()->membership_level);$this->assertDatabaseCount('wallet_entries',0);
        $this->approve($id);
        $this->postJson('/api/v1/admin/academy/reviews/'.$id,['decision'=>'approve'])->assertUnprocessable();
        $this->actingAs($u->fresh())->getJson('/api/v1/academy')->assertOk()->assertJsonPath('gift_balance',5000000)->assertJsonPath('gift_awarded',5000000)->assertJsonPath('market_access',true);
        $this->getJson('/api/v1/wallet')->assertOk()->assertJsonPath('gift_balance',5000000);
        $this->assertSame(2,$u->fresh()->membership_level);
        $this->assertDatabaseHas('wallet_entries',['order_id'=>$order,'amount'=>5000000,'kind'=>'gift']);
        $this->assertDatabaseCount('wallet_entries',1);
    }
    public function test_training_only_never_grants_market_or_gift():void{
        [$lesson]=$this->material();$u=$this->member();$this->buy($u,$this->package(true,false,0));
        $this->postJson('/api/v1/academy/lessons/'.$lesson->id.'/complete')->assertOk();
        $id=$this->exam($u,$this->correctAnswers());$this->approve($id);
        $this->actingAs($u->fresh())->getJson('/api/v1/academy')->assertJsonPath('approved',true)->assertJsonPath('market_access',false)->assertJsonPath('gift_balance',0);
        $this->assertSame(1,$u->fresh()->membership_level);
    }
    public function test_direct_market_requires_exam_and_review_not_lessons():void{
        [$lesson]=$this->material();$u=$this->member();$this->buy($u,$this->package(false,true));
        $this->getJson('/api/v1/academy')->assertJsonCount(0,'lessons')->assertJsonPath('market_access',false);
        $this->postJson('/api/v1/academy/lessons/'.$lesson->id.'/complete')->assertForbidden();
        $id=$this->exam($u,$this->correctAnswers());
        $this->assertSame(1,$u->fresh()->membership_level);$this->approve($id);
        $this->assertTrue(app(AcademyService::class)->marketAccess($u->fresh()));
    }
    public function test_failed_exam_and_retry():void{
        $this->material();$u=$this->member();$this->buy($u,$this->package(false,true));
        $wrong=array_map(fn($v)=>($v+1)%4,$this->correctAnswers());
        $id=$this->exam($u,$wrong);$this->assertDatabaseHas('academy_attempts',['id'=>$id,'status'=>'failed','score'=>0]);
        $id2=$this->exam($u,$this->correctAnswers());$this->assertNotSame($id,$id2);
        $this->assertDatabaseHas('academy_attempts',['id'=>$id2,'status'=>'pending']);
    }
    public function test_rejected_review_can_retry_and_no_gift():void{
        $this->material();$u=$this->member();$this->buy($u,$this->package(false,true));$id=$this->exam($u,$this->correctAnswers());
        $admin=$this->member('09120000102','admin');
        $this->actingAs($admin)->postJson('/api/v1/admin/academy/reviews/'.$id,['decision'=>'reject'])->assertUnprocessable();
        $this->postJson('/api/v1/admin/academy/reviews/'.$id,['decision'=>'reject','note'=>'نیازمند بررسی بیشتر'])->assertOk();
        $this->assertDatabaseCount('wallet_entries',0);
        $this->assertSame(1,$u->fresh()->membership_level);
        $id2=$this->exam($u->fresh(),$this->correctAnswers());$this->assertNotSame($id,$id2);
    }
    public function test_order_is_idempotent_and_old_price_snapshot_preserved():void{
        $u=$this->member();$p=$this->package();$id=$this->buy($u,$p);$this->assertSame($id,$this->buy($u,$p));
        $p->update(['price'=>9000000,'gift'=>1000000]);
        $this->getJson('/api/v1/academy')->assertJsonPath('order.snapshot.price',5000000)->assertJsonPath('order.snapshot.gift',5000000);
        $other=$this->package(false,true);
        $this->postJson('/api/v1/academy/purchase',['package_id'=>$other->id,'expected_price'=>$other->price,'confirm'=>true])->assertUnprocessable();
        $this->assertDatabaseCount('membership_orders',1);
    }
    public function test_stale_price_disabled_package_and_live_payment_rejected():void{
        $u=$this->member();$p=$this->package();
        $this->actingAs($u)->postJson('/api/v1/academy/purchase',['package_id'=>$p->id,'expected_price'=>1,'confirm'=>true])->assertUnprocessable();
        $p->update(['active'=>false]);
        $this->postJson('/api/v1/academy/purchase',['package_id'=>$p->id,'expected_price'=>$p->price,'confirm'=>true])->assertUnprocessable();
        config(['hivad.demo_mode'=>false]);
        $this->postJson('/api/v1/academy/purchase',['package_id'=>$p->id,'expected_price'=>$p->price,'confirm'=>true])->assertForbidden();
        $this->assertDatabaseCount('membership_orders',0);
    }
    public function test_draw_resumes_and_retry_prefers_fresh_published_questions():void{
        $this->material();
        for($i=4;$i<18;$i++)AcademyQuestion::create([
            'code'=>'custom-'.$i,'prompt'=>'نمونه '.$i,'options'=>['الف','ب','ج','د'],
            'correct_index'=>2,'published'=>$i<16,
        ]);
        $u=$this->member();$this->buy($u,$this->package(false,true));
        $start=fn()=>$this->actingAs($u)->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt');
        $first=$start();
        $this->assertCount(8,$first['questions']);
        $this->assertSame($first['questions'],$start()['questions']);
        $wrong=[];
        foreach(AcademyAttempt::findOrFail($first['id'])->snapshot as $q){
            $wrong[$q['id']]=($q['correct_index']+1)%4;
        }
        $this->postJson('/api/v1/academy/exam/'.$first['id'].'/submit',['answers'=>$wrong])->assertJsonPath('attempt.score',0);
        $next=$start();
        $ids=array_column(array_merge($first['questions'],$next['questions']),'id');
        $this->assertCount(16,array_unique($ids));
        $this->assertSame(16,AcademyQuestion::whereIn('id',$ids)->where('published',true)->count());
    }
    public function test_question_snapshot_and_answer_secrecy():void{
        $this->material();$u=$this->member();$this->buy($u,$this->package(false,true));
        $a=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt');
        $this->assertArrayNotHasKey('correct_index',$a['questions'][0]);
        $this->assertArrayNotHasKey('snapshot',$a);
        $original=array_column(AcademyAttempt::findOrFail($a['id'])->snapshot,'correct_index','id');$q=AcademyQuestion::first();$q->update(['correct_index'=>3]);
        $this->postJson('/api/v1/academy/exam/'.$a['id'].'/submit',['answers'=>$original])->assertJsonPath('attempt.score',100);
    }
    public function test_foreign_attempt_access_and_admin_guard():void{
        $this->material();$u=$this->member();$this->buy($u,$this->package(false,true));
        $id=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        $other=$this->member('09120000102');
        $this->actingAs($other)->postJson('/api/v1/academy/exam/'.$id.'/submit',['answers'=>$this->correctAnswers()])->assertNotFound();
        $this->getJson('/api/v1/admin/academy')->assertForbidden();
        $this->postJson('/api/v1/admin/academy/reviews/'.$id,['decision'=>'approve'])->assertForbidden();
    }
    public function test_attempt_expiry_and_incomplete_answers():void{
        $this->material();$u=$this->member();$this->buy($u,$this->package(false,true));
        $id=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        $this->postJson('/api/v1/academy/exam/'.$id.'/submit',['answers'=>[99=>0]])->assertUnprocessable();
        $this->travel(31)->minutes();
        $this->postJson('/api/v1/academy/exam/'.$id.'/submit',['answers'=>$this->correctAnswers()])->assertUnprocessable();
        $new=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        $this->assertNotSame($id,$new);
        $this->assertDatabaseHas('academy_attempts',['id'=>$id,'status'=>'expired']);
    }
    public function test_admin_cannot_manually_bypass_membership_evaluation():void{
        $a=$this->member('09120000102','admin');$u=$this->member();
        $this->actingAs($a)->putJson('/api/v1/admin/users/'.$u->id,['name'=>$u->name,'mobile'=>$u->mobile,'role'=>'member','membership_level'=>2,'active'=>true])->assertUnprocessable();
        $this->assertSame(1,$u->fresh()->membership_level);
    }
    public function test_admin_content_and_validation():void{
        $a=$this->member('09120000102','admin');$this->actingAs($a);
        $payload=['title'=>'پکیج جدید','description'=>'شرح','price'=>1000000,'gift'=>500000,'training'=>true,'market'=>false,'active'=>true,'featured'=>false];
        $this->postJson('/api/v1/admin/academy/packages',$payload)->assertUnprocessable();
        $payload['market']=true;$this->postJson('/api/v1/admin/academy/packages',$payload)->assertCreated();
        $this->postJson('/api/v1/admin/academy/lessons',['title'=>'درس','body'=>'محتوا','video_url'=>'javascript:alert(1)','minutes'=>10,'position'=>1,'published'=>true])->assertUnprocessable();
        $this->postJson('/api/v1/admin/academy/lessons',['title'=>'درس','body'=>'محتوا','video_url'=>null,'minutes'=>10,'position'=>1,'published'=>true])->assertCreated();
        $this->postJson('/api/v1/admin/academy/questions',['prompt'=>'سؤال','options'=>['a','b','c','d'],'correct_index'=>0,'published'=>true])->assertCreated();
        $this->getJson('/api/v1/admin/academy')->assertOk()->assertJsonPath('questions.0.correct_index',0)->assertJsonPath('stats.orders',0);
    }

    public function test_demo_skip_is_scoped_and_requires_review():void{
        $this->material();
        $u=$this->member();
        $this->buy($u,$this->package(false,true));
        $id=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        $url="/api/v1/academy/exam/$id/demo-skip";
        $this->actingAs($this->member('09120000102'))->postJson($url)->assertNotFound();
        $this->actingAs($u);
        config(['hivad.demo_mode'=>false]);
        $this->getJson('/api/v1/academy')->assertJsonPath('can_skip_demo',false);
        $this->postJson($url)->assertForbidden();
        config(['hivad.demo_mode'=>true]);
        $this->getJson('/api/v1/academy')->assertJsonPath('can_skip_demo',true);
        $this->postJson($url,['score'=>100])->assertOk()->assertJsonPath('attempt.score',80)->assertJsonPath('attempt.status','pending');
        $this->postJson($url)->assertUnprocessable();
        $this->assertSame([],AcademyAttempt::findOrFail($id)->answers);
        $this->assertFalse(app(AcademyService::class)->approved($u));
        $this->assertSame(0,WalletEntry::where('user_id',$u->id)->count());
        $admin=$this->member('09120000103','admin');
        $this->actingAs($admin)->getJson('/api/v1/admin/academy')->assertOk()->assertJsonPath('reviews.data.0.demo_skipped',1);
    }
    public function test_demo_skip_rejects_non_demo_orders_and_expired_attempts():void{
        $this->material();
        $u=$this->member();
        $order=$this->buy($u,$this->package(false,true));
        $id=$this->postJson('/api/v1/academy/exam/start',['acknowledged'=>true])->assertOk()->json('attempt.id');
        $url="/api/v1/academy/exam/$id/demo-skip";
        MembershipOrder::whereKey($order)->update(['payment_mode'=>'live']);
        $this->postJson($url)->assertForbidden();
        MembershipOrder::whereKey($order)->update(['payment_mode'=>'demo']);
        $this->travel(31)->minutes();
        $this->postJson($url)->assertUnprocessable();
        $this->assertNull(AcademyAttempt::findOrFail($id)->score);
    }
}
