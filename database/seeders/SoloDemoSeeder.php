<?php
namespace Database\Seeders;
use App\Models\{User,MembershipPackage,MembershipOrder,AcademyAttempt,WalletEntry,MarketSeason,GameProject};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class SoloDemoSeeder extends Seeder {
 public function run():void{
  if(!app()->environment(['local','testing'])||!config('hivad.demo_mode'))throw new \RuntimeException('Demo only');
  DB::transaction(function(){
   if(GameProject::where('code','demo-solo-lab')->exists())return;
   $mobiles=array_map(fn($i)=>'091200000'.$i,range(31,37));
   if(User::whereIn('mobile',$mobiles)->exists())throw new \RuntimeException('Solo demo account collision; existing accounts unchanged.');
   $admin=User::where('mobile','09120000001')->where('role','admin')->firstOrFail();
   $pack=MembershipPackage::where('code','complete')->firstOrFail();
   $season=MarketSeason::create(['code'=>'demo-solo-season','title'=>'آزمایشگاه تک‌نفره','description'=>'فقط برای تست؛ اعضای کمکی ربات آزمایشی هستند.','opens_at'=>now()->subDay(),'closes_at'=>now()->addDays(90),'published'=>true]);
   $roadmap=[];
   foreach([['ایده و داستان · رأی ترکیبی',true],['ظاهر و رابط بازی · رأی محرمانه',true],['ساخت و آزمایش بازی',false],['انتشار و معرفی',false]] as $i=>[$title,$decision]){
    $roadmap[]=['title'=>$title,'days'=>7,'description'=>$title.' در بازی آزمایشی','rules'=>['rest_hours'=>$i===0?0:24,'gate_hours'=>12,'council_hours'=>48,'flow_mode'=>'compact','entry_min'=>0,'credit_previous'=>true,'late_return'=>true,'late_fee_per_stage'=>125000,'option_budget'=>$decision?3000000:0,'decision'=>$decision]+($i===1?['decision_steps'=>[['kind'=>'vote','hours'=>48,'visibility'=>'secret']]]:[])];
   }
   GameProject::create(['season_id'=>$season->id,'code'=>'demo-solo-lab','title'=>'شهر نورانی · تست تک‌نفره','genre'=>'پازل','description'=>'برای تجربه کامل مسیر یک سرمایه‌گذار. مبلغ پیشنهادی تست: ۲ میلیون تومان. هفت ربات کمکی در انتخاب‌های تک‌گزینه‌ای و چندگزینه‌ای شرکت می‌کنند.','art'=>'puzzle','minimum'=>2000000,'capacity'=>60000000,'funding_floor'=>12000000,'max_percent'=>15,'duration_days'=>35,'risk'=>'medium','risk_notes'=>'تمام مبالغ و اعضای کمکی این بازی آزمایشی‌اند. هیچ پرداخت یا بازده واقعی وجود ندارد.','roadmap'=>$roadmap,'opens_at'=>now()->subDay(),'closes_at'=>now()->addDays(14),'published'=>true,'paused'=>false]);
   foreach($mobiles as $i=>$mobile){
    $u=User::create(['name'=>'ربات آزمایشی '.($i+1),'mobile'=>$mobile,'role'=>'member','membership_level'=>2,'active'=>true]);
    $o=MembershipOrder::create(['user_id'=>$u->id,'package_id'=>$pack->id,'reference'=>(string)Str::uuid(),'snapshot'=>['code'=>'complete','title'=>'آموزش + عضویت بازار','price'=>5000000,'gift'=>5000000,'training'=>true,'market'=>true,'solo_fixture'=>true],'payment_mode'=>'demo','paid_at'=>now()]);
    AcademyAttempt::create(['user_id'=>$u->id,'order_id'=>$o->id,'status'=>'approved','snapshot'=>[],'answers'=>[],'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'submitted_at'=>now(),'reviewed_at'=>now(),'reviewer_id'=>$admin->id,'review_note'=>'ربات آزمایشگاه تک‌نفره']);
    WalletEntry::create(['user_id'=>$u->id,'order_id'=>$o->id,'kind'=>'gift','amount'=>5000000,'reference'=>'membership-gift:'.$o->id,'metadata'=>['demo'=>true,'solo_fixture'=>true]]);
   }
  },3);
 }
}
