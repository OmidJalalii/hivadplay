<?php
namespace App\Http\Controllers;
use App\Models\{AcademyAttempt,AcademyLesson,AcademyProgress,MembershipPackage,WalletEntry};
use App\Services\AcademyService;
use Illuminate\Http\Request;

class AcademyController {
    public function show(Request $r,AcademyService $s){
        $u=$r->user();$s->assertMember($u);$order=$s->order($u);
        $lessons=$order&&$order->snapshot['training']?AcademyLesson::where('published',true)->orderBy('position')->orderBy('id')->get():collect();
        $done=AcademyProgress::where('user_id',$u->id)->pluck('lesson_id');
        $attempt=AcademyAttempt::where('user_id',$u->id)->latest('id')->first();
        return response()->json(['packages'=>MembershipPackage::where('active',true)->orderBy('price')->get(),
            'order'=>$order,'lessons'=>$lessons,'completed_ids'=>$done,'progress'=>$s->progress($u),
            'attempt'=>$attempt?$s->attemptData($attempt,true):null,'approved'=>$s->approved($u),
            'market_access'=>$s->marketAccess($u),'gift_balance'=>$s->giftBalance($u),
            'gift_awarded'=>$order?(int)WalletEntry::where('user_id',$u->id)->where('reference','membership-gift:'.$order->id)->where('kind','gift')->value('amount'):0,
            'demo'=>$s->demo(),'can_skip_demo'=>$s->canSkipDemo() && $order?->payment_mode==='demo','solo_demo'=>\App\Services\DemoLabService::visible($u)]);
    }
    public function purchase(Request $r,AcademyService $s){
        $d=$r->validate(['package_id'=>'required|integer|min:1','expected_price'=>'required|integer|min:0','confirm'=>'accepted']);
        return response()->json(['order'=>$s->purchase($r->user(),(int)$d['package_id'],(int)$d['expected_price'])]);
    }
    public function complete(Request $r,AcademyLesson $lesson,AcademyService $s){
        $completed=$s->complete($r->user(),$lesson->id);
        return response()->json(['progress'=>$s->progress($r->user()),'newly_completed'=>$completed]);
    }
    public function start(Request $r,AcademyService $s){
        $r->validate(['acknowledged'=>'accepted']);return response()->json(['attempt'=>$s->attemptData($s->start($r->user(),true),true)]);
    }
    public function skipDemo(Request $r,int $attempt,AcademyService $s){
        return response()->json(['attempt'=>$s->attemptData($s->skipDemo($r->user(),$attempt))]);
    }
    public function submit(Request $r,int $attempt,AcademyService $s){
        $d=$r->validate(['answers'=>'required|array|max:100','answers.*'=>'required|integer|min:0|max:3']);
        // Request data must be interpreted as integer selections, never scores.
        $answers=array_map(fn($v)=>(int)$v,$d['answers']);
        return response()->json(['attempt'=>$s->attemptData($s->submit($r->user(),$attempt,$answers))]);
    }
    public function wallet(Request $r,AcademyService $s,\App\Services\MarketService $market){
        $u=$r->user();$s->assertMember($u);
        return response()->json(array_merge($market->balances($u),['market_access'=>$market->access($u),'entries'=>WalletEntry::where('user_id',$u->id)->latest('id')->paginate(20),'demo'=>$market->canTopup()]));
    }
}
