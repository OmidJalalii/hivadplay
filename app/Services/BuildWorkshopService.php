<?php

namespace App\Services;

use App\Models\{AcademyAttempt, AuditLog, GameProject, MembershipOrder, MembershipPackage, User};
use Illuminate\Support\Facades\DB;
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
            $amount = max($game->minimum, (int)ceil($game->funding_floor / $count));
            if ($count * $amount > $game->capacity || $amount > intdiv($game->capacity * $game->max_percent, 100)) {
                $this->fail('حداقل مشارکت، کف و ظرفیت بازی برای تأمین با اعضای هم‌سهم سازگار نیستند. مقادیر را در شناسنامه بررسی کنید.');
            }
            $now = now();
            if ($now->lt($season->opens_at) || $now->gte($season->closes_at)) {
                $errors['workshop_season'] = 'بازهٔ فصل فعال نیست. تاریخ آغاز و پایان فصل را بررسی کنید.';
            }
            if ($now->lt($game->opens_at) || $now->gte($game->closes_at)) {
                $errors['workshop_game'] = 'بازهٔ مشارکت بازی فعال نیست. تاریخ آغاز و پایان بازی را بررسی کنید.';
            }
            if ($errors) throw ValidationException::withMessages($errors);
            $version = hash('sha256', json_encode($this->market->terms($game), JSON_THROW_ON_ERROR));
            for ($index=1; $index<=$count; $index++) {
                $bot = $this->bot($admin, $index);
                $this->credit($bot, $amount);
                $this->market->invest($bot, $game->id, $amount, (string)Str::uuid(), $version);
            }
        }

        if ($game->closes_at->isFuture()) {
            $game->update(['closes_at'=>now()]);
        }
        $this->stages->initialize($admin, $game->id);
        return 'مشارکت آزمایشی ثبت شد و اولین سطح آمادهٔ اجراست.';
    }

    private function bot(User $admin, int $index): User
    {
        $mobile = '0912001'.str_pad((string)$index, 4, '0', STR_PAD_LEFT);
        $existing = User::where('mobile', $mobile)->first();
        if ($existing) {
            if (!$this->isBot($existing)) $this->fail('شمارهٔ رزرو کارگاه در اختیار حساب دیگری است.');
            return $existing;
        }

        $package = MembershipPackage::where('code', 'complete')->firstOrFail();
        $bot = User::create(['name'=>'عضو خودکار کارگاه '.$index,'mobile'=>$mobile,'role'=>'member','membership_level'=>2,'active'=>true]);
        $order = MembershipOrder::create([
            'user_id'=>$bot->id,'package_id'=>$package->id,'reference'=>(string)Str::uuid(),
            'snapshot'=>['code'=>'complete','title'=>$package->title,'price'=>0,'gift'=>0,'training'=>true,'market'=>true,'workshop_bot'=>true],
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
        $this->stages->close($admin, $stage->id, true);
        return 'اعضای آزمایشی وارد شدند و مهلت ورود بسته شد.';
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
        return 'خروجی آزمایشی ثبت شد. وضعیت سطح بعدی را بررسی کنید.';
    }
}
