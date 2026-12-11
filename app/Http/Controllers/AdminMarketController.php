<?php
namespace App\Http\Controllers;
use App\Models\{MarketSeason,GameProject,GameInvestment,AuditLog};
use App\Services\MarketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class AdminMarketController {
    public function index(MarketService $s){
        $games=GameProject::with('season')->withSum(['investments as funded_total'=>fn($q)=>$q->where('status','committed')],'amount')->latest('id')->get();
        $rows=GameInvestment::query()->join('users','users.id','=','game_investments.user_id')->join('game_projects','game_projects.id','=','game_investments.game_project_id')
            ->select('game_investments.id','game_investments.amount','game_investments.gift_used','game_investments.cash_used','game_investments.status','game_investments.created_at','users.name','users.mobile','game_projects.title as project_title')->latest('game_investments.id')->paginate(20);
        return response()->json(['seasons'=>MarketSeason::latest('id')->get(),'projects'=>$games->map(fn($p)=>$s->data($p)),'investments'=>$rows,'stats'=>[
            'projects'=>$games->count(),'open'=>$games->filter(fn($p)=>$s->status($p,(int)$p->funded_total)==='open')->count(),'funded'=>(int)$games->sum('funded_total'),
            'capacity'=>(int)$games->where('published',true)->sum('capacity'),'investors'=>GameInvestment::where('status','committed')->distinct()->count('user_id')
        ]]);
    }
    private function fail(string $message):never {throw ValidationException::withMessages(['market'=>$message]);}
    public function season(Request $r,?int $id=null){
        $d=$r->validate(['title'=>'required|string|max:120','description'=>'required|string|max:5000','opens_at'=>'required|date','closes_at'=>'required|date|after:opens_at','published'=>'required|boolean']);
        foreach(['opens_at','closes_at'] as $k)$d[$k]=Carbon::parse($d[$k])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        return DB::transaction(function()use($r,$id,$d){
            $s=$id?MarketSeason::whereKey($id)->lockForUpdate()->firstOrFail():new MarketSeason(['code'=>'season-'.Str::random(12)]);
            if($id){
                $games=GameProject::where('season_id',$id)->orderBy('id')->lockForUpdate()->get();
                if($games->contains(fn($p)=>$p->opens_at->lt(Carbon::parse($d['opens_at']))||$p->closes_at->gt(Carbon::parse($d['closes_at']))))$this->fail('بازه فصل باید تمام فرصت‌های آن را پوشش دهد.');
                if(GameInvestment::whereIn('game_project_id',$games->pluck('id'))->lockForUpdate()->first(['id'])&&($s->opens_at->ne(Carbon::parse($d['opens_at']))||$s->closes_at->ne(Carbon::parse($d['closes_at']))||($s->published&&!$d['published'])))$this->fail('زمان‌بندی و انتشار فصل دارای مشارکت قابل تغییر نیست.');
            }
            $s->fill($d)->save();
            AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'market.admin_season','metadata'=>['season_id'=>$s->id]]);
            return response()->json(['season'=>$s],$id?200:201);
        });
    }
    public function project(Request $r,?int $id=null){
        $d=$r->validate(['season_id'=>'required|integer|exists:market_seasons,id','title'=>'required|string|max:150','genre'=>'required|string|max:80','description'=>'required|string|max:10000','reference_game'=>'nullable|string|max:2000',
            'cover_url'=>'nullable|url:https|max:500','video_url'=>'nullable|url:https|max:500','art'=>'required|in:puzzle,racing,word,board,adventure',
            'minimum'=>'required|integer|min:10000|max:1000000000','capacity'=>'required|integer|min:10000|max:100000000000','funding_floor'=>'required|integer|min:10000|lte:capacity',
            'max_percent'=>'required|integer|min:1|max:100','duration_days'=>'required|integer|min:1|max:3650','risk'=>'required|in:low,medium,high','risk_notes'=>'required|string|max:5000',
            'roadmap'=>'required|array|min:1|max:30','roadmap.*.title'=>'required|string|max:150','roadmap.*.days'=>'required|integer|min:1|max:3650','roadmap.*.description'=>'required|string|max:1000',
            'roadmap.*.rules'=>'nullable|array:rest_hours,gate_hours,council_hours,entry_min,credit_previous,late_return,late_fee_per_stage,option_budget,decision,flow_mode',
            'roadmap.*.rules.rest_hours'=>'required_with:roadmap.*.rules|integer|min:0|max:720',
            'roadmap.*.rules.gate_hours'=>'required_with:roadmap.*.rules|integer|min:1|max:720',
            'roadmap.*.rules.council_hours'=>'required_with:roadmap.*.rules|integer|min:1|max:720',
            'roadmap.*.rules.entry_min'=>'required_with:roadmap.*.rules|integer|min:0|max:1000000000',
            'roadmap.*.rules.credit_previous'=>'required_with:roadmap.*.rules|boolean',
            'roadmap.*.rules.late_return'=>'required_with:roadmap.*.rules|boolean',
            'roadmap.*.rules.late_fee_per_stage'=>'required_with:roadmap.*.rules|integer|min:0|max:1000000000',
            'roadmap.*.rules.option_budget'=>'required_with:roadmap.*.rules|integer|min:0|max:100000000000',
            'roadmap.*.rules.decision'=>'required_with:roadmap.*.rules|boolean','roadmap.*.rules.flow_mode'=>'sometimes|in:legacy,compact',
            'opens_at'=>'required|date','closes_at'=>'required|date|after:opens_at','published'=>'required|boolean','paused'=>'required|boolean']);
        if((int)$d['minimum']>intdiv((int)$d['capacity']*(int)$d['max_percent'],100))$this->fail('حداقل مشارکت از سقف مجاز هر عضو بیشتر است.');
        $d['roadmap']=array_values(array_map(function($x){$out=['title'=>$x['title'],'days'=>(int)$x['days'],'description'=>$x['description']];if(!empty($x['rules'])){$r=$x['rules'];foreach(['rest_hours','gate_hours','council_hours','entry_min','late_fee_per_stage','option_budget']as $k)$r[$k]=(int)$r[$k];foreach(['credit_previous','late_return','decision']as $k)$r[$k]=(bool)$r[$k];$out['rules']=$r;}return $out;},$d['roadmap']));
        if(array_sum(array_map(fn($x)=>(int)($x['rules']['option_budget']??0),$d['roadmap']))>(int)$d['capacity'])$this->fail('جمع سقف هزینه مراحل از ظرفیت کل بیشتر است.');
        if((int)($d['roadmap'][0]['rules']['entry_min']??0)!==0)$this->fail('ورود به سطح سوم با همان مشارکت اولیه انجام می‌شود.');
        foreach(['season_id','minimum','capacity','funding_floor','max_percent','duration_days'] as $k)$d[$k]=(int)$d[$k];
        foreach(['opens_at','closes_at'] as $k)$d[$k]=Carbon::parse($d[$k])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        return DB::transaction(function()use($r,$d,$id){
            $initial=$id?GameProject::findOrFail($id):null;
            $seasonIds=array_values(array_unique(array_filter([$initial?->season_id,$d['season_id']])));
            $seasons=MarketSeason::whereIn('id',$seasonIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $season=$seasons->get($d['season_id']);if(!$season)$this->fail('فصل معتبر نیست.');
            if(Carbon::parse($d['opens_at'])->lt($season->opens_at)||Carbon::parse($d['closes_at'])->gt($season->closes_at))$this->fail('زمان فرصت باید داخل بازه فصل باشد.');
            if($d['published']&&!$season->published)$this->fail('ابتدا فصل را منتشر کنید.');
            $p=$id?GameProject::whereKey($id)->lockForUpdate()->firstOrFail():new GameProject(['code'=>'game-'.Str::random(12)]);
            if($initial&&$p->season_id!==$initial->season_id)$this->fail('فصل پروژه هم‌زمان تغییر کرده است؛ دوباره تلاش کنید.');
            if($id&&$p->investments()->lockForUpdate()->first(['id'])){
                foreach(['season_id','title','genre','description','reference_game','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published'] as $k)
                    if($p->$k!=$d[$k])$this->fail('شرایط پروژه پس از اولین مشارکت قفل است؛ تنها رسانه و توقف موقت قابل ویرایش‌اند.');
                if($p->opens_at->ne(Carbon::parse($d['opens_at']))||$p->closes_at->ne(Carbon::parse($d['closes_at'])))$this->fail('زمان پروژه دارای مشارکت قفل است.');
            }
            $p->fill($d)->save();
            AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'market.admin_project','metadata'=>['project_id'=>$p->id,'paused'=>$p->paused]]);
            return response()->json(['project'=>$p],$id?200:201);
        });
    }
}
