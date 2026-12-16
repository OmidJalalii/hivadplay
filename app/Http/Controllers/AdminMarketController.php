<?php
namespace App\Http\Controllers;
use App\Models\{MarketSeason,GameProject,GameInvestment,AuditLog,ProjectStage};
use App\Support\MediaLink;
use App\Services\{BuildWorkshopService,CouncilService,MarketService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class AdminMarketController {
    public function index(Request $request, MarketService $s){
        $filter=$request->validate(['project_id'=>'nullable|integer|min:1']);
        $seasons=MarketSeason::withExists(['projects as has_participation'=>fn($query)=>$query->whereHas('investments')])->latest('id')->get();
        if (!empty($filter['project_id'])) {
            $game=GameProject::with('season')->findOrFail($filter['project_id']);
            $levels=$game->stages()->pluck('status','position');
            return response()->json([
                'workshop'=>BuildWorkshopService::enabled(),
                'projects'=>[array_merge($s->data($game),[
                    'has_participation'=>$game->investments()->exists(),
                    'roadmap_lock_reason'=>$levels->contains(fn($status)=>$status!=='draft')?'مسیر اجرایی ایجاد شده است. تنظیمات سطح‌های قبل از باز شدن ورود قابل اصلاح‌اند.':null,
                    'level_statuses'=>$levels,
                ])],
                'seasons'=>$seasons,
            ]);
        }
        $games=GameProject::with('season')->withSum(['investments as funded_total'=>fn($q)=>$q->where('status','committed')],'amount')->latest('id')->get();
        $rows=GameInvestment::query()->join('users','users.id','=','game_investments.user_id')->join('game_projects','game_projects.id','=','game_investments.game_project_id')
            ->select('game_investments.id','game_investments.amount','game_investments.gift_used','game_investments.cash_used','game_investments.status','game_investments.created_at','users.name','users.mobile','game_projects.title as project_title')->latest('game_investments.id')->paginate(20);
        return response()->json(['workshop'=>BuildWorkshopService::enabled(),'seasons'=>$seasons,'projects'=>$games->map(fn($p)=>$s->data($p)),'investments'=>$rows,'stats'=>[
            'projects'=>$games->count(),'open'=>$games->filter(fn($p)=>$s->status($p,(int)$p->funded_total)==='open')->count(),'funded'=>(int)$games->sum('funded_total'),
            'capacity'=>(int)$games->where('published',true)->sum('capacity'),'investors'=>GameInvestment::where('status','committed')->distinct()->count('user_id')
        ]]);
    }
    private function fail(string $message):never {throw ValidationException::withMessages(['market'=>$message]);}
    private function confirmParticipationEdit(Request $request): void
    {
        abort_unless($request->user()->isAdmin(),403);
        $request->validate([
            'confirm_participation_edit'=>'required|accepted',
        ],['confirm_participation_edit.*'=>'مشارکت ثبت شده است. برای اصلاح اطلاعات، هشدار ویرایش را تأیید کنید.']);
    }

    public function season(Request $r,?int $id=null){
        $d=$r->validate(['title'=>'required|string|max:120','description'=>'required|string|max:5000','opens_at'=>'required|date','closes_at'=>'required|date|after:opens_at','published'=>'required|boolean']);
        foreach(['opens_at','closes_at'] as $k)$d[$k]=Carbon::parse($d[$k])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        return DB::transaction(function()use($r,$id,$d){
            $s=$id?MarketSeason::whereKey($id)->lockForUpdate()->firstOrFail():new MarketSeason(['code'=>'season-'.Str::random(12)]);
            $confirmedEdit=false;
            if($id){
                $games=GameProject::where('season_id',$id)->orderBy('id')->lockForUpdate()->get();
                if($games->contains(fn($p)=>$p->opens_at->lt(Carbon::parse($d['opens_at']))||$p->closes_at->gt(Carbon::parse($d['closes_at']))))$this->fail('بازه فصل باید تمام فرصت‌های آن را پوشش دهد.');
                if(!$d['published']&&$games->contains('published',true))$this->fail('ابتدا وضعیت انتشار بازی‌های این فصل را تغییر دهید.');
                if($s->fill($d)->isDirty()&&GameInvestment::whereIn('game_project_id',$games->pluck('id'))->lockForUpdate()->first(['id'])){
                    $this->confirmParticipationEdit($r);
                    $confirmedEdit=true;
                }
            }
            $s->fill($d)->save();
            AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'market.admin_season','metadata'=>['season_id'=>$s->id,'confirmed_participation_edit'=>$confirmedEdit]]);
            return response()->json(['season'=>$s],$id?200:201);
        });
    }
    public function project(Request $r,?int $id=null){
        if ($r->has('project_data')) {
            $json = $r->validate(['project_data'=>'required|string|json'])['project_data'];
            $payload = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            if (!is_array($payload)) $this->fail('اطلاعات بازی معتبر نیست.');
            $r->merge($payload);
        }
        $existing = $id ? GameProject::findOrFail($id) : null;
        $mediaRule = fn($field) => function ($attribute, $value, $fail) use ($field, $existing) {
            if (is_string($value) && $value === $existing?->$field && self::mediaName($value)) return;
            MediaLink::rule($field === 'cover_url')($attribute, $value, $fail);
        };
        $d=$r->validate(['season_id'=>'required|integer|exists:market_seasons,id','title'=>'required|string|max:150','genre'=>'required|string|max:80','description'=>'required|string|max:10000','reference_game'=>'nullable|string|max:2000',
            'cover_url'=>['nullable','string','max:500',$mediaRule('cover_url')],'video_url'=>['nullable','string','max:500',$mediaRule('video_url')],
            'cover_file'=>'sometimes|required|image|mimes:jpg,jpeg,png,webp|max:10240',
            'video_file'=>'sometimes|required|file|mimes:mp4,webm|max:51200','art'=>'required|in:puzzle,racing,word,board,adventure',
            'minimum'=>'required|integer|min:10000|max:1000000000','capacity'=>'required|integer|min:10000|max:100000000000','funding_floor'=>'required|integer|min:10000|lte:capacity',
            'max_percent'=>'required|integer|min:1|max:100','duration_days'=>'required|integer|min:1|max:3650','risk'=>'required|in:low,medium,high','risk_notes'=>'required|string|max:5000',
            'roadmap'=>'required|array|min:1|max:30','roadmap.*.title'=>'required|string|max:150','roadmap.*.days'=>'required_without:roadmap.*.hours|integer|min:1|max:3650','roadmap.*.hours'=>'sometimes|required|integer|min:1|max:87600','roadmap.*.description'=>'required|string|max:1000',
            'roadmap.*.rules'=>'nullable|array:rest_hours,gate_hours,council_hours,entry_min,credit_previous,late_return,late_fee_per_stage,option_budget,decision,flow_mode,decision_steps,flexible_flow',
            'roadmap.*.rules.rest_hours'=>'required_with:roadmap.*.rules|integer|min:0|max:720',
            'roadmap.*.rules.gate_hours'=>'required_with:roadmap.*.rules|integer|min:1|max:720',
            'roadmap.*.rules.council_hours'=>'required_with:roadmap.*.rules|integer|min:1|max:720',
            'roadmap.*.rules.entry_min'=>'required_with:roadmap.*.rules|integer|min:0|max:1000000000',
            'roadmap.*.rules.credit_previous'=>'required_with:roadmap.*.rules|boolean',
            'roadmap.*.rules.late_return'=>'required_with:roadmap.*.rules|boolean',
            'roadmap.*.rules.late_fee_per_stage'=>'required_with:roadmap.*.rules|integer|min:0|max:1000000000',
            'roadmap.*.rules.option_budget'=>'required_with:roadmap.*.rules|integer|min:0|max:100000000000',
            'roadmap.*.rules.decision'=>'required_with:roadmap.*.rules|boolean','roadmap.*.rules.flow_mode'=>'sometimes|in:legacy,compact',
            'roadmap.*.rules.flexible_flow'=>'sometimes|boolean',
            'roadmap.*.rules.decision_steps'=>'sometimes|array|min:1',
            'roadmap.*.rules.decision_steps.*'=>'required|array:kind,hours,minutes,visibility,title,description,chat_open,vote_open,capital_open',
            'roadmap.*.rules.decision_steps.*.kind'=>'required|in:discussion,capital,vote',
            'roadmap.*.rules.decision_steps.*.hours'=>'sometimes|integer|min:1|max:720',
            'roadmap.*.rules.decision_steps.*.minutes'=>'sometimes|integer|min:1|max:43200',
            'roadmap.*.rules.decision_steps.*.visibility'=>'sometimes|in:secret,public',
            'roadmap.*.rules.decision_steps.*.title'=>'sometimes|string|max:120',
            'roadmap.*.rules.decision_steps.*.description'=>'nullable|string|max:600',
            'roadmap.*.rules.decision_steps.*.chat_open'=>'sometimes|boolean',
            'roadmap.*.rules.decision_steps.*.vote_open'=>'sometimes|boolean',
            'roadmap.*.rules.decision_steps.*.capital_open'=>'sometimes|boolean',
            'opens_at'=>'required|date','closes_at'=>'required|date|after:opens_at','published'=>'required|boolean','paused'=>'required|boolean']);
        $removedPosition=$r->validate(['removed_level'=>'nullable|integer|min:3|max:32'])['removed_level']??null;
        if((int)$d['minimum']>intdiv((int)$d['capacity']*(int)$d['max_percent'],100))$this->fail('حداقل مشارکت از سقف مجاز هر عضو بیشتر است.');
        foreach($d['roadmap'] as &$plan){if(isset($plan['rules']['decision_steps'])){
            $rules=&$plan['rules'];$steps=array_values($rules['decision_steps']);$kinds=array_column($steps,'kind');$expected=array_values(array_intersect(['discussion','capital','vote'],$kinds));
            foreach($steps as $step){
                if(isset($step['hours'])===isset($step['minutes']))$this->fail('برای هر نوبت، مدت را به دقیقه یا ساعت مشخص کنید.');
            }
            $minutes=CouncilService::decisionMinutes($steps);
            $flexible=(bool)($rules['flexible_flow']??false);
            if(!$rules['decision']||end($kinds)!=='vote'||$minutes>43200)$this->fail('روند شورا باید به رأی نهایی ختم شود و حداکثر ۷۲۰ ساعت باشد.');
            if(!$flexible&&($kinds!==$expected||!isset($steps[count($steps)-1]['visibility'])))$this->fail('برای تکرار یا جابه‌جایی نوبت‌ها، روند قابل‌چینش را انتخاب کنید.');
            foreach($steps as $index=>&$step){
                $unit=isset($step['minutes'])?'minutes':'hours';
                $step[$unit]=(int)$step[$unit];
                if(!$flexible){if($step['kind']!=='vote')unset($step['visibility']);continue;}
                if(trim($step['title']??'')===''||trim($step['description']??'')==='')$this->fail('برای هر نوبت عنوان و توضیح بنویسید.');
                foreach(['discussion'=>'chat_open','vote'=>'vote_open','capital'=>'capital_open'] as $kind=>$flag){
                    $step[$flag]=$step['kind']===$kind||(bool)($step[$flag]??false);
                }
                $step['visibility']=$index===count($steps)-1?'secret':($step['visibility']??'secret');
            }
            unset($step);
            $rules['decision_steps']=$steps;$rules['flow_mode']='compact';$rules['council_hours']=(int)ceil($minutes/60);unset($rules);
        }}unset($plan);
        $d['roadmap']=array_values(array_map(function($x){$out=['title'=>$x['title'],'days'=>isset($x['hours'])?(int)ceil((int)$x['hours']/24):(int)$x['days'],'description'=>$x['description']];if(isset($x['hours']))$out['hours']=(int)$x['hours'];if(!empty($x['rules'])){$r=$x['rules'];foreach(['rest_hours','gate_hours','council_hours','entry_min','late_fee_per_stage','option_budget']as $k)$r[$k]=(int)$r[$k];foreach(['credit_previous','late_return','decision']as $k)$r[$k]=(bool)$r[$k];$out['rules']=$r;}return $out;},$d['roadmap']));
        if((int)($d['roadmap'][0]['rules']['entry_min']??0)!==0)$this->fail('ورود به سطح سوم با همان مشارکت اولیه انجام می‌شود.');
        foreach(['season_id','minimum','capacity','funding_floor','max_percent','duration_days'] as $k)$d[$k]=(int)$d[$k];
        foreach(['opens_at','closes_at'] as $k)$d[$k]=Carbon::parse($d[$k])->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        $uploads = [];
        $previous = [];
        try {
            $result = DB::transaction(function()use($r,$d,$id,$removedPosition,&$uploads,&$previous){
            $initial=$id?GameProject::findOrFail($id):null;
            $seasonIds=array_values(array_unique(array_filter([$initial?->season_id,$d['season_id']])));
            $seasons=MarketSeason::whereIn('id',$seasonIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $season=$seasons->get($d['season_id']);if(!$season)$this->fail('فصل معتبر نیست.');
            $open=Carbon::parse($d['opens_at']);$close=Carbon::parse($d['closes_at']);
            $unchangedWorkshopDates=BuildWorkshopService::enabled()&&$initial
                &&str_starts_with($initial->code,BuildWorkshopService::RUN_PREFIX)
                &&$initial->season_id===$season->id&&$initial->opens_at->eq($open)&&$initial->closes_at->eq($close);
            if(!$unchangedWorkshopDates&&($open->lt($season->opens_at)||$close->gt($season->closes_at)))$this->fail('زمان فرصت باید داخل بازه فصل باشد.');
            if($d['published']&&!$season->published)$this->fail('ابتدا فصل را منتشر کنید.');
            $p=$id?GameProject::whereKey($id)->lockForUpdate()->firstOrFail():new GameProject(['code'=>'game-'.Str::random(12)]);
            if($initial&&$p->season_id!==$initial->season_id)$this->fail('فصل پروژه هم‌زمان تغییر کرده است؛ دوباره تلاش کنید.');
            $confirmedEdit=false;
            if($id&&$p->investments()->lockForUpdate()->first(['id'])){
                $protected=['season_id','title','genre','description','reference_game','minimum','capacity','funding_floor','max_percent','duration_days','risk','risk_notes','roadmap','published'];
                $changed=collect($protected)->contains(fn($key)=>$p->$key!=$d[$key])
                    ||$p->opens_at->ne(Carbon::parse($d['opens_at']))||$p->closes_at->ne(Carbon::parse($d['closes_at']));
                if($changed){
                    $this->confirmParticipationEdit($r);
                    $confirmedEdit=true;
                    $funded=$p->investments()->where('status','committed')->sum('amount');
                    if($d['capacity']<$funded)$this->fail('ظرفیت بازی نمی‌تواند کمتر از مبلغ مشارکت ثبت‌شده باشد.');
                }
            }
            if($id&&$p->roadmap!=$d['roadmap']){
                app(\App\Services\StageService::class)->updateUnopenedLevels($p,$d['roadmap']);
            }
            if($removedPosition!==null){
                $expected=$p->roadmap??[];
                if(!isset($expected[$removedPosition-3]))$this->fail('سطح موردنظر پیدا نشد.');
                array_splice($expected,$removedPosition-3,1);
                if($expected!=$d['roadmap'])$this->fail('ابتدا تغییرات سطح را جداگانه ذخیره کنید.');
            }
            foreach (['cover','video'] as $kind) {
                $field = $kind.'_url';
                $oldName = self::mediaName($p->$field);
                $file = $r->file($kind.'_file');
                unset($d[$kind.'_file']);
                if (!$file && self::mediaName($d[$field] ?? null) && ($d[$field] ?? null) !== $p->$field) {
                    $this->fail('رسانهٔ این بازی تغییر کرده است. فرم را تازه‌سازی کنید.');
                }
                if ($file) {
                    $extension = match ($file->getMimeType()) {
                        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
                        'video/mp4' => 'mp4', 'video/webm' => 'webm',
                        default => $this->fail('نوع فایل مجاز نیست.'),
                    };
                    $name = Str::uuid().'.'.$extension;
                    $downloadsPath = 'market-media/'.$name;
                    $uploads[] = $downloadsPath;
                    if (!Storage::disk('local')->putFileAs('market-media',$file,$name)) {
                        $this->fail('ذخیرهٔ فایل انجام نشد.');
                    }
                    $d[$field] = '/api/v1/market/media/'.$name;
                }
                if ($oldName && array_key_exists($field,$d) && $d[$field] !== $p->$field) {
                    $previous[] = 'market-media/'.$oldName;
                }
            }
            $p->fill($d)->save();
            app(\App\Services\StageService::class)->syncDrafts($p,$removedPosition);
            AuditLog::create(['actor_id'=>$r->user()->id,'action'=>'market.admin_project','metadata'=>['project_id'=>$p->id,'paused'=>$p->paused,'confirmed_participation_edit'=>$confirmedEdit]]);
            return response()->json(['project'=>$p],$id?200:201);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete($uploads);
            throw $error;
        }
        Storage::disk('local')->delete($previous);
        return $result;
    }

    private static function mediaName(?string $url): ?string
    {
        return preg_match('~^/api/v1/market/media/([a-f0-9-]{36}\.(?:jpg|png|webp|mp4|webm))$~D', $url ?? '', $match)
            ? $match[1] : null;
    }

    public function media(Request $r, string $name)
    {
        $url = '/api/v1/market/media/'.$name;
        abort_unless(self::mediaName($url),404);
        $games = GameProject::where(fn($q)=>$q->where('cover_url',$url)->orWhere('video_url',$url));
        if (!$r->user()->isAdmin()) {
            abort_unless($r->user()->role==='member',403);
            $games->where('published',true)->whereHas('season',fn($q)=>$q->where('published',true));
        }
        $disk = Storage::disk('local');
        $path = 'market-media/'.$name;
        abort_unless($games->exists() && $disk->exists($path),404);
        $mime = match (pathinfo($name,PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp',
            'mp4' => 'video/mp4', 'webm' => 'video/webm',
        };
        return response()->file($disk->path($path),[
            'Content-Type'=>$mime,'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff',
            'Content-Security-Policy'=>"default-src 'none'; sandbox",
        ]);
    }
}
