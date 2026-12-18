<?php

namespace Database\Seeders;

use App\Models\{AcademyAttempt, GameProject, MarketSeason, MembershipOrder, MembershipPackage, ProjectStage, User, WalletEntry};
use App\Services\{StageService, TeamPilot};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class TeamPilotSeeder extends Seeder
{
    public function run(): void
    {
        if (!TeamPilot::enabled()) {
            throw new RuntimeException('Enable the isolated team pilot first.');
        }

        $adminMobile = trim((string) config('hivad.pilot_admin'));
        $members = array_map('trim', explode(',', (string) config('hivad.pilot_members')));
        $mobiles = [$adminMobile, ...$members];
        if (count($members) !== TeamPilot::MEMBERS || count(array_unique($mobiles)) !== count($mobiles)
            || collect($mobiles)->contains(fn ($mobile) => !preg_match('/\A09[0-9]{9}\z/', $mobile))) {
            throw new RuntimeException('Configure one admin and five distinct member mobile numbers in the private environment file.');
        }

        DB::transaction(function () use ($adminMobile, $members) {
            if (GameProject::where('code', TeamPilot::GAME)->exists()) {
                return;
            }
            if (User::exists() || GameProject::exists()) {
                throw new RuntimeException('The first pilot install requires an empty, separate database.');
            }

            $admin = User::create(['name'=>'مدیر تست هیواد','mobile'=>$adminMobile,'role'=>'admin','membership_level'=>1,'active'=>true]);
            $package = MembershipPackage::create(['code'=>'team-pilot','title'=>'عضویت تیم آزمایش','description'=>'دسترسی آزمایشی برای پنج عضو تیم.',
                'price'=>0,'gift'=>1000000,'market'=>true,'training'=>false,'active'=>true]);
            foreach ($members as $i => $mobile) {
                $member = User::create(['name'=>'عضو تست '.($i+1),'mobile'=>$mobile,'role'=>'member','membership_level'=>2,'active'=>true]);
                $order = MembershipOrder::create(['user_id'=>$member->id,'package_id'=>$package->id,'reference'=>(string)Str::uuid(),
                    'snapshot'=>['code'=>'team-pilot','title'=>$package->title,'price'=>0,'gift'=>1000000,'market'=>true,'training'=>false],
                    'payment_mode'=>'demo','paid_at'=>now()]);
                AcademyAttempt::create(['user_id'=>$member->id,'order_id'=>$order->id,'status'=>'approved','snapshot'=>[],'answers'=>[],
                    'score'=>100,'pass_mark'=>70,'expires_at'=>now(),'submitted_at'=>now(),'reviewed_at'=>now(),'reviewer_id'=>$admin->id,'review_note'=>'عضویت در تست داخلی تیم']);
                WalletEntry::create(['user_id'=>$member->id,'order_id'=>$order->id,'kind'=>'gift','amount'=>1000000,
                    'reference'=>'membership-gift:'.$order->id,'metadata'=>['demo'=>true,'team_pilot'=>true]]);
            }

            $opens=now()->subMinute();$closes=now()->addDays(30);
            $season=MarketSeason::create(['code'=>'team-pilot-season','title'=>'فصل تست تیم هیواد','description'=>'برای تست داخلی تیم.',
                'opens_at'=>$opens,'closes_at'=>$closes,'published'=>true]);
            $game=GameProject::create(['season_id'=>$season->id,'code'=>TeamPilot::GAME,'title'=>'ته جاده · تست تیم',
                'genre'=>'رانندگی آرکید','art'=>'racing','cover_url'=>'/play-art/teh-jadeh/cover.webp',
                'description'=>'با نیسان آبی بار را از جاده‌های ایران عبور بدهید. در تست تیم، برای فیزیک خودرو، نوع مأموریت و ظاهر نسخهٔ موبایل تصمیم می‌گیریم.',
                'minimum'=>1000000,'capacity'=>5000000,'funding_floor'=>5000000,'max_percent'=>20,'duration_days'=>14,
                'risk'=>'medium','risk_notes'=>'اعتبار این تست داخلی آزمایشی است.', 'opens_at'=>$opens,'closes_at'=>$closes,
                'published'=>true,'paused'=>false,'roadmap'=>[
                    $this->level('فیزیک و گیم‌پلی','رفتار خودرو، کنترل موبایل و هدف مأموریت را انتخاب کنید.',5,true),
                    $this->level('ظاهر بازی موبایل','سبک تصویری نسخهٔ آزمایشی را انتخاب کنید.',3,true),
                    $this->level('ساخت و تست تیمی','خروجی قابل بازی و نتیجهٔ آزمایش را ثبت کنید.',5,false),
                    $this->level('آماده‌سازی انتشار','اطلاعات نسخه، رسانه و پیوند بازی را تکمیل کنید.',1,false),
                ]]);
            app(StageService::class)->syncDrafts($game);
            $levels=$game->stages()->get()->keyBy('position');
            $this->question($levels[3],'نیسان در پیچ‌ها چه رفتاری داشته باشد؟',[
                ['آرکید کنترل‌پذیر','لغزش کوتاه با اصلاح ملایم مسیر برای بازی لمسی.'],
                ['وزن و اینرسی بیشتر','تغییر مسیر کندتر و حساس به سرعت ورود به پیچ.'],
                ['دریفت امتیازی','نگه‌داشتن لغزش کنترل‌شده به زنجیرهٔ امتیاز تبدیل می‌شود.'],
            ]);
            $this->question($levels[3],'وزن بار چه اثری روی رانندگی داشته باشد؟',[
                ['اثر ملایم','بار سنگین کمی شتاب را کم می‌کند تا کنترل ساده بماند.'],
                ['اثر محسوس','بار سنگین ترمزگیری را طولانی‌تر و بدنه را در پیچ ناپایدارتر می‌کند.'],
            ]);
            $this->question($levels[3],'فرمان روی موبایل چطور کار کند؟',[
                ['دکمه‌های چپ و راست','دو دکمهٔ بزرگ با کمک فرمان برای کنترل با انگشت.'],
                ['فرمان کشیدنی','تغییر نرم زاویهٔ فرمان با کشیدن انگشت.'],
                ['چرخاندن گوشی','فرمان با حرکت گوشی و حساسیت قابل تنظیم.'],
            ]);
            $this->question($levels[3],'مأموریت با چه هدفی تمام شود؟',[
                ['تحویل سالم بار','سلامت محموله معیار اصلی موفقیت است.'],
                ['تحویل پیش از مهلت','مسیر سریع‌تر را انتخاب کنید و قبل از پایان زمان برسید.'],
                ['زمان و سلامت بار','نتیجه ترکیبی از زمان تحویل و وضعیت محموله است.'],
            ]);
            $this->question($levels[4],'ظاهر نسخهٔ موبایل چطور باشد؟',[
                ['واقع‌گرایانهٔ سبک','نیسان معمولی با بافت و نور سادهٔ مناسب گوشی.','realistic'],
                ['کمیک و طنز','نیسان دفورمه و رانندهٔ خپل با دستمال گردن.','cartoon'],
                ['تهران دههٔ ۶۰','خیابان‌ها، مغازه‌ها و خودروهای تهران قدیم.','tehran-1360'],
            ]);
        });
    }

    private function level(string $title, string $description, int $days, bool $decision): array
    {
        $rules=['decision'=>$decision,'flow_mode'=>'compact','rest_hours'=>0,'gate_hours'=>1,'council_hours'=>1,'entry_min'=>0];
        if ($decision) {
            $rules['flexible_flow']=true;
            $rules['decision_steps']=[
                ['kind'=>'discussion','title'=>'گفتگو و انتخاب اولیه','description'=>'دربارهٔ گزینه‌ها گفتگو کنید و انتخابتان را ثبت کنید.','minutes'=>15,'chat_open'=>true,'vote_open'=>true,'capital_open'=>false,'visibility'=>'public'],
                ['kind'=>'vote','title'=>'رأی‌گیری نهایی','description'=>'برای هر سؤال انتخاب نهایی را ثبت کنید.','minutes'=>10,'chat_open'=>false,'vote_open'=>true,'capital_open'=>false,'visibility'=>'secret'],
            ];
        }
        return compact('title','description','days','rules');
    }

    private function question(ProjectStage $stage, string $title, array $choices): void
    {
        $id=DB::table('stage_questions')->insertGetId(['project_stage_id'=>$stage->id,'title'=>$title,'max_choices'=>1,
            'winner_count'=>1,'visibility'=>'public','created_at'=>now(),'updated_at'=>now()]);
        $default=null;
        foreach ($choices as $choice) {
            $option=$stage->options()->create(['stage_question_id'=>$id,'title'=>$choice[0],'description'=>$choice[1],
                'image_url'=>isset($choice[2])?'/play-art/teh-jadeh/'.$choice[2].'.webp':null,
                'cost'=>400000,'estimate_days'=>1,'estimate_minutes'=>1440,'approved'=>true]);
            $default??=$option->id;
        }
        DB::table('stage_questions')->where('id',$id)->update(['default_option_ids'=>json_encode([$default],JSON_THROW_ON_ERROR)]);
    }
}
