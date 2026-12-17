<?php

namespace App\Services;

use App\Models\{AcademyAttempt, AuditLog, GameProject, MembershipOrder, MembershipPackage, User};
use Illuminate\Support\Facades\{DB,Storage};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class BuildWorkshopService
{
    public function __construct(private MarketService $market, private StageService $stages, private CouncilService $council) {}

    public static function enabled(): bool
    {
        if (!config('hivad.blank_workshop') || !config('hivad.demo_mode') || config('hivad.release_enabled')) {
            return false;
        }

        $db = config('database.connections.mysql');
        $name = app()->environment('testing') ? 'hivadplay_v2_test' : 'hivadplay_v2_workshop';
        if (app()->environment('testing') && config('database.default') === 'sqlite') {
            return basename((string)config('database.connections.sqlite.database')) === $name;
        }

        return app()->environment(['local', 'testing']) && config('database.default') === 'mysql'
            && $db['database'] === $name && in_array($db['host'], ['127.0.0.1', 'localhost'], true)
            && empty($db['url']) && empty($db['unix_socket']) && empty($db['prefix']);
    }

    public const RUN_PREFIX = 'workshop-run-';

    public function latestRun(int $sourceId): ?GameProject
    {
        return GameProject::where('code','like',self::RUN_PREFIX.$sourceId.'-%')->latest('id')->first();
    }

    public function state(User $admin, int $sourceId): array
    {
        abort_unless(self::enabled() && $admin->active && $admin->isAdmin(), 403);
        $run = $this->latestRun($sourceId);
        if (!$run) return ['run'=>null];
        $levels = $run->stages()->orderBy('position')->get(['id','position','title','status']);
        $stage = $levels->first(fn($level)=>!in_array($level->status,['draft','scheduled','completed'],true));
        $council = $stage ? DB::table('stage_councils')->where('project_stage_id',$stage->id)->first() : null;
        $participantIds = $run->investments()->where('status','committed')->where('amount','>',0)->select('user_id');
        $viewer = app(OtpSender::class)->demo()
            ? User::whereIn('id',$participantIds)->where('active',true)->where('role','member')->orderBy('id')->get()->first(fn(User $user)=>$this->isBot($user))
            : null;
        return ['run'=>[
            'id'=>$run->id,'levels'=>$levels,'current'=>$stage,
            'viewer'=>$viewer?['mobile'=>$viewer->mobile,'demo_code'=>'12345']:null,
            'phase'=>$council?$this->council->phase($council):null,
            'release_preview'=>(bool)$run->released_at,
            'complete'=>$levels->isNotEmpty()&&$levels->every(fn($level)=>$level->status==='completed'),
        ]];
    }

    public function startClean(User $admin, int $sourceId): void
    {
        abort_unless(self::enabled() && $admin->active && $admin->isAdmin(), 403);
        $paths=[];
        try {
            DB::transaction(function () use ($admin,$sourceId,&$paths) {
                $source=GameProject::whereKey($sourceId)->lockForUpdate()->firstOrFail();
                abort_if(str_starts_with($source->code,self::RUN_PREFIX),422,'بازی اصلی را برای آزمایش انتخاب کنید.');
                if (!$source->roadmap) $this->fail('ابتدا سطوح بازی را تعریف کنید.');
                if (!$source->season?->published) $this->fail('برای اجرای کارگاه، بازی باید به یک فصل منتشرشده متصل باشد.');
                $copy=$source->replicate(['code','title','paused','published','release_draft','release_profile','released_at','public_released_at']);
                $copy->forceFill([
                    'code'=>self::RUN_PREFIX.$sourceId.'-'.Str::lower(Str::random(12)),
                    'title'=>Str::limit($source->title,120,'').' · آزمایش',
                    'paused'=>false,'published'=>true,
                    'opens_at'=>now()->subDays(2),'closes_at'=>now()->subDay(),
                ])->save();
                $this->stages->syncDrafts($copy);
                $drafts=$copy->stages()->get()->keyBy('position');
                foreach ($source->stages()->orderBy('position')->get() as $level) {
                    $draft=$drafts->get($level->position);
                    if (!$draft) continue;
                    $questions=[];
                    $options=[];
                    $sourceQuestions=QuestionCouncil::questions($level)->get();
                    foreach ($sourceQuestions as $question) {
                        $fields=(array)$question;
                        unset($fields['id']);
                        $questions[$question->id]=DB::table('stage_questions')->insertGetId(array_replace($fields,[
                            'project_stage_id'=>$draft->id,'default_option_ids'=>null,
                        ]));
                    }
                    foreach ($level->options()->get() as $option) {
                        $new=$option->replicate();
                        $new->forceFill(['project_stage_id'=>$draft->id,'stage_question_id'=>$questions[$option->stage_question_id]??null])->save();
                        $options[$option->id]=$new->id;
                        foreach (DB::table('stage_option_media')->where('stage_option_id',$option->id)->get() as $media) {
                            $path='workshop-media/'.$copy->id.'/'.Str::uuid().'.'.pathinfo($media->path,PATHINFO_EXTENSION);
                            if (!Storage::disk('local')->copy($media->path,$path)) $this->fail('کپی فایل گزینهٔ «'.$option->title.'» انجام نشد.');
                            $paths[]=$path;
                            $fields=(array)$media;
                            unset($fields['id']);
                            DB::table('stage_option_media')->insert(array_replace($fields,['path'=>$path,'stage_option_id'=>$new->id]));
                        }
                    }
                    foreach ($sourceQuestions as $question) {
                        $defaultIds=QuestionCouncil::decode($question->default_option_ids??null);
                        $defaults=array_values(array_filter(array_map(fn($id)=>$options[$id]??null,$defaultIds)));
                        if ($defaults) DB::table('stage_questions')->where('id',$questions[$question->id])->update([
                            'default_option_ids'=>json_encode($defaults,JSON_THROW_ON_ERROR),
                        ]);
                    }
                }
                AuditLog::create(['actor_id'=>$admin->id,'action'=>'workshop.clean_copy','metadata'=>['source_id'=>$sourceId,'project_id'=>$copy->id]]);
            });
        } catch (\Throwable $error) {
            if ($paths) Storage::disk('local')->delete($paths);
            throw $error;
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['workshop' => $message]);
    }

    public function advance(User $admin, int $id, ?int $position=null): string
    {
        abort_unless(self::enabled() && $admin->active && $admin->isAdmin(), 403);
        return DB::transaction(function () use ($admin, $id, $position) {
            $game = GameProject::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($game->paused) $this->fail('برای تست، ابتدا توقف بازی را بردارید.');
            $participants = $game->investments()->where('status', 'committed')->distinct()->pluck('user_id');
            $bots = User::whereIn('id', $participants)->orderBy('id')->get();
            foreach ($bots as $bot) {
                if (!$this->isBot($bot)) $this->fail('تمام مشارکت‌کنندگان این بازی باید از حساب‌های خودکار کارگاه باشند.');
            }
            $levels = $game->stages()->orderBy('position')->get();
            $stage = $levels->first(fn($level) => !in_array($level->status, ['draft', 'scheduled', 'completed'], true));

            if ($position!==null && (!$stage || $stage->position!==$position)) {
                $this->fail('این سطح، سطح جاری اجرای بازی نیست. برای شروع یا ادامه به مسیر ساخت بازی برگردید.');
            }

            if (!$stage && !$levels->contains(fn($level) => $level->status !== 'draft')) {
                $message = $this->fundAndStart($admin, $game, $bots);
            } elseif ($stage) {
                $message = match ($stage->status) {
                    'preparation' => $this->open($admin, $stage),
                    'admission' => $this->joinAndClose($admin, $stage, $bots),
                    'awaiting_vote' => $this->startCouncil($admin, $stage),
                    'voting' => $this->advanceCouncil($admin, $stage, $bots),
                    'awaiting_delivery' => $this->deliver($admin, $stage),
                    'blocked' => $this->fail('سطح متوقف است. جزئیات را در «وضعیت اجرا» بررسی و در صورت امکان رأی‌گیری را بازگشایی کنید.'),
                    default => $this->fail('این وضعیت برای تست مرحله پشتیبانی نمی‌شود.'),
                };
            } elseif (str_starts_with($game->code,self::RUN_PREFIX)&&$levels->every(fn($level)=>$level->status==='completed')) {
                if (!$game->released_at) {
                    $profile=['title'=>$game->title,'description'=>'پیش‌نمایش شبیه‌سازی‌شدهٔ پایان ساخت.','version'=>'آزمایشی','links'=>[],'media'=>[]];
                    $game->update(['release_profile'=>$profile,'released_at'=>now()]);
                }
                $message='پیش‌نمایش انتشار آزمایشی آماده است.';
            } else {
                $this->fail('سطح‌ها کامل شده‌اند. برای تکمیل تست، نسخه و لینک بازی را در بخش «گزارش تولید و انتشار» ثبت کنید.');
            }

            AuditLog::create(['actor_id'=>$admin->id,'action'=>'workshop.advance','metadata'=>[
                'project_id'=>$game->id,'stage_id'=>$stage?->id,'message'=>$message,
            ]]);
            return $message;
        }, 3);
    }

    private function isBot(User $user): bool
    {
        return $user->role === 'member' && $user->active && MembershipOrder::where('user_id', $user->id)
            ->get()->contains(fn($order) => $order->snapshot['workshop_bot'] ?? false);
    }

    private function fundAndStart(User $admin, GameProject $game, $existing): string
    {
        $season = $game->season;
        $errors = [];
        if (!$game->roadmap) $errors['workshop_levels'] = 'برای بازی دست‌کم یک سطح تعریف و ذخیره کنید.';
        if (!$season) {
            $errors['workshop_game'] = 'در شناسنامهٔ بازی، یک فصل انتخاب و ذخیره کنید.';
        } elseif (!$season->published) {
            $errors['workshop_season'] = 'فصل «'.$season->title.'» هنوز پیش‌نویس است. تیک «انتشار» فصل را بزنید و ذخیره کنید.';
        }
        if (!$game->published && !isset($errors['workshop_game'])) {
            $errors['workshop_game'] = 'بازی «'.$game->title.'» هنوز پیش‌نویس است. تیک «انتشار» بازی را بزنید و ذخیره کنید.';
        }
        if ($errors) throw ValidationException::withMessages($errors);

        if ($existing->isEmpty()) {
            $count = max(8, (int)ceil(100 / $game->max_percent));
            if (str_starts_with($game->code,self::RUN_PREFIX) && $count*$game->max_percent===100) {
                $candidateCount=$count+1;
                $candidateAmount=max($game->minimum,(int)ceil($game->funding_floor/$candidateCount));
                if ($candidateCount*$candidateAmount<$game->capacity) $count=$candidateCount;
            }
            $amount = max($game->minimum, (int)ceil($game->funding_floor / $count));
            if ($count * $amount > $game->capacity || $amount > intdiv($game->capacity * $game->max_percent, 100)) {
                $this->fail('حداقل مشارکت، کف و ظرفیت بازی برای تأمین با اعضای هم‌سهم سازگار نیستند. مقادیر را در شناسنامه بررسی کنید.');
            }
            $version = hash('sha256', json_encode($this->market->terms($game), JSON_THROW_ON_ERROR));
            $runId = str_starts_with($game->code,self::RUN_PREFIX) ? $game->id : null;
            for ($index=1; $index<=$count; $index++) {
                $bot = $this->bot($admin, $index, $runId);
                $this->credit($bot, $amount);
                $this->market->invest($bot, $game->id, $amount, (string)Str::uuid(), $version, workshop: true);
            }
        }

        $this->stages->initialize($admin, $game->id, workshop: true);
        return 'مشارکت آزمایشی ثبت شد و اولین سطح آمادهٔ اجراست.';
    }

    private function bot(User $admin, int $index, ?int $runId=null): User
    {
        $fields=['name'=>'عضو خودکار کارگاه '.$index,'role'=>'member','membership_level'=>2,'active'=>true];
        if ($runId===null) {
            $mobile = '0912001'.str_pad((string)$index, 4, '0', STR_PAD_LEFT);
            $bot = User::firstOrCreate(['mobile'=>$mobile],$fields);
            if (!$bot->wasRecentlyCreated) {
                if (!$this->isBot($bot)) $this->fail('شمارهٔ رزرو کارگاه در اختیار حساب دیگری است.');
                return $bot;
            }
        } else {
            // A fresh run needs fresh accounts so wallet and game history stay isolated.
            for ($attempt=0;$attempt<12;$attempt++) {
                $mobile = '091299'.str_pad((string)random_int(0,99999),5,'0',STR_PAD_LEFT);
                $bot = User::firstOrCreate(['mobile'=>$mobile],$fields);
                if ($bot->wasRecentlyCreated) break;
            }
            if (!$bot->wasRecentlyCreated) $this->fail('شمارهٔ آزمایشی آزاد پیدا نشد. دوباره تلاش کنید.');
        }
        $package = MembershipPackage::where('code', 'complete')->firstOrFail();
        $order = MembershipOrder::create([
            'user_id'=>$bot->id,'package_id'=>$package->id,'reference'=>(string)Str::uuid(),
            'snapshot'=>['code'=>'complete','title'=>$package->title,'price'=>0,'gift'=>0,'training'=>true,'market'=>true,'workshop_bot'=>true,'workshop_run_id'=>$runId],
            'payment_mode'=>'demo','paid_at'=>now(),
        ]);
        AcademyAttempt::create([
            'user_id'=>$bot->id,'order_id'=>$order->id,'status'=>'approved','snapshot'=>[],'answers'=>[],
            'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'submitted_at'=>now(),'reviewed_at'=>now(),
            'reviewer_id'=>$admin->id,'review_note'=>'عضو خودکار کارگاه محلی',
        ]);
        return $bot;
    }

    private function credit(User $bot, int $amount): void
    {
        $needed = $amount - $this->market->balances($bot)['available_balance'];
        while ($needed > 0) {
            $credit = max(100000, min($needed, 100000000));
            $this->market->topup($bot, $credit, (string)Str::uuid());
            $needed -= $credit;
        }
    }

    private function open(User $admin, $stage): string
    {
        $this->stages->open($admin, $stage->id, true);
        return 'ورود به سطح باز شد. دکمهٔ تست را دوباره بزنید تا اعضای خودکار وارد شوند.';
    }

    private function joinAndClose(User $admin, $stage, $bots): string
    {
        foreach ($bots as $bot) {
            if ($stage->memberships()->where('user_id',$bot->id)->where('status','active')->exists()) continue;
            $quote = $this->stages->entryQuote($stage, $bot);
            $this->credit($bot, $quote['required']);
            $this->stages->join($bot, $stage->id, $quote['required'], (string)Str::uuid());
        }
        $closed = $this->stages->close($admin, $stage->id, true, str_starts_with($stage->project->code,self::RUN_PREFIX));
        if ($closed->status === 'awaiting_vote') {
            $this->council->start($admin, $closed->id);
            return 'اعضای آزمایشی وارد شدند و نوبت اول شورا شروع شد.';
        }

        return 'اعضای آزمایشی وارد شدند و مرحله برای ثبت خروجی آماده است.';
    }

    private function startCouncil(User $admin, $stage): string
    {
        $this->council->start($admin,$stage->id);
        return 'شورا آغاز شد. می‌توانید گفتگو را ببینید یا با «تست مرحله» نوبت را جلو ببرید.';
    }

    private function advanceCouncil(User $admin, $stage, $bots): string
    {
        $c = DB::table('stage_councils')->where('project_stage_id',$stage->id)->first();
        $phase = $this->council->phase($c);
        app(DemoLabService::class)->sampleConversation($stage,$bots);
        if (CouncilService::isSettlement($phase)) {
            $this->council->settle($admin,$stage->id);
        } elseif (in_array($phase,['final_due','runoff_due'],true)) {
            $this->council->finalize($admin,$stage->id);
        } elseif ($phase==='tie_break') {
            return 'آرا برابر است. گزینهٔ برنده را از بخش «وضعیت اجرا» تعیین کنید.';
        } else {
            if (str_starts_with($stage->project->code,self::RUN_PREFIX)&&$this->council->capitalRound($c,$phase)) {
                $seat=DB::table('council_seats')->where('council_id',$c->id)->orderBy('user_id')->first();
                $bot=$bots->firstWhere('id',$seat?->user_id);
                $available=$bot?($this->council->view($bot,$stage->id)['council']['capital_available']??0):0;
                $amount=min($available,intdiv((int)($seat->stake??0),10));
                if ($bot&&$amount>0) {
                    $this->credit($bot,$amount);
                    $this->council->request($bot,$stage->id,$amount,(string)Str::uuid(),$phase);
                }
            }
            if ($this->council->canVotePhase($c,$phase)) $this->vote($stage,$c,$bots,$this->council->ballotRound($c,$phase));
            $this->council->advance($admin,$stage->id,$phase);
        }
        return 'یک نوبت شورا جلو رفت. وضعیت مرحله را بررسی کنید.';
    }

    private function vote($stage, $c, $bots, int $round): void
    {
        $questions=QuestionCouncil::questions($stage)->get();
        $seats=DB::table('council_seats')->where('council_id',$c->id)->pluck('user_id')->flip();
        foreach ($bots->filter(fn($bot)=>$seats->has($bot->id)) as $bot) {
            if ($questions->isEmpty()) {
                if (DB::table('council_ballots')->where(['council_id'=>$c->id,'user_id'=>$bot->id,'round'=>$round])->exists()) continue;
                $ids=$round===2?json_decode($c->runoff_options,true):$stage->options()->where('approved',true)->orderBy('id')->pluck('id')->all();
                $this->council->vote($bot,$stage->id,(int)$ids[0]);
                continue;
            }
            foreach ($questions as $question) {
                if (QuestionCouncil::ballot($c,$question->id,$bot->id,$round)) continue;
                $ids=QuestionCouncil::allowed($c,$stage,$question->id,$round);
                if ($ids) $this->council->voteQuestion($bot,$stage->id,$question->id,array_slice($ids,0,$question->max_choices));
            }
        }
    }

    private function deliver(User $admin, $stage): string
    {
        $this->stages->deliver($admin,$stage->id,'خروجی شبیه‌سازی‌شده برای تست گردش کار کارگاه.');
        $game=$stage->project;
        if (str_starts_with($game->code,self::RUN_PREFIX)) {
            $reports=app(ProductionReportService::class);
            $levels=$game->stages()->get(['status']);
            $report=$reports->save($admin,$game->id,null,[
                'is_update'=>true,'week_start'=>now()->startOfWeek(\Illuminate\Support\Carbon::SATURDAY)->toDateString(),
                'progress'=>(int)round(100*$levels->where('status','completed')->count()/$levels->count()),
                'completed_work'=>'خروجی آزمایشی سطح «'.$stage->title.'» ثبت شد.','blockers'=>'ندارد',
                'next_plan'=>'بررسی وضعیت سطح بعدی.','downloads'=>0,'sales_units'=>0,'metrics_source'=>'شبیه‌سازی کارگاه',
            ]);
            $reports->publish($admin,$game->id,$report);
        }
        return 'خروجی آزمایشی ثبت شد. وضعیت سطح بعدی را بررسی کنید.';
    }
}
