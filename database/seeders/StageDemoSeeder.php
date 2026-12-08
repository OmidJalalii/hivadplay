<?php
namespace Database\Seeders;
use App\Models\{User,MembershipPackage,MembershipOrder,AcademyAttempt,WalletEntry,MarketSeason,GameProject,GameInvestment,ProjectStage,StageOption};
use App\Services\{StageService,MarketService};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class StageDemoSeeder extends Seeder {
 public function run():void {
  if(!app()->environment(['local','testing'])||!config('hivad.demo_mode'))throw new \RuntimeException('Demo only');
  DB::transaction(function(){
   if(GameProject::where('code','demo-stage-lab')->exists())return;
   $admin=User::where('mobile','09120000001')->where('role','admin')->first();$pack=MembershipPackage::where('code','complete')->first();if(!$admin||!$pack)return;
   $mobiles=array_map(fn($i)=>'091200000'.str_pad((string)$i,2,'0',STR_PAD_LEFT),range(21,28));
   if(User::whereIn('mobile',$mobiles)->exists())return; // Never take over a preexisting account.
   $season=MarketSeason::create(['code'=>'demo-stage-season','title'=>'آزمایشگاه خلق بازی','description'=>'فصل مجزا برای آزمون گردش مراحل','opens_at'=>now()->subDays(20),'closes_at'=>now()->addDays(30),'published'=>true]);
   $p=GameProject::create(['season_id'=>$season->id,'code'=>'demo-stage-lab','title'=>'شهر نورانی · نمونه شورا','genre'=>'پازل','description'=>'پروژه آزمایشی با هشت عضو و بودجه اولیه ثبت‌شده','art'=>'puzzle','minimum'=>1000000,'capacity'=>40000000,'funding_floor'=>12000000,'max_percent'=>15,'duration_days'=>45,'risk'=>'medium','risk_notes'=>'نمونه آزمایشی؛ بدون تضمین درآمد یا مالکیت حقوقی.','roadmap'=>[
    ['title'=>'ایده و سناریو','days'=>4,'description'=>'انتخاب دنیای داستانی','rules'=>['rest_hours'=>0,'gate_hours'=>48,'council_hours'=>96,'entry_min'=>0,'option_budget'=>3000000,'decision'=>true]],
    ['title'=>'سبک گرافیک','days'=>6,'description'=>'انتخاب ظاهر بازی','rules'=>['rest_hours'=>24,'gate_hours'=>48,'council_hours'=>96,'entry_min'=>500000,'credit_previous'=>true,'late_return'=>true,'late_fee_per_stage'=>125000,'option_budget'=>5000000,'decision'=>true]],
    ['title'=>'تولید و آزمون','days'=>35,'description'=>'گزارش اجرای تصمیم‌ها','rules'=>['rest_hours'=>24,'gate_hours'=>48,'council_hours'=>24,'entry_min'=>0,'option_budget'=>0,'decision'=>false]]],
    'opens_at'=>now()->subDays(10),'closes_at'=>now()->subDay(),'published'=>true,'paused'=>false]);
   foreach($mobiles as $i=>$mobile){
    $u=User::create(['name'=>'سازنده آزمایشی '.($i+1),'mobile'=>$mobile,'role'=>'member','membership_level'=>2,'active'=>true]);
    $o=MembershipOrder::create(['user_id'=>$u->id,'package_id'=>$pack->id,'reference'=>(string)Str::uuid(),'snapshot'=>['code'=>'complete','title'=>'آموزش + عضویت بازار','price'=>5000000,'gift'=>5000000,'training'=>true,'market'=>true],'payment_mode'=>'demo','paid_at'=>now()]);
    AcademyAttempt::create(['user_id'=>$u->id,'order_id'=>$o->id,'status'=>'approved','snapshot'=>[],'answers'=>[],'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'submitted_at'=>now(),'reviewed_at'=>now(),'reviewer_id'=>$admin->id,'review_note'=>'داده آزمایشی فاز چهارم']);
    WalletEntry::create(['user_id'=>$u->id,'order_id'=>$o->id,'kind'=>'gift','amount'=>5000000,'reference'=>'membership-gift:'.$o->id,'metadata'=>['demo'=>true]]);
    $inv=GameInvestment::create(['user_id'=>$u->id,'game_project_id'=>$p->id,'request_key'=>(string)Str::uuid(),'amount'=>2000000,'gift_used'=>2000000,'cash_used'=>0,'status'=>'committed','purpose'=>'initial','terms_snapshot'=>app(MarketService::class)->terms($p)+['demo'=>true,'fixture'=>true]]);
    WalletEntry::create(['user_id'=>$u->id,'investment_id'=>$inv->id,'kind'=>'investment_gift','amount'=>-2000000,'reference'=>'investment_gift:'.$inv->id,'metadata'=>['demo'=>true,'title'=>$p->title]]);
   }
   $stage=app(StageService::class)->initialize($admin,$p->id);
   foreach([['شهر آینده','کودکان شهر را با نور روشن می‌کنند.'],['دنیای جادویی','ماجراجویی در سرزمین خاموش.'],['آزمایشگاه فناوری','حل معما با ابزارهای علمی.']] as [$title,$desc])StageOption::create(['project_stage_id'=>$stage->id,'title'=>$title,'description'=>$desc,'cost'=>1000000,'approved'=>true]);
  },3);
 }
}
