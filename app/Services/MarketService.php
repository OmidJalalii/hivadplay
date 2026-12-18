<?php
namespace App\Services;
use App\Models\{User,GameProject,GameInvestment,MarketSeason,WalletEntry,AuditLog};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class MarketService {
    public function __construct(private AcademyService $academy){}
    public function fail(string $message):never {throw ValidationException::withMessages(['market'=>$message]);}
    public function demo():bool{return $this->academy->demo();}
    public function access(User $u):bool{return $this->academy->marketAccess($u);}
    public function requireAccess(User $u):void {abort_unless($this->access($u),403,'ورود به بازار نیازمند پکیج دارای بازار و تأیید صلاحیت است.');}
    public function balances(User $u,bool $current=false):array {
        if($current){
            $entries=WalletEntry::where('user_id',$u->id)->whereIn('kind',['gift','investment_gift','demo_topup','investment_cash','council_hold_gift','council_release_gift','council_hold_cash','council_release_cash'])->lockForUpdate()->get(['kind','amount']);
            $gift=(int)$entries->whereIn('kind',['gift','investment_gift','council_hold_gift','council_release_gift'])->sum('amount');
            $cash=(int)$entries->whereIn('kind',['demo_topup','investment_cash','council_hold_cash','council_release_cash'])->sum('amount');
            return ['gift_balance'=>$gift,'cash_balance'=>$cash,'available_balance'=>$gift+$cash];
        }
        $gift=(int)WalletEntry::where('user_id',$u->id)->whereIn('kind',['gift','investment_gift','council_hold_gift','council_release_gift'])->sum('amount');
        $cash=(int)WalletEntry::where('user_id',$u->id)->whereIn('kind',['demo_topup','investment_cash','council_hold_cash','council_release_cash'])->sum('amount');
        return ['gift_balance'=>$gift,'cash_balance'=>$cash,'available_balance'=>$gift+$cash];
    }
    public function committed(GameProject $p):int{return (int)$p->investments()->where('status','committed')->sum('amount');}
    public function personal(GameProject $p,User $u):int{return (int)$p->investments()->where('status','committed')->where('user_id',$u->id)->sum('amount');}
    public function status(GameProject $p,int $funded,?MarketSeason $season=null):string {
        $season=$season??$p->season;
        if(!$p->published||!$season?->published)return 'draft';
        if($funded>=$p->capacity)return 'full';
        if($p->paused)return 'paused';
        if(now()->gte($p->closes_at)||now()->gte($season->closes_at))return 'closed';
        if(now()->lt($p->opens_at)||now()->lt($season->opens_at))return 'upcoming';
        return 'open';
    }
    public function terms(GameProject $p):array {
        return $p->only(['title','season_id','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','opens_at','closes_at']);
    }
    public function data(GameProject $p,?User $u=null):array {
        $funded=isset($p->funded_total)?(int)$p->funded_total:$this->committed($p);
        $own=$u?$this->personal($p,$u):0;
        $max=intdiv($p->capacity*$p->max_percent,100);
        return array_merge($p->toArray(),['funded'=>$funded,'remaining'=>max(0,$p->capacity-$funded),'status'=>$this->status($p,$funded),
            'production_estimate'=>app(ProductionEstimate::class)->forProject($p),
            'personal_amount'=>$own,'personal_limit_remaining'=>max(0,$max-$own),'solo_demo'=>$u&&DemoLabService::visible($u)&&$p->code===DemoLabService::GAME,
            'funded_percent'=>round(100*$funded/max(1,$p->capacity),1),
            'personal_percent_of_funded'=>$funded>0?round(100*$own/$funded,2):0,
            'personal_percent_of_capacity'=>round(100*$own/max(1,$p->capacity),2),
            'terms_version'=>hash('sha256',json_encode($this->terms($p),JSON_THROW_ON_ERROR))]);
    }
    public function canTopup():bool {return $this->demo()&&!TeamPilot::enabled();}
    public function topup(User $user,int $amount,string $key):WalletEntry {
        abort_unless($this->canTopup(),403,'شارژ صوری فقط در محیط آزمایشی مجاز است.');
        return DB::transaction(function()use($user,$amount,$key){
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->requireAccess($u);
            $ref='demo-topup:'.$u->id.':'.$key;
            $old=WalletEntry::where('reference',$ref)->first();
            if($old){if($old->amount!==$amount)$this->fail('شناسه درخواست قبلاً با مبلغ دیگری ثبت شده است.');return $old;}
            if($amount<100000||$amount>100000000)$this->fail('مبلغ شارژ باید بین ۱۰۰ هزار و ۱۰۰ میلیون تومان باشد.');
            $entry=WalletEntry::create(['user_id'=>$u->id,'kind'=>'demo_topup','amount'=>$amount,'reference'=>$ref,'metadata'=>['demo'=>true]]);
            AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'market.demo_topup','metadata'=>['entry_id'=>$entry->id,'amount'=>$amount]]);
            return $entry;
        });
    }
    public function invest(User $user,int $projectId,int $amount,string $key,string $version,bool $workshop=false):GameInvestment {
        abort_unless($this->demo(),403,'مشارکت مالی در این نسخه فقط آزمایشی است.');
        abort_if($workshop && !BuildWorkshopService::enabled(),403);
        return DB::transaction(function()use($user,$projectId,$amount,$key,$version,$workshop){
            // Lock order: user, season, project. All balance mutations lock user.
            $u=User::whereKey($user->id)->lockForUpdate()->firstOrFail();$this->requireAccess($u);
            $old=GameInvestment::where('user_id',$u->id)->where('request_key',$key)->first();
            if($old){if((int)$old->game_project_id!==$projectId||$old->amount!==$amount)$this->fail('شناسه درخواست قبلاً استفاده شده است.');return $old;}
            $initial=GameProject::findOrFail($projectId);
            $season=MarketSeason::whereKey($initial->season_id)->lockForUpdate()->firstOrFail();
            $p=GameProject::whereKey($projectId)->lockForUpdate()->firstOrFail();
            abort_if(!$workshop&&str_starts_with($p->code,BuildWorkshopService::RUN_PREFIX),403);
            if($p->season_id!==$season->id)$this->fail('فصل پروژه تغییر کرده است؛ دوباره بررسی کنید.');
            $positions=$p->investments()->where('status','committed')->lockForUpdate()->get(['user_id','amount']);
            $funded=(int)$positions->sum('amount');
            if($workshop ? (!$p->published||!$season->published||$p->paused) : $this->status($p,$funded,$season)!=='open')$this->fail('فرصت سرمایه‌گذاری در این پروژه باز نیست.');
            if(!hash_equals(hash('sha256',json_encode($this->terms($p),JSON_THROW_ON_ERROR)),$version))$this->fail('شرایط پروژه تغییر کرده است؛ صفحه را تازه کنید.');
            // Initial participation once per game. Stage increases are Phase 05.
            if($positions->where('user_id',$u->id)->sum('amount')>0)$this->fail('شما قبلاً در این بازی مشارکت کرده‌اید؛ افزایش سرمایه در مراحل بعدی فعال می‌شود.');
            if($amount<$p->minimum)$this->fail('مبلغ از حداقل مشارکت کمتر است.');
            if(DemoLabService::enabled(true)&&$u->mobile===DemoLabService::MEMBER&&$p->code===DemoLabService::GAME&&$amount>6000000)$this->fail('سقف مشارکت اولیه در تست تک‌نفره ۶ میلیون تومان است.');
            if($amount>$p->capacity-$funded)$this->fail('ظرفیت باقی‌مانده کافی نیست.');
            if($amount>intdiv($p->capacity*$p->max_percent,100))$this->fail('مبلغ از سقف مشارکت هر عضو بیشتر است.');
            $balance=$this->balances($u,true);
            if($balance['gift_balance']<0||$balance['cash_balance']<0||$amount>$balance['available_balance'])$this->fail('موجودی کیف پول کافی نیست.');
            $gift=min($amount,$balance['gift_balance']);$cash=$amount-$gift;
            $investment=GameInvestment::create(['user_id'=>$u->id,'game_project_id'=>$p->id,'request_key'=>$key,'amount'=>$amount,'gift_used'=>$gift,'cash_used'=>$cash,'status'=>'committed','terms_snapshot'=>$this->terms($p)+['demo'=>true,'rules_version'=>'phase-03-v1','gift_first'=>true,'terms_version'=>$version,'risk_acknowledged_at'=>now()->toIso8601String()]]);
            foreach(['investment_gift'=>$gift,'investment_cash'=>$cash] as $kind=>$debit)if($debit>0)WalletEntry::create(['user_id'=>$u->id,'investment_id'=>$investment->id,'kind'=>$kind,'amount'=>-$debit,'reference'=>$kind.':'.$investment->id,'metadata'=>['demo'=>true,'game_project_id'=>$p->id,'title'=>$p->title]]);
            AuditLog::create(['actor_id'=>$u->id,'subject_id'=>$u->id,'action'=>'market.invest_demo','metadata'=>['investment_id'=>$investment->id,'amount'=>$amount,'project_id'=>$p->id]]);
            return $investment;
        },3);
    }
}
